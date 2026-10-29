<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

/**
 * DINEMANAGER — CONTRÔLEUR CUISINE (KDS)
 */
class KitchenController extends Controller
{
    /**
     * Écran Cuisine / Kitchen Display System (Cuisinier & Gérant)
     */
    public function index(Request $request): void
    {
        $this->view('kitchen/index', [], null);
    }
}
