# Employee Attendance Record System (EARS)

PHP 8.2 + Apache web application configured for **Render (Docker)** deployment and **Cloudflare D1** (Serverless SQLite over HTTPS REST API).

---

## Live Application & Endpoints

- **Live App URL (Render):** https://the-company-attendance-system.onrender.com/
- **Admin Login Page (Entry):** https://the-company-attendance-system.onrender.com/admin/index.php
- **Attendance Kiosk (After Login):** https://the-company-attendance-system.onrender.com/kiosk.php
- **1-Click Cloudflare D1 DB Setup / Importer:** https://the-company-attendance-system.onrender.com/db_setup.php
- **Health Check (JSON):** https://the-company-attendance-system.onrender.com/health.php

---

## Default Admin Credentials

Seeded from `EARS/database/attendance.d1.sql`:

| Role | Username | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` |
| Sample User | `Sample` | `sample123` |

> **Security Note:** Change the default `admin` password in the **Users** panel (`/admin/users.php`) immediately after login.

---

## Database Modes (Cloudflare D1 + Zero-Config Fallback)

1. **Cloudflare D1 (Primary Production Database):**
   - Set `DB_DRIVER=d1`, `CF_ACCOUNT_ID`, `CF_D1_DATABASE_ID`, and `CF_API_TOKEN` in Render Environment Variables.
   - `EARS/database/attendance.d1.sql` initializes `ears_employee`, `ears_attendance`, and `ears_users` with default seed data.
   - On first connection to an empty D1 database, `EARS/admin/db_connect.php` automatically initializes the schema & seed rows, and `/db_setup.php` lets you verify or reset tables anytime.
2. **Built-in SQLite Fallback (Zero-Config Local):**
   - If Cloudflare D1 credentials are not configured, the app automatically falls back to a local SQLite database (`EARS/database/attendance.sqlite`).

---

## Cloudflare D1 Environment Variables (Render)

Set these environment variables in your **Render Web Service -> Environment**:

| Variable | Value / Example | Description |
| :--- | :--- | :--- |
| `PORT` | `10000` | Render container listening port |
| `DB_DRIVER` | `d1` | Forces Cloudflare D1 driver |
| `CF_ACCOUNT_ID` | `your-cloudflare-account-id` | Cloudflare Account ID |
| `CF_D1_DATABASE_ID` | `your-d1-database-uuid` | Cloudflare D1 Database ID |
| `CF_API_TOKEN` | `your-cloudflare-api-token` | Cloudflare API Token with D1 Edit permission |
| `BASE_URL` | `https://your-app.onrender.com` | Public HTTPS URL of your Render service |
