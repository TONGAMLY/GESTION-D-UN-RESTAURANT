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
     * Écran Cuisine / Bar (KDS)
     */
    public function index(Request $request): void
    {
        $this->view('kitchen/index', [], null);
    }

    /**
     * GET /api/kitchen/orders?poste=tous|cuisine|bar
     */
    public function orders(Request $request): void
    {
        $poste = (string)($request->query()['poste'] ?? 'tous');
        $orders = KitchenService::getCommandesParPoste($poste);
        $this->success(['orders' => $orders, 'poste' => $poste]);
    }

    /**
     * POST /api/kitchen/ligne-prete
     */
    public function lignePrete(Request $request): void
    {
        $user = Session::getUser();
        $lineId = (int)($request->input()['line_id'] ?? 0);
        if ($lineId <= 0) {
            $this->error("Identifiant de ligne invalide.", 400);
            return;
        }

        try {
            $res = KitchenService::marquerLignePrete($lineId, $user ? (int)$user['id'] : null);
            $this->success($res, "Plat marqué prêt.");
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
        KioskMiddleware::handle($request, false);
        $input = $request->input();
        $token = KioskMiddleware::extractSessionToken($request) ?? trim((string)($input['session_token'] ?? ''));
        $note  = isset($input['note_satisfaction']) ? (int)$input['note_satisfaction'] : null;

        if ($token === '') {
            $this->error("Jeton de session manquant.", 400);
            return;
        }

        try {
            $res = KitchenService::terminerRepas($token, $note);
            $this->success($res, "Merci pour votre visite ! Votre table va être débarrassée.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }
}
