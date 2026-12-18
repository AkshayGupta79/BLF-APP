<?php
/**
 * BLF Member Web Portal - Unified API Bridge
 * Serves web portal requests safely with full CORS & Preflight support.
 * Allows seamless switching between Local XAMPP and Live Hostinger API.
 * STRICTLY ENCAPSULATED INSIDE webapp/ - ZERO changes to core files.
 */

// Disable automatic mysqli exception throws for graceful connection detection
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

// Allow CORS from any laptop origin/browser
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Origin, Accept");
header("Content-Type: application/json; charset=UTF-8");

// Handle Preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuration: Mirror blf-app/lib/utils/api_config.dart
define('LIVE_API_URL', 'https://blf.co.in/app-admin-2026-oct/api/index.php');

// Read raw JSON or POST input
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);
if (!is_array($input) || empty($input)) {
    $input = $_POST;
}

// Extract Authorization token if passed in headers or body
$token = '';
if (isset($input['token']) && !empty($input['token'])) {
    $token = $input['token'];
} elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $token = $_SERVER['HTTP_AUTHORIZATION'];
} elseif (function_exists('getallheaders')) {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? $headers['authorization'] ?? '';
}

// Determine target backend: Default to LIVE API matching Flutter mobile app (useLocal = false)
$backendMode = $_GET['backend'] ?? '';
$isLocal = (isset($_SERVER['HTTP_HOST']) && (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false)) || php_sapi_name() === 'cli';

// Default to live Hostinger API on localhost unless ?backend=local is requested
$useLive = ($backendMode !== 'local') && ($isLocal || $backendMode === 'live' || !file_exists(__DIR__ . '/../api/index.php'));

if ($useLive) {
    // Forward to Live Hostinger API via cURL
    if (!function_exists('curl_init')) {
        echo json_encode(["status" => false, "message" => "cURL extension required for live bridge"]);
        exit();
    }

    $ch = curl_init(LIVE_API_URL);

    if (!empty($_FILES)) {
        // Forward multipart/form-data including uploaded files
        $postFields = [];
        $flattenPost = function ($arr, $prefix = '') use (&$flattenPost, &$postFields) {
            foreach ($arr as $k => $v) {
                $fieldKey = $prefix === '' ? $k : "{$prefix}[{$k}]";
                if (is_array($v)) {
                    $flattenPost($v, $fieldKey);
                } else {
                    $postFields[$fieldKey] = $v;
                }
            }
        };
        $flattenPost($_POST);

        foreach ($_FILES as $fieldName => $fileInfo) {
            if (!is_array($fileInfo['name']) && $fileInfo['error'] === UPLOAD_ERR_OK) {
                $postFields[$fieldName] = new CURLFile(
                    $fileInfo['tmp_name'],
                    $fileInfo['type'] ?: 'application/octet-stream',
                    $fileInfo['name']
                );
            }
        }

        $httpHeaders = [];
        if (!empty($token)) {
            $httpHeaders[] = 'Authorization: ' . $token;
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    } else {
        $payloadJson = json_encode($input);
        $httpHeaders = [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payloadJson)
        ];
        if (!empty($token)) {
            $httpHeaders[] = 'Authorization: ' . $token;
        }
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payloadJson);
    }

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $httpHeaders);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    $response = curl_exec($ch);
    $curlErr = curl_error($ch);
    // curl_close is a no-op / deprecated in PHP 8.5+

    if ($response === false) {
        echo json_encode([
            "status" => false,
            "message" => "Unable to connect to live BLF server: " . $curlErr
        ]);
        exit();
    }

    echo $response;
    exit();
}

// Execute against Local XAMPP API
$localApiPath = __DIR__ . '/../api/index.php';
if (file_exists($localApiPath)) {
    $_POST = $input;
    if (!empty($token)) {
        $_SERVER['HTTP_AUTHORIZATION'] = $token;
    }

    // Change working directory so all relative paths in api/ work flawlessly
    chdir(__DIR__ . '/../api');

    ob_start();
    include('index.php');
    $output = ob_get_clean();
    echo $output;
    exit();
} else {
    echo json_encode(["status" => false, "message" => "API endpoint not found on server"]);
    exit();
}
