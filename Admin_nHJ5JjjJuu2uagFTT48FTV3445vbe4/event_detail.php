<?php
/**
 * event_detail.php — Generates PDF report for an event including attendee attendance status (Present, Absent, Substitute, Pending) and remarks.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if(empty($_SESSION['admin_token']) && empty($_SESSION['ADMINits_ecom_b'])) {
    header('location:login.php'); exit;
}


include('config.php');

require __DIR__ . '/vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$event_id = intval($_GET['id'] ?? 0);
if (!$event_id) {
    die("Invalid Event ID");
}

// Fetch event details
$event_res = $con->query("SELECT * FROM admin_event_create WHERE sno = $event_id");
if (!$event_res || $event_res->num_rows == 0) {
    die("Event not found.");
}
$event = $event_res->fetch_assoc();

// Prepare user IDs
$uids = [];
if (!empty($event['user_id'])) {
    $uids = array_filter(array_map('intval', explode(',', $event['user_id'])));
}

// Fetch attendance status & remarks from notification table for this event
$attendance_map = [];
if (!empty($event['name']) && !empty($uids)) {
    $name_esc = mysqli_real_escape_string($con, $event['name']);
    $uids_str = implode(',', $uids);
    $n_res = $con->query("SELECT user_id, attend_status, attend_remark FROM notification WHERE user_id IN ($uids_str) AND LOWER(notification_title) = LOWER('$name_esc')");
    if ($n_res) {
        while ($n = $n_res->fetch_assoc()) {
            $attendance_map[$n['user_id']] = [
                'status' => !empty($n['attend_status']) ? trim($n['attend_status']) : 'Pending',
                'remark' => !empty($n['attend_remark']) ? trim($n['attend_remark']) : ''
            ];
        }
    }
}

// Fetch attendees details
$attendees = [];
if (!empty($uids)) {
    $uids_str = implode(',', $uids);
    $user_res = $con->query("SELECT u.sno, u.name, u.email, u.mobile, u.business_name, u.business_category, g.name as group_name 
        FROM user u 
        LEFT JOIN group_join gj ON u.sno = gj.user_id 
        LEFT JOIN `group` g ON gj.group_id = g.sno 
        WHERE u.sno IN ($uids_str)
        ORDER BY u.name ASC");
    if ($user_res) {
        while ($u = $user_res->fetch_assoc()) {
            $att_info = $attendance_map[$u['sno']] ?? ['status' => 'Pending', 'remark' => ''];
            $u['attend_status'] = $att_info['status'];
            $u['attend_remark'] = $att_info['remark'];
            $attendees[] = $u;
        }
    }
}

// Summary counts
$cnt_present    = 0;
$cnt_absent     = 0;
$cnt_substitute = 0;
$cnt_pending    = 0;

foreach ($attendees as $a) {
    $st = strtolower($a['attend_status']);
    if (strpos($st, 'present') !== false) {
        $cnt_present++;
    } elseif (strpos($st, 'absent') !== false) {
        $cnt_absent++;
    } elseif (strpos($st, 'substitute') !== false) {
        $cnt_substitute++;
    } else {
        $cnt_pending++;
    }
}

// Prepare HTML for PDF
$title = htmlspecialchars($event['name'] ?: 'Event Details');
$location = htmlspecialchars($event['location'] ?: 'N/A');
$start_date = htmlspecialchars($event['start_date_time'] ?: 'N/A');
$end_date = htmlspecialchars($event['end_date_time'] ?: 'N/A');
$about = nl2br(htmlspecialchars($event['about_event'] ?: 'No details provided.'));
$total_attendees = count($attendees);
$generated_at = date('d M Y, h:i A');

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Event Report - ' . $title . '</title>
    <style>
        body {
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
            color: #333;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #0B4F37;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        .company-title {
            font-size: 18px;
            font-weight: bold;
            color: #0B4F37;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .doc-title {
            font-size: 12px;
            color: #666;
            margin-top: 2px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            background: #f8faf9;
            border: 1px solid #e2e8f0;
        }
        .meta-table td {
            padding: 8px 12px;
            vertical-align: top;
            width: 50%;
        }
        .label {
            font-size: 9px;
            font-weight: bold;
            color: #0B4F37;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .value {
            font-size: 12px;
            font-weight: bold;
            color: #1e293b;
        }
        .summary-bar {
            background: #eef2f7;
            border: 1px solid #cbd5e1;
            padding: 8px 12px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 11px;
        }
        .summary-item {
            display: inline-block;
            margin-right: 15px;
            font-weight: bold;
        }
        .st-present { color: #15803d; }
        .st-absent { color: #b91c1c; }
        .st-substitute { color: #c2410c; }
        .st-pending { color: #64748b; }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #0B4F37;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 4px;
            margin-top: 15px;
            margin-bottom: 10px;
        }
        .about-box {
            background: #fff;
            border: 1px solid #e2e8f0;
            padding: 10px 12px;
            border-radius: 4px;
            font-size: 11px;
            color: #334155;
            margin-bottom: 15px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        .table th {
            background-color: #0B4F37;
            color: #ffffff;
            font-weight: bold;
            font-size: 10px;
            text-align: left;
            padding: 6px 8px;
            text-transform: uppercase;
        }
        .table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
        }
        .table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .badge {
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        .badge-present { background: #dcfce7; color: #15803d; }
        .badge-absent { background: #fee2e2; color: #b91c1c; }
        .badge-substitute { background: #ffedd5; color: #c2410c; }
        .badge-pending { background: #f1f5f9; color: #64748b; }
        .badge-group {
            background-color: #e6f4ea;
            color: #0B4F37;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 9px;
        }
        .footer {
            margin-top: 25px;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            font-size: 9px;
            color: #94a3b8;
        }
        .footer-left { float: left; }
        .footer-right { float: right; }
        .clear { clear: both; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company-title">BUSINESS LEADERS FORUM (BLF)</div>
        <div class="doc-title">Official Event Attendance &amp; Member Roster Report</div>
    </div>

    <table class="meta-table">
        <tr>
            <td>
                <div class="label">Event Title</div>
                <div class="value">' . $title . '</div>
            </td>
            <td>
                <div class="label">Location / Venue</div>
                <div class="value">' . $location . '</div>
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <div class="label">Event Date</div>
                <div class="value">' . $start_date . '</div>
            </td>
        </tr>
    </table>

    <div class="summary-bar">
        <span class="summary-item">Total Assigned: ' . $total_attendees . '</span>
        <span class="summary-item st-present">Present: ' . $cnt_present . '</span>
        <span class="summary-item st-absent">Absent: ' . $cnt_absent . '</span>
        <span class="summary-item st-substitute">Substitute: ' . $cnt_substitute . '</span>
        <span class="summary-item st-pending">Pending: ' . $cnt_pending . '</span>
    </div>

    <div class="section-title">About Event &amp; Agenda</div>
    <div class="about-box">' . $about . '</div>

    <div class="section-title">Member Attendance Roster (' . $total_attendees . ')</div>
';

if (!empty($attendees)) {
    $html .= '
    <table class="table">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 20%;">Member Name</th>
                <th style="width: 18%;">Business Name</th>
                <th style="width: 12%;">Group</th>
                <th style="width: 11%;">Mobile</th>
                <th style="width: 11%;">Attendance</th>
                <th style="width: 12%;">Remarks</th>
                <th style="width: 12%;">Signature</th>
            </tr>
        </thead>
        <tbody>';

    
    $sr = 1;
    foreach ($attendees as $att) {
        $m_name = htmlspecialchars($att['name'] ?: '—');
        $m_biz  = htmlspecialchars($att['business_name'] ?: '—');
        $m_grp  = htmlspecialchars($att['group_name'] ?: 'Unassigned');
        $m_mob  = htmlspecialchars($att['mobile'] ?: '—');
        $m_st   = $att['attend_status'] ?: 'Pending';
        $m_rem  = htmlspecialchars($att['attend_remark'] ?: '—');

        $st_lower = strtolower($m_st);
        if (strpos($st_lower, 'present') !== false) {
            $badge_cls = 'badge-present';
        } elseif (strpos($st_lower, 'absent') !== false) {
            $badge_cls = 'badge-absent';
        } elseif (strpos($st_lower, 'substitute') !== false) {
            $badge_cls = 'badge-substitute';
        } else {
            $badge_cls = 'badge-pending';
        }

        $html .= '
            <tr>
                <td>' . $sr++ . '</td>
                <td><strong>' . $m_name . '</strong></td>
                <td>' . $m_biz . '</td>
                <td><span class="badge-group">' . $m_grp . '</span></td>
                <td>' . $m_mob . '</td>
                <td><span class="badge ' . $badge_cls . '">' . htmlspecialchars($m_st) . '</span></td>
                <td>' . $m_rem . '</td>
                <td style="border-bottom: 1px solid #cbd5e1;"></td>
            </tr>';
    }


    $html .= '
        </tbody>
    </table>';
} else {
    $html .= '<p style="color: #64748b; font-style: italic;">No members assigned to this event.</p>';
}

$html .= '
    <div class="footer">
        <div class="footer-left">Generated on: ' . $generated_at . ' | BLF Admin System</div>
        <div class="footer-right">Confidential Document</div>
        <div class="clear"></div>
    </div>
</body>
</html>';

// Initialize Dompdf
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = "Event_Report_" . preg_replace('/[^a-zA-Z0-9_-]/', '_', $event['name']) . "_" . date('Y-m-d') . ".pdf";

// Clear output buffers to ensure clean PDF stream
while (ob_get_level()) {
    ob_end_clean();
}

$dompdf->stream($filename, ["Attachment" => false]);
exit;
