<?php
// Authentification et rôle serveur vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
$cooksList = $cooksList ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Prise de Commande — DineManager</title>
  <meta name="description" content="Composition et validation rapide des commandes restaurant sur mobile et desktop - DineManager.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    /* Spécificités prise de commande */
    .dm-order-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 16px;
    }
    @media (max-width: 576px) {
      .dm-order-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
      }
      .dm-dish-info {
        padding: 10px;
      }
      .dm-dish-img-wrap {
        height: 110px;
      }
      .dm-dish-name {
        font-size: 0.86rem;
      }
      .dm-dish-desc {
        display: none;
      }
      .dm-dish-price {
        font-size: 0.92rem;
      }
    }
    .dm-dish-card.is-unavailable {
      opacity: 0.65;
      filter: grayscale(0.4);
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
          <p class="dm-brand-subtitle">Prise de Commande</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Serveur -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="serveur" class="dm-nav-link">
          <i class="bi bi-grid-3x3-gap"></i>Plan de Salle
        </a>
        <a href="prise-commande" class="dm-nav-link active">
          <i class="bi bi-plus-circle-fill text-dm-primary"></i>Prise Rapide
        </a>
        <a href="commandes" class="dm-nav-link">
          <i class="bi bi-card-checklist"></i>Mes Commandes
          <span class="dm-nav-badge bg-dm-olive-soft text-dm-olive" id="dmNavBadgeReady" style="display:none;">0</span>
        </a>
      </nav>

      <!-- Bouton Retour Salle, Profil & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
        <a href="serveur" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au plan de salle">
          <i class="bi bi-arrow-left me-1"></i><span class="d-none d-sm-inline">Retour Salle</span>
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
  <main class="container-fluid py-3 px-2 px-md-4">
    <div class="row g-3">
      
      <!-- Colonne Principale : Sélection table, filtres, catalogue plats -->
      <div class="col-12 col-lg-8 col-xl-8">
        
        <!-- Barre Supérieure : Sélecteur de Table & Recherche Instantanée -->
        <div class="dm-card p-3 mb-3">
          <div class="row g-2 align-items-center">
            
            <!-- Sélecteur Table pré-rempli -->
            <div class="col-12 col-sm-6 col-md-3">
              <label class="dm-label mb-1" for="selectOrderTable">
                <i class="bi bi-geo-alt-fill text-dm-primary me-1"></i>Table
              </label>
              <select id="selectOrderTable" class="form-select form-select-sm dm-input" style="font-weight: 700; height: 42px;">
                <!-- Rempli dynamiquement -->
              </select>
            </div>

            <!-- Sélecteur Cuisinier Assigné -->
            <div class="col-12 col-sm-6 col-md-4">
              <label class="dm-label mb-1" for="selectOrderCook">
                <i class="bi bi-fire text-danger me-1"></i>Cuisinier Assigné
              </label>
              <select id="selectOrderCook" class="form-select form-select-sm dm-input" style="font-weight: 700; height: 42px;">
                <?php foreach ($cooksList as $c): ?>
                  <option value="<?= (int)$c['id'] ?>" data-name="<?= htmlspecialchars($c['nom_complet']) ?>">
                    <?= htmlspecialchars($c['avatar'] ?: '👨‍🍳') ?> <?= htmlspecialchars($c['nom_complet']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Recherche instantanée -->
            <div class="col-12 col-md-5">
              <label class="dm-label mb-1" for="searchDishInput">
                <i class="bi bi-search text-muted me-1"></i>Recherche rapide plat / boisson
              </label>
              <div class="dm-input-group">
                <input type="text" id="searchDishInput" class="dm-input dm-input-sm" style="height: 42px;" placeholder="Ex : ndolé, eru, poisson, jus, cocktail...">
                <button type="button" class="dm-input-icon border-0 bg-transparent" id="clearSearchBtn" style="display: none;">
                  <i class="bi bi-x-circle-fill text-muted"></i>
                </button>
              </div>
            </div>

          </div>

          <!-- Badge d'état de commande sur la table -->
          <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center small" id="cartModeStatusArea">
            <div id="cartModeBadge">
              <span class="badge bg-success-subtle text-success"><i class="bi bi-plus-circle me-1"></i>Nouvelle Commande</span>
            </div>
            <div class="text-muted" id="tableOccupancyNote"></div>
          </div>
        </div>

        <!-- Filtres Catégories (Pills) -->
        <div class="dm-cat-pills-bar mb-3" id="categoriesPillsContainer">
          <!-- Injecté dynamiquement -->
        </div>

        <!-- Grille des Plats Disponibles -->
        <div class="dm-order-grid" id="dishesGridContainer">
          <!-- Injecté dynamiquement -->
        </div>

      </div>

      <!-- Colonne Droite Desktop : Panier & Récapitulatif -->
      <div class="col-12 col-lg-4 col-xl-4 d-none d-lg-block">
        <div class="dm-card p-3 sticky-top" style="top: 86px;">
          
          <!-- En-tête Panier -->
          <div class="d-flex justify-content-between align-items-center pb-2 border-bottom mb-2">
            <div>
              <h3 class="h6 mb-0 fw-bold">Commande en cours</h3>
              <small class="text-muted" id="cartTableSummary">Table non définie</small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="btnClearCart" title="Vider le panier" style="font-size: 0.72rem;">
              <i class="bi bi-trash me-1"></i>Vider
            </button>
          </div>

          <!-- Liste des articles commandés -->
          <div class="dm-cart-items-container" id="cartItemsList" style="max-height: calc(100vh - 360px); overflow-y: auto;">
            <!-- Injecté dynamiquement -->
          </div>

          <!-- Pied de panier & Bouton de validation -->
          <div class="pt-3 border-top mt-2">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="text-muted small">Nombre de plats</span>
              <strong id="cartItemsCountText">0 article</strong>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="fs-6 fw-bold">Total TTC</span>
              <strong class="fs-4 text-dm-dark" id="cartTotalPriceText">0 FCFA</strong>
            </div>

            <button type="button" class="dm-btn dm-btn-primary w-100 py-2 fs-6 fw-bold" id="btnValidateOrder" disabled>
              <i class="bi bi-send-check me-1"></i>Valider & Envoyer en Cuisine
            </button>
          </div>

        </div>
      </div>

    </div>
  </main>

  <!-- Barre Flottante Panier Mobile (Sticky Bottom Cart Bar) -->
  <div class="dm-mobile-cart-bar" id="mobileCartBar">
    <div class="dm-mobile-cart-bar-inner">
      <div class="dm-mobile-cart-info" id="btnOpenMobileCartDrawer">
        <div class="dm-mobile-cart-badge-wrap">
          <i class="bi bi-basket2-fill fs-5"></i>
          <span class="dm-mobile-cart-badge" id="mobileCartCountBadge">0</span>
        </div>
        <div>
          <div class="dm-mobile-cart-total" id="mobileCartTotalText">0 FCFA</div>
          <div class="dm-mobile-cart-sub" id="mobileCartItemsSummary">Panier vide</div>
        </div>
      </div>

      <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnValidateOrderMobile" disabled>
        Valider <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>

  <!-- Offcanvas Panier Mobile Complet -->
  <div class="offcanvas offcanvas-bottom dm-cart-offcanvas" tabindex="-1" id="mobileCartOffcanvas" aria-labelledby="mobileCartOffcanvasLabel" style="height: 75vh;">
    <div class="offcanvas-header border-bottom">
      <div>
        <h5 class="offcanvas-title fw-bold" id="mobileCartOffcanvasLabel">Panier de Commande</h5>
        <small class="text-muted">Table <span id="mobileDrawerTableNum">#--</span></small>
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
    </div>

    <div class="offcanvas-body p-3">
      <div id="mobileCartDrawerItemsList">
        <!-- Articles du panier mobile -->
      </div>
    </div>

    <div class="p-3 border-top bg-white">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="fs-6 fw-bold">Total</span>
        <strong class="fs-4 text-dm-dark" id="mobileDrawerTotalText">0 FCFA</strong>
      </div>
      <button type="button" class="dm-btn dm-btn-primary w-100 py-2 fs-6 fw-bold" id="btnDrawerValidateOrder">
        <i class="bi bi-send-check me-1"></i>Valider & Envoyer en Cuisine
      </button>
    </div>
  </div>

  <!-- Modal Confirmation Commande Envoyée -->
  <div class="modal fade" id="orderSuccessModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content text-center py-4 px-3">
        <div class="mb-3">
          <i class="bi bi-check-circle-fill text-dm-olive" style="font-size: 3.5rem;"></i>
        </div>
        <h3 class="h4 fw-bold mb-1" id="modalSuccessTitle">Commande Validée !</h3>
        <p class="text-muted small mb-3" id="modalSuccessDesc">
          Les bons ont été transmis instantanément sur l'écran KDS de la cuisine.
        </p>

        <div class="p-3 rounded mb-3 bg-light text-start small">
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted">Numéro de commande</span>
            <strong id="modalSuccessOrderNum">CMD-XXXX</strong>
          </div>
          <div class="d-flex justify-content-between py-1 border-bottom">
            <span class="text-muted">Table</span>
            <strong id="modalSuccessTable">Table #X</strong>
          </div>
          <div class="d-flex justify-content-between py-1">
            <span class="text-muted">Montant</span>
            <strong class="text-dm-dark fs-6" id="modalSuccessTotal">0 FCFA</strong>
          </div>
        </div>

        <div class="d-flex gap-2">
          <a href="serveur" class="dm-btn dm-btn-secondary flex-grow-1">
            <i class="bi bi-grid-3x3-gap me-1"></i>Retour Salle
          </a>
          <a href="commandes" class="dm-btn dm-btn-primary flex-grow-1">
            <i class="bi bi-card-checklist me-1"></i>Suivre Service
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    window.dmCurrentUser = <?= json_encode($authUser) ?>;

    $(document).ready(function() {
      const urlParams = new URLSearchParams(window.location.search);
      const selectedTableParam = urlParams.get('table');

      let currentTableId = null;
      let currentTableNumber = null;
      let currentExistingOrderId = null;
      let cartItems = []; // [{ dishId, name, price, qty, note }]
      let activeCategory = 'cat-all';
      let dishSearchQuery = '';

      // 1. Initialiser le sélecteur de tables
      async function initTableSelect() {
        if (window.dmStore && typeof window.dmStore.fetchTables === 'function') {
          await Promise.allSettled([window.dmStore.fetchTables(), window.dmStore.fetchOrders()]);
        }
        const tables = window.dmStore ? window.dmStore.getTables() : [];
        const $select = $('#selectOrderTable');
        $select.empty();

        let initialTable = null;

        tables.forEach(t => {
          let statusText = t.status === 'free' ? 'Libre' : (t.status === 'ready' ? 'Prête' : 'Occupée');
          let isSelected = false;

          if (selectedTableParam && (Number(selectedTableParam) === t.number || selectedTableParam === t.id)) {
            isSelected = true;
            initialTable = t;
          } else if (!initialTable && t.status === 'free') {
            initialTable = t;
            isSelected = true;
          }

          $select.append(`
            <option value="${t.id}" data-num="${t.number}" ${isSelected ? 'selected' : ''}>
              Table ${t.number} (${t.capacity} pers) — ${statusText}
            </option>
          `);
        });

        if (!initialTable && tables.length > 0) {
          initialTable = tables[0];
        }

        if (initialTable) {
          currentTableId = initialTable.id;
          currentTableNumber = initialTable.number;
          $select.val(currentTableId);
          loadCartForTable(currentTableId, currentTableNumber);
        }
      }

      function updateTableDisplay() {
        $('#cartTableSummary').text(`Table ${currentTableNumber}`);
        $('#mobileDrawerTableNum').text(`#${currentTableNumber}`);
      }

      // CORRECTION ESSENTIELLE : Charger les plats déjà commandés si la table est occupée !
      function loadCartForTable(tableId, tableNum) {
        updateTableDisplay();
        const existingOrder = window.dmStore.getOrderByTable(tableId) || window.dmStore.getOrderByTable(tableNum);

        if (existingOrder) {
          currentExistingOrderId = existingOrder.id;
          // Précharge les articles existants
          cartItems = existingOrder.items.map(it => ({ ...it, dishId: it.dishId || it.id }));   // les plats déjà commandés portent leur code dans « id »

          $('#cartModeBadge').html(
            `<span class="badge bg-warning text-dark"><i class="bi bi-pencil-square me-1"></i>Complément sur ${existingOrder.orderNumber}</span>`
          );
          $('#tableOccupancyNote').html(`Commande existante (${existingOrder.items.length} plats)`);
          $('#btnValidateOrder').html('<i class="bi bi-check2-circle me-1"></i>Enregistrer ajouts & modifications');
          $('#btnValidateOrderMobile').html('<i class="bi bi-check2-circle me-1"></i>Enregistrer ajouts');
          $('#btnDrawerValidateOrder').html('<i class="bi bi-check2-circle me-1"></i>Enregistrer ajouts');
        } else {
          currentExistingOrderId = null;
          cartItems = [];

          $('#cartModeBadge').html(
            `<span class="badge bg-success-subtle text-success"><i class="bi bi-plus-circle me-1"></i>Nouvelle Commande</span>`
          );
          $('#tableOccupancyNote').text('Table libre');
          $('#btnValidateOrder').html('<i class="bi bi-send-check me-1"></i>Valider & Envoyer en Cuisine');
          $('#btnValidateOrderMobile').html('Valider <i class="bi bi-arrow-right ms-1"></i>');
          $('#btnDrawerValidateOrder').html('<i class="bi bi-send-check me-1"></i>Valider & Envoyer en Cuisine');
        }

        renderCart();
        renderDishes();
      }

      $('#selectOrderTable').on('change', function() {
        currentTableId = $(this).val();
        currentTableNumber = $(this).find('option:selected').data('num');
        loadCartForTable(currentTableId, currentTableNumber);
      });

      // 2. Initialiser les catégories
      function renderCategories() {
        // Pastille « Tout » + catégories de la base (id = code, name = nom, icon = icône)
        const categories = [{ id: 'cat-all', name: 'Tout', icon: 'bi-grid' }]
          .concat(window.dmStore.getCategories().filter(c => c && c.id !== 'cat-all'));
        const $catContainer = $('#categoriesPillsContainer');
        $catContainer.empty();

        categories.forEach(cat => {
          const isActive = cat.id === activeCategory;
          $catContainer.append(`
            <button type="button" class="dm-cat-pill ${isActive ? 'active' : ''}" data-cat-id="${cat.id}">
              <i class="bi ${cat.icon || 'bi-grid'}"></i>
              ${cat.name || cat.nom || ''}
            </button>
          `);
        });

        $('.dm-cat-pill').on('click', function() {
          $('.dm-cat-pill').removeClass('active');
          $(this).addClass('active');
          activeCategory = $(this).data('cat-id');
          renderDishes();
        });
      }

      // 3. Afficher les plats avec gestion stricte de la rupture de stock
      function renderDishes() {
        const dishes = window.dmStore.getDishes(activeCategory, dishSearchQuery);
        const $grid = $('#dishesGridContainer');
        $grid.empty();

        if (dishes.length === 0) {
          $grid.html(`
            <div class="col-12 dm-empty-state w-100" style="grid-column: 1 / -1;">
              <i class="bi bi-search dm-empty-state-icon"></i>
              <div class="dm-empty-state-title">Aucun plat trouvé</div>
              <p class="dm-empty-state-desc">Essayez un autre mot-clé ou changez de catégorie.</p>
              <button class="dm-btn dm-btn-secondary" onclick="$('#searchDishInput').val(''); dishSearchQuery=''; renderDishes();">
                Réinitialiser la recherche
              </button>
            </div>
          `);
          return;
        }

        dishes.forEach(dish => {
          const inCart = cartItems.find(it => it.dishId === dish.id);
          const currentQty = inCart ? inCart.qty : 0;
          const isAvailable = dish.available !== false;

          const card = `
            <div class="dm-dish-card ${!isAvailable ? 'is-unavailable' : ''}" id="dishCard-${dish.id}">
              <div class="dm-dish-img-wrap position-relative">
                <img src="${dish.image}" alt="${dish.name}" class="dm-dish-img" loading="lazy">
                <span class="dm-dish-badge-origin">${dish.origin || 'Maison'}</span>
                ${!isAvailable ? '<span class="badge bg-danger position-absolute top-0 end-0 m-2"><i class="bi bi-slash-circle me-1"></i>En rupture</span>' : ''}
              </div>
              <div class="dm-dish-info">
                <div>
                  <h3 class="dm-dish-name">${dish.name}</h3>
                  <p class="dm-dish-desc">${dish.desc}</p>
                </div>
                <div class="dm-dish-price-action">
                  <div class="dm-dish-price">${DineManagerApp.formatFCFA(dish.price)}</div>
                  ${!isAvailable ? `
                    <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" disabled style="opacity: 0.6; cursor: not-allowed;">
                      <i class="bi bi-x-circle me-1"></i>Indisponible
                    </button>
                  ` : currentQty > 0 ? `
                    <div class="dm-qty-controls">
                      <button type="button" class="dm-qty-btn btn-change-qty" data-dish-id="${dish.id}" data-delta="-1">
                        <i class="bi bi-dash"></i>
                      </button>
                      <span class="dm-qty-number">${currentQty}</span>
                      <button type="button" class="dm-qty-btn btn-change-qty" data-dish-id="${dish.id}" data-delta="1">
                        <i class="bi bi-plus"></i>
                      </button>
                    </div>
                  ` : `
                    <button type="button" class="dm-btn dm-btn-primary dm-btn-sm btn-add-dish" data-dish-id="${dish.id}">
                      <i class="bi bi-plus"></i>Ajouter
                    </button>
                  `}
                </div>
              </div>
            </div>
          `;
          $grid.append(card);
        });
      }

      // 4. Gestion du panier
      function addToCart(dishId) {
        const dish = window.dmStore.getDish(dishId);
        if (!dish || dish.available === false) {
          DineManagerApp.showToast('Ce plat est actuellement en rupture de stock en cuisine.', 'warning');
          return;
        }

        const existing = cartItems.find(it => it.dishId === dishId);
        if (existing) {
          existing.qty += 1;
        } else {
          cartItems.push({
            dishId: dish.id,
            name: dish.name,
            price: dish.price,
            qty: 1,
            note: ''
          });
        }

        renderCart();
        renderDishes();
        DineManagerApp.showToast(`Ajouté : ${dish.name}`, 'info');
      }

      function changeQty(dishId, delta) {
        const existing = cartItems.find(it => it.dishId === dishId);
        if (!existing) return;

        existing.qty += delta;
        if (existing.qty <= 0) {
          cartItems = cartItems.filter(it => it.dishId !== dishId);
        }

        renderCart();
        renderDishes();
      }

      function updateItemNote(dishId, noteText) {
        const existing = cartItems.find(it => it.dishId === dishId);
        if (existing) {
          existing.note = noteText;
        }
      }

      function renderCart() {
        const $desktopList = $('#cartItemsList');
        const $mobileList = $('#mobileCartDrawerItemsList');
        $desktopList.empty();
        $mobileList.empty();

        let total = 0;
        let count = 0;

        if (cartItems.length === 0) {
          const emptyHtml = `
            <div class="text-center py-4 text-muted">
              <i class="bi bi-basket2 fs-2 d-block mb-2 text-muted" style="opacity: 0.5;"></i>
              <div class="small fw-semibold">Le panier est vide</div>
              <div style="font-size: 0.75rem;">Cliquez sur « Ajouter » pour composer la commande.</div>
            </div>
          `;
          $desktopList.html(emptyHtml);
          $mobileList.html(emptyHtml);
          $('#btnValidateOrder').prop('disabled', true);
          $('#btnValidateOrderMobile').prop('disabled', true);
          $('#mobileCartBar').removeClass('has-items');
        } else {
          cartItems.forEach(item => {
            total += item.price * item.qty;
            count += item.qty;

            // Vérifie si le plat a été mis en rupture
            const dishRef = window.dmStore.getDish(item.dishId);
            const isRupture = dishRef && dishRef.available === false;

            const itemHtml = `
              <div class="dm-cart-item">
                <div class="dm-cart-item-header">
                  <div>
                    <span class="dm-cart-item-name">${item.name}</span>
                    ${isRupture ? '<span class="badge bg-danger ms-1" style="font-size: 0.65rem;">Rupture déclarée</span>' : ''}
                  </div>
                  <span class="fw-bold">${DineManagerApp.formatFCFA(item.price * item.qty)}</span>
                </div>
                
                <input type="text" class="dm-dish-note-input input-dish-note" 
                       data-dish-id="${item.dishId}" 
                       placeholder="Ex: sans piment, bien cuit..." 
                       value="${item.note || ''}">

                <div class="dm-cart-item-actions">
                  <span class="small text-muted">${DineManagerApp.formatFCFA(item.price)} unitaire</span>
                  <div class="dm-qty-controls">
                    <button type="button" class="dm-qty-btn btn-change-qty" data-dish-id="${item.dishId}" data-delta="-1">
                      <i class="bi bi-dash"></i>
                    </button>
                    <span class="dm-qty-number">${item.qty}</span>
                    <button type="button" class="dm-qty-btn btn-change-qty" data-dish-id="${item.dishId}" data-delta="1">
                      <i class="bi bi-plus"></i>
                    </button>
                  </div>
                </div>
              </div>
            `;
            $desktopList.append(itemHtml);
            $mobileList.append(itemHtml);
          });

          $('#btnValidateOrder').prop('disabled', false);
          $('#btnValidateOrderMobile').prop('disabled', false);
          $('#mobileCartBar').addClass('has-items');
        }

        const totalFormatted = DineManagerApp.formatFCFA(total);
        $('#cartTotalPriceText').text(totalFormatted);
        $('#cartItemsCountText').text(`${count} article(s)`);

        // Mobile
        $('#mobileCartCountBadge').text(count);
        $('#mobileCartTotalText').text(totalFormatted);
        $('#mobileCartItemsSummary').text(`${count} plat(s)`);
        $('#mobileDrawerTotalText').text(totalFormatted);
      }

      // Événements d'ajout et de quantité
      $(document).on('click', '.btn-add-dish', function() {
        const dishId = $(this).data('dish-id');
        addToCart(dishId);
      });

      $(document).on('click', '.btn-change-qty', function() {
        const dishId = $(this).data('dish-id');
        const delta = Number($(this).data('delta'));
        changeQty(dishId, delta);
      });

      $(document).on('input', '.input-dish-note', function() {
        const dishId = $(this).data('dish-id');
        updateItemNote(dishId, $(this).val());
      });

      $('#btnClearCart').on('click', function() {
        if (cartItems.length > 0 && confirm('Voulez-vous réinitialiser le panier de cette table ?')) {
          cartItems = [];
          renderCart();
          renderDishes();
        }
      });

      // Recherche instantanée
      $('#searchDishInput').on('input', function() {
        dishSearchQuery = $(this).val();
        if (dishSearchQuery.trim()) {
          $('#clearSearchBtn').show();
        } else {
          $('#clearSearchBtn').hide();
        }
        renderDishes();
      });

      $('#clearSearchBtn').on('click', function() {
        $('#searchDishInput').val('');
        dishSearchQuery = '';
        $(this).hide();
        renderDishes();
      });

      // Ouverture Drawer Mobile
      $('#btnOpenMobileCartDrawer, #mobileCartBar').on('click', function(e) {
        if (!$(e.target).closest('button').length || $(e.target).closest('#btnOpenMobileCartDrawer').length) {
          const offcanvas = new bootstrap.Offcanvas(document.getElementById('mobileCartOffcanvas'));
          offcanvas.show();
        }
      });

      // Validation / Mise à jour de la commande
      async function validateAndSendOrder() {
        if (cartItems.length === 0) return;

        let subtotal = cartItems.reduce((acc, it) => acc + (it.price * it.qty), 0);
        const $btns = $('#btnValidateOrder, #btnValidateOrderMobile, #btnDrawerValidateOrder');
        const origText = $('#btnValidateOrder').html();
        $btns.html('<span class="spinner-border spinner-border-sm me-1"></span>Envoi en cuisine (MySQL)...').prop('disabled', true);

        try {
          if (currentExistingOrderId) {
            // Mise à jour de la commande existante (Ajout à table occupée)
            let updated = null;
            if (window.dmStore && typeof window.dmStore.updateOrderItems === 'function') {
              updated = await window.dmStore.updateOrderItems(currentExistingOrderId, cartItems, subtotal, subtotal);
            } else {
              const resp = await fetch('api/orders.php?action=update_items', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ orderId: currentExistingOrderId, items: cartItems, subtotal: subtotal, total: subtotal })
              });
              updated = await resp.json();
              if (!updated.success) throw new Error(updated.error || 'Erreur');
            }

            $btns.html(origText).prop('disabled', false);
            const ordNum = (updated.data && updated.data.order_number) || updated.order_number || updated.orderNumber || currentExistingOrderId;
            DineManagerApp.showToast(`Commande ${ordNum} mise à jour ! Compléments transmis en cuisine.`, 'success');

            $('#modalSuccessTitle').text('Commande mise à jour !');
            $('#modalSuccessDesc').text('Les ajouts et modifications de plats ont été enregistrés et notifiés au cuisinier.');
            $('#modalSuccessOrderNum').text(ordNum);
            $('#modalSuccessTable').text(`Table #${currentTableNumber}`);
            $('#modalSuccessTotal').text(DineManagerApp.formatFCFA(subtotal));
          } else {
            // Création d'une nouvelle commande avec cuisinier assigné
            const selectedCookId = $('#selectOrderCook').val();
            const selectedCookName = $('#selectOrderCook option:selected').data('name');

            const orderData = {
              tableId: currentTableId,
              tableNumber: currentTableNumber,
              serverId: window.dmCurrentUser ? window.dmCurrentUser.id : 2,
              serverName: window.dmCurrentUser ? (window.dmCurrentUser.nom_complet || window.dmCurrentUser.name) : 'Jean-Paul Mbida',
              cookId: selectedCookId ? Number(selectedCookId) : null,
              cookName: selectedCookName || null,
              items: [...cartItems],
              subtotal: subtotal,
              total: subtotal
            };

            let created = null;
            if (window.dmStore && typeof window.dmStore.createOrder === 'function') {
              created = await window.dmStore.createOrder(orderData);
            } else {
              const resp = await fetch('api/orders.php?action=create', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(orderData)
              });
              created = await resp.json();
              if (!created.success) throw new Error(created.error || 'Erreur');
            }

            $btns.html(origText).prop('disabled', false);
            const createdNum = (created.data && created.data.order_number) || created.order_number || created.orderNumber || 'CMD-NOUV';
            DineManagerApp.showToast(`Nouvelle commande ${createdNum} transmise en cuisine à ${selectedCookName || 'la brigade'} !`, 'success');

            $('#modalSuccessTitle').text('Commande Validée !');
            $('#modalSuccessDesc').text(`Le bon a été transmis instantanément sur l'écran KDS du cuisinier (${selectedCookName || 'Cuisine'}).`);
            $('#modalSuccessOrderNum').text(createdNum);
            $('#modalSuccessTable').text(`Table #${currentTableNumber}`);
            $('#modalSuccessTotal').text(DineManagerApp.formatFCFA(subtotal));
          }

          // Fermer drawer mobile si ouvert
          const offcanvasEl = document.getElementById('mobileCartOffcanvas');
          const bsOffcanvas = bootstrap.Offcanvas.getInstance(offcanvasEl);
          if (bsOffcanvas) bsOffcanvas.hide();

          new bootstrap.Modal(document.getElementById('orderSuccessModal')).show();
        } catch (err) {
          $btns.html(origText).prop('disabled', false);
          DineManagerApp.showToast(err.message || 'Erreur lors de la validation de la commande.', 'danger');
        }
      }

      $('#btnValidateOrder').on('click', validateAndSendOrder);
      $('#btnValidateOrderMobile').on('click', validateAndSendOrder);
      $('#btnDrawerValidateOrder').on('click', validateAndSendOrder);

      // Initialisations au chargement
      (async function() {
        if (window.dmStore && typeof window.dmStore.fetchDishes === 'function') {
          await window.dmStore.fetchDishes();
        }
        await initTableSelect();
        renderCategories();
        renderDishes();
      })();
    });
  </script>
</body>
</html>

