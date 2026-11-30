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
        ?PaymentGatewayInterface $gateway = null
    ): array {
        $allowedMethodes = ['momo_mtn', 'momo_orange', 'carte', 'especes'];
        if (!in_array($methode, $allowedMethodes, true)) {
            throw new Exception("Mode de paiement invalide : '$methode'.", 400);
        }

        $session = SessionTable::trouverParJeton($sessionToken);
        if (!$session || !in_array($session['etat'], ['ouverte', 'paiement_en_cours'], true)) {
            throw new Exception("Session de table invalide ou expirée.", 409);
        }

        $langue = $session['langue'] ?? 'fr';
        $panier = Cart::calculer($items, $langue);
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

            // 1. Créer la commande (NON visible en cuisine tant que statut_paiement != 'paye')
            $insCmd = $pdo->prepare("
                INSERT INTO commande (
                    numero_commande, table_resto_id, session_id, serveur_id, source,
                    statut, statut_paiement, nb_couverts, montant_brut, sous_total, total, date_creation
                ) VALUES (
                    ?, ?, ?, NULL, ?,
                    'en_attente', ?, 1, ?, ?, ?, NOW()
                )
            ");
            $insCmd->execute([
                $tmpRef,
                $tableId,
                (int)$sLock['id'],
                in_array($source, ['accueil', 'table', 'backoffice'], true) ? $source : 'table',
                $statutPaiementCmd,
                $panier['total_brut'],
                $panier['total_brut'],
                $panier['total_net'],
            ]);
            $commandeId = (int)$pdo->lastInsertId();
            $numeroCommande = 'CMD-' . str_pad((string)(100 + $commandeId), 4, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE commande SET numero_commande = ? WHERE id = ?")->execute([$numeroCommande, $commandeId]);

            // 2. Insérer les lignes de commande avec le poste (cuisine/bar)
            $stmtPlatPoste = $pdo->prepare("SELECT poste FROM plat WHERE id = ?");
            $insLigne = $pdo->prepare("
                INSERT INTO ligne_commande (
                    commande_id, plat_id, poste, statut_ligne, nom_plat_copie,
                    quantite, prix_unitaire, total_ligne, note_cuisson
                ) VALUES (?, ?, ?, 'a_preparer', ?, ?, ?, ?, ?)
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
     * Génère le fichier facture (PDF via Dompdf si présent, sinon HTML archivé dans storage/factures/).
     */
    private static function genererFichierFacture(int $commandeId, string $numeroFacture, array $commande, array $paiement): string
    {
        $dir = dirname(__DIR__, 3) . '/storage/factures';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $pdo = Database::getPdo();
        $stmtLines = $pdo->prepare("SELECT nom_plat_copie, quantite, prix_unitaire, total_ligne FROM ligne_commande WHERE commande_id = ?");
        $stmtLines->execute([$commandeId]);
        $lines = $stmtLines->fetchAll();

        $rowsHtml = '';
        foreach ($lines as $l) {
            $nom = htmlspecialchars((string)$l['nom_plat_copie'], ENT_QUOTES, 'UTF-8');
            $qty = (int)$l['quantite'];
            $pu  = number_format((float)$l['prix_unitaire'], 0, ',', ' ');
            $tot = number_format((float)$l['total_ligne'], 0, ',', ' ');
            $rowsHtml .= "<tr><td>{$nom}</td><td style='text-align:center'>{$qty}</td><td style='text-align:right'>{$pu} F</td><td style='text-align:right'>{$tot} F</td></tr>";
        }

        $totalFmt = number_format((float)$paiement['montant'], 0, ',', ' ');
        $html = "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'><title>{$numeroFacture}</title>
            <style>body{font-family:DejaVu Sans,Arial,sans-serif;font-size:13px;color:#1e293b;padding:24px;}
            table{width:100%;border-collapse:collapse;margin-top:16px;}th,td{border-bottom:1px solid #cbd5e1;padding:8px;}</style></head>
            <body><h2>DineManager — Facture {$numeroFacture}</h2>
            <p>Commande : <strong>{$commande['numero_commande']}</strong> &middot; Table n°{$commande['table_numero']}<br>
            Référence paiement : <strong>{$paiement['reference_externe']}</strong> ({$paiement['methode']})</p>
            <table><thead><tr><th align='left'>Plat</th><th>Qté</th><th align='right'>P.U.</th><th align='right'>Total</th></tr></thead>
            <tbody>{$rowsHtml}</tbody></table>
            <h3 style='text-align:right;margin-top:16px;'>Total payé : {$totalFmt} FCFA</h3></body></html>";

        $htmlPath = $dir . '/' . $numeroFacture . '.html';
        @file_put_contents($htmlPath, $html);

        if (class_exists(\Dompdf\Dompdf::class)) {
            try {
                $options = new \Dompdf\Options();
                $options->set('defaultFont', 'DejaVu Sans');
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
