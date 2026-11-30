# Suivi d'avancement — DineManager v2

| Phase | Statut | Branche Git | Tests | Points ouverts |
| :--- | :--- | :--- | :--- | :--- |
| **Phase A** : Prise de connaissance | Terminée | `Menu` | Audit code & branches Git vérifiés (`php -v` 8.2.12) | Questions v2 (scène 3D, espèces, Mobile Money, écran bar/plafond remise, env MySQL/test) à valider avant Phase 1/2/3/4. |
| **Phase 0** : Socle sûr | Terminée | `etape-0-socle` | `tests/phase0_test.php` + lint PHP + test routeur CSRF 403 exécutés et réussis | Suppression physique de `api/`, `includes/`, `assets/` racine reportée après tests Apache (Option B). Changement du mot de passe BDD à faire manuellement par le propriétaire. |
| **Phase 1** : Modèle de données | En cours | `etape-1-donnees` | Lint PHP OK (3/3), SQL valides. Migration + rollback + seed écrits. Test sur base réelle en attente (MySQL à démarrer). | Stats adaptées (`facture.statut='payee'`), `Order.php` expose `statut_paiement`. Test migration/rollback à exécuter. |
| **Phase 2** : Salle en direct | À faire | — | — | — |
| **Phase 3** : Accueil, tablette, attribution, minuterie | À faire | — | — | — |
| **Phase 4** : Paiement | À faire | — | — | — |
| **Phase 5** : Cuisine, bar, service, nettoyage | À faire | — | — | — |
| **Phase 6** : Promotions, remises, factures | À faire | — | — | — |
| **Phase 7** : Pilotage | À faire | — | — | — |
| **Phase 8** : Fiabilisation & livraison | À faire | — | — | — |
