<?php

namespace App\Models;

use App\Core\Database;
use Exception;

/**
 * DINEMANAGER v2 — MODÈLE SESSION TABLE (TABLE 'session_table')
 * Gère le cycle de vie de la session client :
 * - Attribution atomique (anti-concurrence Critère 1)
 * - Décompte de la minuterie (Critère 3)
 * - Alerte 3 minutes et prolongation unique (Critère 14)
 * - Expiration et reverrouillage de la tablette
 */
class SessionTable
{
    /**
     * Lit la valeur brute d'un paramètre (NULL si absent ou vide)
     */
    public static function getParametreRaw(string $cle): ?string
    {
        $pdo = Database::getPdo();
        try {
            $stmt = $pdo->prepare("SELECT valeur FROM parametre WHERE cle = ? LIMIT 1");
            $stmt->execute([$cle]);
            $val = $stmt->fetchColumn();
            if ($val === false || $val === null) {
                return null;
            }
            $trimmed = trim((string)$val);
            return $trimmed === '' ? null : $trimmed;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Lit la valeur d'un paramètre numérique avec valeur de secours
     */
    public static function getParametreInt(string $cle, int $default): int
    {
        $raw = self::getParametreRaw($cle);
        return $raw !== null ? (int)$raw : $default;
    }

    /**
     * ATTRIBUTION ATOMIQUE D'UNE TABLE (CRITÈRE 1 & 2)
     * Verrouille la table avec SELECT ... FOR UPDATE au sein d'une transaction.
     * Si deux clients cliquent simultanément sur la même table, le second reçoit une exception 409.
     *
     * @param int    $tableId ID numérique de la table dans table_resto
     * @param string $langue  'fr' ou 'en'
     * @return array Informations de la session créée et de la table
     * @throws Exception Si la table n'est pas libre ou introuvable
     */
    public static function attribuerTable(int $tableId, string $langue = 'fr'): array
    {
        if ($tableId <= 0) {
            throw new Exception("Identifiant de table invalide.", 400);
        }

        $langue = in_array(strtolower($langue), ['fr', 'en'], true) ? strtolower($langue) : 'fr';
        $pdo    = Database::getPdo();

        $pdo->beginTransaction();
        try {
            // 1. Verrou strict de la ligne de la table
            $stmt = $pdo->prepare("
                SELECT id, code_table, numero, capacite, zone, statut, actif
                FROM table_resto
                WHERE id = ?
                FOR UPDATE
            ");
            $stmt->execute([$tableId]);
            $table = $stmt->fetch();

            if (!$table || !(int)$table['actif']) {
                $pdo->rollBack();
                throw new Exception("Cette table n'existe pas ou a été désactivée.", 404);
            }

            // 2. Vérification stricte du statut libre
            if ($table['statut'] !== 'free') {
                $pdo->rollBack();
                $msg = ($langue === 'en')
                    ? "Table #{$table['numero']} has just been selected by another guest. Please choose another table."
                    : "La table n°{$table['numero']} vient d'être choisie par un autre client. Veuillez sélectionner une autre table.";
                throw new Exception($msg, 409); // 409 Conflict
            }

            // 3. Clôturer toute éventuelle session orpheline antérieure pour cette table
            $closeOld = $pdo->prepare("
                UPDATE session_table 
                SET etat = 'expiree', terminee_a = NOW()
                WHERE table_resto_id = ? AND etat IN ('ouverte', 'paiement_en_cours', 'active')
            ");
            $closeOld->execute([$tableId]);

            // 4. Calcul de la durée de la session (Section 8.1 : 10 min par défaut)
            $dureeMinutes = self::getParametreInt('duree_attribution_min', 10);
            if ($dureeMinutes <= 0) {
                $dureeMinutes = 10;
            }

            // 5. Générer le jeton de session cryptographiquement sûr
            $jetonSession = bin2hex(random_bytes(32));

            // 6. Insérer la nouvelle session
            $insSession = $pdo->prepare("
                INSERT INTO session_table (
                    table_resto_id, jeton_session, etat, cree_a, expire_a,
                    prolongation_utilisee, langue, derniere_activite
                ) VALUES (
                    ?, ?, 'ouverte', NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE),
                    0, ?, NOW()
                )
            ");
            $insSession->execute([$tableId, $jetonSession, $dureeMinutes, $langue]);
            $sessionId = (int)$pdo->lastInsertId();

            // 7. Passer la table au statut 'assigning' (jaune)
            $updTable = $pdo->prepare("UPDATE table_resto SET statut = 'assigning' WHERE id = ?");
            $updTable->execute([$tableId]);

            // 8. Incrémenter le compteur de version du plan de salle (salle en direct !)
            RestaurantTable::incrementRoomVersion();

            $pdo->commit();

            return [
                'session_id'         => $sessionId,
                'jeton_session'      => $jetonSession,
                'table_id'           => (int)$table['id'],
                'table_numero'       => (int)$table['numero'],
                'table_code'         => $table['code_table'],
                'capacite'           => (int)$table['capacite'],
                'duree_minutes'      => $dureeMinutes,
                'secondes_restantes' => $dureeMinutes * 60,
                'langue'             => $langue,
                'message'            => ($langue === 'en')
                    ? "Table #{$table['numero']} assigned. Please proceed to your table."
                    : "Table n°{$table['numero']} attribuée. Veuillez vous installer à votre table."
            ];

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Recherche une session par son jeton et vérifie automatiquement son statut temporel
     */
    public static function trouverParJeton(string $jetonSession): ?array
    {
        $jetonSession = trim($jetonSession);
        if (empty($jetonSession)) {
            return null;
        }

        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT s.*, 
                   t.code_table, t.numero AS table_numero, t.capacite AS table_capacite, t.statut AS table_statut,
                   TIMESTAMPDIFF(SECOND, NOW(), s.expire_a) AS secondes_restantes
            FROM session_table s
            JOIN table_resto t ON t.id = s.table_resto_id
            WHERE s.jeton_session = ?
            LIMIT 1
        ");
        $stmt->execute([$jetonSession]);
        $session = $stmt->fetch();

        if (!$session) {
            return null;
        }

        // Si la session est ouverte mais son délai est écoulé -> l'expirer immédiatement
        if ($session['etat'] === 'ouverte' && (int)$session['secondes_restantes'] <= 0) {
            self::expirerSession((int)$session['id']);
            $session['etat'] = 'expiree';
            $session['secondes_restantes'] = 0;
            $session['table_statut'] = 'free';
        } else {
            // Mettre à jour l'activité
            try {
                $pdo->prepare("UPDATE session_table SET derniere_activite = NOW() WHERE id = ?")
                    ->execute([(int)$session['id']]);
            } catch (Exception $e) {
                // Non bloquant
            }
        }

        return $session;
    }

    /**
     * Recherche la session active / ouverte en cours pour une table donnée
     */
    public static function trouverActivePourTable(int $tableId): ?array
    {
        $pdo = Database::getPdo();
        $stmt = $pdo->prepare("
            SELECT s.*, 
                   t.code_table, t.numero AS table_numero, t.capacite AS table_capacite, t.statut AS table_statut,
                   TIMESTAMPDIFF(SECOND, NOW(), s.expire_a) AS secondes_restantes
            FROM session_table s
            JOIN table_resto t ON t.id = s.table_resto_id
            WHERE s.table_resto_id = ? 
              AND s.etat IN ('ouverte', 'paiement_en_cours', 'active')
            ORDER BY s.id DESC
            LIMIT 1
        ");
        $stmt->execute([$tableId]);
        $session = $stmt->fetch();

        if (!$session) {
            return null;
        }

        if ($session['etat'] === 'ouverte' && (int)$session['secondes_restantes'] <= 0) {
            self::expirerSession((int)$session['id']);
            return null;
        }

        return $session;
    }

    /**
     * PROLONGATION UNIQUE DE LA MINUTERIE (+5 MINUTES) (CRITÈRE 14)
     *
     * @param string $jetonSession
     * @return array Nouvelles secondes restantes
     * @throws Exception Si session déjà prolongée, expirée ou introuvable
     */
    public static function prolonger(string $jetonSession): array
    {
        $pdo = Database::getPdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare("
                SELECT id, table_resto_id, etat, expire_a, prolongation_utilisee,
                       TIMESTAMPDIFF(SECOND, NOW(), expire_a) AS secondes_restantes
                FROM session_table
                WHERE jeton_session = ?
                FOR UPDATE
            ");
            $stmt->execute([$jetonSession]);
            $s = $stmt->fetch();

            if (!$s) {
                $pdo->rollBack();
                throw new Exception("Session introuvable.", 404);
            }

            if ($s['etat'] !== 'ouverte') {
                $pdo->rollBack();
                throw new Exception("Impossible de prolonger une session qui n'est plus en cours.", 400);
            }

            if ((int)$s['secondes_restantes'] <= 0) {
                $pdo->rollBack();
                self::expirerSession((int)$s['id']);
                throw new Exception("Cette session a déjà expiré.", 410);
            }

            if ((int)$s['prolongation_utilisee'] >= 1) {
                $pdo->rollBack();
                throw new Exception("Cette session a déjà bénéficié de sa prolongation unique autorisée.", 403);
            }

            $bonusMin = self::getParametreInt('prolongation_min', 5);
            if ($bonusMin <= 0) {
                $bonusMin = 5;
            }

            $upd = $pdo->prepare("
                UPDATE session_table
                SET expire_a = DATE_ADD(expire_a, INTERVAL ? MINUTE),
                    prolongation_utilisee = 1,
                    derniere_activite = NOW()
                WHERE id = ?
            ");
            $upd->execute([$bonusMin, (int)$s['id']]);

            // Re-calculer les secondes restantes
            $stmtSec = $pdo->prepare("SELECT TIMESTAMPDIFF(SECOND, NOW(), expire_a) FROM session_table WHERE id = ?");
            $stmtSec->execute([(int)$s['id']]);
            $nouvellesSec = max(0, (int)$stmtSec->fetchColumn());

            $pdo->commit();

            return [
                'success'               => true,
                'prolongation_utilisee' => 1,
                'bonus_minutes'         => $bonusMin,
                'secondes_restantes'    => $nouvellesSec,
                'message'               => "Minuterie prolongée de {$bonusMin} minutes."
            ];

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * VÉRIFICATION D'ÉTAT MINUTERIE ET ALERTE 3 MINUTES
     */
    public static function verifierMinuterie(string $jetonSession): array
    {
        $session = self::trouverParJeton($jetonSession);
        if (!$session) {
            return [
                'valide'             => false,
                'etat'               => 'inconnue',
                'secondes_restantes' => 0,
                'alerte_3min'        => false,
                'prolongeable'       => false
            ];
        }

        $sec = max(0, (int)$session['secondes_restantes']);
        $alerteMin = self::getParametreInt('alerte_expiration_min', 3);
        $alerteSec = $alerteMin * 60;

        return [
            'valide'                => ($session['etat'] === 'ouverte'),
            'session_id'            => (int)$session['id'],
            'etat'                  => $session['etat'],
            'table_numero'          => (int)$session['table_numero'],
            'table_code'            => $session['code_table'],
            'secondes_restantes'    => $sec,
            'alerte_3min'           => ($sec > 0 && $sec <= $alerteSec),
            'prolongeable'          => ($session['etat'] === 'ouverte' && (int)$session['prolongation_utilisee'] === 0 && $sec > 0),
            'prolongation_utilisee' => (bool)$session['prolongation_utilisee'],
            'langue'                => $session['langue'] ?? 'fr'
        ];
    }

    /**
     * EXPIRE FORMELLEMENT UNE SESSION ET LIBÈRE LA TABLE
     */
    public static function expirerSession(int $sessionId): void
    {
        $pdo = Database::getPdo();
        try {
            $stmt = $pdo->prepare("SELECT table_resto_id, etat FROM session_table WHERE id = ?");
            $stmt->execute([$sessionId]);
            $s = $stmt->fetch();

            if (!$s) {
                return;
            }

            // Marquer session expirée
            $upd = $pdo->prepare("UPDATE session_table SET etat = 'expiree', terminee_a = NOW() WHERE id = ?");
            $upd->execute([$sessionId]);

            // Si la table était encore en 'assigning', la remettre en 'free'
            $updTable = $pdo->prepare("
                UPDATE table_resto 
                SET statut = 'free' 
                WHERE id = ? AND statut = 'assigning'
            ");
            $updTable->execute([(int)$s['table_resto_id']]);

            // Notifier le plan de salle
            RestaurantTable::incrementRoomVersion();
        } catch (Exception $e) {
            error_log('[SessionTable::expirerSession] ' . $e->getMessage());
        }
    }

    /**
     * Clôture normale ou abandon d'une session par le client
     */
    public static function libererSession(string $jetonSession): bool
    {
        $session = self::trouverParJeton($jetonSession);
        if (!$session) {
            return false;
        }

        self::expirerSession((int)$session['id']);
        return true;
    }
}
