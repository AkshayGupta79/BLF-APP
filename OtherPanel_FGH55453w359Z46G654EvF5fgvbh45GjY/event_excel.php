<?php
/**
 * event_excel.php — Downloads Event Attendance Roster in Excel (.xlsx) format
 * Lists members with Present, Absent, Substitute, or Pending attendance status and remarks.
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if(empty($_SESSION['admin_token']) && empty($_SESSION['ADMINits_ecom_b'])) {
    header('location:login.php'); exit;
}


include('config.php');
include('PhpXlsxGenerator.php');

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

// Calculate summary counts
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

// Build Excel Data
$excelData = [];

// Event Summary Header Rows
//$excelData[] = ['BHARTIYA LEADERSHIP FORUM (BLF) - EVENT ATTENDANCE ROSTER'];
//$excelData[] = ['Event Title:', $event['name'] ?: 'N/A'];
//$excelData[] = ['Location / Venue:', $event['location'] ?: 'N/A'];
//$excelData[] = ['Event Date:', $event['start_date_time'] ?: $event['end_date_time'] ?: 'N/A'];
//$excelData[] = ['Total Assigned Members:', count($attendees), 'Present:', $cnt_present, 'Absent:', $cnt_absent, 'Substitute:', $cnt_substitute, 'Pending:', $cnt_pending];
//$excelData[] = ['About Event / Agenda:', $event['about_event'] ?: 'N/A'];
$excelData[] = ['', 'BUSINESS LEADERS FORUM (BLF) - EVENT ATTENDANCE ROSTER'];
$excelData[] = ['', 'Event Title:', $event['name'] ?: 'N/A'];
$excelData[] = ['', 'Location / Venue:', $event['location'] ?: 'N/A'];
$excelData[] = ['', 'Event Date:', $event['start_date_time'] ?: $event['end_date_time'] ?: 'N/A'];
$excelData[] = ['', 'Total Assigned Members:', count($attendees), 'Present:', $cnt_present, 'Absent:', $cnt_absent, 'Substitute:', $cnt_substitute, 'Pending:', $cnt_pending];
$excelData[] = ['', 'About Event / Agenda:', $event['about_event'] ?: 'N/A'];

$excelData[] = []; // Empty row separator

// Member List Header
$excelData[] = [
    'S.No',
    'Member Name',
    'Business Name',
    'Category',
    'Group Name',
    'Mobile',
    'Email',
    'Attendance Status',
    'Remarks / Substitute Info',
    'Signature'
];


// Member Rows
if (!empty($attendees)) {
    $i = 1;
    foreach ($attendees as $att) {
        $excelData[] = [
            $i++,
            $att['name'] ?: '—',
            $att['business_name'] ?: '—',
            $att['business_category'] ?: '—',
            $att['group_name'] ?: 'Unassigned',
            $att['mobile'] ?: '—',
            $att['email'] ?: '—',
            $att['attend_status'] ?: 'Pending',
            $att['attend_remark'] ?: '—',
            '' // Blank field for physical signature during meeting
        ];
    }

} else {
    $excelData[] = ['No members assigned to this event.'];
}

// Clean output buffer before streaming Excel
while (ob_get_level()) {
    ob_end_clean();
}

$safe_title = preg_replace('/[^a-zA-Z0-9_-]/', '_', $event['name']);
$fileName = "Event_Attendance_" . $safe_title . "_" . date('Y-m-d') . ".xlsx";

$xlsx = CodexWorld\PhpXlsxGenerator::fromArray($excelData);
$xlsx->downloadAs($fileName);
exit;
