<?php
/**
 * DineManager — Menu de navigation partagé (un seul endroit pour toutes les pages).
 *
 * Usage dans une page (après require_role) :
 *   $navActive = 'dashboard';            // clé de la page courante
 *   $navSubtitle = 'Supervision';        // optionnel
 *   $navExtra = '<span>...</span>';      // optionnel : HTML ajouté avant le profil
 *   require __DIR__ . '/includes/navbar.php';
 */

if (!function_exists('dm_nav_items')) {

    function dm_nav_items(string $role): array
    {
        switch ($role) {
            case 'gerant':
                return [
                    ['key' => 'dashboard', 'label' => 'Tableau de bord', 'icon' => 'bi-speedometer2', 'href' => 'gerant.php'],
                    ['group' => 'Opérations', 'icon' => 'bi-diagram-3', 'children' => [
                        ['key' => 'salle',   'label' => 'Plan de salle', 'icon' => 'bi-grid-3x3-gap', 'href' => 'serveur.php'],
                        ['key' => 'cuisine', 'label' => 'Cuisine (KDS)', 'icon' => 'bi-fire',         'href' => 'cuisine.php'],
                        ['key' => 'caisse',  'label' => 'Caisse',        'icon' => 'bi-cash-coin',    'href' => 'caisse.php'],
                    ]],
                    ['group' => 'Gestion', 'icon' => 'bi-sliders', 'children' => [
                        ['key' => 'plats',  'label' => 'Menu & Plats', 'icon' => 'bi-egg-fried',    'href' => 'gestion-plats.php'],
                        ['key' => 'tables', 'label' => 'Tables',       'icon' => 'bi-border-style', 'href' => 'gestion-tables.php'],
                        ['key' => 'users',  'label' => 'Équipe & Rôles', 'icon' => 'bi-people',     'href' => 'gestion-users.php'],
                    ]],
                    ['key' => 'stats',      'label' => 'Rapports',   'icon' => 'bi-graph-up-arrow',  'href' => 'statistiques.php'],
                    ['key' => 'historique', 'label' => 'Historique', 'icon' => 'bi-clock-history',   'href' => 'historique.php'],
                ];
            case 'serveur':
                return [
                    ['key' => 'salle',     'label' => 'Plan de salle',  'icon' => 'bi-grid-3x3-gap',  'href' => 'serveur.php'],
                    ['key' => 'commandes', 'label' => 'Mes commandes',  'icon' => 'bi-card-checklist', 'href' => 'commandes.php', 'badge' => 'dmNavBadgeReady'],
                    ['key' => 'prise',     'label' => 'Prise rapide',   'icon' => 'bi-plus-circle',   'href' => 'prise-commande.php'],
                ];
            case 'cuisinier':
                return [
                    ['key' => 'cuisine', 'label' => 'Écran cuisine', 'icon' => 'bi-fire', 'href' => 'cuisine.php'],
                ];
            case 'caissier':
                return [
                    ['key' => 'caisse',     'label' => 'Caisse centrale',      'icon' => 'bi-cash-stack',    'href' => 'caisse.php'],
                    ['key' => 'historique', 'label' => 'Historique & factures', 'icon' => 'bi-clock-history', 'href' => 'historique.php'],
                ];
        }
        return [];
    }

    function dm_nav_home(string $role): string
    {
        return ['gerant' => 'gerant.php', 'serveur' => 'serveur.php', 'cuisinier' => 'cuisine.php', 'caissier' => 'caisse.php'][$role] ?? 'index.php';
    }

    function dm_e($v): string
    {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }

    function dm_render_nav_link(array $it, string $active, bool $mobile = false): string
    {
        $isActive = ($it['key'] === $active);
        $cls = $mobile ? 'dm-m-link' : 'dm-nav-link';
        $badge = !empty($it['badge'])
            ? '<span class="dm-nav-badge bg-dm-olive-soft text-dm-olive ms-1" id="' . dm_e($it['badge'] . ($mobile ? 'M' : '')) . '" style="display:none;">0</span>'
            : '';
        return '<a href="' . dm_e($it['href']) . '" class="' . $cls . ($isActive ? ' active' : '') . '"'
            . ($isActive ? ' aria-current="page"' : '') . '>'
            . '<i class="bi ' . dm_e($it['icon']) . ($isActive && !$mobile ? ' text-dm-primary' : '') . '"></i>'
            . dm_e($it['label']) . $badge . '</a>';
    }

    function dm_render_navbar(array $user, string $active = '', string $subtitle = '', string $extraHtml = '')
    {
        $role    = (string)($user['role'] ?? '');
        $items   = dm_nav_items($role);
        $home    = dm_nav_home($role);
        $roleLbl = ['gerant' => 'Gérant', 'serveur' => 'Serveur', 'cuisinier' => 'Cuisinier', 'caissier' => 'Caissier'][$role] ?? ucfirst($role);
        $defAvatar = ['gerant' => '👨‍💼', 'serveur' => '🤵', 'cuisinier' => '👨‍🍳', 'caissier' => '👩‍💼'][$role] ?? '👤';
        $avatar  = $user['avatar'] ?? $defAvatar;
        $name    = $user['nom_complet'] ?? ($user['name'] ?? 'Utilisateur');
        $showBell = in_array($role, ['gerant', 'caissier'], true);

        // Marque le groupe actif (dropdown) pour le mettre en évidence
        $desktop = '';
        $mobile  = '';
        foreach ($items as $it) {
            if (isset($it['group'])) {
                $groupActive = false;
                foreach ($it['children'] as $c) { if ($c['key'] === $active) { $groupActive = true; break; } }
                $desktop .= '<div class="dropdown">'
                    . '<button class="dm-nav-link dm-nav-dd' . ($groupActive ? ' active' : '') . '" type="button" data-bs-toggle="dropdown" aria-expanded="false">'
                    . '<i class="bi ' . dm_e($it['icon']) . ($groupActive ? ' text-dm-primary' : '') . '"></i>' . dm_e($it['group'])
                    . ' <i class="bi bi-chevron-down dm-chev"></i></button>'
                    . '<ul class="dropdown-menu dm-dropdown shadow">';
                $mobile .= '<div class="dm-m-group">' . dm_e($it['group']) . '</div>';
                foreach ($it['children'] as $c) {
                    $on = ($c['key'] === $active);
                    $desktop .= '<li><a class="dropdown-item dm-dd-item' . ($on ? ' active' : '') . '" href="' . dm_e($c['href']) . '">'
                        . '<i class="bi ' . dm_e($c['icon']) . ' me-2"></i>' . dm_e($c['label']) . '</a></li>';
                    $mobile .= dm_render_nav_link($c, $active, true);
                }
                $desktop .= '</ul></div>';
            } else {
                $desktop .= dm_render_nav_link($it, $active);
                $mobile  .= dm_render_nav_link($it, $active, true);
            }
        }
        ?>
  <style>
    .dm-nav-dd { background: none; border: 0; cursor: pointer; }
    .dm-nav-dd .dm-chev { font-size: .65rem; opacity: .6; margin-left: 2px; }
    .dm-dropdown { border: 1px solid var(--dm-border-color); border-radius: 12px; padding: 6px; min-width: 220px; }
    .dm-dd-item { border-radius: 8px; font-weight: 600; font-size: .88rem; padding: 8px 12px; }
    .dm-dd-item:hover, .dm-dd-item.active { background: var(--dm-primary-soft); color: var(--dm-primary); }
    .dm-m-group { font-size: .68rem; letter-spacing: .1em; text-transform: uppercase; color: var(--dm-text-muted); margin: 16px 8px 4px; font-weight: 700; }
    .dm-m-link { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 12px; color: var(--dm-text-main); text-decoration: none; font-weight: 600; }
    .dm-m-link i { font-size: 1.15rem; color: var(--dm-text-muted); }
    .dm-m-link:hover, .dm-m-link.active { background: var(--dm-primary-soft); color: var(--dm-primary); }
    .dm-m-link.active i { color: var(--dm-primary); }
    .dm-user-chip { display: flex; align-items: center; gap: 8px; padding: 4px 10px; border-radius: 12px; background: var(--dm-bg-muted); border: 1px solid var(--dm-border-color); cursor: pointer; }
    .dm-user-chip:hover { border-color: var(--dm-primary); }
  </style>

  <header class="dm-navbar no-print">
    <div class="container-fluid d-flex align-items-center justify-content-between gap-2">

      <div class="d-flex align-items-center gap-2">
        <button class="dm-btn dm-btn-secondary dm-btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#dmMobileMenu" aria-controls="dmMobileMenu" aria-label="Ouvrir le menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <a href="<?= dm_e($home) ?>" class="dm-brand-wrapper">
          <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
          <div>
            <h1 class="dm-brand-title">DineManager</h1>
            <?php if ($subtitle !== ''): ?><p class="dm-brand-subtitle"><?= dm_e($subtitle) ?></p><?php endif; ?>
          </div>
        </a>
      </div>

      <nav class="d-none d-lg-flex align-items-center gap-1" aria-label="Navigation principale">
        <?= $desktop ?>
      </nav>

      <div class="d-flex align-items-center gap-2">
        <?= $extraHtml ?>
        <?php if ($showBell): ?>
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm position-relative" id="btnNavbarBell" title="Notifications">
            <i class="bi bi-bell"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="navNotifCount" style="display:none; font-size: .65rem;">0</span>
          </button>
        <?php endif; ?>
        <?php if ($role === 'gerant' && $active === 'dashboard'): ?>
          <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm position-relative" id="btnOpenManagerInbox" title="Boîte de réception (rapports journaliers)">
            <i class="bi bi-envelope text-primary"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-primary" id="navInboxCount" style="display:none; font-size: .65rem;">0</span>
          </button>
        <?php endif; ?>

        <div class="dropdown">
          <div class="dm-user-chip" data-bs-toggle="dropdown" aria-expanded="false" role="button" tabindex="0">
            <span class="fs-5"><?= dm_e($avatar) ?></span>
            <div class="text-start d-none d-sm-block" style="line-height:1.2;">
              <div style="font-size:.82rem; font-weight:700;"><?= dm_e($name) ?></div>
              <div class="text-muted" style="font-size:.70rem; text-transform:uppercase;"><?= dm_e($roleLbl) ?></div>
            </div>
            <i class="bi bi-chevron-down text-muted" style="font-size:.7rem;"></i>
          </div>
          <ul class="dropdown-menu dropdown-menu-end dm-dropdown shadow">
            <li class="px-3 py-2 d-sm-none">
              <div class="fw-bold small"><?= dm_e($name) ?></div>
              <div class="text-muted" style="font-size:.7rem; text-transform:uppercase;"><?= dm_e($roleLbl) ?></div>
            </li>
            <li><a class="dropdown-item dm-dd-item" href="profil.php"><i class="bi bi-person-circle me-2"></i>Mon profil</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item dm-dd-item text-danger" href="login.php?logout=1" onclick="if(window.dmStore){window.dmStore.logout();}"><i class="bi bi-box-arrow-right me-2"></i>Se déconnecter</a></li>
          </ul>
        </div>
      </div>
    </div>
  </header>

  <!-- Menu mobile (tiroir) -->
  <div class="offcanvas offcanvas-start no-print" tabindex="-1" id="dmMobileMenu" aria-labelledby="dmMobileMenuLabel" style="max-width: 300px;">
    <div class="offcanvas-header border-bottom">
      <div class="d-flex align-items-center gap-2" id="dmMobileMenuLabel">
        <span class="fs-3"><?= dm_e($avatar) ?></span>
        <div style="line-height:1.2;">
          <div class="fw-bold small"><?= dm_e($name) ?></div>
          <div class="text-muted" style="font-size:.7rem; text-transform:uppercase;"><?= dm_e($roleLbl) ?></div>
        </div>
      </div>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
    </div>
    <div class="offcanvas-body p-2">
      <?= $mobile ?>
      <div class="dm-m-group">Compte</div>
      <a href="profil.php" class="dm-m-link"><i class="bi bi-person-circle"></i>Mon profil</a>
      <a href="login.php?logout=1" class="dm-m-link text-danger" onclick="if(window.dmStore){window.dmStore.logout();}"><i class="bi bi-box-arrow-right text-danger"></i>Se déconnecter</a>
    </div>
  </div>
        <?php
    }
}

dm_render_navbar($authUser, $navActive ?? '', $navSubtitle ?? '', $navExtra ?? '');