# Change 06: Admin BLF App Credentials Email System (Individual, Group Bulk & New User Auto-Send)

## 1. Overview & Purpose
Added a 100% Admin-backend email system to send BLF Mobile Application login credentials (Registered Email ID & App Password) to members strictly via **`official@blf.co.in`**:
1. **Individual Member Trigger** on [`user.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php) (per-row `Creds` button) and [`user_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php) (`Send App Credentials` button).
2. **Group Bulk Trigger** on [`user.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php) (`Send Group Credentials` modal), [`group.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group.php) (per-group `Creds` button), and [`group_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group_detail.php) (`Send App Credentials to Group` button).
3. **Create New User Checkmark** inside `#addUserModal` in [`user.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php) (`send_credentials_mail`, checked by default) to auto-dispatch credentials via `official@blf.co.in` upon saving a new user.

---

## 2. Strict 1-to-1 Credential Isolation Guarantees
- **PHPMailer Reset Before Every Send**: [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php) now calls `$mail->clearAllRecipients()`, `$mail->clearReplyTos()`, `$mail->clearCustomHeaders()`, and `$mail->clearAttachments()` before each send so persistent SMTP keep-alive connections can never retain stale recipients.
- **No CC / BCC / Combined Lists**: `sendBlfCredentialsBulk()` iterates member-by-member, resets per-iteration variables (`$mSno`, `$mName`, `$mEmail`, `$mPass`, `$mGroup`), skips invalid emails, empty passwords, and inactive/blocked members (`status != 1`), and sends an isolated email strictly to `$mEmail` containing only `$mPass`.
- **Safe HTML Escaping**: Passwords containing `<`, `>`, `&`, quotes are safely escaped via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

---

## 3. Files Modified (Localhost)
1. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php)
   - Added `'credentials'` channel (`official@blf.co.in`).
   - Added `sendBlfCredentialsEmail()`, `sendBlfCredentialsToUser()`, and `sendBlfCredentialsBulk()`.
2. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php)
   - Added `send_cred_mail` individual handler and `send_group_credentials_mail` bulk handler + status alerts.
   - Added `send_credentials_mail` switch inside `#addUserModal` and auto-dispatch logic after user creation.
   - Added per-row `Creds` action button and `Send Group Credentials` modal.
3. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group.php)
   - Added `action=send_group_creds` handler, status banner, and per-group `Creds` button.
4. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/group_detail.php)
   - Added session-protected `action=send_group_creds` handler, alert banner, and top bar trigger button.
5. [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php)
   - Added session-protected `action=send_cred_mail` handler, non-PDF alert banner, and `Send App Credentials` button.

---

## 4. Verification Results (Localhost)
- `php -l` on all 5 files: **0 syntax errors**.
- Intercepted CLI dry-run against `blf-admin` DB (`Group "Triumph"`, 72 active rows):
  - `sent=71`, `skipped=1`, `failed=0`
  - **Cross-member leaks detected: `0`**
  - Single user send verified (`1` isolated email to owner).
