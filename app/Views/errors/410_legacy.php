<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Parcours Remplacé — 410 Gone | DineManager</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Source+Sans+3:wght@400;600&display=swap" rel="stylesheet">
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
      padding: 20px;
      font-family: 'Source Sans 3', sans-serif;
    }
    .card-legacy {
      background: #FFFFFF;
      border: 1px solid #E6DCBF;
      border-radius: 24px;
      box-shadow: 0 20px 40px rgba(43, 18, 16, 0.08);
      max-width: 620px;
      padding: 40px 32px;
      text-align: center;
    }
    .badge-gone {
      background: #A11F0C;
      color: #FFFDF9;
      font-weight: 800;
      padding: 6px 14px;
      border-radius: 50px;
      font-size: 0.85rem;
      letter-spacing: 0.05em;
      text-transform: uppercase;
      display: inline-block;
      margin-bottom: 20px;
    }
    .btn-action {
      border-radius: 50px;
      font-weight: 700;
      padding: 12px 24px;
      font-size: 0.95rem;
      transition: all 0.2s ease;
    }
  </style>
</head>
<body>

  <div class="card-legacy">
    <span class="badge-gone"><i class="bi bi-clock-history me-1"></i>HTTP 410 Gone &middot; Ancien Parcours Remplacé</span>

    <div class="mb-3">
      <i class="bi bi-tablet-landscape" style="font-size: 4rem; color: #E73F0B;"></i>
    </div>

    <h2 class="fw-bold mb-3" style="font-family: 'Montserrat', sans-serif; color: #2B1210;">Nouveau Parcours Client & Tablette v2</h2>

    <p class="mb-4" style="line-height: 1.6; color: #6B524E;">
      L'ancienne prise de commande manuelle (<code><?= htmlspecialchars($path ?? '') ?></code>) a été désactivée conformément au cahier des charges DineManager v2.
      <br><br>
      Les commandes sont désormais composées directement par les clients sur la <strong>Borne d'accueil</strong> ou la <strong>Tablette tactile de table</strong>, avec règlement préalable sécurisé (Mobile Money & Espèces).
    </p>

    <div class="d-flex flex-column flex-sm-row justify-content-center gap-3">
      <a href="kiosk/accueil" class="btn btn-action shadow text-white" style="background: #E73F0B; border: none;">
        <i class="bi bi-door-open-fill me-2"></i>Borne d'Accueil Kiosk
      </a>
      <a href="gerant" class="btn btn-outline-secondary btn-action" style="color: #2B1210; border-color: #E6DCBF;">
        <i class="bi bi-speedometer2 me-2"></i>Tableau de Bord Gérant
      </a>
    </div>

    <div class="mt-4 pt-3 border-top d-flex justify-content-center gap-4 small" style="border-color: #EFE7D2 !important;">
      <a href="service" class="text-decoration-none" style="color: #6B524E;"><i class="bi bi-bell me-1"></i>Service</a>
      <a href="cuisine" class="text-decoration-none" style="color: #6B524E;"><i class="bi bi-fire me-1"></i>Cuisine</a>
      <a href="bar" class="text-decoration-none" style="color: #6B524E;"><i class="bi bi-cup-straw me-1"></i>Bar</a>
      <a href="caisse" class="text-decoration-none" style="color: #6B524E;"><i class="bi bi-cash-stack me-1"></i>Caisse</a>
      <a href="statistiques" class="text-decoration-none" style="color: #6B524E;"><i class="bi bi-graph-up me-1"></i>Pilotage</a>
    </div>
  </div>

</body>
</html>
