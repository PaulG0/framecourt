# FrameCourt

Progiciel web & framework SaaS modulaire en PHP 8 / JavaScript ES6, doté d'un environnement Docker autonome, d'un outil CLI dédié (`framecourt`), d'une suite de tests unitaires & benchmarks (`Test/`) et d'un tableau de bord développeur (`Module/DevMode`).

---

## 📁 Architecture du projet

```text
framecourt/
├── bin/                   # CLI framecourt (init, doctor, start, stop, dev, prod, db:export, test, mail:test...)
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
├── package.json           # Dépendances et configuration du build CSS/SCSS & BrowserSync
└── composer.json          # Autoload PSR-4 et dépendances PHP
```

---

## 🚀 Installation & Démarrage rapide

### Prérequis
- **PHP** `>= 8.1` (CLI accessible dans le `PATH`)
- **Docker** & **Docker Compose** (v2+)
- **Node.js** & **npm**

### 1. Initialisation complète du projet (première installation)
Depuis la racine du projet :

```bash
# Mode développement (ajoute framecourt au PATH, configure .env, monte Docker, installe Composer/NPM, initialise la BDD et compile les assets)
./bin/framecourt init -dev

# Ou en mode production
./bin/framecourt init -prod
```

> Une fois `init` exécuté, la commande `framecourt` est disponible globalement dans votre terminal (Windows CMD/PowerShell, Linux, macOS, Git Bash).

### 2. Démarrer le projet au quotidien

```bash
# Démarrage standard (conteneurs Docker en arrière-plan)
framecourt start

# Démarrage développement avec Live Reload complet (SCSS + Tailwind CSS + rechargement navigateur PHP/JS/HTML)
framecourt start -dev
```

### URLs & Services disponibles

| Service | URL / Adresse | Identifiants / Détails |
|---|---|---|
| **Application (HTTP)** | `http://framecourt.dev.local` | Apache 2 + PHP 8.3 |
| **Application (HTTPS)** | `https://framecourt.dev.local` | Certificat SSL auto-signé (mkcert / snakeoil) |
| **Live Reload (mode `-dev`)** | `http://localhost:3000` | Proxy BrowserSync connecté à `https://framecourt.dev.local` |
| **Mailpit (Boîte mail test)** | `http://localhost:8025` | SMTP interne sur `mailpit:1025` |
| **phpMyAdmin** | `http://localhost:8081` | Serveur `db`, user `admin` / `admin` |
| **MySQL 8.0 (accès PC)** | `127.0.0.1:3307` | Base `framecourt`, user `admin` / `admin`, root `root` |
| **DNS local (Dnsmasq)** | `127.0.0.1:53` | Résout `framecourt.dev.local` et `*.dev.local` -> `127.0.0.1` |

---

## 🛠️ Commandes CLI `framecourt`

### Initialisation & Diagnostic
| Commande | Alias | Description |
|---|---|---|
| `framecourt init -dev` | `framecourt init` | Vérifie les prérequis, ajoute le CLI au `PATH`, configure `.env` (`DEBUG=1`, `DB_HOST=db`), construit et démarre Docker, installe Composer & npm, importe `database/dev.sql` et compile les assets. |
| `framecourt init -prod` | — | Initialise l'environnement complet configuré pour la production (`DEBUG=0`, `database/prod.sql`, build minifié). |
| `framecourt doctor` | `check` | Vérifie que PHP (`>= 8.1` + extensions), Docker, Docker Compose v2, le démon Docker, Node.js et npm sont installés et actifs. |

### Cycle de vie Docker & Live Reload
| Commande | Alias | Description |
|---|---|---|
| `framecourt start` | `up` | Démarre les conteneurs Docker (`web`, `db`, `dns`, `mailpit`, `phpmyadmin`) en arrière-plan. |
| `framecourt start -dev` | `up -dev` | Active `DEBUG=1`, vide les caches CSS/JS, démarre Docker et lance le watch SCSS + Tailwind CSS + BrowserSync (rechargement auto sur PHP, JS, HTML, CSS). |
| `framecourt stop` | `down` | Arrête et supprime les conteneurs Docker du projet. |
| `framecourt restart` | — | Redémarre l'ensemble des conteneurs Docker. |
| `framecourt status` | `ps` | Affiche l'état et les ports des conteneurs Docker. |
| `framecourt logs [service]` | — | Affiche les logs en temps réel (tous les services ou un service ciblé : `web`, `db`, `dns`, `mailpit`, `phpmyadmin`). |
| `framecourt shell [service]` | `bash` | Ouvre un terminal interactif (`bash` ou `sh`) dans le conteneur ciblé (défaut : `web`). |

### Environnement & Build Assets
| Commande | Alias | Description |
|---|---|---|
| `framecourt dev` | — | Passe le projet en mode développement (`DEBUG=1` dans `.env`). |
| `framecourt prod` | — | Passe le projet en mode production (`DEBUG=0` dans `.env`) et compile/minifie les assets CSS/SCSS. |
| `framecourt build` | — | Compile les fichiers SCSS (`styleDev.scss`) et génère le bundle Tailwind CSS minifié (`style.css`). |

### Base de données
| Commande | Alias | Description |
|---|---|---|
| `framecourt db:export [type]` | `db-export` | Exporte la base MySQL via `framecourt-db` (`dev` -> `database/dev.sql`, `prod` -> `database/prod.sql` sans données, `save` -> `database/save.sql`, ou `all` par défaut). |
| `framecourt db:import [fichier]` | `db-import` | Importe un fichier `.sql` dans la base `framecourt` (défaut : `database/dev.sql`). |

### Tests, Mail & Aide
| Commande | Alias | Description |
|---|---|---|
| `framecourt test` | — | Exécute la suite de tests unitaires et benchmarks (`Test/run.php`, dans le conteneur `framecourt-web` s'il est actif ou en local). |
| `framecourt mail:test [email]` | `mail-test` | Envoie un email de test depuis `framecourt-web` vers Mailpit (`http://localhost:8025`, défaut : `test@framecourt.dev.local`). |
| `framecourt help` | `-h`, `--help` | Affiche la liste complète des commandes et options disponibles. |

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
| `browser-sync` | `^3.0.4` | `devDependencies` | Serveur proxy & rechargement automatique (`framecourt start -dev`) |
| `concurrently` | `^9.1.2` | `devDependencies` | Exécution parallèle des watchers SCSS, Tailwind et BrowserSync |
| **jQuery** *(CDN)* | `4.0.0` | CDN (`index.php`) | Manipulation DOM et appels AJAX |

---

## 🧪 Tests Unitaires, Benchmarks & Module `DevMode`

L'exécution se fait via `framecourt test`. Le dossier `Test/` suit l'arborescence du projet :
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
| `DB_HOST` | Hôte BDD (`db` dans Docker, configuré automatiquement par `framecourt init`) |
| `DB_NAME` | Nom de la base de données (`framecourt`) |
| `DB_USER` / `DB_PASS` | Identifiants MySQL |
| `DB_PORT` | Port MySQL (`3306` interne Docker) |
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