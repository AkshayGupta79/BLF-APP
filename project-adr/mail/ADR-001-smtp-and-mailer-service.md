# ADR-001: Centralized SMTP Email Service & Deliverability Architecture

- **Status**: Implemented & Verified
- **Date**: 2026-10-06
- **Category**: Mail & Communications
- **Affected Files**:
  - `api/mailer.php`
  - `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/mailer.php`
  - `OtherPanel_FGH55453w359Z46G654EvF5fgvbh45GjY/mailer.php`
  - `test_mail.php` (Root diagnostic tool)

---

## 1. Problem Statement & Context
1. **Spam Box Delivery**: Emails sent from the application were landing directly in the Spam/Junk folder or failing silently because of:
   - Use of native PHP `mail()` function with raw headers.
   - Missing RFC compliance (Missing `Message-ID`, missing `Date`, mismatched envelope `Return-Path`).
   - Single-part HTML body without plain-text fallback (`AltBody`).
   - Missing `List-Unsubscribe` header.
2. **Hardcoded & Inconsistent Sockets**: Several files were attempting raw socket connections or legacy SMTP without SSL verification options suited for Hostinger shared hosting.

---

## 2. Solution Implemented

### A. Centralized RFC-Compliant PHPMailer Engine
Implemented a unified `sendBlfMail($toEmail, $toName, $subject, $htmlBody, $accountKey, $extraOptions)` function across all panels (`api/mailer.php`, `Admin_.../mailer.php`, `OtherPanel_.../mailer.php`).

### B. Account Mapping & Isolation
Configured dedicated verified sender addresses on Hostinger SMTP (`smtp.hostinger.com`, Port `465`, SMTPS):
- `official`: `official@blf.co.in` (Default transactional & notifications)
- `admin`: `admin-alerts@blf.co.in` (Admin alerts, reminders, operations)
- `alerts`: `alerts@blf.co.in` (Member transactional punching alerts)
- `birthday`: `birthday-alerts@blf.co.in` (Birthday celebration wishes)
- `anniversary`: `anniversary-alerts@blf.co.in` (Anniversary celebration wishes)

### C. Spam Prevention Measures
1. **Multipart Alternative (`AltBody`)**: Automatically converts HTML email into clean plain text fallback using `strip_tags()` so spam filters don't flag the email as malicious HTML.
2. **List-Unsubscribe Headers**: Added `<mailto:...>` and `<https://blf.co.in/unsubscribe>` headers to satisfy Gmail and Yahoo 2024+ sender requirements.
3. **Envelope Alignment**: Aligned `Return-Path` and `From` to match the authenticated SMTP user identity.
4. **Hostinger SSL Compatibility**: Added `SMTPOptions` (`verify_peer => false, verify_peer_name => false`) to prevent OpenSSL certificate handshake failures on shared hosting environments.

### D. Multi-Path Robust Autoloading
To prevent fatal errors in case Composer is not installed on the live server, mailer looks across 4 fallback paths:
1. `vendor/autoload.php`
2. `phpmailer/src/PHPMailer.php`
3. `../phpmailer/src/PHPMailer.php`
4. `../../phpmailer/src/PHPMailer.php`

### E. Diagnostic Script (`test_mail.php`)
Created a standalone web test tool at project root to verify SMTP connection, port access, credentials, and send test emails with full debugging output without affecting live traffic.

---

## 3. Verification & Results
- All SMTP accounts verified with successful handshake to `smtp.hostinger.com:465`.
- Error trapping uses `$GLOBALS['BLF_LAST_MAIL_ERROR']` so callers can inspect failures cleanly without script termination.
