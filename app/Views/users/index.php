<?php
// Authentification et rôle gérant vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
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
      <a href="gerant" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Gestion de l'Équipe</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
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
        <a href="gestion-users" class="dm-nav-link active">
          <i class="bi bi-people text-dm-primary"></i>Équipe & Rôles
        </a>
        <a href="gestion-tables" class="dm-nav-link">
          <i class="bi bi-border-style"></i>Tables
        </a>
        <a href="statistiques" class="dm-nav-link">
          <i class="bi bi-graph-up-arrow"></i>Rapports
        </a>
        <a href="historique" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil Gérant & Action -->
      <div class="d-flex align-items-center gap-2">
        <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Dashboard">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <button class="dm-btn dm-btn-primary dm-btn-sm" id="btnOpenAddUserModal">
          <i class="bi bi-person-plus-fill me-1"></i>Nouvel Utilisateur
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

            <div class="row g-2 mb-3">
              <div class="col-12 col-sm-6">
                <label class="dm-label" for="userLastNameInput">Nom</label>
                <input type="text" class="dm-input" id="userLastNameInput" required maxlength="80" placeholder="Ex : Mbida" autocomplete="off">
              </div>
              <div class="col-12 col-sm-6">
                <label class="dm-label" for="userFirstNameInput">Prénom</label>
                <input type="text" class="dm-input" id="userFirstNameInput" required maxlength="80" placeholder="Ex : Jean-Paul" autocomplete="off">
              </div>
            </div>

            <div class="mb-3">
              <label class="dm-label" for="userEmailInput">Adresse e-mail professionnelle (attribuée automatiquement)</label>
              <input type="email" class="dm-input" id="userEmailInput" readonly tabindex="-1" placeholder="nomprenom@domaine" style="background: var(--dm-bg-muted, #f3f3f3);">
             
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
            <button type="button" class="btn btn-sm btn-outline-danger me-auto d-none" id="btnDeleteUser">
              <i class="bi bi-trash me-1"></i>Supprimer ce collaborateur
            </button>
            <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="dm-btn dm-btn-primary dm-btn-sm">
              <i class="bi bi-save me-1"></i>Enregistrer
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal : mot de passe provisoire (affiché seulement si l'e-mail n'a pas pu partir) -->
  <div class="modal fade" id="credModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold">Accès du collaborateur</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body">
          <p class="mb-2">Transmettez ces accès à <strong id="credName"></strong> :</p>
          <div class="p-3 rounded border bg-light">
            <div class="small text-muted">Identifiant</div><div class="font-monospace" id="credEmail"></div>
            <div class="small text-muted mt-2">Mot de passe provisoire</div><div class="font-monospace fs-5 fw-bold" id="credPassword"></div>
          </div>
          <p class="small text-danger mt-2 mb-1">Ce mot de passe ne sera plus affiché.</p>
          <p class="small text-muted mb-0" id="credMailNote"></p>
        </div>
        <div class="modal-footer dm-modal-footer">
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Fermer</button>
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
      let searchQuery = '';
      let roleFilter = 'all';
      let usersCache = [];
      let emailDomain = '';
      let photoReady = true;

      function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
      }

      // Appel API JSON (messages d'erreur fiables)
      async function api(action, body) {
        const url = 'api/users.php' + (action ? '?action=' + action : '');
        const opts = { headers: { 'Accept': 'application/json' } };
        if (body) {
          opts.method = 'POST';
          opts.headers['Content-Type'] = 'application/json';
          opts.body = JSON.stringify(body);
        }
        const resp = await fetch(url, opts);
        const text = await resp.text();
        let data = null;
        try { data = JSON.parse(text); } catch (e) { /* non JSON */ }
        if (!data) {
          console.error('Réponse non JSON de api/users.php :', text);
          throw new Error('Réponse invalide du serveur (HTTP ' + resp.status + ') : ' + text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 250));
        }
        if (!resp.ok || data.success === false) {
          throw new Error(data.error || ('Erreur serveur (HTTP ' + resp.status + ')'));
        }
        return data;
      }

      // nomprenom@domaine : minuscules, sans accents ni espaces (même règle que le serveur)
      function slug(v) {
        return String(v || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/æ/g, 'ae').replace(/œ/g, 'oe').replace(/[^a-z0-9]/g, '');
      }
      function updateAutoEmail() {
        if ($('#editUserId').val()) return;   // en modification, l'e-mail ne change pas
        const base = slug($('#userLastNameInput').val()) + slug($('#userFirstNameInput').val());
        $('#userEmailInput').val(base && emailDomain ? base + '@' + emailDomain : '');
      }
      $('#userLastNameInput, #userFirstNameInput').on('input', updateAutoEmail);

      function showCredentials(name, email, password, emailSent, emailError) {
        $('#credMailNote').text(emailSent
          ? "Un e-mail contenant ces accès a aussi été envoyé à cette adresse."
          : "L'e-mail n'a pas pu être envoyé" + (emailError ? " — raison technique : " + emailError : ".") +
            " Si la boîte mail existe déjà, le problème vient de la configuration d'envoi (SMTP) du serveur.");
        $('#credName').text(name);
        $('#credEmail').text(email);
        $('#credPassword').text(password);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('credModal')).show();
      }

      async function renderUsers() {
        const $tbody = $('#usersTableBody');
        $tbody.html('<tr><td colspan="6" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Chargement des utilisateurs...</td></tr>');

        try {
          const data = await api('');
          usersCache = data.users || [];
          emailDomain = data.emailDomain || '';
          photoReady = data.photoReady !== false;
          if (window.dmStore) window.dmStore.users = usersCache;
        } catch (e) {
          $tbody.html('<tr><td colspan="6" class="text-center py-4 text-danger">' + esc(e.message) + '</td></tr>');
          return;
        }

        const filtered = usersCache.filter(u => {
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
          $tbody.html('<tr><td colspan="6" class="text-center py-4 text-muted">Aucun utilisateur ne correspond aux critères de recherche.</td></tr>');
          return;
        }

        const badges = {
          gerant: '<span class="badge bg-dm-primary-soft text-dm-primary"><i class="bi bi-speedometer2 me-1"></i>Gérant</span>',
          serveur: '<span class="badge bg-dm-olive-soft text-dm-olive"><i class="bi bi-grid-3x3-gap me-1"></i>Serveur</span>',
          cuisinier: '<span class="badge bg-danger-subtle text-danger"><i class="bi bi-fire me-1"></i>Cuisinier</span>',
          caissier: '<span class="badge bg-dm-butter-soft text-dm-butter"><i class="bi bi-cash-coin me-1"></i>Caissier</span>'
        };

        $tbody.empty();
        filtered.forEach(user => {
          const avatarHtml = user.photo
            ? `<img src="${esc(user.photo)}" alt="${esc(user.name)}" class="rounded-circle border shadow-sm" style="width: 38px; height: 38px; object-fit: cover;">`
            : `<span class="fs-4">${esc(user.avatar || '👤')}</span>`;

          $tbody.append(`
            <tr>
              <td>
                <div class="d-flex align-items-center gap-2">
                  ${avatarHtml}
                  <div>
                    <strong>${esc(user.name)}</strong>
                    <div class="text-muted small">${esc(user.id)}</div>
                  </div>
                </div>
              </td>
              <td><span class="font-monospace small">${esc(user.email)}</span></td>
              <td>${badges[user.role] || esc(user.role)}</td>
              <td><span class="small text-muted">${esc(user.phone || '--')}</span></td>
              <td>
                <div class="form-check form-switch mb-0">
                  <input class="form-check-input btn-toggle-active" type="checkbox" data-user-id="${esc(user.id)}" data-user-name="${esc(user.name)}" ${user.active ? 'checked' : ''}>
                  <label class="form-check-label small ${user.active ? 'text-success' : 'text-muted'}">${user.active ? 'Actif' : 'Désactivé'}</label>
                </div>
              </td>
              <td class="text-end text-nowrap">
                <button type="button" class="btn btn-sm btn-light border btn-resend-access" data-user-id="${esc(user.id)}" data-user-name="${esc(user.name)}" data-user-email="${esc(user.email)}" title="Envoyer de nouveaux accès par e-mail">
                  <i class="bi bi-envelope-arrow-up"></i>
                </button>
                <button type="button" class="btn btn-sm btn-light border btn-edit-user" data-user-id="${esc(user.id)}" title="Modifier">
                  <i class="bi bi-pencil"></i>
                </button>
              </td>
            </tr>
          `);
        });
      }

      // Photo depuis l'appareil (réduite à 256 px avant envoi)
      $('#btnBrowseUserPhoto').on('click', function() { $('#userPhotoFileInput').click(); });

      $('#userPhotoFileInput').on('change', function(e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(evt) {
          const img = new Image();
          img.onload = function() {
            const max = 256;
            const ratio = Math.min(1, max / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * ratio);
            canvas.height = Math.round(img.height * ratio);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            $('#userPhotoPreview').attr('src', dataUrl).show();
            $('#userEmojiPlaceholder').hide();
            $('#userPhotoData').val(dataUrl);
            DineManagerApp.showToast('Photo de profil sélectionnée !', 'success');
          };
          img.onerror = function() { DineManagerApp.showToast('Image illisible.', 'danger'); };
          img.src = evt.target.result;
        };
        reader.readAsDataURL(file);
      });

      $('#userSearchInput').on('input', function() { searchQuery = $(this).val().trim(); renderUsers(); });
      $('#roleFilterSelect').on('change', function() { roleFilter = $(this).val(); renderUsers(); });

      // Activer / désactiver
      $(document).on('change', '.btn-toggle-active', async function() {
        const userId = $(this).data('user-id');
        const userName = $(this).data('user-name') || 'cet utilisateur';
        const isActive = $(this).is(':checked');
        const $chk = $(this);

        if (!isActive && !confirm(`Confirmez-vous la désactivation du compte de « ${userName} » ?\n\nCette personne ne pourra plus se connecter.`)) {
          $chk.prop('checked', true);
          return;
        }
        try {
          await api('toggle_active', { id: userId });
          DineManagerApp.showToast(`Statut de ${userName} : ${isActive ? 'Actif' : 'Désactivé (accès bloqué)'}`, isActive ? 'success' : 'warning');
        } catch (err) {
          $chk.prop('checked', !isActive);
          DineManagerApp.showToast(err.message, 'danger');
        }
        renderUsers();
      });

      // Renvoyer des accès
      $(document).on('click', '.btn-resend-access', async function() {
        const id = $(this).data('user-id');
        const name = $(this).data('user-name');
        const email = $(this).data('user-email');
        if (!confirm(`Générer un nouveau mot de passe provisoire pour « ${name} » et l'envoyer à ${email} ?\n\nL'ancien mot de passe ne fonctionnera plus.`)) return;
        try {
          const res = await api('resend_access', { id: id });
          if (res.tempPassword) showCredentials(name, email, res.tempPassword, res.emailSent, res.emailError);
          DineManagerApp.showToast(res.message, res.emailSent ? 'success' : 'warning');
        } catch (err) {
          DineManagerApp.showToast(err.message, 'danger');
        }
      });

      function applyDomainHint() {
        $('#userEmailInput').attr('placeholder', emailDomain ? 'nomprenom@' + emailDomain : 'nomprenom@domaine');
      }

      // Nouvel utilisateur
      $('#btnOpenAddUserModal').on('click', function() {
        $('#userModalTitle').text('Ajouter un Collaborateur');
        $('#editUserId').val('');
        $('#userPhotoData').val('');
        $('#userPhotoPreview').hide();
        $('#userEmojiPlaceholder').show().text('👤');
        $('#userPhotoFileInput').val('');
        $('#userLastNameInput').val('');
        $('#userFirstNameInput').val('');
        $('#userEmailInput').val('');
        $('#btnDeleteUser').addClass('d-none');
        $('#userRoleSelect').val('serveur');
        $('#userPhoneInput').val('+237 ');
        $('#userActiveCheck').prop('checked', true);
        applyDomainHint();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('userEditModal')).show();
      });

      // Modification
      $(document).on('click', '.btn-edit-user', function() {
        const userId = $(this).data('user-id');
        const user = usersCache.find(u => u.id === userId);
        if (!user) return;
        $('#userModalTitle').text(`Modifier : ${user.name}`);
        $('#editUserId').val(user.id);
        $('#userLastNameInput').val(user.lastName);
        $('#userFirstNameInput').val(user.firstName);
        $('#userEmailInput').val(user.email);
        // Suppression interdite pour un profil gérant
        $('#btnDeleteUser').toggleClass('d-none', user.role === 'gerant').data('user-id', user.id).data('user-name', user.name);
        $('#userRoleSelect').val(user.role);
        $('#userPhoneInput').val(user.phone || '');
        $('#userActiveCheck').prop('checked', user.active);
        $('#userPhotoFileInput').val('');
        $('#userPhotoData').val('');   // vide = on garde la photo actuelle

        if (user.photo) {
          $('#userPhotoPreview').attr('src', user.photo).show();
          $('#userEmojiPlaceholder').hide();
        } else {
          $('#userPhotoPreview').hide();
          $('#userEmojiPlaceholder').show().text(user.avatar || '👤');
        }
        applyDomainHint();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('userEditModal')).show();
      });

      // Enregistrement
      $('#userForm').on('submit', async function(e) {
        e.preventDefault();
        const userId = $('#editUserId').val();
        const userData = {
          id: userId || '',
          lastName: $('#userLastNameInput').val().trim(),
          firstName: $('#userFirstNameInput').val().trim(),
          name: $('#userFirstNameInput').val().trim() + ' ' + $('#userLastNameInput').val().trim(),
          role: $('#userRoleSelect').val(),
          phone: $('#userPhoneInput').val().trim(),
          active: $('#userActiveCheck').is(':checked'),
          photo: $('#userPhotoData').val() || null
        };

        const $btn = $(this).find('button[type="submit"]');
        const origText = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Enregistrement...').prop('disabled', true);

        try {
          const res = await api('save', userData);
          bootstrap.Modal.getOrCreateInstance(document.getElementById('userEditModal')).hide();
          if (res.tempPassword) showCredentials(userData.name, res.email, res.tempPassword, res.emailSent, res.emailError);
          DineManagerApp.showToast(res.message || 'Collaborateur enregistré.', res.emailSent === false ? 'warning' : 'success');
          if (userData.photo && !photoReady) {
            DineManagerApp.showToast("Photo non enregistrée : exécutez database/migration_v3.sql.", 'warning');
          }
          renderUsers();
        } catch (err) {
          DineManagerApp.showToast(err.message, 'danger');
        } finally {
          $btn.html(origText).prop('disabled', false);
        }
      });

      // Suppression définitive (jamais pour un gérant : refusé aussi côté serveur)
      $('#btnDeleteUser').on('click', async function() {
        const id = $(this).data('user-id');
        const name = $(this).data('user-name') || 'ce collaborateur';
        if (!confirm(`Supprimer définitivement « ${name} » ?\n\nSon compte sera effacé de la base de données. Cette action est irréversible.`)) return;
        const $btn = $(this);
        $btn.prop('disabled', true);
        try {
          const res = await api('delete', { id: id });
          bootstrap.Modal.getOrCreateInstance(document.getElementById('userEditModal')).hide();
          DineManagerApp.showToast(res.message || 'Collaborateur supprimé.', 'success');
          renderUsers();
        } catch (err) {
          DineManagerApp.showToast(err.message, 'danger');
        } finally {
          $btn.prop('disabled', false);
        }
      });

      renderUsers();
    });
  </script>
</body>
</html>

