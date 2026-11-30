<?php
$authUser = $authUser ?? \App\Core\Session::getUser();
$baseUrl  = $baseUrl ?? \App\Core\Request::basePath();
$csrfToken = $csrfToken ?? \App\Core\Session::generateCsrfToken();
$baseEscaped = htmlspecialchars((string)$baseUrl, ENT_QUOTES, 'UTF-8');
$csrfEscaped = htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <base href="<?= $baseEscaped ?>">
  <title><?= htmlspecialchars($pageTitle ?? 'DineManager') ?></title>
  <meta name="csrf-token" content="<?= $csrfEscaped ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
  <script>
    window.DM_BASE_URL = "<?= $baseEscaped ?>";
    window.DM_CSRF_TOKEN = "<?= $csrfEscaped ?>";
    window.dmCurrentUser = window.dmCurrentUser || <?= json_encode($authUser ? ['id' => (int)($authUser['id'] ?? 0), 'role' => (string)($authUser['role'] ?? '')] : null, JSON_UNESCAPED_UNICODE) ?>;
    (function() {
      var origFetch = window.fetch;
      if (typeof origFetch === 'function') {
        window.fetch = function(input, init) {
          init = init || {};
          var method = (init.method || 'GET').toUpperCase();
          if (['POST', 'PUT', 'PATCH', 'DELETE'].indexOf(method) !== -1) {
            var headers = new Headers(init.headers || {});
            if (!headers.has('X-CSRF-Token')) {
              headers.set('X-CSRF-Token', window.DM_CSRF_TOKEN);
            }
            init.headers = headers;
          }
          return origFetch.call(this, input, init);
        };
      }
      document.addEventListener('DOMContentLoaded', function() {
        if (window.jQuery && typeof window.jQuery.ajaxSetup === 'function') {
          window.jQuery.ajaxSetup({ headers: { 'X-CSRF-Token': window.DM_CSRF_TOKEN } });
        }
      });
    })();
  </script>
</head>
<body>
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="gerant" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Administration &amp; Supervision</p>
        </div>
      </a>

      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant" class="dm-nav-link"><i class="bi bi-speedometer2"></i>Tableau de bord</a>
        <a href="caisse" class="dm-nav-link"><i class="bi bi-cash-coin"></i>Caisse</a>
        <a href="gestion-promotions" class="dm-nav-link"><i class="bi bi-tags"></i>Promotions</a>
        <a href="gestion-appareils" class="dm-nav-link"><i class="bi bi-tablet-landscape"></i>Appareils</a>
        <a href="gestion-parametres" class="dm-nav-link"><i class="bi bi-sliders"></i>Paramètres</a>
      </nav>

      <div class="d-flex align-items-center gap-2">
        <?php if ($authUser): ?>
          <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded text-decoration-none text-reset" style="background: var(--dm-bg-muted);" title="Mon Profil">
            <span class="fs-5">👨‍💼</span>
            <div class="text-start" style="line-height: 1.2;">
              <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet'] ?? $authUser['name'] ?? 'Gérant') ?></div>
              <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;"><?= htmlspecialchars($authUser['role'] ?? 'gerant') ?></div>
            </div>
          </a>
        <?php endif; ?>
        <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <main>
    <?= $content ?>
  </main>

  <?php include dirname(__DIR__) . '/partials/bottom-nav.php'; ?>

  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>
