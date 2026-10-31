<?php require_once __DIR__ . '/includes/auth.php'; dm_require_roles(['caissier', 'gerant']); if (empty($_SESSION['dm_csrf_token'])) { $_SESSION['dm_csrf_token'] = bin2hex(random_bytes(32)); } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['dm_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
  <title>Caisse & Facturation — DineManager</title>
  <meta name="description" content="Espace caisse DineManager - Encaissement, calcul de monnaie, remises contrôlées et émission de facture.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css?v=20261019-nav">

  <style>
    /* Styles spécifiques Caisse & Facturation */
    .dm-cashier-card {
      background: #FFFFFF;
      border: 1px solid var(--dm-border-color);
      border-radius: var(--dm-radius-md);
      padding: 20px;
      cursor: pointer;
      transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s, border-color 0.2s;
      position: relative;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      box-shadow: 0 4px 12px rgba(43, 18, 16, 0.04);
    }
    .dm-cashier-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 10px 24px rgba(43, 18, 16, 0.10);
      border-color: var(--dm-primary);
    }

    /* Animation glissement du panneau de facturation (État 2) */
    .dm-billing-slide-in {
      animation: slideInBilling 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    @keyframes slideInBilling {
      from {
        opacity: 0;
        transform: translateX(40px);
      }
      to {
        opacity: 1;
        transform: translateX(0);
      }
    }

    /* Impression propre ticket thermique */
    @media print {
      body * {
        visibility: hidden;
      }
      #receiptPrintContent, #receiptPrintContent * {
        visibility: visible;
      }
      #receiptPrintContent {
        position: absolute;
        left: 0;
        top: 0;
        width: 80mm;
        margin: 0 auto;
        padding: 10px;
        font-family: 'Courier New', Courier, monospace;
        color: #000000;
        background: #FFFFFF;
      }
      .no-print {
        display: none !important;
      }
    }
  </style>
</head>
<body>

  <!-- Navigation Haute Caissière (Uniquement Caisse & Historique) -->
  <header class="dm-navbar no-print">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="caisse.php" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Espace Caisse & Encaissement</p>
        </div>
      </a>

      <!-- Liens Navigation Desktop Caissière (Uniquement 2 onglets autorisés) -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="caisse.php" class="dm-nav-link active">
          <i class="bi bi-cash-coin text-dm-primary"></i>Caisse
        </a>
        <a href="historique.php" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil Caissière & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
        <div class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border">
          <span class="fs-5">👩‍💼</span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;">Chantal Etoa</div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Caissière Principale</div>
          </div>
        </div>
        <a href="login.php" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion" onclick="window.dmStore.logout();">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal en 2 États Distincts -->
  <main class="container-fluid py-3 px-3 px-md-4 no-print">

    <!-- =========================================================================
         ÉTAT 1 : SÉLECTION DES COMMANDES À ENCAISSER (GRILLE RÉGULIÈRE)
         ========================================================================= -->
    <div id="caisseStateGrid">
      
      <!-- En-tête de la file d'encaissement -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
          <h2 class="h4 mb-0 fw-bold">Commandes en Attente de Paiement</h2>
          <p class="text-muted small mb-0 mt-1">
            Seules les commandes servies et transmises à la caisse sont affichées. Cliquez sur une table pour éditer la facture.
          </p>
        </div>

        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-dm-butter-soft text-dm-butter px-3 py-2 fw-bold fs-6" id="badgePendingCount">
            0 en attente
          </span>
          <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnRefreshCashierGrid">
            <i class="bi bi-arrow-clockwise me-1"></i>Actualiser
          </button>
        </div>
      </div>

      <!-- Grille Régulière des Commandes à Encaisser -->
      <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 g-3" id="cashierCardsGrid">
        <!-- Cartes régulières injectées ici -->
      </div>

      <!-- État vide si aucune commande à encaisser -->
      <div id="cashierEmptyState" class="dm-card p-5 text-center d-none my-4">
        <i class="bi bi-check-circle-fill text-dm-olive mb-3" style="font-size: 3rem;"></i>
        <h3 class="h5 fw-bold mb-1">Toutes les additions sont réglées</h3>
        <p class="text-muted small mb-0">
          Aucune commande n'attend d'encaissement actuellement. Les nouvelles commandes servies apparaîtront automatiquement ici dès leur transmission.
        </p>
      </div>

    </div>

    <!-- =========================================================================
         ÉTAT 2 : FACTURATION D'UNE COMMANDE SÉLECTIONNÉE (PANNEAU GLISSANT)
         ========================================================================= -->
    <div id="caisseStateBilling" class="d-none dm-billing-slide-in">
      
      <!-- Bouton Retour à la grille -->
      <div class="mb-3">
        <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnBackToGrid">
          <i class="bi bi-arrow-left me-1"></i>Retour aux commandes à encaisser
        </button>
      </div>

      <div class="row g-4">
        
        <!-- Colonne Gauche : Récapitulatif de la commande sélectionnée -->
        <div class="col-12 col-lg-5 col-xl-5">
          <div class="dm-card p-3 p-md-4 h-100">
            
            <div class="d-flex justify-content-between align-items-center pb-2 border-bottom mb-3">
              <div>
                <span class="badge bg-dm-olive-soft text-dm-olive fw-bold fs-6 px-2 py-1" id="selectedTableBadge">
                  Table #--
                </span>
                <span class="badge bg-light text-muted border font-monospace ms-1" id="selectedOrderNumBadge">
                  CMD-XXXX
                </span>
              </div>
              <span class="small text-muted" id="selectedOrderTimeText">Servie il y a -- min</span>
            </div>

            <div class="d-flex justify-content-between small text-muted mb-3">
              <span><i class="bi bi-person me-1"></i>Serveur : <strong id="selectedOrderServer">--</strong></span>
              <span id="selectedOrderItemsCount">-- plats</span>
            </div>

            <!-- Liste des lignes de commande -->
            <div class="my-3 flex-grow-1" style="max-height: 380px; overflow-y: auto;" id="selectedOrderItemsList">
              <!-- Injecté en JS -->
            </div>

            <div class="pt-3 border-top mt-auto">
              <div class="d-flex justify-content-between align-items-center">
                <span class="text-muted">Sous-total brut</span>
                <strong class="fs-5" id="selectedOrderSubtotalText">0 FCFA</strong>
              </div>
            </div>

          </div>
        </div>

        <!-- Colonne Droite : Volet Détaillé de Facturation & Paiement -->
        <div class="col-12 col-lg-7 col-xl-7">
          <div class="dm-bill-box shadow-sm">
            
            <!-- En-tête Facture Officielle -->
            <div class="dm-bill-header-logo text-center pb-3 border-bottom mb-3">
              <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" style="height: 48px; border-radius: 6px;">
              <div class="h6 fw-bold mt-2 mb-0 text-dm-dark">RESTAURANT DINEMANAGER</div>
              <div class="text-muted small" style="font-size: 0.75rem;">Facture & Reçu de Caisse Officiel</div>
              <div class="small fw-semibold mt-1" id="billOrderMetaHeader">Table -- &bull; CMD-XXXX</div>
            </div>

            <!-- Calculs : Sous-total, Remise, Total -->
            <div class="mb-3">
              <div class="dm-bill-row">
                <span class="text-muted">Sous-total</span>
                <strong id="billSubtotalText">0 FCFA</strong>
              </div>

              <!-- Gestion de la Remise (Max 10% caissier, >10% code Gérant) -->
              <div class="dm-bill-row align-items-center">
                <span class="text-muted d-flex align-items-center gap-1">
                  Remise
                  <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none" id="btnRequestManagerDiscount" title="Demander accord Gérant (>10%)" style="font-size: 0.75rem;">
                    (>10% Accord Gérant)
                  </button>
                </span>
                <div class="d-flex align-items-center gap-1">
                  <select id="discountSelect" class="form-select form-select-sm dm-input" style="width: 105px; height: 32px; font-size: 0.80rem;">
                    <option value="0">0% (Aucune)</option>
                    <option value="5">5% client fidèle</option>
                    <option value="10">10% standard</option>
                  </select>
                  <span class="text-danger fw-bold ms-1" id="billDiscountAmountText">-0 FCFA</span>
                </div>
              </div>

              <!-- Taxes (Démo TVA) -->
              <div class="dm-bill-row">
                <span class="text-muted">Taxes (TVA incluse / démo)</span>
                <span class="text-muted small">0 FCFA</span>
              </div>

              <!-- Total Net à Payer -->
              <div class="dm-bill-row dm-bill-total">
                <span class="fs-5 fw-bold">Total Net à Payer</span>
                <strong class="fs-3 text-dm-brand-dark" id="billNetTotalText">0 FCFA</strong>
              </div>
            </div>

            <!-- Choix du Mode de Règlement -->
            <div class="mb-3">
              <label class="dm-label mb-2">Sélectionnez le mode de règlement</label>
              <div class="dm-pay-methods-grid">
                <button type="button" class="dm-pay-method-btn active" data-method="especes">
                  <i class="bi bi-cash-stack"></i>
                  <span>Espèces</span>
                </button>
                <button type="button" class="dm-pay-method-btn" data-method="mobile_money">
                  <i class="bi bi-phone"></i>
                  <span>Momo / OM</span>
                </button>
                <button type="button" class="dm-pay-method-btn" data-method="carte">
                  <i class="bi bi-credit-card-2-front"></i>
                  <span>Carte Bancaire</span>
                </button>
              </div>
            </div>

            <!-- 1. SOUS-PANNEAU : PAIEMENT EN ESPÈCES -->
            <div id="cashDetailsSection" class="p-3 rounded mb-3" style="background: var(--dm-bg-muted); border: 1px solid var(--dm-border-color);">
              <label class="dm-label mb-1" for="cashReceivedInput">Montant remis par le client</label>
              
              <!-- Boutons de coupures rapides -->
              <div class="dm-cash-presets mb-2">
                <button type="button" class="dm-cash-preset-btn btn-preset-val" data-val="5000">5 000</button>
                <button type="button" class="dm-cash-preset-btn btn-preset-val" data-val="10000">10 000</button>
                <button type="button" class="dm-cash-preset-btn btn-preset-val" data-val="20000">20 000</button>
                <button type="button" class="dm-cash-preset-btn btn-preset-val" data-val="50000">50 000</button>
                <button type="button" class="dm-cash-preset-btn btn-preset-exact" title="Compte exact">Exact</button>
              </div>

              <div class="dm-input-group">
                <input type="number" id="cashReceivedInput" class="dm-input font-monospace fs-5 fw-bold" placeholder="Entrez le montant reçu..." step="500">
                <span class="dm-input-icon pe-3 fw-bold text-muted">FCFA</span>
              </div>

              <!-- Calcul automatique de la monnaie -->
              <div class="dm-change-display mt-2" id="changeDisplayBox">
                <div class="small fw-semibold text-muted">Monnaie à rendre au client :</div>
                <div class="dm-change-amount" id="changeAmountText">0 FCFA</div>
              </div>
              <div id="cashShortAlert" class="alert alert-danger py-1 px-2 small mt-2 d-none">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>Montant insuffisant pour couvrir l'addition.
              </div>
            </div>

            <!-- 2. SOUS-PANNEAU : MOBILE MONEY (MOMO / OM) -->
            <div id="momoDetailsSection" class="p-3 rounded mb-3 d-none" style="background: var(--dm-bg-muted); border: 1px solid var(--dm-border-color);">
              <div class="small fw-bold text-dm-dark mb-1">
                <i class="bi bi-qr-code-scan me-1 text-primary"></i>Paiement Mobile Money (MTN MoMo / Orange Money)
              </div>
              <div class="text-muted small mb-2">
                Le client compose le code ou valide la demande de débit sur son téléphone :
              </div>
              <div class="p-2 bg-white rounded border font-monospace small mb-2">
                Code Marchand DineManager (Démo) : <strong>#144*25*99#</strong><br>
                Montant exact : <strong class="text-dm-dark" id="momoExactAmount">0 FCFA</strong>
              </div>
              <button type="button" class="btn btn-sm btn-outline-success w-100" id="btnSimulateMomoCheck">
                <i class="bi bi-check2-circle me-1"></i>Simuler confirmation de réception de fonds
              </button>
            </div>

            <!-- 3. SOUS-PANNEAU : CARTE BANCAIRE -->
            <div id="cardDetailsSection" class="p-3 rounded mb-3 d-none" style="background: var(--dm-bg-muted); border: 1px solid var(--dm-border-color);">
              <div class="small fw-bold text-dm-dark mb-1">
                <i class="bi bi-credit-card me-1 text-success"></i>Terminal de Paiement Électronique (TPE)
              </div>
              <div class="text-muted small mb-2">
                Insérez la carte du client dans le terminal bancaire et invitez-le à saisir son code confidentiel.
              </div>
              <div class="p-2 bg-white rounded border small text-muted">
                Statut terminal : <span class="badge bg-success">TPE Connecté</span> &bull; Référence bancaire démo
              </div>
            </div>

            <!-- Bouton Principal de Validation d'Encaissement -->
            <div class="mt-3">
              <button type="button" class="dm-btn dm-btn-olive w-100 dm-btn-lg fw-bold" id="btnProcessPayment" disabled>
                <i class="bi bi-check-circle-fill me-2"></i>Confirmer l'Encaissement
              </button>
            </div>

            <!-- Actions de Démonstration (Impression, PDF, Envoi) -->
            <div class="d-flex gap-2 mt-3 pt-3 border-top">
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm flex-grow-1" id="btnPrintReceiptBtn">
                <i class="bi bi-printer me-1"></i>Imprimer Reçu
              </button>
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm flex-grow-1" id="btnFacturerPdfBtn">
                <i class="bi bi-file-earmark-pdf me-1"></i>Facturer en PDF
              </button>
              <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" id="btnOpenEmailModal" title="Envoyer facture par e-mail">
                <i class="bi bi-envelope"></i>
              </button>
            </div>

          </div>
        </div>

      </div>

    </div>

  </main>

  <!-- Modèle complet de facture, cloné dans la fenêtre d'impression -->
  <div id="receiptPrintContent" class="d-none">
    <article class="invoice-sheet">
      <header class="invoice-header">
        <div class="invoice-brand">
          <div class="invoice-brand-mark">DM</div>
          <div>
            <h1>DINEMANAGER</h1>
            <p>RESTAURANT · GASTRONOMIE & SERVICE</p>
          </div>
        </div>
        <div class="invoice-title-block">
          <span class="invoice-kicker">DOCUMENT DE VENTE</span>
          <h2>FACTURE</h2>
          <strong id="printReceiptNum">FACT-0000</strong>
        </div>
      </header>

      <div class="invoice-accent-rule"></div>

      <section class="invoice-parties">
        <div class="invoice-party">
          <span class="invoice-label">ÉMIS PAR</span>
          <strong>DineManager Restaurant</strong>
          <span>Akwa / Bonanjo, Douala</span>
          <span>Tél. : +237 699 00 11 22</span>
        </div>
        <div class="invoice-party invoice-meta-card">
          <span class="invoice-label">DÉTAILS DE LA FACTURE</span>
          <div><span>Date</span><strong id="printReceiptDate">--/--/---- --:--</strong></div>
          <div><span>Table</span><strong id="printReceiptTable">#--</strong></div>
          <div><span>Serveur</span><strong id="printReceiptServer">--</strong></div>
        </div>
      </section>

      <section class="invoice-customer">
        <div>
          <span class="invoice-label">FACTURÉ À</span>
          <strong id="printReceiptCustomer">Client de passage</strong>
        </div>
        <span class="invoice-status">FACTURE DE RESTAURATION</span>
      </section>

      <table class="invoice-items-table">
        <thead>
          <tr>
            <th class="invoice-col-number">N°</th>
            <th>DÉSIGNATION</th>
            <th class="invoice-col-qty">QTÉ</th>
            <th class="invoice-col-price">PRIX UNIT. (FCFA)</th>
            <th class="invoice-col-total">TOTAL (FCFA)</th>
          </tr>
        </thead>
        <tbody id="printReceiptItemsBody"></tbody>
      </table>

      <section class="invoice-bottom">
        <div class="invoice-thanks">
          <span class="invoice-label">MERCI DE VOTRE VISITE</span>
          <p>Nous serons heureux de vous accueillir à nouveau.</p>
          <div class="invoice-payment"><span>Mode de règlement</span><strong id="printReceiptMethod">Espèces</strong></div>
        </div>
        <div class="invoice-totals">
          <div><span>Sous-total</span><strong id="printReceiptSubtotal">0 FCFA</strong></div>
          <div><span>Remise</span><strong id="printReceiptDiscount">0 FCFA</strong></div>
          <div class="invoice-grand-total"><span>TOTAL À PAYER</span><strong id="printReceiptTotal">0 FCFA</strong></div>
        </div>
      </section>

      <footer class="invoice-footer">
        <span>DineManager · Votre expérience, notre priorité</span>
        <span>Douala, Cameroun</span>
      </footer>
    </article>
  </div>

  <!-- Modal Code PIN Autorisation Gérant pour Remise > 10% -->
  <div class="modal fade" id="managerPinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold fs-6">
            <i class="bi bi-shield-lock-fill text-warning me-1"></i>Accord Gérant Requis
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body">
          <p class="small text-muted mb-3">
            Toute remise supérieure à 10% requiert l'autorisation formelle du Gérant.
          </p>
          <div class="mb-3">
            <label class="dm-label" for="managerDiscountSelect">Taux de remise exceptionnel</label>
            <select class="form-select dm-input mb-3" id="managerDiscountSelect">
              <option value="15">15% de remise</option>
              <option value="20">20% de remise</option>
              <option value="25">25% de remise</option>
              <option value="50">50% de remise commerciale</option>
            </select>
          </div>
          <div class="mb-2">
            <label class="dm-label" for="managerPinInput">Code PIN Gérant (Démo : 1234)</label>
            <input type="password" class="dm-input text-center fs-4 font-monospace" id="managerPinInput" maxlength="4" placeholder="••••">
            <div id="pinErrorText" class="text-danger small mt-1 d-none">Code PIN incorrect.</div>
          </div>
        </div>
        <div class="modal-footer dm-modal-footer">
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnValidateManagerPin">
            Valider l'Accord
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Envoi de Reçu par E-mail au Client -->
  <div class="modal fade" id="emailReceiptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold">
            <i class="bi bi-envelope-at me-2 text-primary"></i>Envoi du Reçu par E-mail
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body">
          <p class="text-muted small mb-3">
            Saisissez l'adresse du client. La facture sera générée en PDF et jointe au courriel.
          </p>
          <div class="dm-form-group mb-3">
            <label class="dm-label" for="clientEmailInput">Adresse e-mail du client</label>
            <div class="dm-input-group">
              <input type="email" id="clientEmailInput" class="dm-input" placeholder="ex: client@gmail.com" required autocomplete="email">
              <span class="dm-input-icon text-muted pe-2"><i class="bi bi-envelope"></i></span>
            </div>
            <div id="emailErrorMsg" class="text-danger small mt-1 d-none">Format d'adresse e-mail invalide.</div>
          </div>
          <div class="p-2 rounded bg-light border small text-muted">
            <i class="bi bi-shield-lock me-1 text-primary"></i>
            L’envoi utilise le compte SMTP configuré sur le serveur XAMPP. Aucun succès n’est affiché si l’e-mail n’a pas été accepté par le serveur.
          </div>
        </div>
        <div class="modal-footer dm-modal-footer">
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnConfirmSendEmail">
            <i class="bi bi-send me-1"></i>Envoyer le Reçu
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js?v=20261019-silent"></script>

  <script>
    $(document).ready(function() {
      let currentOrder = null;
      let appliedDiscountPercent = 0;
      let selectedPayMethod = 'especes';
      let isProcessing = false;

      // =========================================================================
      // GESTION DES 2 ÉTATS
      // =========================================================================
      function showStateGrid() {
        $('#caisseStateBilling').addClass('d-none');
        $('#caisseStateGrid').removeClass('d-none');
        currentOrder = null;
        renderPendingGrid();
      }

      function showStateBilling(order) {
        currentOrder = order;
        appliedDiscountPercent = order.discountPercent || 0;
        $('#caisseStateGrid').addClass('d-none');
        $('#caisseStateBilling').removeClass('d-none');
        renderBillingPanel();
      }

      $('#btnBackToGrid').on('click', function() {
        showStateGrid();
      });

      // Rendu de la Grille Régulière (État 1)
      function renderPendingGrid() {
        const pendingOrders = window.dmStore.getPendingCashierOrders();
        const $grid = $('#cashierCardsGrid').empty();

        $('#badgePendingCount').text(`${pendingOrders.length} en attente`);

        if (pendingOrders.length === 0) {
          $('#cashierEmptyState').removeClass('d-none');
          return;
        } else {
          $('#cashierEmptyState').addClass('d-none');
        }

        pendingOrders.forEach(order => {
          const cardHtml = `
            <div class="col">
              <div class="dm-cashier-card" data-order-id="${order.id}">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fs-4 fw-bold text-dm-dark">Table ${order.tableNumber}</span>
                    ${order.isNewToCashier ? '<span class="badge bg-warning text-dark"><i class="bi bi-sparkle"></i> NOUVEAU</span>' : ''}
                  </div>

                  <div class="small text-muted font-monospace mb-2">
                    ${order.orderNumber}
                  </div>

                  <div class="text-muted small mb-3">
                    <div><i class="bi bi-clock me-1"></i>Servie ${DineManagerApp.timeAgo(order.servedAt || order.createdAt)}</div>
                    <div><i class="bi bi-basket me-1"></i>${order.items.length} plat(s) commandé(s)</div>
                    <div><i class="bi bi-person me-1"></i>${order.serverName}</div>
                  </div>
                </div>

                <div class="pt-2 border-top d-flex justify-content-between align-items-center mt-2">
                  <span class="small text-muted">À encaisser</span>
                  <strong class="fs-5 text-dm-brand-dark">${DineManagerApp.formatFCFA(order.total)}</strong>
                </div>

                <div class="mt-3">
                  <button type="button" class="dm-btn dm-btn-primary dm-btn-sm w-100 fw-bold">
                    <i class="bi bi-receipt me-1"></i>Éditer Facture & Encaisser
                  </button>
                </div>
              </div>
            </div>
          `;
          $grid.append(cardHtml);
        });
      }

      // Clic sur une carte de la grille -> Passer à l'État 2
      $(document).on('click', '.dm-cashier-card', function() {
        const orderId = $(this).data('order-id');
        const order = window.dmStore.getOrder(orderId);
        if (order) {
          showStateBilling(order);
        }
      });

      $('#btnRefreshCashierGrid').on('click', function() {
        renderPendingGrid();
        DineManagerApp.showToast('File d\'encaissement actualisée.', 'info');
      });

      // =========================================================================
      // FACTURATION DE LA COMMANDE SÉLECTIONNÉE (État 2)
      // =========================================================================
      function renderBillingPanel() {
        if (!currentOrder) return;

        // Informations commande gauche
        $('#selectedTableBadge').text(`Table #${currentOrder.tableNumber}`);
        $('#selectedOrderNumBadge').text(currentOrder.orderNumber);
        $('#selectedOrderTimeText').text(`Servie ${DineManagerApp.timeAgo(currentOrder.servedAt || currentOrder.createdAt)}`);
        $('#selectedOrderServer').text(currentOrder.serverName);
        $('#selectedOrderItemsCount').text(`${currentOrder.items.length} plat(s)`);

        let itemsHtml = currentOrder.items.map(it => `
          <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
            <div>
              <div class="fw-bold">${it.qty}x ${it.name}</div>
              <div class="small text-muted">${DineManagerApp.formatFCFA(it.price)} l'unité</div>
              ${it.note ? `<div class="small text-danger fst-italic">Note : ${it.note}</div>` : ''}
            </div>
            <strong class="text-dm-dark">${DineManagerApp.formatFCFA(it.price * it.qty)}</strong>
          </div>
        `).join('');
        $('#selectedOrderItemsList').html(itemsHtml);
        $('#selectedOrderSubtotalText').text(DineManagerApp.formatFCFA(currentOrder.subtotal));

        // En-tête volet facture
        $('#billOrderMetaHeader').text(`Table #${currentOrder.tableNumber} &bull; ${currentOrder.orderNumber} &bull; ${new Date().toLocaleDateString('fr-FR')}`);
        $('#billSubtotalText').text(DineManagerApp.formatFCFA(currentOrder.subtotal));
        $('#discountSelect').val(appliedDiscountPercent);

        // Synchroniser montants
        updateTotals();

        // Réinitialiser le mode de paiement à Espèces
        $('.dm-pay-method-btn[data-method=especes]').click();
      }

      function updateTotals() {
        if (!currentOrder) return;

        const subtotal = currentOrder.subtotal;
        const discountAmount = Math.round(subtotal * (appliedDiscountPercent / 100));
        const netTotal = subtotal - discountAmount;

        $('#billDiscountAmountText').text(`-${DineManagerApp.formatFCFA(discountAmount)} (${appliedDiscountPercent}%)`);
        $('#billNetTotalText').text(DineManagerApp.formatFCFA(netTotal));
        $('#momoExactAmount').text(DineManagerApp.formatFCFA(netTotal));

        // Calcul espèces
        checkCashInput(netTotal);
      }

      function checkCashInput(netTotal) {
        if (selectedPayMethod !== 'especes') {
          $('#btnProcessPayment').prop('disabled', false);
          return;
        }

        const rawVal = $('#cashReceivedInput').val();
        const received = rawVal ? Number(rawVal) : 0;
        const diff = received - netTotal;

        if (received >= netTotal && netTotal > 0) {
          $('#changeAmountText').text(DineManagerApp.formatFCFA(diff));
          $('#cashShortAlert').addClass('d-none');
          $('#btnProcessPayment').prop('disabled', false);
        } else {
          $('#changeAmountText').text('0 FCFA');
          if (rawVal && received < netTotal) {
            $('#cashShortAlert').removeClass('d-none');
          } else {
            $('#cashShortAlert').addClass('d-none');
          }
          $('#btnProcessPayment').prop('disabled', true);
        }
      }

      // Choix remise standard (0%, 5%, 10%)
      $('#discountSelect').on('change', function() {
        appliedDiscountPercent = Number($(this).val());
        updateTotals();
      });

      // Demande d'accord Gérant (>10%)
      $('#btnRequestManagerDiscount').on('click', function() {
        $('#managerPinInput').val('');
        $('#pinErrorText').addClass('d-none');
        new bootstrap.Modal(document.getElementById('managerPinModal')).show();
      });

      $('#btnValidateManagerPin').on('click', function() {
        const pin = $('#managerPinInput').val().trim();
        if (pin === '1234') {
          const customPercent = Number($('#managerDiscountSelect').val());
          appliedDiscountPercent = customPercent;
          
          if (!$('#discountSelect option[value="' + customPercent + '"]').length) {
            $('#discountSelect').append(`<option value="${customPercent}">${customPercent}% (Accord Gérant)</option>`);
          }
          $('#discountSelect').val(customPercent);
          updateTotals();

          bootstrap.Modal.getInstance(document.getElementById('managerPinModal')).hide();
          DineManagerApp.showToast(`Remise de ${customPercent}% approuvée par le Gérant !`, 'success');
        } else {
          $('#pinErrorText').removeClass('d-none');
        }
      });

      // Changement de mode de paiement
      $('.dm-pay-method-btn').on('click', function() {
        $('.dm-pay-method-btn').removeClass('active');
        $(this).addClass('active');
        selectedPayMethod = $(this).data('method');

        $('#cashDetailsSection, #momoDetailsSection, #cardDetailsSection').addClass('d-none');

        if (selectedPayMethod === 'especes') {
          $('#cashDetailsSection').removeClass('d-none');
          updateTotals();
        } else if (selectedPayMethod === 'mobile_money') {
          $('#momoDetailsSection').removeClass('d-none');
          $('#btnProcessPayment').prop('disabled', false);
        } else if (selectedPayMethod === 'carte') {
          $('#cardDetailsSection').removeClass('d-none');
          $('#btnProcessPayment').prop('disabled', false);
        }
      });

      // Boutons de coupures d'espèces
      $('.btn-preset-val').on('click', function() {
        const val = Number($(this).data('val'));
        $('#cashReceivedInput').val(val);
        updateTotals();
      });

      $('.btn-preset-exact').on('click', function() {
        if (!currentOrder) return;
        const discountAmount = Math.round(currentOrder.subtotal * (appliedDiscountPercent / 100));
        const netTotal = currentOrder.subtotal - discountAmount;
        $('#cashReceivedInput').val(netTotal);
        updateTotals();
      });

      $('#cashReceivedInput').on('input', function() {
        updateTotals();
      });

      $('#btnSimulateMomoCheck').on('click', function() {
        DineManagerApp.showToast('Vérification API Mobile Money : Transaction #MM-8842 validée !', 'success');
      });

      // =========================================================================
      // CONFIRMATION DE L'ENCAISSEMENT
      // =========================================================================
      $('#btnProcessPayment').on('click', function() {
        if (!currentOrder || isProcessing) return;
        isProcessing = true;

        const subtotal = currentOrder.subtotal;
        const discountAmount = Math.round(subtotal * (appliedDiscountPercent / 100));
        const netTotal = subtotal - discountAmount;
        const received = selectedPayMethod === 'especes' ? Number($('#cashReceivedInput').val() || netTotal) : netTotal;
        const change = received - netTotal;

        $('#btnProcessPayment').html('<span class="spinner-border spinner-border-sm me-2"></span>Traitement de l\'encaissement...').prop('disabled', true);

        setTimeout(() => {
          const updatedOrder = window.dmStore.updateOrderStatus(currentOrder.id, 'payee', {
            paymentMethod: selectedPayMethod,
            discountPercent: appliedDiscountPercent,
            discountAmount: discountAmount,
            total: netTotal,
            amountReceived: received,
            changeReturned: change,
            transactionRef: 'TXN-' + Math.floor(100000 + Math.random() * 900000)
          });

          isProcessing = false;
          DineManagerApp.showToast(`Paiement de ${DineManagerApp.formatFCFA(netTotal)} confirmé avec succès ! Table ${updatedOrder.tableNumber} libérée.`, 'success');

          // Préparer zone d'impression
          prepareThermalReceipt(updatedOrder);

          // Retour à la grille
          showStateGrid();
        }, 500);
      });

      function prepareThermalReceipt(order) {
        const billedAt = order.paidAt || order.invoiceDate || new Date().toISOString();
        const billedDate = new Date(billedAt);
        $('#printReceiptDate').text(Number.isNaN(billedDate.getTime()) ? new Date().toLocaleString('fr-FR') : billedDate.toLocaleString('fr-FR'));
        $('#printReceiptNum').text(order.invoiceNumber || ('FACT-' + order.orderNumber.replace('CMD-', '')));
        $('#printReceiptTable').text('#' + order.tableNumber);
        $('#printReceiptServer').text(order.serverName || 'Non renseigné');
        $('#printReceiptCustomer').text(order.customerName || order.clientName || 'Client de passage');

        const items = Array.isArray(order.items) ? order.items : [];
        let itemsHtml = items.map((it, index) => `
          <tr>
            <td class="invoice-col-number">${index + 1}</td>
            <td>${$('<div>').text(it.name || 'Article').html()}</td>
            <td class="invoice-col-qty">${Number(it.qty) || 0}</td>
            <td class="invoice-col-price">${DineManagerApp.formatFCFA(Number(it.price) || 0)}</td>
            <td class="invoice-col-total">${DineManagerApp.formatFCFA((Number(it.price) || 0) * (Number(it.qty) || 0))}</td>
          </tr>
        `).join('');
        if (!itemsHtml) itemsHtml = '<tr><td colspan="5" class="invoice-empty">Aucun article</td></tr>';
        $('#printReceiptItemsBody').html(itemsHtml);

        const subtotal = Number(order.subtotal) || items.reduce((sum, item) => sum + (Number(item.price) || 0) * (Number(item.qty) || 0), 0);
        const discountAmount = Number(order.discountAmount) || Math.round(subtotal * ((Number(order.discountPercent) || 0) / 100));
        const total = order.total != null ? Number(order.total) : subtotal - discountAmount;
        $('#printReceiptSubtotal').text(DineManagerApp.formatFCFA(subtotal));
        $('#printReceiptDiscount').text('-' + DineManagerApp.formatFCFA(discountAmount));
        $('#printReceiptTotal').text(DineManagerApp.formatFCFA(total));
        $('#printReceiptMethod').text(order.paymentMethod === 'especes' ? 'Espèces' : (order.paymentMethod === 'mobile_money' ? 'Mobile Money' : 'Carte Bancaire'));
      }

      function printPreparedReceipt() {
        const receipt = document.getElementById('receiptPrintContent');
        const printWindow = window.open('', '_blank');
        if (!printWindow) {
          DineManagerApp.showToast('Autorise les fenêtres contextuelles pour télécharger la facture PDF.', 'warning');
          return;
        }

        printWindow.document.open();
        printWindow.document.write(`<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Facture ${$('#printReceiptNum').text()}</title><style>
          :root { --cream:#FAF7EE; --paper:#FFFDF7; --espresso:#2B1210; --muted:#765E58; --orange:#E73F0B; --orange-soft:#FDECE7; --line:#E6DCBF; }
          @page { size: A4; margin: 16mm; }
          * { box-sizing: border-box; }
          body { margin:0; color:var(--espresso); background:#fff; font:13px/1.5 'Segoe UI',Arial,sans-serif; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
          .invoice-sheet { width:100%; min-height:250mm; padding:0; background:#fff; }
          .invoice-header { display:flex; justify-content:space-between; align-items:center; gap:24px; padding:0 0 22px; }
          .invoice-brand { display:flex; align-items:center; gap:13px; }
          .invoice-brand-mark { width:54px; height:54px; display:grid; place-items:center; border-radius:16px; background:var(--orange); color:#fff; font-size:20px; font-weight:800; letter-spacing:-1px; }
          .invoice-brand h1 { margin:0; font-size:20px; font-weight:800; letter-spacing:.5px; }
          .invoice-brand p { margin:3px 0 0; color:var(--muted); font-size:9px; font-weight:700; letter-spacing:1.05px; }
          .invoice-title-block { text-align:right; }
          .invoice-kicker,.invoice-label { display:block; color:var(--muted); font-size:9px; font-weight:800; letter-spacing:1.15px; }
          .invoice-title-block h2 { margin:2px 0 0; color:var(--orange); font-size:28px; line-height:1.15; letter-spacing:1px; }
          .invoice-title-block strong { display:inline-block; margin-top:5px; padding:4px 10px; border-radius:20px; background:var(--orange-soft); color:#B9340B; font-size:11px; }
          .invoice-accent-rule { height:4px; border-radius:4px; background:linear-gradient(90deg,var(--orange) 0 32%,#F3B393 32% 68%,var(--cream) 68%); }
          .invoice-parties { display:grid; grid-template-columns:1fr 1fr; gap:36px; padding:25px 0 21px; }
          .invoice-party { display:flex; flex-direction:column; align-items:flex-start; gap:4px; color:var(--muted); font-size:11px; }
          .invoice-party > strong { margin-top:5px; color:var(--espresso); font-size:14px; }
          .invoice-meta-card { padding:14px 16px; border:1px solid var(--line); border-radius:12px; background:var(--paper); }
          .invoice-meta-card .invoice-label { margin-bottom:5px; }
          .invoice-meta-card div { display:flex; justify-content:space-between; gap:12px; width:100%; padding:3px 0; }
          .invoice-meta-card div strong { color:var(--espresso); text-align:right; }
          .invoice-customer { display:flex; justify-content:space-between; align-items:center; gap:20px; margin:2px 0 20px; padding:13px 16px; border-left:3px solid var(--orange); border-radius:0 10px 10px 0; background:var(--cream); }
          .invoice-customer strong { display:block; margin-top:4px; font-size:13px; }
          .invoice-status { padding:6px 10px; border:1px solid #F2C5B3; border-radius:30px; color:#B9340B; background:var(--orange-soft); font-size:9px; font-weight:800; letter-spacing:.4px; }
          .invoice-items-table { width:100%; margin:0; border-collapse:collapse; font-size:11px; }
          .invoice-items-table thead { background:var(--espresso); color:#fff; }
          .invoice-items-table th { padding:11px 9px; text-align:left; font-size:9px; letter-spacing:.55px; }
          .invoice-items-table td { padding:12px 9px; border-bottom:1px solid var(--line); vertical-align:top; }
          .invoice-items-table tbody tr:nth-child(even) { background:var(--paper); }
          .invoice-col-number { width:34px; text-align:center !important; }
          .invoice-col-qty { width:50px; text-align:center !important; }
          .invoice-col-price,.invoice-col-total { text-align:right !important; white-space:nowrap; }
          .invoice-col-total { color:var(--espresso); font-weight:700; }
          .invoice-empty { padding:24px !important; color:var(--muted); text-align:center; }
          .invoice-bottom { display:grid; grid-template-columns:1fr 280px; gap:30px; align-items:start; padding-top:25px; }
          .invoice-thanks { padding:12px 0; }
          .invoice-thanks p { margin:7px 0 20px; color:var(--muted); font-size:11px; }
          .invoice-payment { display:flex; flex-direction:column; gap:3px; color:var(--muted); font-size:10px; }
          .invoice-payment strong { color:var(--espresso); font-size:12px; }
          .invoice-totals { padding:14px 16px; border:1px solid var(--line); border-radius:12px; background:var(--paper); }
          .invoice-totals > div { display:flex; justify-content:space-between; gap:16px; padding:6px 0; color:var(--muted); font-size:11px; }
          .invoice-totals strong { color:var(--espresso); text-align:right; }
          .invoice-totals .invoice-grand-total { margin:8px -16px -14px; padding:14px 16px; border-radius:0 0 11px 11px; background:var(--orange); color:#fff; font-size:11px; font-weight:800; }
          .invoice-grand-total strong { color:#fff; font-size:15px; }
          .invoice-footer { display:flex; justify-content:space-between; gap:16px; margin-top:48px; padding-top:12px; border-top:1px solid var(--line); color:var(--muted); font-size:9px; }
          @media screen { body { background:#F0ECE3; padding:24px; } .invoice-sheet { max-width:850px; min-height:0; margin:0 auto; padding:40px; box-shadow:0 8px 32px rgba(43,18,16,.12); } }
          @media print { .invoice-sheet { min-height:0; } }
        </style></head><body>${receipt.innerHTML}</body></html>`);
        printWindow.document.close();
        printWindow.focus();
        printWindow.onload = function() {
          printWindow.print();
          printWindow.onafterprint = function() { printWindow.close(); };
        };
      }

      // Actions Démo : Impression
      $('#btnPrintReceiptBtn').on('click', function() {
        if (!currentOrder) return;
        prepareThermalReceipt(currentOrder);
        printPreparedReceipt();
      });

      // Actions Démo : Facture PDF (téléchargement véritable document PDF/HTML imprimable)
      $('#btnFacturerPdfBtn').on('click', function() {
        if (!currentOrder) return;
        prepareThermalReceipt(currentOrder);
        DineManagerApp.showToast('Génération de la Facture PDF officielle en cours...', 'info');
        setTimeout(() => {
          printPreparedReceipt();
        }, 300);
      });

      // Envoi réel de la facture PDF par SMTP
      $('#btnOpenEmailModal').on('click', function() {
        new bootstrap.Modal(document.getElementById('emailReceiptModal')).show();
      });

      $('#btnConfirmSendEmail').on('click', function() {
        const email = $('#clientEmailInput').val().trim();
        if (!currentOrder) {
          DineManagerApp.showToast('Sélectionne une commande avant d’envoyer sa facture.', 'warning');
          return;
        }
        if (!email || !document.getElementById('clientEmailInput').checkValidity()) {
          $('#emailErrorMsg').removeClass('d-none');
          return;
        }
        $('#emailErrorMsg').addClass('d-none');
        const $button = $('#btnConfirmSendEmail');
        const originalButton = $button.html();
        $button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Envoi en cours…');
        const discountAmount = Math.round((Number(currentOrder.subtotal) || 0) * (appliedDiscountPercent / 100));
        fetch('api/send_invoice.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
          },
          body: JSON.stringify({
            recipient: email,
            order: {
              ...currentOrder,
              customerName: currentOrder.customerName || 'Client de passage',
              discountPercent: appliedDiscountPercent,
              discountAmount
            }
          })
        }).then(async response => {
          const result = await response.json();
          if (!response.ok || !result.success) throw new Error(result.message || 'Le serveur n’a pas pu envoyer la facture.');
          bootstrap.Modal.getInstance(document.getElementById('emailReceiptModal')).hide();
          DineManagerApp.showToast(result.message, 'success');
        }).catch(error => {
          DineManagerApp.showToast(error.message || 'Échec de l’envoi. Vérifie la configuration SMTP.', 'danger');
        }).finally(() => {
          $button.prop('disabled', false).html(originalButton);
        });
      });

      // Écoute des mises à jour du store
      window.addEventListener('dm:store:updated', function() {
        if ($('#caisseStateGrid').is(':visible')) {
          renderPendingGrid();
        }
      });

      // Initialisation
      showStateGrid();
    });
  </script>
</body>
</html>
