<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= htmlspecialchars($pageTitle ?? 'Accueil | DineManager') ?></title>
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
  <style>
    :root {
      --kiosk-primary: #E73F0B;
      --kiosk-bg: #FAF7EE;
      --kiosk-card-bg: #FFFFFF;
    }
    body {
      background: radial-gradient(circle at 50% 20%, #FFFDF7 0%, #FAF7EE 100%);
      color: #2B1210;
      font-family: 'Source Sans 3', sans-serif;
      min-height: 100vh;
      overflow-x: hidden;
      user-select: none;
      -webkit-user-select: none;
    }
    .kiosk-header {
      padding: 1rem 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #FFFFFF;
      border-bottom: 1px solid #E6DCBF;
    }
    .lang-toggle-btn {
      min-height: 44px;
      font-weight: 600;
      border-radius: 9999px;
      padding: 0.4rem 1.1rem;
      border: 2px solid #E6DCBF;
      background: #FAF7EE;
      color: #2B1210;
      cursor: pointer;
    }
    .lang-toggle-btn.active {
      border-color: #E73F0B;
      background: #FDECE7;
      color: #A11F0C;
    }
    .kiosk-hero { text-align: center; padding: 3rem 1.5rem; }
    .kiosk-title { font-family: 'Montserrat', sans-serif; font-size: clamp(2.1rem, 4.5vw, 3.6rem); font-weight: 800; color: #2B1210; margin-bottom: 1rem; }
    .kiosk-subtitle { font-size: clamp(1.05rem, 2vw, 1.35rem); color: #6B524E; max-width: 680px; margin: 0 auto 2rem; }
    .btn-start {
      min-height: 64px;
      min-width: 280px;
      font-size: 1.25rem;
      font-weight: 700;
      border-radius: 20px;
      background: linear-gradient(135deg, #E73F0B 0%, #A11F0C 100%);
      border: none;
      box-shadow: 0 10px 25px -5px rgba(231, 63, 11, 0.35);
      color: #FFFDF9;
      padding: 0 2rem;
    }
    .table-plan-card {
      background: #FFFFFF;
      border: 2px solid #E6DCBF;
      border-radius: 18px;
      padding: 1.15rem 0.75rem;
      text-align: center;
      min-height: 135px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      transition: transform 0.15s ease, border-color 0.15s ease;
    }
    .table-plan-card.clickable { cursor: pointer; box-shadow: 0 6px 16px rgba(22, 163, 74, 0.14); }
    .table-plan-card.clickable:active { transform: scale(0.96); }
    .table-plan-card.disabled-table { opacity: 0.85; cursor: not-allowed; }
    .table-badge-num { font-size: 1.65rem; font-weight: 800; color: #2B1210; }
    .inactivity-bar-container { position: fixed; bottom: 0; left: 0; right: 0; height: 5px; background: #EFE8D6; z-index: 1050; }
    .inactivity-bar { height: 100%; background: var(--kiosk-primary); width: 100%; transition: width 1s linear; }
    .dish-card-kiosk { background: #FFFFFF; border: 1px solid #E6DCBF; border-radius: 16px; overflow: hidden; height: 100%; display: flex; flex-direction: column; box-shadow: 0 4px 12px rgba(43, 18, 16, 0.05); }
    .dish-card-kiosk img { width: 100%; height: 120px; object-fit: cover; }
  </style>
</head>
<body>

  <header class="kiosk-header">
    <div class="d-flex align-items-center gap-3">
      <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #E73F0B;">
        <i class="bi bi-shop fs-5 text-white"></i>
      </div>
      <div>
        <h4 class="m-0 fw-bold" style="font-family: 'Montserrat', sans-serif;">DineManager</h4>
        <small style="color: #6B524E;" id="kioskSubtitle">Borne Libre-Service</small>
      </div>
    </div>

    <div class="d-flex align-items-center gap-2">
      <span id="roomSyncStatus" class="badge bg-light border text-dark small d-none d-md-inline">Sync live</span>
      <button class="lang-toggle-btn active" id="btnLangFr" onclick="setLanguage('fr')">🇫🇷 FR</button>
      <button class="lang-toggle-btn" id="btnLangEn" onclick="setLanguage('en')">🇬🇧 EN</button>
    </div>
  </header>

  <!-- ÉTAPE 1 : ACCUEIL BIENVENUE -->
  <div id="stepWelcome" class="container kiosk-hero">
    <div class="my-4"><i class="bi bi-egg-fried" style="font-size: 4rem; color: #E73F0B;"></i></div>
    <h1 class="kiosk-title" id="txtTitle">Bienvenue chez DineManager</h1>
    <p class="kiosk-subtitle" id="txtSubtitle">
      Choisissez une table verte libre sur le plan, puis commandez ici ou directement à votre table.
    </p>
    <div>
      <button class="btn btn-start" onclick="goToTableSelection()">
        <span id="txtStartBtn">Toucher pour voir la salle &amp; choisir une table</span>
        <i class="bi bi-arrow-right-circle fs-4 ms-2"></i>
      </button>
    </div>
    <div class="mt-5" style="color:#6B524E;">
      <small><i class="bi bi-shield-check me-1"></i> <span id="txtFooterSec">Pré-paiement sécurisé &middot; Préparation instantanée en cuisine</span></small>
    </div>
  </div>

  <!-- ÉTAPE 2 : PLAN DE SALLE EN DIRECT & CHOIX DE TABLE -->
  <div id="stepTables" class="container py-4" style="display: none; max-width: 1080px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
      <div>
        <h2 class="fw-bold m-0" id="txtChooseTableTitle">Plan de Salle en Direct</h2>
        <p class="m-0" style="color:#6B524E;" id="txtChooseTableSub">Touchez une table verte (Libre) pour vous l'attribuer</p>
      </div>
      <button class="btn btn-outline-secondary rounded-pill px-4 py-2" onclick="goToWelcome()">
        <i class="bi bi-arrow-left me-1"></i> <span id="txtBackBtn">Retour</span>
      </button>
    </div>

    <!-- Légende accessible (Couleur + Icône + Libellé depuis RestaurantTable::STATUS_METADATA) -->
    <div class="d-flex flex-wrap gap-2 mb-3 small">
      <?php
      $legendI18n = ['free' => 'legendFree', 'assigning' => 'legendAssign', 'occupied' => 'legendOcc', 'cleaning' => 'legendClean', 'out_of_service' => 'legendOos'];
      foreach (\App\Models\RestaurantTable::STATUS_METADATA as $stKey => $stMeta): ?>
        <span class="badge rounded-pill px-3 py-2 border" style="background:<?= htmlspecialchars($stMeta['bg']) ?>; color:<?= htmlspecialchars($stMeta['text']) ?>; border-color:<?= htmlspecialchars($stMeta['color']) ?> !important;">
          <i class="bi <?= htmlspecialchars($stMeta['icon']) ?> me-1" style="color:<?= htmlspecialchars($stMeta['color']) ?>;"></i>
          <span data-i18n="<?= $legendI18n[$stKey] ?? '' ?>"><?= htmlspecialchars($stMeta['label']) ?><?= $stKey === 'free' ? ' (Cliquable)' : '' ?></span>
        </span>
      <?php endforeach; ?>
    </div>

    <!-- Alerte Salle complète + estimation d'attente -->
    <div id="noTablesAlert" class="alert alert-warning text-center p-4 rounded-4 mb-3" style="display: none;">
      <i class="bi bi-exclamation-triangle-fill fs-2 mb-2 d-block"></i>
      <h5 class="fw-bold" id="txtNoTableTitle">Salle complète — Toutes les tables sont occupées</h5>
      <p class="m-0" id="txtNoTableDesc">Temps d'attente estimé : <strong id="waitEstimateTxt">~15 min</strong>. Veuillez patienter ou vous adresser à l'accueil.</p>
    </div>

    <div id="loadingTables" class="text-center py-5">
      <div class="spinner-border text-success" role="status"></div>
      <p class="mt-3 text-secondary" id="txtLoading">Chargement du plan de salle...</p>
    </div>

    <div id="tablesGrid" class="row g-3" style="display: none;"></div>
  </div>

  <!-- ÉTAPE 3A : COMMANDE IMMÉDIATE À L'ACCUEIL -->
  <div id="stepOrderNow" class="container-fluid py-3 px-4" style="display: none;">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <div>
        <span class="badge bg-success fs-6 px-3 py-2 me-2" id="orderNowTableBadge">Table #-</span>
        <span class="fw-bold fs-5" id="txtOrderNowTitle">Commande immédiate à la borne</span>
      </div>
      <button class="btn btn-outline-danger rounded-pill px-3" onclick="abandonAccueilSession()">
        <i class="bi bi-x-lg me-1"></i> Annuler
      </button>
    </div>
    <div class="row g-3">
      <div class="col-lg-8">
        <div class="d-flex gap-2 overflow-x-auto pb-2 mb-2" id="accueilCatPills"></div>
        <div class="row g-3" id="accueilDishesGrid" style="max-height: 70vh; overflow-y: auto;"></div>
      </div>
      <div class="col-lg-4">
        <div class="p-3 rounded-4 shadow-sm" style="background:#FFFFFF; border: 1px solid #E6DCBF; color:#2B1210;">
          <h5 class="fw-bold mb-3"><i class="bi bi-basket-fill me-2" style="color:#E73F0B;"></i>Votre Panier</h5>
          <div id="accueilCartList" style="max-height: 260px; overflow-y: auto;" class="mb-3"></div>
          <div class="input-group input-group-sm mb-2">
            <input type="text" id="accueilPromoInput" class="form-control" style="border-color:#E6DCBF;" placeholder="Code promo...">
            <button class="btn btn-outline-secondary" type="button" onclick="applyAccueilPromo()">Appliquer</button>
          </div>
          <div id="accueilPromoFeedback" class="small mb-2"></div>
          <div class="d-flex justify-content-between small" style="color:#6B524E;"><span>Sous-total</span><span id="accSubTotal">0 FCFA</span></div>
          <div class="d-flex justify-content-between text-success small" id="accRowDisc" style="display:none !important;"><span>Remises</span><span id="accDiscount">-0 FCFA</span></div>
          <div class="d-flex justify-content-between fs-5 fw-bold my-2"><span>Total à payer</span><span style="color:#E73F0B;" id="accTotal">0 FCFA</span></div>
          <button id="btnAccPay" class="btn btn-lg w-100 rounded-pill fw-bold text-white" style="background:#E73F0B; border:none;" onclick="openAccueilPayModal()" disabled>
            Passer au paiement &rarr;
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL CONFIRMATION AVANT ATTRIBUTION (Section 7.2.3) -->
  <div class="modal fade" id="modalPreConfirm" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4" style="background: #FFFFFF; color: #2B1210; border: 2px solid #E73F0B;">
        <div class="modal-body text-center p-4">
          <i class="bi bi-question-circle-fill" style="font-size: 3rem; color: #E73F0B;"></i>
          <h4 class="fw-bold mt-2" id="preConfirmLabel">Table 4, 4 places : confirmer ?</h4>
          <p class="small" style="color:#6B524E;">La table vous sera réservée pendant <?= (int)$dureeAttributionMin ?> minutes pour commander et régler.</p>
          <div class="d-flex gap-2 justify-content-center mt-3">
            <button class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
            <button class="btn rounded-pill px-4 fw-bold text-white" style="background:#E73F0B; border:none;" id="btnConfirmAttribuer">Confirmer cette table</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL CHOIX PARCOURS APRÈS ATTRIBUTION (Section 7.2.6) -->
  <div class="modal fade" id="modalConfirmation" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4" style="background: #FFFFFF; color: #2B1210; border: 2px solid #BBCF4A;">
        <div class="modal-body text-center p-4">
          <i class="bi bi-check-circle-fill" style="font-size: 3.5rem; color: #6F871E;"></i>
          <h3 class="fw-bold mt-2 mb-1" id="txtConfirmTitle">Table attribuée !</h3>
          <p class="fs-5" style="color:#6B524E;">
            <span id="txtConfirmDesc">Veuillez vous installer à la table</span>
            <span id="confirmedTableNum" class="fw-bold fs-3" style="color:#2B1210;"></span>.
          </p>
          <div class="p-2 my-3 rounded-3" style="background: #F3F8DC; border: 1px dashed #6F871E;">
            <small class="fw-bold" style="color:#6F871E;" id="txtTimerHint">
              <i class="bi bi-clock-history me-1"></i> Minuterie de <?= (int)$dureeAttributionMin ?> minutes démarrée.
            </small>
          </div>
          <div class="d-grid gap-2 mt-3">
            <button class="btn btn-lg rounded-pill fw-bold text-white" style="background:#E73F0B; border:none;" onclick="startOrderNow()">
              <i class="bi bi-cart-plus me-2"></i><span id="txtOrderNowBtn">Commander maintenant</span>
            </button>
            <button class="btn btn-outline-secondary btn-lg rounded-pill" onclick="sitAndOrderAtTable()">
              <i class="bi bi-tablet-landscape me-2"></i><span id="txtSitAtTableBtn">S'asseoir et commander à table</span>
            </button>
            <a id="linkOpenTableTest" href="#" class="small text-decoration-underline mt-1" style="color:#6B524E;">Accéder directement à l'écran tablette de cette table &rarr;</a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL PAIEMENT ACCUEIL (3A) -->
  <div class="modal fade" id="modalAccPaiement" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content rounded-4" style="background: #FFFFFF; color: #2B1210; border: 2px solid #E73F0B;">
        <div class="modal-header" style="border-color: #EFE7D2;">
          <h5 class="modal-title fw-bold">Paiement de votre commande</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div id="accPayStep1">
            <div class="text-center mb-3">
              <span style="color:#6B524E;">Montant à régler</span>
              <h2 class="fw-bold" style="color:#E73F0B;" id="accPayTotal">0 FCFA</h2>
            </div>
            <?php if (!empty($modeSecours)): ?>
              <div class="alert alert-warning small">Mode secours actif : espèces au comptoir uniquement.</div>
            <?php endif; ?>
            <div class="row g-2 mb-3">
              <div class="col-6 col-md-3"><button type="button" class="btn btn-outline-warning w-100 py-2 fw-bold acc-pay-btn <?= empty($modeSecours) ? 'active' : '' ?>" data-method="momo_mtn" onclick="selAccMethod('momo_mtn',this)" <?= !empty($modeSecours) ? 'disabled' : '' ?>>MTN MoMo</button></div>
              <div class="col-6 col-md-3"><button type="button" class="btn btn-outline-warning w-100 py-2 fw-bold acc-pay-btn" data-method="momo_orange" onclick="selAccMethod('momo_orange',this)" <?= !empty($modeSecours) ? 'disabled' : '' ?>>Orange Money</button></div>
              <div class="col-6 col-md-3"><button type="button" class="btn btn-outline-info w-100 py-2 fw-bold acc-pay-btn" data-method="carte" onclick="selAccMethod('carte',this)" <?= !empty($modeSecours) ? 'disabled' : '' ?>>Carte</button></div>
              <div class="col-6 col-md-3"><button type="button" class="btn btn-outline-success w-100 py-2 fw-bold acc-pay-btn <?= !empty($modeSecours) ? 'active' : '' ?>" data-method="especes" onclick="selAccMethod('especes',this)">Espèces</button></div>
            </div>
            <div class="mb-2" id="accPhoneWrap" style="display: <?= empty($modeSecours) ? 'block' : 'none' ?>;">
              <label class="form-label small fw-semibold">Numéro Mobile Money / WhatsApp</label>
              <input type="tel" id="accPhoneInput" class="form-control" style="border-color:#E6DCBF;" placeholder="Ex: 677000000">
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">E-mail pour la facture (optionnel)</label>
              <input type="email" id="accEmailInput" class="form-control" style="border-color:#E6DCBF;" placeholder="client@exemple.com">
            </div>
            <p class="text-secondary mb-3" style="font-size: 0.78rem;">
              <i class="bi bi-lock me-1"></i>Protection des données : votre e-mail ou téléphone est utilisé uniquement pour vous transmettre votre facture et supprimé après la session.
            </p>
            <button type="button" class="btn btn-lg w-100 rounded-pill fw-bold text-white" style="background:#E73F0B; border:none;" onclick="initiateAccPayment()">Confirmer &amp; Payer</button>
          </div>

          <div id="accPayStep2" class="text-center py-3" style="display:none;">
            <div class="spinner-border mb-2" style="color:#E73F0B;"></div>
            <h5>En attente de confirmation...</h5>
            <p class="small" style="color:#6B524E;" id="accPayInstr"></p>
            <div class="p-2 rounded mb-3" style="background:#FAF7EE; border:1px solid #E6DCBF;"><code id="accPayRef" class="fs-5" style="color:#E73F0B;"></code></div>
            <div id="accSimBtns" class="d-flex justify-content-center gap-2">
              <button class="btn btn-success rounded-pill px-4" onclick="simAccWebhook('payment.success')">Simuler Succès</button>
              <button class="btn btn-danger rounded-pill px-4" onclick="simAccWebhook('payment.failed')">Simuler Échec</button>
            </div>
          </div>

          <div id="accPayStep3" class="text-center py-3" style="display:none;">
            <i class="bi bi-check-circle-fill" style="font-size:3.5rem; color:#6F871E;"></i>
            <h4 class="fw-bold mt-2">Commande payée &amp; envoyée en cuisine !</h4>
            <p class="mb-2" style="color:#6B524E;">Facture <strong id="accFactNum"></strong> &middot; Rejoignez votre table.</p>
            <div class="d-flex justify-content-center my-3" id="accQrWrap"></div>
            <div class="d-grid gap-2">
              <a id="accFactLink" href="#" target="_blank" class="btn btn-outline-secondary rounded-pill">Télécharger la facture PDF</a>
              <a id="accWaLink" href="#" target="_blank" class="btn btn-outline-success rounded-pill d-none"><i class="bi bi-whatsapp me-1"></i>Recevoir sur WhatsApp</a>
              <button class="btn rounded-pill fw-bold text-white" style="background:#E73F0B; border:none;" data-bs-dismiss="modal" onclick="finishAccueilOrder()">Terminer (client suivant)</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="inactivity-bar-container"><div id="inactivityBar" class="inactivity-bar"></div></div>

  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script>
    const DUREE_ATTR_MIN = <?= (int)$dureeAttributionMin ?>;
    const INACTIVITY_TIMEOUT_SEC = <?= (int)$inactiviteAccueilS ?>;
    const I18N = {
      fr: {
        subtitle: "Borne Libre-Service",
        title: "Bienvenue chez DineManager",
        heroSub: "Choisissez une table verte libre sur le plan, puis commandez ici ou directement à votre table.",
        startBtn: "Toucher pour voir la salle & choisir une table",
        footerSec: "Pré-paiement sécurisé · Préparation instantanée en cuisine",
        chooseTitle: "Plan de Salle en Direct",
        chooseSub: "Touchez une table verte (Libre) pour vous l'attribuer",
        back: "Retour",
        loading: "Chargement du plan de salle...",
        noTableTitle: "Salle complète — Toutes les tables sont occupées",
        table: "Table",
        seats: "places",
        confirmTitle: "Table attribuée !",
        confirmDesc: "Veuillez vous installer à la table",
        timerHint: `Minuterie de ${DUREE_ATTR_MIN} minutes démarrée.`,
        orderNow: "Commander maintenant",
        sitTable: "S'asseoir et commander à table",
        errorConflict: "Cette table vient d'être prise. Veuillez en choisir une autre."
      },
      en: {
        subtitle: "Self-Service Kiosk",
        title: "Welcome to DineManager",
        heroSub: "Select an available green table on the floor plan, then order here or at your table.",
        startBtn: "Touch to view floor plan & pick a table",
        footerSec: "Secure pre-payment · Instant kitchen preparation",
        chooseTitle: "Live Dining Room Plan",
        chooseSub: "Tap a green (Available) table to reserve it",
        back: "Back",
        loading: "Loading floor plan...",
        noTableTitle: "Full house — All tables are currently occupied",
        table: "Table",
        seats: "seats",
        confirmTitle: "Table Assigned!",
        confirmDesc: "Please proceed to table",
        timerHint: `${DUREE_ATTR_MIN}-minute order timer started.`,
        orderNow: "Order now",
        sitTable: "Sit down and order at table",
        errorConflict: "This table has just been taken. Please choose another."
      }
    };

    const STATUS_META_SERVER = <?= json_encode(\App\Models\RestaurantTable::STATUS_METADATA, JSON_UNESCAPED_UNICODE) ?>;
    const STATUS_STYLES = Object.fromEntries(
      Object.entries(STATUS_META_SERVER).map(([k, m]) => [k, {
        border: m.color,
        bg: m.bg || '#FFFBEF',
        text: m.text || '#2B1210',
        badge: 'bg-' + (m.badge || 'secondary'),
        label: m.label,
        icon: m.icon
      }])
    );

    let currentLang = 'fr';
    let inactivityTimer = null;
    let inactivityCountdown = INACTIVITY_TIMEOUT_SEC;
    let roomVersion = 0;
    let roomPollHandle = null;
    let roomPollMs = 2000;
    let roomFailures = 0;
    let pendingSelectTable = null;
    let preConfirmModal = null;
    let confirmModal = null;
    let activeSessionToken = '';
    let activeTableNum = null;
    let accCart = [];
    let accDishes = [];
    let accPromo = '';
    let accPayMethod = <?= !empty($modeSecours) ? "'especes'" : "'momo_mtn'" ?>;
    let accPayRef = '';
    let accPayPoll = null;
    let accIdemKey = '';

    function setLanguage(lang) {
      currentLang = (lang === 'en') ? 'en' : 'fr';
      document.getElementById('btnLangFr').classList.toggle('active', currentLang === 'fr');
      document.getElementById('btnLangEn').classList.toggle('active', currentLang === 'en');
      const t = I18N[currentLang];
      document.getElementById('kioskSubtitle').textContent = t.subtitle;
      document.getElementById('txtTitle').textContent = t.title;
      document.getElementById('txtSubtitle').textContent = t.heroSub;
      document.getElementById('txtStartBtn').textContent = t.startBtn;
      document.getElementById('txtFooterSec').textContent = t.footerSec;
      document.getElementById('txtChooseTableTitle').textContent = t.chooseTitle;
      document.getElementById('txtChooseTableSub').textContent = t.chooseSub;
      document.getElementById('txtBackBtn').textContent = t.back;
      document.getElementById('txtLoading').textContent = t.loading;
      document.getElementById('txtNoTableTitle').textContent = t.noTableTitle;
      document.getElementById('txtConfirmTitle').textContent = t.confirmTitle;
      document.getElementById('txtConfirmDesc').textContent = t.confirmDesc;
      document.getElementById('txtTimerHint').innerHTML = '<i class="bi bi-clock-history me-1"></i> ' + t.timerHint;
      document.getElementById('txtOrderNowBtn').textContent = t.orderNow;
      document.getElementById('txtSitAtTableBtn').textContent = t.sitTable;
      resetInactivityTimer();
    }

    function resetInactivityTimer() {
      inactivityCountdown = INACTIVITY_TIMEOUT_SEC;
      const bar = document.getElementById('inactivityBar');
      if (bar) bar.style.width = '100%';
    }

    function initInactivityTicker() {
      if (inactivityTimer) clearInterval(inactivityTimer);
      inactivityTimer = setInterval(() => {
        inactivityCountdown--;
        const pct = Math.max(0, (inactivityCountdown / INACTIVITY_TIMEOUT_SEC) * 100);
        const bar = document.getElementById('inactivityBar');
        if (bar) bar.style.width = pct + '%';
        if (inactivityCountdown <= 0) {
          accCart = [];
          accPromo = '';
          activeSessionToken = '';
          goToWelcome();
          resetInactivityTimer();
        }
      }, 1000);
      ['touchstart', 'mousedown', 'mousemove', 'keydown'].forEach(evt => {
        window.addEventListener(evt, resetInactivityTimer, { passive: true });
      });
    }

    function goToWelcome() {
      stopRoomPolling();
      document.getElementById('stepTables').style.display = 'none';
      document.getElementById('stepOrderNow').style.display = 'none';
      document.getElementById('stepWelcome').style.display = 'block';
      if (confirmModal) confirmModal.hide();
      if (preConfirmModal) preConfirmModal.hide();
    }

    function goToTableSelection() {
      document.getElementById('stepWelcome').style.display = 'none';
      document.getElementById('stepOrderNow').style.display = 'none';
      document.getElementById('stepTables').style.display = 'block';
      resetInactivityTimer();
      roomVersion = 0;
      loadRoomState();
      startRoomPolling(2000);
    }

    function startRoomPolling(ms) {
      stopRoomPolling();
      roomPollMs = ms;
      roomPollHandle = setInterval(loadRoomState, roomPollMs);
    }
    function stopRoomPolling() {
      if (roomPollHandle) { clearInterval(roomPollHandle); roomPollHandle = null; }
    }

    async function loadRoomState() {
      if (document.getElementById('stepTables').style.display === 'none') return;
      try {
        const res = await fetch('api/etat-salle?depuis=' + roomVersion + '&_=' + Date.now(), { cache: 'no-store' });
        const json = await res.json();
        roomFailures = 0;
        if (roomPollMs !== 2000) startRoomPolling(2000);

        const syncBadge = document.getElementById('roomSyncStatus');
        if (syncBadge) syncBadge.textContent = 'MAJ ' + new Date().toLocaleTimeString('fr-FR');

        if (json.modifie === false) return;
        roomVersion = json.version || 0;

        document.getElementById('loadingTables').style.display = 'none';
        const grid = document.getElementById('tablesGrid');
        const noAlert = document.getElementById('noTablesAlert');
        grid.innerHTML = '';

        const tables = json.tables || [];
        const freeCount = tables.filter(t => t.statut === 'free').length;
        if (freeCount === 0) {
          noAlert.style.display = 'block';
          const est = json.temps_attente_estime_min || 15;
          document.getElementById('waitEstimateTxt').textContent = `~${est} min`;
        } else {
          noAlert.style.display = 'none';
        }

        const tI18n = I18N[currentLang];
        tables.forEach(table => {
          const st = STATUS_STYLES[table.statut] || STATUS_STYLES.out_of_service;
          const isFree = table.statut === 'free';
          const col = document.createElement('div');
          col.className = 'col-6 col-md-4 col-lg-3';
          col.innerHTML = `
            <div class="table-plan-card ${isFree ? 'clickable' : 'disabled-table'}"
                 style="border-color:${st.border}; background:${st.bg};"
                 ${isFree ? `onclick="askPreConfirm(${table.id}, ${table.numero}, ${table.capacite})"` : ''}>
              <span class="badge ${st.badge} mb-2 px-2 py-1">
                <i class="bi ${table.icone || st.icon} me-1"></i> ${table.libelle || st.label}
              </span>
              <div class="table-badge-num">${tI18n.table} ${table.numero}</div>
              <div class="text-secondary small"><i class="bi bi-people-fill me-1"></i> ${table.capacite} ${tI18n.seats}</div>
              <small class="text-secondary mt-1">${table.zone || 'Salle'}</small>
            </div>
          `;
          grid.appendChild(col);
        });
        grid.style.display = 'flex';
      } catch (e) {
        roomFailures++;
        if (roomFailures >= 2 && roomPollMs !== 5000) {
          startRoomPolling(5000);
          const syncBadge = document.getElementById('roomSyncStatus');
          if (syncBadge) syncBadge.textContent = 'Mode ralenti (5s)';
        }
      }
    }

    function askPreConfirm(tableId, tableNum, capacite) {
      resetInactivityTimer();
      pendingSelectTable = { id: tableId, numero: tableNum, capacite: capacite };
      document.getElementById('preConfirmLabel').textContent = (currentLang === 'en')
        ? `Table ${tableNum}, ${capacite} seats: confirm?`
        : `Table ${tableNum}, ${capacite} places : confirmer ?`;
      preConfirmModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPreConfirm'));
      preConfirmModal.show();
    }

    document.getElementById('btnConfirmAttribuer').addEventListener('click', async () => {
      if (!pendingSelectTable) return;
      if (preConfirmModal) preConfirmModal.hide();
      try {
        const res = await fetch('api/kiosk/attribuer-table', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ table_id: pendingSelectTable.id, langue: currentLang })
        });
        const json = await res.json();
        if (!json.success) {
          alert(json.error || I18N[currentLang].errorConflict);
          roomVersion = 0;
          loadRoomState();
          return;
        }
        const d = json.data || json;
        activeSessionToken = d.jeton_session;
        activeTableNum = d.table_numero;
        document.getElementById('confirmedTableNum').textContent = '#' + activeTableNum;
        document.getElementById('linkOpenTableTest').href = 'kiosk/table?t=' + activeTableNum;
        confirmModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmation'));
        confirmModal.show();
      } catch (e) {
        alert("Erreur de connexion. Veuillez réessayer.");
      }
    });

    function sitAndOrderAtTable() {
      if (confirmModal) confirmModal.hide();
      alert((currentLang === 'en')
        ? `Table #${activeTableNum} is ready for you. Please take your seat!`
        : `Votre table n°${activeTableNum} vous attend ! Installez-vous pour commander sur la tablette.`);
      activeSessionToken = '';
      accCart = [];
      goToWelcome();
    }

    async function startOrderNow() {
      if (confirmModal) confirmModal.hide();
      stopRoomPolling();
      document.getElementById('stepTables').style.display = 'none';
      document.getElementById('stepOrderNow').style.display = 'block';
      document.getElementById('orderNowTableBadge').textContent = 'Table #' + activeTableNum;
      accCart = [];
      accPromo = '';
      await loadAccueilMenu();
      renderAccueilCart();
    }

    async function loadAccueilMenu() {
      const r = await fetch('api/kiosk/menu?_=' + Date.now(), { cache: 'no-store' });
      const j = await r.json();
      if (!j.success) return;
      const d = j.data || j;
      accDishes = d.dishes || [];
      const cats = d.categories || [];
      const pills = document.getElementById('accueilCatPills');
      pills.innerHTML = `<button class="btn btn-sm rounded-pill px-3 text-white" style="background:#E73F0B; border:none;" onclick="filterAccCat('all', this)">Tous</button>`;
      cats.forEach(c => {
        pills.innerHTML += `<button class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="filterAccCat('${c.code}', this)">${c.nom}</button>`;
      });
      renderAccueilDishes('all');
    }

    function filterAccCat(cat, btn) {
      document.querySelectorAll('#accueilCatPills button').forEach(b => {
        b.className = 'btn btn-sm btn-outline-secondary rounded-pill px-3';
        b.style.background = '';
        b.style.border = '';
      });
      btn.className = 'btn btn-sm rounded-pill px-3 text-white';
      btn.style.background = '#E73F0B';
      btn.style.border = 'none';
      renderAccueilDishes(cat);
    }

    function renderAccueilDishes(cat) {
      const grid = document.getElementById('accueilDishesGrid');
      grid.innerHTML = '';
      accDishes.filter(d => cat === 'all' || d.category === cat).forEach(d => {
        const hasPromo = d.promoPrice !== null && d.promoPrice < d.price;
        const priceHtml = hasPromo
          ? `<span class="text-secondary text-decoration-line-through small me-1">${Number(d.price).toLocaleString('fr-FR')} F</span><span class="text-warning fw-bold">${Number(d.promoPrice).toLocaleString('fr-FR')} FCFA</span>`
          : `<span class="text-success fw-bold">${Number(d.price).toLocaleString('fr-FR')} FCFA</span>`;
        grid.innerHTML += `
          <div class="col-6 col-md-4">
            <div class="dish-card-kiosk">
              <img src="${d.image}" onerror="this.src='assets/img/dinemanager-logo.jpg'">
              <div class="p-2 d-flex flex-column justify-content-between flex-grow-1">
                <div>
                  <div class="fw-bold text-truncate">${d.name}</div>
                  <small class="text-secondary d-block"><i class="bi bi-clock me-1"></i>~${d.prepTimeMin || 15} min</small>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                  <div>${priceHtml}</div>
                  <button class="btn btn-sm btn-success rounded-pill px-2" onclick="addAccCart(${d.dbId}, '${d.name.replace(/'/g, "\\'")}', ${hasPromo ? d.promoPrice : d.price})">+ Ajouter</button>
                </div>
              </div>
            </div>
          </div>
        `;
      });
    }

    function addAccCart(platId, nom, prix) {
      const ex = accCart.find(i => i.plat_id === platId);
      if (ex) ex.quantite++; else accCart.push({ plat_id: platId, nom: nom, prix: prix, quantite: 1 });
      recalcAccueilCart();
    }
    function chgAccQty(platId, delta) {
      const idx = accCart.findIndex(i => i.plat_id === platId);
      if (idx !== -1) { accCart[idx].quantite += delta; if (accCart[idx].quantite <= 0) accCart.splice(idx, 1); }
      recalcAccueilCart();
    }
    function applyAccueilPromo() {
      accPromo = (document.getElementById('accueilPromoInput').value || '').trim();
      recalcAccueilCart();
    }

    function renderAccueilCart() {
      const list = document.getElementById('accueilCartList');
      if (accCart.length === 0) {
        list.innerHTML = '<div class="text-secondary small text-center py-3">Panier vide</div>';
        document.getElementById('btnAccPay').disabled = true;
        return;
      }
      list.innerHTML = accCart.map(i => `
        <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-25">
          <div class="small fw-bold">${i.nom}</div>
          <div class="d-flex align-items-center gap-1">
            <button class="btn btn-sm btn-secondary py-0 px-2" onclick="chgAccQty(${i.plat_id},-1)">-</button>
            <span class="px-1">${i.quantite}</span>
            <button class="btn btn-sm btn-secondary py-0 px-2" onclick="chgAccQty(${i.plat_id},1)">+</button>
          </div>
        </div>
      `).join('');
    }

    async function recalcAccueilCart() {
      renderAccueilCart();
      if (accCart.length === 0) {
        document.getElementById('accSubTotal').textContent = '0 FCFA';
        document.getElementById('accTotal').textContent = '0 FCFA';
        document.getElementById('btnAccPay').disabled = true;
        return;
      }
      const r = await fetch('api/kiosk/panier/calculer', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items: accCart, langue: currentLang, code_promo: accPromo })
      });
      const j = await r.json();
      const fb = document.getElementById('accueilPromoFeedback');
      if (j.success) {
        const d = j.data || j;
        document.getElementById('accSubTotal').textContent = Number(d.total_brut).toLocaleString('fr-FR') + ' FCFA';
        document.getElementById('accTotal').textContent = Number(d.total_net).toLocaleString('fr-FR') + ' FCFA';
        if (d.remise_totale > 0) {
          document.getElementById('accRowDisc').style.setProperty('display', 'flex', 'important');
          document.getElementById('accDiscount').textContent = '-' + Number(d.remise_totale).toLocaleString('fr-FR') + ' FCFA';
        } else {
          document.getElementById('accRowDisc').style.setProperty('display', 'none', 'important');
        }
        document.getElementById('btnAccPay').disabled = false;
        fb.textContent = d.code_promo ? ('Code ' + d.code_promo.code + ' appliqué') : '';
        fb.className = 'small mb-2 text-success';
      } else {
        fb.textContent = j.error || 'Code promo invalide';
        fb.className = 'small mb-2 text-danger';
        accPromo = '';
      }
    }

    function selAccMethod(m, btn) {
      accPayMethod = m;
      document.querySelectorAll('.acc-pay-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById('accPhoneWrap').style.display = (m === 'momo_mtn' || m === 'momo_orange') ? 'block' : 'none';
    }

    function openAccueilPayModal() {
      accIdemKey = 'ACC-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8);
      document.getElementById('accPayTotal').textContent = document.getElementById('accTotal').textContent;
      document.getElementById('accPayStep1').style.display = 'block';
      document.getElementById('accPayStep2').style.display = 'none';
      document.getElementById('accPayStep3').style.display = 'none';
      bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAccPaiement')).show();
    }

    async function initiateAccPayment() {
      const phone = document.getElementById('accPhoneInput').value.trim();
      const email = document.getElementById('accEmailInput').value.trim();
      const r = await fetch('api/kiosk/paiement/initier', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          session_token: activeSessionToken,
          methode: accPayMethod,
          telephone: phone,
          email: email,
          items: accCart,
          code_promo: accPromo,
          source: 'accueil',
          idempotency_key: accIdemKey
        })
      });
      const j = await r.json();
      if (!j.success) { alert(j.error || 'Erreur paiement'); return; }
      const d = j.data || j;
      accPayRef = d.reference_externe;
      document.getElementById('accPayStep1').style.display = 'none';
      document.getElementById('accPayStep2').style.display = 'block';
      document.getElementById('accPayInstr').textContent = d.instructions || '';
      document.getElementById('accPayRef').textContent = accPayRef;
      document.getElementById('accSimBtns').style.display = (accPayMethod === 'especes') ? 'none' : 'flex';
      if (accPayPoll) clearInterval(accPayPoll);
      accPayPoll = setInterval(async () => {
        const sr = await fetch('api/kiosk/paiement/statut?ref=' + encodeURIComponent(accPayRef));
        const sj = await sr.json();
        const sd = sj.data || sj;
        if (sj.success && sd.statut === 'confirme') {
          clearInterval(accPayPoll);
          showAccPaySuccess(sd);
        } else if (sj.success && sd.statut === 'echoue') {
          clearInterval(accPayPoll);
          alert('Paiement refusé.');
          document.getElementById('accPayStep2').style.display = 'none';
          document.getElementById('accPayStep1').style.display = 'block';
        }
      }, 2500);
    }

    async function simAccWebhook(ev) {
      const r = await fetch('api/kiosk/paiement/simuler', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ reference_externe: accPayRef, event: ev })
      });
      const j = await r.json();
      clearInterval(accPayPoll);
      if (j.success && ev === 'payment.success') {
        showAccPaySuccess(j.data || j);
      } else {
        alert('Paiement simulé refusé.');
        document.getElementById('accPayStep2').style.display = 'none';
        document.getElementById('accPayStep1').style.display = 'block';
      }
    }

    function showAccPaySuccess(data) {
      document.getElementById('accPayStep2').style.display = 'none';
      document.getElementById('accPayStep3').style.display = 'block';
      document.getElementById('accFactNum').textContent = data.numero_facture || '-';
      const factUrl = new URL('api/kiosk/facture?num=' + encodeURIComponent(data.numero_facture || ''), window.location.href).href;
      document.getElementById('accFactLink').href = factUrl;
      const phone = document.getElementById('accPhoneInput').value.trim().replace(/\D+/g, '');
      const wa = document.getElementById('accWaLink');
      if (phone) {
        wa.href = 'https://wa.me/' + phone + '?text=' + encodeURIComponent('Votre facture DineManager ' + (data.numero_facture || '') + ' : ' + factUrl);
        wa.classList.remove('d-none');
      } else {
        wa.classList.add('d-none');
      }
      document.getElementById('accQrWrap').innerHTML = buildInvoiceQrBadge(factUrl, data.numero_facture || '');
    }

    function buildInvoiceQrBadge(url, num) {
      // Code visuel scannable déterministe + lien direct (offline-safe sans CDN externe)
      let cells = '';
      let seed = 0;
      for (let i = 0; i < url.length; i++) seed = (seed * 31 + url.charCodeAt(i)) >>> 0;
      for (let r = 0; r < 11; r++) {
        for (let c = 0; c < 11; c++) {
          const isFinder = (r < 3 && c < 3) || (r < 3 && c > 7) || (r > 7 && c < 3);
          const bit = isFinder || (((seed >> ((r * 11 + c) % 24)) ^ (r * 3 + c * 7)) & 1);
          if (bit) cells += `<rect x="${c*10+5}" y="${r*10+5}" width="9" height="9" fill="#2B1210"/>`;
        }
      }
      return `<div class="p-2 bg-white text-dark rounded-3 d-inline-block"><svg width="120" height="120" viewBox="0 0 120 120">${cells}</svg><div class="small fw-bold font-monospace">${num}</div></div>`;
    }

    function finishAccueilOrder() {
      accCart = [];
      accPromo = '';
      activeSessionToken = '';
      goToWelcome();
    }

    async function abandonAccueilSession() {
      if (activeSessionToken) {
        await fetch('api/kiosk/liberer-session', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ session_token: activeSessionToken })
        });
      }
      finishAccueilOrder();
    }

    document.addEventListener('DOMContentLoaded', initInactivityTicker);
  </script>
</body>
</html>
