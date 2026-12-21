# COLLABZA — Phase 12: Production Environment Guide

**Security Rule:** Never copy local `.env` values or demo passwords to production. Copy `.env.example` to `.env` on Hostinger and populate fresh secrets.

---

## 1. Production `.env` Template (Placeholders Only)

```dotenv
APP_NAME="COLLABZA"
APP_TAGLINE="Where Brands Meet Creators."
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR_PRODUCTION_DOMAIN.com
APP_TIMEZONE=Asia/Kolkata
APP_KEY=REPLACE_WITH_64_CHAR_HEX_SECRET

DB_DRIVER=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=uXXXXXXXXX_collabza
DB_USERNAME=uXXXXXXXXX_collabza_user
DB_PASSWORD=REPLACE_WITH_STRONG_DB_PASSWORD
DB_CHARSET=utf8mb4

SESSION_NAME=COLLABZA_SESSID
SESSION_LIFETIME=7200
SESSION_SECURE=true
CSRF_TOKEN_TTL=7200

CRON_SECRET=REPLACE_WITH_64_CHAR_HEX_SECRET

MAIL_FROM_ADDRESS=noreply@YOUR_PRODUCTION_DOMAIN.com
MAIL_FROM_NAME="COLLABZA"

# Optional Google Maps Platform (leave blank for manual/GPS fallback)
GOOGLE_MAPS_BROWSER_KEY=
GOOGLE_MAPS_API_KEY=
GOOGLE_PLACES_API_KEY=
GOOGLE_GEOCODING_API_KEY=
```

*(Note: `config/security.php` enforces `httponly = true` and `samesite = 'Lax'` automatically.)*

---

## 2. How to Generate Secure Secrets (`APP_KEY`, `CRON_SECRET`)

Run in PHP CLI (or Hostinger SSH) to generate two distinct 64-character hex secrets:
```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

- **OWNER ACTION REQUIRED:** Replace `APP_KEY`, `CRON_SECRET`, `APP_URL`, and `DB_*` placeholders directly on Hostinger.
- **Google Key Restrictions:** Restrict `GOOGLE_MAPS_BROWSER_KEY` by HTTP referrer (`https://YOUR_DOMAIN/*`), and restrict server keys (`GOOGLE_PLACES_API_KEY`, `GOOGLE_GEOCODING_API_KEY`) by Hostinger server IP.
