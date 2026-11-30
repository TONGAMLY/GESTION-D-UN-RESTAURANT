<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Middleware\KioskMiddleware;
use App\Core\Request;
use App\Core\Session;
use App\Models\AppelServeur;
use App\Services\KitchenService;
use Throwable;

/**
 * DINEMANAGER v2 — CONTRÔLEUR CUISINE, BAR, SERVICE & NETTOYAGE (PHASE 5)
 */
class KitchenController extends Controller
{
    /**
     * Force le poste autorisé selon le rôle connecté (isolation serveur stricte).
     */
    private function forcedPosteForUser(?array $user): ?string
    {
        $role = $user['role'] ?? '';
        if ($role === 'cuisinier') {
            return 'cuisine';
        }
        if ($role === 'barman') {
            return 'bar';
        }
        return null;
    }

    /**
     * Écran Cuisine (KDS) — Cuisinier & Gérant
     */
    public function index(Request $request): void
    {
        $this->view('kitchen/index', ['posteMode' => 'cuisine'], null);
    }

    /**
     * Écran Bar — Barman & Gérant
     */
    public function bar(Request $request): void
    {
        $this->view('bar/index', ['posteMode' => 'bar'], null);
    }

    /**
     * GET /api/kitchen/orders?poste=tous|cuisine|bar
     */
    public function orders(Request $request): void
    {
        $user = Session::getUser();
        $forced = $this->forcedPosteForUser($user);
        $poste = $forced ?? (string)($request->query()['poste'] ?? 'tous');
        $orders = KitchenService::getCommandesParPoste($poste);
        $this->success(['orders' => $orders, 'poste' => $poste]);
    }

    /**
     * POST /api/kitchen/ligne-prete
     */
    public function lignePrete(Request $request): void
    {
        $user = Session::getUser();
        $forced = $this->forcedPosteForUser($user);
        $lineId = (int)($request->input()['line_id'] ?? 0);
        if ($lineId <= 0) {
            $this->error("Identifiant de ligne invalide.", 400);
            return;
        }

        if ($forced !== null) {
            $pdo = \App\Core\Database::getPdo();
            $st = $pdo->prepare("SELECT poste FROM ligne_commande WHERE id = ? LIMIT 1");
            $st->execute([$lineId]);
            $linePoste = $st->fetchColumn();
            if ($linePoste !== false && $linePoste !== $forced) {
                $this->error("Accès interdit : cette ligne appartient au poste '{$linePoste}'.", 403);
                return;
            }
        }

        try {
            $res = KitchenService::marquerLignePrete($lineId, $user ? (int)$user['id'] : null);
            $this->success($res, "Préparation marquée prête.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * GET /api/serveur/dashboard : Données épurées pour l'écran serveur
     */
    public function serveurDashboard(Request $request): void
    {
        $data = KitchenService::getTableauDeBordServeur();
        $this->success($data);
    }

    /**
     * POST /api/serveur/ligne-servie
     */
    public function ligneServie(Request $request): void
    {
        $user = Session::getUser();
        $lineId = (int)($request->input()['line_id'] ?? 0);
        if ($lineId <= 0) {
            $this->error("Identifiant de ligne invalide.", 400);
            return;
        }

        try {
            $res = KitchenService::marquerLigneServie($lineId, $user ? (int)$user['id'] : null);
            $this->success($res, "Plat marqué servi.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/serveur/appel-traite
     */
    public function appelTraite(Request $request): void
    {
        $appelId = (int)($request->input()['appel_id'] ?? 0);
        if ($appelId <= 0) {
            $this->error("Identifiant d'appel invalide.", 400);
            return;
        }

        AppelServeur::traiter($appelId);
        $this->success([], "Appel client pris en charge.");
    }

    /**
     * POST /api/serveur/nettoyer-table
     */
    public function nettoyerTable(Request $request): void
    {
        $user = Session::getUser();
        $tableId = (int)($request->input()['table_id'] ?? 0);
        if ($tableId <= 0) {
            $this->error("Identifiant de table invalide.", 400);
            return;
        }

        try {
            $res = KitchenService::validerNettoyageTable($tableId, $user ? (int)$user['id'] : 0);
            $this->success($res, "Table nettoyée et disponible.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/kiosk/terminer-repas : Fin de repas client, sondage & facture récap
     */
    public function terminerRepas(Request $request): void
    {
        $appareil = KioskMiddleware::handle($request, true);
        $input = $request->input();
        $token = KioskMiddleware::extractSessionToken($request) ?? trim((string)($input['session_token'] ?? ''));
        $note  = isset($input['note_satisfaction']) ? (int)$input['note_satisfaction'] : null;

        if ($token === '') {
            $this->error("Jeton de session manquant.", 400);
            return;
        }

        $sess = \App\Models\SessionTable::trouverParJeton($token);
        if ($sess) {
            KioskMiddleware::enforceTableScope($appareil, (int)$sess['table_resto_id']);
        }

        try {
            $res = KitchenService::terminerRepas($token, $note);
            $this->success($res, "Merci pour votre visite ! Votre table va être débarrassée.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/kitchen/demarrer : Prendre en charge une commande (en_attente -> en_preparation)
     */
    public function demarrer(Request $request): void
    {
        $user = Session::getUser();
        $forced = $this->forcedPosteForUser($user);
        $commandeId = (int)($request->input()['commande_id'] ?? 0);
        if ($commandeId <= 0) {
            $this->error("Identifiant de commande invalide.", 400);
            return;
        }

        if ($forced !== null) {
            $pdo = \App\Core\Database::getPdo();
            $st = $pdo->prepare("SELECT COUNT(*) FROM ligne_commande WHERE commande_id = ? AND poste = ? AND statut_ligne != 'annulee'");
            $st->execute([$commandeId, $forced]);
            if ((int)$st->fetchColumn() === 0) {
                $this->error("Accès interdit : cette commande ne contient aucun article pour votre poste ({$forced}).", 403);
                return;
            }
        }

        try {
            $res = KitchenService::demarrerPreparation($commandeId, $user ? (int)$user['id'] : null);
            $this->success($res, "Préparation démarrée.");
        } catch (Throwable $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/kitchen/plat-epuise : Marque un plat épuisé depuis le KDS
     */
    public function platEpuise(Request $request): void
    {
        $user = Session::getUser();
        $forced = $this->forcedPosteForUser($user);
        $input = $request->input();
        $platId = (int)($input['plat_id'] ?? 0);
        $lineId = !empty($input['line_id']) ? (int)$input['line_id'] : null;

        if ($platId <= 0) {
            $this->error("Identifiant de plat invalide.", 400);
            return;
        }

        if ($forced !== null) {
            $pdo = \App\Core\Database::getPdo();
            $st = $pdo->prepare("SELECT poste FROM plat WHERE id = ? LIMIT 1");
            $st->execute([$platId]);
            $platPoste = $st->fetchColumn();
            if ($platPoste !== false && $platPoste !== $forced) {
                $this->error("Accès interdit : ce produit relève du poste '{$platPoste}'.", 403);
                return;
            }
        }

        try {
            $res = KitchenService::marquerPlatEpuise($platId, $lineId, $user ? (int)$user['id'] : null);
            $this->success($res, "Produit « {$res['plat_nom']} » marqué épuisé et retiré du menu client.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/serveur/cloturer-inactivite : Clôture d'une session inactive (>90m) par le serveur
     */
    public function cloturerInactivite(Request $request): void
    {
        $user = Session::getUser();
        $sessionId = (int)($request->input()['session_id'] ?? 0);
        if ($sessionId <= 0) {
            $this->error("Identifiant de session invalide.", 400);
            return;
        }

        try {
            $res = KitchenService::cloturerSessionServeur($sessionId, $user ? (int)$user['id'] : 0);
            $this->success($res, "Session inactive clôturée. Table prête à débarrasser.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }
}
