# DineManager v2 — Guide d'utilisation par rôle

> **Date :** 1 décembre 2026 | **Version :** 2.0.0

---

## 1. Gérant

**URL d'accès :** `/gerant`, `/caisse`, `/gestion-parametres`  
**Droits :** accès complet à toutes les fonctions d'administration, d'encaissement espèces et de supervision.

### Tableau de bord & Administration

| Tuile / Module | Description |
|----------------|-------------|
| Plats & Menu (`/gestion-plats`) | Créer, modifier, désactiver les plats, catégories et postes (`cuisine` ou `bar`) |
| Tables & Capacité (`/gestion-tables`) | Ajouter / modifier les tables, libération forcée avec motif, voir les 5 statuts en direct |
| Bornes & Tablettes (`/gestion-appareils`) | Générer les jetons SHA-256 d'appairage, révoquer ou régénérer un appareil |
| Équipe & Rôles (`/gestion-users`) | Créer des comptes (`gerant`, `serveur`, `cuisinier`, `barman`), réinitialiser les mots de passe |
| Caisse & Espèces (`/caisse`) | Valider **exclusivement** les paiements en espèces, appliquer des remises exceptionnelles, rembourser / émettre un avoir |
| Paramètres (`/gestion-parametres`) | Configurer toutes les durées, activer/désactiver `mode_secours` et définir `remise_max_exceptionnelle_pct` |
| Promotions & Codes (`/gestion-promotions`) | Créer des réductions automatiques ou des codes promo |
| Pilotage & Rapports (`/statistiques`, `/historique`) | KPIs financiers, top/flop plats, ventilation horaire, exports CSV / PDF / Word |

### Workflow — Encaissement espèces & Remise exceptionnelle

1. Le client commande depuis la borne/tablette et choisit **Espèces**.
2. Le **Gérant** reçoit l'alerte dans `/caisse` (`Espèces à Encaisser au Comptoir`).
3. Il encaisse le liquide et clique **Encaisser & Valider** : la commande est transmise immédiatement au poste Cuisine et/ou Bar.
4. Pour accorder une **remise exceptionnelle**, le gérant doit d'abord avoir configuré un plafond (`remise_max_exceptionnelle_pct`) dans **Paramètres** (sinon la fonction reste désactivée), puis saisir un **motif obligatoire**.

---

## 2. Cuisinier

**URL d'accès :** `/cuisine`  
**Isolation serveur :** accès **exclusivement** aux lignes de commande du poste `cuisine` (même en manipulant l'URL).

### Workflow

1. Voir les tickets payés (`statut_paiement = 'paye'`), triés par ancienneté.
2. Cliquer **Prendre en charge** puis **Prêt** sur chaque plat cuisiné (ou signaler **Épuisé** en cas de rupture).
3. Le serveur est notifié automatiquement dès qu'une ligne est prête.

---

## 3. Barman

**URL d'accès :** `/bar`  
**Isolation serveur :** accès **exclusivement** aux lignes de commande du poste `bar` (boissons, cocktails, jus).

### Workflow

1. Consulter les tickets bar payés sur `/bar`.
2. Préparer les boissons et cliquer **Prêt** (ou **Épuisé** en cas de rupture sur une référence du bar).
3. Le serveur reçoit immédiatement l'alerte au passe-plat.

---

## 4. Serveur

**URL d'accès :** `/service` (plan de salle en lecture seule : `/salle`)

### Fonctions disponibles

| Fonction | Description |
|----------|-------------|
| Plats prêts à servir | Liste en direct des plats cuisine & bar prêts au passe-plat |
| Marquer « Servi » | Confirmer la remise du plat sur la table |
| Appels client | Traiter les demandes d'assistance envoyées depuis les tablettes |
| Nettoyage table | Confirmer que la table bleue (`cleaning`) est propre → repasse verte (`free`) |

---

## 5. Client — Kiosk (Borne d'accueil & Tablette de table)

**Appairage préalable obligatoire :** `/kiosk/config`  
**URL borne d'accueil :** `/kiosk/accueil` · **URL tablette de table :** `/kiosk/table`

### Workflow — Commande libre-service

1. **Choisir une table libre (verte)** sur la borne d'accueil (attribution atomique, minuterie **10 minutes** par défaut).
2. **Commander immédiatement** à la borne ou s'installer à la table devant sa tablette tactile.
3. **Appliquer un code promo** si disponible et choisir le mode de paiement (**MTN MoMo**, **Orange Money**, **Carte** ou **Espèces au comptoir**).
4. **Suivre l'état** en mode repas, ajouter un supplément ou clôturer le repas avec avis 1-clic.

### Statuts des tables (palette sémantique unique)

- **Vert (`free`)** : Libre
- **Orange (`assigning`)** : Attribution en cours
- **Rouge (`occupied`)** : Occupée
- **Bleu (`cleaning`)** : À nettoyer
- **Gris (`out_of_service`)** : Hors service

### Mode dégradé (secours)

Si le gérant active `mode_secours = 1` dans `/gestion-parametres` :
- Les paiements numériques sont bloqués (`HTTP 503`) et les boutons correspondants sont désactivés.
- Seul le règlement en **espèces validé par le gérant** reste actif.
