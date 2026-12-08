<?php

include_once("config.php");
$currentDate = date('Y-m-d');
/*
|--------------------------------------------------------------------------
| Ensure schema (history table + auto-block flag + grace period)
| Runs before the daily lock so new columns exist right after deploy
|--------------------------------------------------------------------------
*/
$schemaCheck = $con->query("SHOW COLUMNS FROM `user` LIKE 'grace_until'");
if ($schemaCheck && $schemaCheck->num_rows === 0) {
    $con->query("CREATE TABLE IF NOT EXISTS `user_subscriptions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT NOT NULL,
        `joining_date` DATE NULL,
        `expiry_date` DATE NULL,
        `status` TINYINT(1) DEFAULT 1,
        `remarks` TEXT NULL,
        `updated_by` VARCHAR(100) DEFAULT 'admin',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (`user_id`),
        INDEX (`expiry_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");
    $con->query("ALTER TABLE `user` ADD COLUMN IF NOT EXISTS `auto_block_on_expiry` TINYINT(1) DEFAULT 1 AFTER `status`");
    $con->query("ALTER TABLE `user` ADD COLUMN IF NOT EXISTS `grace_until` DATE NULL DEFAULT NULL AFTER `auto_block_on_expiry`");
}
/*
|--------------------------------------------------------------------------
| Backfill missing expiry: 365 days incl. joining day (Joining Date + 364 days)
| (users created without subscription_expired)
|--------------------------------------------------------------------------
*/
$missRes = $con->query("SELECT `sno`, `date` FROM `user` WHERE (`subscription_expired` = '' OR `subscription_expired` IS NULL) AND `date` != ''");
if ($missRes && $missRes->num_rows > 0) {
    $setExp = $con->prepare("UPDATE `user` SET `subscription_expired` = ? WHERE `sno` = ?");
    $logExp = @$con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 1, 'Initial 1-Year Membership (auto-set from joining date)', 'system')");
    while ($mu = $missRes->fetch_assoc()) {
        $joinTs = strtotime($mu['date']);
        if (!$joinTs) {
            continue;
        }
        $uid = (int)$mu['sno'];
        $jDate = date('Y-m-d', $joinTs);
        $eDate = date('Y-m-d', strtotime('+364 days', $joinTs));
        $setExp->bind_param("si", $eDate, $uid);
        $setExp->execute();
        if ($logExp) {
            $logExp->bind_param("iss", $uid, $jDate, $eDate);
            $logExp->execute();
        }
    }
    $setExp->close();
}
/*
|--------------------------------------------------------------------------
| Daily check
|--------------------------------------------------------------------------
*/
$lockFile = __DIR__ . '/subscription_check_date.txt';
// Agar aaj already check ho chuka hai
if (file_exists($lockFile)) {

    $lastCheckDate = trim(file_get_contents($lockFile));

    if ($lastCheckDate === $currentDate) {
        return;
    }
}

/*
|--------------------------------------------------------------------------
| History backfill: first-year period for users registered before the
| history table existed (Joining Date -> Joining Date + 364 days)
|--------------------------------------------------------------------------
*/
$con->query("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`, `created_at`)
    SELECT u.`sno`, DATE(u.`date`), DATE_ADD(DATE(u.`date`), INTERVAL 364 DAY), 1, 'Initial 1-Year Membership on Joining', 'system', u.`date`
    FROM `user` u
    WHERE u.`date` != '' AND DATE(u.`date`) IS NOT NULL
      AND NOT EXISTS (SELECT 1 FROM `user_subscriptions` s WHERE s.`user_id` = u.`sno` AND s.`remarks` LIKE 'Initial%')");

/*
|--------------------------------------------------------------------------
| Expired subscriptions -> block (only active users with auto-block ON)
| Expiry date ko touch nahi karte, sirf status = 0
|--------------------------------------------------------------------------
*/
$sel = $con->prepare("SELECT `sno`, `subscription_expired` FROM `user`
        WHERE `status` = 1
          AND `auto_block_on_expiry` = 1
          AND `subscription_expired` != ''
          AND DATE(`subscription_expired`) < ?
          AND (`grace_until` IS NULL OR `grace_until` < ?)");
if (!$sel) {
    return;
}
$sel->bind_param("ss", $currentDate, $currentDate);
$sel->execute();
$expiredUsers = $sel->get_result()->fetch_all(MYSQLI_ASSOC);
$sel->close();

$block = $con->prepare("UPDATE `user` SET `status` = 0 WHERE `sno` = ?");
$log = $con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, 0, 'Auto-blocked: 1-year membership expired', 'system')");
foreach ($expiredUsers as $eu) {
    $uid = (int)$eu['sno'];
    $exp = date('Y-m-d', strtotime($eu['subscription_expired']));
    $block->bind_param("i", $uid);
    $block->execute();
    if ($log) {
        $log->bind_param("is", $uid, $exp);
        $log->execute();
    }
}
$block->close();
if ($log) {
    $log->close();
}

// Expiry reminders (30 / 15 / 7 / 2 / 1 days before) -> app notification + push
require_once __DIR__ . '/../api/subscription_reminders.php';
@sendSubscriptionExpiryReminders($con);

// Aaj ka check complete
file_put_contents($lockFile, $currentDate);
?>
