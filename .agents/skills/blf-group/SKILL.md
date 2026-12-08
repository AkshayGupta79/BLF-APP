---
name: blf-group
description: >-
  Operational & codebase guide for BLF (Business Leaders Forum — blf.co.in):
  Admin panels, Mobile REST API, Web Portal, Flutter app, chapters (Triumph &
  Mammoth), database schema, .env secrets loading, and Hostinger deployment.
  Use whenever working on BLF features, bug fixes, member subscriptions,
  emails, or deployments.
---

# BLF (`blf.co.in`) — Business Leaders Forum Workspace Guide

## 1. Organization & Website
- **Organization:** Business Leaders Forum (BLF), Jaipur-based non-profit business networking community ("Givers Gain — Know. Connect. Grow.").
- **Official Website:** `https://blf.co.in` (hosted on Hostinger).
- **Chapters / Groups:** Managed in the `group` table (including **Triumph Group** and **Mammoth / Mehmoth Group**).

## 2. Repository Map
- `config.php` + `env_loader.php`: Environment-aware MySQLi connection (local XAMPP vs production Hostinger), base URL/API URL resolution (`API_BASE_URL`), `Asia/Calcutta` timezone, host allowlist (`blf.co.in`), and SMTP/FCM constants loaded from `.env` (`blf_env()`).
- `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/`: Main Super Admin PHP panel (`user.php`, `subscriptions.php`, `subscription_check.php`, `group.php`, `event.php`, `celebrations.php`, `mailer.php`, `role_login.php`).
- `OtherPanel_FGH55453w359Z46G654EvF5fgvbh45GjY/`: Secondary Role / Chapter Admin panel (`mailer.php`, `user.php`, `event.php`, `group.php`).
- `api/`: Mobile REST API (`index.php`), Hostinger SMTP multi-channel mailer (`mailer.php`), FCM v1 HTTP push helper (`fcm_helper.php`), and daily subscription expiry reminders (`subscription_reminders.php`).
- `webapp/`: Member web portal (`index.html`, `login.html`, `api.php` CORS bridge).
- `blf-app/`: Flutter mobile app (`v1.0.4+11`; `lib/utils/api_config.dart` toggles `useLocal` vs `liveBaseUrl`).
- `database_schema.sql`: Empty 20-table schema DDL for local XAMPP bootstrap (`blf-admin` database).
- `project-adr/`: Architecture Decision Records (`ADR-001` through `ADR-004`) and historical change notes.

## 3. Critical Conventions & Invariants
- **Credentials & `.env`:** Never hardcode DB passwords, SMTP passwords, cron keys, `firebase-service-account.json`, or `*.jks` in tracked files. Use `blf_env()` via `env_loader.php` and `.env` (gitignored and blocked by `.htaccess`).
- **PHP/SQL Security:** Follow `.agents/AGENT.md` — use prepared statements, `(int)` casts for numeric IDs, `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, CSRF validation on web POST actions, and strict extension + MIME validation on uploads.
- **Membership Subscriptions:** 1-year validity follows the `Joining Date + 364 days` rule (`user.subscription_expired` synced with `user_subscriptions` history and `subscription_reminder_log` at `30, 15, 7, 2, 1` days before expiry).
- **Bulk Admin & Mail Flows:** Check both `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php` and `api/mailer.php` / `OtherPanel_.../mailer.php` when changing mail templates or channels (`admin`, `data`, `birthday`, `anniversary`, `official`, `credentials`).
- **Release Check:** Before building a release APK/IPA in `blf-app/`, verify `ApiConfig.useLocal == false` in `blf-app/lib/utils/api_config.dart` and restore local Firebase configs (`google-services.json` / `GoogleService-Info.plist`).
