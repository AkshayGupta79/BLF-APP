<?php
ob_start();
include('header.php');
include_once('mailer.php');

$currentDate = date('Y-m-d');
$thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));

// ─── 0. Ensure Dedicated user_subscriptions Table Exists ────────────────────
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

// Auto-ensure auto_block_on_expiry column exists in user table
$con->query("ALTER TABLE `user` ADD COLUMN IF NOT EXISTS `auto_block_on_expiry` TINYINT(1) DEFAULT 1 AFTER `status`");

// Grace access: admin lets an expired / blocked member use the app until this date
$con->query("ALTER TABLE `user` ADD COLUMN IF NOT EXISTS `grace_until` DATE NULL DEFAULT NULL AFTER `auto_block_on_expiry`");

// Smart Auto-Enforcement: Automatically block any member who has auto_block_on_expiry = 1 and is expired (unless in grace period)
$con->query("UPDATE `user` SET `status` = 0 WHERE `auto_block_on_expiry` = 1 AND `subscription_expired` < '$currentDate' AND `subscription_expired` != '' AND `status` = 1 AND (`grace_until` IS NULL OR `grace_until` < '$currentDate')");

// ─── 0.1 Grant Grace Access (POST): let a blocked / expired member use the app for N days ───
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'grant_grace') {
    $userId = intval($_POST['user_id'] ?? 0);
    $graceDays = ($_POST['grace_days'] ?? '') === 'custom' ? intval($_POST['custom_days'] ?? 0) : intval($_POST['grace_days'] ?? 0);

    if ($userId > 0 && $graceDays >= 1 && $graceDays <= 365) {
        // N days including today (e.g. 7 days from 18 Oct -> till 24 Oct)
        $graceUntil = date('Y-m-d', strtotime('+' . ($graceDays - 1) . ' days', strtotime($currentDate)));

        $gUp = $con->prepare("UPDATE `user` SET `grace_until` = ?, `status` = 1 WHERE `sno` = ?");
        $gUp->bind_param("si", $graceUntil, $userId);
        $gUp->execute();
        $gUp->close();

        $gNote = trim($_POST['remarks'] ?? '');
        $gRem = 'Grace access: ' . $graceDays . ' days (till ' . date('d M Y', strtotime($graceUntil)) . ')' . ($gNote !== '' ? ' - ' . $gNote : '');
        $gLog = $con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 1, ?, 'admin')");
        $gLog->bind_param("isss", $userId, $currentDate, $graceUntil, $gRem);
        $gLog->execute();
        $gLog->close();

        $gn = $con->prepare("SELECT name FROM `user` WHERE sno = ? LIMIT 1");
        $gn->bind_param("i", $userId);
        $gn->execute();
        $gName = ($gr = $gn->get_result()->fetch_assoc()) ? $gr['name'] : 'Member';
        $gn->close();

        header("Location: subscriptions.php?msg=grace_given&name=" . urlencode($gName) . "&days=" . $graceDays . "&till=" . urlencode(date('d M Y', strtotime($graceUntil))));
        exit;
    }
    header("Location: subscriptions.php?msg=grace_invalid");
    exit;
}

// ─── 1. Handle Edit Dates Form (POST) ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_dates') {
    $userId = intval($_POST['user_id'] ?? 0);
    $joiningDate = !empty($_POST['joining_date']) ? date('Y-m-d', strtotime($_POST['joining_date'])) : '';
    $expiryDate = !empty($_POST['expiry_date']) ? date('Y-m-d', strtotime($_POST['expiry_date'])) : '';
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    $autoBlock = isset($_POST['auto_block_on_expiry']) ? 1 : 0;
    $remarks = isset($_POST['remarks']) ? trim($con->real_escape_string($_POST['remarks'])) : '';

    // Active grace period for this member (admin-given extra days)
    $gq = $con->prepare("SELECT `grace_until` FROM `user` WHERE `sno` = ? LIMIT 1");
    $gq->bind_param("i", $userId);
    $gq->execute();
    $gRow = $gq->get_result()->fetch_assoc();
    $gq->close();
    $inGrace = !empty($gRow['grace_until']) && $gRow['grace_until'] >= $currentDate;

    // If auto-block is active and expiry date is in the past, enforce blocked status (unless in grace period)
    if ($autoBlock == 1 && !empty($expiryDate) && $expiryDate < $currentDate && !$inGrace) {
        $status = 0;
    }

    // If joining date provided but expiry date is omitted, auto-compute 1-year expiry (same date next year)
    if (!empty($joiningDate) && empty($expiryDate)) {
        $expiryDate = date('Y-m-d', strtotime('+364 days', strtotime($joiningDate)));
    }

    if ($userId > 0) {
        // 1. Insert into dedicated user_subscriptions table using prepared statement
        $rem = !empty($remarks) ? $remarks : 'Manual date adjustment by Admin';
        $logJDate = !empty($joiningDate) ? $joiningDate : null;
        $logEDate = !empty($expiryDate) ? $expiryDate : null;
        $logStmt = $con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, ?, ?, 'admin')");
        $logStmt->bind_param("issis", $userId, $logJDate, $logEDate, $status, $rem);
        $logStmt->execute();
        $logStmt->close();

        // 2. Dual-sync with core user table (Guarantees zero breaking changes for mobile app)
        if (!empty($joiningDate) && !empty($expiryDate)) {
            $upStmt = $con->prepare("UPDATE `user` SET `date` = ?, `subscription_expired` = ?, `status` = ?, `auto_block_on_expiry` = ? WHERE `sno` = ?");
            $joinDtVal = $joiningDate . ' 00:00:00';
            $upStmt->bind_param("ssiii", $joinDtVal, $expiryDate, $status, $autoBlock, $userId);
            $upStmt->execute();
            $upStmt->close();
        } elseif (!empty($joiningDate)) {
            $upStmt = $con->prepare("UPDATE `user` SET `date` = ?, `status` = ?, `auto_block_on_expiry` = ? WHERE `sno` = ?");
            $joinDtVal = $joiningDate . ' 00:00:00';
            $upStmt->bind_param("siii", $joinDtVal, $status, $autoBlock, $userId);
            $upStmt->execute();
            $upStmt->close();
        } elseif (!empty($expiryDate)) {
            $upStmt = $con->prepare("UPDATE `user` SET `subscription_expired` = ?, `status` = ?, `auto_block_on_expiry` = ? WHERE `sno` = ?");
            $upStmt->bind_param("siii", $expiryDate, $status, $autoBlock, $userId);
            $upStmt->execute();
            $upStmt->close();
        } else {
            $upStmt = $con->prepare("UPDATE `user` SET `status` = ?, `auto_block_on_expiry` = ? WHERE `sno` = ?");
            $upStmt->bind_param("iii", $status, $autoBlock, $userId);
            $upStmt->execute();
            $upStmt->close();
        }

        // Membership valid again -> grace no longer needed
        if (!empty($expiryDate) && $expiryDate >= $currentDate) {
            $con->query("UPDATE `user` SET `grace_until` = NULL WHERE `sno` = " . $userId);
        }

        $stmtName = $con->prepare("SELECT name FROM `user` WHERE sno = ? LIMIT 1");
        $stmtName->bind_param("i", $userId);
        $stmtName->execute();
        $uRes = $stmtName->get_result();
        $uName = ($uRes && $r = $uRes->fetch_assoc()) ? $r['name'] : 'Member';
        $stmtName->close();

        header("Location: subscriptions.php?msg=dates_updated&name=" . urlencode($uName));
        exit;
    }
}

// ─── 2. Handle Reminder Email Action (GET) ───────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'send_reminder' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    
    // Fetch member details safely using prepared statement
    $u_stmt = $con->prepare("SELECT sno, name, email, mobile, business_name, `date`, subscription_expired, status FROM `user` WHERE sno = ? LIMIT 1");
    $u_stmt->bind_param("i", $userId);
    $u_stmt->execute();
    $u_res = $u_stmt->get_result();
    if ($u_res && $u_res->num_rows > 0) {
        $userRow = $u_res->fetch_assoc();
        $uName   = htmlspecialchars($userRow['name'] ?? 'Member');
        $uEmail  = trim($userRow['email'] ?? '');
        $uExpRaw = !empty($userRow['subscription_expired']) ? date('Y-m-d', strtotime($userRow['subscription_expired'])) : '';
        $uJoinRaw = !empty($userRow['date']) ? date('d M Y', strtotime($userRow['date'])) : 'N/A';
        
        if (empty($uEmail) || !filter_var($uEmail, FILTER_VALIDATE_EMAIL)) {
            header("Location: subscriptions.php?msg=email_invalid&name=" . urlencode($uName));
            exit;
        }

        // Determine validity status for the email
        $isBlocked = (intval($userRow['status'] ?? 1) === 0);
        $isExpired = (!empty($uExpRaw) && $uExpRaw < $currentDate);
        $formattedExpDate = !empty($uExpRaw) ? date('d M Y', strtotime($uExpRaw)) : 'Not Specified';
        
        if ($isBlocked) {
            $subject = "🔒 Action Required: BLF Account Inactive / Blocked - " . $uName;
            $statusNotice = '
                <div style="background-color:#fef2f2; border-left:4px solid #dc2626; padding:16px; margin:20px 0; border-radius:6px;">
                    <p style="margin:0; font-size:15px; color:#991b1b; font-weight:700;">
                        🔒 Your BLF Account is currently Inactive / Blocked.
                    </p>
                    <p style="margin:8px 0 0; font-size:13px; color:#b91c1c;">
                        Your mobile app access and member privileges are temporarily restricted due to expired annual membership dues (Expired: ' . $formattedExpDate . '). Please renew your membership promptly to restore full access.
                    </p>
                </div>';
        } elseif ($isExpired) {
            $daysOverdue = (int)floor((strtotime($currentDate) - strtotime($uExpRaw)) / 86400);
            $subject = "⚠️ BLF Membership Expired - Renewal Reminder for " . $uName;
            $statusNotice = '
                <div style="background-color:#fef2f2; border-left:4px solid #dc2626; padding:16px; margin:20px 0; border-radius:6px;">
                    <p style="margin:0; font-size:15px; color:#991b1b; font-weight:700;">
                        ❌ Your Annual BLF Membership expired on ' . $formattedExpDate . ' (Overdue by ' . $daysOverdue . ' days).
                    </p>
                    <p style="margin:8px 0 0; font-size:13px; color:#b91c1c;">
                        To continue accessing business referrals, chapter meetings, and member networking perks, please renew your membership promptly.
                    </p>
                </div>';
        } else {
            $daysLeft = !empty($uExpRaw) ? max(0, (int)ceil((strtotime($uExpRaw) - strtotime($currentDate)) / 86400)) : 0;
            $subject = "🔔 BLF Annual Membership Renewal Notice for " . $uName;
            $statusNotice = '
                <div style="background-color:#fffbeb; border-left:4px solid #f59e0b; padding:16px; margin:20px 0; border-radius:6px;">
                    <p style="margin:0; font-size:15px; color:#92400e; font-weight:700;">
                        ⏳ Your Annual BLF Membership is expiring on ' . $formattedExpDate . ' (' . $daysLeft . ' days remaining).
                    </p>
                    <p style="margin:8px 0 0; font-size:13px; color:#b45309;">
                        We encourage you to renew your annual subscription before the expiry date to ensure uninterrupted access.
                    </p>
                </div>';
        }

        $emailBody = '
            <div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color:#1e293b; max-width:600px; margin:0 auto; padding:20px; border:1px solid #e2e8f0; border-radius:8px; background:#ffffff;">
                <div style="text-align:center; padding-bottom:15px; border-bottom:2px solid #0B4F37;">
                    <h2 style="color:#0B4F37; margin:0; font-size:22px; font-weight:700; letter-spacing:0.5px;">BUSINESS LEADERS FORUM</h2>
                    <p style="color:#64748b; font-size:12px; margin:4px 0 0; text-transform:uppercase; letter-spacing:1px;">Annual Membership Executive Office</p>
                </div>

                <div style="padding:20px 0;">
                    <p style="font-size:16px; margin:0 0 10px;">Dear <strong>' . $uName . '</strong>,</p>
                    <p style="font-size:14px; line-height:1.6; color:#475569; margin:0 0 15px;">
                        Greetings from the executive team of Business Leaders Forum (BLF). This is an official courtesy update regarding your active annual group membership status.
                    </p>

                    ' . $statusNotice . '

                    <table style="width:100%; border-collapse:collapse; margin:20px 0; font-size:14px; background:#f8fafc; border-radius:6px; overflow:hidden;">
                        <tr>
                            <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0; color:#64748b; width:40%;">Member Name:</td>
                            <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0; font-weight:600; color:#0f172a;">' . $uName . '</td>
                        </tr>
                        <tr>
                            <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0; color:#64748b;">Member Since:</td>
                            <td style="padding:10px 14px; border-bottom:1px solid #e2e8f0; font-weight:600; color:#0f172a;">' . $uJoinRaw . '</td>
                        </tr>
                        <tr>
                            <td style="padding:10px 14px; color:#64748b;">Membership Expiry:</td>
                            <td style="padding:10px 14px; font-weight:700; color:' . ($isExpired ? '#dc2626' : '#0B4F37') . ';">' . $formattedExpDate . '</td>
                        </tr>
                    </table>

                    <div style="background:#f1f5f9; padding:15px; border-radius:6px; margin-top:20px; font-size:13px; color:#475569; line-height:1.5;">
                        <strong>How to Renew:</strong><br>
                        Please get in touch with your chapter leadership or the central administrative office to process your annual membership renewal dues.
                    </div>

                    <p style="margin-top:25px; margin-bottom:0; font-size:13px; color:#334155;">
                        Warm Regards,<br>
                        <strong>Membership & Administration Directorate</strong><br>
                        Business Leaders Forum (BLF)<br>
                        <a href="mailto:admin-alerts@blf.co.in" style="color:#0B4F37; text-decoration:none;">admin-alerts@blf.co.in</a>
                    </p>
                </div>
            </div>';

        $mailSent = sendBlfMail($uEmail, $uName, $subject, $emailBody, 'admin');
        if ($mailSent) {
            header("Location: subscriptions.php?msg=reminder_sent&name=" . urlencode($uName));
            exit;
        } else {
            $err = $GLOBALS['BLF_LAST_MAIL_ERROR'] ?? 'Unknown SMTP connection error';
            header("Location: subscriptions.php?msg=reminder_failed&name=" . urlencode($uName) . "&reason=" . urlencode($err));
            exit;
        }
    } else {
        header("Location: subscriptions.php?msg=user_not_found");
        exit;
    }
}

// ─── 3. Handle 1-Year Renewal Action (GET) ───────────────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'renew' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    
    // Fetch current expiry date safely using prepared statement
    $u_stmt = $con->prepare("SELECT sno, name, email, subscription_expired FROM `user` WHERE sno = ? LIMIT 1");
    $u_stmt->bind_param("i", $userId);
    $u_stmt->execute();
    $u_res = $u_stmt->get_result();
    if ($u_res && $u_res->num_rows > 0) {
        $uRow = $u_res->fetch_assoc();
        $currExp = !empty($uRow['subscription_expired']) ? date('Y-m-d', strtotime($uRow['subscription_expired'])) : '';
        
        // SMART SUBSCRIPTION STACKING CALCULATION:
        // Case 1: Member has active unexpired plan ($currExp >= $currentDate).
        // Stacking rule: next 365 days start from current expiry date (no days lost).
        // e.g. Expires 4th Oct 2027 -> renewed early on 16th Mar 2027 -> New expiry is 4th Oct 2028.
        // Case 2: Member has expired plan or no expiry date ($currExp < $currentDate or empty).
        // Fresh rule: Start 1-year validity from today (Today + 1 year, same date).
        // e.g. Renewed on 5th Oct 2026 -> Valid until 4th Oct 2027.
        if (!empty($currExp) && $currExp >= $currentDate) {
            $periodStart = $currExp;
            $newExpiry = date('Y-m-d', strtotime('+365 days', strtotime($currExp)));
            $rem1 = 'Early Renewal +365 days (from ' . date('d M Y', strtotime($currExp)) . ')';
        } else {
            $periodStart = $currentDate;
            $newExpiry = date('Y-m-d', strtotime('+364 days', strtotime($currentDate)));
            $rem1 = 'Fresh 1-Year Renewal from Admin Panel';
        }

        // 1. Insert into dedicated user_subscriptions table using prepared statement
        // joining_date = start of this renewed 1-year period
        $logRenew = $con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 1, ?, 'admin')");
        $logRenew->bind_param("isss", $userId, $periodStart, $newExpiry, $rem1);
        $logRenew->execute();
        $logRenew->close();

        // 2. Update core user table using prepared statement
        $upRenew = $con->prepare("UPDATE `user` SET `subscription_expired` = ?, `status` = 1, `grace_until` = NULL WHERE `sno` = ?");
        $upRenew->bind_param("si", $newExpiry, $userId);
        if ($upRenew->execute()) {
            $upRenew->close();
            // Optional: send renewal confirmation email
            $mEmail = trim($uRow['email'] ?? '');
            $mName  = htmlspecialchars($uRow['name'] ?? 'Member');
            if (!empty($mEmail) && filter_var($mEmail, FILTER_VALIDATE_EMAIL)) {
                $subConf = "🎉 Congratulations! Your BLF Annual Membership is Renewed until " . date('d M Y', strtotime($newExpiry));
                $bodyConf = '
                    <div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; color:#1e293b; max-width:600px; margin:0 auto; padding:20px; border:1px solid #e2e8f0; border-radius:8px; background:#ffffff;">
                        <h2 style="color:#0B4F37; margin:0 0 10px; font-size:20px;">BLF Membership Renewed Successfully!</h2>
                        <p style="font-size:14px; color:#475569; line-height:1.6;">
                            Dear <strong>' . $mName . '</strong>,<br><br>
                            Your annual membership with <strong>Business Leaders Forum (BLF)</strong> has been successfully renewed.
                        </p>
                        <div style="background-color:#f0fdf4; border-left:4px solid #16a34a; padding:14px; margin:16px 0; border-radius:6px;">
                            <p style="margin:0; font-size:14px; color:#166534; font-weight:600;">
                                ✅ New Validity Expiry Date: ' . date('d M Y', strtotime($newExpiry)) . '
                            </p>
                        </div>
                        <p style="font-size:13px; color:#475569;">Thank you for your active participation and dedication to our business community.</p>
                        <p style="margin-top:20px; font-size:13px; color:#334155;">With Executive Regards,<br><strong>Business Leaders Forum (BLF) Administration</strong></p>
                    </div>';
                sendBlfMail($mEmail, $mName, $subConf, $bodyConf, 'admin');
            }

            header("Location: subscriptions.php?msg=renewed_success&name=" . urlencode($mName) . "&new_exp=" . urlencode(date('d M Y', strtotime($newExpiry))));
            exit;
        } else {
            header("Location: subscriptions.php?msg=renew_failed&reason=" . urlencode($con->error));
            exit;
        }
    } else {
        header("Location: subscriptions.php?msg=user_not_found");
        exit;
    }
}

// ─── 3.1 Handle Direct Block / Unblock Action (GET) ─────────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    $newStatus = isset($_GET['new_status']) ? intval($_GET['new_status']) : 1;
    $statusText = ($newStatus == 1) ? 'Unblocked' : 'Blocked';

    // Manual block also ends any grace period
    $upStatus = $con->prepare($newStatus == 0
        ? "UPDATE `user` SET `status` = ?, `grace_until` = NULL WHERE `sno` = ?"
        : "UPDATE `user` SET `status` = ? WHERE `sno` = ?");
    $upStatus->bind_param("ii", $newStatus, $userId);
    if ($upStatus->execute()) {
        $upStatus->close();

        // Audit in user_subscriptions ledger
        $auditRem = "Manual " . $statusText . " from Subscriptions Dashboard";
        $logS = $con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 'admin')");
        if ($logS) {
            $logS->bind_param("iis", $userId, $newStatus, $auditRem);
            $logS->execute();
            $logS->close();
        }

        $stmtN = $con->prepare("SELECT name FROM `user` WHERE sno = ? LIMIT 1");
        $stmtN->bind_param("i", $userId);
        $stmtN->execute();
        $uName = ($nr = $stmtN->get_result()->fetch_assoc()) ? $nr['name'] : 'Member';
        $stmtN->close();

        header("Location: subscriptions.php?msg=status_toggled&name=" . urlencode($uName) . "&status=" . $newStatus);
        exit;
    }
}

// ─── 3.2 Handle Auto-Block on Expiry Toggle Action (GET) ────────────────────
if (isset($_GET['action']) && $_GET['action'] === 'toggle_autoblock' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    $newVal = isset($_GET['val']) ? intval($_GET['val']) : 1;

    $uQ = $con->prepare("SELECT name, subscription_expired, status, grace_until FROM `user` WHERE sno = ? LIMIT 1");
    $uQ->bind_param("i", $userId);
    $uQ->execute();
    $uD = $uQ->get_result()->fetch_assoc();
    $uQ->close();

    $uName = $uD['name'] ?? 'Member';
    $uExp = !empty($uD['subscription_expired']) ? date('Y-m-d', strtotime($uD['subscription_expired'])) : '';

    // If turning Auto-Block ON and user is already expired, immediately block their account
    $uInGrace = !empty($uD['grace_until']) && $uD['grace_until'] >= $currentDate;
    $shouldBlockNow = ($newVal == 1 && !empty($uExp) && $uExp < $currentDate && !$uInGrace);

    if ($shouldBlockNow) {
        $upAb = $con->prepare("UPDATE `user` SET `auto_block_on_expiry` = ?, `status` = 0 WHERE `sno` = ?");
        $upAb->bind_param("ii", $newVal, $userId);
        $upAb->execute();
        $upAb->close();

        $auditRem = "Auto-Block rule turned ON (immediately blocked due to expired subscription)";
        $logS = $con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `status`, `remarks`, `updated_by`) VALUES (?, 0, ?, 'admin')");
        if ($logS) {
            $logS->bind_param("is", $userId, $auditRem);
            $logS->execute();
            $logS->close();
        }

        header("Location: subscriptions.php?msg=autoblock_enabled_blocked&name=" . urlencode($uName));
        exit;
    } else {
        $upAb = $con->prepare("UPDATE `user` SET `auto_block_on_expiry` = ? WHERE `sno` = ?");
        $upAb->bind_param("ii", $newVal, $userId);
        $upAb->execute();
        $upAb->close();

        $msgType = ($newVal == 1) ? 'autoblock_enabled' : 'autoblock_disabled';
        header("Location: subscriptions.php?msg=" . $msgType . "&name=" . urlencode($uName));
        exit;
    }
}

// ─── 4. Query Statistics ─────────────────────────────────────────────────────
// Total Registered
$totalRes = $con->query("SELECT COUNT(*) as c FROM `user`");
$totalCount = $totalRes ? intval($totalRes->fetch_assoc()['c']) : 0;

// Active (status = 1 and subscription_expired >= today or empty)
$activeRes = $con->query("SELECT COUNT(*) as c FROM `user` WHERE `status` = 1 AND (`subscription_expired` >= '$currentDate' OR `subscription_expired` IS NULL OR `subscription_expired` = '')");
$activeCount = $activeRes ? intval($activeRes->fetch_assoc()['c']) : 0;

// Expiring Soon (Next 30 Days: between today and +30 days)
$expiringRes = $con->query("SELECT COUNT(*) as c FROM `user` WHERE `subscription_expired` >= '$currentDate' AND `subscription_expired` <= '$thirtyDaysFromNow'");
$expiringCount = $expiringRes ? intval($expiringRes->fetch_assoc()['c']) : 0;

// Expired (subscription_expired < today and not empty)
$expiredRes = $con->query("SELECT COUNT(*) as c FROM `user` WHERE `subscription_expired` != '' AND `subscription_expired` < '$currentDate'");
$expiredCount = $expiredRes ? intval($expiredRes->fetch_assoc()['c']) : 0;

// ─── 5. Query Groups and Group Mapping ───────────────────────────────────────
$groupsRes = $con->query("SELECT sno, name FROM `group` ORDER BY name ASC");
$allGroups = [];
if ($groupsRes) {
    while ($g = $groupsRes->fetch_assoc()) {
        $allGroups[$g['sno']] = $g['name'];
    }
}

$gjRes = $con->query("SELECT group_id, user_id FROM group_join");
$userGroupMap = [];
if ($gjRes) {
    while ($row = $gjRes->fetch_assoc()) {
        $userGroupMap[$row['user_id']] = $row['group_id'];
    }
}

// ─── 6. Filters ─────────────────────────────────────────────────────────────
$statusFilter = isset($_GET['status_filter']) ? trim($_GET['status_filter']) : 'all';
$groupFilter  = isset($_GET['group_filter']) ? intval($_GET['group_filter']) : 0;
$searchKw     = isset($_GET['search']) ? trim($con->real_escape_string($_GET['search'])) : '';

$whereParts = [];

if ($statusFilter === 'expiring') {
    $whereParts[] = "u.subscription_expired >= '$currentDate' AND u.subscription_expired <= '$thirtyDaysFromNow'";
} elseif ($statusFilter === 'expired') {
    $whereParts[] = "(u.subscription_expired != '' AND u.subscription_expired < '$currentDate')";
} elseif ($statusFilter === 'active') {
    $whereParts[] = "u.status = 1 AND (u.subscription_expired >= '$currentDate' OR u.subscription_expired IS NULL OR u.subscription_expired = '')";
}

if (!empty($searchKw)) {
    $whereParts[] = "(u.name LIKE '%$searchKw%' OR u.email LIKE '%$searchKw%' OR u.mobile LIKE '%$searchKw%' OR u.business_name LIKE '%$searchKw%')";
}

$joinClause = '';
if ($groupFilter > 0) {
    $joinClause = "INNER JOIN group_join gj ON gj.user_id = u.sno";
    $whereParts[] = "gj.group_id = $groupFilter";
}

$whereSql = count($whereParts) ? "WHERE " . implode(' AND ', $whereParts) : '';

$usersQuery = "SELECT DISTINCT u.* FROM `user` u $joinClause $whereSql ORDER BY 
    CASE 
        WHEN u.subscription_expired != '' AND u.subscription_expired < '$currentDate' THEN 1
        WHEN u.subscription_expired >= '$currentDate' AND u.subscription_expired <= '$thirtyDaysFromNow' THEN 2
        ELSE 3
    END ASC,
    u.subscription_expired ASC,
    LOWER(u.name) ASC";

$usersResult = $con->query($usersQuery);
$userList = [];
if ($usersResult) {
    while ($u = $usersResult->fetch_assoc()) {
        $userList[] = $u;
    }
}

?>

<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">
                        <i class="ri-vip-crown-line text-warning me-2"></i>Member Yearly Subscriptions
                    </h3>
                    <p class="text-muted mb-0 fs-13">
                        Monitor and edit member joining dates & expiry validity, send 1-click renewal reminders, and extend memberships.
                    </p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <a href="user.php" class="btn btn-sm btn-outline-secondary">
                        <i class="ri-team-line me-1"></i>Manage Users
                    </a>
                    <a href="subscriptions.php" class="btn btn-sm btn-outline-primary">
                        <i class="ri-refresh-line me-1"></i>Refresh
                    </a>
                </div>
            </div>

            <!-- Toast / Alert Banners -->
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'dates_updated'): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-checkbox-circle-fill me-2 fs-16"></i>
                    <strong>Membership Dates Updated!</strong> Joining & expiry dates for <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> have been saved to the subscription ledger and synchronized successfully.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'reminder_sent'): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-checkbox-circle-fill me-2 fs-16"></i>
                    <strong>Renewal Reminder Dispatched!</strong> Official reminder email has been sent successfully to <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> via <strong>admin-alerts@blf.co.in</strong>.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'reminder_failed'): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-error-warning-fill me-2 fs-16"></i>
                    <strong>Email Failed!</strong> Could not dispatch reminder to <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong>.
                    <?php if (!empty($_GET['reason'])): ?>
                        <div class="mt-1 fs-12"><strong>Server Report:</strong> <?php echo htmlspecialchars($_GET['reason']); ?></div>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'renewed_success'): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-check-double-line me-2 fs-16"></i>
                    <strong>Membership Extended by 1 Year!</strong> <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> is now active with new expiry date: <strong><?php echo htmlspecialchars($_GET['new_exp'] ?? ''); ?></strong>.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'email_invalid'): ?>
                <div class="alert alert-warning alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-alert-line me-2 fs-16"></i>
                    <strong>No Valid Email:</strong> Member <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> does not have a valid email address configured.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'status_toggled'): ?>
                <div class="alert alert-<?php echo ($_GET['status'] == 1) ? 'success' : 'danger'; ?> alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="<?php echo ($_GET['status'] == 1) ? 'ri-checkbox-circle-fill' : 'ri-forbid-line'; ?> me-2 fs-16"></i>
                    <strong>Member <?php echo ($_GET['status'] == 1) ? 'Unblocked' : 'Blocked'; ?>!</strong> 
                    <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> is now <strong><?php echo ($_GET['status'] == 1) ? 'Active' : 'Blocked / Inactive'; ?></strong>.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'autoblock_enabled_blocked'): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-shield-flash-line me-2 fs-16"></i>
                    <strong>Auto-Block Activated & Member Blocked!</strong> 
                    <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> has an expired subscription, so their account has been <strong>immediately Blocked</strong>.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'autoblock_enabled'): ?>
                <div class="alert alert-info alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-lock-2-line me-2 fs-16"></i>
                    <strong>Auto-Block Enabled!</strong> 
                    <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> will be automatically blocked the moment their annual subscription expires.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'grace_given'): ?>
                <div class="alert alert-info alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-time-line me-2 fs-16"></i>
                    <strong>Grace Access Given!</strong>
                    <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> can use the app for <strong><?php echo intval($_GET['days'] ?? 0); ?> days</strong> (till <strong><?php echo htmlspecialchars($_GET['till'] ?? ''); ?></strong>). After that the account will be blocked automatically.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'grace_invalid'): ?>
                <div class="alert alert-warning alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-alert-line me-2 fs-16"></i>
                    <strong>Invalid Grace Days:</strong> Please choose between 1 and 365 days.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'autoblock_disabled'): ?>
                <div class="alert alert-secondary alert-dismissible fade show mb-4 shadow-sm" role="alert">
                    <i class="ri-lock-unlock-line me-2 fs-16"></i>
                    <strong>Auto-Block Disabled!</strong> 
                    <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> will remain active even if their membership expires (grace period allowed).
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Metric Summary Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                    <div class="card card-animate border-0 shadow-sm" style="border-left: 4px solid #0B4F37 !important; border-radius: 8px;">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-success-subtle text-success rounded-circle fs-20">
                                        <i class="ri-team-line"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-uppercase fw-semibold fs-12 text-muted mb-1">Total Members</p>
                                    <h4 class="mb-0 fs-22 fw-bold text-dark"><?php echo number_format($totalCount); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                    <div class="card card-animate border-0 shadow-sm" style="border-left: 4px solid #16a34a !important; border-radius: 8px;">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-success-subtle text-success rounded-circle fs-20">
                                        <i class="ri-checkbox-circle-line"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-uppercase fw-semibold fs-12 text-muted mb-1">Active Subscriptions</p>
                                    <h4 class="mb-0 fs-22 fw-bold text-success"><?php echo number_format($activeCount); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                    <div class="card card-animate border-0 shadow-sm" style="border-left: 4px solid #f59e0b !important; border-radius: 8px;">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-warning-subtle text-warning rounded-circle fs-20">
                                        <i class="ri-time-line"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-uppercase fw-semibold fs-12 text-muted mb-1">Expiring in 30 Days</p>
                                    <h4 class="mb-0 fs-22 fw-bold text-warning"><?php echo number_format($expiringCount); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-3 mb-xl-0">
                    <div class="card card-animate border-0 shadow-sm" style="border-left: 4px solid #dc2626 !important; border-radius: 8px;">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-danger-subtle text-danger rounded-circle fs-20">
                                        <i class="ri-alert-line"></i>
                                    </span>
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <p class="text-uppercase fw-semibold fs-12 text-muted mb-1">Expired (Overdue)</p>
                                    <h4 class="mb-0 fs-22 fw-bold text-danger"><?php echo number_format($expiredCount); ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters Bar Card -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 8px;">
                <div class="card-body py-3">
                    <form method="GET" action="subscriptions.php" class="row g-2 align-items-center">
                        <div class="col-md-3">
                            <label class="form-label fs-12 fw-semibold text-muted mb-1">Status Filter:</label>
                            <select name="status_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="all" <?php echo ($statusFilter === 'all') ? 'selected' : ''; ?>>All Members</option>
                                <option value="expiring" <?php echo ($statusFilter === 'expiring') ? 'selected' : ''; ?>>⏳ Expiring Soon (Next 30 Days)</option>
                                <option value="expired" <?php echo ($statusFilter === 'expired') ? 'selected' : ''; ?>>❌ Already Expired</option>
                                <option value="active" <?php echo ($statusFilter === 'active') ? 'selected' : ''; ?>>🟢 Active Subscriptions</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label fs-12 fw-semibold text-muted mb-1">Chapter / Group:</label>
                            <select name="group_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="0">All Groups</option>
                                <?php foreach ($allGroups as $gId => $gName): ?>
                                    <option value="<?php echo $gId; ?>" <?php echo ($groupFilter == $gId) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($gName); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fs-12 fw-semibold text-muted mb-1">Search Keyword:</label>
                            <div class="input-group input-group-sm">
                                <input type="text" name="search" class="form-control" placeholder="Name, email, mobile, business..." value="<?php echo htmlspecialchars($searchKw); ?>">
                                <button class="btn btn-success" type="submit" style="background:#0B4F37; border-color:#0B4F37;">
                                    <i class="ri-search-line me-1"></i>Search
                                </button>
                            </div>
                        </div>

                        <div class="col-md-2 d-flex align-items-end pt-3">
                            <a href="subscriptions.php" class="btn btn-sm btn-outline-secondary w-100">
                                <i class="ri-close-line me-1"></i>Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Members Subscription Table -->
            <div class="card border-0 shadow-sm" style="border-radius: 8px;">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fs-15 fw-bold text-dark">
                        <i class="ri-list-check-2 me-1 text-success"></i>Subscription Registry
                        <span class="badge bg-secondary-subtle text-secondary ms-2"><?php echo count($userList); ?> record(s)</span>
                    </h5>
                    <div>
                        <span class="fs-12 text-muted">Showing filtered subscription records</span>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table id="example" class="table table-hover align-middle mb-0" style="width:100%;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;" class="text-center">S.No</th>
                                    <th>Member Profile</th>
                                    <th>Chapter / Group</th>
                                    <th>Joining Date</th>
                                    <th>Expiry Date</th>
                                    <th>Validity Status</th>
                                    <th class="text-center" style="width: 330px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($userList)): ?>
                                    <?php 
                                    $serial = 1;
                                    foreach ($userList as $m): 
                                        $uId = (int)$m['sno'];
                                        $uName = htmlspecialchars($m['name'] ?? 'N/A');
                                        $uEmail = htmlspecialchars($m['email'] ?? 'No Email');
                                        $uMobile = htmlspecialchars($m['mobile'] ?? '');
                                        $uBiz = htmlspecialchars($m['business_name'] ?? '');
                                        $uJoin = !empty($m['date']) ? date('d M Y', strtotime($m['date'])) : '<span class="text-muted">N/A</span>';
                                        
                                        $uJoinInputVal = !empty($m['date']) ? date('Y-m-d', strtotime($m['date'])) : '';
                                        $uExpRaw = !empty($m['subscription_expired']) ? date('Y-m-d', strtotime($m['subscription_expired'])) : '';
                                        $uExpFormatted = !empty($uExpRaw) ? date('d M Y', strtotime($uExpRaw)) : '<span class="text-muted fst-italic">Not Set</span>';

                                        // Assigned Group
                                        $assignedGId = $userGroupMap[$uId] ?? 0;
                                        $groupTitle = isset($allGroups[$assignedGId]) ? $allGroups[$assignedGId] : 'Unassigned';

                                        // Profile Image
                                        $imgSrc = (!empty($m['profile_image']) && file_exists("../img/" . basename($m['profile_image'])))
                                            ? "../img/" . basename($m['profile_image'])
                                            : "assets/images/users/avatar-1.jpg";

                                        // Compute Status Badge & Account State
                                        $isExpired = (!empty($uExpRaw) && $uExpRaw < $currentDate);
                                        $isExpiringSoon = (!empty($uExpRaw) && $uExpRaw >= $currentDate && $uExpRaw <= $thirtyDaysFromNow);
                                        $isHealthy = (!empty($uExpRaw) && $uExpRaw > $thirtyDaysFromNow);
                                        $isBlocked = (intval($m['status'] ?? 1) === 0);
                                        $autoBlockVal = isset($m['auto_block_on_expiry']) ? intval($m['auto_block_on_expiry']) : 1;
                                        $graceUntil = !empty($m['grace_until']) ? $m['grace_until'] : '';
                                        $inGrace = ($graceUntil !== '' && $graceUntil >= $currentDate);
                                        $graceDaysLeft = $inGrace ? (int)round((strtotime($graceUntil) - strtotime($currentDate)) / 86400) + 1 : 0;

                                        $daysOverdue = (!empty($uExpRaw) && $isExpired) ? (int)floor((strtotime($currentDate) - strtotime($uExpRaw)) / 86400) : 0;
                                        $daysLeft = (!empty($uExpRaw) && !$isExpired) ? (int)ceil((strtotime($uExpRaw) - strtotime($currentDate)) / 86400) : 0;

                                        // ─── Popup (modal) content for action confirmations ───
                                        $mNameSafe  = htmlspecialchars($m['name'] ?? 'Member');
                                        $mEmailSafe = htmlspecialchars($m['email'] ?? '');

                                        if ($isBlocked) {
                                            $mailNote = 'Account Inactive / Renewal notice';
                                        } elseif ($isExpired) {
                                            $mailNote = 'Membership EXPIRED reminder (' . $daysOverdue . ' days overdue)';
                                        } else {
                                            $mailNote = 'Renewal reminder (' . $daysLeft . ' days left)';
                                        }
                                        $mailBody = '<p class="mb-2">Send <strong>' . $mailNote . '</strong> email to:</p>'
                                            . '<div class="p-2 bg-light rounded border"><strong>' . $mNameSafe . '</strong><br><span class="text-muted fs-12">' . $mEmailSafe . '</span></div>';

                                        // Renewal projection: +365 days (stacked on active expiry, or fresh from today)
                                        $isStacking = (!empty($uExpRaw) && $uExpRaw >= $currentDate);
                                        if ($isStacking) {
                                            $projStart = $uExpRaw;
                                            $projectedNewExp = date('d M Y', strtotime('+365 days', strtotime($uExpRaw)));
                                            $renewTitle = 'Early Renewal (+365 days)';
                                            $currentLine = date('d M Y', strtotime($uExpRaw)) . ' <span class="text-muted">(' . $daysLeft . ' days left)</span>';
                                            $renewNote = 'Remaining ' . $daysLeft . ' days are kept. New 365 days are added after current expiry.';
                                        } else {
                                            $projStart = $currentDate;
                                            $projectedNewExp = date('d M Y', strtotime('+364 days', strtotime($currentDate)));
                                            $renewTitle = 'Fresh Renewal (+365 days)';
                                            $currentLine = !empty($uExpRaw)
                                                ? '<span class="text-danger">Expired on ' . date('d M Y', strtotime($uExpRaw)) . '</span>'
                                                : '<span class="text-muted">Not set</span>';
                                            $renewNote = 'Plan is not active, so 365 days start from today.';
                                        }
                                        $totalDaysAfter = (int)round((strtotime($projectedNewExp) - strtotime($currentDate)) / 86400);
                                        $renewBody = '<div class="fw-bold fs-15 mb-3">' . $mNameSafe . '</div>'
                                            . '<table class="table table-sm table-borderless mb-2 fs-13">'
                                            . '<tr><td class="text-muted ps-0" style="width:45%">Joining Date</td><td class="fw-semibold">' . strip_tags($uJoin) . '</td></tr>'
                                            . '<tr><td class="text-muted ps-0">Current Expiry</td><td class="fw-semibold">' . $currentLine . '</td></tr>'
                                            . '<tr><td class="text-muted ps-0">Add</td><td class="fw-semibold text-success">+ 365 days</td></tr>'
                                            . '<tr><td class="text-muted ps-0">New Period</td><td class="fw-semibold">' . date('d M Y', strtotime($projStart)) . ' &rarr; ' . $projectedNewExp . '</td></tr>'
                                            . '</table>'
                                            . '<div class="p-3 rounded text-center" style="background:#f0fdf4; border:1px solid #bbf7d0;">'
                                            . '<div class="fs-12 text-muted text-uppercase fw-semibold">New Expiry Date</div>'
                                            . '<div class="fs-20 fw-bold" style="color:#0B4F37;">' . $projectedNewExp . '</div>'
                                            . '<div class="fs-12 text-muted">' . $totalDaysAfter . ' days validity from today</div>'
                                            . '</div>'
                                            . '<p class="fs-12 text-muted mt-2 mb-0"><i class="ri-information-line me-1"></i>' . $renewNote . '</p>';

                                        $rowBgStyle = '';
                                        if ($isBlocked) {
                                            $rowBgStyle = 'background-color: #fee2e2;';
                                        } elseif ($isExpired) {
                                            $rowBgStyle = 'background-color: #fff1f2;';
                                        } elseif ($isExpiringSoon) {
                                            $rowBgStyle = 'background-color: #fffbeb;';
                                        }
                                    ?>
                                        <tr style="<?php echo $rowBgStyle; ?>">
                                            <td class="text-center fw-semibold text-muted"><?php echo $serial++; ?></td>
                                            
                                            <!-- Member Profile -->
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <a href="<?php echo $imgSrc; ?>" target="_blank">
                                                        <img src="<?php echo $imgSrc; ?>" alt="Avatar" class="rounded-circle border" style="width: 42px; height: 42px; object-fit: cover;">
                                                    </a>
                                                    <div>
                                                        <div class="fw-bold text-dark fs-14"><?php echo $uName; ?></div>
                                                        <div class="text-muted fs-12">
                                                            <i class="ri-mail-line me-1"></i><?php echo $uEmail; ?>
                                                            <?php if (!empty($uMobile)): ?>
                                                                | <i class="ri-phone-line ms-1 me-1"></i><?php echo $uMobile; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if (!empty($uBiz)): ?>
                                                            <div class="text-muted fs-11"><i class="ri-building-line me-1"></i><?php echo $uBiz; ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- Group -->
                                            <td>
                                                <?php if ($assignedGId > 0): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-12 rounded-pill fw-semibold">
                                                        <i class="ri-community-line me-1"></i><?php echo htmlspecialchars($groupTitle); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border px-2 py-1 fs-11 rounded-pill">Unassigned</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Joining Date -->
                                            <td>
                                                <span class="fs-13 fw-semibold text-dark">
                                                    <i class="ri-calendar-2-line text-muted me-1"></i><?php echo $uJoin; ?>
                                                </span>
                                            </td>

                                            <!-- Expiry Date -->
                                            <td>
                                                <span class="fs-13 fw-bold <?php echo $isExpired ? 'text-danger' : ($isExpiringSoon ? 'text-warning' : 'text-dark'); ?>">
                                                    <i class="ri-time-line me-1"></i><?php echo $uExpFormatted; ?>
                                                </span>
                                            </td>

                                            <!-- Validity Status Badge -->
                                            <td>
                                                <!-- Account Status (Active / Blocked) -->
                                                <div class="mb-1">
                                                    <?php if ($isBlocked): ?>
                                                        <span class="badge bg-danger px-2 py-1 fs-11 fw-bold">
                                                            <i class="ri-forbid-line me-1"></i>Account Blocked
                                                        </span>
                                                    <?php elseif ($inGrace): ?>
                                                        <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 fs-11 fw-semibold" title="Admin-given grace access">
                                                            <i class="ri-time-line me-1"></i>Grace till <?php echo date('d M Y', strtotime($graceUntil)); ?> (<?php echo $graceDaysLeft; ?>d)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-11 fw-semibold">
                                                            <i class="ri-checkbox-circle-line me-1"></i>Active Account
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Subscription Term Countdown -->
                                                <div>
                                                    <?php if ($isExpired): ?>
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-0 fs-11 fw-semibold">
                                                            <i class="ri-close-circle-line me-1"></i>Expired (<?php echo $daysOverdue; ?>d overdue)
                                                        </span>
                                                    <?php elseif ($isExpiringSoon): ?>
                                                        <span class="badge bg-warning text-dark px-2 py-0 fs-11 fw-bold">
                                                            <i class="ri-alarm-warning-line me-1"></i>Expiring Soon (<?php echo $daysLeft; ?>d left)
                                                        </span>
                                                    <?php elseif ($isHealthy): ?>
                                                        <span class="badge bg-light text-muted border px-2 py-0 fs-11">
                                                            <i class="ri-time-line me-1"></i><?php echo $daysLeft; ?>d remaining
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary-subtle text-secondary px-2 py-0 fs-11">No Expiry Configured</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <!-- Action Buttons -->
                                            <td class="text-center" style="min-width: 320px;">
                                                <div class="d-flex flex-wrap gap-1 justify-content-center">
                                                    <!-- BUTTON 1: Direct Block / Unblock Toggle -->
                                                    <?php if ($m['status'] == 1): ?>
                                                        <a href="subscriptions.php?action=toggle_status&id=<?php echo $uId; ?>&new_status=0"
                                                           data-confirm-title="Block Member"
                                                           data-confirm-body="<?php echo htmlspecialchars('<p class=\'mb-0\'>Block <strong>' . $mNameSafe . '</strong>? Their mobile app login will be disabled.</p>'); ?>"
                                                           data-confirm-ok="Block" data-confirm-variant="danger"
                                                           class="js-confirm btn btn-xs btn-outline-danger px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center"
                                                           title="Block Member Login Access">
                                                            <i class="ri-forbid-line me-1"></i>Block
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="subscriptions.php?action=toggle_status&id=<?php echo $uId; ?>&new_status=1"
                                                           data-confirm-title="Unblock Member"
                                                           data-confirm-body="<?php echo htmlspecialchars('<p class=\'mb-0\'>Unblock <strong>' . $mNameSafe . '</strong>? Their mobile app login will work again.</p>'); ?>"
                                                           data-confirm-ok="Unblock" data-confirm-variant="success"
                                                           class="js-confirm btn btn-xs btn-success px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center"
                                                           title="Unblock Member Login Access">
                                                            <i class="ri-checkbox-circle-line me-1"></i>Unblock
                                                        </a>
                                                    <?php endif; ?>

                                                    <!-- Give temporary access (grace period) to blocked / expired member -->
                                                    <?php if ($isBlocked || $isExpired || $inGrace): ?>
                                                        <button type="button"
                                                           class="js-grace btn btn-xs btn-outline-info px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center"
                                                           data-user-id="<?php echo $uId; ?>"
                                                           data-user-name="<?php echo $mNameSafe; ?>"
                                                           data-expiry="<?php echo !empty($uExpRaw) ? date('d M Y', strtotime($uExpRaw)) : 'Not set'; ?>"
                                                           data-grace="<?php echo $inGrace ? date('d M Y', strtotime($graceUntil)) : ''; ?>"
                                                           title="Allow app access for some days">
                                                            <i class="ri-time-line me-1"></i><?php echo $inGrace ? 'Extend Access' : 'Give Access'; ?>
                                                        </button>
                                                    <?php endif; ?>

                                                    <!-- BUTTON 2: Auto-Block on Expiry Toggle Rule -->
                                                    <?php if ($autoBlockVal == 1): ?>
                                                        <a href="subscriptions.php?action=toggle_autoblock&id=<?php echo $uId; ?>&val=0"
                                                           data-confirm-title="Turn OFF Auto-Block"
                                                           data-confirm-body="<?php echo htmlspecialchars('<p class=\'mb-0\'><strong>' . $mNameSafe . '</strong> will stay active even after membership expires.</p>'); ?>"
                                                           data-confirm-ok="Turn OFF" data-confirm-variant="dark"
                                                           class="js-confirm btn btn-xs btn-outline-dark px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center"
                                                           title="Auto-Block is ON. Click to turn OFF (allow grace period)">
                                                            <i class="ri-shield-flash-line text-success me-1"></i>Auto-Block: ON
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="subscriptions.php?action=toggle_autoblock&id=<?php echo $uId; ?>&val=1"
                                                           data-confirm-title="Turn ON Auto-Block"
                                                           data-confirm-body="<?php echo htmlspecialchars('<p class=\'mb-0\'><strong>' . $mNameSafe . '</strong> will be blocked automatically when membership expires.</p>'); ?>"
                                                           data-confirm-ok="Turn ON" data-confirm-variant="dark"
                                                           class="js-confirm btn btn-xs btn-light border text-muted px-2 py-1 fs-11 fw-semibold d-inline-flex align-items-center"
                                                           title="Auto-Block is OFF. Click to turn ON (auto-block on expiry)">
                                                            <i class="ri-shield-line me-1"></i>Auto-Block: OFF
                                                        </a>
                                                    <?php endif; ?>
                                                    <!-- Edit Dates Modal Trigger -->
                                                    <button type="button" 
                                                            class="btn btn-sm btn-outline-primary d-inline-flex align-items-center"
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editModal_<?php echo $uId; ?>"
                                                            title="Edit Joining & Expiry Dates"
                                                            style="font-size:12px; font-weight:600;">
                                                        <i class="ri-edit-2-line me-1"></i>Edit
                                                    </button>

                                                    <!-- 1-Click Reminder Email -->
                                                    <a href="subscriptions.php?action=send_reminder&id=<?php echo $uId; ?>"
                                                       data-confirm-title="Send Reminder Email"
                                                       data-confirm-body="<?php echo htmlspecialchars($mailBody); ?>"
                                                       data-confirm-ok="Send Email" data-confirm-variant="warning"
                                                       class="js-confirm btn btn-sm btn-outline-warning d-inline-flex align-items-center"
                                                       title="Send Renewal Reminder Email"
                                                       style="font-size:12px; font-weight:600;">
                                                        <i class="ri-mail-send-line me-1"></i>Reminder
                                                    </a>

                                                    <!-- 1-Click Renew +1 Year (Smart Stacking) -->
                                                    <a href="subscriptions.php?action=renew&id=<?php echo $uId; ?>"
                                                       data-confirm-title="<?php echo $renewTitle; ?>"
                                                       data-confirm-body="<?php echo htmlspecialchars($renewBody); ?>"
                                                       data-confirm-ok="Renew till <?php echo $projectedNewExp; ?>" data-confirm-variant="renew"
                                                       class="js-confirm btn btn-sm btn-success d-inline-flex align-items-center"
                                                       title="Renew +365 days (New Expiry: <?php echo $projectedNewExp; ?>)"
                                                       style="background:#0B4F37; border-color:#0B4F37; font-size:12px; font-weight:600;">
                                                        <i class="ri-refresh-line me-1"></i>+1 Yr
                                                    </a>

                                                    <!-- View Details -->
                                                    <a href="user_detail.php?id=<?php echo $uId; ?>" 
                                                       class="btn btn-sm btn-light border d-inline-flex align-items-center"
                                                       title="View Full Profile">
                                                        <i class="ri-eye-line"></i>
                                                    </a>
                                                </div>

                                                <!-- ─── Edit Dates Modal for Member ─── -->
                                                <div class="modal fade" id="editModal_<?php echo $uId; ?>" tabindex="-1" aria-labelledby="editModalLabel_<?php echo $uId; ?>" aria-hidden="true" style="text-align:left;">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow">
                                                            <form method="POST" action="subscriptions.php">
                                                                <input type="hidden" name="action" value="edit_dates">
                                                                <input type="hidden" name="user_id" value="<?php echo $uId; ?>">

                                                                <div class="modal-header bg-light py-3 border-bottom">
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <img src="<?php echo $imgSrc; ?>" alt="Avatar" class="rounded-circle border" style="width:34px; height:34px; object-fit:cover;">
                                                                        <div>
                                                                            <h6 class="modal-title fw-bold text-dark mb-0" id="editModalLabel_<?php echo $uId; ?>">
                                                                                Edit Subscription: <?php echo $uName; ?>
                                                                            </h6>
                                                                            <span class="fs-11 text-muted"><?php echo $uEmail; ?></span>
                                                                        </div>
                                                                    </div>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                                </div>

                                                                <div class="modal-body p-4">
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-semibold fs-13 text-dark">
                                                                            <i class="ri-calendar-event-line text-success me-1"></i>Joining Date:
                                                                        </label>
                                                                        <input type="date" name="joining_date" id="join_date_<?php echo $uId; ?>" class="form-control" value="<?php echo $uJoinInputVal; ?>" onchange="autoCalcExpiry(<?php echo $uId; ?>)" required>
                                                                        <span class="fs-11 text-muted">The date when the member joined the forum.</span>
                                                                    </div>

                                                                    <div class="mb-3">
                                                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                                                            <label class="form-label fw-semibold fs-13 text-dark mb-0">
                                                                                <i class="ri-time-line text-warning me-1"></i>Membership Expiry Date:
                                                                            </label>
                                                                            <button type="button" class="btn btn-link p-0 text-success fs-11 text-decoration-none fw-semibold" onclick="autoCalcExpiry(<?php echo $uId; ?>)" title="365 days incl. joining day">
                                                                                <i class="ri-magic-line me-1"></i>Auto +1 Yr
                                                                            </button>
                                                                        </div>
                                                                        <input type="date" name="expiry_date" id="exp_date_<?php echo $uId; ?>" class="form-control" value="<?php echo $uExpRaw; ?>" required>
                                                                        <div class="d-flex justify-content-between align-items-center mt-1">
                                                                            <span class="fs-11 text-muted" id="calc_hint_<?php echo $uId; ?>">Standard 1-Year Term: 365 days incl. joining day (13 Apr &rarr; 12 Apr).</span>
                                                                            <div class="btn-group btn-group-sm">
                                                                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 fs-11" onclick="shiftExpiry(<?php echo $uId; ?>, 1)">+1 Yr</button>
                                                                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 fs-11" onclick="shiftExpiry(<?php echo $uId; ?>, 2)">+2 Yrs</button>
                                                                            </div>
                                                                        </div>
                                                                    </div>

                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-semibold fs-13 text-dark">
                                                                            <i class="ri-toggle-line text-primary me-1"></i>Account Status:
                                                                        </label>
                                                                        <select name="status" class="form-select">
                                                                            <option value="1" <?php echo ($m['status'] == 1) ? 'selected' : ''; ?>>🟢 Active (Normal BLF App Access)</option>
                                                                            <option value="0" <?php echo ($m['status'] == 0) ? 'selected' : ''; ?>>🔴 Blocked / Inactive (Login Disabled)</option>
                                                                        </select>
                                                                    </div>

                                                                    <div class="mb-3">
                                                                        <div class="form-check form-switch">
                                                                            <input class="form-check-input" type="checkbox" name="auto_block_on_expiry" id="auto_block_<?php echo $uId; ?>" value="1" <?php echo ($autoBlockVal == 1) ? 'checked' : ''; ?>>
                                                                            <label class="form-check-label fw-semibold fs-13 text-dark" for="auto_block_<?php echo $uId; ?>">
                                                                                <i class="ri-shield-flash-line text-warning me-1"></i>Auto-Block immediately when subscription expires
                                                                            </label>
                                                                        </div>
                                                                        <span class="fs-11 text-muted">When enabled, the system automatically sets this member to Blocked / Inactive upon plan expiry.</span>
                                                                    </div>

                                                                    <div class="mb-2">
                                                                        <label class="form-label fw-semibold fs-13 text-dark">
                                                                            <i class="ri-file-text-line text-secondary me-1"></i>Admin Notes / Remarks:
                                                                        </label>
                                                                        <textarea name="remarks" class="form-control" rows="2" placeholder="e.g. Dues paid by cheque, custom extension granted..."></textarea>
                                                                        <span class="fs-11 text-muted">Saved in dedicated `user_subscriptions` audit table.</span>
                                                                    </div>

                                                                    <?php
                                                                    // Show past subscription logs if any
                                                                    $hStmt = $con->prepare("SELECT * FROM `user_subscriptions` WHERE `user_id` = ? ORDER BY created_at DESC, id DESC LIMIT 5");
                                                                    $hStmt->bind_param("i", $uId);
                                                                    $hStmt->execute();
                                                                    $histRes = $hStmt->get_result();
                                                                    if ($histRes && $histRes->num_rows > 0):
                                                                    ?>
                                                                        <div class="mt-3 pt-3 border-top">
                                                                            <label class="fs-12 fw-bold text-muted mb-2"><i class="ri-history-line me-1"></i>Recent Audit Log:</label>
                                                                            <ul class="list-group list-group-flush fs-11">
                                                                                <?php while ($h = $histRes->fetch_assoc()): ?>
                                                                                    <li class="list-group-item px-0 py-1 text-muted d-flex justify-content-between align-items-center">
                                                                                        <span>
                                                                                            <strong><?php echo !empty($h['joining_date']) ? date('d M Y', strtotime($h['joining_date'])) . ' &rarr; ' : 'Exp: '; ?><?php echo !empty($h['expiry_date']) ? date('d M Y', strtotime($h['expiry_date'])) : 'N/A'; ?></strong>
                                                                                            <?php if(!empty($h['remarks'])): ?> - <?php echo htmlspecialchars($h['remarks']); ?><?php endif; ?>
                                                                                        </span>
                                                                                        <span class="badge bg-light text-muted border"><?php echo date('d M y', strtotime($h['created_at'])); ?></span>
                                                                                    </li>
                                                                                <?php endwhile; ?>
                                                                            </ul>
                                                                            <a href="user_detail.php?id=<?php echo $uId; ?>#subscription-history" class="fs-11 fw-semibold text-success text-decoration-none">
                                                                                <i class="ri-external-link-line me-1"></i>View full history
                                                                            </a>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>

                                                                <div class="modal-footer bg-light py-2">
                                                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                                    <button type="submit" class="btn btn-sm btn-success" style="background:#0B4F37; border-color:#0B4F37;">
                                                                        <i class="ri-save-line me-1"></i>Save Changes
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- ─── End Edit Modal ─── -->

                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted fs-14">
                                            <i class="ri-inbox-line fs-24 d-block mb-1"></i>
                                            No subscription records matched your selected criteria.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div> <!-- container-fluid -->
    </div> <!-- page-content -->
<!-- ─── Grace Access Popup (temporary app access for blocked / expired member) ─── -->
<div class="modal fade" id="graceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="subscriptions.php">
                <input type="hidden" name="action" value="grant_grace">
                <input type="hidden" name="user_id" id="graceUserId">
                <div class="modal-header py-3 border-bottom">
                    <h6 class="modal-title fw-bold text-dark mb-0"><i class="ri-time-line text-info me-1"></i>Give App Access</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="fw-bold fs-15" id="graceUserName"></div>
                    <div class="fs-12 text-muted mb-3">
                        Membership expiry: <span id="graceExpiry"></span>
                        <span id="graceCurrentWrap"> &middot; Current grace till <span id="graceCurrent"></span></span>
                    </div>

                    <label class="form-label fw-semibold fs-13 text-dark mb-2">Allow app access for:</label>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <input type="radio" class="btn-check" name="grace_days" id="grace7" value="7" checked>
                        <label class="btn btn-sm btn-outline-info" for="grace7">1 Week</label>
                        <input type="radio" class="btn-check" name="grace_days" id="grace15" value="15">
                        <label class="btn btn-sm btn-outline-info" for="grace15">15 Days</label>
                        <input type="radio" class="btn-check" name="grace_days" id="grace30" value="30">
                        <label class="btn btn-sm btn-outline-info" for="grace30">1 Month</label>
                        <input type="radio" class="btn-check" name="grace_days" id="graceCustom" value="custom">
                        <label class="btn btn-sm btn-outline-info" for="graceCustom">Custom</label>
                    </div>
                    <div class="input-group input-group-sm mb-3" id="graceCustomWrap" style="max-width:200px;" hidden>
                        <input type="number" min="1" max="365" class="form-control" name="custom_days" id="graceCustomDays" placeholder="e.g. 10">
                        <span class="input-group-text">days</span>
                    </div>

                    <div class="p-3 rounded text-center mb-3" style="background:#ecfeff; border:1px solid #a5f3fc;">
                        <div class="fs-12 text-muted text-uppercase fw-semibold">App access till</div>
                        <div class="fs-20 fw-bold text-info" id="graceTill">-</div>
                        <div class="fs-12 text-muted">Account will be blocked automatically after this date</div>
                    </div>

                    <label class="form-label fw-semibold fs-13 text-dark">Note (optional):</label>
                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="e.g. Payment promised next week">
                    <p class="fs-11 text-muted mt-2 mb-0"><i class="ri-information-line me-1"></i>Membership expiry date does not change. Renew with <strong>+1 Yr</strong> when payment is received.</p>
                </div>
                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-info text-white"><i class="ri-check-line me-1"></i>Give Access</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
/**
 * Grace Access popup: N days including today (7 days from 18 Oct -> till 24 Oct)
 */
(function () {
    var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    var todayParts = '<?php echo $currentDate; ?>'.split('-');

    function graceDays() {
        var sel = document.querySelector('input[name="grace_days"]:checked');
        if (!sel) return 0;
        return sel.value === 'custom' ? parseInt(document.getElementById('graceCustomDays').value, 10) || 0 : parseInt(sel.value, 10);
    }

    function updateGraceTill() {
        var isCustom = document.getElementById('graceCustom').checked;
        document.getElementById('graceCustomWrap').hidden = !isCustom;
        document.getElementById('graceCustomDays').required = isCustom;

        var days = graceDays();
        var till = document.getElementById('graceTill');
        if (days < 1 || days > 365) { till.textContent = '-'; return; }
        var d = new Date(Date.UTC(+todayParts[0], +todayParts[1] - 1, +todayParts[2] + days - 1));
        till.textContent = String(d.getUTCDate()).padStart(2, '0') + ' ' + months[d.getUTCMonth()] + ' ' + d.getUTCFullYear() + ' (' + days + ' days)';
    }

    document.addEventListener('change', function (e) {
        if (e.target.name === 'grace_days') updateGraceTill();
    });
    document.addEventListener('input', function (e) {
        if (e.target.id === 'graceCustomDays') updateGraceTill();
    });

    // Delegated so it also works on DataTables pages other than the first
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.js-grace');
        if (!btn) return;
        document.getElementById('graceUserId').value = btn.dataset.userId;
        document.getElementById('graceUserName').textContent = btn.dataset.userName;
        document.getElementById('graceExpiry').textContent = btn.dataset.expiry;
        document.getElementById('graceCurrent').textContent = btn.dataset.grace;
        document.getElementById('graceCurrentWrap').hidden = !btn.dataset.grace;
        document.getElementById('grace7').checked = true;
        document.getElementById('graceCustomDays').value = '';
        updateGraceTill();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('graceModal')).show();
    });
})();
</script>

<!-- ─── Shared Confirm Popup (replaces browser confirm()) ─── -->
<div class="modal fade" id="actionConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header py-3 border-bottom">
                <h6 class="modal-title fw-bold text-dark mb-0" id="actionConfirmTitle"></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="actionConfirmBody"></div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" class="btn btn-sm" id="actionConfirmOk"></a>
            </div>
        </div>
    </div>
</div>

<script>
/**
 * Confirm popup for action links (.js-confirm)
 * Delegated so it also works on DataTables pages other than the first.
 */
document.addEventListener('click', function (e) {
    var link = e.target.closest('a.js-confirm');
    if (!link) return;
    e.preventDefault();

    var variants = {
        danger:  'btn-danger',
        success: 'btn-success',
        warning: 'btn-warning',
        dark:    'btn-dark',
        renew:   'btn-success'
    };
    var okBtn = document.getElementById('actionConfirmOk');
    document.getElementById('actionConfirmTitle').textContent = link.dataset.confirmTitle || 'Confirm';
    document.getElementById('actionConfirmBody').innerHTML = link.dataset.confirmBody || '';
    okBtn.textContent = link.dataset.confirmOk || 'OK';
    okBtn.className = 'btn btn-sm ' + (variants[link.dataset.confirmVariant] || 'btn-primary');
    okBtn.style.cssText = link.dataset.confirmVariant === 'renew' ? 'background:#0B4F37; border-color:#0B4F37;' : '';
    okBtn.setAttribute('href', link.getAttribute('href'));

    bootstrap.Modal.getOrCreateInstance(document.getElementById('actionConfirmModal')).show();
});

/**
 * BLF Smart Subscription Date Auto-Calculation System
 * Calculates 1-Year Membership: 365 days incl. joining day (Joining Date + 364 days)
 * e.g. 2026-10-05 -> 2027-10-05
 */
function autoCalcExpiry(userId) {
    var joinInput = document.getElementById('join_date_' + userId);
    var expInput = document.getElementById('exp_date_' + userId);
    var hintSpan = document.getElementById('calc_hint_' + userId);
    if (!joinInput || !expInput || !joinInput.value) return;

    var parts = joinInput.value.split('-');
    if (parts.length === 3) {
        var year = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10) - 1; // 0-indexed month
        var day = parseInt(parts[2], 10);

        // 365 days incl. joining day
        var d = new Date(Date.UTC(year, month, day + 364));

        var yyyy = d.getUTCFullYear();
        var mm = String(d.getUTCMonth() + 1).padStart(2, '0');
        var dd = String(d.getUTCDate()).padStart(2, '0');

        expInput.value = yyyy + '-' + mm + '-' + dd;
        if (hintSpan) {
            hintSpan.innerHTML = '<span class="text-success fw-semibold"><i class="ri-check-line"></i> Auto-computed: 365 days</span>';
        }

        // Visual flash feedback
        expInput.style.transition = 'background-color 0.3s ease';
        expInput.style.backgroundColor = '#dcfce7';
        setTimeout(function() {
            expInput.style.backgroundColor = '';
        }, 600);
    }
}

/**
 * Quick Shift Expiry by N years
 */
function shiftExpiry(userId, yearsToAdd) {
    var expInput = document.getElementById('exp_date_' + userId);
    var joinInput = document.getElementById('join_date_' + userId);
    if (!expInput) return;

    var baseDateStr = expInput.value || (joinInput ? joinInput.value : '');
    if (!baseDateStr) return;

    var parts = baseDateStr.split('-');
    if (parts.length === 3) {
        var year = parseInt(parts[0], 10);
        var month = parseInt(parts[1], 10) - 1;
        var day = parseInt(parts[2], 10);

        var d = new Date(Date.UTC(year, month, day + 365 * yearsToAdd));
        var yyyy = d.getUTCFullYear();
        var mm = String(d.getUTCMonth() + 1).padStart(2, '0');
        var dd = String(d.getUTCDate()).padStart(2, '0');

        expInput.value = yyyy + '-' + mm + '-' + dd;
        expInput.style.transition = 'background-color 0.3s ease';
        expInput.style.backgroundColor = '#dbeafe';
        setTimeout(function() {
            expInput.style.backgroundColor = '';
        }, 600);
    }
}
</script>
</div> <!-- main-content -->

<?php include('footer.php'); ?>
