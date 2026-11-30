<?php
// Authentification et rôle vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Plan de Salle — DineManager</title>
  <meta name="description" content="Plan de salle interactif DineManager - Gestion des tables et prise de commande rapide pour serveur.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
</head>
<body>

  <!-- Navigation Principale Haute Serveur -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="serveur" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Espace Salle & Service</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Serveur (Cuisine & Caisse supprimées) -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="serveur" class="dm-nav-link active">
          <i class="bi bi-grid-3x3-gap-fill text-dm-primary"></i>Plan de Salle
        </a>
        <a href="commandes" class="dm-nav-link">
          <i class="bi bi-card-checklist"></i>Mes Commandes
          <span class="dm-nav-badge bg-dm-olive-soft text-dm-olive" id="dmNavBadgeReady" style="display:none;">0</span>
        </a>
        <?php if ($authUser['role'] !== 'gerant'): ?>
        <a href="prise-commande" class="dm-nav-link">
          <i class="bi bi-plus-circle-dotted"></i>Prise Rapide
        </a>
        <?php endif; ?>
      </nav>

      <!-- Utilisateur & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
        <?php if ($authUser['role'] === 'gerant'): ?>
          <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Dashboard Gérant">
            <i class="bi bi-arrow-left me-1"></i>Retour Gérant
          </a>
        <?php endif; ?>
        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset" style="background: var(--dm-bg-muted);" title="Mon Profil">
          <span class="fs-5"><?= $authUser['id'] == 5 ? '💁‍♀️' : ($authUser['role'] === 'gerant' ? '👨‍💼' : '🤵') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;" id="userProfileName"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;"><?= htmlspecialchars($authUser['role'] === 'gerant' ? 'Gérant (Vue Salle)' : 'Serveur de Salle') ?></div>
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
    
    <!-- En-tête de page & Filtres de Salle -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-auto me-auto">
        <div class="d-flex align-items-center gap-2">
          <h2 class="h4 mb-0 fw-bold">Plan de Salle</h2>
          <span class="badge bg-dm-olive-soft text-dm-olive py-1 px-2 fw-semibold" id="tableStatsSummary">
            Chargement des tables...
          </span>
        </div>
        <p class="text-muted small mb-0 mt-1">
          Surveillez le statut des tables en direct et lancez la prise de commande en 1 clic.
        </p>
      </div>

      <!-- Recherche de table -->
      <div class="col-12 col-sm-6 col-md-3">
        <div class="dm-input-group">
          <input type="text" id="searchTableInput" class="dm-input dm-input-sm" placeholder="Rechercher table (ex: 1, 2, 3...)">
          <span class="dm-input-icon text-muted pe-2"><i class="bi bi-search"></i></span>
        </div>
      </div>

      <!-- Bouton Action Directe -->
      <?php if ($authUser['role'] !== 'gerant'): ?>
      <div class="col-12 col-sm-6 col-md-auto">
        <a href="prise-commande" class="dm-btn dm-btn-primary w-100">
          <i class="bi bi-plus-lg me-1"></i>Nouvelle Commande
        </a>
      </div>
      <?php else: ?>
      <div class="col-12 col-md-auto d-flex align-items-center gap-2">
        <span class="badge bg-info-subtle text-info-emphasis border py-2 px-3"><i class="bi bi-eye me-1"></i>Supervision Gérant (Lecture seule)</span>
        <span class="badge bg-success-subtle text-success-emphasis border py-2 px-3" id="liveRoomBadge">
          <i class="bi bi-broadcast me-1"></i>En direct
        </span>
      </div>
      <?php endif; ?>
    </div>

    <!-- Sélecteur d'isolation Serveur & Filtres de Statut -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div class="dm-room-legend m-0">
        <span class="small fw-bold text-muted me-1">Statuts :</span>
        <button type="button" class="btn btn-sm btn-dark dm-filter-status active rounded-pill px-3" data-status="all">
          Toutes (<span id="countAll">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-filter-status rounded-pill px-3" data-status="free">
          <span class="dm-legend-dot free me-1"></span>Libres (<span id="countFree">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-filter-status rounded-pill px-3" data-status="assigning">
          <span class="dm-legend-dot assigning me-1"></span>Attribution (<span id="countAssigning">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-filter-status rounded-pill px-3" data-status="occupied">
          <span class="dm-legend-dot occupied me-1"></span>Occupées (<span id="countOccupied">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-filter-status rounded-pill px-3" data-status="cleaning">
          <span class="dm-legend-dot cleaning me-1"></span>À nettoyer (<span id="countCleaning">0</span>)
        </button>
        <button type="button" class="btn btn-sm btn-light border-0 dm-filter-status rounded-pill px-3" data-status="out_of_service">
          <span class="dm-legend-dot out_of_service me-1"></span>Hors service (<span id="countOutOfService">0</span>)
        </button>
      </div>

      <div class="d-flex flex-wrap align-items-center gap-2">
        <!-- Switcher de Vue : Plan Réel vs Grille -->
        <div class="btn-group btn-group-sm" role="group">
          <button type="button" class="btn btn-dark active dm-view-mode px-3" data-mode="floorplan" id="btnModeFloorplan">
            <i class="bi bi-compass me-1 text-warning"></i>Plan Réel Architecte (3D)
          </button>
          <button type="button" class="btn btn-outline-secondary dm-view-mode px-3" data-mode="grid" id="btnModeGrid">
            <i class="bi bi-grid-fill me-1"></i>Vue Cartes
          </button>
        </div>

        <?php if ($authUser['role'] === 'gerant'): ?>
          <div class="btn-group btn-group-sm" role="group" aria-label="Isolation de service">
            <button type="button" class="btn btn-outline-primary dm-filter-scope active rounded-pill px-3 me-1" data-scope="mine" id="btnScopeMine" title="Afficher mes tables servies et les tables libres">
              <i class="bi bi-person-check-fill me-1"></i>Mes Tables
            </button>
            <button type="button" class="btn btn-outline-secondary dm-filter-scope rounded-pill px-3" data-scope="all" id="btnScopeAll" title="Afficher toutes les tables du restaurant">
              <i class="bi bi-people me-1"></i>Toutes les Tables (Supervision)
            </button>
          </div>
        <?php else: ?>
          <span class="badge bg-white border text-dark px-3 py-2 rounded-pill small fw-bold">
            <i class="bi bi-shield-lock-fill text-success me-1"></i>Mes tables & Tables Libres
          </span>
        <?php endif; ?>
      </div>
    </div>

    <!-- 1. VUE PLAN D'ARCHITECTE RESTAURANT RÉEL (PAR ZONES 3D FIDÈLE À L'IMAGE) -->
    <div id="floorplanContainer">
      <!-- Généré dynamiquement -->
    </div>

    <!-- 2. VUE GRILLE DE CARTES CLASSIQUE -->
    <div class="dm-tables-grid" id="tablesContainer" style="display: none;">
      <!-- Les cartes de table sont générées dynamiquement -->
    </div>

  </main>

  <?php if ((($authUser['role'] ?? '') === 'gerant')): include dirname(__DIR__) . '/partials/bottom-nav.php'; else: ?>
  <!-- Navigation Inférieure Mobile (Sans cuisine ni caisse) -->
  <nav class="dm-bottom-nav">
    <div class="dm-bottom-nav-inner justify-content-around">
      <a href="serveur" class="dm-bottom-nav-item active">
        <i class="bi bi-grid-3x3-gap-fill"></i>
        <span>Salle</span>
      </a>
      <a href="prise-commande" class="dm-bottom-nav-item">
        <i class="bi bi-plus-circle"></i>
        <span>Commander</span>
      </a>
      <a href="commandes" class="dm-bottom-nav-item">
        <i class="bi bi-card-checklist"></i>
        <span>Commandes</span>
      </a>
    </div>
  </nav>
  <?php endif; ?>

  <!-- Modal Détail d'une Commande en cours -->
  <div class="modal fade" id="tableOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold" id="tableOrderModalLabel">Détails de la Commande</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body dm-modal-body" id="tableOrderModalBody">
          <!-- Injecté dynamiquement -->
        </div>
        <div class="modal-footer dm-modal-footer" id="tableOrderModalFooter">
          <!-- Boutons dynamiques -->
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
      let currentFilterStatus = 'all';
      let currentScope = (window.dmCurrentUser && window.dmCurrentUser.role === 'serveur') ? 'mine' : 'all';
      const isViewOnly = !!(window.dmCurrentUser && window.dmCurrentUser.role === 'gerant');   // le gérant consulte, il ne prend pas de commande
      let currentViewMode = 'floorplan';
      let searchQuery = '';

      if (currentScope === 'all') {
        $('.dm-filter-scope').removeClass('active btn-outline-primary').addClass('btn-outline-secondary');
        $('#btnScopeAll').addClass('active btn-outline-primary').removeClass('btn-outline-secondary');
      }

      // Switcher de Vue (Plan Architecte vs Grille)
      $('.dm-view-mode').on('click', function() {
        $('.dm-view-mode').removeClass('active btn-dark').addClass('btn-outline-secondary');
        $(this).addClass('active btn-dark').removeClass('btn-outline-secondary');
        currentViewMode = $(this).data('mode');
        if (currentViewMode === 'floorplan') {
          $('#floorplanContainer').show();
          $('#tablesContainer').hide();
        } else {
          $('#floorplanContainer').hide();
          $('#tablesContainer').show();
        }
      });

      function updateNavBadge() {
        const orders = window.dmStore.getOrders();
        const myReadyOrders = orders.filter(o => o.status === 'prete' && 
          (!window.dmCurrentUser || window.dmCurrentUser.role !== 'serveur' || 
           Number(o.serverId) === Number(window.dmCurrentUser.id) || 
           o.serverName === window.dmCurrentUser.nom_complet));
        const $badge = $('#dmNavBadgeReady');
        if (myReadyOrders.length > 0) {
          $badge.text(myReadyOrders.length).show();
        } else {
          $badge.hide();
        }
      }

      const STATUS_META = {
        free:           { label: 'Libre',                color: '#10B981', icon: 'bi-check-circle' },
        assigning:      { label: 'Attribution',          color: '#F59E0B', icon: 'bi-hourglass-split' },
        occupied:       { label: 'Occupée',              color: '#3B82F6', icon: 'bi-person-fill' },
        cleaning:       { label: 'À nettoyer',           color: '#EA580C', icon: 'bi-brush' },
        out_of_service: { label: 'Hors service',         color: '#6B7280', icon: 'bi-slash-circle' }
      };

      function normalizeStatus(st) {
        if (st === 'ready') return 'occupied';
        return STATUS_META[st] ? st : 'free';
      }

      function renderArchTable(table, orders, isDimmed = false) {
        if (!table) return '<div style="width: 100px; height: 80px;"></div>';
        const order = table.currentOrderId ? orders.find(o => o.id === table.currentOrderId) : null;
        const st = normalizeStatus(table.status || table.statut);
        const meta = STATUS_META[st];
        let statusClass = 'is-' + st;
        let shapeClass = table.shape === 'ronde' ? (table.capacity >= 6 ? 'large-round round' : 'round') : (table.shape === 'rectangulaire' ? 'rectangular' : 'square');
        
        let linkUrl = `prise-commande?table=${table.number}`;
        let titleAttr = `Table ${table.number} (${table.capacity} places) — ${meta.label}`;
        if (order) {
          titleAttr += ` — ${order.orderNumber} (${order.serverName})`;
        }

        let chairsTop = '';
        let chairsBottom = '';
        let chairsCount = Math.max(1, Math.floor(table.capacity / 2));
        for (let i = 0; i < chairsCount; i++) {
          chairsTop += '<span class="dm-arch-chair"></span>';
          chairsBottom += '<span class="dm-arch-chair bottom"></span>';
        }

        const opacityStyle = isDimmed ? 'opacity: 0.30; filter: grayscale(0.7); pointer-events: none;' : '';
        const viewOnlyAttr = isViewOnly
          ? `data-table-num="${table.number}" data-table-status="${st}" style="cursor: pointer;"`
          : `href="${linkUrl}"`;

        return `
          <div class="d-flex flex-column align-items-center" style="${opacityStyle}">
            <div class="dm-arch-chairs-row">${chairsTop}</div>
            <${isViewOnly ? 'div' : 'a'} ${viewOnlyAttr} class="dm-arch-table ${statusClass} ${shapeClass} ${isViewOnly ? 'btn-readonly-table-info' : ''}" title="${titleAttr}">
              <div class="dm-arch-table-header">
                <span class="dm-arch-status-dot ${st}" style="background:${meta.color};"></span>
                <span class="dm-arch-num">T${table.number}</span>
                <span class="dm-arch-cap">${table.capacity}p</span>
              </div>
              <div style="font-size: 0.68rem; font-weight: 700; color: ${meta.color}; display:flex; align-items:center; gap:3px;">
                <i class="bi ${meta.icon}"></i>
                <span>${meta.label}</span>
              </div>
              ${order ? `<div style="font-size: 0.62rem; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 90px;">${order.orderNumber}</div>` : ''}
            </${isViewOnly ? 'div' : 'a'}>
            <div class="dm-arch-chairs-row">${chairsBottom}</div>
          </div>
        `;
      }

      function renderFloorplan(tables, orders, filteredMap) {
        const tMap = {};
        tables.forEach(t => tMap[t.number] = t);

        const html = `
          <div class="dm-real-floorplan">
            
            <!-- 1. ZONE TERRASSE EXTÉRIEURE BOISÉE (HAUT) -->
            <div class="dm-fp-terrace">
              <span class="dm-fp-terrace-badge">
                <i class="bi bi-sun-fill text-warning me-1"></i>Terrasse Boisée Ombragée (Pont Supérieur)
              </span>

              <div class="d-flex justify-content-around align-items-center pt-3 pb-2">
                <!-- T1 sous parasol Ouest -->
                <div class="dm-fp-parasol-wrap">
                  <div class="dm-fp-parasol-canopy"></div>
                  ${renderArchTable(tMap[1], orders, !filteredMap[1])}
                </div>

                <!-- T2 Grande table centrale terrasse -->
                <div class="text-center">
                  <div class="small fw-bold text-light mb-1" style="letter-spacing: 0.5px; opacity: 0.85;">🌿 Balcon Végétalisé</div>
                  ${renderArchTable(tMap[2], orders, !filteredMap[2])}
                </div>

                <!-- T3 sous parasol Est -->
                <div class="dm-fp-parasol-wrap">
                  <div class="dm-fp-parasol-canopy"></div>
                  ${renderArchTable(tMap[3], orders, !filteredMap[3])}
                </div>
              </div>

              <div class="dm-fp-terrace-rail"></div>
            </div>

            <!-- 2. SALLE INTÉRIEURE COMBINÉE (Alcôves Gauche + Hall Marbre + Lounge Bar Droit) -->
            <div class="dm-fp-indoor-wrapper">
              
              <!-- MUR GAUCHE : 3 ALCÔVES VELOURS BORDEAUX -->
              <div class="dm-fp-booths-left">
                <div class="text-center small fw-bold text-muted pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                  🛋️ ALCÔVES VELOURS
                </div>

                <!-- Alcôve Haut : T4 -->
                <div class="dm-fp-booth-niche">
                  <span class="dm-fp-booth-plant">🌿</span>
                  ${renderArchTable(tMap[4], orders, !filteredMap[4])}
                  <span class="dm-fp-booth-lamp" title="Luminaire d'ambiance doré"></span>
                </div>

                <!-- Alcôve Centre : T5 -->
                <div class="dm-fp-booth-niche">
                  <span class="dm-fp-booth-plant">🌿</span>
                  ${renderArchTable(tMap[5], orders, !filteredMap[5])}
                  <span class="dm-fp-booth-lamp" title="Luminaire d'ambiance doré"></span>
                </div>

                <!-- Alcôve Bas : T6 -->
                <div class="dm-fp-booth-niche">
                  <span class="dm-fp-booth-plant">🌿</span>
                  ${renderArchTable(tMap[6], orders, !filteredMap[6])}
                  <span class="dm-fp-booth-lamp" title="Luminaire d'ambiance doré"></span>
                </div>
              </div>

              <!-- SALLE CENTRALE EN MARBRE CLAIR + ARBRE MAJESTUEUX -->
              <div class="dm-fp-main-hall">
                
                <!-- Îlot Arbre Central & Banquette Circulaire (T9) -->
                <div class="dm-fp-tree-center">
                  <div class="dm-fp-tree-crown">
                    <i class="bi bi-tree-fill"></i>
                  </div>
                  <div class="dm-fp-tree-banquette">
                    ${renderArchTable(tMap[9], orders, !filteredMap[9])}
                  </div>
                </div>

                <!-- 10 Tables de Salle en 3 Colonnes -->
                <div class="dm-fp-columns-grid">
                  <!-- Colonne Ouest (T10, T11, T12) -->
                  <div class="dm-fp-hall-col">
                    <span class="badge bg-light text-muted border py-0 px-2 small">Col. Ouest</span>
                    ${renderArchTable(tMap[10], orders, !filteredMap[10])}
                    ${renderArchTable(tMap[11], orders, !filteredMap[11])}
                    ${renderArchTable(tMap[12], orders, !filteredMap[12])}
                  </div>

                  <!-- Colonne Centre (T13, T14, T15, T16) -->
                  <div class="dm-fp-hall-col">
                    <span class="badge bg-light text-muted border py-0 px-2 small">Col. Centre</span>
                    ${renderArchTable(tMap[13], orders, !filteredMap[13])}
                    ${renderArchTable(tMap[14], orders, !filteredMap[14])}
                    ${renderArchTable(tMap[15], orders, !filteredMap[15])}
                    ${renderArchTable(tMap[16], orders, !filteredMap[16])}
                  </div>

                  <!-- Colonne Est (T17, T18, T19) -->
                  <div class="dm-fp-hall-col">
                    <span class="badge bg-light text-muted border py-0 px-2 small">Col. Est</span>
                    ${renderArchTable(tMap[17], orders, !filteredMap[17])}
                    ${renderArchTable(tMap[18], orders, !filteredMap[18])}
                    ${renderArchTable(tMap[19], orders, !filteredMap[19])}
                  </div>
                </div>

              </div>

              <!-- MUR DROIT : BAR LOUNGE & BANQUETTE CONTINUE -->
              <div class="dm-fp-lounge-right">
                <div class="text-center small fw-bold text-muted pb-1 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.5px;">
                  🍸 BAR & LOUNGE
                </div>

                <!-- T7 : Grande Banquette Lounge (6 places) -->
                <div class="dm-fp-booth-niche" style="background: #781D28;">
                  <span class="small text-light fw-bold mb-1" style="font-size: 0.65rem;">Grande Banquette</span>
                  ${renderArchTable(tMap[7], orders, !filteredMap[7])}
                </div>

                <!-- T8 : Banquette Cocktail (4 places) -->
                <div class="dm-fp-booth-niche" style="background: #781D28;">
                  ${renderArchTable(tMap[8], orders, !filteredMap[8])}
                </div>

                <!-- Comptoir de Bar & Tabourets Dorés -->
                <div class="dm-fp-bar-counter">
                  <div class="fw-bold small"><i class="bi bi-cup-straw text-warning me-1"></i>COMPTOIR BAR</div>
                  <div class="dm-fp-bar-stools">
                    <span class="dm-fp-bar-stool" title="Tabouret Bar"></span>
                    <span class="dm-fp-bar-stool" title="Tabouret Bar"></span>
                    <span class="dm-fp-bar-stool" title="Tabouret Bar"></span>
                  </div>
                </div>
              </div>

            </div>

            <!-- 3. PORCHE D'ENTRÉE & TAPIS D'ACCUEIL (BAS) -->
            <div class="dm-fp-porch">
              <div class="dm-fp-welcome-mat">
                <i class="bi bi-bell-fill text-warning fs-5"></i>
                <span>DineManager — Bienvenue</span>
                <span class="badge bg-warning text-dark py-0 px-2 fw-bold" style="font-size: 0.65rem;">Entrée Principale</span>
              </div>
            </div>

          </div>
        `;

        $('#floorplanContainer').html(html);
      }

      let currentRoomVersion = 0;
      let liveTablesOverride = null;

      async function renderTables(skipFetch = false) {
        if (!skipFetch && window.dmStore && typeof window.dmStore.fetchTables === 'function') {
          await Promise.allSettled([window.dmStore.fetchTables(), window.dmStore.fetchOrders()]);
        }
        let tables = window.dmStore ? window.dmStore.getTables() : [];
        if (liveTablesOverride) {
          tables = tables.map(t => {
            const live = liveTablesOverride.find(l => Number(l.numero) === Number(t.number));
            if (live) {
              return { ...t, status: live.statut, statut: live.statut, session: live.session };
            }
            return t;
          });
        }
        const orders = window.dmStore ? window.dmStore.getOrders() : [];
        const $container = $('#tablesContainer');
        $container.empty();

        let counts = { free: 0, assigning: 0, occupied: 0, cleaning: 0, out_of_service: 0 };

        tables.forEach(t => {
          const st = normalizeStatus(t.status);
          counts[st] = (counts[st] || 0) + 1;
        });

        $('#countAll').text(tables.length);
        $('#countFree').text(counts.free);
        $('#countAssigning').text(counts.assigning);
        $('#countOccupied').text(counts.occupied);
        $('#countCleaning').text(counts.cleaning);
        $('#countOutOfService').text(counts.out_of_service);

        $('#tableStatsSummary').html(
          `<i class="bi bi-check2-circle me-1"></i>${counts.free} libres sur ${tables.length}`
        );

        updateNavBadge();

        // Filtrage des tables selon les 5 statuts v2 + Scope Serveur
        let filtered = tables.filter(t => {
          const st = normalizeStatus(t.status);
          if (currentFilterStatus !== 'all' && st !== currentFilterStatus) return false;

          const order = t.currentOrderId ? orders.find(o => o.id === t.currentOrderId) : null;

          // Isolation Serveur : si "Mes Tables" est actif, afficher les tables libres + uniquement les tables où ce serveur a pris la commande
          if (currentScope === 'mine' && window.dmCurrentUser && window.dmCurrentUser.role === 'serveur') {
            if (t.status !== 'free') {
              const isMyTable = (t.serverId && Number(t.serverId) === Number(window.dmCurrentUser.id)) ||
                                (order && (Number(order.serverId) === Number(window.dmCurrentUser.id) || order.serverName === window.dmCurrentUser.nom_complet));
              if (!isMyTable) return false;
            }
          }

          if (searchQuery) {
            const numStr = String(t.number);
            const idStr = String(t.id).toLowerCase();
            return numStr.includes(searchQuery) || idStr.includes(searchQuery);
          }
          return true;
        });

        // Calcul de la carte des tables filtrées et rendu du plan d'architecte 3D
        const filteredMap = {};
        filtered.forEach(t => filteredMap[t.number] = true);
        renderFloorplan(tables, orders, filteredMap);

        if (filtered.length === 0) {
          $container.html(`
            <div class="col-12 dm-empty-state w-100" style="grid-column: 1 / -1;">
              <i class="bi bi-grid dm-empty-state-icon"></i>
              <div class="dm-empty-state-title">Aucune table ne correspond aux critères</div>
              <p class="dm-empty-state-desc">Modifiez vos filtres ou effectuez une autre recherche.</p>
              <button class="dm-btn dm-btn-secondary" onclick="$('.dm-filter-status[data-status=all]').click(); $('#searchTableInput').val('');">
                Réinitialiser les filtres
              </button>
            </div>
          `);
          return;
        }

        filtered.forEach(table => {
          const order = table.currentOrderId ? orders.find(o => o.id === table.currentOrderId) : null;
          const st = normalizeStatus(table.status);
          const meta = STATUS_META[st];
          let visualClass = table.shape || 'cap-4';
          let contentHtml = '';

          if (st === 'free') {
            contentHtml = `
              <div class="dm-table-card is-free" style="border-color:${meta.color};">
                <div>
                  <div class="dm-table-top-bar">
                    <h3 class="dm-table-number-title">
                      <i class="bi bi-square" style="color:${meta.color};"></i> Table ${table.number}
                    </h3>
                    <span class="badge rounded-pill" style="background:${meta.color}; color:#fff;"><i class="bi ${meta.icon} me-1"></i>${meta.label}</span>
                  </div>

                  <div class="dm-table-visual-wrapper">
                    <div class="dm-table-visual ${visualClass}" style="border-color:${meta.color}; color:${meta.color};">
                      <div class="fs-5">${table.capacity}</div>
                      <div class="dm-table-seats"><i class="bi bi-people-fill"></i> places</div>
                    </div>
                  </div>

                  <div class="text-center text-muted small my-2">
                    <i class="bi bi-shield-check me-1" style="color:${meta.color};"></i>Table disponible
                  </div>
                </div>

                <div class="mt-2">
                  <a href="prise-commande?table=${table.number}" class="dm-btn dm-btn-primary w-100" id="btnOrderTable${table.number}">
                    <i class="bi bi-plus-circle me-1"></i>Prendre la commande
                  </a>
                </div>
              </div>
            `;
          } else if (st === 'assigning' || st === 'cleaning' || st === 'out_of_service') {
            contentHtml = `
              <div class="dm-table-card is-${st}" style="border-color:${meta.color};">
                <div>
                  <div class="dm-table-top-bar">
                    <h3 class="dm-table-number-title">
                      Table ${table.number}
                    </h3>
                    <span class="badge rounded-pill" style="background:${meta.color}; color:#fff;"><i class="bi ${meta.icon} me-1"></i>${meta.label}</span>
                  </div>

                  <div class="dm-table-visual-wrapper">
                    <div class="dm-table-visual ${visualClass}" style="border-color:${meta.color}; color:${meta.color};">
                      <div class="fs-6">${table.capacity} p.</div>
                      <div class="dm-table-seats">${table.zone || 'Salle'}</div>
                    </div>
                  </div>

                  <div class="text-center text-muted small my-2">
                    <i class="bi ${meta.icon} me-1" style="color:${meta.color};"></i>${meta.label}
                  </div>
                </div>
              </div>
            `;
          } else {
            // TABLE OCCUPÉE
            const orderTotalStr = order ? DineManagerApp.formatFCFA(order.total) : '--';
            const serverName = order ? order.serverName : 'Client / Service';
            const itemsSummary = order && order.items ? `${order.items.length} plat(s) commandé(s)` : 'Session active';
            const timeAgoStr = order ? DineManagerApp.timeAgo(order.createdAt) : '';

            contentHtml = `
              <div class="dm-table-card is-occupied" style="border-color:${meta.color};">
                <div>
                  <div class="dm-table-top-bar">
                    <h3 class="dm-table-number-title">
                      Table ${table.number}
                    </h3>
                    <span class="badge rounded-pill" style="background:${meta.color}; color:#fff;"><i class="bi ${meta.icon} me-1"></i>${meta.label}</span>
                  </div>

                  <div class="dm-table-visual-wrapper">
                    <div class="dm-table-visual ${visualClass}" style="border-color:${meta.color}; color:${meta.color};">
                      <div class="fs-6">${table.capacity} p.</div>
                      <div class="dm-table-seats">${order ? order.orderNumber : 'En cours'}</div>
                    </div>
                  </div>

                  <div class="dm-table-occupied-info">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span class="text-muted"><i class="bi bi-person me-1"></i>${serverName}</span>
                      <span class="small text-muted">${timeAgoStr}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                      <span class="small fw-semibold">${itemsSummary}</span>
                      <span class="dm-table-amount">${orderTotalStr}</span>
                    </div>
                  </div>
                </div>

                <div class="d-flex gap-2 mt-2">
                  <a href="prise-commande?table=${table.number}" class="dm-btn dm-btn-secondary flex-grow-1" title="Ajouter des plats à cette commande">
                    <i class="bi bi-plus-lg me-1"></i>Ajouter
                  </a>
                  <button class="dm-btn dm-btn-secondary dm-btn-icon-only btn-view-table-order" data-table-id="${table.id}" data-order-id="${order ? order.id : ''}" title="Voir détails">
                    <i class="bi bi-eye"></i>
                  </button>
                </div>
              </div>
            `;
          }

          $container.append(contentHtml);
        });

        // Gérant : consultation seule (aucune action possible sur les tables)
        if (isViewOnly) {
          $container.find('a[href^="prise-commande"], .btn-mark-served').remove();
        }
      }

      // -----------------------------------------------------------------------
      // BOUCLE DE MISE À JOUR EN DIRECT — polling toutes les 2 secondes
      // Critère : changement visible < 3 s ; réponse sans changement < 200 octets
      // -----------------------------------------------------------------------
      let livePollingActive = true;
      let livePollingTimeout = null;

      async function pollRoomState() {
        if (!livePollingActive) return;
        try {
          const url = 'api/etat-salle?depuis=' + currentRoomVersion;
          const response = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
          if (!response.ok) throw new Error('HTTP ' + response.status);
          const data = await response.json();

          if (data.modifie && data.tables) {
            currentRoomVersion = data.version;
            liveTablesOverride = data.tables;
            await renderTables(true);
          } else if (typeof data.version === 'number' && data.version !== currentRoomVersion) {
            // version différente mais modifie=false : resynchroniser
            currentRoomVersion = data.version;
          }
        } catch (e) {
          // Erreur silencieuse : le polling reprend au prochain cycle
          console.debug('[Salle EN DIRECT] Polling temporairement indisponible', e.message);
        }
        livePollingTimeout = setTimeout(pollRoomState, 2000);
      }

      // Démarrage du polling temps réel après le premier rendu
      renderTables().then(() => {
        // Récupérer la version initiale au premier chargement
        fetch('api/etat-salle?depuis=0', { credentials: 'same-origin', cache: 'no-store' })
          .then(r => r.json())
          .then(d => {
            if (d.version) currentRoomVersion = d.version;
            if (d.tables) liveTablesOverride = d.tables;
            pollRoomState();
          })
          .catch(() => pollRoomState());
      });

      // Arrêt du polling si l'onglet devient inactif (économie de ressources)
      document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
          livePollingActive = false;
          if (livePollingTimeout) clearTimeout(livePollingTimeout);
        } else {
          livePollingActive = true;
          pollRoomState();
        }
      });

      // Écoute des mises à jour globales du store (commandes, etc.)
      window.addEventListener('dm:store:updated', function() {
        renderTables(true);
      });

      // Filtres par statut (5 statuts v2)
      $('.dm-filter-status').on('click', function() {
        $('.dm-filter-status').removeClass('active btn-dark').addClass('btn-light');
        $(this).addClass('active btn-dark').removeClass('btn-light');
        currentFilterStatus = $(this).data('status');
        renderTables(true);
      });

      // Scope Serveur (Mes Tables vs Toutes)
      $('.dm-filter-scope').on('click', function() {
        $('.dm-filter-scope').removeClass('active btn-outline-primary').addClass('btn-outline-secondary');
        $(this).addClass('active btn-outline-primary').removeClass('btn-outline-secondary');
        currentScope = $(this).data('scope');
        renderTables(true);
      });

      // Barre de recherche
      $('#searchTableInput').on('input', function() {
        searchQuery = $(this).val().toLowerCase().trim();
        renderTables(true);
      });

      // Action : Marquer commande comme servie
      $(document).on('click', '.btn-mark-served', async function(e) {
        e.preventDefault();
        if (isViewOnly) return;
        const orderId = $(this).data('order-id');
        if (orderId) {
          try {
            await window.dmStore.updateOrderStatus(orderId, 'servie');
            DineManagerApp.showToast(`Commande ${orderId} marquée comme servie.`, 'success');
            await renderTables();
          } catch (err) {
            DineManagerApp.showToast(err.message || 'Erreur', 'danger');
          }
        }
      });

      // Gérant en lecture seule : info table au clic
      $(document).on('click', '.btn-readonly-table-info', function() {
        if (!isViewOnly) return;
        const num = $(this).data('table-num');
        const st  = $(this).data('table-status');
        const meta = STATUS_META[st] || STATUS_META.free;
        DineManagerApp.showToast(`Table ${num} — ${meta.label}`, 'info');
      });

      // Voir détail de commande modal
      $(document).on('click', '.btn-view-table-order', function() {
        const orderId = $(this).data('order-id');
        const order = window.dmStore.getOrder(orderId);
        if (!order) return;

        let itemsHtml = order.items.map(it => `
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <div>
              <div class="fw-bold">${it.qty}x ${it.name}</div>
              ${it.note ? `<div class="small text-danger fst-italic">Note : ${it.note}</div>` : ''}
            </div>
            <div class="fw-bold">${DineManagerApp.formatFCFA(it.price * it.qty)}</div>
          </div>
        `).join('');

        $('#tableOrderModalLabel').text(`Commande ${order.orderNumber} — Table ${order.tableNumber}`);
        $('#tableOrderModalBody').html(`
          <div class="d-flex justify-content-between mb-3 text-muted small">
            <span><i class="bi bi-person me-1"></i>Serveur : ${order.serverName}</span>
            <span><i class="bi bi-clock me-1"></i>Créée ${DineManagerApp.timeAgo(order.createdAt)}</span>
          </div>
          <div class="mb-3">${itemsHtml}</div>
          <div class="d-flex justify-content-between align-items-center fs-5 fw-bold pt-2 border-top">
            <span>Total actuel</span>
            <span class="text-dm-dark">${DineManagerApp.formatFCFA(order.total)}</span>
          </div>
        `);

        $('#tableOrderModalFooter').html(`
          <button type="button" class="dm-btn dm-btn-secondary" data-bs-dismiss="modal">Fermer</button>
          ${isViewOnly ? '' : `<a href="prise-commande?table=${order.tableNumber}" class="dm-btn dm-btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Ajouter des plats
          </a>`}
        `);

        new bootstrap.Modal(document.getElementById('tableOrderModal')).show();
      });
    });
  </script>
</body>
</html>


