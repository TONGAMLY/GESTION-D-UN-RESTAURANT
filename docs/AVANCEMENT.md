# Suivi d'avancement — DineManager v2

| Phase | Statut | Branche Git | Tests | Points ouverts |
| :--- | :--- | :--- | :--- | :--- |
| **Phase A** : Prise de connaissance | Terminée | `Menu` | Audit code & branches Git vérifiés (`php -v` 8.2.12) | Questions v2 (scène 3D, espèces, Mobile Money, écran bar/plafond remise, env MySQL/test) à valider avant Phase 1/2/3/4. |
| **Phase 0** : Socle sûr | Terminée | `etape-0-socle` | `tests/phase0_test.php` + lint PHP + test routeur CSRF 403 exécutés et réussis | Suppression physique de `api/`, `includes/`, `assets/` racine reportée après tests Apache (Option B). Changement du mot de passe BDD à faire manuellement par le propriétaire. |
| **Phase 1** : Modèle de données | Terminée | `etape-1-donnees` | `tests/phase1_migration_test.php` (8/8 PASS) : migration v2 + rollback exécutés sur base de test réelle MariaDB, stats strictement identiques avant/après. | Schéma prêt pour Phase 2. Migration sur base réelle à faire avant déploiement. |
| **Phase 2** : Salle en direct | Terminée | `etape-2-salle` | `tests/phase2_salle_test.php` (33/33 PASS) : getRoomState, lazy expiration, updateStatus, idempotence, taille < 200 octets vérifiés sur MariaDB. | Vue lecture-seule gérant OK. Polling 2s client JS OK. Déploiement Apache à tester manuellement. |
| **Phase 3** : Accueil, tablette, attribution, minuterie | Terminée | `etape-3-kiosk` | `tests/phase3_kiosk_test.php` (56/56 PASS) : Appareil SHA-256, attribution atomique (Critère 1), minuterie expire_a (Critère 3), prolongation unique et alerte 3 min (Critère 14), calcul serveur du panier (Critère 5), appel serveur (Critère 15), rate limiter. | Borne d'accueil bilingue FR/EN + timeout 60s OK. Écran tactile de table 10 pouces OK. Gestion des appareils gérant OK. |
| **Phase 4** : Paiement | Terminée | `etape-4-paiement` | `tests/phase4_paiement_test.php` (28/28 PASS) : passerelle simulée, webhook HMAC-SHA256 idempotent, espèces caissier+gérant, transaction 4C, visibilité cuisine payée uniquement, alerte gérant > 5 min. | Intégration vrai prestataire Mobile Money en attente de choix/clés API. |
| **Phase 5** : Cuisine, bar, service, nettoyage | Terminée | `etape-5-cuisine-service` | `tests/phase5_cycle_test.php` (19/19 PASS) : poste cuisine/bar, chronomètre/retard/son, lignes prêtes/servies, relances 5m, inactivité 90m, fin de repas/sondage/récap, nettoyage table. | Anciennes routes (`/prise-commande`, `/Salle`, `/serveur`) conservées actives jusqu'à validation utilisateur explicite. |
| **Phase 6** : Promotions, remises, factures | À faire | — | — | — |
| **Phase 7** : Pilotage | À faire | — | — | — |
| **Phase 8** : Fiabilisation & livraison | À faire | — | — | — |
