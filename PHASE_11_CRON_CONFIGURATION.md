# COLLABZA — Phase 11: Hostinger Cron Configuration

**Audit Date:** 2026-12-19

---

## 1. Audited Cron Scripts

| Script | CLI Guard | Idempotency & Safety | Logging | Status |
|---|---|---|---|---|
| `cron/expire_memberships.php` | `PHP_SAPI !== 'cli'` -> `403` | Marks expired memberships idempotently (`expireDueMemberships()`); `try/catch` | `storage/logs/cron.log` | **PASS** |
| `cron/process_lead_distribution.php` | `PHP_SAPI !== 'cli'` -> `403` | `processDueRequirements(null)` enforces stage & unique `(requirement_id, creator_id)` constraints | `storage/logs/cron.log` | **PASS** |

---

## 2. Recommended Hostinger hPanel Cron Commands (Do NOT Run Locally Against Prod)

1. **Staged Lead Distribution (Every 15 minutes):**
   ```bash
   /usr/bin/php /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/cron/process_lead_distribution.php >> /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/storage/logs/cron_distribution.log 2>&1
   ```
2. **Membership Expiry & Renewal Reminders (Daily at 01:00 AM IST):**
   ```bash
   /usr/bin/php /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/cron/expire_memberships.php >> /home/YOUR_HOSTINGER_USER/domains/YOUR_DOMAIN/public_html/storage/logs/cron_expiry.log 2>&1
   ```

**Status:** **OWNER ACTION REQUIRED** (configure in Hostinger hPanel -> Advanced -> Cron Jobs after deployment).
