# COLLABZA — Phase 07 Final Security & Regression Audit Plan

**Audit Date:** 2026-12-19  
**Target Environment:** PHP 8.2+ / MySQL 8.0+ / MariaDB 10.4+ · Hostinger Shared Hosting  
**Local Runtime:** PHP 8.0.30 · MariaDB 10.4.32 · `http://127.0.0.1:8080`

---

## Audit Checklist
1. **Contact Privacy Audit:** Verify logged-out, public profiles, lead inbox, requirement details, quotations, pre-initiation chat, creator-first-message unlock, cross-conversation isolation, non-participant 403, and HTML/JSON/notification response inspection.
2. **Conversation Security Audit:** Verify participant isolation, creator-first-message lock, pagination bounds, read receipts/unread counts, duplicate guard, rate limiting, XSS escaping, length limits, and status revocation.
3. **Quotation Security & Concurrency Audit:** Verify recipient-only submission, creator/brand ownership, immutable revision history, closed/expired rejection, withdrawn quotation unlock denial, and row-locked transactional protection against simultaneous accept/reject races.
4. **Lead Distribution Scheduling Audit:** Verify Stages 1–4 delays, batch sizes, timezone consistency, duplicate prevention, row locking, and idempotent cron execution.
5. **Private File Security Audit:** Verify non-public `storage/` access denial (`.htaccess`), owner/RBAC authorization, MIME/size validation, and path traversal prevention.
6. **Database & Migration Audit:** Verify FKs, indexes, unique keys, nullable constraints, zero orphaned records, and Hostinger MySQL/MariaDB compatibility.
7. **Automated & Browser Verification:** Run `php -l` across all PHP files, expand & run `php tests/run_tests.php --mysql`, and execute live isolated Chrome CDP QA across Desktop (`1280×800`), Tablet (`768×1024`), and Mobile (`390×844`).
