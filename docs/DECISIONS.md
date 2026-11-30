# Journal des décisions — DineManager v2

| Date | Phase | Question | Décision validée |
| :--- | :--- | :--- | :--- |
| 2026-11-30 | Phase 0 | Sauvegarde préalable de la base de données | **Oui**, sauvegarde effectuée avant toute modification. |
| 2026-11-30 | Phase 0 | Gestion du drapeau `Secure` sur le cookie de session (local HTTP vs prod HTTPS) | **Option A** : paramètre `session_secure` dans `config.php` / `config.local.php` (`null` = auto-détection HTTPS) + `SameSite=Lax`. |
| 2026-11-30 | Phase 0 | Génération du numéro de commande sans doublon | **Option A** : insertion avec référence temporaire unique puis mise à jour `CMD-` + `LPAD(100 + id, 4, '0')` dans la même transaction. |
| 2026-11-30 | Phase 0 | Périmètre du nettoyage du dépôt Git | **Option B** : retrait de `vendor/` et des `.zip` du suivi Git (`git rm --cached`), conservation de `api/`, `includes/`, `assets/` sur disque jusqu'aux tests Apache. |
| 2026-11-30 | Phase 0 | Portée CSRF & anciennes routes de commande | **Option B** : vérification CSRF sur toutes les requêtes d'écriture back-office **y compris `/login`** ; conservation des anciennes routes (`/prise-commande`, `/serveur`, `/Salle`) jusqu'à la Phase 5. |
| 2026-11-30 | Phase 1 | Fichier de migration | **Option B** : écraser l'ancien `database/migration_v2.sql` (il ne contenait que `telephone`/`zone`). |
| 2026-11-30 | Phase 1 | Codes de statut | **Option A** : codes validés tels que proposés, `annulee` conservé dans `commande.statut`. |
| 2026-11-30 | Phase 1 | Politique de reprise des données existantes | **TOUT** : migration complète de toutes les données v1 vers le schéma v2. |
| 2026-11-30 | Phase 1 | Base de test | Utiliser `dinemanager.sql` comme base du schéma de test. |
