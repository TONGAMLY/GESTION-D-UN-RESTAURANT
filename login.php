<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Connexion — DineManager</title>
  <meta name="description"
    content="Espace d'authentification sécurisé DineManager - Logiciel de gestion de restaurant professionnel.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap"
    rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    body.dm-login-page {
      margin: 0%;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .video-background {
    position: fixed;          /* sort la vidéo du flux : elle ne pousse plus la carte */
    top: 0; left: 0;
    width: 100%; height: 100%;
    z-index: -2;              /* derrière tout le reste */
    overflow: hidden;
   }

   .video-background video {
    width: 100%; height: 100%;
    object-fit: cover;        /* remplit l'écran sans déformer la vidéo */
   }

   .overlay {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    z-index: -1;              /* par-dessus la vidéo, sous la carte */
    background: linear-gradient(rgba(240, 237, 237, 0.55), rgba(111, 60, 60, 0.55));
   }

    .dm-login-card {
      width: 100%;
      max-width: 440px;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(12 px);
      -webkit-backdrop-filter: blur(15px);
      border: 1px solid var(--dm-border-color);
      border-radius: var(--dm-radius-xl);
      padding: 36px 32px;
      box-shadow: 0 16px 40px rgba(43, 18, 16, 0.08);
      position: relative;
      margin: auto;
    }

    .dm-cloche-anim-container {
      width: 72px;
      height: 72px;
      margin: 0 auto 12px;
      border-radius: 50%;
      background: var(--dm-primary-soft);
      border: 1px solid rgba(212, 91, 52, 0.25);
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: var(--dm-transition);
    }

    .dm-cloche-svg {
      width: 36px;
      height: 36px;
      fill: var(--dm-primary);
      transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    .dm-cloche-anim-container:hover .dm-cloche-svg {
      transform: translateY(-5px) rotate(-8deg);
    }

    .dm-quick-accounts-badge {
      font-size: 0.72rem;
      padding: 5px 10px;
      background: rgba(255, 255, 255, 0.15);
      backdrop-filter: blur(12 px);
      -webkit-backdrop-filter: blur(15px);
      border-radius: var(--dm-radius-pill);
      background: var(--dm-bg-muted);
      color: var(--dm-text-muted);
      border: 1px solid var(--dm-border-color);
      cursor: pointer;
      transition: var(--dm-transition);
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }

    .dm-quick-accounts-badge:hover {
      background: var(--dm-primary-soft);
      color: var(--dm-primary);
      border-color: var(--dm-primary);
    }

    /* Modal Étapes Mot de passe */
    .dm-step-indicator {
      display: flex;
      justify-content: center;
      gap: 8px;
      margin-bottom: 20px;
    }

    .dm-step-dot {
      width: 28px;
      height: 6px;
      border-radius: 4px;
      background: var(--dm-border-color);
      transition: var(--dm-transition);
    }

    .dm-step-dot.active {
      background: var(--dm-primary);
      width: 38px;
    }
  </style>
</head>

<body class="dm-login-page">
 <div class="video-background">
   <video autoplay muted loop playsinline>
     <source src="https://www.shutterstock.com/shutterstock/videos/3853947579/preview/stock-footage-chef-put-grilled-shrimps-on-portion-of-freshly-prepared-healthy-vegetable-salad-on-plate-outdoor.webm" type="video/mp4">
   </video>
 </div>
 <div class="overlay"></div>
  <main class="dm-login-card" id="loginCard">
    <!-- Animation Cloche DineManager -->
    <div class="text-center mb-3">
      <!-- Logo DineManager -->
      <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-login-logo" style="max-height: 48px; border-radius: 6px;">
      <h1 class="h5 fw-bold mt-2 mb-0" style="color: var(--dm-text-main);">DineManager</h1>
      <div class="text-muted small fw-semibold" style="font-size: 0.76rem; letter-spacing: 0.08em; text-transform: uppercase; color: var(--dm-primary) !important;">
        Restaurant gourmand & Art Culinaire
      </div>
    </div>

    <!-- Message d'alerte / erreur -->
    <div id="loginErrorMsg" class="alert alert-danger py-2 px-3 small d-none" role="alert"
      style="border-radius: var(--dm-radius-md); font-size: 0.82rem; border-color: rgba(180,40,23,0.3); background-color: var(--dm-danger-soft); color: var(--dm-danger-text);">
      <i class="bi bi-exclamation-circle me-1"></i>
      <span id="loginErrorText">Identifiants incorrects. Veuillez vérifier vos accès.</span>
    </div>

    <!-- Formulaire de Connexion Principal -->
    <form id="loginForm" novalidate>
      <div class="dm-form-group mb-3">
        <label for="loginEmail" class="dm-label">Adresse e-mail</label>
        <div class="dm-input-group">
          <input type="email" id="loginEmail" class="dm-input pe-5" placeholder="ex: gerant@dinemanager.com" required
            value="gerant@dinemanager.com" autocomplete="username">
          <span class="dm-input-icon text-muted pe-2" style="cursor: default;">
            <i class="bi bi-envelope"></i>
          </span>
        </div>
      </div>

      <div class="dm-form-group mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <label for="loginPassword" class="dm-label mb-0">Mot de passe</label>
          <a href="#" id="forgotPasswordLink" class="small text-decoration-none" style="font-size: 0.80rem; color: var(--dm-primary); font-weight: 500;">
            Mot de passe oublié ?
          </a>
        </div>
        <div class="dm-input-group">
          <input type="password" id="loginPassword" class="dm-input pe-5" placeholder="Entrez votre mot de passe"
            required value="demo1234" autocomplete="current-password">
          <button type="button" id="togglePasswordBtn" class="dm-input-icon border-0 bg-transparent" title="Afficher ou masquer"
            aria-label="Afficher ou masquer le mot de passe">
            <i class="bi bi-eye" id="passwordEyeIcon"></i>
          </button>
        </div>
      </div>

      <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="rememberMeCheck" checked>
          <label class="form-check-label small text-muted" for="rememberMeCheck" style="font-size: 0.82rem;">
            Se souvenir de moi
          </label>
        </div>
        <span class="badge bg-dm-olive-soft text-dm-olive px-2 py-1" style="font-size: 0.72rem; font-weight: 600;">
          <i class="bi bi-shield-check me-1"></i>Accès Sécurisé
        </span>
      </div>

      <button type="submit" class="dm-btn dm-btn-primary w-100 py-2 fs-6 fw-bold" id="loginSubmitBtn">
        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
      </button>
    </form>

    <!-- Raccourcis Profils Démonstration (Discrets pour test rapide) -->
    <div class="border-top pt-3 mt-4 text-center">
      <div class="text-muted small mb-2" style="font-size: 0.72rem;">Profils de test disponibles :</div>
      <div class="d-flex flex-wrap justify-content-center gap-1">
        <button type="button" class="dm-quick-accounts-badge quick-login-btn" data-email="gerant@dinemanager.com" data-role="gerant">
          👨‍💼 Gérant
        </button>
        <button type="button" class="dm-quick-accounts-badge quick-login-btn" data-email="serveur@dinemanager.com" data-role="serveur">
          🤵 Serveur
        </button>
        <button type="button" class="dm-quick-accounts-badge quick-login-btn" data-email="cuisine@dinemanager.com" data-role="cuisinier">
          👨‍🍳 Cuisinier
        </button>
        <button type="button" class="dm-quick-accounts-badge quick-login-btn" data-email="caisse@dinemanager.com" data-role="caissier">
          👩‍💼 Caissière
        </button>
      </div>
    </div>

    <div class="text-center mt-3">
      <a href="index.php" class="text-decoration-none text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Retour à l'accueil public
      </a>
    </div>

  </main>
  <!-- Modal Parcours Récupération de Mot de Passe Multi-Étapes -->
  <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        
        <div class="modal-header dm-modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold" id="forgotModalTitle">Récupération de compte</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body dm-modal-body pt-2">
          
          <!-- Indicateur d'étapes -->
          <div class="dm-step-indicator">
            <div class="dm-step-dot active" id="dotStep1"></div>
            <div class="dm-step-dot" id="dotStep2"></div>
            <div class="dm-step-dot" id="dotStep3"></div>
            <div class="dm-step-dot" id="dotStep4"></div>
          </div>
         
        </div>

      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function () {
      const $pwdInput = $('#loginPassword');
      const $eyeIcon = $('#passwordEyeIcon');
      const $errorBox = $('#loginErrorMsg');
      const $errorText = $('#loginErrorText');

      // Afficher / Masquer mot de passe
      $('#togglePasswordBtn').on('click', function (e) {
        e.preventDefault();
        const currentType = $pwdInput.attr('type');
        if (currentType === 'password') {
          $pwdInput.attr('type', 'text');
          $eyeIcon.removeClass('bi-eye').addClass('bi-eye-slash');
        } else {
          $pwdInput.attr('type', 'password');
          $eyeIcon.removeClass('bi-eye-slash').addClass('bi-eye');
        }
      });

      // Remplissage rapide de test pour les profils
      $('.quick-login-btn').on('click', function () {
        const email = $(this).data('email');
        $('#loginEmail').val(email);
        $pwdInput.val('demo1234');
        $errorBox.addClass('d-none');

        // Animation cloche au clic
        $('#clocheContainer svg').css({ transform: 'translateY(-10px) rotate(8deg)' });
        setTimeout(() => $('#clocheContainer svg').css({ transform: 'translateY(0) rotate(0deg)' }), 300);
      });

      // Soumission formulaire de connexion
      $('#loginForm').on('submit', function (e) {
        e.preventDefault();
        $errorBox.addClass('d-none');
        const email = $('#loginEmail').val().trim();
        const pwd = $pwdInput.val().trim();

        if (!email || !pwd) {
          $errorText.text('Veuillez renseigner votre e-mail et votre mot de passe.');
          $errorBox.removeClass('d-none');
          return;
        }

        // Feedback bouton
        const $btn = $('#loginSubmitBtn');
        const originalBtnHtml = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Connexion sécurisée en cours...').prop('disabled', true);

        // Appel à l'API PHP d'authentification MySQL XAMPP
        $.ajax({
          url: 'api/auth.php?action=login',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ email: email, password: pwd }),
          success: function (resp) {
            if (resp.success && resp.user) {
              window.dmStore.setAuthUser(resp.user);
              window.dmStore.setCurrentRole(resp.user.role);
              window.location.href = resp.redirect || (resp.user.role + '.php');
            } else {
              $errorText.text(resp.error || 'Erreur lors de la connexion.');
              $errorBox.removeClass('d-none');
              $btn.html(originalBtnHtml).prop('disabled', false);
            }
          },
          error: function (xhr) {
            let errorMsg = 'Identifiants incorrects. Veuillez vérifier vos accès.';
            if (xhr.responseJSON && xhr.responseJSON.error) {
              errorMsg = xhr.responseJSON.error;
            }
            $errorText.html(errorMsg);
            $errorBox.removeClass('d-none');
            $btn.html(originalBtnHtml).prop('disabled', false);
          }
        });   
      });     
    });       
  </script>
</body>

</html>
git add;
git commit;
git push;
