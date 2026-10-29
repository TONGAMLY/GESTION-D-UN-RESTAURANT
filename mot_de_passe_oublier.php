<?php 
  
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mot de passe oublier</title>
</head>
<body>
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
</body>
</html>