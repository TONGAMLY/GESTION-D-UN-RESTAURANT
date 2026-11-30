<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="fw-bold m-0"><i class="bi bi-tags me-2 text-success"></i>Promotions & Codes Promo (Phase 6)</h2>
      <p class="text-secondary m-0">Créez des remises automatiques (plats/catégories) ou des codes promotionnels pour les clients</p>
    </div>
    <button class="btn btn-success rounded-pill px-4 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCreatePromotion">
      <i class="bi bi-plus-lg me-1"></i> Nouvelle promotion
    </button>
  </div>

  <!-- TABLE DES PROMOTIONS -->
  <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Nom / Intitulé</th>
            <th>Type</th>
            <th>Code</th>
            <th>Réduction</th>
            <th>Cible</th>
            <th>Validité</th>
            <th>Utilisations</th>
            <th>Statut</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($promotions)): ?>
            <tr>
              <td colspan="9" class="text-center py-5 text-secondary">
                <i class="bi bi-tag fs-1 d-block mb-2"></i>
                Aucune promotion configurée pour le moment. Cliquez sur « Nouvelle promotion » pour en créer une.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($promotions as $p): ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($p['nom'] ?? '') ?></strong>
                  <small class="d-block text-secondary">ID #<?= (int)$p['id'] ?></small>
                </td>
                <td>
                  <?php if ($p['type'] === 'AUTO_PLAT'): ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary px-2 py-1">
                      <i class="bi bi-magic me-1"></i> Automatique (Plat)
                    </span>
                  <?php else: ?>
                    <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                      <i class="bi bi-ticket-perforated me-1"></i> Code Promo
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($p['code'])): ?>
                    <code class="fs-6 fw-bold text-success bg-dark px-2 py-1 rounded"><?= htmlspecialchars($p['code']) ?></code>
                  <?php else: ?>
                    <span class="text-secondary">&mdash;</span>
                  <?php endif; ?>
                </td>
                <td>
                  <strong>
                    <?= $p['mode_reduction'] === 'pourcent' ? (float)$p['valeur'] . ' %' : number_format((float)$p['valeur'], 0, ',', ' ') . ' FCFA' ?>
                  </strong>
                </td>
                <td>
                  <?php if (!empty($p['plat_nom'])): ?>
                    <span class="badge bg-dark"><i class="bi bi-egg-fried me-1"></i><?= htmlspecialchars($p['plat_nom']) ?></span>
                  <?php elseif (!empty($p['categorie_nom'])): ?>
                    <span class="badge bg-secondary"><i class="bi bi-grid me-1"></i>Catégorie : <?= htmlspecialchars($p['categorie_nom']) ?></span>
                  <?php else: ?>
                    <span class="badge bg-info-subtle text-info"><i class="bi bi-cart me-1"></i>Toute la commande</span>
                  <?php endif; ?>
                </td>
                <td>
                  <small class="text-secondary">
                    <?php if (!empty($p['date_debut']) || !empty($p['date_fin'])): ?>
                      <?= !empty($p['date_debut']) ? date('d/m/Y', strtotime($p['date_debut'])) : 'Début' ?> &rarr; <?= !empty($p['date_fin']) ? date('d/m/Y', strtotime($p['date_fin'])) : 'Toujours' ?>
                    <?php else: ?>
                      Permanente
                    <?php endif; ?>
                  </small>
                </td>
                <td>
                  <strong><?= (int)$p['utilisations_actuelles'] ?></strong>
                  <?php if ($p['plafond_utilisations'] !== null && (int)$p['plafond_utilisations'] > 0): ?>
                    <small class="text-secondary"> / <?= (int)$p['plafond_utilisations'] ?></small>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int)$p['actif']): ?>
                    <span class="badge bg-success px-2 py-1">Active</span>
                  <?php else: ?>
                    <span class="badge bg-danger px-2 py-1">Désactivée</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <button class="btn btn-sm btn-outline-danger rounded-pill" onclick="supprimerPromotion(<?= (int)$p['id'] ?>)">
                    <i class="bi bi-trash"></i>
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL CRÉATION DE PROMOTION -->
<div class="modal fade" id="modalCreatePromotion" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold"><i class="bi bi-tag-fill text-success me-2"></i>Nouvelle Promotion</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4">
        <form id="formCreatePromo" onsubmit="submitPromotion(event)">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label fw-semibold">Type de promotion *</label>
              <select name="type" class="form-select rounded-3" id="selectPromoType" onchange="togglePromoType(this.value)" required>
                <option value="AUTO_PLAT">Automatique (AUTO_PLAT)</option>
                <option value="CODE_PROMO">Code promotionnel client (CODE_PROMO)</option>
              </select>
            </div>
            <div class="col-md-6" id="groupPromoCode" style="display:none;">
              <label class="form-label fw-semibold">Code promo client (ex: BIENVENUE10) *</label>
              <input type="text" name="code" id="inputPromoCodeField" class="form-control rounded-3" style="text-transform:uppercase;" placeholder="CODE10">
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold">Intitulé / Nom de la promotion *</label>
              <input type="text" name="nom" class="form-control rounded-3" placeholder="Ex: Happy Hour Poulet -20%" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Mode de réduction *</label>
              <select name="mode_reduction" class="form-select rounded-3">
                <option value="pourcent">Pourcentage (%)</option>
                <option value="montant">Montant fixe (FCFA)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Valeur de la réduction *</label>
              <input type="number" step="0.01" name="valeur" class="form-control rounded-3" placeholder="Ex: 10 ou 1000" required>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Cible Plat spécifique (optionnel)</label>
              <select name="plat_id" class="form-select rounded-3">
                <option value="">-- Aucun (Non restreint au plat) --</option>
                <?php foreach ($plats as $pl): ?>
                  <option value="<?= (int)$pl['id'] ?>"><?= htmlspecialchars($pl['nom']) ?> (<?= number_format((float)$pl['prix'], 0, ',', ' ') ?> F)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Cible Catégorie (optionnel)</label>
              <select name="categorie_id" class="form-select rounded-3">
                <option value="">-- Aucune (Non restreint à la catégorie) --</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Plafond d'utilisations (optionnel)</label>
              <input type="number" name="plafond_utilisations" class="form-control rounded-3" placeholder="Illimité si vide">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Statut</label>
              <select name="actif" class="form-select rounded-3">
                <option value="1">Active</option>
                <option value="0">Désactivée</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Jours de validité (ex: 1,2,3,4,5)</label>
              <input type="text" name="jours_semaine" class="form-control rounded-3" placeholder="1=Lun ... 7=Dim (tous si vide)">
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Heure début</label>
              <input type="time" name="heure_debut" class="form-control rounded-3">
            </div>
            <div class="col-md-3">
              <label class="form-label fw-semibold">Heure fin</label>
              <input type="time" name="heure_fin" class="form-control rounded-3">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Date début (optionnel)</label>
              <input type="datetime-local" name="date_debut" class="form-control rounded-3">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold">Date fin (optionnel)</label>
              <input type="datetime-local" name="date_fin" class="form-control rounded-3">
            </div>
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="cumulable" value="1" id="checkCumulable">
                <label class="form-check-label fw-semibold" for="checkCumulable">Cumulable avec d'autres promotions</label>
              </div>
            </div>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="btn btn-success rounded-pill px-4 fw-semibold">Enregistrer la promotion</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function togglePromoType(type) {
  const codeGroup = document.getElementById('groupPromoCode');
  const codeInput = document.getElementById('inputPromoCodeField');
  if (type === 'CODE_PROMO') {
    codeGroup.style.display = 'block';
    codeInput.required = true;
  } else {
    codeGroup.style.display = 'none';
    codeInput.required = false;
  }
}

async function submitPromotion(e) {
  e.preventDefault();
  const form = document.getElementById('formCreatePromo');
  const formData = new FormData(form);
  const data = Object.fromEntries(formData.entries());

  try {
    const res = await fetch('api/promotions', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });
    const json = await res.json();
    if (json.success) {
      alert("Promotion créée avec succès !");
      location.reload();
    } else {
      alert(json.error || "Erreur lors de la création de la promotion.");
    }
  } catch (err) {
    alert("Erreur réseau.");
  }
}

async function supprimerPromotion(id) {
  if (!confirm("Voulez-vous vraiment supprimer cette promotion ?")) return;
  try {
    const res = await fetch('api/promotions/supprimer', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: id })
    });
    const json = await res.json();
    if (json.success) {
      location.reload();
    } else {
      alert(json.error || "Erreur lors de la suppression.");
    }
  } catch (err) {
    alert("Erreur réseau.");
  }
}
</script>
