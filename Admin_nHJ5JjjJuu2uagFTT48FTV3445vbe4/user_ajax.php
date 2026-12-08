<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include("config.php");

header("Content-Type: application/json");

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

$draw   = intval($_POST['draw'] ?? 1);
$start  = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 10);
if ($length <= 0) { $length = 10; }

$search_value = trim($_POST['search']['value'] ?? '');
$group_filter = trim($_POST['group_filter'] ?? '');

$where_clauses = [];

if (!empty($search_value)) {
    $escaped_search = $con->real_escape_string($search_value);
    $where_clauses[] = "(name LIKE '%$escaped_search%' OR email LIKE '%$escaped_search%' OR mobile LIKE '%$escaped_search%' OR business_name LIKE '%$escaped_search%' OR business_category LIKE '%$escaped_search%')";
}

if (!empty($group_filter)) {
    if ($group_filter === '__unassigned__') {
        $assigned_user_ids = array_keys($user_group_map);
        if (!empty($assigned_user_ids)) {
            $ids_str = implode(',', array_map('intval', $assigned_user_ids));
            $where_clauses[] = "sno NOT IN ($ids_str)";
        }
    } else {
        $filter_group_id = intval($group_filter);
        $group_user_ids = [];
        foreach ($user_group_map as $uid => $gid) {
            if ($gid == $filter_group_id) {
                $group_user_ids[] = $uid;
            }
        }
        if (!empty($group_user_ids)) {
            $ids_str = implode(',', array_map('intval', $group_user_ids));
            $where_clauses[] = "sno IN ($ids_str)";
        } else {
            $where_clauses[] = "1=0";
        }
    }
}

$where_sql = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

// Count Total & Filtered Records
$total_records_res = $con->query("SELECT COUNT(*) AS cnt FROM `user`");
$total_records = ($total_records_res) ? intval($total_records_res->fetch_assoc()['cnt']) : 0;

$filtered_records_res = $con->query("SELECT COUNT(*) AS cnt FROM `user` $where_sql");
$filtered_records = ($filtered_records_res) ? intval($filtered_records_res->fetch_assoc()['cnt']) : 0;

// Order By Name ASC (Alphabetical)
$sql = "SELECT * FROM `user` $where_sql ORDER BY LOWER(name) ASC LIMIT $start, $length";
$query_res = $con->query($sql);

$data = [];
$i = $start + 1;

if ($query_res) {
    while ($row = $query_res->fetch_assoc()) {
        $user_id = $row['sno'];
        $assigned_group_id = $user_group_map[$user_id] ?? 0;
        $assigned_group_name = isset($all_groups[$assigned_group_id]) ? $all_groups[$assigned_group_id]['name'] : '';

        $img_src = (!empty($row['profile_image']) && file_exists("../img/".basename($row['profile_image'])))
            ? "../img/".basename($row['profile_image'])
            : "assets/images/users/avatar-1.jpg";

        $row_json = [
            'user' => $row,
            'group_id' => $assigned_group_id,
            'group_name' => $assigned_group_name,
            'img_src' => $img_src
        ];

        $json_payload = htmlspecialchars(json_encode($row_json, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');

        // Column 0: S.No
        $sno_html = '<span class="fw-semibold text-muted">' . $i . '</span>';

        // Column 1: Member Profile
        $profile_name = htmlspecialchars($row['name'] ?: 'N/A');
        $profile_email = htmlspecialchars($row['email'] ?: 'No Email');
        $profile_mobile = !empty($row['mobile']) ? ' | ' . htmlspecialchars($row['mobile']) : '';

        $profile_html = '<script id="user_data_' . $user_id . '" type="application/json">' . $json_payload . '</script>';
        $profile_html .= '<div class="d-flex align-items-center gap-3">';
        $profile_html .= '<a href="' . $img_src . '" target="_blank">';
        $profile_html .= '<img src="' . $img_src . '" alt="Avatar" class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">';
        $profile_html .= '</a>';
        $profile_html .= '<div>';
        $profile_html .= '<div class="fw-bold text-dark fs-14">' . $profile_name . '</div>';
        $profile_html .= '<div class="text-muted fs-12">' . $profile_email . $profile_mobile . '</div>';
        $profile_html .= '</div></div>';

        // Column 2: Group Tag
        if (!empty($assigned_group_name)) {
            $group_html = '<span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill fw-semibold"><i class="ri-community-line me-1"></i>' . htmlspecialchars($assigned_group_name) . '</span>';
        } else {
            $group_html = '<span class="badge bg-light text-muted border px-3 py-1 fs-12 rounded-pill">Unassigned</span>';
        }

        // Column 3: Business Name
        $business_html = '<div class="fw-semibold text-dark">' . htmlspecialchars($row['business_name'] ?: 'N/A') . '</div>';

        // Column 4: Category
        if (!empty($row['business_category'])) {
            $category_html = '<span class="badge bg-primary-subtle text-primary text-uppercase px-2 py-1 fs-11 fw-semibold">' . htmlspecialchars($row['business_category']) . '</span>';
        } else {
            $category_html = '<span class="text-muted fs-12">N/A</span>';
        }

        // Column 5: Status
        if ($row['status'] == 1) {
            $status_html = '<a href="user.php?status=0&id=' . $user_id . '" class="badge-status status-approved text-decoration-none"><i class="ri-checkbox-circle-line me-1"></i>Active</a>';
        } else {
            $status_html = '<a href="user.php?status=1&id=' . $user_id . '" class="badge-status status-rejected text-decoration-none"><i class="ri-close-circle-line me-1"></i>Inactive</a>';
        }

        // Column 6: Action
        $action_html = '<div class="d-flex align-items-center justify-content-center gap-1 flex-nowrap">';
        $action_html .= '<button type="button" onclick="openViewUserModal(' . $user_id . ')" class="btn-action-icon btn-action-approve d-flex flex-column align-items-center" title="View Member Profile" style="height:auto; padding:5px 8px; gap:2px; font-size:10px; min-width:44px;"><i class="ri-eye-line" style="font-size:14px;"></i><span style="font-size:9px; font-weight:600; line-height:1;">View</span></button>';
        $action_html .= '<button type="button" onclick="openEditUserModal(' . $user_id . ')" class="btn-action-icon btn-action-view d-flex flex-column align-items-center" title="Edit Member Profile" style="height:auto; padding:5px 8px; gap:2px; font-size:10px; min-width:44px;"><i class="ri-pencil-line" style="font-size:14px;"></i><span style="font-size:9px; font-weight:600; line-height:1;">Edit</span></button>';

        if ($row['status'] == 1) {
            $action_html .= '<a href="user.php?status=0&id=' . $user_id . '" onclick="return confirm(\'Block this user? They will not be able to login.\');" class="btn-action-icon d-flex flex-column align-items-center" title="Block User" style="background:rgba(234,88,12,0.10); color:#ea580c; height:auto; padding:5px 8px; gap:2px; min-width:44px; text-decoration:none;"><i class="ri-lock-line" style="font-size:14px;"></i><span style="font-size:9px; font-weight:600; line-height:1;">Block</span></a>';
        } else {
            $action_html .= '<a href="user.php?status=1&id=' . $user_id . '" onclick="return confirm(\'Unblock this user? They will regain login access.\');" class="btn-action-icon d-flex flex-column align-items-center" title="Unblock User" style="background:rgba(22,163,74,0.10); color:#16a34a; height:auto; padding:5px 8px; gap:2px; min-width:44px; text-decoration:none;"><i class="ri-lock-unlock-line" style="font-size:14px;"></i><span style="font-size:9px; font-weight:600; line-height:1;">Unblock</span></a>';
        }

        $action_html .= '<a href="user_detail.php?id=' . $user_id . '" target="_blank" class="btn-action-icon btn-action-pdf d-flex flex-column align-items-center" title="View Full Activity & Reports" style="height:auto; padding:5px 8px; gap:2px; min-width:44px; text-decoration:none;"><i class="ri-file-list-3-line" style="font-size:14px;"></i><span style="font-size:9px; font-weight:600; line-height:1;">Reports</span></a>';
        $action_html .= '<a href="user.php?did=' . $user_id . '" onclick="return confirm(\'Are you sure you want to permanently delete this user? This action cannot be undone.\');" class="btn-action-icon btn-action-delete d-flex flex-column align-items-center" title="Delete User" style="height:auto; padding:5px 8px; gap:2px; min-width:44px; text-decoration:none;"><i class="ri-delete-bin-line" style="font-size:14px;"></i><span style="font-size:9px; font-weight:600; line-height:1;">Delete</span></a>';
        $action_html .= '</div>';

        $data[] = [
            'DT_RowAttr' => [
                'data-group' => strtolower($assigned_group_name ?: '__unassigned__')
            ],
            '0' => $sno_html,
            '1' => $profile_html,
            '2' => $group_html,
            '3' => $business_html,
            '4' => $category_html,
            '5' => $status_html,
            '6' => $action_html
        ];

        $i++;
    }
}

echo json_encode([
    "draw" => $draw,
    "recordsTotal" => $total_records,
    "recordsFiltered" => $filtered_records,
    "data" => $data
]);
exit;