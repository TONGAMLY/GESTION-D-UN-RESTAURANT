<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER — MODÈLE TABLE & PLAN DE SALLE (TABLE 'table_resto')
 */
class RestaurantTable
{
    /**
     * Métadonnées officielles DineManager v2 des 5 statuts de table (Source de vérité unique)
     * free = Vert | assigning = Orange | occupied = Rouge | cleaning = Bleu | out_of_service = Gris
     */
    public const STATUS_METADATA = [
        'free' => [
            'label' => 'Libre',
            'color' => '#16A34A', // Vert
            'bg'    => '#ECFDF5',
            'text'  => '#166534',
            'icon'  => 'bi-check-circle-fill',
            'badge' => 'success'
        ],
        'assigning' => [
            'label' => 'Attribution en cours',
            'color' => '#EA580C', // Orange
            'bg'    => '#FFF7ED',
            'text'  => '#9A3412',
            'icon'  => 'bi-hourglass-split',
            'badge' => 'warning'
        ],
        'occupied' => [
            'label' => 'Occupée',
            'color' => '#DC2626', // Rouge
            'bg'    => '#FEF2F2',
            'text'  => '#991B1B',
            'icon'  => 'bi-person-fill',
            'badge' => 'danger'
        ],
        'cleaning' => [
            'label' => 'À nettoyer',
            'color' => '#2563EB', // Bleu
            'bg'    => '#EFF6FF',
            'text'  => '#1E40AF',
            'icon'  => 'bi-brush-fill',
            'badge' => 'primary'
        ],
        'out_of_service' => [
            'label' => 'Hors service',
            'color' => '#6B7280', // Gris
            'bg'    => '#F3F4F6',
            'text'  => '#374151',
            'icon'  => 'bi-slash-circle-fill',
            'badge' => 'secondary'
        ]
    ];

    /**
     * Récupère la version actuelle du plan de salle (entier incrémental)
     */
    public static function getRoomVersion(): int
    {
        $pdo = Database::getPdo();
        try {
            $stmt = $pdo->prepare("SELECT valeur FROM parametre WHERE cle = 'version_salle' LIMIT 1");
            $stmt->execute();
            $val = $stmt->fetchColumn();
            if ($val === false || $val === null) {
                $pdo->exec("INSERT INTO parametre (cle, valeur) VALUES ('version_salle', '1') ON DUPLICATE KEY UPDATE valeur = valeur");
                return 1;
            }
            return (int)$val;
        } catch (Exception $e) {
            return 1;
        }
    }

    /**
     * Incrémente le compteur de version de la salle
     */
    public static function incrementRoomVersion(): int
    {
        $pdo = Database::getPdo();
        try {
            $stmt = $pdo->prepare("
                INSERT INTO parametre (cle, valeur) VALUES ('version_salle', '1')
                ON DUPLICATE KEY UPDATE valeur = CAST(valeur AS UNSIGNED) + 1
            ");
            $stmt->execute();
            return self::getRoomVersion();
        } catch (Exception $e) {
            return 1;
        }
    }

    /**
     * Expiration paresseuse (lazy expiration) des sessions et tables échues.
     * Idempotente : exécutée à chaque requête de vérification de l'état de la salle.
     */
    public static function runLazyExpiration(): int
    {
        $pdo = Database::getPdo();
        $totalModified = 0;

        try {
            // 1. Expirer les sessions échues uniquement si aucun paiement n'est en cours (Section 8.2 & Critère 4)
            $stmtSessions = $pdo->prepare("
                UPDATE session_table 
                SET etat = 'expiree', terminee_a = NOW()
                WHERE etat = 'ouverte'
                  AND expire_a < NOW()
            ");
            $stmtSessions->execute();
            $totalModified += $stmtSessions->rowCount();

            // 2. Libérer automatiquement les tables dont le statut est 'assigning' si leur session est échue
            $stmtTables = $pdo->prepare("
                UPDATE table_resto t
                JOIN session_table s ON s.table_resto_id = t.id
                SET t.statut = 'free'
                WHERE t.statut = 'assigning'
                  AND s.etat IN ('expiree', 'terminee')
            ");
            $stmtTables->execute();
            $totalModified += $stmtTables->rowCount();

            // 3. Libérer les tables en 'assigning' orphelines (aucune session active/ouverte)
            $stmtOrphan = $pdo->prepare("
                UPDATE table_resto t
                SET t.statut = 'free'
                WHERE t.statut = 'assigning'
                  AND NOT EXISTS (
                      SELECT 1 FROM session_table s 
                      WHERE s.table_resto_id = t.id 
                        AND s.etat IN ('ouverte', 'paiement_en_cours', 'active')
                  )
            ");
            $stmtOrphan->execute();
            $totalModified += $stmtOrphan->rowCount();

            // 4. Expirer automatiquement les paiements espèces > plafond_especes_min (Section 7.4B)
            $plafondEspecesMin = SessionTable::getParametreInt('plafond_especes_min', 5);
            if ($plafondEspecesMin > 0) {
                $stmtExpiredCash = $pdo->prepare("
                    SELECT p.id AS paiement_id, p.commande_id, p.session_id
                    FROM paiement p
                    JOIN commande c ON c.id = p.commande_id
                    WHERE p.methode = 'especes'
                      AND p.statut = 'initie'
                      AND c.statut_paiement = 'attente_especes'
                      AND TIMESTAMPDIFF(MINUTE, p.cree_a, NOW()) >= ?
                ");
                $stmtExpiredCash->execute([$plafondEspecesMin]);
                foreach ($stmtExpiredCash->fetchAll() as $ec) {
                    $pdo->prepare("UPDATE paiement SET statut = 'echoue' WHERE id = ?")->execute([(int)$ec['paiement_id']]);
                    $pdo->prepare("UPDATE commande SET statut_paiement = 'annule', statut = 'annulee', motif_annulation = 'Délai encaissement espèces dépassé' WHERE id = ?")
                        ->execute([(int)$ec['commande_id']]);
                    if (!empty($ec['session_id'])) {
                        $pdo->prepare("
                            UPDATE session_table
                            SET etat = IF(expire_a > NOW(), 'ouverte', 'expiree'),
                                paiement_en_cours_jusqu_a = NULL
                            WHERE id = ? AND etat = 'paiement_en_cours'
                        ")->execute([(int)$ec['session_id']]);
                    }
                    $totalModified++;
                }
            }

            // 5. Purge RGPD des coordonnées client sur les sessions clôturées > 24h (Section 12.6)
            $pdo->exec("
                UPDATE session_table
                SET email_client = NULL, telephone_client = NULL
                WHERE etat IN ('terminee', 'expiree')
                  AND terminee_a IS NOT NULL
                  AND terminee_a < DATE_SUB(NOW(), INTERVAL 24 HOUR)
                  AND (email_client IS NOT NULL OR telephone_client IS NOT NULL)
            ");

            // Si au moins un changement d'état est survenu, incrémenter la version de salle
            if ($totalModified > 0) {
                self::incrementRoomVersion();
            }
        } catch (Exception $e) {
            // Tolérance si la table session_table n'existe pas encore sur une base v1 non migrée
            error_log('[RestaurantTable::runLazyExpiration] ' . $e->getMessage());
        }

        return $totalModified;
    }

    /**
     * Point d'accès JSON etat-salle :
     * Réponse ultra-légère (< 200 octets) si la version est identique,
     * ou liste complète des tables avec statuts, couleurs, icônes et coordonnées.
     */
    public static function getRoomState(int $sinceVersion = 0): array
    {
        // Expiration paresseuse automatique à chaque appel
        self::runLazyExpiration();

        $currentVersion = self::getRoomVersion();

        // Réponse sans modification si la version reçue correspond à la version courante
        if ($sinceVersion > 0 && $sinceVersion === $currentVersion) {
            return [
                'modifie' => false,
                'version' => $currentVersion
            ];
        }

        $pdo = Database::getPdo();
        $hasCoords = false;
        try {
            $chkCoords = $pdo->query("SHOW COLUMNS FROM table_resto LIKE 'pos_x'")->fetch();
            $hasCoords = !empty($chkCoords);
        } catch (Exception $e) {
            $hasCoords = false;
        }

        $coordSelect = $hasCoords 
            ? 't.pos_x, t.pos_y, t.pos_z, t.rotation_y, t.largeur, t.profondeur,'
            : '0.00 AS pos_x, 0.00 AS pos_y, 0.00 AS pos_z, 0.00 AS rotation_y, 1.00 AS largeur, 1.00 AS profondeur,';

        $hasSessionTable = false;
        try {
            $chkSession = $pdo->query("SHOW TABLES LIKE 'session_table'")->fetch();
            $hasSessionTable = !empty($chkSession);
        } catch (Exception $e) {
            $hasSessionTable = false;
        }

        if ($hasSessionTable) {
            $sql = "
                SELECT t.id, t.code_table, t.numero, t.capacite, t.forme, 
                       " . (self::hasZoneColumn() ? 't.zone,' : "'Salle Principale' AS zone,") . "
                       t.statut,
                       $coordSelect
                       s.id AS session_id, s.etat AS session_etat, s.expire_a AS session_expire_a,
                       TIMESTAMPDIFF(SECOND, NOW(), s.expire_a) AS session_temps_restant
                FROM table_resto t
                LEFT JOIN session_table s ON s.table_resto_id = t.id 
                     AND s.etat IN ('ouverte', 'paiement_en_cours', 'active')
                WHERE t.actif = 1
                ORDER BY t.numero ASC
            ";
        } else {
            $sql = "
                SELECT t.id, t.code_table, t.numero, t.capacite, t.forme,
                       " . (self::hasZoneColumn() ? 't.zone,' : "'Salle Principale' AS zone,") . "
                       t.statut,
                       $coordSelect
                       NULL AS session_id, NULL AS session_etat, NULL AS session_expire_a, NULL AS session_temps_restant
                FROM table_resto t
                WHERE t.actif = 1
                ORDER BY t.numero ASC
            ";
        }

        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll();

        $tables = [];
        foreach ($rows as $r) {
            $st = $r['statut'] ?? 'free';
            if ($st === 'ready') {
                $st = 'occupied';
            }
            $meta = self::STATUS_METADATA[$st] ?? [
                'label' => ucfirst($st),
                'color' => '#6B7280',
                'icon'  => 'bi-question-circle',
                'badge' => 'secondary'
            ];

            $tables[] = [
                'id'         => (int)$r['id'],
                'code'       => $r['code_table'],
                'numero'     => (int)$r['numero'],
                'capacite'   => (int)$r['capacite'],
                'forme'      => $r['forme'] ?? 'carree',
                'zone'       => $r['zone'] ?? 'Salle Principale',
                'statut'     => $st,
                'couleur'    => $meta['color'],
                'libelle'    => $meta['label'],
                'icone'      => $meta['icon'],
                'pos_x'      => isset($r['pos_x']) ? (float)$r['pos_x'] : 0.0,
                'pos_y'      => isset($r['pos_y']) ? (float)$r['pos_y'] : 0.0,
                'pos_z'      => isset($r['pos_z']) ? (float)$r['pos_z'] : 0.0,
                'rotation_y' => isset($r['rotation_y']) ? (float)$r['rotation_y'] : 0.0,
                'largeur'    => isset($r['largeur']) ? (float)$r['largeur'] : 1.0,
                'profondeur' => isset($r['profondeur']) ? (float)$r['profondeur'] : 1.0,
                'session'    => !empty($r['session_id']) ? [
                    'id'                 => (int)$r['session_id'],
                    'etat'               => $r['session_etat'],
                    'expire_a'           => $r['session_expire_a'],
                    'secondes_restantes' => max(0, (int)$r['session_temps_restant'])
                ] : null
            ];
        }

        $freeCount = count(array_filter($tables, fn($t) => $t['statut'] === 'free'));
        $tempsAttenteEstime = null;
        if ($freeCount === 0 && $hasSessionTable) {
            try {
                // Estimation basée sur l'ancienneté des sessions actives les plus anciennes
                $oldestMin = (int)$pdo->query("
                    SELECT COALESCE(MAX(TIMESTAMPDIFF(MINUTE, cree_a, NOW())), 0)
                    FROM session_table
                    WHERE etat IN ('ouverte', 'paiement_en_cours', 'active')
                ")->fetchColumn();
                $tempsAttenteEstime = max(5, 45 - min(40, $oldestMin));
            } catch (Exception $e) {
                $tempsAttenteEstime = 15;
            }
        }

        return [
            'modifie'                  => true,
            'version'                  => $currentVersion,
            'timestamp'                => time(),
            'heure_serveur'            => date('c'),
            'tables_libres_count'      => $freeCount,
            'temps_attente_estime_min' => $tempsAttenteEstime,
            'status_metadata'          => self::STATUS_METADATA,
            'tables'                   => $tables
        ];
    }
    /**
     * Vérifie la présence de la colonne facultative `zone`
     */
    public static function hasZoneColumn(): bool
    {
        $pdo = Database::getPdo();
        try {
            $colCheck = $pdo->query("SHOW COLUMNS FROM table_resto LIKE 'zone'")->fetch();
            return !empty($colCheck);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Liste toutes les tables actives avec l'état de la commande en cours
     */
    public static function getAll(): array
    {
        $pdo = Database::getPdo();
        $hasZoneCol = self::hasZoneColumn();
        $zoneSelect = $hasZoneCol ? 't.zone,' : "'Salle Principale' AS zone,";

        $sql = "
            SELECT t.*, 
                   $zoneSelect
                   c.id AS active_order_id,
                   c.numero_commande AS active_order_num,
                   c.statut AS order_statut,
                   c.total AS order_total,
                   c.serveur_id AS active_serveur_id,
                   u.nom_complet AS serveur_nom,
                   (SELECT COUNT(*) FROM ligne_commande lc WHERE lc.commande_id = c.id) AS items_count
            FROM table_resto t
            LEFT JOIN commande c ON c.table_resto_id = t.id AND c.statut NOT IN ('payee', 'annulee')
            LEFT JOIN utilisateur u ON c.serveur_id = u.id
            WHERE t.actif = 1
            ORDER BY t.numero ASC
        ";
        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll();

        return array_map(function ($r) {
            return [
                'id'              => $r['code_table'],
                'dbId'            => (int)$r['id'],
                'number'          => (int)$r['numero'],
                'capacity'        => (int)$r['capacite'],
                'shape'           => $r['forme'] ?? ('cap-' . $r['capacite']),
                'zone'            => $r['zone'] ?? 'Salle Principale',
                'status'          => $r['statut'], // 'free', 'occupied', 'ready'
                'activeOrderId'   => $r['active_order_id'] ? ('cmd-' . $r['active_order_id']) : null,
                'activeOrderDbId' => $r['active_order_id'] ? (int)$r['active_order_id'] : null,
                'activeOrderNum'  => $r['active_order_num'] ?? null,
                'orderStatus'     => $r['order_statut'] ?? null,
                'orderTotal'      => $r['order_total'] ? (float)$r['order_total'] : 0,
                'serverId'        => $r['active_serveur_id'] ? (int)$r['active_serveur_id'] : null,
                'serverName'      => $r['serveur_nom'] ?? 'Serveur DineManager',
                'itemsCount'      => (int)($r['items_count'] ?? 0)
            ];
        }, $rows);
    }

    /**
     * Recherche une table par code_table ou numéro
     */
    public static function findByCodeOrNumber(string $code, int $number = 0): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare('SELECT id, code_table, numero FROM table_resto WHERE code_table = ? OR numero = ? LIMIT 1');
        $stmt->execute([$code, $number]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Crée ou met à jour une table
     */
    public static function save(array $input): array
    {
        $pdo = Database::getPdo();
        $hasZoneCol = self::hasZoneColumn();

        $tableIdCode = trim((string)($input['id'] ?? ''));
        $number = (int)($input['number'] ?? $input['numero'] ?? 0);
        $capacity = max(1, (int)($input['capacity'] ?? $input['capacite'] ?? 4));
        $shape = trim((string)($input['shape'] ?? $input['forme'] ?? 'carree'));
        $zone = trim((string)($input['zone'] ?? 'Salle Principale'));
        $status = trim((string)($input['status'] ?? $input['statut'] ?? 'free'));

        $validStatuses = array_keys(self::STATUS_METADATA);
        if ($status === 'ready') {
            $status = 'occupied';
        }
        if (!in_array($status, $validStatuses, true)) {
            $status = 'free';
        }

        if ($number <= 0) {
            throw new Exception('Le numéro de table doit être un entier supérieur à 0.', 400);
        }

        $existing = self::findByCodeOrNumber($tableIdCode, $number);

        if ($existing) {
            if ($hasZoneCol) {
                $upd = $pdo->prepare('UPDATE table_resto SET numero = ?, capacite = ?, forme = ?, zone = ?, statut = ?, actif = 1 WHERE id = ?');
                $upd->execute([$number, $capacity, $shape, $zone, $status, $existing['id']]);
            } else {
                $upd = $pdo->prepare('UPDATE table_resto SET numero = ?, capacite = ?, forme = ?, statut = ?, actif = 1 WHERE id = ?');
                $upd->execute([$number, $capacity, $shape, $status, $existing['id']]);
            }
            self::incrementRoomVersion();

            return [
                'id'       => $existing['code_table'],
                'number'   => $number,
                'capacity' => $capacity,
                'status'   => $status,
                'message'  => "Table {$number} mise à jour avec succès."
            ];
        }

        $newCode = !empty($tableIdCode) ? $tableIdCode : ('T' . $number);
        if ($hasZoneCol) {
            $ins = $pdo->prepare('INSERT INTO table_resto (code_table, numero, capacite, forme, zone, statut, actif) VALUES (?, ?, ?, ?, ?, ?, 1)');
            $ins->execute([$newCode, $number, $capacity, $shape, $zone, $status]);
        } else {
            $ins = $pdo->prepare('INSERT INTO table_resto (code_table, numero, capacite, forme, statut, actif) VALUES (?, ?, ?, ?, ?, 1)');
            $ins->execute([$newCode, $number, $capacity, $shape, $status]);
        }
        self::incrementRoomVersion();

        return [
            'id'       => $newCode,
            'number'   => $number,
            'capacity' => $capacity,
            'status'   => $status,
            'message'  => "Table {$number} ajoutée au plan de salle."
        ];
    }

    /**
     * Désactive (soft delete) une table si aucune commande active n'est en cours
     */
    public static function delete(string $tableCode, int $tableNum = 0): int
    {
        $pdo = Database::getPdo();
        $table = self::findByCodeOrNumber($tableCode, $tableNum ?: (int)$tableCode);

        if (!$table) {
            throw new Exception('Table introuvable.', 404);
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM commande WHERE table_resto_id = ? AND statut NOT IN ('payee', 'annulee')");
        $chk->execute([$table['id']]);
        if ($chk->fetchColumn() > 0) {
            throw new Exception("Impossible de supprimer la Table {$table['numero']} : une commande est actuellement en cours.", 409);
        }

        $del = $pdo->prepare('UPDATE table_resto SET actif = 0 WHERE id = ?');
        $del->execute([$table['id']]);
        self::incrementRoomVersion();

        return (int)$table['numero'];
    }

    /**
     * Met à jour le statut d'une table parmi les 5 statuts v2 :
     * 'free', 'assigning', 'occupied', 'cleaning', 'out_of_service'
     */
    public static function updateStatus(string $tableCode, string $newStatus): void
    {
        if ($newStatus === 'ready') {
            $newStatus = 'occupied';
        }

        $allowed = array_keys(self::STATUS_METADATA);
        if (empty($tableCode) || !in_array($newStatus, $allowed, true)) {
            throw new Exception("Statut de table invalide : '$newStatus'. Attendus : " . implode(', ', $allowed), 400);
        }

        $pdo = Database::getPdo();
        if ($newStatus === 'out_of_service') {
            $chkSess = $pdo->prepare("
                SELECT COUNT(*) FROM session_table s
                JOIN table_resto t ON t.id = s.table_resto_id
                WHERE (t.code_table = ? OR t.numero = ?)
                  AND s.etat IN ('ouverte', 'paiement_en_cours', 'active')
            ");
            $chkSess->execute([$tableCode, (int)$tableCode]);
            if ((int)$chkSess->fetchColumn() > 0) {
                throw new Exception("Impossible de mettre cette table hors service : une session client est active.", 409);
            }
        }

        $stmt = $pdo->prepare('UPDATE table_resto SET statut = ? WHERE code_table = ? OR numero = ?');
        $stmt->execute([$newStatus, $tableCode, (int)$tableCode]);

        self::incrementRoomVersion();
    }

    /**
     * Libération forcée d'une table par le gérant (Section 5.2 & 7.8) avec motif obligatoire
     */
    public static function libererForcee(int $tableId, int $gerantId, string $motif): array
    {
        $cleanMotif = trim($motif);
        if ($cleanMotif === '') {
            throw new Exception("Un motif explicite est obligatoire pour forcer la libération d'une table.", 400);
        }

        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmtT = $pdo->prepare("SELECT id, numero, statut FROM table_resto WHERE id = ? FOR UPDATE");
            $stmtT->execute([$tableId]);
            $table = $stmtT->fetch();
            if (!$table) {
                $pdo->rollBack();
                throw new Exception("Table introuvable.", 404);
            }

            // Clôturer les sessions actives ou ouvertes sur cette table
            $pdo->prepare("
                UPDATE session_table
                SET etat = 'terminee',
                    terminee_a = NOW(),
                    paiement_en_cours_jusqu_a = NULL,
                    jeton_session = CONCAT('FORCED-', id, '-', SUBSTRING(jeton_session, 1, 16))
                WHERE table_resto_id = ? AND etat IN ('ouverte', 'paiement_en_cours', 'active')
            ")->execute([$tableId]);

            // Annuler les commandes non payées ou non servies en cours
            $pdo->prepare("
                UPDATE commande
                SET statut_paiement = IF(statut_paiement IN ('brouillon', 'paiement_en_cours', 'attente_especes'), 'annule', statut_paiement),
                    statut = IF(statut != 'servie', 'annulee', statut),
                    motif_annulation = COALESCE(motif_annulation, ?)
                WHERE table_resto_id = ? AND statut NOT IN ('servie', 'annulee')
            ")->execute(["Libération forcée : {$cleanMotif}", $tableId]);

            $pdo->prepare("UPDATE paiement p JOIN commande c ON c.id = p.commande_id SET p.statut = 'echoue' WHERE c.table_resto_id = ? AND p.statut = 'initie'")
                ->execute([$tableId]);

            $pdo->prepare("UPDATE table_resto SET statut = 'free' WHERE id = ?")->execute([$tableId]);
            self::incrementRoomVersion();

            $pdo->prepare("
                INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
                VALUES (?, 'liberation_forcee_table', 'table_resto', ?, ?, ?)
            ")->execute([
                $gerantId,
                $tableId,
                "Libération forcée de la Table n°{$table['numero']} (ancien statut : {$table['statut']}). Motif : {$cleanMotif}",
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
            ]);

            $pdo->commit();

            return [
                'success'      => true,
                'table_id'     => $tableId,
                'table_numero' => (int)$table['numero'],
                'statut'       => 'free',
                'motif'        => $cleanMotif,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
