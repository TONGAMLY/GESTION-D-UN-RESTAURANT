<?php

namespace App\Services;

use App\Core\Database;
use App\Models\AppelServeur;
use App\Models\RestaurantTable;
use App\Models\SessionTable;
use Exception;
use Throwable;

/**
 * DINEMANAGER v2 — SERVICE CUISINE, BAR, SERVICE & NETTOYAGE (PHASE 5)
 */
class KitchenService
{
    /**
     * 1. Écran cuisine/bar : commandes PAYÉES uniquement (Critère 4 & 8), filtrées par poste,
     *    avec chronomètre et indicateur de retard.
     */
    public static function getCommandesParPoste(string $poste = 'tous'): array
    {
        $pdo = Database::getPdo();
        $poste = in_array($poste, ['cuisine', 'bar', 'tous'], true) ? $poste : 'tous';

        $stmt = $pdo->query("
            SELECT c.id, c.numero_commande, c.table_resto_id, c.cuisinier_id, c.statut, c.statut_paiement,
                   c.date_creation, c.date_paiement, c.date_debut_prep, c.date_prete,
                   t.numero AS table_numero, t.zone,
                   u.nom_complet AS cuisinier_nom,
                   TIMESTAMPDIFF(SECOND, COALESCE(c.date_paiement, c.date_creation), NOW()) AS secondes_ecoulees
            FROM commande c
            JOIN table_resto t ON t.id = c.table_resto_id
            LEFT JOIN utilisateur u ON u.id = c.cuisinier_id
            WHERE c.statut_paiement = 'paye'
              AND c.statut IN ('en_attente', 'en_preparation', 'prete')
            ORDER BY COALESCE(c.date_paiement, c.date_creation) ASC
        ");
        $orders = $stmt->fetchAll();
        if (empty($orders)) {
            return [];
        }

        $orderIds = array_column($orders, 'id');
        $ph = implode(',', array_fill(0, count($orderIds), '?'));
        $stmtLines = $pdo->prepare("
            SELECT lc.id AS line_id, lc.commande_id, lc.plat_id, lc.poste, lc.statut_ligne,
                   COALESCE(lc.nom_plat_copie, p.nom) AS nom_plat,
                   lc.quantite, lc.note_cuisson, p.temps_prep_min
            FROM ligne_commande lc
            JOIN plat p ON p.id = lc.plat_id
            WHERE lc.commande_id IN ($ph)
              AND lc.statut_ligne != 'annulee'
            ORDER BY lc.id ASC
        ");
        $stmtLines->execute($orderIds);
        $allLines = $stmtLines->fetchAll();

        $linesByOrder = [];
        foreach ($allLines as $l) {
            if ($poste !== 'tous' && ($l['poste'] ?? 'cuisine') !== $poste) {
                continue;
            }
            $linesByOrder[(int)$l['commande_id']][] = [
                'line_id'       => (int)$l['line_id'],
                'plat_id'       => (int)$l['plat_id'],
                'poste'         => $l['poste'] ?? 'cuisine',
                'statut_ligne'  => $l['statut_ligne'] ?? 'a_preparer',
                'nom'           => $l['nom_plat'],
                'quantite'      => (int)$l['quantite'],
                'note'          => $l['note_cuisson'] ?? '',
                'temps_prep_min'=> (int)($l['temps_prep_min'] ?? 15),
            ];
        }

        $result = [];
        foreach ($orders as $o) {
            $cid = (int)$o['id'];
            $lines = $linesByOrder[$cid] ?? [];
            if (empty($lines)) {
                continue;
            }

            $sec = max(0, (int)$o['secondes_ecoulees']);
            $maxPrepMin = max(array_column($lines, 'temps_prep_min'));
            $stage = $o['statut'];
            if ($poste !== 'tous') {
                $allPosteReady = !empty($lines) && count(array_filter($lines, fn($ln) => in_array($ln['statut_ligne'], ['prete', 'servie'], true))) === count($lines);
                if ($allPosteReady) {
                    $stage = 'prete';
                }
            }
            $enRetard = ($sec > ($maxPrepMin * 60)) && ($stage !== 'prete');

            $result[] = [
                'id'                => $cid,
                'numero_commande'   => $o['numero_commande'],
                'table_numero'      => (int)$o['table_numero'],
                'zone'              => $o['zone'] ?? 'Salle Principale',
                'statut'            => $stage,
                'statut_commande'   => $o['statut'],
                'cuisinier_id'      => $o['cuisinier_id'] ? (int)$o['cuisinier_id'] : null,
                'cuisinier_nom'     => $o['cuisinier_nom'] ?? null,
                'date_paiement'     => $o['date_paiement'] ?? $o['date_creation'],
                'secondes_ecoulees' => $sec,
                'temps_prep_max'    => $maxPrepMin,
                'en_retard'         => $enRetard,
                'lignes'            => $lines,
            ];
        }

        return $result;
    }

    /**
     * 2. Marquer une ligne de commande comme PRÊTE et notifier les serveurs
     */
    public static function marquerLignePrete(int $lineId, ?int $cuisinierId = null): array
    {
        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                SELECT lc.*, c.numero_commande, c.table_resto_id, c.statut AS cmd_statut,
                       t.numero AS table_numero, COALESCE(lc.nom_plat_copie, p.nom) AS nom_plat
                FROM ligne_commande lc
                JOIN commande c ON c.id = lc.commande_id
                JOIN table_resto t ON t.id = c.table_resto_id
                JOIN plat p ON p.id = lc.plat_id
                WHERE lc.id = ?
                FOR UPDATE
            ");
            $stmt->execute([$lineId]);
            $line = $stmt->fetch();

            if (!$line) {
                $pdo->rollBack();
                throw new Exception("Ligne de commande introuvable.", 404);
            }

            $commandeId = (int)$line['commande_id'];
            $pdo->prepare("UPDATE ligne_commande SET statut_ligne = 'prete' WHERE id = ?")->execute([$lineId]);

            // Vérifier si toutes les lignes actives de la commande sont prêtes/servies
            $stmtRem = $pdo->prepare("
                SELECT COUNT(*) FROM ligne_commande
                WHERE commande_id = ? AND statut_ligne = 'a_preparer'
            ");
            $stmtRem->execute([$commandeId]);
            $restantes = (int)$stmtRem->fetchColumn();

            $nouveauStatutCmd = $restantes === 0 ? 'prete' : 'en_preparation';
            if ($nouveauStatutCmd === 'prete') {
                $pdo->prepare("
                    UPDATE commande
                    SET statut = 'prete',
                        cuisinier_id = COALESCE(cuisinier_id, ?),
                        date_debut_prep = COALESCE(date_debut_prep, NOW()),
                        date_prete = NOW()
                    WHERE id = ?
                ")->execute([$cuisinierId, $commandeId]);
            } else {
                $pdo->prepare("
                    UPDATE commande
                    SET statut = 'en_preparation',
                        cuisinier_id = COALESCE(cuisinier_id, ?),
                        date_debut_prep = COALESCE(date_debut_prep, NOW())
                    WHERE id = ? AND statut = 'en_attente'
                ")->execute([$cuisinierId, $commandeId]);
            }

            // Notification de service pour les serveurs
            $msg = "Plat prêt ({$line['poste']}) : {$line['quantite']}x {$line['nom_plat']} — Table n°{$line['table_numero']} ({$line['numero_commande']}).";
            $pdo->prepare("
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ('serveur', 'Plat prêt à servir', ?, ?, ?, 'service', 'success')
            ")->execute([$msg, $commandeId, (int)$line['table_numero']]);

            $pdo->commit();

            return [
                'success'        => true,
                'line_id'        => $lineId,
                'commande_id'    => $commandeId,
                'statut_ligne'   => 'prete',
                'statut_commande'=> $nouveauStatutCmd,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 3. Marquer une ligne comme SERVIE par le serveur
     */
    public static function marquerLigneServie(int $lineId, ?int $serveurId = null): array
    {
        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                SELECT lc.id, lc.commande_id, c.session_id
                FROM ligne_commande lc
                JOIN commande c ON c.id = lc.commande_id
                WHERE lc.id = ?
                FOR UPDATE
            ");
            $stmt->execute([$lineId]);
            $line = $stmt->fetch();

            if (!$line) {
                $pdo->rollBack();
                throw new Exception("Ligne introuvable.", 404);
            }

            $commandeId = (int)$line['commande_id'];
            $pdo->prepare("UPDATE ligne_commande SET statut_ligne = 'servie' WHERE id = ?")->execute([$lineId]);

            // Vérifier si toute la commande est servie
            $stmtRem = $pdo->prepare("
                SELECT COUNT(*) FROM ligne_commande
                WHERE commande_id = ? AND statut_ligne IN ('a_preparer', 'prete')
            ");
            $stmtRem->execute([$commandeId]);
            $nonServies = (int)$stmtRem->fetchColumn();

            $cmdServie = ($nonServies === 0);
            if ($cmdServie) {
                $pdo->prepare("
                    UPDATE commande
                    SET statut = 'servie',
                        serveur_id = COALESCE(serveur_id, ?),
                        date_servie = NOW()
                    WHERE id = ?
                ")->execute([$serveurId, $commandeId]);
            }

            if (!empty($line['session_id'])) {
                $pdo->prepare("UPDATE session_table SET derniere_activite = NOW() WHERE id = ?")
                    ->execute([(int)$line['session_id']]);
            }

            $pdo->commit();

            return [
                'success'         => true,
                'line_id'         => $lineId,
                'statut_ligne'    => 'servie',
                'commande_servie' => $cmdServie,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 4. Relances plats prêts (> relance_plat_pret_min) et alertes d'inactivité après service (> inactivite_apres_service_min)
     */
    public static function verifierRelancesEtInactivite(): array
    {
        $pdo = Database::getPdo();
        $relanceMin = SessionTable::getParametreInt('relance_plat_pret_min', 5);
        $inactiviteMin = SessionTable::getParametreInt('inactivite_apres_service_min', 90);
        $rappelNettoyageMin = SessionTable::getParametreInt('rappel_table_a_nettoyer_min', 15);

        // Relances plats prêts en attente de service (serveur puis gérant)
        $stmtRelance = $pdo->prepare("
            SELECT c.id AS commande_id, c.numero_commande, t.numero AS table_numero,
                   TIMESTAMPDIFF(MINUTE, COALESCE(c.date_prete, c.date_creation), NOW()) AS min_attente
            FROM commande c
            JOIN table_resto t ON t.id = c.table_resto_id
            WHERE c.statut = 'prete'
              AND c.statut_paiement = 'paye'
              AND TIMESTAMPDIFF(MINUTE, COALESCE(c.date_prete, c.date_creation), NOW()) >= ?
        ");
        $stmtRelance->execute([$relanceMin]);
        $relances = $stmtRelance->fetchAll();

        foreach ($relances as $r) {
            $titre = "Relance service : {$r['numero_commande']}";
            $chk = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE role_destinataire = 'serveur' AND titre = ? AND est_lu = 0");
            $chk->execute([$titre]);
            if ((int)$chk->fetchColumn() === 0) {
                $pdo->prepare("
                    INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                    VALUES ('serveur', ?, ?, ?, ?, 'service', 'warning')
                ")->execute([
                    $titre,
                    "La commande {$r['numero_commande']} (Table n°{$r['table_numero']}) attend d'être servie depuis {$r['min_attente']} min !",
                    (int)$r['commande_id'],
                    (int)$r['table_numero']
                ]);
            }

            // Escalade au gérant après 2x le délai
            if ((int)$r['min_attente'] >= ($relanceMin * 2)) {
                $titreG = "Escalade service : {$r['numero_commande']}";
                $chkG = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE role_destinataire = 'gerant' AND titre = ? AND est_lu = 0");
                $chkG->execute([$titreG]);
                if ((int)$chkG->fetchColumn() === 0) {
                    $pdo->prepare("
                        INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                        VALUES ('gerant', ?, ?, ?, ?, 'service', 'danger')
                    ")->execute([
                        $titreG,
                        "Plat prêt non servi depuis {$r['min_attente']} min : {$r['numero_commande']} (Table n°{$r['table_numero']}).",
                        (int)$r['commande_id'],
                        (int)$r['table_numero']
                    ]);
                }
            }
        }

        // Alertes d'inactivité après service (> 90 min)
        $stmtInact = $pdo->prepare("
            SELECT s.id AS session_id, t.id AS table_id, t.numero AS table_numero,
                   TIMESTAMPDIFF(MINUTE, s.derniere_activite, NOW()) AS min_inactivite
            FROM session_table s
            JOIN table_resto t ON t.id = s.table_resto_id
            WHERE s.etat = 'active'
              AND TIMESTAMPDIFF(MINUTE, s.derniere_activite, NOW()) >= ?
              AND NOT EXISTS (
                  SELECT 1 FROM commande c
                  WHERE c.session_id = s.id AND c.statut IN ('en_attente', 'en_preparation', 'prete')
              )
        ");
        $stmtInact->execute([$inactiviteMin]);
        $inactives = $stmtInact->fetchAll();

        foreach ($inactives as $in) {
            $titreIn = "Table {$in['table_numero']} : vérifier si terminée";
            $chkIn = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE role_destinataire = 'serveur' AND titre = ? AND est_lu = 0");
            $chkIn->execute([$titreIn]);
            if ((int)$chkIn->fetchColumn() === 0) {
                $pdo->prepare("
                    INSERT INTO notification (role_destinataire, titre, message, table_numero, lien, type)
                    VALUES ('serveur', ?, ?, ?, 'service', 'info')
                ")->execute([
                    $titreIn,
                    "Table n°{$in['table_numero']} inactive depuis {$in['min_inactivite']} min après le dernier service.",
                    (int)$in['table_numero']
                ]);
            }
        }

        // Rappels tables bleues ('cleaning') > 15 min (serveur puis gérant)
        $stmtClean = $pdo->prepare("
            SELECT t.id AS table_id, t.numero AS table_numero,
                   TIMESTAMPDIFF(MINUTE, COALESCE(MAX(s.terminee_a), NOW()), NOW()) AS min_attente_nettoyage
            FROM table_resto t
            LEFT JOIN session_table s ON s.table_resto_id = t.id AND s.etat = 'terminee'
            WHERE t.statut = 'cleaning' AND t.actif = 1
            GROUP BY t.id, t.numero
            HAVING min_attente_nettoyage >= ?
        ");
        $stmtClean->execute([$rappelNettoyageMin]);
        $cleanReminders = $stmtClean->fetchAll();

        foreach ($cleanReminders as $cl) {
            $titreCl = "Rappel nettoyage : Table {$cl['table_numero']}";
            $chkCl = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE role_destinataire = 'serveur' AND titre = ? AND est_lu = 0");
            $chkCl->execute([$titreCl]);
            if ((int)$chkCl->fetchColumn() === 0) {
                $pdo->prepare("
                    INSERT INTO notification (role_destinataire, titre, message, table_numero, lien, type)
                    VALUES ('serveur', ?, ?, ?, 'service', 'warning')
                ")->execute([
                    $titreCl,
                    "La Table n°{$cl['table_numero']} attend d'être débarrassée depuis {$cl['min_attente_nettoyage']} min.",
                    (int)$cl['table_numero']
                ]);
            }
            if ((int)$cl['min_attente_nettoyage'] >= ($rappelNettoyageMin * 2)) {
                $titreClG = "Table à nettoyer en retard : Table {$cl['table_numero']}";
                $chkClG = $pdo->prepare("SELECT COUNT(*) FROM notification WHERE role_destinataire = 'gerant' AND titre = ? AND est_lu = 0");
                $chkClG->execute([$titreClG]);
                if ((int)$chkClG->fetchColumn() === 0) {
                    $pdo->prepare("
                        INSERT INTO notification (role_destinataire, titre, message, table_numero, lien, type)
                        VALUES ('gerant', ?, ?, ?, 'service', 'danger')
                    ")->execute([
                        $titreClG,
                        "Table n°{$cl['table_numero']} en attente de nettoyage depuis {$cl['min_attente_nettoyage']} min.",
                        (int)$cl['table_numero']
                    ]);
                }
            }
        }

        return [
            'relances'       => $relances,
            'inactives'      => $inactives,
            'nettoyage_retard' => $cleanReminders,
        ];
    }

    /**
     * 5. Données épurées pour l'écran Serveur (plats prêts, appels, tables à nettoyer, inactivité)
     */
    public static function getTableauDeBordServeur(): array
    {
        $pdo = Database::getPdo();
        $alertes = self::verifierRelancesEtInactivite();

        $platsPrets = $pdo->query("
            SELECT lc.id AS line_id, lc.commande_id, lc.poste, lc.quantite,
                   COALESCE(lc.nom_plat_copie, p.nom) AS nom_plat,
                   c.numero_commande, t.numero AS table_numero, t.zone,
                   TIMESTAMPDIFF(MINUTE, COALESCE(c.date_prete, c.date_creation), NOW()) AS min_attente
            FROM ligne_commande lc
            JOIN commande c ON c.id = lc.commande_id
            JOIN table_resto t ON t.id = c.table_resto_id
            JOIN plat p ON p.id = lc.plat_id
            WHERE lc.statut_ligne = 'prete'
              AND c.statut_paiement = 'paye'
            ORDER BY c.date_prete ASC, lc.id ASC
        ")->fetchAll();

        $appels = AppelServeur::listerEnAttente();

        $tablesANettoyer = $pdo->query("
            SELECT id, code_table, numero, capacite, zone
            FROM table_resto
            WHERE statut = 'cleaning' AND actif = 1
            ORDER BY numero ASC
        ")->fetchAll();

        return [
            'plats_prets'        => $platsPrets,
            'appels'             => $appels,
            'tables_a_nettoyer'  => $tablesANettoyer,
            'alertes_inactivite' => $alertes['inactives'],
            'relances'           => $alertes['relances'],
        ];
    }

    /**
     * 6. Fin de repas par le client : sondage, facture récapitulative de session,
     *    passage de la table à 'cleaning' (à débarrasser) puis notification serveur.
     */
    public static function terminerRepas(string $sessionToken, ?int $noteSatisfaction = null): array
    {
        $session = SessionTable::trouverParJeton($sessionToken);
        if (!$session) {
            throw new Exception("Session introuvable.", 404);
        }

        if ($noteSatisfaction !== null) {
            $noteSatisfaction = max(1, min(5, $noteSatisfaction));
        }

        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $sessionId = (int)$session['id'];
            $tableId   = (int)$session['table_resto_id'];
            $tableNum  = (int)$session['table_numero'];

            // Total des commandes payées de la session pour la facture récapitulative
            $stmtTot = $pdo->prepare("
                SELECT COUNT(*) AS nb_cmd, COALESCE(SUM(total), 0) AS total_session
                FROM commande
                WHERE session_id = ? AND statut_paiement = 'paye'
            ");
            $stmtTot->execute([$sessionId]);
            $recap = $stmtTot->fetch();

            $pdo->prepare("
                UPDATE session_table
                SET etat = 'terminee',
                    note_satisfaction = COALESCE(?, note_satisfaction),
                    terminee_a = NOW()
                WHERE id = ?
            ")->execute([$noteSatisfaction, $sessionId]);

            // Passer la table au statut 'cleaning' (à débarrasser / nettoyer)
            $pdo->prepare("UPDATE table_resto SET statut = 'cleaning' WHERE id = ?")->execute([$tableId]);
            RestaurantTable::incrementRoomVersion();

            // Notifier les serveurs pour le débarrassage
            $pdo->prepare("
                INSERT INTO notification (role_destinataire, titre, message, table_numero, lien, type)
                VALUES ('serveur', 'Table à débarrasser', ?, ?, 'serveur', 'info')
            ")->execute([
                "La Table n°{$tableNum} a terminé son repas et doit être nettoyée.",
                $tableNum
            ]);

            $pdo->commit();

            return [
                'success'           => true,
                'session_id'        => $sessionId,
                'table_id'          => $tableId,
                'table_numero'      => $tableNum,
                'statut_table'      => 'cleaning',
                'note_satisfaction' => $noteSatisfaction,
                'nb_commandes'      => (int)($recap['nb_cmd'] ?? 0),
                'total_recap'       => (float)($recap['total_session'] ?? 0),
                'numero_recap'      => 'RECAP-' . date('Ymd') . '-' . str_pad((string)$sessionId, 4, '0', STR_PAD_LEFT),
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 7. Validation du nettoyage par le serveur : table 'cleaning' -> 'free' (verte !)
     */
    public static function validerNettoyageTable(int $tableId, int $serveurId): array
    {
        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("SELECT id, numero, statut FROM table_resto WHERE id = ? FOR UPDATE");
            $stmt->execute([$tableId]);
            $t = $stmt->fetch();

            if (!$t) {
                $pdo->rollBack();
                throw new Exception("Table introuvable.", 404);
            }

            $pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?")->execute([$tableId]);
            // Invalider l'ancien jeton de session terminée pour empêcher toute réouverture (Section 3.3 & 7.8)
            $pdo->prepare("
                UPDATE session_table
                SET jeton_session = CONCAT('CLOSED-', id, '-', SUBSTRING(jeton_session, 1, 16)),
                    terminee_a = COALESCE(terminee_a, NOW())
                WHERE table_resto_id = ? AND etat = 'terminee' AND jeton_session NOT LIKE 'CLOSED-%'
            ")->execute([$tableId]);
            RestaurantTable::incrementRoomVersion();

            $pdo->prepare("
                INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
                VALUES (?, 'table_nettoyee', 'table_resto', ?, ?, ?)
            ")->execute([
                $serveurId,
                $tableId,
                "Table n°{$t['numero']} nettoyée et remise en statut Libre.",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $pdo->commit();

            return [
                'success'      => true,
                'table_id'     => $tableId,
                'table_numero' => (int)$t['numero'],
                'statut_table' => 'free',
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 8. Prendre en charge une commande en cuisine (en_attente -> en_preparation)
     */
    public static function demarrerPreparation(int $commandeId, ?int $cuisinierId = null): array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            UPDATE commande
            SET statut = 'en_preparation',
                cuisinier_id = COALESCE(cuisinier_id, ?),
                date_debut_prep = COALESCE(date_debut_prep, NOW())
            WHERE id = ? AND statut_paiement = 'paye' AND statut = 'en_attente'
        ");
        $stmt->execute([$cuisinierId, $commandeId]);

        return [
            'success'     => true,
            'commande_id' => $commandeId,
            'statut'      => 'en_preparation',
        ];
    }

    /**
     * 9. Signaler un plat épuisé depuis la cuisine :
     *    - Retire le plat du menu client (disponible = 0)
     *    - Alerte le gérant et la session client concernée (pour remplacement ou remboursement partiel)
     */
    public static function marquerPlatEpuise(int $platId, ?int $lineId = null, ?int $cuisinierId = null): array
    {
        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmtPlat = $pdo->prepare("SELECT id, nom FROM plat WHERE id = ? FOR UPDATE");
            $stmtPlat->execute([$platId]);
            $plat = $stmtPlat->fetch();

            if (!$plat) {
                $pdo->rollBack();
                throw new Exception("Plat introuvable.", 404);
            }

            $pdo->prepare("UPDATE plat SET disponible = 0 WHERE id = ?")->execute([$platId]);

            $tableNum = null;
            $commandeId = null;
            if ($lineId && $lineId > 0) {
                $stmtLine = $pdo->prepare("
                    SELECT lc.id, lc.commande_id, c.numero_commande, t.numero AS table_numero
                    FROM ligne_commande lc
                    JOIN commande c ON c.id = lc.commande_id
                    JOIN table_resto t ON t.id = c.table_resto_id
                    WHERE lc.id = ?
                ");
                $stmtLine->execute([$lineId]);
                $l = $stmtLine->fetch();
                if ($l) {
                    $commandeId = (int)$l['commande_id'];
                    $tableNum   = (int)$l['table_numero'];
                }
            }

            $msgGerant = "Le plat « {$plat['nom']} » a été marqué ÉPUISÉ par la cuisine"
                . ($tableNum ? " (impacte Table n°{$tableNum}, ligne #{$lineId})." : ".");
            $pdo->prepare("
                INSERT INTO notification (role_destinataire, titre, message, commande_id, table_numero, lien, type)
                VALUES ('gerant', 'Plat épuisé signalé', ?, ?, ?, 'caisse', 'danger')
            ")->execute([$msgGerant, $commandeId, $tableNum]);

            $pdo->prepare("
                INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
                VALUES (?, 'plat_epuise', 'plat', ?, ?, ?)
            ")->execute([
                $cuisinierId,
                $platId,
                $msgGerant,
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            RestaurantTable::incrementRoomVersion();
            $pdo->commit();

            return [
                'success'     => true,
                'plat_id'     => $platId,
                'plat_nom'    => $plat['nom'],
                'line_id'     => $lineId,
                'commande_id' => $commandeId,
                'table_numero'=> $tableNum,
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * 10. Clôture d'une session inactive par le serveur (Section 7.7)
     */
    public static function cloturerSessionServeur(int $sessionId, int $serveurId): array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("SELECT jeton_session, table_resto_id FROM session_table WHERE id = ? AND etat = 'active' LIMIT 1");
        $stmt->execute([$sessionId]);
        $s = $stmt->fetch();
        if (!$s) {
            throw new Exception("Session active introuvable.", 404);
        }

        $res = self::terminerRepas((string)$s['jeton_session'], null);
        $pdo->prepare("
            INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
            VALUES (?, 'cloture_inactivite_serveur', 'session_table', ?, ?, ?)
        ")->execute([
            $serveurId,
            $sessionId,
            "Session #{$sessionId} clôturée pour inactivité par le serveur.",
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
        return $res;
    }
}
