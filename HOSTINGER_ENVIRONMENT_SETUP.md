# COLLABZA — Hostinger Environment Setup

Copy `.env.example` to `.env` in the project root and set production values:

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://yourdomain.com`
- `APP_TIMEZONE=Asia/Kolkata`
- `APP_KEY=<64-char random hex secret>`
- `DB_HOST=localhost` (or Hostinger MySQL host)
- `DB_DATABASE=<hpanel_db_name>`
- `DB_USERNAME=<hpanel_db_user>`
- `DB_PASSWORD=<strong_password>`
- `SESSION_SECURE=true` (requires HTTPS)
- `CRON_SECRET=<random_token>`
- `GOOGLE_MAPS_BROWSER_KEY=` (HTTP-referrer-restricted browser key for Places Autocomplete)
- `GOOGLE_GEOCODING_API_KEY=` (IP/server-restricted key for backend reverse geocoding; never exposed to JS)
