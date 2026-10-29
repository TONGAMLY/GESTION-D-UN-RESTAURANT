<?php
// Authentification et rôle gérant vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rapports & Statistiques — DineManager</title>
  <meta name="description" content="Rapports financiers, chiffre d'affaires, statistiques de vente et exports officiels DineManager.">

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

  <!-- Navigation Haute Gérant -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Tableau de Bord">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <a href="gerant" class="dm-brand-wrapper">
          <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
          <div>
            <h1 class="dm-brand-title">DineManager</h1>
            <p class="dm-brand-subtitle">Supervision & Direction</p>
          </div>
        </a>
      </div>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant" class="dm-nav-link">
          <i class="bi bi-speedometer2"></i>Tableau de bord
        </a>
        <a href="Salle" class="dm-nav-link">
          <i class="bi bi-grid-3x3-gap"></i>Salle
        </a>
        <a href="gestion-plats" class="dm-nav-link">
          <i class="bi bi-egg-fried"></i>Menu & Plats
        </a>
        <a href="gestion-users" class="dm-nav-link">
          <i class="bi bi-people"></i>Équipe
        </a>
        <a href="gestion-tables" class="dm-nav-link">
          <i class="bi bi-border-style"></i>Tables
        </a>
        <a href="statistiques" class="dm-nav-link active">
          <i class="bi bi-graph-up-arrow text-dm-primary"></i>Rapports
        </a>
        <a href="historique" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil Gérant & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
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
    
    <!-- EN-TÊTE : RAPPORTS FISCAUX & EXPORTATIONS OFFICIELLES -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-6">
        <h2 class="h4 mb-0 fw-bold">
          <i class="bi bi-file-earmark-check-fill text-dm-primary me-2"></i>Rapports Fiscaux & Exportations Officielles
        </h2>
        
      </div>

      <div class="col-12 col-md-6 text-md-end">
        <div class="dm-period-toggle">
          <button type="button" class="dm-period-btn active" data-period="today">Aujourd'hui</button>
          <button type="button" class="dm-period-btn" data-period="7d">Semaine (7 jours)</button>
          <button type="button" class="dm-period-btn" data-period="30d">Mois (30 jours)</button>
        </div>
      </div>
    </div>

    <!-- CARTE UNIQUE OFFICIELLE : RAPPORTS FISCAUX & EXPORTS -->
    <div class="dm-card p-4 mb-4" style="background: var(--dm-bg-surface); border: 1.5px solid var(--dm-border-color); box-shadow: 0 8px 30px rgba(43, 18, 16, 0.05);">
      
      <!-- Synthèse Fiscale Consolidée -->
      <div class="row g-3 p-3 mb-4 rounded-3 border" style="background: var(--dm-bg-surface-warm);">
        <div class="col-12 col-sm-6 col-lg-3">
          <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.05em;">Chiffre d'Affaires Brut</div>
          <div class="fs-4 fw-bold text-dm-dark mt-1" id="statRevenue">-- FCFA</div>
          
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
          <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.05em;">Transactions Certifiées</div>
          <div class="fs-4 fw-bold mt-1" id="statOrdersCount">--</div>
          <span class="small text-muted" id="statPeriodSubtext">Période active</span>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
          <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.05em;">TVA (19.25%)</div>
          <div class="fs-4 fw-bold text-dm-primary mt-1" id="statTaxAmount">-- FCFA</div>
          <span class="badge bg-dm-primary-soft text-dm-primary small mt-1">Conforme DGI</span>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
          <div class="text-muted small text-uppercase fw-semibold" style="font-size: 0.72rem; letter-spacing: 0.05em;">Statut Fiscal & Signature</div>
          <div class="fw-bold text-success mt-1" style="font-size: 1.05rem;">
            <i class="bi bi-shield-fill-check me-1"></i>Certifié & Signé
          </div>
          <span class="small text-muted">Direction Générale DineManager</span>
        </div>
      </div>

      <!-- Actions d'Exportations officielles -->
      <div class="row g-3">
        
        <!-- Export PDF -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded-3 border bg-white h-100 d-flex flex-column justify-content-between shadow-sm">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-danger">
                <i class="bi bi-file-earmark-pdf fs-3"></i>
                <strong style="font-size: 0.95rem;">Rapport Journalier PDF</strong>
              </div>
              
            </div>
            <button type="button" class="dm-btn dm-btn-primary w-100 dm-btn-sm" id="btnExportDailyPdf">
              <i class="bi bi-download me-1"></i>Télécharger PDF
            </button>
          </div>
        </div>

        <!-- Export Word Rapport de Ventes -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded-3 border bg-white h-100 d-flex flex-column justify-content-between shadow-sm">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-primary">
                <i class="bi bi-file-earmark-word fs-3"></i>
                <strong style="font-size: 0.95rem;">Rapport Ventes Word</strong>
              </div>
              <p class="text-muted small mb-3">
                Document Word reprenant l'historique complet des encaissements.
              </p>
            </div>
            <button type="button" class="dm-btn dm-btn-secondary w-100 dm-btn-sm" id="btnExportSalesWord">
              <i class="bi bi-file-earmark-word me-1"></i>Télécharger (.docx)
            </button>
          </div>
        </div>

        <!-- Export Word Menu du Jour -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded-3 border bg-white h-100 d-flex flex-column justify-content-between shadow-sm">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-success">
                <i class="bi bi-file-earmark-text fs-3"></i>
                <strong style="font-size: 0.95rem;">Menu du Jour Word</strong>
              </div>
              <p class="text-muted small mb-3">
                Document Word  prêt pour l'impression  de la carte de table du restaurant.
              </p>
            </div>
            <button type="button" class="dm-btn dm-btn-secondary w-100 dm-btn-sm" id="btnExportMenuWord">
              <i class="bi bi-printer me-1"></i>Exporter Menu (.docx)
            </button>
          </div>
        </div>

        <!-- Envoi E-mail PHPMailer -->
        <div class="col-12 col-md-6 col-lg-3">
          <div class="p-3 rounded-3 border bg-white h-100 d-flex flex-column justify-content-between shadow-sm">
            <div>
              <div class="d-flex align-items-center gap-2 mb-2 text-dark">
                <i class="bi bi-send-check fs-3 text-dm-primary"></i>
                <strong style="font-size: 0.95rem;">Envoi E-mail Direction</strong>
              </div>
              
            </div>
            <button type="button" class="dm-btn dm-btn-olive w-100 dm-btn-sm" id="btnSendReportEmail">
              <i class="bi bi-envelope-paper me-1"></i>Envoyer par E-mail
            </button>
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
      let salesChart = null;
      let paymentChart = null;

      async function renderReportData() {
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

        // Synthèse fiscale consolidée
        $('#statRevenue').text(DineManagerApp.formatFCFA(stats.totalRevenue || 0));
        $('#statOrdersCount').text(`${stats.totalOrders || 0} commandes réglées`);
        const taxRate = 0.1925;
        const taxAmount = Math.round((stats.totalRevenue || 0) * taxRate);
        $('#statTaxAmount').text(DineManagerApp.formatFCFA(taxAmount));
        $('#statPeriodSubtext').text(`Période : ${stats.labelSuffix || ''}`);
      }

      // Changement de période
      $('.dm-period-btn').on('click', function() {
        $('.dm-period-btn').removeClass('active');
        $(this).addClass('active');
        currentPeriod = $(this).data('period');
        renderReportData();
      });

      // Actions d'Exportations officielles (Conformes au Cahier des charges PDF)
      $('#btnExportDailyPdf').on('click', function() {
        DineManagerApp.showToast('Génération du Rapport Journalier en PDF...', 'info');
        window.open('api/export.php?export=daily_pdf&period=' + encodeURIComponent(currentPeriod), '_blank');
      });

      $('#btnExportSalesWord').on('click', function() {
        DineManagerApp.showToast('Génération du Rapport de Ventes Word (.doc)...', 'info');
        window.location.href = 'api/export.php?export=sales_word';
      });

      $('#btnExportMenuWord').on('click', function() {
        DineManagerApp.showToast('Génération du Menu du Jour Word (.doc)...', 'info');
        window.location.href = 'api/export.php?export=menu_word';
      });

      $('#btnSendReportEmail').on('click', function() {
        const $btn = $(this);
        const origText = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Envoi en cours...').prop('disabled', true);
        
        $.ajax({
          url: 'api/export.php?action=send_daily_report_email',
          method: 'POST',
          dataType: 'json',
          success: function(resp) {
            $btn.html(origText).prop('disabled', false);
            DineManagerApp.showToast(resp.message || 'Rapport transmis par e-mail avec succès !', 'success');
          },
          error: function(xhr) {
            $btn.html(origText).prop('disabled', false);
            let err = 'Erreur lors de l\'envoi du rapport.';
            if (xhr.responseJSON && xhr.responseJSON.error) err = xhr.responseJSON.error;
            DineManagerApp.showToast(err, 'error');
          }
        });
      });

      // Initialisation
      renderReportData();
    });
  </script>
</body>
</html>


