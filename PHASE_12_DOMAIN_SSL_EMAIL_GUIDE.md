# COLLABZA — Phase 12: Domain, SSL & Email Configuration Guide

---

## 1. Domain & Document Root (Hostinger hPanel)

1. Point your domain DNS `A` record to your Hostinger shared hosting IP.
2. Set the site directory to `public_html/` (root `.htaccess` safely blocks internal directories and forwards web requests to `public/`).
3. Select **PHP 8.2** (or newer) under hPanel -> Advanced -> PHP Configuration.

## 2. SSL / HTTPS & Secure Cookies

1. Enable **Free Let's Encrypt SSL** in Hostinger hPanel -> Security -> SSL.
2. Enable **Force HTTPS** (or add an HTTPS rewrite rule at the top of `public_html/.htaccess`).
3. Set in `public_html/.env`:
   - `APP_URL=https://YOUR_DOMAIN.com`
   - `SESSION_SECURE=true`

## 3. Email / Notification Configuration

1. Create a domain email account in Hostinger hPanel (e.g., `noreply@YOUR_DOMAIN.com`) with SPF/DKIM enabled.
2. Set `MAIL_FROM_ADDRESS=noreply@YOUR_DOMAIN.com` and `MAIL_FROM_NAME="COLLABZA"` in `.env`.
3. Test registration/password-reset/notification delivery after go-live.
