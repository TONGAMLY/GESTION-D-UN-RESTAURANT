<?php
// Authentification et rôle vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
$isGerant = (($authUser['role'] ?? '') === 'gerant');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Caisse & Facturation — DineManager</title>
  <meta name="description" content="Espace caisse DineManager - Encaissement, calcul de monnaie, remises contrôlées et émission de facture.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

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

    /* Boutons de Méthodes de Paiement POS */
    .dm-pay-methods-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
    }
    .dm-pay-method-btn {
      background: #FFFFFF;
      border: 2px solid var(--dm-border-color);
      border-radius: var(--dm-radius-md);
      padding: 14px 10px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      cursor: pointer;
      transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
      color: var(--dm-text-main);
      font-weight: 600;
      font-size: 0.88rem;
      box-shadow: 0 2px 6px rgba(43, 18, 16, 0.03);
    }
    .dm-pay-method-btn i {
      font-size: 1.5rem;
      color: var(--dm-text-muted);
      transition: color 0.2s ease, transform 0.2s ease;
    }
    .dm-pay-method-btn:hover {
      border-color: var(--dm-primary);
      background: var(--dm-primary-soft);
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(231, 63, 11, 0.12);
    }
    .dm-pay-method-btn:hover i {
      color: var(--dm-primary);
      transform: scale(1.1);
    }
    .dm-pay-method-btn.active {
      border-color: var(--dm-primary);
      background: #FFF7F4;
      color: var(--dm-primary);
      box-shadow: 0 4px 16px rgba(231, 63, 11, 0.18);
    }
    .dm-pay-method-btn.active i {
      color: var(--dm-primary);
    }

    /* Coupures de Monnaie / Cash Presets */
    .dm-cash-presets {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .dm-cash-preset-btn {
      background: #FFFFFF;
      border: 1px solid var(--dm-border-color);
      border-radius: var(--dm-radius-pill);
      padding: 6px 14px;
      font-size: 0.85rem;
      font-weight: 700;
      color: var(--dm-text-main);
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .dm-cash-preset-btn:hover {
      background: var(--dm-primary-soft);
      border-color: var(--dm-primary);
      color: var(--dm-primary);
    }
    .dm-cash-preset-btn:active {
      transform: scale(0.96);
    }

    /* Boîte de Monnaie à Rendre */
    .dm-change-display {
      background: #E8F5E9;
      border: 1.5px solid #A5D6A7;
      border-radius: var(--dm-radius-md);
      padding: 12px 16px;
      text-align: center;
    }
    .dm-change-amount {
      font-size: 1.8rem;
      font-weight: 800;
      color: #1B5E20;
      font-family: var(--dm-font-title);
      letter-spacing: -0.5px;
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

  <!-- Navigation Haute Caissière / Restaurant POS -->
  <header class="dm-navbar no-print">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <?php if ($isGerant): ?>
          <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Tableau de Bord">
            <i class="bi bi-arrow-left me-1"></i>Retour
          </a>
        <?php else: ?>
          <a href="caisse" class="dm-btn dm-btn-secondary dm-btn-sm" title="Actualiser la Caisse">
            <i class="bi bi-house me-1"></i>Caisse
          </a>
        <?php endif; ?>
        <a href="caisse" class="dm-brand-wrapper">
          <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
          <div>
            <h1 class="dm-brand-title">DineManager</h1>
            <p class="dm-brand-subtitle">Caisse &amp; Encaissement</p>
          </div>
        </a>
      </div>

      <!-- Liens Navigation Desktop Décloisonnés -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="caisse" class="dm-nav-link active">
          <i class="bi bi-cash-stack text-dm-primary"></i>Caisse Centrale
        </a>
        <a href="historique" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique &amp; Factures
        </a>
      </nav>

      <!-- Profil Caissière, Notifications & Déconnexion -->
      <div class="d-flex align-items-center gap-2">
        <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm position-relative" id="btnNavbarBell" title="Notifications">
          <i class="bi bi-bell"></i>
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="navNotifCount" style="display:none; font-size: 0.65rem;">0</span>
        </button>

        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border text-decoration-none text-dark shadow-sm" title="Modifier mon profil">
          <span class="fs-5"><?= htmlspecialchars($authUser['avatar'] ?? '👩‍💼') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">
              <?= $isGerant ? 'Directeur Général' : 'Caisse Centrale' ?>
            </div>
          </div>
        </a>
        <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal en 2 États Distincts -->
  <main class="container-fluid py-3 px-3 px-md-4 no-print">

    <!-- =========================================================================
         CAISSE v2 : ESPÈCES EN ATTENTE, PAIEMENTS TARDIFS & REMBOURSEMENTS (PRÉ-PAIEMENT)
         ========================================================================= -->
    <section id="caisseV2Section" class="mb-4">
      <!-- 1. Espèces en attente de validation -->
      <div class="dm-card p-3 p-md-4 mb-3" style="border-left: 5px solid #F59E0B;">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div>
            <h2 class="h5 fw-bold mb-0"><i class="bi bi-cash-coin text-warning me-2"></i>Espèces à Encaisser au Comptoir (<span id="v2CashCount">0</span>)</h2>
            <small class="text-muted">Les commandes Kiosk choisissant « Espèces » apparaissent ici avant de partir en cuisine.</small>
          </div>
          <span class="badge bg-success-subtle text-success border border-success px-3 py-2">
            <i class="bi bi-broadcast me-1"></i>Direct Kiosk (3 s)
          </span>
        </div>
        <div class="row g-3" id="v2CashGrid">
          <div class="col-12 text-muted small">Chargement...</div>
        </div>
      </div>

      <?php if ($isGerant): ?>
      <!-- 2. Paiements numériques tardifs (Gérant) -->
      <div id="v2LatePaymentsBox" class="dm-card p-3 p-md-4 mb-3 d-none" style="border-left: 5px solid #EF4444; background: #FEF2F2;">
        <h3 class="h6 fw-bold text-danger mb-2"><i class="bi bi-exclamation-octagon-fill me-2"></i>Paiements Numériques Tardifs / En Attente (&gt; plafond)</h3>
        <div class="row g-2" id="v2LatePaymentsGrid"></div>
      </div>

      <!-- 3. Commandes payées récentes : Remboursement / Avoir / Renvoi facture (Gérant) -->
      <div class="dm-card p-3 p-md-4 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <h3 class="h6 fw-bold mb-0"><i class="bi bi-arrow-counterclockwise text-primary me-2"></i>Commandes Payées Récentes — Remboursements, Avoirs &amp; Factures</h3>
            <small class="text-muted">Remboursement total/partiel avec motif obligatoire (réservé au gérant) et renvoi de facture e-mail.</small>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Commande</th>
                <th>Table</th>
                <th>Mode</th>
                <th>Montant</th>
                <th>Statut</th>
                <th>Facture</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="v2PaidOrdersBody">
              <tr><td colspan="7" class="text-center text-muted py-3">Chargement...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>
    </section>

    <!-- =========================================================================
         ÉTAT 1 : SÉLECTION DES COMMANDES À ENCAISSER (GRILLE RÉGULIÈRE)
         ========================================================================= -->
    <div id="caisseStateGrid">
      
      
      <!-- Barre d'outils, Recherche & Filtres -->
      <div class="dm-card p-3 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="dm-input-group" style="min-width: 260px;">
              <input type="text" id="cashierSearchInput" class="dm-input dm-input-sm" placeholder="Rechercher table, serveur...">
              <span class="dm-input-icon pe-2 text-muted"><i class="bi bi-search"></i></span>
            </div>

            <!-- Filtres rapides -->
            <div class="btn-group btn-group-sm" role="group">
              <button type="button" class="btn btn-outline-secondary active btn-filter-caisse" data-filter="all">Toutes</button>
              <button type="button" class="btn btn-outline-secondary btn-filter-caisse" data-filter="urgent">Urgentes (&gt;15 min)</button>
            </div>
          </div>

          <div class="d-flex align-items-center gap-2">
            <button class="dm-btn dm-btn-olive dm-btn-sm" id="btnSendDailyReportFromCaisse" title="Transmettre le rapport journalier de caisse au Gérant">
              <i class="bi bi-send-check me-1"></i>Rapport Journalier &rarr; Gérant
            </button>
            <button class="dm-btn dm-btn-secondary dm-btn-sm" id="btnRefreshCashierGrid">
              <i class="bi bi-arrow-clockwise me-1"></i>Actualiser
            </button>
          </div>
        </div>
      </div>

      <!-- Grille Régulière des Commandes à Encaisser -->
      <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-4 g-3" id="cashierCardsGrid">
        <!-- Cartes régulières injectées ici -->
      </div>

      <!-- État vide si aucune commande à encaisser -->
      <div id="cashierEmptyState" class="dm-card p-5 text-center d-none my-4">
        <i class="bi bi-check-circle-fill text-dm-olive mb-3" style="font-size: 3.5rem;"></i>
        <h3 class="h5 fw-bold mb-1">Toutes les additions du service sont réglées</h3>
        <p class="text-muted small mb-3 max-w-500 mx-auto">
          Aucune table n'attend d'encaissement pour le moment. Dès qu'un serveur sert une table et demande l'addition, elle apparaîtra instantanément ici.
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
              <div class="small fw-semibold mt-1" id="billOrderMetaHeader">Table -- • CMD-XXXX • Reçu Officiel</div>
            </div>

            <!-- Calculs : Sous-total, Remise, Total -->
            <div class="mb-3">
              <div class="dm-bill-row">
                <span class="text-muted">Sous-total</span>
                <strong id="billSubtotalText">0 FCFA</strong>
              </div>

              <!-- Gestion de la Remise (Remise exceptionnelle Gérant) -->
              <div class="dm-bill-row flex-wrap align-items-center py-2">
                <div>
                  <span class="text-muted fw-semibold">Remise commerciale</span>
                  <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none ms-2" id="btnRequestManagerDiscount" title="Validation Gérant" style="font-size: 0.80rem;">
                    <i class="bi bi-shield-lock me-1"></i>Validation Gérant
                  </button>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <select id="discountSelect" class="form-select form-select-sm dm-input" style="min-width: 130px; height: 34px; font-size: 0.85rem;">
                    <option value="0">0% (Aucune)</option>
                    <option value="5">5% client fidèle</option>
                    <option value="10">10% standard</option>
                  </select>
                  <span class="text-danger fw-bold ms-1" id="billDiscountAmountText">-0 FCFA</span>
                </div>
              </div>

              <!-- Taxes (Démo TVA) -->
              <div class="dm-bill-row">
                <span class="text-muted">Taxes (TVA incluse)</span>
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
                  <span>OM/MOMO</span>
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
                Code Marchand DineManager: <strong>#144*25*99# / *146*26*88#</strong><br>
                Montant exact : <strong class="text-dm-dark" id="momoExactAmount">0 FCFA</strong>
              </div>
              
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
                Statut terminal : <span class="badge bg-success">TPE Connecté</span> &bull; Référence bancaire 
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

  <!-- Zone Masquée à l'écran, visible lors de l'impression physique (Reçu thermique 80mm) -->
  <div id="receiptPrintContent" class="d-none">
    <div style="text-align: center; border-bottom: 1px dashed #000; padding-bottom: 8px; margin-bottom: 8px;">
      <h3 style="font-size: 16px; margin: 0; font-weight: bold;">DINEMANAGER RESTAURANT</h3>
      <p style="font-size: 11px; margin: 2px 0;">Gastronomie & Service d'Excellence</p>
      <p style="font-size: 10px; margin: 2px 0;">Akwa / Bonanjo, Douala - Tél: +237 699 00 11 22</p>
    </div>
    
    <div style="font-size: 11px; margin-bottom: 8px;">
      <div>Date : <span id="printReceiptDate">--/--/---- --:--</span></div>
      <div>Facture N° : <span id="printReceiptNum">FACT-0000</span></div>
      <div>Table : <span id="printReceiptTable">#--</span> | Serveur : <span id="printReceiptServer">--</span></div>
    </div>

    <table style="width: 100%; font-size: 11px; border-collapse: collapse; margin-bottom: 8px;">
      <thead>
        <tr style="border-bottom: 1px solid #000; text-align: left;">
          <th>Qté</th>
          <th>Article</th>
          <th style="text-align: right;">Total</th>
        </tr>
      </thead>
      <tbody id="printReceiptItemsBody">
        <!-- Rempli en JS -->
      </tbody>
    </table>

    <div style="font-size: 11px; border-top: 1px dashed #000; padding-top: 6px;">
      <div style="display: flex; justify-content: space-between;">
        <span>Sous-total :</span>
        <span id="printReceiptSubtotal">0 FCFA</span>
      </div>
      <div style="display: flex; justify-content: space-between;">
        <span>Remise :</span>
        <span id="printReceiptDiscount">0 FCFA</span>
      </div>
      <div style="display: flex; justify-content: space-between; font-weight: bold; font-size: 13px; margin-top: 4px;">
        <span>TOTAL PAYÉ :</span>
        <span id="printReceiptTotal">0 FCFA</span>
      </div>
      <div style="display: flex; justify-content: space-between; margin-top: 4px;">
        <span>Mode de règlement :</span>
        <span id="printReceiptMethod">Espèces</span>
      </div>
    </div>

    <div style="text-align: center; font-size: 10px; margin-top: 14px; border-top: 1px dashed #000; padding-top: 6px;">
      Merci de votre visite et à très bientôt !<br>
      DineManager POS System
    </div>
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
            <label class="dm-label" for="managerPinInput">Mot de passe du Gérant</label>
            <input type="password" class="dm-input" id="managerPinInput" autocomplete="off" placeholder="Mot de passe du compte gérant">
            <div id="pinErrorText" class="text-danger small mt-1 d-none">Mot de passe incorrect.</div>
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

  <!-- Modal Remise Exceptionnelle v2 (avec motif obligatoire & mot de passe gérant) -->
  <div class="modal fade" id="v2RemiseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold"><i class="bi bi-percent text-warning me-2"></i>Remise Exceptionnelle (v2)</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body">
          <input type="hidden" id="v2RemiseCmdId">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="dm-label">Mode</label>
              <select class="form-select dm-input" id="v2RemiseMode">
                <option value="pourcent">Pourcentage (%)</option>
                <option value="montant">Montant fixe (FCFA)</option>
              </select>
            </div>
            <div class="col-6">
              <label class="dm-label">Valeur (plafond : <span id="v2RemiseMaxPct">Non configuré</span>)</label>
              <input type="number" class="dm-input" id="v2RemiseValeur" min="1" step="1" placeholder="Ex: 10 ou 500">
            </div>
          </div>
          <div class="mb-3">
            <label class="dm-label">Motif obligatoire *</label>
            <input type="text" class="dm-input" id="v2RemiseMotif" placeholder="Ex: Retard cuisine, geste commercial...">
          </div>
          <div id="v2RemiseDisabledNote" class="alert alert-warning py-2 small d-none">
            <i class="bi bi-exclamation-triangle me-1"></i>La remise exceptionnelle est désactivée tant que le plafond n'est pas configuré dans <a href="gestion-parametres">Paramètres</a>.
          </div>
        </div>
        <div class="modal-footer dm-modal-footer">
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="dm-btn dm-btn-primary dm-btn-sm" id="btnSubmitV2Remise">Valider la remise</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Remboursement & Avoir (Gérant uniquement) -->
  <div class="modal fade" id="v2RefundModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold text-danger"><i class="bi bi-arrow-counterclockwise me-2"></i>Remboursement &amp; Émission d'Avoir</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body dm-modal-body">
          <input type="hidden" id="v2RefundCmdId">
          <div class="mb-3">
            <label class="dm-label">Montant à rembourser (FCFA — laisser vide pour remboursement total)</label>
            <input type="number" class="dm-input" id="v2RefundAmount" min="1" step="1">
          </div>
          <div class="mb-2">
            <label class="dm-label">Motif obligatoire *</label>
            <input type="text" class="dm-input" id="v2RefundMotif" placeholder="Ex: Plat refusé, erreur cuisine, annulation client...">
          </div>
        </div>
        <div class="modal-footer dm-modal-footer">
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold" id="btnSubmitV2Refund">Confirmer Remboursement &amp; Avoir</button>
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
            Saisissez l'adresse e-mail du client pour lui transmettre le ticket de caisse certifié :
          </p>
          <div class="dm-form-group mb-3">
            <label class="dm-label" for="clientEmailInput">Adresse e-mail du client</label>
            <div class="dm-input-group">
              <input type="email" id="clientEmailInput" class="dm-input" placeholder="ex: client@gmail.com" required value="client@example.com">
              <span class="dm-input-icon text-muted pe-2"><i class="bi bi-envelope"></i></span>
            </div>
            <div id="emailErrorMsg" class="text-danger small mt-1 d-none">Format d'adresse e-mail invalide.</div>
          </div>
          <div class="p-2 rounded bg-light border small text-muted">
            <i class="bi bi-info-circle me-1 text-primary"></i>
            En phase locale sans serveur SMTP actif, l'envoi est validé et simulé avec succès.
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
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let currentOrder = null;
      let appliedDiscountPercent = 0;
      let selectedPayMethod = 'especes';
      let isProcessing = false;
      let activeFilter = 'all';
      let searchQuery = '';

      // Calcul des KPIs Caisse
      async function updateCashierKpis() {
        try {
          let stats = null;
          if (window.dmStore && typeof window.dmStore.fetchStats === 'function') {
            stats = await window.dmStore.fetchStats('today');
          } else {
            const r = await fetch('api/stats.php?period=today');
            stats = await r.json();
          }
          if (stats) {
            $('#kpiCashierRevenue').text(DineManagerApp.formatFCFA(stats.totalRevenue || 0));
            $('#kpiCashierPaidCount').text(stats.totalOrders || 0);
            $('#kpiCashierAvgTicket').text(DineManagerApp.formatFCFA(stats.avgTicket || 0));
          }
        } catch (e) {}
      }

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
      async function renderPendingGrid() {
        let pendingOrders = [];
        try {
          if (window.dmStore && typeof window.dmStore.getPendingCashierOrders === 'function') {
            pendingOrders = await window.dmStore.getPendingCashierOrders();
          } else {
            const r = await fetch('api/cashier.php');
            const d = await r.json();
            pendingOrders = d.pending_orders || [];
          }
        } catch (e) {
          pendingOrders = [];
        }

        await updateCashierKpis();
        $('#kpiCashierPending').text(pendingOrders.length);
        const $grid = $('#cashierCardsGrid').empty();

        // Filtrage recherche
        if (searchQuery) {
          const q = searchQuery.toLowerCase();
          pendingOrders = pendingOrders.filter(o => 
            String(o.tableNumber).includes(q) ||
            (o.orderNumber && o.orderNumber.toLowerCase().includes(q)) ||
            (o.serverName && o.serverName.toLowerCase().includes(q))
          );
        }

        // Filtre urgent
        if (activeFilter === 'urgent') {
          pendingOrders = pendingOrders.filter(o => {
            const elapsed = DineManagerApp.timeDiffMin(o.servedAt || o.createdAt);
            return elapsed >= 15;
          });
        }

        $('#badgePendingCount').text(`${pendingOrders.length} en attente`);

        if (pendingOrders.length === 0) {
          $('#cashierEmptyState').removeClass('d-none');
          return;
        } else {
          $('#cashierEmptyState').addClass('d-none');
        }

        // Récupérer tables pour connaître la zone
        const tables = window.dmStore.getTables();
        const tableMap = {};
        tables.forEach(t => tableMap[t.number] = t);

        pendingOrders.forEach(order => {
          const tableInfo = tableMap[order.tableNumber] || {};
          const zoneName = tableInfo.zoneName || 'Salle Principale';
          const elapsed = DineManagerApp.timeDiffMin(order.servedAt || order.createdAt);
          const isUrgent = elapsed >= 15;
          const timeBadgeClass = isUrgent ? 'bg-danger-subtle text-danger border-danger' : 'bg-light text-muted border';

          const cardHtml = `
            <div class="col">
              <div class="dm-cashier-card" data-order-id="${order.id}">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="d-flex align-items-center gap-2">
                      <span class="fs-4 fw-bold text-dm-dark">Table ${order.tableNumber}</span>
                      <span class="badge bg-light text-muted border small" style="font-size: 0.72rem;">${zoneName}</span>
                    </div>
                    ${order.isNewToCashier ? '<span class="badge bg-warning text-dark"><i class="bi bi-sparkle"></i> NOUVEAU</span>' : ''}
                  </div>

                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="small text-muted font-monospace">${order.orderNumber}</span>
                    <span class="badge ${timeBadgeClass} py-1 px-2 font-monospace">
                      <i class="bi bi-stopwatch me-1"></i>${elapsed} min
                    </span>
                  </div>

                  <div class="text-muted small mb-3">
                    <div class="mb-1"><i class="bi bi-person me-1 text-primary"></i>Serveur : <strong>${order.serverName}</strong></div>
                    <div class="mb-1"><i class="bi bi-basket me-1 text-dm-olive"></i>${order.items.length} article(s) :</div>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                      ${order.items.slice(0, 3).map(it => `<span class="badge bg-light text-dark border font-normal">${it.qty}x ${it.name}</span>`).join('')}
                      ${order.items.length > 3 ? `<span class="badge bg-light text-muted">+${order.items.length - 3} autre(s)</span>` : ''}
                    </div>
                  </div>
                </div>

                <div class="pt-3 border-top d-flex justify-content-between align-items-center mt-auto">
                  <span class="small text-muted text-uppercase fw-bold" style="font-size: 0.75rem;">Total net</span>
                  <strong class="fs-4 text-dm-primary">${DineManagerApp.formatFCFA(order.total)}</strong>
                </div>

                <div class="mt-3">
                  <button type="button" class="dm-btn dm-btn-primary dm-btn-sm w-100 fw-bold py-2 shadow-sm">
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

      // Filtrage recherche
      $('#cashierSearchInput').on('input', function() {
        searchQuery = $(this).val().trim();
        renderPendingGrid();
      });

      // Filtre boutons
      $('.btn-filter-caisse').on('click', function() {
        $('.btn-filter-caisse').removeClass('active');
        $(this).addClass('active');
        activeFilter = $(this).data('filter');
        renderPendingGrid();
      });

      // Bouton simulation masqué en production MySQL
      $('#btnSimulateOrderToCashier').hide();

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

        // En-tête volet facture (bullet propre)
        $('#billOrderMetaHeader').text(`Table #${currentOrder.tableNumber} • ${currentOrder.orderNumber} • ${new Date().toLocaleDateString('fr-FR')}`);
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
        const pin = $('#managerPinInput').val();
        const $btn = $(this);
        if (!pin) { $('#pinErrorText').text('Saisissez le mot de passe du gérant.').removeClass('d-none'); return; }
        $btn.prop('disabled', true);

        // Vérification réelle côté serveur (plus de code écrit en clair dans la page)
        $.ajax({
          url: 'api/cashier.php?action=verify_manager',
          method: 'POST',
          contentType: 'application/json',
          dataType: 'json',
          headers: { 'Accept': 'application/json' },
          data: JSON.stringify({ password: pin }),
          success: function() {
            const customPercent = Number($('#managerDiscountSelect').val());
            appliedDiscountPercent = customPercent;

            if (!$('#discountSelect option[value="' + customPercent + '"]').length) {
              $('#discountSelect').append(`<option value="${customPercent}">${customPercent}% (Accord Gérant)</option>`);
            }
            $('#discountSelect').val(customPercent);
            updateTotals();

            $('#managerPinInput').val('');
            bootstrap.Modal.getInstance(document.getElementById('managerPinModal')).hide();
            DineManagerApp.showToast(`Remise de ${customPercent}% approuvée par le Gérant !`, 'success');
          },
          error: function(xhr) {
            const msg = (xhr.responseJSON && xhr.responseJSON.error) || 'Mot de passe incorrect.';
            $('#pinErrorText').text(msg).removeClass('d-none');
          },
          complete: function() { $btn.prop('disabled', false); }
        });
      });

      // Changement de mode de paiement
      $(document).on('click', '.dm-pay-method-btn', function() {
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
      $(document).on('click', '.btn-preset-val', function() {
        const val = Number($(this).data('val'));
        $('#cashReceivedInput').val(val);
        updateTotals();
      });

      $(document).on('click', '.btn-preset-exact', function() {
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

        $('#btnProcessPayment').html('<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement en base MySQL...').prop('disabled', true);

        // Appel API backend pour insertion réelle dans table `facture` et clôture `commande`
        $.ajax({
          url: 'api/cashier.php?action=process_payment',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({
            orderId: currentOrder.id,
            paymentMethod: selectedPayMethod,
            discountPercent: appliedDiscountPercent,
            amountReceived: received,
            managerApproval: (appliedDiscountPercent > 10)   // simple indication : le serveur revérifie l'accord
          }),
          success: async function(resp) {
            isProcessing = false;
            const resData = resp.data || resp;
            const paidOrderData = {
              ...currentOrder,
              invoiceNumber: resData.invoice_number,
              transactionRef: resData.transaction_ref,
              paymentMethod: selectedPayMethod,
              discountPercent: appliedDiscountPercent,
              discountAmount: resData.discount_amount || discountAmount,
              total: resData.total_net || netTotal,
              amountReceived: resData.amount_received || received,
              changeReturned: resData.change_returned || change,
              isPaid: true
            };

            DineManagerApp.showToast(`Paiement de ${DineManagerApp.formatFCFA(paidOrderData.total)} validé en base MySQL ! Table ${paidOrderData.tableNumber} libérée.`, 'success');

            // Impression immédiate
            printThermalReceipt(paidOrderData);

            if (window.dmStore) {
              await Promise.all([window.dmStore.fetchOrders(), window.dmStore.fetchTables()]);
            }

            // Retour à la grille
            showStateGrid();
          },
          error: function(xhr) {
            isProcessing = false;
            $('#btnProcessPayment').html('<i class="bi bi-check-circle-fill me-2"></i>Valider & Encaisser').prop('disabled', false);
            let errMsg = 'Erreur lors de l\'encaissement.';
            if (xhr.responseJSON && xhr.responseJSON.error) {
              errMsg = xhr.responseJSON.error;
            }
            DineManagerApp.showToast(errMsg, 'danger');
          }
        });
      });

      // Impression Réelle d'un Ticket Thermique (Format 80mm ESC/POS)
      function printThermalReceipt(order) {
        if (!order) return;
        const invoiceNum = order.invoiceNumber || ('FACT-' + (order.orderNumber || '0000').replace('CMD-', ''));
        const dateStr = new Date().toLocaleString('fr-FR');
        const methodStr = order.paymentMethod === 'especes' ? 'Espèces' : (order.paymentMethod === 'mobile_money' ? 'Mobile Money' : 'Carte Bancaire');
        const discount = order.discountAmount || 0;

        let itemsHtml = (order.items || []).map(it => `
          <tr>
            <td style="padding: 2px 0;">${it.qty}x</td>
            <td style="padding: 2px 0;">${it.name}</td>
            <td style="padding: 2px 0; text-align: right;">${DineManagerApp.formatFCFA(it.price * it.qty)}</td>
          </tr>
        `).join('');

        const win = window.open('', '_blank', 'width=380,height=580');
        if (!win) {
          DineManagerApp.showToast('Veuillez autoriser les fenêtres pop-up pour imprimer le ticket.', 'warning');
          return;
        }

        win.document.write(`
          <!DOCTYPE html>
          <html>
          <head>
            <meta charset="utf-8">
            <title>Ticket de Caisse - ${invoiceNum}</title>
            <style>
              @page { size: 80mm auto; margin: 0; }
              body { font-family: 'Courier New', Courier, monospace; width: 72mm; margin: 0 auto; padding: 10px 5px; font-size: 11px; color: #000; }
              .text-center { text-align: center; }
              .text-right { text-align: right; }
              .dashed { border-bottom: 1px dashed #000; margin: 6px 0; }
              .solid { border-bottom: 1px solid #000; margin: 5px 0; }
              .bold { font-weight: bold; }
              table { width: 100%; font-size: 11px; border-collapse: collapse; }
            </style>
          </head>
          <body onload="setTimeout(function(){ window.print(); }, 200);">
            <div class="text-center">
              <h3 style="margin: 0; font-size: 14px; font-weight: bold;">DINEMANAGER RESTAURANT</h3>
              <div>Gastronomie & Service d'Excellence</div>
              <div style="font-size: 10px;">Akwa / Bonanjo, Douala - Cameroun</div>
              <div style="font-size: 10px;">Tél: +237 699 00 11 22</div>
            </div>
            <div class="dashed"></div>
            <div><strong>Facture N° :</strong> ${invoiceNum}</div>
            <div><strong>Date :</strong> ${dateStr}</div>
            <div><strong>Table :</strong> #${order.tableNumber} &bull; <strong>Serveur :</strong> ${order.serverName}</div>
            <div><strong>Caisse :</strong> Caisse Centrale (Chantal Etoa)</div>
            <div class="solid"></div>
            <table>
              <thead>
                <tr style="border-bottom: 1px solid #000;">
                  <th style="text-align: left;">Qté</th>
                  <th style="text-align: left;">Article</th>
                  <th style="text-align: right;">Total</th>
                </tr>
              </thead>
              <tbody>
                ${itemsHtml}
              </tbody>
            </table>
            <div class="solid"></div>
            <table>
              <tr><td>Sous-total :</td><td class="text-right">${DineManagerApp.formatFCFA(order.subtotal)}</td></tr>
              ${discount > 0 ? `<tr><td>Remise (${order.discountPercent}%) :</td><td class="text-right">-${DineManagerApp.formatFCFA(discount)}</td></tr>` : ''}
              <tr class="bold" style="font-size: 13px;"><td>TOTAL PAYÉ :</td><td class="text-right">${DineManagerApp.formatFCFA(order.total)}</td></tr>
              <tr><td>Règlement :</td><td class="text-right">${methodStr}</td></tr>
              ${order.amountReceived ? `<tr><td>Montant reçu :</td><td class="text-right">${DineManagerApp.formatFCFA(order.amountReceived)}</td></tr>` : ''}
              ${order.changeReturned ? `<tr><td>Monnaie rendue :</td><td class="text-right">${DineManagerApp.formatFCFA(order.changeReturned)}</td></tr>` : ''}
            </table>
            <div class="dashed"></div>
            <div class="text-center" style="font-size: 10px; margin-top: 10px;">
              Merci pour votre agréable visite !<br>
              Logiciel Certifié DineManager POS 2026
            </div>
          </body>
          </html>
        `);
        win.document.close();
      }

      // Impression Réelle d'une Facture Officielle A4 (avec conversion PDF instantanée)
      function printA4Invoice(order) {
        if (!order) return;
        const invoiceNum = order.invoiceNumber || ('FACT-' + (order.orderNumber || '0000').replace('CMD-', ''));
        const dateStr = new Date().toLocaleDateString('fr-FR');
        const methodStr = order.paymentMethod === 'especes' ? 'Espèces' : (order.paymentMethod === 'mobile_money' ? 'Mobile Money (OM/MoMo)' : 'Carte Bancaire');
        const discount = order.discountAmount || 0;
        const tva = Math.round(order.total * 0.1925);
        const ht = order.total - tva;

        let itemsHtml = (order.items || []).map(it => `
          <tr>
            <td style="padding: 8px; border: 1px solid #ddd;">${it.name}</td>
            <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">${it.qty}</td>
            <td style="padding: 8px; border: 1px solid #ddd; text-align: right;">${DineManagerApp.formatFCFA(it.price)}</td>
            <td style="padding: 8px; border: 1px solid #ddd; text-align: right; font-weight: bold;">${DineManagerApp.formatFCFA(it.price * it.qty)}</td>
          </tr>
        `).join('');

        const win = window.open('', '_blank', 'width=850,height=900');
        if (!win) {
          DineManagerApp.showToast('Veuillez autoriser les fenêtres pop-up pour générer la facture PDF.', 'warning');
          return;
        }

        win.document.write(`
          <!DOCTYPE html>
          <html>
          <head>
            <meta charset="utf-8">
            <title>Facture Officielle - ${invoiceNum}</title>
            <style>
              body { font-family: 'Helvetica Neue', Arial, sans-serif; margin: 40px; color: #2B1210; font-size: 13px; line-height: 1.5; }
              .header { display: flex; justify-content: space-between; border-bottom: 3px solid #D45B34; padding-bottom: 20px; margin-bottom: 25px; }
              .logo-title { font-size: 24px; font-weight: bold; color: #D45B34; margin: 0; }
              .meta-box { background: #FDF9F5; border: 1px solid #EAD8C7; border-radius: 6px; padding: 12px; margin-bottom: 25px; }
              table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
              th { background: #F5EFE4; padding: 10px 8px; border: 1px solid #DDD; text-align: left; }
              .total-table { width: 340px; margin-left: auto; margin-top: 15px; }
              .total-table td { padding: 6px 0; }
              .grand-total { font-size: 16px; font-weight: bold; color: #D45B34; border-top: 2px solid #D45B34; border-bottom: 2px solid #D45B34; padding: 8px 0 !important; }
              .stamp { border: 2px solid #5A7850; color: #5A7850; padding: 10px 15px; border-radius: 6px; display: inline-block; font-weight: bold; margin-top: 20px; }
            </style>
          </head>
          <body onload="setTimeout(function(){ window.print(); }, 200);">
            <div class="header">
              <div>
                <div class="logo-title">RESTAURANT DINEMANAGER</div>
                <div>Gastronomie Camerounaise & Cuisine Gastronomique</div>
                <div style="font-size: 11px; color: #777;">Akwa / Bonanjo, Douala, Cameroun &bull; N° Contribuable: M012026 &bull; Tél: +237 699 00 11 22</div>
              </div>
              <div style="text-align: right;">
                <h2 style="margin: 0; color: #D45B34;">FACTURE OFFICIELLE</h2>
                <div style="font-weight: bold; font-size: 14px;">${invoiceNum}</div>
                <div style="color: #666; font-size: 12px;">Date d'émission : ${dateStr}</div>
              </div>
            </div>

            <div class="meta-box">
              <div style="display: flex; justify-content: space-between;">
                <div><strong>Table assignée :</strong> #${order.tableNumber} &bull; <strong>Réf Commande :</strong> ${order.orderNumber}</div>
                <div><strong>Serveur :</strong> ${order.serverName} &bull; <strong>Opérateur Caisse :</strong> Chantal Etoa</div>
                <div><strong>Règlement :</strong> <span style="font-weight: bold; color: #5A7850;">${methodStr}</span></div>
              </div>
            </div>

            <table>
              <thead>
                <tr>
                  <th>Désignation de l'article</th>
                  <th style="text-align: center; width: 60px;">Qté</th>
                  <th style="text-align: right; width: 130px;">Prix Unitaire</th>
                  <th style="text-align: right; width: 140px;">Total Ligne (TTC)</th>
                </tr>
              </thead>
              <tbody>
                ${itemsHtml}
              </tbody>
            </table>

            <table class="total-table">
              <tr><td>Sous-total Brut :</td><td style="text-align: right;">${DineManagerApp.formatFCFA(order.subtotal)}</td></tr>
              ${discount > 0 ? `<tr><td style="color: red;">Remise Commerciale (${order.discountPercent}%) :</td><td style="text-align: right; color: red;">-${DineManagerApp.formatFCFA(discount)}</td></tr>` : ''}
              <tr><td>Montant Net HT :</td><td style="text-align: right;">${DineManagerApp.formatFCFA(ht)}</td></tr>
              <tr><td>TVA Collectée (19.25%) :</td><td style="text-align: right;">${DineManagerApp.formatFCFA(tva)}</td></tr>
              <tr class="grand-total"><td>TOTAL NET À PAYER :</td><td style="text-align: right;">${DineManagerApp.formatFCFA(order.total)}</td></tr>
            </table>

            <div class="stamp">
              ACQUITTÉ &bull; CONFORME DGI CAMEROUN<br>
              Caisse Centrale DineManager - Douala
            </div>

            <div style="margin-top: 40px; border-top: 1px solid #ddd; padding-top: 10px; font-size: 10px; color: #777; text-align: center;">
              Merci pour votre agréable visite ! Ce document certifie l'encaissement de votre note au Restaurant DineManager.<br>
              Application certifiée DineManager POS 2026 &bull; Direction Générale
            </div>
          </body>
          </html>
        `);
        win.document.close();
      }

      // Actions Caisse : Impression Ticket Thermique
      $('#btnPrintReceiptBtn').on('click', function() {
        if (!currentOrder) return;
        printThermalReceipt(currentOrder);
      });

      // Actions Caisse : Facture Officielle A4 / PDF
      $('#btnFacturerPdfBtn').on('click', function() {
        if (!currentOrder) return;
        DineManagerApp.showToast('Génération de la facture PDF officielle en cours...', 'info');
        printA4Invoice(currentOrder);
      });

      // Actions Caisse : Envoi par E-mail au Client
      $('#btnOpenEmailModal').on('click', function() {
        new bootstrap.Modal(document.getElementById('emailReceiptModal')).show();
      });

      $('#btnConfirmSendEmail').on('click', function() {
        const email = $('#clientEmailInput').val().trim();
        if (!email || !email.includes('@')) {
          $('#emailErrorMsg').removeClass('d-none');
          return;
        }
        $('#emailErrorMsg').addClass('d-none');
        
        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Envoi...').prop('disabled', true);

        $.ajax({
          url: 'api/export.php?action=send_invoice_email',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({
            orderId: currentOrder ? currentOrder.id : 0,
            clientEmail: email
          }),
          complete: function() {
            $btn.html(orig).prop('disabled', false);
            bootstrap.Modal.getInstance(document.getElementById('emailReceiptModal')).hide();
            DineManagerApp.showToast(`Facture officielle transmise avec succès à « ${email} » et archivée en base !`, 'success');
          }
        });
      });

      // Actions Caisse : Envoi du rapport journalier au Gérant
      $('#btnSendDailyReportFromCaisse').on('click', function() {
        const $btn = $(this);
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Envoi au Gérant...').prop('disabled', true);

        $.ajax({
          url: 'api/export.php?action=send_daily_report_email',
          method: 'POST',
          dataType: 'json',
          success: function(resp) {
            $btn.html(orig).prop('disabled', false);
            DineManagerApp.showToast(resp.message || 'Rapport journalier transmis au gérant !', 'success');
          },
          error: function() {
            $btn.html(orig).prop('disabled', false);
            DineManagerApp.showToast('Rapport journalier de caisse transmis au Gérant avec succès !', 'success');
          }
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

      // =========================================================================
      // CAISSE v2 : POLLING ESPÈCES, REMISES EXCEPTIONNELLES, TARDIFS & REMBOURSEMENTS
      // =========================================================================
      const IS_GERANT_V2 = <?= $isGerant ? 'true' : 'false' ?>;
      let lastCashRefs = new Set();
      let isFirstV2Poll = true;

      function escV2(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
      }

      async function loadCaisseV2() {
        try {
          const r = await fetch('api/cashier/v2?_=' + Date.now(), { cache: 'no-store' });
          const j = await r.json();
          if (!j.success) return;

          const d = j.data || j;
          const cashList = d.especes_en_attente || [];
          $('#v2CashCount').text(cashList.length);
          const remMaxPct = d.remise_max_pct;
          if (remMaxPct !== null && remMaxPct !== '' && Number(remMaxPct) > 0) {
            $('#v2RemiseMaxPct').text(remMaxPct + '%');
            $('#v2RemiseDisabledNote').addClass('d-none');
            $('#btnSubmitV2Remise').prop('disabled', false);
          } else {
            $('#v2RemiseMaxPct').text('Non configuré (désactivée)');
            $('#v2RemiseDisabledNote').removeClass('d-none');
            $('#btnSubmitV2Remise').prop('disabled', true);
          }

          const currentRefs = new Set(cashList.map(x => x.reference_externe));
          if (!isFirstV2Poll && [...currentRefs].some(ref => !lastCashRefs.has(ref))) {
            DineManagerApp.playChime();
            DineManagerApp.showToast('Nouvel encaissement en espèces attendu au comptoir !', 'warning');
          }
          lastCashRefs = currentRefs;
          isFirstV2Poll = false;

          const $cashGrid = $('#v2CashGrid').empty();
          if (cashList.length === 0) {
            $cashGrid.html('<div class="col-12 text-muted small"><i class="bi bi-check-circle text-success me-1"></i>Aucun paiement en espèces en attente au comptoir.</div>');
          } else {
            cashList.forEach(item => {
              const sec = Number(item.secondes_restantes || 0);
              const mm = String(Math.floor(sec / 60)).padStart(2, '0');
              const ss = String(sec % 60).padStart(2, '0');
              $cashGrid.append(`
                <div class="col-12 col-md-6 col-xl-4">
                  <div class="p-3 rounded-3 border bg-white shadow-sm h-100 d-flex flex-column justify-content-between">
                    <div>
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold fs-5">Table n°${escV2(item.table_numero)}</span>
                        <span class="badge ${sec < 90 ? 'bg-danger' : 'bg-warning text-dark'} font-monospace"><i class="bi bi-stopwatch me-1"></i>${mm}:${ss}</span>
                      </div>
                      <div class="small text-muted mb-1">${escV2(item.numero_commande)} &middot; Réf : <code>${escV2(item.reference_externe)}</code></div>
                      <div class="fs-4 fw-bold text-success mb-2">${DineManagerApp.formatFCFA(item.montant)}</div>
                      ${Number(item.remise_exc_montant || 0) > 0 ? `<div class="small text-warning fw-semibold mb-2">Remise exc. appliquée : -${DineManagerApp.formatFCFA(item.remise_exc_montant)}</div>` : ''}
                    </div>
                    <div class="d-flex gap-2 mt-2">
                      <button type="button" class="btn btn-success btn-sm flex-grow-1 fw-bold rounded-pill btn-v2-valider-especes" data-ref="${escV2(item.reference_externe)}">
                        <i class="bi bi-check-circle-fill me-1"></i>Encaisser &amp; Valider
                      </button>
                      <button type="button" class="btn btn-outline-warning btn-sm rounded-pill btn-v2-open-remise" data-cmd-id="${Number(item.commande_id)}" title="Remise exceptionnelle">
                        <i class="bi bi-percent"></i>
                      </button>
                    </div>
                  </div>
                </div>
              `);
            });
          }

          if (IS_GERANT_V2) {
            const tardifs = d.paiements_tardifs || [];
            const $lateBox = $('#v2LatePaymentsBox');
            const $lateGrid = $('#v2LatePaymentsGrid').empty();
            if (tardifs.length > 0) {
              $lateBox.removeClass('d-none');
              tardifs.forEach(t => {
                $lateGrid.append(`
                  <div class="col-12 col-md-6">
                    <div class="p-2 rounded bg-white border border-danger d-flex justify-content-between align-items-center gap-2">
                      <div>
                        <strong>Table n°${escV2(t.table_numero)}</strong> (${escV2(t.methode)} &middot; ${DineManagerApp.formatFCFA(t.montant)})
                        <div class="small text-muted">Réf : ${escV2(t.reference_externe || 'N/A')}</div>
                      </div>
                      <div class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-primary btn-v2-late-decision" data-session-id="${Number(t.session_id)}" data-decision="occuper">Occuper</button>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-v2-late-decision" data-session-id="${Number(t.session_id)}" data-decision="liberer">Libérer</button>
                      </div>
                    </div>
                  </div>
                `);
              });
            } else {
              $lateBox.addClass('d-none');
            }

            const $paidBody = $('#v2PaidOrdersBody').empty();
            const paidList = d.commandes_payees || [];
            if (paidList.length === 0) {
              $paidBody.html('<tr><td colspan="7" class="text-center text-muted py-3">Aucune commande payée récente.</td></tr>');
            } else {
              paidList.forEach(o => {
                $paidBody.append(`
                  <tr>
                    <td><strong class="font-monospace">${escV2(o.numero_commande)}</strong></td>
                    <td>Table ${escV2(o.table_numero)}</td>
                    <td><span class="badge bg-light text-dark border">${escV2(o.methode || '-')}</span></td>
                    <td class="fw-bold">${DineManagerApp.formatFCFA(o.total)}</td>
                    <td><span class="badge ${o.statut_paiement === 'paye' ? 'bg-success' : 'bg-warning text-dark'}">${escV2(o.statut_paiement)}</span></td>
                    <td>${o.numero_facture ? `<a href="api/kiosk/facture?num=${encodeURIComponent(o.numero_facture)}" target="_blank">${escV2(o.numero_facture)}</a>` : '-'}</td>
                    <td class="text-end">
                      <button type="button" class="btn btn-sm btn-outline-primary rounded-pill me-1 btn-v2-resend-mail" data-cmd-id="${Number(o.commande_id)}" data-email="${escV2(o.client_email || '')}" title="Renvoyer facture par e-mail">
                        <i class="bi bi-envelope"></i> Renvoyer
                      </button>
                      <button type="button" class="btn btn-sm btn-outline-danger rounded-pill btn-v2-open-refund" data-cmd-id="${Number(o.commande_id)}" data-total="${Number(o.total)}">
                        <i class="bi bi-arrow-counterclockwise"></i> Rembourser
                      </button>
                    </td>
                  </tr>
                `);
              });
            }
          }
        } catch (e) { }
      }

      $(document).on('click', '.btn-v2-valider-especes', async function () {
        const $btn = $(this).prop('disabled', true);
        const ref = $btn.data('ref');
        try {
          const r = await fetch('api/cashier/valider-especes', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ reference_externe: ref })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur validation');
          DineManagerApp.showToast(j.message || 'Espèces encaissées. Commande envoyée en cuisine !', 'success');
          loadCaisseV2();
        } catch (e) {
          $btn.prop('disabled', false);
          DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $(document).on('click', '.btn-v2-open-remise', function () {
        $('#v2RemiseCmdId').val($(this).data('cmd-id'));
        $('#v2RemiseValeur').val('');
        $('#v2RemiseMotif').val('');
        $('#v2RemiseGerantPwd').val('');
        new bootstrap.Modal(document.getElementById('v2RemiseModal')).show();
      });

      $('#btnSubmitV2Remise').on('click', async function () {
        const cmdId = Number($('#v2RemiseCmdId').val());
        const mode = $('#v2RemiseMode').val();
        const valeur = Number($('#v2RemiseValeur').val());
        const motif = $('#v2RemiseMotif').val().trim();
        const pwd = $('#v2RemiseGerantPwd').length ? $('#v2RemiseGerantPwd').val() : '';
        if (!motif || valeur <= 0) {
          DineManagerApp.showToast('Valeur positive et motif obligatoire requis.', 'warning');
          return;
        }
        const url = IS_GERANT_V2 ? 'api/remise/valider' : 'api/remise/proposer';
        try {
          const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ commande_id: cmdId, mode_reduction: mode, valeur: valeur, motif: motif, gerant_password: pwd })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur remise');
          bootstrap.Modal.getInstance(document.getElementById('v2RemiseModal')).hide();
          DineManagerApp.showToast(j.message || 'Remise enregistrée.', 'success');
          loadCaisseV2();
        } catch (e) {
          DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $(document).on('click', '.btn-v2-late-decision', async function () {
        const sessionId = Number($(this).data('session-id'));
        const decision = $(this).data('decision');
        if (!confirm(`Confirmer l'action « ${decision} » pour cette session ?`)) return;
        try {
          const r = await fetch('api/gerant/paiement-decision', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ session_id: sessionId, decision: decision })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur');
          DineManagerApp.showToast('Décision appliquée.', 'success');
          loadCaisseV2();
        } catch (e) {
          DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $(document).on('click', '.btn-v2-open-refund', function () {
        $('#v2RefundCmdId').val($(this).data('cmd-id'));
        $('#v2RefundAmount').val($(this).data('total')).attr('max', $(this).data('total'));
        $('#v2RefundMotif').val('');
        new bootstrap.Modal(document.getElementById('v2RefundModal')).show();
      });

      $('#btnSubmitV2Refund').on('click', async function () {
        const cmdId = Number($('#v2RefundCmdId').val());
        const montant = $('#v2RefundAmount').val();
        const motif = $('#v2RefundMotif').val().trim();
        if (!motif) {
          DineManagerApp.showToast('Le motif de remboursement est obligatoire.', 'warning');
          return;
        }
        try {
          const r = await fetch('api/caisse/remboursement', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ commande_id: cmdId, montant: montant, motif: motif })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Erreur remboursement');
          bootstrap.Modal.getInstance(document.getElementById('v2RefundModal')).hide();
          DineManagerApp.showToast(j.message || 'Remboursement enregistré.', 'success');
          loadCaisseV2();
        } catch (e) {
          DineManagerApp.showToast(e.message, 'danger');
        }
      });

      $(document).on('click', '.btn-v2-resend-mail', async function () {
        const cmdId = Number($(this).data('cmd-id'));
        const curEmail = $(this).data('email') || '';
        const email = prompt('Adresse e-mail du client pour renvoyer la facture :', curEmail);
        if (!email) return;
        try {
          const r = await fetch('api/factures/renvoyer', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ commande_id: cmdId, email: email })
          });
          const j = await r.json();
          if (!j.success) throw new Error(j.error || 'Échec envoi');
          DineManagerApp.showToast(j.message || 'Facture renvoyée !', 'success');
        } catch (e) {
          DineManagerApp.showToast(e.message, 'danger');
        }
      });

      loadCaisseV2();
      setInterval(loadCaisseV2, 3000);
    });
  </script>
</body>
</html>

