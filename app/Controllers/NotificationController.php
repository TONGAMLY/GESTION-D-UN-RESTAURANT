<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Notification;

/**
 * DINEMANAGER — CONTRÔLEUR NOTIFICATIONS TEMPS RÉEL
 */
class NotificationController extends Controller
{
    /**
     * Gestionnaire unifié de l'API Notifications (/api/notifications)
     */
    public function handleApi(Request $request): void
    {
        $method = $request->method();
        $action = $request->query('action', $request->post('action', ''));
        $input = $request->input();
        if (empty($action) && isset($input['action'])) {
            $action = $input['action'];
        }

        // 1. OBTENIR LES NOTIFICATIONS PAR RÔLE (GET)
        if ($method === 'GET') {
            $role = (string)$request->query('role', 'all');
            $notifications = Notification::getByRole($role);
            $this->success(['notifications' => $notifications]);
            return;
        }

        // 2. MARQUER UNE NOTIFICATION COMME LUE (POST)
        if ($action === 'mark_read') {
            $rawId = (string)($input['id'] ?? $input['notif_id'] ?? '');
            Notification::markRead($rawId);
            $this->success([], 'Notification marquée comme lue.');
            return;
        }

        // 3. TOUT MARQUER COMME LU (POST)
        if ($action === 'mark_all_read') {
            $role = (string)($input['role'] ?? 'all');
            Notification::markAllRead($role);
            $this->success([], 'Toutes les notifications ont été marquées comme lues.');
            return;
        }

        $this->error('Action non reconnue.', 404);
    }
}
