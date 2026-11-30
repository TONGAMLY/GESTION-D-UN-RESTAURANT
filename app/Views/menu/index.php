<?php
// Authentification et rôle gérant vérifiés par le routeur MVC
$authUser = $authUser ?? \App\Core\Session::getUser();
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
        <a href="gerant" class="dm-btn dm-btn-secondary dm-btn-sm" title="Retour au Tableau de Bord">
          <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
        <a href="gerant" class="dm-brand-wrapper">
          <img src="assets/img/dinemanager-logo.jpg" alt="DineManager" class="dm-brand-logo-img">
          <div>
            <h1 class="dm-brand-title">DineManager</h1>
            <p class="dm-brand-subtitle">Carte &amp; Plats</p>
          </div>
        </a>
      </div>

      <!-- Liens Navigation Desktop Gérant -->
      <nav class="d-none d-lg-flex align-items-center gap-1">
        <a href="gerant" class="dm-nav-link">
          <i class="bi bi-speedometer2"></i>Tableau de bord
        </a>
        <!-- Lien ancienne salle désactivé (HTTP 410) — Phase 8
        <a href="Salle" class="dm-nav-link">
          <i class="bi bi-grid-3x3-gap"></i>Salle
        </a>
        -->
        <a href="gestion-plats" class="dm-nav-link active">
          <i class="bi bi-egg-fried text-dm-primary"></i>Menu &amp; Plats
        </a>
        <a href="gestion-users" class="dm-nav-link">
          <i class="bi bi-people"></i>Équipe
        </a>
        <a href="gestion-tables" class="dm-nav-link">
          <i class="bi bi-border-style"></i>Tables
        </a>
        <a href="statistiques" class="dm-nav-link">
          <i class="bi bi-graph-up-arrow"></i>Rapports
        </a>
        <a href="historique" class="dm-nav-link">
          <i class="bi bi-clock-history"></i>Historique
        </a>
      </nav>

      <!-- Profil & Action -->
      <div class="d-flex align-items-center gap-2">
        <button class="dm-btn dm-btn-primary dm-btn-sm" id="btnOpenAddDishModal">
          <i class="bi bi-plus-circle-fill me-1"></i>Nouveau Plat
        </button>

        <a href="profil" class="d-none d-sm-flex align-items-center gap-2 px-2 py-1 rounded bg-white border text-decoration-none text-dark shadow-sm" title="Modifier mon profil">
          <span class="fs-5"><?= htmlspecialchars($authUser['avatar'] ?? '👨‍💼') ?></span>
          <div class="text-start" style="line-height: 1.2;">
            <div style="font-size: 0.82rem; font-weight: 700;"><?= htmlspecialchars($authUser['nom_complet']) ?></div>
            <div class="text-muted" style="font-size: 0.70rem; text-transform: uppercase;">Directeur Général</div>
          </div>
        </a>

        <a href="logout" class="dm-btn dm-btn-secondary dm-btn-sm" title="Déconnexion">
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
              <div class="col-12 col-sm-4">
                <label class="dm-label" for="dishPriceInput">Prix de vente (FCFA)</label>
                <input type="number" class="dm-input" id="dishPriceInput" required step="1" min="1" placeholder="Ex : 6500">
              </div>
              <div class="col-6 col-sm-4">
                <label class="dm-label" for="dishPosteInput">Poste de préparation</label>
                <select class="form-select dm-input" id="dishPosteInput">
                  <option value="cuisine">Cuisine</option>
                  <option value="bar">Bar (Boissons)</option>
                </select>
              </div>
              <div class="col-6 col-sm-4">
                <label class="dm-label" for="dishPrepTimeInput">Temps prép. (min)</label>
                <input type="number" class="dm-input" id="dishPrepTimeInput" min="1" max="180" value="15">
              </div>
            </div>

            <div class="mb-3">
              <label class="dm-label" for="dishOriginInput">Origine / Label</label>
              <input type="text" class="dm-input" id="dishOriginInput" placeholder="Ex : Cameroun, Chef, Grillade, Bio">
            </div>

            <div class="mb-3">
              <label class="dm-label" for="dishDescInput">Description & Ingrédients clés</label>
              <textarea class="dm-input" id="dishDescInput" rows="2" style="height: auto;" placeholder="Détaillez les ingrédients, garnitures et accompagnements..."></textarea>
            </div>

            <div class="mb-3">
              <label class="dm-label d-block">Photo du plat (une seule image)</label>
              <div class="p-3 border rounded-3" style="background: var(--dm-bg-surface-warm);">
                <div class="d-flex align-items-center gap-3">
                  <img id="dishPhotoPreview" src="assets/img/dinemanager-logo.jpg" alt="Aperçu plat"
                       class="rounded-3 border shadow-sm" style="width: 80px; height: 80px; object-fit: cover;">
                  <div class="flex-grow-1">
                    <div class="d-flex gap-2">
                      <button type="button" class="dm-btn dm-btn-primary dm-btn-sm flex-grow-1" id="btnBrowseDishImage">
                        <i class="bi bi-folder2-open me-1"></i><span id="btnBrowseDishImageLabel">Choisir une photo</span>
                      </button>
                      <button type="button" class="btn btn-sm btn-outline-danger d-none" id="btnRemoveDishImage" title="Retirer la photo">
                        <i class="bi bi-x-lg"></i>
                      </button>
                    </div>
                    <div class="small text-muted mt-1" style="font-size: 0.75rem;">
                      JPG, PNG ou WEBP. Choisir une nouvelle photo remplace l'actuelle.
                    </div>
                  </div>
                </div>
                <input type="file" id="dishFileInput" accept="image/*" class="d-none">
              </div>
              <input type="hidden" id="dishSelectedImg" value="">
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
            <button type="submit" id="btnSaveDish" class="dm-btn dm-btn-primary dm-btn-sm">
              <i class="bi bi-save me-1"></i>Enregistrer le Plat
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php include dirname(__DIR__) . '/partials/bottom-nav.php'; ?>



  <!-- Scripts -->
  <script src="assets/vendor/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap.bundle.min.js"></script>
  <script src="assets/js/store.js"></script>
  <script src="assets/js/app.js"></script>

  <script>
    $(document).ready(function() {
      let searchQuery = '';
      let activeCat = 'cat-all';
      let currentDishes = [];   // plats actuellement affichés (venant de MySQL)

      function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
      }

      function ajaxErrorMessage(xhr, fallback) {
        if (xhr.responseJSON && xhr.responseJSON.error) return xhr.responseJSON.error;
        if (xhr.status === 401 || xhr.status === 403) return 'Session expirée ou accès refusé : reconnectez-vous.';
        console.error('Réponse serveur :', xhr.status, xhr.responseText);
        return fallback + ' (HTTP ' + xhr.status + ')';
      }

      // Photo unique du plat : une seule source (fichier de l'appareil)
      const PLACEHOLDER_IMG = 'assets/img/dinemanager-logo.jpg';

      function setDishImage(value) {
        // value = '' (aucune), chemin existant ou data-URL
        $('#dishSelectedImg').val(value || '');
        $('#dishPhotoPreview').attr('src', value || PLACEHOLDER_IMG);
        $('#btnBrowseDishImageLabel').text(value ? 'Remplacer la photo' : 'Choisir une photo');
        $('#btnRemoveDishImage').toggleClass('d-none', !value);
      }

      function initPhotoPicker() {
        $('#btnBrowseDishImage').on('click', function() {
          $('#dishFileInput').click();
        });

        $('#btnRemoveDishImage').on('click', function() {
          $('#dishFileInput').val('');
          setDishImage('');
        });

        $('#dishFileInput').on('change', function(e) {
          const file = e.target.files && e.target.files[0];
          if (!file) return;
          const reader = new FileReader();
          reader.onload = function(evt) {
            const img = new Image();
            img.onload = function() {
              const max = 800;
              const ratio = Math.min(1, max / Math.max(img.width, img.height));
              const canvas = document.createElement('canvas');
              canvas.width = Math.round(img.width * ratio);
              canvas.height = Math.round(img.height * ratio);
              canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
              setDishImage(canvas.toDataURL('image/jpeg', 0.85));   // remplace toute image précédente
              DineManagerApp.showToast('Photo chargée.', 'success');
            };
            img.onerror = function() {
              DineManagerApp.showToast('Image illisible, choisissez un autre fichier.', 'danger');
            };
            img.src = evt.target.result;
          };
          reader.readAsDataURL(file);
        });
      }

      let ajaxSearchTimeout = null;

      function renderDishesAdmin() {
        const $grid = $('#dishesAdminGrid');
        $grid.html('<div class="col-12 text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Chargement direct depuis la base de données...</div>');

        const url = 'api/dishes.php?q=' + encodeURIComponent(searchQuery) + '&category=' + encodeURIComponent(activeCat);
        $.getJSON(url, function(resp) {
          $grid.empty();
          const payload = (resp && resp.data && resp.data.dishes) ? resp.data : resp;
          const dishes = (resp && resp.success && Array.isArray(payload.dishes)) ? payload.dishes : [];
          currentDishes = dishes;
          // Synchronise le store partagé (utilisé par les autres pages) quand aucun filtre n'est actif
          if (window.dmStore && activeCat === 'cat-all' && !searchQuery) {
            window.dmStore.dishes = dishes;
            if (Array.isArray(payload.categories)) window.dmStore.categories = payload.categories;
          }
          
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
                    <img src="${esc(d.image)}" alt="${esc(d.name)}" class="dm-dish-img">
                    <span class="dm-dish-badge-origin">${esc(d.origin || 'Carte')} &middot; ${d.poste === 'bar' ? 'Bar' : 'Cuisine'} (${Number(d.prepTimeMin || 15)}m)</span>
                    ${!d.available ? '<span class="badge bg-danger position-absolute top-0 end-0 m-2">Rupture</span>' : ''}
                  </div>
                  <div class="dm-dish-info">
                    <div>
                      <h3 class="dm-dish-name">${esc(d.name)}</h3>
                      <p class="dm-dish-desc">${esc(d.desc)}</p>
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
        }).fail(function(xhr) {
          console.error('Chargement des plats :', xhr.status, xhr.responseText);
          $grid.html(`
            <div class="col-12 dm-empty-state">
              <i class="bi bi-exclamation-triangle-fill text-danger dm-empty-state-icon"></i>
              <div class="dm-empty-state-title">Erreur de chargement</div>
              <p class="dm-empty-state-desc">Impossible de charger les plats depuis la base de données MySQL.</p>
            </div>
          `);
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
          dataType: 'json',
          headers: { 'Accept': 'application/json' },
          data: JSON.stringify({ dish_id: dishId, id: dbId }),
          success: function(resp) {
            DineManagerApp.showToast(resp.message || 'Disponibilité mise à jour dans MySQL !', 'info');
            renderDishesAdmin();
          },
          error: function(xhr) {
            const msg = ajaxErrorMessage(xhr, 'Erreur lors de la mise à jour de la disponibilité.');
            DineManagerApp.showToast(msg, 'danger');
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
            dataType: 'json',
            headers: { 'Accept': 'application/json' },
            data: JSON.stringify({ dish_id: dishId, id: dbId }),
            success: function(resp) {
              DineManagerApp.showToast(resp.message || 'Plat supprimé de la base de données.', 'success');
              renderDishesAdmin();
            },
            error: function(xhr) {
              const msg = ajaxErrorMessage(xhr, 'Erreur lors de la suppression.');
              DineManagerApp.showToast(msg, 'danger');
            }
          });
        }
      });

      // Modal Nouveau Plat
      $('#btnOpenAddDishModal').on('click', function() {
        $('#dishModalTitle').text('Ajouter un Plat à la Carte');
        $('#editDishId').val('').removeData('dbid').removeAttr('data-dbid');
        $('#dishNameInput').val('');
        $('#dishCategoryInput').val('cat-cameroon');
        $('#dishPriceInput').val('');
        $('#dishPosteInput').val('cuisine');
        $('#dishPrepTimeInput').val('15');
        $('#dishOriginInput').val('Cameroun');
        $('#dishDescInput').val('');
        $('#dishAvailableCheck').prop('checked', true);
        $('#dishFileInput').val('');
        setDishImage('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('dishEditModal')).show();
      });

      // Modal Édition
      $(document).on('click', '.btn-edit-dish', function() {
        const dishId = $(this).data('dish-id');
        const dbId = $(this).data('dish-dbid');
        const dish = currentDishes.find(d => d.id === dishId || Number(d.dbId) === Number(dbId)) || null;
        
        $('#dishModalTitle').text(`Modifier : ${dish ? dish.name : 'Plat'}`);
        $('#editDishId').val(dish ? dish.id : dishId);
        $('#editDishId').data('dbid', dbId || 0);
        $('#dishNameInput').val(dish ? dish.name : '');
        $('#dishCategoryInput').val(dish ? dish.category : 'cat-cameroon');
        $('#dishPriceInput').val(dish ? dish.price : '');
        $('#dishPosteInput').val(dish && dish.poste === 'bar' ? 'bar' : 'cuisine');
        $('#dishPrepTimeInput').val(dish ? (dish.prepTimeMin || 15) : 15);
        $('#dishOriginInput').val(dish ? (dish.origin || '') : 'Cameroun');
        $('#dishDescInput').val(dish ? dish.desc : '');
        $('#dishAvailableCheck').prop('checked', dish ? dish.available : true);
        $('#dishFileInput').val('');
        setDishImage(dish && dish.image && dish.image !== PLACEHOLDER_IMG ? dish.image : '');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('dishEditModal')).show();
      });

      // Sauvegarde formulaire plat direct en BDD MySQL
      $('#dishForm').on('submit', function(e) {
        e.preventDefault();
        const editId = $('#editDishId').val();
        const dbId = editId ? (Number($('#editDishId').data('dbid')) || 0) : 0;   // 0 = nouveau plat

        const dishData = {
          id: editId,
          dbId: dbId,
          name: $('#dishNameInput').val().trim(),
          category: $('#dishCategoryInput').val(),
          price: Number($('#dishPriceInput').val()),
          poste: $('#dishPosteInput').val(),
          prepTimeMin: Number($('#dishPrepTimeInput').val() || 15),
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
          dataType: 'json',
          headers: { 'Accept': 'application/json' },
          data: JSON.stringify(dishData),
          success: function(resp) {
            $btn.html(orig).prop('disabled', false);
            if (!resp || !resp.success) {
              DineManagerApp.showToast((resp && resp.error) || 'Réponse inattendue du serveur.', 'danger');
              return;
            }
            bootstrap.Modal.getOrCreateInstance(document.getElementById('dishEditModal')).hide();
            DineManagerApp.showToast(resp.message || `Plat « ${dishData.name} » enregistré en base MySQL !`, 'success');
            // Repartir d'une liste complète pour que le nouveau plat soit visible
            searchQuery = '';
            activeCat = 'cat-all';
            $('#dishAdminSearchInput').val('');
            $('#dishAdminCategorySelect').val('cat-all');
            renderDishesAdmin();
          },
          error: function(xhr) {
            $btn.html(orig).prop('disabled', false);
            const msg = ajaxErrorMessage(xhr, 'Erreur lors de l\'enregistrement du plat.');
            DineManagerApp.showToast(msg, 'danger');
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

