# BLF Platform — Admin Panel, Mobile API, Web Portal & Flutter App

Complete codebase for **Business Leaders Forum (`blf.co.in`)**:

- `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/` — Super Admin PHP portal
- `OtherPanel_FGH55453w359Z46G654EvF5fgvbh45GjY/` — Secondary Role / Chapter Admin panel
- `api/` — Mobile REST API (`index.php`), SMTP Mailer (`mailer.php`), FCM Push (`fcm_helper.php`), Expiry Reminders (`subscription_reminders.php`)
- `webapp/` — Web portal UI (`index.html`, `login.html`, `api.php`)
- `blf-app/` — Flutter Mobile App (v1.0.4+11)
- `project-adr/` — Architecture Decision Records & update docs
- `.agents/` — Agent rules & architecture constitution

## Setup on a New Laptop

1. **Create `.env` from template**
   ```bash
   cp .env.example .env
   ```
   Fill in your local XAMPP / Hostinger MySQL credentials, SMTP channel passwords, and `SUB_REMINDER_KEY`.

2. **Install PHP dependencies** (where Composer is used; `phpmailer/` fallback is already included)
   ```bash
   (cd Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4 && composer install)
   (cd OtherPanel_FGH55453w359Z46G654EvF5fgvbh45GjY && composer install)
   (cd api && composer install)
   ```

3. **Add non-committed Firebase / Signing files locally**
   - `firebase-service-account.json` (project root, for FCM v1 notifications)
   - `blf-app/android/app/google-services.json`
   - `blf-app/ios/Runner/GoogleService-Info.plist`
   - `blf-app/android/app/upload-keystore.jks` (for release builds)

4. **Flutter dependencies**
   ```bash
   cd blf-app && flutter pub get
   ```
