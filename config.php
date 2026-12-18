<?php
require_once __DIR__ . '/env_loader.php';

$is_local = (isset($_SERVER['HTTP_HOST']) && (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false
        // Local WiFi IP (phone testing against XAMPP), e.g. 192.168.1.35 / 10.0.2.2
        || preg_match('/^(192\.168\.|10\.)\d+\.\d+(:\d+)?$/', $_SERVER['HTTP_HOST']))) || php_sapi_name() === 'cli';

// Disable automatic PHP 8.1+ mysqli exceptions for graceful connection handling
mysqli_report(MYSQLI_REPORT_OFF);

$con = false;
$db_errors = [];

if ($is_local) {
    $localDb   = blf_env('LOCAL_DB_NAME', 'blf-admin');
    $localUser = blf_env('LOCAL_DB_USER', 'blf-app');
    $localPass = blf_env('LOCAL_DB_PASS', '');
    $rootUser  = blf_env('LOCAL_DB_ROOT_USER', 'root');
    $rootPass  = blf_env('LOCAL_DB_ROOT_PASS', '');
    $localHosts = array_unique([blf_env('LOCAL_DB_HOST', 'localhost'), '127.0.0.1']);

    $candidates = [];
    foreach ($localHosts as $h) {
        if ($localUser !== '') {
            $candidates[] = [$h, $localUser, $localPass, $localDb];
        }
    }
    foreach ($localHosts as $h) {
        if ($rootUser !== '') {
            $candidates[] = [$h, $rootUser, $rootPass, $localDb];
        }
    }

    foreach ($candidates as list($h, $u, $p, $d)) {
        $con = @mysqli_connect($h, $u, $p, $d);
        if ($con && !$con->connect_errno) {
            break;
        }
    }
} else {
    $liveHost    = blf_env('LIVE_DB_HOST', 'localhost');
    $liveUser    = blf_env('LIVE_DB_USER', '');
    $livePass    = blf_env('LIVE_DB_PASS', '');
    $liveDb      = blf_env('LIVE_DB_NAME', '');
    $liveAltUser = blf_env('LIVE_DB_ALT_USER', '');
    $liveAltDb   = blf_env('LIVE_DB_ALT_NAME', '');

    $candidates = [];
    if ($liveUser !== '' && $liveDb !== '') {
        $candidates[] = [$liveHost, $liveUser, $livePass, $liveDb];
        if ($liveHost !== '127.0.0.1') {
            $candidates[] = ['127.0.0.1', $liveUser, $livePass, $liveDb];
        }
    }
    if ($liveAltUser !== '' && $liveAltDb !== '') {
        $candidates[] = [$liveHost, $liveAltUser, $livePass, $liveAltDb];
        if ($liveHost !== '127.0.0.1') {
            $candidates[] = ['127.0.0.1', $liveAltUser, $livePass, $liveAltDb];
        }
    }

    foreach ($candidates as $idx => list($h, $u, $p, $d)) {
        $con = @mysqli_connect($h, $u, $p, $d);
        if ($con && !$con->connect_errno) {
            break;
        }
        $db_errors[] = "Attempt " . ($idx + 1) . " ({$h}): " . mysqli_connect_error();
    }
    if (empty($candidates)) {
        $db_errors[] = "Database credentials missing in .env";
    }
}

// Check connection status
if (!$con || $con->connect_errno) {
    $err = !empty($db_errors) ? implode("<br>", $db_errors) : ($con ? $con->connect_error : mysqli_connect_error());
    echo "<div style='font-family:sans-serif; padding:24px; background:#fee2e2; color:#991b1b; border:1px solid #f87171; border-radius:10px; max-width:650px; margin:40px auto;'>";
    echo "<h3 style='margin:0 0 10px; font-size:18px;'>⚠️ Live Database Credentials Needed</h3>";
    echo "<p style='margin:0 0 12px; font-size:14px;'>Hostinger MySQL connection failed:<br><strong>" . $err . "</strong></p>";
    echo "<hr style='border:0; border-top:1px solid #fca5a5; margin:12px 0;'>";
    echo "<p style='margin:0; font-size:13px; line-height:1.6;'>Please open your Hostinger cPanel ➔ <strong>MySQL Databases</strong>, copy your live database name, user, and password, and paste them into <code>config.php</code> on line 12.</p>";
    echo "</div>";
    exit();
}

$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
$protocol = $is_https ? 'https' : 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
$complete_url = $protocol . '://' . $host . $request_uri;
$parsed_url = parse_url($complete_url);
$url_file_name = isset($parsed_url['path']) ? basename($parsed_url['path']) : '';

if (!defined('API_BASE_URL')) {
    $raw_doc_root = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $real_doc_root = realpath($raw_doc_root) ?: $raw_doc_root;
    $real_dir_path = realpath(__DIR__) ?: __DIR__;

    $doc_root = str_replace('\\', '/', $real_doc_root);
    $dir_path = str_replace('\\', '/', $real_dir_path);

    $sub_path = str_replace($doc_root, '', $dir_path);
    $sub_path = '/' . trim($sub_path, '/') . '/';
    if ($sub_path === '//') { $sub_path = '/'; }

    define('API_BASE_URL', $protocol . '://' . $host . $sub_path . 'api/index.php');
}

date_default_timezone_set("Asia/Calcutta");
$updated_date_time= date('d-m-Y | H:i:s');
$current_time = date('Y-m-d H:i:s');
$udate= date('YmdHis');
$date= date('Y-m-d');
$normal_date= date('d-m-Y');
$time= date('H:i:s');
$y=date('Y');
$m= date('m');

$allowed_hosts = ['bhartiyacoders.com', 'blf.co.in', 'www.blf.co.in'];
if(!$is_local && !in_array($host, $allowed_hosts) && strpos($host, 'blf.co.in') === false)
{
  echo ("<script LANGUAGE='JavaScript'>
  window.location.href='logout.php';
  </script>");
}

$query_string = $_SERVER['QUERY_STRING'] ?? '';
$full_url = $complete_url;
if (!empty($query_string) && strpos($full_url, '?') === false) {
    $full_url .= '?' . $query_string;
}

// ─── Hostinger Email & SMTP Configuration ─────────────────────────────────────
if (!defined('MAIL_FROM_EMAIL')) define('MAIL_FROM_EMAIL', blf_env('MAIL_FROM_EMAIL', 'alerts@blf.co.in'));
if (!defined('MAIL_FROM_NAME'))  define('MAIL_FROM_NAME',  blf_env('MAIL_FROM_NAME', 'BLF'));
if (!defined('SMTP_HOST'))        define('SMTP_HOST',        blf_env('SMTP_HOST', 'smtp.hostinger.com'));
if (!defined('SMTP_PORT'))        define('SMTP_PORT',        (int)blf_env('SMTP_PORT', '465'));
if (!defined('SMTP_USER'))        define('SMTP_USER',        blf_env('SMTP_USER', 'alerts@blf.co.in'));
if (!defined('SMTP_PASS'))        define('SMTP_PASS',        blf_env('SMTP_PASS', ''));


// FCM Service Account JSON resolution
if (!$is_local && !defined('FCM_SERVICE_ACCOUNT_JSON')) {
    if (file_exists(__DIR__ . '/firebase-service-account.json')) {
        define('FCM_SERVICE_ACCOUNT_JSON', __DIR__ . '/firebase-service-account.json');
    } elseif (file_exists('/home/u678102549/domains/blf.co.in/public_html/app-admin-2026-oct/firebase-service-account.json')) {
        define('FCM_SERVICE_ACCOUNT_JSON', '/home/u678102549/domains/blf.co.in/public_html/app-admin-2026-oct/firebase-service-account.json');
    } else {
        define('FCM_SERVICE_ACCOUNT_JSON', '/home/u678102549/domains/blf.co.in/public_html/blf-app-admin/firebase-service-account.json');
    }
}