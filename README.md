# Employee Attendance Record System (EARS)

PHP 8.2 + Apache + MySQLi web application upgraded for **Render (Docker)** deployment and **Aiven Cloud MySQL** (SSL-enforced, custom 5-digit port support).

---

## Live Application & Endpoints

- **Live App URL (Render):** https://the-company-attendance-system.onrender.com/
- **Admin Login Page (Entry):** https://the-company-attendance-system.onrender.com/admin/index.php
- **Attendance Kiosk (After Login):** https://the-company-attendance-system.onrender.com/kiosk.php
- **1-Click Aiven DB Importer:** https://the-company-attendance-system.onrender.com/db_setup.php
- **Health Check (JSON):** https://the-company-attendance-system.onrender.com/health.php

> **Shared DB Isolation:** EARS uses dedicated prefixed tables (`ears_users`, `ears_employee`, `ears_attendance`) so existing tables (`users`, `employee`, `attendance`, etc.) from other projects in Aiven `defaultdb` are never overwritten.

---

## Default Admin Credentials

From `EARS/database/attendance.sql`:

| Role | Username | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` |
| Sample User | `Sample` | `sample123` |

> **Security Note:** Change the default `admin` password in the **Users** panel (`/admin/users.php`) immediately after your first live login.

---

## Database Modes (Zero-Config + Aiven Cloud MySQL)

1. **Aiven Cloud MySQL (Recommended for Production):**
   - Set `DB_SERVER`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`, and `DB_SSL=true` in Render Environment Variables.
   - `EARS/database/attendance.sql` is upgraded for Aiven MySQL 8 (`sql_require_primary_key=ON` compatible with inline `PRIMARY KEY` and `AUTO_INCREMENT`).
   - On first connection to an empty database, `EARS/admin/db_connect.php` **automatically imports `database/attendance.sql`**, or you can manage/reset it via `/db_setup.php`.
2. **Built-in SQLite Fallback (Zero-Config Out-of-the-Box):**
   - If `DB_SERVER` is not configured yet, the app automatically initializes a local SQLite database (`EARS/database/attendance.sqlite`) with all tables, sample employees, sample attendance logs, and the `admin` / `admin123` account so login, attendance punch-in/out, employees, and users work immediately.

---

## Aiven Cloud MySQL Environment Variables

Set these environment variables in your **Render Web Service -> Environment** (auto-declared in `render.yaml`):

| Variable | Example / Default | Description |
| :--- | :--- | :--- |
| `DB_SERVER` | `mysql-xxxx.aivencloud.com` | Aiven MySQL Hostname |
| `DB_PORT` | `26284` | Aiven custom 5-digit MySQL port |
| `DB_USERNAME` | `avnadmin` | Aiven MySQL username |
| `DB_PASSWORD` | `your-aiven-password` | Aiven MySQL password |
| `DB_NAME` | `defaultdb` | Target Aiven database name (or `attendance`) |
| `DB_SSL` | `true` | Enables `mysqli_init()` + `MYSQLI_CLIENT_SSL` |
| `BASE_URL` | `https://your-app.onrender.com` | Public HTTPS URL of your Render service |
| `PORT` | `10000` | Render container listening port |

*(Optional)* If you want strict CA verification, you can also provide `DB_SSL_CA` as a file path or raw PEM certificate string.

---

## Deployment & Setup Guide (Render + Aiven)

1. **Create Aiven Cloud MySQL Service:**
   - Provision a MySQL service on Aiven and copy `Host`, `Port` (e.g., `26284`), `User`, `Password`, and `Database Name` (`defaultdb`).
2. **Deploy on Render:**
   - Connect GitHub repo `https://github.com/abadhbiharisd-98/The-Company-Attendance-System` in Render.
   - Choose **Blueprint** (`render.yaml`) or **Web Service (Docker)** using `Dockerfile`.
   - Enter the Aiven environment variables (`DB_SERVER`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME`, `DB_SSL=true`, `BASE_URL`).
3. **Run 1-Click Database Importer:**
   - Once Render finishes deploying, open `https://<your-app>.onrender.com/db_setup.php`.
   - Confirm **DB CONNECTED** and active SSL cipher.
   - Click **Import `database/attendance.sql` Now** to create `attendance`, `employee`, and `users` tables and seed the default `admin` account.
4. **Verify & Login:**
   - Check `/health.php` to confirm `"db_connected": true` and all 3 tables present.
   - Click **Go to Admin Login** (`/admin/index.php`) and sign in with `admin` / `admin123`.

---

## Included Fixes & Architecture

- **PHP 8.2 Compatibility:** Constructor-initialized `Database` class in `EARS/admin/db_connect.php`, `mysqli_report(MYSQLI_REPORT_OFF)`, `if ($qry && $qry instanceof mysqli_result)` null-checks, MySQL 8 strict-mode `INSERT` column lists, and fixed `session_unset()` / SQL syntax typos.
- **Aiven SSL Connection:** Uses `mysqli_init()` + `MYSQLI_CLIENT_SSL` to satisfy `require_secure_transport=ON` and supports 5-digit custom ports.
- **Render Reverse Proxy & Port `$PORT`:** `Dockerfile` (`php:8.2-apache` with `mysqli`, `pdo_mysql`, `gd`, `zip`, `mod_rewrite`, `headers`), `start.sh` dynamic `$PORT` binding, `UseCanonicalName Off`, `UseCanonicalPhysicalPort Off`, `AllowOverride All`, and `.htaccess` (`DirectorySlash Off` + port-safe routing).
- **Safe Backups:** Original source files are preserved alongside modified files with the `.original` extension (blocked from public HTTP access via `.htaccess`).
