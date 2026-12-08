# Change 07: Solution 1 Security Hardening — Always Bcrypt DB Storage, On-Demand Temp Password Issue & Subscription Info in Credential Emails

## 1. Overview & Purpose
Resolved the mixed plaintext/bcrypt password state and strengthened credential sharing security across Admin & API:
1. **Always Encrypted (`PASSWORD_BCRYPT`) in Database**: Closed the gap where [`user.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php), [`user_edit.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_edit.php), and [`api/index.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/api/index.php) (`insertData` / `updateData`) stored plaintext passwords.
2. **Solution 1 (CSPRNG Temporary Password for Hashed Accounts)**:
   - Hard guard in [`sendBlfCredentialsEmail()`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php) strictly refuses to email `$2y$...` password hashes.
   - When emailing credentials to an already-hashed account, [`blfGenerateReadableTempPassword()`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php) generates a CSPRNG password (`random_int()`), sends it privately via `official@blf.co.in`, and updates `user.password` to its `PASSWORD_BCRYPT` hash **only after email dispatch succeeds** (never leaving a member locked out if SMTP fails).
3. **Membership & Subscription Validity in Credential Emails**:
   - [`blfGetMemberSubscriptionSummary()`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php) pulls the authoritative subscription dates from `user_subscriptions` (latest non-grace term) with fallback to `user.date` & `user.subscription_expired`, displaying Subscription Start Date, Valid Until (Expiry), and Status right inside the credential email.
4. **CSRF + `POST` Protection & Bulk Safety Modes**:
   - Converted all credential dispatch buttons (`user.php`, `group.php`, `group_detail.php`, `user_detail.php`) from `GET` links to CSRF-protected `POST` forms (`blfGetCsrfToken` / `blfVerifyCsrfToken`).
   - Added **Safe Mode (Default: Unhashed Only)** vs **Issue Fresh Passwords to All** options on Group Bulk Send so active members' existing logins are never accidentally overwritten.

---

## 2. Files Modified
1. [`api/index.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/api/index.php) — Added `PASSWORD_BCRYPT` hashing (with double-hash guard `empty(password_get_info(...)['algo'])`) in `insertData()` and `updateData()` for `user`.
2. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php) & Official Store Badge PNGs ([`google-play-badge.png`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/assets/images/badges/google-play-badge.png), [`app-store-badge.png`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/assets/images/badges/app-store-badge.png)) — Added `blfGetCsrfToken()`, `blfVerifyCsrfToken()`, `blfGenerateReadableTempPassword()`, `blfGetMemberSubscriptionSummary()`, hash refusal guard, subscription validity HTML section, inline CID official Google Play & Apple App Store badges (`com.blf.app` / `id6763065991`) with embedded binary fallback (`blfGetEmbeddedBadgeBinary()`), clean `user-select:all` credential highlight boxes (no copy icon or caption line), and Solution 1 dispatch logic in `sendBlfCredentialsToUser()` & `sendBlfCredentialsBulk()`.
3. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php) — Hashes passwords on `add_user` / `update_user`, seeds `user_subscriptions`, attaches subscription summary to welcome email, removes password from DOM JSON, adds CSRF + `POST` triggers and bulk mode selector.
4. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_edit.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_edit.php) — Stopped pre-filling hashed password into input field; hashes new password updates only when entered.
5. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group.php) — Converted group `Creds` trigger to CSRF-protected `POST` modal with Safe vs Fresh Password mode selection.
6. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group_detail.php) — Converted group detail trigger to CSRF-protected `POST` form with mode dropdown.
7. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php) — Converted profile `Send App Credentials` trigger to CSRF-protected `POST` form.

---

## 3. Verification Performed
- `php -l` passed (0 syntax errors) on all 7 modified PHP files.
- Unit verification confirmed:
  - Hash refusal guard rejects `$2y$10$...` strings (`PASS`).
  - CSPRNG temp password generation & `password_verify()` (`PASS`).
  - CSRF token validation (`PASS`).
  - Email rendering includes credentials, Chapter/Group, Subscription Start Date, Expiry Date, and Status with zero hash leakage (`PASS`).
- *(Note: Local XAMPP MySQL service was stopped during execution, so live DB transaction integration will be tested once XAMPP MySQL is started.)*
