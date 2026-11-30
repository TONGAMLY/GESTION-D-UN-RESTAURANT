<?php
// Authentification et rôle vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Historique des Commandes — DineManager</title>
  <meta name="description" content="Historique et journal d'audit des commandes, encaissements et transactions DineManager.">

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

  <!-- Navigation Haute Adaptative selon le Profil (Gérant ou Caissière) -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="#" id="histBrandLink" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle" id="histSubtitle">Journal des Ventes & Audit</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Dynamiques -->
      <nav class="d-none d-lg-flex align-items-center gap-1" id="histDesktopNav">
        <!-- Rempli en JS selon le rôle actif -->
      </nav>

      <!-- Profil & Action -->
      <div class="d-flex align-items-center gap-2">
        <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <button class="dm-btn dm-btn-primary dm-btn-sm" id="btnExportCsv">
          <i class="bi bi-filetype-csv me-1"></i>Exporter CSV
        </button>
        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset" style="background: var(--dm-bg-muted);" title="Mon Profil">
          <span class="fs-5">👨‍💼</span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;"><?= htmlspecialchars(ucfirst($authUser['role'])) ?></div>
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
    
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-6">
        <h2 class="h4 mb-0 fw-bold">Historique & Journal des Commandes</h2>
        <p class="text-muted small mb-0 mt-1">
          Registre consultatif inaltérable des commandes traitées, paiements et remises.
        </p>
      </div>
      <div class="col-12 col-md-6 text-md-end">
        <span class="badge bg-white border text-muted py-2 px-3 fw-bold" id="historyCountSummary">
          -- commandes enregistrées
        </span>
      </div>
    </div>

    <!-- Panneau d'Archivage Quotidien Physique sur Disque Local -->
    <div class="dm-card p-3 mb-4" style="border: 2px solid #8D6E63; background: linear-gradient(135deg, #FFFFFF 0%, #FDFBF7 100%);">
      <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <div class="d-flex align-items-center gap-2">
            <span class="fs-5">🗄️</span>
            <h3 class="h6 mb-0 fw-bold text-dm-dark">Archivage Quotidien sur Disque Local</h3>
            <span class="badge bg-success-subtle text-success border border-success py-0 px-2" style="font-size: 0.70rem;">Disque Machine</span>
          </div>
          <p class="small text-muted mb-0 mt-1">
            Archiver les historiques par jour et les enregistrer physiquement dans <code>c:\xamp\htdocs\RESTAURANT\archives\</code> (JSON, CSV, HTML imprimable).
          </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="d-flex align-items-center gap-2">
            <label for="archiveDateInput" class="small fw-bold text-muted mb-0">Journée :</label>
            <input type="date" id="archiveDateInput" class="form-control form-control-sm dm-input" style="width: 145px; height: 36px; font-weight: 700;" value="<?= date('Y-m-d') ?>">
          </div>
          <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnRunDailyArchive">
            <i class="bi bi-hdd-fill me-1"></i>Archiver cette journée
          </button>
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnToggleArchivesList">
            <i class="bi bi-folder2-open me-1"></i>Archives machine (<span id="localArchiveBadge">...</span>)
          </button>
        </div>
      </div>

      <!-- Résultat de l'archivage immédiat -->
      <div id="archiveResultAlert" class="mt-3 p-3 rounded border" style="display: none; background: #F1F8E9; border-color: #C8E6C9 !important;">
        <!-- Injecté dynamiquement en JS -->
      </div>

      <!-- Liste déroulante des archives enregistrées sur la machine -->
      <div id="localArchivesListPanel" class="mt-3 pt-3 border-top" style="display: none;">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <strong class="small text-muted text-uppercase" style="letter-spacing: 0.5px;">
            <i class="bi bi-folder-check text-success me-1"></i>Fichiers enregistrés dans le dossier archives :
          </strong>
          <span class="small text-muted font-monospace" id="localArchivesDirNote"></span>
        </div>
        <div class="table-responsive bg-white rounded border">
          <table class="table table-sm table-hover mb-0" style="font-size: 0.85rem;">
            <thead class="table-light">
              <tr>
                <th>Date d'activité</th>
                <th>Dernière sauvegarde</th>
                <th>Formats physiques générés</th>
                <th style="text-align: right;">Téléchargement direct</th>
              </tr>
            </thead>
            <tbody id="localArchivesTableBody">
              <!-- Rempli en JS -->
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Barre de Filtres Multi-critères -->
    <div class="dm-card p-3 mb-4">
      <div class="row g-2 align-items-center">
        
        <!-- Recherche globale -->
        <div class="col-12 col-md-3">
          <div class="dm-input-group">
            <input type="text" id="histSearchInput" class="dm-input dm-input-sm" placeholder="Rechercher (n°, plat, serveur...)">
            <span class="dm-input-icon text-muted pe-2"><i class="bi bi-search"></i></span>
          </div>
        </div>

        <!-- Filtre Statut -->
        <div class="col-6 col-sm-4 col-md-2">
          <select id="histStatusSelect" class="form-select form-select-sm dm-input">
            <option value="all">Tous les statuts</option>
            <option value="payee">Payée / Clôturée</option>
            <option value="servie">Servie (non réglée)</option>
            <option value="prete">Prête</option>
            <option value="en_preparation">En préparation</option>
          </select>
        </div>

        <!-- Filtre Mode de Paiement -->
        <div class="col-6 col-sm-4 col-md-2">
          <select id="histPaymentSelect" class="form-select form-select-sm dm-input">
            <option value="all">Tous les règlements</option>
            <option value="especes">Espèces</option>
            <option value="mobile_money">Mobile Money</option>
            <option value="carte">Carte Bancaire</option>
          </select>
        </div>

        <!-- Filtre Table -->
        <div class="col-6 col-sm-4 col-md-2">
          <select id="histTableSelect" class="form-select form-select-sm dm-input">
            <option value="all">Toutes les tables</option>
            <!-- Rempli en JS -->
          </select>
        </div>

        <!-- Filtre Serveur -->
        <div class="col-6 col-sm-4 col-md-2">
          <select id="histServerSelect" class="form-select form-select-sm dm-input">
            <option value="all">Tous les serveurs</option>
            <option value="Jean-Paul Mbida">Jean-Paul Mbida</option>
            <option value="Marcelle Fotso">Marcelle Fotso</option>
          </select>
        </div>

        <!-- Réinitialiser -->
        <div class="col-12 col-sm-4 col-md-1 text-end">
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm w-100" id="btnResetFilters" title="Réinitialiser">
            <i class="bi bi-arrow-counterclockwise"></i>
          </button>
        </div>

      </div>
    </div>

    <!-- Tableau de l'Historique Inaltérable -->
    <div class="dm-card p-0">
      <div class="dm-table-responsive">
        <table class="dm-table mb-0">
          <thead>
            <tr>
              <th>N° Commande</th>
              <th>Table</th>
              <th>Date & Heure</th>
              <th>Serveur</th>
              <th>Articles & Détail</th>
              <th>Règlement</th>
              <th>Remise</th>
              <th>Montant Net</th>
              <th>Statut</th>
              <th class="text-end">Action</th>
            </tr>
          </thead>
          <tbody id="historyTableBody">
            <!-- Injecté dynamiquement -->
          </tbody>
        </table>
      </div>
    </div>

  </main>

  <!-- Modal Détail Ticket & Reçu -->
  <div class="modal fade" id="historyDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold" id="histModalTitle">Détail du Ticket & Reçu</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body" id="histModalBody">
          <!-- Rempli en JS -->
        </div>
        <div class="modal-footer dm-modal-footer">
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Fermer</button>
          <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnHistPrintThermal">
            <i class="bi bi-printer me-1"></i>Imprimer Reçu
          </button>
        </div>
      </div>
    </div>
  </div>
  <?php include dirname(__DIR__) . '/partials/bottom-nav.php'; ?>


  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let filteredOrdersCache = [];
      const currentRole = window.dmStore.getCurrentRole();

      // Adaptation de la barre de navigation (Gérant uniquement)
      const $nav = $('#histDesktopNav');
      {
        $('#histBrandLink').attr('href', 'gerant');
        $nav.html(`
          <a href="gerant" class="dm-nav-link">
            <i class="bi bi-speedometer2"></i>Tableau de bord
          </a>
          <!-- Lien ancienne salle désactivé (HTTP 410) — Phase 8 -->
          <a href="gestion-tables" class="dm-nav-link">
            <i class="bi bi-border-style"></i>Tables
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
          <a href="statistiques" class="dm-nav-link">
            <i class="bi bi-graph-up-arrow"></i>Rapports
          </a>
          <a href="historique" class="dm-nav-link active">
            <i class="bi bi-clock-history text-dm-primary"></i>Historique
          </a>
        `);
      }

      async function initTablesSelect() {
        if (window.dmStore && typeof window.dmStore.fetchTables === 'function') {
          await window.dmStore.fetchTables();
        }
        const tables = window.dmStore ? window.dmStore.getTables() : [];
        const $tblSelect = $('#histTableSelect');
        $tblSelect.find('option:not(:first)').remove();
        tables.forEach(t => {
          $tblSelect.append(`<option value="${t.number}">Table ${t.number}</option>`);
        });
      }

      async function renderHistory() {
        if (window.dmStore && typeof window.dmStore.fetchOrders === 'function') {
          await window.dmStore.fetchOrders('all');
        }
        const orders = window.dmStore ? window.dmStore.getOrders() : [];
        const $tbody = $('#historyTableBody');
        $tbody.empty();

        const searchQ = $('#histSearchInput').val().toLowerCase().trim();
        const statusF = $('#histStatusSelect').val();
        const payF = $('#histPaymentSelect').val();
        const tableF = $('#histTableSelect').val();
        const serverF = $('#histServerSelect').val();

        filteredOrdersCache = orders.filter(o => {
          if (statusF !== 'all' && o.status !== statusF) return false;
          if (payF !== 'all' && o.paymentMethod !== payF) return false;
          if (tableF !== 'all' && String(o.tableNumber) !== tableF) return false;
          if (serverF !== 'all' && o.serverName !== serverF) return false;
          if (searchQ) {
            const num = (o.orderNumber || '').toLowerCase();
            const server = (o.serverName || '').toLowerCase();
            const items = o.items ? o.items.map(i => i.name.toLowerCase()).join(' ') : '';
            return num.includes(searchQ) || server.includes(searchQ) || items.includes(searchQ);
          }
          return true;
        });

        $('#historyCountSummary').text(`${filteredOrdersCache.length} commandes enregistrées`);

        if (filteredOrdersCache.length === 0) {
          $tbody.html(`
            <tr>
              <td colspan="10" class="text-center py-5 text-muted">
                <i class="bi bi-folder-x fs-1 d-block mb-2 text-muted opacity-50"></i>
                Aucun enregistrement ne correspond aux filtres appliqués.
              </td>
            </tr>
          `);
          return;
        }

        filteredOrdersCache.forEach(order => {
          let statusBadge = '';
          if (order.status === 'payee' || order.isPaid) {
            statusBadge = '<span class="dm-badge dm-badge-free"><i class="bi bi-check-all"></i> Payée</span>';
          } else if (order.status === 'servie') {
            statusBadge = '<span class="dm-badge dm-badge-occupied"><i class="bi bi-check2"></i> Servie</span>';
          } else if (order.status === 'prete') {
            statusBadge = '<span class="dm-badge dm-badge-ready"><i class="bi bi-bell"></i> Prête</span>';
          } else {
            statusBadge = '<span class="dm-badge dm-badge-prep"><i class="bi bi-clock"></i> En cours</span>';
          }

          let payMethodBadge = '<span class="badge bg-light text-muted border">En attente</span>';
          if (order.isPaid || order.status === 'payee') {
            if (order.paymentMethod === 'mobile_money' || order.paymentMethod === 'momo_mtn' || order.paymentMethod === 'momo_orange') {
              payMethodBadge = `<span class="badge bg-warning text-dark"><i class="bi bi-phone"></i> ${order.paymentMethod === 'momo_orange' ? 'Orange Money' : 'Mobile Money'}</span>`;
            } else if (order.paymentMethod === 'carte') {
              payMethodBadge = '<span class="badge bg-primary text-white"><i class="bi bi-credit-card"></i> Carte Bancaire</span>';
            } else {
              payMethodBadge = '<span class="badge bg-success text-white"><i class="bi bi-cash"></i> Espèces</span>';
            }
          }

          const itemsSummary = order.items ? order.items.map(i => `${i.qty}x ${i.name}`).join(', ') : '--';
          const discountStr = order.discountAmount ? `-${DineManagerApp.formatFCFA(order.discountAmount)}` : '--';

          const tr = `
            <tr>
              <td><strong class="font-monospace">${order.orderNumber}</strong></td>
              <td><span class="badge bg-light text-dark border">Table ${order.tableNumber}</span></td>
              <td>
                <div>${new Date(order.createdAt).toLocaleDateString('fr-FR')}</div>
                <small class="text-muted">${DineManagerApp.formatTime(order.createdAt)}</small>
              </td>
              <td><span class="small">${order.serverName}</span></td>
              <td>
                <div class="text-truncate" style="max-width: 220px;" title="${itemsSummary}">
                  ${itemsSummary}
                </div>
              </td>
              <td>${payMethodBadge}</td>
              <td><span class="small text-danger">${discountStr}</span></td>
              <td><strong class="text-dm-dark">${DineManagerApp.formatFCFA(order.total)}</strong></td>
              <td>${statusBadge}</td>
              <td class="text-end">
                ${order.invoiceNumber ? `<a href="api/kiosk/facture?num=${encodeURIComponent(order.invoiceNumber)}" target="_blank" class="btn btn-sm btn-outline-primary me-1" title="Facture PDF"><i class="bi bi-file-earmark-pdf"></i></a>` : ''}
                ${order.isPaid ? `<button type="button" class="btn btn-sm btn-outline-success me-1 btn-hist-resend-mail" data-cmd-id="${order.dbId}" title="Renvoyer par e-mail"><i class="bi bi-envelope"></i></button>` : ''}
                <button type="button" class="btn btn-sm btn-light border btn-view-hist-detail" data-order-id="${order.id}" title="Consulter le reçu">
                  <i class="bi bi-eye"></i>
                </button>
              </td>
            </tr>
          `;
          $tbody.append(tr);
        });
      }

      // Écouteurs de filtres
      $('#histSearchInput').on('input', renderHistory);
      $('#histStatusSelect, #histPaymentSelect, #histTableSelect, #histServerSelect').on('change', renderHistory);

      $('#btnResetFilters').on('click', function() {
        $('#histSearchInput').val('');
        $('#histStatusSelect').val('all');
        $('#histPaymentSelect').val('all');
        $('#histTableSelect').val('all');
        $('#histServerSelect').val('all');
        renderHistory();
      });

      // Export CSV réel via ExportController
      $('#btnExportCsv').on('click', function() {
        DineManagerApp.showToast('Téléchargement de l\'export CSV...', 'info');
        window.location.href = 'api/export?export=sales_csv&period=year';
      });

      $(document).on('click', '.btn-hist-resend-mail', async function() {
        const cmdId = Number($(this).data('cmd-id'));
        const email = prompt('Adresse e-mail du client pour renvoyer la facture :');
        if (!email) return;
        try {
          const r = await fetch('api/factures/renvoyer', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ commande_id: cmdId, email: email })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Échec envoi');
          DineManagerApp.showToast(j.message || 'Facture renvoyée !', 'success');
        } catch (e) {
          DineManagerApp.showToast(e.message, 'danger');
        }
      });

      // Consulter le reçu modal
      $(document).on('click', '.btn-view-hist-detail', function() {
        const orderId = $(this).data('order-id');
        const order = window.dmStore.getOrder(orderId);
        if (!order) return;

        let itemsHtml = order.items.map(it => `
          <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
            <span>${it.qty}x ${it.name}</span>
            <strong class="text-dm-dark">${DineManagerApp.formatFCFA(it.price * it.qty)}</strong>
          </div>
        `).join('');

        $('#histModalTitle').text(`Ticket ${order.orderNumber} — Table ${order.tableNumber}`);
        $('#histModalBody').html(`
          <div class="p-3 rounded bg-light border mb-3">
            <div class="d-flex justify-content-between small text-muted mb-1">
              <span>Date : <strong>${new Date(order.createdAt).toLocaleString('fr-FR')}</strong></span>
              <span>Serveur : <strong>${order.serverName}</strong></span>
            </div>
            <div class="d-flex justify-content-between small text-muted">
              <span>Règlement : <strong>${order.paymentMethod || 'Non payé'}</strong></span>
              <span>Réf TXN : <strong class="font-monospace">${order.transactionRef || 'N/A'}</strong></span>
            </div>
          </div>

          <div class="mb-3">
            <h6 class="fw-bold small text-muted mb-2">LIGNES DE COMMANDE</h6>
            ${itemsHtml}
          </div>

          <div class="pt-2 border-top">
            <div class="d-flex justify-content-between small text-muted mb-1">
              <span>Sous-total</span>
              <span>${DineManagerApp.formatFCFA(order.subtotal)}</span>
            </div>
            <div class="d-flex justify-content-between small text-danger mb-1">
              <span>Remise (${order.discountPercent || 0}%)</span>
              <span>-${DineManagerApp.formatFCFA(order.discountAmount || 0)}</span>
            </div>
            <div class="d-flex justify-content-between fs-5 fw-bold pt-1 border-top">
              <span>Total Réglé</span>
              <span class="text-dm-dark">${DineManagerApp.formatFCFA(order.total)}</span>
            </div>
          </div>
        `);

        new bootstrap.Modal(document.getElementById('historyDetailModal')).show();
      });

      $('#btnHistPrintThermal').on('click', function() {
        window.print();
      });

      // =========================================================================
      // GESTION DE L'ARCHIVAGE QUOTIDIEN SUR DISQUE LOCAL (JSON, CSV, HTML)
      // =========================================================================

      function loadLocalArchivesList() {
        fetch('api/archive.php?action=list')
          .then(r => r.json())
          .then(res => {
            const payload = (res && res.data) ? res.data : res;
            if (res && res.success && payload) {
              const archives = payload.archives || [];
              $('#localArchiveBadge').text(archives.length);
              $('#localArchivesDirNote').text(payload.directory || 'archives/');

              const $tbody = $('#localArchivesTableBody').empty();
              if (archives.length === 0) {
                $tbody.html(`
                  <tr>
                    <td colspan="4" class="text-center py-3 text-muted">
                      Aucune archive générée pour l'instant sur ce disque.
                    </td>
                  </tr>
                `);
                return;
              }

              archives.forEach(arc => {
                let formatsBadges = [];
                let dlButtons = [];

                if (arc.formats.html) {
                  formatsBadges.push(`<span class="badge bg-danger-subtle text-danger border border-danger">HTML Imprimable (${arc.formats.html.size})</span>`);
                  dlButtons.push(`<a href="api/archive.php?action=download&file=${arc.formats.html.filename}" class="btn btn-sm btn-outline-danger py-0 px-2 me-1" title="Télécharger HTML"><i class="bi bi-filetype-html me-1"></i>HTML</a>`);
                }
                if (arc.formats.csv) {
                  formatsBadges.push(`<span class="badge bg-success-subtle text-success border border-success">CSV Tableur (${arc.formats.csv.size})</span>`);
                  dlButtons.push(`<a href="api/archive.php?action=download&file=${arc.formats.csv.filename}" class="btn btn-sm btn-outline-success py-0 px-2 me-1" title="Télécharger CSV"><i class="bi bi-filetype-csv me-1"></i>CSV</a>`);
                }
                if (arc.formats.json) {
                  formatsBadges.push(`<span class="badge bg-primary-subtle text-primary border border-primary">JSON Brut (${arc.formats.json.size})</span>`);
                  dlButtons.push(`<a href="api/archive.php?action=download&file=${arc.formats.json.filename}" class="btn btn-sm btn-outline-primary py-0 px-2" title="Télécharger JSON"><i class="bi bi-filetype-json me-1"></i>JSON</a>`);
                }

                $tbody.append(`
                  <tr>
                    <td><strong>📅 ${arc.date}</strong></td>
                    <td><small class="text-muted">${arc.lastMod || '--'}</small></td>
                    <td><div class="d-flex flex-wrap gap-1">${formatsBadges.join(' ')}</div></td>
                    <td style="text-align: right;"><div class="d-inline-flex">${dlButtons.join(' ')}</div></td>
                  </tr>
                `);
              });
            }
          })
          .catch(() => {});
      }

      // Basculer l'affichage du volet des archives
      $('#btnToggleArchivesList').on('click', function() {
        $('#localArchivesListPanel').slideToggle(200);
        loadLocalArchivesList();
      });

      // Déclencher l'archivage de la journée sur disque
      $('#btnRunDailyArchive').on('click', function() {
        const selectedDate = $('#archiveDateInput').val();
        if (!selectedDate) {
          DineManagerApp.showToast('Veuillez sélectionner une date.', 'warning');
          return;
        }

        const $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Sauvegarde...');

        const formData = new FormData();
        formData.append('date', selectedDate);

        fetch('api/archive.php?action=archive_day', {
          method: 'POST',
          body: formData
        })
        .then(r => r.json())
        .then(res => {
          $btn.prop('disabled', false).html('<i class="bi bi-hdd-fill me-1"></i>Archiver cette journée');
          if (res && res.success) {
            DineManagerApp.showToast(res.message, 'success');
            
            const alertHtml = `
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <h6 class="fw-bold text-success mb-1">
                    <i class="bi bi-check-circle-fill me-1"></i>Journée du ${res.date} archivée avec succès sur la machine !
                  </h6>
                  <p class="small text-muted mb-2">
                    Dossier local de destination : <code>${res.directory}</code><br>
                    Commandes enregistrées : <strong>${res.summary.total_orders}</strong> — Recette totale : <strong class="text-dm-dark">${res.summary.formatted_total}</strong>
                  </p>
                  <div class="d-flex flex-wrap gap-2">
                    <a href="api/archive.php?action=download&file=${res.files.html}" class="btn btn-sm btn-danger">
                      <i class="bi bi-printer me-1"></i>Ouvrir Rapport HTML Imprimable
                    </a>
                    <a href="api/archive.php?action=download&file=${res.files.csv}" class="btn btn-sm btn-success">
                      <i class="bi bi-filetype-csv me-1"></i>Télécharger CSV (Excel)
                    </a>
                    <a href="api/archive.php?action=download&file=${res.files.json}" class="btn btn-sm btn-primary">
                      <i class="bi bi-filetype-json me-1"></i>Télécharger JSON
                    </a>
                  </div>
                </div>
                <button type="button" class="btn-close" onclick="$('#archiveResultAlert').slideUp();"></button>
              </div>
            `;
            $('#archiveResultAlert').html(alertHtml).slideDown(250);
            $('#localArchivesListPanel').slideDown(200);
            loadLocalArchivesList();
          } else {
            DineManagerApp.showToast(res.error || 'Erreur lors de l\'archivage.', 'danger');
          }
        })
        .catch(err => {
          $btn.prop('disabled', false).html('<i class="bi bi-hdd-fill me-1"></i>Archiver cette journée');
          DineManagerApp.showToast('Erreur réseau lors de l\'archivage.', 'danger');
        });
      });

      // Initialisation
      loadLocalArchivesList();
      initTablesSelect();
      renderHistory();
    });
  </script>
</body>
</html>

