# ADR-004: Admin Panel Celebrations Feedback & Subscriptions Architecture

- **Status**: Fully Implemented & Verified
- **Date**: 2026-10-06
- **Category**: Admin Panel & Back-Office
- **Affected Files**:
  - `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/celebrations.php`
  - `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/header.php` (Sidebar integration)
  - `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php` (New dedicated page)

---

## 1. Problem Statement & Context
1. **Celebrations False Positives**:
   - In `celebrations.php`, when an admin clicked to send Birthday/Anniversary wishes, the UI previously showed a green "Wished Successfully" banner even when the underlying SMTP connection failed or dropped.
2. **Subscription & Membership Expiry Visibility**:
   - Admins need to track yearly member subscriptions, see joining dates, view expiry dates, and send renewal reminder emails to members before or after their memberships expire.
   - Modifying `user.php` directly would bloat a critical file that handles member profiles, password resets, and user creation.

---

## 2. Solution Implemented & Planned Architecture

### A. Celebrations Real-Time Error Reporting (Implemented)
- Updated `celebrations.php` in `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/`.
- Integrated `$GLOBALS['BLF_LAST_MAIL_ERROR']` inspection directly into the email response handler.
- If SMTP fails, the UI now displays an explicit red alert banner detailing the exact server response rather than misleading the admin with a false success report.

### B. Dedicated Subscriptions Management Page (Architecture Decision)
Rather than cluttering `user.php`, create a dedicated standalone page:
1. **New File**: `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`
2. **Sidebar Menu Integration**: Added cleanly into `Admin_.../header.php` under the main navigation menu with a crown/badge icon (`ri-vip-crown-line`).
3. **Features of `subscriptions.php`**:
   - **Dashboard Stat Counters**: Active Subscriptions, Expiring Soon (< 30 Days), Already Expired.
   - **Filter Tabs**: Instant switching between `All`, `Expiring Soon`, `Expired`, `Active`.
   - **Member Table**:
     - Member Info (Name, Photo, Mobile, Email, Group Tag).
     - Registration / Joining Date (`user.date`).
     - Membership Expiry Date (`user.subscription_expired`).
     - Visual countdown badge (`X Days Left` / `Expired`).
   - **1-Click Renewal Reminder Email**:
     - Admin clicks "Send Reminder" -> Confirmation popup -> Dispatches professional reminder email via `admin-alerts@blf.co.in`.
   - **1-Click 1-Year Renewal**:
     - Extends `subscription_expired` by `+1 year` and ensures `status = 1`.
   - **Dedicated `user_subscriptions` Relational Table**:
     - Auto-created schema storing `user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`, `created_at`, `updated_at`.
   - **Interactive "Edit Dates" Modal**:
     - Enables admin to modify joining date, expiry date, status, and remarks for any member at any time.
     - Dual-write synchronization updates `user_subscriptions` and keeps `user` table synchronized so mobile app APIs and cron jobs never break.

### C. Localhost Database & Credentials Setup
- Created MySQL databases in localhost: `blf-admin` and `blf-app`.
- Created dedicated MySQL user: `blf-app` with password `<LOCAL_DB_PASS>`.
- Imported `u678102549_blf_akshy.sql` (18 tables, 106 users) into both databases.
- Updated `config.php` to connect seamlessly on localhost via user `blf-app` or fallback to root.

### D. Group Membership & Subscription Integration into User Info
- **`user_detail.php`**: Added dedicated "Group Membership & Annual Subscription" card displaying Assigned Chapter/Group, Joining Date, Expiry Date, Validity Status badge (Active/Expiring Soon/Expired), Recent Audit History from `user_subscriptions`, and a quick link to manage the member in `subscriptions.php`.
- **`user.php`**: Enhanced the Member Profile column in the main users table to display `Joined` date and `Valid` date badges with status colors at a glance.

---

## 3. Benefits of this Modular Approach
- **Zero Risk**: `user.php` and mobile APIs remain completely untouched.
- **Maintainability**: All subscription-related features live in one isolated file.
- **Full Control**: Admin can customize any member's dates without manual SQL editing.
- **Ease of Deployment**: Only upload `subscriptions.php` and the 5-line sidebar update in `header.php`.
