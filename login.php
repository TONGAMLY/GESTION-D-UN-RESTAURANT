<?php
require_once __DIR__ . '/includes/auth.php';
if (isset($_GET['logout'])) {
    logout_user();
}

// Nom de l'application (config/config.php + surcharge privée config.local.php)
$cfgFile = __DIR__ . '/config/config.php';
$cfg = file_exists($cfgFile) ? (array) require $cfgFile : [];
$appName = $cfg['app_name'] ?? 'DineManager';
$notice = '';
if (isset($_GET['logout']))  $notice = 'Vous avez été déconnecté en toute sécurité.';
if (isset($_GET['expired'])) $notice = 'Votre session a expiré. Veuillez vous reconnecter.';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Connexion — <?= htmlspecialchars($appName) ?></title>
  <meta name="description" content="Espace d'authentification sécurisé DineManager.">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    body.dm-login-page {
      background: radial-gradient(circle at 50% 30%, #FFFDF9 0%, #F5EFE4 100%);
      min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;
    }
    .dm-login-card {
      width: 100%; max-width: 440px; background: var(--dm-bg-surface);
      border: 1px solid var(--dm-border-color); border-radius: var(--dm-radius-xl);
      padding: 36px 32px; box-shadow: 0 16px 40px rgba(43, 18, 16, 0.08); margin: auto;
    }
    .dm-login-card.shake { animation: dmShake .4s; }
    @keyframes dmShake { 0%,100%{transform:translateX(0)} 20%,60%{transform:translateX(-8px)} 40%,80%{transform:translateX(8px)} }
    .dm-step-indicator { display: flex; justify-content: center; gap: 8px; margin-bottom: 20px; }
    .dm-step-dot { width: 28px; height: 6px; border-radius: 4px; background: var(--dm-border-color); transition: var(--dm-transition); }
    .dm-step-dot.active { background: var(--dm-primary); width: 38px; }
    .dm-pwd-strength { height: 5px; border-radius: 4px; background: var(--dm-border-color); overflow: hidden; margin-top: 6px; }
    .dm-pwd-strength > span { display: block; height: 100%; width: 0; transition: width .25s, background .25s; }
  </style>
</head>

<body class="dm-login-page">

  <main class="dm-login-card" id="loginCard">
    <div class="text-center mb-3">
      <img src="assets/img/dinemanager-logo.jpg" alt="<?= htmlspecialchars($appName) ?>" class="dm-login-logo" style="max-height: 48px; border-radius: 6px;">
      <h1 class="h5 fw-bold mt-2 mb-0" style="color: var(--dm-text-main);"><?= htmlspecialchars($appName) ?></h1>
      <div class="small fw-semibold" style="font-size: .76rem; letter-spacing: .08em; text-transform: uppercase; color: var(--dm-primary);">
        Espace professionnel
      </div>
    </div>

    <?php if ($notice): ?>
      <div class="alert alert-info py-2 px-3 small" role="status">
        <i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <div id="loginErrorMsg" class="alert alert-danger py-2 px-3 small d-none" role="alert"
      style="border-radius: var(--dm-radius-md); font-size: .82rem; border-color: rgba(180,40,23,.3); background-color: var(--dm-danger-soft); color: var(--dm-danger-text);">
      <i class="bi bi-exclamation-circle me-1"></i><span id="loginErrorText"></span>
    </div>

    <form id="loginForm" novalidate>
      <div class="dm-form-group mb-3">
        <label for="loginEmail" class="dm-label">Adresse e-mail</label>
        <div class="dm-input-group">
          <input type="email" id="loginEmail" class="dm-input pe-5" placeholder="prenom.nom@dinemanager.com" required
            autocomplete="username" autocapitalize="none" spellcheck="false" autofocus>
          <span class="dm-input-icon text-muted pe-2" style="cursor: default;"><i class="bi bi-envelope"></i></span>
        </div>
      </div>

      <div class="dm-form-group mb-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
          <label for="loginPassword" class="dm-label mb-0">Mot de passe</label>
          <a href="#" id="forgotPasswordLink" class="small text-decoration-none" style="font-size: .80rem; color: var(--dm-primary); font-weight: 500;">
            Mot de passe oublié ?
          </a>
        </div>
        <div class="dm-input-group">
          <input type="password" id="loginPassword" class="dm-input pe-5" placeholder="Votre mot de passe" required autocomplete="current-password">
          <button type="button" id="togglePasswordBtn" class="dm-input-icon border-0 bg-transparent" title="Afficher ou masquer" aria-label="Afficher ou masquer le mot de passe">
            <i class="bi bi-eye" id="passwordEyeIcon"></i>
          </button>
        </div>
        <div id="capsWarning" class="small text-warning mt-1 d-none"><i class="bi bi-capslock-fill me-1"></i>Verr. Maj activé</div>
      </div>

      <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" id="rememberMeCheck">
          <label class="form-check-label small text-muted" for="rememberMeCheck" style="font-size: .82rem;">Mémoriser mon e-mail</label>
        </div>
        <span class="badge bg-dm-olive-soft text-dm-olive px-2 py-1" style="font-size: .72rem; font-weight: 600;">
          <i class="bi bi-shield-check me-1"></i>Accès sécurisé
        </span>
      </div>

      <button type="submit" class="dm-btn dm-btn-primary w-100 py-2 fs-6 fw-bold" id="loginSubmitBtn">
        <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
      </button>
    </form>

    <div class="text-center mt-3">
      <a href="index.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left me-1"></i>Retour à l'accueil</a>
    </div>
  </main>

  <!-- Modal récupération de mot de passe -->
  <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold">Récupération de compte</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body pt-2">

          <div class="dm-step-indicator">
            <div class="dm-step-dot active" id="dotStep1"></div>
            <div class="dm-step-dot" id="dotStep2"></div>
            <div class="dm-step-dot" id="dotStep3"></div>
            <div class="dm-step-dot" id="dotStep4"></div>
          </div>

          <div id="forgotStep1">
            <p class="text-muted small mb-3">Renseignez votre e-mail professionnel ou votre numéro de téléphone pour recevoir un code de sécurité.</p>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="forgotIdentifier">E-mail ou téléphone</label>
              <input type="text" id="forgotIdentifier" class="dm-input" placeholder="ex: prenom@dinemanager.com ou +237…" autocomplete="username">
            </div>
            <div id="forgotError1" class="alert alert-danger py-2 small d-none"></div>
            <button type="button" class="dm-btn dm-btn-primary w-100" id="btnForgotNext1">Vérifier le compte <i class="bi bi-arrow-right ms-1"></i></button>
          </div>

          <div id="forgotStep2" class="d-none">
            <p class="text-muted small mb-3">Choisissez comment recevoir le code à 6 chiffres :</p>
            <div class="list-group mb-3">
              <label class="list-group-item d-flex gap-3 align-items-center p-3 border rounded mb-2">
                <input class="form-check-input flex-shrink-0" type="radio" name="resetChannel" id="channelEmail" value="email" checked>
                <div>
                  <div class="fw-bold" style="font-size: .88rem;"><i class="bi bi-envelope me-2 text-primary"></i>Par e-mail</div>
                  <small class="text-muted" id="maskedEmailDisplay"></small>
                </div>
              </label>
              <label class="list-group-item d-flex gap-3 align-items-center p-3 border rounded">
                <input class="form-check-input flex-shrink-0" type="radio" name="resetChannel" id="channelSms" value="sms">
                <div>
                  <div class="fw-bold" style="font-size: .88rem;"><i class="bi bi-chat-dots me-2 text-success"></i>Par SMS</div>
                  <small class="text-muted" id="maskedPhoneDisplay"></small>
                </div>
              </label>
            </div>
            <div class="d-flex justify-content-between">
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnForgotBack1">Précédent</button>
              <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnForgotNext2">Envoyer le code <i class="bi bi-send ms-1"></i></button>
            </div>
          </div>

          <div id="forgotStep3" class="d-none">
            <div class="alert alert-info py-2 px-3 small mb-3" id="forgotCodeInfo"></div>
            <div class="dm-form-group mb-3 text-center">
              <label class="dm-label mb-2" for="resetCodeInput">Code de vérification</label>
              <input type="text" id="resetCodeInput" class="form-control form-control-lg text-center font-monospace fw-bold"
                maxlength="6" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" style="letter-spacing: .4em; font-size: 1.4rem;">
              <small class="text-muted d-block mt-2">Valide 10 minutes (3 tentatives max)</small>
            </div>
            <div id="forgotError3" class="alert alert-danger py-2 small d-none"></div>
            <div class="d-flex justify-content-between">
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnForgotBack2">Précédent</button>
              <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnForgotNext3">Valider <i class="bi bi-check-lg ms-1"></i></button>
            </div>
          </div>

          <div id="forgotStep4" class="d-none">
            <p class="text-muted small mb-3">Code validé. Définissez un nouveau mot de passe.</p>
            <div class="dm-form-group mb-2">
              <label class="dm-label" for="newPasswordInput">Nouveau mot de passe</label>
              <input type="password" id="newPasswordInput" class="dm-input" placeholder="8 caractères minimum" autocomplete="new-password">
              <div class="dm-pwd-strength"><span id="pwdStrengthBar"></span></div>
              <small class="text-muted" id="pwdStrengthText">8 caractères min., avec lettres et chiffres.</small>
            </div>
            <div class="dm-form-group mb-3">
              <label class="dm-label" for="confirmPasswordInput">Confirmer</label>
              <input type="password" id="confirmPasswordInput" class="dm-input" placeholder="Retapez le mot de passe" autocomplete="new-password">
            </div>
            <div id="forgotError4" class="alert alert-danger py-2 small d-none"></div>
            <button type="button" class="dm-btn dm-btn-primary w-100" id="btnForgotFinish"><i class="bi bi-lock-fill me-1"></i>Enregistrer</button>
          </div>

          <div id="forgotStep5" class="d-none text-center py-3">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 3.2rem;"></i>
            <h4 class="h5 fw-bold mt-3 mb-2">Mot de passe réinitialisé ✅</h4>
            <p class="text-muted small mb-4">Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.</p>
            <button type="button" class="dm-btn dm-btn-primary w-100" data-bs-dismiss="modal">Retour à la connexion</button>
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
    $(function () {
      const $email = $('#loginEmail'), $pwd = $('#loginPassword');
      const $errBox = $('#loginErrorMsg'), $errText = $('#loginErrorText');
      const $card = $('#loginCard'), $btn = $('#loginSubmitBtn');
      const btnHtml = $btn.html();
      const MAX_TRIES = 5, LOCK_SECONDS = 30;
      let tries = 0, lockedUntil = 0, lockTimer = null;

      // Mémorisation de l'e-mail uniquement (jamais le mot de passe)
      try {
        const saved = localStorage.getItem('dm_remember_email');
        if (saved) { $email.val(saved); $('#rememberMeCheck').prop('checked', true); $pwd.trigger('focus'); }
      } catch (e) {}

      // Page d'arrivée selon le rôle authentifié par le serveur
      const HOME = { gerant: 'gerant.php', serveur: 'serveur.php', cuisinier: 'cuisine.php', caissier: 'caisse.php' };
      function landingPage(resp) {
        if (resp.redirect && /^[a-z0-9\-]+\.php$/i.test(resp.redirect)) return resp.redirect; // relatif uniquement
        return HOME[resp.user.role] || 'index.php';
      }

      function showError(msg) {
        $errText.text(msg);               // .text() : aucune injection HTML possible
        $errBox.removeClass('d-none');
        $card.removeClass('shake'); void $card[0].offsetWidth; $card.addClass('shake');
      }

      function startLock() {
        lockedUntil = Date.now() + LOCK_SECONDS * 1000;
        $btn.prop('disabled', true);
        clearInterval(lockTimer);
        lockTimer = setInterval(function () {
          const left = Math.ceil((lockedUntil - Date.now()) / 1000);
          if (left <= 0) {
            clearInterval(lockTimer); tries = 0; $btn.html(btnHtml).prop('disabled', false); $errBox.addClass('d-none');
          } else {
            $btn.html('<i class="bi bi-hourglass-split me-2"></i>Réessayer dans ' + left + ' s');
          }
        }, 500);
      }

      $('#togglePasswordBtn').on('click', function (e) {
        e.preventDefault();
        const show = $pwd.attr('type') === 'password';
        $pwd.attr('type', show ? 'text' : 'password');
        $('#passwordEyeIcon').toggleClass('bi-eye', !show).toggleClass('bi-eye-slash', show);
      });

      $pwd.on('keyup keydown', function (e) {
        if (e.originalEvent && e.originalEvent.getModifierState) {
          $('#capsWarning').toggleClass('d-none', !e.originalEvent.getModifierState('CapsLock'));
        }
      });

      $('#loginForm').on('submit', function (e) {
        e.preventDefault();
        if (Date.now() < lockedUntil) return;
        $errBox.addClass('d-none');

        const email = $email.val().trim();
        const pwd = $pwd.val();
        if (!email || !pwd) { showError('Veuillez renseigner votre e-mail et votre mot de passe.'); return; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { showError('Adresse e-mail invalide.'); $email.trigger('focus'); return; }

        $btn.html('<span class="spinner-border spinner-border-sm me-2"></span>Connexion en cours...').prop('disabled', true);

        $.ajax({
          url: 'api/auth.php?action=login',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ email: email, password: pwd }),
          timeout: 15000,
          success: function (resp) {
            if (resp && resp.success && resp.user) {
              try {
                if ($('#rememberMeCheck').is(':checked')) localStorage.setItem('dm_remember_email', email);
                else localStorage.removeItem('dm_remember_email');
              } catch (e) {}
              window.dmStore.setAuthUser(resp.user);
              window.dmStore.setCurrentRole(resp.user.role);
              $btn.html('<i class="bi bi-check-circle-fill me-2"></i>Bienvenue !');
              window.location.href = landingPage(resp);
            } else {
              onFail((resp && resp.error) || 'Erreur lors de la connexion.');
            }
          },
          error: function (xhr, status) {
            if (status === 'timeout' || xhr.status === 0) { $btn.html(btnHtml).prop('disabled', false); showError('Serveur injoignable. Vérifiez votre connexion.'); return; }
            if (xhr.status === 429) { onFail('Trop de tentatives. Patientez avant de réessayer.', true); return; }
            onFail((xhr.responseJSON && xhr.responseJSON.error) || 'Identifiants incorrects.');
          }
        });
      });

      function onFail(msg, forceLock) {
        tries++;
        $pwd.val('').trigger('focus');
        showError(msg);
        if (forceLock || tries >= MAX_TRIES) startLock();
        else $btn.html(btnHtml).prop('disabled', false);
      }

      // ---------- Mot de passe oublié ----------
      let resetUserId = 0, resetToken = '';
      const forgotModal = new bootstrap.Modal(document.getElementById('forgotPasswordModal'));
      const apiErr = (xhr, def) => (xhr.responseJSON && xhr.responseJSON.error) || def;

      function goStep(n) {
        $('#forgotStep1,#forgotStep2,#forgotStep3,#forgotStep4,#forgotStep5').addClass('d-none');
        $('#forgotStep' + n).removeClass('d-none');
        $('.dm-step-dot').each(function (i) { $(this).toggleClass('active', i < Math.min(n, 4)); });
      }

      $('#forgotPasswordLink').on('click', function (e) {
        e.preventDefault();
        goStep(1);
        $('#forgotError1,#forgotError3,#forgotError4').addClass('d-none');
        $('#forgotIdentifier').val($email.val());
        forgotModal.show();
      });

      $('#btnForgotNext1').on('click', function () {
        const idVal = $('#forgotIdentifier').val().trim();
        if (!idVal) { $('#forgotError1').text('Veuillez renseigner un identifiant.').removeClass('d-none'); return; }
        const $b = $(this), orig = $b.html();
        $b.html('<span class="spinner-border spinner-border-sm me-1"></span>Vérification...').prop('disabled', true);
        $('#forgotError1').addClass('d-none');
        $.ajax({
          url: 'api/auth.php?action=forgot_verify_account', method: 'POST', contentType: 'application/json',
          data: JSON.stringify({ identifier: idVal }),
          success: function (resp) {
            $b.html(orig).prop('disabled', false);
            if (resp.success && resp.data) {
              resetUserId = resp.data.user_id;
              $('#maskedEmailDisplay').text(resp.data.masked_email || '');
              $('#maskedPhoneDisplay').text(resp.data.has_phone ? 'Téléphone enregistré' : 'Non configuré');
              $('#channelSms').prop('disabled', !resp.data.has_phone);
              $('#channelEmail').prop('checked', true);
              goStep(2);
            } else {
              $('#forgotError1').text(resp.error || 'Compte introuvable.').removeClass('d-none');
            }
          },
          error: function (xhr) { $b.html(orig).prop('disabled', false); $('#forgotError1').text(apiErr(xhr, 'Compte introuvable.')).removeClass('d-none'); }
        });
      });

      $('#btnForgotBack1').on('click', () => goStep(1));
      $('#btnForgotBack2').on('click', () => goStep(2));

      $('#btnForgotNext2').on('click', function () {
        const channel = $('input[name="resetChannel"]:checked').val() || 'email';
        const $b = $(this), orig = $b.html();
        $b.html('<span class="spinner-border spinner-border-sm me-1"></span>Envoi...').prop('disabled', true);
        $.ajax({
          url: 'api/auth.php?action=forgot_send_code', method: 'POST', contentType: 'application/json',
          data: JSON.stringify({ user_id: resetUserId, channel: channel }),
          success: function (resp) {
            $b.html(orig).prop('disabled', false);
            if (resp.success && resp.data) {
              const $info = $('#forgotCodeInfo').empty();
              $info.append($('<i class="bi bi-shield-check me-1"></i>'))
                   .append(document.createTextNode('Code envoyé par ' + channel.toUpperCase() + (resp.data.destination ? ' à ' + resp.data.destination : '') + '.'));
              $('#resetCodeInput').val('');
              goStep(3);
              $('#resetCodeInput').trigger('focus');
            }
          },
          error: function (xhr) { $b.html(orig).prop('disabled', false); DineManagerApp.showToast(apiErr(xhr, 'Erreur lors de l\'envoi du code.'), 'error'); }
        });
      });

      $('#resetCodeInput').on('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 6); });

      $('#btnForgotNext3').on('click', function () {
        const code = $('#resetCodeInput').val().trim();
        if (code.length !== 6) { $('#forgotError3').text('Entrez le code à 6 chiffres.').removeClass('d-none'); return; }
        const $b = $(this), orig = $b.html();
        $b.html('<span class="spinner-border spinner-border-sm me-1"></span>Validation...').prop('disabled', true);
        $('#forgotError3').addClass('d-none');
        $.ajax({
          url: 'api/auth.php?action=forgot_verify_code', method: 'POST', contentType: 'application/json',
          data: JSON.stringify({ user_id: resetUserId, code: code }),
          success: function (resp) {
            $b.html(orig).prop('disabled', false);
            if (resp.success && resp.data) { resetToken = resp.data.reset_token; goStep(4); }
            else $('#forgotError3').text(resp.error || 'Code invalide.').removeClass('d-none');
          },
          error: function (xhr) { $b.html(orig).prop('disabled', false); $('#forgotError3').text(apiErr(xhr, 'Code incorrect ou expiré.')).removeClass('d-none'); }
        });
      });

      // Jauge de robustesse
      function strength(p) {
        let s = 0;
        if (p.length >= 8) s++; if (p.length >= 12) s++;
        if (/[a-z]/.test(p) && /[A-Z]/.test(p)) s++;
        if (/\d/.test(p)) s++; if (/[^A-Za-z0-9]/.test(p)) s++;
        return s;
      }
      $('#newPasswordInput').on('input', function () {
        const s = strength(this.value);
        const levels = [['10%', '#c62828', 'Très faible'], ['25%', '#c62828', 'Faible'], ['50%', '#ef6c00', 'Moyen'], ['75%', '#9e9d24', 'Bon'], ['100%', '#2e7d32', 'Excellent'], ['100%', '#2e7d32', 'Excellent']];
        const l = this.value ? levels[s] : ['0%', '', '8 caractères min., avec lettres et chiffres.'];
        $('#pwdStrengthBar').css({ width: l[0], background: l[1] });
        $('#pwdStrengthText').text(l[2]);
      });

      $('#btnForgotFinish').on('click', function () {
        const p1 = $('#newPasswordInput').val(), p2 = $('#confirmPasswordInput').val();
        const $e = $('#forgotError4');
        if (p1.length < 8 || !/[A-Za-z]/.test(p1) || !/\d/.test(p1)) { $e.text('Minimum 8 caractères, avec au moins une lettre et un chiffre.').removeClass('d-none'); return; }
        if (p1 !== p2) { $e.text('Les mots de passe ne correspondent pas.').removeClass('d-none'); return; }
        const $b = $(this), orig = $b.html();
        $b.html('<span class="spinner-border spinner-border-sm me-1"></span>Enregistrement...').prop('disabled', true);
        $e.addClass('d-none');
        $.ajax({
          url: 'api/auth.php?action=forgot_reset_password', method: 'POST', contentType: 'application/json',
          data: JSON.stringify({ user_id: resetUserId, reset_token: resetToken, new_password: p1 }),
          success: function (resp) {
            $b.html(orig).prop('disabled', false);
            if (resp.success) { goStep(5); $('#newPasswordInput,#confirmPasswordInput').val(''); $pwd.val(''); }
            else $e.text(resp.error || 'Erreur lors de la modification.').removeClass('d-none');
          },
          error: function (xhr) { $b.html(orig).prop('disabled', false); $e.text(apiErr(xhr, 'Erreur lors de la réinitialisation.')).removeClass('d-none'); }
        });
      });
    });
  </script>
</body>
</html>
