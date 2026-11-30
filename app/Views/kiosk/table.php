<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= htmlspecialchars($pageTitle ?? 'Votre Table | DineManager') ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
  <style>
    :root {
      --kiosk-primary: #10B981;
      --kiosk-accent: #3B82F6;
      --kiosk-warning: #F59E0B;
      --kiosk-danger: #EF4444;
      --kiosk-bg: #0F172A;
      --kiosk-card-bg: #1E293B;
    }
    body {
      background: #0B1120;
      color: #F8FAFC;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      min-height: 100vh;
      overflow-x: hidden;
      user-select: none;
      -webkit-user-select: none;
    }
    .kiosk-navbar {
      background: #1E293B;
      border-bottom: 2px solid rgba(255, 255, 255, 0.08);
      padding: 0.75rem 1.5rem;
      min-height: 72px;
    }
    .timer-badge {
      font-size: 1.5rem;
      font-weight: 800;
      letter-spacing: 1px;
      font-family: monospace;
      padding: 0.35rem 1rem;
      border-radius: 12px;
      background: rgba(16, 185, 129, 0.15);
      color: #10B981;
      border: 1px solid #10B981;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
    }
    .timer-badge.warning {
      background: rgba(245, 158, 11, 0.2);
      color: #F59E0B;
      border-color: #F59E0B;
    }
    .timer-badge.danger {
      background: rgba(239, 68, 68, 0.25);
      color: #EF4444;
      border-color: #EF4444;
      animation: pulseDanger 1s infinite alternate;
    }
    @keyframes pulseDanger {
      from { transform: scale(1); box-shadow: 0 0 5px rgba(239,68,68,0.5); }
      to { transform: scale(1.05); box-shadow: 0 0 20px rgba(239,68,68,0.8); }
    }
    .alert-banner-3min {
      background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
      color: white;
      padding: 0.75rem 1.5rem;
      font-weight: 600;
      display: none;
      box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
    }
    .cat-pill {
      min-height: 48px;
      padding: 0.5rem 1.25rem;
      border-radius: 9999px;
      font-weight: 600;
      background: #1E293B;
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: #94A3B8;
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.2s ease;
    }
    .cat-pill.active {
      background: #10B981;
      color: white;
      border-color: #10B981;
      box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
    }
    .dish-card {
      background: #1E293B;
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      height: 100%;
      transition: transform 0.15s ease;
    }
    .dish-card:active {
      transform: scale(0.98);
    }
    .dish-img {
      width: 100%;
      height: 140px;
      object-fit: cover;
      background: #0F172A;
    }
    .dish-body {
      padding: 1rem;
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .btn-add-cart {
      min-height: 48px;
      border-radius: 12px;
      font-weight: 700;
      font-size: 1rem;
      background: #10B981;
      border: none;
      color: white;
      transition: all 0.15s ease;
    }
    .btn-add-cart:active {
      background: #059669;
      transform: scale(0.96);
    }
    .cart-sidebar {
      background: #1E293B;
      border-left: 2px solid rgba(255, 255, 255, 0.08);
      height: calc(100vh - 72px);
      display: flex;
      flex-direction: column;
    }
    .cart-items-list {
      flex: 1;
      overflow-y: auto;
      padding: 1rem;
    }
    .cart-item-row {
      background: rgba(255, 255, 255, 0.04);
      border-radius: 12px;
      padding: 0.75rem;
      margin-bottom: 0.5rem;
    }
    .qty-btn {
      width: 36px;
      height: 36px;
      border-radius: 8px;
      border: none;
      background: rgba(255, 255, 255, 0.15);
      color: white;
      font-weight: bold;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .qty-btn:active {
      background: #10B981;
    }
    .standby-screen {
      position: fixed;
      inset: 0;
      background: radial-gradient(circle at 50% 30%, #1E293B 0%, #0B1120 100%);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 2rem;
      z-index: 9999;
    }
    .standby-badge {
      font-size: 5rem;
      color: #10B981;
      margin-bottom: 1rem;
    }
  </style>
</head>
<body>

  <!-- ÉCRAN DE VEILLE / VERROUILLAGE (Si pas de session active) -->
  <div id="standbyScreen" class="standby-screen" style="display: <?= $session ? 'none' : 'flex' ?>;">
    <div class="standby-badge">
      <i class="bi bi-shield-lock"></i>
    </div>
    <h1 class="display-4 fw-bold mb-3" id="txtStandbyTitle">Table Libre</h1>
    <h3 class="text-secondary mb-4" id="txtStandbyTableNum">
      Table n°<?= htmlspecialchars((string)($tableId ? ($appareil['table_numero'] ?? $tableId) : 'Non assignée')) ?>
    </h3>
    <p class="fs-4 text-light max-w-600 mb-5" style="max-width: 600px;" id="txtStandbyInstruction">
      Pour commander à cette table, veuillez vous rendre à la borne d'accueil à l'entrée du restaurant pour choisir cette table.
    </p>
    <div class="d-flex gap-3">
      <button class="btn btn-outline-light rounded-pill px-4 py-3 fs-5" onclick="checkActiveSession()">
        <i class="bi bi-arrow-clockwise me-2"></i> <span id="txtRefreshSession">Actualiser</span>
      </button>
      <button class="btn btn-warning rounded-pill px-4 py-3 fs-5" onclick="appelerServeur()">
        <i class="bi bi-bell-fill me-2"></i> <span id="txtCallServerStandby">Appeler le serveur</span>
      </button>
    </div>
  </div>

  <!-- BANNIÈRE D'ALERTE 3 MINUTES (Critère 14) -->
  <div id="banner3Min" class="alert-banner-3min">
    <div class="container-fluid d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill fs-4 animate-bounce"></i>
        <span id="txtAlert3Min">Attention ! Votre session de commande expire dans moins de 3 minutes !</span>
      </div>
      <div>
        <button id="btnProlonger" class="btn btn-light fw-bold px-3 py-2 rounded-pill text-danger" style="min-height: 44px;" onclick="prolongerSession()">
          <i class="bi bi-hourglass-top me-1"></i> <span id="txtBtnProlonger">Prolonger (+5 min)</span>
        </button>
      </div>
    </div>
  </div>

  <!-- NAVBAR KIOSK TABLE -->
  <header class="kiosk-navbar d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3">
      <span class="badge bg-secondary fs-5 px-3 py-2 rounded-3">
        <i class="bi bi-geo-alt-fill me-1"></i>
        <span id="tableBadgeLabel">Table <?= htmlspecialchars((string)($session['table_numero'] ?? $tableId ?? '?')) ?></span>
      </span>

      <!-- MINUTERIE DINE MANAGER v2 (Critère 3 & 14) -->
      <div id="timerContainer" class="timer-badge" title="Temps restant pour composer et valider votre commande">
        <i class="bi bi-stopwatch"></i>
        <span id="timerCountdown">15:00</span>
      </div>
    </div>

    <!-- Actions rapides -->
    <div class="d-flex align-items-center gap-2">
      <!-- Bouton Appeler le serveur (Critère 15) -->
      <button class="btn btn-warning rounded-pill px-3 py-2 fw-bold d-flex align-items-center gap-2" style="min-height: 48px;" onclick="appelerServeur()">
        <i class="bi bi-bell-fill fs-5"></i>
        <span id="txtBtnCallServer">Appeler serveur</span>
      </button>

      <!-- Bouton Fin de repas & Sondage (Phase 5) -->
      <button class="btn btn-outline-info rounded-pill px-3 py-2 fw-bold" style="min-height: 48px;" onclick="openEndMealModal()">
        <i class="bi bi-flag-checkered me-1"></i> Fin de repas
      </button>

      <!-- Toggle Langue FR/EN -->
      <button class="btn btn-outline-light rounded-pill px-3 py-2 fw-semibold" style="min-height: 48px;" onclick="toggleLanguage()">
        <span id="langFlag">🇬🇧 English</span>
      </button>

      <!-- Bouton Quitter / Abandon -->
      <button class="btn btn-outline-danger rounded-circle p-2" style="width: 48px; height: 48px;" title="Abandonner la session" onclick="confirmAbandon()">
        <i class="bi bi-x-lg fs-5"></i>
      </button>
    </div>
  </header>

  <!-- CONTENU PRINCIPAL (Écran tactile 2 colonnes : Menu + Panier) -->
  <main class="container-fluid p-0">
    <div class="row g-0">
      
      <!-- COLONNE GAUCHE : MENU & SÉLECTEUR DE PLATS -->
      <div class="col-8 col-xl-9 p-3" style="height: calc(100vh - 72px); overflow-y: auto;">
        
        <!-- Barre de recherche & Filtres Catégories -->
        <div class="d-flex gap-2 overflow-x-auto pb-3 mb-2" style="scrollbar-width: none;">
          <button class="cat-pill active" data-cat="all" onclick="filterCategory('all', this)">
            <i class="bi bi-grid-fill me-1"></i> <span id="txtAllCategories">Tous les plats</span>
          </button>
          <?php foreach ($categories ?? [] as $cat): ?>
            <button class="cat-pill" data-cat="<?= htmlspecialchars($cat['code'] ?? '') ?>" onclick="filterCategory('<?= htmlspecialchars($cat['code'] ?? '') ?>', this)">
              <?= htmlspecialchars($cat['nom'] ?? '') ?>
            </button>
          <?php endforeach; ?>
        </div>

        <!-- Grille des plats disponibles -->
        <div class="row g-3" id="dishesGrid">
          <?php foreach ($dishes ?? [] as $d): ?>
            <div class="col-6 col-lg-4 col-xxl-3 dish-item" data-cat="<?= htmlspecialchars($d['category'] ?? '') ?>" data-name="<?= htmlspecialchars(strtolower($d['name'] ?? '')) ?>">
              <div class="dish-card">
                <img src="<?= htmlspecialchars($d['image'] ?? 'assets/img/dishes/dish_01.jpg') ?>" class="dish-img" alt="<?= htmlspecialchars($d['name'] ?? '') ?>" onerror="this.src='assets/img/dinemanager-logo.jpg'">
                <div class="dish-body">
                  <div>
                    <h5 class="fw-bold m-0 text-truncate text-white"><?= htmlspecialchars($d['name'] ?? '') ?></h5>
                    <small class="text-secondary d-block text-truncate"><?= htmlspecialchars($d['desc'] ?? '') ?></small>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="fs-5 fw-bold text-success"><?= number_format((float)($d['price'] ?? 0), 0, ',', ' ') ?> FCFA</span>
                    <button class="btn btn-add-cart px-3" onclick="addToCart(<?= (int)$d['dbId'] ?>, '<?= htmlspecialchars(addslashes($d['name'])) ?>', <?= (float)$d['price'] ?>)">
                      <i class="bi bi-plus-lg me-1"></i> <span class="d-none d-md-inline">Ajouter</span>
                    </button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- COLONNE DROITE : PANIER TACTILE & CALCUL DU TOTAL PAR LE SERVEUR -->
      <div class="col-4 col-xl-3 cart-sidebar">
        <div class="p-3 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
          <h5 class="m-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-basket-fill text-success"></i>
            <span id="txtCartTitle">Votre Commande</span>
          </h5>
          <span class="badge bg-success rounded-pill px-2 py-1" id="cartCountBadge">0</span>
        </div>

        <!-- Liste des articles -->
        <div class="cart-items-list" id="cartItemsList">
          <div class="text-center text-secondary py-5" id="cartEmptyMsg">
            <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
            <p id="txtEmptyCartDesc">Votre panier est vide.<br>Touchez un plat pour l'ajouter.</p>
          </div>
        </div>

        <!-- Pied du panier & Bouton de validation -->
        <div class="p-3 border-top border-secondary border-opacity-25 bg-black bg-opacity-25">
          <!-- Code promo -->
          <div class="input-group input-group-sm mb-2">
            <input type="text" id="inputPromoCode" class="form-control bg-dark text-white border-secondary" placeholder="Code promo..." style="text-transform:uppercase;">
            <button class="btn btn-outline-success" type="button" onclick="appliquerCodePromo()"><i class="bi bi-tag-fill me-1"></i>Appliquer</button>
          </div>
          <div id="promoFeedback" class="small mb-2" style="display:none;"></div>

          <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="text-secondary" id="txtSubTotalLabel">Sous-total</span>
            <span class="fw-bold" id="cartSubTotal">0 FCFA</span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-1" id="rowDiscount" style="display:none;">
            <span class="text-success small" id="txtDiscountLabel"><i class="bi bi-gift-fill me-1"></i>Remises</span>
            <span class="fw-bold text-success small" id="cartDiscount">-0 FCFA</span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fs-5 fw-bold text-white" id="txtTotalLabel">Total à payer</span>
            <span class="fs-4 fw-bold text-success" id="cartTotal">0 FCFA</span>
          </div>

          <button class="btn btn-success btn-lg w-100 rounded-pill py-3 fw-bold d-flex align-items-center justify-content-center gap-2" id="btnValidateOrder" style="min-height: 54px;" onclick="validateOrder()" disabled>
            <i class="bi bi-credit-card-2-front-fill fs-5"></i>
            <span id="txtBtnValidate">Passer au paiement</span>
          </button>
        </div>
      </div>

    </div>
  </main>

  <!-- MODAL PAIEMENT SIMULÉ & FACTURE (PHASE 4) -->
  <div class="modal fade" id="modalPaiement" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content text-white rounded-4" style="background: #1E293B; border: 2px solid #10B981;">
        <div class="modal-header border-secondary border-opacity-25">
          <h5 class="modal-title fw-bold"><i class="bi bi-credit-card-2-front-fill text-success me-2"></i>Paiement de votre commande</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <!-- Étape 1 : Choix du mode -->
          <div id="payStepSelect">
            <div class="text-center mb-4">
              <span class="text-secondary">Montant total à régler</span>
              <h2 class="fw-bold text-success m-0" id="payModalTotal">0 FCFA</h2>
            </div>

            <?php if (!empty($modeSecours)): ?>
              <div class="alert alert-warning py-2 small mb-3">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <strong>Mode secours actif :</strong> le paiement numérique est temporairement indisponible. Seul le règlement en espèces au comptoir est accepté.
              </div>
            <?php endif; ?>

            <div class="row g-2 mb-3">
              <div class="col-6 col-md-3">
                <button type="button" class="btn btn-outline-warning w-100 py-3 fw-bold pay-method-btn <?= empty($modeSecours) ? 'active' : '' ?>" data-method="momo_mtn" onclick="selectPayMethod('momo_mtn', this)" <?= !empty($modeSecours) ? 'disabled' : '' ?>>
                  <i class="bi bi-phone d-block fs-3 mb-1"></i> MTN MoMo
                </button>
              </div>
              <div class="col-6 col-md-3">
                <button type="button" class="btn btn-outline-warning w-100 py-3 fw-bold pay-method-btn" data-method="momo_orange" onclick="selectPayMethod('momo_orange', this)" <?= !empty($modeSecours) ? 'disabled' : '' ?>>
                  <i class="bi bi-phone-fill d-block fs-3 mb-1"></i> Orange Money
                </button>
              </div>
              <div class="col-6 col-md-3">
                <button type="button" class="btn btn-outline-info w-100 py-3 fw-bold pay-method-btn" data-method="carte" onclick="selectPayMethod('carte', this)" <?= !empty($modeSecours) ? 'disabled' : '' ?>>
                  <i class="bi bi-credit-card d-block fs-3 mb-1"></i> Carte
                </button>
              </div>
              <div class="col-6 col-md-3">
                <button type="button" class="btn btn-outline-success w-100 py-3 fw-bold pay-method-btn <?= !empty($modeSecours) ? 'active' : '' ?>" data-method="especes" onclick="selectPayMethod('especes', this)">
                  <i class="bi bi-cash-coin d-block fs-3 mb-1"></i> Espèces
                </button>
              </div>
            </div>

            <div class="mb-3" id="payPhoneGroup" style="display: <?= empty($modeSecours) ? 'block' : 'none' ?>;">
              <label class="form-label fw-semibold">Numéro Mobile Money</label>
              <input type="tel" id="payPhoneInput" class="form-control form-control-lg bg-dark text-white border-secondary" placeholder="Ex: 677000000">
            </div>

            <div class="mb-4">
              <label class="form-label fw-semibold">E-mail pour recevoir la facture (optionnel)</label>
              <input type="email" id="payEmailInput" class="form-control form-control-lg bg-dark text-white border-secondary" placeholder="client@exemple.com">
            </div>

            <button type="button" class="btn btn-success btn-lg w-100 rounded-pill py-3 fw-bold" onclick="initiateKioskPayment()">
              Confirmer et lancer le paiement &rarr;
            </button>
          </div>

          <!-- Étape 2 : Attente & Simulateur -->
          <div id="payStepWait" class="text-center py-3" style="display: none;">
            <div class="spinner-border text-success mb-3" style="width: 3rem; height: 3rem;"></div>
            <h4 class="fw-bold mb-2" id="payWaitTitle">Paiement en cours...</h4>
            <p class="text-secondary mb-3" id="payWaitInstructions"></p>
            <div class="p-3 rounded-3 mb-4" style="background: rgba(255,255,255,0.05);">
              <small class="text-secondary d-block">Référence transaction</small>
              <strong class="fs-5 font-monospace text-warning" id="payRefDisplay"></strong>
            </div>

            <div id="simControls" class="border border-secondary border-opacity-50 rounded-4 p-3">
              <small class="text-info d-block mb-2 fw-bold"><i class="bi bi-cpu me-1"></i>Mode Prestataire Simulé (Phase 4)</small>
              <div class="d-flex justify-content-center gap-2">
                <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" onclick="simulateWebhook('payment.success')">
                  <i class="bi bi-check-circle me-1"></i> Simuler Succès
                </button>
                <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" onclick="simulateWebhook('payment.failed')">
                  <i class="bi bi-x-circle me-1"></i> Simuler Échec
                </button>
              </div>
            </div>
          </div>

          <!-- Étape 3 : Succès & Facture -->
          <div id="payStepSuccess" class="text-center py-3" style="display: none;">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
            <h3 class="fw-bold mt-2">Paiement Confirmé !</h3>
            <p class="text-secondary mb-3">Votre commande a été transmise en cuisine et est en cours de préparation.</p>
            <div class="p-3 rounded-3 mb-4" style="background: rgba(16, 185, 129, 0.12); border: 1px dashed #10B981;">
              <div>Facture : <strong id="payInvoiceNum"></strong></div>
              <div>Commande : <strong id="payOrderNum"></strong></div>
            </div>
            <div class="d-grid gap-2">
              <a id="btnDownloadInvoice" href="#" target="_blank" class="btn btn-outline-light btn-lg rounded-pill">
                <i class="bi bi-file-earmark-pdf me-2"></i> Voir / Télécharger la facture
              </a>
              <button type="button" class="btn btn-success btn-lg rounded-pill fw-bold" data-bs-dismiss="modal" onclick="cart=[]; recalculerPanierServeur();">
                Terminer
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Configuration & Session
    let currentLang = '<?= htmlspecialchars($session['langue'] ?? 'fr') ?>';
    let sessionToken = '<?= htmlspecialchars($sessionToken ?? '') ?>';
    let tableId = <?= (int)($tableId ?? 0) ?>;
    let secondsRemaining = <?= (int)($session['secondes_restantes'] ?? 900) ?>;
    let prolongationUsed = <?= (int)($session['prolongation_utilisee'] ?? 0) ?>;
    let timerInterval = null;
    let cart = []; // [{ plat_id, nom, prix, quantite, remarques }]

    // Dictionnaire bilingue
    const I18N_TABLE = {
      fr: {
        allCat: "Tous les plats",
        cartTitle: "Votre Commande",
        emptyDesc: "Votre panier est vide.<br>Touchez un plat pour l'ajouter.",
        subTotal: "Sous-total",
        total: "Total à payer",
        validateBtn: "Passer au paiement",
        callServer: "Appeler serveur",
        langSwitch: "🇬🇧 English",
        alert3min: "Attention ! Votre session de commande expire dans moins de 3 minutes !",
        btnProlonger: "Prolonger (+5 min)",
        prolongSuccess: "Session prolongée de 5 minutes !",
        prolongError: "Impossible de prolonger la session.",
        abandonConfirm: "Voulez-vous vraiment annuler votre session et libérer cette table ?",
        expiredTitle: "Session Expirée",
        expiredDesc: "Votre session de commande a expiré. La table a été automatiquement libérée.",
        serverCalled: "Un serveur a été prévenu et arrive à votre table.",
        standbyTitle: "Table Libre",
        standbySub: "Pour commander à cette table, veuillez vous rendre à la borne d'accueil à l'entrée du restaurant."
      },
      en: {
        allCat: "All Dishes",
        cartTitle: "Your Order",
        emptyDesc: "Your cart is empty.<br>Tap a dish to add it.",
        subTotal: "Subtotal",
        total: "Total to pay",
        validateBtn: "Proceed to Payment",
        callServer: "Call Server",
        langSwitch: "🇫🇷 Français",
        alert3min: "Warning! Your order session will expire in less than 3 minutes!",
        btnProlonger: "Extend (+5 min)",
        prolongSuccess: "Session extended by 5 minutes!",
        prolongError: "Cannot extend session.",
        abandonConfirm: "Are you sure you want to cancel your session and release this table?",
        expiredTitle: "Session Expired",
        expiredDesc: "Your ordering session has expired. The table has been automatically released.",
        serverCalled: "A server has been notified and is coming to your table.",
        standbyTitle: "Available Table",
        standbySub: "To order at this table, please go to the self-service kiosk at the restaurant entrance."
      }
    };

    function toggleLanguage() {
      currentLang = (currentLang === 'fr') ? 'en' : 'fr';
      const t = I18N_TABLE[currentLang];
      document.getElementById('langFlag').textContent = t.langSwitch;
      document.getElementById('txtAllCategories').textContent = t.allCat;
      document.getElementById('txtCartTitle').textContent = t.cartTitle;
      document.getElementById('txtEmptyCartDesc').innerHTML = t.emptyDesc;
      document.getElementById('txtSubTotalLabel').textContent = t.subTotal;
      document.getElementById('txtTotalLabel').textContent = t.total;
      document.getElementById('txtBtnValidate').textContent = t.validateBtn;
      document.getElementById('txtBtnCallServer').textContent = t.callServer;
      document.getElementById('txtAlert3Min').textContent = t.alert3min;
      document.getElementById('txtBtnProlonger').textContent = t.btnProlonger;
    }

    // Gestion de la minuterie (Critère 3 & 14)
    function startTimer() {
      if (timerInterval) clearInterval(timerInterval);
      updateTimerDisplay();

      timerInterval = setInterval(() => {
        secondsRemaining--;
        updateTimerDisplay();

        if (secondsRemaining <= 0) {
          clearInterval(timerInterval);
          handleSessionExpired();
        }
      }, 1000);

      // Synchronisation périodique avec le serveur (toutes les 15s)
      setInterval(syncTimerWithServer, 15000);
    }

    function updateTimerDisplay() {
      const min = Math.floor(Math.max(0, secondsRemaining) / 60);
      const sec = Math.max(0, secondsRemaining) % 60;
      const formatted = String(min).padStart(2, '0') + ':' + String(sec).padStart(2, '0');

      const el = document.getElementById('timerCountdown');
      const container = document.getElementById('timerContainer');
      const banner = document.getElementById('banner3Min');

      if (el) el.textContent = formatted;

      if (secondsRemaining <= 180) { // Moins de 3 minutes (Critère 14)
        container.className = 'timer-badge danger';
        banner.style.display = 'block';
        if (prolongationUsed >= 1) {
          document.getElementById('btnProlonger').style.display = 'none';
        }
      } else if (secondsRemaining <= 300) {
        container.className = 'timer-badge warning';
        banner.style.display = 'none';
      } else {
        container.className = 'timer-badge';
        banner.style.display = 'none';
      }
    }

    async function syncTimerWithServer() {
      if (!sessionToken) return;
      try {
        const res = await fetch('api/kiosk/session?session_token=' + encodeURIComponent(sessionToken));
        const data = await res.json();
        if (data && typeof data.secondes_restantes === 'number') {
          secondsRemaining = data.secondes_restantes;
          prolongationUsed = data.prolongation_utilisee ? 1 : 0;
          if (!data.valide || secondsRemaining <= 0) {
            handleSessionExpired();
          }
        }
      } catch (e) {
        // Ignorer les erreurs temporaires réseau
      }
    }

    // Prolongation unique (+5 min) (Critère 14)
    async function prolongerSession() {
      try {
        const res = await fetch('api/kiosk/prolonger', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ session_token: sessionToken })
        });
        const json = await res.json();

        if (json.success) {
          prolongationUsed = 1;
          secondsRemaining = json.data.secondes_restantes;
          document.getElementById('btnProlonger').style.display = 'none';
          document.getElementById('banner3Min').style.display = 'none';
          alert(I18N_TABLE[currentLang].prolongSuccess);
        } else {
          alert(json.error || I18N_TABLE[currentLang].prolongError);
        }
      } catch (e) {
        alert("Erreur de connexion.");
      }
    }

    function handleSessionExpired() {
      alert(I18N_TABLE[currentLang].expiredDesc);
      // Reverrouiller l'écran
      document.getElementById('standbyScreen').style.display = 'flex';
      sessionToken = '';
    }

    // Appeler le serveur (Critère 15)
    async function appelerServeur() {
      try {
        const res = await fetch('api/kiosk/appeler-serveur', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ session_token: sessionToken, table_id: tableId })
        });
        const json = await res.json();
        alert(json.message || I18N_TABLE[currentLang].serverCalled);
      } catch (e) {
        alert("Erreur lors de l'appel serveur.");
      }
    }

    // Filtre de catégories
    function filterCategory(cat, btn) {
      document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      document.querySelectorAll('.dish-item').forEach(el => {
        if (cat === 'all' || el.getAttribute('data-cat') === cat) {
          el.style.display = 'block';
        } else {
          el.style.display = 'none';
        }
      });
    }

    // Gestion du panier tactile & calcul serveur
    function addToCart(platId, nom, prix) {
      const idx = cart.findIndex(i => i.plat_id === platId);
      if (idx !== -1) {
        cart[idx].quantite++;
      } else {
        cart.push({ plat_id: platId, nom: nom, prix: prix, quantite: 1 });
      }
      recalculerPanierServeur();
    }

    function changeQty(platId, delta) {
      const idx = cart.findIndex(i => i.plat_id === platId);
      if (idx !== -1) {
        cart[idx].quantite += delta;
        if (cart[idx].quantite <= 0) {
          cart.splice(idx, 1);
        }
      }
      recalculerPanierServeur();
    }

    let currentCodePromo = '';

    async function appliquerCodePromo() {
      const code = (document.getElementById('inputPromoCode').value || '').trim();
      currentCodePromo = code;
      await recalculerPanierServeur();
    }

    // CALCUL DU TOTAL PAR LE SERVEUR (Critère 5 & 15)
    async function recalculerPanierServeur() {
      renderCartUI();

      if (cart.length === 0) {
        document.getElementById('cartSubTotal').textContent = '0 FCFA';
        document.getElementById('cartTotal').textContent = '0 FCFA';
        if (document.getElementById('rowDiscount')) document.getElementById('rowDiscount').style.display = 'none';
        document.getElementById('btnValidateOrder').disabled = true;
        return;
      }

      try {
        const res = await fetch('api/kiosk/panier/calculer', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ items: cart, session_token: sessionToken, langue: currentLang, code_promo: currentCodePromo })
        });
        const json = await res.json();

        if (json.success) {
          const data = json.data;
          document.getElementById('cartSubTotal').textContent = new Intl.NumberFormat('fr-FR').format(data.total_brut) + ' FCFA';

          const rowDisc = document.getElementById('rowDiscount');
          if (data.remise_totale > 0) {
            rowDisc.style.display = 'flex';
            document.getElementById('cartDiscount').textContent = '-' + new Intl.NumberFormat('fr-FR').format(data.remise_totale) + ' FCFA';
          } else {
            rowDisc.style.display = 'none';
          }

          document.getElementById('cartTotal').textContent = new Intl.NumberFormat('fr-FR').format(data.total_net) + ' FCFA';
          document.getElementById('btnValidateOrder').disabled = false;

          const fb = document.getElementById('promoFeedback');
          if (currentCodePromo) {
            if (data.code_promo) {
              fb.className = 'small mb-2 text-success';
              fb.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Code ' + data.code_promo.code + ' appliqué (-' + new Intl.NumberFormat('fr-FR').format(data.remise_code_montant) + ' F)';
              fb.style.display = 'block';
            } else {
              fb.className = 'small mb-2 text-warning';
              fb.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1"></i>Code promo non applicable sur cette sélection';
              fb.style.display = 'block';
            }
          } else {
            fb.style.display = 'none';
          }
        } else {
          const fb = document.getElementById('promoFeedback');
          if (fb) {
            fb.className = 'small mb-2 text-danger';
            fb.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i>' + (json.error || "Code promo invalide");
            fb.style.display = 'block';
          }
          currentCodePromo = '';
        }
      } catch (e) {
        console.error("Erreur calcul panier :", e);
      }
    }

    function renderCartUI() {
      const list = document.getElementById('cartItemsList');
      const emptyMsg = document.getElementById('cartEmptyMsg');
      const badge = document.getElementById('cartCountBadge');

      const totalItems = cart.reduce((sum, i) => sum + i.quantite, 0);
      badge.textContent = totalItems;

      if (cart.length === 0) {
        emptyMsg.style.display = 'block';
        list.innerHTML = '';
        list.appendChild(emptyMsg);
        return;
      }

      emptyMsg.style.display = 'none';
      list.innerHTML = '';

      cart.forEach(item => {
        const row = document.createElement('div');
        row.className = 'cart-item-row';
        row.innerHTML = `
          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="fw-bold text-white">${item.nom}</span>
            <span class="text-success fw-bold">${new Intl.NumberFormat('fr-FR').format(item.prix * item.quantite)} F</span>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <small class="text-secondary">${new Intl.NumberFormat('fr-FR').format(item.prix)} F / u</small>
            <div class="d-flex align-items-center gap-2">
              <button class="qty-btn" onclick="changeQty(${item.plat_id}, -1)">-</button>
              <span class="fw-bold px-1">${item.quantite}</span>
              <button class="qty-btn" onclick="changeQty(${item.plat_id}, 1)">+</button>
            </div>
          </div>
        `;
        list.appendChild(row);
      });
    }

    async function confirmAbandon() {
      if (confirm(I18N_TABLE[currentLang].abandonConfirm)) {
        await fetch('api/kiosk/liberer-session', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ session_token: sessionToken })
        });
        window.location.href = 'kiosk/accueil';
      }
    }

    let selectedPayMethod = <?= !empty($modeSecours) ? "'especes'" : "'momo_mtn'" ?>;
    let activePayRef = '';
    let payPollTimer = null;

    function selectPayMethod(method, btn) {
      selectedPayMethod = method;
      document.querySelectorAll('.pay-method-btn').forEach(b => b.classList.remove('active'));
      if (btn) btn.classList.add('active');
      document.getElementById('payPhoneGroup').style.display = (method === 'momo_mtn' || method === 'momo_orange') ? 'block' : 'none';
    }

    function validateOrder() {
      document.getElementById('payModalTotal').textContent = document.getElementById('cartTotal').textContent;
      document.getElementById('payStepSelect').style.display = 'block';
      document.getElementById('payStepWait').style.display = 'none';
      document.getElementById('payStepSuccess').style.display = 'none';
      new bootstrap.Modal(document.getElementById('modalPaiement')).show();
    }

    async function initiateKioskPayment() {
      const phone = document.getElementById('payPhoneInput').value.trim();
      const email = document.getElementById('payEmailInput').value.trim();

      try {
        const res = await fetch('api/kiosk/paiement/initier', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            session_token: sessionToken,
            methode: selectedPayMethod,
            telephone: phone,
            email: email,
            items: cart,
            code_promo: currentCodePromo
          })
        });
        const json = await res.json();
        if (!json.success) {
          alert(json.error || 'Impossible d\'initier le paiement.');
          return;
        }

        activePayRef = json.data.reference_externe;
        document.getElementById('payStepSelect').style.display = 'none';
        document.getElementById('payStepWait').style.display = 'block';
        document.getElementById('payWaitInstructions').textContent = json.data.instructions || '';
        document.getElementById('payRefDisplay').textContent = activePayRef;
        document.getElementById('simControls').style.display = (selectedPayMethod === 'especes') ? 'none' : 'block';

        if (payPollTimer) clearInterval(payPollTimer);
        payPollTimer = setInterval(pollPaymentStatus, 2500);
      } catch (e) {
        alert('Erreur réseau lors du paiement.');
      }
    }

    async function pollPaymentStatus() {
      if (!activePayRef) return;
      try {
        const res = await fetch('api/kiosk/paiement/statut?ref=' + encodeURIComponent(activePayRef));
        const json = await res.json();
        if (json.success && json.data) {
          if (json.data.statut === 'confirme') {
            clearInterval(payPollTimer);
            showPaymentSuccess(json.data);
          } else if (json.data.statut === 'echoue') {
            clearInterval(payPollTimer);
            alert('Le paiement a échoué. Vous pouvez réessayer.');
            document.getElementById('payStepWait').style.display = 'none';
            document.getElementById('payStepSelect').style.display = 'block';
          }
        }
      } catch (e) { }
    }

    async function simulateWebhook(event) {
      if (!activePayRef) return;
      const res = await fetch('api/kiosk/paiement/simuler', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ reference_externe: activePayRef, event: event })
      });
      const json = await res.json();
      if (json.success && event === 'payment.success') {
        clearInterval(payPollTimer);
        showPaymentSuccess(json.data);
      } else if (!json.success || event !== 'payment.success') {
        clearInterval(payPollTimer);
        alert('Paiement simulé refusé.');
        document.getElementById('payStepWait').style.display = 'none';
        document.getElementById('payStepSelect').style.display = 'block';
      }
    }

    function showPaymentSuccess(data) {
      document.getElementById('payStepWait').style.display = 'none';
      document.getElementById('payStepSuccess').style.display = 'block';
      document.getElementById('payInvoiceNum').textContent = data.numero_facture || '-';
      document.getElementById('payOrderNum').textContent = data.numero_commande || '-';
      document.getElementById('btnDownloadInvoice').href = 'api/kiosk/facture?num=' + encodeURIComponent(data.numero_facture || '');
    }

    async function openEndMealModal() {
      const note = prompt("Merci pour votre visite !\nDonnez-nous une note de 1 à 5 étoiles (optionnel) :", "5");
      if (note === null) return;
      const rating = Math.max(1, Math.min(5, parseInt(note, 10) || 5));
      try {
        const res = await fetch('api/kiosk/terminer-repas', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ session_token: sessionToken, note_satisfaction: rating })
        });
        const json = await res.json();
        if (json.success) {
          alert(`Repas terminé ! Total session : ${new Intl.NumberFormat('fr-FR').format(json.data.total_recap)} FCFA (${json.data.numero_recap}).\nÀ bientôt !`);
          document.getElementById('standbyScreen').style.display = 'flex';
          sessionToken = '';
        } else {
          alert(json.error || 'Erreur lors de la clôture.');
        }
      } catch (e) {
        alert('Erreur de connexion.');
      }
    }

    async function checkActiveSession() {
      if (!tableId) return;
      // Vérifier si une session a été créée pour cette table
      window.location.reload();
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (sessionToken && secondsRemaining > 0) {
        startTimer();
      }
    });
  </script>
</body>
</html>
