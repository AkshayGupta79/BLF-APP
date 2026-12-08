# BLF Platform — Admin Panel, Mobile API, Web Portal & Flutter App

Standalone codebase for **Business Leaders Forum (`blf.co.in`)**:

- `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/` — Super Admin PHP portal
- `OtherPanel_FGH55453w359Z46G654EvF5fgvbh45GjY/` — Secondary Role / Chapter Admin panel
- `api/` — Mobile REST API (`index.php`), SMTP Mailer (`mailer.php`), FCM Push (`fcm_helper.php`), Expiry Reminders (`subscription_reminders.php`)
- `webapp/` — Web portal UI (`index.html`, `login.html`, `api.php`)
- `blf-app/` — Flutter Mobile App (`v1.0.4+11`)
- `database_schema.sql` — Empty MySQL/MariaDB database schema (20 tables, zero user data)
- `setup.sh` — Bootstrap script for a fresh laptop
- `project-adr/` — Architecture Decision Records & update docs
- `.agents/` — Workspace agent rules (`AGENT.md`) & BLF group skill (`skills/blf-group/SKILL.md`)

## Setup on a New Laptop

1. **Run the setup script** (creates `.env` from `.env.example`, ensures `img/`, installs PHP `vendor/` via Composer, runs `flutter pub get`):
   ```bash
   chmod +x setup.sh && ./setup.sh
   ```
   Edit `.env` with your local XAMPP / Hostinger DB credentials, SMTP channel passwords, and `SUB_REMINDER_KEY`.

2. **Import database schema** into local XAMPP MySQL/MariaDB:
   - Import `database_schema.sql` via phpMyAdmin (creates database `blf-admin` and all 20 tables).

3. **Copy non-committed secret/signing files from your primary laptop** *(intentionally excluded from this public repo)*:
   - `firebase-service-account.json` (project root, for server FCM v1 push notifications)
   - `blf-app/android/app/google-services.json` *(required for Android Gradle builds)*
   - `blf-app/ios/Runner/GoogleService-Info.plist` *(required for iOS Firebase builds; then run `cd blf-app/ios && pod install` on Mac)*
   - `blf-app/android/key.properties` + `blf-app/android/app/upload-keystore.jks` *(only needed for Play Store release signing)*
