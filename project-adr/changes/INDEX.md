# Step-by-Step Changes Registry (`project-adr/changes/`)

This directory tracks the active step-by-step progress, audits, diffs, and verification logs for the new staging environment (`public_html/app-admin-2026-oct/` and `u678102549_newblfapp`).

---

## 📑 Step Registry

| Step | Document | Scope / Target | Status |
| :---: | :--- | :--- | :---: |
| **01** | [`01-system-audit-and-sync-roadmap.md`](01-system-audit-and-sync-roadmap.md) | In-depth audit of working components, live discrepancies, and step-by-step execution plan | ✅ Completed |
| **02** | [`02-strict-new-database-and-folder-isolation.md`](02-strict-new-database-and-folder-isolation.md) | Removed all fallback database connections to lock every entry 100% strictly into `u678102549_newblfapp` | ✅ Completed |
| **03** | [`03-live-connection-verified-and-unified-login.md`](03-live-connection-verified-and-unified-login.md) | Verified live DB connection (113 members), unified APK & Web Portal login against `u678102549_newblfapp` | ✅ Completed |
| **04** | [`04-live-sync-files-package.md`](04-live-sync-files-package.md) | Packaged live update zip (`live-sync-oct28.zip`) containing updated subscriptions, user_detail, api, webapp, and showcase | ✅ Completed |
| **05** | [`05-reframe-email-messages-to-match-whatsapp-slip.md`](05-reframe-email-messages-to-match-whatsapp-slip.md) | Reframed all activity emails (P2P, Referral, BAC, Testimonial) to match exact WhatsApp Share & Save slip structure | ✅ Completed |
| **06** | [`06-admin-app-credentials-mail-system.md`](06-admin-app-credentials-mail-system.md) | Admin backend app credentials mailer (`official@blf.co.in`): individual, group bulk, and auto-send checkbox on user creation with 1-to-1 isolation | ✅ Completed |
| **07** | [`07-bcrypt-hashing-solution1-and-subscription-in-mail.md`](07-bcrypt-hashing-solution1-and-subscription-in-mail.md) | Hardened DB bcrypt hashing, CSPRNG temp passwords for hashed accounts, subscription validity box in email (`user_subscriptions`), and POST+CSRF protection | ✅ Completed |
| **06** | [`06-production-security-and-vulnerability-hardening.md`](06-production-security-and-vulnerability-hardening.md) | Zero-downtime security hardening: root `.htaccess` shield, upload MIME check, SQL column sanitization, auto bcrypt migration, and credential cleanup | ✅ Completed |
| **07** | [`07-member-web-portal-browser-punching-parity.md`](07-member-web-portal-browser-punching-parity.md) | Web Portal (`webapp/`): Fixed API contract mismatches, punch Referral, 1-to-1 P2P, TYFCB notes, Visitor registration, and Slips history | ✅ Completed |

---

## 🎯 Next Immediate Steps
1. Upload `blf-webapp-release.zip` into `public_html/app-admin-2026-oct/webapp/` on Hostinger.
2. Verify browser login and end-to-end punch in desktop/mobile browser.

