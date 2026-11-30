<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Configuration Kiosk | DineManager') ?></title>
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
  <style>
    body {
      background: linear-gradient(135deg, #FAF7EE 0%, #F3EEDF 100%);
      color: #2B1210;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: 'Source Sans 3', sans-serif;
      padding: 20px;
    }
    .config-card {
      background: #FFFFFF;
      border: 1px solid #E6DCBF;
      border-radius: 24px;
      padding: 2.5rem;
      max-width: 520px;
      width: 100%;
      box-shadow: 0 20px 40px rgba(43, 18, 16, 0.08);
    }
  </style>
</head>
<body>
  <div class="config-card">
    <div class="text-center mb-4">
      <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; background: #E73F0B;">
        <i class="bi bi-tablet-landscape fs-2 text-white"></i>
      </div>
      <h3 class="fw-bold" style="font-family: 'Montserrat', sans-serif; color: #2B1210;">Configuration Appareil</h3>
      <p style="color: #6B524E;">Associez cette tablette ou borne d'accueil à votre restaurant</p>
    </div>

    <?php if ($appareil): ?>
      <div class="alert d-flex align-items-center gap-3 p-3 rounded-4 mb-4" style="background: #F3F8DC; border: 1px solid #BBCF4A; color: #2B1210;">
        <i class="bi bi-check-circle-fill fs-2" style="color: #6F871E;"></i>
        <div>
          <strong>Appareil déjà configuré :</strong><br>
          <?= htmlspecialchars($appareil['nom']) ?> (<?= htmlspecialchars($appareil['type']) ?>)
          <?php if (!empty($appareil['table_numero'])): ?>
            &middot; Table n°<?= htmlspecialchars((string)$appareil['table_numero']) ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="d-grid gap-2">
        <a href="<?= $appareil['type'] === 'accueil' ? 'kiosk/accueil' : 'kiosk/table' ?>" class="btn btn-lg rounded-pill py-3 fw-bold text-white" style="background: #E73F0B; border: none;">
          Lancer l'application Kiosk &rarr;
        </a>
        <button class="btn btn-outline-secondary rounded-pill py-2" onclick="showPairForm()">
          Réassocier un autre jeton
        </button>
      </div>
    <?php endif; ?>

    <div id="pairForm" style="<?= $appareil ? 'display: none;' : '' ?>">
      <form onsubmit="handlePairing(event)">
        <div class="mb-4">
          <label class="form-label fw-semibold" style="color: #2B1210;">Jeton d'appairage sécurisé (64 caractères)</label>
          <div class="input-group input-group-lg">
            <span class="input-group-text" style="background: #FAF7EE; border-color: #E6DCBF; color: #6B524E;"><i class="bi bi-key-fill"></i></span>
            <input type="text" id="inputToken" class="form-control" style="background: #FFFFFF; color: #2B1210; border-color: #E6DCBF;" placeholder="Collez le jeton généré par le gérant..." required>
          </div>
          <small class="mt-1 d-block" style="color: #6B524E;">
            Générez ce jeton depuis le Dashboard Gérant &gt; Gestion des Appareils.
          </small>
        </div>

        <div id="pairAlert" class="alert alert-danger py-2" style="display: none;"></div>

        <button type="submit" id="btnSubmitPair" class="btn btn-lg w-100 rounded-pill py-3 fw-bold text-white" style="background: #E73F0B; border: none;">
          <i class="bi bi-link-45deg me-1"></i> Associer cet appareil
        </button>
      </form>
    </div>
  </div>

  <script>
    function showPairForm() {
      document.getElementById('pairForm').style.display = 'block';
    }

    async function handlePairing(e) {
      e.preventDefault();
      const token = document.getElementById('inputToken').value.trim();
      const alertBox = document.getElementById('pairAlert');
      const btn = document.getElementById('btnSubmitPair');

      alertBox.style.display = 'none';
      btn.disabled = true;

      try {
        const res = await fetch('api/kiosk/pair', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ token: token })
        });
        const json = await res.json();

        if (json.success) {
          const d = json.data || json;
          const app = d.appareil || {};
          if (app.type === 'accueil') {
            window.location.href = 'kiosk/accueil';
          } else {
            window.location.href = 'kiosk/table';
          }
        } else {
          alertBox.textContent = json.error || "Jeton invalide.";
          alertBox.style.display = 'block';
          btn.disabled = false;
        }
      } catch (err) {
        alertBox.textContent = "Erreur de connexion au serveur.";
        alertBox.style.display = 'block';
        btn.disabled = false;
      }
    }
  </script>
</body>
</html>
