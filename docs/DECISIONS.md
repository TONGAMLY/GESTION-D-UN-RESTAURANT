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
| 2026-11-30 | Phase 2 | Rendu du plan de salle | **Option B** : plan 2D CSS/HTML existant (`.dm-real-floorplan`, `.dm-arch-table`) enrichi des 5 couleurs v2 — pas de Three.js 3D. |
| 2026-11-30 | Phase 2 | Position des tables dans le plan | **Option A** : zones réelles existantes + colonnes `pos_x/y` comme grille relative. |
| 2026-11-30 | Phase 2 | Vue gérant salle | Lecture seule (pas de modification de statut depuis la vue gérant en Phase 2). Polling 2s avec pause visibilitychange. |
| 2026-11-30 | Phase 2 | Alias `ready` → `occupied` | La migration v2 remplace `'ready'` par `'occupied'` dans le ENUM. Le modèle normalise l'alias en lecture pour tolérance des bases non migrées. |
| 2026-11-30 | Phase 3 | Langues interfaces Kiosk | **Option B** : bilingue Français / Anglais instantané avec toggle drapeau dès l'écran d'accueil et sur l'écran de table. |
| 2026-11-30 | Phase 3 | Format des tablettes | **Option A** : responsive tactile adaptatif (tablettes 10 pouces 1280x800 / 1920x1200 en Paysage pour la table, Portrait/Paysage pour la borne d'accueil) avec cibles tactiles >= 48px. |
| 2026-11-30 | Phase 3 | Durées minuterie | **Option A** : 15 min de session (défaut paramétrable) + 5 min de prolongation unique (alerte à 3 min restantes). Réinitialisation de l'accueil après 60 secondes d'inactivité. |
| 2026-11-30 | Phase 3 | Appairage des appareils | **Option A** : le gérant génère un jeton sécurisé (empreinte SHA-256 en BDD) pour chaque tablette/borne depuis le dashboard. |
| 2026-11-30 | Phase 3 | Attribution atomique | `SELECT ... FOR UPDATE` au sein d'une transaction, passage table en `assigning`, rejet 409 si table déjà réservée/occupée. |
| 2026-11-30 | Phase 4 | Prestataire de paiement | **Option A** : interface `PaymentGatewayInterface` + `SimulatedPaymentGateway` complet (MTN/Orange/Carte/Espèces). Aucun vrai Mobile Money sans accord/clés. |
| 2026-11-30 | Phase 4 | Validation espèces | **Option A** : validation autorisée pour `caissier` ET `gerant`, avec journalisation de `valide_par`. |
| 2026-11-30 | Phase 4 | Paiement en cours > 5 min | **AUCUN** auto-remboursement/réattribution : le Gérant est notifié après 5 min et décide manuellement si la table passe à `occupied` ou `free`. |
| 2026-11-30 | Phase 4 | Factures | **Options A & B** : enregistrement en base + génération fichier facture (`storage/factures/`) + e-mail non bloquant + téléchargement direct tablette. |
| 2026-11-30 | Phase 5 | Désactivation anciennes routes | Anciens liens « Salle » et « Prendre une commande » conservés actifs en attente de validation explicite du nouveau parcours par le propriétaire. |
| 2026-11-30 | Phase 6 | Règle de cumul des promotions | **Option A** : Meilleure offre uniquement — la promotion la plus avantageuse pour le client l'emporte, les autres sont ignorées sur un même plat. |
| 2026-11-30 | Phase 6 | Mode des codes promo | **Option A** : Multi-usage global — le code est utilisable de manière illimitée jusqu'à expiration temporelle ou plafond d'utilisations. |
| 2026-11-30 | Phase 6 | Saisie et validation remise exceptionnelle | **Option A** : Le caissier propose + le gérant valide (avec PIN/mot de passe ou session gérant), traçabilité stricte en BDD avec `gerant_id` et `motif`. |
| 2026-11-30 | Phase 6 | Format des factures | **Option A** : Facture HTML enrichie (lignes, remises détaillées, TVA) archivée dans `storage/factures/` + conversion PDF automatique via Dompdf. |
| 2026-11-30 | Phase 7 | Filtres temporels des statistiques | **Option A** : Jour, Semaine, Mois, Année + Sélecteur de période personnalisée (dates début et fin). |
| 2026-11-30 | Phase 7 | Indicateurs clés (KPIs) | **Option A** : Affichage consolidé CA brut, total remises consenties, CA net, ticket moyen, nombre de couverts, et taux d'occupation des tables en direct. |
| 2026-11-30 | Phase 7 | Formats d'exportation | **Option A** : Export CSV (UTF-8 BOM pour Excel) + Rapport PDF certifié officiel via Dompdf. |
| 2026-11-30 | Phase 7 | Analyse de la carte | **Option A** : Top 10 des ventes, Plats à faible rotation (Flop), Répartition par catégorie, et affluence horaire (08h à 23h). |
| 2026-11-30 | Phase 8 | Désactivation des routes legacy | **Option 2.A** : Routes `/serveur`, `/Salle`, `/prise-commande` retournent **HTTP 410 Gone** avec page explicative (`410_legacy.php`), jamais de redirection silencieuse. |
| 2026-11-30 | Phase 8 | Mode dégradé paiement | Paramètre `mode_secours` en base (`parametre` table) : `0` = normal, `1` = espèces uniquement. Le `PaymentService::initierPaiement()` lève une exception 503 si numérique demandé en mode secours. L'UI Kiosk désactive automatiquement les boutons MoMo/Carte et affiche une alerte. |
| 2026-11-30 | Phase 8 | Protection stockage factures | `storage/.htaccess` → Deny all + `storage/.gitignore` → `* !.gitignore`. Les factures ne sont jamais accessibles directement par URL. |
| 2026-11-30 | Phase 8 | Expiration session avec paiement en cours | La méthode `runLazyExpiration()` ne touche **plus** les sessions en état `paiement_en_cours` (uniquement `ouverte`). Un paiement numérique ne peut jamais être interrompu par l'expiration de la minuterie. |
| 2026-11-30 | Phase 8 | Déploiement en production | **Suspendu à l'accord écrit du responsable du projet.** Le guide `docs/DEPLOIEMENT_PRODUCTION.md` est préparé mais ne sera exécuté qu'après validation explicite et fourniture des accès SSH / cPanel. |
| 2026-12-01 | Phase 9 (Audit) | Suppression du rôle `caissier` et ajout de `barman` | Suppression complète du rôle `caissier` (désactivation sûre des comptes historiques sans perte FK) ; création du rôle `barman` avec écran `/bar` dédié et isolation stricte par poste côté serveur (`KitchenController`). Validation espèces et caisse réservées au `gerant`. |
| 2026-12-01 | Phase 9 (Audit) | Couleurs centralisées des statuts de table | Source unique `RestaurantTable::STATUS_METADATA` : `free`=#16A34A (vert), `assigning`=#EA580C (orange), `occupied`=#DC2626 (rouge), `cleaning`=#2563EB (bleu), `out_of_service`=#6B7280 (gris). |
| 2026-12-01 | Phase 9 (Audit) | Plafond de remise exceptionnelle | Aucun plafond figé à 30% : tant que `remise_max_exceptionnelle_pct` n'est pas configuré (>0) par le gérant dans `/gestion-parametres`, la remise exceptionnelle est désactivée. |
| 2026-12-01 | Phase 9 (Audit) | Sécurité Kiosk & URL de base | Jeton d'appareil appairé (`KioskMiddleware::handle(..., true)`) requis sur les vues/APIs Kiosk ; injection `<base href>` & `DM_BASE_URL` dans `Controller::view()` et `Request::basePath()` pour éviter toute redirection relative erronée (`/api/serveur/login`). |
