# CashBook One — Hostinger VPS (Ubuntu 24.04 LTS) Production Deployment Guide

This guide details the complete production deployment procedure for the **CashBook One** Laravel Backend API (`api-cashbook.barakwebsoft.com`) and Web Admin Panel (`admin-cashbook.barakwebsoft.com`) on a Hostinger KVM VPS running Ubuntu 24.04 LTS.

---

## 1. Architecture Overview

- **Server OS:** Ubuntu 24.04 LTS x86_64
- **Web Server:** Nginx (Reverse Proxy with HTTP/2 & TLS 1.3)
- **Application Engine:** PHP 8.3/8.5 FPM containerized via Docker
- **Database:** MySQL 8.0 with InnoDB utf8mb4
- **Queue / Background Jobs:** Dedicated container for OTP email delivery and async tasks
- **Domain Email:** `noreply@barakwebsoft.com` via domain SMTP (no 3rd-party vendor dependencies)

---

## 2. Server Preparation & Docker Installation

Log in as `root` or `sudo` user on the Hostinger VPS:

```bash
# Update repositories
sudo apt update && sudo apt upgrade -y

# Install prerequisite utilities
sudo apt install -y curl git ufw certbot python3-certbot-nginx

# Install Docker & Docker Compose
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo systemctl enable --now docker
```

---

## 3. Firewall (UFW) Hardening

```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp    # SSH
sudo ufw allow 80/tcp    # HTTP
sudo ufw allow 443/tcp   # HTTPS
sudo ufw enable
```

---

## 4. DNS Configuration

Point both A records to the public static IP address of your VPS:

| Type | Name / Host | Value | TTL |
|------|-------------|-------|-----|
| `A`  | `api-cashbook` | `YOUR_VPS_IP` | 300 (Auto) |
| `A`  | `admin-cashbook` | `YOUR_VPS_IP` | 300 (Auto) |

---

## 5. SSL Certificate Generation via Let's Encrypt

Before starting Docker containers, issue certificates on the host:

```bash
sudo certbot certonly --standalone -d api-cashbook.barakwebsoft.com
sudo certbot certonly --standalone -d admin-cashbook.barakwebsoft.com
```

Certificates will reside at `/etc/letsencrypt/live/`, which is mounted read-only into the Nginx container in `docker-compose.yml`.

---

## 6. Project Deployment

```bash
# Clone repository
mkdir -p /var/www/cashbook
cd /var/www/cashbook
git clone https://github.com/rakibulariyan/Cashbook-One.git .
cd backend

# Configure Environment Variables
cp .env.example .env
nano .env
```

### Essential `.env` Variables:
```env
APP_NAME="CashBook One"
APP_ENV=production
APP_KEY=base64:... # Generate via `php artisan key:generate`
APP_DEBUG=false
APP_URL=https://api-cashbook.barakwebsoft.com
ADMIN_URL=https://admin-cashbook.barakwebsoft.com

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=cashbook_one
DB_USERNAME=cashbook_user
DB_PASSWORD=YOUR_STRONG_DATABASE_PASSWORD
DB_ROOT_PASSWORD=YOUR_STRONG_ROOT_PASSWORD

# Domain SMTP Mailer (noreply@barakwebsoft.com)
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=noreply@barakwebsoft.com
MAIL_PASSWORD=YOUR_HOSTINGER_EMAIL_PASSWORD
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=noreply@barakwebsoft.com
MAIL_FROM_NAME="CashBook One"

# Initial Super Admin Seed Password
INITIAL_ADMIN_PASSWORD=YOUR_SECURE_ADMIN_PASSWORD
```

---

## 7. Build & Launch Containers

```bash
# Build and run containers in background
docker compose up -d --build

# Generate application encryption key
docker compose exec app php artisan key:generate --force

# Execute database migrations and seed initial super admin
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force

# Optimize Laravel cache for production
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

---

## 8. Verifying Admin & API Access

1. **Admin Panel:** Open `https://admin-cashbook.barakwebsoft.com/admin/login`
   - Default login: `admin@barakwebsoft.com`
   - Password: As set in `INITIAL_ADMIN_PASSWORD` (or default `Admin@CashBookOne2026!`)
2. Go to **Security & Settings** &bull; click **Email Delivery Logs** &bull; enter your email in **Send Test Email** to verify domain SMTP connectivity in real time.
3. **API Health Check:**
   ```bash
   curl -i https://api-cashbook.barakwebsoft.com/up
   ```

---

## 9. Automated Daily MySQL Backup Script

Create automated backup script at `/usr/local/bin/backup-cashbook.sh`:

```bash
#!/bin/bash
BACKUP_DIR="/var/backups/cashbook"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
mkdir -p "$BACKUP_DIR"

docker compose -f /var/www/cashbook/backend/docker-compose.yml exec -T mysql mysqldump -u cashbook_user -p"YOUR_STRONG_DATABASE_PASSWORD" cashbook_one | gzip > "$BACKUP_DIR/db_$TIMESTAMP.sql.gz"

# Retain backups for 14 days
find "$BACKUP_DIR" -type f -name "*.sql.gz" -mtime +14 -delete
```

Make executable and add to crontab:
```bash
chmod +x /usr/local/bin/backup-cashbook.sh
(crontab -l 2>/dev/null; echo "0 3 * * * /usr/local/bin/backup-cashbook.sh > /dev/null 2>&1") | crontab -
```
