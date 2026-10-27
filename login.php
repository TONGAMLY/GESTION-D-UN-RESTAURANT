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

          <!-- ÉTAPE 1 : Saisie de l'adresse e-mail ou téléphone -->
          <div id="forgotStep1">
            <p class="text-muted small mb-3">
              Renseignez votre adresse e-mail professionnelle ou votre numéro de téléphone pour recevoir un code temporaire de sécurité.
            </p>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="forgotIdentifier">E-mail ou Téléphone</label>
              <div class="dm-input-group">
                <input type="text" id="forgotIdentifier" class="dm-input" placeholder="ex: gerant@dinemanager.com ou +237..." value="gerant@dinemanager.com">
                <span class="dm-input-icon text-muted pe-2"><i class="bi bi-person-badge"></i></span>
              </div>
            </div>
            <div id="forgotError1" class="alert alert-danger py-2 small d-none"></div>
            <div class="text-end">
              <button type="button" class="dm-btn dm-btn-primary w-100" id="btnForgotNext1">
                Vérifier le compte <i class="bi bi-arrow-right ms-1"></i>
              </button>
            </div>
          </div>

          <!-- ÉTAPE 2 : Choix du canal d'envoi du code -->
          <div id="forgotStep2" class="d-none">
            <p class="text-muted small mb-3">
              Un compte actif a été identifié. Choisissez le moyen de réception pour le code de sécurité à 6 chiffres :
            </p>
            
            <div class="list-group mb-3">
              <label class="list-group-item d-flex gap-3 align-items-center p-3 border rounded mb-2">
                <input class="form-check-input flex-shrink-0" type="radio" name="resetChannel" id="channelEmail" value="email" checked>
                <div>
                  <div class="fw-bold" style="font-size: 0.88rem;"><i class="bi bi-envelope me-2 text-primary"></i>Par e-mail professionnel</div>
                  <small class="text-muted" id="maskedEmailDisplay">g***@dinemanager.com</small>
                </div>
              </label>

              <label class="list-group-item d-flex gap-3 align-items-center p-3 border rounded">
                <input class="form-check-input flex-shrink-0" type="radio" name="resetChannel" id="channelSms" value="sms">
                <div>
                  <div class="fw-bold" style="font-size: 0.88rem;"><i class="bi bi-chat-dots me-2 text-success"></i>Par SMS (Téléphone enregistré)</div>
                  <small class="text-muted" id="maskedPhoneDisplay">+237 6** ** 11 22</small>
                </div>
              </label>
            </div>

            <div class="d-flex justify-content-between">
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnForgotBack1">Précédent</button>
              <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnForgotNext2">
                Envoyer le code <i class="bi bi-send ms-1"></i>
              </button>
            </div>
          </div>

          <!-- ÉTAPE 3 : Saisie du code à 6 chiffres -->
          <div id="forgotStep3" class="d-none">
            <div class="alert alert-info py-2 px-3 small mb-3">
              <i class="bi bi-shield-check me-1"></i>
              Code à 6 chiffres expédié. Pour la démo, utilisez le code : <strong>123456</strong>.
            </div>
            <div class="dm-form-group mb-3 text-center">
              <label class="dm-label mb-2" for="resetCodeInput">Saisissez le code de vérification</label>
              <input type="text" id="resetCodeInput" class="form-control form-control-lg text-center font-monospace fw-bold letter-spacing-2"
                maxlength="6" placeholder="000000" style="letter-spacing: 0.4em; font-size: 1.4rem;">
              <small class="text-muted d-block mt-2" id="timerResetCode">Code valide pendant 10 minutes (3 tentatives max)</small>
            </div>
            <div id="forgotError3" class="alert alert-danger py-2 small d-none"></div>
            <div class="d-flex justify-content-between">
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnForgotBack2">Précédent</button>
              <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnForgotNext3">
                Valider le code <i class="bi bi-check-lg ms-1"></i>
              </button>
            </div>
          </div>

          <!-- ÉTAPE 4 : Nouveau mot de passe -->
          <div id="forgotStep4" class="d-none">
            <p class="text-muted small mb-3">
              Code validé avec succès. Vous pouvez maintenant définir un nouveau mot de passe sécurisé.
            </p>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="newPasswordInput">Nouveau mot de passe</label>
              <input type="password" id="newPasswordInput" class="dm-input" placeholder="Au moins 6 caractères" minlength="6">
            </div>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="confirmPasswordInput">Confirmer le nouveau mot de passe</label>
              <input type="password" id="confirmPasswordInput" class="dm-input" placeholder="Retapez le mot de passe">
            </div>
            <div id="forgotError4" class="alert alert-danger py-2 small d-none"></div>
            <button type="button" class="dm-btn dm-btn-primary w-100" id="btnForgotFinish">
              <i class="bi bi-lock-fill me-1"></i>Enregistrer le nouveau mot de passe
            </button>
          </div>

          <!-- ÉTAPE 5 : Succès -->
          <div id="forgotStep5" class="d-none text-center py-3">
            <div class="mb-3">
              <i class="bi bi-check-circle-fill text-success" style="font-size: 3.2rem;"></i>
            </div>
            <h4 class="h5 fw-bold mb-2">Mot de passe réinitialisé !</h4>
            <p class="text-muted small mb-4">
              Votre nouveau mot de passe est immédiatement actif. Vous pouvez vous reconnecter à votre espace de travail.
            </p>
            <button type="button" class="dm-btn dm-btn-primary w-100" data-bs-dismiss="modal" id="btnReturnToLogin">
              Retourner à la connexion
            </button>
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

      // --- PARCOURS MULTI-ÉTAPES "MOT DE PASSE OUBLIÉ" CONNECTÉ À MYSQL ---
      let resetUserId = 0;
      let resetToken = '';
      const forgotModal = new bootstrap.Modal(document.getElementById('forgotPasswordModal'));

      $('#forgotPasswordLink').on('click', function (e) {
        e.preventDefault();
        $('#forgotStep1').removeClass('d-none');
        $('#forgotStep2, #forgotStep3, #forgotStep4, #forgotStep5').addClass('d-none');
        $('.dm-step-dot').removeClass('active');
        $('#dotStep1').addClass('active');
        $('#forgotError1, #forgotError3, #forgotError4').addClass('d-none');
        $('#forgotIdentifier').val($('#loginEmail').val() || 'gerant@dinemanager.com');
        forgotModal.show();
      });

      // Étape 1 -> Étape 2 (Vérification compte en BDD MySQL)
      $('#btnForgotNext1').on('click', function () {
        const idVal = $('#forgotIdentifier').val().trim();
        if (!idVal) {
          $('#forgotError1').text('Veuillez renseigner un identifiant valide.').removeClass('d-none');
          return;
        }

        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Vérification...').prop('disabled', true);
        $('#forgotError1').addClass('d-none');

        $.ajax({
          url: 'api/auth.php?action=forgot_verify_account',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ identifier: idVal }),
          success: function(resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success && resp.data) {
              resetUserId = resp.data.user_id;
              $('#maskedEmailDisplay').text(resp.data.masked_email || idVal);
              $('#maskedPhoneDisplay').text(resp.data.has_phone ? 'Téléphone enregistré (+237 ...)' : 'Non configuré');
              if (!resp.data.has_phone) {
                $('#channelSms').prop('disabled', true);
                $('#channelEmail').prop('checked', true);
              } else {
                $('#channelSms').prop('disabled', false);
              }

              $('#forgotStep1').addClass('d-none');
              $('#forgotStep2').removeClass('d-none');
              $('#dotStep2').addClass('active');
            } else {
              $('#forgotError1').text(resp.error || 'Identifiant introuvable.').removeClass('d-none');
            }
          },
          error: function(xhr) {
            $btn.html(orig).prop('disabled', false);
            let msg = 'Identifiant introuvable en base de données.';
            if (xhr.responseJSON && xhr.responseJSON.error) msg = xhr.responseJSON.error;
            $('#forgotError1').text(msg).removeClass('d-none');
          }
        });
      });

      $('#btnForgotBack1').on('click', () => {
        $('#forgotStep2').addClass('d-none');
        $('#forgotStep1').removeClass('d-none');
        $('#dotStep2').removeClass('active');
      });

      // Étape 2 -> Étape 3 (Génération et envoi du code à 6 chiffres)
      $('#btnForgotNext2').on('click', function () {
        const channel = $('input[name="resetChannel"]:checked').val() || 'email';
        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Génération du code...').prop('disabled', true);

        $.ajax({
          url: 'api/auth.php?action=forgot_send_code',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ user_id: resetUserId, channel: channel }),
          success: function(resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success && resp.data) {
              const codeDemo = resp.data.code_demo;
              $('#forgotStep3 .alert-info').html(
                `<i class="bi bi-shield-check me-1"></i>Code à 6 chiffres expédié par <strong>${channel.toUpperCase()}</strong> à <em>${resp.data.destination}</em>.<br>` +
                `Code de vérification actif : <strong style="font-size: 1.15rem; color: #D45B34;">${codeDemo}</strong>`
              );
              $('#forgotStep2').addClass('d-none');
              $('#forgotStep3').removeClass('d-none');
              $('#dotStep3').addClass('active');
              $('#resetCodeInput').val(codeDemo).focus();
              DineManagerApp.showToast(`Code temporaire généré (${codeDemo})`, 'info');
            }
          },
          error: function(xhr) {
            $btn.html(orig).prop('disabled', false);
            let msg = 'Erreur lors de la génération du code.';
            if (xhr.responseJSON && xhr.responseJSON.error) msg = xhr.responseJSON.error;
            DineManagerApp.showToast(msg, 'error');
          }
        });
      });

      $('#btnForgotBack2').on('click', () => {
        $('#forgotStep3').addClass('d-none');
        $('#forgotStep2').removeClass('d-none');
        $('#dotStep3').removeClass('active');
      });

      // Étape 3 -> Étape 4 (Validation du code dans recuperation_mdp)
      $('#btnForgotNext3').on('click', function () {
        const code = $('#resetCodeInput').val().trim();
        if (!code || code.length !== 6) {
          $('#forgotError3').text('Veuillez entrer le code à 6 chiffres.').removeClass('d-none');
          return;
        }

        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Validation...').prop('disabled', true);
        $('#forgotError3').addClass('d-none');

        $.ajax({
          url: 'api/auth.php?action=forgot_verify_code',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ user_id: resetUserId, code: code }),
          success: function(resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success && resp.data) {
              resetToken = resp.data.reset_token;
              $('#forgotStep3').addClass('d-none');
              $('#forgotStep4').removeClass('d-none');
              $('#dotStep4').addClass('active');
            } else {
              $('#forgotError3').text(resp.error || 'Code invalide.').removeClass('d-none');
            }
          },
          error: function(xhr) {
            $btn.html(orig).prop('disabled', false);
            let msg = 'Code incorrect ou expiré.';
            if (xhr.responseJSON && xhr.responseJSON.error) msg = xhr.responseJSON.error;
            $('#forgotError3').text(msg).removeClass('d-none');
          }
        });
      });

      // Étape 4 -> Étape 5 (Mise à jour du mot de passe dans MySQL utilisateur)
      $('#btnForgotFinish').on('click', function () {
        const p1 = $('#newPasswordInput').val().trim();
        const p2 = $('#confirmPasswordInput').val().trim();

        if (p1.length < 6) {
          $('#forgotError4').text('Le mot de passe doit contenir au moins 6 caractères.').removeClass('d-none');
          return;
        }
        if (p1 !== p2) {
          $('#forgotError4').text('Les mots de passe ne correspondent pas.').removeClass('d-none');
          return;
        }

        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Enregistrement en BDD...').prop('disabled', true);
        $('#forgotError4').addClass('d-none');

        $.ajax({
          url: 'api/auth.php?action=forgot_reset_password',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({
            user_id: resetUserId,
            reset_token: resetToken,
            new_password: p1
          }),
          success: function(resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success) {
              $('#forgotStep4').addClass('d-none');
              $('#forgotStep5').removeClass('d-none');
              $pwdInput.val(p1);
              DineManagerApp.showToast('Mot de passe mis à jour dans la base de données !', 'success');
            } else {
              $('#forgotError4').text(resp.error || 'Erreur lors de la modification.').removeClass('d-none');
            }
          },
          error: function(xhr) {
            $btn.html(orig).prop('disabled', false);
            let msg = 'Erreur lors de la réinitialisation.';
            if (xhr.responseJSON && xhr.responseJSON.error) msg = xhr.responseJSON.error;
            $('#forgotError4').text(msg).removeClass('d-none');
          }
        });
      });
    });
  </script>
</body>

</html>

