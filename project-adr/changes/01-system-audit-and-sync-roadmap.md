# System Audit, Current Status & Step-by-Step Implementation Roadmap

**Date**: 28-October-2026  
**Environment**: Local (`blf-admin-7-oct`) & Live Server (`public_html/app-admin-2026-oct/`)  
**Database**: Local (`blf-admin`) & Live Staging (`u678102549_newblfapp`)  

---

## 1. Executive Summary

We conducted a complete, live server and codebase audit across:
1. **Database layer**: Schema, data integrity, user counts, and relational `user_subscriptions` table.
2. **Mobile App APIs & APK configuration**: Endpoint routing, image serving, authentication, auto-block enforcement.
3. **Admin Panel**: Authentication, subscription dashboard, date editing, 1-click controls, and email notification system.

All core mobile app APIs, database tables, and image rendering are working with **zero errors**.
However, our live inspection revealed that the live server in `app-admin-2026-oct` is running an **earlier build** of `subscriptions.php` and `user_detail.php`. The newer smart auto-stacking calculation and reminder mail buttons developed locally need to be deployed step-by-step.

---

## 2. In-Depth Status: What is Working Properly

| Component | Status | Details |
| :--- | :---: | :--- |
| **Live Database (`u678102549_newblfapp`)** | ✅ 100% Operational | 115 members loaded, MariaDB connection tested via API. Credentials active in `config.php`. |
| **Live API (`app-admin-2026-oct/api/index.php`)** | ✅ 100% Operational | Fast response (<120ms). Strict POST security (`GET` returns `405`). `count_table_row` & `subscription_history` tested. |
| **Image Serving (`app-admin-2026-oct/img/`)** | ✅ 100% Operational | Images return `HTTP 200 OK`. Directory listing blocked by `.htaccess` (`HTTP 403 Forbidden`). |
| **Admin Panel Login** | ✅ 100% Operational | `login.php` authenticates against new database. Unauthenticated access cleanly redirects (`HTTP 302`). |
| **Mobile App Auto-Block on Expiry** | ✅ 100% Operational | Implemented in `api/index.php` (`userLogin`) and `home_controller.dart` (`_isMembershipBlocked`). Rejected users receive clear expiry message. |
| **Relational Ledger `user_subscriptions`** | ✅ 100% Operational | Stores audit records of joining, renewal terms, and admin edits. |

---

## 3. Discrepancies Found on Live Server: What Needs to be Updated & Why

### Discrepancy 1: `subscriptions.php` is Outdated on Live Server
- **Current State on Live**: The server has an older version that supports status toggle, but lacks:
  1. **Smart Auto-Stacking**: Inclusive 1-year formula (`Joining Date + 1 Year - 1 Day`) and queue stacking for early renewals (`Current Expiry + 1 Year`).
  2. **1-Click Reminder Email Button**: The contextual email button on each row (`action=send_reminder_email`).
  3. **Real-Time Modal Auto-Calc**: JavaScript in the modal that auto-calculates `-1 day` on selecting dates.
- **Why Update**: Prevents admins from calculating renewal dates incorrectly and enables 1-click renewal alert emails.

### Discrepancy 2: `user_detail.php` is Missing Step 11 Controls on Live Server
- **Current State on Live**: Displays subscription card and audit history, but lacks the 1-click status toggle, auto-block switch, and direct email reminder button on the member's profile.
- **Why Update**: Allows admin to manage member status and send reminders directly from the user's profile page.

### Discrepancy 3: `config.php` FCM Path Fallback
- **Current State on Live**: Does not yet have the fallback for the new server folder `/home/u678102549/domains/blf.co.in/public_html/app-admin-2026-oct/firebase-service-account.json`.
- **Why Update**: Guarantees Firebase Push Notifications (FCM) resolve the service account file in the new folder.

### Discrepancy 4: Hostinger Automated Daily Cron Job
- **Current State on Live**: Auto-blocking and reminder checks currently run when admin opens `subscriptions.php`.
- **Why Update**: If admin doesn't open the panel for days, automated reminder emails won't be dispatched. A daily cron job calling `api/subscription_reminders.php` ensures 24/7 background automation.

### Discrepancy 5: Client Presentation HTML (`admin-updates.html`)
- **Current State on Live**: Not yet placed in `public_html/app-admin-2026-oct/`.
- **Why Update**: Allows client to access `https://blf.co.in/app-admin-2026-oct/admin-updates.html` directly from browser to view all feature updates.

---

## 4. Step-by-Step Action Plan

We will proceed step-by-step, recording each step in this `project-adr/changes/` directory:

1. **Step 1**: Sync & verify `config.php` (new server folder FCM fallback).
2. **Step 2**: Sync & verify [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php) (Smart stacking + Contextual mailer).
3. **Step 3**: Sync & verify [`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php) (Profile status toggles & mail button).
4. **Step 4**: Deploy client showcase [`admin-updates.html`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/admin-updates.html) to live server.
5. **Step 5**: Setup Hostinger automated cron job URL for midnight background enforcement.
