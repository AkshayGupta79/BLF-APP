<?php
/**
 * Shared Support Enquiries & Punch Modification Helper for BLF AdminPanel, OtherPanel & API.
 * Auto-migrates `support` metadata columns, links slip modification requests to punch rows,
 * renders Manage Support Enquiries with inline slip editing, and auto-resolves linked requests.
 */

if (!function_exists('blfSupportAllowedPunchTables')) {
    /**
     * Metadata for punch tables eligible for member modification requests.
     */
    function blfSupportAllowedPunchTables() {
        return [
            'thankyou_given' => [
                'label' => 'BAC (Thank You)',
                'short' => 'BAC',
                'badge_style' => 'background-color:#dcfce7; color:#166534; border:1px solid #bbf7d0;',
            ],
            'referral' => [
                'label' => 'Referral',
                'short' => 'Referral',
                'badge_style' => 'background-color:#dbeafe; color:#1e40af; border:1px solid #bfdbfe;',
            ],
            'feedback_testimonial' => [
                'label' => 'Product Appreciation',
                'short' => 'Appreciation',
                'badge_style' => 'background-color:#ede9fe; color:#5b21b6; border:1px solid #ddd6fe;',
            ],
            'meeting_one_to_one' => [
                'label' => '1-to-1 Meeting (P2P)',
                'short' => 'P2P Meeting',
                'badge_style' => 'background-color:#fef3c7; color:#92400e; border:1px solid #fde68a;',
            ],
        ];
    }
}

if (!function_exists('blfEnsureSupportSchema')) {
    /**
     * Ensures `support` table contains structured punch-link & resolution columns.
     * Safe and backward-compatible with older app builds.
     */
    function blfEnsureSupportSchema($con) {
        static $checked = false;
        if ($checked || !$con) {
            return;
        }
        $checked = true;

        $existing = [];
        $res = @$con->query("SHOW COLUMNS FROM `support`");
        if (!$res) {
            return;
        }
        while ($row = $res->fetch_assoc()) {
            $existing[strtolower($row['Field'])] = true;
        }
        $res->free();

        $migrations = [
            'punch_table'   => "ALTER TABLE `support` ADD COLUMN `punch_table` VARCHAR(60) NULL DEFAULT NULL AFTER `message`",
            'punch_id'      => "ALTER TABLE `support` ADD COLUMN `punch_id` INT(11) NULL DEFAULT NULL AFTER `punch_table`",
            'punch_field'   => "ALTER TABLE `support` ADD COLUMN `punch_field` VARCHAR(255) NULL DEFAULT NULL AFTER `punch_id`",
            'punch_summary' => "ALTER TABLE `support` ADD COLUMN `punch_summary` VARCHAR(255) NULL DEFAULT NULL AFTER `punch_field`",
            'status'        => "ALTER TABLE `support` ADD COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'Open' AFTER `punch_summary`",
            'admin_note'    => "ALTER TABLE `support` ADD COLUMN `admin_note` TEXT NULL DEFAULT NULL AFTER `status`",
            'resolved_at'   => "ALTER TABLE `support` ADD COLUMN `resolved_at` DATETIME NULL DEFAULT NULL AFTER `admin_note`",
        ];

        foreach ($migrations as $col => $sql) {
            if (!isset($existing[$col])) {
                @$con->query($sql);
            }
        }
    }
}

if (!function_exists('blfGetTableColumns')) {
    /**
     * Returns a map of lowercase column name => exact column name for a whitelisted table.
     */
    function blfGetTableColumns($con, $table) {
        $cols = [];
        $res = @$con->query("SHOW COLUMNS FROM `$table`");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $cols[strtolower($r['Field'])] = $r['Field'];
            }
            $res->free();
        }
        return $cols;
    }
}

if (!function_exists('blfPrepareSupportInsertData')) {
    /**
     * Normalizes & filters an API `insert` payload for `support`.
     */
    function blfPrepareSupportInsertData($con, $data, $isAdmin = false) {
        blfEnsureSupportSchema($con);
        if (!is_array($data)) {
            return [];
        }

        $allowedPunch = blfSupportAllowedPunchTables();

        if (isset($data['punch_table'])) {
            $pt = trim((string)$data['punch_table']);
            if (!isset($allowedPunch[$pt])) {
                unset($data['punch_table']);
            } else {
                $data['punch_table'] = $pt;
            }
        }

        if (isset($data['punch_id'])) {
            $pid = (int)$data['punch_id'];
            if ($pid <= 0) {
                unset($data['punch_id']);
            } else {
                $data['punch_id'] = (string)$pid;
            }
        }

        foreach (['punch_field', 'punch_summary'] as $txtKey) {
            if (isset($data[$txtKey])) {
                $val = trim((string)$data[$txtKey]);
                if ($val === '') {
                    unset($data[$txtKey]);
                } else {
                    $data[$txtKey] = function_exists('mb_substr') ? mb_substr($val, 0, 250) : substr($val, 0, 250);
                }
            }
        }

        if (!$isAdmin) {
            $data['status'] = 'Open';
            unset($data['admin_note'], $data['resolved_at']);
        } elseif (empty($data['status'])) {
            $data['status'] = 'Open';
        }

        $validCols = blfGetTableColumns($con, 'support');
        if (empty($validCols)) {
            return $data;
        }

        $filtered = [];
        foreach ($data as $k => $v) {
            $lk = strtolower(trim((string)$k, " `"));
            if (isset($validCols[$lk]) && $lk !== 'sno') {
                $filtered[$validCols[$lk]] = $v;
            }
        }
        return $filtered;
    }
}

if (!function_exists('blfSupportCsrfToken')) {
    function blfSupportCsrfToken() {
        if (function_exists('blfGetCsrfToken')) {
            return blfGetCsrfToken();
        }
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (empty($_SESSION['blf_support_csrf'])) {
            $_SESSION['blf_support_csrf'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['blf_support_csrf'];
    }
}

if (!function_exists('blfSupportVerifyCsrf')) {
    function blfSupportVerifyCsrf($token) {
        $token = (string)$token;
        if (function_exists('blfVerifyCsrfToken')) {
            return blfVerifyCsrfToken($token);
        }
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        return !empty($_SESSION['blf_support_csrf']) && hash_equals($_SESSION['blf_support_csrf'], $token);
    }
}

if (!function_exists('blfNormalizeSupportFilters')) {
    /**
     * Normalizes GET/array filters for Support Enquiries.
     */
    function blfNormalizeSupportFilters($raw = []) {
        if (!is_array($raw)) {
            $raw = [];
        }
        $allowedPunch = blfSupportAllowedPunchTables();
        $status = trim((string)($raw['status'] ?? ''));
        if (!in_array($status, ['Open', 'In Progress', 'Resolved'], true)) {
            $status = '';
        }

        $punchTable = trim((string)($raw['punch_table'] ?? ''));
        if ($punchTable !== '__none__' && !isset($allowedPunch[$punchTable])) {
            $punchTable = '';
        }

        $dateFrom = trim((string)($raw['date_from'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $dateFrom = '';
        }
        $dateTo = trim((string)($raw['date_to'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $dateTo = '';
        }

        return [
            'r_id'        => max(0, (int)($raw['r_id'] ?? 0)),
            'status'      => $status,
            'type'        => trim((string)($raw['type'] ?? '')),
            'punch_table' => $punchTable,
            'group_id'    => max(0, (int)($raw['group_id'] ?? 0)),
            'date_from'   => $dateFrom,
            'date_to'     => $dateTo,
        ];
    }
}

if (!function_exists('blfSupportFilterQueryParams')) {
    /**
     * Returns non-empty query params array from normalized filters.
     */
    function blfSupportFilterQueryParams($filters) {
        $p = [];
        if (!empty($filters['r_id'])) $p['r_id'] = (int)$filters['r_id'];
        if (($filters['status'] ?? '') !== '') $p['status'] = $filters['status'];
        if (($filters['type'] ?? '') !== '') $p['type'] = $filters['type'];
        if (($filters['punch_table'] ?? '') !== '') $p['punch_table'] = $filters['punch_table'];
        if (!empty($filters['group_id'])) $p['group_id'] = (int)$filters['group_id'];
        if (($filters['date_from'] ?? '') !== '') $p['date_from'] = $filters['date_from'];
        if (($filters['date_to'] ?? '') !== '') $p['date_to'] = $filters['date_to'];
        return $p;
    }
}

if (!function_exists('blfFetchSupportFilterOptions')) {
    /**
     * Loads distinct query types and chapter/group options for the filter bar.
     */
    function blfFetchSupportFilterOptions($con) {
        $types = [];
        $resT = @$con->query("SELECT DISTINCT TRIM(type) AS t FROM `support` WHERE TRIM(COALESCE(type, '')) != '' ORDER BY t ASC");
        if ($resT) {
            while ($r = $resT->fetch_assoc()) {
                if ($r['t'] !== '') {
                    $types[] = $r['t'];
                }
            }
            $resT->free();
        }

        $groups = [];
        $resG = @$con->query("SELECT sno, name FROM `group` ORDER BY name ASC");
        if ($resG) {
            while ($r = $resG->fetch_assoc()) {
                $groups[] = $r;
            }
            $resG->free();
        }

        return ['types' => $types, 'groups' => $groups];
    }
}

if (!function_exists('blfFetchLinkedPunchRows')) {
    /**
     * Batch-loads punch records referenced by support rows (`thankyou_given`, `referral`, etc.).
     */
    function blfFetchLinkedPunchRows($con, $supportRows) {
        $allowed = blfSupportAllowedPunchTables();
        $idsByTable = [];
        foreach ($supportRows as $r) {
            $pt = trim((string)($r['punch_table'] ?? ''));
            $pid = (int)($r['punch_id'] ?? 0);
            if ($pid > 0 && isset($allowed[$pt])) {
                $idsByTable[$pt][$pid] = $pid;
            }
        }

        $loaded = [];
        foreach ($idsByTable as $table => $idMap) {
            $idList = implode(',', array_map('intval', array_values($idMap)));
            if ($idList === '') {
                continue;
            }
            $q = @$con->query("SELECT * FROM `$table` WHERE sno IN ($idList)");
            if ($q) {
                while ($row = $q->fetch_assoc()) {
                    $loaded[$table][(int)$row['sno']] = $row;
                }
                $q->free();
            }
        }
        return $loaded;
    }
}

if (!function_exists('blfResolvePunchUserNames')) {
    /**
     * Batch-resolves numeric user IDs inside punch rows to readable Member Names.
     */
    function blfResolvePunchUserNames($con, $linkedRowsByTable) {
        $userIdFields = ['user_id', 'given_user_id', 'referral_user_id', 'member_id', 'with_user_id'];
        $ids = [];
        foreach ($linkedRowsByTable as $rows) {
            foreach ($rows as $row) {
                foreach ($userIdFields as $f) {
                    if (!empty($row[$f]) && (int)$row[$f] > 0) {
                        $ids[(int)$row[$f]] = (int)$row[$f];
                    }
                }
            }
        }
        if (empty($ids)) {
            return [];
        }
        $idList = implode(',', array_values($ids));
        $map = [];
        $res = @$con->query("SELECT sno, name, business_name FROM `user` WHERE sno IN ($idList)");
        if ($res) {
            while ($u = $res->fetch_assoc()) {
                $name = trim((string)($u['name'] ?? ''));
                $biz = trim((string)($u['business_name'] ?? ''));
                $label = $name !== '' ? $name : ('Member #' . (int)$u['sno']);
                if ($biz !== '') {
                    $label .= ' (' . $biz . ')';
                }
                $map[(int)$u['sno']] = $label;
            }
            $res->free();
        }
        return $map;
    }
}

if (!function_exists('blfFetchSupportCounts')) {
    /**
     * Returns KPI counts [all, open, in_progress, resolved, punch_open] for Support Enquiries.
     */
    function blfFetchSupportCounts($con, $filterUserId = 0) {
        blfEnsureSupportSchema($con);
        $filterUserId = (int)$filterUserId;
        $where = $filterUserId > 0 ? " WHERE user_id = $filterUserId" : "";
        $counts = ['all' => 0, 'open' => 0, 'in_progress' => 0, 'resolved' => 0, 'punch_open' => 0];
        $sql = "SELECT
                    COUNT(*) AS total_cnt,
                    SUM(CASE WHEN COALESCE(NULLIF(status, ''), 'Open') = 'Resolved' THEN 1 ELSE 0 END) AS resolved_cnt,
                    SUM(CASE WHEN COALESCE(NULLIF(status, ''), 'Open') = 'In Progress' THEN 1 ELSE 0 END) AS in_progress_cnt,
                    SUM(CASE WHEN punch_table IS NOT NULL AND punch_table != '' AND punch_id > 0 AND COALESCE(NULLIF(status, ''), 'Open') != 'Resolved' THEN 1 ELSE 0 END) AS punch_open_cnt
                FROM `support` $where";
        $res = @$con->query($sql);
        if ($res && $row = $res->fetch_assoc()) {
            $counts['all'] = (int)($row['total_cnt'] ?? 0);
            $counts['resolved'] = (int)($row['resolved_cnt'] ?? 0);
            $counts['in_progress'] = (int)($row['in_progress_cnt'] ?? 0);
            $counts['open'] = max(0, $counts['all'] - $counts['resolved'] - $counts['in_progress']);
            $counts['punch_open'] = (int)($row['punch_open_cnt'] ?? 0);
            $res->free();
        }
        return $counts;
    }
}

if (!function_exists('blfFetchSupportEnquiries')) {
    /**
     * Fetches support enquiries joined with member profile, group details, and linked punch row.
     * Supports either $filters array or legacy ($filterUserId, $statusFilter) arguments.
     */
    function blfFetchSupportEnquiries($con, $filtersOrUserId = [], $legacyStatus = '') {
        blfEnsureSupportSchema($con);
        if (is_array($filtersOrUserId)) {
            $filters = blfNormalizeSupportFilters($filtersOrUserId);
        } else {
            $filters = blfNormalizeSupportFilters([
                'r_id'   => (int)$filtersOrUserId,
                'status' => (string)$legacyStatus,
            ]);
        }

        $sql = "SELECT s.sno, s.user_id, s.type, s.message, s.date,
                       s.punch_table, s.punch_id, s.punch_field, s.punch_summary,
                       COALESCE(NULLIF(s.status, ''), 'Open') AS status,
                       s.admin_note, s.resolved_at,
                       u.name AS user_name, u.business_name, u.mobile, u.email,
                       GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ', ') AS group_name
                FROM `support` s
                LEFT JOIN `user` u ON u.sno = s.user_id
                LEFT JOIN `group_join` gj ON gj.user_id = u.sno
                LEFT JOIN `group` g ON g.sno = gj.group_id";

        $conds = [];
        $types = '';
        $params = [];

        if ($filters['r_id'] > 0) {
            $conds[] = "s.user_id = ?";
            $types .= 'i';
            $params[] = $filters['r_id'];
        }
        if ($filters['status'] === 'Open') {
            $conds[] = "COALESCE(NULLIF(s.status, ''), 'Open') = 'Open'";
        } elseif ($filters['status'] === 'In Progress') {
            $conds[] = "s.status = 'In Progress'";
        } elseif ($filters['status'] === 'Resolved') {
            $conds[] = "s.status = 'Resolved'";
        }
        if ($filters['type'] !== '') {
            $conds[] = "TRIM(s.type) = ?";
            $types .= 's';
            $params[] = $filters['type'];
        }
        if ($filters['punch_table'] === '__none__') {
            $conds[] = "(s.punch_table IS NULL OR s.punch_table = '' OR COALESCE(s.punch_id, 0) <= 0)";
        } elseif ($filters['punch_table'] !== '') {
            $conds[] = "s.punch_table = ?";
            $types .= 's';
            $params[] = $filters['punch_table'];
        }
        if ($filters['group_id'] > 0) {
            $conds[] = "EXISTS (SELECT 1 FROM `group_join` gjf WHERE gjf.user_id = u.sno AND gjf.group_id = ?)";
            $types .= 'i';
            $params[] = $filters['group_id'];
        }
        if ($filters['date_from'] !== '') {
            $conds[] = "COALESCE(DATE(s.date), STR_TO_DATE(LEFT(s.date, 10), '%d-%m-%Y')) >= ?";
            $types .= 's';
            $params[] = $filters['date_from'];
        }
        if ($filters['date_to'] !== '') {
            $conds[] = "COALESCE(DATE(s.date), STR_TO_DATE(LEFT(s.date, 10), '%d-%m-%Y')) <= ?";
            $types .= 's';
            $params[] = $filters['date_to'];
        }

        if (!empty($conds)) {
            $sql .= " WHERE " . implode(' AND ', $conds);
        }
        $sql .= " GROUP BY s.sno
                  ORDER BY CASE COALESCE(NULLIF(s.status, ''), 'Open')
                             WHEN 'Open' THEN 0
                             WHEN 'In Progress' THEN 1
                             ELSE 2
                           END, s.sno DESC";

        $stmt = $con->prepare($sql);
        if (!$stmt) {
            return [];
        }
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        $linked = blfFetchLinkedPunchRows($con, $rows);
        $userNamesMap = blfResolvePunchUserNames($con, $linked);
        foreach ($rows as &$r) {
            $pt = trim((string)($r['punch_table'] ?? ''));
            $pid = (int)($r['punch_id'] ?? 0);
            $r['punch_row'] = ($pt !== '' && $pid > 0 && isset($linked[$pt][$pid])) ? $linked[$pt][$pid] : null;
            $r['punch_user_names'] = $userNamesMap;
        }
        unset($r);

        return $rows;
    }
}

if (!function_exists('blfFetchUserPunchRequestsMap')) {
    /**
     * Fetches slip-linked support queries for a specific user, indexed by [punch_table][punch_id].
     */
    function blfFetchUserPunchRequestsMap($con, $userId) {
        blfEnsureSupportSchema($con);
        $userId = (int)$userId;
        $result = ['by_row' => [], 'open_requests' => [], 'all_requests' => []];
        if ($userId <= 0) {
            return $result;
        }

        $allowed = blfSupportAllowedPunchTables();
        $stmt = $con->prepare(
            "SELECT sno, user_id, type, message, date, punch_table, punch_id, punch_field, punch_summary,
                    COALESCE(NULLIF(status, ''), 'Open') AS status, admin_note, resolved_at
             FROM `support`
             WHERE user_id = ? AND punch_table IS NOT NULL AND punch_id IS NOT NULL AND punch_id > 0
             ORDER BY CASE WHEN COALESCE(NULLIF(status, ''), 'Open') != 'Resolved' THEN 0 ELSE 1 END, sno DESC"
        );
        if (!$stmt) {
            return $result;
        }
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();

        foreach ($rows as $row) {
            $pt = trim((string)($row['punch_table'] ?? ''));
            $pid = (int)($row['punch_id'] ?? 0);
            if ($pid <= 0 || !isset($allowed[$pt])) {
                continue;
            }
            $result['by_row'][$pt][$pid][] = $row;
            $result['all_requests'][] = $row;
            if (strcasecmp((string)$row['status'], 'Resolved') !== 0) {
                $result['open_requests'][] = $row;
            }
        }

        return $result;
    }
}

if (!function_exists('blfUpdatePunchSubEntry')) {
    /**
     * Safely updates an editable punch row (`thankyou_given`, `referral`, `meeting_one_to_one`, `feedback_testimonial`)
     * and optionally auto-resolves linked support enquiries.
     */
    function blfUpdatePunchSubEntry($con, $subTable, $subId, $postData, $supportId = 0, $adminNote = '', $autoResolve = true) {
        blfEnsureSupportSchema($con);
        $subTable = trim((string)$subTable);
        $subId = (int)$subId;
        $supportId = (int)$supportId;
        $adminNote = trim((string)$adminNote);

        $allowed = blfSupportAllowedPunchTables();
        if (!isset($allowed[$subTable]) || $subId <= 0) {
            return false;
        }

        $validCols = blfGetTableColumns($con, $subTable);
        if (empty($validCols)) {
            return false;
        }

        $skipKeys = [
            'update_sub_entry', 'sub_table', 'sub_id', 'support_id',
            'admin_note', 'mark_resolved', 'csrf_token', 'sno', 'user_id'
        ];

        $setClauses = [];
        $types = '';
        $values = [];

        foreach ($postData as $key => $val) {
            $lk = strtolower(trim((string)$key));
            if (in_array($lk, $skipKeys, true) || !isset($validCols[$lk])) {
                continue;
            }
            $colName = $validCols[$lk];
            $setClauses[] = "`$colName` = ?";
            $types .= 's';
            $values[] = is_scalar($val) ? (string)$val : '';
        }

        if (empty($setClauses)) {
            return false;
        }

        $types .= 'i';
        $values[] = $subId;

        $sql = "UPDATE `$subTable` SET " . implode(', ', $setClauses) . " WHERE sno = ?";
        $stmt = $con->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param($types, ...$values);
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && $autoResolve) {
            $noteToSave = $adminNote !== '' ? $adminNote : 'Punch record updated by Admin.';
            if ($supportId > 0) {
                $rStmt = $con->prepare("UPDATE `support` SET status = 'Resolved', admin_note = ?, resolved_at = NOW() WHERE sno = ?");
                if ($rStmt) {
                    $rStmt->bind_param("si", $noteToSave, $supportId);
                    $rStmt->execute();
                    $rStmt->close();
                }
                blfNotifySupportResolved($con, $supportId, $noteToSave);
            }
            // Auto-resolve all remaining Open/In Progress queries pointing to this exact slip
            $remainingIds = [];
            $remStmt = $con->prepare(
                "SELECT sno FROM `support`
                 WHERE punch_table = ? AND punch_id = ? AND COALESCE(NULLIF(status, ''), 'Open') != 'Resolved'"
            );
            if ($remStmt) {
                $remStmt->bind_param("si", $subTable, $subId);
                $remStmt->execute();
                $remRes = $remStmt->get_result();
                if ($remRes) {
                    while ($remRow = $remRes->fetch_assoc()) {
                        $rid = (int)$remRow['sno'];
                        if ($rid > 0 && $rid !== $supportId) {
                            $remainingIds[] = $rid;
                        }
                    }
                }
                $remStmt->close();
            }

            $allStmt = $con->prepare(
                "UPDATE `support`
                 SET status = 'Resolved',
                     admin_note = CASE WHEN COALESCE(admin_note, '') = '' THEN ? ELSE admin_note END,
                     resolved_at = NOW()
                 WHERE punch_table = ? AND punch_id = ? AND COALESCE(NULLIF(status, ''), 'Open') != 'Resolved'"
            );
            if ($allStmt) {
                $allStmt->bind_param("ssi", $noteToSave, $subTable, $subId);
                $allStmt->execute();
                $allStmt->close();
            }

            foreach ($remainingIds as $rid) {
                blfNotifySupportResolved($con, $rid, $noteToSave);
            }
        }

        return $ok;
    }
}

if (!function_exists('blfNotifySupportResolved')) {
    /**
     * Inserts an in-app notification and sends an FCM push when a support query is resolved.
     */
    function blfNotifySupportResolved($con, $supportId, $adminNote = '') {
        $supportId = (int)$supportId;
        if ($supportId <= 0 || !$con) {
            return false;
        }
        $stmt = $con->prepare("SELECT user_id, type, punch_table, punch_id FROM `support` WHERE sno = ? LIMIT 1");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $supportId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        $userId = (int)($row['user_id'] ?? 0);
        if ($userId <= 0) {
            return false;
        }

        $allowedPunch = blfSupportAllowedPunchTables();
        $pt = trim((string)($row['punch_table'] ?? ''));
        $pid = (int)($row['punch_id'] ?? 0);
        $isPunch = ($pt !== '' && $pid > 0 && isset($allowedPunch[$pt]));
        $title = $isPunch
            ? ($allowedPunch[$pt]['short'] . ' Slip Updated')
            : 'Support Query Resolved';

        $body = $isPunch
            ? ("Your " . $allowedPunch[$pt]['label'] . " slip (#" . $pid . ") modification request has been resolved.")
            : ("Your support enquiry (#" . $supportId . ") has been resolved.");
        if (trim((string)$adminNote) !== '') {
            $body .= " Note: " . trim((string)$adminNote);
        }

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $notifType = 'support_resolved';
        $uploadBy = 'admin';
        $emptyStr = '';
        $adminSeen = 1;
        $userSeen = 0;

        $nStmt = $con->prepare(
            "INSERT INTO `notification`
             (upload_by, user_id, event_id, notification_type, notification_title, notification_detail, notification_push_date, date, admin_seen, user_seen, attend_status, attend_remark)
             VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        if (!$nStmt) {
            return false;
        }
        $nStmt->bind_param("sisssssiiss", $uploadBy, $userId, $notifType, $title, $body, $today, $now, $adminSeen, $userSeen, $emptyStr, $emptyStr);
        $ok = $nStmt->execute();
        $notifId = $ok ? (int)$nStmt->insert_id : 0;
        $nStmt->close();

        if ($notifId > 0) {
            $fcmPath = __DIR__ . '/api/fcm_helper.php';
            if (file_exists($fcmPath)) {
                require_once $fcmPath;
                if (function_exists('fcmSendNotificationByNotificationId')) {
                    @fcmSendNotificationByNotificationId($con, $notifId);
                }
            }
        }

        @blfSendSupportResolvedEmail($con, $supportId, $adminNote);
        return $ok;
    }
}

if (!function_exists('blfSendSupportResolvedEmail')) {
    /**
     * Sends an email from support@blf.co.in to the registered member's email when their concern is resolved.
     */
    function blfSendSupportResolvedEmail($con, $supportId, $adminNote = '') {
        $supportId = (int)$supportId;
        if (!$con || $supportId <= 0) {
            return false;
        }

        $mailerPath = __DIR__ . '/api/mailer.php';
        if (!function_exists('sendBlfMail') && file_exists($mailerPath)) {
            require_once $mailerPath;
        }
        if (!function_exists('sendBlfMail')) {
            return false;
        }

        $stmt = $con->prepare(
            "SELECT s.sno, s.user_id, s.type, s.message, s.punch_table, s.punch_id, s.admin_note,
                    u.name AS user_name, u.email AS user_email
             FROM `support` s
             LEFT JOIN `user` u ON u.sno = s.user_id
             WHERE s.sno = ?
             LIMIT 1"
        );
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $supportId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$row) {
            return false;
        }

        $userEmail = trim((string)($row['user_email'] ?? ''));
        if ($userEmail === '' || !filter_var($userEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $userName = trim((string)($row['user_name'] ?? ''));
        if ($userName === '') {
            $userName = 'Member';
        }
        $issueType = trim((string)($row['type'] ?? ''));
        if ($issueType === '') {
            $issueType = 'Support Enquiry';
        }
        $note = trim((string)$adminNote);
        if ($note === '') {
            $note = trim((string)($row['admin_note'] ?? ''));
        }

        $allowedPunch = blfSupportAllowedPunchTables();
        $pt = trim((string)($row['punch_table'] ?? ''));
        $pid = (int)($row['punch_id'] ?? 0);
        $isPunch = ($pt !== '' && $pid > 0 && isset($allowedPunch[$pt]));
        $punchLabel = ($pt !== '' && $pid > 0 && isset($allowedPunch[$pt])) ? $allowedPunch[$pt]['label'] : '';

        $esc = function ($val) {
            return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
        };

        $subject = "Your BLF Support Concern Has Been Resolved";

        $html = "<p style='font-size:15px; color:#0f172a; margin:0 0 12px;'>Dear <strong>" . $esc($userName) . "</strong>,</p>";
        $html .= "<p style='font-size:14px; color:#334155; line-height:1.6; margin:0 0 14px;'>";
        $html .= "Your support concern has been reviewed and marked as <strong style='color:#166534;'>Resolved</strong> by the BLF Admin team.";
        $html .= "</p>";

        $html .= "<table cellpadding='6' cellspacing='0' border='0' style='width:100%; border-collapse:collapse; font-size:14px; margin-bottom:14px;'>";
        $html .= "<tr><td style='width:140px; color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Concern Type</td><td style='border-bottom:1px solid #e2e8f0; color:#0f172a;'>" . $esc($issueType) . "</td></tr>";
        if ($punchLabel !== '') {
            $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Updated Slip</td><td style='border-bottom:1px solid #e2e8f0; color:#0f172a;'>" . $esc($punchLabel) . "</td></tr>";
        }
        $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Status</td><td style='border-bottom:1px solid #e2e8f0; color:#166534; font-weight:700;'>Resolved</td></tr>";
        $html .= "</table>";

        if ($note !== '') {
            $html .= "<div style='margin:14px 0; padding:12px 14px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px;'>";
            $html .= "<div style='font-size:12px; color:#166534; font-weight:700; text-transform:uppercase; margin-bottom:4px;'>Admin Note</div>";
            $html .= "<div style='font-size:14px; color:#0f172a; line-height:1.5;'>" . nl2br($esc($note)) . "</div>";
            $html .= "</div>";
        }

        $html .= "<p style='font-size:13px; color:#64748b; margin:16px 0 0;'>If you still need assistance, please reply to this email or raise a new query from the BLF app.</p>";

        return @sendBlfMail($userEmail, $userName, $subject, $html, 'support');
    }
}

if (!function_exists('blfSendSupportCreatedEmail')) {
    /**
     * Sends an email alert via the `support` SMTP channel whenever a new support query is created.
     */
    function blfSendSupportCreatedEmail($con, $supportId, $data = []) {
        $supportId = (int)$supportId;
        if (!$con || $supportId <= 0) {
            return false;
        }

        $mailerPath = __DIR__ . '/api/mailer.php';
        if (!function_exists('sendBlfMail') && file_exists($mailerPath)) {
            require_once $mailerPath;
        }
        if (!function_exists('sendBlfMail')) {
            return false;
        }

        if (defined('SUPPORT_ALERT_EMAIL') && SUPPORT_ALERT_EMAIL !== '') {
            $recipient = trim((string)SUPPORT_ALERT_EMAIL);
        } else {
            $recipient = function_exists('blf_env')
                ? trim((string)blf_env('SUPPORT_ALERT_EMAIL', 'blfnetworks@gmail.com'))
                : 'blfnetworks@gmail.com';
        }
        if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $recipient = 'blfnetworks@gmail.com';
        }

        $userId = (int)($data['user_id'] ?? 0);
        $memberName = $userId > 0 ? ('Member #' . $userId) : 'Member';
        $bizName = '';
        $mobile = '';
        $email = '';
        $groupName = '';

        if ($userId > 0) {
            $uStmt = $con->prepare(
                "SELECT u.name, u.business_name, u.mobile, u.email,
                        GROUP_CONCAT(DISTINCT g.name ORDER BY g.name SEPARATOR ', ') AS group_name
                 FROM `user` u
                 LEFT JOIN `group_join` gj ON gj.user_id = u.sno
                 LEFT JOIN `group` g ON g.sno = gj.group_id
                 WHERE u.sno = ?
                 GROUP BY u.sno
                 LIMIT 1"
            );
            if ($uStmt) {
                $uStmt->bind_param("i", $userId);
                $uStmt->execute();
                $uRes = $uStmt->get_result();
                if ($uRes && $uRow = $uRes->fetch_assoc()) {
                    if (trim((string)$uRow['name']) !== '') {
                        $memberName = trim((string)$uRow['name']);
                    }
                    $bizName = trim((string)($uRow['business_name'] ?? ''));
                    $mobile = trim((string)($uRow['mobile'] ?? ''));
                    $email = trim((string)($uRow['email'] ?? ''));
                    $groupName = trim((string)($uRow['group_name'] ?? ''));
                }
                $uStmt->close();
            }
        }

        $issueType = trim((string)($data['type'] ?? ''));
        if ($issueType === '') {
            $issueType = 'General Query';
        }
        $message = trim((string)($data['message'] ?? ''));
        $submittedAt = trim((string)($data['date'] ?? date('Y-m-d H:i:s')));

        $allowedPunch = blfSupportAllowedPunchTables();
        $pt = trim((string)($data['punch_table'] ?? ''));
        $pid = (int)($data['punch_id'] ?? 0);
        $pField = trim((string)($data['punch_field'] ?? ''));
        $pSummary = trim((string)($data['punch_summary'] ?? ''));
        $punchLabel = ($pt !== '' && isset($allowedPunch[$pt])) ? $allowedPunch[$pt]['label'] : $pt;

        $esc = function ($val) {
            return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
        };

        $subject = "[BLF Support] " . $issueType . " - " . $memberName;

        $html = "<h2 style='margin:0 0 12px; color:#004D36;'>New Support Query Received</h2>";
        $html .= "<table cellpadding='6' cellspacing='0' border='0' style='width:100%; border-collapse:collapse; font-size:14px;'>";
        $html .= "<tr><td style='width:150px; color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Member</td><td style='border-bottom:1px solid #e2e8f0; color:#0f172a; font-weight:700;'>" . $esc($memberName) . "</td></tr>";
        if ($bizName !== '') {
            $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Business</td><td style='border-bottom:1px solid #e2e8f0;'>" . $esc($bizName) . "</td></tr>";
        }
        if ($groupName !== '') {
            $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Chapter</td><td style='border-bottom:1px solid #e2e8f0;'>" . $esc($groupName) . "</td></tr>";
        }
        if ($mobile !== '') {
            $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Mobile</td><td style='border-bottom:1px solid #e2e8f0;'>" . $esc($mobile) . "</td></tr>";
        }
        if ($email !== '') {
            $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Email</td><td style='border-bottom:1px solid #e2e8f0;'>" . $esc($email) . "</td></tr>";
        }
        $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Query Type</td><td style='border-bottom:1px solid #e2e8f0; color:#9a3412; font-weight:700;'>" . $esc($issueType) . "</td></tr>";
        $html .= "<tr><td style='color:#64748b; font-weight:600; border-bottom:1px solid #e2e8f0;'>Submitted At</td><td style='border-bottom:1px solid #e2e8f0;'>" . $esc($submittedAt) . "</td></tr>";
        $html .= "</table>";

        $html .= "<div style='margin:16px 0; padding:12px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;'>";
        $html .= "<div style='font-size:12px; color:#64748b; font-weight:700; text-transform:uppercase; margin-bottom:6px;'>Query Message</div>";
        $html .= "<div style='font-size:14px; color:#0f172a; line-height:1.5;'>" . ($message !== '' ? nl2br($esc($message)) : 'No message content') . "</div>";
        $html .= "</div>";

        if ($pt !== '' || $pid > 0 || $pField !== '' || $pSummary !== '') {
            $html .= "<div style='margin:16px 0; padding:12px 14px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px;'>";
            $html .= "<div style='font-size:12px; color:#92400e; font-weight:700; text-transform:uppercase; margin-bottom:6px;'>Linked Punch Slip</div>";
            if ($punchLabel !== '') {
                $html .= "<div style='font-size:13px; color:#0f172a;'><strong>Category:</strong> " . $esc($punchLabel) . "</div>";
            }
            if ($pField !== '') {
                $html .= "<div style='font-size:13px; color:#0f172a; margin-top:4px;'><strong>Requested Field(s):</strong> " . $esc($pField) . "</div>";
            }
            if ($pSummary !== '') {
                $html .= "<div style='font-size:13px; color:#475569; margin-top:4px;'><strong>Slip Summary:</strong> " . $esc($pSummary) . "</div>";
            }

            if ($pt !== '' && $pid > 0 && isset($allowedPunch[$pt])) {
                $linked = blfFetchLinkedPunchRows($con, [['punch_table' => $pt, 'punch_id' => $pid]]);
                $punchRow = $linked[$pt][$pid] ?? null;
                if ($punchRow) {
                    $userNamesMap = blfResolvePunchUserNames($con, $linked);
                    $userIdFields = ['user_id', 'given_user_id', 'referral_user_id', 'member_id', 'with_user_id'];
                    $fieldLabels = [
                        'given_user_id'       => 'Given To',
                        'referral_user_id'    => 'Referred Member',
                        'member_id'           => 'Member',
                        'with_user_id'        => 'Met With',
                        'business_category'   => 'Business Category',
                        'referral_type'       => 'Referral Type',
                        'referral_status'     => 'Referral Status',
                        'referral_hot_rating' => 'Hot Rating',
                        'meeting_date'        => 'Meeting Date',
                        'meeting_summary'     => 'Meeting Summary',
                        'initiated_by'        => 'Initiated By',
                    ];
                    $html .= "<table cellpadding='4' cellspacing='0' border='0' style='width:100%; border-collapse:collapse; font-size:12px; margin-top:8px; background:#ffffff; border:1px solid #fde68a;'>";
                    foreach ($punchRow as $k => $v) {
                        if ($k === 'sno' || $k === 'user_id' || $k === 'status') {
                            continue;
                        }
                        $valStr = trim((string)($v ?? ''));
                        if ($valStr === '') {
                            continue;
                        }
                        if (in_array($k, $userIdFields, true) && isset($userNamesMap[(int)$valStr])) {
                            $valStr = $userNamesMap[(int)$valStr];
                        }
                        $lbl = $fieldLabels[$k] ?? ucwords(str_replace('_', ' ', $k));
                        $html .= "<tr><td style='width:140px; color:#64748b; font-weight:600; border-bottom:1px solid #f1f5f9;'>" . $esc($lbl) . "</td><td style='color:#0f172a; border-bottom:1px solid #f1f5f9;'>" . nl2br($esc($valStr)) . "</td></tr>";
                    }
                    $html .= "</table>";
                }
            }
            $html .= "</div>";
        }

        if (defined('API_BASE_URL') && API_BASE_URL !== '') {
            $baseSiteUrl = preg_replace('#/api/index\.php$#i', '', rtrim((string)API_BASE_URL, '/'));
            $panelUrl = rtrim($baseSiteUrl, '/') . '/Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/support.php';
            $html .= "<div style='margin-top:18px;'>";
            $html .= "<a href='" . $esc($panelUrl) . "' style='display:inline-block; padding:10px 18px; background:#0B4F37; color:#ffffff; text-decoration:none; border-radius:6px; font-size:13px; font-weight:600;'>Open Support Panel</a>";
            $html .= "</div>";
        }

        $sent = @sendBlfMail($recipient, 'BLF Support Team', $subject, $html, 'support');
        if (!$sent) {
            $cfg = function_exists('getBlfMailChannelConfig') ? getBlfMailChannelConfig('support') : [];
            $hasPass = !empty($cfg['smtp_pass']) ? 'YES' : 'NO';
            $logLine = '[' . date('Y-m-d H:i:s') . "] Support Alert Mail FAILED support_id={$supportId} to={$recipient} from=" . ($cfg['from_email'] ?? 'N/A') . " has_smtp_pass={$hasPass}\n";
            @file_put_contents(__DIR__ . '/api/blf_support_mail.log', $logLine, FILE_APPEND | LOCK_EX);
            @error_log($logLine);
        }
        return $sent;
    }
}

if (!function_exists('blfUpdateSupportStatus')) {
    /**
     * Marks a support enquiry Open, In Progress, or Resolved with an optional admin note.
     */
    function blfUpdateSupportStatus($con, $supportId, $newStatus, $adminNote = '') {
        blfEnsureSupportSchema($con);
        $supportId = (int)$supportId;
        if ($supportId <= 0) {
            return false;
        }
        if (!in_array($newStatus, ['Open', 'In Progress', 'Resolved'], true)) {
            $newStatus = 'Open';
        }
        $adminNote = trim((string)$adminNote);

        if ($newStatus === 'Resolved') {
            $stmt = $con->prepare("UPDATE `support` SET status = 'Resolved', admin_note = ?, resolved_at = NOW() WHERE sno = ?");
            if (!$stmt) return false;
            $stmt->bind_param("si", $adminNote, $supportId);
        } else {
            $stmt = $con->prepare("UPDATE `support` SET status = ?, admin_note = ?, resolved_at = NULL WHERE sno = ?");
            if (!$stmt) return false;
            $stmt->bind_param("ssi", $newStatus, $adminNote, $supportId);
        }
        $ok = $stmt->execute();
        $stmt->close();

        if ($ok && $newStatus === 'Resolved') {
            blfNotifySupportResolved($con, $supportId, $adminNote);
        }
        return $ok;
    }
}

if (!function_exists('blfDeleteSupportEnquiry')) {
    /**
     * Deletes a single support enquiry row safely via prepared statement.
     */
    function blfDeleteSupportEnquiry($con, $id) {
        $id = (int)$id;
        if ($id <= 0) {
            return false;
        }
        $stmt = $con->prepare("DELETE FROM `support` WHERE sno = ?");
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

if (!function_exists('blfRedirectUrlInSupportPage')) {
    function blfRedirectUrlInSupportPage($url) {
        if (!headers_sent()) {
            header("Location: $url");
            exit;
        }
        $jsUrl = json_encode($url);
        echo "<script>window.location.href = $jsUrl;</script>";
        exit;
    }
}

if (!function_exists('blfHandleSupportPageActions')) {
    /**
     * Processes delete, status toggle, and inline punch-edit POST submissions for support.php.
     * Supports either $filters array or legacy ($filterUserId, $statusFilter) arguments.
     */
    function blfHandleSupportPageActions($con, $selfUrl, $filtersOrUserId = [], $legacyStatus = '') {
        if (is_array($filtersOrUserId)) {
            $filters = blfNormalizeSupportFilters($filtersOrUserId);
        } else {
            $filters = blfNormalizeSupportFilters([
                'r_id'   => (int)$filtersOrUserId,
                'status' => (string)$legacyStatus,
            ]);
        }
        $baseParams = blfSupportFilterQueryParams($filters);

        $buildUrl = function ($extra = []) use ($selfUrl, $baseParams) {
            $merged = array_merge($baseParams, $extra);
            return $selfUrl . (!empty($merged) ? ('?' . http_build_query($merged)) : '');
        };

        if (isset($_GET['did'])) {
            $did = (int)$_GET['did'];
            if (blfDeleteSupportEnquiry($con, $did)) {
                blfRedirectUrlInSupportPage($buildUrl(['msg' => 'deleted']));
            }
            return ['type' => 'danger', 'text' => 'Error deleting enquiry record.'];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!blfSupportVerifyCsrf($_POST['csrf_token'] ?? '')) {
                return ['type' => 'danger', 'text' => 'Session security token expired. Please refresh and try again.'];
            }

            if (isset($_POST['update_sub_entry'])) {
                $subTable = $_POST['sub_table'] ?? '';
                $subId = (int)($_POST['sub_id'] ?? 0);
                $supportId = (int)($_POST['support_id'] ?? 0);
                $adminNote = $_POST['admin_note'] ?? '';
                $autoResolve = !isset($_POST['mark_resolved']) || $_POST['mark_resolved'] === '1';

                if (blfUpdatePunchSubEntry($con, $subTable, $subId, $_POST, $supportId, $adminNote, $autoResolve)) {
                    blfRedirectUrlInSupportPage($buildUrl(['msg' => 'punch_updated']));
                }
                return ['type' => 'danger', 'text' => 'Unable to update punch record. Please check the fields and try again.'];
            }

            if (isset($_POST['update_support_status'])) {
                $supportId = (int)($_POST['support_id'] ?? 0);
                $newStatus = $_POST['new_status'] ?? 'Resolved';
                $adminNote = $_POST['admin_note'] ?? '';
                if (blfUpdateSupportStatus($con, $supportId, $newStatus, $adminNote)) {
                    blfRedirectUrlInSupportPage($buildUrl(['msg' => 'status_updated']));
                }
                return ['type' => 'danger', 'text' => 'Unable to update enquiry status.'];
            }
        }

        $msgCode = $_GET['msg'] ?? '';
        if ($msgCode === 'punch_updated') {
            return ['type' => 'success', 'text' => 'Punch record updated and linked support query marked Resolved.'];
        }
        if ($msgCode === 'status_updated') {
            return ['type' => 'success', 'text' => 'Support enquiry status updated.'];
        }
        if ($msgCode === 'deleted') {
            return ['type' => 'success', 'text' => 'Support enquiry deleted.'];
        }
        return null;
    }
}

if (!function_exists('blfGetSupportTypeBadgeStyle')) {
    function blfGetSupportTypeBadgeStyle($type) {
        $t = strtolower(trim((string)$type));
        if (strpos($t, 'modification') !== false || strpos($t, 'correction') !== false || strpos($t, 'punch') !== false) {
            return 'background-color:#ffedd5; color:#9a3412; border:1px solid #fed7aa;';
        }
        if (strpos($t, 'payment') !== false) {
            return 'background-color:#fef3c7; color:#b45309; border:1px solid #fde68a;';
        }
        if (strpos($t, 'technical') !== false) {
            return 'background-color:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;';
        }
        if (strpos($t, 'account') !== false) {
            return 'background-color:#fee2e2; color:#b91c1c; border:1px solid #fecaca;';
        }
        if (strpos($t, 'feedback') !== false) {
            return 'background-color:#ede9fe; color:#6d28d9; border:1px solid #ddd6fe;';
        }
        return 'background-color:#dcfce7; color:#0B4F37; border:1px solid #bbf7d0;';
    }
}

if (!function_exists('blfRenderSupportPage')) {
    /**
     * Renders the Manage Support Enquiries KPI strip, filter bar, compact table,
     * View Detail modal, inline slip-edit modal, and status modal.
     * Supports either $filters array or legacy ($filterUserId, $statusFilter) arguments.
     */
    function blfRenderSupportPage($con, $selfUrl, $filtersOrUserId = [], $legacyStatus = '', $flash = null) {
        if (is_array($filtersOrUserId)) {
            $filters = blfNormalizeSupportFilters($filtersOrUserId);
            // Support 4th arg being $flash when called as ($con, $selfUrl, $filters, $flash)
            if (is_array($legacyStatus) && $flash === null) {
                $flash = $legacyStatus;
            }
        } else {
            $filters = blfNormalizeSupportFilters([
                'r_id'   => (int)$filtersOrUserId,
                'status' => (string)$legacyStatus,
            ]);
        }

        $filterUserId = $filters['r_id'];
        $statusFilter = $filters['status'];
        $enquiries = blfFetchSupportEnquiries($con, $filters);
        $counts = blfFetchSupportCounts($con, $filterUserId);
        $filterOpts = blfFetchSupportFilterOptions($con);
        $allowedPunch = blfSupportAllowedPunchTables();
        $csrfToken = blfSupportCsrfToken();

        $safeSelf = htmlspecialchars((string)$selfUrl, ENT_QUOTES, 'UTF-8');
        $activeParams = blfSupportFilterQueryParams($filters);
        $hasActiveFilters = !empty($activeParams);

        $currentActionUrl = htmlspecialchars($selfUrl . (!empty($activeParams) ? ('?' . http_build_query($activeParams)) : ''), ENT_QUOTES, 'UTF-8');
        $filterHref = function ($override = []) use ($selfUrl, $activeParams) {
            $p = array_merge($activeParams, $override);
            foreach ($p as $k => $v) {
                if ($v === '' || $v === null || $v === 0) {
                    unset($p[$k]);
                }
            }
            return htmlspecialchars($selfUrl . (!empty($p) ? ('?' . http_build_query($p)) : ''), ENT_QUOTES, 'UTF-8');
        };
        ?>
<!-- ============================================================== -->
<!-- Manage Support Enquiries -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?php echo htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8'); ?> alert-dismissible fade show shadow-sm mb-3" role="alert">
                    <?php echo htmlspecialchars($flash['text'], ENT_QUOTES, 'UTF-8'); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-3">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Manage Support Enquiries</h3>
                    <p class="text-muted mb-0 fs-13">Review member queries, filter by type or status, and open full details or edit linked punch slips.</p>
                </div>
                <div class="mt-2 mt-md-0 d-flex flex-wrap align-items-center gap-2">
                    <a href="<?php echo $filterHref(['status' => '']); ?>" class="btn btn-sm rounded-pill px-3 <?php echo $statusFilter === '' ? 'btn-dark' : 'btn-outline-secondary'; ?>">
                        All (<?php echo $counts['all']; ?>)
                    </a>
                    <a href="<?php echo $filterHref(['status' => 'Open']); ?>" class="btn btn-sm rounded-pill px-3 <?php echo $statusFilter === 'Open' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-warning text-dark'; ?>">
                        Open (<?php echo $counts['open']; ?>)
                    </a>
                    <a href="<?php echo $filterHref(['status' => 'In Progress']); ?>" class="btn btn-sm rounded-pill px-3 <?php echo $statusFilter === 'In Progress' ? 'btn-info text-dark fw-semibold' : 'btn-outline-info text-dark'; ?>">
                        In Progress (<?php echo $counts['in_progress']; ?>)
                    </a>
                    <a href="<?php echo $filterHref(['status' => 'Resolved']); ?>" class="btn btn-sm rounded-pill px-3 <?php echo $statusFilter === 'Resolved' ? 'btn-success' : 'btn-outline-success'; ?>">
                        Resolved (<?php echo $counts['resolved']; ?>)
                    </a>
                </div>
            </div>

            <!-- Compact KPI Summary Strip -->
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Total Queries</div>
                            <div class="fs-20 fw-bold text-dark"><?php echo $counts['all']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#f1f5f9;color:#334155;">
                            <i class="ri-customer-service-2-line fs-18"></i>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Open</div>
                            <div class="fs-20 fw-bold text-warning"><?php echo $counts['open']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#fef3c7;color:#b45309;">
                            <i class="ri-time-line fs-18"></i>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Pending Slip Edits</div>
                            <div class="fs-20 fw-bold" style="color:#9a3412;"><?php echo $counts['punch_open']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#ffedd5;color:#9a3412;">
                            <i class="ri-edit-box-line fs-18"></i>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Resolved</div>
                            <div class="fs-20 fw-bold text-success"><?php echo $counts['resolved']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#dcfce7;color:#166534;">
                            <i class="ri-checkbox-circle-line fs-18"></i>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Multi-Criteria Filter Bar -->
            <div class="blf-card-section p-3 mb-3">
                <form method="get" action="<?php echo $safeSelf; ?>" class="row g-2 align-items-end">
                    <?php if ($filterUserId > 0): ?>
                        <input type="hidden" name="r_id" value="<?php echo $filterUserId; ?>">
                    <?php endif; ?>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <option value="Open" <?php echo $statusFilter === 'Open' ? 'selected' : ''; ?>>Open</option>
                            <option value="In Progress" <?php echo $statusFilter === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                            <option value="Resolved" <?php echo $statusFilter === 'Resolved' ? 'selected' : ''; ?>>Resolved</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Query Type</label>
                        <select name="type" class="form-select form-select-sm">
                            <option value="">All Query Types</option>
                            <?php foreach ($filterOpts['types'] as $tOpt): ?>
                                <option value="<?php echo htmlspecialchars($tOpt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filters['type'] === $tOpt ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($tOpt, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Slip Category</label>
                        <select name="punch_table" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            <?php foreach ($allowedPunch as $ptKey => $ptMeta): ?>
                                <option value="<?php echo htmlspecialchars($ptKey, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filters['punch_table'] === $ptKey ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($ptMeta['label'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="__none__" <?php echo $filters['punch_table'] === '__none__' ? 'selected' : ''; ?>>General (Non-Slip)</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Chapter / Group</label>
                        <select name="group_id" class="form-select form-select-sm">
                            <option value="0">All Chapters</option>
                            <?php foreach ($filterOpts['groups'] as $gOpt): ?>
                                <option value="<?php echo (int)$gOpt['sno']; ?>" <?php echo (int)$filters['group_id'] === (int)$gOpt['sno'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($gOpt['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">From Date</label>
                        <input type="date" name="date_from" value="<?php echo htmlspecialchars($filters['date_from'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">To Date</label>
                        <div class="d-flex gap-1">
                            <input type="date" name="date_to" value="<?php echo htmlspecialchars($filters['date_to'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control form-control-sm">
                            <button type="submit" class="btn btn-sm btn-success px-2 text-nowrap" style="background-color:#0B4F37; border-color:#0B4F37;" title="Apply Filters">
                                <i class="ri-filter-3-line"></i>
                            </button>
                            <?php if ($hasActiveFilters): ?>
                                <a href="<?php echo $safeSelf; ?>" class="btn btn-sm btn-outline-secondary px-2 text-nowrap" title="Reset Filters">
                                    <i class="ri-refresh-line"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Compact Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 60px;">S.No</th>
                                <th>Member</th>
                                <th>Query Type</th>
                                <th>Summary</th>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 130px;">Date</th>
                                <th class="text-center" style="width: 170px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            if (!empty($enquiries)) {
                                foreach ($enquiries as $row) {
                                    $sno = (int)$row['sno'];
                                    $uid = (int)($row['user_id'] ?? 0);
                                    $memberName = trim((string)($row['user_name'] ?? ''));
                                    if ($memberName === '') {
                                        $memberName = $uid > 0 ? "Member #$uid" : 'N/A';
                                    }
                                    $bizName = trim((string)($row['business_name'] ?? ''));
                                    $groupName = trim((string)($row['group_name'] ?? ''));
                                    $issueType = trim((string)($row['type'] ?? ''));
                                    if ($issueType === '') {
                                        $issueType = 'General Query';
                                    }
                                    $msg = trim((string)($row['message'] ?? ''));
                                    $pt = trim((string)($row['punch_table'] ?? ''));
                                    $pid = (int)($row['punch_id'] ?? 0);
                                    $pField = trim((string)($row['punch_field'] ?? ''));
                                    $pSummary = trim((string)($row['punch_summary'] ?? ''));
                                    $statusVal = trim((string)($row['status'] ?? 'Open'));
                                    if (!in_array($statusVal, ['Open', 'In Progress', 'Resolved'], true)) {
                                        $statusVal = 'Open';
                                    }
                                    $adminNote = trim((string)($row['admin_note'] ?? ''));
                                    $resolvedAt = trim((string)($row['resolved_at'] ?? ''));
                                    $punchRow = $row['punch_row'] ?? null;
                                    $punchUserNames = $row['punch_user_names'] ?? [];
                                    $punchMeta = $allowedPunch[$pt] ?? null;

                                    $userDataUrl = "user_detail.php?id=" . $uid;
                                    if ($pt !== '' && $pid > 0) {
                                        $userDataUrl .= "&edit_table=" . urlencode($pt) . "&edit_id=" . $pid . "&support_id=" . $sno;
                                    }

                                    // Short, scannable 1-line summary for table
                                    $previewSource = $pSummary !== '' ? $pSummary : ($msg !== '' ? preg_replace('/\s+/', ' ', $msg) : 'No message content');
                                    $previewText = function_exists('mb_strimwidth')
                                        ? mb_strimwidth($previewSource, 0, 72, '...')
                                        : (strlen($previewSource) > 72 ? substr($previewSource, 0, 69) . '...' : $previewSource);

                                    $statusBadgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';
                                    if ($statusVal === 'Resolved') {
                                        $statusBadgeClass = 'bg-success-subtle text-success border border-success-subtle';
                                    } elseif ($statusVal === 'In Progress') {
                                        $statusBadgeClass = 'bg-info-subtle text-info border border-info-subtle';
                                    }

                                    $viewPayload = [
                                        'support_id'       => $sno,
                                        'user_id'          => $uid,
                                        'member_name'      => $memberName,
                                        'business_name'    => $bizName,
                                        'group_name'       => $groupName,
                                        'mobile'           => (string)($row['mobile'] ?? ''),
                                        'email'            => (string)($row['email'] ?? ''),
                                        'type'             => $issueType,
                                        'type_style'       => blfGetSupportTypeBadgeStyle($issueType),
                                        'status'           => $statusVal,
                                        'date'             => (string)($row['date'] ?? '-'),
                                        'message'          => $msg,
                                        'admin_note'       => $adminNote,
                                        'resolved_at'      => $resolvedAt,
                                        'user_data_url'    => $uid > 0 ? $userDataUrl : '',
                                        'punch_table'      => $pt,
                                        'punch_id'         => $pid,
                                        'punch_label'      => $punchMeta ? $punchMeta['label'] : '',
                                        'punch_field'      => $pField,
                                        'punch_summary'    => $pSummary,
                                        'punch_row'        => $punchRow,
                                        'punch_user_names' => $punchUserNames,
                                    ];
                                    $viewPayloadJson = htmlspecialchars(json_encode($viewPayload), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="fw-semibold text-muted">
                                        <?php echo $i; ?>
                                        <div class="fs-10 text-muted fw-normal">#<?php echo $sno; ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark fs-14">
                                            <?php echo htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                            <?php if ($bizName !== ''): ?>
                                                <span class="text-muted fs-11"><?php echo htmlspecialchars($bizName, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endif; ?>
                                            <?php if ($groupName !== ''): ?>
                                                <span class="badge bg-light text-secondary border fs-10"><?php echo htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8'); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column align-items-start gap-1">
                                            <span class="badge rounded-pill px-2 py-1 fs-11 fw-semibold" style="<?php echo blfGetSupportTypeBadgeStyle($issueType); ?>">
                                                <?php echo htmlspecialchars($issueType, ENT_QUOTES, 'UTF-8'); ?>
                                            </span>
                                            <?php if ($punchMeta): ?>
                                                <span class="badge rounded-pill px-2 py-1 fs-10 fw-semibold" style="<?php echo $punchMeta['badge_style']; ?>">
                                                    <?php echo htmlspecialchars($punchMeta['short'] . ($pid > 0 ? " #$pid" : ''), ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="text-dark fs-13 text-truncate" style="max-width: 260px;" title="<?php echo htmlspecialchars($previewSource, ENT_QUOTES, 'UTF-8'); ?>">
                                            <?php echo htmlspecialchars($previewText, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <?php if ($pField !== ''): ?>
                                            <div class="fs-11 text-warning-emphasis mt-1">
                                                <i class="ri-edit-box-line me-1"></i><?php echo htmlspecialchars($pField, ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill px-2 py-1 fs-11 fw-semibold <?php echo $statusBadgeClass; ?>">
                                            <?php echo htmlspecialchars($statusVal, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                    <td class="text-muted fs-12 text-nowrap"><?php echo htmlspecialchars($row['date'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <button type="button"
                                                onclick="openSupportViewModal(this)"
                                                data-view="<?php echo $viewPayloadJson; ?>"
                                                class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1 px-2 py-1"
                                                title="View Full Query Details">
                                                <i class="ri-eye-line fs-14"></i>
                                                <span class="fs-11 fw-semibold">View</span>
                                            </button>

                                            <?php if ($punchRow && $punchMeta):
                                                $payloadJson = htmlspecialchars(json_encode([
                                                    'support_id'       => $sno,
                                                    'table'            => $pt,
                                                    'category'         => $punchMeta['label'],
                                                    'punch_id'         => $pid,
                                                    'punch_field'      => $pField,
                                                    'message'          => $msg,
                                                    'member'           => $memberName,
                                                    'row'              => $punchRow,
                                                    'punch_user_names' => $punchUserNames,
                                                ]), ENT_QUOTES, 'UTF-8');
                                            ?>
                                                <button type="button"
                                                    onclick="openSupportPunchEdit(this)"
                                                    data-payload="<?php echo $payloadJson; ?>"
                                                    class="btn-action-icon btn-action-approve d-inline-flex align-items-center justify-content-center"
                                                    title="Edit Linked Punch Slip"
                                                    style="width:32px; height:32px;">
                                                    <i class="ri-edit-line fs-14"></i>
                                                </button>
                                            <?php endif; ?>

                                            <a href="<?php echo $filterHref(['did' => $sno]); ?>"
                                               onclick="return confirm('Are you sure you want to delete this enquiry?');"
                                               class="btn-action-icon btn-action-delete d-inline-flex align-items-center justify-content-center"
                                               title="Delete Enquiry"
                                               style="width:32px; height:32px; text-decoration:none;">
                                                <i class="ri-delete-bin-line fs-14"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php
                                    $i++;
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- View Query Detail Modal -->
    <div class="modal fade" id="supportViewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                    <div>
                        <h5 class="modal-title text-white serif-font fw-bold mb-0" id="sv_modal_title">Enquiry Details</h5>
                        <div class="fs-12 text-white-50" id="sv_modal_subtitle"></div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Member Info Card -->
                    <div class="p-3 rounded mb-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fs-11 text-muted text-uppercase fw-semibold">Member</div>
                                <div class="fs-16 fw-bold text-dark" id="sv_member_name">—</div>
                                <div class="fs-12 text-muted" id="sv_business_group"></div>
                            </div>
                            <div class="text-md-end">
                                <div id="sv_mobile_wrap" class="fs-13"></div>
                                <div id="sv_email_wrap" class="fs-12 text-muted"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Query Badges & Message -->
                    <div class="mb-3">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span id="sv_type_badge" class="badge rounded-pill px-3 py-1 fs-12 fw-semibold"></span>
                            <span id="sv_status_badge" class="badge rounded-pill px-3 py-1 fs-12 fw-semibold"></span>
                        </div>
                        <div class="p-3 rounded" style="background:#ffffff; border:1px solid #e2e8f0;">
                            <div class="fs-11 text-muted text-uppercase fw-semibold mb-1">Member Query / Message</div>
                            <div id="sv_message" class="fs-14 text-dark" style="white-space: pre-wrap;"></div>
                        </div>
                    </div>

                    <!-- Linked Punch Slip Section -->
                    <div id="sv_punch_section" class="mb-3" style="display:none;">
                        <div class="p-3 rounded" style="background:#fffbeb; border:1px solid #fde68a;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="fw-bold text-dark fs-13" id="sv_punch_header">Linked Punch Slip</div>
                                <span class="badge bg-warning text-dark" id="sv_punch_fields" style="display:none;"></span>
                            </div>
                            <div id="sv_punch_missing" class="fs-12 text-danger" style="display:none;">
                                <i class="ri-error-warning-line me-1"></i>This linked punch slip was deleted or could not be found.
                            </div>
                            <div class="row g-2" id="sv_punch_grid"></div>
                        </div>
                    </div>

                    <!-- Admin Resolution / Note Section -->
                    <div id="sv_resolution_section" class="p-3 rounded" style="background:#f0fdf4; border:1px solid #bbf7d0; display:none;">
                        <div class="fs-11 text-success text-uppercase fw-semibold mb-1">Admin Resolution / Note</div>
                        <div id="sv_admin_note" class="fs-13 text-dark"></div>
                        <div id="sv_resolved_at" class="fs-11 text-muted mt-1"></div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 border-top d-flex flex-wrap justify-content-between gap-2">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" id="sv_btn_edit_slip" class="btn btn-sm btn-success px-3" style="background-color:#0B4F37; border-color:#0B4F37; display:none;">
                            <i class="ri-edit-line me-1"></i>Edit Linked Slip
                        </button>
                        <a href="#" id="sv_btn_user_data" class="btn btn-sm btn-outline-primary px-3" style="display:none;">
                            <i class="ri-user-search-line me-1"></i>Open User Data
                        </a>
                        <button type="button" id="sv_btn_status" class="btn btn-sm btn-outline-dark px-3">
                            <i class="ri-checkbox-circle-line me-1"></i>Update Status
                        </button>
                    </div>
                    <button type="button" class="btn btn-sm btn-light px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Inline Edit Linked Punch Slip Modal -->
    <div class="modal fade" id="supportEditPunchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                    <h5 class="modal-title text-white serif-font fw-bold" id="supportPunchModalTitle"><i class="ri-edit-line me-2"></i>Edit Linked Punch Record</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?php echo $currentActionUrl; ?>">
                    <div class="modal-body p-4">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="update_sub_entry" value="1">
                        <input type="hidden" name="sub_table" id="sp_sub_table">
                        <input type="hidden" name="sub_id" id="sp_sub_id">
                        <input type="hidden" name="support_id" id="sp_support_id">

                        <div class="p-3 rounded mb-3" style="background:#fffbeb; border:1px solid #fde68a;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-bold text-dark fs-13" id="sp_request_header">Member Request</span>
                                <span class="badge bg-warning text-dark" id="sp_request_fields"></span>
                            </div>
                            <div class="fs-12 text-dark" id="sp_request_msg" style="white-space: pre-wrap;"></div>
                        </div>

                        <div class="row" id="sp_fields_container"></div>

                        <hr class="my-3">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-8">
                                <label class="form-label fs-12 fw-semibold text-dark mb-1">Admin Resolution Note (optional)</label>
                                <input type="text" name="admin_note" id="sp_admin_note" class="form-control form-control-sm" placeholder="e.g., Updated amount per member request">
                            </div>
                            <div class="col-md-4 pt-md-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="mark_resolved" value="1" id="sp_mark_resolved" checked>
                                    <label class="form-check-label fs-12 fw-semibold text-success" for="sp_mark_resolved">Mark Query Resolved</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light px-4 py-3 border-top">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">Save &amp; Update Slip</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Support Status / Note Modal -->
    <div class="modal fade" id="supportStatusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                    <h5 class="modal-title text-white serif-font fw-bold"><i class="ri-checkbox-circle-line me-2"></i>Update Enquiry Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?php echo $currentActionUrl; ?>">
                    <div class="modal-body p-4">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="update_support_status" value="1">
                        <input type="hidden" name="support_id" id="st_support_id">

                        <div class="mb-3">
                            <label class="form-label fs-13 fw-semibold text-dark">Status</label>
                            <select name="new_status" id="st_new_status" class="form-select">
                                <option value="Open">Open</option>
                                <option value="In Progress">In Progress</option>
                                <option value="Resolved">Resolved</option>
                            </select>
                        </div>
                        <div class="mb-1">
                            <label class="form-label fs-13 fw-semibold text-dark">Admin Note</label>
                            <textarea name="admin_note" id="st_admin_note" class="form-control" rows="3" placeholder="Optional note about action taken..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light px-4 py-3 border-top">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">Save Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    var BLF_PUNCH_USER_FIELDS = ['user_id', 'given_user_id', 'referral_user_id', 'member_id', 'with_user_id'];
    var BLF_FIELD_LABELS = {
        user_id: 'Submitted By',
        given_user_id: 'Given To Member',
        referral_user_id: 'Referred Member',
        member_id: 'Member',
        with_user_id: 'Met With Member',
        business_category: 'Business Category',
        referral_type: 'Referral Type',
        referral_status: 'Referral Status',
        referral_hot_rating: 'Hot Rating',
        meeting_date: 'Meeting Date',
        meeting_summary: 'Meeting Summary',
        initiated_by: 'Initiated By'
    };

    function blfFormatFieldLabel(key) {
        if (BLF_FIELD_LABELS[key]) return BLF_FIELD_LABELS[key];
        return key.replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
    }

    function openSupportViewModal(btn) {
        try {
            var d = JSON.parse(btn.getAttribute('data-view'));
            document.getElementById('sv_modal_title').innerText = 'Support Enquiry #' + (d.support_id || '');
            document.getElementById('sv_modal_subtitle').innerText = 'Submitted: ' + (d.date || '-');

            document.getElementById('sv_member_name').innerText = d.member_name || 'N/A';
            var bgParts = [];
            if (d.business_name) bgParts.push(d.business_name);
            if (d.group_name) bgParts.push('Chapter: ' + d.group_name);
            document.getElementById('sv_business_group').innerText = bgParts.join(' • ');

            var mobileWrap = document.getElementById('sv_mobile_wrap');
            mobileWrap.innerHTML = '';
            if (d.mobile) {
                var aTel = document.createElement('a');
                aTel.href = 'tel:' + d.mobile;
                aTel.className = 'text-dark text-decoration-none fw-medium';
                aTel.innerHTML = '<i class="ri-phone-line me-1 text-success"></i>';
                aTel.appendChild(document.createTextNode(d.mobile));
                mobileWrap.appendChild(aTel);
            }

            var emailWrap = document.getElementById('sv_email_wrap');
            emailWrap.innerHTML = '';
            if (d.email) {
                var aMail = document.createElement('a');
                aMail.href = 'mailto:' + d.email;
                aMail.className = 'text-muted text-decoration-none';
                aMail.innerHTML = '<i class="ri-mail-line me-1"></i>';
                aMail.appendChild(document.createTextNode(d.email));
                emailWrap.appendChild(aMail);
            }

            var typeBadge = document.getElementById('sv_type_badge');
            typeBadge.innerText = d.type || 'General Query';
            typeBadge.setAttribute('style', d.type_style || '');

            var statusBadge = document.getElementById('sv_status_badge');
            statusBadge.innerText = d.status || 'Open';
            statusBadge.className = 'badge rounded-pill px-3 py-1 fs-12 fw-semibold ' + (
                d.status === 'Resolved'
                    ? 'bg-success-subtle text-success border border-success-subtle'
                    : (d.status === 'In Progress'
                        ? 'bg-info-subtle text-info border border-info-subtle'
                        : 'bg-warning-subtle text-warning border border-warning-subtle')
            );

            document.getElementById('sv_message').innerText = d.message || 'No message content';

            var punchSec = document.getElementById('sv_punch_section');
            var punchGrid = document.getElementById('sv_punch_grid');
            var punchMissing = document.getElementById('sv_punch_missing');
            var punchFieldsBadge = document.getElementById('sv_punch_fields');
            punchGrid.innerHTML = '';

            var hasPunchRef = !!(d.punch_table && d.punch_id > 0);
            if (hasPunchRef) {
                punchSec.style.display = 'block';
                document.getElementById('sv_punch_header').innerText = (d.punch_label || d.punch_table) + ' (#' + d.punch_id + ')';
                if (d.punch_field) {
                    punchFieldsBadge.innerText = 'Requested: ' + d.punch_field;
                    punchFieldsBadge.style.display = 'inline-block';
                } else {
                    punchFieldsBadge.style.display = 'none';
                }

                if (d.punch_row) {
                    punchMissing.style.display = 'none';
                    var userNames = d.punch_user_names || {};
                    var reqLower = (d.punch_field || '').toLowerCase();
                    for (var k in d.punch_row) {
                        if (k === 'sno') continue;
                        var rawVal = d.punch_row[k];
                        var displayVal = (rawVal !== null && rawVal !== undefined && String(rawVal) !== '') ? String(rawVal) : '—';
                        if (BLF_PUNCH_USER_FIELDS.indexOf(k) !== -1 && rawVal && userNames[rawVal]) {
                            displayVal = userNames[rawVal] + ' (#' + rawVal + ')';
                        }
                        var isReq = reqLower && (reqLower.indexOf(k.toLowerCase()) !== -1 || reqLower.indexOf(k.replace(/_/g, ' ').toLowerCase()) !== -1);

                        var col = document.createElement('div');
                        col.className = 'col-md-6';
                        var box = document.createElement('div');
                        box.className = 'p-2 rounded bg-white border ' + (isReq ? 'border-warning' : '');
                        var lbl = document.createElement('div');
                        lbl.className = 'fs-10 text-muted text-uppercase fw-semibold';
                        lbl.innerText = blfFormatFieldLabel(k) + (isReq ? ' ★' : '');
                        var valDiv = document.createElement('div');
                        valDiv.className = 'fs-12 text-dark fw-medium text-break';
                        valDiv.innerText = displayVal;
                        box.appendChild(lbl);
                        box.appendChild(valDiv);
                        col.appendChild(box);
                        punchGrid.appendChild(col);
                    }
                } else {
                    punchMissing.style.display = 'block';
                }
            } else {
                punchSec.style.display = 'none';
            }

            var resSec = document.getElementById('sv_resolution_section');
            if (d.admin_note || d.resolved_at) {
                resSec.style.display = 'block';
                document.getElementById('sv_admin_note').innerText = d.admin_note || 'Marked as Resolved';
                document.getElementById('sv_resolved_at').innerText = d.resolved_at ? ('Resolved at: ' + d.resolved_at) : '';
            } else {
                resSec.style.display = 'none';
            }

            var viewModalEl = document.getElementById('supportViewModal');
            var btnUser = document.getElementById('sv_btn_user_data');
            if (d.user_data_url) {
                btnUser.href = d.user_data_url;
                btnUser.style.display = 'inline-flex';
            } else {
                btnUser.style.display = 'none';
            }

            var btnEdit = document.getElementById('sv_btn_edit_slip');
            if (hasPunchRef && d.punch_row) {
                btnEdit.style.display = 'inline-flex';
                btnEdit.onclick = function () {
                    var modalInst = bootstrap.Modal.getInstance(viewModalEl);
                    if (modalInst) modalInst.hide();
                    openSupportPunchEditPayload({
                        support_id: d.support_id,
                        table: d.punch_table,
                        category: d.punch_label || d.punch_table,
                        punch_id: d.punch_id,
                        punch_field: d.punch_field,
                        message: d.message,
                        member: d.member_name,
                        row: d.punch_row,
                        punch_user_names: d.punch_user_names || {}
                    });
                };
            } else {
                btnEdit.style.display = 'none';
            }

            document.getElementById('sv_btn_status').onclick = function () {
                var modalInst = bootstrap.Modal.getInstance(viewModalEl);
                if (modalInst) modalInst.hide();
                openSupportStatusModal(d.support_id, d.status, d.admin_note);
            };

            new bootstrap.Modal(viewModalEl).show();
        } catch (e) {
            console.error('Failed to open view modal:', e);
        }
    }

    function openSupportPunchEdit(btn) {
        try {
            var payload = JSON.parse(btn.getAttribute('data-payload'));
            openSupportPunchEditPayload(payload);
        } catch (e) {
            console.error('Failed to parse punch edit payload:', e);
        }
    }

    function openSupportPunchEditPayload(payload) {
        try {
            var row = payload.row || {};
            var userNames = payload.punch_user_names || {};

            document.getElementById('sp_sub_table').value = payload.table || '';
            document.getElementById('sp_sub_id').value = payload.punch_id || '';
            document.getElementById('sp_support_id').value = payload.support_id || '';
            document.getElementById('supportPunchModalTitle').innerText = 'Edit ' + (payload.category || 'Punch Record') + ' (#' + (payload.punch_id || '') + ')';
            document.getElementById('sp_request_header').innerText = 'Requested by ' + (payload.member || 'Member');
            document.getElementById('sp_request_fields').innerText = payload.punch_field ? ('Fields: ' + payload.punch_field) : 'Modification Request';
            document.getElementById('sp_request_fields').style.display = payload.punch_field ? 'inline-block' : 'none';
            document.getElementById('sp_request_msg').innerText = payload.message || '';
            document.getElementById('sp_admin_note').value = '';
            document.getElementById('sp_mark_resolved').checked = true;

            var container = document.getElementById('sp_fields_container');
            container.innerHTML = '';

            var longKeys = ['description', 'message', 'comment', 'agenda', 'meeting_summary', 'address'];
            var reqLower = (payload.punch_field || '').toLowerCase();

            for (var key in row) {
                if (key === 'sno' || key === 'user_id') continue;

                var isLong = longKeys.indexOf(key) !== -1;
                var colDiv = document.createElement('div');
                colDiv.className = (isLong ? 'col-12' : 'col-md-6') + ' mb-3';

                var label = document.createElement('label');
                label.className = 'form-label fs-12 fw-semibold text-dark';
                label.innerText = blfFormatFieldLabel(key).toUpperCase();

                if (BLF_PUNCH_USER_FIELDS.indexOf(key) !== -1 && row[key] && userNames[row[key]]) {
                    var nameHint = document.createElement('span');
                    nameHint.className = 'badge bg-light text-dark border ms-1 fw-normal';
                    nameHint.innerText = userNames[row[key]];
                    label.appendChild(nameHint);
                }

                var isHighlighted = reqLower && (reqLower.indexOf(key.toLowerCase()) !== -1 || reqLower.indexOf(key.replace(/_/g, ' ').toLowerCase()) !== -1);
                if (isHighlighted) {
                    var badge = document.createElement('span');
                    badge.className = 'badge bg-warning text-dark ms-1';
                    badge.innerText = 'Requested';
                    label.appendChild(badge);
                }

                var fieldEl;
                if (isLong) {
                    fieldEl = document.createElement('textarea');
                    fieldEl.rows = 2;
                } else {
                    fieldEl = document.createElement('input');
                    fieldEl.type = 'text';
                }
                fieldEl.name = key;
                fieldEl.value = row[key] !== null && row[key] !== undefined ? row[key] : '';
                fieldEl.className = 'form-control' + (isHighlighted ? ' border-warning bg-warning-subtle' : '');

                colDiv.appendChild(label);
                colDiv.appendChild(fieldEl);
                container.appendChild(colDiv);
            }

            new bootstrap.Modal(document.getElementById('supportEditPunchModal')).show();
        } catch (e) {
            console.error('Failed to open punch edit modal:', e);
        }
    }

    function openSupportStatusModal(supportId, currentStatus, currentNote) {
        document.getElementById('st_support_id').value = supportId;
        var nextStatus = 'Resolved';
        if (currentStatus === 'Resolved') nextStatus = 'Open';
        else if (currentStatus === 'Open') nextStatus = 'In Progress';
        document.getElementById('st_new_status').value = nextStatus;
        document.getElementById('st_admin_note').value = currentNote || '';
        new bootstrap.Modal(document.getElementById('supportStatusModal')).show();
    }
    </script>
<?php
    }
}

if (!function_exists('blfRenderUserPendingPunchRequestsCard')) {
    /**
     * Renders an Admin banner on user_detail.php listing any open slip modification requests for that user.
     */
    function blfRenderUserPendingPunchRequestsCard($punchRequests) {
        $openReqs = $punchRequests['open_requests'] ?? [];
        if (empty($openReqs)) {
            return;
        }
        $allowed = blfSupportAllowedPunchTables();
        ?>
        <div class="detail-card border border-warning btn-action-hide-pdf" style="background:#fffbeb;">
            <div class="detail-card-header" style="background:#fef3c7; border-bottom:1px solid #fde68a;">
                <h4 class="detail-card-title text-dark mb-0">
                    <i class="ri-error-warning-fill text-warning me-2"></i>Pending Member Punch Modification Requests
                </h4>
                <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold"><?php echo count($openReqs); ?> Open</span>
            </div>
            <div class="p-3">
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($openReqs as $req):
                        $pt = (string)($req['punch_table'] ?? '');
                        $pid = (int)($req['punch_id'] ?? 0);
                        $catLabel = $allowed[$pt]['label'] ?? $pt;
                        $fields = trim((string)($req['punch_field'] ?? ''));
                        $msg = trim((string)($req['message'] ?? ''));
                        $date = trim((string)($req['date'] ?? ''));
                    ?>
                        <div class="p-3 bg-white rounded border border-warning-subtle d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div style="flex:1; min-width:240px;">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span class="badge rounded-pill" style="<?php echo $allowed[$pt]['badge_style'] ?? ''; ?>">
                                        <?php echo htmlspecialchars($catLabel . " #$pid", ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <?php if ($fields !== ''): ?>
                                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                                            Fields: <?php echo htmlspecialchars($fields, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="text-muted fs-11"><?php echo htmlspecialchars($date, ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="fs-13 text-dark" style="white-space: pre-wrap;"><?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></div>
                            </div>
                            <button type="button" onclick="focusAndEditPunchRow('<?php echo htmlspecialchars($pt, ENT_QUOTES, 'UTF-8'); ?>', <?php echo $pid; ?>)" class="btn btn-sm btn-warning fw-semibold text-dark px-3">
                                <i class="ri-edit-line me-1"></i>Review &amp; Edit Slip
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
    }
}

if (!function_exists('blfRenderPunchRowQueryBadge')) {
    /**
     * Renders compact Open / Resolved support query badge cell inside a punch row on user_detail.php.
     */
    function blfRenderPunchRowQueryBadge($rowRequests) {
        if (empty($rowRequests)) {
            echo '<span class="text-muted fs-12">—</span>';
            return;
        }
        $latest = $rowRequests[0];
        $isResolved = strcasecmp((string)($latest['status'] ?? 'Open'), 'Resolved') === 0;
        $fields = trim((string)($latest['punch_field'] ?? ''));
        $msg = trim((string)($latest['message'] ?? ''));
        $note = trim((string)($latest['admin_note'] ?? ''));
        ?>
        <div class="d-flex flex-column align-items-start gap-1" style="max-width:240px;">
            <?php if (!$isResolved): ?>
                <span class="badge bg-warning text-dark fw-semibold">
                    <i class="ri-edit-box-line me-1"></i>Edit Requested
                </span>
            <?php else: ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold">
                    <i class="ri-check-line me-1"></i>Resolved
                </span>
            <?php endif; ?>
            <?php if ($fields !== ''): ?>
                <div class="fs-11 fw-semibold text-dark text-wrap"><?php echo htmlspecialchars($fields, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($msg !== ''): ?>
                <div class="fs-11 text-muted text-wrap"><?php echo htmlspecialchars(function_exists('mb_strimwidth') ? mb_strimwidth($msg, 0, 120, '...') : substr($msg, 0, 120), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($isResolved && $note !== ''): ?>
                <div class="fs-11 text-success text-wrap">Note: <?php echo htmlspecialchars($note, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
        </div>
        <?php
    }
}

if (!function_exists('blfRenderSubEntryEditModal')) {
    /**
     * Renders the enhanced #editSubEntryModal for user_detail.php with support-query context & resolution controls.
     */
    function blfRenderSubEntryEditModal() {
        ?>
        <!-- Edit Sub-Entry Pop-Up Modal -->
        <div class="modal fade" id="editSubEntryModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                    <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                        <h5 class="modal-title text-white serif-font fw-bold" id="modal_sub_title"><i class="ri-edit-line me-2"></i>Edit Entry Record</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="post">
                        <div class="modal-body p-4">
                            <input type="hidden" name="sub_table" id="modal_sub_table">
                            <input type="hidden" name="sub_id" id="modal_sub_id">
                            <input type="hidden" name="support_id" id="modal_support_id">

                            <div id="modal_request_banner" class="p-3 rounded mb-3 d-none" style="background:#fffbeb; border:1px solid #fde68a;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark fs-13"><i class="ri-customer-service-2-line me-1 text-warning"></i>Member Modification Query</span>
                                    <span class="badge bg-warning text-dark" id="modal_request_fields"></span>
                                </div>
                                <div class="fs-12 text-dark" id="modal_request_message" style="white-space: pre-wrap;"></div>
                            </div>

                            <div class="row" id="modal_fields_container"></div>

                            <div id="modal_resolve_box" class="mt-2 pt-3 border-top d-none">
                                <div class="row g-3 align-items-center">
                                    <div class="col-md-8">
                                        <label class="form-label fs-12 fw-semibold text-dark mb-1">Admin Resolution Note (optional)</label>
                                        <input type="text" name="admin_note" id="modal_admin_note" class="form-control form-control-sm" placeholder="e.g., Updated per member support request">
                                    </div>
                                    <div class="col-md-4 pt-md-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="mark_resolved" value="1" id="modal_mark_resolved" checked>
                                            <label class="form-check-label fs-12 fw-semibold text-success" for="modal_mark_resolved">Mark Query Resolved</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <input type="hidden" name="update_sub_entry" value="1">
                        </div>
                        <div class="modal-footer bg-light px-4 py-3 border-top">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">Update Entry</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
}

if (!function_exists('blfRenderSubEntryEditScript')) {
    /**
     * Renders JS handlers for editSubEntry(), focusAndEditPunchRow(), and ?edit_table=&edit_id= auto-open.
     */
    function blfRenderSubEntryEditScript($usersMap = [], $autoEditTable = '', $autoEditId = 0) {
        $usersMapJson = json_encode($usersMap ?: (object)[]);
        $autoTableJson = json_encode((string)$autoEditTable);
        $autoIdInt = (int)$autoEditId;
        ?>
        <script>
        window.BLF_USERS_MAP = <?php echo $usersMapJson; ?>;

        function editSubEntry(tableName, sno, rowJsonStr, reqJsonStr) {
            try {
                var row = JSON.parse(rowJsonStr);
                var req = null;
                if (reqJsonStr) {
                    try { req = JSON.parse(reqJsonStr); } catch (_) { req = null; }
                }

                document.getElementById('modal_sub_table').value = tableName;
                document.getElementById('modal_sub_id').value = sno;
                document.getElementById('modal_support_id').value = (req && req.sno) ? req.sno : '';

                var banner = document.getElementById('modal_request_banner');
                var resolveBox = document.getElementById('modal_resolve_box');
                var reqFieldsEl = document.getElementById('modal_request_fields');
                var reqMsgEl = document.getElementById('modal_request_message');
                var reqFieldsStr = (req && req.punch_field) ? req.punch_field : '';

                if (req && req.status !== 'Resolved') {
                    banner.classList.remove('d-none');
                    resolveBox.classList.remove('d-none');
                    reqFieldsEl.innerText = reqFieldsStr ? ('Fields: ' + reqFieldsStr) : 'Modification Request';
                    reqFieldsEl.style.display = reqFieldsStr ? 'inline-block' : 'none';
                    reqMsgEl.innerText = req.message || '';
                    document.getElementById('modal_admin_note').value = '';
                    document.getElementById('modal_mark_resolved').checked = true;
                } else {
                    banner.classList.add('d-none');
                    resolveBox.classList.add('d-none');
                }

                var container = document.getElementById('modal_fields_container');
                container.innerHTML = '';

                var longKeys = ['description', 'message', 'comment', 'agenda', 'meeting_summary', 'address'];
                var userIdKeys = ['given_user_id', 'with_user_id', 'member_id'];
                var reqLower = reqFieldsStr.toLowerCase();

                for (var key in row) {
                    if (key === 'sno' || key === 'user_id') continue;

                    var isLong = longKeys.indexOf(key) !== -1;
                    var colDiv = document.createElement('div');
                    colDiv.className = (isLong ? 'col-12' : 'col-md-6') + ' mb-3';

                    var label = document.createElement('label');
                    label.className = 'form-label fs-13 fw-semibold text-dark';
                    label.innerText = key.replace(/_/g, ' ').toUpperCase();

                    var isHighlighted = reqLower && (reqLower.indexOf(key.toLowerCase()) !== -1 || reqLower.indexOf(key.replace(/_/g, ' ').toLowerCase()) !== -1);
                    if (isHighlighted) {
                        var badge = document.createElement('span');
                        badge.className = 'badge bg-warning text-dark ms-1';
                        badge.innerText = 'Requested';
                        label.appendChild(badge);
                    }

                    var input;
                    if (isLong) {
                        input = document.createElement('textarea');
                        input.rows = 2;
                    } else {
                        input = document.createElement('input');
                        input.type = 'text';
                    }
                    input.name = key;
                    input.value = row[key] !== null && row[key] !== undefined ? row[key] : '';
                    input.className = 'form-control' + (isHighlighted ? ' border-warning bg-warning-subtle' : '');

                    colDiv.appendChild(label);
                    colDiv.appendChild(input);

                    if (userIdKeys.indexOf(key) !== -1 && window.BLF_USERS_MAP && row[key] && window.BLF_USERS_MAP[row[key]]) {
                        var hint = document.createElement('div');
                        hint.className = 'form-text fs-11 text-muted';
                        hint.innerText = 'Current Member: ' + window.BLF_USERS_MAP[row[key]];
                        colDiv.appendChild(hint);
                    }

                    container.appendChild(colDiv);
                }

                new bootstrap.Modal(document.getElementById('editSubEntryModal')).show();
            } catch (e) {
                console.error("Error editing sub entry:", e);
            }
        }

        function focusAndEditPunchRow(tableName, sno) {
            var rowEl = document.getElementById('punch-row-' + tableName + '-' + sno);
            if (rowEl) {
                rowEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                rowEl.classList.add('table-warning');
            }
            var btn = document.querySelector('[data-row-btn="' + tableName + '-' + sno + '"]');
            if (btn) {
                setTimeout(function() { btn.click(); }, 250);
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            var autoTable = <?php echo $autoTableJson; ?>;
            var autoId = <?php echo $autoIdInt; ?>;
            if (autoTable && autoId > 0) {
                focusAndEditPunchRow(autoTable, autoId);
            }
        });
        </script>
        <?php
    }
}
