<?php
/**
 * mailer.php — Multi-Channel Hostinger Email Engine for BLF Admin Portal & API
 * Uses PHPMailer for RFC-compliant SMTP transmission with SPF/DKIM/DMARC alignment.
 */

// Load PHPMailer — composer autoload AND/OR standalone fallback for shared hosting
$__mailer_autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($__mailer_autoload)) {
    @include_once $__mailer_autoload;
}

// If vendor only had dompdf (common on shared hosting), load PHPMailer standalone
if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    $__possible_paths = [
        __DIR__ . '/phpmailer',
        dirname(__DIR__) . '/phpmailer',
        dirname(dirname(__DIR__)) . '/phpmailer',
        __DIR__ . '/../api/phpmailer',
        __DIR__ . '/../phpmailer',
        __DIR__ . '/vendor/phpmailer/phpmailer/src'
    ];

    foreach ($__possible_paths as $p) {
        if (file_exists($p . '/PHPMailer.php')) {
            require_once $p . '/Exception.php';
            require_once $p . '/PHPMailer.php';
            require_once $p . '/SMTP.php';
            break;
        }
    }
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!function_exists('blf_env') && file_exists(__DIR__ . '/../env_loader.php')) {
    require_once __DIR__ . '/../env_loader.php';
}
if (!function_exists('blf_env')) {
    function blf_env($key, $default = '') {
        $val = getenv($key);
        return $val !== false ? $val : ($_ENV[$key] ?? ($_SERVER[$key] ?? $default));
    }
}

if (!defined('SMTP_HOST')) {
    define('SMTP_HOST', blf_env('SMTP_HOST', 'smtp.hostinger.com'));
}
if (!defined('SMTP_PORT')) {
    define('SMTP_PORT', (int)blf_env('SMTP_PORT', '465'));
}

if (!function_exists('getBlfMailChannelConfig')) {
/**
 * Get Configuration for Specified Mail Channel
 */
function getBlfMailChannelConfig($mailType = 'data') {
    $channels = [
        'admin' => [
            'from_email' => 'admin-alerts@blf.co.in',
            'from_name'  => 'BLF Admin',
            'smtp_user'  => 'admin-alerts@blf.co.in',
            'smtp_pass'  => defined('SMTP_PASS_ADMIN') ? SMTP_PASS_ADMIN : blf_env('SMTP_PASS_ADMIN', ''),
            'badge'      => 'OFFICIAL ADMIN NOTIFICATION',
            'primary'    => '#004D36',
            'secondary'  => '#0B4F37',
            'accent'     => '#d97706'
        ],
        'data' => [
            'from_email' => 'alerts@blf.co.in',
            'from_name'  => 'BLF Alerts',
            'smtp_user'  => 'alerts@blf.co.in',
            'smtp_pass'  => defined('SMTP_PASS_DATA') ? SMTP_PASS_DATA : blf_env('SMTP_PASS_DATA', defined('SMTP_PASS') ? SMTP_PASS : ''),
            'badge'      => 'BUSINESS ACTIVITY SLIP',
            'primary'    => '#065f46',
            'secondary'  => '#059669',
            'accent'     => '#10b981'
        ],
        'birthday' => [
            'from_email' => 'birthday-alerts@blf.co.in',
            'from_name'  => 'BLF Birthday Wishes',
            'smtp_user'  => 'birthday-alerts@blf.co.in',
            'smtp_pass'  => defined('SMTP_PASS_BIRTHDAY') ? SMTP_PASS_BIRTHDAY : blf_env('SMTP_PASS_BIRTHDAY', ''),
            'badge'      => '🎂 MEMBER BIRTHDAY ALERT',
            'primary'    => '#6b21a8',
            'secondary'  => '#9333ea',
            'accent'     => '#eab308'
        ],
        'anniversary' => [
            'from_email' => 'anniversary-alerts@blf.co.in',
            'from_name'  => 'BLF Anniversary Wishes',
            'smtp_user'  => 'anniversary-alerts@blf.co.in',
            'smtp_pass'  => defined('SMTP_PASS_ANNIVERSARY') ? SMTP_PASS_ANNIVERSARY : blf_env('SMTP_PASS_ANNIVERSARY', ''),
            'badge'      => '🥂 MEMBER ANNIVERSARY ALERT',
            'primary'    => '#881337',
            'secondary'  => '#be123c',
            'accent'     => '#f43f5e'
        ],
        'official' => [
            'from_email' => 'official@blf.co.in',
            'from_name'  => 'BLF Official',
            'smtp_user'  => 'official@blf.co.in',
            'smtp_pass'  => defined('SMTP_PASS_OFFICIAL') ? SMTP_PASS_OFFICIAL : blf_env('SMTP_PASS_OFFICIAL', ''),
            'badge'      => 'OFFICIAL MEMBER CELEBRATION WISHES',
            'primary'    => '#004D36',
            'secondary'  => '#0B4F37',
            'accent'     => '#eab308'
        ],
        'credentials' => [
            'from_email' => 'official@blf.co.in',
            'from_name'  => 'BLF Official',
            'smtp_user'  => 'official@blf.co.in',
            'smtp_pass'  => defined('SMTP_PASS_CREDENTIALS') ? SMTP_PASS_CREDENTIALS : blf_env('SMTP_PASS_CREDENTIALS', defined('SMTP_PASS_OFFICIAL') ? SMTP_PASS_OFFICIAL : blf_env('SMTP_PASS_OFFICIAL', '')),
            'badge'      => 'BLF APPLICATION LOGIN CREDENTIALS',
            'primary'    => '#004D36',
            'secondary'  => '#0B4F37',
            'accent'     => '#eab308'
        ]
    ];

    return $channels[$mailType] ?? $channels['data'];
}
}

if (!function_exists('blfLogMailActivity') && file_exists(__DIR__ . '/../mail_log_helper.php')) {
    @include_once __DIR__ . '/../mail_log_helper.php';
}

if (!function_exists('sendBlfMail')) {
/**
 * Main email sender function with multi-channel support (PHPMailer).
 * Uses persistent SMTP connections per channel for bulk efficiency.
 * NO silent fallback to mail() — failures are logged and returned.
 */
function sendBlfMail($toEmail, $toName, $subject, $htmlContent, $mailType = 'data') {
    static $mailerInstances = [];

    if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    // Fail-safe: If PHPMailer files are not yet uploaded, log and return false without crashing app
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        $GLOBALS['BLF_LAST_MAIL_ERROR'] = 'PHPMailer library files not found on server.';
        error_log("BLF Mail Error: " . $GLOBALS['BLF_LAST_MAIL_ERROR']);
        return false;
    }

    $config    = getBlfMailChannelConfig($mailType);
    $fromEmail = $config['from_email'];
    $fromName  = $config['from_name'];
    $smtpUser  = $config['smtp_user'];
    $smtpPass  = $config['smtp_pass'];

    // 1. Build Branded Channel Template
    $fullHtml = buildBlfEmailHtml($toName, $htmlContent, $config);

    // 2. Generate plain-text alternative (fixes MIME_HTML_ONLY spam penalty)
    $plainText = strip_tags(str_replace(
        ['<br>', '<br/>', '<br />', '</p>', '</div>', '</h3>', '</h2>', '</tr>'],
        "\n", $fullHtml
    ));
    $plainText = html_entity_decode($plainText, ENT_QUOTES, 'UTF-8');
    $plainText = preg_replace('/\n{3,}/', "\n\n", trim($plainText));

    try {
        // 3. Reuse or create PHPMailer instance per channel (SMTP Keep-Alive)
        if (!isset($mailerInstances[$mailType])) {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host          = SMTP_HOST;
            $mail->SMTPAuth      = true;
            $mail->Username      = $smtpUser;
            $mail->Password      = $smtpPass;
            $mail->SMTPSecure    = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port          = SMTP_PORT;
            $mail->Timeout       = 5; // Fast timeout so app never hangs
            $mail->CharSet       = 'UTF-8';
            $mail->Encoding      = 'quoted-printable';
            $mail->XMailer       = ' ';
            $mail->SMTPKeepAlive = true;
            // Message-ID / HELO from our own domain (not the server's hostname) -> better spam score
            $mailDomain          = substr(strrchr($fromEmail, '@'), 1);
            $mail->Hostname      = $mailDomain;
            $mail->Helo          = $mailDomain;

            // Shared hosting SSL compatibility
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                ]
            ];

            $mailerInstances[$mailType] = $mail;
        }

        $mail = $mailerInstances[$mailType];

        // 4. Clear ALL per-email fields strictly (prevents any recipient bleed with SMTPKeepAlive)
        $mail->clearAllRecipients();
        $mail->clearReplyTos();
        $mail->clearCustomHeaders();
        $mail->clearAttachments();

        // 5. Set sender, recipient & content
        $mail->setFrom($fromEmail, $fromName);
        $mail->addReplyTo($fromEmail, $fromName);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        // Emojis in subject lines raise spam scores (Gmail / Outlook) -> strip them
        $subject = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', '', $subject);
        $mail->Subject = trim(preg_replace('/\s{2,}/', ' ', $subject));
        $mail->Body    = $fullHtml;
        $mail->AltBody = $plainText;

        // 6. Inline CID store badges & copy icon when referenced in email HTML
        // Uses local files if present, or built-in binary fallback so mailer.php works standalone anywhere
        $badgeDir = __DIR__ . '/assets/images/badges';
        $inlineAssets = [
            'google_play_badge' => 'google-play-badge.png',
            'app_store_badge'   => 'app-store-badge.png',
        ];
        foreach ($inlineAssets as $cidName => $fileName) {
            if (strpos($fullHtml, 'cid:' . $cidName) !== false) {
                $assetPath = $badgeDir . '/' . $fileName;
                if (file_exists($assetPath)) {
                    $mail->addEmbeddedImage($assetPath, $cidName, $fileName, 'base64', 'image/png');
                } elseif (function_exists('blfGetEmbeddedBadgeBinary')) {
                    $bin = blfGetEmbeddedBadgeBinary($cidName);
                    if ($bin !== '') {
                        $mail->addStringEmbeddedImage($bin, $cidName, $fileName, 'base64', 'image/png');
                    }
                }
            }
        }

        // 7. Compliance header (List-Unsubscribe)
        $mail->addCustomHeader('List-Unsubscribe', '<mailto:' . $fromEmail . '?subject=unsubscribe>');

        $mail->send();
        if (function_exists('blfLogMailActivity')) {
            blfLogMailActivity($toEmail, $toName, $mail->Subject, $mailType, 'sent', '', $fromEmail);
        }
        return true;

    } catch (\Throwable $e) {
        $GLOBALS['BLF_LAST_MAIL_ERROR'] = $e->getMessage();
        error_log("BLF Mail Error [{$mailType}] to {$toEmail}: " . $e->getMessage());
        if (function_exists('blfLogMailActivity')) {
            blfLogMailActivity($toEmail, $toName, $subject, $mailType, 'failed', $e->getMessage(), $fromEmail);
        }
        unset($mailerInstances[$mailType]);
        return false;
    }
}
}

if (!function_exists('buildBlfEmailHtml')) {
/**
 * Build Custom HTML Email Template based on Mail Channel Configuration
 */
function buildBlfEmailHtml($toName, $htmlContent, $config) {
    $badgeText = $config['badge'];
    $primary   = $config['primary'];
    $secondary = $config['secondary'];
    $accent    = $config['accent'];
    $fromEmail = $config['from_email'];

    return '
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Business Leaders Forum Communiqué</title>
        <style>
            body { font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; background-color: #0e1726; margin: 0; padding: 36px 12px; color: #0f172a; -webkit-font-smoothing: antialiased; }
            .email-card { max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 18px; overflow: hidden; box-shadow: 0 20px 48px rgba(0,0,0,0.28); border: 1px solid #cbd5e1; }
            .email-header { background: linear-gradient(135deg, ' . $primary . ' 0%, ' . $secondary . ' 100%); padding: 36px 28px; text-align: center; color: #ffffff; border-bottom: 4px solid ' . $accent . '; position: relative; }
            .email-badge { display: inline-block; background: rgba(255,255,255,0.22); backdrop-filter: blur(4px); border: 1px solid rgba(255,255,255,0.4); padding: 5px 16px; border-radius: 30px; color: #ffffff; font-family: "Times New Roman", Times, Georgia, serif; font-size: 11px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 12px; box-shadow: inset 0 1px 2px rgba(255,255,255,0.2); }
            .email-header h2 { margin: 0; font-family: "Times New Roman", Times, Georgia, serif; font-size: 24px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #ffffff; text-shadow: 0 2px 4px rgba(0,0,0,0.2); }
            .email-header p { margin: 6px 0 0 0; font-family: "Times New Roman", Times, Georgia, serif; font-size: 13px; letter-spacing: 1.2px; text-transform: uppercase; opacity: 0.95; color: #ffffff; }
            .email-body { padding: 36px 32px; line-height: 1.75; font-size: 15px; color: #0f172a !important; font-weight: 500; }
            .email-body p { color: #0f172a !important; font-size: 15px; }
            .email-body strong { color: #000000 !important; font-weight: 800; }
            .email-footer { background-color: #0f172a; border-top: 1px solid #1e293b; padding: 24px 20px; text-align: center; font-size: 12px; color: #cbd5e1; line-height: 1.6; font-family: "Times New Roman", Times, Georgia, serif; }
            .footer-crest { color: ' . $accent . '; font-size: 14px; margin-bottom: 8px; letter-spacing: 4px; }
            .info-box { background-color: #f8fafc; border-left: 5px solid ' . $primary . '; padding: 20px 22px; margin: 22px 0; border-radius: 8px; border: 1px solid #cbd5e1; border-left-width: 5px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); color: #0f172a !important; }
            .btn-action { display: inline-block; background: linear-gradient(135deg, ' . $primary . ' 0%, ' . $secondary . ' 100%); color: #ffffff !important; padding: 13px 28px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 13.5px; margin-top: 20px; box-shadow: 0 6px 18px rgba(0,0,0,0.15); }
        </style>
    </head>
    <body>
        <div class="email-card">
            <div class="email-header">
                <div class="email-badge">' . $badgeText . '</div>
                <h2>BUSINESS LEADERS FORUM</h2>
                <p>✦ Executive Member Communication Portal ✦</p>
            </div>
            <div class="email-body">
                ' . $htmlContent . '
            </div>
            <div class="email-footer">
                <div class="footer-crest">✦ ✦ ✦</div>
                &copy; ' . date('Y') . ' <strong>Business Leaders Forum (BLF)</strong>. All rights reserved.<br>
                Authenticated Transmission &bull; Sent via <strong>' . $fromEmail . '</strong>
            </div>
        </div>
    </body>
    </html>';
}
}

if (!function_exists('blfGetCsrfToken')) {
function blfGetCsrfToken() {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    if (empty($_SESSION['blf_csrf_token'])) {
        $_SESSION['blf_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['blf_csrf_token'];
}
}

if (!function_exists('blfVerifyCsrfToken')) {
function blfVerifyCsrfToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    $sessionToken = $_SESSION['blf_csrf_token'] ?? '';
    return !empty($sessionToken) && is_string($token) && hash_equals($sessionToken, $token);
}
}

if (!function_exists('blfGenerateReadableTempPassword')) {
/**
 * Generate a CSPRNG, easy-to-type 10-character temporary password (no ambiguous O/0/l/1/I).
 */
function blfGenerateReadableTempPassword() {
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
    $digits  = '23456789';
    $lenL = strlen($letters);
    $lenD = strlen($digits);

    $part1 = '';
    for ($i = 0; $i < 2; $i++) {
        $part1 .= $letters[random_int(0, $lenL - 1)];
    }
    $numPart = '';
    for ($i = 0; $i < 4; $i++) {
        $numPart .= $digits[random_int(0, $lenD - 1)];
    }
    $part2 = '';
    for ($i = 0; $i < 2; $i++) {
        $part2 .= $letters[random_int(0, $lenL - 1)];
    }
    return 'Blf@' . $numPart . $part1 . $part2;
}
}

if (!function_exists('blfGetMemberSubscriptionSummary')) {
/**
 * Fetch authoritative membership dates from user_subscriptions (latest non-grace term)
 * with graceful fallback to user.date & user.subscription_expired.
 */
function blfGetMemberSubscriptionSummary($con, $userId, $fallbackJoin = '', $fallbackExpiry = '', $accountStatus = 1) {
    $uid = intval($userId);
    $joinRaw = trim((string)$fallbackJoin);
    $expRaw  = trim((string)$fallbackExpiry);

    if ($con && $uid > 0) {
        $tblChk = @$con->query("SHOW TABLES LIKE 'user_subscriptions'");
        if ($tblChk && $tblChk->num_rows > 0) {
            $subStmt = $con->prepare("
                SELECT joining_date, expiry_date
                FROM `user_subscriptions`
                WHERE user_id = ?
                  AND expiry_date IS NOT NULL
                  AND (remarks IS NULL OR remarks NOT LIKE 'Grace access:%')
                ORDER BY id DESC
                LIMIT 1
            ");
            if ($subStmt) {
                $subStmt->bind_param("i", $uid);
                $subStmt->execute();
                $subRes = $subStmt->get_result();
                if ($subRes && $subRow = $subRes->fetch_assoc()) {
                    if (!empty($subRow['joining_date'])) {
                        $joinRaw = trim((string)$subRow['joining_date']);
                    }
                    if (!empty($subRow['expiry_date'])) {
                        $expRaw = trim((string)$subRow['expiry_date']);
                    }
                }
                $subStmt->close();
            }
        }
    }

    $today = date('Y-m-d');
    $joinFmt = ($joinRaw !== '' && strtotime($joinRaw)) ? date('d M Y', strtotime($joinRaw)) : 'N/A';
    $expYmd  = ($expRaw !== '' && strtotime($expRaw)) ? date('Y-m-d', strtotime($expRaw)) : '';
    $expFmt  = ($expYmd !== '') ? date('d M Y', strtotime($expYmd)) : 'Not Configured';

    $statusText  = 'Active';
    $statusColor = '#047857';

    if (intval($accountStatus) !== 1) {
        $statusText  = ($expYmd !== '' && $expYmd < $today) ? "Inactive / Blocked (Expired {$expFmt})" : 'Inactive / Blocked';
        $statusColor = '#dc2626';
    } elseif ($expYmd !== '') {
        if ($expYmd < $today) {
            $daysOver = max(1, (int)floor((strtotime($today) - strtotime($expYmd)) / 86400));
            $statusText  = "Expired ({$daysOver} days overdue)";
            $statusColor = '#dc2626';
        } else {
            $daysLeft = max(0, (int)ceil((strtotime($expYmd) - strtotime($today)) / 86400));
            if ($daysLeft <= 30) {
                $statusText  = "Expiring Soon ({$daysLeft} days left)";
                $statusColor = '#d97706';
            } else {
                $statusText  = "Active ({$daysLeft} days remaining)";
                $statusColor = '#047857';
            }
        }
    }

    return [
        'joining_fmt'  => $joinFmt,
        'expiry_fmt'   => $expFmt,
        'status_text'  => $statusText,
        'status_color' => $statusColor,
    ];
}
}

if (!function_exists('sendBlfCredentialsEmail')) {
/**
 * Send BLF Mobile Application login credentials + subscription validity strictly 1-to-1 via official@blf.co.in.
 * Enforces a hard guard refusing to email hashed password strings ($2y$..., etc.).
 */
function sendBlfCredentialsEmail($toEmail, $toName, $password, $groupName = '', $subInfo = [], $isTempReset = false) {
    $cleanEmail = trim((string)$toEmail);
    $rawPass    = (string)$password;
    $cleanName  = trim((string)$toName) !== '' ? trim((string)$toName) : 'Member';
    $cleanGroup = trim((string)$groupName);

    if (empty($cleanEmail) || !filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
        $GLOBALS['BLF_LAST_MAIL_ERROR'] = 'Invalid or missing recipient email address.';
        return false;
    }
    if ($rawPass === '') {
        $GLOBALS['BLF_LAST_MAIL_ERROR'] = 'Member password is empty.';
        return false;
    }

    // Hard Guard: NEVER email a password hash string
    $pInfo = password_get_info($rawPass);
    if (!empty($pInfo['algo'])) {
        $GLOBALS['BLF_LAST_MAIL_ERROR'] = 'Security block: Refusing to email an encrypted password hash.';
        return false;
    }

    $safeName  = htmlspecialchars($cleanName, ENT_QUOTES, 'UTF-8');
    $safeEmail = htmlspecialchars($cleanEmail, ENT_QUOTES, 'UTF-8');
    $safePass  = htmlspecialchars($rawPass, ENT_QUOTES, 'UTF-8');
    $safeGroup = $cleanGroup !== '' ? htmlspecialchars($cleanGroup, ENT_QUOTES, 'UTF-8') : '';

    $groupRowHtml = '';
    if ($safeGroup !== '') {
        $groupRowHtml = '
            <tr>
                <td style="padding:10px 14px; border-top:1px solid #e2e8f0; color:#64748b; font-size:13px; width:38%;">Chapter / Group</td>
                <td style="padding:10px 14px; border-top:1px solid #e2e8f0; color:#0f172a; font-weight:700; font-size:14px;">' . $safeGroup . '</td>
            </tr>';
    }

    $subBoxHtml = '';
    if (!empty($subInfo) && isset($subInfo['joining_fmt'], $subInfo['expiry_fmt'])) {
        $safeJoin   = htmlspecialchars($subInfo['joining_fmt'], ENT_QUOTES, 'UTF-8');
        $safeExp    = htmlspecialchars($subInfo['expiry_fmt'], ENT_QUOTES, 'UTF-8');
        $safeStatus = htmlspecialchars($subInfo['status_text'] ?? 'Active', ENT_QUOTES, 'UTF-8');
        $sColor     = htmlspecialchars($subInfo['status_color'] ?? '#047857', ENT_QUOTES, 'UTF-8');

        $subBoxHtml = '
        <div style="background-color:#f8fafc; padding:0; margin:18px 0 22px 0; border-radius:10px; border:1px solid #cbd5e1; overflow:hidden;">
            <div style="background:#1e293b; color:#ffffff; padding:9px 16px; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                🪪 Membership &amp; Subscription Validity
            </div>
            <table style="width:100%; border-collapse:collapse; background:#ffffff;">
                <tr>
                    <td style="padding:10px 14px; color:#64748b; font-size:13px; width:38%;">Subscription Start Date</td>
                    <td style="padding:10px 14px; color:#0f172a; font-weight:700; font-size:13.5px;">' . $safeJoin . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 14px; border-top:1px solid #e2e8f0; color:#64748b; font-size:13px;">Valid Until (Expiry)</td>
                    <td style="padding:10px 14px; border-top:1px solid #e2e8f0; color:#0f172a; font-weight:700; font-size:13.5px;">' . $safeExp . '</td>
                </tr>
                <tr>
                    <td style="padding:10px 14px; border-top:1px solid #e2e8f0; color:#64748b; font-size:13px;">Membership Status</td>
                    <td style="padding:10px 14px; border-top:1px solid #e2e8f0; color:' . $sColor . '; font-weight:700; font-size:13.5px;">' . $safeStatus . '</td>
                </tr>
            </table>
        </div>';
    }

    $tempBannerHtml = $isTempReset ? '
        <p style="font-size:13px; color:#92400e; background:#fffbeb; border-left:4px solid #f59e0b; padding:10px 14px; border-radius:6px; margin:14px 0;">
            <strong>Note:</strong> A fresh working temporary password has been generated for your account. Please sign in using these details and update your password anytime from <em>Profile &gt; Update Username &amp; Password</em>.
        </p>' : '';

    $subject = 'Your BLF Application Login Credentials - Business Leaders Forum';

    $htmlContent = '
        <p style="margin-top:0; font-size:15px; color:#0f172a;">Dear <strong>' . $safeName . '</strong>,</p>
        <p style="font-size:14px; color:#334155; line-height:1.65;">
            Welcome to the <strong>Business Leaders Forum (BLF)</strong> network. Below are your official login credentials and membership validity details for the <strong>BLF Mobile Application</strong>:
        </p>

        <div class="info-box" style="background-color:#f0fdf4; border-left:5px solid #0B4F37; padding:0; margin:22px 0 18px 0; border-radius:10px; border:1px solid #bbf7d0; overflow:hidden;">
            <div style="background:#0B4F37; color:#ffffff; padding:10px 16px; font-size:12px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
                🔐 Your Private Account Credentials
            </div>
            <table style="width:100%; border-collapse:collapse; background:#ffffff;">
                <tr>
                    <td style="padding:12px 14px; color:#64748b; font-size:13px; width:36%; vertical-align:middle;">Registered Email ID</td>
                    <td style="padding:12px 14px; vertical-align:middle;">
                        <code style="display:inline-block; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; font-family:Consolas, Monaco, monospace; color:#064e3b; font-weight:700; font-size:13.5px; word-break:break-all; user-select:all; -webkit-user-select:all; -moz-user-select:all; cursor:text;">' . $safeEmail . '</code>
                    </td>
                </tr>
                <tr>
                    <td style="padding:12px 14px; border-top:1px solid #e2e8f0; color:#64748b; font-size:13px; vertical-align:middle;">App Password</td>
                    <td style="padding:12px 14px; border-top:1px solid #e2e8f0; vertical-align:middle;">
                        <code style="display:inline-block; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; font-family:Consolas, Monaco, monospace; font-size:14.5px; font-weight:800; color:#0f172a; letter-spacing:0.6px; user-select:all; -webkit-user-select:all; -moz-user-select:all; cursor:text;">' . $safePass . '</code>
                    </td>
                </tr>
                ' . $groupRowHtml . '
            </table>
        </div>

        ' . $subBoxHtml . $tempBannerHtml . '

        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px 16px; margin-bottom:18px; font-size:13px; color:#475569; line-height:1.6;">
            <strong style="color:#0f172a;">How to Login:</strong><br>
            1. Download &amp; open the <strong>BLF Application</strong> on your mobile device (links below).<br>
            2. Enter your <strong>Registered Email ID</strong> and <strong>App Password</strong> shown above.<br>
            3. Tap <strong>Login</strong> to access your dashboard, referrals, 1-to-1 meetings, and chapter directory.
        </div>

        <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:18px 14px; margin-bottom:18px; text-align:center;">
            <div style="font-size:12px; font-weight:700; color:#065f46; text-transform:uppercase; letter-spacing:0.8px; margin-bottom:12px;">
                📲 Download the Official BLF Application
            </div>
            <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:0 auto;">
                <tr>
                    <td align="center" style="padding:5px 8px;">
                        <a href="https://play.google.com/store/apps/details?id=com.blf.app" target="_blank" style="display:inline-block; text-decoration:none; border:0;">
                            <img src="cid:google_play_badge" alt="Get it on Google Play" height="46" style="display:block; height:46px; width:auto; border:0; outline:none;">
                        </a>
                    </td>
                    <td align="center" style="padding:5px 8px;">
                        <a href="https://apps.apple.com/us/app/blf-know-connect-grow/id6763065991" target="_blank" style="display:inline-block; text-decoration:none; border:0;">
                            <img src="cid:app_store_badge" alt="Download on the App Store" height="46" style="display:block; height:46px; width:auto; border:0; outline:none;">
                        </a>
                    </td>
                </tr>
            </table>
            <div style="font-size:11.5px; color:#475569; margin-top:10px;">
                Tap Google Play or App Store above to open <strong>BLF: Know, Connect &amp; Grow</strong> directly and install.
            </div>
        </div>

        <p style="font-size:12.5px; color:#64748b; line-height:1.55;">
            <strong>Security Notice:</strong> These credentials are strictly confidential and meant only for your personal BLF account. You may change your password anytime from <em>Profile &gt; Update Username &amp; Password</em> inside the app.
        </p>

        <p style="margin-top:22px; margin-bottom:0; font-size:13.5px; color:#334155;">
            Warm Regards,<br>
            <strong>Business Leaders Forum (BLF) Official</strong><br>
            <a href="mailto:official@blf.co.in" style="color:#0B4F37; text-decoration:none;">official@blf.co.in</a>
        </p>';

    return sendBlfMail($cleanEmail, $cleanName, $subject, $htmlContent, 'credentials');
}
}

if (!function_exists('sendBlfCredentialsToUser')) {
/**
 * Send strictly 1-to-1 credentials + subscription summary to a single member.
 * For already-hashed passwords ($2y$...), generates a CSPRNG working password and persists its bcrypt hash ONLY after email succeeds.
 */
function sendBlfCredentialsToUser($con, $userId, $resetIfHashed = true) {
    $uid = intval($userId);
    if ($uid <= 0) {
        return ['ok' => false, 'email' => '', 'name' => '', 'reset_issued' => false, 'reason' => 'Invalid member ID.'];
    }

    $stmt = $con->prepare("
        SELECT u.sno, u.name, u.email, u.password, u.status, u.date, u.subscription_expired, COALESCE(g.name, '') AS group_name
        FROM `user` u
        LEFT JOIN `group_join` gj ON gj.user_id = u.sno
        LEFT JOIN `group` g ON g.sno = gj.group_id
        WHERE u.sno = ?
        LIMIT 1
    ");
    if (!$stmt) {
        return ['ok' => false, 'email' => '', 'name' => '', 'reset_issued' => false, 'reason' => 'Database query prepare failed.'];
    }
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        return ['ok' => false, 'email' => '', 'name' => '', 'reset_issued' => false, 'reason' => 'Member not found.'];
    }

    $email = trim((string)($row['email'] ?? ''));
    $name  = trim((string)($row['name'] ?? 'Member'));
    $dbPass = (string)($row['password'] ?? '');
    $group = trim((string)($row['group_name'] ?? ''));

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'email' => $email, 'name' => $name, 'reset_issued' => false, 'reason' => 'Member does not have a valid email address.'];
    }
    if ($dbPass === '') {
        return ['ok' => false, 'email' => $email, 'name' => $name, 'reset_issued' => false, 'reason' => 'Member password is not set.'];
    }

    $pInfo = password_get_info($dbPass);
    $isHashed = !empty($pInfo['algo']);

    if ($isHashed && !$resetIfHashed) {
        return ['ok' => false, 'email' => $email, 'name' => $name, 'reset_issued' => false, 'reason' => 'Member password is already securely encrypted.'];
    }

    $plainToSend  = $isHashed ? blfGenerateReadableTempPassword() : $dbPass;
    $subInfo      = blfGetMemberSubscriptionSummary($con, $uid, $row['date'] ?? '', $row['subscription_expired'] ?? '', $row['status'] ?? 1);
    $sent         = sendBlfCredentialsEmail($email, $name, $plainToSend, $group, $subInfo, $isHashed);

    // Upgrade plaintext OR persist new temporary bcrypt hash ONLY after email dispatch succeeds
    if ($sent) {
        $newBcrypt = password_hash($plainToSend, PASSWORD_BCRYPT);
        $up = $con->prepare("UPDATE `user` SET `password` = ? WHERE `sno` = ?");
        if ($up) {
            $up->bind_param("si", $newBcrypt, $uid);
            $up->execute();
            $up->close();
        }
    }

    return [
        'ok'           => $sent,
        'email'        => $email,
        'name'         => $name,
        'reset_issued' => $isHashed,
        'reason'       => $sent ? '' : ($GLOBALS['BLF_LAST_MAIL_ERROR'] ?? 'SMTP dispatch failed.')
    ];
}
}

if (!function_exists('sendBlfCredentialsBulk')) {
/**
 * Send credentials strictly 1-to-1 to Active members of a group (or all active members if $groupId === 0).
 * Mode 'safe_unhashed_only' skips encrypted accounts (preserving existing logins).
 * Mode 'reset_all' generates CSPRNG temporary passwords for encrypted accounts and emails every active member.
 */
function sendBlfCredentialsBulk($con, $groupId = 0, $activeOnly = true, $mode = 'safe_unhashed_only') {
    @set_time_limit(180);
    $gid = intval($groupId);
    $resetHashed = ($mode === 'reset_all');
    $groupTitle = 'All Active Members';

    if ($gid > 0) {
        $gStmt = $con->prepare("SELECT name FROM `group` WHERE sno = ? LIMIT 1");
        if ($gStmt) {
            $gStmt->bind_param("i", $gid);
            $gStmt->execute();
            $gRes = $gStmt->get_result();
            if ($gRow = $gRes->fetch_assoc()) {
                $groupTitle = $gRow['name'];
            }
            $gStmt->close();
        }

        $sql = "SELECT DISTINCT u.sno, u.name, u.email, u.password, u.status, u.date, u.subscription_expired, g.name AS group_name
                FROM `user` u
                INNER JOIN `group_join` gj ON gj.user_id = u.sno
                INNER JOIN `group` g ON g.sno = gj.group_id
                WHERE gj.group_id = ?" . ($activeOnly ? " AND u.status = 1" : "") . "
                ORDER BY LOWER(u.name) ASC";
        $stmt = $con->prepare($sql);
        $stmt->bind_param("i", $gid);
    } else {
        $sql = "SELECT DISTINCT u.sno, u.name, u.email, u.password, u.status, u.date, u.subscription_expired, COALESCE(g.name, '') AS group_name
                FROM `user` u
                LEFT JOIN `group_join` gj ON gj.user_id = u.sno
                LEFT JOIN `group` g ON g.sno = gj.group_id" . ($activeOnly ? " WHERE u.status = 1" : "") . "
                ORDER BY LOWER(u.name) ASC";
        $stmt = $con->prepare($sql);
    }

    if (!$stmt) {
        return ['sent' => 0, 'skipped' => 0, 'skipped_hashed' => 0, 'failed' => 0, 'total' => 0, 'group_name' => $groupTitle, 'last_error' => 'Failed to prepare bulk member query.'];
    }

    $stmt->execute();
    $res = $stmt->get_result();

    $sent = 0;
    $skipped = 0;
    $skippedHashed = 0;
    $failed = 0;
    $total = 0;
    $lastError = '';
    $processedUserIds = [];

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            // Reset per-iteration variables strictly to prevent any cross-member data leakage
            $mSno   = intval($row['sno'] ?? 0);
            $mName  = '';
            $mEmail = '';
            $mPass  = '';
            $mGroup = '';

            if ($mSno <= 0 || isset($processedUserIds[$mSno])) {
                continue;
            }
            $processedUserIds[$mSno] = true;
            $total++;

            $mName  = trim((string)($row['name'] ?? 'Member'));
            $mEmail = trim((string)($row['email'] ?? ''));
            $mPass  = (string)($row['password'] ?? '');
            $mGroup = trim((string)($row['group_name'] ?? ''));

            if (empty($mEmail) || !filter_var($mEmail, FILTER_VALIDATE_EMAIL) || $mPass === '') {
                $skipped++;
                continue;
            }

            $pInfo = password_get_info($mPass);
            $isHashed = !empty($pInfo['algo']);

            if ($isHashed && !$resetHashed) {
                $skippedHashed++;
                continue;
            }

            $plainToSend = $isHashed ? blfGenerateReadableTempPassword() : $mPass;
            $subInfo     = blfGetMemberSubscriptionSummary($con, $mSno, $row['date'] ?? '', $row['subscription_expired'] ?? '', $row['status'] ?? 1);

            // Strictly 1-to-1 dispatch: ONLY $plainToSend goes ONLY to $mEmail
            $ok = sendBlfCredentialsEmail($mEmail, $mName, $plainToSend, $mGroup, $subInfo, $isHashed);
            if ($ok) {
                $newBcrypt = password_hash($plainToSend, PASSWORD_BCRYPT);
                $up = $con->prepare("UPDATE `user` SET `password` = ? WHERE `sno` = ?");
                if ($up) {
                    $up->bind_param("si", $newBcrypt, $mSno);
                    $up->execute();
                    $up->close();
                }
                $sent++;
            } else {
                $failed++;
                $lastError = $GLOBALS['BLF_LAST_MAIL_ERROR'] ?? 'SMTP error';
            }
        }
    }
    $stmt->close();

    return [
        'sent'           => $sent,
        'skipped'        => $skipped,
        'skipped_hashed' => $skippedHashed,
        'failed'         => $failed,
        'total'          => $total,
        'group_name'     => $groupTitle,
        'last_error'     => $lastError
    ];
}
}

if (!function_exists('blfGetEmbeddedBadgeBinary')) {
function blfGetEmbeddedBadgeBinary($key) {
    $map = [
        'google_play_badge' => 'iVBORw0KGgoAAAANSUhEUgAAAVAAAABkCAYAAADQdGjWAABA10lEQVR42u1deVxUVf9+zr13ZthBFnEBEfcFd81QcvdHLlFpapaS4pavLZqZ9lqi8pZm2aZZbrmgmUvlvlG54IJruYAEJiIgqywybDNz7/n9Aec2FwYEREW7z+czn4y5c+52znO++5egLMi2bdu4kSNHigDw4osvduvcufNT1tbWPnq9/kWe5x0AUEopgQoVKlQ8IeA4jhoMhkwHB4d9d+7cuXL27Nmw3377LQYAtm3bxjNOVJClhf+nADBp0qQeXl5eH9atW9fX2dnZ0dbWFpRSdiL1aatQoeKJgiRJIISAUorc3FzcvXs3JSUl5WhCQsKCVatWRVNKCSEEjCMVBFryJQVAgoODgz08PIIbNGgAURSRmppqio2NJQkJCVxeXh7JyspSn7YKFSqeGBBC4OLiAp1OR5s2bSo1b96curq6CgCQmJhYFBcXt/CTTz75uIRgZUFTAIDg4GAOAG3SpInj+PHjt7Zu3dpfp9OJMTExOHjwIBcRESHk5OSoT1mFChVPPJcC4F1cXNCrVy/q7+8vNWjQQFunTp2PPvroI++1a9e+O3bs2DwA0oIFCyQCgFBKQQihCxcuPOjj4+NPCDEdOnRI2LRpE/R6vYKl2UeFChUqniRQSuUPg6urKwIDA2nv3r1NoihqLl26tHrBggWTKaUcIUQSgoODeUKIKTg4eGGbNm38CSGmX375Rdi4cSMAgOd5SJJkcXAVKlSoeFJVeo7jkJGRgS+++IJkZmYKL774orFNmzaT3n///UhCyNfbtm3j+T59+qBVq1Y9WrduvcHJyUk8cOAAv3btWsIGkCRJfZoqVKj4V0qkzGF++fJl0rBhQ65ly5aS0Wj01+l0m0NCQjK5BQsWSB4eHu83aNCAXr9+HT/88APzNKnkqUKFCvzbPfPsv+vXryfJycnUy8uLb9OmzSwAlB8+fHiPdu3azbW1tdVu3ryZREVFEY7jVFVdhQoVKkrA8zzy8vKg0+nQpUsXiKLoYTAYtnNt27bt5ObmZp+amipGREQQFgelQoUKFSqUMaInTpzgMjMzJUdHx3otWrTw5xwcHHysra1pbGwsuXv3ruooUqFChQpY9tCnpKQgISGBOjk5oXXr1racXq8fBoAkJCRwgJplpEKFChUoxzNPKUV8fDzH8zyys7MDOJ7n7SmlMBqNanCnChUqVFRAoACQkZFBCCEwmUx1udJfqlChQoUKVKb4iFHV11WoUKEC1bKLEuGRZ52yAlCq36pSKgTTFNh/mcOvvJhdjuPuqV1QSiFJUqWOZRBFERWFfLBrYsHIlR2X/aa6z6IiJyhLDjG/54qeWUXHqFABlBQTedikSTgCKjLSLJ7shCtZBJLKpOUt6ooWNCOU0t9XhQBqiixKk2tNkxDP8xBFsVyiZN9b2ijM/15eyJ5KmipqJYESjoBKtJg8AQh2WhCBg1RoglhoYrMahKhEWpo82aL29PSEp6cnGjRoAI1Gg4SEBMTHxyMhIUGW9pg0KUkSBg8ejPbt26OgoMAioWg0Gly8eBFHjhzBs88+i7Zt28JoNMrSmnlWGhu3sLAQ27ZtQ2ZmZhkS0mq1GDt2LNzd3bF161b8/fffGDBgADp06HDPcQ0GA3bs2IG0tDSL5MY2CVEUodPp0KRJE3h5ecHJyQmFhYWIi4vDrVu3wMotln4WzZs3x/DhwyGKIk6dOoWTJ08qzsP+PXToUHTo0AGXL1/Gnj17oMZGqygXISEh+fv27aMjRoygACjHcbRELKzZD0coAMpbCdR9cDPa/P2etN1X/rTjyqG07ZKB1HtaN+rQrq58POEIBcGDuZbH6MPzPAVAu3TpQrds2UKzs7NpaWRnZ9OtW7dSX1/f4mdHCBUEgQKg69evp/fC9u3bKQAaFhZGK4v27dsr5ktJLVnq7OxMc3JyKKWUBgQEUAB09+7dlR73qaeesjgP2fgA6Msvv0xPnDhBjUZjmd9HR0fTd999V75/82cxdOhQ+bjExERav359SgiRz8WeNXsOP/30kzyG+fnVz7/zw+bJSy+9JB08eJDOnz//T+Gh2TolCrtWLvB+vStsmtQBKIVklABKoXW1gX1rF7j29kLW2UTc3n4N+fE5CqkV/9L0MVEUMWbMGCxbtgxOTk4AAL1ej1u3bkEQBHh4eMDR0REjR47Ec889hzlz5uDrr7+WbX16vR6SJCElJQVXrlyBTqeTpSlRFCEIAiIiIgAA4eHhEAQBoihCkiQ0a9YMXl5eKCgowB9//IHCwkLwPA+9Xo/y6sNSSqHX62FnZwej0QgAOH36NOzt7eVxvb290aRJExQWFuLPP/9Efn4+eJ5HQUEBMjMzyzVPODg44H//+x/eeOMN+bvbt2/jzp07sLGxQdOmTdGyZUt8+umnGDp0KIKCgnDjxg1Z2jUYDJAkCSaTCQ0bNkRISAgmTpxYxj5bUFAASZKQn5+vSlgqHq0KzwjQvrUbWn74DDhrAaZcQ7EtlBn/YYJYCBCewKWXFxw71EfqgVik7I6BSW/4VxIpx3EQRREjRozAunXrIAgCEhMT8dlnn+HQoUNIS0sDz/Nwc3PD0KFD8cEHH8De3h53794t41jhOA6nT5/GSy+9VK59EAAWLlyIhQsXyirvggULMG/ePCQnJ2PYsGFIT08vU6HLkr2Q4ziY11NYsmQJFi1aJJ979uzZWLx4MTIyMjBy5EgkJSXdc1xJkvDpp59i0qRJAICjR4/i888/x59//onc3FxotVo0bNgQ06ZNw4QJE9C7d2/s3r0bvXv3llV6Zj5gtuTAwEBs3boVYWFhsuPL/PrVpBIVj5ZACQGlAG+thdfETuCsNRDzDSA8V0ZEJSXz16Q3gmh5eIz2gXMPTyT/Eo303+JAJVpMohTAE26PYmTSpEkTrFixAoIg4MqVK3jppZcQExOjODY9PR1RUVEIDw+Hu7s7du7cKdsJLZGapRKF5dkaazoAGdWINzaXwidNmgRJkrBp0yZMnjwZRUVFimPT0tIwceJExMfHY8GCBWjbti3++9//YubMmYrjsrKykJycjE6dOmHx4sU4deoUCgoKVMJUUfW1+oD5E6AUdXrWhW1zZ4j5RgvkWVZihURhvGuAVX07eL/xFFrO7w37Nm7FEigtJtJ/A1599VW4urrCYDDgP//5D2JiYqDRaGQiFAQBGo0GGo0Gp0+fxs6dO+XvSxMVc9aYTCZFuE9lydO8G0F1yLU647KoAisrK0ycOBGUUkRHR+Ott95CUVERBEGQ75XjOPA8D0EQEBISgk2bNoFSinHjxqFVq1aKZohGoxHBwcHIyclB586dMWPGDLlYhAoVtYZAi1VuAa4+fUFpUeUnKClW5yWDCLHACKeO9dByXi94T+0GnZuNrMo/qUTKJMThw4eDUorffvsNJ06cAMdxMJlMCjI0Go2yrZGRgyiKir8BgCAIsLW1hZOTExwcHOSPnZ2d4r2UR6wVkW512yXca1ymbjdt2hR+fn4ghGDDhg3IycmBIAjys2AqOQttIoTg888/h8FggLOzM9q2basY19HREXv37sWaNWsAALNnz0a7du3KPDMVKmqFDdQJM8GlRqDI8RcQ6gBAqrQISwhgyjeCcAR1BzWF01P1kbL7L6TujS12QpESUfcJs48SQmBtbQ1CCPbt2ydLWUw1d3JywoABA2AymcqoyIIg4PLly4iOjoYgFL/inj174tixYxAEQSYrnueRlJSEwMBAZGRk1NoOBIIgyK1lDhw4YDHetXQg/u3bt5Gfnw+tVotOnTrhp59+UpC2jY0NQkJCMGzYMHh7e2PJkiUYOnSoKomqqC0EWpxhRHgOWvt60GRMAJUMMDgfAJHsKk+iTNKkgElvgGCrRaPxneDi54Wkn6KQdSpRVuspfbIymphElpeXVyb428vLC9u3by/3t4sWLcJ///tfmUBdXV3h6upa5jhvb2/odLrHppxYXl6eLGXeawMyGAwghMDd3b0MyVpZWeHOnTuYO3cuNm7ciGeffRbjxo3D2rVrFQ4lFSoecSA9AWACOAnW6ZNACI+iOnurTKLMa09FCpPeABtvR7R4rwcyI5Jwe3sU8v7OeuK89WwhN27cuIyKW1RUhL///lshMUmSBHd3dzg4OJRJ8Tx16hQWL14MGxsbRYqlXq/HnTt3amUGjnmAO5PAGzdujLi4uHs6rAghsLW1BQBcuXIFlrKlCCHYsmULXn75ZQQEBGDBggX46aef1PAlFbUtE4kUkyUnwip9QjEBVIdEzYhUKipWZZ19PeDYwR1pYXFI+eUaDFmFjz2RMikzNjYWTZo0wauvvorFixfDYDDIx8TGxqJLly6QJEkm2jp16iAsLAyOjo6yqs9IKDExEXv27Hksn0dWVhbS09Ph6uqK1157Db///jsEQbBI+DzPw2g04plnnoGVlRUAICoqymIEAJNkZ8+eje7du6Nhw4b48MMPFcStQgUelRNJOVsJABEgJlinT4Auaygop6/+JRACEAJTnhHgCOq/0BJtFg9A3WebgghcMXky++hjGMYEAOvXrwfHcWjatCmmT58uO4+YHTMnJwd6vR7Z2dnIzs7G888/jyZNmsBgMOD3339X5KVrtVpoNBrY2NhAq9XKH+a1r81dEePj47F3714QQjB06FD06NEDRqNRto2yj1arhdFohLu7O+bPnw+e5xEZGYmLFy+WK2HzPI/o6Gh89dVXAICpU6eiZ8+eKoGqqGUEKp+OgpJiSVSXfZ8kKoc9FdtHNS5WaPx6V7QO6QvHjvWK7aGUAhwpqfyEx6r/yp49exAWFgZCCIKDgzFr1ixYWVnJ3mdzCTMwMBDBwcEghOD48eM4evSogjQMBgOMRiPy8/NhMBjkj9ForLXFM8xNFkuXLkVqaiqcnZ2xefNm2YEmiqL8MRgM8Pb2xu7du9GmTRsQQrB48WI5u6m8wiEcx+Grr77C+fPnYW1tjTp16qgEqqKWVmNi6jyhsEqbAFBzdZ6lnaJaaj01UlCDEXYtXdDig2eQeSoBt7dFoiAx9x+1/jFwNDHJq6CgAOPHj8euXbvQpUsXLFmyBC+88AIOHTqEmJgYcByHRo0awc/PD0OGDAEAxMTEYNKkSYqMI0mS0LBhQ4wcORI6nU5BvhqNBpGRkTh//nyZohksPKiqBMt+U164U1XGZQQXGRmJt99+G99//z0aN26MvXv3Yvfu3Th27BgyMjLg4OCAdu3aYfjw4WjQoAEA4Ouvv8amTZug0WhgNBotnpep8fn5+Xj33Xdx8OBB2eOvVmVSUQsJ1KwGaIk6D5Qm0fsYlhCIhcWhPa69G8OpYz2kHriOlL2xMOUW/aP+1/JsJkYcSUlJeOGFF7Bs2TK88MIL6NGjB3r06GHxN8ePH8eECRNw8+ZNaLVaiKIIGxsbcByHnj17yqppafzwww949dVXLVZW4jgOtra2lZbGmPOGBfpbQlXHZXberVu3IiUlBd9++y1at26NESNGYMSIEWWOz8zMREhICL788kvF+CzwvvR52fjHjh3Dhg0bMGXKFACAtbW1yhAqaiOB/kOilJhKOZZscb8iIguwN+UZwOkENBzdDs49PXF7RxTuhCeAihJLk6rV0igj0cTERAwbNgyDBg3CK6+8gkaNGsHZ2RmEEGRnZ+PWrVv48ccfsW/fPphMJkW8aHJyMqKiomA0GsvYOlkxkdLpoQyJiYmIiorCzZs35SDzewXRm0wmXLx4Ee7u7sjNzbX4m9u3byMyMhK3b9+WHWP3Gpd5zY8dO4YePXrglVdegb+/Pzw8PGSzRlpaGs6dO4fVq1cjLi5OEZ0AAPn5+YiKikJubq7FdFaO4xAcHIzGjRvD09MTN27cUBlCRcVcExISkt+5c2fr9evXY/v27TUYTF1MUJzGCn5z/obGxgVUMqKsMZIW58JTDQrc1qKozp77U+dRdngqUXA6AZxAkP1HCm5vj0RuVMZjo9ZbqkfJpCgWFwkLtUMBQKfTySppeWMbjUaYTCZYcrDodDqYTCZFBMC9wJxThYWFFguXsHFFUSyTz44q1EZlUiL7m3nNU0tFU3ieh5WVlXze8khbEATodDoYjcYq3bcK/CtqVLz00kt04sSJJCIi4pJQC+jBTBINAghFkVMNqPOl0kKp0QTRCDh2qgf7Vq7ICI9H8k/XUJSaBwKA4wBJqp08yux05gWFzYPrWUiPpYr1VSWo0lJfdWIimYOqpsc1d7AxadqcNM1bcVgi7tLPrbwNxWQyWdxQVKioRSq8JccSih1LIChyqmFJtESdE0vSQt2fbQanzvWRsT8WiQduQiwoAggFR4qJtLZm4ljyDle02Ctru6yoj1BlVOyq/qY641pqzVHalnm/11Y6y0mtRK/iMSBQpXfeOi2oxDvPSBSoKdlQto/qDbBy1MI+sBve6Csg65er2Px7cUo9zxX7mGprHH5VFvX9EkB1Ce5BX1d1x3mY16ZCjQN9pOq8Luu5kjjRmo/H03BAplGDQYZYfN4hFpsWCtjzMY+uLQlE6R8iVSMBVahQ8ZgQqHmIk1iKRLkaI1IeFJmSFgG6eCx2Pg9SZEJRPjC0D8Gxr3ksfYODpxsglthEebXOrgoVKh4PAjVX502wrmFJlAdFNtXieet4fOx4DhwoKOHAc0CRHtAJwDtjOZxcLmDaixy0QjGRcqTY0aRChQoVtZxAy8aJ6rIDgPtM+5TJUxeP/9mfAw8KCaSk+WexpClRoCgb8HQHls/i8NsXPAZ1J5BosXOJ52pnej3zTLPK7OYf9nc1NVGFCjypTqSKM5as0sYDlJY4lmxRVccSD4osRp4OxZKnCRy4UmMQADwPGIwANQB+nQj2+vDYekTCwvUU0bf+IVtRqh2xaaxSfWWcHyzkSU1TvL9nbqllyqN0PlW1hmlVuguYh42VTsdVCbTWwyzESc5Y2lOlOFEmeb6gi8f/HM6CAyBZIE/FIiHFpy7KL/736Gc5+HcHlu2Q8NUOCVm5/0iij2LdmOdrS5IErVaL+vXro0GDBvD09ISnpyeMRiOSk5ORmJiIpKQkJCUlySFPbEGoiwDVbrlSm1Bep9WqzKWKQrvuZ3yVQGsLiYLlzhMY6uwGKlFP9B/yvImFDufAAxDN1PZ7Tq6SjbcoF6hjDQRP5vDKAA4L1ovYHEYfemp96dYe7du3x+jRo+Hn54cuXbqUm7+t1+tx9uxZHDt2DD/++KOcvllRm2MVljPC2rZtiyZNmsBoNMp/O336NHJycixmjT3o67GxsUHfvn0rReyslYter8fVq1dx584d+f2XzvJi47u5ucHX11dOjtBoNLhx4wYiIyMf6v2qBHrfKUUSKEoylkDNJFGpYpunVTxC7M+DA4EJpELJs/xdGjCJgHQXaN4Q2LSAx3NPU0z8TIS+8OGQKJvgoiiiW7dumDNnDgYNGqQgzdJl7piqaWdnh379+qFfv3547733sGnTJnz88ce4detWre2FVFsJ9M0338SUKVNgMpkgCAJEUUT37t1x4cIFxeb2sK6nfv362Lt3b5Ul1rt37+KPP/5AaGgotmzZgqKiIsVc4HkeJpMJ3bp1w65du+T74nkeK1euxOuvv/6vJ9DHzK9c2jsfUK53XpY8rW7iI/tim6dUTfI0T2biecBgAAx6YNRQgk3/5SHw/1zdgyZPKysrLFq0CMeOHcOwYcNgbW0t18VkdlBCiOxAYhPcvHamra0tpkyZgoiICIwZM0ZOj1SdTKhWUH5tIZCqXAfP86hTpw769euHdevW4dSpUxg4cKBcwOZe2XAqHksC/YdEqYJE8xT0ZW7zXGh/DhxRetvvn8yKP4XZwPP/RzDlOa64bvMD6kXGyLN+/fo4ePAg5syZA2tra4iiKJMf64nOSNNcSjH/ji0Ek8mE+vXrIzQ0FEuXLlUbqd1Hm+baQCqlr4fZLcv7sHx/9u/OnTtj//79CAwMVLSJqa33q6rwNUKixhJ1HiiqsxtEsgMPEdlSseQZ4nAOHAAT5e5L8qxIIqVFwOvPEWw8BOTm17wqz8jT29sb+/fvR6tWrWAymWSiNC+qceTIEUREROD69etITEwEz/Pw8PCAj48POnXqhAEDBsgLg+d5GAwGaLVa+Pv74+OPP0ZmZua/XiWrivps/qkN14NStQEquykysuV5HuvXr0dBQQG2b98OrVZb5n7VSv1PBIH+0x6EqfMAYKqzEzmmOnjBKh4fOZwvtgniwZAnczAZC4HWzQhaexGcvVZcjESkNUeelFI4Oztjx44dMnmyUCSO41BYWIjVq1djxYoViI6OrnC8Ll26YMaMGXLxZK1Wi/Pnz+O5557DnTt3VFsonowIAY7jcPHiRUydOhWlyyGyfzdu3BivvPIKnn/+eVlLYb/95ptvcPLkSaSkpKgP9MklUDNJFEbYpo9DKrFBv7obsND2DxBQiOBqTG2voNwoeAFo2gA4e63mJRxJkrBixQp07txZ4bTgeR5Xr17FxIkTcebMGYW6XrpyEyuBd+HCBYwZMwY//vgj1q1bh9u3byMgIAApKSkqeT5hdtmsrCycPXu23OPOnj2Lbdu2YfTo0Vi1ahVsbGzkeeLm5oaZM2di5syZ6gN98mygZUmUIybc1VphyCV3fHwtFhrrQpjogydPcxKt6VMxb+5rr72GUaNGlSHPo0ePol+/fjhz5ozcqoKVtmO2UeaxZ7GfzLG0d+9e+Pr6IiAgAMnJySp5PomSkVnH0tLdS9lHo9Fgy5YtmD17tqztMBIOCAhQm+v9GwiUpyJyBUf0T9qLd659APGgO/QnG4C3MpW0Un7wMjChwM3Umrd7urm5ITg4WG43wYz70dHRePnll5Geng6NRiN36azIdmnuVOB5HtevX0d8fLws5ap48iTRipxIbGNlIUnnz59XeN+9vb3RoUMHRdKFiidMheeohLtaBwxI2ofpVxaAEAqjIEDc7wEOFFY9U0AL+AcWXyRJAK8D/r5JEZNYTF4SrRn1XZIkjBo1Ct7e3vJEp5SisLAQQUFBSE1NBc/zcq8iVDEG8H4KGpeu/l5efGJ1iflRjF16XEupizWR/mnpvI8qFZSdTxRFHDhwAF27dpWvQxAEuLq6VksCZc7N8t5fefdbnkOusu+6vPM+SAFBeHzJU0SuxgH9E/dieuQCEFCYIIAjEsADefs9AUpg1TMZtFAoFhNrGKIEaK2BTYcp7uQUx4jWRAy1KIrgOA4TJkyQpU/WAC40NBSnT5++7wyi+yXOypybmRwqe67SWVb3k35oaWwWGH6va2YSfXWr+1fnvJYygR5mn5+MjIwamSNsXlb2HZofV16IVGUjQx5FyqnwuKrtdzUOGJC0F9OvzgcBIHI8OFpSwJMDCKHIO+AJCgprvxTQgpojUUoBkwRYOwGnzlAs3SaB1FArEDahO3fujHbt2smTh+d55Ofn45tvvnlkNinzBd6kSRP4+vqiZ8+eaNCggSzV3rp1C0eOHMGZM2dkL25lyN584Xl6eqJnz5546qmn4OXlJUsmiYmJCA8Px5kzZxAfH1/psdl1m0wm1KtXD3369EGvXr3QoEEDUEqh1+tx/Phx/Prrr4iLi4OVlRWaNm2qsB0nJycjJyenWs/LZDLBw8MDPXr0gJ+fHzw9PWVCuHLlCg4fPoxTp07JXvCHSaJsE/Lw8CizSVSnjYsoinB2doafnx/8/PzQokULNG7cGJIk4caNG4iJicHvv/+OiIgI6PV6hSbk7u4OFxcX+X0KgoCsrCzcvn27UhlZrq6uqFevnqyVCYKA/Px8xMXFqQRqLnmakycIIIIHMX/ZtCTzU5CQf8ATAGqERGlJSTutBtA4AMcjKEYtEJFbUHPxn2wB9ezZU0EOHMfh/PnzuHTpUqUlwPuxXZWWBti1NGvWDHPnzkVAQACcnZ0t/vbtt99GfHw8tmzZgk8++QTZ2dkVEgMb293dHTNmzEBgYCDq169v8dg33ngDaWlp+Pnnn/HRRx8hMTGxwrHNM7hmzpyJiRMnonHjxmWOGzNmDDIyMvDJJ5/g2LFjOHHihNyQT6vVYvr06fjuu++q/B7t7e0xZ84cvPbaa2jYsGGZ41588UXMmzcPR44cwfz583H8+HFZCn4YGyKlFDqdDs8//7xCwzAYDPIGeC8iNZcQJ0+ejHfeeQctW7Ysc1ynTp0AAO+//z4uXbqEL774Ahs2bJDff/v27bFnzx4YjUZQSqHVanHt2jX06dMHd+/etXgtbHPlOA5r167F4MGD5YaFVlZW+PbbbzF9+vQHVvNBeOwkT60DBiTuxfSrC0CAYrXdUi68TKIU+QcaASCwvg91XiypBapzBNJTgc/XSvhyu4RCQ3G1pprqn8QmSIsWLRRxfQBw9OjRKqm5NSXJsMk3YsQIfPvtt3BxcQHMmtkxsjW3YXl5eWHOnDl44YUXMH78eERERJTbalgURfTt2xerVq1Cs2bN7jl23bp18frrr+O5557D1KlTsWfPngrHbt26NUJDQ9GlS5dyxwYAV1dXfPrppzh79iy0Wq0ikNz835V9Xm3btsXmzZtlZ0zp85qXI+zbty+eeeYZTJ06FWvWrKmyiaI800F5KjDrPgoAwcHBaNGihWK+xMbG4vLly/ecR2xse3t7fPPNNxg7dqwsiVpSydl77NChA9avX49evXphypQpAIBjx47h2rVr6Nixo/ycOnbsiH79+mHnzp0W5z3zF7Rt2xaDBg0Cz/NwcHAAABiNRqxfv/6BptsKj6vkqVDbK4ovkiVRjxJJNLlKkiibOzobwFAIrNwuYfFmCTdT/il7V5PN55j9k6lU5lJkZGRkpaWBRo0aYdq0adBoNHK6Z2UXniiK+OSTT5CRkSGTQVBQENasWSMvPLbwLUm55mFUrVq1wtGjRxEQEIDDhw+XkapFUcTQoUOxY8cOuQd9RWObl/Br2LAhdu7ciaCgIGzYsEEhibKxO3bsiP3796N+/fr3HJt9/9RTT8nPmW1glV2AHMfBaDSiVatWOHToEBo2bCiPa05qpe+JhamtXr0aBoMBGzdurNJ5Ld3LvTZZnU6HWbNmYc6cOfJ9svm3efNm6PX6SpEPpRRLlizB2LFj5XtlKnR5Gzv7BAUFgVKKSZMmwWAwYOXKlVixYoW8efA8j4kTJ+KXX36p0Ck1btw4OSKFbWIHDx7EpUuX7us5PhEEylEJuRoHDEzai7evzgexpLbfk0RpCYlSWPdMuackytR1nXXx7389Q7Fwg4Twy8W/EUocRjVJnoz8NBoN6tatW0Z6SEhIqPQYDRo0wHvvvVfta9m1axdOnDgBURTRv39/WX1loVRs4iYkJCA8PBx5eXlwcXFBjx49UK9ePXnyi6IInU6HDRs2oFevXrh+/bqiFmnr1q2xZcsW6HS6MmOnpKQgIiICaWlpqFOnDrp3745GjRopJA9CCL755htER0fjzJkzisXi7OyMzZs3y+QpCIIscWZkZODMmTNISkpCnTp14Ofnh/r16yvSGivyDFck9dva2mLjxo0yebLMMZ7nkZiYiF9//RV//fUXGjdujMGDB8PT01Mmf47jsGrVKkRGRsrVnaqiSbBr9fDwQFBQULmZSE2bNoW/v78slbONk+d5xMXF4bvvvqvUuUVRxKBBg/D6668rxud5HgUFBTh69Cji4uJkabJ79+7ye2BOxgkTJmDXrl3Ys2cPtm7dig8++AANGzaUN4ABAwagY8eO+PPPPxUbMJsDrq6uGDVqlELgIIRg1apVihDAfyWBMrV9YGIxeYJUoLZXikTvbRMVRUCrBYgVEBULLAqVsClMktM3KS0ubYeHXFmnKjZNk8mE3NxcWFtbl+l1XhnvMiNwGxsbLFu2DBqNRpZOCCHQ6/WYO3cuvv/+e1lSYb979913MWvWLEVJtHr16uHjjz/GiBEj5PNZWVlh+fLlsLOzU4xtNBqxePFifPHFF8jKypLHdnBwwOTJkzF//nzY2toqCOubb75B7969kZ+fL0tS77//Ptq0aVOGPL/88kssWbIEycnJ8tj29vZ49913MW/ePJmEq+OsE0UR48aNQ7du3eTwM0aMy5Ytw/z585GZmSkf7+rqivnz58ul4UwmE3Q6HRYtWoTBgwdXeeGzOdKyZUusXbu20hoPi/LIy8tDYGAgsrKyoNVq5RqgFc2dv//+Gx9//DFGjhwpm2COHDmCd955B3/++afiWD8/P3z99dfo2LGjInB/5syZOHz4MLKysrBx40a8//77cliZVqvFq6++qhjL3FQycOBAeHp6KqTWK1eu4NChQ/ddbPqxDqSXve2Je/F2ZLHkKZEqkqcFEi044ImCE/VBWLA9LaWuOwCZeUDIGgm+U0zYFCYVt/ooaePxoPvFGwwGmTjMiZTZHisriWg0GgiCIP+3vE/p/kk8z8sOonHjxqF169byQqOUIj8/Hy+//DK+/vpr6PV6mfgIIUhLS8N7772H1157TRG4L0kShg8fjqefflpW33r16oV+/fopxjaZTAgKCsK8efOQlZWlcBLcvXsXn332GYYNG4bCwkKZMEwmE7p06YJBgwbJEmTjxo3x+uuvy5Ifk1ZnzpyJGTNmIDk5WVEMJDc3F8HBwZg+fXq1Kg4xsnVycsIbb7whEzCTgObPn4+33noLmZmZ0Gq18vEZGRlYvnw5EhISFPbtAQMG4JlnnqmwvFxlpOHyPqIoys4apm5nZmZi1KhROHHiRKWlNkIIYmJiMHfuXHTr1g1BQUHYtWsXhg0bVobwKKUIDw/H//3f/yk844QQdOrUCU2aNAEhBOvWrUNOTo7C3PHyyy/LG625x59SisDAwDJrZcWKFTAajQ+8yhhX+22eezCD2TyJAEKl+8u5JABK1PnCk/XAWZsg0X9iOsEBG/dS9HjdhHlrJdwtKJE68eB7ILHdk1Iqh26YT4oOHTpUWioyrwFqNBrl8mXmZczYd+Y7NBs/NbU4tWrEiBEyobDFPGfOHOzbt08mArbzM7LQaDTYuHGj7GFl3xNCMG7cOMWiMO+vw3EcVqxYgU2bNkGj0cgExL5nBVAOHz6Mzz//XKHGM086w9ixY2FnZ6cY++DBg/j888/l1Ffz8myEEAiCgK+++goHDx6scmFktlB9fX3RsmVLhZPoyJEjWLBggWwTZFWw+vTpgy1btuD06dNyZID5vX744Yf3Ve3J3N5b+sNSOZl54eeff4avry/27dsnv7OqbB6CICA7Oxvr1q3DCy+8AK1Wi4EDB2Ly5MlYtGgRQkJCMH78ePTs2RNZWVlYvHix/H5FUYSDgwO8vb1BKUVsbCz27NmjCLr38PDAyJEjFfdFKUWrVq3Qp08fxXtISkrCjh07HkplMaE2S54Dk/bg7asL/lHbqVQzieslkmjeQU8YJIo6fdIAyuHUHxTB6yT8eoHKVegl6eE2j2ML98aNG2XU6759+yIkJKTCScEm/l9//YXBgwfLhFzeojcYDHjzzTcxcuRIhe0vISEBTk5O8PHxkRcxz/NISEjApk2bym1kx85PCMHnn3+OV199FVqtVv57165dZdWQTXw2dm5uLpYvXy5LP6XHZpsCqxg0efJkuLq6ykT31FNPwc7ODnq9Hr169ZLJkd3TkiVLym2IZm4jXL58OQYPHlwtk0vHjh1leyKTHNetWyebVdzc3DB8+HAEBgbC19dXYXIx1wZiY2Oxb98+xSZRk2RQVFSE69evIzw8HDt27MBvv/2mmH/VcVqxDWTKlCmKXPrSuHDhAuLi4iBJEgRBkCVF80iH5cuXY8yYMYq5EBgYiI0bNyriZQMDA2FlZaW45i1btigcoP8qAi1NnoQUS541Qp5mJCqCQsMT6H7zxvUCCZ9dTcO6PYDB9E9DuUfRKoi98N9//13hgACAbt26oXnz5rh+/fo9J0dubi7Cw8MrdU5WdYctUKPRiNjYWHh4eMDV1VVBZqdOnUJWVlaF52fEFRMTg6ioKHTq1En+fb169eDk5ASNRgN3d3fF7yIjIxEbG1vhImaL5/bt2/jjjz8wcOBA+TsnJyd4eHjg5s2baNSokaJ+ZVJSEs6fP19hWA67zz/++APJyckKz31lCdQ8xpSZHS5evIiuXbvitddew4gRI+T7ZlqAVquVpdOwsDCsW7cO+/btk2Mfqzp/eJ7H6dOnZceKJfJlLT2Y/dq8+ld1TBccx2HevHmYPXs2dDqd/DzNs5KYiaJLly7o0qVLmbYz5uaEc+fO4ffff0e/fv3kv/fs2RMdO3bEhQsXYDKZYG9vj5deekkhEOTn58sOz4eRGivURrVdJs+aUNtLLxJKAULgJAi4YzThu8QUfPPRXSRLULYrpo+24+PFixdx48YNNG/eXJ7wdnZ2mDBhAubMmVOlgr8VBVHXq1cPPXr0UHwXFRWFvLw8+dzmkzE7O7vSkorJZMKtW7fkAGrmNHF2dkZubm6ZsSsTZWB+f1FRURg4cKD8e2tra7i5uSEtLU2OBWTfxcTEyAHW9yLBwsJCZGZmlhvMX9FvmZ3anLxXrFgBX19faDQaWYU3tzsnJydj27Zt+OGHHxQl6O5HgiooKKjU82TSeVVSbi3N2S+//BJvv/22/N6ZVsFMOuURfXnptIWFhfjuu+/Qr18/WdoUBAFBQUE4f/48CCEYMGAAmjdvrtjg9+zZgxs3bjy0ZolCbVbbRdQcedIS8rQVeFAKbE3OwBc3k3Hpbp5MnMwW+sifRUmRkDVr1mDJkiWKWMRp06Zhw4YNuHbtWqWkwIoIyGQyYejQoahbt65inKNHjyrUMtxHWFbpWEBmg7XUW10QhCrZ+6ysrCz2Krd075bOVxnJqrqqLMy8+8ycwGyfTFU9c+YMNmzYgB07diA9PV1xnUx6ux9TkHlIjyVzSE14qEVRxJAhQ/D222/LZgsWipafn48DBw7g0qVL8nPx8PBA//79ZTuxpefMCPiXX37BtWvXZCcmAIwcORIhISFITk7G5MmTy5hpVq5c+VCLsgi1izyLM4woIRAJX2Nqu4lSWHEcrHkep7Jz8eXN29iTllUSCF9iyJZqVykyQghCQ0Px9ttvyznbQHF3zfXr16N3794oLCys1k7LUgXr1auHefPmyedjO/3+/fsBAElJSWViIRs2bFipVFLm8GFhLQzp6enIzMwsE88HAE2bNq10+BClFO3bt1f8vqCgAKmpqcjPz0dubi7q168vf+fj4wM7O7sK89nZsba2tnIYV1UJ11JRDrYBarVaZGZmYv/+/Vi9ejUiIiLkMCFzwqupNE5ze3RNkwq7X57nMWnSJEVIEsdxOHr0KN544w1ERkaW+a29vT1mz56NuXPnlpttxWzsa9aswdKlS2WydnFxwaBBg7B37174+fkprufkyZM4duzYQy3RyNUKtV3rgIGJu4tz2wFINUSeIqUgAJw1Am4XGTAj+iYCLkRjT1oWiJxFREFraVuGlJQULF26VJ4QTG1+6qmn8P3338uxmaUbyd1LIjSZTHB0dMTWrVsVaiohBBcuXMCxY8cAFHviWXgNG9/Pz0/O6S7PNsik5aeffhotWrRQhPQkJSUhJycH6enpcoA1W3gtWrRAt27d5CDr8qRzSil8fHzQvn17xeLLzMxEQkICioqKcOPGDcXYLi4u8PX1VUgr5V13z549ZdtvZUOI2HFXr14t07GTUorIyEjMnj0b3bt3x9ixY3H8+HEYDAaF1M2k88ehBie7Zjc3N3Tt2lVhskhJSUFgYCAiIyPlgs4ajQYajQZarRa5ubmKZIryStgRQrB582YkJSUpEiTGjBmDN998E3Z2doo23itXrpTD1h6WFMo98mLIGgcMTNyD6ZElansN2DwlWtwp3lEQYKIUy+KTMejcNXx3KwV5olgsdeLBx3PeL4nyPI/ly5fjt99+k4mPSW6jR49GWFgY2rRpI9uvzGM5S4essEllMpnQtGlTHDhwAL169ZKlQDbhgoODUVRUBEEQkJaWhnPnzim6PDo5OeG9996TycU8BpQRNJNCPvjggzJZMEePHpVj+Q4ePKiow2llZYUPP/xQ/n+2MZhHAbBr/e9//wtbW1uFpHHo0CG5AMjevXsVjhH2G7bpMOIyH5ttRu+8806VY0HZsefOnZM1A0YCkiRh5MiRWLJkCa5fvy57281teywudu7cuYrgezwGle+ZSYLd76VLl5CQkCDPBfOW2waDAY0aNcKkSZMqbHzH5lBqaip++eUXRQPFvn37YsaMGQrNKS4uDrt27ap0oZ3HnkB5KiJHW2zzZGq7CQIIpPuyc4qUwkbgYMNx2J2WiSEXrmFWdDwSCovAE1LcRekx6DrJFrDRaMTEiRNx48aNMiTau3dvhIeH45133oG7u7vs8bQUNM3Un7feegunTp2Cr6+vTFJszFWrVuHAgQOK3f7777+XJyn7+5tvvonp06crKuGzD5OgFi9ejP79+8tkyWxiLKSHUoqff/4ZRqNRYT547rnn8Nlnn8nXbalN76xZszB69Gh5kbHFu3HjRvn5bd++HVlZWYrr9vPzw3fffSffc+mxmQ2te/fuFUqq93L+HTlyRLExaDQarF27VjYLlG67wnLn165di//9738ICwtD586dq1TD4FHBvGUMe84tWrSAs7NzmflhMpng4uKCH3/8UZbwK7o/RpDffvst8vPzFXHBtra28v8zc9fdu3cfaN57rSFQlp75f4m7iyVP3EeGkRlxCoSgjkZAZG4+Ai9fx8t/xuBiTh64kvh5sRaq65VR5W/evIkhQ4ZYJFFnZ2csXboUZ86cwaZNmzBx4kR06dIFPj4+8PHxQZcuXTBmzBh8//33OHv2LL766ivZacRMAhqNRiZi8+BmQgj27duHw4cPy8cyieqLL77A2rVr0b59ezg4OECr1cpq8v79+zFr1iwFQXMch+XLl+Pvv/+WSY1dM7sXRqIzZ87E/v374evrizp16kAQBDg6OqJz584IDQ2VHWvm+ds7d+7EyZMnZYk7LS1NDtZm56eUIigoCIcPH0b//v3h4uICnU4HBwcHdO3aFb/88gsmTJhQLenPXGVfuHChwr7LzBlhYWEICAiAm5sbtFotrK2t4eXlhWnTpuHEiRNo1qwZTCYT+vbti/DwcPznP/+pMpE/7Gr2d+7cQUxMjEKV9vb2xg8//ICOHTvC0dERtra2cHNzQ0BAAMLDw+Hr61up8DA2ZlRUlKxRsDlonriRnp6ONWvWPLTQpUfnRKIAjxKHUcJuTI9cCEqKbZ7VVdtFSsETAieNgMRCA0Kup2BNQir0oljcr4jUblW9sqp8dHQ0nn32WWzbtg0dO3ZUkBmlFF5eXvDy8sKrr75aqdxnc/I5fvw4Ro4ciby8PEUKH5uo06ZNQ3h4OOrVq6fIKw8KCsL48eNx9epV5OTkoF69erLTiBGc0WiERqPB+fPnsWjRIkWeOaUUc+bMQY8ePdCyZUtF7vigQYMwaNAgREdHIzk5GXXr1kXbtm0V6h1TxW/duqXwAjMC/Prrr/Hss8+ib9++MBqNsqrct29f9O3bF7GxsUhNTYWjoyPatWtXpt1JdVXaiIgILFq0CB988IHivO3bt8euXbtw8+ZNJCYmgud5tG7dGk5OTgqJSxRFWFtby555Wgs1JnZNBoMBoaGh6N27t2Kj8vf3h7+/P65evYrCwkK4uLjA29tbkTRQlcSS1atXY8SIEbIpim2MgiBg375996wL+0RIoDwVkaNxwIBERp6kOFSpGnKhRIs/DhoBHAFWJaSi35mr+PLmbehFEfxjYOesaom72NhY+Pv7Y926dbINzVxivJcKz6QiRjA8z+Pbb7/FoEGDkJqaWmYCsuOuX7+Ol19+GWlpabIEbC6ltmvXDn5+fmjWrJn8d3P1NTo6GoGBgXIMqXm6YlpaGgICAmTbINsQ2BitWrVC37590bZtW8XfGdmmpKRg1KhRigXEpJPCwkKMHTsWly5dksv6mcc8Nm/eHH5+fmjXrp1izHtJRuz6zT+lbXfz589HaGionJJq/h4aN24MPz8/+Pr6wsnJqUyTN0mSMHr0aGzfvr3SpFD6emqSdC3dr3mq6qZNmxR2evPwKB8fH3Tt2hXe3t4QRVF2nKWlpcFgMNzzmtk4v/76K86ePauwqbON/Lvvvnt0XRoeGnlCQo7WEQMTd2FG5MIStZ2rstrO1HUrnoO9hkNYejaGno/G21FxSCg0yHZOkT4BzGlBnU9LS0NQUBCGDh2K8PBw2XFj7kAyt+2xBV26pe3ly5cxYsQI/Oc//5ErGFlaqOy8x44dQ//+/XHq1Ck5l5wtdqPRKOfbm7dPZqr1M888g2vXrpU5B7u2mJgY9OvXTy6MzD4A5LFZ4Qt2j4IgICwsDL1790ZERES5YyclJaF///4IDQ1VFEthhMmumz1HURSxYcOGCt+FVqsFx3HQ6XRyeJI56bLnPm7cOCxYsAD5+fmKd8TOy+oQmLcZvnHjBoYPH46tW7dWqaCHeX47u7aajEtm98nulTmOOI5DUVERRowYgUOHDskbRum5wTQprVaLgwcPIjg4WDEWu/7yzs9soaV7H4WFheHMmTMPvHncI1XhOSrhrsYaA27uxIyo/xVLhqSS9TxLBcJrCAdHDY/LuXlYcuM2dqTcKSHoYs/7k0aclkI7mG1y3759ePbZZ/Hiiy/iueeeg7u7e7kTkVKKrKws/Prrr/j5559lBw4j3IomH5v8V69eRZ8+fRAUFISgoCB06tRJXrDmKCwsRHh4OFauXImffvqpwoZpjKATEhIQEBCA0aNHY9KkSejRowd0Ol2ZLBaDwYBz585h5cqVCA0NrdTYd+7cQWBgIPbs2YM33ngDTz/9dBnSM5lMuHLlCmbMmIE7d+7I1aQsSTZxcXGIjo5GXl6eXMTXvPiwuT10/vz52L17N15//XWMHDkSjo6OZdRXSini4+MRGhqKZcuWIT09vVLxvew8RUVFuHLliixZW1lZ4dq1azWmpufk5OCvv/5CXl6eXOKQVVNiczIrKwtDhgzBtGnTMHXqVLRo0aJM4eqcnByEhobi/fffR6dOnXD16lXZoWZnZ6fQUCw5VFncr7nzcNWqVYqyiQ8bJCQkJL9z587W69evr5LKUOndi+PRZmY0njfFYvqfc0E5vspB8iKl4AiBA88jxWDEd/EpWJWYiiyjqcTOSR4Lz3pNZyuZqz02NjZo164d2rRpA3d3d4UdMyMjA3/99RciIyMV9TWrGoRvPjd4nkfbtm3RrVs3uLm5yfbI5ORkHD9+XFEMpTKBzeaSM1Dc0uTpp5+WixyzRXry5Elcu3ZNUXn+Xi0nNBqNHLBOCIGPjw969OiBOnXqgFKKoqIiRERE4I8//kBRURF8fX1x6tQphb141KhR2LZtm7w5la5YZCkVsnT7lbp166Jbt26yLZcQgoKCAvz555+4cOGCTFBVfS/m4WPmhYZrKpyHPcPS1f5LV/Fi59fpdOjcuTM6deoER0dHGI1GxMXF4fTp03KVMRZGZm4KMC+vV3peeHh44MqVK3B0dJTfS1RUFLp37y6n6D5oWzGbay+99BKdOHEiiYiIuPRAJdBiVRrofWkpZnKRMDG1vZLkKdFiydNeEGCQJHyflIYv4m7jen5xLUiekGLP+r+MPM1tQ0wdzc/Px5kzZ2R15l69cirbetaSBMwW0OXLl+W+ORX1BqrM+zEnZlEUERMTg5iYmHuOXZl+PQaDAU5OTtDr9RBFEVeuXMGVK1csLhBBEBTZU4yMWHk/Jq1X5tkxVZNJS2lpabLmUNGmWNX3wsLdHqTD6F6Flc1jMouKinD69GmcPn263I2ystIie/6vvfaaTJ7s76tXr0ZeXt5Dy3t/6DZQjhCAiii4/AOsJQMMRKiU2k5Z+iXPwUHgEZ6VgxcvRmNa5A1czy98Yu2c1SVSc2JjmR+lCyabO5wslaGrymJiqq2l85lnRVVnUpsvEEtjMzKqLIE1adIEISEhOHnyJIYOHSp3e7T0jJgTZNiwYQqJJjc3V94ozKW8exVsKe3gsXRPzJ7MvO/300SustfzoMYvPTcszQtzreleY7KN2tHREVOmTFHY9FNTU7F169aHUvPzkdlApZJUyq0ZBRh/Nx+dHGyQbRKhqeAFm8dzXtUX4IubyQhNSiuROP9xIqmoWvGQx+185o6C6vSVsre3x6pVqxAQEAAbGxsAwKeffoqLFy/i1q1bCpWU/c5gMKB///7w9/dXhFqdOXNGro5vbt98WPdU3RYwj2p88yLY9zMmI9VRo0bBw8ND4QPYsWMHUlJSHloL6EcigdKSh6A3GTHrr5vINUlwEHiYKJWD2lmokankYTppBBRJEj65cRv9zkaakSeBSJ+MsCQVeOB52qIowsfHBzY2NjAYDDCZTGjWrBn279+P9u3byx5w8xCi//u//8PmzZthbW2tUEu3bt1aYdqhigfnNNVqtQrpkxUBX7Zs2SPzvD9UL7xEKTgAp7NyEXAxGsvbeKO9vQ0kAEWiBAqA5wisOA56k4htyRlYcuM2IvX5CjunKnWqqEpblPz8fEydOhVHjx6V1UfWqz08PBy7du3CsWPHUFhYCHd3d/Tp0wdDhw5VpGAKgoArV65gx44d1a7UrgLVdpKKoojBgwejU6dOCtV/3759+Ouvvx5J4PwjCWOSSsKMzmbnYsDZSIxt6IY+zo7wttHBhuORZjDiqj4f25Pv4FhmjkyckkqcKlD9xIMTJ05gzpw5+PTTTxWFPRwcHDB27FiMHTu23Kr0TNJ56623HkmOtSp9FhPj1KlTy2SfrV69+r5qtj6WqZxiiVPprknEN/Ep+CY+Bc4aAQIhyBcl6JnzgKlg6mRVUQMpsJ999hkopfjss88UHmtGkoxUGcEyp05BQQHGjx8vS7Cq9Pnwpc/u3bujX79+imI2Fy5cwOHDhx961SXUhlRO5lQSSnaOTKMJaQYj9CUl5v4pM6eSp4qak0SXLl2KIUOGyK0gWF1K86wmrVYrB+2HhYWhT58+cjaQSp54qPZrtpm99dZbcncGtsktW7ZMERr2r5FAUSpEiVjqVaRCxQOSRPfv34/Dhw9j+PDh8Pf3R4cOHeDu7i4XPElISMDFixdx6NAhuSK/KnnikdqxV6xYgQ0bNsiEajKZ5NjSR237fOQtPVS6VPEwJVGW6rd161Zs3boVNjY2cniTJEnIzc2Vg9FLZxCpePhVnkRRxMmTJx9Z2NZj3RdehYqHkblVukuneQV1lTwfPSw1AqxN74UQQoXaxugqVDwMIi2vG6QK1DpPfC2+Po0gimIuIcRao9HQEie4ChX/GlVRhYqqzhlXV1dKKSWCIKRxdnZ2PwOgnp6e0uPA+ipUqFDxKNuNe3l5SSUNFndzd+/evVpQUECaN29OHRwcHlgxAhUqVKjAYxxeRQhBvXr14OnpSbKzs3Ht2rU8LjIy8o/09PRcd3d3/umnn6aMZVWoUKFCBRRl+Pz8/CRnZ2cuJycnJSYm5hD3008/nUpPTz8uCAIGDx4sOTg4QCVRFSpUqFAWp3F1dYW/v79kNBpJUlLSrl9//fUWFxwczCUmJi66ffs2adasGV555RVqXiVahQoVKv7Nkif777hx42j9+vVJfHy8GBUV9SkAwgHgVq5ceTIhISGksLCQ9/f3FwMDA+WKNOYFclWoUKHi3yJ1mrdtCQwMpM8884xJr9fzycnJM3fu3Hlj27ZtHAFASlR2unDhwoM+Pj7+hBDToUOHhE2bNsnNskpXkFahQoUKPIFFyc1D3FxdXREYGEh79+5tEkVRc+nSpdULFiyYTCnlCCGSAIDOnz+fo5SiadOmo8aPH7+1devW/kOGDBFbtmyJgwcPchERESQnJ+ehVz1XoUKFikcBFxcX9OrVi/r7+0sNGjTgCgoKNNevX18TGho6Kzg4WJg/f74E88B5SikhhFAAJDg4ONjDwyO4QYMGEEURqampptjYWJKQkMDl5eUR886OKlSoUPEkqOwuLi7Q6XS0adOmUvPmzamrq6sAAImJiUVxcXELP/nkk49LCm4TVs6jtC4ufzFp0qQeXl5eH9atW9fX2dnZ0dbWFqpzSYUKFXiCU0dZR4Lc3FzcvXs3JSUl5WhCQsKCVatWRZcImYpaSIKlNkbbtm3jRo4ceQrAoBdffLFb586dn7K2tvbR6/Uv8jzvUCywUtUQqkKFCjxBHndqMBgyHRwc9t25c+fK2bNnw3777bcYANi2bRtPCClTyeT/AY4qXsdnXH5PAAAAAElFTkSuQmCC',
        'app_store_badge' => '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'
    ];
    return isset($map[$key]) ? base64_decode($map[$key]) : '';
}
}
