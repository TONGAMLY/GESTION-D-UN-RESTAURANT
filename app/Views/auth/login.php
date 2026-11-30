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
    background: #2b1210 url('assets/img/chef_cooking_hero.jpg') center / cover no-repeat;   /* image de secours */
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
      backdrop-filter: blur(15px);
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
      backdrop-filter: blur(15px);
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
   <video data-bg-video autoplay muted loop playsinline preload="auto" poster="assets/img/chef_cooking_hero.jpg">
     <source src="assets/video/cuisine.mp4" type="video/mp4">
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
        <button type="button" class="dm-quick-accounts-badge quick-login-btn" data-email="bar@dinemanager.com" data-role="barman">
          🍹 Barman
        </button>
      </div>
    </div>

    <div class="text-center mt-3">
      <a href="index" class="text-decoration-none text-muted small">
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
              Renseignez votre adresse e-mail professionnelle ou votre numéro de téléphone
              pour recevoir un code temporaire de sécurité.
            </p>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="forgotIdentifier">E-mail ou Téléphone</label>
              <div class="dm-input-group">
                <input type="text" id="forgotIdentifier" class="dm-input"
                       placeholder="ex: votre.email@exemple.com ou +237...">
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
              Un compte actif a été identifié. Cliquez sur "Envoyer le code" pour recevoir
              votre code de sécurité à 6 chiffres par e-mail.
            </p>

            <div class="list-group mb-3">
              <!-- Canal e-mail uniquement (SMS non disponible) -->
              <label class="list-group-item d-flex gap-3 align-items-center p-3 border rounded mb-2">
                <input class="form-check-input flex-shrink-0" type="radio"
                       name="resetChannel" id="channelEmail" value="email" checked>
                <div>
                  <div class="fw-bold" style="font-size: 0.88rem;">
                    <i class="bi bi-envelope me-2 text-primary"></i>Par e-mail professionnel
                  </div>
                  <small class="text-muted" id="maskedEmailDisplay">chargement…</small>
                </div>
              </label>

              <!-- SMS désactivé : canal non disponible -->
              <label class="list-group-item d-flex gap-3 align-items-center p-3 border rounded opacity-50"
                     title="Canal SMS non disponible pour le moment">
                <input class="form-check-input flex-shrink-0" type="radio"
                       name="resetChannel" id="channelSms" value="sms" disabled>
                <div>
                  <div class="fw-bold" style="font-size: 0.88rem;">
                    <i class="bi bi-chat-dots me-2 text-secondary"></i>Par SMS
                    <span class="badge bg-secondary ms-2" style="font-size: 0.68rem;">Indisponible</span>
                  </div>
                  <small class="text-muted">Service SMS non activé</small>
                </div>
              </label>
            </div>

            <div id="forgotError2" class="alert alert-danger py-2 small d-none"></div>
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
              Un code à 6 chiffres a été envoyé à votre adresse e-mail. Vérifiez également
              vos courriers indésirables (spam).
            </div>
            <div class="dm-form-group mb-3 text-center">
              <label class="dm-label mb-2" for="resetCodeInput">Saisissez le code de vérification</label>
              <input type="text" id="resetCodeInput"
                     class="form-control form-control-lg text-center font-monospace fw-bold"
                     maxlength="6" placeholder="000000"
                     style="letter-spacing: 0.4em; font-size: 1.4rem;" inputmode="numeric" autocomplete="one-time-code">
              <small class="text-muted d-block mt-2" id="timerResetCode">
                Code valide pendant 15 minutes (3 tentatives max)
              </small>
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
              Code validé avec succès. Définissez maintenant votre nouveau mot de passe sécurisé.
            </p>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="newPasswordInput">Nouveau mot de passe</label>
              <input type="password" id="newPasswordInput" class="dm-input"
                     placeholder="Au moins 6 caractères" minlength="6" autocomplete="new-password">
            </div>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="confirmPasswordInput">Confirmer le nouveau mot de passe</label>
              <input type="password" id="confirmPasswordInput" class="dm-input"
                     placeholder="Retapez le mot de passe" autocomplete="new-password">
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
              Votre nouveau mot de passe est immédiatement actif.
              Vous pouvez vous reconnecter à votre espace de travail.
            </p>
            <button type="button" class="dm-btn dm-btn-primary w-100"
                    data-bs-dismiss="modal" id="btnReturnToLogin">
              Retourner à la connexion
            </button>
          </div>

        </div>
      </div>
    </div>
  </div>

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
          url: 'api/auth?action=login',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ email: email, password: pwd }),
          success: function (resp) {
            if (resp.success && resp.user) {
              if (window.dmStore && typeof window.dmStore.setAuthUser === 'function') {
                try {
                  window.dmStore.setAuthUser(resp.user);
                  window.dmStore.setCurrentRole(resp.user.role);
                } catch (e) {}
              }
              const roleDefaults = { gerant: 'gerant', serveur: 'service', cuisinier: 'cuisine', barman: 'bar' };
              const target = resp.redirect || roleDefaults[resp.user.role] || 'login';
              const base = window.DM_BASE_URL || '/';
              window.location.href = target.startsWith('/') ? target : (base + target);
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

      // ═══════════════════════════════════════════════════════════════════════════
      // PARCOURS MOT DE PASSE OUBLIÉ — Logique jQuery complète
      // ═══════════════════════════════════════════════════════════════════════════

      // État partagé entre les étapes
      const forgotState = {
        userId:     null,
        resetToken: null,
      };

      // ── Helpers ──────────────────────────────────────────────────────────────

      /**
       * Affiche une étape et met à jour les points d'avancement.
       * @param {number} step  Numéro de l'étape (1–5)
       */
      function showForgotStep(step) {
        for (let i = 1; i <= 5; i++) {
          $('#forgotStep' + i).addClass('d-none');
        }
        $('#forgotStep' + step).removeClass('d-none');

        // Mise à jour des points (les étapes 1–4 ont chacune un point)
        for (let i = 1; i <= 4; i++) {
          const $dot = $('#dotStep' + i);
          $dot.toggleClass('active', i <= step);
        }
      }

      /**
       * Affiche une erreur dans la zone d'alerte de l'étape courante.
       * @param {string} msg   Message d'erreur
       * @param {number} step  Numéro de l'étape (1–4)
       */
      function showForgotError(msg, step) {
        const $box = $('#forgotError' + step);
        $box.html('<i class="bi bi-exclamation-circle me-1"></i>' + msg).removeClass('d-none');
      }

      /**
       * Cache l'erreur d'une étape.
       */
      function clearForgotError(step) {
        $('#forgotError' + step).addClass('d-none').empty();
      }

      /**
       * Désactive un bouton et affiche un spinner.
       * @returns {string} HTML d'origine pour restauration ultérieure
       */
      function setBtnLoading($btn, label) {
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>' + label)
            .prop('disabled', true);
        return orig;
      }

      // ── Ouverture du modal ───────────────────────────────────────────────────

      $('#forgotPasswordLink').on('click', function (e) {
        e.preventDefault();
        // Réinitialiser l'état et afficher l'étape 1
        forgotState.userId     = null;
        forgotState.resetToken = null;
        $('#forgotIdentifier').val('');
        $('#resetCodeInput').val('');
        $('#newPasswordInput').val('');
        $('#confirmPasswordInput').val('');
        for (let i = 1; i <= 4; i++) clearForgotError(i);
        showForgotStep(1);
        const modal = new bootstrap.Modal(document.getElementById('forgotPasswordModal'));
        modal.show();
      });

      // Réinitialiser aussi si on ferme et rouvre le modal
      $('#forgotPasswordModal').on('hidden.bs.modal', function () {
        forgotState.userId     = null;
        forgotState.resetToken = null;
      });

      // ── ÉTAPE 1 → 2 : Vérifier le compte ────────────────────────────────────

      $('#btnForgotNext1').on('click', function () {
        clearForgotError(1);
        const identifier = $('#forgotIdentifier').val().trim();
        if (!identifier) {
          showForgotError('Veuillez renseigner votre adresse e-mail ou numéro de téléphone.', 1);
          return;
        }

        const $btn = $(this);
        const orig = setBtnLoading($btn, 'Vérification…');

        $.ajax({
          url: 'api/auth.php?action=forgot_verify_account',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ identifier: identifier }),
          success: function (resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success) {
              forgotState.userId = resp.user_id;
              $('#maskedEmailDisplay').text(resp.masked_email || '');
              showForgotStep(2);
            } else {
              showForgotError(resp.error || 'Erreur inconnue.', 1);
            }
          },
          error: function (xhr) {
            $btn.html(orig).prop('disabled', false);
            const msg = (xhr.responseJSON && xhr.responseJSON.error)
              ? xhr.responseJSON.error
              : 'Impossible de vérifier le compte. Veuillez réessayer.';
            showForgotError(msg, 1);
          }
        });
      });

      // ── ÉTAPE 2 : Retour vers étape 1 ───────────────────────────────────────

      $('#btnForgotBack1').on('click', function () {
        clearForgotError(2);
        showForgotStep(1);
      });

      // ── ÉTAPE 2 → 3 : Envoyer le code ───────────────────────────────────────

      $('#btnForgotNext2').on('click', function () {
        clearForgotError(2);
        if (!forgotState.userId) {
          showForgotError('Session expirée. Veuillez recommencer.', 2);
          showForgotStep(1);
          return;
        }

        const $btn = $(this);
        const orig = setBtnLoading($btn, 'Envoi en cours…');

        $.ajax({
          url: 'api/auth.php?action=forgot_send_code',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ user_id: forgotState.userId, channel: 'email' }),
          success: function (resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success) {
              showForgotStep(3);
            } else {
              showForgotError(resp.error || 'Erreur lors de l\'envoi.', 2);
            }
          },
          error: function (xhr) {
            $btn.html(orig).prop('disabled', false);
            const msg = (xhr.responseJSON && xhr.responseJSON.error)
              ? xhr.responseJSON.error
              : 'Échec de l\'envoi du code. Veuillez réessayer.';
            showForgotError(msg, 2);
          }
        });
      });

      // ── ÉTAPE 3 : Retour vers étape 2 ───────────────────────────────────────

      $('#btnForgotBack2').on('click', function () {
        clearForgotError(3);
        showForgotStep(2);
      });

      // Filtrage numérique du champ de code
      $('#resetCodeInput').on('input', function () {
        $(this).val($(this).val().replace(/\D/g, '').slice(0, 6));
      });

      // ── ÉTAPE 3 → 4 : Vérifier le code ──────────────────────────────────────

      $('#btnForgotNext3').on('click', function () {
        clearForgotError(3);
        const code = $('#resetCodeInput').val().trim();
        if (!code || code.length !== 6) {
          showForgotError('Veuillez saisir le code à 6 chiffres reçu par e-mail.', 3);
          return;
        }
        if (!forgotState.userId) {
          showForgotError('Session expirée. Veuillez recommencer.', 3);
          showForgotStep(1);
          return;
        }

        const $btn = $(this);
        const orig = setBtnLoading($btn, 'Validation…');

        $.ajax({
          url: 'api/auth.php?action=forgot_verify_code',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ user_id: forgotState.userId, code: code }),
          success: function (resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success && resp.reset_token) {
              forgotState.resetToken = resp.reset_token;
              showForgotStep(4);
            } else {
              showForgotError(resp.error || 'Code incorrect.', 3);
            }
          },
          error: function (xhr) {
            $btn.html(orig).prop('disabled', false);
            const msg = (xhr.responseJSON && xhr.responseJSON.error)
              ? xhr.responseJSON.error
              : 'Erreur lors de la vérification du code.';
            showForgotError(msg, 3);
          }
        });
      });

      // ── ÉTAPE 4 → 5 : Enregistrer le nouveau mot de passe ───────────────────

      $('#btnForgotFinish').on('click', function () {
        clearForgotError(4);
        const newPwd     = $('#newPasswordInput').val();
        const confirmPwd = $('#confirmPasswordInput').val();

        if (!newPwd || newPwd.length < 6) {
          showForgotError('Le mot de passe doit comporter au moins 6 caractères.', 4);
          return;
        }
        if (newPwd !== confirmPwd) {
          showForgotError('Les deux mots de passe ne correspondent pas.', 4);
          return;
        }
        if (!forgotState.userId || !forgotState.resetToken) {
          showForgotError('Session expirée. Veuillez recommencer le parcours.', 4);
          showForgotStep(1);
          return;
        }

        const $btn = $(this);
        const orig = setBtnLoading($btn, 'Enregistrement…');

        $.ajax({
          url: 'api/auth.php?action=forgot_reset_password',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({
            user_id:      forgotState.userId,
            reset_token:  forgotState.resetToken,
            new_password: newPwd
          }),
          success: function (resp) {
            $btn.html(orig).prop('disabled', false);
            if (resp.success) {
              forgotState.userId     = null;
              forgotState.resetToken = null;
              showForgotStep(5);
            } else {
              showForgotError(resp.error || 'Erreur lors de la modification.', 4);
            }
          },
          error: function (xhr) {
            $btn.html(orig).prop('disabled', false);
            const msg = (xhr.responseJSON && xhr.responseJSON.error)
              ? xhr.responseJSON.error
              : 'Impossible d\'enregistrer le mot de passe. Veuillez réessayer.';
            showForgotError(msg, 4);
          }
        });
      });

    });       
  </script>

  <script>
    // Vidéo d'ambiance : lecture robuste sur téléphone / tablette (iOS, Android, économie d'énergie)
    (function () {
      var videos = document.querySelectorAll('video[data-bg-video]');
      videos.forEach(function (v) {
        v.muted = true; v.defaultMuted = true; v.setAttribute('muted', ''); v.setAttribute('playsinline', '');
        var tryPlay = function () { var p = v.play(); if (p && p.catch) p.catch(function () {}); };
        tryPlay();
        v.addEventListener('canplay', tryPlay, { once: true });
        // Certains navigateurs mobiles n'autorisent la lecture qu'après un premier geste de l'utilisateur
        ['touchstart', 'click', 'scroll'].forEach(function (evt) {
          window.addEventListener(evt, tryPlay, { once: true, passive: true });
        });
        // Si la vidéo est impossible à lire, l'image de fond (poster) reste affichée
        v.addEventListener('error', function () { v.style.display = 'none'; });
      });
    })();
  </script>
</body>

</html>

