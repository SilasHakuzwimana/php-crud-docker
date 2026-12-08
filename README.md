# PHP CRUD Docker

[![Live Demo](https://img.shields.io/badge/demo-live-brightgreen?style=for-the-badge&logo=render&logoColor=white)](https://php-crud-docker-aitw.onrender.com/)
![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Apache](https://img.shields.io/badge/Apache-2.4-D22128?style=for-the-badge&logo=apache&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=for-the-badge&logo=docker&logoColor=white)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow?style=for-the-badge)](LICENSE)

A containerized PHP CRUD application with a hardened Apache image. In production it runs on **Render** against a hosted **MySQL 8.0** database on **FreeDB.tech**, connected over SSL.

**🔗 Live:** [https://php-crud-docker-aitw.onrender.com/](https://php-crud-docker-aitw.onrender.com/)

> [!NOTE]
> The live demo runs on Render's free tier. The first request after a period of inactivity can take 30–60 seconds while the container wakes up.

---

## 📖 Table of Contents

- [Project Overview](#-project-overview)
- [Tech Stack](#️-tech-stack)
- [Architecture &amp; Security](#-architecture--security)
- [Project Structure](#-project-structure)
- [Local Development Setup](#-local-development-setup)
- [Environment Variables](#️-environment-variables)
- [Production Deployment](#-production-deployment)
- [Troubleshooting](#-troubleshooting)
- [License](#-license)

---

## 🧭 Project Overview

This is a user management app (Create, Read, Update, Delete) written in plain PHP with no framework. It covers the parts of a production setup that small PHP projects often leave out:

- **One Docker image for every environment.** The same `Dockerfile` runs locally with Docker Compose and in production on Render.
- **Config comes from the environment.** Every database setting is read from environment variables, so nothing is hardcoded.
- **The web root is isolated.** Only `public/` is reachable over HTTP. Application code, templates and the SQL schema are not.
- **The database connection is encrypted.** It uses TLS to a third-party MySQL host.

### Application features

- Create, list, edit and delete users
- Server-side pagination (page sizes of 5 to 25)
- Input validation with flash messages
- CSRF tokens on every form that changes data
- Prepared statements for every query, and HTML-escaped output

---

## 🛠️ Tech Stack

| Layer          | Technology                                                 |
| -------------- | ---------------------------------------------------------- |
| Web server     | Apache 2.4 (from the `php:8.2-apache` base image)        |
| Backend        | PHP 8.2 with the `mysqli` extension                      |
| Database       | MySQL 8.0 (FreeDB.tech in production, a container locally) |
| Infrastructure | Docker and Docker Compose                                  |
| Hosting        | Render (free tier, Docker runtime)                         |

---

## 🔐 Architecture & Security

```text
                 ┌──────────────────────── Docker container ───────────────────────┐
                 │                                                                 │
  Browser ──────▶│  Apache 2.4  ──▶  /var/www/html/public  (DocumentRoot)          │
   HTTPS         │  mod_rewrite        ├── index.php   ◀── front controller        │
  (Render edge)  │                     ├── .htaccess                               │
                 │                     └── assets/                                 │
                 │                                                                 │
                 │                     /var/www/html/app    ✗ not reachable by HTTP │
                 │                     /var/www/html/views  ✗ not reachable by HTTP │
                 │                     /var/www/html/init.sql ✗ not reachable       │
                 │                            │                                    │
                 └────────────────────────────┼────────────────────────────────────┘
                                              │  mysqli over TLS
                                              ▼
                                   FreeDB.tech (MySQL 8.0)
```

### 1. DocumentRoot isolation

Apache serves files **only** from `/var/www/html/public`. The `Dockerfile` replaces the default vhost with one that sets this DocumentRoot explicitly:

```apache
<VirtualHost *:80>
    DocumentRoot /var/www/html/public
    <Directory /var/www/html/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

`app/`, `views/` and `init.sql` live **one level above** the web root, so no URL maps to them. A misconfigured PHP handler cannot leak source code, and nobody can download the database schema. `index.php` loads the application with `require` from outside the public folder.

### 2. Front-controller routing

`mod_rewrite` is enabled, and `public/.htaccess` sends every request that does not match a real file or directory to `index.php`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

This gives clean URLs and a single entry point. Static files in `assets/` are still served directly by Apache.

### 3. Apache and PHP hardening

| Setting                 | Effect                                                             |
| ----------------------- | ------------------------------------------------------------------ |
| `ServerTokens Prod`   | The `Server` header shows only `Apache`, with no version or OS |
| `ServerSignature Off` | Error pages carry no server version footer                         |
| `expose_php = Off`    | Removes the `X-Powered-By: PHP/x.y.z` header                     |
| `Options -Indexes`    | Directory listings are disabled                                    |
| `display_errors = 0`  | PHP errors are logged, not shown in the browser                    |

### 4. Encrypted database connection (FreeDB SSL workaround)

FreeDB requires SSL. Its server certificate, however, is a **self-signed `Auto_Generated_CA_Certificate`** whose Common Name does not match the database hostname. With full verification on, the TLS handshake fails before the app can connect.

`src/app/database.php` handles this as follows:

```php
$conn = mysqli_init();

if ($useSsl) {
    $conn->ssl_set(null, null, __DIR__ . '/ca.pem', null, null);
}

$flags = $useSsl ? MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT : 0;
$conn->real_connect($host, $user, $pass, $name, $port, null, $flags);
```

- **Traffic is still encrypted with TLS.** Credentials and query data never cross the network in plaintext.
- **Only the strict hostname/CN check is skipped**, because the provider's certificate cannot pass it.
- The behaviour is **opt-in** through `DB_USE_SSL`. The local Compose database runs with SSL off.

> [!IMPORTANT]
> This is a deliberate trade-off for a provider-issued certificate you cannot control. If you move to a database host with a properly issued certificate (AWS RDS, PlanetScale, Aiven and so on), put that provider's CA in `ca.pem` and remove `MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT` to get full verification back.

---

## 📂 Project Structure

```text
php-crud-docker/
├── Dockerfile              # Hardened php:8.2-apache image (vhost, rewrite, security headers)
├── docker-compose.yml      # Local stack: web container + optional MySQL 8.0 container
├── .env.example            # Template for environment variables
├── LICENSE
└── src/
    ├── app/                # Application logic (NOT web-accessible)
    │   ├── bootstrap.php   #   Loads app modules, .env fallback, error settings
    │   ├── config.php      #   App constants (paths, validation limits, pagination)
    │   ├── controller.php  #   Handles create / update / delete actions
    │   ├── database.php    #   mysqli connection with optional SSL
    │   ├── users.php       #   User queries (prepared statements)
    │   ├── validation.php  #   Input validation
    │   ├── pagination.php  #   Pagination helpers
    │   ├── helpers.php     #   Escaping, rendering, flash, CSRF, redirects
    │   └── ca.pem          #   CA certificate for the FreeDB SSL connection
    ├── views/              # Layout and partial templates (NOT web-accessible)
    ├── init.sql            # Schema + seed data (NOT web-accessible)
    └── public/             # ← DocumentRoot: the ONLY web-accessible folder
        ├── index.php       #   Front controller
        ├── .htaccess       #   mod_rewrite routing rules
        └── assets/         #   CSS and JavaScript
```

---

## 💻 Local Development Setup

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) 20.10 or newer
- [Docker Compose v2](https://docs.docker.com/compose/install/) (included with Docker Desktop)

### 1. Clone the repository

```bash
git clone https://github.com/SilasHakuzwimana/php-crud-docker.git
cd php-crud-docker
```

### 2. Configure the environment

```bash
cp .env.example .env
```

To use the **bundled local MySQL container**, keep these values:

```dotenv
DB_HOST=db
DB_PORT=3306
DB_USERNAME=root
DB_PASSWORD=rootpassword
DB_DATABASE=crud_app
DB_USE_SSL=false
```

To use a **remote database** such as FreeDB, set its host and credentials and turn SSL on:

```dotenv
DB_HOST=sql.freedb.tech
DB_PORT=3306
DB_USERNAME=your_freedb_user
DB_PASSWORD=your_freedb_password
DB_DATABASE=your_freedb_database
DB_USE_SSL=true
```

> [!WARNING]
> `.env` is listed in `.gitignore`. Never commit real credentials.

### 3. Build and run

```bash
docker compose up -d --build
```

Open **[http://localhost:8081](http://localhost:8081)**.

On first start, the local MySQL container runs `src/init.sql` to create the `users` table and seed it. Because `./src` is bind-mounted into the web container, PHP edits show up right away without a rebuild.

### Useful commands

```bash
docker compose logs -f web                                  # Follow Apache/PHP logs
docker compose exec web env | grep DB_                      # Check which DB settings the app sees
docker compose exec db mysql -uroot -prootpassword crud_app # Open a MySQL shell (local DB)
docker compose down                                         # Stop the stack
docker compose down -v                                      # Stop and wipe the DB volume (init.sql runs again)
```

> [!TIP]
> If port `8081` is already in use, change `"8081:80"` in `docker-compose.yml` to another free port.

---

## ⚙️ Environment Variables

| Variable        | Description                                   | Local default    |
| --------------- | --------------------------------------------- | ---------------- |
| `DB_HOST`     | Database hostname                             | `db`           |
| `DB_PORT`     | Database port                                 | `3306`         |
| `DB_USERNAME` | Database user                                 | `root`         |
| `DB_PASSWORD` | Database password                             | `rootpassword` |
| `DB_DATABASE` | Database (schema) name                        | `crud_app`     |
| `DB_USE_SSL`  | `true` to connect over TLS using `ca.pem` | `false`        |

Docker Compose reads these from `.env` and passes them to the container. PHP reads them with `getenv()`.

---

## 🚀 Production Deployment

The live app runs on **Render** as a **Docker web service**:

1. Render builds the image straight from the repository's `Dockerfile`. There is no separate build pipeline, and production runs the same hardened image as local development.
2. The application source is **copied into the image** (`COPY src/ /var/www/html/`), so the production container does not depend on bind mounts.
3. The six `DB_*` variables are set in Render's **Environment** settings, with `DB_USE_SSL=true`, and point at the FreeDB.tech database.
4. Render terminates HTTPS at its edge and forwards traffic to Apache on port 80 inside the container.
5. Every push to `main` triggers an automatic redeploy.

> [!NOTE]
> The `db` service in `docker-compose.yml` is for local development only. Production uses the external FreeDB database. Run `src/init.sql` against it once to create the `users` table.

---

## 🧰 Troubleshooting

<details>
<summary><strong>SSL error: <code>certificate verify failed</code> / hostname mismatch when connecting to FreeDB</strong></summary>

<br>

FreeDB serves a self-signed `Auto_Generated_CA_Certificate` whose CN does not match `sql.freedb.tech`. Check that:

- `DB_USE_SSL=true` is set, which turns on `MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT`
- `src/app/ca.pem` exists. The app throws `CA certificate not found` if it is missing.

The connection stays encrypted; only the CN check is skipped. See [Encrypted database connection](#4-encrypted-database-connection-freedb-ssl-workaround).

</details>

<details>
<summary><strong>Warning about <code>mysqlSampleDb</code>, or the app ignores your DB credentials</strong></summary>

<br>

This happens with an **old `.env` file** from an earlier version of the project. That file used different variable names (`DB_USER`, `DB_PASS`, `DB_NAME`) and an unused `mysqlSampleDb` entry. The app now reads only the names in [Environment Variables](#️-environment-variables). Any variable it does not recognise is ignored, and the app falls back to defaults.

Fix: recreate the file from the template and fill in your values again.

```bash
cp .env.example .env
docker compose up -d --force-recreate
```

Then run `docker compose exec web env | grep DB_` to confirm the container sees the right values.

</details>

<details>
<summary><strong><code>Connection refused</code> on first load (local)</strong></summary>

<br>

The MySQL container is still starting up. Wait 10–20 seconds and refresh, or watch `docker compose logs -f db` until you see `ready for connections`.

</details>

<details>
<summary><strong><code>Table 'users' doesn't exist</code></strong></summary>

<br>

- **Local:** `init.sql` runs only when the volume is created for the first time. Reset it with `docker compose down -v && docker compose up -d`.
- **Remote (FreeDB):** import `src/init.sql` into your FreeDB database by hand.

</details>

<details>
<summary><strong>404 on every route except <code>/</code></strong></summary>

<br>

`mod_rewrite` is not active, or `.htaccess` is being ignored. Rebuild the image with `docker compose up -d --build` so the `a2enmod rewrite` and `AllowOverride All` steps take effect.

</details>

<details>
<summary><strong>Live demo is slow to respond</strong></summary>

<br>

Render free-tier services sleep when idle. The first request wakes the container, which takes 30–60 seconds. Requests after that are fast.

</details>

---

## 📄 License

Released under the [MIT License](LICENSE).

---

<p align="center">
  Built by <a href="https://github.com/SilasHakuzwimana">Silas Hakuzwimana</a>
</p>
