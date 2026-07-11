# Deploying oeyecioglu behind Cloudflare

This app is **PHP 8 + MySQL**, so it runs on a normal PHP host (cPanel shared
hosting or a VPS). **Cloudflare does not run PHP** and has no MySQL — it sits
*in front of* your PHP host and provides DNS, free SSL, CDN caching, and a WAF.

```
Visitor ─▶ Cloudflare (DNS · SSL · CDN · WAF) ─▶ your PHP host (Apache + PHP 8 + MySQL)
```

---

## 1. Get the code onto the server
- **With SSH:** `git clone https://github.com/oeyeci/myWebPage.git` into your web root.
- **Without SSH:** download the repo as a ZIP and extract it into `public_html/`.

## 2. Create the database
1. cPanel ▸ **MySQL Databases** — create a database + user, grant **ALL PRIVILEGES**.
2. cPanel ▸ **phpMyAdmin** ▸ **Import** — upload `database/oeyecioglu.sql`.
   The dump has no `CREATE DATABASE`/`USE` line, so import it into the DB you just made.

## 3. Configure secrets (never committed)
```bash
cp config/local.php.example config/local.php
```
Edit `config/local.php` with your real values:
```php
define('APP_ENV', 'production');
define('DB_HOST', 'localhost');
define('DB_NAME', 'cpaneluser_dbname');
define('DB_USER', 'cpaneluser_dbuser');
define('DB_PASS', 'your-strong-db-password');
```
`config/local.php` is git-ignored, so credentials stay off GitHub. (Alternatively,
set the same names as environment variables — `config/config.php` reads those too.)

## 4. Create your admin account
No admin is seeded in the repo. From the site root, run:
```bash
php bin/create-admin.php <username> <email> "<full name>" <password>
```
(Use cPanel ▸ **Terminal**, or SSH.) Then sign in at `/admin/login.php`.

## 5. File permissions
Make `uploads/` writable (`755`, or `775` on some hosts). Uploaded media is **not**
in the repo — re-upload images via the admin panel, or SFTP your local `uploads/`
folder up to the server.

---

## 6. Point the domain at Cloudflare
1. Create a free Cloudflare account ▸ **Add a site** ▸ enter your domain.
2. At your **domain registrar**, replace the nameservers with the two Cloudflare gives you.
3. In Cloudflare ▸ **DNS**, add an **A record** for `@` (and `www`) pointing to your
   host's IP address, with **Proxy status = Proxied** (orange cloud).

## 7. Cloudflare settings to enable
- **SSL/TLS ▸ Overview:** set the mode to **Full (strict)**. Ensure your host has a
  valid origin certificate (cPanel AutoSSL / Let's Encrypt covers this).
- **SSL/TLS ▸ Edge Certificates:** turn on **Always Use HTTPS** and **HSTS**.
- **Caching:** static assets (`/assets/**`, images) are cached automatically by file
  extension. HTML/PHP responses are **not** cached by default, so the admin panel and
  dynamic pages keep working. Do **not** add a "Cache Everything" rule covering `/admin/*`.

## 8. Real visitor IPs
Behind a proxy, `REMOTE_ADDR` becomes Cloudflare's IP. This app already reads
`CF-Connecting-IP` for the contact-form log (`src/Model/Message.php`). To also restore
the real client IP at the Apache level, enable **mod_remoteip** with Cloudflare's
published IP ranges (optional — ask your host).

## 9. After go-live
- Confirm the admin password is strong (Admin ▸ Settings ▸ change password).
- The root `.htaccess` already blocks the `config/`, `src/`, `includes/`, `database/`
  directories and `.sql/.bak/...` files. If you keep any private PDFs in the web root,
  add `pdf` to the blocked-extensions list in `.htaccess`.
