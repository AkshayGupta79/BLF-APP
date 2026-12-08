# Change 12: New Server Folder (`app-admin-2026-oct`), New Database & APK Endpoints Verification

## 1. Overview
The user set up a new server environment and staging database on Hostinger with new paths and credentials:
- **Server Folder**: `public_html/app-admin-2026-oct/`
- **Database**: `u678102549_newblfapp` (User: `u678102549_updateblf`, Password: `<LIVE_DB_PASS>`)
- **SQL Dump**: `blf-app-new.sql` (contains `user_subscriptions` and `user.auto_block_on_expiry`)
- **API URL**: `https://blf.co.in/app-admin-2026-oct/api/index.php`
- **Images URL**: `https://blf.co.in/app-admin-2026-oct/img/`
- **Admin Panel URL**: `https://blf.co.in/app-admin-2026-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/`

---

## 2. Target File 1: `blf-app/lib/utils/api_config.dart`
### Verification:
```dart
class ApiConfig {
  static const bool useLocal = false;

  static const String localBaseUrl = "http://192.168.1.35/blf-admin-7-oct/";
  static const String liveBaseUrl = "https://blf.co.in/app-admin-2026-oct/";

  static const String baseUrl = useLocal ? localBaseUrl : liveBaseUrl;
  static const String apiUrl = "${baseUrl}api/index.php";
  static const String imgUrl = "${baseUrl}img/";
}
```
- When `useLocal = false`, `liveBaseUrl` targets `https://blf.co.in/app-admin-2026-oct/`.
- All mobile app services (Login, Home, Directory, P2P, Testimonials, Visitors, Gallery, etc.) resolve to `apiUrl` and `imgUrl` correctly.

---

## 3. Target File 2: `config.php`
### Lines ~110-117:
Updated FCM service account JSON resolution chain to recognize the new server directory path:

#### Before:
```php
if (!$is_local && !defined('FCM_SERVICE_ACCOUNT_JSON')) {
    if (file_exists(__DIR__ . '/firebase-service-account.json')) {
        define('FCM_SERVICE_ACCOUNT_JSON', __DIR__ . '/firebase-service-account.json');
    } else {
        define('FCM_SERVICE_ACCOUNT_JSON', '/home/u678102549/domains/blf.co.in/public_html/blf-app-admin/firebase-service-account.json');
    }
}
```

#### After:
```php
if (!$is_local && !defined('FCM_SERVICE_ACCOUNT_JSON')) {
    if (file_exists(__DIR__ . '/firebase-service-account.json')) {
        define('FCM_SERVICE_ACCOUNT_JSON', __DIR__ . '/firebase-service-account.json');
    } elseif (file_exists('/home/u678102549/domains/blf.co.in/public_html/app-admin-2026-oct/firebase-service-account.json')) {
        define('FCM_SERVICE_ACCOUNT_JSON', '/home/u678102549/domains/blf.co.in/public_html/app-admin-2026-oct/firebase-service-account.json');
    } else {
        define('FCM_SERVICE_ACCOUNT_JSON', '/home/u678102549/domains/blf.co.in/public_html/blf-app-admin/firebase-service-account.json');
    }
}
```

---

## 4. Live Verification Results
1. **API Endpoint (`https://blf.co.in/app-admin-2026-oct/api/index.php`)**:
   - HTTP POST response: `{"status":false,"message":"Invalid Action"}`
   - Confirmed live, reachable, and active.
2. **Images Endpoint (`https://blf.co.in/app-admin-2026-oct/img/`)**:
   - Directory root returns `HTTP 403 Forbidden` (Directory browsing disabled by `.htaccess`, as intended for security).
   - Direct image request (`69a004aed271b_1772094638.png`) returns `HTTP 200 OK` (234 KB PNG).
3. **Admin Panel (`https://blf.co.in/app-admin-2026-oct/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/`)**:
   - Clean `302 Found` redirect to `login.php`.
   - `login.php` renders `HTTP 200 OK` without database or PHP warnings/errors.
4. **SQL Dump (`blf-app-new.sql`)**:
   - Verified contains `CREATE TABLE IF NOT EXISTS user_subscriptions` + initial seeding logic.
   - Verified `user` table includes `status`, `auto_block_on_expiry`, `grace_until`, `subscription_expired`.
