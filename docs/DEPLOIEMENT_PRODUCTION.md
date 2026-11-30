# DineManager v2 — Guide de déploiement en production

> ⚠️ **AUCUN DÉPLOIEMENT SANS ACCORD ÉCRIT DU RESPONSABLE DU PROJET.**  
> Ce guide est fourni pour préparer l'opération. L'exécution réelle nécessite vos accès SSH / cPanel et votre validation explicite.

---

## 1. Prérequis serveur

| Composant | Version minimale | Notes |
|-----------|-----------------|-------|
| PHP | **8.2** | Extensions requises : `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` |
| MariaDB | **10.6** | UTF-8mb4 obligatoire |
| Apache | **2.4** | `mod_rewrite` activé, `AllowOverride All` |
| Composer | **2.x** | Accès CLI ou upload de `vendor/` |
| Espace disque | ≥ 200 Mo | Pour les factures archivées en `storage/factures/` |

---

## 2. Sauvegarde préalable (OBLIGATOIRE)

```bash
# Sauvegarder la base de données actuelle
mysqldump -u <user> -p<pass> dinemanager_db > backup_$(date +%Y%m%d_%H%M%S).sql

# Vérifier la sauvegarde
wc -l backup_*.sql
```

> 💾 **Conserver ce backup en lieu sûr avant toute migration.**

---

## 3. Envoi des fichiers

```bash
# Option A — Git (recommandé)
git clone <url-repo> /var/www/html/dinemanager
cd /var/www/html/dinemanager
git checkout main

# Option B — FTP/SFTP
# Uploader tout sauf : .git/, storage/factures/*, config/config.local.php
```

---

## 4. Installation des dépendances

```bash
cd /var/www/html/dinemanager
composer install --no-dev --optimize-autoloader
```

---

## 5. Configuration du `config.local.php`

Créer `/var/www/html/dinemanager/config/config.local.php` avec le contenu suivant (ne jamais versionner ce fichier) :

```php
<?php
return [
    // Base de données
    'db_host'    => 'localhost',
    'db_port'    => 3306,
    'db_name'    => 'mama6049_Dinemanager_db',
    'db_user'    => '<votre_user_db>',       // ← à renseigner
    'db_pass'    => '<votre_pass_db>',       // ← à renseigner
    'db_charset' => 'utf8mb4',

    // Environnement
    'app_env'    => 'production',
    'app_url'    => 'https://mama6049.odns.fr',  // ← URL publique exacte

    // E-mail SMTP (facultatif — envoi des factures)
    'smtp_host'  => 'smtp.o2switch.net',
    'smtp_port'  => 587,
    'smtp_user'  => '<email_smtp>',           // ← à renseigner
    'smtp_pass'  => '<mot_de_passe_smtp>',    // ← à renseigner
    'smtp_from'  => 'noreply@mama6049.odns.fr',
    'smtp_name'  => 'DineManager Restaurant',

    // Sécurité session
    'session_secure'   => true,  // true en HTTPS
    'session_samesite' => 'Lax',
];
```

---

## 6. Migration de la base de données

```bash
# Appliquer le schéma de base v1 (si base vide)
mysql -u <user> -p<pass> mama6049_Dinemanager_db < database/dinemanager.sql

# Appliquer la migration v2 (nouvelles tables & colonnes)
mysql -u <user> -p<pass> mama6049_Dinemanager_db < database/migration_v2.sql
```

> ✅ La migration v2 est **idempotente** (`IF NOT EXISTS`, `ON DUPLICATE KEY`) : elle peut être rejouée sans risque sur une base déjà migrée.

---

## 7. Configuration Apache VirtualHost

```apache
<VirtualHost *:443>
    ServerName mama6049.odns.fr
    DocumentRoot /var/www/html/dinemanager/public

    <Directory /var/www/html/dinemanager/public>
        Options -Indexes -MultiViews
        AllowOverride All
        Require all granted
    </Directory>

    # Protéger les répertoires sensibles
    <Directory /var/www/html/dinemanager/storage>
        Require all denied
    </Directory>
    <Directory /var/www/html/dinemanager/config>
        Require all denied
    </Directory>
    <Directory /var/www/html/dinemanager/database>
        Require all denied
    </Directory>

    SSLEngine on
    SSLCertificateFile    /etc/ssl/certs/mama6049.crt
    SSLCertificateKeyFile /etc/ssl/private/mama6049.key
</VirtualHost>
```

> **o2switch / cPanel :** pointer le Document Root vers `public/` dans l'interface cPanel, ou laisser le `.htaccess` racine faire la redirection transparente.

---

## 8. Permissions des répertoires

```bash
# Répertoire de stockage (factures archivées)
mkdir -p /var/www/html/dinemanager/storage/factures
mkdir -p /var/www/html/dinemanager/storage/ratelimit
chmod 755 /var/www/html/dinemanager/storage
chmod 755 /var/www/html/dinemanager/storage/factures
chown -R www-data:www-data /var/www/html/dinemanager/storage
```

---

## 9. Vérification du `.htaccess`

Le fichier `storage/.htaccess` protège les factures :

```apache
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
</IfModule>
```

Vérifier que `mod_authz_core` est activé sur le serveur.

---

## 10. Checklist post-déploiement

- [ ] `https://mama6049.odns.fr/` affiche la page de connexion → **OK**
- [ ] Connexion `gerant`, `serveur` (`/service`), `cuisinier` (`/cuisine`), `barman` (`/bar`) → **OK**
- [ ] Appairage Kiosk sur `/kiosk/config` puis accès `/kiosk/accueil` → **OK**
- [ ] Création d'une session de table (tablette appairée) → **OK**
- [ ] Paiement simulé MoMo MTN → état `paiement_en_cours` puis `confirmé` → **OK**
- [ ] Ticket cuisine sur `/cuisine` et boissons sur `/bar` après confirmation → **OK**
- [ ] Génération d'une facture PDF → `storage/factures/FAC-XXXX.pdf` créé → **OK**
- [ ] Export CSV statistiques → téléchargement → **OK**
- [ ] Accès à `/serveur` retourne bien **HTTP 410** → **OK**
- [ ] `storage/factures/` non accessible en HTTP direct → **403 / 404** → **OK**

---

## 11. Activation du mode dégradé (en urgence)

En cas de panne du réseau Mobile Money :

```sql
-- Activer le mode secours (espèces uniquement)
UPDATE parametre SET valeur = '1' WHERE cle = 'mode_secours';

-- Désactiver après rétablissement
UPDATE parametre SET valeur = '0' WHERE cle = 'mode_secours';
```

---

## 12. Rollback

```bash
# Restaurer le backup SQL
mysql -u <user> -p<pass> mama6049_Dinemanager_db < backup_YYYYMMDD_HHMMSS.sql

# Revenir sur la branche précédente
git checkout etape-7-pilotage
composer dump-autoload --no-dev
```

---

## 13. Contacts d'urgence

> À compléter par le responsable du projet avant le déploiement.

| Rôle | Nom | Contact |
|------|-----|---------|
| Responsable projet | — | — |
| Administrateur serveur | — | — |
| Hébergeur | o2switch | support@o2switch.fr |
