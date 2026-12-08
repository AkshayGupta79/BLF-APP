<?php

if (!defined('FCM_OAUTH_CACHE_FILE')) {
    define('FCM_OAUTH_CACHE_FILE', sys_get_temp_dir() . '/blf_fcm_oauth_token.json');
}

if (!defined('FCM_DEBUG_LOG_FILE')) {
    define('FCM_DEBUG_LOG_FILE', __DIR__ . '/blf_fcm_debug.log');
}

// Writes directly to a file regardless of the server's log_errors/error_log ini
// settings, since error_log() silently no-ops when log_errors is Off.
function fcmDebugLog($message) {
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n";
    @file_put_contents(FCM_DEBUG_LOG_FILE, $line, FILE_APPEND | LOCK_EX);
}

function fcmGetProjectId() {
    if (defined('FCM_PROJECT_ID') && FCM_PROJECT_ID) {
        return FCM_PROJECT_ID;
    }

    $creds = fcmServiceAccountCredentials();
    return $creds['project_id'] ?? null;
}

if (!defined('FCM_SERVICE_ACCOUNT_JSON')) {
    // Bypass PHP's stat/realpath cache — a negative lookup from before the
    // credentials file existed can otherwise stick around and keep resolving
    // to the wrong fallback path.
    clearstatcache(true);

    $candidate = __DIR__ . '/../firebase-service-account.json';
    if (file_exists($candidate)) {
        define('FCM_SERVICE_ACCOUNT_JSON', $candidate);
    } else {
        $candidate = __DIR__ . '/../../firebase-service-account.json';
        if (file_exists($candidate)) {
            define('FCM_SERVICE_ACCOUNT_JSON', $candidate);
        } else {
            // Safe server-side fallback path outside the web root
            $candidate = '/home/u221388083/secrets/blf-firebase-service-account.json';
            if (file_exists($candidate)) {
                define('FCM_SERVICE_ACCOUNT_JSON', $candidate);
            }
        }
    }
}

function fcmNormalizeNotificationDetail($detail) {
    if (!is_string($detail)) {
        return $detail;
    }

    return str_replace(
        ['\\r\\n', '\\n', '\\r'],
        ["\r\n", "\n", "\r"],
        $detail
    );
}

function fcmServiceAccountCredentials() {
    if (!defined('FCM_SERVICE_ACCOUNT_JSON') || !FCM_SERVICE_ACCOUNT_JSON) {
        fcmDebugLog('fcmServiceAccountCredentials: FCM_SERVICE_ACCOUNT_JSON not defined (file not found at any candidate path)');
        return null;
    }

    if (!file_exists(FCM_SERVICE_ACCOUNT_JSON)) {
        fcmDebugLog('fcmServiceAccountCredentials: file does not exist at ' . FCM_SERVICE_ACCOUNT_JSON);
        return null;
    }

    $content = file_get_contents(FCM_SERVICE_ACCOUNT_JSON);
    if (!$content) {
        fcmDebugLog('fcmServiceAccountCredentials: file empty/unreadable at ' . FCM_SERVICE_ACCOUNT_JSON);
        return null;
    }

    $json = json_decode($content, true);
    if (!is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
        fcmDebugLog('fcmServiceAccountCredentials: JSON invalid or missing client_email/private_key at ' . FCM_SERVICE_ACCOUNT_JSON . ' (json_last_error=' . json_last_error_msg() . ')');
        return null;
    }

    fcmDebugLog('fcmServiceAccountCredentials: OK, loaded from ' . FCM_SERVICE_ACCOUNT_JSON . ' project_id=' . ($json['project_id'] ?? 'MISSING') . ' client_email=' . $json['client_email']);
    return $json;
}

function fcmCacheAccessToken($accessToken, $expiresIn) {
    $cache = [
        'access_token' => $accessToken,
        'expiry' => time() + intval($expiresIn) - 30,
    ];
    @file_put_contents(FCM_OAUTH_CACHE_FILE, json_encode($cache));
}

function fcmClearAccessTokenCache() {
    @unlink(FCM_OAUTH_CACHE_FILE);
}

function fcmGetCachedAccessToken() {
    if (!file_exists(FCM_OAUTH_CACHE_FILE)) {
        return null;
    }

    $json = json_decode(@file_get_contents(FCM_OAUTH_CACHE_FILE), true);
    if (!is_array($json) || empty($json['access_token']) || empty($json['expiry'])) {
        return null;
    }

    if ($json['expiry'] <= time()) {
        return null;
    }

    return $json['access_token'];
}

function fcmBase64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function fcmJwtEncode(array $header, array $payload, $privateKey) {
    $header_json = json_encode($header);
    $payload_json = json_encode($payload);
    $unsigned_token = fcmBase64UrlEncode($header_json) . '.' . fcmBase64UrlEncode($payload_json);

    $signature = '';
    $success = openssl_sign($unsigned_token, $signature, $privateKey, OPENSSL_ALGO_SHA256);
    if (!$success) {
        return null;
    }

    return $unsigned_token . '.' . fcmBase64UrlEncode($signature);
}

function fcmRequestAccessToken() {
    $creds = fcmServiceAccountCredentials();
    if (!$creds) {
        fcmDebugLog('fcmRequestAccessToken: aborted, no credentials');
        return null;
    }

    $now = time();
    $assertion = fcmJwtEncode(
        ['alg' => 'RS256', 'typ' => 'JWT'],
        [
            'iss' => $creds['client_email'],
            'sub' => $creds['client_email'],
            'aud' => 'https://oauth2.googleapis.com/token',
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'iat' => $now,
            'exp' => $now + 3600,
        ],
        $creds['private_key']
    );

    if (!$assertion) {
        fcmDebugLog('fcmRequestAccessToken: aborted, openssl_sign failed (bad/corrupt private_key in JSON)');
        return null;
    }

    $body = http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $assertion,
    ]);

    $opts = [
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $body,
            'timeout' => 20,
        ],
    ];

    $response = @file_get_contents('https://oauth2.googleapis.com/token', false, stream_context_create($opts));
    if (!$response) {
        $err = error_get_last();
        fcmDebugLog('fcmRequestAccessToken: aborted, outbound HTTPS request to oauth2.googleapis.com failed (host may block outbound requests / allow_url_fopen off). PHP error: ' . ($err['message'] ?? 'none'));
        return null;
    }

    $data = json_decode($response, true);
    if (empty($data['access_token']) || empty($data['expires_in'])) {
        fcmDebugLog('fcmRequestAccessToken: aborted, unexpected response from Google: ' . $response);
        return null;
    }

    fcmDebugLog('fcmRequestAccessToken: success, got fresh access token');
    fcmCacheAccessToken($data['access_token'], $data['expires_in']);
    return $data['access_token'];
}

function fcmGetAccessToken() {
    $token = fcmGetCachedAccessToken();
    if ($token) {
        return $token;
    }

    return fcmRequestAccessToken();
}

function fcmHttpRequest($url, $headers, $body, &$httpCode = null) {
    if (function_exists('curl_version')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $result;
    }

    $opts = [
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers) . "\r\n",
            'content' => $body,
            'timeout' => 30,
        ],
    ];

    $context = stream_context_create($opts);
    $result = @file_get_contents($url, false, $context);
    if (isset($http_response_header)) {
        foreach ($http_response_header as $headerLine) {
            if (preg_match('#HTTP/\d+\.\d+\s+(\d+)#', $headerLine, $matches)) {
                $httpCode = (int)$matches[1];
                break;
            }
        }
    }

    return $result;
}

function fcmClearUserToken($con, $userId) {
    if (!$userId) {
        return;
    }
    $stmt = $con->prepare('UPDATE user SET fcm_token=NULL WHERE sno=?');
    if ($stmt) {
        $stmt->bind_param('i', $userId);
        $stmt->execute();
    }
}

function fcmSendPush($con, $userId, $fcmToken, $title, $body, $notificationId, $extraData = [], $attempt = 0) {
    fcmDebugLog("fcmSendPush called: userId=$userId notificationId=$notificationId attempt=$attempt tokenLen=" . strlen((string)$fcmToken));

    if (empty($fcmToken) || empty($notificationId)) {
        fcmDebugLog('fcmSendPush: aborted, empty fcmToken or notificationId');
        return false;
    }

    $accessToken = fcmGetAccessToken();
    if (!$accessToken) {
        fcmDebugLog('fcmSendPush: aborted, fcmGetAccessToken() returned null (see fcmServiceAccountCredentials logs above)');
        return false;
    }
    fcmDebugLog('fcmSendPush: got access token, len=' . strlen($accessToken));

    $dataPayload = ['sno' => (string) $notificationId];
    foreach ($extraData as $k => $v) {
        $dataPayload[$k] = (string) $v;
    }

    $payload = json_encode([
        'message' => [
            'token' => $fcmToken,
            'notification' => [
                'title' => (string) $title,
                'body' => (string) $body,
            ],
            'data' => $dataPayload,
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'channel_id' => 'blf_channel_v1',
                    'sound' => 'default',
                    'default_sound' => true,
                    'default_vibrate_timings' => true,
                    'notification_priority' => 'PRIORITY_HIGH',
                ],
            ],
            'apns' => [
                'payload' => [
                    'aps' => [
                        'alert' => [
                            'title' => (string) $title,
                            'body' => (string) $body,
                        ],
                        'sound' => 'default',
                        'badge' => 1,
                        'content-available' => 1,
                    ],
                ],
                'headers' => [
                    'apns-priority' => '10',
                    'apns-push-type' => 'alert',
                ],
            ],
        ],
    ]);

    $projectId = fcmGetProjectId();
    if (empty($projectId)) {
        fcmDebugLog('fcmSendPush: aborted, fcmGetProjectId() returned empty');
        return false;
    }

    $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($projectId) . '/messages:send';
    $headers = [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json',
    ];

    $responseBody = fcmHttpRequest($url, $headers, $payload, $httpCode);

    // Debug: log full response (HTTP code + body + request payload) to PHP error log
    $logPayload = [
        'url' => $url,
        'projectId' => $projectId,
        'userId' => $userId,
        'notificationId' => $notificationId,
        'attempt' => $attempt,
        'httpCode' => $httpCode,
        'responseBody' => $responseBody,
    ];
    // Avoid throwing errors if json_encode fails
    $encoded = @json_encode($logPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    fcmDebugLog('fcmSendPush result: ' . ($encoded !== false ? $encoded : print_r($logPayload, true)));

    if (!$responseBody) {
        fcmDebugLog('fcmSendPush: Empty response body for notification ' . $notificationId . ' (curl/network failure, or file_get_contents blocked on this host)');
        return false;
    }

    $response = json_decode($responseBody, true);
    $status = $response['error']['status'] ?? '';
    $message = $response['error']['message'] ?? '';

    if ($httpCode === 200 && isset($response['name'])) {
        return true;
    }

    if (in_array($httpCode, [401, 403], true) || in_array($status, ['UNAUTHENTICATED', 'PERMISSION_DENIED'], true)) {
        if ($attempt === 0) {
            fcmClearAccessTokenCache();
            return fcmSendPush($con, $userId, $fcmToken, $title, $body, $notificationId, $extraData, 1);
        }
        return false;
    }

    if (in_array($httpCode, [429, 503], true) || in_array($status, ['RESOURCE_EXHAUSTED', 'UNAVAILABLE'], true)) {
        if ($attempt < 2) {
            usleep(500000 * ($attempt + 1));
            return fcmSendPush($con, $userId, $fcmToken, $title, $body, $notificationId, $extraData, $attempt + 1);
        }
        return false;
    }

    if ($httpCode === 404 || $status === 'UNREGISTERED' || stripos($message, 'unregistered') !== false) {
        fcmClearUserToken($con, $userId);
        return false;
    }

    return false;
}

function fcmSendNotificationByNotificationId($con, $notificationId) {
    fcmDebugLog("fcmSendNotificationByNotificationId called: notificationId=" . var_export($notificationId, true));

    if (!$notificationId) {
        fcmDebugLog('fcmSendNotificationByNotificationId: aborted, empty notificationId');
        return false;
    }

    $stmt = $con->prepare('SELECT sno, user_id, notification_title, notification_detail, notification_type FROM notification WHERE sno = ?');
    if (!$stmt) {
        fcmDebugLog('fcmSendNotificationByNotificationId: aborted, prepare() failed: ' . $con->error);
        return false;
    }

    $stmt->bind_param('i', $notificationId);
    $stmt->execute();
    $result = $stmt->get_result();
    $notification = $result ? $result->fetch_assoc() : null;
    if (!$notification) {
        fcmDebugLog('fcmSendNotificationByNotificationId: aborted, no notification row found for sno=' . $notificationId);
        return false;
    }

    $title = $notification['notification_title'] ?? '';
    $body = $notification['notification_detail'] ?? '';
    $messageType = $notification['notification_type'] ?? '';
    $userId = (int) $notification['user_id'];

    $body = trim($body);
    if ($userId === 0) {
        $res = $con->query("SELECT sno, fcm_token FROM user WHERE status='1' AND fcm_token IS NOT NULL AND fcm_token != ''");
        if (!$res) {
            fcmDebugLog('fcmSendNotificationByNotificationId: aborted, broadcast query failed: ' . $con->error);
            return false;
        }

        fcmDebugLog('fcmSendNotificationByNotificationId: broadcast mode, ' . $res->num_rows . ' users with a saved fcm_token');

        $sent = false;
        while ($user = $res->fetch_assoc()) {
            $token = trim($user['fcm_token'] ?? '');
            if (empty($token)) {
                continue;
            }
            if (fcmSendPush($con, (int) $user['sno'], $token, $title, $body, $notificationId, ['notification_type' => $messageType])) {
                $sent = true;
            }
        }
        return $sent;
    }

    $stmtUser = $con->prepare('SELECT fcm_token FROM user WHERE sno = ? LIMIT 1');
    if (!$stmtUser) {
        fcmDebugLog('fcmSendNotificationByNotificationId: aborted, user prepare() failed: ' . $con->error);
        return false;
    }

    $stmtUser->bind_param('i', $userId);
    $stmtUser->execute();
    $userResult = $stmtUser->get_result();
    $user = $userResult ? $userResult->fetch_assoc() : null;
    $token = trim($user['fcm_token'] ?? '');
    if (empty($token)) {
        fcmDebugLog('fcmSendNotificationByNotificationId: aborted, user sno=' . $userId . ' has no fcm_token saved');
        return false;
    }

    return fcmSendPush($con, $userId, $token, $title, $body, $notificationId, ['notification_type' => $messageType]);
}