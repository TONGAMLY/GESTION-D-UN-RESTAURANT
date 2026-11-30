<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Promotion;
use App\Models\RemiseExceptionnelle;
use Exception;
use Throwable;

/**
 * DINEMANAGER v2 — CONTRÔLEUR PROMOTIONS & REMISES EXCEPTIONNELLES (PHASE 6)
 * Gère les promotions automatiques, les codes promo et le workflow caissier/gérant.
 */
class PromotionController extends Controller
{
    /**
     * GET /gestion-promotions
     * Vue d'administration des promotions pour le Gérant.
     */
    public function manageView(Request $request): void
    {
        $promotions = Promotion::getToutes();
        $pdo = \App\Core\Database::getPdo();
        $plats = $pdo->query("SELECT id, nom, prix FROM plat WHERE actif = 1 ORDER BY nom ASC")->fetchAll();
        $categories = $pdo->query("SELECT id, nom FROM categorie WHERE actif = 1 ORDER BY nom ASC")->fetchAll();

        $this->view('dashboard/promotions', [
            'promotions' => $promotions,
            'plats'      => $plats,
            'categories' => $categories,
        ]);
    }
    /**
     * POST /api/kiosk/code-promo/verifier
     * Permet à la tablette tactile de vérifier un code promo avant paiement.
     */
    public function verifierCode(Request $request): void
    {
        $input = $request->input();
        $code  = trim((string)($input['code'] ?? ''));
        $total = (float)($input['total_brut'] ?? 0.0);
        $items = is_array($input['items'] ?? null) ? $input['items'] : [];

        if ($code === '') {
            $this->error("Veuillez saisir un code promotionnel.", 400);
            return;
        }

        try {
            $res = Promotion::evaluerCodePromo($code, $items, $total);
            $this->success($res, "Code promo « {$res['nom']} » appliqué avec succès !");
        } catch (Exception $e) {
            $codeHttp = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $codeHttp);
        }
    }

    /**
     * GET /api/promotions
     * Liste toutes les promotions (Gérant).
     */
    public function index(Request $request): void
    {
        try {
            $promos = Promotion::getToutes();
            $this->success(['promotions' => $promos]);
        } catch (Throwable $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/promotions
     * Crée ou modifie une promotion (Gérant).
     */
    public function save(Request $request): void
    {
        $input = $request->input();
        $id    = (int)($input['id'] ?? 0);

        if (empty($input['nom']) || empty($input['type']) || !isset($input['valeur'])) {
            $this->error("Nom, type et valeur sont obligatoires.", 400);
            return;
        }

        try {
            if ($id > 0) {
                Promotion::modifier($id, $input);
                $this->success(['id' => $id], "Promotion modifiée avec succès.");
            } else {
                $newId = Promotion::creer($input);
                $this->success(['id' => $newId], "Promotion créée avec succès.", 201);
            }
        } catch (Throwable $e) {
            $this->error("Erreur lors de l'enregistrement de la promotion : " . $e->getMessage(), 400);
        }
    }

    /**
     * POST /api/promotions/supprimer
     * Supprime une promotion (Gérant).
     */
    public function supprimer(Request $request): void
    {
        $id = (int)($request->input()['id'] ?? 0);
        if ($id <= 0) {
            $this->error("ID de promotion invalide.", 400);
            return;
        }

        try {
            Promotion::supprimer($id);
            $this->success([], "Promotion supprimée.");
        } catch (Throwable $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    /**
     * POST /api/remise/proposer
     * Workflow 3.A : Le caissier propose une remise exceptionnelle.
     * Si le mot de passe d'un gérant est fourni, la remise est immédiatement validée et appliquée.
     */
    public function proposerRemise(Request $request): void
    {
        Session::start();
        $user = Session::getUser();

        $input       = $request->input();
        $commandeId  = (int)($input['commande_id'] ?? 0);
        $mode        = ($input['mode_reduction'] ?? 'montant') === 'pourcent' ? 'pourcent' : 'montant';
        $valeur      = (float)($input['valeur'] ?? 0);
        $motif       = trim((string)($input['motif'] ?? ''));
        $passwordG   = (string)($input['gerant_password'] ?? '');

        if ($commandeId <= 0 || $valeur <= 0 || $motif === '') {
            $this->error("Commande, valeur et motif obligatoire pour une remise exceptionnelle.", 400);
            return;
        }

        // Si l'utilisateur connecté est gérant
        $gerantId = null;
        if (($user['role'] ?? '') === 'gerant') {
            $gerantId = (int)$user['id'];
        } elseif ($passwordG !== '') {
            // Validation immédiate par mot de passe gérant
            $gerantId = RemiseExceptionnelle::verifierMotDePasseGerant($passwordG);
            if (!$gerantId) {
                $this->error("Mot de passe gérant invalide.", 403);
                return;
            }
        }

        try {
            if ($gerantId !== null) {
                // Application immédiate avec traçabilité gérant
                $res = RemiseExceptionnelle::appliquer($commandeId, $gerantId, $mode, $valeur, $motif);
                $this->success($res, "Remise exceptionnelle appliquée avec succès.");
                return;
            }

            // Sinon : proposition mise en attente de validation par le gérant
            $pdo = \App\Core\Database::getPdo();
            $cmd = $pdo->prepare("SELECT numero_commande FROM commande WHERE id = ?");
            $cmd->execute([$commandeId]);
            $numCmd = $cmd->fetchColumn() ?: "CMD-#{$commandeId}";

            $montantDesc = ($mode === 'pourcent') ? "{$valeur}%" : number_format($valeur, 0, ',', ' ') . " FCFA";
            $caissierNom = trim(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? 'Caissier'));

            $pdo->prepare("
                INSERT INTO notification (role_destinataire, titre, message, commande_id, lien, type)
                VALUES ('gerant', ?, ?, ?, 'caisse', 'warning')
            ")->execute([
                "Demande de remise ({$numCmd})",
                "Le caissier {$caissierNom} sollicite une remise de {$montantDesc} sur {$numCmd}. Motif : {$motif}",
                $commandeId,
            ]);

            $this->success([
                'statut'      => 'en_attente_approbation',
                'commande_id' => $commandeId,
                'valeur'      => $valeur,
                'mode'        => $mode,
                'motif'       => $motif,
            ], "Demande de remise transmise au gérant pour validation.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }

    /**
     * POST /api/remise/valider
     * Validation directe par le gérant connecté d'une remise exceptionnelle.
     */
    public function validerRemise(Request $request): void
    {
        Session::start();
        $user = Session::getUser();

        if (($user['role'] ?? '') !== 'gerant') {
            $this->error("Accès réservé au gérant.", 403);
            return;
        }

        $input      = $request->input();
        $commandeId = (int)($input['commande_id'] ?? 0);
        $mode       = ($input['mode_reduction'] ?? 'montant') === 'pourcent' ? 'pourcent' : 'montant';
        $valeur     = (float)($input['valeur'] ?? 0);
        $motif      = trim((string)($input['motif'] ?? ''));

        if ($commandeId <= 0 || $valeur <= 0 || $motif === '') {
            $this->error("Données de remise incomplètes.", 400);
            return;
        }

        try {
            $res = RemiseExceptionnelle::appliquer($commandeId, (int)$user['id'], $mode, $valeur, $motif);
            $this->success($res, "Remise exceptionnelle validée et appliquée.");
        } catch (Throwable $e) {
            $code = ($e->getCode() >= 400 && $e->getCode() <= 499) ? (int)$e->getCode() : 400;
            $this->error($e->getMessage(), $code);
        }
    }
}
