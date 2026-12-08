# Master Index: Step-by-Step Code Changes & Diff Registry

This folder contains the **exact line-by-line code changes** for every file modified in this project.
Each file specifies:
1. **Target File Path** (Exact location on server)
2. **Purpose of Change** (Why this change was made)
3. **Old Code** (What was removed or replaced)
4. **New Code** (What was added)
5. **How to Test** (Verification step)

This ensures you **never have to replace an entire file blindly** on the live server. You can copy and paste only the specific modified block one-by-one.

---

## 📑 File-by-File Change Registry

| Step | Document | Target File | Summary of Changes |
| :---: | :--- | :--- | :--- |
| **01** | [`01-api-mailer.md`](01-api-mailer.md) | `api/mailer.php` | RFC-compliant PHPMailer, Hostinger SSL (Port 465), Anti-spam headers, 5 sender identities. |
| **02** | [`02-api-index.md`](02-api-index.md) | `api/index.php` | FastCGI decoupling (fixes loader freeze), P2P meeting email trigger, custom login error message. |
| **03** | [`03-admin-header.md`](03-admin-header.md) | `Admin_.../header.php` | Added "Subscriptions" link to sidebar navigation. |
| **04** | [`04-admin-user.md`](04-admin-user.md) | `Admin_.../user.php` | Added Joined & Expiry date indicators in the Member Profile column. |
| **05** | [`05-admin-user-detail.md`](05-admin-user-detail.md) | `Admin_.../user_detail.php` | Added "Group Membership & Annual Subscription" card with audit history. |
| **06** | [`06-admin-subscriptions-new-file.md`](06-admin-subscriptions-new-file.md) | `Admin_.../subscriptions.php` | **New File**: Complete standalone subscriptions dashboard, filters, edit dates modal & renewal. |
| **07** | [`07-admin-celebrations.md`](07-admin-celebrations.md) | `Admin_.../celebrations.php` | Replaced false success banners with accurate error catching. |
| **08** | [`08-upload-htaccess.md`](08-upload-htaccess.md) | `img/.htaccess` | **New File**: Security shield blocking .php execution in upload folder. |
| **09** | [`09-root-config.md`](09-root-config.md) | `config.php` | Localhost database connection to `blf-admin` with user `blf-app`. |
| **10** | [`10-smart-subscription-stacking-calculation.md`](10-smart-subscription-stacking-calculation.md) | `subscriptions.php`, `user.php`, `api/index.php` | Smart Subscription Auto-Calculation (+1 year - 1 day), Queue Stacking (no loss on early renewal), Modal JS Auto-Calc. |
| **11** | [`11-smart-block-unblock-and-mail-system.md`](11-smart-block-unblock-and-mail-system.md) | `subscriptions.php`, `user_detail.php` | Button 1 (Block/Unblock Toggle), Button 2 (Auto-Block on Expiry Toggle per member), Contextual Mailer. |
| **12** | [`12-new-server-folder-and-db-verification.md`](12-new-server-folder-and-db-verification.md) | `api_config.dart`, `config.php`, `blf-app-new.sql` | Verified new folder (`app-admin-2026-oct`), staging DB, live API, image serving, and admin panel. |


