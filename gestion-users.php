<?php
require_once __DIR__ . '/includes/auth.php';
$authUser = require_role('gerant');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestion des Utilisateurs — DineManager</title>
  <meta name="description" content="Administration de l'équipe et des permissions de DineManager.">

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
      <a href="gerant.php" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Gestion de l'Équipe</p>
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
        <a href="gestion-users.php" class="dm-nav-link active">
          <i class="bi bi-people text-dm-primary"></i>Équipe & Rôles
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

      <!-- Profil Gérant & Action -->
      <div class="d-flex align-items-center gap-2">
        <a href="gerant.php" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Dashboard">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <button class="dm-btn dm-btn-primary dm-btn-sm" id="btnOpenAddUserModal">
          <i class="bi bi-person-plus-fill me-1"></i>Nouvel Utilisateur
        </button>
        <a href="profil.php" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset" style="background: var(--dm-bg-muted);" title="Mon Profil">
          <span class="fs-5">👨‍💼</span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Gérant</div>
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
    
    <!-- En-tête : Titre, recherche et filtres -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-5">
        <h2 class="h4 mb-0 fw-bold">Gestion des Rôles & Accès</h2>
        
      </div>

      <!-- Recherche instantanée -->
      <div class="col-12 col-sm-6 col-md-4">
        <div class="dm-input-group">
          <input type="text" id="userSearchInput" class="dm-input dm-input-sm" placeholder="Rechercher par nom, e-mail, téléphone...">
          <span class="dm-input-icon text-muted pe-2"><i class="bi bi-search"></i></span>
        </div>
      </div>

      <!-- Filtre de Rôle -->
      <div class="col-12 col-sm-6 col-md-3">
        <select id="roleFilterSelect" class="form-select form-select-sm dm-input">
          <option value="all">Tous les rôles</option>
          <option value="gerant">Gérants</option>
          <option value="serveur">Serveurs</option>
          <option value="cuisinier">Cuisiniers</option>
          <option value="caissier">Caissiers</option>
        </select>
      </div>
    </div>

    <!-- Tableau des Utilisateurs -->
    <div class="dm-card p-0">
      <div class="dm-table-responsive">
        <table class="dm-table mb-0">
          <thead>
            <tr>
              <th>Utilisateur</th>
              <th>Adresse E-mail</th>
              <th>Rôle & Permissions</th>
              <th>Téléphone</th>
              <th>Statut</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody id="usersTableBody">
            <!-- Injecté dynamiquement -->
          </tbody>
        </table>
      </div>
    </div>

  </main>

  <!-- Modal Création / Modification Utilisateur -->
  <div class="modal fade" id="userEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold" id="userModalTitle">Ajouter un Collaborateur</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="userForm">
          <div class="modal-body dm-modal-body">
            <input type="hidden" id="editUserId">
            <input type="hidden" id="userPhotoData">

            <!-- Sélection Photo de Profil depuis l'appareil -->
            <div class="mb-3 p-3 rounded-3 border" style="background: var(--dm-bg-surface-warm);">
              <label class="dm-label d-block mb-2">Photo de profil du collaborateur</label>
              <div class="d-flex align-items-center gap-3">
                <div class="position-relative">
                  <img id="userPhotoPreview" src="assets/img/dinemanager-logo.jpg" alt="Photo" 
                       class="rounded-circle border shadow-sm" style="width: 64px; height: 64px; object-fit: cover; display: none;">
                  <span id="userEmojiPlaceholder" class="fs-1 d-inline-block">👤</span>
                </div>
                <div class="flex-grow-1">
                  <button type="button" class="dm-btn dm-btn-primary dm-btn-sm w-100" id="btnBrowseUserPhoto">
                    <i class="bi bi-folder2-open me-1"></i>Choisir depuis cet appareil
                  </button>
                  <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                    Sélectionnez une photo de profil dans vos dossiers ou votre galerie.
                  </div>
                  <input type="file" id="userPhotoFileInput" accept="image/*" class="d-none">
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label class="dm-label" for="userNameInput">Nom complet</label>
              <input type="text" class="dm-input" id="userNameInput" required placeholder="Ex : Samuel Eto'o">
            </div>

            <div class="mb-3">
              <label class="dm-label" for="userEmailInput">Adresse E-mail professionnelle</label>
              <input type="email" class="dm-input" id="userEmailInput" required placeholder="nom@dinemanager.com">
            </div>

            <div class="row g-2 mb-3">
              <div class="col-12 col-sm-6">
                <label class="dm-label" for="userRoleSelect">Rôle attribué</label>
                <select class="form-select dm-input" id="userRoleSelect" required>
                  <option value="serveur">Serveur</option>
                  <option value="cuisinier">Cuisinier</option>
                  <option value="caissier">Caissier</option>
                  <option value="gerant">Gérant</option>
                </select>
              </div>
              <div class="col-12 col-sm-6">
                <label class="dm-label" for="userPhoneInput">Téléphone (WhatsApp)</label>
                <input type="text" class="dm-input" id="userPhoneInput" placeholder="+237 6XX XX XX XX">
              </div>
            </div>

            <div class="form-check form-switch mt-3">
              <input class="form-check-input" type="checkbox" id="userActiveCheck" checked>
              <label class="form-check-label small fw-bold" for="userActiveCheck">Compte actif et autorisé à se connecter</label>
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

  <!-- Navigation Inférieure Mobile (Sticky Bottom Bar) -->
  <nav class="dm-bottom-nav">
    <div class="dm-bottom-nav-inner">
      <a href="gerant.php" class="dm-bottom-nav-item">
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
      <a href="gestion-users.php" class="dm-bottom-nav-item active">
        <i class="bi bi-people"></i>
        <span>Équipe</span>
      </a>
    </div>
  </nav>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let searchQuery = '';
      let roleFilter = 'all';

      function renderUsers() {
        const users = window.dmStore.getUsers();
        const $tbody = $('#usersTableBody');
        $tbody.empty();

        const filtered = users.filter(u => {
          if (roleFilter !== 'all' && u.role !== roleFilter) return false;
          if (searchQuery) {
            const q = searchQuery.toLowerCase();
            return (u.name || '').toLowerCase().includes(q) ||
                   (u.email || '').toLowerCase().includes(q) ||
                   (u.phone || '').toLowerCase().includes(q) ||
                   (u.role || '').toLowerCase().includes(q);
          }
          return true;
        });

        if (filtered.length === 0) {
          $tbody.html(`
            <tr>
              <td colspan="6" class="text-center py-4 text-muted">
                Aucun utilisateur ne correspond aux critères de recherche.
              </td>
            </tr>
          `);
          return;
        }

        filtered.forEach(user => {
          let roleBadge = '';
          if (user.role === 'gerant') {
            roleBadge = '<span class="badge bg-dm-primary-soft text-dm-primary"><i class="bi bi-speedometer2 me-1"></i>Gérant</span>';
          } else if (user.role === 'serveur') {
            roleBadge = '<span class="badge bg-dm-olive-soft text-dm-olive"><i class="bi bi-grid-3x3-gap me-1"></i>Serveur</span>';
          } else if (user.role === 'cuisinier') {
            roleBadge = '<span class="badge bg-danger-subtle text-danger"><i class="bi bi-fire me-1"></i>Cuisinier</span>';
          } else if (user.role === 'caissier') {
            roleBadge = '<span class="badge bg-dm-butter-soft text-dm-butter"><i class="bi bi-cash-coin me-1"></i>Caissier</span>';
          }

          const avatarHtml = user.photo 
            ? `<img src="${user.photo}" alt="${user.name}" class="rounded-circle border shadow-sm" style="width: 38px; height: 38px; object-fit: cover;">`
            : `<span class="fs-4">${user.avatar || '👤'}</span>`;

          const tr = `
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  ${avatarHtml}
                  <div>
                    <strong>${user.name}</strong>
                    <div class="text-muted small">${user.id}</div>
                  </div>
                </div>
              </td>
              <td><span class="font-monospace small">${user.email}</span></td>
              <td>${roleBadge}</td>
              <td><span class="small text-muted">${user.phone || '--'}</span></td>
              <td>
                <div class="form-check form-switch mb-0">
                  <input class="form-check-input btn-toggle-active" type="checkbox" data-user-id="${user.id}" ${user.active ? 'checked' : ''}>
                  <label class="form-check-label small ${user.active ? 'text-success' : 'text-muted'}">
                    ${user.active ? 'Actif' : 'Désactivé'}
                  </label>
                </div>
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-sm btn-light border btn-edit-user" data-user-id="${user.id}" title="Modifier">
                  <i class="bi bi-pencil"></i>
                </button>
              </td>
            </tr>
          `;
          $tbody.append(tr);
        });
      }

      // Sélection photo depuis l'appareil connecté
      $('#btnBrowseUserPhoto').on('click', function() {
        $('#userPhotoFileInput').click();
      });

      $('#userPhotoFileInput').on('change', function(e) {
        const file = e.target.files && e.target.files[0];
        if (file) {
          const reader = new FileReader();
          reader.onload = function(evt) {
            const dataUrl = evt.target.result;
            $('#userPhotoPreview').attr('src', dataUrl).show();
            $('#userEmojiPlaceholder').hide();
            $('#userPhotoData').val(dataUrl);
            DineManagerApp.showToast('Photo de profil sélectionnée !', 'success');
          };
          reader.readAsDataURL(file);
        }
      });

      // Recherche & Filtres
      $('#userSearchInput').on('input', function() {
        searchQuery = $(this).val().trim();
        renderUsers();
      });

      $('#roleFilterSelect').on('change', function() {
        roleFilter = $(this).val();
        renderUsers();
      });

      // Toggle Statut Actif/Inactif avec confirmation obligatoire
      $(document).on('change', '.btn-toggle-active', function() {
        const userId = $(this).data('user-id');
        const isActive = $(this).is(':checked');
        const user = window.dmStore.getUsers().find(u => u.id === userId);
        if (user) {
          if (!isActive) {
            const confirmed = confirm(`Confirmez-vous la désactivation du compte de « ${user.name} » ?\n\nCette personne ne pourra plus se connecter et ses sessions seront révoquées.`);
            if (!confirmed) {
              $(this).prop('checked', true);
              return;
            }
          }
          user.active = isActive;
          window.dmStore.saveUser(user);
          DineManagerApp.showToast(`Statut de ${user.name} : ${isActive ? 'Actif' : 'Désactivé (Accès bloqué)'}`, isActive ? 'success' : 'warning');
          renderUsers();
        }
      });

      // Modal Nouvel Utilisateur
      $('#btnOpenAddUserModal').on('click', function() {
        $('#userModalTitle').text('Ajouter un Collaborateur');
        $('#editUserId').val('');
        $('#userPhotoData').val('');
        $('#userPhotoPreview').hide();
        $('#userEmojiPlaceholder').show().text('👤');
        $('#userPhotoFileInput').val('');
        $('#userNameInput').val('');
        $('#userEmailInput').val('');
        $('#userRoleSelect').val('serveur');
        $('#userPhoneInput').val('+237 ');
        $('#userActiveCheck').prop('checked', true);
        new bootstrap.Modal(document.getElementById('userEditModal')).show();
      });

      // Modal Édition
      $(document).on('click', '.btn-edit-user', function() {
        const userId = $(this).data('user-id');
        const user = window.dmStore.getUsers().find(u => u.id === userId);
        if (user) {
          $('#userModalTitle').text(`Modifier : ${user.name}`);
          $('#editUserId').val(user.id);
          $('#userNameInput').val(user.name);
          $('#userEmailInput').val(user.email);
          $('#userRoleSelect').val(user.role);
          $('#userPhoneInput').val(user.phone || '');
          $('#userActiveCheck').prop('checked', user.active);
          $('#userPhotoFileInput').val('');

          if (user.photo) {
            $('#userPhotoData').val(user.photo);
            $('#userPhotoPreview').attr('src', user.photo).show();
            $('#userEmojiPlaceholder').hide();
          } else {
            $('#userPhotoData').val('');
            $('#userPhotoPreview').hide();
            $('#userEmojiPlaceholder').show().text(user.avatar || '👤');
          }

          new bootstrap.Modal(document.getElementById('userEditModal')).show();
        }
      });

      // Sauvegarde formulaire
      $('#userForm').on('submit', function(e) {
        e.preventDefault();
        const userId = $('#editUserId').val();
        const role = $('#userRoleSelect').val();

        let avatar = '👤';
        if (role === 'gerant') avatar = '👨‍💼';
        else if (role === 'serveur') avatar = '🤵';
        else if (role === 'cuisinier') avatar = '👨‍🍳';
        else if (role === 'caissier') avatar = '👩‍💼';

        const userData = {
          id: userId || 'usr-' + Date.now(),
          name: $('#userNameInput').val().trim(),
          email: $('#userEmailInput').val().trim(),
          role: role,
          phone: $('#userPhoneInput').val().trim(),
          active: $('#userActiveCheck').is(':checked'),
          avatar: avatar,
          photo: $('#userPhotoData').val() || null
        };

        window.dmStore.saveUser(userData);
        bootstrap.Modal.getInstance(document.getElementById('userEditModal')).hide();
        DineManagerApp.showToast(`Collaborateur « ${userData.name} » enregistré avec succès !`, 'success');
        renderUsers();
      });

      // Initialisation
      renderUsers();
    });
  </script>
</body>
</html>
