<?php
// Authentification et rôle gérant vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Configuration des Tables — DineManager</title>
  <meta name="description" content="Administration du plan de salle et configuration des tables DineManager.">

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

  <!-- Navigation Haute -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="gerant" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Configuration Salle</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant" class="dm-nav-link">
          <i class="bi bi-speedometer2"></i>Tableau de bord
        </a>
        <!-- Lien ancienne salle désactivé (HTTP 410) — Phase 8 -->
        <a href="gestion-tables" class="dm-nav-link active">
          <i class="bi bi-border-style"></i>Tables &amp; Capacité
        </a>
        <a href="gestion-plats" class="dm-nav-link">
          <i class="bi bi-egg-fried"></i>Menu & Plats
        </a>
        <a href="gestion-users" class="dm-nav-link">
          <i class="bi bi-people"></i>Équipe
        </a>
        <a href="gestion-tables" class="dm-nav-link active">
          <i class="bi bi-border-style text-dm-primary"></i>Tables & Capacité
        </a>
        <a href="statistiques" class="dm-nav-link">
          <i class="bi bi-graph-up-arrow"></i>Rapports
        </a>
        <a href="historique" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil & Action -->
      <div class="d-flex align-items-center gap-2">
        <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Dashboard">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <button class="dm-btn dm-btn-primary dm-btn-sm" id="btnOpenAddTableModal">
          <i class="bi bi-plus-circle me-1"></i>Ajouter une Table
        </button>
        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset" style="background: var(--dm-bg-muted);" title="Mon Profil">
          <span class="fs-5">👨‍💼</span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Gérant</div>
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
        <h2 class="h4 mb-0 fw-bold">Gestion des Tables de Salle</h2>
        <p class="text-muted small mb-0 mt-1">
          Configurez les numéros, les formes géométriques et la capacité d'accueil de chaque table.
        </p>
      </div>
      <div class="col-12 col-md-6 text-md-end">
        <span class="badge bg-dm-olive-soft text-dm-olive py-2 px-3 fw-bold" id="totalCapSummary">
          -- places assises au total
        </span>
      </div>
    </div>

    <!-- Grille des Tables Administrables -->
    <div class="row g-3" id="tablesAdminGrid">
      <!-- Injecté dynamiquement -->
    </div>

  </main>

  <!-- Modal Ajout / Édition Table -->
  <div class="modal fade" id="tableEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold" id="tableModalTitle">Ajouter une Table</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="tableForm">
          <div class="modal-body dm-modal-body">
            <input type="hidden" id="editTableId">

            <div class="mb-3">
              <label class="dm-label" for="tableNumberInput">Numéro de la Table</label>
              <input type="number" class="dm-input" id="tableNumberInput" required min="1" max="99" placeholder="Ex: 9">
            </div>

            <div class="mb-3">
              <label class="dm-label" for="tableCapacitySelect">Capacité (Personnes)</label>
              <select class="form-select dm-input" id="tableCapacitySelect" required>
                <option value="2">2 Personnes (Table ronde intime)</option>
                <option value="4" selected>4 Personnes (Table carrée standard)</option>
                <option value="6">6 Personnes (Table rectangulaire famille)</option>
                <option value="8">8 Personnes (Grande table VIP / Banquet)</option>
              </select>
            </div>

            <div class="mb-3">
              <label class="dm-label" for="tableStatusSelect">Statut</label>
              <select class="form-select dm-input" id="tableStatusSelect">
                <option value="free">Libre (Vert)</option>
                <option value="occupied">Occupée (Rouge)</option>
                <option value="out_of_service">Hors service (Gris)</option>
              </select>
            </div>
          </div>
          <div class="modal-footer dm-modal-footer">
            <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="dm-btn dm-btn-primary dm-btn-sm">
              <i class="bi bi-save me-1"></i>Enregistrer
            </button>
          </div>
        </form>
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
      async function renderAdminTables() {
        const $grid = $('#tablesAdminGrid');
        $grid.html('<div class="col-12 text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Chargement des tables depuis MySQL...</div>');

        let tables = [];
        try {
          if (window.dmStore && typeof window.dmStore.fetchTables === 'function') {
            tables = await window.dmStore.fetchTables();
          } else {
            const resp = await fetch('api/tables.php');
            const data = await resp.json();
            tables = data.tables || [];
          }
        } catch (e) {
          tables = window.dmStore ? window.dmStore.getTables() : [];
        }

        $grid.empty();

        let totalCap = 0;
        tables.forEach(t => totalCap += Number(t.capacity));
        $('#totalCapSummary').html(`<i class="bi bi-people-fill me-1"></i>${tables.length} tables — ${totalCap} couverts au total`);

        if (tables.length === 0) {
          $grid.html('<div class="col-12 text-center py-5 text-muted">Aucune table enregistrée dans la base de données.</div>');
          return;
        }

        const STATUS_META = <?= json_encode(\App\Models\RestaurantTable::STATUS_METADATA, JSON_UNESCAPED_UNICODE) ?>;
        tables.forEach(table => {
          const meta = STATUS_META[table.status] || { label: table.status, badge: 'secondary', color: '#6B7280', icon: 'bi-question-circle' };
          const statusBadge = `<span class="badge bg-${meta.badge} rounded-pill" style="background-color:${meta.color} !important;"><i class="bi ${meta.icon} me-1"></i>${meta.label}</span>`;

          const canForceFree = ['assigning', 'occupied', 'cleaning'].includes(table.status);

          const card = `
            <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
              <div class="dm-card p-3 h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h5 fw-bold mb-0">Table ${table.number}</h3>
                    ${statusBadge}
                  </div>

                  <div class="dm-table-visual-wrapper my-3">
                    <div class="dm-table-visual ${table.shape || 'cap-4'}" style="margin: 0 auto;">
                      <div class="fs-5">${table.capacity}</div>
                      <div class="dm-table-seats"><i class="bi bi-people-fill"></i> places</div>
                    </div>
                  </div>

                  <div class="text-muted small text-center">
                    <div class="mb-1"><span class="badge bg-light text-dark border">${table.zone || 'Salle Principale'}</span></div>
                    Identifiant : <code>${table.id}</code>
                  </div>
                </div>

                <div class="pt-3 border-top mt-3 d-flex gap-2 flex-wrap">
                  <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm flex-grow-1 btn-edit-table" data-table-id="${table.id}">
                    <i class="bi bi-pencil me-1"></i>Modifier
                  </button>
                  ${canForceFree ? `<button type="button" class="btn btn-sm btn-outline-warning btn-force-free-table" data-db-id="${table.dbId}" data-table-num="${table.number}" title="Libération forcée avec motif"><i class="bi bi-unlock"></i></button>` : ''}
                  <button type="button" class="btn btn-sm btn-outline-danger btn-delete-table" data-table-id="${table.id}" data-table-num="${table.number}" title="Supprimer">
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
            </div>
          `;
          $grid.append(card);
        });
      }

      // Modal Ajout Table
      $('#btnOpenAddTableModal').on('click', function() {
        const tables = window.dmStore ? window.dmStore.getTables() : [];
        const nextNum = tables.length + 1;
        $('#tableModalTitle').text('Ajouter une Table');
        $('#editTableId').val('');
        $('#tableNumberInput').val(nextNum);
        $('#tableCapacitySelect').val('4');
        $('#tableStatusSelect').val('free');
        new bootstrap.Modal(document.getElementById('tableEditModal')).show();
      });

      // Modal Édition Table
      $(document).on('click', '.btn-edit-table', function() {
        const tableId = $(this).data('table-id');
        const table = window.dmStore ? window.dmStore.getTable(tableId) : null;
        if (table) {
          $('#tableModalTitle').text(`Modifier Table ${table.number}`);
          $('#editTableId').val(table.id);
          $('#tableNumberInput').val(table.number);
          $('#tableCapacitySelect').val(table.capacity);
          $('#tableStatusSelect').val(table.status);
          new bootstrap.Modal(document.getElementById('tableEditModal')).show();
        }
      });

      // Libération forcée d'une table par le gérant (motif obligatoire)
      $(document).on('click', '.btn-force-free-table', async function() {
        const dbId = Number($(this).data('db-id'));
        const num = $(this).data('table-num');
        const motif = prompt(`Libération forcée de la Table n°${num}.\nMotif obligatoire (ex: Client parti sans valider) :`);
        if (!motif || !motif.trim()) return;
        try {
          const resp = await fetch('api/tables/liberer-forcee', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ table_id: dbId, motif: motif.trim() })
          });
          const res = await resp.json();
          if (!res.success) throw new Error(res.error || 'Erreur');
          DineManagerApp.showToast(`Table n°${num} libérée de force et journalisée.`, 'warning');
          renderAdminTables();
        } catch (err) {
          DineManagerApp.showToast(err.message || 'Erreur lors de la libération forcée.', 'danger');
        }
      });

      // Supprimer Table
      $(document).on('click', '.btn-delete-table', async function() {
        const tableId = $(this).data('table-id');
        const tableNum = $(this).data('table-num');
        if (confirm(`Voulez-vous vraiment retirer la Table ${tableNum || tableId} du plan de salle ?`)) {
          try {
            if (window.dmStore && typeof window.dmStore.deleteTable === 'function') {
              await window.dmStore.deleteTable(tableId);
            } else {
              const resp = await fetch('api/tables.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: tableId })
              });
              const res = await resp.json();
              if (!res.success) throw new Error(res.error || 'Erreur');
            }
            DineManagerApp.showToast(`Table ${tableNum || tableId} supprimée du plan de salle.`, 'info');
            renderAdminTables();
          } catch (err) {
            DineManagerApp.showToast(err.message || 'Impossible de supprimer cette table.', 'danger');
          }
        }
      });

      // Sauvegarder Table
      $('#tableForm').on('submit', async function(e) {
        e.preventDefault();
        const tableId = $('#editTableId').val();
        const cap = Number($('#tableCapacitySelect').val());
        const num = Number($('#tableNumberInput').val());
        const status = $('#tableStatusSelect').val();

        let shape = 'cap-4';
        if (cap === 2) shape = 'cap-2';
        else if (cap === 6) shape = 'cap-6';
        else if (cap === 8) shape = 'cap-8';

        const tableData = {
          id: tableId || ('T' + num),
          number: num,
          capacity: cap,
          shape: shape,
          status: status
        };

        const $btn = $(this).find('button[type="submit"]');
        const origText = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Enregistrement MySQL...').prop('disabled', true);

        try {
          if (window.dmStore && typeof window.dmStore.saveTable === 'function') {
            await window.dmStore.saveTable(tableData);
          } else {
            const resp = await fetch('api/tables.php?action=save', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify(tableData)
            });
            const res = await resp.json();
            if (!res.success) throw new Error(res.error || 'Erreur');
          }
          $btn.html(origText).prop('disabled', false);
          bootstrap.Modal.getInstance(document.getElementById('tableEditModal')).hide();
          DineManagerApp.showToast(`Table ${num} (${cap} places) enregistrée avec succès dans MySQL !`, 'success');
          renderAdminTables();
        } catch (err) {
          $btn.html(origText).prop('disabled', false);
          DineManagerApp.showToast(err.message || 'Erreur lors de l\'enregistrement.', 'danger');
        }
      });

      // Initialisation
      renderAdminTables();
    });
  </script>
</body>
</html>

