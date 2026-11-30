# DineManager v2 — Guide d'utilisation par rôle

> **Date :** 30 novembre 2026 | **Version :** 2.0.0

---

## 1. Gérant

**URL d'accès :** `/gerant`  
**Droits :** accès complet à toutes les fonctions d'administration.

### Tableau de bord

| Tuile | Description |
|-------|-------------|
| Plats & Menu | Créer, modifier, désactiver les plats et catégories |
| Tables & Capacité | Ajouter / supprimer des tables, voir leur statut en temps réel |
| Bornes & Tablettes | Appairer, révoquer ou régénérer le jeton d'un appareil |
| Équipe & Rôles | Créer des comptes (gérant, caissier, cuisinier, serveur), réinitialiser les mots de passe |
| Promotions & Codes | Créer des réductions automatiques ou des codes promo, gérer les remises exceptionnelles |
| Pilotage & Rapports | KPIs financiers, top/flop plats, ventilation horaire, exports CSV / PDF / Word |

### Workflow typique — Gestion d'un service

1. Vérifier l'état des tables depuis **Tables & Capacité** (vue plan de salle).
2. Consulter les **KPIs du jour** dans Pilotage (CA, ticket moyen, nb couverts).
3. Créer ou désactiver des **promotions** avant le service.
4. Valider les **remises exceptionnelles** proposées par les caissiers (badge « En attente »).
5. Exporter le rapport journalier en **PDF / CSV** à la fermeture.

---

## 2. Caissier

**URL d'accès :** `/caisse`

### Fonctions disponibles

| Fonction | Description |
|----------|-------------|
| Validation paiements espèces | Confirmer qu'un client a bien payé en liquide |
| Remise exceptionnelle | Proposer une remise (motif obligatoire) → le gérant valide |
| Consultation factures | Voir les factures du jour, télécharger le PDF |
| Suivi paiements mobiles | Voir l'état des transactions MoMo / Carte en cours |

### Workflow — Paiement en espèces

1. Le client commande depuis la borne/tablette et choisit **Espèces**.
2. Le caissier voit l'alerte dans `/caisse` : « Attente espèces — Table X ».
3. Encaisser le montant indiqué, cliquer **Confirmer le paiement**.
4. La commande passe en cuisine automatiquement.

### Workflow — Remise exceptionnelle

1. Cliquer **Proposer une remise** sur la commande concernée.
2. Saisir le montant ou le pourcentage + un **motif explicite** (obligatoire).
3. Attendre la validation du gérant (badge « En attente » → « Validée »).
4. La remise s'applique sur la facture finale.

---

## 3. Cuisinier

**URL d'accès :** `/cuisine`

### Interface KDS (Kitchen Display System)

Les tickets apparaissent automatiquement dès que le paiement est confirmé.

| Colonne | Contenu |
|---------|---------|
| Poste | `cuisine` ou `bar` selon le plat |
| Plats | Liste des lignes de commande à préparer |
| Chrono | Temps depuis la commande (rouge si > seuil d'alerte) |

### Workflow

1. Voir les tickets en attente, triés par ancienneté.
2. Cliquer **Prêt** ✅ sur chaque ligne préparée.
3. Quand toutes les lignes d'un ticket sont prêtes, le serveur est notifié automatiquement.

> ℹ️ Les commandes avec paiement en attente (espèces non validées) **n'apparaissent pas** en cuisine.

---

## 4. Serveur

**URL d'accès :** `/service`

### Fonctions disponibles

| Fonction | Description |
|----------|-------------|
| Tableau de bord serveur | Liste des tables avec plats prêts à servir |
| Marquer « Servi » | Confirmer la pose du plat sur la table |
| Terminer le repas | Clôturer la session quand le client a fini |
| Valider nettoyage | Confirmer que la table est propre (passe au vert) |

### Workflow — Service

1. Voir les notifications « Plat prêt » sur le tableau de bord.
2. Cliquer **Servi** sur chaque ligne livrée au client.
3. Quand le client demande l'addition, cliquer **Terminer le repas**.
4. Après nettoyage de la table, cliquer **Table prête** → la table repasse libre (verte).

---

## 5. Client — Kiosk (Borne d'accueil & Tablette de table)

**URL d'accès tablette :** `/kiosk/table?t=<numéro>`  
**URL borne d'accueil :** `/kiosk/accueil`

### Workflow — Commande libre-service

1. **Scanner le QR code** sur la table → ouverture de la tablette.
2. **Choisir les plats** depuis la carte (langue FR/EN disponible).
3. **Appliquer un code promo** si disponible (champ dans le panier).
4. **Valider la commande** → choisir le mode de paiement :
   - **MTN Mobile Money** ou **Orange Money** : saisir son numéro, valider → attendre la notification.
   - **Carte bancaire** : procéder au paiement sur le terminal.
   - **Espèces** : se rendre à la caisse avec le code de commande affiché.
5. **Suivre l'état** : « En préparation » → « Prêt à servir » → « Servi ».

### Minuterie de session

- Chaque session de table dure **15 minutes** par défaut (configurable).
- Une alerte s'affiche à **3 minutes** de la fin.
- **Une seule prolongation de 5 minutes** est possible par session.
- Si un paiement est en cours, la session ne peut pas expirer.

### Mode dégradé (secours)

Si le gérant active le mode secours (panne réseau / paiement numérique) :
- Les boutons MTN MoMo, Orange Money et Carte sont **désactivés** automatiquement.
- Un message d'alerte invite à régler en **espèces au comptoir**.

---

## 6. Codes PIN et mots de passe

| Rôle | Création du compte | Réinitialisation |
|------|--------------------|-----------------|
| Gérant | Via l'interface gérant (email + mot de passe) | Par un autre gérant ou via la page `/mot-de-passe-oublie` |
| Autres rôles | Via l'interface gérant (mot de passe automatique envoyé par e-mail) | Idem |

> ⚠️ Les mots de passe sont hachés avec `bcrypt` et jamais stockés en clair.

---

## 7. Mode secours — Procédure rapide

| Situation | Action |
|-----------|--------|
| Panne Mobile Money | Gérant → activer **mode_secours** (SQL ou futur toggle UI) |
| Rétablissement réseau | Gérant → désactiver **mode_secours** |
| Tablette en panne | Gérant → Bornes & Tablettes → **Révoquer** l'appareil, en appairer un nouveau |
| Plat en rupture | Gérant → Plats & Menu → **Désactiver** le plat → disparaît immédiatement de la carte |
