<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Middleware\RoleMiddleware;
use App\Models\RestaurantTable;
use PDOException;
use Exception;

/**
 * DINEMANAGER — CONTRÔLEUR TABLES & PLAN DE SALLE
 */
class TableController extends Controller
{
    /**
     * Plan de salle interactif (Serveur & Gérant)
     */
    public function serverRoom(Request $request): void
    {
        $this->view('tables/index', [], null);
    }

    /**
     * Configuration et administration du plan de salle (Gérant)
     */
    public function manage(Request $request): void
    {
        $this->view('tables/manage', [], null);
    }

    /**
     * Point d'accès JSON etat-salle avec compteur version_salle et paramètre ?depuis=
     * Exécute l'expiration paresseuse des sessions à chaque appel.
     * Réponse ultra-légère (< 200 octets) si aucun changement depuis la version demandée.
     */
    public function roomState(Request $request): void
    {
        $sinceVersion = (int)$request->query('depuis', 0);
        $data = RestaurantTable::getRoomState($sinceVersion);

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Gestionnaire unifié de l'API Tables & Plan de Salle
     */
    public function handleApi(Request $request): void
    {
        $method = $request->method();
        $action = $request->query('action', $request->post('action', ''));
        $input = $request->input();
        if (empty($action) && isset($input['action'])) {
            $action = $input['action'];
        }

        // Contrôle d'accès
        if (in_array($action, ['save', 'delete'], true)) {
            RoleMiddleware::handle($request, 'gerant');
        } else {
            AuthMiddleware::handle($request);
        }

        $config = require dirname(__DIR__, 2) . '/config/config.php';

        try {
            // 1. LISTE DES TABLES ET ÉTAT DE SERVICE EN SALLE (GET)
            if ($method === 'GET' && ($action === 'etat_salle' || $action === 'etat-salle')) {
                $this->roomState($request);
                return;
            }

            if ($method === 'GET' && empty($action)) {
                $tables = RestaurantTable::getAll();
                $this->success(['tables' => $tables]);
                return;
            }

            // 2. CRÉATION OU MODIFICATION D'UNE TABLE (POST action=save)
            if ($action === 'save') {
                $res = RestaurantTable::save($input);
                $message = $res['message'];
                unset($res['message']);
                $this->success($res, $message);
                return;
            }

            // 3. SUPPRESSION / DÉSACTIVATION D'UNE TABLE (POST action=delete)
            if ($action === 'delete') {
                $tableCode = trim((string)($input['id'] ?? $input['table_code'] ?? ''));
                $tableNum = (int)($input['number'] ?? 0);

                $deletedNumber = RestaurantTable::delete($tableCode, $tableNum);
                $this->success([], "Table {$deletedNumber} retirée du plan de salle.");
                return;
            }

            // 4. MISE À JOUR DU STATUT D'UNE TABLE (POST status ou action=status)
            if ($method === 'POST') {
                $tableCode = trim((string)($input['table_code'] ?? $input['id'] ?? ''));
                $newStatus = trim((string)($input['status'] ?? $input['statut'] ?? ''));

                RestaurantTable::updateStatus($tableCode, $newStatus);
                $this->success([
                    'table'  => $tableCode,
                    'status' => $newStatus
                ], "Statut de la table {$tableCode} mis à jour : {$newStatus}.");
                return;
            }

            $this->error('Méthode non autorisée.', 405);

        } catch (PDOException $e) {
            error_log('[TableController] ' . $e->getMessage());
            $detail = ($config['app_env'] ?? '') === 'development' ? ' (' . $e->getMessage() . ')' : '';
            $this->error('Erreur base de données lors de l\'opération sur les tables.' . $detail, 500);
        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/tables/liberer-forcee : Libération forcée d'une table par le gérant avec motif obligatoire
     */
    public function libererForcee(Request $request): void
    {
        $user = \App\Core\Session::getUser();
        if (!$user || ($user['role'] ?? '') !== 'gerant') {
            $this->error("Accès réservé au gérant.", 403);
            return;
        }

        $input = $request->input();
        $tableId = (int)($input['table_id'] ?? 0);
        $motif = trim((string)($input['motif'] ?? ''));

        if ($tableId <= 0) {
            $this->error("Identifiant de table invalide.", 400);
            return;
        }

        try {
            $res = RestaurantTable::libererForcee($tableId, (int)$user['id'], $motif);
            $this->success($res, "Table n°{$res['table_numero']} libérée de force.");
        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }
}
