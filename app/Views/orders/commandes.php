<?php
// Authentification et rôle vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
$isGerant = (($authUser['role'] ?? '') === 'gerant');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Service en Salle &amp; Nettoyage — DineManager</title>
  <meta name="description" content="Terminal serveur épuré DineManager v2 : plats prêts par poste, appels clients, tables à débarrasser et alertes d'inactivité.">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    .dm-srv-card {
      background: #FFFFFF;
      border: 1.5px solid var(--dm-border-color);
      border-radius: var(--dm-radius-md);
      padding: 16px;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      box-shadow: 0 4px 12px rgba(43, 18, 16, 0.04);
    }
    .dm-srv-card.ready-cuisine {
      border-left: 6px solid var(--dm-olive-main);
      background: linear-gradient(180deg, #FFFFFF 0%, #F7FAF1 100%);
    }
    .dm-srv-card.ready-bar {
      border-left: 6px solid #0284C7;
      background: linear-gradient(180deg, #FFFFFF 0%, #F0F9FF 100%);
    }
    .dm-srv-card.call-card {
      border-left: 6px solid #F59E0B;
      background: linear-gradient(180deg, #FFFFFF 0%, #FFFBEB 100%);
    }
    .dm-srv-card.clean-card {
      border-left: 6px solid #3B82F6;
      background: linear-gradient(180deg, #FFFFFF 0%, #EFF6FF 100%);
    }
    .dm-srv-card.alert-card {
      border-left: 6px solid #EF4444;
      background: linear-gradient(180deg, #FFFFFF 0%, #FEF2F2 100%);
    }
  </style>
</head>
<body>

  <!-- Navigation Principale Haute Serveur (Épurée v2) -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="service" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Service &amp; Nettoyage (v2)</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Serveur (liens v1 Salle / Prise de commande commentés) -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <!-- Anciens liens v1 désactivés (HTTP 410) :
        <a href="serveur" class="dm-nav-link"><i class="bi bi-grid-3x3-gap"></i>Plan de Salle</a>
        <a href="prise-commande" class="dm-nav-link"><i class="bi bi-plus-circle"></i>Prise Rapide</a>
        -->
        <a href="service" class="dm-nav-link active">
          <i class="bi bi-bell-fill text-dm-primary"></i>Service &amp; Tables
          <span class="dm-nav-badge bg-dm-olive-soft text-dm-olive" id="srvTotalBadge" style="display:none;">0</span>
        </a>
        <?php if ($isGerant): ?>
          <a href="gerant" class="dm-nav-link">
            <i class="bi bi-speedometer2"></i>Tableau de bord
          </a>
        <?php endif; ?>
      </nav>

      <div class="d-flex align-items-center gap-2">
        <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnToggleSrvSound" title="Son d'alerte">
          <i class="bi bi-volume-up-fill" id="srvSoundIcon"></i>
          <span class="d-none d-md-inline" id="srvSoundLabel">Son actif</span>
        </button>

        <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnRefreshService">
          <i class="bi bi-arrow-clockwise me-1"></i>Actualiser
        </button>

        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset" style="background: var(--dm-bg-muted);" title="Mon Profil">
          <span class="fs-5"><?= htmlspecialchars($authUser['avatar'] ?? '🤵') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet'] ?? 'Serveur') ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;"><?= $isGerant ? 'Gérant' : 'Serveur' ?></div>
          </div>
        </a>

        <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <main class="container-fluid py-3 px-3 px-md-4">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h2 class="h4 fw-bold mb-0">Terminal Serveur — Livraison &amp; Remise en État</h2>
        <p class="text-muted small mb-0">Commandes déjà payées prêtes au passe-plat, appels clients, tables bleues à débarrasser et alertes.</p>
      </div>
      <span class="badge bg-success-subtle text-success border border-success py-2 px-3">
        <i class="bi bi-broadcast me-1"></i>Mise à jour auto (3 s)
      </span>
    </div>

    <!-- 1. ALERTES PRIORITAIRES (Relances + Inactivité > 90 min) -->
    <section id="srvAlertsSection" class="mb-4 d-none">
      <div class="d-flex align-items-center gap-2 mb-2">
        <span class="badge bg-danger px-2 py-1 fs-6"><i class="bi bi-exclamation-octagon-fill me-1"></i>ALERTES</span>
        <h3 class="h5 fw-bold mb-0">Relances &amp; Inactivité (<span id="countAlerts">0</span>)</h3>
      </div>
      <div class="row g-3" id="srvAlertsGrid"></div>
    </section>

    <!-- 2. APPELS CLIENTS EN SALLE -->
    <section class="mb-4">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge bg-warning text-dark px-2 py-1 fs-6"><i class="bi bi-bell-fill me-1"></i>APPELS CLIENTS</span>
        <h3 class="h5 fw-bold mb-0">Tables demandant un serveur (<span id="countCalls">0</span>)</h3>
      </div>
      <div class="row g-3" id="srvCallsGrid"></div>
    </section>

    <!-- 3. PLATS & BOISSONS PRÊTS À LIVRER (Cuisine & Bar séparés) -->
    <section class="mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-dm-olive-soft text-dm-olive px-2 py-1 fs-6"><i class="bi bi-check2-circle me-1"></i>À SERVIR</span>
          <h3 class="h5 fw-bold mb-0">Plats &amp; Boissons Prêts (<span id="countReadyLines">0</span>)</h3>
        </div>
        <div class="btn-group btn-group-sm" role="group">
          <button type="button" class="btn btn-outline-secondary active btn-srv-poste" data-poste="tous">Tous</button>
          <button type="button" class="btn btn-outline-success btn-srv-poste" data-poste="cuisine">Cuisine (<span id="countReadyCuisine">0</span>)</button>
          <button type="button" class="btn btn-outline-info btn-srv-poste" data-poste="bar">Bar (<span id="countReadyBar">0</span>)</button>
        </div>
      </div>
      <div class="row g-3" id="srvReadyGrid"></div>
    </section>

    <!-- 4. TABLES BLEUES À DÉBARRASSER -->
    <section class="mb-5">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge bg-primary px-2 py-1 fs-6"><i class="bi bi-brush me-1"></i>À DÉBARRASSER</span>
        <h3 class="h5 fw-bold mb-0">Tables terminées à nettoyer (<span id="countCleaning">0</span>)</h3>
      </div>
      <div class="row g-3" id="srvCleaningGrid"></div>
    </section>

  </main>

  <?php include dirname(__DIR__) . '/partials/bottom-nav.php'; ?>

  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function () {
      let soundEnabled = true;
      let posteFilter = 'tous';
      let lastReadyKeys = new Set();
      let lastCallIds = new Set();
      let isFirstLoad = true;
      let cachedDashboard = null;

      function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
      }

      $('#btnToggleSrvSound').on('click', function () {
        soundEnabled = !soundEnabled;
        if (typeof DineManagerApp !== 'undefined') {
          DineManagerApp.soundEnabled = soundEnabled;
        }
        $('#srvSoundIcon').toggleClass('bi-volume-up-fill', soundEnabled).toggleClass('bi-volume-mute-fill', !soundEnabled);
        $('#srvSoundLabel').text(soundEnabled ? 'Son actif' : 'Son coupé');
        if (soundEnabled && typeof DineManagerApp !== 'undefined') DineManagerApp.playChime();
      });

      $(document).on('click', '.btn-srv-poste', function () {
        $('.btn-srv-poste').removeClass('active');
        $(this).addClass('active');
        posteFilter = $(this).data('poste');
        if (cachedDashboard) renderDashboard(cachedDashboard);
      });

      function renderDashboard(data) {
        cachedDashboard = data;
        const platsPrets = Array.isArray(data.plats_prets) ? data.plats_prets : [];
        const appels = Array.isArray(data.appels) ? data.appels : [];
        const cleaning = Array.isArray(data.tables_a_nettoyer) ? data.tables_a_nettoyer : [];
        const inactives = Array.isArray(data.alertes_inactivite) ? data.alertes_inactivite : [];
        const relances = Array.isArray(data.relances) ? data.relances : [];

        // Alertes
        const totalAlerts = inactives.length + relances.length;
        $('#countAlerts').text(totalAlerts);
        const $alerts = $('#srvAlertsGrid').empty();
        if (totalAlerts > 0) {
          $('#srvAlertsSection').removeClass('d-none');
          relances.forEach(r => {
            $alerts.append(`
              <div class="col-12 col-md-6 col-xl-4">
                <div class="dm-srv-card alert-card">
                  <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <strong class="text-danger"><i class="bi bi-alarm-fill me-1"></i>Plat prêt en attente</strong>
                      <span class="badge bg-danger">${Number(r.min_attente || 0)} min</span>
                    </div>
                    <div class="fw-bold">Table n°${esc(r.table_numero)} &middot; ${esc(r.numero_commande)}</div>
                    <small class="text-muted">À récupérer immédiatement au passe-plat.</small>
                  </div>
                </div>
              </div>
            `);
          });
          inactives.forEach(inact => {
            $alerts.append(`
              <div class="col-12 col-md-6 col-xl-4">
                <div class="dm-srv-card alert-card">
                  <div class="mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <strong class="text-danger"><i class="bi bi-hourglass-bottom me-1"></i>Inactivité table</strong>
                      <span class="badge bg-danger">${Number(inact.min_inactivite || 0)} min</span>
                    </div>
                    <div class="fw-bold">Table n°${esc(inact.table_numero)} — Vérifier si terminée</div>
                    <small class="text-muted">Aucune commande en cours ni action depuis plus de 90 min.</small>
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-danger rounded-pill fw-bold btn-close-inactive" data-session-id="${Number(inact.session_id)}">
                    <i class="bi bi-door-closed me-1"></i>Clôturer &amp; Passer à nettoyer
                  </button>
                </div>
              </div>
            `);
          });
        } else {
          $('#srvAlertsSection').addClass('d-none');
        }

        // Appels clients
        $('#countCalls').text(appels.length);
        const $calls = $('#srvCallsGrid').empty();
        if (appels.length === 0) {
          $calls.html('<div class="col-12"><div class="dm-card p-3 text-muted small"><i class="bi bi-check-circle me-1 text-success"></i>Aucun appel client en attente.</div></div>');
        } else {
          appels.forEach(a => {
            $calls.append(`
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="dm-srv-card call-card">
                  <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fs-5 fw-bold">Table n°${esc(a.table_numero)}</span>
                      <span class="badge bg-warning text-dark">Appel client</span>
                    </div>
                    <div class="small text-muted">${esc(a.zone || 'Salle')} &middot; ${esc(a.cree_a || '')}</div>
                  </div>
                  <button type="button" class="btn btn-warning fw-bold rounded-pill w-100 btn-handle-call" data-appel-id="${Number(a.id)}">
                    <i class="bi bi-check2 me-1"></i>Pris en charge
                  </button>
                </div>
              </div>
            `);
          });
        }

        // Plats prêts (séparés Cuisine / Bar)
        const cuisineCount = platsPrets.filter(p => (p.poste || 'cuisine') === 'cuisine').length;
        const barCount = platsPrets.filter(p => (p.poste || 'cuisine') === 'bar').length;
        $('#countReadyCuisine').text(cuisineCount);
        $('#countReadyBar').text(barCount);

        const visibleReady = posteFilter === 'tous'
          ? platsPrets
          : platsPrets.filter(p => (p.poste || 'cuisine') === posteFilter);

        $('#countReadyLines').text(visibleReady.length);
        const $ready = $('#srvReadyGrid').empty();
        if (visibleReady.length === 0) {
          $ready.html('<div class="col-12"><div class="dm-card p-3 text-muted small"><i class="bi bi-cup-hot me-1"></i>Aucun plat prêt à livrer pour ce filtre.</div></div>');
        } else {
          visibleReady.forEach(item => {
            const isBar = (item.poste || 'cuisine') === 'bar';
            $ready.append(`
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="dm-srv-card ${isBar ? 'ready-bar' : 'ready-cuisine'}">
                  <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fs-5 fw-bold">Table n°${esc(item.table_numero)}</span>
                      <span class="badge ${isBar ? 'bg-info text-dark' : 'bg-success'}">
                        <i class="bi ${isBar ? 'bi-cup-straw' : 'bi-fire'} me-1"></i>${isBar ? 'Bar' : 'Cuisine'}
                      </span>
                    </div>
                    <div class="fw-bold fs-6">${Number(item.quantite)}x ${esc(item.nom_plat)}</div>
                    <div class="small text-muted">${esc(item.numero_commande)} &middot; ${esc(item.zone || 'Salle')} &middot; Prêt depuis ${Number(item.min_attente || 0)} min</div>
                  </div>
                  <button type="button" class="dm-btn dm-btn-olive w-100 fw-bold btn-mark-served" data-line-id="${Number(item.line_id)}">
                    <i class="bi bi-check-all me-1"></i>Plat servi
                  </button>
                </div>
              </div>
            `);
          });
        }

        // Tables bleues à nettoyer
        $('#countCleaning').text(cleaning.length);
        const $clean = $('#srvCleaningGrid').empty();
        if (cleaning.length === 0) {
          $clean.html('<div class="col-12"><div class="dm-card p-3 text-muted small"><i class="bi bi-stars me-1 text-primary"></i>Aucune table à débarrasser pour le moment.</div></div>');
        } else {
          cleaning.forEach(t => {
            $clean.append(`
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="dm-srv-card clean-card">
                  <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <span class="fs-5 fw-bold">Table n°${esc(t.numero)}</span>
                      <span class="badge bg-primary">À nettoyer</span>
                    </div>
                    <div class="small text-muted">${esc(t.zone || 'Salle')} &middot; ${Number(t.capacite || 4)} places</div>
                  </div>
                  <button type="button" class="btn btn-primary fw-bold rounded-pill w-100 btn-table-clean" data-table-id="${Number(t.id)}">
                    <i class="bi bi-check-circle-fill me-1"></i>Table prête (Libre)
                  </button>
                </div>
              </div>
            `);
          });
        }

        const totalBadge = platsPrets.length + appels.length + cleaning.length;
        $('#srvTotalBadge').text(totalBadge).toggle(totalBadge > 0);
      }

      async function pollServeurDashboard() {
        try {
          const resp = await fetch('api/serveur/dashboard?_=' + Date.now(), { cache: 'no-store' });
          if (resp.status === 401) { window.location.href = (window.DM_BASE_URL || '/') + 'login'; return; }
          const json = await resp.json();
          if (!json.success) return;

          const data = json.data || json;
          const newReadyKeys = new Set((data.plats_prets || []).map(p => String(p.line_id)));
          const newCallIds = new Set((data.appels || []).map(a => String(a.id)));

          if (!isFirstLoad) {
            const hasNewReady = [...newReadyKeys].some(k => !lastReadyKeys.has(k));
            const hasNewCall = [...newCallIds].some(k => !lastCallIds.has(k));
            if ((hasNewReady || hasNewCall) && soundEnabled && typeof DineManagerApp !== 'undefined') {
              DineManagerApp.playChime();
            }
          }
          lastReadyKeys = newReadyKeys;
          lastCallIds = newCallIds;
          isFirstLoad = false;

          renderDashboard(data);
        } catch (e) {
          console.error('[Service] Erreur rafraîchissement :', e);
        }
      }

      $(document).on('click', '.btn-mark-served', async function () {
        const $btn = $(this).prop('disabled', true);
        const lineId = Number($btn.data('line-id'));
        try {
          const r = await fetch('api/serveur/ligne-servie', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ line_id: lineId })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur');
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast('Plat marqué servi.', 'success');
          pollServeurDashboard();
        } catch (e) {
          $btn.prop('disabled', false);
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $(document).on('click', '.btn-handle-call', async function () {
        const $btn = $(this).prop('disabled', true);
        const appelId = Number($btn.data('appel-id'));
        try {
          const r = await fetch('api/serveur/appel-traite', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ appel_id: appelId })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur');
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast('Appel client pris en charge.', 'info');
          pollServeurDashboard();
        } catch (e) {
          $btn.prop('disabled', false);
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $(document).on('click', '.btn-table-clean', async function () {
        const $btn = $(this).prop('disabled', true);
        const tableId = Number($btn.data('table-id'));
        try {
          const r = await fetch('api/serveur/nettoyer-table', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ table_id: tableId })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur');
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast('Table nettoyée et remise libre (verte).', 'success');
          pollServeurDashboard();
        } catch (e) {
          $btn.prop('disabled', false);
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $(document).on('click', '.btn-close-inactive', async function () {
        if (!confirm('Confirmer la clôture de cette session inactive et passer la table à nettoyer ?')) return;
        const $btn = $(this).prop('disabled', true);
        const sessionId = Number($btn.data('session-id'));
        try {
          const r = await fetch('api/serveur/cloturer-inactivite', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ session_id: sessionId })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur');
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast('Session clôturée.', 'info');
          pollServeurDashboard();
        } catch (e) {
          $btn.prop('disabled', false);
          if (typeof DineManagerApp !== 'undefined') DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $('#btnRefreshService').on('click', pollServeurDashboard);

      pollServeurDashboard();
      setInterval(pollServeurDashboard, 3000);
    });
  </script>
</body>
</html>
