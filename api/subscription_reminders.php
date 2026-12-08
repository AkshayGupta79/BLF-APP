<?php
/*
|--------------------------------------------------------------------------
| Membership Expiry Reminders -> App notification + FCM push
|--------------------------------------------------------------------------
| Stages: 30, 15, 7, 2, 1 days before expiry.
| One reminder per stage per expiry date (logged in subscription_reminder_log),
| so renewing (new expiry date) starts the reminders again.
| If a day is missed, the pending stage is sent on the next run.
|
| Daily cron (Hostinger -> Advanced -> Cron Jobs):
|   curl -s "https://blf.co.in/blf-app-admin/api/subscription_reminders.php?key=<SUB_REMINDER_KEY>"
| Also runs once a day from the admin panel (subscription_check.php) as a fallback.
*/

require_once __DIR__ . '/../env_loader.php';

if (!defined('SUB_REMINDER_KEY')) {
    define('SUB_REMINDER_KEY', blf_env('SUB_REMINDER_KEY', ''));
}

require_once __DIR__ . '/fcm_helper.php';

// $today / $onlyUserId: testing only (simulate a future date for one user)
function sendSubscriptionExpiryReminders($con, $today = null, $onlyUserId = 0) {
    $stages = [30, 15, 7, 2, 1];
    $today = $today ?: date('Y-m-d');
    $onlyUserId = (int)$onlyUserId;
    $sent = 0;

    $con->query("CREATE TABLE IF NOT EXISTS `subscription_reminder_log` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `expiry_date` DATE NOT NULL,
        `days_before` INT NOT NULL,
        `notification_id` INT NULL,
        `sent_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY `uniq_reminder` (`user_id`, `expiry_date`, `days_before`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

    $stmt = $con->prepare("SELECT `sno`, `name`, DATE(`subscription_expired`) AS exp_date,
            DATEDIFF(DATE(`subscription_expired`), ?) AS days_left
        FROM `user`
        WHERE `status` = 1
          AND `subscription_expired` != ''
          AND DATEDIFF(DATE(`subscription_expired`), ?) BETWEEN 1 AND ?
          AND (? = 0 OR `sno` = ?)");
    if (!$stmt) {
        return 0;
    }
    $maxStage = max($stages);
    $stmt->bind_param("ssiii", $today, $today, $maxStage, $onlyUserId, $onlyUserId);
    $stmt->execute();
    $users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $claim = $con->prepare("INSERT IGNORE INTO `subscription_reminder_log` (`user_id`, `expiry_date`, `days_before`) VALUES (?, ?, ?)");
    $notif = $con->prepare("INSERT INTO `notification` (`upload_by`, `user_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`, `attend_status`, `attend_remark`) VALUES ('user', ?, 'once', ?, ?, ?, ?, '', '')");
    $link = $con->prepare("UPDATE `subscription_reminder_log` SET `notification_id` = ? WHERE `user_id` = ? AND `expiry_date` = ? AND `days_before` = ?");

    foreach ($users as $u) {
        $daysLeft = (int)$u['days_left'];

        // Current stage = smallest stage >= days left (e.g. 14 days left -> 15-day stage)
        $stage = null;
        foreach ($stages as $s) {
            if ($s >= $daysLeft) {
                $stage = $s;
            }
        }
        if ($stage === null) {
            continue;
        }

        // Claim first so the same reminder is never sent twice
        $uid = (int)$u['sno'];
        $expDate = $u['exp_date'];
        $claim->bind_param("isi", $uid, $expDate, $stage);
        $claim->execute();
        if ($claim->affected_rows < 1) {
            continue;
        }

        $expText = date('d M Y', strtotime($expDate));
        $title = 'Membership Expiry Reminder';
        $detail = $daysLeft === 1
            ? "Your BLF membership expires tomorrow ({$expText}). Please contact admin to renew."
            : "Your BLF membership expires on {$expText} ({$daysLeft} days left). Please contact admin to renew.";
        $now = date('Y-m-d H:i:s');
        $pushDate = date('Y-m-d');

        $notif->bind_param("issss", $uid, $title, $detail, $pushDate, $now);
        if ($notif->execute()) {
            $notificationId = $notif->insert_id;
            $link->bind_param("iisi", $notificationId, $uid, $expDate, $stage);
            $link->execute();
            @fcmSendNotificationByNotificationId($con, $notificationId);
            $sent++;
        }
    }

    $claim->close();
    $notif->close();
    $link->close();

    return $sent;
}

// Direct run (cron URL or CLI): php api/subscription_reminders.php
// Test (CLI only): php api/subscription_reminders.php 2026-11-02 214   (simulated date, user id)
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    if (php_sapi_name() !== 'cli' && ($_GET['key'] ?? '') !== SUB_REMINDER_KEY) {
        http_response_code(403);
        exit('Forbidden');
    }
    require_once __DIR__ . '/../config.php';
    header('Content-Type: application/json');
    $simDate = (php_sapi_name() === 'cli' && !empty($argv[1])) ? date('Y-m-d', strtotime($argv[1])) : null;
    $simUser = (php_sapi_name() === 'cli' && !empty($argv[2])) ? (int)$argv[2] : 0;
    echo json_encode(["status" => true, "reminders_sent" => sendSubscriptionExpiryReminders($con, $simDate, $simUser)]);
}
