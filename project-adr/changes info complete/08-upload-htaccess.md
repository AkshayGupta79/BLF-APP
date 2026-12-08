# 08: New File `img/.htaccess`

- **File Path**: `img/.htaccess`
- **Category**: Upload Directory Security Shield
- **Type**: **NEW FILE**
- **Impact on Running App**: Zero. Legitimate images and documents are 100% accessible to mobile apps and browsers.

---

## 1. Problem Solved
Without this file, anyone uploading an avatar or attachment could theoretically upload an executable `.php` file and run it on the server (Remote Code Execution / Hacker exploit).

---

## 2. Exact Contents of `img/.htaccess`

Create a file named `.htaccess` inside your `img/` folder with these exact contents:

```apache
# Security Shield: Prevent PHP and Script Execution in Uploads Directory
<FilesMatch "(?i)\.(php|php[0-9]|phtml|phar|sh|pl|cgi|asp|aspx|py)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>

# Ensure image and document delivery remains 100% accessible
<FilesMatch "(?i)\.(jpg|jpeg|png|gif|webp|svg|bmp|ico|pdf|doc|docx|xls|xlsx)$">
    <IfModule mod_authz_core.c>
        Require all granted
    </IfModule>
    <IfModule !mod_authz_core.c>
        Allow from all
    </IfModule>
</FilesMatch>

Options -ExecCGI -Indexes
```
