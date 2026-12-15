# Hostinger Shared Hosting Deployment Guide — Sushil Decor

This platform runs natively on **PHP 8.2+** and **MySQL / MariaDB** using PDO, Bootstrap 5, Vanilla JS, and Apache `.htaccess`—with zero Node.js, React, Docker, or VPS dependencies.

---

## 1. Hostinger Prerequisites

- **Hosting Plan:** Hostinger Shared / Business / Cloud Web Hosting (hPanel + Apache)
- **PHP Version:** PHP **8.2** or **8.3** (select in **hPanel → Advanced → PHP Configuration**)
- **Required PHP Extensions:** `pdo`, `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `curl`, `openssl`, `json`, `session` (enabled by default in Hostinger PHP 8.2+)
- **Database:** MySQL 8.0+ or MariaDB 10.6+
- **Apache Modules:** `mod_rewrite`, `mod_headers`, `mod_authz_core` (optional `mod_deflate`, `mod_expires`)
- **SSL Certificate:** Active Let's Encrypt or Hostinger SSL on target domain

---

## 2. Production Folder Structure (`public_html/`)

Upload the application files into your domain's web root (typically `/home/YOUR_HOSTINGER_USER/domains/yourdomain.com/public_html/`):

```text
public_html/
├── .htaccess                  # Security headers, HTTPS redirect, internal dir blocks, clean URLs & sitemap.xml
├── .env                       # Production secrets (chmod 600, blocked by .htaccess)
├── index.php                  # Public website entrypoints (about, events, services, gallery, contact, booking, privacy, terms)
├── sitemap.php / robots.txt
├── admin/                     # 19-module Super Admin Panel
├── company/                   # Private Partner Company Dashboard
├── api/                       # Authenticated notification & city APIs
├── assets/                    # CSS, JS, images
├── config/                    # Protected by .htaccess (RewriteRule ^(config|includes|database|cron|tests)/ - [F,L])
├── cron/                      # Protected by .htaccess; CLI + token-guarded HTTP runner
├── database/                  # SQL schema & migrations (protected by .htaccess)
├── includes/                  # Auth, security, service layer (protected by .htaccess)
└── uploads/                   # Writable media uploads with uploads/.htaccess blocking PHP/script execution
```

> **Note on Archive Packaging:** Exclude `.git/`, local `.env`, and `tests/` from your production upload zip (or delete `tests/` right after staging verification). Keep `uploads/.htaccess` intact.

---

## 3. Database Creation & Import

1. Open **hPanel → Databases → Management**.
2. Create a new MySQL database (e.g. `u123456789_sushil_decor`), a dedicated database user (e.g. `u123456789_sd_app`), and a strong password.
3. Grant the user standard **ALL PRIVILEGES** on that specific database only (least privilege — no global `CREATE DATABASE` needed).
4. Open **phpMyAdmin** for that database and verify collation is `utf8mb4_unicode_ci`.

---

## 4. Migration Order & Seed Data Handling

Import SQL files in **exact sequential order** via **phpMyAdmin → Import** (or `mysql` CLI):

1. `database/schema.sql` — creates all base tables (`utf8mb4_unicode_ci`), primary/foreign keys, and indexes.
2. `database/migrations/002_notifications_services_no_payment.sql` — ensures non-payment enums, `admin_notifications`, `company_notifications`, and extended `services` columns.
3. `database/migrations/003_performance_indexes.sql` — adds composite indexes on `leads`.
4. `database/migrations/004_company_portal_phase4.sql` — adds extended `companies` profile fields and `company_service_area_requests`.
5. `database/migrations/005_redesign_owner_cms.sql` — seeds CMS-editable `owner_*` founder story fields and social link keys (`INSERT IGNORE`).
6. `database/migrations/006_dynamic_services_seo.sql` — extends `services` for full Celebration Services SEO/FAQs/features/location management, adds `service_images`, and seeds the 13 Ahmedabad celebration services cleanly (`INSERT IGNORE`).
7. **Optional (`seed.sql`):** `database/seed.sql` inserts initial cities, membership plans, event categories, designs, services, hero slides, gallery images, SEO metadata, website CMS settings, and the default disabled `whatsapp_settings` row.
   - **No Default Accounts Seeded:** `seed.sql` intentionally does **not** create any default `admin_users` or demo `companies` login records. Create your first Super Admin account manually using Section 9 below. Never import `seed.sql` over an existing populated production database without reviewing conflicts.

---

## 5. Production `.env` Configuration

1. Copy `.env.example` to `.env` inside `public_html/.env` (never commit `.env`).
2. Generate two fresh 64-character hex secrets using PHP CLI or SSH:
   ```bash
   php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
   ```
3. Configure `.env` with **production-only values**:
   ```ini
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com
   APP_TIMEZONE=Asia/Kolkata
   APP_KEY=REPLACE_WITH_64_CHAR_HEX_FROM_RANDOM_BYTES

   DB_HOST=localhost
   DB_PORT=3306
   DB_NAME=u123456789_sushil_decor
   DB_USER=u123456789_sd_app
   DB_PASS=REPLACE_WITH_STRONG_DB_PASSWORD
   DB_CHARSET=utf8mb4

   GEOCODE_PROVIDER=nominatim
   GEOCODE_USER_AGENT="SushilDecorPlatform/1.0 (concierge@yourdomain.com)"
   GOOGLE_MAPS_API_KEY=

   CRON_SECRET_TOKEN=REPLACE_WITH_64_CHAR_HEX_FROM_RANDOM_BYTES
   ```

---

## 6. Domain & SSL Setup

1. Point your domain DNS (`A` record or nameservers) to Hostinger and install SSL under **hPanel → Security → SSL**.
2. Once HTTPS loads cleanly, edit `public_html/.htaccess` and uncomment lines 11–12:
   ```apache
   RewriteCond %{HTTPS} !=on
   RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```
   *(If behind Cloudflare Flexible/Proxy SSL where `%{HTTPS}` is off at origin, use `RewriteCond %{HTTP:X-Forwarded-Proto} !https` instead of `%{HTTPS} !=on` to avoid redirect loops.)*
3. Confirm `APP_URL` in `.env` uses `https://yourdomain.com` with no trailing slash.

---

## 7. File & Folder Permissions

Verify via SSH or **hPanel File Manager**:

| Target | Recommended Mode | Notes |
| --- | --- | --- |
| Directories (`public_html/`, `admin/`, `company/`, `uploads/`, etc.) | `0755` | Writable by owner only; executable traversal |
| Standard `.php`, `.css`, `.js`, `.htaccess` files | `0644` | Readable by Apache |
| `.env` | `0600` (or `0640`) | Owner read/write only; never world-readable |
| `uploads/hero/`, `events/`, `designs/`, `gallery/`, `services/`, `companies/`, `inquiries/`, `videos/` | `0755` | Must be writable by PHP-FPM/Apache user; keep `uploads/.htaccess` |

---

## 8. Cron Job Configuration (60-Minute Lead SLA Engine)

1. Open **hPanel → Advanced → Cron Jobs**.
2. Select **Custom** schedule every **5 minutes**:
   ```text
   */5 * * * *
   ```
3. Set the PHP CLI command using your exact Hostinger account path:
   ```bash
   /usr/bin/php /home/YOUR_HOSTINGER_USER/domains/yourdomain.com/public_html/cron/process_leads.php
   ```
   *(Optional HTTP fallback only if CLI cron is unavailable: `curl -fsS "https://yourdomain.com/cron/process_leads.php?token=YOUR_CRON_SECRET_TOKEN" > /dev/null`)*
4. **Behavior Verified:** Marks expired `pending` partner assignments as `expired`, escalates overdue leads to `sla_expired`, and sends a Super Admin `sla_timeout` notification **without** auto-broadcasting generalized leads. Safe and idempotent across repeated runs.

---

## 9. Creating the First Super Admin Account (No Default Password)

No default administrator password exists in source code or `database/seed.sql`. Create your first `super_admin` user securely using one of the two methods below right after importing the schema:

### Option A — Hostinger SSH / PHP CLI (Recommended)
Run this interactive command on the server (reads inputs interactively without storing the password in shell history or source files):

```bash
php -r '
require "/home/YOUR_HOSTINGER_USER/domains/yourdomain.com/public_html/config/database.php";
$name  = readline("Full Name: ");
$email = strtolower(trim(readline("Admin Email: ")));
$pass  = readline("Strong Password (min 12 chars): ");
if (strlen($pass) < 12) { exit("Password too short.\n"); }
$stmt = db()->prepare("INSERT INTO admin_users (full_name, email, password_hash, role, status) VALUES (?, ?, ?, \"super_admin\", \"active\")");
$stmt->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
echo "Super Admin created cleanly.\n";
'
```

### Option B — Local Hash Generation + Hostinger phpMyAdmin (If SSH Is Disabled)
1. On your local machine (with PHP 8.2+), generate a bcrypt hash for your chosen strong password without committing it anywhere:
   ```bash
   php -r 'echo password_hash(readline("Password: "), PASSWORD_DEFAULT) . PHP_EOL;'
   ```
2. Open **hPanel → Databases → phpMyAdmin → SQL** and insert your `super_admin` record using that generated hash:
   ```sql
   INSERT INTO `admin_users` (`full_name`, `email`, `password_hash`, `role`, `status`)
   VALUES ('Your Full Name', 'you@yourdomain.com', 'PASTE_GENERATED_BCRYPT_HASH_HERE', 'super_admin', 'active');
   ```

3. Log in at `https://yourdomain.com/admin/login.php`, then create any additional staff accounts (`operations_manager`, `content_editor`, `support`) under **Admin Users** (`admin/users/index.php`). Partner studios register via `/company/register.php` and require Super Admin activation in **Companies** (`admin/companies/index.php`).

---

## 10. Centralized WhatsApp Cloud API Setup

1. Log in as Super Admin and open **Admin → WhatsApp Management** (`admin/whatsapp/index.php`).
2. Enter your Meta WhatsApp Business Cloud API values:
   - **Phone Number ID**
   - **Business Account ID**
   - **Permanent System Access Token** (stored encrypted/hidden in `whatsapp_settings`; never echoed in HTML)
   - **Admin Alert Numbers** (comma-separated E.164, e.g. `+9198XXXXXXXX`)
   - Approved template names (`template_lead_assigned`, `template_sla_alert`)
3. Enable **Live WhatsApp Dispatch** and click **Test Template Dispatch** targeting an authorized test number.
4. Confirm `whatsapp_message_logs` records HTTP `2xx` + `provider_message_id` (`status = sent`).

---

## 11. Backup & Restore Procedure

### Before Any Migration or Release
1. **Database Backup:**
   - **hPanel → Files → Backups** or `mysqldump`:
     ```bash
     mysqldump -h localhost -u u123456789_sd_app -p u123456789_sushil_decor > sushil_decor_backup_$(date +%F_%H%M).sql
     ```
2. **Files & Uploads Backup:**
   ```bash
   tar -czf sushil_decor_files_$(date +%F).tar.gz -C /home/YOUR_HOSTINGER_USER/domains/yourdomain.com public_html
   ```

### Restore Procedure
1. Restore database dump via phpMyAdmin **Import** or CLI:
   ```bash
   mysql -h localhost -u u123456789_sd_app -p u123456789_sushil_decor < sushil_decor_backup_YYYY-MM-DD_HHMM.sql
   ```
2. Extract previous `public_html` archive and verify `.env` + `uploads/` permissions.

---

## 12. Post-Deployment Smoke Tests

Run immediately on staging/production after upload:

1. **Apache Security Denials (Expect `HTTP 403`):**
   - `https://yourdomain.com/.env` -> `403`
   - `https://yourdomain.com/.env.example` -> `403`
   - `https://yourdomain.com/config/database.php` -> `403`
   - `https://yourdomain.com/database/schema.sql` -> `403`
   - `https://yourdomain.com/includes/functions.php` -> `403`
   - `https://yourdomain.com/cron/process_leads.php` (without token) -> `403`
   - Upload a harmless `.php` test probe manually if testing `uploads/` directly -> must return `403` and NOT execute; delete probe immediately.
2. **Public Routes & SEO (`HTTP 200`):**
   - `/` (Homepage), `/events.php`, `/services.php`, `/gallery.php`, `/about.php`, `/contact.php`, `/booking.php`, `/privacy-policy.php`, `/terms.php`.
   - `https://yourdomain.com/sitemap.xml` returns valid XML (`Content-Type: application/xml`).
   - `https://yourdomain.com/robots.txt` returns `200`.
   - `http://yourdomain.com/` redirects `301` to `https://yourdomain.com/`.
3. **E2E Workflows (with non-production test data, cleaned up afterward):**
   - Submit inquiry on `/contact.php` -> verify Lead + Admin notification.
   - Submit booking request on `/booking.php` -> verify `pending` status + non-confirmation notice.
   - Assign Platinum lead to test partners -> accept via Partner portal -> verify exclusive winner & Admin notification.
4. **Browser Responsive Check:** Test at `1440×900`, `1280×800`, `768×1024`, and `390×844` across public site, Admin sidebar/tables, and Partner dashboard with DevTools Console open (zero JS errors, zero horizontal overflow).

---

## 13. Troubleshooting Common Hostinger Errors

| Symptom | Likely Cause | Fix |
| --- | --- | --- |
| `500 Internal Server Error` | Invalid `.htaccess` directive or `Options` restriction | Comment `Options -MultiViews` if disallowed by host; inspect **hPanel → Error Logs**. |
| `Unable to connect to database service.` | Wrong `DB_HOST`, `DB_NAME`, `DB_USER`, or `DB_PASS` in `.env` | Verify exact `u..._` prefix names in **hPanel → Databases**; try `localhost` vs `127.0.0.1`. |
| `404` on `/sitemap.xml` or `/events/slug` | `mod_rewrite` disabled or `.htaccess` missing in `public_html/` | Verify hidden dotfiles were extracted; confirm `RewriteEngine On` in `.htaccess`. |
| Image upload fails (`Failed to create upload directory` / write error) | `uploads/` ownership or permission issue | Set `uploads/` and all subfolders to `0755` (`chmod -R 755 uploads`). |
| Redirect loop after enabling HTTPS rule | Cloudflare / proxy SSL terminating HTTPS before Apache | Replace `RewriteCond %{HTTPS} !=on` with `RewriteCond %{HTTP:X-Forwarded-Proto} !https`. |
| Cron runs without DB access or wrong PHP version | Hostinger default `php` binary is older than PHP 8.2 | Specify exact versioned binary in hPanel (e.g. `/usr/bin/php82` or `/opt/alt/php82/usr/bin/php`). |

---

## 14. Rollback Procedure

1. Temporarily block external writes (or put a static `503` maintenance notice in `.htaccess` if mid-migration).
2. Restore the previous verified `public_html` tarball (`tar -xzf sushil_decor_files_...tar.gz`).
3. If any schema/data change ran, restore the pre-deployment SQL backup taken in Section 11.
4. Verify `/`, `/admin/login.php`, and `/company/login.php` return `HTTP 200` and remove the maintenance rule.
