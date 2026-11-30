<?php
// Authentification et rôle gérant vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>États Particuliers — DineManager</title>
  <meta name="description" content="Démonstration interactive des états limites DineManager : listes vides, erreurs réseau simulées, session expirée et indicateurs de chargement.">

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
          <p class="dm-brand-subtitle">Showcase des États Limites</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant" class="dm-nav-link">
          <i class="bi bi-speedometer2"></i>Tableau de bord
        </a>
        <!-- Lien ancienne salle désactivé (HTTP 410) — Phase 8
        <a href="serveur" class="dm-nav-link">
          <i class="bi bi-grid-3x3-gap"></i>Plan de Salle
        </a>
        -->
        <a href="gestion-tables" class="dm-nav-link">
          <i class="bi bi-border-style"></i>Tables
        </a>
        <a href="cuisine" class="dm-nav-link">
          <i class="bi bi-fire"></i>Cuisine
        </a>
        <a href="caisse" class="dm-nav-link">
          <i class="bi bi-cash-coin"></i>Caisse
        </a>
        <a href="etats" class="dm-nav-link active">
          <i class="bi bi-layers-fill text-dm-primary"></i>États Particuliers
        </a>
      </nav>

      <!-- Profil & Retour -->
      <div class="d-flex align-items-center gap-2">
        <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal -->
  <main class="container-fluid py-4 px-3 px-md-4">
    
    <div class="mb-4">
      <h2 class="h4 mb-0 fw-bold">États Particuliers & Expérience Utilisateur</h2>
      <p class="text-muted small mb-0 mt-1">
        Ces composants garantissent une expérience soignée en toutes circonstances (absence de données, réseau instable, fin de session, chargement).
      </p>
    </div>

    <!-- 1. ÉTATS VIDES (EMPTY STATES) -->
    <section class="mb-5">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge bg-light text-dark border fw-bold">1</span>
        <h3 class="h5 mb-0 fw-bold">États Vides (Listes ou paniers vides)</h3>
      </div>

      <div class="row g-3">
        <!-- Panier vide -->
        <div class="col-12 col-md-4">
          <div class="dm-card p-4 text-center h-100">
            <div class="dm-empty-state-icon">
              <i class="bi bi-basket3"></i>
            </div>
            <h4 class="dm-empty-state-title">Votre panier est vide</h4>
            <p class="dm-empty-state-desc">
              Sélectionnez des mets camerounais ou des grillades pour démarrer une commande.
            </p>
            <a href="kiosk/accueil" class="dm-btn dm-btn-primary dm-btn-sm">
              <i class="bi bi-plus-circle me-1"></i>Découvrir la Carte
            </a>
          </div>
        </div>

        <!-- Recherche sans résultat -->
        <div class="col-12 col-md-4">
          <div class="dm-card p-4 text-center h-100">
            <div class="dm-empty-state-icon">
              <i class="bi bi-search"></i>
            </div>
            <h4 class="dm-empty-state-title">Aucun résultat trouvé</h4>
            <p class="dm-empty-state-desc">
              Nous n'avons trouvé aucun élément correspondant à vos critères de recherche.
            </p>
            <button class="dm-btn dm-btn-secondary dm-btn-sm" onclick="DineManagerApp.showToast('Filtres réinitialisés !', 'info');">
              <i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser les Filtres
            </button>
          </div>
        </div>

        <!-- Aucune commande en attente -->
        <div class="col-12 col-md-4">
          <div class="dm-card p-4 text-center h-100">
            <div class="dm-empty-state-icon text-dm-olive">
              <i class="bi bi-check2-circle"></i>
            </div>
            <h4 class="dm-empty-state-title">Service à jour !</h4>
            <p class="dm-empty-state-desc">
              Toutes les commandes en cuisine ont été dressées et servies en salle.
            </p>
            <a href="service" class="dm-btn dm-btn-olive dm-btn-sm">
              <i class="bi bi-grid-3x3-gap me-1"></i>Retourner au Service
            </a>
          </div>
        </div>
      </div>
    </section>

    <!-- 2. SIMULATION D'ERREUR RÉSEAU / HORS LIGNE -->
    <section class="mb-5">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge bg-light text-dark border fw-bold">2</span>
        <h3 class="h5 mb-0 fw-bold">Erreur Réseau & Déconnexion Détectée</h3>
      </div>

      <div class="dm-card p-4">
        <div class="row align-items-center g-3">
          <div class="col-12 col-md-8">
            <div class="alert alert-danger mb-0 d-flex align-items-center gap-3" style="background-color: var(--dm-danger-soft); border-color: rgba(180,40,23,0.3); color: var(--dm-danger-text);">
              <i class="bi bi-wifi-off fs-2 flex-shrink-0"></i>
              <div>
                <strong class="d-block mb-1">Connexion locale interrompue</strong>
                <span class="small">
                  Impossible de synchroniser avec l'imprimante thermique et l'écran KDS de cuisine. Les opérations locales restent enregistrées en cache.
                </span>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-4 text-md-end">
            <button class="dm-btn dm-btn-primary w-100 w-md-auto" id="btnTestRetryNetwork">
              <i class="bi bi-arrow-clockwise me-1"></i>Tester la Reconnexion
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- 3. SESSION EXPIRÉE (MODAL DE RÉAUTHENTIFICATION RAPIDE) -->
    <section class="mb-5">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge bg-light text-dark border fw-bold">3</span>
        <h3 class="h5 mb-0 fw-bold">Session Expirée (Sécurité Caisse & PIN)</h3>
      </div>

      <div class="dm-card p-4">
        <div class="row align-items-center g-3">
          <div class="col-12 col-md-8">
            <h4 class="h6 fw-bold mb-1">Verrouillage automatique après inactivité</h4>
            <p class="text-muted small mb-0">
              Sur les tablettes de service et le terminal de caisse, un verrouillage temporaire sécurise la session sans perdre le ticket en cours.
            </p>
          </div>
          <div class="col-12 col-md-4 text-md-end">
            <button class="dm-btn dm-btn-secondary" id="btnTriggerExpiredSessionModal">
              <i class="bi bi-lock-fill me-1"></i>Déclencher la Modal Session Expirée
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- 4. CHARGEMENT & SKELETONS -->
    <section class="mb-5">
      <div class="d-flex align-items-center gap-2 mb-3">
        <span class="badge bg-light text-dark border fw-bold">4</span>
        <h3 class="h5 mb-0 fw-bold">Indicateurs de Chargement & Skeleton Screens</h3>
      </div>

      <div class="row g-3">
        <!-- Skeleton Carte Plat -->
        <div class="col-12 col-sm-6 col-md-4">
          <div class="dm-card p-3">
            <div class="dm-skeleton mb-3" style="height: 130px; width: 100%;"></div>
            <div class="dm-skeleton mb-2" style="height: 18px; width: 70%;"></div>
            <div class="dm-skeleton mb-3" style="height: 12px; width: 90%;"></div>
            <div class="d-flex justify-content-between align-items-center">
              <div class="dm-skeleton" style="height: 20px; width: 35%;"></div>
              <div class="dm-skeleton" style="height: 32px; width: 35%; border-radius: 9999px;"></div>
            </div>
          </div>
        </div>

        <!-- Skeleton Tableau -->
        <div class="col-12 col-sm-6 col-md-4">
          <div class="dm-card p-3">
            <div class="dm-skeleton mb-3" style="height: 24px; width: 50%;"></div>
            <div class="dm-skeleton mb-2" style="height: 14px; width: 100%;"></div>
            <div class="dm-skeleton mb-2" style="height: 14px; width: 100%;"></div>
            <div class="dm-skeleton mb-2" style="height: 14px; width: 85%;"></div>
            <div class="dm-skeleton" style="height: 14px; width: 60%;"></div>
          </div>
        </div>

        <!-- Spinner élégant DineManager -->
        <div class="col-12 col-md-4">
          <div class="dm-card p-4 text-center h-100 d-flex flex-column align-items-center justify-content-center">
            <div class="dm-spinner mb-3"></div>
            <strong class="d-block small text-dm-dark">Transmission au serveur KDS...</strong>
            <span class="text-muted" style="font-size: 0.75rem;">Veuillez patienter quelques instants</span>
          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- Modal Session Expirée -->
  <div class="modal fade" id="expiredSessionModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content dm-modal-content text-center p-3">
        <div class="modal-body dm-modal-body p-3">
          <div class="mx-auto mb-3" style="width: 56px; height: 56px; border-radius: 50%; background: var(--dm-bg-muted); display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-shield-lock-fill text-dm-primary fs-3"></i>
          </div>
          <h5 class="fw-bold mb-1">Session Verrouillée</h5>
          <p class="text-muted small mb-3">
            Pour votre sécurité, entrez votre code PIN personnel pour reprendre votre session.
          </p>

          <div class="mb-3">
            <input type="password" id="unlockPinInput" class="dm-input text-center fs-3 font-monospace" maxlength="4" placeholder="••••" autofocus>
            <div class="text-muted small mt-1" style="font-size: 0.72rem;">Code PIN démo : <strong>1234</strong></div>
          </div>

          <button type="button" class="dm-btn dm-btn-primary w-100" id="btnUnlockSession">
            <i class="bi bi-unlock-fill me-1"></i>Déverrouiller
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
      // Test reconnexion réseau
      $('#btnTestRetryNetwork').on('click', function() {
        const $btn = $(this);
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Test en cours...').prop('disabled', true);
        
        setTimeout(() => {
          $btn.html('<i class="bi bi-arrow-clockwise me-1"></i>Tester la Reconnexion').prop('disabled', false);
          DineManagerApp.showToast('Réseau rétabli : Synchronisation KDS et caisse opérationnelle !', 'success');
        }, 1200);
      });

      // Déclencher modal session expirée
      $('#btnTriggerExpiredSessionModal').on('click', function() {
        $('#unlockPinInput').val('');
        new bootstrap.Modal(document.getElementById('expiredSessionModal')).show();
      });

      // Déverrouiller session
      $('#btnUnlockSession').on('click', function() {
        const pin = $('#unlockPinInput').val().trim();
        if (pin === '1234' || pin.length === 4) {
          bootstrap.Modal.getInstance(document.getElementById('expiredSessionModal')).hide();
          DineManagerApp.showToast('Session déverrouillée avec succès !', 'success');
        } else {
          DineManagerApp.showToast('Code PIN invalide (utilisez 1234 pour la démo).', 'danger');
        }
      });
    });
  </script>
</body>
</html>
