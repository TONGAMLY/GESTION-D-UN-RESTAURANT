<?php

namespace App\Services\Payment;

use App\Core\Database;
use App\Models\Cart;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use App\Services\MailService;
use Exception;
use Throwable;

/**
 * DINEMANAGER v2 — SERVICE DE PAIEMENT & TRANSACTION UNIQUE 4C (PHASE 4)
 */
class PaymentService
{
    private PaymentGatewayInterface $gateway;

    public function __construct(?PaymentGatewayInterface $gateway = null)
    {
        $this->gateway = $gateway ?? new SimulatedPaymentGateway();
    }

    /**
     * Initie un paiement pour une session de table (sous-état paiement_en_cours).
     */
    public static function initierPaiement(
        string $sessionToken,
        string $methode,
        ?string $telephone,
        ?string $email,
        array $items,
        string $source = 'table',
        ?PaymentGatewayInterface $gateway = null,
        ?string $codePromo = null
    ): array {
        $allowedMethodes = ['momo_mtn', 'momo_orange', 'carte', 'especes'];
        if (!in_array($methode, $allowedMethodes, true)) {
            throw new Exception("Mode de paiement invalide : '$methode'.", 400);
        }

        // Mode dégradé (Section 9) : si mode_secours = 1, seul le paiement en espèces est autorisé
        if (SessionTable::getParametreInt('mode_secours', 0) === 1 && $methode !== 'especes') {
            throw new Exception("Mode secours actif : le paiement numérique est temporairement indisponible. Veuillez régler en espèces au comptoir.", 503);
        }

        $session = SessionTable::trouverParJeton($sessionToken);
        if (!$session || !in_array($session['etat'], ['ouverte', 'paiement_en_cours'], true)) {
            throw new Exception("Session de table invalide ou expirée.", 409);
        }

        $langue = $session['langue'] ?? 'fr';
        $panier = Cart::calculer($items, $langue, $codePromo);
        if (empty($panier['articles'])) {
            throw new Exception("Votre panier est vide.", 400);
        }

        $gw = $gateway ?? new SimulatedPaymentGateway();
        $gwInit = $gw->initiatePayment([
            'methode'   => $methode,
            'montant'   => $panier['total_net'],
            'telephone' => $telephone,
            'email'     => $email,
        ]);

        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            // Verrouiller la session
            $stmtLock = $pdo->prepare("SELECT id, table_resto_id, etat FROM session_table WHERE id = ? FOR UPDATE");
            $stmtLock->execute([(int)$session['id']]);
            $sLock = $stmtLock->fetch();

            if (!$sLock || !in_array($sLock['etat'], ['ouverte', 'paiement_en_cours'], true)) {
                throw new Exception("La session n'est plus disponible pour le paiement.", 409);
            }

            $tableId = (int)$sLock['table_resto_id'];
            $statutPaiementCmd = ($methode === 'especes') ? 'attente_especes' : 'paiement_en_cours';
            $tmpRef = 'TMP-' . bin2hex(random_bytes(4));

            $remiseAuto = (float)($panier['remise_auto_montant'] ?? 0);
            $remiseCode = (float)($panier['remise_code_montant'] ?? 0);
            $remiseTot  = (float)($panier['remise_totale'] ?? ($remiseAuto + $remiseCode));
            $codePromoId = !empty($panier['code_promo']['id']) ? (int)$panier['code_promo']['id'] : null;

            // 1. Créer la commande (NON visible en cuisine tant que statut_paiement != 'paye')
            $insCmd = $pdo->prepare("
                INSERT INTO commande (
                    numero_commande, table_resto_id, session_id, serveur_id, source,
                    statut, statut_paiement, nb_couverts, montant_brut,
                    remise_auto_montant, remise_code_montant, remise_montant, code_promo_id,
                    sous_total, total, date_creation
                ) VALUES (
                    ?, ?, ?, NULL, ?,
                    'en_attente', ?, 1, ?,
                    ?, ?, ?, ?,
                    ?, ?, NOW()
                )
            ");
            $insCmd->execute([
                $tmpRef,
                $tableId,
                (int)$sLock['id'],
                in_array($source, ['accueil', 'table', 'backoffice'], true) ? $source : 'table',
                $statutPaiementCmd,
                $panier['total_brut'],
                $remiseAuto,
                $remiseCode,
                $remiseTot,
                $codePromoId,
                $panier['total_brut'],
                $panier['total_net'],
            ]);
            $commandeId = (int)$pdo->lastInsertId();
            $numeroCommande = 'CMD-' . str_pad((string)(100 + $commandeId), 4, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE commande SET numero_commande = ? WHERE id = ?")->execute([$numeroCommande, $commandeId]);

            // 2. Insérer les lignes de commande avec le poste (cuisine/bar) et promotions
            $stmtPlatPoste = $pdo->prepare("SELECT poste FROM plat WHERE id = ?");
            $insLigne = $pdo->prepare("
                INSERT INTO ligne_commande (
                    commande_id, plat_id, poste, statut_ligne, nom_plat_copie,
                    quantite, prix_unitaire, total_ligne, note_cuisson,
                    promotion_id, remise_ligne_montant
                ) VALUES (?, ?, ?, 'a_preparer', ?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($panier['articles'] as $art) {
                $stmtPlatPoste->execute([(int)$art['plat_id']]);
                $poste = $stmtPlatPoste->fetchColumn() ?: 'cuisine';
                $insLigne->execute([
                    $commandeId,
                    (int)$art['plat_id'],
                    $poste,
                    $art['nom'],
                    (int)$art['quantite'],
                    (float)$art['prix_unitaire'],
                    (float)$art['total_ligne'],
                    $art['remarques'] !== '' ? $art['remarques'] : null,
                    !empty($art['promotion_id']) ? (int)$art['promotion_id'] : null,
                    (float)($art['remise_ligne'] ?? 0.0),
                ]);
            }

            // 3. Passer la session en paiement_en_cours avec plafond (5 min par défaut)
            $plafondMin = ($methode === 'especes')
                ? SessionTable::getParametreInt('plafond_especes_min', 5)
                : SessionTable::getParametreInt('plafond_paiement_numerique_min', 5);
            if ($plafondMin <= 0) {
                $plafondMin = 5;
            }

            $updSession = $pdo->prepare("
                UPDATE session_table
                SET etat = 'paiement_en_cours',
                    paiement_en_cours_jusqu_a = DATE_ADD(NOW(), INTERVAL ? MINUTE),
                    email_client = COALESCE(?, email_client),
                    telephone_client = COALESCE(?, telephone_client),
                    derniere_activite = NOW()
                WHERE id = ?
            ");
            $updSession->execute([
                $plafondMin,
                $email ?: null,
                $telephone ?: null,
                (int)$sLock['id'],
            ]);

            // 4. Créer l'enregistrement de paiement
            $insPay = $pdo->prepare("
                INSERT INTO paiement (
                    commande_id, session_id, methode, montant, statut, reference_externe, cree_a
                ) VALUES (?, ?, ?, ?, 'initie', ?, NOW())
            ");
            $insPay->execute([
                $commandeId,
                (int)$sLock['id'],
                $methode,
                $panier['total_net'],
                $gwInit['reference_externe'],
            ]);
            $paiementId = (int)$pdo->lastInsertId();

            // 5. Si espèces : alerter la caisse et le gérant immédiatement
            if ($methode === 'especes') {
                $tableNum = (int)($session['table_numero'] ?? 0);
                $msgCash = "Paiement en espèces demandé pour la Table n°{$tableNum} ({$numeroCommande}) — Montant : " . number_format($panier['total_net'], 0, ',', ' ') . " FCFA. Réf : {$gwInit['reference_externe']}.";
                $insNotif = $pdo->prepare("
                    INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                    VALUES (?, ?, ?, ?, ?, 'caisse', 'warning')
                ");
                $insNotif->execute(['caissier', 'Encaissement espèces en attente', $msgCash, $commandeId, $tableNum]);
                $insNotif->execute(['gerant', 'Encaissement espèces en attente', $msgCash, $commandeId, $tableNum]);
            }

            $pdo->commit();

            return [
                'paiement_id'       => $paiementId,
                'commande_id'       => $commandeId,
                'numero_commande'   => $numeroCommande,
                'reference_externe' => $gwInit['reference_externe'],
                'methode'           => $methode,
                'montant'           => $panier['total_net'],
                'statut'            => 'initie',
                'plafond_minutes'   => $plafondMin,
                'instructions'      => $gwInit['instructions'],
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * TRANSACTION UNIQUE DE CONFIRMATION (4C) — CRITÈRE 8 & 9
     * Idempotente : si le paiement est déjà 'confirme', retourne sans recréer de doublon.
     */
    public static function confirmerPaiement(string $referenceExterne, ?int $valideParUserId = null): array
    {
        $referenceExterne = trim($referenceExterne);
        if ($referenceExterne === '') {
            throw new Exception("Référence de transaction manquante.", 400);
        }

        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            // 1. Verrouiller le paiement
            $stmtPay = $pdo->prepare("SELECT * FROM paiement WHERE reference_externe = ? FOR UPDATE");
            $stmtPay->execute([$referenceExterne]);
            $paiement = $stmtPay->fetch();

            if (!$paiement) {
                $pdo->rollBack();
                throw new Exception("Transaction introuvable : {$referenceExterne}.", 404);
            }

            $commandeId = (int)$paiement['commande_id'];
            $sessionId  = $paiement['session_id'] ? (int)$paiement['session_id'] : null;

            // Idempotence stricte (Critère 8)
            if ($paiement['statut'] === 'confirme') {
                $stmtFac = $pdo->prepare("SELECT id, numero_facture FROM facture WHERE commande_id = ? LIMIT 1");
                $stmtFac->execute([$commandeId]);
                $fac = $stmtFac->fetch();
                $pdo->commit();

                return [
                    'success'           => true,
                    'idempotent'        => true,
                    'paiement_id'       => (int)$paiement['id'],
                    'commande_id'       => $commandeId,
                    'facture_id'        => $fac ? (int)$fac['id'] : null,
                    'numero_facture'    => $fac['numero_facture'] ?? null,
                    'reference_externe' => $referenceExterne,
                ];
            }

            // Charger commande et table
            $stmtCmd = $pdo->prepare("
                SELECT c.*, t.numero AS table_numero, t.id AS real_table_id
                FROM commande c
                JOIN table_resto t ON t.id = c.table_resto_id
                WHERE c.id = ?
                FOR UPDATE
            ");
            $stmtCmd->execute([$commandeId]);
            $commande = $stmtCmd->fetch();

            if (!$commande) {
                $pdo->rollBack();
                throw new Exception("Commande associée introuvable.", 404);
            }

            $tableId  = (int)$commande['real_table_id'];
            $tableNum = (int)$commande['table_numero'];

            // 2. Mettre à jour paiement -> confirme
            $pdo->prepare("
                UPDATE paiement
                SET statut = 'confirme', confirme_a = NOW(), valide_par = COALESCE(?, valide_par)
                WHERE id = ?
            ")->execute([$valideParUserId, (int)$paiement['id']]);

            // 3. Mettre à jour commande -> payee (maintenant visible en cuisine !)
            $pdo->prepare("
                UPDATE commande
                SET statut_paiement = 'paye', statut = 'en_attente', date_paiement = NOW(), envoye_caisse = 1
                WHERE id = ?
            ")->execute([$commandeId]);

            // 4. Mettre à jour session -> active (si session présente)
            $emailClient = null;
            if ($sessionId) {
                $stmtSess = $pdo->prepare("SELECT email_client FROM session_table WHERE id = ?");
                $stmtSess->execute([$sessionId]);
                $emailClient = $stmtSess->fetchColumn() ?: null;

                $pdo->prepare("
                    UPDATE session_table
                    SET etat = 'active', paiement_en_cours_jusqu_a = NULL, derniere_activite = NOW()
                    WHERE id = ?
                ")->execute([$sessionId]);
            }

            // 5. Passer la table à 'occupied' et incrémenter version_salle
            $pdo->prepare("UPDATE table_resto SET statut = 'occupied' WHERE id = ?")->execute([$tableId]);
            RestaurantTable::incrementRoomVersion();

            // 6. Créer la facture (ou récupérer si déjà présente)
            $modeFacture = match ($paiement['methode']) {
                'especes' => 'especes',
                'carte'   => 'carte',
                default   => 'mobile_money',
            };
            $numeroFacture = 'FAC-' . date('Ymd') . '-' . str_pad((string)$commandeId, 4, '0', STR_PAD_LEFT);

            $stmtCheckFac = $pdo->prepare("SELECT id, numero_facture FROM facture WHERE commande_id = ? LIMIT 1");
            $stmtCheckFac->execute([$commandeId]);
            $existingFac = $stmtCheckFac->fetch();

            if ($existingFac) {
                $factureId     = (int)$existingFac['id'];
                $numeroFacture = $existingFac['numero_facture'];
            } else {
                $insFac = $pdo->prepare("
                    INSERT INTO facture (
                        numero_facture, type_facture, commande_id, session_id, caissier_id,
                        sous_total, remise_pourcent, remise_montant, total_net,
                        mode_paiement, statut, montant_recu, monnaie_rendue,
                        reference_transaction, client_email, date_facturation, date_paiement
                    ) VALUES (
                        ?, 'commande', ?, ?, ?,
                        ?, ?, ?, ?,
                        ?, 'payee', ?, 0.00,
                        ?, ?, NOW(), NOW()
                    )
                ");
                $insFac->execute([
                    $numeroFacture,
                    $commandeId,
                    $sessionId,
                    $valideParUserId,
                    (float)$commande['sous_total'],
                    (float)$commande['remise_pourcent'],
                    (float)$commande['remise_montant'],
                    (float)$paiement['montant'],
                    $modeFacture,
                    (float)$paiement['montant'],
                    $referenceExterne,
                    $emailClient,
                ]);
                $factureId = (int)$pdo->lastInsertId();
            }

            // 7. Notifications Cuisine + Serveur
            $msgCuisine = "Nouvelle commande payée {$commande['numero_commande']} pour la Table n°{$tableNum}.";
            $insNotif = $pdo->prepare("
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES (?, ?, ?, ?, ?, ?, 'success')
            ");
            $insNotif->execute(['cuisinier', 'Commande payée à préparer', $msgCuisine, $commandeId, $tableNum, 'cuisine']);
            $insNotif->execute(['serveur', 'Table occupée — Commande payée', $msgCuisine, $commandeId, $tableNum, 'serveur']);

            // 8. Journal d'audit
            $pdo->prepare("
                INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
                VALUES (?, 'paiement_confirme', 'paiement', ?, ?, ?)
            ")->execute([
                $valideParUserId,
                (int)$paiement['id'],
                "Paiement {$referenceExterne} ({$paiement['methode']}) confirmé pour {$commande['numero_commande']} — {$paiement['montant']} FCFA.",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);

            // Phase 6 : Incrémenter les utilisations des promotions
            if (!empty($commande['code_promo_id'])) {
                \App\Models\Promotion::incrementerUtilisation((int)$commande['code_promo_id']);
            }
            $stmtLignesPromos = $pdo->prepare("
                SELECT DISTINCT promotion_id FROM ligne_commande
                WHERE commande_id = ? AND promotion_id IS NOT NULL
            ");
            $stmtLignesPromos->execute([$commandeId]);
            $promoIds = $stmtLignesPromos->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($promoIds as $pId) {
                \App\Models\Promotion::incrementerUtilisation((int)$pId);
            }

            $pdo->commit();

            // 9. Post-commit : génération fichier facture & e-mail tolérant aux erreurs
            $facturePath = self::genererFichierFacture($commandeId, $numeroFacture, $commande, $paiement);
            $emailEnvoye = false;
            if (!empty($emailClient)) {
                $emailEnvoye = self::envoyerFactureEmail($emailClient, $numeroFacture, $commande, $paiement);
            }

            return [
                'success'           => true,
                'idempotent'        => false,
                'paiement_id'       => (int)$paiement['id'],
                'commande_id'       => $commandeId,
                'numero_commande'   => $commande['numero_commande'],
                'facture_id'        => $factureId,
                'numero_facture'    => $numeroFacture,
                'facture_fichier'   => $facturePath,
                'email_envoye'      => $emailEnvoye,
                'reference_externe' => $referenceExterne,
                'montant'           => (float)$paiement['montant'],
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Enregistre l'échec ou l'abandon d'un paiement et remet la session à 'ouverte' pour réessayer.
     */
    public static function echouerPaiement(string $referenceExterne, string $motif = 'Paiement refusé ou abandonné'): array
    {
        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("SELECT * FROM paiement WHERE reference_externe = ? FOR UPDATE");
            $stmt->execute([$referenceExterne]);
            $pay = $stmt->fetch();

            if (!$pay) {
                $pdo->rollBack();
                throw new Exception("Paiement introuvable.", 404);
            }

            if ($pay['statut'] === 'confirme') {
                $pdo->rollBack();
                throw new Exception("Ce paiement est déjà confirmé.", 409);
            }

            $pdo->prepare("UPDATE paiement SET statut = 'echoue' WHERE id = ?")->execute([(int)$pay['id']]);
            $pdo->prepare("
                UPDATE commande
                SET statut_paiement = 'annule', statut = 'annulee', motif_annulation = ?
                WHERE id = ?
            ")->execute([$motif, (int)$pay['commande_id']]);

            if (!empty($pay['session_id'])) {
                $pdo->prepare("
                    UPDATE session_table
                    SET etat = IF(expire_a > NOW(), 'ouverte', 'expiree'),
                        paiement_en_cours_jusqu_a = NULL
                    WHERE id = ? AND etat = 'paiement_en_cours'
                ")->execute([(int)$pay['session_id']]);
            }

            $pdo->commit();
            return ['success' => true, 'statut' => 'echoue', 'motif' => $motif];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * QUESTION 3 : Détecte les sessions en 'paiement_en_cours' dépassant 5 minutes
     * et notifie le Gérant pour qu'il décide manuellement (Occuper ou Libérer).
     */
    public static function verifierDepassementsPaiement(): array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->query("
            SELECT s.id AS session_id, s.table_resto_id, s.paiement_en_cours_jusqu_a,
                   t.numero AS table_numero,
                   p.id AS paiement_id, p.reference_externe, p.methode, p.montant
            FROM session_table s
            JOIN table_resto t ON t.id = s.table_resto_id
            LEFT JOIN paiement p ON p.session_id = s.id AND p.statut = 'initie'
            WHERE s.etat = 'paiement_en_cours'
              AND s.paiement_en_cours_jusqu_a IS NOT NULL
              AND s.paiement_en_cours_jusqu_a < NOW()
        ");
        $depassements = $stmt->fetchAll();

        foreach ($depassements as $d) {
            $tableNum = (int)$d['table_numero'];
            $ref      = $d['reference_externe'] ?? 'N/A';
            $titre    = "Paiement en attente > 5 min (Table {$tableNum})";

            // Éviter de spammer la notification si déjà créée pour cette session
            $chk = $pdo->prepare("
                SELECT COUNT(*) FROM notification
                WHERE role_destinataire = 'gerant' AND titre = ? AND est_lu = 0
            ");
            $chk->execute([$titre]);
            if ((int)$chk->fetchColumn() === 0) {
                $msg = "Le paiement ({$ref}) sur la Table n°{$tableNum} dure depuis plus de 5 minutes. Décidez si la table passe à 'Occupée' ou 'Libre'.";
                $pdo->prepare("
                    INSERT INTO notification (role_destinataire, titre, message, table_numero, lien, type)
                    VALUES ('gerant', ?, ?, ?, 'caisse', 'danger')
                ")->execute([$titre, $msg, $tableNum]);
            }
        }

        return $depassements;
    }

    /**
     * QUESTION 3 : Décision manuelle du Gérant sur un paiement > 5 min ('occuper' ou 'liberer').
     */
    public static function decisionGerantPaiement(int $sessionId, string $decision, int $gerantId): array
    {
        if (!in_array($decision, ['occuper', 'liberer'], true)) {
            throw new Exception("Décision invalide. Attendus : 'occuper' ou 'liberer'.", 400);
        }

        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("SELECT * FROM session_table WHERE id = ? FOR UPDATE");
            $stmt->execute([$sessionId]);
            $s = $stmt->fetch();

            if (!$s) {
                $pdo->rollBack();
                throw new Exception("Session introuvable.", 404);
            }

            $tableId = (int)$s['table_resto_id'];

            if ($decision === 'occuper') {
                $pdo->prepare("UPDATE table_resto SET statut = 'occupied' WHERE id = ?")->execute([$tableId]);
                $pdo->prepare("UPDATE session_table SET etat = 'active', paiement_en_cours_jusqu_a = NULL WHERE id = ?")->execute([$sessionId]);
                $nouveauStatutTable = 'occupied';
            } else {
                $pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?")->execute([$tableId]);
                $pdo->prepare("UPDATE session_table SET etat = 'expiree', terminee_a = NOW(), paiement_en_cours_jusqu_a = NULL WHERE id = ?")->execute([$sessionId]);
                $pdo->prepare("UPDATE paiement SET statut = 'echoue' WHERE session_id = ? AND statut = 'initie'")->execute([$sessionId]);
                $pdo->prepare("UPDATE commande SET statut_paiement = 'annule', statut = 'annulee', motif_annulation = 'Libération manuelle gérant' WHERE session_id = ? AND statut_paiement IN ('paiement_en_cours','attente_especes')")->execute([$sessionId]);
                $nouveauStatutTable = 'free';
            }

            RestaurantTable::incrementRoomVersion();

            $pdo->prepare("
                INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
                VALUES (?, 'decision_paiement_tardif', 'session_table', ?, ?, ?)
            ")->execute([
                $gerantId,
                $sessionId,
                "Décision gérant sur paiement > 5 min : {$decision} (table #{$tableId} -> {$nouveauStatutTable}).",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            ]);

            $pdo->commit();

            return [
                'success'       => true,
                'decision'      => $decision,
                'statut_table'  => $nouveauStatutTable,
                'session_id'    => $sessionId,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Génère le fichier facture enrichi (HTML conforme + PDF via Dompdf si présent).
     * Inclut le récapitulatif détaillé des promotions automatiques, code promo et remise exceptionnelle (Critère 16 & Option 4.A).
     */
    private static function genererFichierFacture(int $commandeId, string $numeroFacture, array $commande, array $paiement): string
    {
        $dir = dirname(__DIR__, 3) . '/storage/factures';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $pdo = Database::getPdo();
        $stmtLines = $pdo->prepare("
            SELECT lc.nom_plat_copie, lc.quantite, lc.prix_unitaire, lc.total_ligne,
                   lc.remise_ligne_montant, lc.promotion_id, p.nom AS promo_nom
            FROM ligne_commande lc
            LEFT JOIN promotion p ON lc.promotion_id = p.id
            WHERE lc.commande_id = ?
        ");
        $stmtLines->execute([$commandeId]);
        $lines = $stmtLines->fetchAll();

        $rowsHtml = '';
        foreach ($lines as $l) {
            $nom = htmlspecialchars((string)$l['nom_plat_copie'], ENT_QUOTES, 'UTF-8');
            $qty = (int)$l['quantite'];
            $pu  = number_format((float)$l['prix_unitaire'], 0, ',', ' ');
            $tot = number_format((float)$l['total_ligne'], 0, ',', ' ');
            $remLigne = (float)($l['remise_ligne_montant'] ?? 0);
            $remInfo = '';
            if ($remLigne > 0) {
                $remFmt = number_format($remLigne, 0, ',', ' ');
                $promoLabel = !empty($l['promo_nom']) ? htmlspecialchars($l['promo_nom']) : 'Promo';
                $remInfo = "<div style='font-size:11px;color:#059669;'>Remise {$promoLabel} : -{$remFmt} F</div>";
            }
            $rowsHtml .= "<tr><td><strong>{$nom}</strong>{$remInfo}</td><td style='text-align:center'>{$qty}</td><td style='text-align:right'>{$pu} F</td><td style='text-align:right'>{$tot} F</td></tr>";
        }

        $brutFmt    = number_format((float)($commande['montant_brut'] ?: $commande['sous_total']), 0, ',', ' ');
        $totalFmt   = number_format((float)$paiement['montant'], 0, ',', ' ');
        $remiseAuto = (float)($commande['remise_auto_montant'] ?? 0);
        $remiseCode = (float)($commande['remise_code_montant'] ?? 0);
        $remiseExc  = (float)($commande['remise_exc_montant'] ?? 0);

        // Détails code promo
        $codePromoHtml = '';
        if ($remiseCode > 0 && !empty($commande['code_promo_id'])) {
            $stmtCp = $pdo->prepare("SELECT code, nom FROM promotion WHERE id = ?");
            $stmtCp->execute([(int)$commande['code_promo_id']]);
            $cp = $stmtCp->fetch();
            $codeStr = $cp ? "« " . htmlspecialchars($cp['code']) . " »" : "";
            $fmtCode = number_format($remiseCode, 0, ',', ' ');
            $codePromoHtml = "<tr><td colspan='3' style='text-align:right;color:#059669;'>Code Promo {$codeStr} :</td><td style='text-align:right;color:#059669;'>-{$fmtCode} F</td></tr>";
        }

        // Détails remise automatique
        $autoPromoHtml = '';
        if ($remiseAuto > 0) {
            $fmtAuto = number_format($remiseAuto, 0, ',', ' ');
            $autoPromoHtml = "<tr><td colspan='3' style='text-align:right;color:#059669;'>Remises automatiques plats :</td><td style='text-align:right;color:#059669;'>-{$fmtAuto} F</td></tr>";
        }

        // Détails remise exceptionnelle
        $excHtml = '';
        if ($remiseExc > 0) {
            $remiseRecord = \App\Models\RemiseExceptionnelle::getParCommande($commandeId);
            $motifStr = $remiseRecord ? " (" . htmlspecialchars($remiseRecord['motif']) . ")" : "";
            $fmtExc = number_format($remiseExc, 0, ',', ' ');
            $excHtml = "<tr><td colspan='3' style='text-align:right;color:#d97706;'>Remise exceptionnelle{$motifStr} :</td><td style='text-align:right;color:#d97706;'>-{$fmtExc} F</td></tr>";
        }

        $methodeLibelle = match ($paiement['methode']) {
            'momo_mtn'    => 'Mobile Money (MTN)',
            'momo_orange' => 'Mobile Money (Orange)',
            'carte'       => 'Carte Bancaire',
            'especes'     => 'Espèces',
            default       => strtoupper((string)$paiement['methode']),
        };

        $dateFacture = date('d/m/Y H:i');

        $html = "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'><title>{$numeroFacture}</title>
            <style>
                body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 13px; color: #1e293b; padding: 24px; max-width: 650px; margin: 0 auto; }
                .header { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
                .header h1 { margin: 0 0 4px 0; font-size: 20px; color: #0f172a; }
                .meta { margin-bottom: 16px; font-size: 12px; line-height: 1.6; }
                table { width: 100%; border-collapse: collapse; margin-top: 12px; }
                th { background-color: #f1f5f9; border-bottom: 2px solid #cbd5e1; padding: 8px; font-size: 12px; }
                td { border-bottom: 1px solid #e2e8f0; padding: 8px; font-size: 12px; }
                .totals { margin-top: 16px; width: 100%; }
                .totals td { padding: 4px 8px; font-size: 13px; }
                .total-final { font-size: 16px; font-weight: bold; background-color: #f8fafc; border-top: 2px solid #0f172a; }
                .footer { margin-top: 24px; text-align: center; font-size: 11px; color: #64748b; border-top: 1px dashed #cbd5e1; padding-top: 12px; }
            </style></head>
            <body>
            <div class='header'>
                <h1>DineManager Restaurant</h1>
                <p style='margin:0;font-size:12px;color:#64748b;'>Système de Restauration Intelligent &middot; Facture Officielle</p>
            </div>
            <div class='meta'>
                <strong>Facture :</strong> {$numeroFacture} &middot; <strong>Date :</strong> {$dateFacture}<br>
                <strong>Commande :</strong> {$commande['numero_commande']} &middot; <strong>Table :</strong> n°{$commande['table_numero']}<br>
                <strong>Règlement :</strong> {$methodeLibelle} &middot; <strong>Réf. Txn :</strong> {$paiement['reference_externe']}
            </div>
            <table>
                <thead>
                    <tr><th align='left'>Désignation</th><th align='center' width='40'>Qté</th><th align='right' width='80'>P.U.</th><th align='right' width='90'>Total</th></tr>
                </thead>
                <tbody>{$rowsHtml}</tbody>
            </table>
            <table class='totals'>
                <tr><td colspan='3' style='text-align:right'>Sous-total brut :</td><td style='text-align:right' width='90'>{$brutFmt} F</td></tr>
                {$autoPromoHtml}
                {$codePromoHtml}
                {$excHtml}
                <tr class='total-final'><td colspan='3' style='text-align:right'>Total Net Payé :</td><td style='text-align:right'>{$totalFmt} FCFA</td></tr>
            </table>
            <div class='footer'>
                <p>Statut : <strong>ACQUITTÉE</strong> &middot; TVA comprise selon réglementation en vigueur.<br>
                Merci de votre confiance et au plaisir de vous revoir chez DineManager !</p>
            </div>
            </body></html>";

        $htmlPath = $dir . '/' . $numeroFacture . '.html';
        @file_put_contents($htmlPath, $html);

        if (class_exists(\Dompdf\Dompdf::class)) {
            try {
                $options = new \Dompdf\Options();
                $options->set('defaultFont', 'DejaVu Sans');
                $options->set('isRemoteEnabled', false);
                $dompdf = new \Dompdf\Dompdf($options);
                $dompdf->loadHtml($html, 'UTF-8');
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                $pdfPath = $dir . '/' . $numeroFacture . '.pdf';
                @file_put_contents($pdfPath, $dompdf->output());
                return 'storage/factures/' . $numeroFacture . '.pdf';
            } catch (Throwable $e) {
                error_log('[PaymentService::genererFichierFacture] ' . $e->getMessage());
            }
        }

        return 'storage/factures/' . $numeroFacture . '.html';
    }

    /**
     * Tente d'envoyer la facture par e-mail via MailService sans jamais bloquer la transaction.
     */
    private static function envoyerFactureEmail(string $email, string $numeroFacture, array $commande, array $paiement): bool
    {
        try {
            $montant = number_format((float)$paiement['montant'], 0, ',', ' ');
            $bodyHtml = "<p>Bonjour,</p><p>Merci pour votre commande <strong>{$commande['numero_commande']}</strong> chez DineManager.</p>"
                . "<p>Facture : <strong>{$numeroFacture}</strong><br>Montant payé : <strong>{$montant} FCFA</strong><br>Référence : {$paiement['reference_externe']}</p>";
            return MailService::send($email, 'Client DineManager', "Votre facture DineManager {$numeroFacture}", $bodyHtml);
        } catch (Throwable $e) {
            error_log('[PaymentService::envoyerFactureEmail] ' . $e->getMessage());
            return false;
        }
    }
}
