# 09: Changes in `config.php`

- **File Path**: `config.php`
- **Category**: Database Connection & Environment Config
- **Impact on Running App**: Live Hostinger credentials remain intact; local connection connects to `blf-admin` with user `blf-app`.

---

## 1. Problem Solved
On localhost/XAMPP, database connection was attempting to reach the old database `u221388083_blf_akshy`. Updated to seamlessly connect to the newly created `blf-admin` database using credentials `blf-app` / `<LOCAL_DB_PASS>` with TCP and root fallbacks.

---

## 2. Exact Changes Made

In `config.php`, around Lines 8–18:

```diff
- // OLD:
- if ($is_local) {
-     $con = @mysqli_connect("localhost", "root", "", "u221388083_blf_akshy");
- }

+ // NEW: Connects to blf-admin using user blf-app with fallback:
+ if ($is_local) {
+     $con = @mysqli_connect("localhost", "blf-app", "<LOCAL_DB_PASS>", "blf-admin");
+     if (!$con) {
+         $con = @mysqli_connect("127.0.0.1", "blf-app", "<LOCAL_DB_PASS>", "blf-admin");
+     }
+     if (!$con) {
+         $con = @mysqli_connect("localhost", "root", "", "blf-admin");
+     }
+     if (!$con) {
+         $con = @mysqli_connect("127.0.0.1", "root", "", "blf-admin");
+     }
+ }
```
