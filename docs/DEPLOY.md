# Deploying Abroadigo Education

Plain PHP + MySQL. Works on any cPanel / LiteSpeed / Apache host with PHP 8.2+ and MySQL 8 (or MariaDB 10.6+).

The code is in git. The **content and images are not**: they live in the database and in two media folders.
So a deploy = code from git + the database export + the media zip.

## 1. Make the bundle (on the Windows PC)

```
powershell -File scripts\dev\deploy-bundle.ps1
```

It writes two files into `storage\deploy\`:

| File | What it holds |
|---|---|
| `abroadigo-db-YYYY-MM-DD.sql` | All content and settings, media records, migrations. Local logs, test leads and sessions are left empty. |
| `abroadigo-media-YYYY-MM-DD.zip` | `public/media` (the images the site serves) and `storage/originals` (needed to re-crop in the admin) |

Run it again whenever you change content locally before a deploy.

## 2. Server requirements

- PHP **8.2 or newer** with: `pdo_mysql`, `gd` (with WebP; AVIF optional), `fileinfo`, `mbstring`, `intl`, `openssl`, `zip`, `curl`, `xmlwriter`. OPcache on.
- MySQL 8 / MariaDB 10.6+, database with `utf8mb4_unicode_ci`.
- HTTPS certificate (cPanel AutoSSL / Let's Encrypt). The site redirects to HTTPS by itself on real domains.

## 3. Upload

1. Upload the whole `website` folder (everything from git, plus `storage/` and `public/`).
2. Point the domain's **document root to `website/public`** (cPanel → Domains → Document root). Nothing outside `public/` may be web-visible.
3. Unzip the media zip so you get `website/public/media/...` and `website/storage/originals/...`.
4. Make these writable by PHP (755 folders / 644 files is usually enough on cPanel):
   `storage/` (all subfolders), `public/media/`, `public/files/`, `public/assets/build/`.

## 4. Database

1. cPanel → MySQL Databases: create a database and a user, give the user all privileges on it.
2. phpMyAdmin → that database → Import → choose `abroadigo-db-YYYY-MM-DD.sql`.

## 5. `.env` (in `website/`)

Copy `.env.example` to `.env` and set:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://www.your-domain.com     # exact live address, no trailing slash
APP_KEY=                                 # copy from the local .env (keeps sessions/tokens compatible) or run the installer
ADMIN_PATH=your-secret-word              # not "admin": e.g. abg-office-2027
DB_HOST=localhost
DB_NAME=...
DB_USER=...
DB_PASS=...
```

## 6. Build assets and run new migrations (SSH or cPanel Terminal)

```
cd website
php scripts/build_assets.php
php scripts/install.php --migrate        # safe: only runs migrations the database has not seen
```

No SSH? Build assets locally (`php scripts/build_assets.php`) and upload `public/assets/build/` too.

## 7. First login and settings

1. Open `https://your-domain/ADMIN_PATH` and sign in.
2. **Change the admin password** straight away (or run `php scripts/set_admin_password.php`).
3. Admin → **System Health**: every check should be green (PHP, extensions, storage writable, HTTPS).
4. Admin → **Settings**:
   - *Contact & WhatsApp*: confirm number, email, address, office hours.
   - *Email / SMTP*: enter the mailbox details so lead notifications are emailed (until then they are written to `storage/logs/mail-*.log`).
   - *Social*: replace the four `#` placeholders with real profile links (or remove rows).
   - *SEO defaults*: default share image, Google Search Console code.
5. Admin → **System Health → Clear cache**.

## 8. Before you announce the site

- Replace placeholder content marked **[DUMMY]** (admin shows it; the site hides the tag): study-level durations and entry requirements, blog posts, notices, FAQ answers.
- **Reviews**: the four "Sample review" cards are placeholders. Upload real Abroadigo review images in Pages → Home → Student reviews (About and Contact reuse them).
- **Privacy Policy / Terms of Use / Disclaimer** pages have only a title: add the text (Pages → each page → add a Rich text section).
- University facts (type, year, intakes, overview) were researched from public sources in Dec 2026: confirm them.
- Send a test consultation from the live site and check it arrives in **Leads** and by email.

## 9. After launch

- Google Search Console: add the domain and submit `https://your-domain/sitemap.xml`.
- The sitemap and robots.txt update by themselves as content changes.
- Admin → **SEO Tools → Not found** shows broken addresses visitors try; redirect them to the right page.
- Back up regularly: cPanel backup of the database and `public/media` + `storage/originals`.
