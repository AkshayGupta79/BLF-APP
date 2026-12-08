# 🛡️ BLF (Business Leaders Forum) — Agentic Rules & Security Constitution

> **Scope**: Native PHP 8+, MariaDB/MySQL (`blf-admin` / `blf-app`), Flutter Mobile API, Hostinger/XAMPP.
> **Standard**: Zero-Trust Security, Anti-Hacker Defense, Token-Preserving Surgical Execution.

---

## 🏛️ 1. Core Architectural & Hacker Prevention Invariants (NON-NEGOTIABLE)

### 1.1 Dual-Database Isolation (`blf-admin` vs `blf-app`)
* **Physical Separation**: `blf-admin` (Superadmin, audit, system logs) aur `blf-app` (Members, referrals, 1-to-1, transactions) ke PDO connections alag rahenge.
* **No Cross-DB Raw Joins**: Kabhi bhi cross-database raw queries concatenate mat karo. Hamesha isolated PDO instances use karo.
* **Credentials Security**: Database credentials hamesha `.env` ya secure server environment se load honge. Passwords ko codebase me commit karna strictly banned hai.

### 1.2 SQL Injection & Parameter Tampering (100% Defense)
* **Prepared Statements ONLY**: Har SQL query PDO prepared statements (`prepare()` + `execute([$param])`) ke sath hogi. String interpolation (`"WHERE id = $id"`) STRICTLY PROHIBITED hai.
* **Strict PDO Flags**: Hamesha `PDO::ATTR_EMULATE_PREPARES => false` aur `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` enforce karo.
* **Type-Cast IDs**: Har numeric ID (`user_id`, `group_id`, `referral_id`) query me pass hone se pehle `(int)` cast hoga.

### 1.3 Authentication, Token Verification & Horizontal Privilege Escalation
* **Admin Auth**: Har admin action par `check_admin_token.php` enforce hoga. Expired ya missing tokens par immediate HTTP 401 JSON return karo.
* **Chapter / Role Panel Isolation**: Secondary Role Admin sirf apne chapter (`group_id`) ke data ko view/edit kar sakta hai. Har query me `WHERE group_id = ?` boundary mandatory hai (IDOR prevention).
* **Bcrypt / Argon2**: Passwords sirf `password_hash($pass, PASSWORD_BCRYPT)` se hash honge aur `password_verify()` se validate honge.

### 1.4 XSS, CSRF & Input Sanitization
* **Output Escaping**: Web views me dynamic output hamesha `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')` se sanitize hoga.
* **CSRF Validation**: Sabhi Web POST forms me valid CSRF token mandatory hai.
* **Strict Input Filter**: Mobile API inputs ko `trim()`, `filter_var()`, aur whitelist validation se pass karo.

### 1.5 File Upload Hardening (Avatars, Attachments)
* **Whitelist Only**: Allowed extensions: `['jpg', 'jpeg', 'png', 'webp', 'pdf']`. Kabhi bhi executable extension (`.php`, `.phtml`, `.phar`, `.sh`) allow na karein.
* **MIME Verification**: Extension check ke sath `finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmp)` se real MIME verify karo.
* **Directory Shield**: Har upload folder me direct PHP script execution block karne ke liye `.htaccess` (`Require all denied` for script extensions) mandatory hai.

---

## ⚡ 2. Mobile API & Real-Time Performance Protocols

### 2.1 FastCGI Async Decoupling (ADR-002)
* **Zero Mobile Spinner**: Mobile API (`api/index.php`) par punching actions (Referral, 1-to-1, Thank You Note) ke time:
  1. Primary record database me insert/update karo.
  2. Immediate JSON response emit karo (`{"status": true, "message": "Success", ...}`).
  3. `if (function_exists('fastcgi_finish_request')) { fastcgi_finish_request(); }` call karke mobile connection release karo (<150ms).
  4. Background heavyweight tasks (FCM Push Notifications, SMTP Emails, Admin Alerts) response flush hone ke BAAD execute karo.

### 2.2 Error Handling & Fail-Safe Response
* **Catch `\Throwable`**: Mobile endpoints me fatal errors prevent karne ke liye `try { ... } catch (\Throwable $e)` use karo. Kabhi bhi raw PHP error mobile ko leak mat karo (security information disclosure prevention).
* **Consistent JSON Contract**: Har response standard JSON structure follow karega:
  ```json
  {"status": true|false, "code": 200|400|401|500, "message": "Human readable message", "data": {}}