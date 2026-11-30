<?php
/**
 * Barre de navigation mobile (téléphone / tablette < 992 px) pour les pages de gestion.
 * Gérant : accès à toutes les sections. Serveur/Cuisinier/Barman : espace métier + Profil.
 */
$dmRole = $_SESSION['dm_user']['role'] ?? ($authUser['role'] ?? '');
$dmPage = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');

if ($dmRole === 'gerant') {
    $dmNavItems = [
        ['gerant',          'bi-speedometer2',  'Dashboard'],
        ['caisse',          'bi-cash-coin',     'Caisse'],
        ['gestion-plats',   'bi-egg-fried',     'Menu'],
        ['gestion-users',   'bi-people',        'Équipe'],
        ['gestion-tables',  'bi-border-style',  'Tables'],
        ['statistiques',    'bi-graph-up-arrow','Rapports'],
        ['historique',      'bi-clock-history', 'Historique'],
        ['profil',          'bi-person-circle', 'Profil'],
    ];
} elseif ($dmRole === 'serveur') {
    $dmNavItems = [
        ['service',         'bi-bell-fill',     'Service'],
        ['profil',          'bi-person-circle', 'Profil'],
    ];
} elseif ($dmRole === 'cuisinier') {
    $dmNavItems = [
        ['cuisine',         'bi-fire',          'Cuisine'],
        ['profil',          'bi-person-circle', 'Profil'],
    ];
} elseif ($dmRole === 'barman') {
    $dmNavItems = [
        ['bar',             'bi-cup-straw',     'Bar'],
        ['profil',          'bi-person-circle', 'Profil'],
    ];
} else {
    $dmNavItems = [];
}
if ($dmNavItems): ?>
  <nav class="dm-bottom-nav" aria-label="Navigation principale">
    <div class="dm-bottom-nav-inner">
<?php foreach ($dmNavItems as [$href, $icon, $label]): ?>
      <a href="<?= $href ?>" class="dm-bottom-nav-item<?= str_ends_with($dmPage, $href) ? ' active' : '' ?>">
        <i class="bi <?= $icon ?>"></i>
        <span><?= $label ?></span>
      </a>
<?php endforeach; ?>
    </div>
  </nav>
<?php endif; ?>
