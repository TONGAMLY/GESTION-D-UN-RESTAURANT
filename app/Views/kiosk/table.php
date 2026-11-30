<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= htmlspecialchars($pageTitle ?? 'Votre Table | DineManager') ?></title>
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
  <style>
    body {
      background: #FAF7EE;
      color: #2B1210;
      font-family: 'Source Sans 3', sans-serif;
      min-height: 100vh;
      overflow-x: hidden;
      user-select: none;
      -webkit-user-select: none;
    }
    .kiosk-navbar { background: #FFFFFF; border-bottom: 2px solid #E6DCBF; padding: 0.75rem 1.5rem; min-height: 72px; box-shadow: 0 2px 10px rgba(43, 18, 16, 0.05); }
    .timer-badge { font-size: 1.4rem; font-weight: 800; font-family: monospace; padding: 0.35rem 1rem; border-radius: 12px; background: #F3F8DC; color: #6F871E; border: 1px solid #BBCF4A; display: inline-flex; align-items: center; gap: 0.5rem; }
    .timer-badge.warning { background: #FFFDE0; color: #8C6A05; border-color: #F4EC6A; }
    .timer-badge.danger { background: #FDF1EE; color: #B42817; border-color: #A11F0C; animation: pulseDanger 1s infinite alternate; }
    @keyframes pulseDanger { from { transform: scale(1); } to { transform: scale(1.05); } }
    .alert-banner-3min { background: linear-gradient(135deg, #A11F0C 0%, #E73F0B 100%); color: #FFFDF9; padding: 0.75rem 1.5rem; font-weight: 600; display: none; }
    .cat-pill { min-height: 44px; padding: 0.45rem 1.15rem; border-radius: 9999px; font-weight: 600; background: #FFFFFF; border: 1px solid #E6DCBF; color: #6B524E; cursor: pointer; white-space: nowrap; }
    .cat-pill.active { background: #E73F0B; color: #FFFDF9; border-color: #E73F0B; }
    .dish-card { background: #FFFFFF; border: 1px solid #E6DCBF; border-radius: 16px; overflow: hidden; display: flex; flex-direction: column; height: 100%; box-shadow: 0 4px 12px rgba(43, 18, 16, 0.05); }
    .dish-img { width: 100%; height: 135px; object-fit: cover; background: #F3EEDF; }
    .dish-body { padding: 0.9rem; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
    .btn-add-cart { min-height: 44px; border-radius: 12px; font-weight: 700; background: #E73F0B; border: none; color: #FFFDF9; }
    .cart-sidebar { background: #FFFFFF; border-left: 2px solid #E6DCBF; height: calc(100vh - 72px); display: flex; flex-direction: column; }
    .cart-items-list { flex: 1; overflow-y: auto; padding: 1rem; }
    .cart-item-row { background: #FAF7EE; border: 1px solid #EFE7D2; border-radius: 12px; padding: 0.75rem; margin-bottom: 0.5rem; }
    .qty-btn { width: 34px; height: 34px; border-radius: 8px; border: 1px solid #E6DCBF; background: #FFFFFF; color: #2B1210; font-weight: bold; }
    .standby-screen, .meal-mode-screen {
      position: fixed;
      inset: 0;
      background: radial-gradient(circle at 50% 30%, #FFFDF7 0%, #FAF7EE 100%);
      color: #2B1210;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 2rem;
      z-index: 9990;
    }
    .meal-mode-screen { top: 72px; z-index: 1030; overflow-y: auto; justify-content: flex-start; padding-top: 3rem; }
    .star-btn { font-size: 2.2rem; background: transparent; border: none; color: #E6DCBF; cursor: pointer; }
    .star-btn.active { color: #E73F0B; }
  </style>
</head>
<body>

  <!-- ÉCRAN DE VEILLE / VERROUILLAGE -->
  <div id="standbyScreen" class="standby-screen" style="display: <?= $session ? 'none' : 'flex' ?>;">
    <div style="font-size: 4.5rem; color: #E73F0B;" class="mb-2"><i class="bi bi-shield-lock"></i></div>
    <h1 class="display-5 fw-bold mb-2" style="font-family: 'Montserrat', sans-serif;" id="txtStandbyTitle">Table disponible à l'accueil</h1>
    <h3 class="mb-3" style="color:#6B524E;" id="txtStandbyTableNum">
      Table n°<?= htmlspecialchars((string)($tableId ? ($appareil['table_numero'] ?? $tableId) : 'Non assignée')) ?>
    </h3>
    <p class="fs-5 mb-4" style="max-width: 600px; color:#6B524E;" id="txtStandbyInstruction">
      Pour commander à cette table, veuillez la sélectionner sur la borne d'accueil à l'entrée du restaurant.
    </p>
    <div id="standbyClosingMsg" class="alert alert-success d-none mb-4"></div>
    <div class="d-flex gap-3">
      <button class="btn btn-outline-secondary rounded-pill px-4 py-2 fs-5" onclick="syncSessionAndMenu()">
        <i class="bi bi-arrow-clockwise me-2"></i> <span id="txtRefreshSession">Actualiser</span>
      </button>
      <button class="btn rounded-pill px-4 py-2 fs-5 fw-bold text-white" style="background:#E73F0B; border:none;" onclick="appelerServeur()">
        <i class="bi bi-bell-fill me-2"></i> <span id="txtCallServerStandby">Appeler le serveur</span>
      </button>
    </div>
  </div>

  <!-- BANNIÈRE ALERTE EXPIRATION -->
  <div id="banner3Min" class="alert-banner-3min">
    <div class="container-fluid d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill fs-4"></i>
        <span id="txtAlert3Min">Votre session expire bientôt. Validez votre commande ou prolongez votre session !</span>
      </div>
      <button id="btnProlonger" class="btn btn-light fw-bold px-3 py-2 rounded-pill text-danger" onclick="prolongerSession()">
        <i class="bi bi-hourglass-top me-1"></i> <span id="txtBtnProlonger">Prolonger (+5 min)</span>
      </button>
    </div>
  </div>

  <!-- BANNIÈRE CONNEXION / MODE RALENTI -->
  <div id="connAlertBar" class="alert alert-danger m-0 py-2 text-center d-none">
    <i class="bi bi-wifi-off me-1"></i> Connexion perdue, reconnexion en cours… Votre panier reste sauvegardé.
  </div>

  <!-- NAVBAR -->
  <header class="kiosk-navbar d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3">
      <span class="badge bg-secondary fs-5 px-3 py-2 rounded-3">
        <i class="bi bi-geo-alt-fill me-1"></i>
        <span id="tableBadgeLabel">Table <?= htmlspecialchars((string)($session['table_numero'] ?? $tableId ?? '?')) ?></span>
      </span>
      <div id="timerContainer" class="timer-badge">
        <i class="bi bi-stopwatch"></i>
        <span id="timerCountdown"><?= str_pad((string)(int)($dureeAttributionMin ?? 10), 2, '0', STR_PAD_LEFT) ?>:00</span>
      </div>
      <span id="mealModeBadge" class="badge bg-success fs-6 px-3 py-2 d-none"><i class="bi bi-emoji-smile me-1"></i>Mode Repas</span>
    </div>

    <div class="d-flex align-items-center gap-2">
      <button class="btn btn-warning rounded-pill px-3 py-2 fw-bold" onclick="appelerServeur()">
        <i class="bi bi-bell-fill me-1"></i> <span id="txtBtnCallServer">Appeler le serveur</span>
      </button>
      <button id="btnBackToMealMode" class="btn btn-outline-success rounded-pill px-3 py-2 fw-bold d-none" onclick="showMealModeScreen(true)">
        <i class="bi bi-cup-hot me-1"></i> Mon repas
      </button>
      <button class="btn btn-outline-info rounded-pill px-3 py-2 fw-bold" onclick="openEndMealModal()">
        <i class="bi bi-flag-checkered me-1"></i> Repas terminé
      </button>
      <button class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-semibold" onclick="toggleLanguage()">
        <span id="langFlag">🇬🇧 English</span>
      </button>
      <button id="btnAbandonSession" class="btn btn-outline-danger rounded-circle p-2" style="width: 44px; height: 44px;" title="Abandonner" onclick="confirmAbandon()">
        <i class="bi bi-x-lg"></i>
      </button>
    </div>
  </header>

  <!-- ÉCRAN MODE REPAS (« Bon appétit ! » après 1er paiement validé) -->
  <div id="mealModeScreen" class="meal-mode-screen" style="display: none;">
    <div style="max-width: 720px; width: 100%;">
      <div style="font-size: 4rem; color: #10B981;" class="mb-2"><i class="bi bi-cup-hot-fill"></i></div>
      <h1 class="display-5 fw-bold mb-2" id="txtMealTitle">Bon appétit !</h1>
      <p class="text-secondary fs-5 mb-4" id="txtMealSubtitle">Votre commande est confirmée et prise en charge par nos équipes.</p>

      <div id="mealOrdersStatus" class="text-start mb-4"></div>

      <div class="row g-3">
        <div class="col-md-4">
          <button class="btn btn-success btn-lg w-100 py-3 rounded-4 fw-bold" onclick="showMealModeScreen(false)">
            <i class="bi bi-plus-circle d-block fs-3 mb-1"></i> Ajouter une commande
          </button>
        </div>
        <div class="col-md-4">
          <button class="btn btn-warning btn-lg w-100 py-3 rounded-4 fw-bold" onclick="appelerServeur()">
            <i class="bi bi-bell-fill d-block fs-3 mb-1"></i> Appeler le serveur
          </button>
        </div>
        <div class="col-md-4">
          <button class="btn btn-outline-info btn-lg w-100 py-3 rounded-4 fw-bold" onclick="openEndMealModal()">
            <i class="bi bi-flag-checkered d-block fs-3 mb-1"></i> Repas terminé
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- CONTENU PRINCIPAL MENU + PANIER -->
  <main class="container-fluid p-0">
    <div class="row g-0">
      <div class="col-8 col-xl-9 p-3" style="height: calc(100vh - 72px); overflow-y: auto;">
        <div class="d-flex gap-2 overflow-x-auto pb-3 mb-2" id="catPillsWrap">
          <button class="cat-pill active" data-cat="all" onclick="filterCategory('all', this)">
            <i class="bi bi-grid-fill me-1"></i> <span id="txtAllCategories">Tous les plats</span>
          </button>
          <?php foreach ($categories ?? [] as $cat): ?>
            <button class="cat-pill" data-cat="<?= htmlspecialchars($cat['code'] ?? '') ?>" onclick="filterCategory('<?= htmlspecialchars($cat['code'] ?? '') ?>', this)">
              <?= htmlspecialchars($cat['nom'] ?? '') ?>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="row g-3" id="dishesGrid">
          <?php foreach ($dishes ?? [] as $d): ?>
            <?php
              $hasPromo = isset($d['promoPrice']) && $d['promoPrice'] !== null && (float)$d['promoPrice'] < (float)$d['price'];
              $effectivePrice = $hasPromo ? (float)$d['promoPrice'] : (float)$d['price'];
            ?>
            <div class="col-6 col-lg-4 col-xxl-3 dish-item" data-cat="<?= htmlspecialchars($d['category'] ?? '') ?>">
              <div class="dish-card">
                <img src="<?= htmlspecialchars($d['image'] ?? 'assets/img/dishes/dish_01.jpg') ?>" class="dish-img" alt="<?= htmlspecialchars($d['name'] ?? '') ?>" onerror="this.src='assets/img/dinemanager-logo.jpg'">
                <div class="dish-body">
                  <div>
                    <div class="d-flex justify-content-between align-items-start gap-1">
                      <h5 class="fw-bold m-0 text-truncate" style="color:#2B1210;"><?= htmlspecialchars($d['name'] ?? '') ?></h5>
                      <small class="badge border" style="background:#FAF7EE; border-color:#E6DCBF !important; color:#6B524E;"><i class="bi bi-clock me-1"></i><?= (int)($d['prepTimeMin'] ?? 15) ?>m</small>
                    </div>
                    <small class="d-block text-truncate" style="color:#6B524E;"><?= htmlspecialchars($d['desc'] ?? '') ?></small>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-3">
                    <div>
                      <?php if ($hasPromo): ?>
                        <div class="text-decoration-line-through small" style="color:#947B76;"><?= number_format((float)$d['price'], 0, ',', ' ') ?> F</div>
                        <span class="fs-5 fw-bold" style="color:#E73F0B;"><?= number_format($effectivePrice, 0, ',', ' ') ?> FCFA</span>
                      <?php else: ?>
                        <span class="fs-5 fw-bold" style="color:#6F871E;"><?= number_format($effectivePrice, 0, ',', ' ') ?> FCFA</span>
                      <?php endif; ?>
                    </div>
                    <button class="btn btn-add-cart px-3" onclick="addToCart(<?= (int)$d['dbId'] ?>, '<?= htmlspecialchars(addslashes($d['name'])) ?>', <?= $effectivePrice ?>)">
                      <i class="bi bi-plus-lg"></i> Ajouter
                    </button>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-4 col-xl-3 cart-sidebar">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center" style="border-color:#EFE7D2 !important;">
          <h5 class="m-0 fw-bold d-flex align-items-center gap-2">
            <i class="bi bi-basket-fill" style="color:#E73F0B;"></i>
            <span id="txtCartTitle">Votre Commande</span>
          </h5>
          <span class="badge rounded-pill px-2 py-1 text-white" style="background:#E73F0B;" id="cartCountBadge">0</span>
        </div>

        <div class="cart-items-list" id="cartItemsList">
          <div class="text-center py-5" style="color:#6B524E;" id="cartEmptyMsg">
            <i class="bi bi-cart-x fs-1 d-block mb-2"></i>
            <p id="txtEmptyCartDesc">Votre panier est vide.<br>Touchez un plat pour l'ajouter.</p>
          </div>
        </div>

        <div class="p-3 border-top" style="border-color:#EFE7D2 !important; background:#FFFDF7;">
          <div class="input-group input-group-sm mb-2">
            <input type="text" id="inputPromoCode" class="form-control" style="border-color:#E6DCBF; text-transform:uppercase;" placeholder="Code promo...">
            <button class="btn btn-outline-secondary" type="button" onclick="appliquerCodePromo()"><i class="bi bi-tag-fill me-1"></i>Appliquer</button>
          </div>
          <div id="promoFeedback" class="small mb-2" style="display:none;"></div>

          <div class="d-flex justify-content-between align-items-center mb-1">
            <span style="color:#6B524E;" id="txtSubTotalLabel">Sous-total</span>
            <span class="fw-bold" id="cartSubTotal">0 FCFA</span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-1" id="rowDiscount" style="display:none;">
            <span class="small" style="color:#6F871E;"><i class="bi bi-gift-fill me-1"></i>Remises</span>
            <span class="fw-bold small" style="color:#6F871E;" id="cartDiscount">-0 FCFA</span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fs-5 fw-bold" style="color:#2B1210;" id="txtTotalLabel">Total à payer</span>
            <span class="fs-4 fw-bold" style="color:#E73F0B;" id="cartTotal">0 FCFA</span>
          </div>

          <button class="btn btn-lg w-100 rounded-pill py-3 fw-bold text-white" style="background:#E73F0B; border:none;" id="btnValidateOrder" onclick="validateOrder()" disabled>
            <i class="bi bi-credit-card-2-front-fill me-1"></i>
            <span id="txtBtnValidate">Passer au paiement</span>
          </button>
        </div>
      </div>
    </div>
  </main>

  <!-- MODAL PAIEMENT -->
  <div class="modal fade" id="modalPaiement" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content rounded-4" style="background: #FFFFFF; color: #2B1210; border: 2px solid #E73F0B;">
        <div class="modal-header" style="border-color: #EFE7D2;">
          <h5 class="modal-title fw-bold"><i class="bi bi-credit-card-2-front-fill me-2" style="color:#E73F0B;"></i>Paiement de votre commande</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div id="payStepSelect">
            <div class="text-center mb-3">
              <span style="color:#6B524E;">Montant total à régler</span>
              <h2 class="fw-bold m-0" style="color:#E73F0B;" id="payModalTotal">0 FCFA</h2>
            </div>

            <?php if (!empty($modeSecours)): ?>
              <div class="alert alert-warning py-2 small mb-3">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <strong>Mode secours actif :</strong> seul le règlement en espèces au comptoir est accepté.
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

            <div class="mb-2" id="payPhoneGroup">
              <label class="form-label fw-semibold">Numéro Mobile Money / WhatsApp</label>
              <input type="tel" id="payPhoneInput" class="form-control" style="border-color:#E6DCBF;" placeholder="Ex: 677000000">
            </div>

            <div class="mb-2">
              <label class="form-label fw-semibold">E-mail pour recevoir la facture (optionnel)</label>
              <input type="email" id="payEmailInput" class="form-control" style="border-color:#E6DCBF;" placeholder="client@exemple.com">
            </div>
            <p class="small mb-3" style="color:#6B524E;">
              <i class="bi bi-shield-lock me-1"></i>Vos coordonnées ne servent qu'à l'envoi de votre facture et sont effacées automatiquement après la session.
            </p>

            <button type="button" id="btnLaunchPay" class="btn btn-lg w-100 rounded-pill py-3 fw-bold text-white" style="background:#E73F0B; border:none;" onclick="initiateKioskPayment()">
              Confirmer et lancer le paiement &rarr;
            </button>
          </div>

          <div id="payStepWait" class="text-center py-3" style="display: none;">
            <div class="spinner-border mb-3" style="width: 3rem; height: 3rem; color:#E73F0B;"></div>
            <h4 class="fw-bold mb-2">En attente de confirmation...</h4>
            <p class="mb-3" style="color:#6B524E;" id="payWaitInstructions"></p>
            <div class="p-3 rounded-3 mb-4" style="background: #FAF7EE; border: 1px solid #E6DCBF;">
              <small class="d-block" style="color:#6B524E;">Référence transaction</small>
              <strong class="fs-5 font-monospace" style="color:#E73F0B;" id="payRefDisplay"></strong>
            </div>

            <div id="simControls" class="border rounded-4 p-3" style="border-color:#E6DCBF !important; background:#FAF7EE;">
              <small class="d-block mb-2 fw-bold" style="color:#6B524E;"><i class="bi bi-cpu me-1"></i>Mode Prestataire Simulé</small>
              <div class="d-flex justify-content-center gap-2">
                <button type="button" class="btn btn-success rounded-pill px-4 fw-bold" onclick="simulateWebhook('payment.success')">Simuler Succès</button>
                <button type="button" class="btn btn-danger rounded-pill px-4 fw-bold" onclick="simulateWebhook('payment.failed')">Simuler Échec</button>
              </div>
            </div>
          </div>

          <div id="payStepSuccess" class="text-center py-3" style="display: none;">
            <i class="bi bi-check-circle-fill" style="font-size: 4rem; color:#6F871E;"></i>
            <h3 class="fw-bold mt-2">Bienvenue ! Votre commande est en cours de préparation</h3>
            <div class="p-3 rounded-3 my-3" style="background: #F3F8DC; border: 1px dashed #6F871E;">
              <div>Facture : <strong id="payInvoiceNum"></strong> &middot; Commande : <strong id="payOrderNum"></strong></div>
            </div>
            <div class="d-flex justify-content-center mb-3" id="payQrWrap"></div>
            <div class="d-grid gap-2">
              <a id="btnDownloadInvoice" href="#" target="_blank" class="btn btn-outline-secondary btn-lg rounded-pill">
                <i class="bi bi-file-earmark-pdf me-2"></i> Télécharger la facture PDF
              </a>
              <a id="btnWhatsappInvoice" href="#" target="_blank" class="btn btn-outline-success btn-lg rounded-pill d-none">
                <i class="bi bi-whatsapp me-2"></i> Recevoir la facture sur WhatsApp
              </a>
              <button type="button" class="btn btn-lg rounded-pill fw-bold text-white" style="background:#E73F0B; border:none;" data-bs-dismiss="modal" onclick="afterPaymentComplete()">
                Passer au mode repas
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL FIN DE REPAS & SONDAGE 1-CLIC (Section 7.8) -->
  <div class="modal fade" id="modalEndMeal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4" style="background: #FFFFFF; color: #2B1210; border: 2px solid #BBCF4A;">
        <div class="modal-body text-center p-4">
          <i class="bi bi-star-fill" style="font-size: 3rem; color: #E73F0B;"></i>
          <h4 class="fw-bold mt-2">Merci pour votre visite !</h4>
          <p class="small" style="color:#6B524E;">Comment évaluez-vous votre expérience aujourd'hui ?</p>
          <div id="unservedWarning" class="alert alert-warning small d-none">
            <i class="bi bi-exclamation-triangle me-1"></i> Certaines commandes sont encore en cours de service. Confirmez-vous la fin de repas ?
          </div>
          <div class="d-flex justify-content-center gap-2 my-3" id="ratingStars">
            <button type="button" class="star-btn active" onclick="setRating(1)">★</button>
            <button type="button" class="star-btn active" onclick="setRating(2)">★</button>
            <button type="button" class="star-btn active" onclick="setRating(3)">★</button>
            <button type="button" class="star-btn active" onclick="setRating(4)">★</button>
            <button type="button" class="star-btn active" onclick="setRating(5)">★</button>
          </div>
          <div class="d-grid gap-2">
            <button type="button" class="btn btn-lg rounded-pill fw-bold text-white" style="background:#E73F0B; border:none;" onclick="submitEndMeal(true)">Valider &amp; Terminer le repas</button>
            <button type="button" class="btn btn-outline-secondary rounded-pill" onclick="submitEndMeal(false)">Passer le sondage et terminer</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL PLAT ÉPUISÉ APRÈS PAIEMENT (Section 7.5.3 & 9) -->
  <div class="modal fade" id="modalOutOfStockAlert" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4" style="background: #FFFFFF; color: #2B1210; border: 2px solid #A11F0C;">
        <div class="modal-body text-center p-4">
          <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 3rem;"></i>
          <h4 class="fw-bold mt-2">Plat épuisé en cuisine</h4>
          <p class="text-secondary" id="oosAlertMsg">Un plat de votre commande vient d'être signalé épuisé.</p>
          <div class="d-grid gap-2 mt-3">
            <button type="button" class="btn btn-danger rounded-pill fw-bold" onclick="refundOutOfStockLine()">
              <i class="bi bi-arrow-counterclockwise me-1"></i> Demander le remboursement automatique de cette ligne
            </button>
            <button type="button" class="btn btn-outline-success rounded-pill" data-bs-dismiss="modal" onclick="showMealModeScreen(false)">
              <i class="bi bi-plus-circle me-1"></i> Choisir un plat de remplacement
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script>
    let currentLang = '<?= htmlspecialchars($session['langue'] ?? 'fr') ?>';
    let sessionToken = '<?= htmlspecialchars($sessionToken ?? '') ?>';
    let sessionEtat = '<?= htmlspecialchars($session['etat'] ?? 'aucune') ?>';
    let tableId = <?= (int)($tableId ?? 0) ?>;
    let secondsRemaining = <?= (int)($session['secondes_restantes'] ?? (($dureeAttributionMin ?? 10) * 60)) ?>;
    let prolongationUsed = <?= (int)($session['prolongation_utilisee'] ?? 0) ?>;
    let hasUnservedOrders = false;
    let timerInterval = null;
    let cart = [];
    let currentCat = 'all';
    let currentCodePromo = '';
    let selectedPayMethod = <?= !empty($modeSecours) ? "'especes'" : "'momo_mtn'" ?>;
    let activePayRef = '';
    let payPollTimer = null;
    let idempotencyKey = '';
    let selectedRating = 5;
    let forceMealMenuOpen = false;
    let handledOosLineIds = new Set();
    let currentOosLineId = 0;
    let syncFailures = 0;
    let syncPollMs = 3000;
    let syncIntervalHandle = null;

    const I18N_TABLE = {
      fr: {
        allCat: "Tous les plats", cartTitle: "Votre Commande", emptyDesc: "Votre panier est vide.<br>Touchez un plat pour l'ajouter.",
        subTotal: "Sous-total", total: "Total à payer", validateBtn: "Passer au paiement", callServer: "Appeler le serveur",
        langSwitch: "🇬🇧 English", alert3min: "Votre session expire bientôt. Validez votre commande ou prolongez votre session !",
        btnProlonger: "Prolonger (+5 min)", prolongSuccess: "Session prolongée de 5 minutes !", prolongError: "Impossible de prolonger.",
        abandonConfirm: "Voulez-vous vraiment annuler votre session et libérer cette table ?", expiredDesc: "Votre session a expiré, veuillez retourner à l'accueil.",
        serverCalled: "Un serveur a été prévenu et arrive à votre table.", mealTitle: "Bon appétit !"
      },
      en: {
        allCat: "All Dishes", cartTitle: "Your Order", emptyDesc: "Your cart is empty.<br>Tap a dish to add it.",
        subTotal: "Subtotal", total: "Total to pay", validateBtn: "Proceed to Payment", callServer: "Call Server",
        langSwitch: "🇫🇷 Français", alert3min: "Your session is expiring soon. Complete your order or extend!",
        btnProlonger: "Extend (+5 min)", prolongSuccess: "Session extended by 5 minutes!", prolongError: "Cannot extend session.",
        abandonConfirm: "Cancel your session and release this table?", expiredDesc: "Your session has expired. Please return to the reception kiosk.",
        serverCalled: "A server has been notified and is coming to your table.", mealTitle: "Enjoy your meal!"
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
      document.getElementById('txtMealTitle').textContent = t.mealTitle;
    }

    function startTimer() {
      if (timerInterval) clearInterval(timerInterval);
      updateTimerDisplay();
      timerInterval = setInterval(() => {
        if (sessionEtat !== 'ouverte') return;
        secondsRemaining--;
        updateTimerDisplay();
        if (secondsRemaining <= 0) {
          clearInterval(timerInterval);
          handleSessionExpired();
        }
      }, 1000);
    }

    function updateTimerDisplay() {
      const container = document.getElementById('timerContainer');
      const banner = document.getElementById('banner3Min');
      if (sessionEtat === 'active') {
        container.style.display = 'none';
        banner.style.display = 'none';
        return;
      }
      container.style.display = 'inline-flex';
      const min = Math.floor(Math.max(0, secondsRemaining) / 60);
      const sec = Math.max(0, secondsRemaining) % 60;
      document.getElementById('timerCountdown').textContent = String(min).padStart(2, '0') + ':' + String(sec).padStart(2, '0');
      const alerteSec = <?= (int)($alerteExpirationMin ?? 3) ?> * 60;
      if (secondsRemaining <= alerteSec && sessionEtat === 'ouverte') {
        container.className = 'timer-badge danger';
        banner.style.display = 'block';
        document.getElementById('btnProlonger').style.display = (prolongationUsed >= 1) ? 'none' : 'inline-block';
      } else if (secondsRemaining <= alerteSec + 120) {
        container.className = 'timer-badge warning';
        banner.style.display = 'none';
      } else {
        container.className = 'timer-badge';
        banner.style.display = 'none';
      }
    }

    function showMealModeScreen(show) {
      forceMealMenuOpen = !show;
      document.getElementById('mealModeScreen').style.display = show ? 'flex' : 'none';
      document.getElementById('btnBackToMealMode').classList.toggle('d-none', show || sessionEtat !== 'active');
    }

    function applySessionState(data) {
      if (data.jeton_session) sessionToken = data.jeton_session;
      sessionEtat = data.etat || 'aucune';
      hasUnservedOrders = Boolean(data.has_unserved);

      if (sessionEtat === 'ouverte' || sessionEtat === 'paiement_en_cours' || sessionEtat === 'active') {
        document.getElementById('standbyScreen').style.display = 'none';
        if (data.table_numero) document.getElementById('tableBadgeLabel').textContent = 'Table ' + data.table_numero;
        secondsRemaining = Number(data.secondes_restantes || 0);
        prolongationUsed = data.prolongation_utilisee ? 1 : 0;
        if (!timerInterval) startTimer();
        updateTimerDisplay();

        const isActiveMeal = (sessionEtat === 'active');
        document.getElementById('mealModeBadge').classList.toggle('d-none', !isActiveMeal);
        document.getElementById('btnAbandonSession').classList.toggle('d-none', isActiveMeal);
        if (isActiveMeal) {
          renderMealOrders(data.commandes || []);
          if (!forceMealMenuOpen) showMealModeScreen(true);
        } else {
          document.getElementById('mealModeScreen').style.display = 'none';
        }

        // Alerte plat épuisé après paiement
        const oos = data.lignes_epuisees || [];
        if (oos.length > 0 && !handledOosLineIds.has(oos[0].line_id)) {
          currentOosLineId = Number(oos[0].line_id);
          handledOosLineIds.add(currentOosLineId);
          document.getElementById('oosAlertMsg').textContent = `Le plat « ${oos[0].nom_plat} » (${oos[0].numero_commande}) vient d'être déclaré épuisé par la cuisine.`;
          bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOutOfStockAlert')).show();
        }
      } else {
        document.getElementById('standbyScreen').style.display = 'flex';
        document.getElementById('mealModeScreen').style.display = 'none';
        if (sessionEtat === 'expiree') {
          sessionToken = '';
          cart = [];
          renderCartUI();
        }
      }
    }

    function renderMealOrders(cmds) {
      const box = document.getElementById('mealOrdersStatus');
      if (!cmds.length) { box.innerHTML = ''; return; }
      const labels = { en_attente: 'En attente cuisine', en_preparation: 'En préparation', prete: 'Prête à servir !', servie: 'Servie' };
      box.innerHTML = '<div class="p-3 rounded-4" style="background:rgba(255,255,255,0.06);">' +
        '<h6 class="fw-bold mb-2">Vos commandes de la session :</h6>' +
        cmds.map(c => `<div class="d-flex justify-content-between py-1 border-bottom border-secondary border-opacity-25">
          <span><strong>${c.numero_commande}</strong> (${Number(c.total).toLocaleString('fr-FR')} FCFA)</span>
          <span class="badge bg-info text-dark">${labels[c.statut] || c.statut}</span>
        </div>`).join('') + '</div>';
    }

    async function syncSessionAndMenu() {
      try {
        const qs = sessionToken ? ('session_token=' + encodeURIComponent(sessionToken)) : ('table_id=' + tableId);
        const [sRes, mRes] = await Promise.all([
          fetch('api/kiosk/session?' + qs + '&_=' + Date.now(), { cache: 'no-store' }),
          fetch('api/kiosk/menu?_=' + Date.now(), { cache: 'no-store' })
        ]);
        const sData = await sRes.json();
        const mData = await mRes.json();
        syncFailures = 0;
        document.getElementById('connAlertBar').classList.add('d-none');
        if (syncPollMs !== 3000) startSyncLoop(3000);

        if (sData) applySessionState(sData);
        const mPayload = (mData && mData.data) ? mData.data : mData;
        if (mData && mData.success && mPayload && Array.isArray(mPayload.dishes)) {
          refreshMenuGrid(mPayload.dishes);
        }
      } catch (e) {
        syncFailures++;
        if (syncFailures >= 2) {
          document.getElementById('connAlertBar').classList.remove('d-none');
          if (syncPollMs !== 5000) startSyncLoop(5000);
        }
      }
    }

    function refreshMenuGrid(dishes) {
      const grid = document.getElementById('dishesGrid');
      grid.innerHTML = '';
      dishes.forEach(d => {
        const hasPromo = d.promoPrice !== null && d.promoPrice < d.price;
        const effPrice = hasPromo ? d.promoPrice : d.price;
        const visible = (currentCat === 'all' || d.category === currentCat) ? 'block' : 'none';
        const priceHtml = hasPromo
          ? `<div class="text-decoration-line-through small" style="color:#947B76;">${Number(d.price).toLocaleString('fr-FR')} F</div><span class="fs-5 fw-bold" style="color:#E73F0B;">${Number(effPrice).toLocaleString('fr-FR')} FCFA</span>`
          : `<span class="fs-5 fw-bold" style="color:#6F871E;">${Number(effPrice).toLocaleString('fr-FR')} FCFA</span>`;

        const col = document.createElement('div');
        col.className = 'col-6 col-lg-4 col-xxl-3 dish-item';
        col.setAttribute('data-cat', d.category || '');
        col.style.display = visible;
        col.innerHTML = `
          <div class="dish-card">
            <img src="${d.image || 'assets/img/dishes/dish_01.jpg'}" class="dish-img" onerror="this.src='assets/img/dinemanager-logo.jpg'">
            <div class="dish-body">
              <div>
                <div class="d-flex justify-content-between align-items-start gap-1">
                  <h5 class="fw-bold m-0 text-truncate" style="color:#2B1210;">${d.name}</h5>
                  <small class="badge border" style="background:#FAF7EE; border-color:#E6DCBF !important; color:#6B524E;"><i class="bi bi-clock me-1"></i>${d.prepTimeMin || 15}m</small>
                </div>
                <small class="d-block text-truncate" style="color:#6B524E;">${d.desc || ''}</small>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-3">
                <div>${priceHtml}</div>
                <button class="btn btn-add-cart px-3" onclick="addToCart(${d.dbId}, '${String(d.name).replace(/'/g, "\\'")}', ${effPrice})">
                  <i class="bi bi-plus-lg"></i> Ajouter
                </button>
              </div>
            </div>
          </div>`;
        grid.appendChild(col);
      });
    }

    function startSyncLoop(ms) {
      if (syncIntervalHandle) clearInterval(syncIntervalHandle);
      syncPollMs = ms;
      syncIntervalHandle = setInterval(syncSessionAndMenu, syncPollMs);
    }

    async function prolongerSession() {
      const res = await fetch('api/kiosk/prolonger', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_token: sessionToken })
      });
      const json = await res.json();
      if (json.success) {
        const d = json.data || json;
        prolongationUsed = 1;
        secondsRemaining = d.secondes_restantes;
        updateTimerDisplay();
        alert(I18N_TABLE[currentLang].prolongSuccess);
      } else {
        alert(json.error || I18N_TABLE[currentLang].prolongError);
      }
    }

    function handleSessionExpired() {
      alert(I18N_TABLE[currentLang].expiredDesc);
      document.getElementById('standbyScreen').style.display = 'flex';
      sessionToken = '';
      cart = [];
      renderCartUI();
    }

    async function appelerServeur() {
      const res = await fetch('api/kiosk/appeler-serveur', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_token: sessionToken, table_id: tableId })
      });
      const json = await res.json();
      alert(json.message || I18N_TABLE[currentLang].serverCalled);
    }

    function filterCategory(cat, btn) {
      currentCat = cat;
      document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      document.querySelectorAll('.dish-item').forEach(el => {
        el.style.display = (cat === 'all' || el.getAttribute('data-cat') === cat) ? 'block' : 'none';
      });
    }

    function addToCart(platId, nom, prix) {
      const idx = cart.findIndex(i => i.plat_id === platId);
      if (idx !== -1) cart[idx].quantite++; else cart.push({ plat_id: platId, nom: nom, prix: prix, quantite: 1 });
      recalculerPanierServeur();
    }

    function changeQty(platId, delta) {
      const idx = cart.findIndex(i => i.plat_id === platId);
      if (idx !== -1) { cart[idx].quantite += delta; if (cart[idx].quantite <= 0) cart.splice(idx, 1); }
      recalculerPanierServeur();
    }

    function appliquerCodePromo() {
      currentCodePromo = (document.getElementById('inputPromoCode').value || '').trim();
      recalculerPanierServeur();
    }

    async function recalculerPanierServeur() {
      renderCartUI();
      if (cart.length === 0) {
        document.getElementById('cartSubTotal').textContent = '0 FCFA';
        document.getElementById('cartTotal').textContent = '0 FCFA';
        document.getElementById('rowDiscount').style.display = 'none';
        document.getElementById('btnValidateOrder').disabled = true;
        return;
      }
      const res = await fetch('api/kiosk/panier/calculer', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items: cart, session_token: sessionToken, langue: currentLang, code_promo: currentCodePromo })
      });
      const json = await res.json();
      const fb = document.getElementById('promoFeedback');
      if (json.success) {
        const data = json.data || json;
        document.getElementById('cartSubTotal').textContent = Number(data.total_brut).toLocaleString('fr-FR') + ' FCFA';
        const rowDisc = document.getElementById('rowDiscount');
        if (data.remise_totale > 0) {
          rowDisc.style.display = 'flex';
          document.getElementById('cartDiscount').textContent = '-' + Number(data.remise_totale).toLocaleString('fr-FR') + ' FCFA';
        } else { rowDisc.style.display = 'none'; }
        document.getElementById('cartTotal').textContent = Number(data.total_net).toLocaleString('fr-FR') + ' FCFA';
        document.getElementById('btnValidateOrder').disabled = false;
        if (currentCodePromo) {
          fb.style.display = 'block';
          fb.className = data.code_promo ? 'small mb-2 text-success' : 'small mb-2 text-warning';
          fb.textContent = data.code_promo ? (`Code ${data.code_promo.code} appliqué`) : 'Code non applicable';
        } else { fb.style.display = 'none'; }
      } else {
        fb.style.display = 'block'; fb.className = 'small mb-2 text-danger';
        fb.textContent = json.error || 'Code promo invalide';
        currentCodePromo = '';
      }
    }

    function renderCartUI() {
      const list = document.getElementById('cartItemsList');
      const emptyMsg = document.getElementById('cartEmptyMsg');
      document.getElementById('cartCountBadge').textContent = cart.reduce((s, i) => s + i.quantite, 0);
      if (cart.length === 0) {
        emptyMsg.style.display = 'block'; list.innerHTML = ''; list.appendChild(emptyMsg); return;
      }
      emptyMsg.style.display = 'none';
      list.innerHTML = cart.map(item => `
        <div class="cart-item-row">
          <div class="d-flex justify-content-between mb-1"><span class="fw-bold">${item.nom}</span><span class="text-success fw-bold">${Number(item.prix*item.quantite).toLocaleString('fr-FR')} F</span></div>
          <div class="d-flex justify-content-between align-items-center">
            <small class="text-secondary">${Number(item.prix).toLocaleString('fr-FR')} F/u</small>
            <div class="d-flex align-items-center gap-2">
              <button class="qty-btn" onclick="changeQty(${item.plat_id}, -1)">-</button>
              <span class="fw-bold">${item.quantite}</span>
              <button class="qty-btn" onclick="changeQty(${item.plat_id}, 1)">+</button>
            </div>
          </div>
        </div>`).join('');
    }

    async function confirmAbandon() {
      if (confirm(I18N_TABLE[currentLang].abandonConfirm)) {
        await fetch('api/kiosk/liberer-session', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ session_token: sessionToken })
        });
        window.location.href = 'kiosk/accueil';
      }
    }

    function selectPayMethod(method, btn) {
      selectedPayMethod = method;
      document.querySelectorAll('.pay-method-btn').forEach(b => b.classList.remove('active'));
      if (btn) btn.classList.add('active');
    }

    function validateOrder() {
      idempotencyKey = 'TBL-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
      document.getElementById('payModalTotal').textContent = document.getElementById('cartTotal').textContent;
      document.getElementById('payStepSelect').style.display = 'block';
      document.getElementById('payStepWait').style.display = 'none';
      document.getElementById('payStepSuccess').style.display = 'none';
      document.getElementById('btnLaunchPay').disabled = false;
      bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPaiement')).show();
    }

    async function initiateKioskPayment() {
      const btn = document.getElementById('btnLaunchPay');
      btn.disabled = true;
      const phone = document.getElementById('payPhoneInput').value.trim();
      const email = document.getElementById('payEmailInput').value.trim();
      try {
        const res = await fetch('api/kiosk/paiement/initier', {
          method: 'POST', headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            session_token: sessionToken, methode: selectedPayMethod,
            telephone: phone, email: email, items: cart, code_promo: currentCodePromo,
            source: 'table', idempotency_key: idempotencyKey
          })
        });
        const json = await res.json();
        if (!json.success) { btn.disabled = false; alert(json.error || 'Erreur paiement'); return; }
        const pData = json.data || json;
        activePayRef = pData.reference_externe;
        document.getElementById('payStepSelect').style.display = 'none';
        document.getElementById('payStepWait').style.display = 'block';
        document.getElementById('payWaitInstructions').textContent = pData.instructions || '';
        document.getElementById('payRefDisplay').textContent = activePayRef;
        document.getElementById('simControls').style.display = (selectedPayMethod === 'especes') ? 'none' : 'block';
        if (payPollTimer) clearInterval(payPollTimer);
        payPollTimer = setInterval(pollPaymentStatus, 2500);
      } catch (e) {
        btn.disabled = false;
        alert('Erreur réseau.');
      }
    }

    async function pollPaymentStatus() {
      if (!activePayRef) return;
      try {
        const res = await fetch('api/kiosk/paiement/statut?ref=' + encodeURIComponent(activePayRef));
        const json = await res.json();
        if (json.success) {
          const pData = json.data || json;
          if (pData.statut === 'confirme') { clearInterval(payPollTimer); showPaymentSuccess(pData); }
          else if (pData.statut === 'echoue') {
            clearInterval(payPollTimer); alert('Le paiement a échoué.');
            document.getElementById('payStepWait').style.display = 'none';
            document.getElementById('payStepSelect').style.display = 'block';
            document.getElementById('btnLaunchPay').disabled = false;
          }
        }
      } catch (e) { }
    }

    async function simulateWebhook(event) {
      if (!activePayRef) return;
      const res = await fetch('api/kiosk/paiement/simuler', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ reference_externe: activePayRef, event: event })
      });
      const json = await res.json();
      clearInterval(payPollTimer);
      if (json.success && event === 'payment.success') showPaymentSuccess(json.data || json);
      else {
        alert('Paiement simulé refusé.');
        document.getElementById('payStepWait').style.display = 'none';
        document.getElementById('payStepSelect').style.display = 'block';
        document.getElementById('btnLaunchPay').disabled = false;
      }
    }

    function showPaymentSuccess(data) {
      document.getElementById('payStepWait').style.display = 'none';
      document.getElementById('payStepSuccess').style.display = 'block';
      document.getElementById('payInvoiceNum').textContent = data.numero_facture || '-';
      document.getElementById('payOrderNum').textContent = data.numero_commande || '-';
      const factUrl = new URL('api/kiosk/facture?num=' + encodeURIComponent(data.numero_facture || ''), window.location.href).href;
      document.getElementById('btnDownloadInvoice').href = factUrl;
      const phone = document.getElementById('payPhoneInput').value.trim().replace(/\D+/g, '');
      const waBtn = document.getElementById('btnWhatsappInvoice');
      if (phone) {
        waBtn.href = 'https://wa.me/' + phone + '?text=' + encodeURIComponent('Votre facture DineManager ' + (data.numero_facture || '') + ' : ' + factUrl);
        waBtn.classList.remove('d-none');
      } else { waBtn.classList.add('d-none'); }
      document.getElementById('payQrWrap').innerHTML = buildQrBlock(factUrl, data.numero_facture || '');
    }

    function buildQrBlock(url, num) {
      let cells = '', seed = 0;
      for (let i = 0; i < url.length; i++) seed = (seed * 31 + url.charCodeAt(i)) >>> 0;
      for (let r = 0; r < 11; r++) {
        for (let c = 0; c < 11; c++) {
          const isFinder = (r < 3 && c < 3) || (r < 3 && c > 7) || (r > 7 && c < 3);
          const bit = isFinder || (((seed >> ((r * 11 + c) % 24)) ^ (r * 3 + c * 7)) & 1);
          if (bit) cells += `<rect x="${c*10+5}" y="${r*10+5}" width="9" height="9" fill="#2B1210"/>`;
        }
      }
      return `<div class="p-2 bg-white text-dark rounded-3 d-inline-block"><svg width="110" height="110" viewBox="0 0 120 120">${cells}</svg><div class="small fw-bold font-monospace">${num}</div></div>`;
    }

    function afterPaymentComplete() {
      cart = [];
      currentCodePromo = '';
      recalculerPanierServeur();
      forceMealMenuOpen = false;
      syncSessionAndMenu();
    }

    function openEndMealModal() {
      document.getElementById('unservedWarning').classList.toggle('d-none', !hasUnservedOrders);
      setRating(5);
      bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEndMeal')).show();
    }

    function setRating(n) {
      selectedRating = n;
      document.querySelectorAll('#ratingStars .star-btn').forEach((b, idx) => b.classList.toggle('active', idx < n));
    }

    async function submitEndMeal(withRating) {
      bootstrap.Modal.getInstance(document.getElementById('modalEndMeal')).hide();
      const res = await fetch('api/kiosk/terminer-repas', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_token: sessionToken, note_satisfaction: withRating ? selectedRating : null })
      });
      const json = await res.json();
      if (json.success) {
        const d = json.data || json;
        const msg = document.getElementById('standbyClosingMsg');
        msg.textContent = `Merci de votre visite ! Récapitulatif ${d.numero_recap} : ${Number(d.total_recap).toLocaleString('fr-FR')} FCFA (${d.nb_commandes} commande(s)).`;
        msg.classList.remove('d-none');
        sessionToken = '';
        sessionEtat = 'terminee';
        document.getElementById('mealModeScreen').style.display = 'none';
        document.getElementById('standbyScreen').style.display = 'flex';
      } else {
        alert(json.error || 'Erreur lors de la clôture.');
      }
    }

    async function refundOutOfStockLine() {
      if (!currentOosLineId) return;
      const r = await fetch('api/kiosk/ligne/rembourser', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ session_token: sessionToken, line_id: currentOosLineId })
      });
      const j = await r.json();
      bootstrap.Modal.getInstance(document.getElementById('modalOutOfStockAlert')).hide();
      alert(j.message || j.error || 'Opération effectuée.');
      syncSessionAndMenu();
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (sessionToken && (sessionEtat === 'ouverte' || sessionEtat === 'paiement_en_cours' || sessionEtat === 'active')) {
        startTimer();
        if (sessionEtat === 'active') showMealModeScreen(true);
      }
      startSyncLoop(3000);
    });
  </script>
</body>
</html>
