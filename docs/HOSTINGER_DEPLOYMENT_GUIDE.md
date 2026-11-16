# CashBook One — Hostinger Business Shared Hosting Deployment Guide

This guide details the complete production deployment procedure for the **CashBook One** unified Laravel Backend on **Hostinger Business Shared Hosting** (cPanel/hPanel architecture with LiteSpeed Enterprise Web Server, PHP 8.2/8.3, and MySQL 8.0).

Both subdomains operate from a **single Laravel codebase** and a **single MySQL database**:
- **API Backend:** `https://api-cashbook.barakwebsoft.com`
- **Web Admin Console:** `https://admin-cashbook.barakwebsoft.com`

---

## 1. Hosting Architecture Overview

| Component | Shared Hosting Specification | Notes |
|---|---|---|
| **Hosting Plan** | Hostinger Business Shared Hosting | CloudLinux LVE, LiteSpeed Enterprise |
| **Web Server** | LiteSpeed (Apache `.htaccess` compatible) | HTTP/2, Gzip/Brotli, TLS 1.3 |
| **PHP Version** | PHP 8.2 or 8.3 (Managed via hPanel) | Extensions: `pdo_mysql`, `bcmath`, `intl`, `mbstring`, `openssl`, `tokenizer`, `xml`, `curl`, `opcache` |
| **Database** | MySQL 8.0 / MariaDB 10.11 on `127.0.0.1` | InnoDB, `utf8mb4_unicode_ci` |
| **Email Service** | Hostinger Domain SMTP (`smtp.hostinger.com:465`) | Sender: `noreply@barakwebsoft.com` (Zero 3rd-party vendor dependencies) |
| **Queue Mode** | Synchronous (`QUEUE_CONNECTION=sync`) or Database Queue via Cron | No daemon/supervisor required on shared hosting |
| **Storage / Caching** | Database / Local Filesystem (`CACHE_STORE=database`, `SESSION_DRIVER=database`) | No Redis daemon required |
| **SSL / TLS** | Hostinger Free Lifetime Let's Encrypt SSL | 1-Click Auto-renewing SSL for both subdomains |

---

## 2. Directory Layout on Hostinger

To ensure maximum security on shared hosting, the Laravel application files (including `.env`, source code, and configuration) reside **outside** the public web root (`public_html`), while only the `public/` directory is exposed to the web.

```
/home/u123456789/
├── domains/
│   └── barakwebsoft.com/
│       ├── cashbook-backend/             <-- Full Laravel codebase (Private, not directly accessible via browser)
│       │   ├── app/
│       │   ├── bootstrap/
│       │   ├── config/
│       │   ├── database/
│       │   ├── public/                   <-- Public web entry point
│       │   │   ├── .htaccess             <-- LiteSpeed routing & security headers
│       │   │   └── index.php             <-- Front controller
│       │   ├── resources/
│       │   ├── routes/
│       │   ├── storage/                  <-- chmod 775 writable
│       │   ├── vendor/
│       │   └── .env                      <-- Production secrets (chmod 600)
│       └── public_html/                  <-- Main website (barakwebsoft.com)
```

---

## 3. Step-by-Step Deployment Instructions

### Step 3.1: Configure PHP Version & Extensions in hPanel

1. Log into your **Hostinger hPanel** (`hpanel.hostinger.com`).
2. Navigate to **Websites** &rarr; select **barakwebsoft.com** &rarr; click **Manage**.
3. In the sidebar, go to **Advanced** &rarr; **PHP Configuration**.
4. Under **PHP Version**, select **PHP 8.2** or **PHP 8.3** and click **Update**.
5. Switch to the **PHP Extensions** tab and verify the following are enabled:
   - `bcmath` (Required for currency arithmetic)
   - `ctype`
   - `curl`
   - `dom`
   - `fileinfo`
   - `intl`
   - `json`
   - `mbstring`
   - `openssl`
   - `pcre`
   - `pdo_mysql`
   - `tokenizer`
   - `xml`
   - `opcache`
6. Click **Save**.

---

### Step 3.2: Create Subdomains with Custom Document Roots

Both subdomains share the exact same Laravel `public` directory. Routing between API and Admin is automatically handled by the unified request dispatcher.

1. In hPanel, navigate to **Domains** &rarr; **Subdomains**.
2. Create the first subdomain:
   - **Subdomain Name:** `api-cashbook`
   - **Domain:** `barakwebsoft.com`
   - Check **Custom folder for subdomain**.
   - Set folder to: `domains/barakwebsoft.com/cashbook-backend/public`
   - Click **Create**.
3. Create the second subdomain:
   - **Subdomain Name:** `admin-cashbook`
   - **Domain:** `barakwebsoft.com`
   - Check **Custom folder for subdomain**.
   - Set folder to: `domains/barakwebsoft.com/cashbook-backend/public`
   - Click **Create**.

> [!NOTE]
> If your hPanel version requires custom folders to be inside `public_html`, point both subdomains to `public_html/cashbook/public`. The relative paths remain identical.

---

### Step 3.3: Install Free SSL Certificates

1. In hPanel, navigate to **Security** &rarr; **SSL**.
2. Locate `api-cashbook.barakwebsoft.com` and click **Install SSL** (Let's Encrypt).
3. Locate `admin-cashbook.barakwebsoft.com` and click **Install SSL** (Let's Encrypt).
4. Enable **Force HTTPS** for both subdomains in hPanel. (The LiteSpeed `.htaccess` also enforces HTTPS automatically).

---

### Step 3.4: Create the MySQL Database & User

1. In hPanel, go to **Databases** &rarr; **MySQL Databases**.
2. Fill in the form:
   - **MySQL Database name:** e.g., `u123456789_cashbook`
   - **MySQL Username:** e.g., `u123456789_cashuser`
   - **Password:** Generate a strong password (minimum 16 alphanumeric characters + symbols).
3. Click **Create**. Note down the exact database name, username, and password.

---

### Step 3.5: Upload Application Code

You can upload the codebase using either **Git Deployment (recommended)**, **SSH**, or **hPanel File Manager**:

#### Option A: Deploy via Git in hPanel (Recommended)
1. In hPanel, navigate to **Advanced** &rarr; **Git**.
2. Enter your repository URL: `https://github.com/rakibulariyan/Cashbook-One.git`
3. Set **Branch:** `main`
4. Set **Install Directory:** `domains/barakwebsoft.com/cashbook-backend`
5. Click **Create**.

#### Option B: Deploy via SSH
1. Enable SSH in hPanel under **Advanced** &rarr; **SSH Access**.
2. Connect using your SSH client:
   ```bash
   ssh -p 65002 u123456789@YOUR_SERVER_IP
   ```
3. Navigate and clone:
   ```bash
   cd ~/domains/barakwebsoft.com
   git clone -b main https://github.com/rakibulariyan/Cashbook-One.git cashbook-backend
   cd cashbook-backend/backend
   ```
4. If you cloned the whole repo, move the backend contents up or target `backend`:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

---

### Step 3.6: Configure Production `.env`

In your Laravel project root (`~/domains/barakwebsoft.com/cashbook-backend/`), create or edit `.env`:

```bash
cp .env.example .env
nano .env
```

Set the production variables:

```ini
APP_NAME="CashBook One"
APP_ENV=production
APP_KEY=base64:GENERATE_VIA_ARTISAN_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://api-cashbook.barakwebsoft.com
ADMIN_URL=https://admin-cashbook.barakwebsoft.com

API_DOMAIN=api-cashbook.barakwebsoft.com
ADMIN_DOMAIN=admin-cashbook.barakwebsoft.com

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_IN
APP_TIMEZONE=Asia/Kolkata

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=info

# Hostinger MySQL Database (Obtained from Step 3.4)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u123456789_cashbook
DB_USERNAME=u123456789_cashuser
DB_PASSWORD="YOUR_DATABASE_PASSWORD"

# Shared Hosting Session & Cache (Zero Redis dependency)
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local

# Queue: 'sync' for immediate OTP delivery, or 'database' with cron
QUEUE_CONNECTION=sync
CACHE_STORE=database

# Hostinger Domain SMTP (noreply@barakwebsoft.com)
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=noreply@barakwebsoft.com
MAIL_PASSWORD="YOUR_EMAIL_ACCOUNT_PASSWORD"
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=noreply@barakwebsoft.com
MAIL_FROM_NAME="CashBook One"

# Security & OTP Configuration
OTP_EXPIRATION_SECONDS=300
OTP_COOLDOWN_SECONDS=60
OTP_MAX_ATTEMPTS=5
OTP_RATE_LIMIT_PER_HOUR=5

# Initial Super Admin Seed Password
INITIAL_ADMIN_PASSWORD="YOUR_SECURE_ADMIN_PASSWORD"
```

---

### Step 3.7: Set Storage Permissions

Ensure the web server can write to `storage` and `bootstrap/cache`:

```bash
chmod -R 775 storage bootstrap/cache
chmod 600 .env
```

---

### Step 3.8: Run Migrations and Seed Initial Super Admin

Via SSH / Terminal:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
```

This runs all 13 production database migrations and seeds the initial Super Admin user:
- **Email:** `admin@barakwebsoft.com`
- **Password:** The value of `INITIAL_ADMIN_PASSWORD` (or `Admin@CashBookOne2026!`)

---

### Step 3.9: Production Caching & Optimization

Execute the following Artisan commands to build the optimized configuration, route, and view caches:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> [!TIP]
> Whenever you update `.env` or application code in the future, clear and rebuild these caches:
> `php artisan config:clear && php artisan config:cache`

---

### Step 3.10: Set Up Cron Jobs in hPanel

Hostinger Shared Hosting provides scheduled cron jobs via hPanel.

1. In hPanel, navigate to **Advanced** &rarr; **Cron Jobs**.
2. Select **Custom** command.
3. Add the **Laravel Scheduler** cron job (runs task cleanup, token expiration, etc.):
   - **Command:** `cd /home/u123456789/domains/barakwebsoft.com/cashbook-backend && /usr/bin/php artisan schedule:run > /dev/null 2>&1`
   - **Schedule:** Every minute (`* * * * *`)
4. *(Optional — Only if using `QUEUE_CONNECTION=database`)* Add the **Queue Worker** cron job:
   - **Command:** `cd /home/u123456789/domains/barakwebsoft.com/cashbook-backend && /usr/bin/php artisan queue:work --stop-when-empty --tries=3 > /dev/null 2>&1`
   - **Schedule:** Every minute (`* * * * *`)

---

## 4. Verification Checklist

### 4.1 Admin Console Access
1. Open your browser and navigate to:
   `https://admin-cashbook.barakwebsoft.com/admin/login`
2. Sign in with:
   - **Email:** `admin@barakwebsoft.com`
   - **Password:** `Admin@CashBookOne2026!` (or your custom `INITIAL_ADMIN_PASSWORD`)
3. Verify the Admin Dashboard renders with live statistics:
   - Total Registered Users
   - Total Businesses
   - Today's OTP Volume
   - Email Delivery Success Rate

### 4.2 Domain Email OTP Live Verification
1. Inside the Admin Panel, navigate to **Email Delivery Logs** (`/admin/email-logs`).
2. Use the **Live SMTP Test** panel on the right.
3. Enter your personal recipient email address and click **Send Test Email**.
4. Check your inbox: verify the branded HTML email arrives from `noreply@barakwebsoft.com` within seconds.
5. Verify the delivery attempt appears in the table with status `sent`.

### 4.3 API Health & Routing Verification
1. Test API subdomain root via curl:
   ```bash
   curl -i https://api-cashbook.barakwebsoft.com/
   ```
   Expected response:
   ```json
   {
     "success": true,
     "message": "CashBook One API is operational",
     "data": {
       "service": "CashBook One REST API",
       "version": "v1",
       "status": "healthy"
     }
   }
   ```
2. Test Android App OTP endpoint:
   ```bash
   curl -X POST https://api-cashbook.barakwebsoft.com/api/v1/auth/otp/request \
     -H "Content-Type: application/json" \
     -H "Accept: application/json" \
     -d '{"email": "your-test-email@example.com"}'
   ```
   Expected response: `HTTP 200 OK` with `success: true` and 60-second cooldown timer.

---

## 5. Maintenance & Troubleshooting

| Issue | Cause | Solution |
|---|---|---|
| **`403 Forbidden` on Subdomains** | Incorrect folder mapping or permissions | Verify subdomain document root points to `.../cashbook-backend/public`. Check that `public/` is `755` and `index.php` is `644`. |
| **`500 Internal Server Error`** | Unwritable storage or missing `.env` | Run `chmod -R 775 storage bootstrap/cache`. Verify `.env` exists and `APP_KEY` is set. Check `storage/logs/laravel.log`. |
| **Emails Not Sending (SMTP Timeout)** | Port 465 SSL or credentials incorrect | In `.env`, ensure `MAIL_PORT=465`, `MAIL_ENCRYPTION=ssl`, and `MAIL_HOST=smtp.hostinger.com`. Ensure mailbox exists in hPanel Emails. |
| **API Bearer Tokens Rejected** | Authorization header stripped by Apache | Ensure `RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]` is present in `public/.htaccess`. |
| **Subdomain Redirect Loops** | Cloudflare / Hostinger SSL mismatch | Ensure SSL mode in hPanel is set to Free Let's Encrypt with Force HTTPS. If using Cloudflare proxy, set SSL to "Full (Strict)". |

---

## 6. Daily Database Backup Strategy

Hostinger Business Shared Hosting includes automated daily backups accessible in hPanel &rarr; **Files** &rarr; **Backups**.

For independent, off-server automated backups, set up a daily cron job in hPanel:

```bash
mkdir -p /home/u123456789/backups
/usr/bin/mysqldump -u u123456789_cashuser -p'YOUR_DATABASE_PASSWORD' u123456789_cashbook | gzip > /home/u123456789/backups/backup_$(date +\%Y\%m\%d).sql.gz
find /home/u123456789/backups -type f -name "*.sql.gz" -mtime +14 -delete
```
Schedule this command in hPanel Cron Jobs to execute daily at 02:00 AM (`0 2 * * *`).
