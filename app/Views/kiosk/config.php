<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle ?? 'Configuration Kiosk | DineManager') ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <style>
    body {
      background: #0F172A;
      color: #F8FAFC;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .config-card {
      background: #1E293B;
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 24px;
      padding: 2.5rem;
      max-width: 520px;
      width: 100%;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
    }
  </style>
</head>
<body>
  <div class="config-card">
    <div class="text-center mb-4">
      <div class="bg-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
        <i class="bi bi-tablet-landscape fs-2 text-white"></i>
      </div>
      <h3 class="fw-bold">Configuration Appareil</h3>
      <p class="text-secondary">Associez cette tablette ou borne d'accueil à votre restaurant</p>
    </div>

    <?php if ($appareil): ?>
      <div class="alert alert-success d-flex align-items-center gap-3 p-3 rounded-4 mb-4">
        <i class="bi bi-check-circle-fill fs-2 text-success"></i>
        <div>
          <strong>Appareil déjà configuré :</strong><br>
          <?= htmlspecialchars($appareil['nom']) ?> (<?= htmlspecialchars($appareil['type']) ?>)
          <?php if (!empty($appareil['table_numero'])): ?>
            &middot; Table n°<?= htmlspecialchars((string)$appareil['table_numero']) ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="d-grid gap-2">
        <a href="<?= $appareil['type'] === 'accueil' ? 'kiosk/accueil' : 'kiosk/table' ?>" class="btn btn-success btn-lg rounded-pill py-3 fw-bold">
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
          <label class="form-label text-secondary fw-semibold">Jeton d'appairage sécurisé (64 caractères)</label>
          <div class="input-group input-group-lg">
            <span class="input-group-text bg-dark border-secondary text-secondary"><i class="bi bi-key-fill"></i></span>
            <input type="text" id="inputToken" class="form-control bg-dark text-white border-secondary" placeholder="Collez le jeton généré par le gérant..." required>
          </div>
          <small class="text-secondary mt-1 d-block">
            Générez ce jeton depuis le Dashboard Gérant &gt; Gestion des Appareils.
          </small>
        </div>

        <div id="pairAlert" class="alert alert-danger py-2" style="display: none;"></div>

        <button type="submit" id="btnSubmitPair" class="btn btn-success btn-lg w-100 rounded-pill py-3 fw-bold">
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
          const app = json.data.appareil;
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
