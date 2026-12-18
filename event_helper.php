<?php
/**
 * Shared Event Tags & Attendance Tracking Helper for BLF Admin, OtherPanel, Exports, and Mobile API.
 * Attendance policy: 'Substitute' counts as attended alongside 'Present' (attended = present + substitute).
 */

if (!function_exists('blfEnsureEventTagSchema')) {
    function blfEnsureEventTagSchema($con) {
        static $ensured = false;
        if ($ensured || !$con || $con->connect_errno) {
            return;
        }
        $ensured = true;

        $con->query("CREATE TABLE IF NOT EXISTS `event_tags` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `slug` VARCHAR(120) NOT NULL,
            `color` VARCHAR(20) NOT NULL DEFAULT '#0B4F37',
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_event_tag_slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $colEventTag = $con->query("SHOW COLUMNS FROM `admin_event_create` LIKE 'event_tag'");
        if ($colEventTag && $colEventTag->num_rows === 0) {
            $con->query("ALTER TABLE `admin_event_create` ADD COLUMN `event_tag` VARCHAR(100) NOT NULL DEFAULT 'Monthly Meeting' AFTER `name`");
        }

        $colNotifEventId = $con->query("SHOW COLUMNS FROM `notification` LIKE 'event_id'");
        if ($colNotifEventId && $colNotifEventId->num_rows === 0) {
            $con->query("ALTER TABLE `notification` ADD COLUMN `event_id` INT NULL DEFAULT NULL AFTER `user_id`");
        }

        $idxNotifEvent = $con->query("SHOW INDEX FROM `notification` WHERE Key_name = 'idx_notif_event_user'");
        if ($idxNotifEvent && $idxNotifEvent->num_rows === 0) {
            @$con->query("ALTER TABLE `notification` ADD INDEX `idx_notif_event_user` (`event_id`, `user_id`)");
        }

        $colActualStatus = $con->query("SHOW COLUMNS FROM `notification` LIKE 'actual_status'");
        if ($colActualStatus && $colActualStatus->num_rows === 0) {
            @$con->query("ALTER TABLE `notification` ADD COLUMN `actual_status` VARCHAR(40) NULL DEFAULT NULL AFTER `attend_remark`");
        }
        $colActualAt = $con->query("SHOW COLUMNS FROM `notification` LIKE 'actual_updated_at'");
        if ($colActualAt && $colActualAt->num_rows === 0) {
            @$con->query("ALTER TABLE `notification` ADD COLUMN `actual_updated_at` DATETIME NULL DEFAULT NULL AFTER `actual_status`");
        }

        $con->query("CREATE TABLE IF NOT EXISTS `attendance_violations` (
            `id` INT NOT NULL AUTO_INCREMENT,
            `event_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `violation_type` VARCHAR(40) NOT NULL DEFAULT 'no_show',
            `event_name` VARCHAR(255) NOT NULL DEFAULT '',
            `event_date` VARCHAR(100) NOT NULL DEFAULT '',
            `strike_number` TINYINT NOT NULL DEFAULT 1,
            `action_taken` VARCHAR(30) NOT NULL DEFAULT 'warning',
            `remark` TEXT NULL,
            `mail_sent` TINYINT(1) NOT NULL DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_violation_event_user` (`event_id`, `user_id`),
            KEY `idx_violation_user` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $colVType = $con->query("SHOW COLUMNS FROM `attendance_violations` LIKE 'violation_type'");
        if ($colVType && $colVType->num_rows === 0) {
            @$con->query("ALTER TABLE `attendance_violations` ADD COLUMN `violation_type` VARCHAR(40) NOT NULL DEFAULT 'no_show' AFTER `user_id`");
        }

        // Seed default BLF event tags once if table is empty
        $cntRes = $con->query("SELECT COUNT(*) AS cnt FROM `event_tags`");
        $cntRow = $cntRes ? $cntRes->fetch_assoc() : ['cnt' => 0];
        if ((int)($cntRow['cnt'] ?? 0) === 0) {
            $defaults = [
                ['Monthly Meeting',     'monthly-meeting',     '#0B4F37', 1],
                ['Field Visit',         'field-visit',         '#0369a1', 2],
                ['BLF Social',          'blf-social',          '#7c3aed', 3],
                ['Workshop / Training', 'workshop-training',   '#b45309', 4],
                ['Special Event',       'special-event',       '#be123c', 5],
            ];
            $ins = $con->prepare("INSERT IGNORE INTO `event_tags` (`name`, `slug`, `color`, `is_active`, `sort_order`) VALUES (?, ?, ?, 1, ?)");
            if ($ins) {
                foreach ($defaults as $d) {
                    $ins->bind_param("sssi", $d[0], $d[1], $d[2], $d[3]);
                    $ins->execute();
                }
                $ins->close();
            }
        }
    }
}

if (!function_exists('blfSlugifyEventTag')) {
    function blfSlugifyEventTag($name) {
        $slug = strtolower(trim((string)$name));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string)$slug, '-');
        return $slug !== '' ? $slug : 'event-tag-' . time();
    }
}

if (!function_exists('blfGetEventTags')) {
    function blfGetEventTags($con, $activeOnly = true) {
        blfEnsureEventTagSchema($con);
        $sql = "SELECT id, name, slug, color, is_active, sort_order FROM `event_tags`";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY sort_order ASC, name ASC";
        $res = $con->query($sql);
        $rows = [];
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
        return $rows;
    }
}

if (!function_exists('blfGetEventTagColorMap')) {
    function blfGetEventTagColorMap($con) {
        $tags = blfGetEventTags($con, false);
        $map = [];
        foreach ($tags as $t) {
            $map[strtolower(trim($t['name']))] = $t['color'] ?: '#0B4F37';
        }
        return $map;
    }
}

if (!function_exists('blfSaveEventTag')) {
    function blfSaveEventTag($con, $name, $color = '#0B4F37') {
        blfEnsureEventTagSchema($con);
        $name = trim((string)$name);
        if ($name === '') {
            return ['ok' => false, 'message' => 'Tag name cannot be empty.'];
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string)$color)) {
            $color = '#0B4F37';
        }
        $slug = blfSlugifyEventTag($name);

        $chk = $con->prepare("SELECT id FROM `event_tags` WHERE slug = ? OR LOWER(name) = LOWER(?) LIMIT 1");
        if ($chk) {
            $chk->bind_param("ss", $slug, $name);
            $chk->execute();
            $existing = $chk->get_result()->fetch_assoc();
            $chk->close();
            if ($existing) {
                $up = $con->prepare("UPDATE `event_tags` SET name = ?, color = ?, is_active = 1 WHERE id = ?");
                if ($up) {
                    $eid = (int)$existing['id'];
                    $up->bind_param("ssi", $name, $color, $eid);
                    $up->execute();
                    $up->close();
                }
                return ['ok' => true, 'id' => (int)$existing['id'], 'name' => $name, 'color' => $color, 'updated' => true];
            }
        }

        $maxRes = $con->query("SELECT COALESCE(MAX(sort_order), 0) + 1 AS nxt FROM `event_tags`");
        $nextOrder = $maxRes ? (int)($maxRes->fetch_assoc()['nxt'] ?? 1) : 1;

        $ins = $con->prepare("INSERT INTO `event_tags` (`name`, `slug`, `color`, `is_active`, `sort_order`) VALUES (?, ?, ?, 1, ?)");
        if (!$ins) {
            return ['ok' => false, 'message' => 'Database error while adding tag.'];
        }
        $ins->bind_param("sssi", $name, $slug, $color, $nextOrder);
        $ok = $ins->execute();
        $newId = $ins->insert_id;
        $ins->close();
        return $ok
            ? ['ok' => true, 'id' => (int)$newId, 'name' => $name, 'color' => $color, 'created' => true]
            : ['ok' => false, 'message' => 'Could not save event tag.'];
    }
}

if (!function_exists('blfDeleteEventTag')) {
    function blfDeleteEventTag($con, $tagId) {
        blfEnsureEventTagSchema($con);
        $tagId = (int)$tagId;
        if ($tagId <= 0) {
            return false;
        }
        $stmt = $con->prepare("DELETE FROM `event_tags` WHERE id = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $tagId);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('blfNormalizeAttendStatus')) {
    function blfNormalizeAttendStatus($rawStatus) {
        $st = strtolower(trim((string)$rawStatus));
        if (strpos($st, 'no-show') !== false || strpos($st, 'no show') !== false || strpos($st, 'no_show') !== false) {
            return 'no_show';
        }
        if (strpos($st, 'excused') !== false || strpos($st, 'medical') !== false) {
            return 'excused';
        }
        if (strpos($st, 'substitute') !== false) {
            return 'substitute';
        }
        if (strpos($st, 'present') !== false || strpos($st, 'attended') !== false) {
            return 'present';
        }
        if (strpos($st, 'absent') !== false) {
            return 'absent';
        }
        return 'pending';
    }
}

if (!function_exists('blfCountEventAttendance')) {
    function blfCountEventAttendance($items) {
        $present = 0;
        $substitute = 0;
        $absent = 0;
        $excused = 0;
        $noShow = 0;
        $pending = 0;
        foreach ($items as $item) {
            $norm = blfNormalizeAttendStatus($item['attend_status'] ?? '');
            if ($norm === 'present') {
                $present++;
            } elseif ($norm === 'substitute') {
                $substitute++;
            } elseif ($norm === 'no_show') {
                $noShow++;
            } elseif ($norm === 'excused') {
                $excused++;
            } elseif ($norm === 'absent') {
                $absent++;
            } else {
                $pending++;
            }
        }
        $total = count($items);
        $attended = $present + $substitute; // Substitute counts as Present
        $pct = $total > 0 ? round(($attended / $total) * 100, 1) : 0.0;
        return [
            'total'              => $total,
            'present'            => $present,
            'substitute'         => $substitute,
            'attended'           => $attended,
            'absent'             => $absent,
            'excused'            => $excused,
            'no_show'            => $noShow,
            'pending'            => $pending,
            'attendance_percent' => $pct,
        ];
    }
}

if (!function_exists('blfFetchEventAttendanceMap')) {
    /**
     * Loads attendance status & remark per user_id for a given event row.
     * Matches notification.event_id first, then falls back to title match for legacy events.
     */
    function blfFetchEventAttendanceMap($con, $eventRow, $uids = []) {
        blfEnsureEventTagSchema($con);
        $eventId = (int)($eventRow['sno'] ?? 0);
        $eventName = trim((string)($eventRow['name'] ?? ''));
        $attMap = [];

        if (empty($uids) || ($eventId <= 0 && $eventName === '')) {
            return $attMap;
        }

        $uidsClean = array_values(array_unique(array_filter(array_map('intval', $uids))));
        if (empty($uidsClean)) {
            return $attMap;
        }
        $uidsStr = implode(',', $uidsClean);

        // 1) Exact match by notification.event_id
        if ($eventId > 0) {
            $res = $con->query("SELECT user_id, attend_status, attend_remark, actual_status, actual_updated_at FROM `notification` WHERE user_id IN ($uidsStr) AND event_id = $eventId ORDER BY sno DESC");
            if ($res) {
                while ($n = $res->fetch_assoc()) {
                    $uid = (int)$n['user_id'];
                    if (!isset($attMap[$uid])) {
                        $punch = !empty($n['attend_status']) ? trim($n['attend_status']) : 'Pending';
                        $actual = !empty($n['actual_status']) ? trim($n['actual_status']) : 'Pending';
                        $attMap[$uid] = [
                            'punch_status'      => $punch,
                            'actual_status'     => $actual,
                            'actual_updated_at' => $n['actual_updated_at'] ?? '',
                            'status'            => ($actual !== 'Pending') ? $actual : $punch,
                            'remark'            => !empty($n['attend_remark']) ? trim($n['attend_remark']) : '',
                        ];
                    }
                }
            }
        }

        // 2) Fallback for legacy notifications created before event_id existed
        if ($eventName !== '') {
            $nEsc = mysqli_real_escape_string($con, $eventName);
            $resLegacy = $con->query("SELECT user_id, attend_status, attend_remark, actual_status, actual_updated_at FROM `notification` WHERE user_id IN ($uidsStr) AND (event_id IS NULL OR event_id = 0) AND LOWER(notification_title) = LOWER('$nEsc') ORDER BY sno DESC");
            if ($resLegacy) {
                while ($n = $resLegacy->fetch_assoc()) {
                    $uid = (int)$n['user_id'];
                    if (!isset($attMap[$uid])) {
                        $punch = !empty($n['attend_status']) ? trim($n['attend_status']) : 'Pending';
                        $actual = !empty($n['actual_status']) ? trim($n['actual_status']) : 'Pending';
                        $attMap[$uid] = [
                            'punch_status'      => $punch,
                            'actual_status'     => $actual,
                            'actual_updated_at' => $n['actual_updated_at'] ?? '',
                            'status'            => ($actual !== 'Pending') ? $actual : $punch,
                            'remark'            => !empty($n['attend_remark']) ? trim($n['attend_remark']) : '',
                        ];
                    }
                }
            }
        }

        return $attMap;
    }
}

if (!function_exists('blfFetchUserViolationCounts')) {
    /**
     * Batch-loads total No-Show strike counts per user_id from attendance_violations.
     */
    function blfFetchUserViolationCounts($con, $userIds = []) {
        blfEnsureEventTagSchema($con);
        $map = [];
        if (!$con) {
            return $map;
        }
        $sql = "SELECT user_id, COUNT(*) AS cnt FROM `attendance_violations`";
        if (!empty($userIds)) {
            $clean = array_values(array_unique(array_filter(array_map('intval', $userIds))));
            if (empty($clean)) {
                return $map;
            }
            $sql .= " WHERE user_id IN (" . implode(',', $clean) . ")";
        }
        $sql .= " GROUP BY user_id";
        $res = @$con->query($sql);
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $map[(int)$r['user_id']] = (int)$r['cnt'];
            }
            $res->free();
        }
        return $map;
    }
}

if (!function_exists('blfGetConsecutiveMonthlyViolation')) {
    /**
     * Checks the member's immediately preceding Monthly Meeting actual_status.
     * If the previous Monthly Meeting had the exact same violation ($targetStatus), returns 2 (2 in a row -> Block).
     * Otherwise (attended, substitute, excused absent, or no prior meeting), returns 1 (1st Warning).
     */
    function blfGetConsecutiveMonthlyViolation($con, $userId, $currentEventId, $targetStatus) {
        $userId = (int)$userId;
        $currentEventId = (int)$currentEventId;
        if ($userId <= 0 || $currentEventId <= 0 || !$con) {
            return 1;
        }

        $sql = "SELECT sno, user_id FROM `admin_event_create`
                WHERE sno < ?
                  AND COALESCE(NULLIF(TRIM(event_tag), ''), 'Monthly Meeting') = 'Monthly Meeting'
                ORDER BY sno DESC";
        $stmt = $con->prepare($sql);
        if (!$stmt) {
            return 1;
        }
        $stmt->bind_param("i", $currentEventId);
        $stmt->execute();
        $res = $stmt->get_result();

        $prevEventId = 0;
        while ($ev = $res->fetch_assoc()) {
            $rawIds = trim((string)($ev['user_id'] ?? ''));
            if ($rawIds === '') {
                continue;
            }
            if (strtolower($rawIds) === 'all' || $rawIds === '0') {
                $prevEventId = (int)$ev['sno'];
                break;
            }
            $assigned = array_filter(array_map('intval', explode(',', $rawIds)));
            if (in_array($userId, $assigned, true)) {
                $prevEventId = (int)$ev['sno'];
                break;
            }
        }
        $stmt->close();

        if ($prevEventId <= 0) {
            return 1;
        }

        $nStmt = $con->prepare("SELECT actual_status FROM `notification` WHERE user_id = ? AND event_id = ? ORDER BY sno DESC LIMIT 1");
        if (!$nStmt) {
            return 1;
        }
        $nStmt->bind_param("ii", $userId, $prevEventId);
        $nStmt->execute();
        $nRow = $nStmt->get_result()->fetch_assoc();
        $nStmt->close();

        $prevActual = strtolower(trim((string)($nRow['actual_status'] ?? '')));
        return in_array($prevActual, ['no-show', 'uninformed absent'], true) ? 2 : 1;
    }
}

if (!function_exists('blfSendMonthlyNoShowEmail')) {
    /**
     * Sends Strike 1 (Warning) or Strike 2 (Account Blocked) email from official@blf.co.in
     * for either Condition 1 (no_show) or Condition 2 (uninformed_absent).
     */
    function blfSendMonthlyNoShowEmail($con, $userId, $eventRow, $strikeNumber, $actionTaken, $remark = '', &$errorOut = '', $violationType = 'no_show') {
        $errorOut = '';
        $userId = (int)$userId;
        if ($userId <= 0 || !$con) {
            $errorOut = 'Invalid user or DB connection.';
            return false;
        }

        $mailerPath = __DIR__ . '/api/mailer.php';
        if (!function_exists('sendBlfMail') && file_exists($mailerPath)) {
            require_once $mailerPath;
        }
        if (!function_exists('sendBlfMail')) {
            $errorOut = 'api/mailer.php not loaded.';
            return false;
        }

        if (function_exists('getBlfMailChannelConfig')) {
            $cfg = getBlfMailChannelConfig('official');
            if (empty($cfg['smtp_pass'])) {
                $errorOut = 'SMTP_PASS_OFFICIAL is missing in config.php or .env.';
                return false;
            }
        }

        $uStmt = $con->prepare("SELECT name, email FROM `user` WHERE sno = ? LIMIT 1");
        if (!$uStmt) {
            $errorOut = 'User lookup failed.';
            return false;
        }
        $uStmt->bind_param("i", $userId);
        $uStmt->execute();
        $uRow = $uStmt->get_result()->fetch_assoc();
        $uStmt->close();

        $userEmail = trim((string)($uRow['email'] ?? ''));
        if ($userEmail === '' || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
            $errorOut = 'Member has no valid registered email address.';
            return false;
        }
        $userName = trim((string)($uRow['name'] ?? ''));
        if ($userName === '') {
            $userName = 'Member';
        }

        $eventName = trim((string)($eventRow['name'] ?? 'Monthly Meeting'));
        $eventDate = trim((string)($eventRow['start_date_time'] ?? ($eventRow['date'] ?? '')));
        $eventLoc = trim((string)($eventRow['location'] ?? ''));
        $esc = function ($v) {
            return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        };

        $isUninformed = ($violationType === 'uninformed_absent');
        $issueText = $isUninformed
            ? 'Did not attend the mandatory Monthly Meeting (marked Absent without a valid reason, or did not mark attendance).'
            : 'Marked Present in the app, but did not attend the meeting (no substitute or prior informed absence).';

        if ($actionTaken === 'blocked') {
            $subject = $isUninformed
                ? "BLF Account Blocked: 2 Consecutive Uninformed Monthly Meeting Absences"
                : "BLF Account Blocked: 2 Consecutive Monthly Meeting No-Show Violations";
            $html = "<p style='font-size:15px; color:#0f172a; margin:0 0 12px;'>Dear <strong>" . $esc($userName) . "</strong>,</p>";
            $html .= "<p style='font-size:14px; color:#991b1b; line-height:1.6; margin:0 0 14px;'>";
            $html .= "Your <strong>BLF App account has been blocked immediately</strong> due to <strong>2 consecutive Monthly Meeting violations in a row</strong>.";
            $html .= "</p>";
            $html .= "<div style='padding:12px 14px; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; margin-bottom:14px; font-size:14px; color:#0f172a;'>";
            $html .= "<div><strong>Meeting:</strong> " . $esc($eventName) . "</div>";
            if ($eventDate !== '') $html .= "<div><strong>Date:</strong> " . $esc($eventDate) . "</div>";
            if ($eventLoc !== '') $html .= "<div><strong>Location:</strong> " . $esc($eventLoc) . "</div>";
            $html .= "<div><strong>Reason:</strong> " . $esc($issueText) . "</div>";
            if (trim((string)$remark) !== '') $html .= "<div><strong>Admin Note:</strong> " . nl2br($esc($remark)) . "</div>";
            $html .= "</div>";
            $html .= "<p style='font-size:13px; color:#334155; margin:0;'>Please contact the BLF Admin team to review your membership status.</p>";
        } else {
            $subject = $isUninformed
                ? "Attendance Warning: Please Attend Mandatory BLF Monthly Meetings"
                : "Attendance Warning: Missed Monthly Meeting After Marking Present";
            $html = "<p style='font-size:15px; color:#0f172a; margin:0 0 12px;'>Dear <strong>" . $esc($userName) . "</strong>,</p>";
            $html .= "<p style='font-size:14px; color:#334155; line-height:1.6; margin:0 0 14px;'>";
            $html .= "This is an official <strong>First Warning</strong> regarding your Monthly Meeting attendance.";
            $html .= "</p>";
            $html .= "<div style='padding:12px 14px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; margin-bottom:14px; font-size:14px; color:#0f172a;'>";
            $html .= "<div><strong>Meeting:</strong> " . $esc($eventName) . "</div>";
            if ($eventDate !== '') $html .= "<div><strong>Date:</strong> " . $esc($eventDate) . "</div>";
            if ($eventLoc !== '') $html .= "<div><strong>Location:</strong> " . $esc($eventLoc) . "</div>";
            $html .= "<div><strong>Observation:</strong> " . $esc($issueText) . "</div>";
            if (trim((string)$remark) !== '') $html .= "<div><strong>Admin Note:</strong> " . nl2br($esc($remark)) . "</div>";
            $html .= "</div>";
            $html .= "<p style='font-size:13px; color:#991b1b; font-weight:600; margin:0;'>Please note: Monthly Meetings are mandatory (or you may send a substitute / inform Admin with a valid reason). If this happens 2 times in a row, your BLF App account will be blocked immediately.</p>";
        }

        $ok = (bool)@sendBlfMail($userEmail, $userName, $subject, $html, 'official');
        if (!$ok) {
            $errorOut = 'SMTP send failed for official@blf.co.in (check SMTP_PASS_OFFICIAL or Hostinger mailbox).';
        }
        return $ok;
    }
}

if (!function_exists('blfAdminUpdateMemberAttendance')) {
    /**
     * Allows Admin/Panel to update or confirm a member's attendance status directly from Roster modal.
     * Enforces the 2-strike Monthly Meeting No-Show policy via official@blf.co.in.
     */
    function blfAdminUpdateMemberAttendance($con, $eventId, $userId, $status, $remark = '') {
        blfEnsureEventTagSchema($con);
        $eventId = (int)$eventId;
        $userId = (int)$userId;
        if ($eventId <= 0 || $userId <= 0) {
            return ['ok' => false, 'message' => 'Invalid event or user ID.'];
        }

        $allowed = ['Attended', 'Substitute Attended', 'Medical Emergency', 'Excused Absent', 'Uninformed Absent', 'No-Show', 'Present', 'Substitute', 'Absent', 'Pending', ''];
        $cleanStatus = trim((string)$status);
        if (!in_array($cleanStatus, $allowed, true)) {
            return ['ok' => false, 'message' => 'Invalid attendance status.'];
        }
        $dbActualStatus = ($cleanStatus === 'Pending' || $cleanStatus === '') ? null : $cleanStatus;
        $cleanRemark = trim((string)$remark);

        $evRes = $con->prepare("SELECT sno, name, event_tag, location, start_date_time, date, about_event FROM `admin_event_create` WHERE sno = ? LIMIT 1");
        if (!$evRes) {
            return ['ok' => false, 'message' => 'Query error.'];
        }
        $evRes->bind_param("i", $eventId);
        $evRes->execute();
        $evRow = $evRes->get_result()->fetch_assoc();
        $evRes->close();
        if (!$evRow) {
            return ['ok' => false, 'message' => 'Event not found.'];
        }

        // Look up existing notification by event_id first, then fallback by title
        $nid = 0;
        $q1 = $con->prepare("SELECT sno FROM `notification` WHERE user_id = ? AND event_id = ? ORDER BY sno DESC LIMIT 1");
        if ($q1) {
            $q1->bind_param("ii", $userId, $eventId);
            $q1->execute();
            $r1 = $q1->get_result()->fetch_assoc();
            $q1->close();
            if ($r1) {
                $nid = (int)$r1['sno'];
            }
        }
        if ($nid === 0 && !empty($evRow['name'])) {
            $q2 = $con->prepare("SELECT sno FROM `notification` WHERE user_id = ? AND (event_id IS NULL OR event_id = 0) AND LOWER(notification_title) = LOWER(?) ORDER BY sno DESC LIMIT 1");
            if ($q2) {
                $q2->bind_param("is", $userId, $evRow['name']);
                $q2->execute();
                $r2 = $q2->get_result()->fetch_assoc();
                $q2->close();
                if ($r2) {
                    $nid = (int)$r2['sno'];
                }
            }
        }

        $ok = false;
        if ($nid > 0) {
            if ($dbActualStatus === null) {
                $up = $con->prepare("UPDATE `notification` SET event_id = ?, actual_status = NULL, actual_updated_at = NULL, attend_remark = ? WHERE sno = ?");
                if (!$up) {
                    return ['ok' => false, 'message' => 'Failed to update attendance.'];
                }
                $up->bind_param("isi", $eventId, $cleanRemark, $nid);
            } else {
                $up = $con->prepare("UPDATE `notification` SET event_id = ?, actual_status = ?, actual_updated_at = NOW(), attend_remark = ? WHERE sno = ?");
                if (!$up) {
                    return ['ok' => false, 'message' => 'Failed to update attendance.'];
                }
                $up->bind_param("issi", $eventId, $dbActualStatus, $cleanRemark, $nid);
            }
            $ok = $up->execute();
            $up->close();
        } else {
            $detail = 'Location - ' . ($evRow['location'] ?? '') . ' | Detail - ' . ($evRow['about_event'] ?? '');
            $pushDate = $evRow['start_date_time'] ?: date('Y-m-d');
            $nowStr = date('Y-m-d H:i:s');
            $emptyPunch = '';
            $actualVal = $dbActualStatus;
            $actualTime = $dbActualStatus !== null ? $nowStr : null;
            $ins = $con->prepare("INSERT INTO `notification` (`upload_by`, `user_id`, `event_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`, `attend_status`, `attend_remark`, `actual_status`, `actual_updated_at`) VALUES ('admin', ?, ?, 'once', ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$ins) {
                return ['ok' => false, 'message' => 'Failed to create attendance record.'];
            }
            $ins->bind_param("iissssssss", $userId, $eventId, $evRow['name'], $detail, $pushDate, $nowStr, $emptyPunch, $cleanRemark, $actualVal, $actualTime);
            $ok = $ins->execute();
            $ins->close();
        }

        $resp = [
            'ok'            => $ok,
            'actual_status' => $cleanStatus ?: 'Pending',
            'attend_status' => $cleanStatus ?: 'Pending',
            'attend_remark' => $cleanRemark,
        ];

        // 2-in-a-row Enforcement Policy for Monthly Meetings
        $isViolationStatus = in_array($cleanStatus, ['No-Show', 'Uninformed Absent'], true);
        if ($ok && $isViolationStatus) {
            $violationType = ($cleanStatus === 'Uninformed Absent') ? 'uninformed_absent' : 'no_show';
            $chkV = $con->prepare("SELECT id, violation_type, strike_number, action_taken FROM `attendance_violations` WHERE event_id = ? AND user_id = ? LIMIT 1");
            $already = null;
            if ($chkV) {
                $chkV->bind_param("ii", $eventId, $userId);
                $chkV->execute();
                $already = $chkV->get_result()->fetch_assoc();
                $chkV->close();
            }

            if ($already && ($already['violation_type'] ?? '') === $violationType) {
                $resp['already_recorded'] = true;
                $resp['violation_type'] = $violationType;
                $resp['strike_number'] = (int)$already['strike_number'];
                $resp['action_taken'] = $already['action_taken'];
            } else {
                // If Admin switched between No-Show and Uninformed Absent on the same event, replace the row
                if ($already) {
                    $delOld = $con->prepare("DELETE FROM `attendance_violations` WHERE id = ?");
                    if ($delOld) {
                        $oldId = (int)$already['id'];
                        $delOld->bind_param("i", $oldId);
                        $delOld->execute();
                        $delOld->close();
                    }
                }

                $strikeNumber = blfGetConsecutiveMonthlyViolation($con, $userId, $eventId, $cleanStatus);
                $actionTaken = ($strikeNumber >= 2) ? 'blocked' : 'warning';

                if ($actionTaken === 'blocked') {
                    $blk = $con->prepare("UPDATE `user` SET `status` = 0, `api_token` = '', `grace_until` = NULL WHERE `sno` = ?");
                    if ($blk) {
                        $blk->bind_param("i", $userId);
                        $blk->execute();
                        $blk->close();
                    }
                }

                $mailErr = '';
                $mailSent = blfSendMonthlyNoShowEmail($con, $userId, $evRow, $strikeNumber, $actionTaken, $cleanRemark, $mailErr, $violationType) ? 1 : 0;
                $evName = (string)($evRow['name'] ?? '');
                $evDate = (string)($evRow['start_date_time'] ?: ($evRow['date'] ?? ''));

                $insV = $con->prepare("INSERT INTO `attendance_violations` (`event_id`, `user_id`, `violation_type`, `event_name`, `event_date`, `strike_number`, `action_taken`, `remark`, `mail_sent`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if ($insV) {
                    $insV->bind_param("iisssissi", $eventId, $userId, $violationType, $evName, $evDate, $strikeNumber, $actionTaken, $cleanRemark, $mailSent);
                    $insV->execute();
                    $insV->close();
                }

                $resp['violation_type'] = $violationType;
                $resp['strike_number'] = $strikeNumber;
                $resp['action_taken'] = $actionTaken;
                $resp['mail_sent'] = (bool)$mailSent;
                if (!$mailSent && $mailErr !== '') {
                    $resp['mail_error'] = $mailErr;
                }
            }
        } elseif ($ok && !$isViolationStatus) {
            // If Admin corrected status to Attended / Substitute / Excused Absent / Pending, remove any violation for this event
            $delV = $con->prepare("DELETE FROM `attendance_violations` WHERE event_id = ? AND user_id = ?");
            if ($delV) {
                $delV->bind_param("ii", $eventId, $userId);
                $delV->execute();
                $delV->close();
            }
        }

        return $resp;
    }
}

if (!function_exists('blfAdminBulkMarkPendingUninformed')) {
    /**
     * Marks all members with Pending Verification (and who did not punch Present/Substitute/Absent with reason)
     * as Uninformed Absent and runs the 2-in-a-row enforcement for each.
     */
    function blfAdminBulkMarkPendingUninformed($con, $eventId) {
        blfEnsureEventTagSchema($con);
        $eventId = (int)$eventId;
        if ($eventId <= 0 || !$con) {
            return ['ok' => false, 'message' => 'Invalid event ID.'];
        }
        $evStmt = $con->prepare("SELECT sno, user_id FROM `admin_event_create` WHERE sno = ? LIMIT 1");
        if (!$evStmt) {
            return ['ok' => false, 'message' => 'Event lookup failed.'];
        }
        $evStmt->bind_param("i", $eventId);
        $evStmt->execute();
        $evRow = $evStmt->get_result()->fetch_assoc();
        $evStmt->close();
        if (!$evRow) {
            return ['ok' => false, 'message' => 'Event not found.'];
        }

        $rawIds = trim((string)($evRow['user_id'] ?? ''));
        if ($rawIds === '') {
            $uids = [];
        } elseif (strtolower($rawIds) === 'all' || $rawIds === '0') {
            $uids = [];
            $uRes = $con->query("SELECT sno FROM `user` WHERE status = 1");
            if ($uRes) {
                while ($u = $uRes->fetch_assoc()) $uids[] = (int)$u['sno'];
                $uRes->free();
            }
        } else {
            $uids = array_values(array_unique(array_filter(array_map('intval', explode(',', $rawIds)))));
        }

        $attMap = blfFetchEventAttendanceMap($con, $evRow, $uids);
        $updated = 0;
        $warnings = 0;
        $blocked = 0;

        foreach ($uids as $uid) {
            $info = $attMap[$uid] ?? ['punch_status' => 'Pending', 'actual_status' => 'Pending', 'remark' => ''];
            $act = trim((string)($info['actual_status'] ?? 'Pending'));
            $punch = strtolower(trim((string)($info['punch_status'] ?? 'Pending')));
            // Only process members who have not been verified yet AND did not punch Present/Substitute/Medical/Excused
            if (($act === '' || strcasecmp($act, 'Pending') === 0)
                && strpos($punch, 'present') === false
                && strpos($punch, 'substitute') === false
                && strpos($punch, 'medical') === false
                && strpos($punch, 'excused') === false
            ) {
                $r = blfAdminUpdateMemberAttendance($con, $eventId, $uid, 'Uninformed Absent', $info['remark'] ?? '');
                if (!empty($r['ok'])) {
                    $updated++;
                    if (($r['action_taken'] ?? '') === 'blocked') $blocked++;
                    elseif (($r['action_taken'] ?? '') === 'warning') $warnings++;
                }
            }
        }

        return ['ok' => true, 'updated_count' => $updated, 'warnings_sent' => $warnings, 'accounts_blocked' => $blocked];
    }
}

if (!function_exists('blfAdminBulkVerifyPresent')) {
    /**
     * Marks all members who punched Present for an event (and not yet verified) as Attended.
     */
    function blfAdminBulkVerifyPresent($con, $eventId) {
        blfEnsureEventTagSchema($con);
        $eventId = (int)$eventId;
        if ($eventId <= 0 || !$con) {
            return ['ok' => false, 'message' => 'Invalid event ID.'];
        }
        $stmt = $con->prepare(
            "UPDATE `notification`
             SET actual_status = 'Attended', actual_updated_at = NOW()
             WHERE event_id = ?
               AND LOWER(COALESCE(attend_status, '')) LIKE '%present%'
               AND COALESCE(NULLIF(TRIM(actual_status), ''), '') = ''"
        );
        if (!$stmt) {
            return ['ok' => false, 'message' => 'Failed to bulk verify.'];
        }
        $stmt->bind_param("i", $eventId);
        $ok = $stmt->execute();
        $affected = (int)$stmt->affected_rows;
        $stmt->close();
        return ['ok' => $ok, 'updated_count' => $affected];
    }
}

if (!function_exists('blfGetMemberEventTracking')) {
    /**
     * Returns tag-wise event participation stats + full event list (past & upcoming) for a member.
     * Substitute counts as Present in 'attended' and 'attendance_percent'.
     */
    function blfGetMemberEventTracking($con, $userId, $filters = []) {
        blfEnsureEventTagSchema($con);
        $userId = (int)$userId;
        $filterTag = trim((string)($filters['event_tag'] ?? ''));
        $fromDate = trim((string)($filters['from_date'] ?? ''));
        $toDate = trim((string)($filters['to_date'] ?? ''));
        $todayStr = date('Y-m-d');

        $colorMap = blfGetEventTagColorMap($con);
        $allTags = blfGetEventTags($con, true);

        // Fetch notifications for this member to resolve attendance status/remarks
        $notifByEventId = [];
        $notifLegacyByTitle = [];
        $nStmt = $con->prepare("SELECT sno, event_id, notification_title, notification_push_date, date, attend_status, attend_remark, actual_status FROM `notification` WHERE user_id = ? AND upload_by IN ('admin', 'system') ORDER BY sno DESC");
        if ($nStmt) {
            $nStmt->bind_param("i", $userId);
            $nStmt->execute();
            $nRes = $nStmt->get_result();
            while ($n = $nRes->fetch_assoc()) {
                $eid = (int)($n['event_id'] ?? 0);
                if ($eid > 0 && !isset($notifByEventId[$eid])) {
                    $notifByEventId[$eid] = $n;
                }
                $tKey = strtolower(trim((string)($n['notification_title'] ?? '')));
                if ($tKey !== '' && !isset($notifLegacyByTitle[$tKey])) {
                    $notifLegacyByTitle[$tKey] = $n;
                }
            }
            $nStmt->close();
        }

        // Fetch all events where member is assigned (or 'all')
        $evRes = $con->query("SELECT sno, user_id, name, event_tag, location, start_date_time, end_date_time, about_event, date FROM `admin_event_create` ORDER BY start_date_time DESC, sno DESC");
        $events = [];
        $byTag = [];

        // Initialize summary buckets for active tags so App/Admin can show 0 counts too when unfiltered
        if ($filterTag === '') {
            foreach ($allTags as $tRow) {
                $tName = $tRow['name'];
                $byTag[$tName] = [
                    'tag'                => $tName,
                    'color'              => $tRow['color'] ?: '#0B4F37',
                    'total_events'       => 0,
                    'present'            => 0,
                    'substitute'         => 0,
                    'attended'           => 0,
                    'absent'             => 0,
                    'excused'            => 0,
                    'no_show'            => 0,
                    'pending'            => 0,
                    'attendance_percent' => 0.0,
                ];
            }
        }

        if ($evRes) {
            while ($ae = $evRes->fetch_assoc()) {
                $rawIds = trim((string)($ae['user_id'] ?? ''));
                if ($rawIds === '') {
                    continue;
                }
                if (strtolower($rawIds) !== 'all' && $rawIds !== '0') {
                    $assigned = array_filter(array_map('intval', explode(',', $rawIds)));
                    if (!in_array($userId, $assigned, true)) {
                        continue;
                    }
                }

                $evTag = trim((string)($ae['event_tag'] ?? ''));
                if ($evTag === '') {
                    $evTag = 'Monthly Meeting';
                }
                if ($filterTag !== '' && strcasecmp($evTag, $filterTag) !== 0) {
                    continue;
                }

                $rawEventDate = (string)($ae['start_date_time'] ?: $ae['end_date_time'] ?: $ae['date'] ?: '');
                $cleanDate = '';
                if ($rawEventDate !== '' && strtotime($rawEventDate) !== false) {
                    $cleanDate = date('Y-m-d', strtotime($rawEventDate));
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', $rawEventDate, $dm)) {
                    $cleanDate = $dm[0];
                }

                if ($fromDate !== '' && $cleanDate !== '' && $cleanDate < $fromDate) {
                    continue;
                }
                if ($toDate !== '' && $cleanDate !== '' && $cleanDate > $toDate) {
                    continue;
                }

                $eventSno = (int)$ae['sno'];
                $titleLower = strtolower(trim((string)($ae['name'] ?? '')));
                $matchedNotif = $notifByEventId[$eventSno] ?? ($notifLegacyByTitle[$titleLower] ?? null);

                $punchStatus = $matchedNotif ? trim((string)($matchedNotif['attend_status'] ?? '')) : '';
                $actualStatus = $matchedNotif ? trim((string)($matchedNotif['actual_status'] ?? '')) : '';
                $rawStatus = ($actualStatus !== '') ? $actualStatus : $punchStatus;
                $normStatus = blfNormalizeAttendStatus($rawStatus);
                $displayStatus = ($rawStatus !== '') ? $rawStatus : 'Pending';
                $countedAsPresent = ($normStatus === 'present' || $normStatus === 'substitute');
                $tagColor = $colorMap[strtolower($evTag)] ?? '#0B4F37';

                if (!isset($byTag[$evTag])) {
                    $byTag[$evTag] = [
                        'tag'                => $evTag,
                        'color'              => $tagColor,
                        'total_events'       => 0,
                        'present'            => 0,
                        'substitute'         => 0,
                        'attended'           => 0,
                        'absent'             => 0,
                        'excused'            => 0,
                        'no_show'            => 0,
                        'pending'            => 0,
                        'attendance_percent' => 0.0,
                    ];
                }

                $byTag[$evTag]['total_events']++;
                $byTag[$evTag][$normStatus]++;
                if ($countedAsPresent) {
                    $byTag[$evTag]['attended']++;
                }

                $events[] = [
                    'event_id'           => $eventSno,
                    'notification_id'    => $matchedNotif ? (int)$matchedNotif['sno'] : 0,
                    'name'               => $ae['name'] ?? '',
                    'event_tag'          => $evTag,
                    'tag_color'          => $tagColor,
                    'location'           => $ae['location'] ?? '',
                    'event_date'         => $cleanDate !== '' ? $cleanDate : $rawEventDate,
                    'about_event'        => $ae['about_event'] ?? '',
                    'attend_status'      => $displayStatus,
                    'normalized_status'  => $normStatus,
                    'counted_as_present' => $countedAsPresent,
                    'attend_remark'      => $matchedNotif ? trim((string)($matchedNotif['attend_remark'] ?? '')) : '',
                    'is_upcoming'        => ($cleanDate !== '' && $cleanDate >= $todayStr),
                ];
            }
        }

        $overall = [
            'total_events'       => 0,
            'present'            => 0,
            'substitute'         => 0,
            'attended'           => 0,
            'absent'             => 0,
            'excused'            => 0,
            'no_show'            => 0,
            'pending'            => 0,
            'attendance_percent' => 0.0,
        ];

        foreach ($byTag as &$bucket) {
            $bucket['attendance_percent'] = $bucket['total_events'] > 0
                ? round(($bucket['attended'] / $bucket['total_events']) * 100, 1)
                : 0.0;
            $overall['total_events'] += $bucket['total_events'];
            $overall['present'] += $bucket['present'];
            $overall['substitute'] += $bucket['substitute'];
            $overall['attended'] += $bucket['attended'];
            $overall['absent'] += $bucket['absent'];
            $overall['excused'] += $bucket['excused'];
            $overall['no_show'] += $bucket['no_show'];
            $overall['pending'] += $bucket['pending'];
        }
        unset($bucket);

        $overall['attendance_percent'] = $overall['total_events'] > 0
            ? round(($overall['attended'] / $overall['total_events']) * 100, 1)
            : 0.0;

        return [
            'overall' => $overall,
            'by_tag'  => array_values($byTag),
            'events'  => $events,
        ];
    }
}

if (!function_exists('blfRenderMemberEventTrackingCard')) {
    /**
     * Renders the Admin Member Event & Meeting Participation Summary Card cleanly in user_detail.php.
     */
    function blfRenderMemberEventTrackingCard($con, $userId, $fromDate = '', $toDate = '') {
        $tracking = blfGetMemberEventTracking($con, (int)$userId, [
            'from_date' => $fromDate,
            'to_date'   => $toDate,
        ]);
        $overall = $tracking['overall'];
        $byTag = $tracking['by_tag'];
        $events = $tracking['events'];
        ?>
        <div class="detail-card mb-4" style="border-left: 4px solid #0369a1 !important;">
            <div class="detail-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-18 text-primary"><i class="ri-calendar-check-line"></i></span>
                    <h4 class="detail-card-title mb-0">Admin Events &amp; Meeting Participation</h4>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-11">
                        Attended (Present + Substitute): <?php echo (int)$overall['attended']; ?> / <?php echo (int)$overall['total_events']; ?> (<?php echo $overall['attendance_percent']; ?>%)
                    </span>
                    <span class="badge bg-white text-dark border px-2 py-1 fs-11">Present: <?php echo (int)$overall['present']; ?></span>
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 fs-11">Substitute: <?php echo (int)$overall['substitute']; ?></span>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 fs-11">Absent: <?php echo (int)$overall['absent']; ?></span>
                    <?php if (!empty($overall['excused'])): ?>
                        <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1 fs-11">Medical / Excused: <?php echo (int)$overall['excused']; ?></span>
                    <?php endif; ?>
                    <?php if (!empty($overall['no_show'])): ?>
                        <span class="badge bg-dark text-white px-2 py-1 fs-11">No-Show: <?php echo (int)$overall['no_show']; ?></span>
                    <?php endif; ?>
                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 fs-11">Pending: <?php echo (int)$overall['pending']; ?></span>
                </div>
            </div>
            <div class="p-3">
                <div class="row g-2 mb-3">
                    <?php foreach ($byTag as $tagStat): ?>
                        <div class="col-md-4 col-sm-6">
                            <div class="p-2 px-3 bg-light rounded border h-100">
                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <span class="badge text-white fs-11" style="background-color: <?php echo htmlspecialchars($tagStat['color']); ?>;">
                                        <?php echo htmlspecialchars($tagStat['tag']); ?>
                                    </span>
                                    <span class="fw-bold text-dark fs-12"><?php echo (int)$tagStat['attended']; ?> / <?php echo (int)$tagStat['total_events']; ?> (<?php echo $tagStat['attendance_percent']; ?>%)</span>
                                </div>
                                <div class="text-muted fs-11">
                                    P: <strong><?php echo (int)$tagStat['present']; ?></strong> &bull;
                                    Sub: <strong><?php echo (int)$tagStat['substitute']; ?></strong> &bull;
                                    A: <strong><?php echo (int)$tagStat['absent']; ?></strong> &bull;
                                    Pend: <strong><?php echo (int)$tagStat['pending']; ?></strong>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (!empty($events)): ?>
                    <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                        <table class="blf-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Tag</th>
                                    <th>Event Title</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                    <th>Remark</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $ev):
                                    $ns = $ev['normalized_status'];
                                    $stClass = 'bg-secondary-subtle text-secondary';
                                    if ($ns === 'present') $stClass = 'bg-success-subtle text-success';
                                    elseif ($ns === 'substitute') $stClass = 'bg-warning-subtle text-warning';
                                    elseif ($ns === 'excused') $stClass = 'bg-info-subtle text-info';
                                    elseif ($ns === 'no_show') $stClass = 'bg-dark text-white';
                                    elseif ($ns === 'absent') $stClass = 'bg-danger-subtle text-danger';
                                ?>
                                    <tr>
                                        <td class="text-nowrap fs-12"><?php echo htmlspecialchars($ev['event_date'] ?: '-'); ?></td>
                                        <td><span class="badge text-white fs-10" style="background-color: <?php echo htmlspecialchars($ev['tag_color']); ?>;"><?php echo htmlspecialchars($ev['event_tag']); ?></span></td>
                                        <td class="fw-semibold fs-12"><?php echo htmlspecialchars($ev['name']); ?></td>
                                        <td class="fs-12 text-muted"><?php echo htmlspecialchars($ev['location'] ?: '-'); ?></td>
                                        <td>
                                            <span class="badge <?php echo $stClass; ?> fs-11"><?php echo htmlspecialchars($ev['attend_status']); ?></span>
                                            <?php if ($ns === 'substitute'): ?>
                                                <span class="text-success fs-10 ms-1" title="Counted as Present in Attendance">(Counted Present)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fs-11 text-muted"><?php echo htmlspecialchars($ev['attend_remark'] ?: '—'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-3 fs-12">No admin events assigned to this member in the selected period.</div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
