# Abroadigo Education — website

Plain PHP 8.2+, MySQL 8 / MariaDB 10.6+, vanilla JS (public), jQuery (admin only). No frameworks.
Full specification: `../PLAN.md`.

## Local development (Windows + Laragon)

1. Laragon is installed at `C:\laragon` (PHP 8.3, MySQL 8.4, Apache 2.4).
2. Start the servers: `powershell -File scripts\dev\start.ps1` → <http://localhost:8080> (admin: `/admin`).
   Stop Apache: `scripts\dev\stop.ps1`.
3. First install: copy `.env.example` to `.env`, then either open <http://localhost:8080/install>
   or run `php scripts/install.php`.
4. After changing CSS/JS: `php scripts/build_assets.php` (minifies + hashes into `public/assets/build/`).
5. New database migrations: add `database/migrations/NNN_name.sql`, then `php scripts/install.php --migrate`.

Without SMTP configured, emails (password resets, lead notifications) are written to
`storage/logs/mail-YYYY-MM-DD.log`.

## Structure

| Folder | What |
|---|---|
| `public/` | Web root: `index.php` front controller, `.htaccess`, assets, generated `media/` |
| `app/Core` | Router, DB, View, Request/Response, Session, CSRF, Auth, Settings, Migrator… |
| `app/Controllers` | `Site/` (public) and `Admin/` controllers |
| `app/Views` | `site/` and `admin/` PHP templates |
| `app/config` | config, routes, admin nav, field rules (PLAN 11.2), settings screens |
| `database/` | `migrations/*.sql` (run in order), `schema.sql` |
| `scripts/` | installer, asset build, dev server |
| `storage/` | originals, caches, logs — not web-accessible |

## Deploying

See `docs/DEPLOY.md`. Content and images are not in git: `scripts/dev/deploy-bundle.ps1` exports the database and media for the server.
