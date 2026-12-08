# Step 04: Live Server File Sync & Deployment Checklist

## 1. Summary of Required Updates on Live Server (`public_html/app-admin-2026-oct/`)

To bring the live server to 100% feature parity with all local enhancements (Smart Stacking, Contextual Reminder Emails, Member Profile Controls, Web Portal, and Client Showcase), the following files need to be updated:

| # | Local File Path | Live Server Destination Path | Purpose / What This Updates |
| :-: | :--- | :--- | :--- |
| **1** | [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php) | `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php` | 1. Inclusive 1-Year formula (`+1 Year - 1 Day`)<br>2. Early renewal queueing (`Current Expiry + 1 Year`)<br>3. 1-Click Reminder Email button per row<br>4. Real-time Modal JS Auto-Calc |
| **2** | [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php) | `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php` | 1. 1-Click Block/Unblock toggle on profile<br>2. Auto-Block on Expiry switch on profile<br>3. Send Expiry Reminder Email directly from profile |
| **3** | [`api/index.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/api/index.php) | `api/index.php` | Smart stacking (`+364 days`) on member registration (`insert_user`) + ledger sync |
| **4** | [`webapp/`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/webapp/) (Entire Folder) | `webapp/` | Member Web Portal for desktop/browser login (`login.html`, `index.html`, API bridge) |
| **5** | [`admin-updates.html`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/admin-updates.html) | `admin-updates.html` | Client presentation showcase accessible at `https://blf.co.in/app-admin-2026-oct/admin-updates.html` |

---

## 2. All-in-One Deployment ZIP
For convenience, an all-in-one zip archive has been packaged:
- **Location**: [`/Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/live-sync-oct28.zip`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/live-sync-oct28.zip) (75 KB)
- **Deployment**: Upload this zip to `public_html/app-admin-2026-oct/` on Hostinger File Manager and click **"Extract"** to update everything in one single click.
