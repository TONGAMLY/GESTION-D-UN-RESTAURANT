<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Middleware\KioskMiddleware;
use App\Models\Appareil;
use App\Models\SessionTable;
use App\Models\RestaurantTable;
use App\Models\Dish;
use App\Models\Category;
use App\Models\Cart;
use App\Models\AppelServeur;
use Exception;

/**
 * DINEMANAGER v2 — CONTRÔLEUR KIOSK (BORNES D'ACCUEIL & TABLETTES DE TABLE)
 */
class KioskController extends Controller
{
    /**
     * VUE : Borne d'accueil interactive (accueil.php)
     */
    public function accueil(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, false);
        $inactiviteAccueilS = SessionTable::getParametreInt('inactivite_accueil_s', 60);

        $this->view('kiosk/accueil', [
            'appareil'           => $appareil,
            'inactiviteAccueilS' => $inactiviteAccueilS,
            'pageTitle'          => 'Accueil Libre-Service | DineManager'
        ], null);
    }

    /**
     * VUE : Écran tactile de table (table.php)
     */
    public function table(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, false);
        $tableNum = (int)($request->query()['t'] ?? 0);

        // Si l'appareil est une tablette associée à une table
        $tableId = null;
        if ($appareil && $appareil['type'] === 'table' && !empty($appareil['table_resto_id'])) {
            $tableId = (int)$appareil['table_resto_id'];
        } elseif ($tableNum > 0) {
            $t = RestaurantTable::findByCodeOrNumber((string)$tableNum, $tableNum);
            if ($t) {
                $tableId = (int)$t['id'];
            }
        }

        $session = null;
        $sessionToken = KioskMiddleware::extractSessionToken($request);
        if (!empty($sessionToken)) {
            $session = SessionTable::trouverParJeton($sessionToken);
        } elseif ($tableId) {
            $session = SessionTable::trouverActivePourTable($tableId);
        }

        $dishes = Dish::getAll(true); // Plats disponibles uniquement
        $categories = Category::getAll();
        $modeSecours = SessionTable::getParametreInt('mode_secours', 0) === 1;

        $this->view('kiosk/table', [
            'appareil'     => $appareil,
            'tableId'      => $tableId,
            'session'      => $session,
            'sessionToken' => $session ? $session['jeton_session'] : $sessionToken,
            'dishes'       => $dishes,
            'categories'   => $categories,
            'modeSecours'  => $modeSecours,
            'pageTitle'    => 'Votre Table | DineManager'
        ], null);
    }

    /**
     * VUE : Écran d'appairage initial d'un appareil (config.php)
     */
    public function config(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, false);

        $this->view('kiosk/config', [
            'appareil'  => $appareil,
            'pageTitle' => 'Configuration Appareil | DineManager'
        ], null);
    }

    /**
     * VUE : Gestion des appareils (Espace Gérant)
     */
    public function manageAppareils(Request $request): void
    {
        $appareils = Appareil::listerTous();
        $tables = RestaurantTable::getAll();

        $this->view('dashboard/appareils', [
            'appareils' => $appareils,
            'tables'    => $tables,
            'pageTitle' => 'Gestion des Bornes & Tablettes | DineManager'
        ], 'main');
    }

    // =========================================================================
    // API ENDPOINTS (KIOSK)
    // =========================================================================

    /**
     * POST /api/kiosk/pair : Appairage de l'appareil
     */
    public function pair(Request $request): void
    {
        $token = trim((string)($request->input()['token'] ?? ''));
        if (empty($token)) {
            $this->error("Le jeton d'appareil est requis.", 400);
            return;
        }

        $appareil = Appareil::trouverParJeton($token);
        if (!$appareil) {
            $this->error("Jeton invalide ou appareil révoqué.", 401);
            return;
        }

        // Poser un cookie sécurisé valable 90 jours
        setcookie('kiosk_device_token', $token, [
            'expires'  => time() + (90 * 86400),
            'path'     => '/',
            'httponly' => false, // Accessible par le JS kiosk pour le header Authorization
            'samesite' => 'Lax'
        ]);

        $this->success([
            'appareil' => [
                'id'             => (int)$appareil['id'],
                'type'           => $appareil['type'],
                'nom'            => $appareil['nom'],
                'table_resto_id' => $appareil['table_resto_id'] ? (int)$appareil['table_resto_id'] : null,
                'table_numero'   => $appareil['table_numero'] ? (int)$appareil['table_numero'] : null,
                'code_table'     => $appareil['code_table'] ?? null,
            ]
        ], "Appareil « {$appareil['nom']} » configuré avec succès.");
    }

    /**
     * GET /api/kiosk/tables : Liste des tables disponibles pour l'accueil
     */
    public function tablesLibres(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        // Déclencher l'expiration paresseuse avant de lister
        RestaurantTable::runLazyExpiration();

        $state = RestaurantTable::getRoomState(0);
        $freeTables = [];

        foreach ($state['tables'] ?? [] as $t) {
            if ($t['statut'] === 'free') {
                $freeTables[] = [
                    'id'       => $t['id'],
                    'code'     => $t['code'],
                    'numero'   => $t['numero'],
                    'capacite' => $t['capacite'],
                    'forme'    => $t['forme'],
                    'zone'     => $t['zone']
                ];
            }
        }

        $this->success([
            'tables' => $freeTables,
            'total'  => count($freeTables)
        ]);
    }

    /**
     * POST /api/kiosk/attribuer-table : Attribution atomique (Critère 1)
     */
    public function attribuerTable(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        $input   = $request->input();
        $tableId = (int)($input['table_id'] ?? 0);
        $langue  = (string)($input['langue'] ?? 'fr');

        if ($tableId <= 0) {
            $this->error("Veuillez sélectionner une table valide.", 400);
            return;
        }

        try {
            $result = SessionTable::attribuerTable($tableId, $langue);

            // Mettre le jeton de session en cookie
            setcookie('kiosk_session_token', $result['jeton_session'], [
                'expires'  => time() + ($result['duree_minutes'] * 60) + 3600,
                'path'     => '/',
                'httponly' => false,
                'samesite' => 'Lax'
            ]);

            $this->success($result, $result['message']);
        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() <= 499 ? $e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * GET /api/kiosk/session : Minuterie & état de la session (Critère 3 & 14)
     */
    public function sessionEtat(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        $token = KioskMiddleware::extractSessionToken($request);
        if (empty($token)) {
            $this->error("Jeton de session manquant.", 400);
            return;
        }

        $etat = SessionTable::verifierMinuterie($token);
        $this->json($etat);
    }

    /**
     * POST /api/kiosk/prolonger : Prolongation unique (+5 min) (Critère 14)
     */
    public function prolonger(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        $token = KioskMiddleware::extractSessionToken($request);
        if (empty($token)) {
            $this->error("Jeton de session manquant.", 400);
            return;
        }

        try {
            $res = SessionTable::prolonger($token);
            $this->success($res, $res['message']);
        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() <= 499 ? $e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/kiosk/panier/calculer : Calcul sécurisé du total par le serveur
     */
    public function panierCalculer(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        $input     = $request->input();
        $items     = is_array($input['items'] ?? null) ? $input['items'] : ($input['lignes'] ?? []);
        $langue    = (string)($input['langue'] ?? 'fr');
        $codePromo = !empty($input['code_promo']) ? trim((string)$input['code_promo']) : null;

        try {
            $panier = Cart::calculer($items, $langue, $codePromo);
            $this->success($panier);
        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() <= 499 ? $e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/kiosk/appeler-serveur : Bouton « Appeler le serveur » (Critère 15)
     */
    public function appelerServeur(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        $input   = $request->input();
        $tableId = (int)($input['table_id'] ?? 0);
        $token   = KioskMiddleware::extractSessionToken($request);
        $sessionId = null;

        if (!empty($token)) {
            $session = SessionTable::trouverParJeton($token);
            if ($session) {
                $sessionId = (int)$session['id'];
                if ($tableId <= 0) {
                    $tableId = (int)$session['table_resto_id'];
                }
            }
        }

        if ($tableId <= 0) {
            $appareil = KioskMiddleware::getAppareil();
            if ($appareil && !empty($appareil['table_resto_id'])) {
                $tableId = (int)$appareil['table_resto_id'];
            }
        }

        if ($tableId <= 0) {
            $this->error("Impossible d'identifier la table pour l'appel serveur.", 400);
            return;
        }

        try {
            $res = AppelServeur::creer($tableId, $sessionId);
            $this->success($res, $res['message']);
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/kiosk/liberer-session : Annulation ou abandon par le client
     */
    public function libererSession(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        $token = KioskMiddleware::extractSessionToken($request);
        if (!empty($token)) {
            SessionTable::libererSession($token);
            // Supprimer le cookie
            setcookie('kiosk_session_token', '', ['expires' => time() - 3600, 'path' => '/']);
        }

        $this->success([], "Session terminée.");
    }

    /**
     * GET /api/kiosk/menu : Carte des plats pour l'écran de commande
     */
    public function menu(Request $request): void
    {
        KioskMiddleware::handle($request, false);

        $dishes = Dish::getAll(true);
        $categories = Category::getAll();

        $this->success([
            'categories' => $categories,
            'dishes'     => $dishes
        ]);
    }

    /**
     * API Gérant pour les appareils : /api/appareils
     */
    public function handleAppareilsApi(Request $request): void
    {
        $method = $request->method();

        if ($method === 'GET') {
            $appareils = Appareil::listerTous();
            $this->success(['appareils' => $appareils]);
            return;
        }

        if ($method === 'POST') {
            $input  = $request->input();
            $action = $input['action'] ?? 'create';

            if ($action === 'create') {
                $type    = trim((string)($input['type'] ?? ''));
                $tableId = !empty($input['table_resto_id']) ? (int)$input['table_resto_id'] : null;
                $nom     = trim((string)($input['nom'] ?? ''));

                try {
                    $nouvelAppareil = Appareil::creer($type, $tableId, $nom);
                    $this->success($nouvelAppareil, $nouvelAppareil['message']);
                } catch (Exception $e) {
                    $this->error($e->getMessage(), 400);
                }
                return;
            }

            if ($action === 'revoke') {
                $id = (int)($input['id'] ?? 0);
                if ($id <= 0) {
                    $this->error("ID d'appareil invalide.", 400);
                    return;
                }
                Appareil::revoquer($id);
                $this->success([], "Appareil révoqué avec succès.");
                return;
            }

            if ($action === 'reactivate') {
                $id = (int)($input['id'] ?? 0);
                if ($id <= 0) {
                    $this->error("ID d'appareil invalide.", 400);
                    return;
                }
                Appareil::reactiver($id);
                $this->success([], "Appareil réactivé avec succès.");
                return;
            }

            if ($action === 'regenerate') {
                $id = (int)($input['id'] ?? 0);
                if ($id <= 0) {
                    $this->error("ID d'appareil invalide.", 400);
                    return;
                }
                try {
                    $res = Appareil::regenererJetonAppareil($id);
                    $this->success($res, "Nouveau jeton généré avec succès.");
                } catch (Exception $e) {
                    $this->error($e->getMessage(), 400);
                }
                return;
            }
        }

        $this->error("Action non supportée.", 405);
    }
}
