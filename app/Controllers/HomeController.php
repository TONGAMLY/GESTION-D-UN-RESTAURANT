<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;

/**
 * DINEMANAGER — CONTRÔLEUR ACCUEIL & ÉTATS
 */
class HomeController extends Controller
{
    /**
     * Page d'accueil publique (vitrine)
     */
    public function index(Request $request): void
    {
        $this->view('home/index', [], null);
    }

    /**
     * Centre d'exports et états (Gérant)
     */
    public function etats(Request $request): void
    {
        $this->view('home/etats', [], null);
    }
}
