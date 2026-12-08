<?php 
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include('config.php');
include_once('mailer.php');

$user_id = $_GET['id'] ?? 0;
$user_id = (int)$user_id;
if(!$user_id){ die("User ID missing!"); }
$blf_csrf = blfGetCsrfToken();

// Handle 1-to-1 App Credentials Email Dispatch (POST + CSRF + Admin session protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_cred_mail') {
    if (empty($_SESSION['admin_token'])) {
        header("Location: login.php");
        exit;
    }
    if (!blfVerifyCsrfToken($_POST['csrf_token'] ?? '')) {
        header("Location: user_detail.php?" . http_build_query(['id' => $user_id, 'cred_msg' => 'failed', 'cred_err' => 'Invalid or expired security token.']));
        exit;
    }
    $mailRes = sendBlfCredentialsToUser($con, $user_id, true);
    $redir = [
        'id'         => $user_id,
        'cred_msg'   => $mailRes['ok'] ? 'sent' : 'failed',
        'cred_reset' => !empty($mailRes['reset_issued']) ? '1' : '0'
    ];
    if ($mailRes['ok']) {
        $redir['cred_email'] = $mailRes['email'];
    } else {
        $redir['cred_err'] = $mailRes['reason'];
    }
    header("Location: user_detail.php?" . http_build_query($redir));
    exit;
}

// Fetch target user info
$user_info_res = $con->query("SELECT * FROM user WHERE sno=$user_id");
$user_info = $user_info_res ? $user_info_res->fetch_assoc() : [];
$user_name = $_GET['name'] ?? $user_info['name'] ?? 'User';
$user_referral_code = $user_info['referral_code'] ?? '';

// Date Filter Parameters
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';

$date_where_sql = "";
if(!empty($from_date) && !empty($to_date)) {
    $safe_from = mysqli_real_escape_string($con, $from_date . " 00:00:00");
    $safe_to = mysqli_real_escape_string($con, $to_date . " 23:59:59");
    $date_where_sql = " AND (date >= '$safe_from' AND date <= '$safe_to')";
} elseif(!empty($from_date)) {
    $safe_from = mysqli_real_escape_string($con, $from_date . " 00:00:00");
    $date_where_sql = " AND date >= '$safe_from'";
} elseif(!empty($to_date)) {
    $safe_to = mysqli_real_escape_string($con, $to_date . " 23:59:59");
    $date_where_sql = " AND date <= '$safe_to'";
}

// Mappings
$users_map = [];
$users_map_by_referral = [];
$res = $con->query("SELECT sno, name, referral_code FROM user");
while($row = $res->fetch_assoc()){
    $users_map[$row['sno']] = $row['name'];
    $users_map_by_referral[$row['referral_code']] = $row['name'];
}

$groups_map = [];
$res = $con->query("SELECT sno, name FROM `group`");
while($row = $res->fetch_assoc()){
    $groups_map[$row['sno']] = $row['name'];
}

$groups_post_map = [];
$res = $con->query("SELECT sno, title FROM `group_post`");
while($row = $res->fetch_assoc()){
    $groups_post_map[$row['sno']] = $row['title'];
}

// Fetch Group Membership & Subscription Validity Details
$ug_stmt = $con->prepare("SELECT g.sno, g.name FROM group_join gj JOIN `group` g ON g.sno = gj.group_id WHERE gj.user_id = ? LIMIT 1");
$ug_stmt->bind_param("i", $user_id);
$ug_stmt->execute();
$ug_res = $ug_stmt->get_result();
$user_group_info = $ug_res ? $ug_res->fetch_assoc() : null;
$user_group_name = $user_group_info['name'] ?? 'Unassigned';
$ug_stmt->close();

$joining_date_raw = $user_info['date'] ?? '';
$joining_date_formatted = !empty($joining_date_raw) ? date('d M Y', strtotime($joining_date_raw)) : 'N/A';

$expiry_date_raw = $user_info['subscription_expired'] ?? '';
$expiry_date_formatted = !empty($expiry_date_raw) ? date('d M Y', strtotime($expiry_date_raw)) : 'Not Configured';

$today_date = date('Y-m-d');
$is_sub_expired = (!empty($expiry_date_raw) && $expiry_date_raw < $today_date);
$thirty_days_later = date('Y-m-d', strtotime('+30 days'));
$is_sub_expiring_soon = (!empty($expiry_date_raw) && $expiry_date_raw >= $today_date && $expiry_date_raw <= $thirty_days_later);
$is_sub_active = (!empty($expiry_date_raw) && $expiry_date_raw > $thirty_days_later);

$days_left = !empty($expiry_date_raw) ? max(0, (int)ceil((strtotime($expiry_date_raw) - strtotime($today_date)) / 86400)) : 0;
$days_overdue = !empty($expiry_date_raw) ? max(0, (int)floor((strtotime($today_date) - strtotime($expiry_date_raw)) / 86400)) : 0;

$user_sub_history = [];
$sub_hist_check = $con->query("SHOW TABLES LIKE 'user_subscriptions'");
if ($sub_hist_check && $sub_hist_check->num_rows > 0) {
    $sub_hist_stmt = $con->prepare("SELECT * FROM `user_subscriptions` WHERE user_id = ? ORDER BY created_at DESC, id DESC");
    $sub_hist_stmt->bind_param("i", $user_id);
    $sub_hist_stmt->execute();
    $sub_hist_res = $sub_hist_stmt->get_result();
    $user_sub_history = $sub_hist_res ? $sub_hist_res->fetch_all(MYSQLI_ASSOC) : [];
    $sub_hist_stmt->close();
}

// Query Datasets with Date Filters
// 1. Referrals Given
$q_ref_given = $con->query("SELECT * FROM `referral` WHERE user_id=$user_id $date_where_sql ORDER BY sno DESC");
$referrals_given = $q_ref_given ? $q_ref_given->fetch_all(MYSQLI_ASSOC) : [];

// 2. Referrals Received
$ref_rec_where = "(referral_user_id = '$user_id'";
if(!empty($user_referral_code)) {
    $ref_rec_where .= " OR referral_user_id = '$user_referral_code'";
}
$ref_rec_where .= ")";
$q_ref_rec = $con->query("SELECT * FROM `referral` WHERE $ref_rec_where $date_where_sql ORDER BY sno DESC");
$referrals_received = $q_ref_rec ? $q_ref_rec->fetch_all(MYSQLI_ASSOC) : [];

// 3. BAC Given (Thank You Given)
$q_bac_given = $con->query("SELECT * FROM `thankyou_given` WHERE user_id=$user_id $date_where_sql ORDER BY sno DESC");
$bac_given = $q_bac_given ? $q_bac_given->fetch_all(MYSQLI_ASSOC) : [];

// 4. BAC Received (Thank You Received)
$q_bac_rec = $con->query("SELECT * FROM `thankyou_given` WHERE given_user_id=$user_id $date_where_sql ORDER BY sno DESC");
$bac_received = $q_bac_rec ? $q_bac_rec->fetch_all(MYSQLI_ASSOC) : [];

// 5. Testimonials Given
$q_test_given = $con->query("SELECT * FROM `feedback_testimonial` WHERE user_id=$user_id $date_where_sql ORDER BY sno DESC");
$testimonials_given = $q_test_given ? $q_test_given->fetch_all(MYSQLI_ASSOC) : [];

// 6. Testimonials Received
$q_test_rec = $con->query("SELECT * FROM `feedback_testimonial` WHERE member_id=$user_id $date_where_sql ORDER BY sno DESC");
$testimonials_received = $q_test_rec ? $q_test_rec->fetch_all(MYSQLI_ASSOC) : [];

// 7. P2P 1-on-1 Meetings
$q_p2p = $con->query("SELECT * FROM `meeting_one_to_one` WHERE (user_id=$user_id OR with_user_id=$user_id) $date_where_sql ORDER BY sno DESC");
$p2p_meetings = $q_p2p ? $q_p2p->fetch_all(MYSQLI_ASSOC) : [];

$categorized_tables = [
    'referral_given' => [
        'title' => 'Referrals Given',
        'table_name' => 'referral',
        'rows' => $referrals_given,
        'hidden' => ['sno','status','user_id']
    ],
    'referral_received' => [
        'title' => 'Referrals Received',
        'table_name' => 'referral',
        'rows' => $referrals_received,
        'hidden' => ['sno','status','referral_user_id']
    ],
    'bac_given' => [
        'title' => 'BAC Given (Business Acknowledgment)',
        'table_name' => 'thankyou_given',
        'rows' => $bac_given,
        'hidden' => ['sno','status','user_id']
    ],
    'bac_received' => [
        'title' => 'BAC Received (Business Acknowledgment)',
        'table_name' => 'thankyou_given',
        'rows' => $bac_received,
        'hidden' => ['sno','status','given_user_id']
    ],
    'testimonials_given' => [
        'title' => 'Feedback Given (Testimonials)',
        'table_name' => 'feedback_testimonial',
        'rows' => $testimonials_given,
        'hidden' => ['sno','user_id']
    ],
    'testimonials_received' => [
        'title' => 'Feedback Received (Testimonials)',
        'table_name' => 'feedback_testimonial',
        'rows' => $testimonials_received,
        'hidden' => ['sno','member_id']
    ],
    'p2p_meetings' => [
        'title' => 'P2P 1-on-1 Meetings',
        'table_name' => 'meeting_one_to_one',
        'rows' => $p2p_meetings,
        'hidden' => ['sno']
    ]
];

// Handle Pure CSV Download Trigger (Opens natively in Excel & Apple Numbers on Mac/Windows)
if(isset($_GET['export']) && $_GET['export'] === 'excel') {
    $clean_filename = "BLF_Member_Report_" . preg_replace('/[^a-zA-Z0-9]/', '_', $user_name) . "_{$user_id}.csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $clean_filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    // UTF-8 BOM so Excel & Apple Numbers render international/special characters perfectly
    fputs($output, "\xEF\xBB\xBF");
    
    fputcsv($output, ["BLF MEMBER REPORT - " . strtoupper($user_name)]);
    if(!empty($from_date) || !empty($to_date)) {
        fputcsv($output, ["Date Range Filtered: " . ($from_date ?: 'Start') . " to " . ($to_date ?: 'End')]);
    }
    fputcsv($output, []);
    
    foreach($categorized_tables as $cat_key => $cat_data) {
        $title = $cat_data['title'];
        $rows = $cat_data['rows'];
        $hidden = $cat_data['hidden'];
        
        fputcsv($output, ["=== " . strtoupper($title) . " (" . count($rows) . " Records) ==="]);
        
        if(count($rows) > 0) {
            $header_row = [];
            foreach(array_keys($rows[0]) as $col_name) {
                if(in_array($col_name, $hidden)) continue;
                
                $header = ucwords(str_replace('_',' ',$col_name));
                if(stripos($col_name,'user_id') !== false) $header = 'Given By / User';
                if(stripos($col_name,'given_user_id') !== false) $header = 'Given To';
                if(stripos($col_name,'with_user_id') !== false) $header = 'Meeting With';
                if(stripos($col_name,'member_id') !== false) $header = 'Member';
                if(stripos($col_name,'referral_user_id') !== false) $header = 'Referral To / Code';
                
                $header_row[] = $header;
            }
            fputcsv($output, $header_row);
            
            foreach($rows as $row) {
                $data_row = [];
                foreach($row as $col_name => $cell) {
                    if(in_array($col_name, $hidden)) continue;
                    
                    if(stripos($col_name,'user_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                    if(stripos($col_name,'given_user_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                    if(stripos($col_name,'with_user_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                    if(stripos($col_name,'member_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                    if(stripos($col_name,'referral_user_id') !== false && isset($users_map_by_referral[$cell])) $cell = $users_map_by_referral[$cell];
                    
                    $data_row[] = $cell ?? '';
                }
                fputcsv($output, $data_row);
            }
        } else {
            fputcsv($output, ["No records registered in this section."]);
        }
        
        fputcsv($output, []);
    }
    
    fclose($output);
    exit;
}

// Handle Delete Entry from Sub-table
if(isset($_GET['del_table'], $_GET['del_id'])) {
    $del_table = mysqli_real_escape_string($con, $_GET['del_table']);
    $del_id = (int)$_GET['del_id'];
    
    if(in_array($del_table, ['referral', 'thankyou_given', 'meeting_one_to_one', 'feedback_testimonial'])) {
        $con->query("DELETE FROM `$del_table` WHERE sno=$del_id");
    }
    $query_string = "id=$user_id&name=".urlencode($user_name);
    if(!empty($from_date)) $query_string .= "&from_date=".urlencode($from_date);
    if(!empty($to_date)) $query_string .= "&to_date=".urlencode($to_date);
    header("Location: user_detail.php?$query_string");
    exit;
}

// Handle Update Entry from Sub-table Modal
if(isset($_POST['update_sub_entry'])) {
    $sub_table = mysqli_real_escape_string($con, $_POST['sub_table']);
    $sub_id = (int)$_POST['sub_id'];
    
    if(in_array($sub_table, ['referral', 'thankyou_given', 'meeting_one_to_one', 'feedback_testimonial'])) {
        $update_fields = [];
        foreach($_POST as $key => $val) {
            if(in_array($key, ['update_sub_entry', 'sub_table', 'sub_id'])) continue;
            $safe_key = mysqli_real_escape_string($con, $key);
            $safe_val = mysqli_real_escape_string($con, $val);
            $update_fields[] = "`$safe_key`='$safe_val'";
        }
        if(!empty($update_fields)) {
            $con->query("UPDATE `$sub_table` SET ".implode(', ', $update_fields)." WHERE sno=$sub_id");
        }
    }
    $query_string = "id=$user_id&name=".urlencode($user_name);
    if(!empty($from_date)) $query_string .= "&from_date=".urlencode($from_date);
    if(!empty($to_date)) $query_string .= "&to_date=".urlencode($to_date);
    header("Location: user_detail.php?$query_string");
    exit;
}

function is_image_column($column_name){
    $image_keywords = ['image','photo','screenshot','file','profile_image'];
    foreach($image_keywords as $kw){
        if(stripos($column_name, $kw) !== false) return true;
    }
    return false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Detail & Export | <?php echo htmlspecialchars($user_name); ?></title>
    
    <!-- Bootstrap 5.3 from cdnjs (most reliable CDN) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/vendor/flatpickr.min.css">
    <link href="assets/css/blf-theme.css?v=<?php echo time(); ?>" rel="stylesheet">

    <style>
        /* === GUARANTEED LAYOUT (works even if Bootstrap CDN slow) === */
        *, *::before, *::after { box-sizing: border-box; }
        body { background-color: #F4F7F5 !important; margin: 0; font-family: system-ui, -apple-system, sans-serif; }

        /* Hide Bootstrap modals without JS */
        .modal { display: none !important; }
        .modal.show { display: block !important; }

        /* Sticky top bar - always horizontal */
        .top-action-bar {
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8E5;
            padding: 12px 24px;
            position: sticky;
            top: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .top-action-bar > div,
        .top-action-bar > form { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

        /* Profile header card */
        .user-profile-header-card {
            background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%);
            border-radius: 16px;
            padding: 28px 32px;
            color: #FFFFFF;
            margin-bottom: 28px;
        }
        .detail-card {
            background: #FFFFFF;
            border: 1px solid #E2E8E5;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.03);
            margin-bottom: 24px;
            overflow: hidden;
        }
        .detail-card-header {
            background: #EBF1ED;
            padding: 16px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #E2E8E5;
        }
        .detail-card-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 18px;
            font-weight: 700;
            color: #0B4F37;
            margin: 0;
        }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { background: #F1F5F3; font-weight: 600; padding: 10px 12px; text-align: left; border-bottom: 2px solid #D1DDD8; color: #374151; text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px; }
        td { padding: 10px 12px; border-bottom: 1px solid #EEF2EF; vertical-align: middle; color: #374151; }
        tr:hover td { background: #F9FBFA; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 6px; border: 1px solid transparent; font-size: 13px; font-weight: 500; cursor: pointer; text-decoration: none; }
        .btn-danger { background: #DC2626; color: #fff; border-color: #DC2626; }
        .btn-success { background: #0B4F37; color: #fff; border-color: #0B4F37; }
        .btn-outline-secondary { background: transparent; color: #6B7280; border-color: #D1D5DB; }
        .btn-sm { padding: 4px 10px; font-size: 12px; }
        .form-control { border: 1px solid #D1D5DB; border-radius: 6px; padding: 5px 10px; font-size: 13px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 600; }

        /* Action Icon Buttons for Edit & Delete */
        .btn-action-icon {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .btn-action-edit {
            background-color: #FEF3C7;
            color: #D97706;
        }
        .btn-action-edit:hover {
            background-color: #FDE68A;
            color: #B45309;
        }
        .btn-action-delete {
            background-color: #FEE2E2;
            color: #DC2626;
        }
        .btn-action-delete:hover {
            background-color: #FCA5A5;
            color: #991B1B;
        }

        /* Print Media Styles */
        @media print {
            .btn-action-hide-pdf, .top-action-bar, .modal, .modal-backdrop { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .container { max-width: 100% !important; width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .user-profile-header-card { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; background: #004D36 !important; }
            .detail-card-header { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; background: #EBF1ED !important; }
            th { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; background: #F1F5F3 !important; }
        }
    </style>

</head>
<body>

    <!-- Sticky Top Control Bar with Date Range Filter & Download Options -->
    <div class="top-action-bar d-md-flex align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3 mb-2 mb-md-0">
            <button onclick="window.close()" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg> Close
            </button>
            <h5 class="serif-font fw-bold mb-0 text-dark">Member Data & Report</h5>
        </div>

        <!-- Native HTML Date Filter Form (Works 100% fail-safe on mobile & desktop) -->
        <form method="get" action="user_detail.php" class="d-flex align-items-center gap-2 flex-wrap mb-2 mb-md-0 btn-action-hide-pdf">
            <input type="hidden" name="id" value="<?php echo $user_id; ?>">
            <input type="hidden" name="name" value="<?php echo htmlspecialchars($user_name); ?>">
            
            <div class="d-flex align-items-center gap-1">
                <label class="fs-12 text-muted fw-semibold mb-0">From:</label>
                <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>" class="form-control form-control-sm" style="max-width: 145px;">
            </div>
            
            <div class="d-flex align-items-center gap-1">
                <label class="fs-12 text-muted fw-semibold mb-0">To:</label>
                <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>" class="form-control form-control-sm" style="max-width: 145px;">
            </div>
            
            <button type="submit" class="btn btn-sm btn-success px-3" style="background-color:#0B4F37; border-color:#0B4F37; border-radius: 8px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg> Filter
            </button>
            
            <?php if(!empty($from_date) || !empty($to_date)) { ?>
                <a href="user_detail.php?id=<?php echo $user_id; ?>&name=<?php echo urlencode($user_name); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="Clear Date Filter">
                    Reset
                </a>
            <?php } ?>
        </form>

        <!-- Credential & Export Options -->
        <div class="d-flex align-items-center gap-2 flex-wrap btn-action-hide-pdf">
            <?php
            $profPassInfo = password_get_info((string)($user_info['password'] ?? ''));
            $profIsHashed = !empty($profPassInfo['algo']);
            $profCredConfirm = $profIsHashed
                ? "This member's password is encrypted. Generate a fresh working temporary password and email it + subscription dates to " . ($user_info['email'] ?? 'this member') . " via official@blf.co.in?"
                : "Send BLF App login credentials & subscription dates privately to " . ($user_info['email'] ?? 'this member') . " via official@blf.co.in?";
            ?>
            <form method="post" style="display:inline; margin:0;" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode($profCredConfirm), ENT_QUOTES, 'UTF-8'); ?>);">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($blf_csrf); ?>">
                <input type="hidden" name="action" value="send_cred_mail">
                <button type="submit" class="btn btn-outline-success d-flex align-items-center gap-2 px-3 py-2" style="border-radius:8px; border-color:#0B4F37; color:#0B4F37;">
                    <i class="ri-mail-send-line"></i>
                    <span class="fw-bold fs-13">Send App Credentials</span>
                </button>
            </form>
            <button id="downloadPdf" class="btn btn-danger d-flex align-items-center gap-2 px-3 py-2" style="border-radius:8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><polyline points="9 15 12 18 15 15"></polyline></svg>
                <span class="fw-bold fs-13">Download PDF</span>
            </button>

            <?php 
            $excel_url = "user_detail.php?id={$user_id}&name=" . urlencode($user_name) . "&export=excel";
            if(!empty($from_date)) $excel_url .= "&from_date=" . urlencode($from_date);
            if(!empty($to_date)) $excel_url .= "&to_date=" . urlencode($to_date);
            ?>
            <a href="<?php echo $excel_url; ?>" class="btn btn-success d-flex align-items-center gap-2 px-3 py-2" style="background-color:#0B4F37; border-color:#0B4F37; border-radius:8px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 8l6 8M15 8l-6 8"/></svg>
                <span class="fw-bold fs-13">Export Excel</span>
            </a>
        </div>
    </div>


    <!-- Edit Sub-Entry Pop-Up Modal -->
    <div class="modal fade" id="editSubEntryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                    <h5 class="modal-title text-white serif-font fw-bold"><i class="ri-edit-line me-2"></i>Edit Entry Record</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post">
                    <div class="modal-body p-4">
                        <input type="hidden" name="sub_table" id="modal_sub_table">
                        <input type="hidden" name="sub_id" id="modal_sub_id">
                        
                        <div class="row" id="modal_fields_container">
                            <!-- Dynamically generated fields -->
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

    <!-- Main Content Body -->
    <div class="container py-4" id="pdfContent">

        <?php if (isset($_GET['cred_msg'])): ?>
            <?php if ($_GET['cred_msg'] === 'sent'): ?>
                <div class="alert alert-success d-flex align-items-center justify-content-between shadow-sm mb-3 btn-action-hide-pdf" role="alert">
                    <div>
                        <i class="ri-mail-check-line me-2"></i>
                        <strong>Credentials Sent!</strong> BLF App login credentials<?php echo (($_GET['cred_reset'] ?? '0') === '1') ? ' (with a fresh working temporary password)' : ''; ?> &amp; subscription details have been emailed privately to <strong><?php echo htmlspecialchars($_GET['cred_email'] ?? ''); ?></strong> via <code>official@blf.co.in</code>.
                    </div>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();" aria-label="Close"></button>
                </div>
            <?php else: ?>
                <div class="alert alert-danger d-flex align-items-center justify-content-between shadow-sm mb-3 btn-action-hide-pdf" role="alert">
                    <div>
                        <i class="ri-error-warning-line me-2"></i>
                        <strong>Email Failed:</strong> <?php echo htmlspecialchars($_GET['cred_err'] ?? 'Could not dispatch credential email.'); ?>
                    </div>
                    <button type="button" class="btn-close" onclick="this.parentElement.remove();" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- User Profile Summary Header -->
        <div class="user-profile-header-card d-md-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-4">
                <?php 
                $avatar = (!empty($user_info['profile_image']) && file_exists("../img/".$user_info['profile_image']))
                    ? "../img/".htmlspecialchars($user_info['profile_image'])
                    : "assets/images/users/avatar-1.jpg";
                ?>
                <img src="<?php echo $avatar; ?>" alt="Profile" class="rounded-circle border border-2 border-white" style="width: 72px; height: 72px; object-fit: cover;">
                <div>
                    <h2 class="serif-font text-white fw-bold mb-1"><?php echo htmlspecialchars($user_name); ?></h2>
                    <div class="fs-14 opacity-90 mb-1">
                        <i class="ri-building-line me-1"></i><?php echo htmlspecialchars($user_info['business_name'] ?? 'N/A'); ?>
                        <?php if(!empty($user_info['business_category'])) { ?>
                            <span class="badge bg-white text-dark ms-2 opacity-100"><?php echo htmlspecialchars($user_info['business_category']); ?></span>
                        <?php } ?>
                    </div>
                    <div class="fs-13 opacity-75">
                        <i class="ri-mail-line me-1"></i><?php echo htmlspecialchars($user_info['email'] ?? 'N/A'); ?> | 
                        <i class="ri-phone-line me-1"></i><?php echo htmlspecialchars($user_info['mobile'] ?? 'N/A'); ?>
                    </div>
                </div>
            </div>
            <div class="mt-3 mt-md-0 text-md-end">
                <?php if(!empty($user_info['referral_code'])) { ?>
                    <div class="fs-12 text-uppercase opacity-75">Referral Code</div>
                    <div class="badge bg-white text-dark fs-14 font-monospace px-3 py-2 mt-1"><?php echo htmlspecialchars($user_info['referral_code']); ?></div>
                <?php } ?>
                <?php if(!empty($from_date) || !empty($to_date)) { ?>
                    <div class="mt-2 text-warning fs-12 font-monospace">
                        <i class="ri-filter-3-line"></i> Filtered: <?php echo $from_date ?: 'Start'; ?> to <?php echo $to_date ?: 'End'; ?>
                    </div>
                <?php } ?>
            </div>
        </div>

        <!-- Group Membership & Annual Subscription Card -->
        <div class="detail-card mb-4" style="border-left: 4px solid #0B4F37 !important;">
            <div class="detail-card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-18 text-warning"><i class="ri-vip-crown-line"></i></span>
                    <h4 class="detail-card-title mb-0">Group Membership & Annual Subscription</h4>
                </div>
                <div>
                    <a href="subscriptions.php?search=<?php echo urlencode($user_name); ?>" target="_blank" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1 btn-action-hide-pdf" style="font-size: 12px; font-weight: 600;">
                        <i class="ri-external-link-line"></i> Manage in Subscriptions Panel
                    </a>
                </div>
            </div>
            <div class="p-3">
                <div class="row g-3">
                    <!-- Chapter / Group -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-3 bg-light rounded border">
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">
                                <i class="ri-community-line text-success me-1"></i>Chapter / Group
                            </span>
                            <span class="fs-14 fw-bold text-dark">
                                <?php echo htmlspecialchars($user_group_name); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Member Joining Date -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-3 bg-light rounded border">
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">
                                <i class="ri-calendar-check-line text-primary me-1"></i>Joining Date
                            </span>
                            <span class="fs-14 fw-bold text-dark">
                                <?php echo htmlspecialchars($joining_date_formatted); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Membership Expiry Date -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-3 bg-light rounded border">
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">
                                <i class="ri-time-line text-warning me-1"></i>Membership Expiry
                            </span>
                            <span class="fs-14 fw-bold <?php echo $is_sub_expired ? 'text-danger' : ($is_sub_expiring_soon ? 'text-warning' : 'text-dark'); ?>">
                                <?php echo htmlspecialchars($expiry_date_formatted); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Status Badge -->
                    <div class="col-md-3 col-sm-6">
                        <div class="p-3 bg-light rounded border">
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">
                                <i class="ri-shield-check-line text-info me-1"></i>Account & Validity
                            </span>
                            <div>
                                <?php if (intval($user_info['status'] ?? 1) === 0): ?>
                                    <span class="badge bg-danger px-2 py-1 fs-12 fw-bold d-inline-block mb-1">
                                        <i class="ri-forbid-line me-1"></i>Account Blocked
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-12 fw-semibold d-inline-block mb-1">
                                        <i class="ri-checkbox-circle-line me-1"></i>Active Account
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($is_sub_expired): ?>
                                    <span class="badge bg-danger px-2 py-1 fs-11 fw-semibold">
                                        <i class="ri-close-circle-line me-1"></i>Expired (<?php echo $days_overdue; ?>d overdue)
                                    </span>
                                <?php elseif ($is_sub_expiring_soon): ?>
                                    <span class="badge bg-warning text-dark px-2 py-1 fs-11 fw-bold">
                                        <i class="ri-alarm-warning-line me-1"></i>Expiring Soon (<?php echo $days_left; ?>d left)
                                    </span>
                                <?php elseif ($is_sub_active): ?>
                                    <span class="badge bg-light text-muted border px-2 py-1 fs-11">
                                        <i class="ri-time-line me-1"></i><?php echo $days_left; ?>d left
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary-subtle text-secondary px-2 py-1 fs-11">Not Configured</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($user_sub_history)): ?>
                    <div class="mt-3 pt-3 border-top" id="subscription-history">
                        <span class="fs-12 fw-bold text-muted d-block mb-2">
                            <i class="ri-history-line me-1"></i>Subscription History (<?php echo count($user_sub_history); ?>):
                        </span>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 fs-12">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 140px;">Updated On</th>
                                        <th style="width: 210px;">Period (Start &rarr; Expiry)</th>
                                        <th>Remarks / Note</th>
                                        <th style="width: 90px;" class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($user_sub_history as $h): ?>
                                        <tr>
                                            <td class="text-muted"><?php echo !empty($h['created_at']) ? date('d M Y, h:i A', strtotime($h['created_at'])) : '-'; ?></td>
                                            <td class="fw-bold text-dark">
                                                <?php echo !empty($h['joining_date']) ? date('d M Y', strtotime($h['joining_date'])) . ' &rarr; ' : ''; ?><?php echo !empty($h['expiry_date']) ? date('d M Y', strtotime($h['expiry_date'])) : '-'; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($h['remarks'] ?: 'Standard update'); ?></td>
                                            <td class="text-center">
                                                <?php echo ($h['status'] == 1) ? '<span class="badge bg-success fs-10">Active</span>' : '<span class="badge bg-danger fs-10">Inactive</span>'; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Categorized Data Section Cards -->
        <?php foreach($categorized_tables as $cat_key => $cat_data): 
            $title = $cat_data['title'];
            $db_table = $cat_data['table_name'];
            $rows = $cat_data['rows'];
            $hidden = $cat_data['hidden'];
        ?>
            <div class="detail-card">
                <div class="detail-card-header">
                    <h4 class="detail-card-title"><?php echo htmlspecialchars($title); ?></h4>
                    <span class="badge bg-white text-dark border px-3 py-1 rounded-pill fw-semibold"><?php echo count($rows); ?> Records</span>
                </div>
                <div class="p-0">
                    <?php if(count($rows) > 0): ?>
                        <div class="table-responsive">
                            <table class="blf-table align-middle">
                                <thead>
                                    <tr>
                                        <?php foreach(array_keys($rows[0]) as $col_name): 
                                            if(in_array($col_name, $hidden)) continue;

                                            $header = ucwords(str_replace('_',' ',$col_name));
                                            if(stripos($col_name,'user_id') !== false) $header = 'Given By / User';
                                            if(stripos($col_name,'given_user_id') !== false) $header = 'Given To';
                                            if(stripos($col_name,'with_user_id') !== false) $header = 'Meeting With';
                                            if(stripos($col_name,'member_id') !== false) $header = 'Member';
                                            if(stripos($col_name,'referral_user_id') !== false) $header = 'Referral To / Code';
                                        ?>
                                            <th><?php echo htmlspecialchars($header); ?></th>
                                        <?php endforeach; ?>
                                        <th class="text-center btn-action-hide-pdf" style="width: 100px;">Admin Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($rows as $row): 
                                        $row_json = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr>
                                            <?php foreach($row as $col_name => $cell): 
                                                if(in_array($col_name, $hidden)) continue;

                                                if(stripos($col_name,'user_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                                                if(stripos($col_name,'given_user_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                                                if(stripos($col_name,'with_user_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                                                if(stripos($col_name,'member_id') !== false && isset($users_map[$cell])) $cell = $users_map[$cell];
                                                if(stripos($col_name,'referral_user_id') !== false && isset($users_map_by_referral[$cell])) $cell = $users_map_by_referral[$cell];
                                            ?>
                                                <td>
                                                    <?php 
                                                    if(is_image_column($col_name) && !empty($cell)):
                                                        echo '<img src="'.htmlspecialchars($cell).'" class="rounded border" style="max-width:60px; max-height:60px; object-fit:cover;" alt="image">';
                                                    else:
                                                        echo htmlspecialchars($cell);
                                                    endif;
                                                    ?>
                                                </td>
                                            <?php endforeach; ?>
                                             <td class="text-center btn-action-hide-pdf">
                                                 <div class="d-flex align-items-center justify-content-center gap-2">
                                                     <button type="button" onclick="editSubEntry('<?php echo $db_table; ?>', '<?php echo $row['sno']; ?>', '<?php echo $row_json; ?>')" class="btn-action-icon btn-action-edit" title="Edit Entry Record">
                                                         <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                     </button>
                                                     <a href="user_detail.php?id=<?php echo $user_id; ?>&name=<?php echo urlencode($user_name); ?>&del_table=<?php echo $db_table; ?>&del_id=<?php echo $row['sno']; ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>" onclick="return confirm('Are you sure you want to delete this record entry?');" class="btn-action-icon btn-action-delete" title="Delete Entry Record">
                                                         <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                     </a>
                                                 </div>
                                             </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="p-4 text-center text-muted">
                            <i class="ri-folder-info-line fs-24 mb-2 d-block"></i> No records registered in this section <?php echo (!empty($from_date) || !empty($to_date)) ? 'for selected dates' : ''; ?>.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

    </div>

    <!-- Direct PDF Libraries (Preloaded for immediate availability) -->
    <script src="assets/js/vendor/bootstrap.bundle.min.js"></script>
    <script src="assets/js/vendor/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://unpkg.com/html2pdf.js@0.10.1/dist/html2pdf.bundle.min.js"></script>

    <script>
    function editSubEntry(tableName, sno, rowJsonStr) {
        try {
            var row = JSON.parse(rowJsonStr);
            document.getElementById('modal_sub_table').value = tableName;
            document.getElementById('modal_sub_id').value = sno;
            
            var container = document.getElementById('modal_fields_container');
            container.innerHTML = '';
            
            for (var key in row) {
                if (key === 'sno' || key === 'user_id') continue;
                
                var colDiv = document.createElement('div');
                colDiv.className = 'col-md-6 mb-3';
                
                var label = document.createElement('label');
                label.className = 'form-label fs-13 fw-semibold text-dark';
                label.innerText = key.replace(/_/g, ' ').toUpperCase();
                
                var input = document.createElement('input');
                input.type = 'text';
                input.name = key;
                input.value = row[key] || '';
                input.className = 'form-control';
                
                colDiv.appendChild(label);
                colDiv.appendChild(input);
                container.appendChild(colDiv);
            }
            
            var modal = new bootstrap.Modal(document.getElementById('editSubEntryModal'));
            modal.show();
        } catch(e) {
            console.error("Error editing sub entry:", e);
        }
    }

    // Direct PDF File Download Handler
    document.getElementById('downloadPdf').addEventListener('click', function () {
        const button = document.getElementById('downloadPdf');
        button.disabled = true;
        button.innerHTML = '<span class="fw-bold fs-13">Downloading PDF...</span>';

        const actionCols = document.querySelectorAll('.btn-action-hide-pdf');
        actionCols.forEach(col => col.style.display = 'none');

        const element = document.getElementById('pdfContent');
        const filename = "BLF_Member_Report_<?php echo preg_replace('/[^a-zA-Z0-9]/', '_', $user_name); ?>_<?php echo $user_id; ?>.pdf";

        const opt = {
            margin:       [8, 8, 8, 8],
            filename:     filename,
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true, logging: false },
            jsPDF:        { unit: 'mm', format: 'a3', orientation: 'landscape' }
        };

        if (typeof html2pdf !== 'undefined') {
            html2pdf().set(opt).from(element).save().then(function() {
                actionCols.forEach(col => col.style.display = '');
                button.disabled = false;
                button.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><polyline points="9 15 12 18 15 15"></polyline></svg> <span class="fw-bold fs-13">Download PDF</span>';
            }).catch(function(err) {
                console.error("PDF Download error:", err);
                window.print();
                actionCols.forEach(col => col.style.display = '');
                button.disabled = false;
                button.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><polyline points="9 15 12 18 15 15"></polyline></svg> <span class="fw-bold fs-13">Download PDF</span>';
            });
        } else {
            // Fallback print silently
            window.print();
            actionCols.forEach(col => col.style.display = '');
            button.disabled = false;
            button.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" y1="18" x2="12" y2="12"></line><polyline points="9 15 12 18 15 15"></polyline></svg> <span class="fw-bold fs-13">Download PDF</span>';
        }
    });
    </script>
</body>
</html>