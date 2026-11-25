# FrameCourt

Progiciel web & framework SaaS modulaire en PHP 8 / JavaScript ES6, doté d'un environnement Docker autonome, d'un outil CLI dédié (`bin/framecourt`), d'une suite de tests unitaires & benchmarks (`Test/`) et d'un tableau de bord développeur (`Module/DevMode`).

---

## 📁 Architecture du projet

```text
framecourt/
├── bin/                   # CLI framecourt (start, stop, dev, prod, db:export, test, mail:test...)
├── cache/                 # Fichiers de cache des assets par module (Global, Business, DevMode)
├── Core/                  # Cœur du framework (Router, DatabaseConnection, ConfigUser, ConfigProtect, ConfigAjax, ConfigApi, ConfigDownload, EnvManager, GlobalCore)
├── Data/                  # Fichiers uploadés / stockés (accès HTTP bloqué)
├── database/              # Dumps SQL (dev.sql, prod.sql)
├── docker/                # Configuration Docker (Dockerfile PHP 8.3-Apache, vhost SSL, Dnsmasq, MySQL, msmtp)
├── Module/                # Modules applicatifs
│   ├── Business/          # Gestion métier (clients, projets, documents, produits, solutions)
│   ├── DevMode/           # Dashboard graphique (tests unitaires, benchmarks, système, audit sécurité)
│   └── Global/            # Authentification, menu, sélection d'entreprise, téléchargements sécurisés
├── public/                # Styles compilés, SCSS, Tailwind et composants UI réutilisables (popup, toast, tab, loader, form)
├── Script/                # Scripts JS Core (Core_Ajax, Core_Display, Core_Data, Core_Form) & Standard
├── scripts/               # Scripts utilitaires PowerShell (update-project.ps1)
├── Standard/              # Helpers PHP standardisés (Standard_Format, Standard_statusCode)
├── Test/                  # Suite de tests unitaires et benchmarks miroir de l'architecture
├── vendor/                # Dépendances PHP (Composer)
├── node_modules/          # Dépendances JS/CSS (npm)
├── config.php             # Bootstrap de l'application (autoload, BDD, EnvManager, ConfigProtect)
├── docker-compose.yml     # Orchestration des conteneurs (web, db, dns, mailpit, phpmyadmin)
├── index.php              # Point d'entrée HTTP unique (pages ERP, endpoints /ajax/, /download/)
├── package.json           # Dépendances et scripts npm
└── composer.json          # Autoload PSR-4 et dépendances PHP
```

---

## 🚀 Démarrage rapide avec Docker

### Prérequis
- **Docker** & **Docker Compose** (v2+)
- *(Optionnel en local sans Docker)* PHP 8.2+, MySQL/MariaDB, Node.js/npm, Composer

### Lancer l'environnement
Depuis la racine du projet :

```powershell
# Windows (CMD / PowerShell)
.\bin\framecourt.bat start

# Linux / macOS / Git Bash
./bin/framecourt start
```

> **Astuce :** Ajoutez le dossier `bin/` du projet à votre variable d'environnement `PATH` pour exécuter directement `framecourt start` depuis la racine.

### URLs & Services disponibles

| Service | URL / Adresse | Identifiants / Détails |
|---|---|---|
| **Application (HTTP)** | `http://framecourt.dev.local` | Apache 2 + PHP 8.3 |
| **Application (HTTPS)** | `https://framecourt.dev.local` | Certificat SSL auto-signé (snakeoil) |
| **Mailpit (Boîte mail test)** | `http://localhost:8025` | SMTP interne sur `mailpit:1025` |
| **phpMyAdmin** | `http://localhost:8081` | Serveur `db`, user `admin` / `admin` |
| **MySQL 8.0** | `127.0.0.1:3306` | Base `framecourt`, user `admin` / `admin`, root `root` |
| **DNS local (Dnsmasq)** | `127.0.0.1:53` | Résout `framecourt.dev.local` et `*.dev.local` -> `127.0.0.1` |

---

## 🛠️ Commandes CLI (`bin/framecourt`)

| Commande | Alias | Description |
|---|---|---|
| `framecourt start` | `up` | Construit et démarre toute la stack Docker (`web`, `db`, `dns`, `mailpit`, `phpmyadmin`). |
| `framecourt stop` | `down` | Arrête et supprime les conteneurs Docker du projet. |
| `framecourt restart` | — | Redémarre les conteneurs Docker. |
| `framecourt status` | `ps` | Affiche l'état des conteneurs. |
| `framecourt logs [service]` | — | Affiche les logs en temps réel (`web`, `db`, `dns`, `mailpit`, `phpmyadmin`). |
| `framecourt shell [service]` | `bash` | Ouvre un terminal interactif dans un conteneur (défaut : `web`). |
| `framecourt dev` | — | Active le mode développement (`DEBUG=1` dans `.env`). |
| `framecourt prod` | — | Passe en mode production (`DEBUG=0` dans `.env`) et compile les assets (`npm run build:prod`). |
| `framecourt build` | — | Compile les assets SCSS et Tailwind CSS (`npm run build:prod`). |
| `framecourt db:export [type]` | `db-export` | Exporte la BDD via le conteneur `framecourt-db` (`dev`, `prod`, `save`, ou `all` par défaut). |
| `framecourt db:import [fichier]` | `db-import` | Importe un fichier `.sql` dans MySQL (défaut : `database/dev.sql`). |
| `framecourt test` | — | Exécute tous les tests unitaires et benchmarks (`php Test/run.php`). |
| `framecourt mail:test [email]` | `mail-test` | Envoie un email de test via PHP `mail()` / `msmtp` vers Mailpit. |
| `framecourt help` | `-h`, `--help` | Affiche l'aide du CLI. |

---

## 📜 Scripts `npm` (`package.json`)

| Script | Commande | Rôle |
|---|---|---|
| `build:scss` | `sass ./public/style/Dev/styleDev.scss ./public/style/style.compiled.css` | Compile le SCSS vers CSS |
| `build:css` | `npx @tailwindcss/cli -i ./public/style/app.css -o ./public/style/style.css --minify` | Compile et minifie Tailwind CSS |
| `build:prod` | `npm run build:scss && npm run build:css` | Build complet de production |
| `build:scss:dev` | `sass --watch ...` | Watch SCSS en développement |
| `build:css:watch` | `npx @tailwindcss/cli ... --watch` | Watch Tailwind CSS en développement |
| `build:dev` | `npm run build:scss:dev & npm run build:css:watch` | Watch SCSS + Tailwind simultanés |
| `db:export:dev` | `mysqldump ... framecourt > ./database/dev.sql` | Export BDD local (schéma + données) |
| `db:export:prod` | `mysqldump ... --no-data framecourt > ./database/prod.sql` | Export BDD local (schéma seul) |
| `db:save` | `mysqldump ... framecourt > ./database/save.sql` | Sauvegarde locale |
| `export:global` | `npm run db:export:prod && npm run db:export:dev` | Exporte `prod.sql` et `dev.sql` |
| `update-project` | `powershell -ExecutionPolicy Bypass -File scripts/update-project.ps1` | Script de mise à jour du projet |

---

## 📦 Librairies et Dépendances

### Dépendances PHP (`composer.json`)
| Package | Version | Usage |
|---|---|---|
| `vlucas/phpdotenv` | `^5.6.3` | Gestion des variables d'environnement |
| `dompdf/dompdf` | `^3.1.4` | Génération de documents PDF |
| `fortawesome/font-awesome` | `^6.7.2` | Icônes Font Awesome (CSS local dans `vendor/`) |
| `simple-icons/simple-icons` | `^15.21.0` | Icônes SVG de marques |

**Autoloading PSR-4 configuré :** `Paulg0\FrameCourt\`, `Core\`, `App\`, `Global\`, `Standard\`, `Module_Global\`, `Module_Business\`.

### Dépendances JavaScript & CSS (`package.json`)
| Package | Version | Type | Usage |
|---|---|---|---|
| `apexcharts` | `^5.3.5` | `dependencies` | Graphiques interactifs (utilisé notamment dans `DevMode`) |
| `boxicons` | `^2.1.4` | `dependencies` | Pack d'icônes Boxicons (`css/boxicons.min.css` & `dist/boxicons.js`) |
| `crypto-js` | `^4.2.0` | `dependencies` | Utilitaires cryptographiques côté client |
| `flowbite` | `^3.1.2` | `dependencies` | Composants UI basés sur Tailwind CSS |
| `postcss-scss` | `^4.0.9` | `dependencies` | Parseur SCSS pour PostCSS |
| `saas` | `^1.0.0` | `dependencies` | Dépendance projet |
| `@tailwindcss/cli` | `^4.1.18` | `devDependencies` | CLI Tailwind CSS v4 |
| `tailwindcss` | `^4.1.18` | `devDependencies` | Framework CSS utilitaire |
| `autoprefixer` | `^10.4.23` | `devDependencies` | Préfixes vendeurs CSS automatiques |
| `postcss` | `^8.5.6` | `devDependencies` | Transformation CSS |
| `sass` | `^1.92.1` | `devDependencies` | Compilateur Dart Sass |
| **jQuery** *(CDN)* | `4.0.0` | CDN (`index.php`) | Manipulation DOM et appels AJAX |

---

## 🧪 Tests Unitaires, Benchmarks & Module `DevMode`

### Exécution en ligne de commande
```bash
php Test/run.php
# ou via Docker :
framecourt test
```

Le dossier `Test/` suit l'arborescence du projet :
- `Test/Core/` : `ConfigApiTest`, `ConfigDownloadTest`, `ConfigProtectTest`, `ConfigUserTest`, `DatabaseConnectionTest`, `GlobalCoreTest`, `RouterTest`
- `Test/Module/` : `ModuleBusinessTest`, `ModuleGlobalTest`
- `Test/Standard/` : `StandardFormatTest`, `StandardStatusCodeTest`
- `Test/PerformanceRunner.php` : Benchmarks AES-256-CBC / HMAC, latence MySQL PDO, sérialisation JSON, formatage et empreinte mémoire.
- `Test/Reports/` : Rapports JSON (`latest_tests.json`, `latest_perf.json`, `history_tests.json`, `history_perf.json`).

### Interface Graphique (`DevMode`)
Le module `Module/DevMode` propose une console web accessible via `DevMode_Default` avec 4 onglets :
1. **Tests Unitaires** : Graphiques ApexCharts (donut succès/échecs, durée par suite), détail des assertions par méthode.
2. **Performances & Benchmarks** : Score global `/100`, débit ops/sec, latence BDD et historique des exécutions.
3. **Système & Serveur** : Version PHP, statut OPcache, limites mémoire, version MySQL et extensions chargées.
4. **Audit Sécurité** : Contrôle des clés (`PROTECT_KEY`, `API_SECRET`), protections `.htaccess`, cookies de session et statut `DEBUG`.

---

## ⚙️ Variables d'environnement (`.env`)

| Variable | Description |
|---|---|
| `SITE_TITLE` | Titre affiché du site |
| `ERP_LINK` | URL de base de l'application ERP (ex: `https://framecourt.dev.local/ErpApp`) |
| `BASE_URL` | URL racine du projet |
| `AJAX_URL` | Préfixe des routes AJAX (`/ajax`) |
| `DOWNLOAD_URL` | Préfixe des routes de téléchargement sécurisé (`/download`) |
| `APP_NAME` | Nom de l'application |
| `DB_TYPE` | Pilote BDD (`mysql`) |
| `DB_HOST` | Hôte BDD (`127.0.0.1` en local, surchargé automatiquement à `db` dans Docker) |
| `DB_NAME` | Nom de la base de données (`framecourt`) |
| `DB_USER` / `DB_PASS` | Identifiants MySQL |
| `DB_PORT` | Port MySQL (optionnel) |
| `API_SECRET` | Clé secrète Bearer pour `ConfigAPI` |
| `PROTECT_KEY` | Clé de chiffrement AES-256-CBC / signature HMAC pour `ConfigProtect` |
| `DEBUG` | `1` (mode développement) ou `0` (mode production) |

---

## 🔒 Sécurité intégrée

- **Accès HTTP restreint** : `.htaccess` racine et par dossier bloquant les fichiers cachés (`.env`, `.git`), extensions sensibles (`.sql`, `.json`, `.md`, `.yml`, `.ps1`, `.sh`) et dossiers internes (`Core/`, `Data/`, `database/`, `cache/`, `scripts/`, `docker/`, `bin/`, `Test/`).
- **Chiffrement & Intégrité** : `ConfigProtect` utilise `AES-256-CBC` avec IV aléatoire (`random_bytes`), sérialisation JSON (sans `unserialize`) et signature `HMAC-SHA256` vérifiée par `hash_equals()`.
- **Sessions & Cookies** : `session_regenerate_id(true)` à la connexion, cookies `HttpOnly` et `SameSite=Lax`.
- **Base de données** : Requêtes préparées PDO (`ATTR_EMULATE_PREPARES => false`).
- **Téléchargements & Uploads** : Liens signés avec expiration (`ConfigDownload`) et validation par whitelist d'extensions/MIME + renommage aléatoire à l'upload.
