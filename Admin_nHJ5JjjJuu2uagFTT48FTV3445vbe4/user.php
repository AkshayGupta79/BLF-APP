<?php 
include('header.php'); 

// Fetch All Groups & User Group Join Map
$groups_res = $con->query("SELECT sno, name FROM `group` ORDER BY name ASC");
$all_groups = [];
if($groups_res) {
    while($g = $groups_res->fetch_assoc()) {
        $all_groups[$g['sno']] = $g;
    }
}

$group_join_res = $con->query("SELECT group_id, user_id FROM group_join");
$user_group_map = [];
if($group_join_res) {
    while($gj = $group_join_res->fetch_assoc()) {
        $user_group_map[$gj['user_id']] = $gj['group_id'];
    }
}

// ---- PHP Group Filter + Status Filter + Search + Pagination ----
$filter_group_id   = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
$filter_unassigned = isset($_GET['group_id']) && $_GET['group_id'] === 'unassigned';
$raw_status_filter = isset($_GET['status_filter']) ? trim($_GET['status_filter']) : 'all';
$filter_status     = in_array($raw_status_filter, ['all', 'active', 'blocked'], true) ? $raw_status_filter : 'all';
$raw_search        = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_keyword    = ($raw_search !== '') ? $con->real_escape_string($raw_search) : '';
$allowed_per_page  = [10, 25, 50, 100];
$req_per_page      = isset($_GET['per_page']) ? intval($_GET['per_page']) : 10;
$per_page          = in_array($req_per_page, $allowed_per_page, true) ? $req_per_page : 10;
$current_page      = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$filter_r_id       = isset($_GET['r_id']) ? trim($_GET['r_id']) : '';

// Build base WHERE clause (group + search + referral) for status counts
$base_where_parts = [];
if ($filter_r_id !== '') {
    $safe_r_id = $con->real_escape_string($filter_r_id);
    $base_where_parts[] = "u.referral_code = '$safe_r_id'";
}
if ($search_keyword !== '') {
    $base_where_parts[] = "(u.name LIKE '%$search_keyword%' OR u.email LIKE '%$search_keyword%' OR u.mobile LIKE '%$search_keyword%' OR u.business_name LIKE '%$search_keyword%' OR u.business_category LIKE '%$search_keyword%')";
}

$join_clause = '';
if ($filter_unassigned) {
    $join_clause        = "LEFT JOIN group_join gj ON gj.user_id = u.sno";
    $base_where_parts[] = "gj.user_id IS NULL";
} elseif ($filter_group_id > 0) {
    $join_clause        = "INNER JOIN group_join gj ON gj.user_id = u.sno";
    $base_where_parts[] = "gj.group_id = $filter_group_id";
}

$base_where_sql = count($base_where_parts) ? "WHERE " . implode(' AND ', $base_where_parts) : '';

// Quick status summary counts scoped to current group/search
$status_counts = ['all' => 0, 'active' => 0, 'blocked' => 0];
$status_count_res = $con->query("SELECT COUNT(DISTINCT u.sno) as total_cnt, SUM(CASE WHEN u.status = 1 THEN 1 ELSE 0 END) as active_cnt, SUM(CASE WHEN u.status = 0 THEN 1 ELSE 0 END) as blocked_cnt FROM (SELECT DISTINCT u.sno, u.status FROM `user` u $join_clause $base_where_sql) u");
if ($status_count_res && ($sc_row = $status_count_res->fetch_assoc())) {
    $status_counts['all']     = intval($sc_row['total_cnt'] ?? 0);
    $status_counts['active']  = intval($sc_row['active_cnt'] ?? 0);
    $status_counts['blocked'] = intval($sc_row['blocked_cnt'] ?? 0);
}

// Apply Block / Unblock Status filter
$where_parts = $base_where_parts;
if ($filter_status === 'active') {
    $where_parts[] = "u.status = 1";
} elseif ($filter_status === 'blocked') {
    $where_parts[] = "u.status = 0";
}
$where_sql = count($where_parts) ? "WHERE " . implode(' AND ', $where_parts) : '';

// Count total matching users
$count_sql = "SELECT COUNT(DISTINCT u.sno) as total FROM `user` u $join_clause $where_sql";
$count_res = $con->query($count_sql);
$total_users = 0;
if ($count_res) { $row_c = $count_res->fetch_assoc(); $total_users = intval($row_c['total']); }
$total_pages = max(1, ceil($total_users / $per_page));
$current_page = min($current_page, $total_pages);
$offset = ($current_page - 1) * $per_page;

// Fetch paginated users
$users_res = $con->query("SELECT DISTINCT u.* FROM `user` u $join_clause $where_sql ORDER BY LOWER(u.name) ASC LIMIT $per_page OFFSET $offset");
$users = [];
if($users_res) {
    while($u_row = $users_res->fetch_assoc()) { $users[] = $u_row; }
}

// Build base URL params (preserve group + status_filter + search + per_page + r_id when paginating)
$base_params = [];
if ($filter_r_id !== '')      $base_params['r_id']          = $filter_r_id;
if ($filter_group_id > 0)     $base_params['group_id']      = $filter_group_id;
if ($filter_unassigned)       $base_params['group_id']      = 'unassigned';
if ($filter_status !== 'all') $base_params['status_filter'] = $filter_status;
if ($raw_search !== '')       $base_params['search']        = $raw_search;
if ($per_page !== 10)         $base_params['per_page']      = $per_page;

// Preserve active query parameters for clean redirect after actions
$redirect_params = $base_params;
if ($current_page > 1) $redirect_params['page'] = $current_page;
$blf_csrf = blfGetCsrfToken();

// Helper to redirect preserving active filters cleanly
if (!function_exists('blfRedirectUsersPage')) {
    function blfRedirectUsersPage($baseFile, $params) {
        $qs = !empty($params) ? '?' . http_build_query($params) : '';
        echo "<script>window.location.href=" . json_encode($baseFile . $qs) . ";</script>";
        exit;
    }
}

// ─── Individual Member Credentials Mail Handler (POST + CSRF, Strict 1-to-1) ─
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_cred_mail' && isset($_POST['user_id'])) {
    if (!blfVerifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $redir = $redirect_params;
        $redir['cred_msg']  = 'failed';
        $redir['cred_name'] = 'Security Check';
        $redir['cred_err']  = 'Invalid or expired security token. Please refresh and try again.';
        echo "<script>window.location.href='" . $url_file_name . "?" . http_build_query($redir) . "';</script>";
        exit;
    }

    $target_uid = intval($_POST['user_id']);
    $mailRes = sendBlfCredentialsToUser($con, $target_uid, true);

    $redir = $redirect_params;
    if ($mailRes['ok']) {
        $redir['cred_msg']   = 'sent';
        $redir['cred_name']  = $mailRes['name'];
        $redir['cred_email'] = $mailRes['email'];
        $redir['cred_reset'] = !empty($mailRes['reset_issued']) ? '1' : '0';
    } else {
        $redir['cred_msg']   = 'failed';
        $redir['cred_name']  = $mailRes['name'] ?: 'Member';
        $redir['cred_err']   = $mailRes['reason'];
    }
    echo "<script>window.location.href='" . $url_file_name . "?" . http_build_query($redir) . "';</script>";
    exit;
}

// ─── Group / Bulk Member Credentials Mail Handler (POST + CSRF, Strict 1-to-1) ─
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_group_credentials_mail'])) {
    if (!blfVerifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $redir = $redirect_params;
        $redir['cred_msg']  = 'failed';
        $redir['cred_name'] = 'Group Dispatch';
        $redir['cred_err']  = 'Invalid or expired security token. Please refresh and try again.';
        echo "<script>window.location.href='" . $url_file_name . "?" . http_build_query($redir) . "';</script>";
        exit;
    }

    $target_gid = intval($_POST['target_group_id'] ?? 0);
    $bulkMode   = (($_POST['bulk_mode'] ?? '') === 'reset_all') ? 'reset_all' : 'safe_unhashed_only';
    $bulkRes = sendBlfCredentialsBulk($con, $target_gid, true, $bulkMode);

    $redir = $redirect_params;
    $redir['cred_msg']            = 'bulk';
    $redir['cred_group']          = $bulkRes['group_name'];
    $redir['cred_sent']           = $bulkRes['sent'];
    $redir['cred_skipped']        = $bulkRes['skipped'];
    $redir['cred_skipped_hashed'] = $bulkRes['skipped_hashed'] ?? 0;
    $redir['cred_failed']         = $bulkRes['failed'];
    if (!empty($bulkRes['last_error'])) {
        $redir['cred_err'] = $bulkRes['last_error'];
    }
    echo "<script>window.location.href='" . $url_file_name . "?" . http_build_query($redir) . "';</script>";
    exit;
}


// ─── Bulk Block / Unblock Members Handler (POST + CSRF) ───────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_status_submit'])) {
    if (!blfVerifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $redir = $redirect_params;
        $redir['bulk_status_msg'] = 'csrf';
        blfRedirectUsersPage($url_file_name, $redir);
    }

    $bulkAction = trim($_POST['bulk_status_submit'] ?? '');
    if (!in_array($bulkAction, ['block', 'unblock'], true)) {
        $redir = $redirect_params;
        $redir['bulk_status_msg'] = 'invalid';
        blfRedirectUsersPage($url_file_name, $redir);
    }

    $rawIds = isset($_POST['selected_user_ids']) && is_array($_POST['selected_user_ids'])
        ? $_POST['selected_user_ids']
        : [];
    $selectedIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), function ($id) {
        return $id > 0;
    })));

    if (empty($selectedIds)) {
        $redir = $redirect_params;
        $redir['bulk_status_msg'] = 'empty';
        blfRedirectUsersPage($url_file_name, $redir);
    }

    $newStatus = ($bulkAction === 'unblock') ? 1 : 0;
    $idList    = implode(',', $selectedIds);
    $foundIds  = [];
    $changedIds = [];

    $existRes = $con->query("SELECT sno, status FROM `user` WHERE sno IN ($idList)");
    if ($existRes) {
        while ($er = $existRes->fetch_assoc()) {
            $uid = intval($er['sno']);
            $foundIds[] = $uid;
            if (intval($er['status']) !== $newStatus) {
                $changedIds[] = $uid;
            }
        }
    }

    if (empty($foundIds)) {
        $redir = $redirect_params;
        $redir['bulk_status_msg'] = 'empty';
        blfRedirectUsersPage($url_file_name, $redir);
    }

    $foundList = implode(',', $foundIds);
    $updateSql = ($newStatus === 0)
        ? "UPDATE `user` SET `status` = 0, `grace_until` = NULL WHERE `sno` IN ($foundList)"
        : "UPDATE `user` SET `status` = 1 WHERE `sno` IN ($foundList)";

    if ($con->query($updateSql)) {
        $auditRem  = ($newStatus === 0)
            ? 'Bulk Blocked from Members Directory'
            : 'Bulk Unblocked from Members Directory';
        $auditIds = !empty($changedIds) ? $changedIds : $foundIds;
        $logStmt = @$con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 'admin')");
        if ($logStmt) {
            foreach ($auditIds as $auditUid) {
                $logStmt->bind_param("iis", $auditUid, $newStatus, $auditRem);
                @$logStmt->execute();
            }
            $logStmt->close();
        }

        $redir = $redirect_params;
        $redir['bulk_status_msg']     = 'done';
        $redir['bulk_status_action']  = $bulkAction;
        $redir['bulk_status_count']   = count($foundIds);
        $redir['bulk_status_changed'] = count($changedIds);
        blfRedirectUsersPage($url_file_name, $redir);
    } else {
        $redir = $redirect_params;
        $redir['bulk_status_msg'] = 'error';
        blfRedirectUsersPage($url_file_name, $redir);
    }
}


if (isset($_GET['status'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $status = intval($_GET['status']);

    $statusData = ["status" => $status];
    if ($status === 0) {
        $statusData["grace_until"] = null;
    }

    $postData = [
        "action" => "update",
        "table"  => "user",
        "data"   => $statusData,
        "where"  => [
            "sno" => $id
        ]
    ];
    
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $admin_token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    blfRedirectUsersPage($url_file_name, $redirect_params);
}

if (isset($_GET['did'])) {
    $did = intval($_GET['did']);

    // ── 1. Delete user directly from DB ──────────────────────────────────
    $con->query("DELETE FROM user WHERE sno=$did");

    // ── 2. Cascade delete all related data ───────────────────────────────
    $con->query("DELETE FROM group_join           WHERE user_id=$did");
    $con->query("DELETE FROM referral             WHERE user_id=$did OR referral_user_id=$did");
    $con->query("DELETE FROM thankyou_given       WHERE user_id=$did OR given_user_id=$did");
    $con->query("DELETE FROM feedback_testimonial WHERE user_id=$did OR member_id=$did");
    $con->query("DELETE FROM meeting_one_to_one   WHERE user_id=$did OR with_user_id=$did");
    $con->query("DELETE FROM notification         WHERE user_id=$did");

    // Recalculate group member counts
    $con->query("UPDATE `group` g SET invite_connection = (SELECT COUNT(*) FROM group_join WHERE group_id = g.sno)");

    echo "<script>window.location.href='$url_file_name';</script>";
    exit;
}



// Add New User Form Handler
if (isset($_POST['add_user'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $rawPassword = trim($_POST['password']);
    $hashedPassword = ($rawPassword !== '') ? password_hash($rawPassword, PASSWORD_BCRYPT) : '';
    $selected_group_id = intval($_POST['group_id'] ?? 0);
    
    $profile_image = "";
    if (isset($_FILES['profile_image']['name']) && $_FILES['profile_image']['name'] != '') {
        $img_name = time() . '_' . basename($_FILES['profile_image']['name']);
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], "../img/" . $img_name)) {
            $profile_image = '../img/' . $img_name;
        }
    }
    
    $referral_code = "T" . rand(100, 999) . rand(100, 999) . date('YmdHis');
    
    $data = [
        "api_token" => bin2hex(random_bytes(16)),
        "api_token_expiry" => date('Y-m-d H:i:s', strtotime('+1 year')),
        "reset_token" => "",
        "reset_token_expiry" => "",
        "referral_code" => $referral_code,
        "join_referral_id1" => "",
        "join_referral_id2" => "",
        "name" => $name,
        "dob" => $_POST['dob'] ?? '',
        "anniversary" => $_POST['anniversary'] ?? '',
        "email" => $email,
        "password" => $hashedPassword,
        "mobile" => $mobile,
        "address1" => $_POST['address1'] ?? '',
        "address2" => "",
        "city" => $_POST['city'] ?? '',
        "state" => $_POST['state'] ?? '',
        "pincode" => $_POST['pincode'] ?? '',
        "profile_image" => $profile_image,
        "business_name" => $_POST['business_name'] ?? '',
        "business_category" => $_POST['business_category'] ?? '',
        "business_registration_no" => "",
        "business_address" => "",
        "business_website" => "",
        "social_media_link" => "",
        "business_year" => "",
        "previous_job" => "",
        "spouse_children" => "",
        "pets" => "",
        "hobbies" => "",
        "city_residence" => "",
        "city_year" => "",
        "business_desire" => "",
        "something_aboutme" => "",
        "keyto_success" => "",
        "date" => date('Y-m-d H:i:s'),
        "group_create_limit" => 0,
        "status" => 1,
        // 1-Year membership: 365 days incl. joining day (e.g. 13 Apr 2026 -> 12 Apr 2027)
        "subscription_expired" => date('Y-m-d', strtotime('+364 days'))
    ];

    $postData = [
        "action" => "insert",
        "table"  => "user",
        "data"   => $data
    ];
    
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $admin_token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);

    $created_uid = 0;
    $create_err  = '';

    if (isset($result['status']) && $result['status']) {
        $created_uid = intval($result['insert_id'] ?? ($result['id'] ?? 0));
    } else {
        // Fallback: direct DB insert if cURL or API issue occurred
        $cols = implode("`, `", array_keys($data));
        $vals = implode("', '", array_map(function($v) use ($con) { return $con->real_escape_string($v); }, array_values($data)));
        $sql = "INSERT INTO `user` (`$cols`) VALUES ('$vals')";
        if ($con->query($sql)) {
            $created_uid = intval($con->insert_id);
        } else {
            $create_err = $result['message'] ?? $con->error ?? 'Failed to add user';
        }
    }

    if ($created_uid > 0) {
        $assigned_group_name = '';
        if ($selected_group_id > 0) {
            $today_dt = date('Y-m-d');
            $con->query("INSERT INTO group_join (group_id, user_id, role, date) VALUES ($selected_group_id, $created_uid, 'User', '$today_dt')");
            $assigned_group_name = isset($all_groups[$selected_group_id]) ? $all_groups[$selected_group_id]['name'] : '';
        }

        // Ensure initial 1-year subscription ledger row exists in user_subscriptions
        $subChk = @$con->query("SELECT id FROM `user_subscriptions` WHERE user_id = " . intval($created_uid) . " LIMIT 1");
        if ($subChk && $subChk->num_rows === 0) {
            $regJoinDate = date('Y-m-d');
            $regExpDate  = $data['subscription_expired'];
            $subLog = @$con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 1, 'Initial 1-Year Membership on Registration', 'admin')");
            if ($subLog) {
                $subLog->bind_param("iss", $created_uid, $regJoinDate, $regExpDate);
                @$subLog->execute();
                @$subLog->close();
            }
        }

        $alertMsg = 'User Added Successfully!';
        if (!empty($_POST['send_credentials_mail'])) {
            $subInfo = blfGetMemberSubscriptionSummary($con, $created_uid, $data['date'], $data['subscription_expired'], 1);
            $credSent = sendBlfCredentialsEmail($email, $name, $rawPassword, $assigned_group_name, $subInfo, false);
            if ($credSent) {
                $alertMsg = "User Added Successfully! App login credentials & subscription dates have been emailed to $email via official@blf.co.in.";
            } else {
                $mailErr = $GLOBALS['BLF_LAST_MAIL_ERROR'] ?? 'Invalid email or SMTP error';
                $alertMsg = "User Added Successfully, but credentials email could not be sent ($mailErr).";
            }
        }
        $alertJs = json_encode($alertMsg);
        echo "<script>alert($alertJs); window.location.href='$url_file_name';</script>";
        exit;
    } else {
        $msg = addslashes($create_err ?: 'Failed to add user');
        echo "<script>alert('$msg'); window.location.href='$url_file_name';</script>";
        exit;
    }
}

// Update User Form Handler
if (isset($_POST['update_user'])) {
    $edit_id = intval($_POST['edit_id']);
    $selected_group_id = intval($_POST['group_id'] ?? 0);

    $data = [
        "name" => trim($_POST['name']),
        "email" => trim($_POST['email']),
        "mobile" => trim($_POST['mobile']),
        "dob" => $_POST['dob'] ?? '',
        "anniversary" => $_POST['anniversary'] ?? '',
        "city" => $_POST['city'] ?? '',
        "state" => $_POST['state'] ?? '',
        "pincode" => $_POST['pincode'] ?? '',
        "address1" => $_POST['address1'] ?? '',
        "business_name" => $_POST['business_name'] ?? '',
        "business_category" => $_POST['business_category'] ?? '',
        "business_registration_no" => $_POST['business_registration_no'] ?? '',
        "business_address" => $_POST['business_address'] ?? '',
        "business_website" => $_POST['business_website'] ?? '',
        "social_media_link" => $_POST['social_media_link'] ?? ''
    ];

    if (!empty($_POST['password'])) {
        $upRaw = trim($_POST['password']);
        $upInfo = password_get_info($upRaw);
        $data["password"] = empty($upInfo['algo']) ? password_hash($upRaw, PASSWORD_BCRYPT) : $upRaw;
    }

    if (isset($_FILES['profile_image']['name']) && $_FILES['profile_image']['name'] != '') {
        $img_name = time() . '_' . basename($_FILES['profile_image']['name']);
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], "../img/" . $img_name)) {
            $data["profile_image"] = '../img/' . $img_name;
        }
    }

    $postData = [
        "action" => "update",
        "table"  => "user",
        "data"   => $data,
        "where"  => [
            "sno" => $edit_id
        ]
    ];
    
    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $admin_token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if($edit_id > 0) {
        $con->query("DELETE FROM group_join WHERE user_id=$edit_id");
        if($selected_group_id > 0) {
            $today_dt = date('Y-m-d');
            $con->query("INSERT INTO group_join (group_id, user_id, role, date) VALUES ($selected_group_id, $edit_id, 'User', '$today_dt')");
        }
    }
    
    if(isset($result['status']) && $result['status']) {
        echo "<script>
        alert('User Profile Updated Successfully');
        window.location.href='$url_file_name';
        </script>";
        exit;
    } else {
        $msg = $result['message'] ?? 'User profile updated';
        echo "<script>alert('$msg'); window.location.href='$url_file_name';</script>";
        exit;
    }
}
?>
<?php

if (isset($_GET['renew_id'])) {

    $renew_id = intval($_GET['renew_id']);

    // SMART SUBSCRIPTION STACKING CALCULATION
    $currentDate = date('Y-m-d');
    $checkQ = $con->query("SELECT subscription_expired FROM `user` WHERE sno = $renew_id LIMIT 1");
    $currExp = ($checkQ && $cRow = $checkQ->fetch_assoc()) ? $cRow['subscription_expired'] : '';

    if (!empty($currExp) && $currExp >= $currentDate) {
        $currExp = date('Y-m-d', strtotime($currExp));
        $period_start = $currExp;
        $new_expiry_date = date('Y-m-d', strtotime('+365 days', strtotime($currExp)));
        $auditRem = 'Early Renewal +365 days (from ' . date('d M Y', strtotime($currExp)) . ')';
    } else {
        $period_start = $currentDate;
        $new_expiry_date = date('Y-m-d', strtotime('+364 days', strtotime($currentDate)));
        $auditRem = 'Fresh 1-Year Renewal from user.php';
    }

    $postData = [
        "action" => "update",
        "table"  => "user",
        "data"   => [
            "subscription_expired" => $new_expiry_date,
            "status" => 1,
            "grace_until" => null
        ],
        "where"  => [
            "sno" => $renew_id
        ]
    ];

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $admin_token"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);

    if (isset($result['status']) && $result['status']) {

        // Log to dedicated user_subscriptions audit ledger
        $logRenew = $con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 1, ?, 'admin')");
        if ($logRenew) {
            $logRenew->bind_param("isss", $renew_id, $period_start, $new_expiry_date, $auditRem);
            $logRenew->execute();
            $logRenew->close();
        }

        echo "<script>
            alert('Subscription Renewed Successfully! New expiry date: $new_expiry_date');
            window.location.href='$url_file_name';
        </script>";
        exit;

    } else {

        $msg = $result['message'] ?? 'Subscription renewal failed';
        $msg = addslashes($msg);

        echo "<script>
            alert('$msg');
            window.location.href='$url_file_name';
        </script>";
        exit;
    }
}
?>

<!-- ============================================================== -->
<!-- Manage Users Directory -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Manage Members Directory</h3>
                    <p class="text-muted mb-0 fs-13">View, search, add, edit, and manage all BLF registered users, business profiles, and group affiliations.</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-success d-flex align-items-center gap-2 px-3 py-2" style="border-radius:8px; border-color:#0B4F37; color:#0B4F37; font-weight:600;" data-bs-toggle="modal" data-bs-target="#sendGroupCredentialsModal">
                        <i class="ri-mail-send-line fs-16"></i>
                        <span>Send Group Credentials</span>
                    </button>
                    <button class="btn btn-success d-flex align-items-center gap-2 px-3 py-2" style="background-color:#0B4F37; border-color:#0B4F37; border-radius:8px;" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="ri-user-add-line fs-16"></i>
                        <span>+ Add New User</span>
                    </button>
                </div>
            </div>

            <?php if (isset($_GET['cred_msg'])): ?>
                <?php if ($_GET['cred_msg'] === 'sent'): ?>
                    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-left:4px solid #16a34a !important;">
                        <i class="ri-mail-check-line me-2"></i>
                        <strong>Credentials Sent!</strong> BLF App login credentials<?php echo (($_GET['cred_reset'] ?? '0') === '1') ? ' (with a fresh working temporary password)' : ''; ?> &amp; subscription details for <strong><?php echo htmlspecialchars($_GET['cred_name'] ?? 'Member'); ?></strong> have been sent privately to <strong><?php echo htmlspecialchars($_GET['cred_email'] ?? ''); ?></strong> via <code>official@blf.co.in</code>.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php elseif ($_GET['cred_msg'] === 'failed'): ?>
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-left:4px solid #dc2626 !important;">
                        <i class="ri-error-warning-line me-2"></i>
                        <strong>Email Failed for <?php echo htmlspecialchars($_GET['cred_name'] ?? 'Member'); ?>:</strong> <?php echo htmlspecialchars($_GET['cred_err'] ?? 'Could not dispatch email.'); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php elseif ($_GET['cred_msg'] === 'bulk'): ?>
                    <?php
                        $bSent          = intval($_GET['cred_sent'] ?? 0);
                        $bSkipped       = intval($_GET['cred_skipped'] ?? 0);
                        $bSkippedHashed = intval($_GET['cred_skipped_hashed'] ?? 0);
                        $bFailed        = intval($_GET['cred_failed'] ?? 0);
                        $bGroup         = htmlspecialchars($_GET['cred_group'] ?? 'Selected Group');
                        $bClass         = ($bSent > 0 && $bFailed === 0) ? 'alert-success' : (($bSent > 0 || $bSkippedHashed > 0) ? 'alert-warning' : 'alert-danger');
                    ?>
                    <div class="alert <?php echo $bClass; ?> alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                        <i class="ri-mail-send-line me-2"></i>
                        <strong>Group Credentials Dispatch (<?php echo $bGroup; ?>):</strong>
                        Sent individually to <strong><?php echo $bSent; ?></strong> active member(s) via <code>official@blf.co.in</code>
                        <?php if ($bSkippedHashed > 0): ?> | Skipped (already encrypted): <strong><?php echo $bSkippedHashed; ?></strong><?php endif; ?>
                        <?php if ($bSkipped > 0): ?> | Skipped (invalid email/empty): <strong><?php echo $bSkipped; ?></strong><?php endif; ?>
                        <?php if ($bFailed > 0): ?> | Failed: <strong><?php echo $bFailed; ?></strong> <?php if (!empty($_GET['cred_err'])): ?>(<?php echo htmlspecialchars($_GET['cred_err']); ?>)<?php endif; ?><?php endif; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (isset($_GET['bulk_status_msg'])): ?>
                <?php
                    $bsMsg     = $_GET['bulk_status_msg'];
                    $bsAction  = $_GET['bulk_status_action'] ?? '';
                    $bsCount   = intval($_GET['bulk_status_count'] ?? 0);
                    $bsChanged = intval($_GET['bulk_status_changed'] ?? 0);
                ?>
                <?php if ($bsMsg === 'done'): ?>
                    <?php $isUnblockAction = ($bsAction === 'unblock'); ?>
                    <div class="alert <?php echo $isUnblockAction ? 'alert-success' : 'alert-warning'; ?> alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-left:4px solid <?php echo $isUnblockAction ? '#16a34a' : '#ea580c'; ?> !important;">
                        <i class="<?php echo $isUnblockAction ? 'ri-lock-unlock-line' : 'ri-lock-line'; ?> me-2"></i>
                        <strong><?php echo $isUnblockAction ? 'Members Unblocked!' : 'Members Blocked!'; ?></strong>
                        Updated <strong><?php echo $bsCount; ?></strong> selected member(s)<?php echo ($bsChanged !== $bsCount) ? ' (' . $bsChanged . ' status changed)' : ''; ?>.
                        <?php echo $isUnblockAction ? 'They now have login access.' : 'They will not be able to login.'; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php elseif ($bsMsg === 'empty'): ?>
                    <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-left:4px solid #d97706 !important;">
                        <i class="ri-information-line me-2"></i>
                        <strong>No Members Selected:</strong> Please select at least one member using the checkboxes before clicking Block or Unblock.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert" style="border-left:4px solid #dc2626 !important;">
                        <i class="ri-error-warning-line me-2"></i>
                        <strong>Action Could Not Complete:</strong> <?php echo ($bsMsg === 'csrf') ? 'Invalid or expired security token. Please refresh and try again.' : 'Could not update selected members. Please try again.'; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- View Member Info Pop-Up Modal -->
            <div class="modal fade" id="viewUserModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <div class="d-flex align-items-center gap-3">
                                <img id="view_avatar" src="assets/images/users/avatar-1.jpg" class="rounded-circle border border-2 border-white" style="width: 54px; height: 54px; object-fit: cover;">
                                <div>
                                    <h5 class="modal-title text-white serif-font fw-bold mb-0" id="view_name">Member Name</h5>
                                    <div class="fs-13 text-white-50" id="view_business_name">Business Name</div>
                                </div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        
                        <div class="modal-body p-4" style="background-color: #F8FAFC;">
                            <!-- Group Tag & Status Bar -->
                            <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
                                <div class="card-body p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div>
                                        <span class="fs-12 text-muted fw-semibold">GROUP AFFILIATION:</span>
                                        <span id="view_group_tag" class="ms-2 badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill fw-semibold">No Group Assigned</span>
                                    </div>
                                    <div>
                                        <span class="fs-12 text-muted fw-semibold">REFERRAL CODE:</span>
                                        <span id="view_referral_code" class="ms-2 fw-mono fw-bold text-dark">N/A</span>
                                    </div>
                                    <div>
                                        <span class="fs-12 text-muted fw-semibold">ACCOUNT STATUS:</span>
                                        <span id="view_status_badge" class="ms-2 badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill">Active</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Executive Detail Grid -->
                            <div class="row g-3">
                                <!-- Contact Details Card -->
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                                        <div class="card-header bg-white border-bottom py-2.5 fw-bold fs-13" style="color: #0B4F37 !important;">
                                            <i class="ri-contacts-line me-1"></i> Personal & Contact Info
                                        </div>
                                        <div class="card-body p-3 fs-13">
                                            <div class="mb-2"><span class="text-muted">Email:</span> <strong id="view_email" class="text-dark">N/A</strong></div>
                                            <div class="mb-2"><span class="text-muted">Mobile:</span> <strong id="view_mobile" class="text-dark">N/A</strong></div>
                                            <div class="mb-2"><span class="text-muted">Date of Birth:</span> <span id="view_dob" class="text-dark">N/A</span></div>
                                            <div class="mb-2"><span class="text-muted">Anniversary:</span> <span id="view_anniversary" class="text-dark">N/A</span></div>
                                            <div class="mb-0"><span class="text-muted">City / Location:</span> <span id="view_location" class="text-dark">N/A</span></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Business Details Card -->
                                <div class="col-md-6">
                                    <div class="card border-0 shadow-sm h-100" style="border-radius: 12px;">
                                        <div class="card-header bg-white border-bottom py-2.5 fw-bold fs-13" style="color: #0B4F37 !important;">
                                            <i class="ri-briefcase-line me-1"></i> Business Profile
                                        </div>
                                        <div class="card-body p-3 fs-13">
                                            <div class="mb-2"><span class="text-muted">Category:</span> <strong id="view_category" class="text-dark">N/A</strong></div>
                                            <div class="mb-2"><span class="text-muted">Reg No:</span> <span id="view_reg_no" class="text-dark">N/A</span></div>
                                            <div class="mb-2"><span class="text-muted">Website:</span> <span id="view_website" class="text-dark">N/A</span></div>
                                            <div class="mb-2"><span class="text-muted">Address:</span> <span id="view_b_address" class="text-dark">N/A</span></div>
                                            <div class="mb-0"><span class="text-muted">Social Media:</span> <span id="view_social" class="text-dark">N/A</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="modal-footer bg-light px-4 py-3 border-top justify-content-between">
                            <a id="view_full_report_btn" href="#" target="_blank" class="btn btn-outline-success btn-sm rounded-pill px-3">
                                <i class="ri-file-list-3-line me-1"></i> Open Full Activity & Reports Page
                            </a>
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit User Modal -->
            <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold" id="editUserModalLabel"><i class="ri-user-edit-line me-2"></i>Edit Member Profile</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="edit_id" id="edit_user_id">
                            <div class="modal-body p-4">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="edit_name" required class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" name="email" id="edit_email" required class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Mobile Number <span class="text-danger">*</span></label>
                                        <input type="text" name="mobile" id="edit_mobile" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Password <span class="text-muted fs-11">(Leave blank to keep unchanged)</span></label>
                                        <input type="password" name="password" class="form-control" placeholder="Enter new password">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Group Tag Affiliation</label>
                                        <select name="group_id" id="edit_group_id" class="form-select">
                                            <option value="0">-- No Group Assigned --</option>
                                            <?php foreach($all_groups as $gid => $g) { ?>
                                                <option value="<?php echo $gid; ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Date of Birth</label>
                                        <input type="date" name="dob" id="edit_dob" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Anniversary Date</label>
                                        <input type="date" name="anniversary" id="edit_anniversary" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Profile Image</label>
                                        <input type="file" name="profile_image" class="form-control">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-semibold text-dark">City</label>
                                        <input type="text" name="city" id="edit_city" class="form-control">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-semibold text-dark">State</label>
                                        <input type="text" name="state" id="edit_state" class="form-control">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-semibold text-dark">Pincode</label>
                                        <input type="text" name="pincode" id="edit_pincode" class="form-control">
                                    </div>
                                </div>

                                <div class="card border border-light-subtle bg-light p-3 rounded-3 mb-3">
                                    <h6 class="fw-bold text-dark mb-2 fs-13"><i class="ri-briefcase-line me-1"></i> Business Profile Information</h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold text-muted">Business Name</label>
                                            <input type="text" name="business_name" id="edit_business_name" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold text-muted">Business Category</label>
                                            <input type="text" name="business_category" id="edit_business_category" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold text-muted">Registration No</label>
                                            <input type="text" name="business_registration_no" id="edit_business_registration_no" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold text-muted">Business Website</label>
                                            <input type="text" name="business_website" id="edit_business_website" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label fs-12 fw-semibold text-muted">Social Media Link</label>
                                            <input type="text" name="social_media_link" id="edit_social_media_link" class="form-control form-control-sm">
                                        </div>
                                    </div>
                                </div>

                                <input type="hidden" name="update_user" value="1">
                            </div>

                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Add User Modal -->
            <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold" id="addUserModalLabel"><i class="ri-user-add-line me-2"></i>Register New Member</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" enctype="multipart/form-data">
                            <div class="modal-body p-4">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" required class="form-control" placeholder="e.g. Rahul Sharma">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" name="email" required class="form-control" placeholder="e.g. rahul@example.com">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Mobile Number <span class="text-danger">*</span></label>
                                        <input type="text" name="mobile" required class="form-control" placeholder="e.g. 9876543210">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Account Password <span class="text-danger">*</span></label>
                                        <input type="password" name="password" required class="form-control" placeholder="Set login password">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Assign Group Tag</label>
                                        <select name="group_id" class="form-select">
                                            <option value="0">-- No Group Assigned --</option>
                                            <?php foreach($all_groups as $gid => $g) { ?>
                                                <option value="<?php echo $gid; ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Date of Birth</label>
                                        <input type="date" name="dob" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Anniversary Date</label>
                                        <input type="date" name="anniversary" class="form-control">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Profile Image</label>
                                        <input type="file" name="profile_image" class="form-control">
                                    </div>
                                </div>

                                <div class="card border border-light-subtle bg-light p-3 rounded-3 mb-3">
                                    <h6 class="fw-bold text-dark mb-2 fs-13"><i class="ri-briefcase-line me-1"></i> Business Profile Information</h6>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold text-muted">Business Name</label>
                                            <input type="text" name="business_name" class="form-control form-control-sm" placeholder="e.g. Nexus Enterprises">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fs-12 fw-semibold text-muted">Business Category</label>
                                            <input type="text" name="business_category" class="form-control form-control-sm" placeholder="e.g. Real Estate, IT">
                                        </div>
                                    </div>
                                </div>

                                <div class="card border border-success-subtle bg-success-subtle bg-opacity-25 p-3 rounded-3 mb-3">
                                    <div class="form-check form-switch d-flex align-items-start gap-2 mb-0">
                                        <input class="form-check-input mt-1" type="checkbox" name="send_credentials_mail" value="1" id="add_send_credentials_mail" checked style="cursor:pointer;">
                                        <label class="form-check-label cursor-pointer" for="add_send_credentials_mail" style="cursor:pointer;">
                                            <span class="fw-bold text-dark fs-13 d-block">
                                                <i class="ri-mail-send-line text-success me-1"></i>Send BLF Application Login Credentials by Email
                                            </span>
                                            <span class="fs-12 text-muted d-block">
                                                When checked, the member's registered Email ID &amp; Password will be emailed to them automatically via <code>official@blf.co.in</code> right after saving.
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                <input type="hidden" name="add_user" value="1">
                            </div>

                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">Save User</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Send Group Credentials Modal -->
            <div class="modal fade" id="sendGroupCredentialsModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold"><i class="ri-mail-send-line me-2"></i>Send App Credentials to Group</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" onsubmit="return confirm('Each active member in the selected target will receive a private 1-to-1 email containing ONLY their own login credentials from official@blf.co.in. Proceed?');">
                            <div class="modal-body p-4">
                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Select Target Group / Audience</label>
                                    <select name="target_group_id" class="form-select" required>
                                        <?php foreach ($all_groups as $gid => $g): ?>
                                            <option value="<?php echo $gid; ?>" <?php echo ($filter_group_id === $gid) ? 'selected' : ''; ?>>
                                                Group: <?php echo htmlspecialchars($g['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <option value="0" <?php echo ($filter_group_id === 0) ? 'selected' : ''; ?>>All Active Members (Across All Groups)</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Encrypted Account Handling</label>
                                    <div class="border rounded-3 p-2.5 bg-white">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="radio" name="bulk_mode" id="bulk_mode_safe" value="safe_unhashed_only" checked>
                                            <label class="form-check-label fs-12" for="bulk_mode_safe">
                                                <strong class="text-dark">Safe Mode (Recommended)</strong> &mdash; Email unhashed/new members only &amp; upgrade them to encrypted storage (skips already-encrypted logins so existing passwords stay untouched).
                                            </label>
                                        </div>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="radio" name="bulk_mode" id="bulk_mode_reset" value="reset_all">
                                            <label class="form-check-label fs-12" for="bulk_mode_reset">
                                                <strong class="text-warning-emphasis">Issue Fresh Working Passwords to All</strong> &mdash; Generates a new secure password for encrypted members and emails everyone their readable password + subscription dates.
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-3 rounded-3 bg-light border fs-12 text-muted" style="line-height: 1.55;">
                                    <strong class="text-dark"><i class="ri-shield-check-line text-success me-1"></i>Strict 1-to-1 Privacy &amp; Subscription Info:</strong><br>
                                    &bull; Sends via <strong>official@blf.co.in</strong>.<br>
                                    &bull; Every member receives a private email containing <strong>only their own</strong> credentials &amp; subscription dates (no CC/BCC).<br>
                                    &bull; Blocked / inactive accounts are automatically skipped.
                                </div>
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($blf_csrf); ?>">
                                <input type="hidden" name="send_group_credentials_mail" value="1">
                            </div>
                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">
                                    <i class="ri-send-plane-fill me-1"></i>Send Credentials Now
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <style>
                .blf-select-checkbox {
                    width: 1.15rem;
                    height: 1.15rem;
                    cursor: pointer;
                    accent-color: #0B4F37;
                    border: 1.5px solid #94a3b8;
                }
                .blf-select-checkbox:focus-visible {
                    outline: 2px solid #0B4F37;
                    outline-offset: 2px;
                }
                .blf-check-cell {
                    width: 44px;
                    min-width: 44px;
                    text-align: center;
                    vertical-align: middle;
                }
                .blf-table tbody tr.blf-row-selected td,
                .blf-table tbody tr:has(.user-select-checkbox:checked) td {
                    background-color: #ecfdf5 !important;
                }
                .blf-status-pill {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 6px 12px;
                    border-radius: 999px;
                    font-size: 12.5px;
                    font-weight: 600;
                    text-decoration: none;
                    border: 1px solid #cbd5e1;
                    background: #ffffff;
                    color: #334155;
                    transition: all 0.15s ease;
                }
                .blf-status-pill:hover {
                    border-color: #0B4F37;
                    color: #0B4F37;
                    background: #f0fdf4;
                }
                .blf-status-pill.active-all {
                    background: #0B4F37;
                    border-color: #0B4F37;
                    color: #ffffff;
                }
                .blf-status-pill.active-unblocked {
                    background: #16a34a;
                    border-color: #16a34a;
                    color: #ffffff;
                }
                .blf-status-pill.active-blocked {
                    background: #ea580c;
                    border-color: #ea580c;
                    color: #ffffff;
                }
                .blf-bulk-toolbar {
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    flex-wrap: wrap;
                    gap: 10px;
                    padding: 12px 16px;
                    margin-bottom: 14px;
                    background: #f8fafc;
                    border: 1px solid #e2e8f0;
                    border-radius: 10px;
                }
                .blf-bulk-toolbar.has-selection {
                    background: #f0fdf4;
                    border-color: #86efac;
                }
            </style>

            <!-- Filter By Group + Block/Unblock Status + Search Bar (PHP Server-Side) -->
            <div class="blf-card-section mb-3" id="blf-user-filters" style="padding: 16px 20px;">
                <?php
                    $pillBase = [];
                    if ($filter_r_id !== '')  $pillBase['r_id'] = $filter_r_id;
                    if ($filter_group_id > 0) $pillBase['group_id'] = $filter_group_id;
                    if ($filter_unassigned)   $pillBase['group_id'] = 'unassigned';
                    if ($raw_search !== '')   $pillBase['search'] = $raw_search;
                    if ($per_page !== 10)     $pillBase['per_page'] = $per_page;

                    $allPillUrl     = $url_file_name . (!empty($pillBase) ? '?' . http_build_query($pillBase) : '');
                    $activePillUrl  = $url_file_name . '?' . http_build_query(array_merge($pillBase, ['status_filter' => 'active']));
                    $blockedPillUrl = $url_file_name . '?' . http_build_query(array_merge($pillBase, ['status_filter' => 'blocked']));
                ?>
                <nav aria-label="Quick account status filter" class="d-flex align-items-center justify-content-between flex-wrap gap-2 pb-3 mb-3 border-bottom">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="fw-semibold fs-12 text-muted text-uppercase me-1" style="letter-spacing:0.5px;">Account Status:</span>
                        <a href="<?php echo htmlspecialchars($allPillUrl); ?>"
                           class="blf-status-pill <?php echo ($filter_status === 'all') ? 'active-all' : ''; ?>"
                           <?php echo ($filter_status === 'all') ? 'aria-current="page"' : ''; ?>>
                            <i class="ri-team-line"></i>
                            <span>All</span>
                            <span class="badge rounded-pill <?php echo ($filter_status === 'all') ? 'bg-white text-dark' : 'bg-light text-dark'; ?>"><?php echo $status_counts['all']; ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($activePillUrl); ?>"
                           class="blf-status-pill <?php echo ($filter_status === 'active') ? 'active-unblocked' : ''; ?>"
                           <?php echo ($filter_status === 'active') ? 'aria-current="page"' : ''; ?>>
                            <i class="ri-checkbox-circle-line"></i>
                            <span>Active / Unblocked</span>
                            <span class="badge rounded-pill <?php echo ($filter_status === 'active') ? 'bg-white text-success' : 'bg-success-subtle text-success'; ?>"><?php echo $status_counts['active']; ?></span>
                        </a>
                        <a href="<?php echo htmlspecialchars($blockedPillUrl); ?>"
                           class="blf-status-pill <?php echo ($filter_status === 'blocked') ? 'active-blocked' : ''; ?>"
                           <?php echo ($filter_status === 'blocked') ? 'aria-current="page"' : ''; ?>>
                            <i class="ri-lock-line"></i>
                            <span>Blocked</span>
                            <span class="badge rounded-pill <?php echo ($filter_status === 'blocked') ? 'bg-white text-danger' : 'bg-warning-subtle text-danger'; ?>"><?php echo $status_counts['blocked']; ?></span>
                        </a>
                    </div>
                    <span class="fw-semibold fs-12 text-muted">
                        <i class="ri-checkbox-multiple-line me-1 text-success"></i>Tip: Check multiple rows below to Block/Unblock together
                    </span>
                </nav>

                <search>
                    <form method="GET" action="<?php echo htmlspecialchars($url_file_name); ?>" class="d-flex align-items-center gap-3 flex-wrap">
                        <?php if ($filter_r_id !== ''): ?>
                            <input type="hidden" name="r_id" value="<?php echo htmlspecialchars($filter_r_id); ?>">
                        <?php endif; ?>

                        <div class="d-flex align-items-center gap-2">
                            <label for="filter_group_id" class="fw-semibold fs-13 text-dark mb-0" style="white-space:nowrap;">
                                <i class="ri-community-line me-1 text-success"></i>Group:
                            </label>
                            <select id="filter_group_id" name="group_id" class="form-select form-select-sm" style="min-width:185px; max-width:230px;">
                                <option value="">-- All Groups --</option>
                                <?php foreach($all_groups as $gid => $g) { ?>
                                    <option value="<?php echo $gid; ?>" <?php echo ($filter_group_id === $gid) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($g['name']); ?>
                                    </option>
                                <?php } ?>
                                <option value="unassigned" <?php echo $filter_unassigned ? 'selected' : ''; ?>>Unassigned (No Group)</option>
                            </select>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <label for="filter_status" class="fw-semibold fs-13 text-dark mb-0" style="white-space:nowrap;">
                                <i class="ri-shield-user-line me-1 text-success"></i>Status:
                            </label>
                            <select id="filter_status" name="status_filter" class="form-select form-select-sm" style="min-width:165px;">
                                <option value="all" <?php echo ($filter_status === 'all') ? 'selected' : ''; ?>>All (Active &amp; Blocked)</option>
                                <option value="active" <?php echo ($filter_status === 'active') ? 'selected' : ''; ?>>Active / Unblocked</option>
                                <option value="blocked" <?php echo ($filter_status === 'blocked') ? 'selected' : ''; ?>>Blocked Only</option>
                            </select>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <label for="filter_search" class="fw-semibold fs-13 text-dark mb-0" style="white-space:nowrap;">
                                <i class="ri-search-line me-1 text-success"></i>Search:
                            </label>
                            <input type="search" id="filter_search" name="search" class="form-control form-control-sm" style="min-width:200px; max-width:230px;"
                                   autocorrect="off" autocapitalize="none" spellcheck="false"
                                   placeholder="Name, email, mobile..." value="<?php echo htmlspecialchars($raw_search); ?>">
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <label for="filter_per_page" class="fw-semibold fs-13 text-dark mb-0" style="white-space:nowrap;">
                                Show:
                            </label>
                            <select id="filter_per_page" name="per_page" class="form-select form-select-sm" style="width:82px;">
                                <?php foreach ($allowed_per_page as $ppOpt): ?>
                                    <option value="<?php echo $ppOpt; ?>" <?php echo ($per_page === $ppOpt) ? 'selected' : ''; ?>><?php echo $ppOpt; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="submit" class="btn btn-sm btn-success px-3" style="background-color:#0B4F37; border-color:#0B4F37;">
                                <i class="ri-check-line me-1"></i>Apply
                            </button>
                            <?php if($filter_group_id > 0 || $filter_unassigned || $filter_status !== 'all' || $raw_search !== '' || $per_page !== 10 || $filter_r_id !== ''): ?>
                                <a href="<?php echo htmlspecialchars($url_file_name); ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="ri-close-line me-1"></i>Clear
                                </a>
                            <?php endif; ?>
                            <span class="fw-semibold fs-13 text-success">
                                <i class="ri-filter-line me-1"></i><?php echo $total_users; ?> member(s) found
                            </span>
                        </div>
                    </form>
                </search>
            </div>

            <!-- Members Data Table Card -->
            <div class="blf-card-section">
                <!-- Multi-Select Bulk Block / Unblock Action Bar (linked via form="bulkStatusForm" on row checkboxes) -->
                <form method="POST" action="<?php echo htmlspecialchars($url_file_name . (!empty($redirect_params) ? '?' . http_build_query($redirect_params) : '')); ?>" id="bulkStatusForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($blf_csrf); ?>">
                    <div class="blf-bulk-toolbar" id="bulkActionBar">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fs-12 rounded-pill fw-semibold" id="bulkSelectedSummary" role="status" aria-live="polite">
                                <i class="ri-checkbox-multiple-blank-line me-1"></i>0 member(s) selected
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="bulkSelectVisibleBtn">
                                <i class="ri-check-double-line me-1"></i>Select All Visible
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="bulkClearSelectionBtn">
                                <i class="ri-close-circle-line me-1"></i>Clear Selection
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="submit" name="bulk_status_submit" value="block" id="bulkBlockBtn" disabled
                                    class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1 px-3 py-1"
                                    style="background:rgba(234,88,12,0.12); color:#c2410c; border:1px solid #fdba74; border-radius:8px; min-height:34px;">
                                <i class="ri-lock-line"></i>
                                <span>Block Selected</span>
                            </button>
                            <button type="submit" name="bulk_status_submit" value="unblock" id="bulkUnblockBtn" disabled
                                    class="btn btn-sm fw-semibold d-inline-flex align-items-center gap-1 px-3 py-1"
                                    style="background:rgba(22,163,74,0.12); color:#15803d; border:1px solid #86efac; border-radius:8px; min-height:34px;">
                                <i class="ri-lock-unlock-line"></i>
                                <span>Unblock Selected</span>
                            </button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive" tabindex="0" role="region" aria-label="Registered members directory table">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th scope="col" class="all text-center blf-check-cell" data-orderable="false" style="width: 44px;">
                                    <input type="checkbox" class="form-check-input blf-select-checkbox" id="selectAllUsers" aria-label="Select all visible members">
                                </th>
                                <th scope="col" style="width: 50px;">S.No</th>
                                <th scope="col">Member Profile</th>
                                <th scope="col">Group Tag</th>
                                <th scope="col">Business Name</th>
                                <th scope="col">Category</th>
                                <th scope="col">Account Status</th>
                                <th scope="col" class="text-center" style="min-width: 250px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = $offset + 1;
                            $all_row_json = []; // collect JSON outside table
                            if(!empty($users)) {
                                foreach ($users as $row) {
                                    $current_date = date('Y-m-d');
                                    $subscription_expired = !empty($row['subscription_expired'])
                                        ? date('Y-m-d', strtotime($row['subscription_expired']))
                                        : '';
                                    $is_expired = !empty($subscription_expired) && $subscription_expired < $current_date;
                                    
                                    $img_src = (!empty($row['profile_image']) && file_exists("../img/".basename($row['profile_image'])))
                                        ? "../img/".basename($row['profile_image'])
                                        : "assets/images/users/avatar-1.jpg";
                                    
                                    $user_id = $row['sno'];
                                    $assigned_group_id = $user_group_map[$user_id] ?? 0;
                                    $assigned_group_name = isset($all_groups[$assigned_group_id]) ? $all_groups[$assigned_group_id]['name'] : '';
                                    
                                    $safe_row_for_json = $row;
                                    unset($safe_row_for_json['password']);
                                    $row_json = [
                                        'user' => $safe_row_for_json,
                                        'group_id' => $assigned_group_id,
                                        'group_name' => $assigned_group_name,
                                        'img_src' => $img_src
                                    ];
                                    // Store for output AFTER table
                                    $all_row_json[$user_id] = $row_json;
                            ?>
                                <tr data-group="<?php echo htmlspecialchars(strtolower($assigned_group_name ?: '__unassigned__')); ?>" class="<?php echo $is_expired ? 'subscription-expired-row' : ''; ?>" style="<?php echo $is_expired ? 'background-color:#fff1f2 !important; border-left:5px solid #dc2626;' : ''; ?>" >

                                    <td class="text-center blf-check-cell">
                                        <input type="checkbox"
                                               class="form-check-input blf-select-checkbox user-select-checkbox"
                                               form="bulkStatusForm"
                                               name="selected_user_ids[]"
                                               value="<?php echo intval($user_id); ?>"
                                               data-status="<?php echo intval($row['status']); ?>"
                                               aria-label="Select <?php echo htmlspecialchars($row['name'] ?: 'Member', ENT_QUOTES, 'UTF-8'); ?>">
                                    </td>
                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td data-order="<?php echo htmlspecialchars(strtolower($row['name'] ?: 'zzzz')); ?>">
                                        <div class="d-flex align-items-center gap-3">
                                            <a href="<?php echo $img_src; ?>" target="_blank">
                                                <img src="<?php echo $img_src; ?>" alt="Avatar" class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">
                                            </a>
                                            <div>
                                                <div class="fw-bold text-dark fs-14"><?php echo htmlspecialchars($row['name'] ?: 'N/A'); ?></div>
                                                <div class="text-muted fs-12"><?php echo htmlspecialchars($row['email'] ?: 'No Email'); ?> <?php echo !empty($row['mobile']) ? '| '.htmlspecialchars($row['mobile']) : ''; ?></div>
                                                <div class="mt-1 fs-11 text-muted">
                                                    <span><i class="ri-calendar-line text-success me-1"></i>Joined: <?php echo !empty($row['date']) ? date('d M Y', strtotime($row['date'])) : 'N/A'; ?></span>
                                                    <?php if(!empty($row['subscription_expired'])): ?>
                                                        <span class="ms-2"><i class="ri-time-line <?php echo $is_expired ? 'text-danger fw-bold' : 'text-warning'; ?> me-1"></i>Valid: <?php echo date('d M Y', strtotime($row['subscription_expired'])); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if(!empty($assigned_group_name)) { ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill fw-semibold"><i class="ri-community-line me-1"></i><?php echo htmlspecialchars($assigned_group_name); ?></span>
                                        <?php } else { ?>
                                            <span class="badge bg-light text-muted border px-3 py-1 fs-12 rounded-pill">Unassigned</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?php echo htmlspecialchars($row['business_name'] ?: 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <?php if(!empty($row['business_category'])) { ?>
                                            <span class="badge bg-primary-subtle text-primary text-uppercase px-2 py-1 fs-11 fw-semibold"><?php echo htmlspecialchars($row['business_category']); ?></span>
                                        <?php } else { ?>
                                            <span class="text-muted fs-12">N/A</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($is_expired) { ?>

                                            <div style="display:flex; flex-direction:column; align-items:flex-start; gap:5px;">
                                        
                                                <span class="badge rounded-pill px-3 py-2"
                                                      style="background:#dc2626 !important; color:#fff !important; display:inline-flex !important; visibility:visible !important;">
                                                    <i class="ri-time-line me-1"></i> EXPIRED
                                                </span>
                                        
                                                <div class="text-danger fs-11 fw-semibold">
                                                    Expired: <?php echo htmlspecialchars($subscription_expired); ?>
                                                </div>
                                        
                                                <a href="<?php echo htmlspecialchars($url_file_name); ?>?renew_id=<?php echo (int)$row['sno']; ?>"
                                                   onclick="return confirm('Renew this user subscription for 1 year?');"
                                                   style="
                                                        display:inline-flex !important;
                                                        visibility:visible !important;
                                                        opacity:1 !important;
                                                        align-items:center;
                                                        justify-content:center;
                                                        background:#0B4F37 !important;
                                                        color:#fff !important;
                                                        border:1px solid #0B4F37 !important;
                                                        border-radius:6px;
                                                        padding:6px 12px;
                                                        margin-top:3px;
                                                        text-decoration:none !important;
                                                        font-size:12px;
                                                        font-weight:600;
                                                        white-space:nowrap;
                                                        position:relative;
                                                        z-index:10;
                                                   ">
                                                    <i class="ri-refresh-line me-1"></i>
                                                    Renew 1 Year
                                                </a>
                                        
                                            </div>
                                        
                                        <?php } elseif ($row['status'] == 1) { ?>
                                    
                                            <a href="<?php echo htmlspecialchars($url_file_name . '?' . http_build_query(array_merge($redirect_params, ['status' => 0, 'id' => $row['sno']]))); ?>"
                                               class="badge-status status-approved text-decoration-none">
                                                <i class="ri-checkbox-circle-line me-1"></i>Active
                                            </a>
                                    
                                        <?php } else { ?>
                                    
                                            <a href="<?php echo htmlspecialchars($url_file_name . '?' . http_build_query(array_merge($redirect_params, ['status' => 1, 'id' => $row['sno']]))); ?>"
                                               class="badge-status status-rejected text-decoration-none">
                                                <i class="ri-close-circle-line me-1"></i>Inactive
                                            </a>
                                    
                                        <?php } ?>
                                    </td>

                                    <td class="text-center" style="white-space: nowrap;">
                                        <div class="d-flex align-items-center justify-content-center gap-2 flex-nowrap">
                                            <button type="button" onclick="openViewUserModal(<?php echo $user_id; ?>)" class="btn-action-icon btn-action-approve d-flex flex-column align-items-center" title="View Member Profile" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:46px;">
                                                <i class="ri-eye-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">View</span>
                                            </button>
                                            <button type="button" onclick="openEditUserModal(<?php echo $user_id; ?>)" class="btn-action-icon btn-action-view d-flex flex-column align-items-center" title="Edit Member Profile" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:46px;">
                                                <i class="ri-pencil-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">Edit</span>
                                            </button>
                                            <?php if ($row['status'] == 1) { ?>
                                            <a href="<?php echo htmlspecialchars($url_file_name . '?' . http_build_query(array_merge($redirect_params, ['status' => 0, 'id' => $row['sno']]))); ?>" onclick="return confirm('Block this user? They will not be able to login.');" class="btn-action-icon d-flex flex-column align-items-center" title="Block User" style="background:rgba(234,88,12,0.10); color:#ea580c; height:auto; padding:6px 10px; gap:3px; min-width:46px; text-decoration:none;">
                                                <i class="ri-lock-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">Block</span>
                                            </a>
                                            <?php } else { ?>
                                            <a href="<?php echo htmlspecialchars($url_file_name . '?' . http_build_query(array_merge($redirect_params, ['status' => 1, 'id' => $row['sno']]))); ?>" onclick="return confirm('Unblock this user? They will regain login access.');" class="btn-action-icon d-flex flex-column align-items-center" title="Unblock User" style="background:rgba(22,163,74,0.10); color:#16a34a; height:auto; padding:6px 10px; gap:3px; min-width:46px; text-decoration:none;">
                                                <i class="ri-lock-unlock-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">Unblock</span>
                                            </a>
                                            <?php } ?>
                                            <?php
                                            $rowPassInfo = password_get_info((string)($row['password'] ?? ''));
                                            $rowIsHashed = !empty($rowPassInfo['algo']);
                                            $cred_confirm = $rowIsHashed
                                                ? "This member's password is encrypted. Generate a fresh working temporary password and email it + subscription dates to " . ($row['email'] ?: 'this member') . " via official@blf.co.in?"
                                                : "Send BLF App login credentials & subscription dates to " . ($row['email'] ?: 'this member') . " via official@blf.co.in?";
                                            if (intval($row['status']) !== 1) {
                                                $cred_confirm .= " (Note: This account is currently Inactive/Blocked)";
                                            }
                                            ?>
                                            <form method="post" style="display:inline; margin:0;" onsubmit="return confirm(<?php echo htmlspecialchars(json_encode($cred_confirm), ENT_QUOTES, 'UTF-8'); ?>);">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($blf_csrf); ?>">
                                                <input type="hidden" name="action" value="send_cred_mail">
                                                <input type="hidden" name="user_id" value="<?php echo intval($row['sno']); ?>">
                                                <button type="submit" class="btn-action-icon d-flex flex-column align-items-center border-0" title="Send App Credentials &amp; Subscription Mail" style="background:rgba(11,79,55,0.10); color:#0B4F37; height:auto; padding:6px 10px; gap:3px; min-width:46px; cursor:pointer;">
                                                    <i class="ri-mail-send-line" style="font-size:15px;"></i>
                                                    <span style="font-size:9px; font-weight:600; line-height:1;">Creds</span>
                                                </button>
                                            </form>
                                            <a href="user_detail.php?id=<?php echo $row['sno']; ?>" target="_blank" class="btn-action-icon btn-action-pdf d-flex flex-column align-items-center" title="View Full Activity & Reports" style="height:auto; padding:6px 10px; gap:3px; min-width:46px; text-decoration:none;">
                                                <i class="ri-file-list-3-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">Reports</span>
                                            </a>
                                            <a href="<?php echo $url_file_name; ?>?did=<?php echo $row['sno']; ?>" onclick="return confirm('Are you sure you want to permanently delete this user? This action cannot be undone.');" class="btn-action-icon btn-action-delete d-flex flex-column align-items-center" title="Delete User" style="height:auto; padding:6px 10px; gap:3px; min-width:46px; text-decoration:none;">
                                                <i class="ri-delete-bin-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">Delete</span>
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

                <!-- User JSON data OUTSIDE table so browser doesn't strip it -->
                <?php foreach($all_row_json as $uid => $rj): ?>
                <script id="user_data_<?php echo $uid; ?>" type="application/json"><?php echo json_encode($rj, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?></script>
                <?php endforeach; ?>


                <!-- Pagination Bar -->
                <?php
                $start_entry = ($total_users === 0) ? 0 : $offset + 1;
                $end_entry   = min($offset + $per_page, $total_users);
                $page_url_base = 'user.php?' . http_build_query(array_merge($base_params));
                ?>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 px-2 pb-2">
                    <div class="text-muted fs-13">
                        Showing <strong><?php echo $start_entry; ?></strong> to <strong><?php echo $end_entry; ?></strong> of <strong><?php echo $total_users; ?></strong> entries
                    </div>
                    <?php if($total_pages > 1): ?>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <!-- Previous -->
                            <li class="page-item <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo $page_url_base . '&page=' . ($current_page - 1); ?>">Previous</a>
                            </li>
                            <?php
                            // Show page numbers with ellipsis
                            $start_p = max(1, $current_page - 2);
                            $end_p   = min($total_pages, $current_page + 2);
                            if ($start_p > 1) { echo '<li class="page-item disabled"><span class="page-link">1</span></li>'; if($start_p > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>'; }
                            for ($p = $start_p; $p <= $end_p; $p++): ?>
                            <li class="page-item <?php echo ($p === $current_page) ? 'active' : ''; ?>">
                                <a class="page-link" href="<?php echo $page_url_base . '&page=' . $p; ?>"><?php echo $p; ?></a>
                            </li>
                            <?php endfor;
                            if ($end_p < $total_pages) { if($end_p < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>'; echo '<li class="page-item"><a class="page-link" href="' . $page_url_base . '&page=' . $total_pages . '">' . $total_pages . '</a></li>'; }
                            ?>
                            <!-- Next -->
                            <li class="page-item <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="<?php echo $page_url_base . '&page=' . ($current_page + 1); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <!-- container-fluid -->
    </div>
    <!-- End Page-content -->

    </script>

<?php include('footer.php'); ?>


<script>
    /* Modal functions - Bootstrap is now loaded from footer.php above */
    function openViewUserModal(userId) {
        try {
            var dataEl = document.getElementById('user_data_' + userId);
            if (!dataEl) { alert('User data not found for ID: ' + userId); return; }
            var data = JSON.parse(dataEl.textContent || dataEl.innerText);
            var user = data.user;
            var groupName = data.group_name;
            var imgSrc = data.img_src;

            document.getElementById('view_avatar').src = imgSrc || 'assets/images/users/avatar-1.jpg';
            document.getElementById('view_name').innerText = user.name || 'N/A';
            document.getElementById('view_business_name').innerText = user.business_name || 'No Company Listed';
            document.getElementById('view_email').innerText = user.email || 'N/A';
            document.getElementById('view_mobile').innerText = user.mobile || 'N/A';
            document.getElementById('view_dob').innerText = user.dob || 'N/A';
            document.getElementById('view_anniversary').innerText = user.anniversary || 'N/A';

            var locStr = [user.city, user.state, user.pincode].filter(Boolean).join(', ');
            document.getElementById('view_location').innerText = locStr || 'N/A';
            document.getElementById('view_category').innerText = user.business_category || 'N/A';
            document.getElementById('view_reg_no').innerText = user.business_registration_no || 'N/A';
            document.getElementById('view_website').innerText = user.business_website || 'N/A';
            document.getElementById('view_b_address').innerText = user.business_address || 'N/A';
            document.getElementById('view_social').innerText = user.social_media_link || 'N/A';
            document.getElementById('view_referral_code').innerText = user.referral_code || 'N/A';

            var groupTagEl = document.getElementById('view_group_tag');
            if (groupName && groupName !== '') {
                groupTagEl.className = 'ms-2 badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill fw-semibold';
                groupTagEl.innerHTML = '<i class="ri-community-line me-1"></i>' + groupName;
            } else {
                groupTagEl.className = 'ms-2 badge bg-light text-muted border px-3 py-1 fs-12 rounded-pill';
                groupTagEl.innerText = 'No Group Assigned';
            }

            var statusBadgeEl = document.getElementById('view_status_badge');
            if (user.status == 1) {
                statusBadgeEl.className = 'ms-2 badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill';
                statusBadgeEl.innerText = 'Active';
            } else {
                statusBadgeEl.className = 'ms-2 badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 fs-12 rounded-pill';
                statusBadgeEl.innerText = 'Inactive';
            }

            document.getElementById('view_full_report_btn').href = 'user_detail.php?id=' + user.sno;

            var modalElement = document.getElementById('viewUserModal');
            var viewModal = new bootstrap.Modal(modalElement);
            viewModal.show();
        } catch(e) {
            console.error("Error opening view user modal:", e);
        }
    }

    function openEditUserModal(userId) {
        try {
            var dataEl = document.getElementById('user_data_' + userId);
            if (!dataEl) { alert('User data not found for ID: ' + userId); return; }
            var data = JSON.parse(dataEl.textContent || dataEl.innerText);
            var user = data.user;
            var groupId = data.group_id;

            document.getElementById('edit_user_id').value = user.sno || '';
            document.getElementById('edit_name').value = user.name || '';
            document.getElementById('edit_email').value = user.email || '';
            document.getElementById('edit_mobile').value = user.mobile || '';
            document.getElementById('edit_dob').value = user.dob || '';
            document.getElementById('edit_anniversary').value = user.anniversary || '';
            document.getElementById('edit_city').value = user.city || '';
            document.getElementById('edit_state').value = user.state || '';
            document.getElementById('edit_pincode').value = user.pincode || '';
            document.getElementById('edit_business_name').value = user.business_name || '';
            document.getElementById('edit_business_category').value = user.business_category || '';
            document.getElementById('edit_business_registration_no').value = user.business_registration_no || '';
            document.getElementById('edit_business_website').value = user.business_website || '';
            document.getElementById('edit_social_media_link').value = user.social_media_link || '';

            var groupSelect = document.getElementById('edit_group_id');
            if (groupSelect) { groupSelect.value = groupId || '0'; }

            var modalElement = document.getElementById('editUserModal');
            var editModal = new bootstrap.Modal(modalElement);
            editModal.show();
        } catch(e) {
            console.error("Error opening edit user modal:", e);
        }
    }

    (function initBulkUserSelection() {
        var form = document.getElementById('bulkStatusForm');
        var selectAllBox = document.getElementById('selectAllUsers');
        var selectVisibleBtn = document.getElementById('bulkSelectVisibleBtn');
        var clearSelectionBtn = document.getElementById('bulkClearSelectionBtn');
        var blockBtn = document.getElementById('bulkBlockBtn');
        var unblockBtn = document.getElementById('bulkUnblockBtn');
        var summaryEl = document.getElementById('bulkSelectedSummary');
        var actionBarEl = document.getElementById('bulkActionBar');
        var tableEl = document.getElementById('example');

        if (!form || !tableEl) return;

        // Track selected IDs and their current status ('1' active, '0' blocked) across client-side table draws
        var selectedMembers = new Map();

        // Sync DataTables page length with selected PHP per_page so all loaded rows show seamlessly
        var dtInstance = null;
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.dataTable && window.jQuery.fn.dataTable.isDataTable('#example')) {
            dtInstance = window.jQuery('#example').DataTable();
            var targetLen = <?php echo intval($per_page); ?>;
            if (dtInstance.page.len() !== targetLen) {
                dtInstance.page.len(targetLen).draw(false);
            }
        }

        function getVisibleCheckboxes() {
            if (dtInstance) {
                return dtInstance.rows({ page: 'current', search: 'applied' }).nodes().toArray()
                    .map(function (tr) { return tr.querySelector('.user-select-checkbox'); })
                    .filter(Boolean);
            }
            return Array.prototype.slice.call(tableEl.querySelectorAll('tbody .user-select-checkbox'));
        }

        function getAllLoadedCheckboxes() {
            if (dtInstance) {
                return dtInstance.rows().nodes().toArray()
                    .map(function (tr) { return tr.querySelector('.user-select-checkbox'); })
                    .filter(Boolean);
            }
            return Array.prototype.slice.call(tableEl.querySelectorAll('tbody .user-select-checkbox'));
        }

        function syncRowVisualState(cb) {
            var tr = cb.closest('tr');
            if (tr) {
                tr.classList.toggle('blf-row-selected', cb.checked);
            }
        }

        function updateBulkUi() {
            var totalSelected = selectedMembers.size;
            var activeSelected = 0;
            var blockedSelected = 0;
            selectedMembers.forEach(function (statusVal) {
                if (String(statusVal) === '1') {
                    activeSelected++;
                } else {
                    blockedSelected++;
                }
            });

            if (summaryEl) {
                if (totalSelected === 0) {
                    summaryEl.innerHTML = '<i class="ri-checkbox-multiple-blank-line me-1"></i>0 member(s) selected';
                } else {
                    summaryEl.innerHTML =
                        '<i class="ri-checkbox-multiple-line me-1"></i>' +
                        totalSelected + ' member(s) selected' +
                        ' <span class="ms-1 text-dark fw-normal">(' + activeSelected + ' Active, ' + blockedSelected + ' Blocked)</span>';
                }
            }

            if (actionBarEl) {
                actionBarEl.classList.toggle('has-selection', totalSelected > 0);
            }

            if (blockBtn) {
                blockBtn.disabled = (totalSelected === 0);
            }
            if (unblockBtn) {
                unblockBtn.disabled = (totalSelected === 0);
            }
            if (clearSelectionBtn) {
                clearSelectionBtn.classList.toggle('d-none', totalSelected === 0);
            }

            var visibleBoxes = getVisibleCheckboxes();
            visibleBoxes.forEach(function (cb) {
                var uid = String(cb.value);
                cb.checked = selectedMembers.has(uid);
                syncRowVisualState(cb);
            });

            if (selectAllBox) {
                if (visibleBoxes.length === 0) {
                    selectAllBox.checked = false;
                    selectAllBox.indeterminate = false;
                    selectAllBox.disabled = true;
                } else {
                    selectAllBox.disabled = false;
                    var checkedCount = visibleBoxes.filter(function (cb) { return cb.checked; }).length;
                    selectAllBox.checked = (checkedCount === visibleBoxes.length);
                    selectAllBox.indeterminate = (checkedCount > 0 && checkedCount < visibleBoxes.length);
                }
            }

            if (selectVisibleBtn) {
                selectVisibleBtn.disabled = (visibleBoxes.length === 0);
            }
        }

        function toggleVisibleBoxes(shouldCheck) {
            var visibleBoxes = getVisibleCheckboxes();
            visibleBoxes.forEach(function (cb) {
                var uid = String(cb.value);
                cb.checked = shouldCheck;
                if (shouldCheck) {
                    selectedMembers.set(uid, cb.getAttribute('data-status') || '1');
                } else {
                    selectedMembers.delete(uid);
                }
                syncRowVisualState(cb);
            });
            updateBulkUi();
        }

        tableEl.addEventListener('change', function (e) {
            var target = e.target;
            if (!target) return;

            if (target.id === 'selectAllUsers') {
                toggleVisibleBoxes(target.checked);
                return;
            }

            if (target.classList && target.classList.contains('user-select-checkbox')) {
                var uid = String(target.value);
                if (target.checked) {
                    selectedMembers.set(uid, target.getAttribute('data-status') || '1');
                } else {
                    selectedMembers.delete(uid);
                }
                syncRowVisualState(target);
                updateBulkUi();
            }
        });

        // Clicking cell padding around a checkbox also toggles it cleanly
        tableEl.addEventListener('click', function (e) {
            var cell = e.target.closest('td.blf-check-cell');
            if (!cell || e.target.tagName === 'INPUT') return;
            var cb = cell.querySelector('.user-select-checkbox');
            if (cb) {
                cb.checked = !cb.checked;
                cb.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });

        if (selectVisibleBtn) {
            selectVisibleBtn.addEventListener('click', function () {
                var visibleBoxes = getVisibleCheckboxes();
                var allChecked = visibleBoxes.length > 0 && visibleBoxes.every(function (cb) { return cb.checked; });
                toggleVisibleBoxes(!allChecked);
            });
        }

        if (clearSelectionBtn) {
            clearSelectionBtn.addEventListener('click', function () {
                selectedMembers.clear();
                getAllLoadedCheckboxes().forEach(function (cb) {
                    cb.checked = false;
                    syncRowVisualState(cb);
                });
                updateBulkUi();
            });
        }

        if (dtInstance) {
            window.jQuery('#example').on('draw.dt', function () {
                updateBulkUi();
            });
        }

        var pendingBulkAction = '';
        if (blockBtn) {
            blockBtn.addEventListener('click', function () { pendingBulkAction = 'block'; });
        }
        if (unblockBtn) {
            unblockBtn.addEventListener('click', function () { pendingBulkAction = 'unblock'; });
        }

        form.addEventListener('submit', function (e) {
            var totalSelected = selectedMembers.size;
            if (totalSelected === 0) {
                e.preventDefault();
                alert('Please select at least one member first.');
                return;
            }

            var submitter = e.submitter || null;
            var actionVal = (submitter && submitter.value) ? submitter.value : pendingBulkAction;
            var confirmText = (actionVal === 'unblock')
                ? ('Unblock ' + totalSelected + ' selected member(s)? They will regain login access.')
                : ('Block ' + totalSelected + ' selected member(s)? They will not be able to login.');

            if (!window.confirm(confirmText)) {
                e.preventDefault();
                return;
            }

            // Ensure any selected checkboxes detached across DataTables pages are included in POST payload
            form.querySelectorAll('input.blf-sync-id').forEach(function (el) { el.remove(); });
            var domChecked = new Set(
                Array.prototype.slice.call(tableEl.querySelectorAll('tbody .user-select-checkbox:checked'))
                    .map(function (cb) { return String(cb.value); })
            );
            selectedMembers.forEach(function (_st, uid) {
                if (!domChecked.has(uid)) {
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'selected_user_ids[]';
                    hidden.value = uid;
                    hidden.className = 'blf-sync-id';
                    form.appendChild(hidden);
                }
            });

            // Keep submitter value intact via hidden field before disabling submit buttons to avoid double-POST
            if (actionVal) {
                var actHidden = document.createElement('input');
                actHidden.type = 'hidden';
                actHidden.name = 'bulk_status_submit';
                actHidden.value = actionVal;
                actHidden.className = 'blf-sync-id';
                form.appendChild(actHidden);
            }
            if (blockBtn) blockBtn.disabled = true;
            if (unblockBtn) unblockBtn.disabled = true;
        });

        updateBulkUi();
    })();
</script>