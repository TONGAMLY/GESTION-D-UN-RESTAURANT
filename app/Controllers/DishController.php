<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Middleware\AuthMiddleware;
use App\Core\Middleware\RoleMiddleware;
use App\Models\Category;
use App\Models\Dish;
use PDOException;
use Exception;

/**
 * DINEMANAGER — CONTRÔLEUR MENU & PLATS
 */
class DishController extends Controller
{
    /**
     * Écran d'administration de la carte (Gérant)
     */
    public function manage(Request $request): void
    {
        $this->view('menu/index', [], null);
    }

    /**
     * Gestionnaire unifié de l'API Menu & Plats
     */
    public function handleApi(Request $request): void
    {
        $method = $request->method();
        $action = $request->query('action', $request->post('action', ''));
        $input = $request->input();
        if (empty($action) && isset($input['action'])) {
            $action = $input['action'];
        }

        // Contrôle d'accès :
        // Lecture : tout utilisateur connecté
        // Bascule rupture : Gérant ou Cuisinier
        // Modifications carte : Gérant exclusivement
        if ($method === 'GET' && empty($action)) {
            AuthMiddleware::handle($request);
        } elseif ($action === 'toggle_availability') {
            RoleMiddleware::handle($request, ['gerant', 'cuisinier']);
        } else {
            RoleMiddleware::handle($request, 'gerant');
        }

        $config = require dirname(__DIR__, 2) . '/config/config.php';

        try {
            // 1. OBTENIR LE MENU ET LES CATÉGORIES (GET - RECHERCHE AJAX)
            if ($method === 'GET' && empty($action)) {
                $categories = Category::getAll();

                $availableOnly = $request->query('available_only') === '1';
                $searchQ = trim((string)($request->query('q') ?? $request->query('search') ?? ''));
                $catFilter = trim((string)$request->query('category', ''));

                $dishes = Dish::getAll($availableOnly, $catFilter, $searchQ);

                $this->success([
                    'categories' => $categories,
                    'dishes'     => $dishes
                ]);
                return;
            }

            // 2. BASCULER LA DISPONIBILITÉ / RUPTURE DE STOCK (POST action=toggle_availability)
            if ($action === 'toggle_availability') {
                $dishId = trim((string)($input['dish_id'] ?? $input['id'] ?? ''));
                if (empty($dishId)) {
                    $this->error('Identifiant du plat manquant.', 400);
                }

                $res = Dish::toggleAvailability($dishId);
                $this->success([
                    'dish_id'   => $res['dish_id'],
                    'available' => $res['available'],
                    'name'      => $res['name']
                ], $res['message']);
                return;
            }

            // 3. CRÉATION / MODIFICATION D'UN PLAT (POST action=save)
            if ($action === 'save') {
                $res = Dish::save($input);
                $this->success($res, $res['message']);
                return;
            }

            // 4. SUPPRESSION D'UN PLAT (POST action=delete)
            if ($action === 'delete') {
                $dishId = trim((string)($input['dish_id'] ?? $input['id'] ?? ''));
                if (empty($dishId)) {
                    $this->error('Identifiant du plat manquant.', 400);
                }

                $dishName = Dish::delete($dishId);
                $this->success([], "Plat « {$dishName} » supprimé du menu.");
                return;
            }

            $this->error('Action non reconnue.', 404);

        } catch (PDOException $e) {
            error_log('[DishController] ' . $e->getMessage());
            $detail = ($config['app_env'] ?? '') === 'development' ? ' (' . $e->getMessage() . ')' : '';
            if ($e->getCode() === '23000') {
                $this->error('Opération refusée par la base de données (doublon ou plat déjà utilisé dans des commandes)' . $detail, 409);
            }
            $this->error('Erreur base de données lors de l\'opération sur les plats.' . $detail, 500);
        } catch (Exception $e) {
            $code = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }
}
