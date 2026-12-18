<?php
/**
 * mailer.php — Multi-Channel Hostinger Email Engine for BLF API
 * Uses PHPMailer for RFC-compliant SMTP transmission with SPF/DKIM/DMARC alignment.
 */

// Load PHPMailer — composer autoload AND/OR standalone fallback for shared hosting
$__mailer_autoload = __DIR__ . '/vendor/autoload.php';
if (file_exists($__mailer_autoload)) {
    @include_once $__mailer_autoload;
}

// If vendor only had other packages (common on shared hosting), load PHPMailer standalone
if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    $__possible_paths = [
        __DIR__ . '/phpmailer',
        dirname(__DIR__) . '/phpmailer',
        dirname(dirname(__DIR__)) . '/phpmailer',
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
            'smtp_pass'  => blf_env('SMTP_PASS_BIRTHDAY', ''),
            'badge'      => '🎂 MEMBER BIRTHDAY ALERT',
            'primary'    => '#6b21a8',
            'secondary'  => '#9333ea',
            'accent'     => '#eab308'
        ],
        'anniversary' => [
            'from_email' => 'anniversary-alerts@blf.co.in',
            'from_name'  => 'BLF Anniversary Wishes',
            'smtp_user'  => 'anniversary-alerts@blf.co.in',
            'smtp_pass'  => blf_env('SMTP_PASS_ANNIVERSARY', ''),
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
        'support' => [
            'from_email' => 'support@blf.co.in',
            'from_name'  => 'BLF Support',
            'smtp_user'  => 'support@blf.co.in',
            'smtp_pass'  => defined('SMTP_PASS_SUPPORT') ? SMTP_PASS_SUPPORT : blf_env('SMTP_PASS_SUPPORT', ''),
            'badge'      => 'NEW SUPPORT ENQUIRY ALERT',
            'primary'    => '#004D36',
            'secondary'  => '#0B4F37',
            'accent'     => '#d97706'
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
        error_log("BLF Mail Error: PHPMailer class not found. Please upload the phpmailer folder.");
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

        // 4. Clear per-email fields (keeps SMTP connection alive)
        $mail->clearAddresses();
        $mail->clearReplyTos();
        $mail->clearCustomHeaders();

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

        // 6. Compliance header (List-Unsubscribe)
        $mail->addCustomHeader('List-Unsubscribe', '<mailto:' . $fromEmail . '?subject=unsubscribe>');

        $mail->send();
        if (function_exists('blfLogMailActivity')) {
            blfLogMailActivity($toEmail, $toName, $mail->Subject, $mailType, 'sent', '', $fromEmail);
        }
        return true;

    } catch (\Throwable $e) {
        // Log error — catch Throwable ensures app NEVER crashes even if email fails
        error_log("BLF Mail Error [{$mailType}] to {$toEmail}: " . $e->getMessage());
        if (function_exists('blfLogMailActivity')) {
            blfLogMailActivity($toEmail, $toName, $subject, $mailType, 'failed', $e->getMessage(), $fromEmail);
        }
        // Reset instance on failure so next call creates a fresh connection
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
