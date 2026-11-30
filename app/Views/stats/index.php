<?php
// Authentification et rôle gérant vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pilotage & Statistiques de Direction — DineManager</title>
  <meta name="description" content="Tableau de bord de pilotage, KPIs financiers, analyse des ventes et exports CSV/PDF DineManager.">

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
            <p class="dm-brand-subtitle">Pilotage & Direction (Phase 7)</p>
          </div>
        </a>
      </div>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant" class="dm-nav-link">
          <i class="bi bi-speedometer2"></i>Tableau de bord
        </a>
        <a href="gestion-plats" class="dm-nav-link">
          <i class="bi bi-egg-fried"></i>Menu & Plats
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
        <a href="statistiques" class="dm-nav-link active">
          <i class="bi bi-graph-up-arrow text-dm-primary"></i>Pilotage & Rapports
        </a>
        <a href="historique" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil Gérant & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
        <div class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border text-decoration-none text-dark shadow-sm">
          <span class="fs-5"><?= htmlspecialchars($authUser['avatar'] ?? '👨‍💼') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars(trim(($authUser['prenom'] ?? '') . ' ' . ($authUser['nom'] ?? 'Gérant'))) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Directeur Général</div>
          </div>
        </div>
        <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal -->
  <main class="container-fluid py-3 px-3 px-md-4">
    
    <!-- EN-TÊTE & SÉLECTEUR DE PÉRIODE (Option 1.A) -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-xl-5">
        <h2 class="h4 mb-1 fw-bold">
          <i class="bi bi-graph-up-arrow text-dm-primary me-2"></i>Pilotage Financier & Opérationnel
        </h2>
        <p class="text-muted small m-0" id="txtActivePeriodLabel">Période : Aujourd'hui</p>
      </div>

      <div class="col-12 col-xl-7 d-flex flex-wrap align-items-center justify-content-xl-end gap-2">
        <!-- Boutons de période rapide -->
        <div class="dm-period-toggle">
          <button type="button" class="dm-period-btn active" data-period="today">Jour</button>
          <button type="button" class="dm-period-btn" data-period="7d">Semaine</button>
          <button type="button" class="dm-period-btn" data-period="30d">Mois</button>
          <button type="button" class="dm-period-btn" data-period="year">Année</button>
        </div>

        <!-- Période personnalisée -->
        <div class="d-flex align-items-center gap-1 bg-white p-1 rounded-3 border shadow-sm">
          <input type="date" id="inputDateFrom" class="form-control form-control-sm border-0" title="Date début" style="max-width: 130px;">
          <span class="text-muted small">&rarr;</span>
          <input type="date" id="inputDateTo" class="form-control form-control-sm border-0" title="Date fin" style="max-width: 130px;">
          <button type="button" class="btn btn-sm btn-dark rounded-pill px-2" id="btnApplyCustomDates" title="Filtrer">
            <i class="bi bi-funnel-fill"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- 1. GRILLE DES KPIS PRINCIPAUX (Option 2.A) -->
    <div class="row g-3 mb-4">
      <!-- CA Net -->
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
          <span class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;">CA Net Encaissé</span>
          <h3 class="fw-bold text-success my-1" id="kpiCaNet">-- F</h3>
          <small class="text-muted" style="font-size:0.75rem;">Après remises</small>
        </div>
      </div>
      <!-- CA Brut -->
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
          <span class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;">CA Brut (Carte)</span>
          <h3 class="fw-bold text-dark my-1" id="kpiCaBrut">-- F</h3>
          <small class="text-muted" style="font-size:0.75rem;">Prix catalogue</small>
        </div>
      </div>
      <!-- Total Remises -->
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
          <span class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;">Total Remises</span>
          <h3 class="fw-bold text-danger my-1" id="kpiRemises">-- F</h3>
          <small class="text-danger" id="kpiTauxRemise" style="font-size:0.75rem;">0 % du brut</small>
        </div>
      </div>
      <!-- Panier Moyen -->
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
          <span class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;">Panier Moyen (Ticket)</span>
          <h3 class="fw-bold text-primary my-1" id="kpiTicket">-- F</h3>
          <small class="text-muted" style="font-size:0.75rem;">Par commande</small>
        </div>
      </div>
      <!-- Commandes & Couverts -->
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
          <span class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;">Commandes & Couverts</span>
          <h3 class="fw-bold text-dark my-1" id="kpiOrders">--</h3>
          <small class="text-muted" id="kpiCouverts" style="font-size:0.75rem;">-- couverts servis</small>
        </div>
      </div>
      <!-- Taux d'occupation -->
      <div class="col-6 col-md-4 col-xl-2">
        <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
          <span class="text-muted small text-uppercase fw-semibold" style="font-size:0.7rem;">Taux Occupation Salle</span>
          <h3 class="fw-bold text-warning my-1" id="kpiOccupancy">-- %</h3>
          <small class="text-muted" id="kpiTablesCount" style="font-size:0.75rem;">-- / -- tables</small>
        </div>
      </div>
    </div>

    <!-- 2. EXPORTS & RAPPORTS OFFICIELS (Option 3.A) -->
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4 bg-white">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h5 class="fw-bold mb-1"><i class="bi bi-box-arrow-up-right text-success me-2"></i>Exportations & Rapports Certifiés</h5>
          <p class="text-muted small mb-0">Téléchargez les données pour votre comptabilité (Excel/CSV) ou imprimez le rapport de gestion (PDF).</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <!-- Export CSV -->
          <button type="button" class="btn btn-outline-success rounded-pill px-3 py-2 fw-semibold" id="btnExportCsv">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter CSV (Excel)
          </button>
          <!-- Export PDF -->
          <button type="button" class="btn btn-danger rounded-pill px-3 py-2 fw-semibold" id="btnExportPdf">
            <i class="bi bi-file-earmark-pdf me-1"></i>Rapport PDF Officiel
          </button>
          <!-- Export Word -->
          <button type="button" class="btn btn-outline-primary rounded-pill px-3 py-2 fw-semibold" id="btnExportSalesWord">
            <i class="bi bi-file-earmark-word me-1"></i>Word
          </button>
          <!-- Envoi Email -->
          <button type="button" class="btn btn-dark rounded-pill px-3 py-2 fw-semibold" id="btnSendReportEmail">
            <i class="bi bi-envelope me-1"></i>Envoyer par E-mail
          </button>
        </div>
      </div>
    </div>

    <!-- 3. ANALYSE DE LA CARTE : TOP 10, FLOP & CATÉGORIES (Option 4.A) -->
    <div class="row g-4 mb-4">
      
      <!-- Top 10 des Ventes -->
      <div class="col-12 col-xl-6">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-white overflow-hidden">
          <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold m-0"><i class="bi bi-trophy-fill text-warning me-2"></i>Top 10 des Plats les plus Vendus</h6>
            <span class="badge bg-success-subtle text-success">Meilleures ventes</span>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th width="40">#</th>
                  <th>Plat</th>
                  <th>Catégorie</th>
                  <th class="text-center">Qté</th>
                  <th class="text-end">CA Réalisé</th>
                </tr>
              </thead>
              <tbody id="topDishesBody">
                <tr><td colspan="5" class="text-center py-4 text-muted">Chargement...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Plats Flop & Modes de Règlement -->
      <div class="col-12 col-xl-6 d-flex flex-column gap-4">
        
        <!-- Flop des Plats (Moins vendus) -->
        <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
          <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <h6 class="fw-bold m-0"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Plats à Faible Rotation (Flop 5)</h6>
            <span class="badge bg-danger-subtle text-danger">À optimiser</span>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Plat</th>
                  <th>Catégorie</th>
                  <th class="text-center">Qté</th>
                  <th class="text-end">CA</th>
                </tr>
              </thead>
              <tbody id="flopDishesBody">
                <tr><td colspan="4" class="text-center py-3 text-muted">Chargement...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Ventilation par mode de règlement -->
        <div class="card border-0 shadow-sm rounded-4 bg-white p-3">
          <h6 class="fw-bold mb-3"><i class="bi bi-credit-card-2-front text-primary me-2"></i>Répartition des Règlements</h6>
          <div class="row g-2 text-center" id="paymentSplitRow">
            <div class="col-4">
              <div class="p-2 border rounded-3 bg-light">
                <small class="text-muted d-block">Espèces</small>
                <strong class="text-dark" id="splitCash">0 F</strong>
                <small class="d-block text-secondary" id="pctCash">0 %</small>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 border rounded-3 bg-light">
                <small class="text-muted d-block">Mobile Money</small>
                <strong class="text-success" id="splitMomo">0 F</strong>
                <small class="d-block text-secondary" id="pctMomo">0 %</small>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 border rounded-3 bg-light">
                <small class="text-muted d-block">Carte Bancaire</small>
                <strong class="text-primary" id="splitCard">0 F</strong>
                <small class="d-block text-secondary" id="pctCard">0 %</small>
              </div>
            </div>
          </div>
        </div>

      </div>

    </div>

    <!-- 4. VENTES PAR TRANCHE HORAIRE & AFFLUENCE (Option 4.A) -->
    <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
      <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-secondary me-2"></i>Affluence & Ventes par Tranche Horaire (08h &rarr; 23h)</h6>
      <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle text-center mb-0">
          <thead class="table-light" id="hourlyThead">
            <!-- Rempli en JS -->
          </thead>
          <tbody id="hourlyTbody">
            <!-- Rempli en JS -->
          </tbody>
        </table>
      </div>
    </div>

    <!-- 5. INDICATEURS DE SERVICE, AUDIT DES REMISES & RÉCONCILIATION CAISSE (Section 7.9 & 11.3) -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
          <h6 class="fw-bold mb-3"><i class="bi bi-speedometer2 text-primary me-2"></i>Qualité de Service &amp; Satisfaction</h6>
          <div class="d-flex justify-content-between py-2 border-bottom"><span>Temps moyen préparation</span><strong id="srvPrepAvg">-- min</strong></div>
          <div class="d-flex justify-content-between py-2 border-bottom"><span>Temps moyen service</span><strong id="srvServeAvg">-- min</strong></div>
          <div class="d-flex justify-content-between py-2 border-bottom"><span>Rotation moyenne table</span><strong id="srvTurnoverAvg">-- min</strong></div>
          <div class="d-flex justify-content-between py-2"><span>Note satisfaction clients</span><strong class="text-warning" id="srvSatAvg">-- / 5</strong></div>
        </div>
      </div>

      <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
          <h6 class="fw-bold mb-3"><i class="bi bi-percent text-danger me-2"></i>Audit des Remises (Manque à gagner)</h6>
          <div class="d-flex justify-content-between py-2 border-bottom"><span>Promotions automatiques</span><strong id="auditRemAuto">0 FCFA</strong></div>
          <div class="d-flex justify-content-between py-2 border-bottom"><span>Codes promotionnels</span><strong id="auditRemCode">0 FCFA</strong></div>
          <div class="d-flex justify-content-between py-2 mb-3"><span>Remises exceptionnelles</span><strong class="text-danger" id="auditRemExc">0 FCFA</strong></div>
          <div class="small text-muted fw-bold mb-1">Dernières remises exceptionnelles :</div>
          <div id="auditExcList" class="small" style="max-height:130px; overflow-y:auto;"></div>
        </div>
      </div>

      <div class="col-12 col-xl-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
          <h6 class="fw-bold mb-3"><i class="bi bi-cash-stack text-success me-2"></i>Réconciliation Caisse &amp; Remboursements</h6>
          <div id="reconciliationList" class="small mb-3" style="max-height:130px; overflow-y:auto;"></div>
          <div class="small text-muted fw-bold mb-1">Remboursements &amp; Annulations :</div>
          <div id="refundsAuditList" class="small" style="max-height:110px; overflow-y:auto;"></div>
        </div>
      </div>
    </div>

  </main>

  <?php include dirname(__DIR__) . '/partials/bottom-nav.php'; ?>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let currentPeriod = 'today';
      let customFrom = '';
      let customTo = '';

      function getQueryString() {
        let q = `period=${encodeURIComponent(currentPeriod)}`;
        if (customFrom) q += `&from=${encodeURIComponent(customFrom)}`;
        if (customTo)   q += `&to=${encodeURIComponent(customTo)}`;
        return q;
      }

      async function chargerDonneesPilotage() {
        try {
          const res = await fetch(`api/stats?${getQueryString()}`);
          const json = await res.json();
          if (!json.success && !json.data) return;

          const d = json.data || json;

          // En-tête période
          $('#txtActivePeriodLabel').text(`Période active : ${d.labelSuffix || currentPeriod}`);

          // 1. KPIs principaux
          $('#kpiCaNet').text(DineManagerApp.formatFCFA(d.totalRevenue || 0));
          $('#kpiCaBrut').text(DineManagerApp.formatFCFA(d.ca_brut || d.totalRevenue || 0));
          $('#kpiRemises').text('-' + DineManagerApp.formatFCFA(d.total_remises || 0));
          $('#kpiTauxRemise').text(`${d.taux_remise || 0} % du brut`);
          $('#kpiTicket').text(DineManagerApp.formatFCFA(d.avgTicket || 0));
          $('#kpiOrders').text(`${d.totalOrders || 0} payées`);
          $('#kpiCouverts').text(`${d.total_couverts || d.totalOrders || 0} couverts`);
          $('#kpiOccupancy').text(`${d.occupancyRate || 0} %`);
          $('#kpiTablesCount').text(`${d.occupiedTables || 0} / ${d.totalTables || 0} tables`);

          // 2. Ventilation règlements
          const split = d.paymentSplit || {};
          const pDetails = d.paymentDetails || {};
          $('#splitCash').text(DineManagerApp.formatFCFA(split.especes || 0));
          $('#pctCash').text(`${pDetails.especes ? pDetails.especes.pourcent : 0} %`);
          $('#splitMomo').text(DineManagerApp.formatFCFA(split.mobile_money || 0));
          $('#pctMomo').text(`${pDetails.mobile_money ? pDetails.mobile_money.pourcent : 0} %`);
          $('#splitCard').text(DineManagerApp.formatFCFA(split.carte || 0));
          $('#pctCard').text(`${pDetails.carte ? pDetails.carte.pourcent : 0} %`);

          // 3. Top 10 Plats
          const topBody = $('#topDishesBody');
          topBody.empty();
          const topList = d.topDishes || [];
          if (topList.length === 0) {
            topBody.append('<tr><td colspan="5" class="text-center py-4 text-muted">Aucune vente enregistrée sur cette période.</td></tr>');
          } else {
            topList.forEach((p, idx) => {
              topBody.append(`
                <tr>
                  <td class="fw-bold">${idx + 1}</td>
                  <td><strong>${p.nom}</strong></td>
                  <td><span class="badge bg-secondary-subtle text-secondary">${p.categorie || 'Plat'}</span></td>
                  <td class="text-center fw-bold">${p.total_qty}</td>
                  <td class="text-end fw-bold text-success">${DineManagerApp.formatFCFA(p.total_ca)}</td>
                </tr>
              `);
            });
          }

          // 4. Flop Plats
          const flopBody = $('#flopDishesBody');
          flopBody.empty();
          const flopList = (d.flopDishes || []).slice(0, 5);
          if (flopList.length === 0) {
            flopBody.append('<tr><td colspan="4" class="text-center py-3 text-muted">Aucun plat à rotation critique.</td></tr>');
          } else {
            flopList.forEach(p => {
              flopBody.append(`
                <tr>
                  <td><strong>${p.nom}</strong></td>
                  <td><span class="badge bg-secondary-subtle text-secondary">${p.categorie || 'Plat'}</span></td>
                  <td class="text-center text-danger fw-bold">${p.quantite_vendue || 0}</td>
                  <td class="text-end text-muted">${DineManagerApp.formatFCFA(p.ca_genere || 0)}</td>
                </tr>
              `);
            });
          }

          // 5. Affluence horaire
          const timeline = d.timeline || { labels: [], revenues: [], orders: [] };
          const thead = $('#hourlyThead');
          const tbody = $('#hourlyTbody');
          thead.empty();
          tbody.empty();

          let rowTh = '<tr><th>Heure</th>';
          let rowCmd = '<tr><th>Commandes</th>';
          let rowCa = '<tr><th>CA (FCFA)</th>';

          (timeline.labels || []).forEach((h, i) => {
            rowTh += `<th>${h}</th>`;
            rowCmd += `<td><strong>${timeline.orders[i] || 0}</strong></td>`;
            rowCa += `<td class="text-success small">${Math.round(timeline.revenues[i] || 0)}</td>`;
          });

          rowTh += '</tr>';
          rowCmd += '</tr>';
          rowCa += '</tr>';

          thead.html(rowTh);
          tbody.html(rowCmd + rowCa);

          // 6. Qualité de service, Audit remises & Réconciliation
          const ind = d.indicateurs_service || {};
          $('#srvPrepAvg').text((ind.temps_moyen_prep_min || 0) + ' min');
          $('#srvServeAvg').text((ind.temps_moyen_service_min || 0) + ' min');
          $('#srvTurnoverAvg').text((ind.rotation_moyenne_min || 0) + ' min');
          $('#srvSatAvg').text((ind.note_satisfaction || 0) + ' / 5 (' + (ind.nb_avis || 0) + ' avis)');

          const auditR = d.audit_remises || {};
          const niv = auditR.niveaux || {};
          $('#auditRemAuto').text(DineManagerApp.formatFCFA(niv.total_auto || 0));
          $('#auditRemCode').text(DineManagerApp.formatFCFA(niv.total_code || 0));
          $('#auditRemExc').text(DineManagerApp.formatFCFA(niv.total_exceptionnelle || 0));

          const excList = auditR.detail_exc || [];
          $('#auditExcList').html(excList.length ? excList.map(x => `<div class="py-1 border-bottom"><strong>${x.numero_commande}</strong> (-${DineManagerApp.formatFCFA(x.montant_applique)}) par ${x.gerant_nom} — <em>${x.motif}</em></div>`).join('') : '<span class="text-muted">Aucune remise exceptionnelle.</span>');

          const recList = d.reconciliation || [];
          $('#reconciliationList').html(recList.length ? recList.map(r => `<div class="d-flex justify-content-between py-1 border-bottom"><span>${r.operateur} (${r.methode}, ${r.nb}x)</span><strong>${DineManagerApp.formatFCFA(r.total)}</strong></div>`).join('') : '<span class="text-muted">Aucune transaction sur la période.</span>');

          const refList = d.remboursements || [];
          $('#refundsAuditList').html(refList.length ? refList.map(rf => `<div class="py-1 border-bottom text-danger"><strong>${rf.numero_commande}</strong> (${rf.statut_paiement}) : ${rf.motif_annulation || 'Sans motif'}</div>`).join('') : '<span class="text-muted">Aucun remboursement ni annulation.</span>');

        } catch (e) {
          console.error("Erreur chargement statistiques :", e);
        }
      }

      // Changement de période rapide
      $('.dm-period-btn').on('click', function() {
        $('.dm-period-btn').removeClass('active');
        $(this).addClass('active');
        currentPeriod = $(this).data('period');
        customFrom = '';
        customTo = '';
        $('#inputDateFrom').val('');
        $('#inputDateTo').val('');
        chargerDonneesPilotage();
      });

      // Application des dates personnalisées
      $('#btnApplyCustomDates').on('click', function() {
        const from = $('#inputDateFrom').val();
        const to = $('#inputDateTo').val();
        if (!from && !to) {
          alert("Veuillez choisir au moins une date.");
          return;
        }
        currentPeriod = 'custom';
        customFrom = from;
        customTo = to;
        $('.dm-period-btn').removeClass('active');
        chargerDonneesPilotage();
      });

      // Actions d'Exportations officielles (Question 3 = Option A)
      $('#btnExportCsv').on('click', function() {
        DineManagerApp.showToast('Génération du fichier CSV Excel...', 'info');
        window.location.href = `api/export?export=sales_csv&${getQueryString()}`;
      });

      $('#btnExportPdf').on('click', function() {
        DineManagerApp.showToast('Génération du Rapport PDF Officiel...', 'info');
        window.open(`api/export?export=daily_pdf&${getQueryString()}`, '_blank');
      });

      $('#btnExportSalesWord').on('click', function() {
        DineManagerApp.showToast('Génération du Rapport Word...', 'info');
        window.location.href = `api/export?export=sales_word&${getQueryString()}`;
      });

      $('#btnSendReportEmail').on('click', function() {
        const $btn = $(this);
        const origText = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Envoi...').prop('disabled', true);

        $.ajax({
          url: `api/export?action=send_daily_report_email&${getQueryString()}`,
          method: 'POST',
          dataType: 'json',
          success: function(resp) {
            $btn.html(origText).prop('disabled', false);
            DineManagerApp.showToast(resp.message || 'Rapport transmis par e-mail avec succès !', 'success');
          },
          error: function(xhr) {
            $btn.html(origText).prop('disabled', false);
            DineManagerApp.showToast('Erreur lors de l\'envoi du rapport.', 'error');
          }
        });
      });

      // Chargement initial
      chargerDonneesPilotage();
    });
  </script>
</body>
</html>
