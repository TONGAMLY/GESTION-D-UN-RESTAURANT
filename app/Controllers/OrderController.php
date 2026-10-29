<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Middleware\RoleMiddleware;
use App\Models\Order;
use Exception;

/**
 * DINEMANAGER — CONTRÔLEUR COMMANDES & CYCLE DE VIE DU SERVICE
 */
class OrderController extends Controller
{
    /**
     * Suivi des commandes en salle (Serveur & Gérant)
     */
    public function serverOrders(Request $request): void
    {
        $this->view('orders/commandes', [], null);
    }

    /**
     * Prise de commande (Serveur uniquement)
     */
    public function createForm(Request $request): void
    {
        $pdo = \App\Core\Database::getPdo();
        $cooksStmt = $pdo->query('SELECT id, nom_complet, avatar FROM utilisateur WHERE role = "cuisinier" AND actif = 1 ORDER BY nom_complet ASC');
        $cooksList = $cooksStmt ? $cooksStmt->fetchAll() : [];

        $this->view('orders/prise-commande', ['cooksList' => $cooksList], null);
    }

    /**
     * Gestionnaire unifié de l'API Commandes
     */
    public function handleApi(Request $request): void
    {
        $method = $request->method();
        $action = $request->query('action', $request->post('action', ''));
        $input = $request->input();
        if (empty($action) && isset($input['action'])) {
            $action = $input['action'];
        }

        try {
            // 1. LISTE DE TOUTES LES COMMANDES AVEC LIGNES ET PLATS (GET)
            if ($method === 'GET') {
                $filters = [
                    'status'       => $request->query('status'),
                    'table'        => $request->query('table'),
                    'serveur_id'   => $request->query('serveur_id'),
                    'cuisinier_id' => $request->query('cuisinier_id'),
                    'scope'        => $request->query('scope', ''),
                    'cook_scope'   => $request->query('cook_scope', ''),
                    'active'       => $request->query('active'),
                ];

                $orders = Order::getAll($filters, Session::getUser());
                $this->success(['orders' => $orders]);
                return;
            }

            // 2. CRÉATION D'UNE COMMANDE (POST action=create ou POST direct)
            if ($action === 'create' || ($method === 'POST' && empty($action))) {
                RoleMiddleware::handle($request, 'serveur');
                $res = Order::create($input, Session::getUser());
                $this->success($res, 'Commande validée et transmise en cuisine avec succès.');
                return;
            }

            // 3. MISE À JOUR DES PLATS D'UNE COMMANDE EXISTANTE
            if ($action === 'update_items') {
                RoleMiddleware::handle($request, 'serveur');
                $res = Order::updateItems($input);
                $this->success($res, 'Ajouts et modifications enregistrés avec succès.');
                return;
            }

            // 4. TRANSITION DE STATUT DE COMMANDE (POST action=update_status)
            if ($action === 'update_status') {
                $rawOrderId = (string)($input['orderId'] ?? $input['id'] ?? '');
                $newStatus = trim((string)($input['status'] ?? ''));

                Order::updateStatus($rawOrderId, $newStatus);
                $this->success([
                    'order_id' => $rawOrderId,
                    'status'   => $newStatus
                ], "Statut mis à jour : {$newStatus}.");
                return;
            }

            // 5. TRANSMISSION D'UNE COMMANDE SERVIE À LA FILE CAISSE (POST action=send_to_cashier)
            if ($action === 'send_to_cashier') {
                $rawOrderId = (string)($input['orderId'] ?? $input['id'] ?? '');
                $orderNumber = Order::sendToCashier($rawOrderId);
                $this->success([
                    'order_id' => $rawOrderId,
                    'sent'     => true
                ], "Commande {$orderNumber} transmise à la file de caisse avec succès.");
                return;
            }

            // 6. ASSIGNATION D'UN CUISINIER À UNE COMMANDE (POST action=assign_cook)
            if ($action === 'assign_cook') {
                $rawOrderId = (string)($input['orderId'] ?? $input['id'] ?? '');
                $cookId = (int)($input['cookId'] ?? 0);

                $res = Order::assignCook($rawOrderId, $cookId);
                $this->success($res, "Commande prise en charge par {$res['cook_name']}.");
                return;
            }

            $this->error('Action non reconnue.', 404);

        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
            $this->error($e->getMessage(), $code);
        }
    }
}
