<?php
/**
 * Shared Mail Activity Logger & Live Mail Logs Viewer for BLF Admin, OtherPanel, and API.
 * Logs every email (automatic and admin-triggered) sent through sendBlfMail().
 */

if (!function_exists('blfEnsureMailLogSchema')) {
    function blfEnsureMailLogSchema($con) {
        static $ensured = false;
        if ($ensured || !$con || !empty($con->connect_errno)) {
            return;
        }
        $ensured = true;

        @$con->query("CREATE TABLE IF NOT EXISTS `mail_log` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `to_email` varchar(255) NOT NULL,
            `to_name` varchar(255) NOT NULL DEFAULT '',
            `subject` varchar(255) NOT NULL DEFAULT '',
            `channel` varchar(50) NOT NULL DEFAULT 'data',
            `category` varchar(60) NOT NULL DEFAULT 'General',
            `from_email` varchar(255) DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'unknown',
            `error_message` text DEFAULT NULL,
            `sent_at` datetime NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_channel` (`channel`),
            KEY `idx_status` (`status`),
            KEY `idx_sent_at` (`sent_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $colFrom = @$con->query("SHOW COLUMNS FROM `mail_log` LIKE 'from_email'");
        if ($colFrom && $colFrom->num_rows === 0) {
            @$con->query("ALTER TABLE `mail_log` ADD COLUMN `from_email` varchar(255) DEFAULT NULL AFTER `channel`");
        }
        $colCat = @$con->query("SHOW COLUMNS FROM `mail_log` LIKE 'category'");
        if ($colCat && $colCat->num_rows === 0) {
            @$con->query("ALTER TABLE `mail_log` ADD COLUMN `category` varchar(60) NOT NULL DEFAULT 'General' AFTER `channel`");
        }
        $colErr = @$con->query("SHOW COLUMNS FROM `mail_log` LIKE 'error_message'");
        if ($colErr && $colErr->num_rows === 0) {
            @$con->query("ALTER TABLE `mail_log` ADD COLUMN `error_message` text DEFAULT NULL AFTER `status`");
        }
    }
}

if (!function_exists('blfDetectMailCategory')) {
    function blfDetectMailCategory($channel, $subject) {
        $ch = strtolower(trim((string)$channel));
        $sub = strtolower(trim((string)$subject));
        $script = strtolower((string)($_SERVER['SCRIPT_NAME'] ?? ''));

        if ($ch === 'credentials' || strpos($sub, 'login credentials') !== false || strpos($sub, 'credentials') !== false) {
            return 'Credentials';
        }
        if ($ch === 'support' || strpos($sub, 'blf support') !== false || strpos($sub, 'support concern') !== false) {
            return 'Support Enquiry';
        }
        if (strpos($sub, 'attendance warning') !== false || strpos($sub, 'account blocked') !== false || strpos($sub, 'no-show') !== false || strpos($sub, 'uninformed monthly meeting') !== false) {
            return 'Meeting Warning / Block';
        }
        if ($ch === 'birthday' || $ch === 'anniversary' || strpos($script, 'celebrations.php') !== false || strpos($sub, 'birthday') !== false || strpos($sub, 'anniversary') !== false) {
            return 'Celebrations & Wishes';
        }
        if (strpos($script, 'subscriptions.php') !== false || strpos($script, 'subscription_reminders') !== false || strpos($sub, 'subscription') !== false || strpos($sub, 'membership') !== false || strpos($sub, 'renewal') !== false || strpos($sub, 'expir') !== false) {
            return 'Subscription';
        }
        if (strpos($script, 'event.php') !== false || strpos($sub, 'event') !== false || strpos($sub, 'monthly meeting') !== false) {
            return 'Meeting / Event';
        }
        if (strpos($script, 'notification.php') !== false) {
            return 'Notification';
        }
        if (strpos($sub, 'password reset') !== false) {
            return 'Password Reset';
        }
        if ($ch === 'data') {
            return 'Activity Slip';
        }
        return 'General';
    }
}

if (!function_exists('blfLogMailActivity')) {
    function blfLogMailActivity($toEmail, $toName, $subject, $channel, $status, $errorMessage = '', $fromEmail = '', $category = '') {
        try {
            $con = $GLOBALS['con'] ?? null;
            if (!$con || !($con instanceof mysqli) || !empty($con->connect_errno)) {
                return false;
            }
            blfEnsureMailLogSchema($con);

            $toEmailClean = mb_substr(trim((string)$toEmail), 0, 250);
            $toNameClean  = mb_substr(trim((string)$toName), 0, 250);
            $subjClean    = mb_substr(trim((string)$subject), 0, 250);
            $chanClean    = mb_substr(trim((string)$channel ?: 'data'), 0, 48);
            $catClean     = trim((string)$category) !== '' ? trim((string)$category) : blfDetectMailCategory($chanClean, $subjClean);
            $catClean     = mb_substr($catClean, 0, 58);
            $fromClean    = mb_substr(trim((string)$fromEmail), 0, 250);
            $statClean    = ($status === 'sent') ? 'sent' : 'failed';
            $errClean     = trim((string)$errorMessage);
            $now          = date('Y-m-d H:i:s');

            $stmt = @$con->prepare(
                "INSERT INTO `mail_log` (`to_email`, `to_name`, `subject`, `channel`, `category`, `from_email`, `status`, `error_message`, `sent_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            if (!$stmt) {
                return false;
            }
            $stmt->bind_param("sssssssss", $toEmailClean, $toNameClean, $subjClean, $chanClean, $catClean, $fromClean, $statClean, $errClean, $now);
            $ok = @$stmt->execute();
            @$stmt->close();
            return (bool)$ok;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('blfNormalizeMailLogFilters')) {
    function blfNormalizeMailLogFilters($raw = []) {
        $status = trim((string)($raw['status'] ?? ''));
        if (!in_array($status, ['sent', 'failed'], true)) {
            $status = '';
        }
        $dateFrom = trim((string)($raw['date_from'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
        $dateTo = trim((string)($raw['date_to'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = '';

        return [
            'status'    => $status,
            'channel'   => trim((string)($raw['channel'] ?? '')),
            'category'  => trim((string)($raw['category'] ?? '')),
            'q'         => trim((string)($raw['q'] ?? '')),
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
        ];
    }
}

if (!function_exists('blfFetchMailLogStats')) {
    function blfFetchMailLogStats($con) {
        blfEnsureMailLogSchema($con);
        $stats = ['total' => 0, 'sent_today' => 0, 'failed_today' => 0, 'sent_total' => 0, 'failed_total' => 0];
        $today = date('Y-m-d');
        $res = @$con->query(
            "SELECT
                COUNT(*) AS total_cnt,
                SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_cnt,
                SUM(CASE WHEN status != 'sent' THEN 1 ELSE 0 END) AS fail_cnt,
                SUM(CASE WHEN status = 'sent' AND DATE(sent_at) = '$today' THEN 1 ELSE 0 END) AS sent_today_cnt,
                SUM(CASE WHEN status != 'sent' AND DATE(sent_at) = '$today' THEN 1 ELSE 0 END) AS fail_today_cnt
             FROM `mail_log`"
        );
        if ($res && $row = $res->fetch_assoc()) {
            $stats['total']        = (int)($row['total_cnt'] ?? 0);
            $stats['sent_total']   = (int)($row['sent_cnt'] ?? 0);
            $stats['failed_total'] = (int)($row['fail_cnt'] ?? 0);
            $stats['sent_today']   = (int)($row['sent_today_cnt'] ?? 0);
            $stats['failed_today'] = (int)($row['fail_today_cnt'] ?? 0);
            $res->free();
        }
        return $stats;
    }
}

if (!function_exists('blfFetchMailLogs')) {
    function blfFetchMailLogs($con, $filters = [], $limit = 150) {
        blfEnsureMailLogSchema($con);
        $f = blfNormalizeMailLogFilters($filters);
        $limit = max(10, min(500, (int)$limit));

        $sql = "SELECT id, to_email, to_name, subject, channel, category, from_email, status, error_message, sent_at FROM `mail_log`";
        $conds = [];
        $types = '';
        $params = [];

        if ($f['status'] !== '') {
            $conds[] = ($f['status'] === 'sent') ? "status = 'sent'" : "status != 'sent'";
        }
        if ($f['channel'] !== '') {
            $conds[] = "channel = ?";
            $types .= 's';
            $params[] = $f['channel'];
        }
        if ($f['category'] !== '') {
            $conds[] = "category = ?";
            $types .= 's';
            $params[] = $f['category'];
        }
        if ($f['date_from'] !== '') {
            $conds[] = "DATE(sent_at) >= ?";
            $types .= 's';
            $params[] = $f['date_from'];
        }
        if ($f['date_to'] !== '') {
            $conds[] = "DATE(sent_at) <= ?";
            $types .= 's';
            $params[] = $f['date_to'];
        }
        if ($f['q'] !== '') {
            $like = '%' . $f['q'] . '%';
            $conds[] = "(to_email LIKE ? OR to_name LIKE ? OR subject LIKE ?)";
            $types .= 'sss';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if (!empty($conds)) {
            $sql .= " WHERE " . implode(' AND ', $conds);
        }
        $sql .= " ORDER BY id DESC LIMIT $limit";

        $stmt = $con->prepare($sql);
        if (!$stmt) return [];
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('blfHandleMailLogsAjax')) {
    function blfHandleMailLogsAjax($con) {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['ajax_mail_logs'])) {
            return;
        }
        header('Content-Type: application/json; charset=UTF-8');
        if (empty($_SESSION['admin_token']) && empty($_SESSION['ADMINits_ecom_b']) && empty($_SESSION['OTHER_token'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Session expired']);
            exit;
        }
        $filters = blfNormalizeMailLogFilters($_GET);
        echo json_encode([
            'ok'    => true,
            'stats' => blfFetchMailLogStats($con),
            'rows'  => blfFetchMailLogs($con, $filters, 150),
        ]);
        exit;
    }
}

if (!function_exists('blfRenderMailLogsPage')) {
    function blfRenderMailLogsPage($con, $selfUrl = 'mail_logs.php') {
        $filters = blfNormalizeMailLogFilters($_GET);
        $stats   = blfFetchMailLogStats($con);
        $rows    = blfFetchMailLogs($con, $filters, 150);

        $channels = [];
        $cRes = @$con->query("SELECT DISTINCT channel FROM `mail_log` WHERE channel != '' ORDER BY channel ASC");
        if ($cRes) {
            while ($c = $cRes->fetch_assoc()) $channels[] = $c['channel'];
            $cRes->free();
        }
        $categoryOptions = [
            'Subscription',
            'Meeting / Event',
            'Meeting Warning / Block',
            'Credentials',
            'Celebrations & Wishes',
            'Support Enquiry',
            'Notification',
            'Activity Slip',
            'Password Reset',
            'General',
        ];
        $safeSelf = htmlspecialchars((string)$selfUrl, ENT_QUOTES, 'UTF-8');
        $hasFilters = ($filters['status'] !== '' || $filters['channel'] !== '' || $filters['category'] !== '' || $filters['q'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '');
        ?>
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <div class="d-md-flex align-items-center justify-content-between mb-3">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Live Mail Sending Logs</h3>
                    <p class="text-muted mb-0 fs-13">Monitor every automatic &amp; admin-triggered email (Support, Warnings, Events, Celebrations, Credentials, Subscriptions).</p>
                </div>
                <div class="mt-2 mt-md-0 d-flex align-items-center gap-2">
                    <div class="form-check form-switch m-0 px-3 py-1 rounded-pill border bg-white d-flex align-items-center gap-2">
                        <input class="form-check-input m-0" type="checkbox" id="mlAutoRefresh" checked>
                        <label class="form-check-label fs-12 fw-semibold text-success" for="mlAutoRefresh">Live Auto-Refresh (5s)</label>
                    </div>
                    <button type="button" onclick="refreshMailLogsNow()" class="btn btn-sm btn-outline-success rounded-pill px-3">
                        <i class="ri-refresh-line me-1"></i>Refresh
                    </button>
                </div>
            </div>

            <!-- KPI Strip -->
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Sent Today</div>
                            <div class="fs-20 fw-bold text-success" id="mlStatSentToday"><?php echo $stats['sent_today']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#dcfce7;color:#166534;">
                            <i class="ri-mail-check-line fs-18"></i>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Failed Today</div>
                            <div class="fs-20 fw-bold text-danger" id="mlStatFailToday"><?php echo $stats['failed_today']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#fee2e2;color:#b91c1c;">
                            <i class="ri-mail-close-line fs-18"></i>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Total Sent</div>
                            <div class="fs-20 fw-bold text-dark" id="mlStatSentTotal"><?php echo $stats['sent_total']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#f1f5f9;color:#0B4F37;">
                            <i class="ri-send-plane-line fs-18"></i>
                        </span>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="blf-card-section p-3 h-100 d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted fs-11 fw-semibold text-uppercase">Total Failed</div>
                            <div class="fs-20 fw-bold text-warning" id="mlStatFailTotal"><?php echo $stats['failed_total']; ?></div>
                        </div>
                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#fef3c7;color:#b45309;">
                            <i class="ri-error-warning-line fs-18"></i>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="blf-card-section p-3 mb-3">
                <form method="get" action="<?php echo $safeSelf; ?>" id="mlFilterForm" class="row g-2 align-items-end">
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Status</label>
                        <select name="status" id="mlFilterStatus" class="form-select form-select-sm">
                            <option value="">All Statuses</option>
                            <option value="sent" <?php echo $filters['status'] === 'sent' ? 'selected' : ''; ?>>Sent</option>
                            <option value="failed" <?php echo $filters['status'] === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Mail Option / Category</label>
                        <select name="category" id="mlFilterCategory" class="form-select form-select-sm">
                            <option value="">All Options</option>
                            <?php foreach ($categoryOptions as $catOpt): ?>
                                <option value="<?php echo htmlspecialchars($catOpt, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filters['category'] === $catOpt ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($catOpt, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Channel</label>
                        <select name="channel" id="mlFilterChannel" class="form-select form-select-sm">
                            <option value="">All Channels</option>
                            <?php foreach ($channels as $ch): ?>
                                <option value="<?php echo htmlspecialchars($ch, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filters['channel'] === $ch ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($ch), ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">From Date</label>
                        <input type="date" name="date_from" id="mlFilterFrom" value="<?php echo htmlspecialchars($filters['date_from'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">To Date</label>
                        <input type="date" name="date_to" id="mlFilterTo" value="<?php echo htmlspecialchars($filters['date_to'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label fs-11 fw-semibold text-muted mb-1">Search</label>
                        <div class="d-flex gap-1">
                            <input type="text" name="q" id="mlFilterQ" value="<?php echo htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control form-control-sm" placeholder="Name / Email...">
                            <button type="submit" class="btn btn-sm btn-success px-2" style="background:#0B4F37; border-color:#0B4F37;" title="Apply Filter"><i class="ri-filter-3-line"></i></button>
                            <?php if ($hasFilters): ?>
                                <a href="<?php echo $safeSelf; ?>" class="btn btn-sm btn-outline-secondary px-2" title="Reset"><i class="ri-refresh-line"></i></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Logs Table -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table class="blf-table align-middle" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width:90px;">Status</th>
                                <th style="width:155px;">Category</th>
                                <th>Recipient</th>
                                <th>Subject</th>
                                <th style="width:150px;">Channel / Sender</th>
                                <th style="width:155px;">Sent At</th>
                            </tr>
                        </thead>
                        <tbody id="mlTableBody">
                            <?php if (!empty($rows)):
                                foreach ($rows as $r):
                                    $isSent = (($r['status'] ?? '') === 'sent');
                                    $catLabel = trim((string)($r['category'] ?? '')) ?: 'General';
                            ?>
                                <tr>
                                    <td>
                                        <span class="badge rounded-pill px-2 py-1 fs-11 <?php echo $isSent ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle'; ?>">
                                            <?php echo $isSent ? 'Sent' : 'Failed'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-11"><?php echo htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark fs-13"><?php echo htmlspecialchars($r['to_name'] ?: 'Member', ENT_QUOTES, 'UTF-8'); ?></div>
                                        <div class="fs-11 text-muted"><?php echo htmlspecialchars($r['to_email'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    </td>
                                    <td>
                                        <div class="fs-13 text-dark"><?php echo htmlspecialchars($r['subject'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if (!$isSent && !empty($r['error_message'])): ?>
                                            <div class="fs-11 text-danger mt-1"><i class="ri-error-warning-line me-1"></i><?php echo htmlspecialchars($r['error_message'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border fs-11"><?php echo htmlspecialchars(ucfirst((string)$r['channel']), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if (!empty($r['from_email'])): ?>
                                            <div class="fs-10 text-muted mt-1"><?php echo htmlspecialchars($r['from_email'], ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fs-12 text-muted text-nowrap"><?php echo htmlspecialchars($r['sent_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="5" class="text-center text-muted py-4 fs-13">No mail logs recorded yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
var ML_SELF_URL = <?php echo json_encode($selfUrl); ?>;
function escHtml(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}
function refreshMailLogsNow() {
    var params = new URLSearchParams();
    params.set('ajax_mail_logs', '1');
    params.set('status', document.getElementById('mlFilterStatus').value || '');
    params.set('category', document.getElementById('mlFilterCategory').value || '');
    params.set('channel', document.getElementById('mlFilterChannel').value || '');
    params.set('date_from', document.getElementById('mlFilterFrom').value || '');
    params.set('date_to', document.getElementById('mlFilterTo').value || '');
    params.set('q', document.getElementById('mlFilterQ').value || '');

    fetch(ML_SELF_URL + '?' + params.toString())
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data || !data.ok) return;
            if (data.stats) {
                document.getElementById('mlStatSentToday').innerText = data.stats.sent_today;
                document.getElementById('mlStatFailToday').innerText = data.stats.failed_today;
                document.getElementById('mlStatSentTotal').innerText = data.stats.sent_total;
                document.getElementById('mlStatFailTotal').innerText = data.stats.failed_total;
            }
            var tbody = document.getElementById('mlTableBody');
            if (!data.rows || !data.rows.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4 fs-13">No mail logs recorded yet.</td></tr>';
                return;
            }
            var html = '';
            data.rows.forEach(function(r) {
                var isSent = (r.status === 'sent');
                html += '<tr>' +
                    '<td><span class="badge rounded-pill px-2 py-1 fs-11 ' + (isSent ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle') + '">' + (isSent ? 'Sent' : 'Failed') + '</span></td>' +
                    '<td><span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-11">' + escHtml(r.category || 'General') + '</span></td>' +
                    '<td><div class="fw-bold text-dark fs-13">' + escHtml(r.to_name || 'Member') + '</div><div class="fs-11 text-muted">' + escHtml(r.to_email) + '</div></td>' +
                    '<td><div class="fs-13 text-dark">' + escHtml(r.subject) + '</div>' + (!isSent && r.error_message ? '<div class="fs-11 text-danger mt-1"><i class="ri-error-warning-line me-1"></i>' + escHtml(r.error_message) + '</div>' : '') + '</td>' +
                    '<td><span class="badge bg-light text-dark border fs-11">' + escHtml((r.channel || '').charAt(0).toUpperCase() + (r.channel || '').slice(1)) + '</span>' + (r.from_email ? '<div class="fs-10 text-muted mt-1">' + escHtml(r.from_email) + '</div>' : '') + '</td>' +
                    '<td class="fs-12 text-muted text-nowrap">' + escHtml(r.sent_at) + '</td>' +
                    '</tr>';
            });
            tbody.innerHTML = html;
        })
        .catch(function() {});
}
setInterval(function() {
    var cb = document.getElementById('mlAutoRefresh');
    if (cb && cb.checked) {
        refreshMailLogsNow();
    }
}, 5000);
</script>
        <?php
    }
}
