<?php
require_once __DIR__ . '/includes/auth.php';
$authUser = require_role('gerant');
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
      <a href="gerant.php" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
        </div>
      </a>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant.php" class="dm-nav-link active">
          <i class="bi bi-speedometer2 text-dm-primary"></i>Tableau de bord
        </a>
        <a href="Salle.php" class="dm-nav-link">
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
        <a href="profil.php" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border text-decoration-none text-dark shadow-sm" title="Modifier mon profil">
          <span class="fs-5"><?= htmlspecialchars($authUser['avatar'] ?? '👨‍💼') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Directeur Général</div>
          </div>
        </a>
        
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

    <!-- 3. PLATS LES PLUS DEMANDÉS (Top Ventes) -->
    <div class="row g-3">
      
      <!-- Classement des Plats les plus vendus - Pleine Largeur Épurée -->
      <div class="col-12">
        <div class="dm-card p-3 p-md-4">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
              <h3 class="h5 mb-0 fw-bold">Plats les Plus Demandés</h3>
              <p class="text-muted small mb-0">Classement des meilleures ventes du restaurant.</p>
            </div>
            <div class="d-flex gap-2">
              <a href="gestion-plats.php" class="dm-btn dm-btn-primary dm-btn-sm">
                <i class="bi bi-egg-fried me-1"></i>Gérer la Carte & Plats
              </a>
              <a href="statistiques.php" class="dm-btn dm-btn-secondary dm-btn-sm">
                <i class="bi bi-file-earmark-check me-1"></i>Rapports Fiscaux
              </a>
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

  <!-- Navigation Inférieure Mobile (Sticky Bottom Bar) -->
  <nav class="dm-bottom-nav">
    <div class="dm-bottom-nav-inner">
      <a href="gerant.php" class="dm-bottom-nav-item active">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
      </a>
      <a href="Salle.php" class="dm-bottom-nav-item">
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
  <script src="assets/js/app.js"></script>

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

