<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Invoice;
use Exception;

/**
 * DINEMANAGER — CONTRÔLEUR CAISSE & ENCAISSEMENT
 */
class CashierController extends Controller
{
    /**
     * Écran Caisse (Caissier & Gérant)
     */
    public function index(Request $request): void
    {
        $this->view('cashier/index', [], null);
    }

    /**
     * Gestionnaire unifié de l'API Caisse
     */
    public function handleApi(Request $request): void
    {
        $method = $request->method();
        $action = $request->query('action', $request->post('action', ''));
        $input = $request->input();
        if (empty($action) && isset($input['action'])) {
            $action = $input['action'];
        }

        Session::start();
        $authUser = Session::getUser();

        // 0. ACCORD DU GÉRANT POUR UNE REMISE > 10 % (POST action=verify_manager)
        if ($action === 'verify_manager') {
            $password = (string)($input['password'] ?? '');

            if (($_SESSION['dm_pin_lock_until'] ?? 0) > time()) {
                $this->error('Trop de tentatives incorrectes. Réessayez dans quelques minutes.', 429);
            }

            if (!Invoice::verifyManagerPassword($password)) {
                $_SESSION['dm_pin_fails'] = ($_SESSION['dm_pin_fails'] ?? 0) + 1;
                if ($_SESSION['dm_pin_fails'] >= 5) {
                    $_SESSION['dm_pin_lock_until'] = time() + 300;
                    $_SESSION['dm_pin_fails'] = 0;
                }
                $this->error('Mot de passe gérant incorrect.', 403);
            }

            $_SESSION['dm_pin_fails'] = 0;
            $_SESSION['dm_discount_approved_until'] = time() + 300;
            $this->success([], 'Remise exceptionnelle approuvée par le gérant.');
            return;
        }

        // 1. COMMANDES EN ATTENTE D'ENCAISSEMENT (GET)
        if ($method === 'GET') {
            $orders = Invoice::getPendingOrders();
            $this->success(['pending_orders' => $orders]);
            return;
        }

        // 2. ENCAISSEMENT & CONFIRMATION DE RÈGLEMENT (POST)
        if ($action === 'process_payment' || ($method === 'POST' && empty($action))) {
            $managerApproval = ($_SESSION['dm_discount_approved_until'] ?? 0) > time();
            $caissierId = (int)($authUser['id'] ?? 0);

            try {
                $res = Invoice::processPayment($input, $caissierId, $managerApproval);
                unset($_SESSION['dm_discount_approved_until']);
                $this->success($res['data'], $res['message']);
                return;
            } catch (Exception $e) {
                $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
                if ($code === 403 && strpos($e->getMessage(), '10%') !== false) {
                    $this->error($e->getMessage(), 403, ['requires_manager_approval' => true]);
                }
                $this->error($e->getMessage(), $code);
                return;
            }
        }

        $this->error('Action non reconnue.', 404);
    }
}
