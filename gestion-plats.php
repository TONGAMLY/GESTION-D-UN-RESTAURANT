<?php
require_once __DIR__ . '/includes/auth.php';
$authUser = require_role('gerant');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestion du Menu & Plats — DineManager</title>
  <meta name="description" content="Administration de la carte du restaurant DineManager : plats camerounais, grillades et spécialités du chef.">

  <!-- Polices Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS Vendor & Design System -->
  <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/dinemanager.css">
</head>
<body>

  <!-- Navigation Haute -->
  <header class="dm-navbar">
    <div class="container-fluid d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <a href="gerant.php" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Tableau de Bord">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <a href="gerant.php" class="dm-brand-wrapper">
          <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
          <div>
            <h1 class="dm-brand-title">DineManager</h1>
            <p class="dm-brand-subtitle">Carte &amp; Plats</p>
          </div>
        </a>
      </div>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant.php" class="dm-nav-link">
          <i class="bi bi-speedometer2"></i>Tableau de bord
        </a>
        <a href="Salle.php" class="dm-nav-link">
          <i class="bi bi-grid-3x3-gap"></i>Salle
        </a>
        <a href="gestion-plats.php" class="dm-nav-link active">
          <i class="bi bi-egg-fried text-dm-primary"></i>Menu &amp; Plats
        </a>
        <a href="gestion-users.php" class="dm-nav-link">
          <i class="bi bi-people"></i>Équipe
        </a>
        <a href="gestion-tables.php" class="dm-nav-link">
          <i class="bi bi-border-style"></i>Tables
        </a>
        <a href="statistiques.php" class="dm-nav-link">
          <i class="bi bi-graph-up-arrow"></i>Rapports
        </a>
        <a href="historique.php" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil & Action -->
      <div class="d-flex align-items-center gap-2">
        <button class="dm-btn dm-btn-primary dm-btn-sm" id="btnOpenAddDishModal">
          <i class="bi bi-plus-circle-fill me-1"></i>Nouveau Plat
        </button>

        <a href="profil.php" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border text-decoration-none text-dark shadow-sm" title="Modifier mon profil">
          <span class="fs-5"><?= htmlspecialchars($authUser['avatar'] ?? '👨‍💼') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Directeur Général</div>
          </div>
        </a>

        <a href="login.php" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion" onclick="window.dmStore.logout();">
          <i class="bi bi-box-arrow-right"></i>
        </a>
      </div>
    </div>
  </header>

  <!-- Contenu Principal -->
  <main class="container-fluid py-3 px-3 px-md-4">
    
    <!-- En-tête : Titre, recherche et catégories -->
    <div class="row align-items-center g-3 mb-4">
      <div class="col-12 col-md-5">
        <h2 class="h4 mb-0 fw-bold">Catalogue des Plats & Boissons</h2>
        <p class="text-muted small mb-0 mt-1">
          Gérez les recettes camerounaises et occidentales
        </p>
      </div>

      <!-- Recherche instantanée -->
      <div class="col-12 col-sm-6 col-md-4">
        <div class="dm-input-group">
          <input type="text" id="dishAdminSearchInput" class="dm-input dm-input-sm" placeholder="Rechercher par nom, ingrédient...">
          <span class="dm-input-icon text-muted pe-2"><i class="bi bi-search"></i></span>
        </div>
      </div>

      <!-- Filtre Catégorie -->
      <div class="col-12 col-sm-6 col-md-3">
        <select id="dishAdminCategorySelect" class="form-select form-select-sm dm-input">
          <option value="cat-all">Toutes les catégories</option>
          <option value="cat-cameroon">Plats Camerounais</option>
          <option value="cat-grill">Grillades & Viandes</option>
          <option value="cat-occident">Spécialités Chef</option>
          <option value="cat-starters">Entrées & Salades</option>
          <option value="cat-desserts">Desserts</option>
          <option value="cat-drinks">Boissons & Cocktails</option>
        </select>
      </div>
    </div>

    <!-- Grille des Cartes de Plats pour Gestion -->
    <div class="row g-3" id="dishesAdminGrid">
      <!-- Injecté dynamiquement -->
    </div>

  </main>

  <!-- Modal Création / Édition Plat -->
  <div class="modal fade" id="dishEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content dm-modal-content">
        <div class="modal-header dm-modal-header">
          <h5 class="modal-title fw-bold" id="dishModalTitle">Ajouter un Plat à la Carte</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <form id="dishForm">
          <div class="modal-body dm-modal-body">
            <input type="hidden" id="editDishId">

            <div class="row g-3 mb-3">
              <div class="col-12 col-md-7">
                <label class="dm-label" for="dishNameInput">Intitulé du Plat</label>
                <input type="text" class="dm-input" id="dishNameInput" required placeholder="Ex : Poulet Braisé aux Épices Douala">
              </div>
              <div class="col-12 col-md-5">
                <label class="dm-label" for="dishCategoryInput">Catégorie</label>
                <select class="form-select dm-input" id="dishCategoryInput" required>
                  <option value="cat-cameroon">Plats Camerounais</option>
                  <option value="cat-grill">Grillades & Viandes</option>
                  <option value="cat-occident">Spécialités Chef</option>
                  <option value="cat-starters">Entrées & Salades</option>
                  <option value="cat-desserts">Desserts</option>
                  <option value="cat-drinks">Boissons & Cocktails</option>
                </select>
              </div>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-12 col-sm-6">
                <label class="dm-label" for="dishPriceInput">Prix de vente (FCFA)</label>
                <input type="number" class="dm-input" id="dishPriceInput" required step="500" min="500" placeholder="Ex : 6500">
              </div>
              <div class="col-12 col-sm-6">
                <label class="dm-label" for="dishOriginInput">Origine / Label</label>
                <input type="text" class="dm-input" id="dishOriginInput" placeholder="Ex : Cameroun, Chef, Grillade, Bio">
              </div>
            </div>

            <div class="mb-3">
              <label class="dm-label" for="dishDescInput">Description & Ingrédients clés</label>
              <textarea class="dm-input" id="dishDescInput" rows="2" style="height: auto;" placeholder="Détaillez les ingrédients, garnitures et accompagnements..."></textarea>
            </div>

            <div class="mb-3">
              <label class="dm-label d-block">Photo de présentation du plat</label>
              
              <!-- Aperçu et Bouton sélection appareil connecté -->
              <div class="p-3 border rounded-3 mb-2" style="background: var(--dm-bg-surface-warm);">
                <div class="d-flex align-items-center gap-3 mb-3">
                  <img id="dishPhotoPreview" src="assets/img/dishes/dish_07.jpg" alt="Aperçu plat" 
                       class="rounded-3 border shadow-sm" style="width: 80px; height: 80px; object-fit: cover;">
                  <div class="flex-grow-1">
                    <button type="button" class="dm-btn dm-btn-primary dm-btn-sm w-100" id="btnBrowseDishImage">
                      <i class="bi bi-folder2-open me-1"></i>Choisir depuis cet appareil
                    </button>
                    <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                      JPG, PNG ou WEBP depuis votre galerie ou dossier de photos.
                    </div>
                  </div>
                </div>
                <input type="file" id="dishFileInput" accept="image/*" class="d-none">

                <div class="text-muted small fw-semibold mb-1" style="font-size: 0.75rem;">
                  Ou choisir une photo gastronomique du catalogue :
                </div>
                <div class="d-flex gap-2 overflow-auto py-2 border rounded p-2 bg-white" id="dishPhotoPicker">
                  <!-- Vignettes dynamiques -->
                </div>
              </div>
              <input type="hidden" id="dishSelectedImg" value="assets/img/dishes/dish_07.jpg">
            </div>

            <div class="form-check form-switch mt-3">
              <input class="form-check-input" type="checkbox" id="dishAvailableCheck" checked>
              <label class="form-check-label small fw-bold" for="dishAvailableCheck">
                Plat disponible en cuisine (visible par les serveurs)
              </label>
            </div>
          </div>
          <div class="modal-footer dm-modal-footer">
            <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="dm-btn dm-btn-primary dm-btn-sm">
              <i class="bi bi-save me-1"></i>Enregistrer le Plat
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Navigation Inférieure Mobile (Sticky Bottom Bar) -->
  <nav class="dm-bottom-nav">
    <div class="dm-bottom-nav-inner">
      <a href="gerant.php" class="dm-bottom-nav-item">
        <i class="bi bi-speedometer2"></i>
        <span>Dashboard</span>
      </a>
      <a href="Salle.php" class="dm-bottom-nav-item">
        <i class="bi bi-grid-3x3-gap"></i>
        <span>Salle</span>
      </a>
      <a href="gestion-plats.php" class="dm-bottom-nav-item active">
        <i class="bi bi-egg-fried"></i>
        <span>Menu</span>
      </a>
      <a href="statistiques.php" class="dm-bottom-nav-item">
        <i class="bi bi-graph-up"></i>
        <span>Stats</span>
      </a>
      <a href="gestion-users.php" class="dm-bottom-nav-item">
        <i class="bi bi-people"></i>
        <span>Équipe</span>
      </a>
    </div>
  </nav>

  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let searchQuery = '';
      let activeCat = 'cat-all';

      // Construction du sélecteur d'images de plats
      function initPhotoPicker() {
        const $picker = $('#dishPhotoPicker');
        $picker.empty();
        for (let i = 1; i <= 24; i++) {
          const numStr = String(i).padStart(2, '0');
          const path = `assets/img/dishes/dish_${numStr}.jpg`;
          $picker.append(`
            <img src="${path}" class="rounded border dish-thumb-option" 
                 data-path="${path}" 
                 style="width: 55px; height: 55px; object-fit: cover; cursor: pointer; opacity: 0.7; flex-shrink: 0;">
          `);
        }

        $(document).on('click', '.dish-thumb-option', function() {
          $('.dish-thumb-option').css({ opacity: '0.7', borderColor: '#CCC', borderWidth: '1px' });
          $(this).css({ opacity: '1', borderColor: 'var(--dm-primary)', borderWidth: '2px' });
          const selectedPath = $(this).data('path');
          $('#dishSelectedImg').val(selectedPath);
          $('#dishPhotoPreview').attr('src', selectedPath);
        });

        // Sélection photo depuis l'appareil connecté
        $('#btnBrowseDishImage').on('click', function() {
          $('#dishFileInput').click();
        });

        $('#dishFileInput').on('change', function(e) {
          const file = e.target.files && e.target.files[0];
          if (file) {
            const reader = new FileReader();
            reader.onload = function(evt) {
              const dataUrl = evt.target.result;
              $('#dishPhotoPreview').attr('src', dataUrl);
              $('#dishSelectedImg').val(dataUrl);
              $('.dish-thumb-option').css({ opacity: '0.7', borderColor: '#CCC', borderWidth: '1px' });
              DineManagerApp.showToast('Photo chargée depuis votre appareil !', 'success');
            };
            reader.readAsDataURL(file);
          }
        });
      }

      let ajaxSearchTimeout = null;

      function renderDishesAdmin() {
        const $grid = $('#dishesAdminGrid');
        $grid.html('<div class="col-12 text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Chargement direct depuis la base de données...</div>');

        const url = 'api/dishes.php?q=' + encodeURIComponent(searchQuery) + '&category=' + encodeURIComponent(activeCat);
        $.getJSON(url, function(resp) {
          $grid.empty();
          const dishes = (resp.success && resp.data && resp.data.dishes) ? resp.data.dishes : window.dmStore.getDishes(activeCat, searchQuery);
          
          if (dishes.length === 0) {
            $grid.html(`
              <div class="col-12 dm-empty-state">
                <i class="bi bi-egg dm-empty-state-icon"></i>
                <div class="dm-empty-state-title">Aucun plat trouvé</div>
                <p class="dm-empty-state-desc">Essayez un autre mot-clé ou modifiez la catégorie sélectionnée.</p>
              </div>
            `);
            return;
          }

          dishes.forEach(d => {
            const card = `
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="dm-dish-card h-100 ${!d.available ? 'opacity-75' : ''}">
                  <div class="dm-dish-img-wrap">
                    <img src="${d.image}" alt="${d.name}" class="dm-dish-img">
                    <span class="dm-dish-badge-origin">${d.origin || 'Carte'}</span>
                    ${!d.available ? '<span class="badge bg-danger position-absolute top-0 end-0 m-2">Rupture</span>' : ''}
                  </div>
                  <div class="dm-dish-info">
                    <div>
                      <h3 class="dm-dish-name">${d.name}</h3>
                      <p class="dm-dish-desc">${d.desc}</p>
                    </div>
                    <div class="pt-2 border-top mt-2">
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="dm-dish-price">${DineManagerApp.formatFCFA(d.price)}</span>
                        <div class="form-check form-switch mb-0">
                          <input class="form-check-input btn-toggle-dish-avail" type="checkbox" data-dish-id="${d.id}" data-dish-dbid="${d.dbId || 0}" ${d.available ? 'checked' : ''} title="Basculer disponibilité">
                        </div>
                      </div>
                      <div class="d-flex gap-2">
                        <button type="button" class="dm-btn dm-btn-secondary dm-btn-sm flex-grow-1 btn-edit-dish" data-dish-id="${d.id}" data-dish-dbid="${d.dbId || 0}">
                          <i class="bi bi-pencil me-1"></i>Modifier
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-dish" data-dish-id="${d.id}" data-dish-dbid="${d.dbId || 0}" title="Supprimer">
                          <i class="bi bi-trash"></i>
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            `;
            $grid.append(card);
          });
        }).fail(function() {
          // Fallback en mémoire
          const dishes = window.dmStore.getDishes(activeCat, searchQuery);
          $grid.empty();
          dishes.forEach(d => {
            $grid.append(`
              <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                <div class="dm-dish-card h-100 ${!d.available ? 'opacity-75' : ''}">
                  <div class="dm-dish-img-wrap"><img src="${d.image}" alt="${d.name}" class="dm-dish-img"></div>
                  <div class="dm-dish-info">
                    <h3 class="dm-dish-name">${d.name}</h3>
                    <div class="dm-dish-price">${DineManagerApp.formatFCFA(d.price)}</div>
                  </div>
                </div>
              </div>
            `);
          });
        });
      }

      // Recherche en direct AJAX avec debouncing
      $('#dishAdminSearchInput').on('input', function() {
        searchQuery = $(this).val();
        clearTimeout(ajaxSearchTimeout);
        ajaxSearchTimeout = setTimeout(renderDishesAdmin, 250);
      });

      // Filtrage par Catégorie en direct AJAX
      $('#dishAdminCategorySelect').on('change', function() {
        activeCat = $(this).val();
        renderDishesAdmin();
      });

      // Toggle Disponibilité / Rupture direct en base MySQL
      $(document).on('change', '.btn-toggle-dish-avail', function() {
        const dishId = $(this).data('dish-id');
        const dbId = $(this).data('dish-dbid');
        const isAvail = $(this).is(':checked');

        $.ajax({
          url: 'api/dishes.php?action=toggle_availability',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify({ dish_id: dishId, id: dbId }),
          success: function(resp) {
            DineManagerApp.showToast(resp.message || 'Disponibilité mise à jour dans MySQL !', 'info');
            renderDishesAdmin();
          },
          error: function() {
            // Fallback store
            const dish = window.dmStore.getDish(dishId);
            if (dish) {
              dish.available = isAvail;
              window.dmStore.saveDish(dish);
            }
            renderDishesAdmin();
          }
        });
      });

      // Supprimer un plat direct en base MySQL
      $(document).on('click', '.btn-delete-dish', function() {
        const dishId = $(this).data('dish-id');
        const dbId = $(this).data('dish-dbid');
        
        if (confirm(`Confirmez-vous la suppression de ce plat de la carte MySQL ?`)) {
          $.ajax({
            url: 'api/dishes.php?action=delete',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ dish_id: dishId, id: dbId }),
            success: function(resp) {
              DineManagerApp.showToast(resp.message || 'Plat supprimé de la base de données.', 'success');
              window.dmStore.deleteDish(dishId);
              renderDishesAdmin();
            },
            error: function(xhr) {
              let msg = 'Erreur lors de la suppression.';
              if (xhr.responseJSON && xhr.responseJSON.error) msg = xhr.responseJSON.error;
              DineManagerApp.showToast(msg, 'error');
            }
          });
        }
      });

      // Modal Nouveau Plat
      $('#btnOpenAddDishModal').on('click', function() {
        $('#dishModalTitle').text('Ajouter un Plat à la Carte');
        $('#editDishId').val('');
        $('#dishNameInput').val('');
        $('#dishCategoryInput').val('cat-cameroon');
        $('#dishPriceInput').val('');
        $('#dishOriginInput').val('Cameroun');
        $('#dishDescInput').val('');
        $('#dishAvailableCheck').prop('checked', true);
        $('#dishFileInput').val('');
        const defaultImg = 'assets/img/dishes/dish_07.jpg';
        $('#dishSelectedImg').val(defaultImg);
        $('#dishPhotoPreview').attr('src', defaultImg);
        $(`#dishPhotoPicker img[data-path="${defaultImg}"]`).click();
        new bootstrap.Modal(document.getElementById('dishEditModal')).show();
      });

      // Modal Édition
      $(document).on('click', '.btn-edit-dish', function() {
        const dishId = $(this).data('dish-id');
        const dbId = $(this).data('dish-dbid');
        const dish = window.dmStore.getDish(dishId);
        
        $('#dishModalTitle').text(`Modifier : ${dish ? dish.name : 'Plat'}`);
        $('#editDishId').val(dish ? dish.id : dishId);
        if (dbId) $('#editDishId').data('dbid', dbId);
        $('#dishNameInput').val(dish ? dish.name : '');
        $('#dishCategoryInput').val(dish ? dish.category : 'cat-cameroon');
        $('#dishPriceInput').val(dish ? dish.price : '');
        $('#dishOriginInput').val(dish ? (dish.origin || '') : 'Cameroun');
        $('#dishDescInput').val(dish ? dish.desc : '');
        $('#dishAvailableCheck').prop('checked', dish ? dish.available : true);
        $('#dishFileInput').val('');
        const img = dish ? dish.image : 'assets/img/dishes/dish_01.jpg';
        $('#dishSelectedImg').val(img);
        $('#dishPhotoPreview').attr('src', img);
        $(`#dishPhotoPicker img[data-path="${img}"]`).click();
        new bootstrap.Modal(document.getElementById('dishEditModal')).show();
      });

      // Sauvegarde formulaire plat direct en BDD MySQL
      $('#dishForm').on('submit', function(e) {
        e.preventDefault();
        const editId = $('#editDishId').val();
        const dbId = $('#editDishId').data('dbid') || 0;

        const dishData = {
          id: editId,
          dbId: dbId,
          name: $('#dishNameInput').val().trim(),
          category: $('#dishCategoryInput').val(),
          price: Number($('#dishPriceInput').val()),
          origin: $('#dishOriginInput').val().trim(),
          desc: $('#dishDescInput').val().trim(),
          image: $('#dishSelectedImg').val(),
          available: $('#dishAvailableCheck').is(':checked')
        };

        const $btn = $('#btnSaveDish');
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>Enregistrement BDD...').prop('disabled', true);

        $.ajax({
          url: 'api/dishes.php?action=save',
          method: 'POST',
          contentType: 'application/json',
          data: JSON.stringify(dishData),
          success: function(resp) {
            $btn.html(orig).prop('disabled', false);
            bootstrap.Modal.getInstance(document.getElementById('dishEditModal')).hide();
            DineManagerApp.showToast(resp.message || `Plat « ${dishData.name} » enregistré en base MySQL !`, 'success');
            window.dmStore.saveDish(dishData);
            renderDishesAdmin();
          },
          error: function(xhr) {
            $btn.html(orig).prop('disabled', false);
            // Sauvegarde locale de secours
            window.dmStore.saveDish(dishData);
            bootstrap.Modal.getInstance(document.getElementById('dishEditModal')).hide();
            DineManagerApp.showToast(`Plat « ${dishData.name} » enregistré !`, 'success');
            renderDishesAdmin();
          }
        });
      });

      // Initialisations
      initPhotoPicker();
      renderDishesAdmin();
    });
  </script>
</body>
</html>
