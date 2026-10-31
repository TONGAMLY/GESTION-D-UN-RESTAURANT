<?php require_once __DIR__ . '/includes/auth.php'; dm_require_roles(['gerant']); ?>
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
  <link rel="stylesheet" href="assets/css/dinemanager.css?v=20261019-nav">
</head>
<body>

  <!-- Navigation Gérant Haute -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="gerant.php" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Supervision & Direction</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant.php" class="dm-nav-link active">
          <i class="bi bi-speedometer2 text-dm-primary"></i>Tableau de bord
        </a>
        <a href="serveur.php" class="dm-nav-link">
          <i class="bi bi-grid-3x3-gap"></i>Salle
        </a>
        <a href="gestion-plats.php" class="dm-nav-link">
          <i class="bi bi-egg-fried"></i>Menu & Plats
        </a>
        <a href="gestion-users.php" class="dm-nav-link">
          <i class="bi bi-people"></i>Équipe
        </a>
        <a href="gestion-tables.php" class="dm-nav-link">
          <i class="bi bi-border-style"></i>Tables
        </a>
        <a href="statistiques.php" class="dm-nav-link">
          <i class="bi bi-graph-up-arrow"></i>Rapports
        </a>
        <a href="historique.php" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil Gérant & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
        <div class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border">
          <span class="fs-5">👨‍💼</span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;">Alexandre Nguema</div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Directeur Général</div>
          </div>
        </div>
        <a href="login.php" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion" onclick="window.dmStore.logout();">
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
        <p class="text-muted small mb-0 mt-1" id="dashPeriodSubtext">
          Chiffres consolidés et suivi en direct de l'activité du restaurant.
        </p>
      </div>

      <!-- Sélecteur de période dynamique -->
      <div class="col-12 col-md-6 text-md-end d-flex flex-wrap justify-content-md-end align-items-center gap-2">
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

        <a class="dm-btn dm-btn-secondary dm-btn-sm" href="https://mail.google.com/mail/u/0/#inbox" target="_blank" rel="noopener noreferrer" aria-label="Ouvrir la boîte de réception Gmail du gérant" title="Boîte de réception">
          <i class="bi bi-envelope me-1" aria-hidden="true"></i>Boîte de réception
        </a>
        <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnExportReport">
          <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter Excel
        </button>
      </div>
    </div>

    <!-- 1. CARTES D'INDICATEURS CLÉS (KPI) -->
    <div class="row g-3 mb-4">
      
      <!-- Chiffre d'Affaires -->
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap primary">
            <i class="bi bi-cash-stack"></i>
          </div>
          <div class="dm-kpi-title">Chiffre d'Affaires</div>
          <div class="dm-kpi-value text-dm-dark" id="kpiRevenue">-- FCFA</div>
          <div class="dm-kpi-trend positive">
            <i class="bi bi-arrow-up-right"></i> +14.8% vs période précédente
          </div>
        </div>
      </div>

      <!-- Nombre de Commandes -->
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap olive">
            <i class="bi bi-receipt-cutoff"></i>
          </div>
          <div class="dm-kpi-title">Commandes Servies</div>
          <div class="dm-kpi-value" id="kpiOrdersCount">--</div>
          <div class="dm-kpi-trend positive">
            <i class="bi bi-arrow-up-right"></i> +8.2% de volume
          </div>
        </div>
      </div>

      <!-- Ticket Moyen -->
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap butter">
            <i class="bi bi-tag-fill"></i>
          </div>
          <div class="dm-kpi-title">Ticket Moyen</div>
          <div class="dm-kpi-value" id="kpiAvgTicket">-- FCFA</div>
          <div class="dm-kpi-trend positive">
            <i class="bi bi-arrow-up-right"></i> +5.4% de valeur
          </div>
        </div>
      </div>

      <!-- Taux d'Occupation Salle -->
      <div class="col-12 col-sm-6 col-xl-3">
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
              <p class="text-muted small mb-0">Ventilation des règlements.</p>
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

    <!-- 3. PLATS LES PLUS VENDUS & MINI-PLAN DE SALLE -->
    <div class="row g-3">
      
      <!-- Classement des Plats les plus vendus -->
      <div class="col-12 col-lg-7">
        <div class="dm-card p-3 p-md-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h3 class="h5 mb-0 fw-bold">Plats les Plus Demandés</h3>
              <p class="text-muted small mb-0">Top des ventes camerounaises et gastronomiques.</p>
            </div>
            <a href="gestion-plats.php" class="small text-dm-primary fw-bold">Gérer le Menu &rarr;</a>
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

      <!-- Aperçu Rapide de la Salle (Fond Crème / Ivoire) -->
      <div class="col-12 col-lg-5">
        <div class="dm-card p-3 p-md-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h3 class="h5 mb-0 fw-bold">Statut de la Salle</h3>
              <p class="text-muted small mb-0">Occupation instantanée des tables.</p>
            </div>
            <a href="serveur.php" class="dm-btn dm-btn-secondary dm-btn-sm">
              <i class="bi bi-arrows-fullscreen me-1"></i>Plein Écran
            </a>
          </div>

          <!-- Mini Grille de salle -->
          <div class="p-3 rounded" style="background: var(--dm-bg-surface-warm); border: 1.5px dashed var(--dm-border-color);">
            <div class="row g-2" id="miniRoomGridContainer">
              <!-- Tuiles mini tables -->
            </div>
          </div>

          <!-- Raccourcis rapides Gérant -->
          <div class="d-flex gap-2 mt-3 pt-2 border-top">
            <a href="gestion-users.php" class="dm-btn dm-btn-secondary dm-btn-sm flex-grow-1">
              <i class="bi bi-people me-1"></i>Gestion Équipe
            </a>
            <a href="statistiques.php" class="dm-btn dm-btn-secondary dm-btn-sm flex-grow-1">
              <i class="bi bi-file-earmark-bar-graph me-1"></i>Rapports Fiscaux
            </a>
          </div>

        </div>
      </div>

    </div>

  </main>

  <!-- Navigation Inférieure Mobile (Sticky Bottom Bar) -->
  <nav class="dm-bottom-nav">
    <div class="dm-bottom-nav-inner">
      <a href="gerant.php" class="dm-bottom-nav-item active">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
      </a>
      <a href="serveur.php" class="dm-bottom-nav-item">
        <i class="bi bi-grid-3x3-gap"></i>
        <span>Salle</span>
      </a>
      <a href="gestion-plats.php" class="dm-bottom-nav-item">
        <i class="bi bi-egg-fried"></i>
        <span>Menu</span>
      </a>
      <a href="statistiques.php" class="dm-bottom-nav-item">
        <i class="bi bi-graph-up"></i>
        <span>Stats</span>
      </a>
      <a href="gestion-users.php" class="dm-bottom-nav-item">
        <i class="bi bi-people"></i>
        <span>Équipe</span>
      </a>
    </div>
  </nav>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/chart.umd.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js?v=20261019-silent"></script>
  <script src="assets/vendor/exceljs.min.js"></script>

  <script>
    $(document).ready(function() {
      let currentPeriod = 'today';
      let revenueChartInstance = null;
      let paymentChartInstance = null;

      function updateDashboard() {
        const stats = window.dmStore.getStats(currentPeriod);

        // KPI
        $('#kpiRevenue').text(DineManagerApp.formatFCFA(stats.totalRevenue));
        $('#kpiOrdersCount').text(stats.totalOrders);
        $('#kpiAvgTicket').text(DineManagerApp.formatFCFA(stats.avgTicket));
        $('#kpiOccupancy').text(`${stats.occupancyRate}%`);
        $('#kpiTablesRatio').text(`${stats.occupiedTables} / ${stats.totalTables} tables occupées`);

        $('#dashPeriodSubtext').text(`Données chiffrées consolidées ${stats.labelSuffix}.`);

        renderCharts(stats);
        renderTopDishes(currentPeriod);
        renderMiniRoom();
      }

      function renderCharts(stats) {
        // 1. Graphique d'évolution du CA
        const ctxRev = document.getElementById('revenueChartCanvas');
        if (ctxRev) {
          let labels = [];
          let dataRevenues = [];
          let dataOrders = [];

          if (currentPeriod === 'today') {
            labels = ['11h', '12h', '13h', '14h', '15h', '18h', '19h', '20h', '21h', '22h'];
            dataRevenues = [45000, 185000, 390000, 240000, 95000, 120000, 480000, 560000, 310000, 110000];
            dataOrders = [3, 11, 24, 15, 6, 8, 28, 33, 19, 7];
          } else if (currentPeriod === '7d') {
            labels = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
            dataRevenues = [1240000, 1420000, 1680000, 1850000, 2950000, 3840000, 3420000];
            dataOrders = [72, 84, 96, 105, 165, 218, 195];
          } else {
            labels = ['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4'];
            dataRevenues = [11800000, 13400000, 15900000, 17200000];
            dataOrders = [680, 770, 910, 980];
          }

          if (revenueChartInstance) {
            revenueChartInstance.destroy();
          }

          revenueChartInstance = new Chart(ctxRev, {
            type: 'line',
            data: {
              labels: labels,
              datasets: [
                {
                  label: 'Chiffre d Affaires (FCFA)',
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

          const split = stats.paymentSplit;
          paymentChartInstance = new Chart(ctxPay, {
            type: 'doughnut',
            data: {
              labels: ['Espèces', 'Mobile Money', 'Carte Bancaire'],
              datasets: [{
                data: [split.especes, split.mobile_money, split.carte],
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
              <span><i class="bi bi-circle-fill text-dm-primary me-1"></i>Espèces (48%)</span>
              <strong>${DineManagerApp.formatFCFA(split.especes)}</strong>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span><i class="bi bi-circle-fill text-warning me-1"></i>Mobile Money (38%)</span>
              <strong>${DineManagerApp.formatFCFA(split.mobile_money)}</strong>
            </div>
            <div class="d-flex justify-content-between py-1">
              <span><i class="bi bi-circle-fill text-dm-olive me-1"></i>Carte Bancaire (14%)</span>
              <strong>${DineManagerApp.formatFCFA(split.carte)}</strong>
            </div>
          `);
        }
      }

      function renderTopDishes(period) {
        const topList = [
          { name: 'Ndolé Royal Crevettes & Viande', cat: 'Cameroun', price: 6500, qty: period === 'today' ? 24 : 142, revenue: period === 'today' ? 156000 : 923000 },
          { name: 'Poulet DG Maison Gourmet', cat: 'Cameroun', price: 7000, qty: period === 'today' ? 19 : 118, revenue: period === 'today' ? 133000 : 826000 },
          { name: 'Poisson Braisé de Kribi', cat: 'Grillade', price: 6000, qty: period === 'today' ? 17 : 98, revenue: period === 'today' ? 102000 : 588000 },
          { name: 'Eru & Waterfufu Traditionnel', cat: 'Cameroun', price: 5500, qty: period === 'today' ? 15 : 86, revenue: period === 'today' ? 82500 : 473000 },
          { name: 'Cocktail Bissap Fleur d Hibiscus', cat: 'Boisson', price: 2000, qty: period === 'today' ? 38 : 240, revenue: period === 'today' ? 76000 : 480000 }
        ];

        let html = topList.map((item, idx) => `
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="badge ${idx === 0 ? 'bg-warning text-dark' : 'bg-light text-muted border'}" style="width: 24px;">${idx + 1}</span>
                <strong>${item.name}</strong>
              </div>
            </td>
            <td><span class="badge bg-light text-muted border">${item.cat}</span></td>
            <td>${DineManagerApp.formatFCFA(item.price)}</td>
            <td><span class="fw-bold">${item.qty}</span></td>
            <td><strong class="text-dm-dark">${DineManagerApp.formatFCFA(item.revenue)}</strong></td>
          </tr>
        `).join('');

        $('#topDishesTableBody').html(html);
      }

      function renderMiniRoom() {
        const tables = window.dmStore.getTables();
        const $container = $('#miniRoomGridContainer');
        $container.empty();

        tables.forEach(t => {
          if (t.status === 'free') {
            bgClass = 'bg-dm-olive-soft text-dm-olive';
            borderClass = 'border-success';
            label = 'Libre';
          } else if (t.status === 'ready') {
            bgClass = 'bg-dm-olive-soft text-dm-olive';
            borderClass = 'border-success';
            label = 'Prête';
          } else {
            bgClass = 'bg-dm-primary-soft text-dm-primary';
            borderClass = 'border-danger';
            label = 'Occupée';
          }

          $container.append(`
            <div class="col-3">
              <a href="serveur.php" class="p-2 rounded text-center d-block text-decoration-none border ${borderClass} ${bgClass}" style="font-size: 0.75rem;">
                <div class="fw-bold fs-6">T${t.number}</div>
                <div>${label}</div>
              </a>
            </div>
          `);
        });
      }

      // Changement de période
      $('.dm-period-btn').on('click', function() {
        $('.dm-period-btn').removeClass('active');
        $(this).addClass('active');
        currentPeriod = $(this).data('period');
        updateDashboard();
      });

      // Export Excel mis en forme du rapport et des commandes encaissées sur la période active
      $('#btnExportReport').on('click', async function() {
        const button = this;
        const originalButtonHtml = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Préparation…';
        try {
        if (!window.ExcelJS) throw new Error('La bibliothèque Excel est indisponible. Recharge la page.');
        const now = new Date();
        let startDate = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        if (currentPeriod === '7d') startDate = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
        if (currentPeriod === '30d') startDate = new Date(now.getTime() - 30 * 24 * 60 * 60 * 1000);

        const paidOrders = window.dmStore.getOrders().filter(order => {
          if (!(order.isPaid || order.status === 'payee')) return false;
          const paidAt = new Date(order.paidAt || order.createdAt || 0);
          return !Number.isNaN(paidAt.getTime()) && paidAt >= startDate && paidAt <= now;
        });
        const stats = window.dmStore.getStats(currentPeriod);
        const validDate = value => {
          const date = value ? new Date(value) : null;
          return date && !Number.isNaN(date.getTime()) ? date : null;
        };
        const periodLabels = { today: 'Aujourd’hui', '7d': '7 derniers jours', '30d': '30 derniers jours' };
        const paymentLabels = { especes: 'Espèces', mobile_money: 'Mobile Money', carte: 'Carte bancaire' };
        const workbook = new ExcelJS.Workbook();
        workbook.creator = 'DineManager';
        workbook.subject = `Rapport ${periodLabels[currentPeriod] || currentPeriod}`;
        workbook.title = 'Rapport DineManager';
        workbook.created = now;
        workbook.modified = now;
        const colors = { orange: 'FFE73F0B', espresso: 'FF2B1210', cream: 'FFFFFDF7', muted: 'FF6B524E', border: 'FFE6DCBF', white: 'FFFFFFFF', paleOrange: 'FFFFEEE8', paleGreen: 'FFF2F7DB' };
        const borderBottom = { style: 'thin', color: { argb: colors.border } };
        const summary = workbook.addWorksheet('Synthèse', { properties: { tabColor: colors.orange } });
        summary.columns = [{ width: 38 }, { width: 27 }, { width: 18 }];
        summary.mergeCells('A1:C1');
        summary.getCell('A1').value = 'RAPPORT DINEMANAGER';
        summary.getCell('A1').font = { name: 'Aptos Display', size: 20, bold: true, color: { argb: colors.white } };
        summary.getCell('A1').fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: colors.orange } };
        summary.getRow(1).height = 38;
        summary.mergeCells('A2:C2');
        summary.getCell('A2').font = { italic: true, color: { argb: colors.muted } };
        summary.getCell('A2').value = `Période : ${periodLabels[currentPeriod] || currentPeriod}  |  Généré le : ${now.toLocaleString('fr-FR')}`;
        summary.addRow([]);
        const summaryHeader = summary.addRow(['Indicateur', 'Valeur', 'Unité']);
        summaryHeader.height = 25;
        summaryHeader.eachCell(cell => {
          cell.font = { bold: true, color: { argb: colors.white } };
          cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: colors.espresso } };
          cell.border = { bottom: borderBottom };
        });
        const summaryRows = [
          ['Chiffre d’affaires', Number(stats.totalRevenue) || 0, 'FCFA'],
          ['Commandes encaissées', Number(stats.totalOrders) || 0, 'commande(s)'],
          ['Ticket moyen', Number(stats.avgTicket) || 0, 'FCFA'],
          ['Occupation actuelle de la salle', Number(stats.occupancyRate) || 0, '%'],
          ['Tables occupées actuellement', `${stats.occupiedTables}/${stats.totalTables}`, 'table(s)'],
          ['Paiements en espèces', Number(stats.paymentSplit?.especes) || 0, 'FCFA'],
          ['Paiements Mobile Money', Number(stats.paymentSplit?.mobile_money) || 0, 'FCFA'],
          ['Paiements par carte', Number(stats.paymentSplit?.carte) || 0, 'FCFA']
        ];
        summaryRows.forEach((values, index) => {
          const row = summary.addRow(values);
          row.height = 23;
          row.eachCell(cell => {
            cell.font = { color: { argb: colors.espresso } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: index % 2 ? colors.white : colors.cream } };
            cell.border = { bottom: borderBottom };
          });
          if ([0, 2, 5, 6, 7].includes(index)) row.getCell(2).numFmt = '#,##0" FCFA"';
          if (index === 3) row.getCell(2).numFmt = '0.##"%"';
          if (index === 1) row.getCell(2).numFmt = '0';
        });
        summary.views = [{ state: 'frozen', ySplit: 3 }];

        const details = workbook.addWorksheet('Commandes', { properties: { tabColor: 'FF7A8F16' } });
        const detailHeaders = ['N° commande', 'Date/heure paiement', 'N° facture', 'Table', 'Serveur', 'Articles', 'Sous-total (FCFA)', 'Remise (%)', 'Remise (FCFA)', 'Total net (FCFA)', 'Mode de règlement', 'Référence transaction', 'Statut'];
        details.columns = [
          { header: detailHeaders[0], key: 'order', width: 17 }, { header: detailHeaders[1], key: 'date', width: 23 },
          { header: detailHeaders[2], key: 'invoice', width: 19 }, { header: detailHeaders[3], key: 'table', width: 11 },
          { header: detailHeaders[4], key: 'server', width: 24 }, { header: detailHeaders[5], key: 'items', width: 52 },
          { header: detailHeaders[6], key: 'subtotal', width: 20 }, { header: detailHeaders[7], key: 'discountPercent', width: 15 },
          { header: detailHeaders[8], key: 'discountAmount', width: 20 }, { header: detailHeaders[9], key: 'total', width: 20 },
          { header: detailHeaders[10], key: 'payment', width: 23 }, { header: detailHeaders[11], key: 'reference', width: 25 },
          { header: detailHeaders[12], key: 'status', width: 14 }
        ];
        details.getRow(1).height = 32;
        details.getRow(1).eachCell(cell => {
          cell.font = { bold: true, color: { argb: colors.white } };
          cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: colors.espresso } };
          cell.alignment = { vertical: 'middle', horizontal: 'center', wrapText: true };
          cell.border = { bottom: { style: 'medium', color: { argb: colors.orange } } };
        });
        paidOrders.forEach((order, index) => {
          const row = details.addRow({
            order: order.orderNumber || '', date: validDate(order.paidAt || order.createdAt), invoice: order.invoiceNumber || '',
            table: order.tableNumber ?? '', server: order.serverName || '',
            items: Array.isArray(order.items) ? order.items.map(item => `${Number(item.qty) || 0}x ${item.name || 'Article'}`).join(' | ') : '',
            subtotal: Number(order.subtotal) || 0, discountPercent: Number(order.discountPercent) || 0,
            discountAmount: Number(order.discountAmount) || 0, total: Number(order.total) || 0,
            payment: paymentLabels[order.paymentMethod] || order.paymentMethod || 'Espèces', reference: order.transactionRef || '', status: 'Payée'
          });
          row.height = 30;
          row.eachCell(cell => {
            cell.font = { color: { argb: colors.espresso } };
            cell.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: index % 2 ? colors.white : colors.cream } };
            cell.alignment = { vertical: 'middle', wrapText: true };
            cell.border = { bottom: borderBottom };
          });
          row.getCell(2).numFmt = 'dd/mm/yyyy hh:mm';
          [7, 9, 10].forEach(column => { row.getCell(column).numFmt = '#,##0" FCFA"'; row.getCell(column).alignment = { horizontal: 'right', vertical: 'middle' }; });
          row.getCell(8).numFmt = '0.##"%"';
          row.getCell(13).font = { bold: true, color: { argb: 'FF57730B' } };
          row.getCell(13).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: colors.paleGreen } };
        });
        details.autoFilter = { from: 'A1', to: `M${Math.max(1, details.rowCount)}` };
        details.views = [{ state: 'frozen', ySplit: 1 }];
        details.pageSetup = { orientation: 'landscape', fitToPage: true, fitToWidth: 1, fitToHeight: 0, paperSize: 9 };
        details.headerFooter.oddFooter = 'DineManager — &P / &N';

        const buffer = await workbook.xlsx.writeBuffer();
        const blob = new Blob([buffer], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `Rapport_DineManager_${currentPeriod}_${now.toISOString().slice(0, 10)}.xlsx`;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
        DineManagerApp.showToast(`Rapport Excel téléchargé : ${paidOrders.length} commande(s) encaissée(s).`, 'success');
        } catch (error) {
          console.error('Échec de la génération du rapport Excel :', error);
          DineManagerApp.showToast(error.message || 'Impossible de générer le fichier Excel.', 'error');
        } finally {
          button.disabled = false;
          button.innerHTML = originalButtonHtml;
        }
      });

      // Synchronisation
      window.addEventListener('dm:store:updated', updateDashboard);

      // Initialisation
      updateDashboard();
    });
  </script>
</body>
</html>
