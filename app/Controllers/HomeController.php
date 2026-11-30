<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

/**
 * DINEMANAGER — CONTRÔLEUR ACCUEIL & ÉTATS
 */
class HomeController extends Controller
{
    /**
     * Page d'accueil publique (vitrine)
     */
    public function index(Request $request): void
    {
        $this->view('home/index', [], null);
    }

    /**
     * Centre d'exports et états (Gérant)
     */
    public function etats(Request $request): void
    {
        $this->view('home/etats', [], null);
    }

    /**
     * Anciennes routes manuelles v1 désactivées (Phase 8 - Option 2.A)
     * Retourne HTTP 410 Gone avec page explicative.
     */
    public function ancienParcoursDesactive(Request $request): void
    {
        http_response_code(410);
        $this->view('errors/410_legacy', [
            'path' => $request->path(),
        ], null);
    }

    /**
     * Paramètres configurables du restaurant (Section 8.1) — Gérant uniquement
     */
    public function parametres(Request $request): void
    {
        $pdo = \App\Core\Database::getPdo();
        $rows = $pdo->query("SELECT cle, valeur FROM parametre ORDER BY cle ASC")->fetchAll();
        $params = [];
        foreach ($rows as $r) {
            $params[$r['cle']] = $r['valeur'];
        }
        $this->view('dashboard/parametres', ['params' => $params, 'pageTitle' => 'Paramètres | DineManager'], 'main');
    }

    /**
     * POST /api/parametres : Enregistre les durées, seuils et mode_secours
     */
    public function saveParametres(Request $request): void
    {
        $user = \App\Core\Session::getUser();
        $input = $request->input();
        $allowedKeys = [
            'duree_attribution_min', 'alerte_expiration_min', 'prolongation_min',
            'plafond_paiement_numerique_min', 'plafond_especes_min', 'inactivite_accueil_s',
            'relance_plat_pret_min', 'inactivite_apres_service_min', 'rappel_table_a_nettoyer_min',
            'remise_max_exceptionnelle_pct', 'taux_taxe', 'mode_secours'
        ];

        $pdo = \App\Core\Database::getPdo();
        $stmt = $pdo->prepare("INSERT INTO parametre (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)");
        $updated = 0;
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $input)) {
                if ($key === 'mode_secours') {
                    $val = ((int)$input[$key] === 1) ? '1' : '0';
                } elseif ($key === 'remise_max_exceptionnelle_pct') {
                    $raw = trim((string)$input[$key]);
                    if ($raw === '' || (float)$raw <= 0) {
                        $val = '';
                    } else {
                        $val = (string)min(100, max(1, (float)$raw));
                    }
                } else {
                    $val = (string)max(0, (float)$input[$key]);
                }
                $stmt->execute([$key, $val]);
                $updated++;
            }
        }

        $pdo->prepare("
            INSERT INTO journal_activite (utilisateur_id, action, entite, id_entite, details, adresse_ip)
            VALUES (?, 'modification_parametres', 'parametre', 0, ?, ?)
        ")->execute([
            $user ? (int)$user['id'] : null,
            "Mise à jour de {$updated} paramètre(s) système par le gérant.",
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);

        $this->success(['updated' => $updated], 'Paramètres enregistrés avec succès.');
    }
}
