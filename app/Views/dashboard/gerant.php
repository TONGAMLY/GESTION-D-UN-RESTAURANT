<?php
// Authentification et rôle gérant vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Espace Gérant — DineManager</title>
  <meta name="description" content="Tableau de bord de supervision générale DineManager - Indicateurs clés de performance, chiffre d'affaires, statistiques et salle.">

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

  <!-- Navigation Gérant Haute -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="gerant" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
        </div>
      </a>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant" class="dm-nav-link active">
          <i class="bi bi-speedometer2 text-dm-primary"></i>Tableau de bord
        </a>
        <!-- Lien « Salle » v1 désactivé en Phase 8 : remplacé par les bornes & tablettes -->
        <!-- <a href="Salle" class="dm-nav-link"><i class="bi bi-grid-3x3-gap"></i>Salle</a> -->
        <a href="gestion-plats" class="dm-nav-link">
          <i class="bi bi-egg-fried"></i>Menu & Plats
        </a>
        <a href="gestion-users" class="dm-nav-link">
          <i class="bi bi-people"></i>Personnel
        </a>
        <a href="gestion-tables" class="dm-nav-link">
          <i class="bi bi-border-style"></i>Tables
        </a>
        <a href="gestion-appareils" class="dm-nav-link">
          <i class="bi bi-tablet-landscape"></i>Bornes & Tablettes
        </a>
        <a href="gestion-promotions" class="dm-nav-link">
          <i class="bi bi-tags"></i>Promotions & Codes
        </a>
        <a href="statistiques" class="dm-nav-link">
          <i class="bi bi-graph-up-arrow"></i>Rapports
        </a>
        <a href="historique" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil Gérant, Notifications, Boîte Mail & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
        <!-- Cloche Notifications -->
        <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm position-relative" id="btnNavbarBell" title="Notifications">
          <i class="bi bi-bell"></i>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="navNotifCount" style="display:none; font-size: 0.65rem;">0</span>
        </button>

        <!-- Boîte E-mails Gérant (Rapports journaliers reçus) -->
        <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm position-relative" id="btnOpenManagerInbox" title="Boîte de réception Gérant (Rapports journaliers)">
          <i class="bi bi-envelope text-primary"></i>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary" id="navInboxCount" style="display:none; font-size: 0.65rem;">0</span>
        </button>

        <!-- Profil Cliquable avec Nom et Poste -->
        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border text-decoration-none text-dark shadow-sm" title="Modifier mon profil">
          <span class="fs-5"><?= htmlspecialchars($authUser['avatar'] ?? '👨‍💼') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Directeur Général</div>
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
    
    <!-- En-tête : Titre + Sélecteur de Période (Aujourd'hui, 7 jours, 30 jours) -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-6">
        <h2 class="h4 mb-0 fw-bold">Vue d'Ensemble & Performance</h2>
      </div>

      <!-- Sélecteur de période dynamique -->
      <div class="col-12 col-md-6 text-md-end">
        <div class="dm-period-toggle">
          <button type="button" class="dm-period-btn active" data-period="today">
            Aujourd'hui
          </button>
          <button type="button" class="dm-period-btn" data-period="7d">
            7 derniers jours
          </button>
          <button type="button" class="dm-period-btn" data-period="30d">
            30 derniers jours
          </button>
        </div>

        <button class="dm-btn dm-btn-secondary dm-btn-sm ms-2" id="btnExportReport">
          <i class="bi bi-download me-1"></i>Exporter
        </button>
      </div>
    </div>

    <!-- 1. CARTES D'INDICATEURS CLÉS (KPI) -->
    <div class="row g-3 mb-4">
      
      <!-- Chiffre d'Affaires -->
      <div class="col-12 col-md-4">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap primary">
            <i class="bi bi-cash-stack"></i>
          </div>
          <div class="dm-kpi-title">Chiffre d'Affaires</div>
          <div class="dm-kpi-value text-dm-dark" id="kpiRevenue">-- FCFA</div>
        
        </div>
      </div>

      <!-- Nombre de Commandes -->
      <div class="col-12 col-md-4">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap olive">
            <i class="bi bi-receipt-cutoff"></i>
          </div>
          <div class="dm-kpi-title">Commandes Servies</div>
          <div class="dm-kpi-value" id="kpiOrdersCount">--</div>
          
        </div>
      </div>

      <!-- Taux d'Occupation Salle -->
      <div class="col-12 col-md-4">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap dark">
            <i class="bi bi-grid-3x3-gap-fill"></i>
          </div>
          <div class="dm-kpi-title">Occupation de Salle</div>
          <div class="dm-kpi-value" id="kpiOccupancy">--%</div>
          <div class="small text-muted" id="kpiTablesRatio">
            -- tables occupées
          </div>
        </div>
      </div>

    </div>

    <!-- 2. GRAPHIQUES D'ANALYSE (Chart.js) -->
    <div class="row g-3 mb-4">
      
      <!-- Courbe d'évolution du Chiffre d'Affaires -->
      <div class="col-12 col-lg-8">
        <div class="dm-card p-3 p-md-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h3 class="h5 mb-0 fw-bold">Évolution du Chiffre d'Affaires & Ventes</h3>
              <p class="text-muted small mb-0">Revenus générés par tranches horaires ou journées.</p>
            </div>
            <span class="badge bg-dm-primary-soft text-dm-primary px-2 py-1">En direct</span>
          </div>

          <div style="height: 310px; position: relative;">
            <canvas id="revenueChartCanvas"></canvas>
          </div>
        </div>
      </div>

      <!-- Répartition des Modes de Paiement -->
      <div class="col-12 col-lg-4">
        <div class="dm-card p-3 p-md-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h3 class="h5 mb-0 fw-bold">Modes de Paiement</h3>
            </div>
          </div>

          <div style="height: 220px; position: relative;">
            <canvas id="paymentSplitChartCanvas"></canvas>
          </div>

          <!-- Détails Chiffrés Paiements -->
          <div class="mt-3 pt-2 border-top small" id="paymentDetailsContainer">
            <!-- Rempli en JS -->
          </div>
        </div>
      </div>

    </div>

    <!-- 3. SALLE EN DIRECT — vue de supervision Gérant (lecture seule) -->
    <div class="row g-3 mb-4">
      <div class="col-12">
        <div class="dm-card p-3 p-md-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
              <h3 class="h5 mb-0 fw-bold"><i class="bi bi-grid-3x3-gap-fill me-2 text-primary"></i>Salle en Direct</h3>
              <p class="text-muted small mb-0">État des tables en temps réel. Mise à jour automatique toutes les 2 s.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-success-subtle text-success-emphasis border" id="dashLiveBadge">
                <i class="bi bi-broadcast me-1"></i><span id="dashLiveLabel">En direct</span>
              </span>
              <a href="gestion-tables" class="btn btn-sm btn-outline-primary"><i class="bi bi-border-style me-1"></i>Gestion des tables</a>
            </div>
          </div>

          <!-- Légende v2 -->
          <div class="d-flex flex-wrap gap-2 mb-3 small">
            <span class="badge rounded-pill border" style="background:#ECFDF5; color:#065F46;"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#10B981;margin-right:5px;"></span>Libre</span>
            <span class="badge rounded-pill border" style="background:#FFFBEB; color:#92400E;"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#F59E0B;margin-right:5px;"></span>Attribution</span>
            <span class="badge rounded-pill border" style="background:#EFF6FF; color:#1E40AF;"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#3B82F6;margin-right:5px;"></span>Occupée</span>
            <span class="badge rounded-pill border" style="background:#FFF7ED; color:#9A3412;"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#EA580C;margin-right:5px;"></span>À nettoyer</span>
            <span class="badge rounded-pill border" style="background:#F3F4F6; color:#374151;"><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#6B7280;margin-right:5px;"></span>Hors service</span>
          </div>

          <!-- Miniplan de salle -->
          <div id="dashRoomGrid" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(72px,1fr)); gap:10px; min-height:80px;">
            <div class="text-muted small text-center py-3 w-100"><i class="bi bi-hourglass me-1"></i>Chargement…</div>
          </div>
        </div>
      </div>
    </div>

    <!-- 4. PLATS LES PLUS DEMANDÉS (Top Ventes) -->
    <div class="row g-3">
      
      <!-- Classement des Plats les plus vendus - Pleine Largeur Épurée -->
      <div class="col-12">
        <div class="dm-card p-3 p-md-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
              <h3 class="h5 mb-0 fw-bold">Plats les Plus Demandés</h3>
              <p class="text-muted small mb-0">Classement des meilleures ventes du restaurant.</p>
            </div>
           
          </div>

          <div class="dm-table-responsive">
            <table class="dm-table">
              <thead>
                <tr>
                  <th>Rang & Plat</th>
                  <th>Catégorie</th>
                  <th>Prix Unitaire</th>
                  <th>Commandes</th>
                  <th>Total Ventes</th>
                </tr>
              </thead>
              <tbody id="topDishesTableBody">
                <!-- Injecté dynamiquement -->
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

  </main>
  <?php include dirname(__DIR__) . '/partials/bottom-nav.php'; ?>


  

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/chart.umd.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let currentPeriod = 'today';
      let revenueChartInstance = null;
      let paymentChartInstance = null;

      async function updateDashboard() {
        let stats = null;
        try {
          if (window.dmStore && typeof window.dmStore.fetchStats === 'function') {
            stats = await window.dmStore.fetchStats(currentPeriod);
          } else {
            const r = await fetch(`api/stats.php?period=${encodeURIComponent(currentPeriod)}`);
            stats = await r.json();
          }
        } catch (e) {
          stats = window.dmStore ? window.dmStore.getStats(currentPeriod) : {};
        }

        if (!stats) return;

        // KPI
        $('#kpiRevenue').text(DineManagerApp.formatFCFA(stats.totalRevenue || 0));
        $('#kpiOrdersCount').text(stats.totalOrders || 0);
        $('#kpiAvgTicket').text(DineManagerApp.formatFCFA(stats.avgTicket || 0));
        $('#kpiOccupancy').text(`${stats.occupancyRate || 0}%`);
        $('#kpiTablesRatio').text(`${stats.occupiedTables || 0} / ${stats.totalTables || 0} tables occupées`);

        $('#dashPeriodSubtext').text(`Données chiffrées consolidées ${stats.labelSuffix || ''}.`);

        renderCharts(stats);
        renderTopDishes(stats.topDishes || []);
      }

      function renderCharts(stats) {
        // 1. Graphique d'évolution du CA
        const ctxRev = document.getElementById('revenueChartCanvas');
        if (ctxRev) {
          const tl = stats.timeline || {};
          let labels = tl.labels || ['11h', '12h', '13h', '14h', '15h', '16h', '17h', '18h', '19h', '20h', '21h', '22h'];
          let dataRevenues = tl.revenues || [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
          let dataOrders = tl.orders || [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

          if (revenueChartInstance) {
            revenueChartInstance.destroy();
          }

          revenueChartInstance = new Chart(ctxRev, {
            type: 'line',
            data: {
              labels: labels,
              datasets: [
                {
                  label: 'Chiffre d\'Affaires (FCFA)',
                  data: dataRevenues,
                  borderColor: '#E73F0B',
                  backgroundColor: 'rgba(231, 63, 11, 0.08)',
                  fill: true,
                  tension: 0.35,
                  pointBackgroundColor: '#E73F0B',
                  pointRadius: 4,
                  yAxisID: 'y'
                },
                {
                  label: 'Commandes',
                  data: dataOrders,
                  borderColor: '#6F871E',
                  backgroundColor: 'transparent',
                  borderDash: [5, 5],
                  tension: 0.35,
                  pointRadius: 3,
                  yAxisID: 'y1'
                }
              ]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: {
                  position: 'top',
                  labels: { font: { family: 'Montserrat', size: 11 } }
                },
                tooltip: {
                  callbacks: {
                    label: function(context) {
                      if (context.datasetIndex === 0) {
                        return 'CA : ' + DineManagerApp.formatFCFA(context.raw);
                      }
                      return 'Commandes : ' + context.raw;
                    }
                  }
                }
              },
              scales: {
                y: {
                  type: 'linear',
                  position: 'left',
                  grid: { color: 'rgba(43, 18, 16, 0.05)' },
                  ticks: {
                    font: { size: 10 },
                    callback: (val) => val >= 1000000 ? (val / 1000000) + 'M' : (val / 1000) + 'k'
                  }
                },
                y1: {
                  type: 'linear',
                  position: 'right',
                  grid: { drawOnChartArea: false },
                  ticks: { font: { size: 10 } }
                },
                x: {
                  grid: { display: false },
                  ticks: { font: { size: 11, family: 'Montserrat' } }
                }
              }
            }
          });
        }

        // 2. Graphique Répartition Paiements
        const ctxPay = document.getElementById('paymentSplitChartCanvas');
        if (ctxPay) {
          if (paymentChartInstance) {
            paymentChartInstance.destroy();
          }

          const split = stats.paymentSplit || { especes: 0, mobile_money: 0, carte: 0 };
          const totPay = (Number(split.especes) || 0) + (Number(split.mobile_money) || 0) + (Number(split.carte) || 0);
          const pEsp = totPay > 0 ? Math.round(((Number(split.especes) || 0) / totPay) * 100) : 0;
          const pMoMo = totPay > 0 ? Math.round(((Number(split.mobile_money) || 0) / totPay) * 100) : 0;
          const pCarte = totPay > 0 ? Math.round(((Number(split.carte) || 0) / totPay) * 100) : 0;

          paymentChartInstance = new Chart(ctxPay, {
            type: 'doughnut',
            data: {
              labels: ['Espèces', 'Mobile Money', 'Carte Bancaire'],
              datasets: [{
                data: [split.especes || 0, split.mobile_money || 0, split.carte || 0],
                backgroundColor: ['#E73F0B', '#F4EC6A', '#6F871E'],
                borderWidth: 2,
                borderColor: '#FFFFFF'
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: {
                  position: 'bottom',
                  labels: { font: { family: 'Montserrat', size: 11 } }
                },
                tooltip: {
                  callbacks: {
                    label: (c) => ` ${c.label} : ${DineManagerApp.formatFCFA(c.raw)}`
                  }
                }
              },
              cutout: '68%'
            }
          });

          $('#paymentDetailsContainer').html(`
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span><i class="bi bi-circle-fill text-dm-primary me-1"></i>Espèces (${pEsp}%)</span>
              <strong>${DineManagerApp.formatFCFA(split.especes || 0)}</strong>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span><i class="bi bi-circle-fill text-warning me-1"></i>Mobile Money (${pMoMo}%)</span>
              <strong>${DineManagerApp.formatFCFA(split.mobile_money || 0)}</strong>
            </div>
            <div class="d-flex justify-content-between py-1">
              <span><i class="bi bi-circle-fill text-dm-olive me-1"></i>Carte Bancaire (${pCarte}%)</span>
              <strong>${DineManagerApp.formatFCFA(split.carte || 0)}</strong>
            </div>
          `);
        }
      }

      function renderTopDishes(topList) {
        if (!topList || topList.length === 0) {
          $('#topDishesTableBody').html('<tr><td colspan="5" class="text-center py-3 text-muted">Aucune vente enregistrée sur cette période.</td></tr>');
          return;
        }

        let html = topList.map((item, idx) => `
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="badge ${idx === 0 ? 'bg-warning text-dark' : 'bg-light text-muted border'}" style="width: 24px;">${idx + 1}</span>
                <strong>${item.nom || item.name}</strong>
              </div>
            </td>
            <td><span class="badge bg-light text-muted border">${item.categorie || item.cat || 'Carte'}</span></td>
            <td>${item.total_qty > 0 && item.total_ca ? DineManagerApp.formatFCFA(Math.round(item.total_ca / item.total_qty)) : '--'}</td>
            <td><span class="fw-bold">${item.total_qty || item.qty || 0}</span></td>
            <td><strong class="text-dm-dark">${DineManagerApp.formatFCFA(item.total_ca || item.revenue || 0)}</strong></td>
          </tr>
        `).join('');

        $('#topDishesTableBody').html(html);
      }



      // Changement de période
      $('.dm-period-btn').on('click', function() {
        $('.dm-period-btn').removeClass('active');
        $(this).addClass('active');
        currentPeriod = $(this).data('period');
        updateDashboard();
      });

      // Export officiel PDF
      $('#btnExportReport').on('click', function() {
        DineManagerApp.showToast('Génération du rapport d\'activité officiel...', 'info');
        window.open('api/export.php?export=daily_pdf&period=' + encodeURIComponent(currentPeriod), '_blank');
      });

      // Boîte de réception Gérant (Rapports journaliers et factures reçus par e-mail)
      const inboxModal = new bootstrap.Modal(document.getElementById('managerInboxModal'));
      function loadManagerInbox() {
        $.getJSON('api/export.php?action=get_manager_inbox', function(resp) {
          if (resp.success && resp.messages) {
            const msgs = resp.messages;
            if (msgs.length > 0) {
              $('#navInboxCount').text(msgs.length).show();
            } else {
              $('#navInboxCount').hide();
            }

            let html = msgs.map(m => `
              <div class="p-3 border rounded-3 mb-2 bg-white shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="badge ${m.type === 'email_report' ? 'bg-primary' : (m.type === 'email_invoice' ? 'bg-success' : 'bg-secondary')}">
                    ${m.type === 'email_report' ? 'Rapport Journalier Caisse' : (m.type === 'email_invoice' ? 'Facture Client' : 'Encaissement')}
                  </span>
                  <small class="text-muted"><i class="bi bi-clock me-1"></i>${m.date_creation}</small>
                </div>
                <h6 class="fw-bold mb-1 mt-2 text-dark">${m.titre}</h6>
                <p class="small text-muted mb-2">${m.message}</p>
                <div class="d-flex justify-content-end gap-2">
                  <a href="api/export.php?export=daily_pdf" target="_blank" class="btn btn-sm btn-outline-primary py-0" style="font-size: 0.78rem;">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Voir Document PDF
                  </a>
                </div>
              </div>
            `).join('');

            if (msgs.length === 0) {
              html = '<div class="text-center py-4 text-muted"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Aucun rapport ou message reçu pour le moment.</div>';
            }
            $('#managerInboxList').html(html);
          }
        });
      }

      $('#btnOpenManagerInbox').on('click', function() {
        loadManagerInbox();
        inboxModal.show();
      });

      // Synchronisation
      window.addEventListener('dm:store:updated', updateDashboard);

      // -----------------------------------------------------------------------
      // SALLE EN DIRECT — miniplan de supervision gérant (lecture seule)
      // -----------------------------------------------------------------------
      const DASH_STATUS_META = {
        free:           { label: 'Libre',        color: '#10B981', bg: '#ECFDF5', icon: 'bi-check-circle' },
        assigning:      { label: 'Attribution',  color: '#F59E0B', bg: '#FFFBEB', icon: 'bi-hourglass-split' },
        occupied:       { label: 'Occupée',      color: '#3B82F6', bg: '#EFF6FF', icon: 'bi-person-fill' },
        cleaning:       { label: 'À nettoyer',   color: '#EA580C', bg: '#FFF7ED', icon: 'bi-brush' },
        out_of_service: { label: 'Hors service', color: '#6B7280', bg: '#F3F4F6', icon: 'bi-slash-circle' }
      };

      function dashNormalizeStatus(st) {
        if (st === 'ready') return 'occupied';
        return DASH_STATUS_META[st] ? st : 'free';
      }

      function renderDashRoom(tables) {
        if (!tables || !tables.length) {
          $('#dashRoomGrid').html('<div class="text-muted small text-center py-3 w-100">Aucune table disponible.</div>');
          return;
        }
        const html = tables.map(t => {
          const st   = dashNormalizeStatus(t.statut || t.status || 'free');
          const meta = DASH_STATUS_META[st];
          return `
            <div title="Table ${t.numero || t.number} — ${meta.label}"
                 style="background:${meta.bg}; border:2px solid ${meta.color}; border-radius:8px;
                        padding:6px 4px; text-align:center; cursor:default; min-height:52px;
                        display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px;">
              <span style="font-size:0.70rem; font-weight:800; color:${meta.color};">T${t.numero || t.number}</span>
              <i class="bi ${meta.icon}" style="font-size:0.75rem; color:${meta.color};"></i>
            </div>
          `;
        }).join('');
        $('#dashRoomGrid').html(html);
      }

      let dashRoomVersion = 0;
      let dashLiveActive  = true;
      let dashLiveTimeout = null;

      async function pollDashRoom() {
        if (!dashLiveActive) return;
        try {
          const r = await fetch('api/etat-salle?depuis=' + dashRoomVersion, { credentials: 'same-origin', cache: 'no-store' });
          if (!r.ok) throw new Error('HTTP ' + r.status);
          const d = await r.json();
          if (d.modifie && d.tables) {
            dashRoomVersion = d.version;
            renderDashRoom(d.tables);
            $('#dashLiveBadge').removeClass('bg-danger-subtle text-danger-emphasis').addClass('bg-success-subtle text-success-emphasis');
            $('#dashLiveLabel').text('En direct');
          } else if (typeof d.version === 'number') {
            dashRoomVersion = d.version;
          }
        } catch (e) {
          $('#dashLiveBadge').removeClass('bg-success-subtle text-success-emphasis').addClass('bg-danger-subtle text-danger-emphasis');
          $('#dashLiveLabel').text('Hors ligne');
        }
        dashLiveTimeout = setTimeout(pollDashRoom, 2000);
      }

      // Chargement initial de la salle
      fetch('api/etat-salle?depuis=0', { credentials: 'same-origin', cache: 'no-store' })
        .then(r => r.json())
        .then(d => {
          if (d.version) dashRoomVersion = d.version;
          if (d.tables) renderDashRoom(d.tables);
          pollDashRoom();
        })
        .catch(() => pollDashRoom());

      document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
          dashLiveActive = false;
          if (dashLiveTimeout) clearTimeout(dashLiveTimeout);
        } else {
          dashLiveActive = true;
          pollDashRoom();
        }
      });

      // Initialisation
      updateDashboard();
      loadManagerInbox();
    });
  </script>

  <!-- Modal Boîte de Réception Gérant -->
  <div class="modal fade" id="managerInboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header border-bottom">
          <div class="d-flex align-items-center gap-2">
            <div class="p-2 rounded bg-primary-subtle text-primary">
              <i class="bi bi-envelope-paper-fill fs-5"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-0">Boîte de Réception — Rapports Journaliers</h5>
              <small class="text-muted">Courriels de clôture transmis par la caisse & factures clients</small>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body p-3" style="max-height: 520px; overflow-y: auto; background: var(--dm-bg-muted);" id="managerInboxList">
          <div class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Chargement des courriels...</div>
        </div>
        <div class="modal-footer dm-modal-footer">
          <a href="api/export.php?export=daily_pdf" target="_blank" class="dm-btn dm-btn-primary dm-btn-sm">
            <i class="bi bi-download me-1"></i>Télécharger Bilan Fiscale (PDF)
          </a>
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Fermer</button>
        </div>
      </div>
    </div>
  </div>

</body>
</html>

