<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bienvenue 
     DineManager Restaurant</title>
  <meta name="description"
    content="Bienvenue dans votre restaurant DineManager. Gastronomie d'exception, cuisine ouverte et service d'excellence.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link
    href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800;900&family=Source+Sans+3:wght@400;500;600;700&display=swap"
    rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    /* Spécificités Page d'Accueil Publique avec Vidéo / Arrière-plan */
    .dm-landing-header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 1050;
      padding: 16px 0;
      background: linear-gradient(180deg, rgba(20, 12, 10, 0.85) 0%, rgba(20, 12, 10, 0) 100%);
      transition: background 0.35s ease, padding 0.25s ease, box-shadow 0.35s ease;
    }
    .dm-landing-header.scrolled {
      background: rgba(22, 12, 9, 0.97);
      padding: 10px 0;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
    }

    .dm-hero-section {
      position: relative;
      min-height: 90vh;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      color: #FFFFFF;
      text-align: center;
      padding: 100px 20px 60px;
      background-color: #1A110E;
    }
 
    .dm-video-bg-container {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      overflow: hidden;
      z-index: 1;
      background: #2b1210 url('assets/img/chef_cooking_hero.jpg') center center / cover no-repeat;   /* image de secours */
    }

    .dm-hero-video {
      position: absolute;
      top: 50%;
      left: 50%;
      min-width: 100%;
      min-height: 100%;
      width: auto;
      height: auto;
      transform: translate(-50%, -50%);
      object-fit: cover;
      opacity: 0.85;
      transition: opacity 1s ease;
    }

    /*  
    .dm-hero-poster-fallback {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url('assets/img/chef_cooking_hero.jpg') center center / cover no-repeat;
      z-index: 0;
      animation: heroZoomPan 25s ease-in-out infinite alternate;
    }*/

    @keyframes heroZoomPan {
      0% { transform: scale(1); }
      100% { transform: scale(1.08); }
    }

    @media (prefers-reduced-motion: reduce) {
      .dm-hero-poster-fallback {
        animation: none !important;
      }
      .dm-hero-video {
        display: none !important;
      }
    }

    /* Voile discret assurant une lisibilité parfaite */
    .dm-hero-overlay {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: linear-gradient(rgba(240, 237, 237, 0.55), rgba(111, 60, 60, 0.55));
      z-index: 2;
    }

    .dm-hero-content {
      position: relative;
      z-index: 10;
      max-width: 860px;
      margin: 0 auto;
    }

    .dm-hero-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 16px;
      border-radius: var(--dm-radius-pill);
      background: rgba(255, 255, 255, 0.15);
      border: 1px solid rgba(255, 255, 255, 0.25);
      backdrop-filter: blur(8px);
      font-size: 0.82rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #F8E7C0;
      margin-bottom: 20px;
    }

    .dm-hero-title {
      color: #e9f9fa;
      font-size: clamp(2.2rem, 5vw, 3.8rem);
      font-weight: 900;
      line-height: 1.15;
      letter-spacing: -0.01em;
      margin-bottom: 20px;
      text-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
    }

    .dm-hero-subtitle {
      font-size: clamp(1.05rem, 2vw, 1.35rem);
      color: #E6DCBF;
      max-width: 680px;
      margin: 0 auto 36px;
      font-weight: 400;
      line-height: 1.6;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
    }

    .dm-btn-hero-primary {
      background: var(--dm-primary);
      color: #FFFFFF;
      font-weight: 700;
      padding: 14px 34px;
      border-radius: var(--dm-radius-pill);
      font-size: 1.05rem;
      border: none;
      box-shadow: 0 8px 24px rgba(212, 91, 52, 0.45);
      transition: var(--dm-transition);
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 10px;
    }

    .dm-btn-hero-primary:hover {
      background: var(--dm-primary-hover);
      color: #FFFFFF;
      transform: translateY(-2px);
      box-shadow: 0 12px 30px rgba(212, 91, 52, 0.6);
    }

    .dm-btn-hero-outline {
      background: rgba(255, 255, 255, 0.12);
      color: #FFFFFF;
      font-weight: 600;
      padding: 14px 28px;
      border-radius: var(--dm-radius-pill);
      font-size: 1.05rem;
      border: 1px solid rgba(255, 255, 255, 0.35);
      backdrop-filter: blur(6px);
      transition: var(--dm-transition);
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .dm-btn-hero-outline:hover {
      background: rgba(255, 255, 255, 0.25);
      color: #FFFFFF;
      border-color: #FFFFFF;
    }

    /* Section Cartes Identité */
    .dm-feature-box {
      background: #FFFFFF;
      border: 1px solid var(--dm-border-color);
      border-radius: var(--dm-radius-lg);
      padding: 30px 24px;
      height: 100%;
      transition: var(--dm-transition);
      box-shadow: var(--dm-shadow-sm);
    }

    .dm-feature-box:hover {
      transform: translateY(-4px);
      box-shadow: var(--dm-shadow-md);
      border-color: var(--dm-primary);
    }

    .dm-feature-icon-wrap {
      width: 56px;
      height: 56px;
      border-radius: 14px;
      background: var(--dm-primary-soft);
      color: var(--dm-primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.6rem;
      margin-bottom: 18px;
    }

    /* Carte Spécialité Démo */
    .dm-dish-showcase-card {
      background: #FFFFFF;
      border: 1px solid var(--dm-border-color);
      border-radius: var(--dm-radius-md);
      overflow: hidden;
      transition: var(--dm-transition);
      height: 100%;
      box-shadow: var(--dm-shadow-sm);
    }

    .dm-dish-showcase-card:hover {
      transform: translateY(-3px);
      box-shadow: var(--dm-shadow-md);
    }

    .dm-dish-showcase-img {
      width: 100%;
      height: 180px;
      object-fit: cover;
    }
  </style>
</head>

<body>

  <!-- Navigation Haute Accueil -->
  <header class="dm-landing-header">
    <div class="container d-flex align-items-center justify-content-between">
      <a href="index" class="d-flex align-items-center gap-2 text-decoration-none">
        <div style="width: 42px; height: 42px; border-radius: 50%; background: #FFFFFF; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,0.2);">
          <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" style="height: 28px; border-radius: 4px;">
        </div>
        <span class="fs-4 fw-bold text-white tracking-wide">DineManager</span>
      </a>

      <!-- Liens rapides & Bouton Connexion -->
      <div class="d-flex align-items-center gap-3">
        <nav class="d-none d-md-flex align-items-center gap-4 text-white-50" style="font-size: 0.92rem; font-weight: 500;">
          <a href="#univers" class="text-white text-decoration-none hover-white">L'Univers</a>
          <a href="#specialites" class="text-white text-decoration-none hover-white">Spécialités</a>
          <a href="#coordonnees" class="text-white text-decoration-none hover-white">Horaires & Contact</a>
        </nav>
        <a href="login" class="dm-btn dm-btn-primary dm-btn-sm px-3 py-2 fw-bold" id="navLoginBtn">
          <i class="bi bi-person-fill-lock me-1"></i>Se connecter
        </a>
      </div>
    </div>
  </header>

  <!-- Section Hero avec Vidéo en Arrière-plan & Voile -->
  <section class="dm-hero-section">
    
    <!-- Conteneur Vidéo & Fallback Poster -->
    <div class="dm-video-bg-container">
      <!-- Fallback image animé (affiche immédiatement même hors ligne) -->
      
      <!-- Balise vidéo HTML5 (muette, boucle, lecture auto sans son) -->
      <video class="dm-hero-video" data-bg-video autoplay muted loop playsinline preload="auto" poster="assets/img/chef_cooking_hero.jpg">
           <source src="assets/video/cuisine.mp4" type="video/mp4">
      </video>

      <!-- Voile sombre sobre garantissant la lisibilité -->
      <div class="dm-hero-overlay"></div>
      </div>

    <!-- Contenu Principal Centré -->
    <div class="dm-hero-content">


      <h1 class="dm-hero-title">
        BIENVENUE DANS VOTRE RESTAURANT DINEMANAGER
      </h1>

      <p class="dm-hero-subtitle">
        L'art de recevoir et la passion de la haute cuisine. Découvrez nos recettes camerounaises traditionnelles et créations contemporaines au sein d'une atmosphère chaleureuse et raffinée.
      </p>

      <div class="d-flex flex-wrap justify-content-center gap-3">
        <a href="login" class="dm-btn-hero-primary" id="heroLoginBtn">
          <i class="bi bi-box-arrow-in-right"></i>
          <span>Se connecter</span>
        </a>
        <a href="#specialites" class="dm-btn-hero-outline">
          <i class="bi bi-egg-fried"></i>
          <span>Découvrir la Carte</span>
        </a>
      </div>
    </div>

  </section>

  <!-- Section 1 : L'Univers et les Services du Restaurant -->
  <section class="py-5 bg-white" id="univers">
    <div class="container py-4">
      <div class="text-center max-w-700 mx-auto mb-5">
        <span class="badge bg-dm-primary-soft text-dm-primary px-3 py-1 mb-2 fw-semibold">L'Identité du Restaurant</span>
        <h2 class="h3 fw-bold text-dm-dark">L'Excellence Gastronomique & Terroir Raffiné</h2>
        <p class="text-muted">
          Chez DineManager, chaque plat raconte une histoire de terroir et chaque service est orchestré avec rigueur et élégance.
        </p>
      </div>

      <div class="row g-4">
        <div class="col-12 col-md-4">
          <div class="dm-feature-box">
            <div class="dm-feature-icon-wrap">
              <i class="bi bi-fire"></i>
            </div>
            <h3 class="h5 fw-bold mb-2">Gastronomie & Terroir</h3>
            <p class="text-muted small mb-0">
              Des produits frais du marché, des épices authentiques (djansang, pébè) et des cuissons maîtrisées au feu de bois pour un goût inimitable.
            </p>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="dm-feature-box">
            <div class="dm-feature-icon-wrap" style="background: var(--dm-olive-soft); color: var(--dm-olive-main);">
              <i class="bi bi-heart-pulse"></i>
            </div>
            <h3 class="h5 fw-bold mb-2">Service en Salle Attentionné</h3>
            <p class="text-muted small mb-0">
              Une équipe attentive et professionnelle veillant à chaque détail de votre dégustation, de l'accueil au passe-plat.
            </p>
          </div>
        </div>

        <div class="col-12 col-md-4">
          <div class="dm-feature-box">
            <div class="dm-feature-icon-wrap" style="background: var(--dm-butter-soft); color: var(--dm-butter-main);">
              <i class="bi bi-shield-check"></i>
            </div>
            <h3 class="h5 fw-bold mb-2">Précision & Qualité</h3>
            <p class="text-muted small mb-0">
              Une organisation de cuisine moderne et connectée assurant la rapidité de préparation et la constance des cuissons.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Section 2 : Spécialités Phares du Chef -->
  <section class="py-5" style="background-color: var(--dm-bg-body);" id="specialites">
    <div class="container py-4">
      <div class="d-flex flex-wrap justify-content-between align-items-end mb-4">
        <div>
         <h2 class="h3 fw-bold mb-0 text-dm-dark">Les Plats Préférés de nos Hôtes</h2>
        </div>
      </div>

      <div class="row g-4">
        
        <div class="col-12 col-sm-6 col-lg-3">
          <div class="dm-dish-showcase-card">
            <img src="assets/img/dishes/dish_07.jpg" alt="Ndolé Royal" class="dm-dish-showcase-img" loading="lazy">
            <div class="p-3">
              <span class="badge bg-light text-muted border mb-1" style="font-size: 0.70rem;">Cameroun</span>
              <h3 class="h6 fw-bold mb-1">Ndolé Royal Crevettes & Viande</h3>
              <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                Feuilles fraîches, grosses crevettes de Kribi et boeuf tendre avec plantains mûrs.
              </p>
              <div class="fw-bold" style="color: var(--dm-primary);">6 500 FCFA</div>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <div class="dm-dish-showcase-card">
            <img src="assets/img/dishes/dish_10.jpg" alt="Poulet DG" class="dm-dish-showcase-img" loading="lazy">
            <div class="p-3">
              <span class="badge bg-light text-muted border mb-1" style="font-size: 0.70rem;">Cameroun</span>
              <h3 class="h6 fw-bold mb-1">Poulet DG Maison Gastronomique</h3>
              <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                Poulet fermier doré, rondelles de plantain frit, petits légumes croquants.
              </p>
              <div class="fw-bold" style="color: var(--dm-primary);">7 000 FCFA</div>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <div class="dm-dish-showcase-card">
            <img src="assets/img/dishes/dish_15.jpg" alt="Poisson Braisé" class="dm-dish-showcase-img" loading="lazy">
            <div class="p-3">
              <span class="badge bg-light text-muted border mb-1" style="font-size: 0.70rem;">Grillade</span>
              <h3 class="h6 fw-bold mb-1">Poisson Braisé de Kribi (Bar)</h3>
              <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                Bar frais mariné aux épices du pays, braisé au feu de bois avec bobolo.
              </p>
              <div class="fw-bold" style="color: var(--dm-primary);">6 000 FCFA</div>
            </div>
          </div>
        </div>

        <div class="col-12 col-sm-6 col-lg-3">
          <div class="dm-dish-showcase-card">
            <img src="assets/img/dishes/dish_20.jpg" alt="Burger Gourmet" class="dm-dish-showcase-img" loading="lazy">
            <div class="p-3">
              <span class="badge bg-light text-muted border mb-1" style="font-size: 0.70rem;">Occident</span>
              <h3 class="h6 fw-bold mb-1">Burger Gourmet DineManager</h3>
              <p class="text-muted small mb-3" style="font-size: 0.78rem;">
                Pain brioché artisanal, steak haché 180g façon bouchère, cheddar affiné et oignons doux.
              </p>
              <div class="fw-bold" style="color: var(--dm-primary);">5 500 FCFA</div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- Section 3 : Horaires, Localisation & Coordonnées -->
  <section class="py-5 bg-white border-top" id="coordonnees">
    <div class="container py-3">
      <div class="row g-4 align-items-center">
        
        <div class="col-12 col-lg-6">
          <h2 class="h3 fw-bold mb-3 text-dm-dark">Nous Rendre Visite & Réserver</h2>
          <p class="text-muted small mb-4">
            Voici les coordonnées et les plages de service du restaurant DineManager (valeurs représentatives de démonstration) :
          </p>

          <div class="d-flex flex-column gap-3">
            <div class="d-flex align-items-start gap-3">
              <div class="dm-feature-icon-wrap mb-0" style="width: 44px; height: 44px; font-size: 1.2rem;">
                <i class="bi bi-geo-alt-fill"></i>
              </div>
              <div>
                <strong class="d-block" style="font-size: 0.95rem;">Adresse du Restaurant</strong>
                <span class="text-muted small">Avenue des Palmiers, Quartier Bonanjo, Douala — Cameroun (Démo)</span>
              </div>
            </div>

            <div class="d-flex align-items-start gap-3">
              <div class="dm-feature-icon-wrap mb-0" style="width: 44px; height: 44px; font-size: 1.2rem; background: var(--dm-olive-soft); color: var(--dm-olive-main);">
                <i class="bi bi-telephone-fill"></i>
              </div>
              <div>
                <strong class="d-block" style="font-size: 0.95rem;">Téléphone & Réservations</strong>
                <span class="text-muted small">+237 699 00 11 22 | contact@dinemanager.com</span>
              </div>
            </div>

            <div class="d-flex align-items-start gap-3">
              <div class="dm-feature-icon-wrap mb-0" style="width: 44px; height: 44px; font-size: 1.2rem; background: var(--dm-butter-soft); color: var(--dm-butter-main);">
                <i class="bi bi-clock-fill"></i>
              </div>
              <div>
                <strong class="d-block" style="font-size: 0.95rem;">Horaires de Service</strong>
                <span class="text-muted small">
                  Mardi au Dimanche : 11h30 – 15h00 & 18h30 – 23h30<br>
                  Lundi : Fermeture hebdomadaire
                </span>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12 col-lg-6">
          <div class="p-4 rounded-4" style="background: var(--dm-bg-muted); border: 1px solid var(--dm-border-color);">
            <h3 class="h5 fw-bold mb-3"><i class="bi bi-door-open me-2 text-dm-primary"></i>Espace Professionnel DineManager</h3>
            <p class="text-muted small mb-4">
              Vous faites partie de l'équipe du restaurant ? Accédez à votre tableau de bord, plan de salle, écran cuisine ou caisse en vous connectant avec vos identifiants.
            </p>
            <a href="login" class="dm-btn dm-btn-primary w-100 text-center py-2 fw-bold">
              <i class="bi bi-shield-lock me-2"></i>Accéder à l'espace de gestion
            </a>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- Pied de page épuré -->
  <footer class="py-4 border-top text-center" style="background-color: var(--dm-bg-surface-warm);">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-muted">
        <div>
          &copy; 2026 <strong>DineManager</strong> Gestion professionnelle de restaurant.
        </div>
        <div>
          <a href="login" class="text-decoration-none text-muted me-3"><strong>Connexion Équipe</strong></a>
        </div>
      </div>
    </div>
  </footer>

  
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>

  <script>
    // Sticky landing header on scroll
    (function() {
      var header = document.querySelector('.dm-landing-header');
      if (!header) return;
      window.addEventListener('scroll', function() {
        if (window.scrollY > 40) {
          header.classList.add('scrolled');
        } else {
          header.classList.remove('scrolled');
        }
      }, { passive: true });
    })();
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