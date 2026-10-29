# DINEMANAGER — GUIDE DE DÉPLOIEMENT & ARCHITECTURE PHP / MYSQL EN PRODUCTION

## 1. Vue d'ensemble de l'architecture cible

DineManager a été entièrement migré vers une architecture web robuste, sécurisée et pérenne basée sur :

- **Backend :** PHP (orienté objet, PDO, requêtes préparées, transactions ACID).
- **Persistance :** MySQL (moteur InnoDB, UTF-8 mb4, intégrité référentielle par clés étrangères).
- **Session & Sécurité :** Sessions natives PHP sécurisées par cookies HttpOnly, contrôle d'accès RBAC (Gérant, Serveur, Cuisinier, Caissier), hachage BCRYPT des mots de passe.
- **Frontend :** JavaScript asynchrone (Fetch API & AJAX jQuery), Bootstrap 5, Chart.js.
- **Couche d'accès aux données :** `assets/js/store.js` a été entièrement refactorisé pour agir en tant que **client d'API asynchrone** vers les endpoints PHP. Toutes les données fictives (`DEFAULT_USERS`, `DEFAULT_DISHES`, `DEFAULT_TABLES`, `DEFAULT_ORDERS`) et toutes les dépendances à `localStorage` ont été définitivement éliminées.
- **Indépendance de l'authentification :** L'authentification (`login.php`) et la déconnexion (`logout.php`) sont 100% indépendantes de `store.js`. Même en cas d'absence complète du fichier `store.js`, l'authentification et les redirections s'effectuent sans blocage.

---

## 2. Emplacement et rôle des fichiers confidentiels de configuration

Conformément à la politique stricte de confidentialité, les fichiers suivants **ne sont pas inclus dans l'archive** :

- `config/config.php`
- `config/database.php`
- `config/config.local.php` (si présent dans votre environnement local)

### Fichiers qui les consomment

1. `config/database.php` :
   - Fournit la classe `Database` avec la méthode statique `Database::getPdo() : PDO`.
   - Requis par : `includes/auth.php` et l'ensemble des fichiers dans `api/*.php`.
2. `config/config.php` :
   - Retourne un tableau PHP associatif contenant au minimum `'session_name' => 'DINEMANAGER_SESS'` et la configuration applicative (nom restaurant, devise, etc.).
   - Requis par : `includes/auth.php`.

### Instructions de réintégration
Copiez vos fichiers existants `config.php` et `database.php` directement dans le dossier `config/` de l'application déployée.

---

## 3. Schéma et Procédure de déploiement de la Base de Données

Le dossier `database/` contient trois fichiers SQL orchestrés :

1. `database/dinemanager.sql` :
   - Structure de base initiale avec création de la base `dinemanager_db`, tables relationnelles, contraintes CHECK et clés étrangères.
2. `database/migration_v2.sql` :
   - Migration incrémentale sécurisée (idempotente).
   - Ajoute la colonne `telephone` à la table `utilisateur` si elle est absente.
   - Ajoute la colonne `zone` à la table `table_resto` si elle est absente.
   - Ajoute les index d'optimisation de requêtes.
3. `database/seed_data.sql` :
   - Jeu de données réelles initiales persistantes (sans données fictives temporaires).
   - Insère les 6 comptes collaborateurs avec hash sécurisé BCRYPT du mot de passe standard `demo1234` :
     - Gérant : `gerant@dinemanager.com`
     - Serveur 1 : `serveur@dinemanager.com`
     - Cuisinier 1 : `cuisine@dinemanager.com`
     - Caissier : `caisse@dinemanager.com`
     - Serveur 2 : `serveur2@dinemanager.com`
     - Cuisinier 2 : `cuisine2@dinemanager.com`
   - Insère les 6 catégories officielles de la carte.
   - Insère les 24 plats réels de gastronomie camerounaise et internationale.
   - Insère les 19 tables réelles du plan de salle (terrasse, alcôves, bar, salle centrale).
   - Insère les paramètres d'exploitation par défaut.

### Commandes d'importation MySQL

Via la console MySQL ou phpMyAdmin :

```bash
mysql -u [VOTRE_UTILISATEUR] -p < database/dinemanager.sql
mysql -u [VOTRE_UTILISATEUR] -p < database/migration_v2.sql
mysql -u [VOTRE_UTILISATEUR] -p < database/seed_data.sql
```

---

## 4. Matrice des Endpoints API PHP

| Endpoint | Méthodes | Rôle & Tables MySQL |
|---|---|---|
| `api/auth.php` | GET, POST | `utilisateur`, `recuperation_mdp` — Connexion, déconnexion, session courante, récupération MDP par e-mail. |
| `api/tables.php` | GET, POST | `table_resto`, `commande` — Liste des tables avec commande active, création, mise à jour, suppression, changement de statut ('free', 'occupied', 'ready'). |
| `api/dishes.php` | GET, POST | `plat`, `categorie` — Liste de la carte, recherche AJAX en direct, rupture de stock ('toggle_availability'), ajout/modification, suppression avec contrôle d'intégrité. |
| `api/orders.php` | GET, POST | `commande`, `ligne_commande`, `table_resto`, `notification` — Prise de commande, ajouts de compléments, transitions KDS ('en_preparation', 'prete', 'servie', 'annulee'), transfert en caisse, assignation cuisinier. |
| `api/cashier.php` | GET, POST | `facture`, `commande`, `table_resto`, `parametre`, `notification` — File d'attente d'encaissement, calcul de remise, émission de facture, libération de table. |
| `api/stats.php` | GET | `facture`, `commande`, `table_resto`, `ligne_commande` — Chiffre d'affaires, panier moyen, répartition par mode de paiement, taux d'occupation, top 5 plats, timeline des graphiques. |
| `api/notifications.php` | GET, POST | `notification` — Alertes en temps réel filtrées par rôle, marquage individuel ou global comme lu. |
| `api/users.php` | GET, POST | `utilisateur` — Gestion du personnel (CRUD), activation/désactivation immédiate, mise à jour de profil personnel. |
| `api/export.php` | GET, POST | Rapports imprimables (PDF), export Word (.doc) des ventes, export Word du menu, transmission du rapport journalier par e-mail. |

---

## 5. Procédure de validation et tests fonctionnels

1. **Test de connexion & isolation sans `store.js` :**
   - Ouvrez `login.php`.
   - Cliquez sur un profil de test (ex: Gérant `gerant@dinemanager.com` / `demo1234`).
   - Constatez la redirection immédiate vers `gerant.php`.
   - Même si `store.js` est temporairement renommé ou absent, la connexion fonctionne car la session PHP et le cookie sont la source unique d'authentification.
2. **Test de persistance de commande :**
   - Connectez-vous en Serveur (`serveur@dinemanager.com`).
   - Allez sur `prise-commande.php?table=2`.
   - Ajoutez des plats au panier et validez.
   - Actualisez la page : la table 2 apparaît occupée et la commande est bien présente en base MySQL (`commande` et `ligne_commande`).
3. **Test KDS Cuisine :**
   - Connectez-vous en Cuisinier (`cuisine@dinemanager.com`).
   - Allez sur `cuisine.php` : la commande apparaît dans la colonne "En attente".
   - Cliquez sur "Démarrer la préparation" puis "Plat prêt !".
   - Vérifiez dans MySQL : les dates `date_debut_prep` et `date_prete` sont enregistrées et la table passe à `ready` (cloche prête à servir).
4. **Test Caisse & Encaissement :**
   - Connectez-vous en Caissière (`caisse@dinemanager.com`).
   - Allez sur `caisse.php` : l'addition apparaît dans la file.
   - Cliquez sur la table, sélectionnez le mode de paiement (ex: Espèces), validez.
   - Une facture est générée en base (`facture`), la commande passe à `payee`, et la table est automatiquement libérée (`statut = 'free'`).
5. **Test Tableau de bord Gérant :**
   - Connectez-vous en Gérant (`gerant@dinemanager.com`).
   - Constatez que les indicateurs (CA, nombre de commandes, graphique d'évolution, top plats) reflètent exactement les données calculées depuis MySQL.
