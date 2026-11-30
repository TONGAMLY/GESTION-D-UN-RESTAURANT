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
        $appareil = KioskMiddleware::handle($request, true);
        if (($appareil['type'] ?? '') === 'table') {
            $this->redirect('kiosk/table');
            return;
        }
        $inactiviteAccueilS = SessionTable::getParametreInt('inactivite_accueil_s', 60);
        $dureeAttributionMin = SessionTable::getParametreInt('duree_attribution_min', 10);
        $modeSecours = SessionTable::getParametreInt('mode_secours', 0) === 1;
        $categories = Category::getAll();

        $this->view('kiosk/accueil', [
            'appareil'            => $appareil,
            'inactiviteAccueilS'  => $inactiviteAccueilS,
            'dureeAttributionMin' => $dureeAttributionMin,
            'modeSecours'         => $modeSecours,
            'categories'          => $categories,
            'pageTitle'           => 'Accueil Libre-Service | DineManager'
        ], null);
    }

    /**
     * VUE : Écran tactile de table (table.php)
     */
    public function table(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, true);
        $tableNum = (int)($request->query()['t'] ?? 0);

        // Si l'appareil est une tablette associée à une table, verrouillage strict sur sa table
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
        if ($tableId) {
            // Priorité à la session active de la table physique (évite qu'un vieux cookie bloque une nouvelle session)
            $session = SessionTable::trouverActivePourTable($tableId);
            if (!$session && !empty($sessionToken)) {
                $cand = SessionTable::trouverParJeton($sessionToken);
                if ($cand && (int)$cand['table_resto_id'] === $tableId) {
                    $session = $cand;
                }
            }
        } elseif (!empty($sessionToken)) {
            $session = SessionTable::trouverParJeton($sessionToken);
            if ($session) {
                $tableId = (int)$session['table_resto_id'];
            }
        }

        $dishes = self::enrichDishesWithPromos(Dish::getAll(true));
        $categories = Category::getAll();
        $modeSecours = SessionTable::getParametreInt('mode_secours', 0) === 1;
        $dureeAttributionMin = SessionTable::getParametreInt('duree_attribution_min', 10);
        $alerteExpirationMin = SessionTable::getParametreInt('alerte_expiration_min', 3);

        $this->view('kiosk/table', [
            'appareil'            => $appareil,
            'tableId'             => $tableId,
            'session'             => $session,
            'sessionToken'        => $session ? $session['jeton_session'] : '',
            'dishes'              => $dishes,
            'categories'          => $categories,
            'modeSecours'         => $modeSecours,
            'dureeAttributionMin' => $dureeAttributionMin,
            'alerteExpirationMin' => $alerteExpirationMin,
            'pageTitle'           => 'Votre Table | DineManager'
        ], null);
    }

    /**
     * Enrichit les plats avec leur meilleure promotion automatique active (pour affichage prix barré)
     */
    private static function enrichDishesWithPromos(array $dishes): array
    {
        $pdo = \App\Core\Database::getPdo();
        $catMap = [];
        foreach ($pdo->query("SELECT id, code FROM categorie")->fetchAll() as $c) {
            $catMap[$c['code']] = (int)$c['id'];
        }

        foreach ($dishes as &$d) {
            $catId = $catMap[$d['category'] ?? ''] ?? 0;
            $promo = \App\Models\Promotion::trouverMeilleurePromotionPlat((int)$d['dbId'], $catId, (float)$d['price']);
            if ($promo !== null && $promo['remise_unitaire'] > 0) {
                $d['promoPrice'] = max(0, round((float)$d['price'] - (float)$promo['remise_unitaire']));
                $d['promoName']  = $promo['promotion']['nom'];
            } else {
                $d['promoPrice'] = null;
                $d['promoName']  = null;
            }
        }
        unset($d);
        return $dishes;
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
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (!\App\Core\RateLimiter::check('kiosk_pair_' . $ip, 15, 60)) {
            $this->error("Trop de tentatives d'appairage. Patientez une minute.", 429);
            return;
        }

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

        // Poser un cookie sécurisé HttpOnly valable 90 jours
        setcookie('kiosk_device_token', $token, [
            'expires'  => time() + (90 * 86400),
            'path'     => '/',
            'httponly' => true,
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
        KioskMiddleware::handle($request, true);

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
        $appareil = KioskMiddleware::handle($request, true);

        $input   = $request->input();
        $tableId = (int)($input['table_id'] ?? 0);
        $langue  = (string)($input['langue'] ?? 'fr');

        KioskMiddleware::enforceTableScope($appareil, $tableId);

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
     * GET /api/kiosk/session : Minuterie, état de la session, commandes en cours & alertes rupture
     */
    public function sessionEtat(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, true);
        $token = KioskMiddleware::extractSessionToken($request);
        $tableIdParam = (int)($request->query()['table_id'] ?? 0);

        if ($appareil && $appareil['type'] === 'table' && !empty($appareil['table_resto_id'])) {
            $tableIdParam = (int)$appareil['table_resto_id'];
        }

        // Permet à la tablette en veille de découvrir automatiquement une nouvelle session ouverte pour sa table
        if (empty($token) && $tableIdParam > 0) {
            $active = SessionTable::trouverActivePourTable($tableIdParam);
            if ($active) {
                $token = $active['jeton_session'];
            }
        }

        if (empty($token)) {
            $this->json([
                'valide'             => false,
                'etat'               => 'aucune',
                'secondes_restantes' => 0,
                'alerte_3min'        => false,
                'prolongeable'       => false,
                'commandes'          => [],
                'has_unserved'       => false,
                'lignes_epuisees'    => [],
            ]);
            return;
        }

        $session = SessionTable::trouverParJeton($token);
        if ($session) {
            KioskMiddleware::enforceTableScope($appareil, (int)$session['table_resto_id']);
        }

        $etat = SessionTable::verifierMinuterie($token);
        $etat['jeton_session'] = $token;
        $etat['commandes'] = [];
        $etat['has_unserved'] = false;
        $etat['lignes_epuisees'] = [];

        if (!empty($etat['session_id'])) {
            $pdo = \App\Core\Database::getPdo();
            $stmtCmd = $pdo->prepare("
                SELECT id, numero_commande, statut, statut_paiement, total, date_creation
                FROM commande
                WHERE session_id = ? AND statut_paiement IN ('paye', 'rembourse_partiel')
                ORDER BY id DESC
            ");
            $stmtCmd->execute([(int)$etat['session_id']]);
            $cmds = $stmtCmd->fetchAll();
            $etat['commandes'] = $cmds;

            foreach ($cmds as $c) {
                if (in_array($c['statut'], ['en_attente', 'en_preparation', 'prete'], true)) {
                    $etat['has_unserved'] = true;
                }
            }

            // Détecter d'éventuels plats devenus épuisés après paiement sur une ligne non encore servie
            $stmtEp = $pdo->prepare("
                SELECT lc.id AS line_id, lc.commande_id, c.numero_commande,
                       COALESCE(lc.nom_plat_copie, p.nom) AS nom_plat, lc.quantite, lc.total_ligne
                FROM ligne_commande lc
                JOIN commande c ON c.id = lc.commande_id
                JOIN plat p ON p.id = lc.plat_id
                WHERE c.session_id = ?
                  AND c.statut_paiement = 'paye'
                  AND lc.statut_ligne = 'a_preparer'
                  AND p.disponible = 0
            ");
            $stmtEp->execute([(int)$etat['session_id']]);
            $etat['lignes_epuisees'] = $stmtEp->fetchAll();
        }

        $this->json($etat);
    }

    /**
     * POST /api/kiosk/prolonger : Prolongation unique (+5 min) (Critère 14)
     */
    public function prolonger(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, true);

        $token = KioskMiddleware::extractSessionToken($request);
        if (empty($token)) {
            $this->error("Jeton de session manquant.", 400);
            return;
        }

        $session = SessionTable::trouverParJeton($token);
        if ($session) {
            KioskMiddleware::enforceTableScope($appareil, (int)$session['table_resto_id']);
        }

        try {
            $res = SessionTable::prolonger($token);
            $this->success($res, $res['message']);
        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() <= 499 ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/kiosk/panier/calculer : Calcul sécurisé du total par le serveur
     */
    public function panierCalculer(Request $request): void
    {
        KioskMiddleware::handle($request, true);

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
        $appareil = KioskMiddleware::handle($request, true);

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
            if ($appareil && !empty($appareil['table_resto_id'])) {
                $tableId = (int)$appareil['table_resto_id'];
            }
        }

        if ($tableId <= 0) {
            $this->error("Impossible d'identifier la table pour l'appel serveur.", 400);
            return;
        }

        KioskMiddleware::enforceTableScope($appareil, $tableId);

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
        $appareil = KioskMiddleware::handle($request, true);

        $token = KioskMiddleware::extractSessionToken($request);
        if (!empty($token)) {
            $session = SessionTable::trouverParJeton($token);
            if ($session) {
                KioskMiddleware::enforceTableScope($appareil, (int)$session['table_resto_id']);
            }
            SessionTable::libererSession($token);
            // Supprimer le cookie
            setcookie('kiosk_session_token', '', ['expires' => time() - 3600, 'path' => '/']);
        }

        $this->success([], "Session terminée.");
    }

    /**
     * GET /api/kiosk/menu : Carte des plats disponibles avec promotions automatiques actives
     */
    public function menu(Request $request): void
    {
        KioskMiddleware::handle($request, true);

        $dishes = self::enrichDishesWithPromos(Dish::getAll(true));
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
