<?php require_once __DIR__ . '/includes/auth.php'; dm_require_roles(['gerant']); if (empty($_SESSION['dm_csrf_token'])) { $_SESSION['dm_csrf_token'] = bin2hex(random_bytes(32)); } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rapports & Statistiques — DineManager</title>
  <meta name="description" content="Rapports financiers, chiffre d'affaires, statistiques de vente et exports officiels DineManager.">
  <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['dm_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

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

  <!-- Navigation Haute Gérant -->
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
        <a href="gerant.php" class="dm-nav-link">
          <i class="bi bi-speedometer2"></i>Tableau de bord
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
        <a href="statistiques.php" class="dm-nav-link active">
          <i class="bi bi-graph-up-arrow text-dm-primary"></i>Rapports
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
    
    <!-- En-tête : Titre & Sélecteur de Période -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-6">
        <h2 class="h4 mb-0 fw-bold">Rapports d'Activité & Performance</h2>
        <p class="text-muted small mb-0 mt-1" id="statPeriodSubtext">
          Chiffre d'affaires par jour et par semaine, modes de paiement et bilans fiscaux.
        </p>
      </div>

      <div class="col-12 col-md-6 text-md-end">
        <div class="dm-period-toggle">
          <button type="button" class="dm-period-btn active" data-period="today">Aujourd'hui</button>
          <button type="button" class="dm-period-btn" data-period="7d">Semaine (7 jours)</button>
          <button type="button" class="dm-period-btn" data-period="30d">Mois (30 jours)</button>
        </div>
      </div>
    </div>

    <!-- 1. CARTES FINANCIÈRES SYNTHÉTIQUES -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap primary">
            <i class="bi bi-cash-stack"></i>
          </div>
          <div class="dm-kpi-title">Chiffre d'Affaires Brut</div>
          <div class="dm-kpi-value text-dm-dark" id="statRevenue">-- FCFA</div>
          <div class="dm-kpi-trend positive">
            <i class="bi bi-arrow-up-right"></i> Objectif de rentabilité atteint
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap olive">
            <i class="bi bi-receipt"></i>
          </div>
          <div class="dm-kpi-title">Nombre de Couverts / Commandes</div>
          <div class="dm-kpi-value" id="statOrdersCount">--</div>
          <div class="small text-muted" id="statAvgTicket">Ticket moyen : -- FCFA</div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap butter">
            <i class="bi bi-percent"></i>
          </div>
          <div class="dm-kpi-title">Total des Remises Accordées</div>
          <div class="dm-kpi-value text-dm-butter" id="statDiscounts">-- FCFA</div>
          <div class="small text-muted">Strictement dans la limite légale</div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-xl-3">
        <div class="dm-kpi-card">
          <div class="dm-kpi-icon-wrap dark">
            <i class="bi bi-piggy-bank"></i>
          </div>
          <div class="dm-kpi-title">Marge Nette Estimée</div>
          <div class="dm-kpi-value text-success" id="statMargin">-- FCFA</div>
          <div class="small text-muted">Taux moyen de marge : 64.2%</div>
        </div>
      </div>
    </div>

    <!-- 2. SECTION : RAPPORTS DE VENTES & RÉPARTITION DES PAIEMENTS -->
    <div class="row g-3 mb-4">
      
      <!-- Graphique d'évolution du CA par jour / tranche -->
      <div class="col-12 col-lg-8">
        <div class="dm-card p-3 p-md-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h3 class="h5 mb-0 fw-bold">Rapport de Ventes : CA par Jour et Semaine</h3>
              <p class="text-muted small mb-0">Revenus comparés aux volumes de commandes traitées.</p>
            </div>
            <span class="badge bg-dm-primary-soft text-dm-primary px-2 py-1">Dynamique Chart.js</span>
          </div>

          <div style="height: 300px; position: relative;">
            <canvas id="statSalesChartCanvas"></canvas>
          </div>
        </div>
      </div>

      <!-- Répartition statistique des règlements (Sans accès opérationnel caisse) -->
      <div class="col-12 col-lg-4">
        <div class="dm-card p-3 p-md-4 h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h3 class="h5 mb-0 fw-bold">Répartition des Paiements</h3>
              <p class="text-muted small mb-0">Données agrégées de comptabilité.</p>
            </div>
          </div>

          <div style="height: 200px; position: relative;">
            <canvas id="statPaymentChartCanvas"></canvas>
          </div>

          <div class="mt-3 pt-2 border-top small" id="statPaymentDetails">
            <!-- Rempli en JS -->
          </div>
        </div>
      </div>

    </div>

    <!-- 3. SECTION : PLATS LES PLUS DEMANDÉS -->
    <div class="dm-card p-3 p-md-4 mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h3 class="h5 mb-0 fw-bold">Palmarès des Ventes & Rentabilité par Plat</h3>
          <p class="text-muted small mb-0">Performance des spécialités camerounaises, grillades et boissons.</p>
        </div>
        <a href="gestion-plats.php" class="small text-dm-primary fw-bold">Gérer le Menu &rarr;</a>
      </div>

      <div class="dm-table-responsive">
        <table class="dm-table mb-0">
          <thead>
            <tr>
              <th>Rang & Plat</th>
              <th>Catégorie</th>
              <th>Prix Unitaire</th>
              <th>Quantité Vendue</th>
              <th>CA Généré</th>
              <th>Part du CA Total</th>
            </tr>
          </thead>
          <tbody id="statDishesTableBody">
            <!-- Injecté dynamiquement -->
          </tbody>
        </table>
      </div>
    </div>

    <!-- 4. SECTION : RAPPORTS FISCAUX & EXPORTS OFFICIELS (Exigences du Cahier des Charges) -->
    <div class="dm-card p-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
          <h3 class="h5 mb-0 fw-bold">
            <i class="bi bi-file-earmark-check-fill text-dm-olive me-2"></i>Rapports Fiscaux & Exportations Officielles
          </h3>
          <p class="text-muted small mb-0 mt-1">
            Génération de documents réels (PDF, format RTF compatible Word) et envoi par e-mail.
          </p>
        </div>
      </div>

      <div class="row g-3">
        
        <!-- Export PDF -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded border bg-white h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-danger">
                <i class="bi bi-file-earmark-pdf fs-4"></i>
                <strong style="font-size: 0.95rem;">Rapport Journalier PDF</strong>
              </div>
              <p class="text-muted small mb-3">
                Export officiel en PDF avec en-tête, récapitulatif fiscal, chiffres consolidés et signature.
              </p>
            </div>
            <button type="button" class="dm-btn dm-btn-secondary w-100 dm-btn-sm" id="btnExportDailyPdf">
              <i class="bi bi-download me-1"></i>Télécharger PDF
            </button>
          </div>
        </div>

        <!-- Export Word Rapport de Ventes -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded border bg-white h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-primary">
                <i class="bi bi-file-earmark-word fs-4"></i>
                <strong style="font-size: 0.95rem;">Rapport Ventes Word</strong>
              </div>
              <p class="text-muted small mb-3">
                Document compatible Word (.rtf) reprenant les encaissements de la période.
              </p>
            </div>
            <button type="button" class="dm-btn dm-btn-secondary w-100 dm-btn-sm" id="btnExportSalesWord">
              <i class="bi bi-file-earmark-word me-1"></i>Télécharger (.rtf)
            </button>
          </div>
        </div>

        <!-- Export Excel/CSV Menu du Jour -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded border bg-white h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-success">
                <i class="bi bi-file-earmark-spreadsheet fs-4"></i>
                <strong style="font-size: 0.95rem;">Menu du Jour Excel (CSV)</strong>
              </div>
              <p class="text-muted small mb-3">
                Fichier CSV ouvrable dans Excel, avec catégories, descriptions et prix.
              </p>
            </div>
            <button type="button" class="dm-btn dm-btn-secondary w-100 dm-btn-sm" id="btnExportMenuWord">
              <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter Menu (.csv)
            </button>
          </div>
        </div>

        <!-- Envoi E-mail PHPMailer -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded border bg-white h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-dark">
                <i class="bi bi-send-check fs-4"></i>
                <strong style="font-size: 0.95rem;">Envoi E-mail Gérant</strong>
              </div>
              <p class="text-muted small mb-3">
                Transmet le rapport journalier chiffré par e-mail avec pièce jointe PDF à la direction.
              </p>
            </div>
            <button type="button" class="dm-btn dm-btn-primary w-100 dm-btn-sm" id="btnSendReportEmail">
              <i class="bi bi-envelope-paper me-1"></i>Envoyer par E-mail
            </button>
          </div>
        </div>

      </div>
    </div>

  </main>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/chart.umd.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js?v=20261019-silent"></script>

  <script>
    $(document).ready(function() {
      let currentPeriod = 'today';
      let salesChart = null;
      let paymentChart = null;
      let paidReportOrders = [];
      let dailyFiscalData = null;

      async function loadReportData() {
        const response = await fetch(`api/reports.php?period=${encodeURIComponent(currentPeriod)}`, { credentials: 'same-origin', cache: 'no-store' });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.message || 'Impossible de charger les données des rapports.');
        return data;
      }
      const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));

      function renderReportData() {
        const stats = dailyFiscalData || window.dmStore.getStats(currentPeriod);

        if (dailyFiscalData) {
          $('#statRevenue').text(DineManagerApp.formatFCFA(stats.totalRevenue));
          $('#statOrdersCount').text(stats.totalOrders);
          $('#statAvgTicket').text(`Ticket moyen : ${DineManagerApp.formatFCFA(stats.avgTicket)}`);
          $('#statMargin').text('—');
          $('#statDiscounts').text(DineManagerApp.formatFCFA(stats.totalDiscounts));
          $('#statPeriodSubtext').text(`Données réelles depuis la base de données : ${stats.labelSuffix}.`);
          const ctxSales = document.getElementById('statSalesChartCanvas');
          if (ctxSales) {
            if (salesChart) salesChart.destroy();
            salesChart = new Chart(ctxSales, { type: 'bar', data: { labels: stats.dailySales.map(item => item.label), datasets: [
              { label: 'Chiffre d’affaires (FCFA)', data: stats.dailySales.map(item => item.revenue), backgroundColor: '#D45B34', borderRadius: 6, yAxisID: 'y' },
              { label: 'Commandes', data: stats.dailySales.map(item => item.orders), type: 'line', borderColor: '#4D7C5F', backgroundColor: '#4D7C5F', borderWidth: 2, tension: 0.3, yAxisID: 'y1' }
            ] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'top' }, tooltip: { callbacks: { label: c => c.datasetIndex === 0 ? 'CA : ' + DineManagerApp.formatFCFA(c.raw) : 'Commandes : ' + c.raw } } }, scales: { y: { position: 'left' }, y1: { position: 'right', grid: { drawOnChartArea: false } } } } });
          }
          const split = stats.paymentSplit;
          const ctxPay = document.getElementById('statPaymentChartCanvas');
          if (ctxPay) {
            if (paymentChart) paymentChart.destroy();
            paymentChart = new Chart(ctxPay, { type: 'doughnut', data: { labels: ['Espèces', 'Mobile Money', 'Carte Bancaire'], datasets: [{ data: [split.especes, split.mobile_money, split.carte], backgroundColor: ['#D45B34', '#E8C547', '#4D7C5F'], borderWidth: 2, borderColor: '#FFFFFF' }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' }, tooltip: { callbacks: { label: c => ` ${c.label} : ${DineManagerApp.formatFCFA(c.raw)}` } } }, cutout: '65%' } });
            $('#statPaymentDetails').html(`<div class="d-flex justify-content-between py-1 border-bottom"><span>Espèces</span><strong>${DineManagerApp.formatFCFA(split.especes)}</strong></div><div class="d-flex justify-content-between py-1 border-bottom"><span>Mobile Money</span><strong>${DineManagerApp.formatFCFA(split.mobile_money)}</strong></div><div class="d-flex justify-content-between py-1"><span>Carte bancaire</span><strong>${DineManagerApp.formatFCFA(split.carte)}</strong></div>`);
          }
          const dishes = stats.topDishes || [];
          $('#statDishesTableBody').html(dishes.length ? dishes.map((d, idx) => `<tr><td><div class="d-flex align-items-center gap-2"><span class="badge ${idx === 0 ? 'bg-warning text-dark' : 'bg-light text-muted border'}" style="width:24px">${idx + 1}</span><strong>${escapeHtml(d.name)}</strong></div></td><td><span class="badge bg-light text-muted border">${escapeHtml(d.category)}</span></td><td>${DineManagerApp.formatFCFA(d.price)}</td><td><strong>${d.qty}</strong></td><td><strong>${DineManagerApp.formatFCFA(d.revenue)}</strong></td><td>${stats.totalRevenue ? (d.revenue / stats.totalRevenue * 100).toFixed(1) : 0}%</td></tr>`).join('') : '<tr><td colspan="6" class="text-center text-muted">Aucune vente encaissée sur cette période.</td></tr>');
          paidReportOrders = stats.orders;
          return;
        }

        // Indicateurs clés
        $('#statRevenue').text(DineManagerApp.formatFCFA(stats.totalRevenue));
        $('#statOrdersCount').text(stats.totalOrders);
        $('#statAvgTicket').text(`Ticket moyen : ${DineManagerApp.formatFCFA(stats.avgTicket)}`);
        $('#statMargin').text(DineManagerApp.formatFCFA(Math.round(stats.totalRevenue * 0.642)));
        $('#statDiscounts').text(DineManagerApp.formatFCFA(Math.round(stats.totalRevenue * 0.04)));

        $('#statPeriodSubtext').text(`Données financières consolidées ${stats.labelSuffix}.`);

        // 1. Graphique des Ventes Chart.js
        const ctxSales = document.getElementById('statSalesChartCanvas');
        if (ctxSales) {
          if (salesChart) salesChart.destroy();

          let labels = [];
          let revenues = [];
          let orders = [];

          if (currentPeriod === 'today') {
            labels = ['11h', '12h', '13h', '14h', '15h', '18h', '19h', '20h', '21h', '22h'];
            revenues = [45000, 185000, 390000, 240000, 95000, 120000, 480000, 560000, 310000, 110000];
            orders = [3, 11, 24, 15, 6, 8, 28, 33, 19, 7];
          } else if (currentPeriod === '7d') {
            labels = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
            revenues = [1240000, 1420000, 1680000, 1850000, 2950000, 3840000, 3420000];
            orders = [72, 84, 96, 105, 165, 218, 195];
          } else {
            labels = ['Semaine 1', 'Semaine 2', 'Semaine 3', 'Semaine 4'];
            revenues = [11800000, 13400000, 15900000, 17200000];
            orders = [680, 770, 910, 980];
          }

          salesChart = new Chart(ctxSales, {
            type: 'bar',
            data: {
              labels: labels,
              datasets: [
                {
                  label: 'Chiffre d Affaires (FCFA)',
                  data: revenues,
                  backgroundColor: '#D45B34',
                  borderRadius: 6,
                  yAxisID: 'y'
                },
                {
                  label: 'Commandes',
                  data: orders,
                  type: 'line',
                  borderColor: '#4D7C5F',
                  backgroundColor: '#4D7C5F',
                  borderWidth: 2,
                  tension: 0.3,
                  pointRadius: 4,
                  yAxisID: 'y1'
                }
              ]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: { position: 'top', labels: { font: { family: 'Montserrat', size: 11 } } },
                tooltip: {
                  callbacks: {
                    label: (c) => c.datasetIndex === 0 ? 'CA : ' + DineManagerApp.formatFCFA(c.raw) : 'Commandes : ' + c.raw
                  }
                }
              },
              scales: {
                y: {
                  type: 'linear',
                  position: 'left',
                  grid: { color: 'rgba(0,0,0,0.05)' },
                  ticks: { callback: (val) => val >= 1000000 ? (val / 1000000) + 'M' : (val / 1000) + 'k' }
                },
                y1: {
                  type: 'linear',
                  position: 'right',
                  grid: { drawOnChartArea: false }
                }
              }
            }
          });
        }

        // 2. Graphique des modes de paiement
        const ctxPay = document.getElementById('statPaymentChartCanvas');
        if (ctxPay) {
          if (paymentChart) paymentChart.destroy();
          const split = stats.paymentSplit;

          paymentChart = new Chart(ctxPay, {
            type: 'doughnut',
            data: {
              labels: ['Espèces', 'Mobile Money', 'Carte Bancaire'],
              datasets: [{
                data: [split.especes, split.mobile_money, split.carte],
                backgroundColor: ['#D45B34', '#E8C547', '#4D7C5F'],
                borderWidth: 2,
                borderColor: '#FFFFFF'
              }]
            },
            options: {
              responsive: true,
              maintainAspectRatio: false,
              plugins: {
                legend: { position: 'bottom', labels: { font: { family: 'Montserrat', size: 11 } } },
                tooltip: { callbacks: { label: (c) => ` ${c.label} : ${DineManagerApp.formatFCFA(c.raw)}` } }
              },
              cutout: '65%'
            }
          });

          $('#statPaymentDetails').html(`
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span><i class="bi bi-circle-fill text-danger me-1"></i>Espèces (48%)</span>
              <strong>${DineManagerApp.formatFCFA(split.especes)}</strong>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom">
              <span><i class="bi bi-circle-fill text-warning me-1"></i>Mobile Money (38%)</span>
              <strong>${DineManagerApp.formatFCFA(split.mobile_money)}</strong>
            </div>
            <div class="d-flex justify-content-between py-1">
              <span><i class="bi bi-circle-fill text-success me-1"></i>Carte Bancaire (14%)</span>
              <strong>${DineManagerApp.formatFCFA(split.carte)}</strong>
            </div>
          `);
        }

        // 3. Table des plats
        const topDishes = [
          { name: 'Ndolé Royal Crevettes & Viande', cat: 'Plats Camerounais', price: 6500, qty: currentPeriod === 'today' ? 24 : 142, share: '24%' },
          { name: 'Poulet DG Maison Gastronomique', cat: 'Plats Camerounais', price: 7000, qty: currentPeriod === 'today' ? 19 : 118, share: '21%' },
          { name: 'Poisson Braisé de Kribi (Bar)', cat: 'Grillades', price: 6000, qty: currentPeriod === 'today' ? 17 : 98, share: '18%' },
          { name: 'Eru & Waterfufu Traditionnel', cat: 'Plats Camerounais', price: 5500, qty: currentPeriod === 'today' ? 15 : 86, share: '14%' },
          { name: 'Cocktail Bissap Fleur d Hibiscus', cat: 'Boissons', price: 2000, qty: currentPeriod === 'today' ? 38 : 240, share: '12%' },
          { name: 'Burger Gourmet DineManager', cat: 'Spécialités Chef', price: 5500, qty: currentPeriod === 'today' ? 11 : 68, share: '11%' }
        ];

        let tableHtml = topDishes.map((d, idx) => `
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="badge ${idx === 0 ? 'bg-warning text-dark' : 'bg-light text-muted border'}" style="width: 24px;">${idx + 1}</span>
                <strong>${d.name}</strong>
              </div>
            </td>
            <td><span class="badge bg-light text-muted border">${d.cat}</span></td>
            <td>${DineManagerApp.formatFCFA(d.price)}</td>
            <td><strong>${d.qty}</strong></td>
            <td><strong>${DineManagerApp.formatFCFA(d.qty * d.price)}</strong></td>
            <td><span class="badge bg-dm-olive-soft text-dm-olive">${d.share}</span></td>
          </tr>
        `).join('');
        $('#statDishesTableBody').html(tableHtml);
      }

      // Changement de période
      $('.dm-period-btn').on('click', function() {
        $('.dm-period-btn').removeClass('active');
        $(this).addClass('active');
        currentPeriod = $(this).data('period');
        dailyFiscalData = null;
        loadReportData().then(data => { dailyFiscalData = data.stats; renderReportData(); })
          .catch(error => DineManagerApp.showToast(error.message, 'danger'));
      });

      function downloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url; link.download = filename; link.style.display = 'none';
        document.body.appendChild(link); link.click(); link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1500);
      }
      function reportFilename(prefix, extension) {
        return `${prefix}_DineManager_${new Date().toISOString().slice(0, 10)}.${extension}`;
      }
      $('#btnExportDailyPdf').on('click', async function() {
        try {
          const response = await fetch(`api/reports.php?period=${encodeURIComponent(currentPeriod)}&format=pdf`, { credentials: 'same-origin', cache: 'no-store' });
          if (!response.ok) { const data = await response.json().catch(() => ({})); throw new Error(data.message || 'La génération du PDF a échoué.'); }
          downloadBlob(await response.blob(), reportFilename('Rapport_Fiscal', 'pdf'));
          DineManagerApp.showToast('Rapport PDF téléchargé.', 'success');
        } catch (error) { DineManagerApp.showToast(error.message, 'danger'); }
      });

      $('#btnExportSalesWord').on('click', async function() {
        try {
          const response = await fetch(`api/reports.php?period=${encodeURIComponent(currentPeriod)}&format=word`, { credentials: 'same-origin', cache: 'no-store' });
          if (!response.ok) { const data = await response.json().catch(() => ({})); throw new Error(data.message || 'La création du rapport a échoué.'); }
          downloadBlob(await response.blob(), reportFilename('Rapport_Ventes', 'rtf'));
          DineManagerApp.showToast('Rapport Word téléchargé.', 'success');
        } catch (error) { DineManagerApp.showToast(error.message, 'danger'); }
      });

      $('#btnExportMenuWord').on('click', async function() {
        try {
          const response = await fetch('api/reports.php?format=menu-csv', { credentials: 'same-origin', cache: 'no-store' });
          if (!response.ok) { const data = await response.json().catch(() => ({})); throw new Error(data.message || 'La création du menu a échoué.'); }
          downloadBlob(await response.blob(), reportFilename('Menu_Du_Jour', 'csv'));
          DineManagerApp.showToast('Menu CSV téléchargé et prêt à ouvrir dans Excel.', 'success');
        } catch (error) { DineManagerApp.showToast(error.message, 'danger'); }
      });

      $('#btnSendReportEmail').on('click', async function() {
        const button = this;
        button.disabled = true;
        try {
          const response = await fetch('api/reports.php?format=email', { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content } });
          const data = await response.json();
          if (!response.ok || !data.success) throw new Error(data.message || 'Impossible d’envoyer le rapport.');
          DineManagerApp.showToast(data.message, 'success');
        } catch (error) { DineManagerApp.showToast(error.message, 'danger'); }
        finally { button.disabled = false; }
      });

      // Initialisation
      loadReportData().then(data => { dailyFiscalData = data.stats; paidReportOrders = data.stats.orders; renderReportData(); }).catch(error => {
        console.error('Chargement des rapports MySQL :', error);
        DineManagerApp.showToast(error.message || 'Les rapports depuis MySQL sont indisponibles.', 'error');
      });
    });
  </script>
</body>
</html>

