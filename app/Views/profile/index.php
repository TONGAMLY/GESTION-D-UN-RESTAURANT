<?php
// Authentification vérifiée par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();

$homeMap = [
    'gerant'    => 'gerant',
    'serveur'   => 'serveur',
    'cuisinier' => 'cuisine',
    'caissier'  => 'caisse',
];
$homeUrl = $homeMap[$authUser['role']] ?? 'login';
$roleLabels = ['gerant' => 'Gérant', 'serveur' => 'Serveur', 'cuisinier' => 'Cuisinier', 'caissier' => 'Caissier'];
$roleLabel = $roleLabels[$authUser['role']] ?? $authUser['role'];
$defaultAvatars = ['gerant' => '👨‍💼', 'cuisinier' => '👨‍🍳', 'caissier' => '👩‍💼', 'serveur' => '🤵'];
$avatar = trim((string)($authUser['avatar'] ?? ''));
if ($avatar === '' || preg_match('/[\x{0020}-\x{024F}]/u', $avatar) || !preg_match('//u', $avatar)) {
    $avatar = $defaultAvatars[$authUser['role']] ?? '👤';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mon Profil — DineManager</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
</head>
<body>

  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <a href="<?= htmlspecialchars($homeUrl) ?>" class="dm-btn dm-btn-secondary dm-btn-sm">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <a href="<?= htmlspecialchars($homeUrl) ?>" class="dm-brand-wrapper">
          <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
          <div>
            <h1 class="dm-brand-title">DineManager</h1>
            <p class="dm-brand-subtitle">Mon Profil</p>
          </div>
        </a>
      </div>
      <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>
  </header>

  <main class="container py-4" style="max-width: 760px;">
    <div class="dm-card p-4">
      <form id="profileForm" autocomplete="off">
        <input type="hidden" id="photoData">

        <div class="d-flex align-items-center gap-3 mb-4">
          <div>
            <img id="photoPreview" src="" alt="Photo" class="rounded-circle border shadow-sm" style="width: 80px; height: 80px; object-fit: cover; display: none;">
            <span id="emojiPlaceholder" class="d-inline-block" style="font-size: 3.2rem; line-height: 1;"><?= htmlspecialchars($avatar) ?></span>
          </div>
          <div class="flex-grow-1">
            <h2 class="h5 fw-bold mb-1" id="profileTitle"><?= htmlspecialchars($authUser['nom_complet']) ?></h2>
            <span class="badge bg-dm-primary-soft text-dm-primary"><?= htmlspecialchars($roleLabel) ?></span>
            <div class="mt-2" id="photoActions">
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnBrowsePhoto">
                <i class="bi bi-camera me-1"></i>Changer ma photo
              </button>
              <input type="file" id="photoFile" accept="image/*" class="d-none">
            </div>
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-6">
            <label class="dm-label" for="nameInput">Nom complet</label>
            <input type="text" class="dm-input" id="nameInput" required maxlength="160">
          </div>
          <div class="col-12 col-md-6">
            <label class="dm-label" for="phoneInput">Téléphone</label>
            <input type="text" class="dm-input" id="phoneInput" maxlength="30" placeholder="+237 6XX XX XX XX">
          </div>
        </div>

        <div class="mb-3">
          <label class="dm-label" for="emailInput">Adresse e-mail professionnelle</label>
          <input type="email" class="dm-input" id="emailInput" readonly>
          <div class="small text-muted mt-1" id="emailHelp" style="font-size: 0.75rem;">
            Cette adresse est votre identifiant de connexion : elle est attribuée par le gérant et ne peut pas être modifiée ici.
          </div>
        </div>

        <hr class="my-4">
        <h3 class="h6 fw-bold mb-3"><i class="bi bi-shield-lock me-1"></i>Changer mon mot de passe</h3>

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-4">
            <label class="dm-label" for="currentPassword">Mot de passe actuel</label>
            <input type="password" class="dm-input" id="currentPassword" autocomplete="current-password">
          </div>
          <div class="col-12 col-md-4">
            <label class="dm-label" for="newPassword">Nouveau mot de passe</label>
            <input type="password" class="dm-input" id="newPassword" autocomplete="new-password" placeholder="8 caractères min.">
          </div>
          <div class="col-12 col-md-4">
            <label class="dm-label" for="confirmPassword">Confirmer</label>
            <input type="password" class="dm-input" id="confirmPassword" autocomplete="new-password">
          </div>
        </div>
        <div class="small text-muted mb-4">Laissez ces champs vides pour conserver votre mot de passe. Au moins 8 caractères, avec des lettres et des chiffres.</div>

        <div class="d-flex justify-content-end gap-2">
          <a href="<?= htmlspecialchars($homeUrl) ?>" class="dm-btn dm-btn-secondary dm-btn-sm">Annuler</a>
          <button type="submit" class="dm-btn dm-btn-primary dm-btn-sm" id="btnSaveProfile">
            <i class="bi bi-save me-1"></i>Enregistrer
          </button>
        </div>
      </form>
    </div>
  </main>
  <?php include dirname(__DIR__) . '/partials/bottom-nav.php'; ?>


  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let photoReady = true;

      function toast(msg, type) {
        if (window.DineManagerApp && DineManagerApp.showToast) DineManagerApp.showToast(msg, type);
        else alert(msg);
      }

      async function api(action, body) {
        const opts = { headers: { 'Accept': 'application/json' } };
        if (body) {
          opts.method = 'POST';
          opts.headers['Content-Type'] = 'application/json';
          opts.body = JSON.stringify(body);
        }
        const resp = await fetch('api/users.php?action=' + action, opts);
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

      function showPhoto(src) {
        if (src) {
          $('#photoPreview').attr('src', src).show();
          $('#emojiPlaceholder').hide();
        }
      }

      async function loadProfile() {
        try {
          const data = await api('me');
          const u = data.user;
          photoReady = data.photoReady !== false;
          $('#nameInput').val(u.name);
          $('#emailInput').val(u.email);
          $('#phoneInput').val(u.phone || '');
          $('#profileTitle').text(u.name);
          if (u.photo) showPhoto(u.photo);
          if (!photoReady) $('#photoActions').hide();
        } catch (e) {
          toast(e.message, 'danger');
        }
      }

      $('#btnBrowsePhoto').on('click', function() { $('#photoFile').click(); });
      $('#photoFile').on('change', function(e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(evt) {
          const img = new Image();
          img.onload = function() {
            const ratio = Math.min(1, 256 / Math.max(img.width, img.height));
            const c = document.createElement('canvas');
            c.width = Math.round(img.width * ratio);
            c.height = Math.round(img.height * ratio);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            const dataUrl = c.toDataURL('image/jpeg', 0.85);
            $('#photoData').val(dataUrl);
            showPhoto(dataUrl);
          };
          img.onerror = function() { toast('Image illisible.', 'danger'); };
          img.src = evt.target.result;
        };
        reader.readAsDataURL(file);
      });

      $('#profileForm').on('submit', async function(e) {
        e.preventDefault();
        const newPwd = $('#newPassword').val();
        if (newPwd !== $('#confirmPassword').val()) {
          toast('La confirmation ne correspond pas au nouveau mot de passe.', 'danger');
          return;
        }
        const $btn = $('#btnSaveProfile');
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Enregistrement...').prop('disabled', true);
        try {
          const res = await api('update_profile', {
            name: $('#nameInput').val().trim(),
            phone: $('#phoneInput').val().trim(),
            photo: $('#photoData').val() || null,
            current_password: $('#currentPassword').val(),
            new_password: newPwd
          });
          toast(res.message || 'Profil mis à jour.', 'success');
          $('#currentPassword, #newPassword, #confirmPassword').val('');
          $('#photoData').val('');
          loadProfile();
        } catch (err) {
          toast(err.message, 'danger');
        } finally {
          $btn.html(orig).prop('disabled', false);
        }
      });

      loadProfile();
    });
  </script>
</body>
</html>
