# 06: New File `Admin_.../subscriptions.php`

- **File Path**: `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`
- **Category**: Dedicated Yearly Membership & Subscriptions Dashboard
- **Type**: **NEW FILE** (Upload this entire file to your server)
- **Impact on Running App**: Zero. 100% isolated to the Admin Panel.

---

## 1. Why a Separate File Was Created
Instead of bloating `user.php` and risking issues with member profile editing, user creation, or password resets, a clean dedicated page was created.

---

## 2. Key Modules Inside `subscriptions.php`

1. **Auto Table Initialization**:
   Creates `user_subscriptions` table automatically using `CREATE TABLE IF NOT EXISTS` on first load.
2. **Top Metric Cards**:
   - Total Members
   - Active Subscriptions
   - Expiring in 30 Days (Warning alert)
   - Expired Members (Overdue)
3. **Quick Filters**:
   - Filter by Status: All / Expiring in 30 Days / Expired / Active
   - Filter by Chapter / Group
   - Search Keyword (Name, email, mobile, business)
4. **Subscription Table**:
   - Photo, Name, Email, Mobile
   - Chapter badge
   - Joining Date (`user.date`)
   - Expiry Date (`user.subscription_expired`)
   - Validity Countdown badge
5. **Action Buttons**:
   - **"✏️ Edit"**: Opens Bootstrap 5 Modal to edit Joining Date, Expiry Date, Status, and Remarks. Saves to `user_subscriptions` and dual-syncs to `user` table.
   - **"📧 Reminder"**: Sends official formatted renewal reminder email via `admin-alerts@blf.co.in` with confirmation alert.
   - **"🔄 +1 Yr"**: Extends membership expiry by +1 year and sends renewal confirmation email.
   - **"👁️ View"**: Direct link to member full detail page (`user_detail.php`).

---

## 3. How to Deploy on Live Server
Simply copy/upload [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php) into the `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/` directory on Hostinger.
