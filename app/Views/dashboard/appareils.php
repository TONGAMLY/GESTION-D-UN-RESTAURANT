<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="fw-bold m-0"><i class="bi bi-tablet-landscape me-2 text-success"></i>Gestion des Bornes & Tablettes</h2>
      <p class="text-secondary m-0">Enregistrez et révoquez les appareils Kiosk en salle (jetons SHA-256)</p>
    </div>
    <button class="btn btn-success rounded-pill px-4 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCreateAppareil">
      <i class="bi bi-plus-lg me-1"></i> Nouvel appareil
    </button>
  </div>

  <!-- TABLE DES APPAREILS -->
  <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr>
            <th>Nom de l'appareil</th>
            <th>Type</th>
            <th>Table associée</th>
            <th>Statut</th>
            <th>Dernière activité</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($appareils)): ?>
            <tr>
              <td colspan="6" class="text-center py-5 text-secondary">
                <i class="bi bi-tablet fs-1 d-block mb-2"></i>
                Aucun appareil configuré pour le moment. Cliquez sur « Nouvel appareil » pour en enregistrer un.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($appareils as $a): ?>
              <tr>
                <td>
                  <strong><?= htmlspecialchars($a['nom'] ?? 'Appareil sans nom') ?></strong>
                  <small class="d-block text-secondary">ID #<?= (int)$a['id'] ?></small>
                </td>
                <td>
                  <?php if ($a['type'] === 'accueil'): ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary px-2 py-1">
                      <i class="bi bi-door-open me-1"></i> Borne Accueil
                    </span>
                  <?php else: ?>
                    <span class="badge bg-info-subtle text-info border border-info px-2 py-1">
                      <i class="bi bi-tablet me-1"></i> Tablette Table
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($a['table_numero'])): ?>
                    <span class="badge bg-dark px-2 py-1">Table n°<?= htmlspecialchars((string)$a['table_numero']) ?></span>
                  <?php else: ?>
                    <span class="text-secondary">&mdash;</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int)$a['actif']): ?>
                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> Actif</span>
                  <?php else: ?>
                    <span class="badge bg-danger"><i class="bi bi-slash-circle me-1"></i> Révoqué</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($a['derniere_activite'])): ?>
                    <?= htmlspecialchars($a['derniere_activite']) ?>
                    <?php if (isset($a['secondes_inactivite']) && (int)$a['secondes_inactivite'] <= 120): ?>
                      <span class="badge bg-success-subtle text-success ms-1">En ligne</span>
                    <?php elseif ((int)$a['actif'] === 1): ?>
                      <span class="badge bg-danger ms-1"><i class="bi bi-exclamation-triangle me-1"></i>Silencieux (&gt;2 min)</span>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="text-secondary">Jamais connecté</span>
                  <?php endif; ?>
                </td>
                <td class="text-end">
                  <?php if ((int)$a['actif']): ?>
                    <button class="btn btn-sm btn-outline-warning rounded-pill me-1" onclick="regenerateToken(<?= (int)$a['id'] ?>, '<?= htmlspecialchars(addslashes($a['nom'])) ?>')">
                      <i class="bi bi-key me-1"></i> Régénérer jeton
                    </button>
                    <button class="btn btn-sm btn-outline-danger rounded-pill" onclick="revokeAppareil(<?= (int)$a['id'] ?>)">
                      <i class="bi bi-slash-circle me-1"></i> Révoquer
                    </button>
                  <?php else: ?>
                    <button class="btn btn-sm btn-outline-success rounded-pill" onclick="reactivateAppareil(<?= (int)$a['id'] ?>)">
                      <i class="bi bi-arrow-clockwise me-1"></i> Réactiver
                    </button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL CRÉATION APPAREIL -->
<div class="modal fade" id="modalCreateAppareil" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold">Enregistrer un appareil Kiosk</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form onsubmit="handleCreateAppareil(event)">
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold">Type d'appareil</label>
            <select class="form-select" id="selectType" onchange="toggleTableSelect(this.value)" required>
              <option value="accueil">Borne d'accueil (Entrée du restaurant)</option>
              <option value="table">Tablette de table (Fixée sur une table)</option>
            </select>
          </div>

          <div class="mb-3" id="groupTableSelect" style="display: none;">
            <label class="form-label fw-semibold">Table associée</label>
            <select class="form-select" id="selectTable">
              <option value="">Sélectionnez une table...</option>
              <?php foreach ($tables ?? [] as $t): ?>
                <option value="<?= (int)($t['dbId'] ?? $t['id']) ?>">
                  Table n°<?= htmlspecialchars((string)$t['number']) ?> (<?= htmlspecialchars($t['zone']) ?> &middot; <?= (int)$t['capacity'] ?> places)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Nom convivial</label>
            <input type="text" class="form-control" id="inputNom" placeholder="Ex: Borne Entrée Principale, Tablette Table 4">
          </div>
        </div>
        <div class="modal-footer border-0 pt-0">
          <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-success rounded-pill px-4 fw-semibold">Enregistrer & Générer Jeton</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- MODAL AFFICHAGE JETON GÉNÉRÉ -->
<div class="modal fade" id="modalTokenDisplay" data-bs-backdrop="static" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0">
      <div class="modal-header border-0 bg-success text-white rounded-top-4">
        <h5 class="modal-title fw-bold"><i class="bi bi-shield-check me-2"></i>Jeton d'appairage généré</h5>
      </div>
      <div class="modal-body p-4 text-center">
        <p class="text-secondary mb-3">
          Copiez ce jeton et collez-le sur la tablette ou borne lors de sa première ouverture sur <code>/kiosk/config</code>.<br>
          <strong class="text-danger">Attention : ce jeton ne sera plus jamais affiché par la suite.</strong>
        </p>
        <div class="input-group mb-3">
          <input type="text" id="generatedTokenInput" class="form-control font-monospace text-center fs-6" readonly>
          <button class="btn btn-outline-secondary" type="button" onclick="copyToken()">
            <i class="bi bi-clipboard me-1"></i> Copier
          </button>
        </div>
        <small id="copySuccessMsg" class="text-success fw-bold" style="display: none;">
          <i class="bi bi-check-lg me-1"></i> Jeton copié dans le presse-papier !
        </small>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-success w-100 rounded-pill py-2 fw-semibold" onclick="window.location.reload()">
          J'ai noté ce jeton & Terminer
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  function toggleTableSelect(type) {
    document.getElementById('groupTableSelect').style.display = (type === 'table') ? 'block' : 'none';
  }

  async function handleCreateAppareil(e) {
    e.preventDefault();
    const type = document.getElementById('selectType').value;
    const tableId = document.getElementById('selectTable').value;
    const nom = document.getElementById('inputNom').value.trim();

    if (type === 'table' && !tableId) {
      alert("Veuillez sélectionner une table pour cette tablette.");
      return;
    }

    try {
      const res = await fetch('api/appareils', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'create', type: type, table_resto_id: tableId, nom: nom })
      });
      const json = await res.json();

      if (json.success) {
        const d = json.data || json;
        bootstrap.Modal.getInstance(document.getElementById('modalCreateAppareil')).hide();
        document.getElementById('generatedTokenInput').value = d.jeton || '';
        new bootstrap.Modal(document.getElementById('modalTokenDisplay')).show();
      } else {
        alert(json.error || "Erreur de création.");
      }
    } catch (err) {
      alert("Erreur de communication.");
    }
  }

  async function revokeAppareil(id) {
    if (!confirm("Voulez-vous vraiment révoquer cet appareil ? Il ne pourra plus communiquer avec le serveur.")) return;

    const res = await fetch('api/appareils', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'revoke', id: id })
    });
    const json = await res.json();
    if (json.success) {
      window.location.reload();
    } else {
      alert(json.error || "Erreur");
    }
  }

  async function reactivateAppareil(id) {
    const res = await fetch('api/appareils', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'reactivate', id: id })
    });
    const json = await res.json();
    if (json.success) {
      window.location.reload();
    } else {
      alert(json.error || "Erreur");
    }
  }

  async function regenerateToken(id, nom) {
    if (!confirm("Régénérer le jeton de « " + nom + " » révoquera immédiatement son jeton actuel. Continuer ?")) return;

    const res = await fetch('api/appareils', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'regenerate', id: id })
    });
    const json = await res.json();
    if (json.success) {
      const d = json.data || json;
      document.getElementById('generatedTokenInput').value = d.jeton || '';
      new bootstrap.Modal(document.getElementById('modalTokenDisplay')).show();
    } else {
      alert(json.error || "Erreur");
    }
  }

  function copyToken() {
    const input = document.getElementById('generatedTokenInput');
    input.select();
    navigator.clipboard.writeText(input.value);
    document.getElementById('copySuccessMsg').style.display = 'block';
  }
</script>
