<div class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h2 class="fw-bold m-0"><i class="bi bi-sliders me-2 text-primary"></i>Paramètres &amp; Mode Secours</h2>
      <p class="text-secondary m-0">Configurez toutes les durées, seuils de relance, plafonds de remise et le mode dégradé (Section 8.1 &amp; 9).</p>
    </div>
    <a href="gerant" class="btn btn-outline-secondary rounded-pill px-4"><i class="bi bi-arrow-left me-1"></i>Retour Dashboard</a>
  </div>

  <div class="card border-0 shadow-sm rounded-4 p-4">
    <form id="formParametres" onsubmit="saveParams(event)">
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label fw-semibold">Durée attribution table (min)</label>
          <input type="number" class="form-control" name="duree_attribution_min" min="1" value="<?= htmlspecialchars((string)($params['duree_attribution_min'] ?? 10)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Alerte avant expiration (min)</label>
          <input type="number" class="form-control" name="alerte_expiration_min" min="1" value="<?= htmlspecialchars((string)($params['alerte_expiration_min'] ?? 3)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Prolongation unique (min)</label>
          <input type="number" class="form-control" name="prolongation_min" min="1" value="<?= htmlspecialchars((string)($params['prolongation_min'] ?? 5)) ?>">
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Plafond paiement numérique (min)</label>
          <input type="number" class="form-control" name="plafond_paiement_numerique_min" min="1" value="<?= htmlspecialchars((string)($params['plafond_paiement_numerique_min'] ?? 3)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Plafond encaissement espèces (min)</label>
          <input type="number" class="form-control" name="plafond_especes_min" min="1" value="<?= htmlspecialchars((string)($params['plafond_especes_min'] ?? 5)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Inactivité borne accueil (sec)</label>
          <input type="number" class="form-control" name="inactivite_accueil_s" min="10" value="<?= htmlspecialchars((string)($params['inactivite_accueil_s'] ?? 60)) ?>">
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Relance plat prêt non servi (min)</label>
          <input type="number" class="form-control" name="relance_plat_pret_min" min="1" value="<?= htmlspecialchars((string)($params['relance_plat_pret_min'] ?? 5)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Alerte inactivité après service (min)</label>
          <input type="number" class="form-control" name="inactivite_apres_service_min" min="5" value="<?= htmlspecialchars((string)($params['inactivite_apres_service_min'] ?? 90)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Rappel table bleue à nettoyer (min)</label>
          <input type="number" class="form-control" name="rappel_table_a_nettoyer_min" min="1" value="<?= htmlspecialchars((string)($params['rappel_table_a_nettoyer_min'] ?? 15)) ?>">
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">Plafond remise exceptionnelle (%)</label>
          <input type="number" class="form-control" name="remise_max_exceptionnelle_pct" min="0" max="100" step="1" placeholder="Non configuré (désactivée)" value="<?= htmlspecialchars((string)($params['remise_max_exceptionnelle_pct'] ?? '')) ?>">
          <small class="text-muted">Laissez vide ou à 0 pour désactiver les remises exceptionnelles.</small>
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold">Taux de taxe / TVA (%)</label>
          <input type="number" step="0.01" class="form-control" name="taux_taxe" min="0" max="100" value="<?= htmlspecialchars((string)($params['taux_taxe'] ?? 0)) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label fw-semibold text-danger">Mode dégradé / secours paiement</label>
          <select class="form-select border-danger" name="mode_secours">
            <option value="0" <?= ((string)($params['mode_secours'] ?? '0')) === '0' ? 'selected' : '' ?>>0 — Normal (Numérique + Espèces)</option>
            <option value="1" <?= ((string)($params['mode_secours'] ?? '0')) === '1' ? 'selected' : '' ?>>1 — Mode secours (Espèces uniquement)</option>
          </select>
        </div>
      </div>

      <div class="mt-4 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold">
          <i class="bi bi-save me-2"></i>Enregistrer les paramètres
        </button>
      </div>
    </form>
  </div>
</div>

<script>
  async function saveParams(e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(e.target).entries());
    const r = await fetch('api/parametres', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    });
    const j = await r.json();
    alert(j.message || j.error || 'Opération terminée.');
  }
</script>
