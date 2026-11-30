<?php

use App\Core\Router;

/** @var Router $router */

// ---------------------------------------------------------------------------
// 1. Pages Web (Interface Utilisateur)
// ---------------------------------------------------------------------------

// Accueil public & vitrine
$router->get('/', 'HomeController@index');
$router->get('/index', 'HomeController@index');
$router->get('/etats', 'HomeController@etats', 'gerant');

// Authentification
$router->get('/login', 'AuthController@showLogin');
$router->get('/logout', 'AuthController@logout');
$router->post('/logout', 'AuthController@logout');

// Espaces par rôle
$router->get('/gerant', 'StatsController@dashboard', 'gerant');

// Anciennes routes manuelles v1 désactivées (Phase 8 — Option 2.A : HTTP 410 Gone)
$router->get('/serveur', 'HomeController@ancienParcoursDesactive');
$router->get('/Salle', 'HomeController@ancienParcoursDesactive');
$router->get('/prise-commande', 'HomeController@ancienParcoursDesactive');

// Nouvel écran Serveur v2 épuré (plats prêts, appels, tables à nettoyer, alertes)
$router->get('/service', 'OrderController@serverOrders', ['serveur', 'gerant']);
$router->get('/commandes', 'OrderController@serverOrders', ['serveur', 'gerant']);

$router->get('/cuisine', 'KitchenController@index', ['cuisinier', 'gerant']);
$router->get('/bar', 'KitchenController@bar', ['barman', 'gerant']);
$router->get('/caisse', 'CashierController@index', 'gerant');

// Administration & Gestion
$router->get('/gestion-plats', 'DishController@manage', 'gerant');
$router->get('/gestion-tables', 'TableController@manage', 'gerant');
$router->get('/gestion-users', 'UserController@manage', 'gerant');
$router->get('/statistiques', 'StatsController@index', 'gerant');
$router->get('/historique', 'StatsController@history', 'gerant');
$router->get('/profil', 'UserController@profile', 'auth');

// ---------------------------------------------------------------------------
// 2. Endpoints API (compatibilité routes propres et routes procédurales)
// ---------------------------------------------------------------------------

// API Authentification
$router->match(['GET', 'POST'], '/api/auth', 'AuthController@handleApi');
$router->match(['GET', 'POST'], '/api/auth.php', 'AuthController@handleApi');

// API Commandes
$router->match(['GET', 'POST'], '/api/orders', 'OrderController@handleApi', 'auth');
$router->match(['GET', 'POST'], '/api/orders.php', 'OrderController@handleApi', 'auth');

// API Caisse (Gérant uniquement)
$router->match(['GET', 'POST'], '/api/cashier', 'CashierController@handleApi', 'gerant');
$router->match(['GET', 'POST'], '/api/cashier.php', 'CashierController@handleApi', 'gerant');

// API Menu & Plats
$router->match(['GET', 'POST'], '/api/dishes', 'DishController@handleApi');
$router->match(['GET', 'POST'], '/api/dishes.php', 'DishController@handleApi');

// API Tables & Plan de Salle
$router->match(['GET', 'POST'], '/api/tables', 'TableController@handleApi');
$router->match(['GET', 'POST'], '/api/tables.php', 'TableController@handleApi');
$router->get('/api/etat-salle', 'TableController@roomState');
$router->get('/api/salle/etat', 'TableController@roomState');
$router->get('/salle', 'TableController@serverRoom', ['gerant', 'serveur']);

// API Utilisateurs & Équipe
$router->match(['GET', 'POST'], '/api/users', 'UserController@handleApi');
$router->match(['GET', 'POST'], '/api/users.php', 'UserController@handleApi');

// API Statistiques
$router->match(['GET', 'POST'], '/api/stats', 'StatsController@handleApi', 'auth');
$router->match(['GET', 'POST'], '/api/stats.php', 'StatsController@handleApi', 'auth');

// API Exports & Rapports
$router->match(['GET', 'POST'], '/api/export', 'ExportController@handleApi', 'auth');
$router->match(['GET', 'POST'], '/api/export.php', 'ExportController@handleApi', 'auth');

// API Notifications
$router->match(['GET', 'POST'], '/api/notifications', 'NotificationController@handleApi', 'auth');
$router->match(['GET', 'POST'], '/api/notifications.php', 'NotificationController@handleApi', 'auth');

// ---------------------------------------------------------------------------
// 3. Kiosk — Libre-Service, Bornes & Tablettes (DineManager v2 Phase 3)
// ---------------------------------------------------------------------------

// Vues Kiosk
$router->get('/kiosk', 'KioskController@accueil');
$router->get('/kiosk/accueil', 'KioskController@accueil');
$router->get('/kiosk/table', 'KioskController@table');
$router->get('/kiosk/config', 'KioskController@config');
$router->get('/gestion-appareils', 'KioskController@manageAppareils', 'gerant');

// API Kiosk (Appairage, Attribution, Minuterie, Panier, Appel serveur)
$router->post('/api/kiosk/pair', 'KioskController@pair');
$router->get('/api/kiosk/tables', 'KioskController@tablesLibres');
$router->post('/api/kiosk/attribuer-table', 'KioskController@attribuerTable');
$router->get('/api/kiosk/session', 'KioskController@sessionEtat');
$router->post('/api/kiosk/prolonger', 'KioskController@prolonger');
$router->post('/api/kiosk/panier/calculer', 'KioskController@panierCalculer');
$router->post('/api/kiosk/appeler-serveur', 'KioskController@appelerServeur');
$router->post('/api/kiosk/liberer-session', 'KioskController@libererSession');
$router->get('/api/kiosk/menu', 'KioskController@menu');

// API Gestion des appareils pour le Gérant
$router->match(['GET', 'POST'], '/api/appareils', 'KioskController@handleAppareilsApi', 'gerant');

// ---------------------------------------------------------------------------
// 4. Paiement Simulé, Webhook Signé, Espèces & Facturation (Phase 4)
// ---------------------------------------------------------------------------
$router->post('/api/kiosk/paiement/initier', 'PaymentController@initier');
$router->get('/api/kiosk/paiement/statut', 'PaymentController@statut');
$router->post('/api/kiosk/paiement/simuler', 'PaymentController@simuler');
$router->get('/api/kiosk/facture', 'PaymentController@telechargerFacture');

// Webhook externe signé HMAC-SHA256 et idempotent
$router->post('/api/payment/webhook', 'PaymentController@webhook');

// Validation espèces, caisse et décision paiement > 5 min (Gérant uniquement)
$router->get('/api/cashier/v2', 'PaymentController@caisseV2', 'gerant');
$router->post('/api/cashier/valider-especes', 'PaymentController@validerEspeces', 'gerant');
$router->post('/api/caisse/remboursement', 'PaymentController@remboursement', 'gerant');
$router->post('/api/factures/renvoyer', 'PaymentController@renvoyerFacture', 'gerant');
$router->post('/api/kiosk/ligne/rembourser', 'PaymentController@rembourserLigneEpuisee');
$router->get('/api/gerant/paiements-tardifs', 'PaymentController@paiementsTardifs', 'gerant');
$router->post('/api/gerant/paiement-decision', 'PaymentController@decisionGerant', 'gerant');
$router->post('/api/tables/liberer-forcee', 'TableController@libererForcee', 'gerant');

// ---------------------------------------------------------------------------
// 5. Cuisine, Bar, Service & Nettoyage (Phase 5)
// ---------------------------------------------------------------------------
$router->get('/api/kitchen/orders', 'KitchenController@orders', ['cuisinier', 'barman', 'gerant']);
$router->post('/api/kitchen/demarrer', 'KitchenController@demarrer', ['cuisinier', 'barman', 'gerant']);
$router->post('/api/kitchen/ligne-prete', 'KitchenController@lignePrete', ['cuisinier', 'barman', 'gerant']);
$router->post('/api/kitchen/plat-epuise', 'KitchenController@platEpuise', ['cuisinier', 'barman', 'gerant']);
$router->get('/api/serveur/dashboard', 'KitchenController@serveurDashboard', ['serveur', 'gerant']);
$router->post('/api/serveur/ligne-servie', 'KitchenController@ligneServie', ['serveur', 'gerant']);
$router->post('/api/serveur/appel-traite', 'KitchenController@appelTraite', ['serveur', 'gerant']);
$router->post('/api/serveur/nettoyer-table', 'KitchenController@nettoyerTable', ['serveur', 'gerant']);
$router->post('/api/serveur/cloturer-inactivite', 'KitchenController@cloturerInactivite', ['serveur', 'gerant']);
$router->post('/api/kiosk/terminer-repas', 'KitchenController@terminerRepas');

// ---------------------------------------------------------------------------
// 6. Promotions, Codes Promo, Remises Exceptionnelles & Factures (Phase 6)
// ---------------------------------------------------------------------------
$router->get('/gestion-promotions', 'PromotionController@manageView', 'gerant');
$router->get('/gestion-parametres', 'HomeController@parametres', 'gerant');
$router->post('/api/parametres', 'HomeController@saveParametres', 'gerant');
$router->post('/api/kiosk/code-promo/verifier', 'PromotionController@verifierCode');
$router->get('/api/promotions', 'PromotionController@index', 'gerant');
$router->post('/api/promotions', 'PromotionController@save', 'gerant');
$router->post('/api/promotions/supprimer', 'PromotionController@supprimer', 'gerant');
$router->post('/api/remise/proposer', 'PromotionController@proposerRemise', 'gerant');
$router->post('/api/remise/valider', 'PromotionController@validerRemise', 'gerant');
