# Journal des décisions — DineManager v2

| Date | Phase | Question | Décision validée |
| :--- | :--- | :--- | :--- |
| 2026-11-30 | Phase 0 | Sauvegarde préalable de la base de données | **Oui**, sauvegarde effectuée avant toute modification. |
| 2026-11-30 | Phase 0 | Gestion du drapeau `Secure` sur le cookie de session (local HTTP vs prod HTTPS) | **Option A** : paramètre `session_secure` dans `config.php` / `config.local.php` (`null` = auto-détection HTTPS) + `SameSite=Lax`. |
| 2026-11-30 | Phase 0 | Génération du numéro de commande sans doublon | **Option A** : insertion avec référence temporaire unique puis mise à jour `CMD-` + `LPAD(100 + id, 4, '0')` dans la même transaction. |
| 2026-11-30 | Phase 0 | Périmètre du nettoyage du dépôt Git | **Option B** : retrait de `vendor/` et des `.zip` du suivi Git (`git rm --cached`), conservation de `api/`, `includes/`, `assets/` sur disque jusqu'aux tests Apache. |
| 2026-11-30 | Phase 0 | Portée CSRF & anciennes routes de commande | **Option B** : vérification CSRF sur toutes les requêtes d'écriture back-office **y compris `/login`** ; conservation des anciennes routes (`/prise-commande`, `/serveur`, `/Salle`) jusqu'à la Phase 5. |
