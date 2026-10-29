<?php
// Authentification et rôle vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mes Commandes — DineManager</title>
  <meta name="description" content="Suivi des commandes serveur avec priorité absolue sur les commandes prêtes à servir.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    /* Carte Commande Prête - Mise en valeur sans agressivité */
    .dm-order-card-ready {
      border: 2px solid var(--dm-olive-main) !important;
      background: linear-gradient(180deg, #FFFFFF 0%, #F6FAF0 100%) !important;
      box-shadow: 0 6px 20px rgba(111, 135, 30, 0.15) !important;
      position: relative;
    }
    .dm-order-card-ready::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      bottom: 0;
      width: 6px;
      background: var(--dm-olive-main);
      border-radius: 4px 0 0 4px;
    }
  </style>
</head>
<body>

  <!-- Navigation Principale Haute Serveur -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="serveur" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Suivi du Service</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Serveur -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="serveur" class="dm-nav-link">
          <i class="bi bi-grid-3x3-gap"></i>Plan de Salle
        </a>
        <a href="commandes" class="dm-nav-link active">
          <i class="bi bi-card-checklist text-dm-primary"></i>Mes Commandes
          <span class="dm-nav-badge bg-dm-olive-soft text-dm-olive" id="dmNavBadgeReady" style="display:none;">0</span>
        </a>
        <a href="prise-commande" class="dm-nav-link">
          <i class="bi bi-plus-circle"></i>Prise Rapide
        </a>
      </nav>

      <!-- Utilisateur & Action -->
      <div class="d-flex align-items-center gap-2">
        <a href="serveur" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au plan de salle">
          <i class="bi bi-arrow-left me-1"></i>Retour Salle
        </a>
        <a href="prise-commande" class="dm-btn dm-btn-primary dm-btn-sm">
          <i class="bi bi-plus-lg me-1"></i>Prendre Commande
        </a>
        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset" style="background: var(--dm-bg-muted);" title="Mon Profil">
          <span class="fs-5"><?= $authUser['id'] == 5 ? '💁‍♀️' : ($authUser['role'] === 'gerant' ? '👨‍💼' : '🤵') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;"><?= htmlspecialchars($authUser['role'] === 'gerant' ? 'Gérant' : 'Serveur') ?></div>
          </div>
        </a>
        <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal -->
  <main class="container-fluid py-3 px-3 px-md-4">
    
    <!-- En-tête avec Recherche et Filtres -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-5">
        <h2 class="h4 mb-0 fw-bold">Suivi des Commandes</h2>
        <p class="text-muted small mb-0 mt-1">
          Priorité immédiate accordée aux commandes prêtes à servir à table.
        </p>
      </div>

      <!-- Recherche instantanée réelle -->
      <div class="col-12 col-sm-6 col-md-4">
        <div class="dm-input-group">
          <input type="text" id="orderSearchInput" class="dm-input dm-input-sm" placeholder="Rechercher (n°, table, plat...)">
          <span class="dm-input-icon text-muted pe-2"><i class="bi bi-search"></i></span>
        </div>
      </div>

      <!-- Tri & Action -->
      <div class="col-12 col-sm-6 col-md-3 text-sm-end">
        <button class="dm-btn dm-btn-secondary dm-btn-sm w-100 w-sm-auto" id="btnRefreshOrders">
          <i class="bi bi-arrow-clockwise me-1"></i>Actualiser
        </button>
      </div>
    </div>

    <!-- Filtres par Statut & Isolation Serveur -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div class="dm-room-legend m-0">
        <span class="small fw-bold text-muted me-1">Filtrer par statut :</span>
        <button type="button" class="btn btn-sm btn-dark dm-status-filter active rounded-pill px-3" data-status="all">
          Toutes (<span id="filterCountAll">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-status-filter rounded-pill px-3" data-status="prete">
          <i class="bi bi-bell-fill text-dm-olive me-1"></i>Prêtes (<span id="filterCountReady">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-status-filter rounded-pill px-3" data-status="en_preparation">
          <i class="bi bi-clock-history text-dm-primary me-1"></i>En préparation (<span id="filterCountPrep">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-status-filter rounded-pill px-3" data-status="en_attente">
          <i class="bi bi-hourglass-split text-dm-butter me-1"></i>En attente (<span id="filterCountWait">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-status-filter rounded-pill px-3" data-status="servie">
          <i class="bi bi-check2-circle text-primary me-1"></i>Servies (<span id="filterCountServed">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-status-filter rounded-pill px-3" data-status="payee">
          <i class="bi bi-cash text-success me-1"></i>Payées (<span id="filterCountPaid">0</span>)
        </button>
      </div>

      <?php if ($authUser['role'] === 'gerant'): ?>
        <div class="btn-group btn-group-sm" role="group" aria-label="Isolation commandes">
          <button type="button" class="btn btn-outline-primary dm-orders-scope active rounded-pill px-3 me-1" data-scope="mine" id="btnOrdersScopeMine">
            <i class="bi bi-person-check-fill me-1"></i>Mes Commandes
          </button>
          <button type="button" class="btn btn-outline-secondary dm-orders-scope rounded-pill px-3" data-scope="all" id="btnOrdersScopeAll">
            <i class="bi bi-people me-1"></i>Toutes les Commandes (Gérant)
          </button>
        </div>
      <?php else: ?>
        <span class="badge bg-white border text-dark px-3 py-2 rounded-pill small fw-bold">
          <i class="bi bi-shield-lock-fill text-success me-1"></i>Mes commandes (<?= htmlspecialchars($authUser['nom_complet']) ?>)
        </span>
      <?php endif; ?>
    </div>

    <!-- 1. SECTION PRIORITAIRE : COMMANDES PRÊTES À SERVIR (EN PREMIER !) -->
    <section class="mb-4" id="sectionReadyOrders">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-dm-olive-soft text-dm-olive px-2 py-1 fs-6">
            <i class="bi bi-bell-fill me-1"></i>URGENT / À SERVIR
          </span>
          <h3 class="h5 mb-0 fw-bold">Commandes Prêtes (<span id="readyOrdersCount">0</span>)</h3>
        </div>
        <small class="text-muted d-none d-sm-inline">À apporter en salle immédiatement</small>
      </div>

      <div class="row g-3" id="readyOrdersContainer">
        <!-- Cartes prêtes injectées ici -->
      </div>
    </section>

    <!-- 2. SECTION : COMMANDES EN CUISINE (En préparation & En attente) -->
    <section class="mb-4" id="sectionInKitchenOrders">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-dm-primary-soft text-dm-primary px-2 py-1">
            <i class="bi bi-fire me-1"></i>EN COURS EN CUISINE
          </span>
          <h3 class="h5 mb-0 fw-bold">En Préparation & Attente (<span id="kitchenOrdersCount">0</span>)</h3>
        </div>
      </div>

      <div class="row g-3" id="kitchenOrdersContainer">
        <!-- Cartes en préparation & attente injectées ici -->
      </div>
    </section>

    <!-- 3. SECTION : COMMANDES SERVIES -->
    <section class="mb-4" id="sectionServedOrders">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-light text-muted px-2 py-1 border">
            <i class="bi bi-check2-all me-1"></i>SERVIES EN SALLE
          </span>
          <h3 class="h5 mb-0 fw-bold">Commandes Servies (<span id="servedOrdersCount">0</span>)</h3>
        </div>
        <small class="text-muted d-none d-sm-inline">Prêtes pour transmission à la caisse</small>
      </div>

      <div class="row g-3" id="servedOrdersContainer">
        <!-- Cartes servies injectées ici -->
      </div>
    </section>

    <!-- 4. SECTION : COMMANDES PAYÉES -->
    <section class="mb-4" id="sectionPaidOrders">
      <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-success-subtle text-success px-2 py-1">
            <i class="bi bi-cash-coin me-1"></i>RÈGLEMENTS CONFIRMÉS
          </span>
          <h3 class="h5 mb-0 fw-bold">Commandes Récemment Payées (<span id="paidOrdersCount">0</span>)</h3>
        </div>
        <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnToggleAllPaidHistory">
          <i class="bi bi-clock-history me-1"></i>Voir tout l'historique
        </button>
      </div>

      <div class="row g-3" id="paidOrdersContainer">
        <!-- Cartes payées injectées ici -->
      </div>
    </section>

    <!-- État vide si aucune commande trouvée avec la recherche -->
    <div id="noOrdersState" class="dm-empty-state d-none">
      <i class="bi bi-card-checklist dm-empty-state-icon"></i>
      <div class="dm-empty-state-title">Aucune commande trouvée</div>
      <p class="dm-empty-state-desc">Aucune commande ne correspond à votre filtre ou à votre recherche.</p>
      <button class="dm-btn dm-btn-secondary" onclick="$('#orderSearchInput').val(''); $('.dm-status-filter[data-status=all]').click();">
        Réinitialiser la recherche
      </button>
    </div>

  </main>

  <?php if ((($authUser['role'] ?? '') === 'gerant')): include dirname(__DIR__) . '/partials/bottom-nav.php'; else: ?>
  <!-- Navigation Inférieure Mobile (Serveur) -->
  <nav class="dm-bottom-nav">
    <div class="dm-bottom-nav-inner justify-content-around">
      <a href="serveur" class="dm-bottom-nav-item">
        <i class="bi bi-grid-3x3-gap"></i>
        <span>Salle</span>
      </a>
      <a href="prise-commande" class="dm-bottom-nav-item">
        <i class="bi bi-plus-circle"></i>
        <span>Commander</span>
      </a>
      <a href="commandes" class="dm-bottom-nav-item active">
        <i class="bi bi-card-checklist"></i>
        <span>Commandes</span>
      </a>
    </div>
  </nav>
  <?php endif; ?>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    window.dmCurrentUser = <?= json_encode($authUser) ?>;

    $(document).ready(function() {
      let activeStatusFilter = 'all';
      let currentScope = (window.dmCurrentUser && window.dmCurrentUser.role === 'serveur') ? 'mine' : 'all';
      let searchQuery = '';
      let showAllPaid = false;

      if (currentScope === 'all') {
        $('.dm-orders-scope').removeClass('active btn-outline-primary').addClass('btn-outline-secondary');
        $('#btnOrdersScopeAll').addClass('active btn-outline-primary').removeClass('btn-outline-secondary');
      }

      function updateNavBadge() {
        const orders = window.dmStore.getOrders();
        const myReady = orders.filter(o => o.status === 'prete' && 
          (!window.dmCurrentUser || window.dmCurrentUser.role !== 'serveur' || 
           Number(o.serverId) === Number(window.dmCurrentUser.id) || 
           o.serverName === window.dmCurrentUser.nom_complet));
        const $badge = $('#dmNavBadgeReady');
        if (myReady.length > 0) {
          $badge.text(myReady.length).show();
        } else {
          $badge.hide();
        }
      }

      async function renderOrders() {
        if (window.dmStore && typeof window.dmStore.fetchOrders === 'function') {
          await window.dmStore.fetchOrders();
        }
        const allOrders = window.dmStore ? window.dmStore.getOrders() : [];
        updateNavBadge();

        // Isolation Serveur : si l'utilisateur est serveur, forcer l'affichage exclusif de ses commandes
        const scopedOrders = allOrders.filter(o => {
          if (window.dmCurrentUser && window.dmCurrentUser.role === 'serveur') {
            const isMine = (o.serverId && Number(o.serverId) === Number(window.dmCurrentUser.id)) || 
                           (o.serverName === window.dmCurrentUser.nom_complet);
            if (!isMine) return false;
          } else if (currentScope === 'mine') {
            const isMine = (o.serverId && Number(o.serverId) === Number(window.dmCurrentUser.id)) || 
                           (o.serverName === window.dmCurrentUser.nom_complet);
            if (!isMine) return false;
          }
          return true;
        });

        let readyList = [];
        let kitchenList = [];
        let servedList = [];
        let paidList = [];

        // Comptages pour filtres basés sur le scope
        let cntReady = 0, cntPrep = 0, cntWait = 0, cntServed = 0, cntPaid = 0;
        scopedOrders.forEach(o => {
          if (o.status === 'prete') cntReady++;
          else if (o.status === 'en_preparation') cntPrep++;
          else if (o.status === 'en_attente') cntWait++;
          else if (o.status === 'servie') cntServed++;
          else if (o.status === 'payee' || o.isPaid) cntPaid++;
        });

        $('#filterCountAll').text(scopedOrders.length);
        $('#filterCountReady').text(cntReady);
        $('#filterCountPrep').text(cntPrep);
        $('#filterCountWait').text(cntWait);
        $('#filterCountServed').text(cntServed);
        $('#filterCountPaid').text(cntPaid);

        $('#readyOrdersCount').text(cntReady);
        $('#kitchenOrdersCount').text(cntPrep + cntWait);
        $('#servedOrdersCount').text(cntServed);
        $('#paidOrdersCount').text(cntPaid);

        // Filtrage textuel & catégoriel
        const matchesSearch = (o) => {
          if (!searchQuery) return true;
          const q = searchQuery.toLowerCase();
          const matchNum = o.orderNumber.toLowerCase().includes(q);
          const matchTable = String(o.tableNumber).includes(q);
          const matchItem = o.items && o.items.some(it => it.name.toLowerCase().includes(q));
          return matchNum || matchTable || matchItem;
        };

        scopedOrders.forEach(o => {
          if (!matchesSearch(o)) return;

          if (o.status === 'prete') {
            if (activeStatusFilter === 'all' || activeStatusFilter === 'prete') readyList.push(o);
          } else if (o.status === 'en_preparation' || o.status === 'en_attente') {
            if (activeStatusFilter === 'all' || activeStatusFilter === o.status) kitchenList.push(o);
          } else if (o.status === 'servie') {
            if (activeStatusFilter === 'all' || activeStatusFilter === 'servie') servedList.push(o);
          } else if (o.status === 'payee' || o.isPaid) {
            if (activeStatusFilter === 'all' || activeStatusFilter === 'payee') paidList.push(o);
          }
        });

        // 1. Rendu Section PRÊTES (Prioritaire)
        const $readyContainer = $('#readyOrdersContainer');
        $readyContainer.empty();
        if (readyList.length > 0) {
          $('#sectionReadyOrders').removeClass('d-none');
          readyList.forEach(order => {
            $readyContainer.append(buildOrderCard(order, 'ready'));
          });
        } else {
          if (activeStatusFilter === 'prete') $('#sectionReadyOrders').removeClass('d-none');
          else if (activeStatusFilter !== 'all') $('#sectionReadyOrders').addClass('d-none');
          else $('#sectionReadyOrders').addClass('d-none');
        }

        // 2. Rendu Section EN CUISINE
        const $kitchenContainer = $('#kitchenOrdersContainer');
        $kitchenContainer.empty();
        if (kitchenList.length > 0) {
          $('#sectionInKitchenOrders').removeClass('d-none');
          kitchenList.forEach(order => {
            $kitchenContainer.append(buildOrderCard(order, 'kitchen'));
          });
        } else {
          if (activeStatusFilter === 'en_preparation' || activeStatusFilter === 'en_attente') $('#sectionInKitchenOrders').removeClass('d-none');
          else $('#sectionInKitchenOrders').addClass('d-none');
        }

        // 3. Rendu Section SERVIES
        const $servedContainer = $('#servedOrdersContainer');
        $servedContainer.empty();
        if (servedList.length > 0) {
          $('#sectionServedOrders').removeClass('d-none');
          servedList.forEach(order => {
            $servedContainer.append(buildOrderCard(order, 'served'));
          });
        } else {
          if (activeStatusFilter === 'servie') $('#sectionServedOrders').removeClass('d-none');
          else $('#sectionServedOrders').addClass('d-none');
        }

        // 4. Rendu Section PAYÉES
        const $paidContainer = $('#paidOrdersContainer');
        $paidContainer.empty();
        if (paidList.length > 0) {
          $('#sectionPaidOrders').removeClass('d-none');
          const displayPaid = showAllPaid ? paidList : paidList.slice(0, 3);
          displayPaid.forEach(order => {
            $paidContainer.append(buildOrderCard(order, 'paid'));
          });
        } else {
          if (activeStatusFilter === 'payee') $('#sectionPaidOrders').removeClass('d-none');
          else $('#sectionPaidOrders').addClass('d-none');
        }

        // État vide général
        const totalDisplayed = readyList.length + kitchenList.length + servedList.length + paidList.length;
        if (totalDisplayed === 0) {
          $('#noOrdersState').removeClass('d-none');
        } else {
          $('#noOrdersState').addClass('d-none');
        }
      }

      function buildOrderCard(order, category) {
        let itemsHtml = order.items.map(it => `
          <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-light">
            <span class="small text-truncate" style="max-width: 75%;">
              <strong>${it.qty}x</strong> ${it.name}
            </span>
            <span class="small text-muted">${DineManagerApp.formatFCFA(it.price * it.qty)}</span>
          </div>
        `).join('');

        let statusBadge = '';
        let actionBtn = '';
        let cardClass = 'dm-card p-3 h-100';

        if (category === 'ready') {
          cardClass += ' dm-order-card-ready';
          statusBadge = '<span class="dm-badge dm-badge-ready"><i class="bi bi-bell-fill"></i> Prête à servir</span>';
          actionBtn = `
            <button class="dm-btn dm-btn-olive w-100 btn-mark-served" data-order-id="${order.id}">
              <i class="bi bi-check2-all me-1"></i>Marquer comme servie
            </button>
          `;
        } else if (category === 'kitchen') {
          if (order.status === 'en_preparation') {
            statusBadge = '<span class="dm-badge dm-badge-prep"><i class="bi bi-fire"></i> En préparation</span>';
            actionBtn = `
              <div class="p-2 text-center rounded bg-light border text-muted small fw-semibold">
                <i class="bi bi-clock-history text-dm-primary me-1"></i>En cours en cuisine…
              </div>
            `;
          } else {
            statusBadge = '<span class="dm-badge dm-badge-wait"><i class="bi bi-hourglass-split"></i> En attente</span>';
            actionBtn = `
              <div class="p-2 text-center rounded bg-light border text-muted small fw-semibold">
                <i class="bi bi-hourglass-split text-dm-butter me-1"></i>En attente de prise en charge
              </div>
            `;
          }
        } else if (category === 'served') {
          statusBadge = '<span class="dm-badge dm-badge-occupied"><i class="bi bi-check2-circle"></i> Servie</span>';
          const alreadySent = order.sentToCashier;
          actionBtn = `
            <button class="dm-btn ${alreadySent ? 'dm-btn-secondary disabled' : 'dm-btn-primary'} w-100 btn-send-cashier" data-order-id="${order.id}" ${alreadySent ? 'disabled' : ''}>
              <i class="bi bi-send-check me-1"></i>${alreadySent ? 'Transmise à la Caisse' : 'Envoyer en caisse'}
            </button>
          `;
        } else if (category === 'paid') {
          statusBadge = '<span class="dm-badge dm-badge-free"><i class="bi bi-check-all"></i> Payée</span>';
          actionBtn = `
            <div class="p-2 text-center rounded bg-success-subtle text-success small fw-semibold">
              <i class="bi bi-shield-check me-1"></i>Règlement validé (${order.paymentMethod || 'Payé'})
            </div>
          `;
        }

        return `
          <div class="col-12 col-md-6 col-xl-4">
            <div class="${cardClass}">
              <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                  <h4 class="h5 fw-bold mb-0">Table ${order.tableNumber}</h4>
                  <div class="text-muted small">${order.orderNumber} &bull; ${order.serverName}</div>
                </div>
                ${statusBadge}
              </div>

              <div class="my-3 flex-grow-1" style="max-height: 140px; overflow-y: auto;">
                ${itemsHtml}
              </div>

              <div class="pt-2 border-top mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="small text-muted"><i class="bi bi-clock me-1"></i>Prise ${DineManagerApp.timeAgo(order.createdAt)}</span>
                  <strong class="fs-5 text-dm-dark">${DineManagerApp.formatFCFA(order.total)}</strong>
                </div>
                ${actionBtn}
              </div>
            </div>
          </div>
        `;
      }

      // 1. Clic sur filtre par statut
      $('.dm-status-filter').on('click', function() {
        $('.dm-status-filter').removeClass('active btn-dark').addClass('btn-light');
        $(this).addClass('active btn-dark').removeClass('btn-light');
        activeStatusFilter = $(this).data('status');
        renderOrders();
      });

      // Scope Serveur (Mes Commandes vs Toutes)
      $('.dm-orders-scope').on('click', function() {
        $('.dm-orders-scope').removeClass('active btn-outline-primary').addClass('btn-outline-secondary');
        $(this).addClass('active btn-outline-primary').removeClass('btn-outline-secondary');
        currentScope = $(this).data('scope');
        renderOrders();
      });

      // 2. Recherche
      $('#orderSearchInput').on('input', function() {
        searchQuery = $(this).val().trim();
        renderOrders();
      });

      // 3. Rafraîchir
      $('#btnRefreshOrders').on('click', function() {
        renderOrders();
        DineManagerApp.showToast('Liste des commandes actualisée.', 'info');
      });

      // 4. Action : Marquer comme servie
      $(document).on('click', '.btn-mark-served', async function(e) {
        e.preventDefault();
        const orderId = $(this).data('order-id');
        if (orderId) {
          try {
            await window.dmStore.updateOrderStatus(orderId, 'servie');
            DineManagerApp.showToast(`Commande ${orderId} marquée comme servie !`, 'success');
            await renderOrders();
          } catch (err) {
            DineManagerApp.showToast(err.message || 'Erreur', 'danger');
          }
        }
      });

      // 5. Action : Envoyer en caisse
      $(document).on('click', '.btn-send-cashier', async function(e) {
        e.preventDefault();
        const orderId = $(this).data('order-id');
        if (orderId) {
          try {
            const res = await window.dmStore.sendOrderToCashier(orderId);
            DineManagerApp.showToast(`Commande transmise à la file de caisse avec succès !`, 'success');
            await renderOrders();
          } catch (err) {
            DineManagerApp.showToast(err.message || 'Erreur', 'danger');
          }
        }
      });

      // 6. Basculer tout l'historique payé
      $('#btnToggleAllPaidHistory').on('click', function() {
        showAllPaid = !showAllPaid;
        $(this).html(showAllPaid 
          ? '<i class="bi bi-chevron-up me-1"></i>Réduire l\'historique' 
          : '<i class="bi bi-clock-history me-1"></i>Voir tout l\'historique'
        );
        renderOrders();
      });

      // Écoute des mises à jour globales
      window.addEventListener('dm:store:updated', renderOrders);

      // Initialisation
      renderOrders();
    });
  </script>
</body>
</html>

