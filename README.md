# DineManager v2 — Système de gestion d'un restaurant camerounais

**Version :** 2.0.0 (Phase 8 — Fiabilisation & Livraison)  
**Stack :** PHP 8.2 · MariaDB 10.6 · Apache / XAMPP · Bootstrap 5 · Dompdf · Composer PSR-4

---

## Équipe

| Nom | Rôle |
|-----|------|
| DJUIDJA WAMBO Anaelle | Membre fondateur |
| TONGAMBOU WOUANGO Lyns Privat | Membre fondateur |
| SAADJIO NEKUI Leslie Kerole | Membre fondateur |
| TCHUINDJO Mael | Membre fondateur |

---

## Présentation

DineManager est une application web MVC de gestion complète d'un restaurant :

- **Libre-service guidé (Kiosk)** — bornes d'accueil et tablettes de table tactiles
- **Paiements numériques** — MTN Mobile Money, Orange Money, Carte, Espèces (simulés)
- **Cuisine & Bar séparés** — écrans `/cuisine` (cuisinier) et `/bar` (barman) strictement cloisonnés côté serveur
- **Caisse (Gérant)** — validation exclusive des espèces par le gérant, remises exceptionnelles à plafond personnalisable, factures HTML + PDF
- **Pilotage gérant** — KPIs, top 10 / flop plats, ventilation horaire, exports CSV / PDF / Word
- **Promotions** — codes promo et réductions automatiques sur les plats
- **Mode dégradé** — bascule espèces uniquement en cas de panne réseau/paiement numérique
- **Statuts de table centralisés** — Vert (`free`), Orange (`assigning`), Rouge (`occupied`), Bleu (`cleaning`), Gris (`out_of_service`)

---

## Architecture

```
GESTION-D-UN-RESTAURANTK/
├── public/            ← Seul dossier exposé au web (index.php, .htaccess, assets/)
├── app/
│   ├── Controllers/   ← AuthController, KioskController, PaymentController,
│   │                     KitchenController, CashierController, StatsController…
│   ├── Core/          ← Router, Request, Response, Controller, Database,
│   │                     Session, Middleware (Auth, Csrf, Kiosk, RateLimit)
│   ├── Models/        ← Dish, RestaurantTable, SessionTable, Appareil, Cart,
│   │                     Promotion, RemiseExceptionnelle, Invoice, PasswordReset…
│   ├── Services/      ← PaymentService, KitchenService, AnalyticsService,
│   │                     MailService, ExportController (PDF/CSV/Word)
│   └── Views/         ← Vues PHP par module (kiosk/, dashboard/, stats/…)
├── config/
│   ├── config.php           ← Paramètres par défaut (jamais de secrets)
│   └── config.local.php     ← SECRETS (non versionné — voir .gitignore)
├── database/
│   ├── dinemanager.sql      ← Schéma de base v1
│   └── migration_v2.sql     ← Migration vers le schéma v2
├── routes/web.php     ← Toutes les routes (pages & API)
├── storage/           ← Factures archivées (non versionnées, accès web bloqué)
│   ├── .htaccess      ← Deny all
│   └── .gitignore     ← * + !.gitignore
├── tests/             ← Suites de tests CLI (phases 0 à 8)
└── docs/
    ├── AVANCEMENT.md
    ├── DECISIONS.md
    └── DEPLOIEMENT_PRODUCTION.md
```

---

## Prérequis

| Composant | Version minimale |
|-----------|-----------------|
| PHP | 8.2 |
| MariaDB | 10.6 |
| Apache | 2.4 (mod_rewrite) |
| Composer | 2.x |
| Extension PHP | pdo_mysql, mbstring, openssl, fileinfo |

---

## Installation locale (XAMPP)

```bash
# 1. Cloner le dépôt dans htdocs
cd C:/xampp/htdocs
git clone <url> GESTION-D-UN-RESTAURANTK
cd GESTION-D-UN-RESTAURANTK

# 2. Installer les dépendances
composer install

# 3. Créer la configuration locale (jamais commitée)
copy config\config.local.example.php config\config.local.php
# Éditer config.local.php avec vos identifiants BDD et SMTP

# 4. Créer la base de données
mysql -u root -p -e "CREATE DATABASE dinemanager_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p dinemanager_db < database/dinemanager.sql
mysql -u root -p dinemanager_db < database/migration_v2.sql

# 5. Créer le répertoire de stockage
mkdir storage\factures

# 6. Lancer XAMPP Apache et MySQL, puis ouvrir :
# http://localhost/GESTION-D-UN-RESTAURANTK/
```

---

## Exécuter les tests

```bash
# Tests par phase (tous sur dinemanager_test, jamais la production)
php tests/phase0_test.php
php tests/phase1_migration_test.php
php tests/phase2_salle_test.php
php tests/phase3_kiosk_test.php
php tests/phase4_paiement_test.php
php tests/phase5_cycle_test.php
php tests/phase6_promotions_test.php
php tests/phase7_stats_test.php
php tests/phase8_recette_charge_securite_test.php
php tests/v2_spec_gaps_test.php
php tests/phase9_rbac_bar_kiosk_security_test.php
```

---

## Rôles et accès

| Rôle | URL d'accès | Droits principaux |
|------|-------------|-------------------|
| **Gérant** | `/gerant`, `/caisse` | Tout : plats, tables, utilisateurs, appareils, paramètres, promotions, caisse/espèces, remises exceptionnelles (plafond personnalisable), stats, exports |
| **Serveur** | `/service` | Livrer plats prêts, traiter appels client, clôturer inactivité, valider nettoyage table |
| **Cuisinier** | `/cuisine` | Tickets cuisine uniquement (isolation stricte côté serveur), marquer prêt / épuisé |
| **Barman** | `/bar` | Tickets bar/boissons uniquement (isolation stricte côté serveur), marquer prêt / épuisé |
| **Kiosk / Tablette** | `/kiosk/accueil`, `/kiosk/table` | Appairage obligatoire via `/kiosk/config` (jeton SHA-256), commande libre-service, paiement préalable |

---

## Branches Git

| Branche | Contenu |
|---------|---------|
| `main` | Code stable validé |
| `etape-0-socle` | Socle MVC, routes, auth |
| `etape-1-donnees` | Modèles, migrations, seeds |
| `etape-2-salle` | Gestion tables et sessions |
| `etape-3-kiosk` | Bornes d'accueil et tablettes |
| `etape-4-paiement` | Mobile Money, Carte, Espèces |
| `etape-5-cuisine-service` | KDS cuisine, cycle de service |
| `etape-6-promotions` | Promotions, codes promo, remises |
| `etape-7-pilotage` | Analytics, exports, rapports |
| `etape-8-livraison` | Désactivation routes legacy, durcissement sécurité, recette 17 critères |

---

## Déploiement en production

> ⚠️ **Aucun déploiement sans accord écrit du responsable du projet.**  
> Consulter [`docs/DEPLOIEMENT_PRODUCTION.md`](docs/DEPLOIEMENT_PRODUCTION.md) pour le guide complet.

---

## Licence

Projet académique — © 2026 Équipe DineManager. Tous droits réservés.
