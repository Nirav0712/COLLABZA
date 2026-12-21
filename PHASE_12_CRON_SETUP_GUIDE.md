# COLLABZA — Phase 12: Hostinger Cron Setup Guide

**Security:** Both `cron/process_lead_distribution.php` and `cron/expire_memberships.php` enforce `if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI execution only.'); }`, preventing public HTTP execution.

---

## 1. Recommended Hostinger hPanel Cron Jobs

*(Replace `YOUR_HOSTINGER_USER`, `YOUR_DOMAIN`, and verify the Hostinger PHP 8.2 binary path in hPanel — typically `/usr/bin/php` or `/opt/alt/php82/usr/bin/php`.)*

| Cron Script | Purpose | Recommended Schedule | Command |
|---|---|---|---|
| `cron/process_lead_distribution.php` | Executes staged lead delivery (Stages 1–4) and closes expired requirements idempotently | Every 15 minutes (`*/15 * * * *`) | `/usr/bin/php /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/cron/process_lead_distribution.php >> /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/storage/logs/cron_distribution.log 2>&1` |
| `cron/expire_memberships.php` | Marks due memberships expired & sends renewal reminders idempotently | Daily at 01:00 AM (`0 1 * * *`) | `/usr/bin/php /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/cron/expire_memberships.php >> /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/storage/logs/cron_expiry.log 2>&1` |

---

## 2. Environment, Timezone & Troubleshooting

- **Timezone:** `APP_TIMEZONE=Asia/Kolkata` in `.env` (applied by `Bootstrap::init()`).
- **Logging:** Application cron events write to `storage/logs/cron.log`; stdout/stderr redirects to `cron_distribution.log` / `cron_expiry.log`.
- **Duplicate Protection:** `lead_distributions` enforces unique `(requirement_id, creator_id)` constraints; `expireDueMemberships()` updates only `status = 'active'` rows past `expires_at`.
- **Troubleshooting:** If a cron fails, verify the PHP CLI version (`php -v` >= `8.2`), confirm `.env` exists in `public_html/.env`, and inspect `storage/logs/cron.log` & `storage/logs/error.log`.
