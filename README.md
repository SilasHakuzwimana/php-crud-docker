# PHP CRUD Docker

A minimal, fully containerized PHP CRUD (Create, Read, Update, Delete) application
built with **Apache**, **PHP 8.2**, and **MySQL 8**, orchestrated with **Docker Compose**.

This project is designed as a learning template — it shows how to wire a PHP web
server to a MySQL database using Docker, environment variables, bind mounts, and
named volumes, without installing anything on your host machine.

---

## 🧱 Stack

| Layer         | Technology                        |
| ------------- | --------------------------------- |
| Web server    | Apache 2.4 (via `php:8.2-apache`) |
| Runtime       | PHP 8.2 with `mysqli` extension   |
| Database      | MySQL 8.0                         |
| Orchestration | Docker Compose                    |

---

## 📁 Project Structure

```text
php-crud-docker/
├── Dockerfile
├── README.md
├── docker-compose.yml
└── src/
    ├── app/              # Application logic (config, database, controller, validation, ...)
    ├── init.sql          # Database schema + seed data (runs on first start)
    ├── public/           # Web root: index.php and static assets (css, js)
    └── views/            # Layout and partial templates
```

---

## 🚀 Getting Started

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) (v20.10+)
- [Docker Compose](https://docs.docker.com/compose/install/) (v2, bundled with Docker Desktop)

### Run the app

```bash
# Clone the repo
git clone https://github.com/SilasHakuzwimana/php-crud-docker.git
cd php-crud-docker

# Build and start in detached mode
docker compose up -d --build
```

Open <http://localhost:8081> in your browser.

> [!NOTE]
> If port `8081` is already in use, edit `docker-compose.yml` and change
> `"8081:80"` to any free host port (e.g. `"8082:80"`), then re-run
> `docker compose up -d`.

### Stop the app

```bash
docker compose down
```

### Stop and wipe database data

This also re-runs `init.sql` on the next start.

```bash
docker compose down -v
```

---

## ⚙️ Configuration

Database credentials and connection details are injected via environment
variables in `docker-compose.yml`:

| Variable  | Value          | Used by            |
| --------- | -------------- | ------------------ |
| `DB_HOST` | `db`           | `app/database.php` |
| `DB_USER` | `root`         | `app/database.php` |
| `DB_PASS` | `rootpassword` | `app/database.php` |
| `DB_NAME` | `crud_app`     | `app/database.php` |

> [!WARNING]
> These are development defaults. Never ship `rootpassword` to production —
> use Docker secrets or an `.env` file instead.

PHP reads them with `getenv('DB_HOST')`, etc. Because both services sit on the
same Compose network, `db` resolves to the MySQL container's hostname.

---

## 🗄️ Interacting with the Database

```bash
# Open an interactive MySQL shell
docker compose exec db mysql -uroot -prootpassword crud_app

# Run a single query
docker compose exec db mysql -uroot -prootpassword crud_app -e "SELECT * FROM users;"

# Import a SQL file from the host
docker compose exec -T db mysql -uroot -prootpassword crud_app < backup.sql
```

---

## 🐚 Interacting with the Web Container

```bash
# Open a shell in the PHP container
docker compose exec web bash

# Check installed PHP extensions
docker compose exec web php -m | grep mysqli

# Tail Apache error logs
docker compose exec web tail -f /var/log/apache2/error.log
```

---

## 🔁 How Data Persistence Works

- **Source code is bind-mounted** (`./src` → `/var/www/html`), so edits on your
  host appear instantly inside the container — no rebuild needed.
- **Database data lives in a named volume** (`db_data`), so it survives
  `docker compose down` and container restarts.
- **`init.sql` runs only once**, the first time the database volume is created.
  To re-run it: `docker compose down -v && docker compose up -d`.

---

## 🛠️ Common Issues

| Symptom                                | Cause                    | Fix                                                                                                     |
| -------------------------------------- | ------------------------ | ------------------------------------------------------------------------------------------------------- |
| `Bind for 0.0.0.0:8081 failed`         | Port taken on host       | Change the host port in `docker-compose.yml`, or run `docker compose down` to clear a stuck reservation |
| `Connection failed` on first page load | MySQL still initializing | Wait 5–10 s and refresh; check `docker compose logs db`                                                 |
| `Table 'users' doesn't exist`          | `init.sql` didn't run    | Ensure the volume was fresh: `docker compose down -v && docker compose up -d`                           |
| PHP can't connect to the DB            | Env vars not loaded      | Verify with `docker compose exec web env \| grep DB_`                                                   |

---

## 🧹 Cleanup

```bash
docker compose down -v                # stop + remove containers, network, volumes
docker image rm php-crud-docker-web   # remove the built image
```
