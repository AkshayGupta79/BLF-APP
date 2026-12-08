# BLF Project Architecture Decision Records (ADR) & Change Log

This directory serves as the centralized technical registry of all architecture decisions, bug fixes, performance optimizations, and feature additions completed in this codebase.

---

## Directory Structure & Index

| Directory | ADR File | Title & Scope |
| :--- | :--- | :--- |
| **`mail/`** | [ADR-001](mail/ADR-001-smtp-and-mailer-service.md) | **Centralized SMTP Email Service & Deliverability Architecture**<br>• PHPMailer migration, Port 465 SSL, anti-spam headers (List-Unsubscribe, AltBody, envelope alignment).<br>• 5 isolated sender identities (`official`, `admin-alerts`, `alerts`, `birthday-alerts`, `anniversary-alerts`). |
| **`performance/`** | [ADR-002](performance/ADR-002-api-response-fastcgi-decoupling.md) | **API Response Decoupling via FastCGI & Asynchronous Processing**<br>• Solved mobile app hanging / infinite spinning loader ("round circle").<br>• Non-blocking `fastcgi_finish_request()` decouples UI responses (<150ms) from SMTP socket connections. |
| **`application/`** | [ADR-003](application/ADR-003-mobile-api-punching-and-login-fixes.md) | **Mobile API Punching, P2P Notifications & Login Error Handling**<br>• Added automated 1-to-1 / P2P meeting notification emails to meeting partners.<br>• Custom, polite login error message for wrong credentials. |
| **`admin/`** | [ADR-004](admin/ADR-004-admin-celebrations-and-subscriptions-architecture.md) | **Admin Panel Celebrations Feedback & Subscriptions Architecture**<br>• Accurate SMTP error logging in celebrations UI (no false positives).<br>• Modular plan for dedicated `subscriptions.php` page and sidebar integration. |

---

## Master Checklist of Updated Project Files

When preparing to upload or deploy code to the live server (Hostinger):

1. **`api/mailer.php`** — SMTP engine with anti-spam headers and multi-path loader.
2. **`api/index.php`** — FastCGI fast response flushing, P2P meeting email, polite login error message.
3. **`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php`** — Admin panel SMTP engine.
4. **`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/celebrations.php`** — Accurate error reporting for birthday/anniversary wishes.
5. **`OtherPanel_FGH55453w359Z46G654EvF5fgvbh45GjY/mailer.php`** — Secondary panel SMTP engine.
6. **`test_mail.php`** — Standalone diagnostic tool for testing live email delivery.
7. **`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`** — Dedicated membership yearly subscriptions page with stats, filters, 1-click renewal reminders, and 1-year renewals.
8. **`Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/header.php`** — Sidebar navigation link for Subscriptions.
