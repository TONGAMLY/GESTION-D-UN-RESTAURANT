<?php
require_once __DIR__ . '/includes/auth.php';
require_role(['serveur', 'gerant']);
header('Location: serveur.php', true, 302);
exit;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Plan de Salle — DineManager</title>
  <meta name="description" content="Plan de salle interactif DineManager - Gestion des tables et prise de commande rapide pour serveur.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">

  <style>
    /* =========================================================
       PLAN DE SALLE — VUE TOP-DOWN VISUELLE (inspiré photo)
       ========================================================= */

    /* ---- Conteneur principal ---- */
    .fp-wrapper {
      border-radius: 24px;
      border: 3px solid #c8a96e;
      box-shadow: 0 8px 40px rgba(43,18,16,0.14);
      overflow: hidden;
      position: relative;
      font-family: var(--dm-font-title);
      user-select: none;
    }

    /* ---- Mur extérieur sombre ---- */
    .fp-outer-wall {
      background: #2b1a10;
      padding: 14px;
    }

    /* ---- Sol intérieur crème ---- */
    .fp-floor {
      background: linear-gradient(135deg, #fdfaf3 0%, #f8f1e0 50%, #f2e8d0 100%);
      border-radius: 10px;
      display: grid;
      grid-template-columns: 140px 1fr 120px;
      grid-template-rows: auto 1fr auto;
      min-height: 600px;
    }

    /* ===========================================================
       TERRASSE HAUTE (deck bois)
       =========================================================== */
    .fp-terrasse {
      grid-column: 1 / -1;
      grid-row: 1;
      background: linear-gradient(180deg, #8b5e3c 0%, #a0723a 60%, #8b5e3c 100%);
      border-radius: 10px 10px 0 0;
      padding: 14px 20px 10px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: relative;
      min-height: 110px;
      border-bottom: 3px solid #5c3a1e;
    }
    .fp-terrasse::before {
      content: '';
      position: absolute; inset: 0;
      background: repeating-linear-gradient(90deg, transparent 0px, transparent 28px, rgba(0,0,0,0.07) 28px, rgba(0,0,0,0.07) 30px);
      border-radius: 10px 10px 0 0;
      pointer-events: none;
    }
    .fp-terrasse-label {
      position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
      color: rgba(255,255,255,0.45); font-size: 0.65rem; font-weight: 700;
      letter-spacing: 0.14em; text-transform: uppercase; pointer-events: none;
    }
    .fp-terrasse-group {
      display: flex; align-items: center; gap: 18px; position: relative; z-index: 1;
    }

    /* Parasol */
    .fp-parasol { display: flex; flex-direction: column; align-items: center; gap: 3px; }
    .fp-parasol-top {
      width: 58px; height: 34px;
      background: radial-gradient(ellipse at 50% 20%, #f0f0ec 0%, #dedad4 60%, #c8c3bb 100%);
      border-radius: 50% 50% 20% 20%; border-bottom: 2px solid #b0a89e;
      box-shadow: 0 4px 14px rgba(0,0,0,0.25); position: relative;
    }
    .fp-parasol-top::after {
      content: ''; position: absolute; bottom: -8px; left: 50%; transform: translateX(-50%);
      width: 4px; height: 10px; background: #c8a96e; border-radius: 2px;
    }
    .fp-parasol-pole { width: 3px; height: 22px; background: #c8a96e; border-radius: 2px; }

    /* Tables terrasse rondes */
    .fp-terr-table-wrap { display: flex; flex-direction: column; align-items: center; gap: 4px; }
    .fp-terr-table {
      width: 46px; height: 46px; border-radius: 50%;
      background: #6b3f1a; border: 3px solid #c8a96e;
      display: flex; align-items: center; justify-content: center;
      color: #f5e8d0; font-size: 0.74rem; font-weight: 800;
      box-shadow: 0 3px 10px rgba(0,0,0,0.3);
      cursor: pointer; transition: transform 0.2s, box-shadow 0.2s;
    }
    .fp-terr-table:hover { transform: scale(1.12); box-shadow: 0 6px 18px rgba(0,0,0,0.4); }
    .fp-terr-table.status-occupied { border-color: #d9520a; }
    .fp-terr-table.status-ready    { border-color: #4caf50; animation: fpPulse 2s infinite; }

    /* Plante déco */
    .fp-plant { display: flex; flex-direction: column; align-items: center; }
    .fp-plant-crown {
      width: 38px; height: 38px; border-radius: 50%;
      background: radial-gradient(circle, #5a9a2e 0%, #3d7020 60%, #2a5010 100%);
      box-shadow: 0 3px 8px rgba(0,0,0,0.3);
    }
    .fp-plant-pot { width: 16px; height: 10px; background: #8b5e3c; border-radius: 0 0 4px 4px; margin-top: 1px; }

    /* Grand arbre terrasse */
    .fp-tree-big { display: flex; flex-direction: column; align-items: center; gap: 2px; position: relative; z-index: 2; }
    .fp-tree-crown-big {
      width: 82px; height: 82px; border-radius: 50%;
      background: radial-gradient(circle at 40% 35%, #6db33f 0%, #4a9020 50%, #2e6010 100%);
      box-shadow: 0 6px 20px rgba(0,0,0,0.35), inset 0 -8px 16px rgba(0,0,0,0.2);
      border: 2px solid #3d7a1a;
    }
    .fp-tree-trunk { width: 10px; height: 16px; background: #6b3f1a; border-radius: 3px; margin-top: -2px; }
    .fp-reception-desk {
      width: 64px; height: 36px;
      background: linear-gradient(180deg, #8b5e3c 0%, #6b3f1a 100%);
      border-radius: 8px; border: 2px solid #c8a96e;
      display: flex; align-items: center; justify-content: center;
      color: #f5e8d0; font-size: 0.58rem; font-weight: 700; text-align: center;
      box-shadow: 0 3px 8px rgba(0,0,0,0.3); margin-top: 6px;
    }

    /* ===========================================================
       ALCOVES VIP GAUCHE — Velours bordeaux
       =========================================================== */
    .fp-zone-left {
      grid-column: 1; grid-row: 2;
      background: linear-gradient(180deg, #7b0a2a 0%, #5c0820 50%, #7b0a2a 100%);
      border-right: 4px solid #5c3a1e;
      display: flex; flex-direction: column; align-items: center;
      justify-content: space-evenly; padding: 14px 8px; gap: 6px; position: relative;
    }
    .fp-zone-left::before {
      content: ''; position: absolute; inset: 0;
      background: repeating-linear-gradient(180deg, transparent 0px, transparent 8px, rgba(255,255,255,0.03) 8px, rgba(255,255,255,0.03) 10px);
    }
    .fp-alcove-label {
      font-size: 0.55rem; color: rgba(255,255,255,0.4); letter-spacing: 0.1em;
      text-transform: uppercase; writing-mode: vertical-rl;
      position: absolute; left: 5px; top: 50%; transform: translateY(-50%) rotate(180deg);
    }
    .fp-lights {
      display: flex; flex-direction: column; gap: 14px;
      position: absolute; right: 4px; top: 20px; bottom: 20px; align-items: center; z-index: 1;
    }
    .fp-light-dot {
      width: 8px; height: 8px; border-radius: 50%;
      background: radial-gradient(circle, #ffdd88 0%, #f0a020 100%);
      box-shadow: 0 0 6px 2px rgba(255,210,80,0.6);
    }
    .fp-alcove-plant {
      width: 28px; height: 28px; border-radius: 50%;
      background: radial-gradient(circle, #4a8020 0%, #2e5a10 100%);
      box-shadow: 0 2px 6px rgba(0,0,0,0.4); position: relative; z-index: 1;
    }
    .fp-alcove-table-wrap { display: flex; align-items: center; gap: 0; position: relative; z-index: 1; }
    .fp-banquette-seat {
      width: 14px; height: 48px;
      background: linear-gradient(90deg, #3a0a18 0%, #5c1228 100%);
      border-radius: 4px 0 0 4px; border: 1px solid rgba(255,255,255,0.1);
      box-shadow: inset 2px 0 4px rgba(0,0,0,0.4);
    }
    .fp-alcove-tbl {
      width: 58px; height: 42px;
      background: linear-gradient(145deg, #8b5e3c, #6b3f1a);
      border: 2px solid #c8a96e; border-radius: 6px;
      display: flex; align-items: center; justify-content: center;
      color: #f5e8d0; font-size: 0.72rem; font-weight: 800;
      cursor: pointer; box-shadow: 0 3px 10px rgba(0,0,0,0.4);
      transition: transform 0.15s, box-shadow 0.15s;
    }
    .fp-alcove-tbl:hover { transform: scale(1.06); box-shadow: 0 5px 16px rgba(0,0,0,0.5); }
    .fp-alcove-tbl.status-occupied { border-color: #d9520a; }
    .fp-alcove-tbl.status-ready    { border-color: #4caf50; animation: fpPulse 2s infinite; }
    .fp-alcove-chairs { display: flex; flex-direction: column; gap: 4px; margin-left: 3px; }
    .fp-alcove-chair {
      width: 10px; height: 12px; border-radius: 2px;
      background: #8b1a36; border: 1px solid rgba(255,255,255,0.15);
      box-shadow: 0 1px 3px rgba(0,0,0,0.4);
    }

    /* ===========================================================
       SALLE CENTRALE
       =========================================================== */
    .fp-zone-center {
      grid-column: 2; grid-row: 2;
      padding: 18px 14px;
      display: flex; flex-direction: column; align-items: center;
      position: relative;
    }

    /* Îlot arbre central */
    .fp-center-tree {
      display: flex; flex-direction: column; align-items: center; gap: 2px;
      margin-bottom: 10px; position: relative; z-index: 2;
    }
    .fp-center-tree-crown {
      width: 90px; height: 90px; border-radius: 50%;
      background: radial-gradient(circle at 38% 32%, #6db33f 0%, #4a9020 45%, #2e6010 100%);
      box-shadow: 0 8px 24px rgba(0,0,0,0.4), inset 0 -10px 20px rgba(0,0,0,0.25);
      border: 3px solid #3d7a1a;
      position: absolute; top: -50px;
    }
    .fp-center-tree-base {
      width: 92px; height: 36px;
      background: linear-gradient(180deg, #c8a96e 0%, #8b5e3c 100%);
      border-radius: 12px; border: 2px solid #a07840;
      display: flex; align-items: center; justify-content: center;
      box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    }

    /* Grille tables centrales */
    .fp-tables-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px; width: 100%;
      padding-top: 54px;
    }
    .fp-table-wrap { display: flex; flex-direction: column; align-items: center; gap: 3px; }
    .fp-table-chairs-top, .fp-table-chairs-bot {
      display: flex; gap: 5px; justify-content: center;
    }
    .fp-tch {
      width: 14px; height: 10px; border-radius: 3px 3px 0 0;
      background: #8b1a36; box-shadow: 0 1px 3px rgba(0,0,0,0.3);
    }
    .fp-table-chairs-bot .fp-tch { border-radius: 0 0 3px 3px; }

    .fp-table-body {
      width: 82px; height: 66px;
      background: linear-gradient(145deg, #a0723a 0%, #7a4f25 100%);
      border-radius: 10px; border: 3px solid #c8a96e;
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      color: #f5e8d0; cursor: pointer;
      box-shadow: 0 4px 14px rgba(0,0,0,0.25), inset 0 1px 3px rgba(255,255,255,0.15);
      transition: transform 0.2s cubic-bezier(0.34,1.56,0.64,1), box-shadow 0.2s;
      position: relative;
    }
    .fp-table-body:hover { transform: translateY(-4px) scale(1.06); box-shadow: 0 10px 24px rgba(0,0,0,0.35); }
    .fp-table-body.status-free     { border-color: #4caf50; box-shadow: 0 4px 14px rgba(76,175,80,0.3); }
    .fp-table-body.status-occupied { border-color: #d9520a; box-shadow: 0 4px 14px rgba(217,82,10,0.3); }
    .fp-table-body.status-ready    { border-color: #4caf50; box-shadow: 0 4px 16px rgba(76,175,80,0.5); animation: fpPulse 2s infinite; }

    .fp-table-dot {
      position: absolute; top: -6px; right: -6px;
      width: 14px; height: 14px; border-radius: 50%;
      border: 2px solid white; box-shadow: 0 2px 4px rgba(0,0,0,0.3);
    }
    .fp-table-dot.dot-free     { background: #4caf50; }
    .fp-table-dot.dot-occupied { background: #d9520a; }
    .fp-table-dot.dot-ready    { background: #4caf50; box-shadow: 0 0 0 3px rgba(76,175,80,0.4); }

    .fp-table-plant {
      width: 14px; height: 14px; border-radius: 50%;
      background: radial-gradient(circle, #5a9a2e 0%, #2e6010 100%);
      margin-bottom: 1px;
    }
    .fp-table-num { font-size: 0.84rem; font-weight: 900; line-height: 1; }
    .fp-table-cap { font-size: 0.56rem; opacity: 0.7; font-weight: 600; }
    .fp-table-lbl {
      font-size: 0.66rem; font-weight: 700; color: var(--dm-text-main);
      text-align: center; line-height: 1.2;
    }
    .fp-table-sublbl { font-size: 0.58rem; color: var(--dm-text-muted); text-align: center; }

    /* ===========================================================
       BAR & LOUNGE DROIT
       =========================================================== */
    .fp-zone-right {
      grid-column: 3; grid-row: 2;
      background: linear-gradient(180deg, #3a2510 0%, #2b1a0a 50%, #3a2510 100%);
      border-left: 4px solid #5c3a1e;
      display: flex; flex-direction: column; align-items: center;
      justify-content: space-evenly; padding: 14px 8px; gap: 6px; position: relative;
    }
    .fp-bar-label {
      font-size: 0.55rem; color: rgba(255,255,255,0.35); letter-spacing: 0.1em;
      text-transform: uppercase; writing-mode: vertical-rl;
      position: absolute; right: 4px; top: 50%; transform: translateY(-50%);
    }
    .fp-bar-counter {
      width: 80px; height: 34px;
      background: linear-gradient(180deg, #8b5e3c 0%, #6b3f1a 100%);
      border-radius: 6px; border: 2px solid #c8a96e;
      display: flex; align-items: center; justify-content: center;
      color: #f5e8d0; font-size: 0.56rem; font-weight: 700; text-align: center;
      box-shadow: 0 2px 8px rgba(0,0,0,0.4);
    }
    .fp-bar-plant {
      width: 30px; height: 30px; border-radius: 50%;
      background: radial-gradient(circle, #4a8020 0%, #2e5a10 100%);
      box-shadow: 0 2px 6px rgba(0,0,0,0.4);
    }
    .fp-bar-stool {
      width: 18px; height: 18px; border-radius: 50%;
      background: #5c3a1e; border: 2px solid #c8a96e;
      box-shadow: 0 2px 5px rgba(0,0,0,0.3);
    }
    .fp-bar-stools { display: flex; gap: 5px; }

    /* ===========================================================
       ENTRÉE "BIENVENUE" bas
       =========================================================== */
    .fp-entree {
      grid-column: 1 / -1; grid-row: 3;
      background: linear-gradient(180deg, #a0723a 0%, #8b5e3c 100%);
      border-top: 3px solid #5c3a1e;
      display: flex; align-items: center; justify-content: center;
      padding: 14px 20px; position: relative; min-height: 80px;
    }
    .fp-entree::before {
      content: ''; position: absolute; inset: 0;
      background: repeating-linear-gradient(90deg, transparent 0px, transparent 26px, rgba(0,0,0,0.07) 26px, rgba(0,0,0,0.07) 28px);
      pointer-events: none;
    }
    .fp-entree-sign {
      width: 165px; height: 50px;
      background: linear-gradient(145deg, #7b0a2a 0%, #5c0820 100%);
      border-radius: 8px; border: 2px solid #c8a96e;
      display: flex; flex-direction: column; align-items: center; justify-content: center;
      box-shadow: 0 4px 16px rgba(0,0,0,0.4); position: relative; z-index: 1;
    }
    .fp-entree-icon { font-size: 0.78rem; color: #f5e8d0; opacity: 0.75; }
    .fp-entree-text {
      color: #f5e8d0; font-size: 0.92rem; font-weight: 700; font-style: italic;
      letter-spacing: 0.04em;
    }
    .fp-entree-plants {
      display: flex; gap: 8px; align-items: flex-end; position: relative; z-index: 1;
    }
    .fp-entree-plant {
      width: 28px; height: 28px; border-radius: 50%;
      background: radial-gradient(circle, #5a9a2e 0%, #2e6010 100%);
      box-shadow: 0 2px 6px rgba(0,0,0,0.35);
    }
    .fp-entree-plant.sm { width: 18px; height: 18px; }

    /* ===========================================================
       ANIMATIONS
       =========================================================== */
    @keyframes fpPulse {
      0%, 100% { box-shadow: 0 0 0 0 rgba(76,175,80,0.5); }
      50%       { box-shadow: 0 0 0 7px rgba(76,175,80,0); }
    }

    /* ===========================================================
       STATS BAR
       =========================================================== */
    .fp-stats-bar {
      display: flex; gap: 0;
      background: white; border: 1px solid var(--dm-border-color);
      border-radius: 16px; overflow: hidden;
      box-shadow: 0 2px 12px rgba(43,18,16,0.07);
    }
    .fp-stat {
      flex: 1; padding: 14px 16px; text-align: center;
      border-right: 1px solid var(--dm-border-color);
    }
    .fp-stat:last-child { border-right: none; }
    .fp-stat-num {
      font-family: var(--dm-font-title); font-size: 1.8rem; font-weight: 900; line-height: 1;
    }
    .fp-stat-lbl {
      font-size: 0.72rem; color: var(--dm-text-muted); font-weight: 600;
      text-transform: uppercase; letter-spacing: 0.05em; margin-top: 3px;
      display: flex; align-items: center; justify-content: center; gap: 4px;
    }
    .fp-stat.sstat-free     .fp-stat-num { color: #4caf50; }
    .fp-stat.sstat-occupied .fp-stat-num { color: #d9520a; }
    .fp-stat.sstat-ready    .fp-stat-num { color: #4caf50; }
    .fp-stat.sstat-total    .fp-stat-num { color: var(--dm-brand-dark); }
    .fp-stat-filters {
      flex: 2; display: flex; align-items: center; justify-content: center;
      flex-wrap: wrap; gap: 8px; padding: 10px 16px;
    }

    /* ===========================================================
       LÉGENDE
       =========================================================== */
    .fp-legend {
      display: flex; flex-wrap: wrap; gap: 14px; align-items: center;
      justify-content: center;
      background: white; border: 1px solid var(--dm-border-color-subtle);
      padding: 10px 20px; border-radius: 40px; box-shadow: var(--dm-shadow-sm);
    }
    .fp-legend-item {
      display: flex; align-items: center; gap: 6px;
      font-size: 0.80rem; font-weight: 600; color: var(--dm-text-muted);
    }
    .fp-legend-dot { width: 12px; height: 12px; border-radius: 50%; }
    .fp-legend-dot.free     { background: #4caf50; border: 2px solid #2e7d32; }
    .fp-legend-dot.occupied { background: #d9520a; border: 2px solid #b03010; }
    .fp-legend-dot.ready    { background: #4caf50; border: 2px solid #237804; box-shadow: 0 0 0 3px rgba(76,175,80,0.3); }

    @media (max-width: 768px) {
      .fp-stats-bar { flex-wrap: wrap; }
      .fp-stat { min-width: 70px; border-bottom: 1px solid var(--dm-border-color); }
      .fp-stat-filters { width: 100%; border-top: 1px solid var(--dm-border-color); }
      .fp-floor { grid-template-columns: 100px 1fr 90px; min-height: 520px; }
      .fp-table-body { width: 66px; height: 54px; }
      .fp-tables-grid { gap: 8px; }
    }
  </style>
</head>
<body>

  <!-- Navigation Principale Haute -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <a href="serveur.php" class="dm-brand-wrapper">
        <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
        <div>
          <h1 class="dm-brand-title">DineManager</h1>
          <p class="dm-brand-subtitle">Espace Salle &amp; Service</p>
        </div>
      </a>
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="serveur.php" class="dm-nav-link active">
          <i class="bi bi-grid-3x3-gap-fill text-dm-primary"></i>Plan de Salle
        </a>
        <a href="commandes.php" class="dm-nav-link">
          <i class="bi bi-card-checklist"></i>Mes Commandes
          <span class="dm-nav-badge bg-dm-olive-soft text-dm-olive" id="dmNavBadgeReady" style="display:none;">0</span>
        </a>
        <a href="prise-commande.php" class="dm-nav-link">
          <i class="bi bi-plus-circle-dotted"></i>Prise Rapide
        </a>
      </nav>
      <div class="d-flex align-items-center gap-2">
        <div class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded" style="background: var(--dm-bg-muted);">
          <span class="fs-5">🤵</span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;" id="userProfileName">Alexandre Nguema</div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Directeur Général</div>
          </div>
        </div>
        <a href="login.php" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion" onclick="window.dmStore.logout();">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal -->
  <main class="container-fluid py-3 px-3 px-md-4">

    <!-- En-tête de page -->
    <div class="row align-items-center g-3 mb-3">
      <div class="col-12 col-md-auto me-auto">
        <div class="d-flex align-items-center gap-2">
          <h2 class="h4 mb-0 fw-bold">Plan de Salle</h2>
          <span class="badge bg-dm-olive-soft text-dm-olive py-1 px-2 fw-semibold" id="tableStatsSummary">Chargement...</span>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-md-3">
        <div class="dm-input-group">
          <input type="text" id="searchTableInput" class="dm-input dm-input-sm" placeholder="Rechercher table (ex: 1, 5…)">
          <span class="dm-input-icon text-muted pe-2"><i class="bi bi-search"></i></span>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-md-auto">
        <a href="prise-commande.php" class="dm-btn dm-btn-primary w-100">
          <i class="bi bi-plus-lg me-1"></i>Nouvelle Commande
        </a>
      </div>
    </div>

    <!-- Barre de stats + filtres -->
    <div class="fp-stats-bar mb-3">
      <div class="fp-stat sstat-total">
        <div class="fp-stat-num" id="countAll">–</div>
        <div class="fp-stat-lbl">Total</div>
      </div>
      <div class="fp-stat sstat-free">
        <div class="fp-stat-num" id="countFree">–</div>
        <div class="fp-stat-lbl"><span class="fp-legend-dot free me-1"></span>Libres</div>
      </div>
      <div class="fp-stat sstat-occupied">
        <div class="fp-stat-num" id="countOccupied">–</div>
        <div class="fp-stat-lbl"><span class="fp-legend-dot occupied me-1"></span>Occupées</div>
      </div>
      <div class="fp-stat sstat-ready">
        <div class="fp-stat-num" id="countReady">–</div>
        <div class="fp-stat-lbl"><span class="fp-legend-dot ready me-1"></span>Prêtes</div>
      </div>
      <div class="fp-stat-filters">
        <button type="button" class="btn btn-sm btn-dark fp-filter-status active rounded-pill px-3" data-status="all">Toutes</button>
        <button type="button" class="btn btn-sm btn-outline-success fp-filter-status rounded-pill px-3" data-status="free">Libres</button>
        <button type="button" class="btn btn-sm fp-filter-status rounded-pill px-3" data-status="occupied" style="border:1.5px solid #d9520a; color:#d9520a; background:transparent;">Occupées</button>
        <button type="button" class="btn btn-sm btn-outline-success fp-filter-status rounded-pill px-3" data-status="ready"><i class="bi bi-bell-fill me-1"></i>Prêtes</button>
      </div>
    </div>

    <!-- Légende -->
    <div class="fp-legend mb-3">
      <div class="fp-legend-item"><div class="fp-legend-dot free"></div>Libre</div>
      <div class="fp-legend-item"><div class="fp-legend-dot occupied"></div>Occupée</div>
      <div class="fp-legend-item"><div class="fp-legend-dot ready"></div>Prête à servir</div>
      <div class="fp-legend-item text-muted"><i class="bi bi-cursor-fill me-1" style="font-size:0.7rem;"></i>Cliquer pour agir</div>
    </div>

    <!-- ============================================================
         PLAN DE SALLE VISUEL — VUE 2D TOP-DOWN
         ============================================================ -->
    <div class="fp-wrapper mb-4">
      <div class="fp-outer-wall">
        <div class="fp-floor">

          <!-- ===== TERRASSE HAUTE (deck bois + parasols) ===== -->
          <div class="fp-terrasse">
            <div class="fp-terrasse-label">☀️ Terrasse Extérieure</div>

            <!-- Groupe gauche -->
            <div class="fp-terrasse-group">
              <div class="fp-plant"><div class="fp-plant-crown"></div><div class="fp-plant-pot"></div></div>
              <div class="fp-parasol">
                <div class="fp-parasol-top"></div>
                <div class="fp-parasol-pole"></div>
              </div>
              <div class="fp-terr-table-wrap">
                <div class="fp-terr-table" id="terr-T1" data-table-id="T1">1</div>
                <div style="font-size:0.57rem;color:rgba(255,255,255,0.6);font-weight:700;">2 pl.</div>
              </div>
              <div class="fp-plant"><div class="fp-plant-crown"></div><div class="fp-plant-pot"></div></div>
            </div>

            <!-- Arbre + réception centre -->
            <div class="fp-tree-big">
              <div class="fp-tree-crown-big"></div>
              <div class="fp-tree-trunk"></div>
              <div class="fp-reception-desk">BAR<br>TERRASSE</div>
            </div>

            <!-- Groupe droit -->
            <div class="fp-terrasse-group">
              <div class="fp-plant"><div class="fp-plant-crown"></div><div class="fp-plant-pot"></div></div>
              <div class="fp-terr-table-wrap">
                <div class="fp-terr-table" id="terr-T3" data-table-id="T3">3</div>
                <div style="font-size:0.57rem;color:rgba(255,255,255,0.6);font-weight:700;">2 pl.</div>
              </div>
              <div class="fp-parasol">
                <div class="fp-parasol-top"></div>
                <div class="fp-parasol-pole"></div>
              </div>
              <div class="fp-plant"><div class="fp-plant-crown"></div><div class="fp-plant-pot"></div></div>
            </div>
          </div>
          <!-- /TERRASSE -->

          <!-- ===== ALCÔVES VIP GAUCHE (velours bordeaux) ===== -->
          <div class="fp-zone-left">
            <div class="fp-alcove-label">Salon VIP Velours</div>
            <div class="fp-lights">
              <div class="fp-light-dot"></div>
              <div class="fp-light-dot"></div>
              <div class="fp-light-dot"></div>
              <div class="fp-light-dot"></div>
              <div class="fp-light-dot"></div>
            </div>
            <div class="fp-alcove-plant"></div>
            <div class="fp-alcove-table-wrap">
              <div class="fp-banquette-seat"></div>
              <div class="fp-alcove-tbl" id="alcove-T4" data-table-id="T4">4</div>
              <div class="fp-alcove-chairs">
                <div class="fp-alcove-chair"></div>
                <div class="fp-alcove-chair"></div>
                <div class="fp-alcove-chair"></div>
              </div>
            </div>
            <div class="fp-alcove-table-wrap">
              <div class="fp-banquette-seat"></div>
              <div class="fp-alcove-tbl" id="alcove-T5" data-table-id="T5">5</div>
              <div class="fp-alcove-chairs">
                <div class="fp-alcove-chair"></div>
                <div class="fp-alcove-chair"></div>
                <div class="fp-alcove-chair"></div>
              </div>
            </div>
            <div class="fp-alcove-table-wrap">
              <div class="fp-banquette-seat"></div>
              <div class="fp-alcove-tbl" id="alcove-T6" data-table-id="T6">6</div>
              <div class="fp-alcove-chairs">
                <div class="fp-alcove-chair"></div>
                <div class="fp-alcove-chair"></div>
                <div class="fp-alcove-chair"></div>
              </div>
            </div>
            <div class="fp-alcove-plant"></div>
          </div>
          <!-- /ALCÔVES GAUCHE -->

          <!-- ===== SALLE CENTRALE ===== -->
          <div class="fp-zone-center">
            <!-- Îlot arbre central -->
            <div class="fp-center-tree">
              <div class="fp-center-tree-crown"></div>
              <div class="fp-center-tree-base">
                <span style="font-size:0.58rem;color:#f5e8d0;font-weight:700;">🌳 Îlot Central</span>
              </div>
            </div>
            <!-- Grille dynamique -->
            <div class="fp-tables-grid" id="fp-tables-grid"></div>
          </div>
          <!-- /SALLE CENTRALE -->

          <!-- ===== BAR & LOUNGE DROIT ===== -->
          <div class="fp-zone-right">
            <div class="fp-bar-label">Bar & Lounge</div>
            <div class="fp-bar-plant"></div>
            <div class="fp-bar-counter">BAR &amp;<br>COMPTOIR</div>
            <div class="fp-bar-stools">
              <div class="fp-bar-stool"></div>
              <div class="fp-bar-stool"></div>
              <div class="fp-bar-stool"></div>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
              <div class="fp-alcove-tbl" id="bar-T7" data-table-id="T7" style="width:72px;height:46px;">7</div>
              <div style="font-size:0.57rem;color:rgba(255,255,255,0.55);font-weight:600;">6 pl.</div>
            </div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:4px;">
              <div class="fp-alcove-tbl" id="bar-T8" data-table-id="T8" style="width:72px;height:46px;">8</div>
              <div style="font-size:0.57rem;color:rgba(255,255,255,0.55);font-weight:600;">4 pl.</div>
            </div>
            <div class="fp-bar-plant"></div>
          </div>
          <!-- /BAR DROIT -->

          <!-- ===== ENTRÉE BIENVENUE ===== -->
          <div class="fp-entree">
            <div class="fp-entree-plants">
              <div class="fp-entree-plant sm"></div>
              <div class="fp-entree-plant"></div>
            </div>
            <div class="fp-entree-sign">
              <div class="fp-entree-icon">🍽️</div>
              <div class="fp-entree-text">Bienvenue</div>
            </div>
            <div class="fp-entree-plants">
              <div class="fp-entree-plant"></div>
              <div class="fp-entree-plant sm"></div>
            </div>
          </div>
          <!-- /ENTRÉE -->

        </div><!-- /fp-floor -->
      </div><!-- /fp-outer-wall -->
    </div><!-- /fp-wrapper -->

    <!-- État vide -->
    <div class="dm-empty-state w-100 d-none" id="emptyState">
      <i class="bi bi-grid dm-empty-state-icon"></i>
      <div class="dm-empty-state-title">Aucune table ne correspond aux critères</div>
      <p class="dm-empty-state-desc">Modifiez vos filtres ou réinitialisez la vue.</p>
      <button class="dm-btn dm-btn-secondary" id="btnResetFilters">Réinitialiser les filtres</button>
    </div>

  </main>

  <!-- Navigation Mobile -->
  <nav class="dm-bottom-nav">
    <div class="dm-bottom-nav-inner justify-content-around">
      <a href="Salle.php" class="dm-bottom-nav-item active">
        <i class="bi bi-grid-3x3-gap-fill"></i><span>Salle</span>
      </a>
      <a href="prise-commande.php" class="dm-bottom-nav-item">
        <i class="bi bi-plus-circle"></i><span>Commander</span>
      </a>
      <a href="commandes.php" class="dm-bottom-nav-item">
        <i class="bi bi-card-checklist"></i><span>Commandes</span>
      </a>
    </div>
  </nav>

  <!-- Modal Détail Commande -->
  <div class="modal fade" id="tableOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold" id="tableOrderModalLabel">Détails de la Commande</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body dm-modal-body" id="tableOrderModalBody"></div>
        <div class="modal-footer dm-modal-footer" id="tableOrderModalFooter"></div>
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
      let currentFilterStatus = 'all';
      let searchQuery = '';

      // IDs des tables centrales (grille principale salle)
      const CENTRAL_IDS = ['T9','T10','T11','T12','T13','T14','T15','T16','T17','T18','T19'];
      // Tables statiques HTML (terrasse, alcôves, bar)
      const STATIC_MAP = {
        'T1':'terr-T1','T3':'terr-T3',
        'T4':'alcove-T4','T5':'alcove-T5','T6':'alcove-T6',
        'T7':'bar-T7','T8':'bar-T8'
      };

      const statusClass = s => s === 'occupied' ? 'status-occupied' : s === 'ready' ? 'status-ready' : 'status-free';
      const dotClass    = s => s === 'occupied' ? 'dot-occupied'    : s === 'ready' ? 'dot-ready'    : 'dot-free';

      function checkFilter(table) {
        if (currentFilterStatus === 'free'     && table.status !== 'free')  return false;
        if (currentFilterStatus === 'ready'    && table.status !== 'ready') return false;
        if (currentFilterStatus === 'occupied' && (table.status === 'free' || table.status === 'ready')) return false;
        if (searchQuery) {
          const q = searchQuery.toLowerCase();
          if (!String(table.number).includes(q) && !String(table.id).toLowerCase().includes(q)) return false;
        }
        return true;
      }

      function renderCentral(tables, orders) {
        const $grid = $('#fp-tables-grid').empty();
        let visible = 0;
        tables.filter(t => CENTRAL_IDS.includes(t.id)).forEach(table => {
          if (!checkFilter(table)) return;
          visible++;
          const sc = statusClass(table.status);
          const dc = dotClass(table.status);
          const order = table.currentOrderId ? orders.find(o => o.id === table.currentOrderId) : null;
          const sublbl = table.status === 'occupied' && order
            ? `${order.serverName || ''} · ${DineManagerApp.formatFCFA(order.total)}`
            : table.status === 'ready'
              ? '<span class="text-success fw-bold">🔔 Prête</span>'
              : `${table.capacity} couverts`;
          $grid.append(`
            <div class="fp-table-wrap">
              <div class="fp-table-chairs-top"><div class="fp-tch"></div><div class="fp-tch"></div></div>
              <div class="fp-table-body ${sc}" data-table-id="${table.id}">
                <div class="fp-table-dot ${dc}"></div>
                <div class="fp-table-plant"></div>
                <div class="fp-table-num">${table.number}</div>
                <div class="fp-table-cap">${table.capacity} pl.</div>
              </div>
              <div class="fp-table-chairs-bot"><div class="fp-tch"></div><div class="fp-tch"></div></div>
              <div class="fp-table-lbl">Table ${table.number}</div>
              <div class="fp-table-sublbl">${sublbl}</div>
            </div>
          `);
        });
        return visible;
      }

      function updateStatic(tables) {
        tables.forEach(t => {
          const id = STATIC_MAP[t.id];
          if (!id) return;
          $('#' + id).removeClass('status-free status-occupied status-ready').addClass(statusClass(t.status));
        });
      }

      function renderAll() {
        const tables = window.dmStore.getTables();
        const orders = window.dmStore.getOrders();
        let free = 0, occ = 0, ready = 0;
        tables.forEach(t => {
          if (t.status === 'free') free++;
          else if (t.status === 'ready') ready++;
          else occ++;
        });
        $('#countAll').text(tables.length);
        $('#countFree').text(free);
        $('#countOccupied').text(occ);
        $('#countReady').text(ready);
        $('#tableStatsSummary').html(`<i class="bi bi-check2-circle me-1"></i>${free} libres sur ${tables.length}`);
        updateStatic(tables);
        const v = renderCentral(tables, orders);
        $('#emptyState').toggleClass('d-none', !(v === 0 && currentFilterStatus !== 'all'));
      }

      renderAll();
      window.addEventListener('dm:store:updated', renderAll);

      // Filtres
      $('.fp-filter-status').on('click', function() {
        $('.fp-filter-status').removeClass('active btn-dark').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary').addClass('active btn-dark');
        currentFilterStatus = $(this).data('status');
        renderAll();
      });

      $('#searchTableInput').on('input', function() {
        searchQuery = $(this).val().toLowerCase().trim();
        renderAll();
      });

      $('#btnResetFilters').on('click', function() {
        $('.fp-filter-status[data-status=all]').click();
        $('#searchTableInput').val('');
      });

      // Clic tables centrales
      $(document).on('click', '.fp-table-body', function() {
        doTableAction($(this).data('table-id'));
      });
      // Clic tables statiques
      $(document).on('click', '.fp-terr-table, .fp-alcove-tbl', function() {
        doTableAction($(this).data('table-id'));
      });

      function doTableAction(tableId) {
        const tables = window.dmStore.getTables();
        const orders = window.dmStore.getOrders();
        const table  = tables.find(t => t.id === tableId);
        if (!table) return;
        const order = table.currentOrderId ? orders.find(o => o.id === table.currentOrderId) : null;

        if (table.status === 'free') {
          window.location.href = 'prise-commande.php?table=' + table.number;
        } else if (table.status === 'ready' && order) {
          if (confirm(`Marquer Table ${table.number} comme servie ?`)) {
            window.dmStore.updateOrderStatus(order.id, 'servie');
            DineManagerApp.showToast(`Table ${table.number} marquée servie.`, 'success');
          }
        } else if (order) {
          openModal(table, order);
        }
      }

      function openModal(table, order) {
        const items = order.items.map(it => `
          <div class="d-flex justify-content-between py-2 border-bottom">
            <div>
              <div class="fw-bold">${it.qty}x ${it.name}</div>
              ${it.note ? `<div class="small text-danger fst-italic">Note: ${it.note}</div>` : ''}
            </div>
            <div class="fw-bold">${DineManagerApp.formatFCFA(it.price * it.qty)}</div>
          </div>`).join('');

        $('#tableOrderModalLabel').text(`Commande ${order.orderNumber} — Table ${order.tableNumber}`);
        $('#tableOrderModalBody').html(`
          <div class="d-flex justify-content-between mb-3 text-muted small">
            <span><i class="bi bi-person me-1"></i>${order.serverName}</span>
            <span><i class="bi bi-clock me-1"></i>${DineManagerApp.timeAgo(order.createdAt)}</span>
          </div>
          <div class="mb-3">${items}</div>
          <div class="d-flex justify-content-between fs-5 fw-bold pt-2 border-top">
            <span>Total</span>
            <span>${DineManagerApp.formatFCFA(order.total)}</span>
          </div>`);
        $('#tableOrderModalFooter').html(`
          <button type="button" class="dm-btn dm-btn-secondary" data-bs-dismiss="modal">Fermer</button>
          <a href="prise-commande.php?table=${order.tableNumber}" class="dm-btn dm-btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Ajouter des plats
          </a>`);
        new bootstrap.Modal(document.getElementById('tableOrderModal')).show();
      }
    });
  </script>
</body>
</html>
