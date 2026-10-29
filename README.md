# GESTION-D-UN-RESTAURANT (DineManager)
Application web de gestion d'un restaurant réalisée dans le cadre du cours de Base du web.

# EQUIPE
- Membre 1 : DJUIDJA WAMBO Anaelle
- Membre 2 : TONGAMBOU WOUANGO Lyns Privat
- Membre 3 : SAADJIO NEKUI Leslie Kerole
- Membre 4 : TCHUINDJO Mael

---

## Architecture MVC

- **PHP minimal requis** : PHP 8.0+ (testé sous PHP 8.2.12 / XAMPP et compatible o2switch Apache / LiteSpeed)
- **Autoloading** : PSR-4 via Composer (`"App\\": "app/"`)

### Structure des dossiers
- `public/` : Seul dossier exposé au web (`index.php` Front Controller, `.htaccess`, `assets/`).
- `app/Core/` : Socle MVC (`Router`, `Request`, `Response`, `Controller`, `Database`, `Session`, `Middleware/`).
- `app/Controllers/` : Contrôleurs par domaine (`AuthController`, `UserController`, `DishController`, `TableController`, `OrderController`, `KitchenController`, `CashierController`, `StatsController`, `HomeController`, `ExportController`, `NotificationController`).
- `app/Models/` : Modèles PDO (`User`, `PasswordReset`, `Category`, `Dish`, `RestaurantTable`, `Order`, `OrderLine`, `Invoice`, `Notification`).
- `app/Services/` : Services transversaux (`MailService` avec PHPMailer, `PdfService` avec Dompdf).
- `app/Views/` : Vues PHP organisées par module + `partials/`.
- `routes/web.php` : Déclaration centralisée de toutes les routes (pages & API, avec rétrocompatibilité `.php`).
- `config/` : Configuration (`config.php`, `database.php`, `config.local.php` non versionné).
- `database/` : Scripts SQL et migrations existants (inchangés).

## Déploiement (XAMPP & o2switch)
1. Copier `config/config.local.example.php` vers `config/config.local.php` et renseigner les identifiants BDD / SMTP.
2. Installer les dépendances Composer : `composer install --no-dev` (ou `composer dump-autoload`).
3. **o2switch (cPanel)** : Pointer la racine du domaine vers le dossier `public/`, ou laisser le `.htaccess` racine rediriger de manière transparente vers `public/`.
