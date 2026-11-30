<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title><?= htmlspecialchars($pageTitle ?? 'Accueil | DineManager') ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
  <style>
    :root {
      --kiosk-primary: #10B981;
      --kiosk-primary-dark: #059669;
      --kiosk-accent: #3B82F6;
      --kiosk-bg: #0F172A;
      --kiosk-card-bg: #1E293B;
    }
    body {
      background: radial-gradient(circle at 50% 20%, #1E293B 0%, #0F172A 100%);
      color: #F8FAFC;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      min-height: 100vh;
      overflow-x: hidden;
      user-select: none;
      -webkit-user-select: none;
    }
    .kiosk-header {
      padding: 1.5rem 2rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .lang-toggle-btn {
      min-height: 48px;
      min-width: 110px;
      font-weight: 600;
      border-radius: 9999px;
      padding: 0.5rem 1.25rem;
      font-size: 1.1rem;
      border: 2px solid rgba(255, 255, 255, 0.2);
      background: rgba(255, 255, 255, 0.08);
      color: #FFF;
      transition: all 0.2s ease;
      cursor: pointer;
    }
    .lang-toggle-btn:active {
      transform: scale(0.96);
    }
    .kiosk-hero {
      text-align: center;
      padding: 3rem 1.5rem;
    }
    .kiosk-title {
      font-size: clamp(2.2rem, 5vw, 3.8rem);
      font-weight: 800;
      letter-spacing: -0.02em;
      margin-bottom: 1rem;
      background: linear-gradient(135deg, #FFFFFF 0%, #E2E8F0 60%, #94A3B8 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }
    .kiosk-subtitle {
      font-size: clamp(1.1rem, 2.5vw, 1.5rem);
      color: #94A3B8;
      max-width: 680px;
      margin: 0 auto 2.5rem;
    }
    .btn-start {
      min-height: 64px;
      min-width: 280px;
      font-size: 1.35rem;
      font-weight: 700;
      border-radius: 20px;
      background: linear-gradient(135deg, #10B981 0%, #059669 100%);
      border: none;
      box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.5);
      color: white;
      transition: all 0.2s ease;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.75rem;
    }
    .btn-start:active {
      transform: scale(0.97);
      box-shadow: 0 5px 15px -3px rgba(16, 185, 129, 0.4);
    }
    .table-choice-card {
      background: #1E293B;
      border: 2px solid rgba(255, 255, 255, 0.08);
      border-radius: 20px;
      padding: 1.5rem 1rem;
      text-align: center;
      cursor: pointer;
      transition: all 0.2s ease;
      min-height: 140px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
    }
    .table-choice-card:active {
      transform: scale(0.95);
      border-color: #10B981;
      background: rgba(16, 185, 129, 0.15);
    }
    .table-badge-num {
      font-size: 2rem;
      font-weight: 800;
      color: #FFFFFF;
    }
    .table-capacity {
      color: #94A3B8;
      font-size: 0.95rem;
      margin-top: 0.25rem;
    }
    .inactivity-bar-container {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      height: 6px;
      background: rgba(255, 255, 255, 0.1);
    }
    .inactivity-bar {
      height: 100%;
      background: var(--kiosk-primary);
      width: 100%;
      transition: width 1s linear;
    }
  </style>
</head>
<body>

  <!-- Barre supérieure / Header -->
  <header class="kiosk-header">
    <div class="d-flex align-items-center gap-3">
      <div class="bg-success rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
        <i class="bi bi-shop fs-4 text-white"></i>
      </div>
      <div>
        <h4 class="m-0 fw-bold">DineManager</h4>
        <small class="text-secondary" id="kioskSubtitle">Borne Libre-Service</small>
      </div>
    </div>

    <!-- Sélecteur Bilingue Instantané (1.B) -->
    <div class="d-flex align-items-center gap-2">
      <button class="lang-toggle-btn active" id="btnLangFr" onclick="setLanguage('fr')">
        🇫🇷 Français
      </button>
      <button class="lang-toggle-btn" id="btnLangEn" onclick="setLanguage('en')">
        🇬🇧 English
      </button>
    </div>
  </header>

  <!-- Écran 1 : Hero / Accueil Bienvenue -->
  <div id="stepWelcome" class="container kiosk-hero">
    <div class="my-4">
      <i class="bi bi-egg-fried" style="font-size: 4rem; color: #10B981;"></i>
    </div>
    <h1 class="kiosk-title" id="txtTitle">Bienvenue chez DineManager</h1>
    <p class="kiosk-subtitle" id="txtSubtitle">
      Commandez vos plats en toute autonomie, installez-vous à votre table et profitez d'un service rapide et soigné.
    </p>

    <div>
      <button class="btn btn-start" onclick="goToTableSelection()">
        <span id="txtStartBtn">Toucher pour choisir une table</span>
        <i class="bi bi-arrow-right-circle fs-3"></i>
      </button>
    </div>

    <div class="mt-5 text-secondary">
      <small><i class="bi bi-shield-check me-1"></i> <span id="txtFooterSec">Pré-paiement sécurisé &middot; Préparation instantanée en cuisine</span></small>
    </div>
  </div>

  <!-- Écran 2 : Sélection de la Table Libre -->
  <div id="stepTables" class="container py-4" style="display: none; max-width: 960px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2 class="fw-bold m-0" id="txtChooseTableTitle">Choisissez votre table</h2>
        <p class="text-secondary m-0" id="txtChooseTableSub">Sélectionnez une table libre pour votre repas</p>
      </div>
      <button class="btn btn-outline-light rounded-pill px-4 py-2" style="min-height: 48px;" onclick="goToWelcome()">
        <i class="bi bi-arrow-left me-1"></i> <span id="txtBackBtn">Retour</span>
      </button>
    </div>

    <!-- Indicateur de chargement -->
    <div id="loadingTables" class="text-center py-5">
      <div class="spinner-border text-success" role="status"></div>
      <p class="mt-3 text-secondary" id="txtLoading">Recherche des tables libres...</p>
    </div>

    <!-- Grille des tables libres -->
    <div id="tablesGrid" class="row g-3" style="display: none;"></div>

    <!-- Message si aucune table libre -->
    <div id="noTablesAlert" class="alert alert-warning text-center p-4 rounded-4" style="display: none;">
      <i class="bi bi-exclamation-triangle-fill fs-2 mb-2 d-block"></i>
      <h5 class="fw-bold" id="txtNoTableTitle">Toutes les tables sont actuellement occupées</h5>
      <p class="m-0" id="txtNoTableDesc">Veuillez patienter un instant ou vous adresser au serveur d'accueil.</p>
    </div>
  </div>

  <!-- Modal Confirmation Attribution -->
  <div class="modal fade" id="modalConfirmation" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content text-white rounded-4" style="background: #1E293B; border: 2px solid #10B981;">
        <div class="modal-body text-center p-5">
          <div class="mb-3">
            <i class="bi bi-check-circle-fill" style="font-size: 4rem; color: #10B981;"></i>
          </div>
          <h3 class="fw-bold mb-2" id="txtConfirmTitle">Table attribuée !</h3>
          <p class="fs-5 text-secondary" id="txtConfirmDesc">
            Veuillez vous installer à la table <span id="confirmedTableNum" class="text-white fw-bold fs-3"></span>.
          </p>
          <div class="p-3 my-3 rounded-3" style="background: rgba(16, 185, 129, 0.1); border: 1px dashed #10B981;">
            <p class="m-0 text-success fw-bold" id="txtTimerHint">
              <i class="bi bi-clock-history me-1"></i> Votre minuterie de 15 minutes est enclenchée sur la tablette.
            </p>
          </div>
          <button class="btn btn-success btn-lg w-100 rounded-pill mt-3 py-3 fw-bold" style="min-height: 54px;" onclick="finishAndReset()">
            <span id="txtProceed">Accéder à la table</span> &rarr;
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Barre de progression d'inactivité (60s) -->
  <div class="inactivity-bar-container">
    <div id="inactivityBar" class="inactivity-bar"></div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Dictionnaire bilingue FR / EN
    const I18N = {
      fr: {
        subtitle: "Borne Libre-Service",
        title: "Bienvenue chez DineManager",
        heroSub: "Commandez vos plats en toute autonomie, installez-vous à votre table et profitez d'un service rapide et soigné.",
        startBtn: "Toucher pour choisir une table",
        footerSec: "Pré-paiement sécurisé &middot; Préparation instantanée en cuisine",
        chooseTitle: "Choisissez votre table",
        chooseSub: "Sélectionnez une table libre pour votre repas",
        back: "Retour",
        loading: "Recherche des tables libres...",
        noTableTitle: "Toutes les tables sont actuellement occupées",
        noTableDesc: "Veuillez patienter un instant ou vous adresser au serveur d'accueil.",
        table: "Table",
        seats: "places",
        confirmTitle: "Table attribuée !",
        confirmDesc: "Veuillez vous installer à la table ",
        timerHint: "Votre minuterie de 15 minutes est enclenchée sur la tablette de votre table.",
        proceed: "Accéder à la table",
        errorConflict: "Cette table vient d'être sélectionnée. Veuillez en choisir une autre."
      },
      en: {
        subtitle: "Self-Service Kiosk",
        title: "Welcome to DineManager",
        heroSub: "Order your meals independently, take your seat and enjoy fast and courteous service.",
        startBtn: "Touch to choose a table",
        footerSec: "Secure pre-payment &middot; Instant preparation in the kitchen",
        chooseTitle: "Choose your table",
        chooseSub: "Select an available table for your dining",
        back: "Back",
        loading: "Looking for available tables...",
        noTableTitle: "All tables are currently occupied",
        noTableDesc: "Please wait a moment or ask a host server.",
        table: "Table",
        seats: "seats",
        confirmTitle: "Table Assigned!",
        confirmDesc: "Please proceed to table ",
        timerHint: "Your 15-minute order timer has started on your table tablet.",
        proceed: "Proceed to table",
        errorConflict: "This table has just been taken. Please select another table."
      }
    };

    let currentLang = 'fr';
    const INACTIVITY_TIMEOUT_SEC = <?= (int)$inactiviteAccueilS ?>;
    let inactivityTimer = null;
    let inactivityCountdown = INACTIVITY_TIMEOUT_SEC;
    let confirmModal = null;
    let lastAssignedTableNum = null;

    function setLanguage(lang) {
      currentLang = (lang === 'en') ? 'en' : 'fr';
      document.getElementById('btnLangFr').classList.toggle('active', currentLang === 'fr');
      document.getElementById('btnLangEn').classList.toggle('active', currentLang === 'en');

      const t = I18N[currentLang];
      document.getElementById('kioskSubtitle').textContent = t.subtitle;
      document.getElementById('txtTitle').textContent = t.title;
      document.getElementById('txtSubtitle').textContent = t.heroSub;
      document.getElementById('txtStartBtn').textContent = t.startBtn;
      document.getElementById('txtFooterSec').innerHTML = t.footerSec;
      document.getElementById('txtChooseTableTitle').textContent = t.chooseTitle;
      document.getElementById('txtChooseTableSub').textContent = t.chooseSub;
      document.getElementById('txtBackBtn').textContent = t.back;
      document.getElementById('txtLoading').textContent = t.loading;
      document.getElementById('txtNoTableTitle').textContent = t.noTableTitle;
      document.getElementById('txtNoTableDesc').textContent = t.noTableDesc;
      document.getElementById('txtConfirmTitle').textContent = t.confirmTitle;
      document.getElementById('txtTimerHint').innerHTML = '<i class="bi bi-clock-history me-1"></i> ' + t.timerHint;
      document.getElementById('txtProceed').textContent = t.proceed;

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
          goToWelcome();
          resetInactivityTimer();
        }
      }, 1000);

      // Réinitialiser à chaque toucher ou mouvement
      ['touchstart', 'mousedown', 'mousemove', 'keydown'].forEach(evt => {
        window.addEventListener(evt, resetInactivityTimer, { passive: true });
      });
    }

    function goToWelcome() {
      document.getElementById('stepTables').style.display = 'none';
      document.getElementById('stepWelcome').style.display = 'block';
      if (confirmModal) confirmModal.hide();
    }

    function goToTableSelection() {
      document.getElementById('stepWelcome').style.display = 'none';
      document.getElementById('stepTables').style.display = 'block';
      resetInactivityTimer();
      loadFreeTables();
    }

    async function loadFreeTables() {
      const loader = document.getElementById('loadingTables');
      const grid = document.getElementById('tablesGrid');
      const noAlert = document.getElementById('noTablesAlert');

      loader.style.display = 'block';
      grid.style.display = 'none';
      noAlert.style.display = 'none';
      grid.innerHTML = '';

      try {
        const res = await fetch('api/kiosk/tables');
        const json = await res.json();

        loader.style.display = 'none';

        if (!json.success || !json.data.tables || json.data.tables.length === 0) {
          noAlert.style.display = 'block';
          return;
        }

        const t = I18N[currentLang];
        json.data.tables.forEach(table => {
          const col = document.createElement('div');
          col.className = 'col-6 col-md-4 col-lg-3';
          col.innerHTML = `
            <div class="table-choice-card" onclick="selectTable(${table.id}, ${table.numero})">
              <span class="badge bg-success-subtle text-success border border-success mb-2 px-2 py-1">
                <i class="bi bi-check-circle me-1"></i> Libre
              </span>
              <div class="table-badge-num">${t.table} ${table.numero}</div>
              <div class="table-capacity">
                <i class="bi bi-people-fill me-1"></i> ${table.capacite} ${t.seats}
              </div>
              <small class="text-secondary mt-1">${table.zone || 'Salle'}</small>
            </div>
          `;
          grid.appendChild(col);
        });

        grid.style.display = 'flex';
      } catch (err) {
        loader.style.display = 'none';
        noAlert.style.display = 'block';
      }
    }

    async function selectTable(tableId, tableNum) {
      resetInactivityTimer();

      try {
        const res = await fetch('api/kiosk/attribuer-table', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ table_id: tableId, langue: currentLang })
        });
        const json = await res.json();

        if (!json.success) {
          alert(json.error || I18N[currentLang].errorConflict);
          loadFreeTables(); // Rafraîchir pour enlever la table prise
          return;
        }

        lastAssignedTableNum = tableNum;
        document.getElementById('confirmedTableNum').textContent = '#' + tableNum;
        const modalEl = document.getElementById('modalConfirmation');
        confirmModal = new bootstrap.Modal(modalEl);
        confirmModal.show();

      } catch (e) {
        alert("Erreur de connexion. Veuillez réessayer.");
      }
    }

    function finishAndReset() {
      if (confirmModal) confirmModal.hide();
      if (lastAssignedTableNum) {
        // Redirection vers l'écran tablette de table (pour test ou tablette dédiée)
        window.location.href = 'kiosk/table?t=' + lastAssignedTableNum;
      } else {
        goToWelcome();
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      initInactivityTicker();
    });
  </script>
</body>
</html>
