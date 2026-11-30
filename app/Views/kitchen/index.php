<?php
// Authentification et rôle vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Écran Cuisine (KDS) — DineManager</title>
  <meta name="description" content="Affichage Cuisine KDS DineManager - Suivi en direct des bons de commande, minuteurs et gestion du passe-plat.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800;900&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    /* Spécificités Écran Cuisine KDS Grand Format */
    body {
      background-color: #F0EAE1;
      font-size: 16px;
    }

    .dm-kds-board {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      min-height: calc(100vh - 120px);
    }

    @media (max-width: 991px) {
      .dm-kds-board {
        grid-template-columns: 1fr;
        gap: 16px;
      }
    }

    .dm-kds-column {
      background: #FFFFFF;
      border: 1px solid var(--dm-border-color);
      border-radius: var(--dm-radius-lg);
      padding: 18px;
      display: flex;
      flex-direction: column;
      box-shadow: 0 4px 14px rgba(43, 18, 16, 0.05);
    }

    .dm-kds-column-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding-bottom: 12px;
      margin-bottom: 14px;
      border-bottom: 2px solid var(--dm-border-color);
    }

    .dm-kds-tickets-container {
      flex-grow: 1;
      overflow-y: auto;
      max-height: calc(100vh - 200px);
      padding-right: 4px;
    }

    /* Ticket Cuisine haute lisibilité */
    .dm-ticket-card {
      background: var(--dm-bg-surface-warm);
      border: 2px solid var(--dm-border-color);
      border-radius: var(--dm-radius-md);
      margin-bottom: 14px;
      padding: 16px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.04);
      transition: var(--dm-transition);
    }

    .dm-ticket-card.urgent {
      border-color: #D32F2F !important;
      background: #FFF8F8 !important;
      box-shadow: 0 0 12px rgba(211, 47, 47, 0.25) !important;
    }

    .dm-ticket-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-bottom: 10px;
      border-bottom: 1px dashed var(--dm-border-color);
      margin-bottom: 12px;
    }

    .dm-ticket-table-badge {
      font-size: 1.35rem;
      font-weight: 800;
      color: var(--dm-text-main);
      background: #FFFFFF;
      padding: 4px 12px;
      border-radius: 8px;
      border: 1.5px solid var(--dm-border-color);
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }

    .dm-ticket-timer {
      font-family: monospace;
      font-size: 1.05rem;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 6px;
      background: #FFFFFF;
      border: 1px solid var(--dm-border-color);
    }

    .dm-ticket-timer.urgent {
      background: #FFEBEE;
      color: #C62828;
      border-color: #EF9A9A;
      animation: pulseAlert 2s infinite;
    }

    @keyframes pulseAlert {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.6; }
    }

    .dm-ticket-item-row {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 8px 0;
      border-bottom: 1px solid rgba(0, 0, 0, 0.05);
    }

    .dm-ticket-item-row:last-child {
      border-bottom: none;
    }

    .dm-ticket-qty {
      font-size: 1.25rem;
      font-weight: 800;
      min-width: 32px;
      color: var(--dm-primary);
      text-align: center;
      background: var(--dm-primary-soft);
      border-radius: 6px;
      padding: 2px 4px;
    }

    .dm-ticket-dish-name {
      font-size: 1.05rem;
      font-weight: 700;
      color: var(--dm-text-main);
      line-height: 1.3;
    }

    .dm-ticket-dish-note {
      font-size: 0.85rem;
      color: #C62828;
      font-weight: 600;
      background: #FFEBEE;
      padding: 3px 8px;
      border-radius: 4px;
      margin-top: 4px;
      display: inline-block;
    }

    .dm-ticket-actions {
      margin-top: 14px;
      padding-top: 10px;
      border-top: 1px solid rgba(0, 0, 0, 0.05);
    }
  </style>
</head>
<body>

  <!-- Navigation KDS Cuisine Minimale -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="cuisine" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Écran de Cuisine & Passe-Plat</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Décloisonnés -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="cuisine" class="dm-nav-link active">
          <i class="bi bi-fire text-dm-primary"></i>Cuisine 
        </a>
      
      </nav>

      <!-- Horloge KDS, Toggle Son & Profil Cuisinier -->
      <div class="d-flex align-items-center gap-2">
        <?php if ($authUser['role'] === 'gerant'): ?>
          <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Dashboard Gérant">
            <i class="bi bi-arrow-left me-1"></i>Retour Gérant
          </a>
        <?php endif; ?>

        <div class="d-none d-sm-flex align-items-center gap-2 px-3 py-1 rounded bg-white border">
          <i class="bi bi-clock-history text-dm-primary"></i>
          <span id="kdsLiveClock" class="fw-bold font-monospace fs-6">--:--:--</span>
        </div>

        <!-- Toggle Son KDS -->
        <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnToggleSound" title="Activer / Couper le son d'arrivée">
          <i class="bi bi-volume-up-fill" id="soundIcon"></i>
          <span class="d-none d-md-inline" id="soundStatusText">Son actif</span>
        </button>

        <!-- Profil Cuisinier & Déconnexion -->
        <a href="profil" class="d-none d-md-flex align-items-center gap-2 px-2 py-1 rounded bg-white border text-decoration-none text-reset" title="Mon Profil">
          <span class="fs-5">👨‍🍳</span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet'] ?? $authUser['name'] ?? 'Chef Cuisinier') ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;"><?= htmlspecialchars(($authUser['role'] ?? '') === 'gerant' ? 'Gérant (Vue KDS)' : 'Cuisinier') ?></div>
          </div>
        </a>

        <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal KDS (3 Colonnes Réelles : En Attente, En Préparation, Prêtes) -->
  <main class="container-fluid py-3 px-3 px-md-4">
    <div id="kdsConnectionAlert" class="alert alert-danger d-none m-3 mb-0 py-2 small" role="alert">
      <i class="bi bi-wifi-off me-1"></i><strong>Connexion au serveur perdue.</strong>
      Les nouveaux bons ne s'affichent plus. Nouvelle tentative automatique…
      <span class="kds-alert-detail text-muted"></span>
    </div>

    
    <!-- Barre de Contrôle & Simulation KDS -->
    <div class="dm-card p-3 mb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <!-- Compteurs rapides & Témoin Live -->
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="dm-kds-kpi-pill">
            <span class="text-muted small fw-bold">TOTAL ACTIFS :</span>
            <span class="fw-bold fs-6 text-dm-dark" id="kdsTotalActiveCount">0</span>
          </div>
          <div class="dm-kds-kpi-pill">
            <span class="text-muted small fw-bold text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>URGENTS (&gt;15m) :</span>
            <span class="fw-bold fs-6 text-danger" id="kdsUrgentCount">0</span>
          </div>
          <span class="badge bg-success-subtle text-success border border-success py-1 px-2 d-none d-sm-inline-flex align-items-center">
            <i class="bi bi-broadcast me-1 text-danger"></i>Direct automatique (3s)
          </span>
        </div>

        <!-- Filtres & Outils Démo -->
        <div class="d-flex flex-wrap align-items-center gap-2">
          <?php if ($authUser['role'] === 'gerant'): ?>
            <div class="btn-group btn-group-sm" role="group">
              <button type="button" class="btn btn-outline-primary active btn-cook-scope" data-scope="all">Toutes les cuisines</button>
              <button type="button" class="btn btn-outline-secondary btn-cook-scope" data-scope="mine">Bons spécifiques</button>
            </div>
          <?php else: ?>
            <span class="badge bg-white border text-dark px-3 py-2 rounded-pill small fw-bold">
              <i class="bi bi-shield-lock-fill text-danger me-1"></i>Bons assignés à <?= htmlspecialchars($authUser['nom_complet']) ?>
            </span>
          <?php endif; ?>

          <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-success active btn-kds-poste" data-poste="tous">Tous postes</button>
            <button type="button" class="btn btn-outline-success btn-kds-poste" data-poste="cuisine">Cuisine</button>
            <button type="button" class="btn btn-outline-success btn-kds-poste" data-poste="bar">Bar</button>
          </div>

          <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-outline-secondary active btn-kds-filter" data-filter="all">Tous</button>
            <button type="button" class="btn btn-outline-secondary btn-kds-filter" data-filter="urgent">Urgents (&gt;15m)</button>
          </div>

          <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnRefreshKds" title="Rafraîchir maintenant">
            <i class="bi bi-arrow-clockwise me-1"></i>Actualiser
          </button>
        </div>
      </div>
    </div>

    <div class="dm-kds-board">
      
      <!-- 1. EN ATTENTE : Commandes reçues à prendre en charge -->
      <div class="dm-kds-column">
        <div class="dm-kds-column-header">
          <div class="d-flex align-items-center gap-2">
            <span class="dm-badge dm-badge-wait fs-6 px-3 py-1">1. En Attente</span>
            <span class="fw-bold fs-4 text-dm-dark" id="countWaiting">0</span>
          </div>
          <small class="text-muted fw-bold">À démarrer</small>
        </div>

        <div class="dm-kds-tickets-container" id="containerWaiting">
          <!-- Tickets injectés ici -->
        </div>
      </div>

      <!-- 2. EN PRÉPARATION : Cuisson en cours -->
      <div class="dm-kds-column">
        <div class="dm-kds-column-header">
          <div class="d-flex align-items-center gap-2">
            <span class="dm-badge dm-badge-prep fs-6 px-3 py-1">2. En Préparation</span>
            <span class="fw-bold fs-4 text-dm-dark" id="countPrep">0</span>
          </div>
          <small class="text-muted fw-bold">Sur les fourneaux</small>
        </div>

        <div class="dm-kds-tickets-container" id="containerPrep">
          <!-- Tickets injectés ici -->
        </div>
      </div>

      <!-- 3. PRÊTES : Au passe-plat pour envoi en salle -->
      <div class="dm-kds-column">
        <div class="dm-kds-column-header">
          <div class="d-flex align-items-center gap-2">
            <span class="dm-badge dm-badge-ready fs-6 px-3 py-1">3. Prêtes (Passe-Plat)</span>
            <span class="fw-bold fs-4 text-dm-dark" id="countReady">0</span>
          </div>
          <small class="text-muted fw-bold">À enlever par le serveur</small>
        </div>

        <div class="dm-kds-tickets-container" id="containerReady">
          <!-- Tickets injectés ici -->
        </div>
      </div>

    </div>

  </main>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    window.dmCurrentUser = <?= json_encode($authUser) ?>;

    $(document).ready(function() {
      let isAudioEnabled = true;
      let currentKdsFilter = 'all';
      let currentCookScope = 'all';
      let lastKnownOrdersMap = {};
      let isInitialKdsPoll = true;

      // Horloge en direct
      function updateClock() {
        const now = new Date();
        $('#kdsLiveClock').text(now.toLocaleTimeString('fr-FR'));
      }
      setInterval(updateClock, 1000);
      updateClock();

      // Gestion toggle son
      $('#btnToggleSound').on('click', function() {
        isAudioEnabled = !isAudioEnabled;
        DineManagerApp.soundEnabled = isAudioEnabled;
        if (isAudioEnabled) {
          $('#soundIcon').removeClass('bi-volume-mute-fill').addClass('bi-volume-up-fill');
          $('#soundStatusText').text('Son actif');
          DineManagerApp.playChime();
        } else {
          $('#soundIcon').removeClass('bi-volume-up-fill').addClass('bi-volume-mute-fill');
          $('#soundStatusText').text('Son coupé');
        }
      });

      // Rendu des tickets KDS
      function renderKdsTickets() {
        const orders = window.dmStore.getOrders();
        const $waiting = $('#containerWaiting').empty();
        const $prep = $('#containerPrep').empty();
        const $ready = $('#containerReady').empty();

        // Récupérer tables pour connaître la zone
        const tables = window.dmStore.getTables();
        const tableMap = {};
        tables.forEach(t => tableMap[t.number] = t);

        // Scope cuisinier : Portée de la brigade ou de son propre plan de travail
        let filteredOrders = orders.filter(o => o.isPaid !== false);
        if (currentCookScope === 'mine' && window.dmCurrentUser && window.dmCurrentUser.id) {
          filteredOrders = filteredOrders.filter(o => o.cookId && Number(o.cookId) === Number(window.dmCurrentUser.id));
        }

        // Filtre par poste (Cuisine / Bar)
        if (window.currentKdsPoste && window.currentKdsPoste !== 'tous') {
          filteredOrders = filteredOrders.filter(o => (o.items || []).some(it => (it.poste || 'cuisine') === window.currentKdsPoste));
        }

        // Filtrage des commandes de cuisine actives
        let waitingOrders = filteredOrders.filter(o => o.status === 'en_attente');
        let prepOrders = filteredOrders.filter(o => o.status === 'en_preparation');
        let readyOrders = filteredOrders.filter(o => o.status === 'prete');

        const allActive = [...waitingOrders, ...prepOrders, ...readyOrders];
        const urgentCount = allActive.filter(o => DineManagerApp.timeDiffMin(o.createdAt) >= 15).length;

        $('#kdsTotalActiveCount').text(allActive.length);
        $('#kdsUrgentCount').text(urgentCount);

        // Filtre urgent
        if (currentKdsFilter === 'urgent') {
          waitingOrders = waitingOrders.filter(o => DineManagerApp.timeDiffMin(o.createdAt) >= 15);
          prepOrders = prepOrders.filter(o => DineManagerApp.timeDiffMin(o.createdAt) >= 15);
          readyOrders = readyOrders.filter(o => DineManagerApp.timeDiffMin(o.createdAt) >= 15);
        }

        // Tri : de la plus ancienne à la plus récente
        waitingOrders.sort((a, b) => new Date(a.createdAt) - new Date(b.createdAt));
        prepOrders.sort((a, b) => new Date(a.startedAt || a.createdAt) - new Date(b.startedAt || b.createdAt));
        readyOrders.sort((a, b) => new Date(b.readyAt || b.createdAt) - new Date(a.readyAt || a.createdAt));

        $('#countWaiting').text(waitingOrders.length);
        $('#countPrep').text(prepOrders.length);
        $('#countReady').text(readyOrders.length);

        // 1. En attente
        if (waitingOrders.length === 0) {
          $waiting.html(`
            <div class="text-center py-5 text-muted small">
              <i class="bi bi-inbox fs-1 d-block mb-2 text-muted" style="opacity:0.35;"></i>
              Aucun bon en attente.
            </div>
          `);
        } else {
          waitingOrders.forEach(o => $waiting.append(createTicketHtml(o, 'en_attente', tableMap)));
        }

        // 2. En préparation
        if (prepOrders.length === 0) {
          $prep.html(`
            <div class="text-center py-5 text-muted small">
              <i class="bi bi-fire fs-1 d-block mb-2 text-muted" style="opacity:0.35;"></i>
              Aucun plat en cours de cuisson.
            </div>
          `);
        } else {
          prepOrders.forEach(o => $prep.append(createTicketHtml(o, 'en_preparation', tableMap)));
        }

        // 3. Prêtes
        if (readyOrders.length === 0) {
          $ready.html(`
            <div class="text-center py-5 text-muted small">
              <i class="bi bi-bell fs-1 d-block mb-2 text-muted" style="opacity:0.35;"></i>
              Aucun plat au passe-plat.
            </div>
          `);
        } else {
          readyOrders.forEach(o => $ready.append(createTicketHtml(o, 'prete', tableMap)));
        }
      }

      function createTicketHtml(order, stage, tableMap) {
        const elapsedMin = DineManagerApp.timeDiffMin(order.createdAt);
        const isExceeded15Min = elapsedMin >= 15;
        const urgencyClass = isExceeded15Min ? 'urgent' : '';

        const tableInfo = (tableMap && tableMap[order.tableNumber]) || {};
        const zoneName = tableInfo.zoneName || 'Salle';

        const cookLabel = order.cookName 
          ? `<span class="badge bg-secondary-subtle text-dark border"><i class="bi bi-person-badge me-1"></i>${order.cookName}</span>` 
          : `<span class="badge bg-warning-subtle text-dark border"><i class="bi bi-person-dash me-1"></i>Non assigné</span>`;

        const isAssignedToMe = window.dmCurrentUser && order.cookId && Number(order.cookId) === Number(window.dmCurrentUser.id);

        let claimBtnHtml = '';
        if (!isAssignedToMe && window.dmCurrentUser && window.dmCurrentUser.role === 'cuisinier') {
          claimBtnHtml = `
            <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm w-100 mb-2 btn-claim-cook" data-order-id="${order.id}">
              <i class="bi bi-hand-index-thumb me-1"></i>M'assigner ce bon
            </button>
          `;
        }

        const itemsList = order.items.map(it => `
          <div class="dm-ticket-item-row strikeable" title="Cliquer pour cocher/décocher cet article préparé">
            <span class="dm-ticket-qty">${it.qty}x</span>
            <div class="flex-grow-1">
              <div class="dm-ticket-dish-name">${it.name}</div>
              ${it.note ? `<div class="dm-ticket-dish-note"><i class="bi bi-exclamation-triangle-fill me-1"></i>${it.note}</div>` : ''}
            </div>
          </div>
        `).join('');

        let actionBtnHtml = '';
        if (stage === 'en_attente') {
          actionBtnHtml = `
            ${claimBtnHtml}
            <button type="button" class="dm-btn dm-btn-primary w-100 py-2 fs-6 fw-bold btn-kds-action shadow-sm" data-action="start" data-order-id="${order.id}">
              <i class="bi bi-play-circle-fill me-1"></i>Démarrer la Préparation
            </button>
          `;
        } else if (stage === 'en_preparation') {
          actionBtnHtml = `
            <button type="button" class="dm-btn dm-btn-olive w-100 py-2 fs-6 fw-bold btn-kds-action shadow-sm" data-action="ready" data-order-id="${order.id}">
              <i class="bi bi-check-circle-fill me-1"></i>Marquer Prête (Passe-Plat)
            </button>
          `;
        } else {
          actionBtnHtml = `
            <div class="d-flex flex-column gap-2">
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm w-100 btn-kds-action" data-action="beep" data-order-id="${order.id}">
                <i class="bi bi-bell-fill me-1 text-warning"></i>Bip Rappel Serveur (${order.serverName})
              </button>
              <button type="button" class="dm-btn dm-btn-olive dm-btn-sm w-100 fw-bold btn-kds-action" data-action="served" data-order-id="${order.id}">
                <i class="bi bi-check-all me-1"></i>Servie en Salle & Vers Caisse
              </button>
            </div>
          `;
        }

        return `
          <div class="dm-ticket-card ${urgencyClass}" id="ticket-${order.id}">
            <div class="dm-ticket-header">
              <div class="dm-ticket-table-badge">
                <i class="bi bi-grid-fill text-muted"></i> Table ${order.tableNumber}
                <span class="badge bg-light text-muted border small ms-1" style="font-size: 0.70rem;">${zoneName}</span>
              </div>
              <div class="text-end">
                <div class="dm-ticket-timer ${urgencyClass}">
                  <i class="bi bi-stopwatch me-1"></i>${elapsedMin} min
                </div>
                <div class="small text-muted mt-1 font-monospace" style="font-size: 0.72rem;">${order.orderNumber}</div>
              </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2 px-1 text-muted small" style="font-size: 0.78rem;">
              <span><i class="bi bi-person me-1"></i>Serveur : <strong>${order.serverName}</strong></span>
              <div>${cookLabel}</div>
            </div>

            <div class="dm-ticket-items">
              ${itemsList}
            </div>

            <div class="dm-ticket-actions">
              ${actionBtnHtml}
            </div>
          </div>
        `;
      }

      // Actions changement d'état KDS
      $(document).on('click', '.btn-kds-action', async function() {
        const action = $(this).data('action');
        const orderId = $(this).data('order-id');
        const $btn = $(this);
        $btn.prop('disabled', true);

        try {
          if (action === 'start') {
            await window.dmStore.updateOrderStatus(orderId, 'en_preparation');
            if (window.dmCurrentUser && window.dmCurrentUser.id) {
              await fetch('api/orders.php?action=assign_cook', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ orderId: orderId, cookId: window.dmCurrentUser.id })
              }).catch(function() {});
            }
            DineManagerApp.showToast(`Préparation démarrée pour ${orderId}.`, 'info');
          } else if (action === 'ready') {
            await window.dmStore.updateOrderStatus(orderId, 'prete');
            DineManagerApp.playChime();
            DineManagerApp.showToast(`Commande ${orderId} marquée comme prête ! Notifiée en salle.`, 'success');
          } else if (action === 'beep') {
            DineManagerApp.playChime();
            const o = window.dmStore.getOrder(orderId);
            DineManagerApp.showToast(`Bip sonore envoyé au serveur ${o ? o.serverName : ''} pour Table ${o ? o.tableNumber : ''} !`, 'warning');
          } else if (action === 'served') {
            await window.dmStore.updateOrderStatus(orderId, 'servie');
            await window.dmStore.sendOrderToCashier(orderId);
            const o = window.dmStore.getOrder(orderId);
            DineManagerApp.showToast(`Commande Table ${o ? o.tableNumber : ''} servie et transmise en Caisse !`, 'success');
          }
          await window.dmStore.fetchOrders();
          renderKdsTickets();
        } catch (err) {
          $btn.prop('disabled', false);
          DineManagerApp.showToast(err.message || 'Erreur lors de la mise à jour du bon.', 'danger');
        }
      });

      // Assigner cuisinier
      $(document).on('click', '.btn-claim-cook', async function() {
        const orderId = $(this).data('order-id');
        if (!window.dmCurrentUser || !window.dmCurrentUser.id) return;
        
        const cookId = window.dmCurrentUser.id;
        const cookName = window.dmCurrentUser.nom_complet || window.dmCurrentUser.name;

        try {
          const resp = await fetch('api/orders.php?action=assign_cook', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ orderId: orderId, cookId: cookId })
          });
          const res = await resp.json();
          if (res && res.success) {
            await window.dmStore.fetchOrders();
            DineManagerApp.showToast(`Bon pris en charge par ${cookName} !`, 'success');
            renderKdsTickets();
          } else {
            throw new Error(res.error || 'Erreur');
          }
        } catch (err) {
          DineManagerApp.showToast(err.message || 'Erreur d\'assignation.', 'danger');
        }
      });

      // Clic pour rayer / dé-rayer un article sur le ticket
      $(document).on('click', '.dm-ticket-item-row.strikeable', function() {
        $(this).toggleClass('is-done');
      });

      // Filtre boutons KDS
      $('.btn-kds-filter').on('click', function() {
        $('.btn-kds-filter').removeClass('active');
        $(this).addClass('active');
        currentKdsFilter = $(this).data('filter');
        renderKdsTickets();
      });

      // Filtre scope cuisinier (Tous vs Mes bons)
      $('.btn-cook-scope').on('click', function() {
        $('.btn-cook-scope').removeClass('active btn-outline-primary').addClass('btn-outline-secondary');
        $(this).addClass('active btn-outline-primary').removeClass('btn-outline-secondary');
        currentCookScope = $(this).data('scope');
        renderKdsTickets();
      });

      $('#btnRefreshKds').on('click', function() {
        pollKitchenOrders();
        DineManagerApp.showToast('Écran KDS cuisine actualisé en direct.', 'info');
      });

      // Polling automatique : les bons arrivent sans actualiser la page
      let pollFailures = 0;
      async function pollKitchenOrders() {
        try {
          // active=1 : seulement les bons à traiter ; paramètre _ + no-store : jamais de réponse en cache
          const resp = await fetch('api/orders.php?active=1&_=' + Date.now(), {
            cache: 'no-store',
            headers: { 'Accept': 'application/json' }
          });
          if (resp.status === 401) { window.location.href = 'login'; return; }
          const res = await resp.json();
          const serverOrders = res && res.success ? (res.orders || (res.data && res.data.orders) || []) : null;

          if (!Array.isArray(serverOrders)) {
            throw new Error((res && res.error) || 'Réponse inattendue du serveur');
          }

          pollFailures = 0;
          $('#kdsConnectionAlert').addClass('d-none');

          // Détection de nouveaux bons en attente (carillon)
          if (!isInitialKdsPoll) {
            const newOrders = serverOrders.filter(o => o.status === 'en_attente' && !lastKnownOrdersMap[o.id]);
            if (newOrders.length > 0) {
              if (isAudioEnabled) DineManagerApp.playChime();
              DineManagerApp.showToast(`Nouveau bon reçu : ${newOrders[0].orderNumber} (Table ${newOrders[0].tableNumber}) !`, 'success');
            }
          }

          lastKnownOrdersMap = {};
          serverOrders.forEach(o => lastKnownOrdersMap[o.id] = true);
          isInitialKdsPoll = false;

          if (window.dmStore) {
            window.dmStore.orders = serverOrders;
          }
          renderKdsTickets();
        } catch (e) {
          pollFailures++;
          console.error('[KDS] Échec de la récupération des bons :', e);
          if (pollFailures >= 2) {
            $('#kdsConnectionAlert').removeClass('d-none').find('.kds-alert-detail').text(e.message || '');
          }
        }
      }

      // Écoute des événements locaux
      window.addEventListener('dm:store:updated', renderKdsTickets);

      // Filtre par poste (Tous / Cuisine / Bar)
      window.currentKdsPoste = 'tous';
      $(document).on('click', '.btn-kds-poste', function() {
        $('.btn-kds-poste').removeClass('active');
        $(this).addClass('active');
        window.currentKdsPoste = $(this).data('poste');
        renderKdsTickets();
      });

      // Polling actif toutes les 3 secondes (temps réel continu sans actualiser le navigateur)
      pollKitchenOrders();
      setInterval(pollKitchenOrders, 3000);
    });
  </script>
</body>
</html>

