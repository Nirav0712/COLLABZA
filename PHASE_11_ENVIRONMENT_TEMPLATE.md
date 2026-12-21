# COLLABZA — Phase 11: Production Environment Template

**Audit Date:** 2026-12-19  
**Security Note:** Contains **placeholders only**. Never commit `.env` or copy local credentials/secrets into production.

```dotenv
# COLLABZA Production Environment (.env)
APP_NAME="COLLABZA"
APP_TAGLINE="Where Brands Meet Creators."
APP_ENV=production
APP_DEBUG=false
APP_URL=https://YOUR_PRODUCTION_DOMAIN.com
APP_TIMEZONE=Asia/Kolkata
APP_KEY=REPLACE_WITH_RANDOM_64_CHAR_HEX_SECRET

# Hostinger MySQL / MariaDB Credentials
DB_DRIVER=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=uXXXXXXXXX_collabza
DB_USERNAME=uXXXXXXXXX_collabza_user
DB_PASSWORD=REPLACE_WITH_STRONG_DB_PASSWORD
DB_CHARSET=utf8mb4

# Session & Security (HTTPS Required)
SESSION_NAME=COLLABZA_SESSID
SESSION_LIFETIME=7200
SESSION_SECURE=true
CSRF_TOKEN_TTL=7200

# Cron Security Token
CRON_SECRET=REPLACE_WITH_RANDOM_64_CHAR_CRON_SECRET

# Mail (Hostinger SMTP / From Identity)
MAIL_FROM_ADDRESS=noreply@YOUR_PRODUCTION_DOMAIN.com
MAIL_FROM_NAME="COLLABZA"

# Google Maps Platform (Optional; restrict browser key by HTTP referrer & server key by IP)
GOOGLE_MAPS_BROWSER_KEY=REPLACE_WITH_HTTP_REFERRER_RESTRICTED_KEY
GOOGLE_MAPS_API_KEY=REPLACE_WITH_SERVER_IP_RESTRICTED_KEY
GOOGLE_PLACES_API_KEY=REPLACE_WITH_SERVER_IP_RESTRICTED_KEY
GOOGLE_GEOCODING_API_KEY=REPLACE_WITH_SERVER_IP_RESTRICTED_KEY
```

**Status:** **OWNER ACTION REQUIRED** (populate actual production secrets directly inside Hostinger File Manager / `.env`).
