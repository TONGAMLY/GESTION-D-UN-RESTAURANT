<?php
/**
 * Barre de navigation mobile (téléphone / tablette < 992 px) pour les pages de gestion.
 * Gérant : accès à toutes les sections. Caissier : Caisse + Historique + Profil.
 * L'onglet actif est détecté automatiquement d'après le nom de la page.
 */
$dmRole = $_SESSION['dm_user']['role'] ?? ($authUser['role'] ?? '');
$dmPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

if ($dmRole === 'gerant') {
    $dmNavItems = [
        ['gerant.php',          'bi-speedometer2',  'Dashboard'],
        ['Salle.php',           'bi-grid-3x3-gap',  'Salle'],
        ['gestion-plats.php',   'bi-egg-fried',     'Menu'],
        ['gestion-users.php',   'bi-people',        'Équipe'],
        ['gestion-tables.php',  'bi-border-style',  'Tables'],
        ['statistiques.php',    'bi-graph-up-arrow','Rapports'],
        ['historique.php',      'bi-clock-history', 'Historique'],
        ['profil.php',          'bi-person-circle', 'Profil'],
    ];
} elseif ($dmRole === 'caissier') {
    $dmNavItems = [
        ['caisse.php',          'bi-cash-coin',     'Caisse'],
        ['historique.php',      'bi-clock-history', 'Historique'],
        ['profil.php',          'bi-person-circle', 'Profil'],
    ];
} else {
    $dmNavItems = [];
}
if ($dmNavItems): ?>
  <nav class="dm-bottom-nav" aria-label="Navigation principale">
    <div class="dm-bottom-nav-inner">
<?php foreach ($dmNavItems as [$href, $icon, $label]): ?>
      <a href="<?= preg_replace('/\.php$/', '', $href) ?>" class="dm-bottom-nav-item<?= $dmPage === $href ? ' active' : '' ?>">
        <i class="bi <?= $icon ?>"></i>
        <span><?= $label ?></span>
      </a>
<?php endforeach; ?>
    </div>
  </nav>
<?php endif; ?>
