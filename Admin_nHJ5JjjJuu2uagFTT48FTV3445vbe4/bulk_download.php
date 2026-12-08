<?php
/**
 * bulk_download.php — Pure PHP Excel download handler, NO HTML output.
 * Called via POST from bulk_reports.php.
 * Uses INNER JOIN on user table to exclude orphaned records from deleted users.
 * Generates an executive branded header summary before data rows with Total Calculated Amount for BAC reports.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if(empty($_SESSION['admin_token']) && empty($_SESSION['ADMINits_ecom_b'])) {
    header('location:login.php'); exit;
}

if(!isset($_POST['download_report'])) {
    header('location:bulk_reports.php'); exit;
}

include('config.php');
include('PhpXlsxGenerator.php');

// ─── Input ───────────────────────────────────────────────────────────────────
$report_type = $_POST['report_type'] ?? '';
$group_id    = intval($_POST['group_id'] ?? 0);
$date_from   = trim($_POST['date_from'] ?? '');
$date_to     = trim($_POST['date_to']   ?? '');

// ─── Helpers ─────────────────────────────────────────────────────────────────
function getUsersMap($con) {
    $map = [];
    $res = $con->query("SELECT sno, name, business_name, email, mobile FROM user");
    if($res) while($r = $res->fetch_assoc()) $map[$r['sno']] = $r;
    return $map;
}

function getUserIdsForGroup($con, $group_id) {
    if(!$group_id) return [];
    $ids = [];
    $res = $con->query("SELECT user_id FROM group_join WHERE group_id=".intval($group_id));
    if($res) while($r = $res->fetch_assoc()) $ids[] = intval($r['user_id']);
    return $ids;
}

function dateWhere($con, $col, $from, $to) {
    $parts = [];
    if($from) $parts[] = "$col >= '".mysqli_real_escape_string($con, $from)."'";
    if($to)   $parts[] = "$col <= '".mysqli_real_escape_string($con, $to)."'";
    return $parts ? (' AND '.implode(' AND ', $parts)) : '';
}

function uName($users, $id) { return isset($users[$id]) ? ($users[$id]['name']          ?: '—') : '—'; }
function uBiz ($users, $id) { return isset($users[$id]) ? ($users[$id]['business_name'] ?: '—') : '—'; }

// Resolve Group Name & Date Filter Label for Executive Summary
$group_name = 'All Groups & Chapters';
if ($group_id > 0) {
    $g_res = $con->query("SELECT name, group_type FROM `group` WHERE sno = " . intval($group_id));
    if ($g_res && $g_row = $g_res->fetch_assoc()) {
        $group_name = $g_row['name'] . ($g_row['group_type'] ? ' (' . $g_row['group_type'] . ')' : '');
    }
}

$date_range = 'All Time';
if (!empty($date_from) && !empty($date_to)) {
    $date_range = "$date_from to $date_to";
} elseif (!empty($date_from)) {
    $date_range = "From $date_from onwards";
} elseif (!empty($date_to)) {
    $date_range = "Up to $date_to";
}

function streamExcel($filename, $report_title, $group_name, $date_range, $table_headers, $data_rows, $total_amount = null) {
    $rows = [];
    
    // Executive Branded Header Rows (shifted to Column B so Column A stays narrow for S.No)
    $rows[] = ['', 'BUSINESS LEADERS FORUM (BLF) - OFFICIAL ACTIVITY REPORT'];
    $rows[] = ['', 'Report Name:', $report_title];
    $rows[] = ['', 'Group / Chapter:', $group_name];
    $rows[] = ['', 'Date Range / Filter:', $date_range];
    
    if ($total_amount !== null) {
        $rows[] = ['', 'Total Amount Filed (Rs):', 'Rs. ' . number_format($total_amount, 2)];
    }
    
    $rows[] = ['', 'Total Records:', count($data_rows), 'Generated On:', date('d M Y, h:i A')];
    $rows[] = []; // Empty row separator
    
    // Table Headers
    $rows[] = $table_headers;
    
    // Data Rows
    if (!empty($data_rows)) {
        foreach ($data_rows as $dr) {
            $rows[] = $dr;
        }
        
        // Add total summary row at the bottom of data table if total_amount is calculated
        if ($total_amount !== null) {
            $footer = array_fill(0, count($table_headers), '');
            $footer[0] = '';
            $footer[1] = 'TOTAL AMOUNT FILED (Rs):';
            
            $amt_idx = array_search('Amount (Rs)', $table_headers);
            if ($amt_idx !== false) {
                $footer[$amt_idx] = 'Rs. ' . number_format($total_amount, 2);
            } else {
                $footer[count($table_headers) - 1] = 'Rs. ' . number_format($total_amount, 2);
            }
            
            $rows[] = []; // Empty row separator
            $rows[] = $footer; // Summary Total row
        }
    } else {
        $rows[] = ['', 'No activity records found for the selected filters.'];
    }

    while (ob_get_level()) {
        ob_end_clean();
    }

    $xlsx = CodexWorld\PhpXlsxGenerator::fromArray($rows);
    $xlsx->downloadAs($filename . '_' . date('Y-m-d') . '.xlsx');
    exit;
}

// ─── Data Setup ──────────────────────────────────────────────────────────────
$users     = getUsersMap($con);
$g_uids    = getUserIdsForGroup($con, $group_id);
$group_in  = ($group_id && !empty($g_uids)) ? implode(',', $g_uids) : '';

// Guard: group selected but has NO members — return empty Excel, not all records
if($group_id > 0 && empty($g_uids)) {
    while(ob_get_level()) ob_end_clean();
    $xlsx = CodexWorld\PhpXlsxGenerator::fromArray([
        ['', 'BUSINESS LEADERS FORUM (BLF) - OFFICIAL ACTIVITY REPORT'],
        ['', 'Group / Chapter:', $group_name],
        ['', 'Status:', 'This group has no members. No data to export.']
    ]);
    $xlsx->downloadAs('No_Data_' . date('Y-m-d') . '.xlsx');
    exit;
}


// ════════════════════════════════════════════════════════════════════════════
// 1. REFERRALS GIVEN
// ════════════════════════════════════════════════════════════════════════════
if($report_type === 'referral_given') {
    $table_headers = ['S.No','Member Name','Business','Referred To (Name)','Referred To (Email)','Referred To (Mobile)','Type','Status','Rating','Comment','Date'];
    $data_rows = [];
    $where = "WHERE 1=1";
    if($group_id && $group_in) $where .= " AND r.user_id IN ($group_in)";
    $where .= dateWhere($con, 'r.date', $date_from, $date_to);
    $res = $con->query("SELECT r.*, u.name as uname, u.business_name as ubiz
        FROM referral r
        INNER JOIN user u ON r.user_id = u.sno
        $where ORDER BY r.date DESC");
    $i = 1;
    if($res) while($r = $res->fetch_assoc()) {
        $data_rows[] = [
            $i++,
            $r['uname']               ?: '—',
            $r['ubiz']                ?: '—',
            uName($users, $r['referral_user_id']),
            $r['email']               ?: '—',
            $r['mobile']              ?: '—',
            $r['referral_type']       ?: '—',
            $r['referral_status']     ?: '—',
            $r['referral_hot_rating'] ?: '—',
            $r['comment']             ?: '—',
            $r['date']                ?: '—',
        ];
    }
    streamExcel('Referrals_Given', 'Referrals Given Report', $group_name, $date_range, $table_headers, $data_rows);
}

// ════════════════════════════════════════════════════════════════════════════
// 2. REFERRALS RECEIVED
// ════════════════════════════════════════════════════════════════════════════
if($report_type === 'referral_received') {
    $table_headers = ['S.No','Member Name','Business','Referred By (Name)','Referred By Business','Type','Status','Rating','Date'];
    $data_rows = [];
    $where = "WHERE 1=1";
    if($group_id && $group_in) $where .= " AND r.referral_user_id IN ($group_in)";
    $where .= dateWhere($con, 'r.date', $date_from, $date_to);
    $res = $con->query("SELECT r.*, u.name as recv_name, u.business_name as recv_biz
        FROM referral r
        INNER JOIN user u ON r.referral_user_id = u.sno
        $where ORDER BY r.date DESC");
    $i = 1;
    if($res) while($r = $res->fetch_assoc()) {
        $data_rows[] = [
            $i++,
            $r['recv_name']           ?: '—',
            $r['recv_biz']            ?: '—',
            uName($users, $r['user_id']),
            uBiz ($users, $r['user_id']),
            $r['referral_type']       ?: '—',
            $r['referral_status']     ?: '—',
            $r['referral_hot_rating'] ?: '—',
            $r['date']                ?: '—',
        ];
    }
    streamExcel('Referrals_Received', 'Referrals Received Report', $group_name, $date_range, $table_headers, $data_rows);
}

// ════════════════════════════════════════════════════════════════════════════
// 3. BAC GIVEN
// ════════════════════════════════════════════════════════════════════════════
if($report_type === 'bac_given') {
    $table_headers = ['S.No','Member Name','Business','Given To (Name)','Given To Business','Amount (Rs)','Category','Type','Description','Date'];
    $data_rows = [];
    $total_amount = 0.0;
    $where = "WHERE 1=1";
    if($group_id && $group_in) $where .= " AND t.user_id IN ($group_in)";
    $where .= dateWhere($con, 't.date', $date_from, $date_to);
    $res = $con->query("SELECT t.*, u.name as uname, u.business_name as ubiz
        FROM thankyou_given t
        INNER JOIN user u ON t.user_id = u.sno
        $where ORDER BY t.date DESC");
    $i = 1;
    if($res) while($r = $res->fetch_assoc()) {
        $amt = floatval($r['amount']);
        $total_amount += $amt;
        $data_rows[] = [
            $i++,
            $r['uname']             ?: '—',
            $r['ubiz']              ?: '—',
            uName($users, $r['given_user_id']),
            uBiz ($users, $r['given_user_id']),
            number_format($amt, 2),
            $r['business_category'] ?: '—',
            $r['referral_type']     ?: '—',
            $r['description']       ?: '—',
            $r['date']              ?: '—',
        ];
    }
    streamExcel('BAC_Given', 'Business ThankYou (BAC) Given Report', $group_name, $date_range, $table_headers, $data_rows, $total_amount);
}

// ════════════════════════════════════════════════════════════════════════════
// 4. BAC RECEIVED
// ════════════════════════════════════════════════════════════════════════════
if($report_type === 'bac_received') {
    $table_headers = ['S.No','Member Name','Business','Given By (Name)','Given By Business','Amount (Rs)','Category','Type','Date'];
    $data_rows = [];
    $total_amount = 0.0;
    $where = "WHERE 1=1";
    if($group_id && $group_in) $where .= " AND t.given_user_id IN ($group_in)";
    $where .= dateWhere($con, 't.date', $date_from, $date_to);
    $res = $con->query("SELECT t.*, u.name as recv_name, u.business_name as recv_biz
        FROM thankyou_given t
        INNER JOIN user u ON t.given_user_id = u.sno
        $where ORDER BY t.date DESC");
    $i = 1;
    if($res) while($r = $res->fetch_assoc()) {
        $amt = floatval($r['amount']);
        $total_amount += $amt;
        $data_rows[] = [
            $i++,
            $r['recv_name']         ?: '—',
            $r['recv_biz']          ?: '—',
            uName($users, $r['user_id']),
            uBiz ($users, $r['user_id']),
            number_format($amt, 2),
            $r['business_category'] ?: '—',
            $r['referral_type']     ?: '—',
            $r['date']              ?: '—',
        ];
    }
    streamExcel('BAC_Received', 'Business ThankYou (BAC) Received Report', $group_name, $date_range, $table_headers, $data_rows, $total_amount);
}

// ════════════════════════════════════════════════════════════════════════════
// 5. FEEDBACK GIVEN
// ════════════════════════════════════════════════════════════════════════════
if($report_type === 'feedback_given') {
    $table_headers = ['S.No','Member Name','Business','Given To (Name)','Given To Business','Message','Date'];
    $data_rows = [];
    $where = "WHERE 1=1";
    if($group_id && $group_in) $where .= " AND f.user_id IN ($group_in)";
    $where .= dateWhere($con, 'f.date', $date_from, $date_to);
    $res = $con->query("SELECT f.*, u.name as uname, u.business_name as ubiz
        FROM feedback_testimonial f
        INNER JOIN user u ON f.user_id = u.sno
        $where ORDER BY f.date DESC");
    $i = 1;
    if($res) while($r = $res->fetch_assoc()) {
        $data_rows[] = [
            $i++,
            $r['uname']           ?: '—',
            $r['ubiz']            ?: '—',
            uName($users, $r['member_id']),
            uBiz ($users, $r['member_id']),
            $r['message']         ?: '—',
            $r['date']            ?: '—',
        ];
    }
    streamExcel('Feedback_Given', 'Testimonials & Feedback Given Report', $group_name, $date_range, $table_headers, $data_rows);
}

// ════════════════════════════════════════════════════════════════════════════
// 6. FEEDBACK RECEIVED
// ════════════════════════════════════════════════════════════════════════════
if($report_type === 'feedback_received') {
    $table_headers = ['S.No','Member Name','Business','Given By (Name)','Given By Business','Message','Date'];
    $data_rows = [];
    $where = "WHERE 1=1";
    if($group_id && $group_in) $where .= " AND f.member_id IN ($group_in)";
    $where .= dateWhere($con, 'f.date', $date_from, $date_to);
    $res = $con->query("SELECT f.*, u.name as recv_name, u.business_name as recv_biz
        FROM feedback_testimonial f
        INNER JOIN user u ON f.member_id = u.sno
        $where ORDER BY f.date DESC");
    $i = 1;
    if($res) while($r = $res->fetch_assoc()) {
        $data_rows[] = [
            $i++,
            $r['recv_name']       ?: '—',
            $r['recv_biz']        ?: '—',
            uName($users, $r['user_id']),
            uBiz ($users, $r['user_id']),
            $r['message']         ?: '—',
            $r['date']            ?: '—',
        ];
    }
    streamExcel('Feedback_Received', 'Testimonials & Feedback Received Report', $group_name, $date_range, $table_headers, $data_rows);
}

// ════════════════════════════════════════════════════════════════════════════
// 7. P2P MEETINGS
// ════════════════════════════════════════════════════════════════════════════
if($report_type === 'p2p') {
    $table_headers = ['S.No','Member Name','Business','Met With (Name)','Met With Business','Initiated By','Location','Meeting Date','Agenda','Summary','Date'];
    $data_rows = [];
    $where = "WHERE (u1.sno IS NOT NULL OR u2.sno IS NOT NULL)";
    if($group_id && $group_in) $where .= " AND (m.user_id IN ($group_in) OR m.with_user_id IN ($group_in))";
    $where .= dateWhere($con, 'm.meeting_date', $date_from, $date_to);
    $res = $con->query("SELECT m.*, u1.name as uname, u1.business_name as ubiz
        FROM meeting_one_to_one m
        LEFT JOIN user u1 ON m.user_id      = u1.sno
        LEFT JOIN user u2 ON m.with_user_id = u2.sno
        $where ORDER BY m.meeting_date DESC");
    $i = 1;
    if($res) while($r = $res->fetch_assoc()) {
        $data_rows[] = [
            $i++,
            $r['uname']           ?: '—',
            $r['ubiz']            ?: '—',
            uName($users, $r['with_user_id']),
            uBiz ($users, $r['with_user_id']),
            $r['initiated_by']    ?: '—',
            $r['location']        ?: '—',
            $r['meeting_date']    ?: '—',
            $r['agenda']          ?: '—',
            $r['meeting_summary'] ?: '—',
            $r['date']            ?: '—',
        ];
    }
    streamExcel('P2P_Meetings', '1-on-1 Business Meetings (P2P) Report', $group_name, $date_range, $table_headers, $data_rows);
}

// Fallback
header('location:bulk_reports.php');
exit;
