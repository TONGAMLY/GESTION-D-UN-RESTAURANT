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

    /**
     * Anciennes routes manuelles v1 désactivées (Phase 8 - Option 2.A)
     * Retourne HTTP 410 Gone avec page explicative.
     */
    public function ancienParcoursDesactive(Request $request): void
    {
        http_response_code(410);
        $this->view('errors/410_legacy', [
            'path' => $request->path(),
        ], null);
    }
}
