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

// ---- PHP Group Filter + Search + Pagination ----
$filter_group_id  = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
$filter_unassigned = isset($_GET['group_id']) && $_GET['group_id'] === 'unassigned';
$search_keyword   = isset($_GET['search']) ? trim($con->real_escape_string($_GET['search'])) : '';
$per_page         = 10;
$current_page     = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;

// Build WHERE clause
$where_parts = [];
if (!empty($search_keyword)) {
    $where_parts[] = "(u.name LIKE '%$search_keyword%' OR u.email LIKE '%$search_keyword%' OR u.mobile LIKE '%$search_keyword%' OR u.business_name LIKE '%$search_keyword%' OR u.business_category LIKE '%$search_keyword%')";
}

$join_clause = '';
if ($filter_unassigned) {
    $join_clause   = "LEFT JOIN group_join gj ON gj.user_id = u.sno";
    $where_parts[] = "gj.user_id IS NULL";
} elseif ($filter_group_id > 0) {
    $join_clause   = "INNER JOIN group_join gj ON gj.user_id = u.sno";
    $where_parts[] = "gj.group_id = $filter_group_id";
} else {
    $join_clause = '';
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
if(isset($_GET['r_id'])) {
    $r_id = $con->real_escape_string($_GET['r_id']);
    $users_res = $con->query("SELECT DISTINCT u.* FROM `user` u WHERE u.referral_code = '$r_id' ORDER BY LOWER(u.name) ASC LIMIT $per_page OFFSET $offset");
} else {
    $users_res = $con->query("SELECT DISTINCT u.* FROM `user` u $join_clause $where_sql ORDER BY LOWER(u.name) ASC LIMIT $per_page OFFSET $offset");
}
$users = [];
if($users_res) {
    while($u_row = $users_res->fetch_assoc()) { $users[] = $u_row; }
}

// Build base URL params (preserve group + search when paginating)
$base_params = [];
if ($filter_group_id > 0)  $base_params['group_id'] = $filter_group_id;
if ($filter_unassigned)    $base_params['group_id'] = 'unassigned';
if ($search_keyword !== '') $base_params['search']  = htmlspecialchars($search_keyword);


if (isset($_GET['status'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $status = intval($_GET['status']);
    
    $postData = [
        "action" => "update",
        "table"  => "user",
        "data"   => [
            "status" => $status
        ],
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
    
    echo "<script>window.location.href='$url_file_name';</script>";
    exit;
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
    $password = trim($_POST['password']);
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
        "password" => $password,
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
        "status" => 1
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

    if(isset($result['status']) && $result['status']) {
        $new_uid = $result['insert_id'] ?? ($result['id'] ?? 0);
        if($new_uid > 0 && $selected_group_id > 0) {
            $today_dt = date('Y-m-d');
            $con->query("INSERT INTO group_join (group_id, user_id, role, date) VALUES ($selected_group_id, $new_uid, 'User', '$today_dt')");
        }
        echo "<script>
        alert('User Added Successfully');
        window.location.href='$url_file_name';
        </script>";
        exit;
    } else {
        // Fallback: direct DB insert if cURL or API issue occurred
        $cols = implode("`, `", array_keys($data));
        $vals = implode("', '", array_map(function($v) use ($con) { return $con->real_escape_string($v); }, array_values($data)));
        $sql = "INSERT INTO `user` (`$cols`) VALUES ('$vals')";
        if ($con->query($sql)) {
            $new_uid = $con->insert_id;
            if($new_uid > 0 && $selected_group_id > 0) {
                $today_dt = date('Y-m-d');
                $con->query("INSERT INTO group_join (group_id, user_id, role, date) VALUES ($selected_group_id, $new_uid, 'User', '$today_dt')");
            }
            echo "<script>alert('User Added Successfully'); window.location.href='$url_file_name';</script>";
            exit;
        } else {
            $msg = $result['message'] ?? $con->error ?? 'Failed to add user';
            $msg = addslashes($msg);
            echo "<script>alert('$msg'); window.location.href='$url_file_name';</script>";
            exit;
        }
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

    if(!empty($_POST['password'])) {
        $data["password"] = trim($_POST['password']);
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

    // Aaj se 1 saal baad
    $new_expiry_date = date('Y-m-d', strtotime('+1 year'));

    $postData = [
        "action" => "update",
        "table"  => "user",
        "data"   => [
            "subscription_expired" => $new_expiry_date,
            "status" => 1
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
                    <button class="btn btn-success d-flex align-items-center gap-2 px-3 py-2" style="background-color:#0B4F37; border-color:#0B4F37; border-radius:8px;" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="ri-user-add-line fs-16"></i>
                        <span>+ Add New User</span>
                    </button>
                </div>
            </div>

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

            <!-- Filter By Group + Search Bar (PHP Server-Side) -->
            <div class="blf-card-section mb-3" style="padding: 16px 20px;">
                <form method="GET" action="" class="d-flex align-items-center gap-3 flex-wrap">
                    <label class="fw-semibold fs-13 text-dark mb-0" style="white-space:nowrap;">
                        <i class="ri-community-line me-1 text-success"></i>Filter by Group:
                    </label>
                    <select name="group_id" class="form-select form-select-sm" style="max-width:240px;">
                        <option value="">-- All Groups --</option>
                        <?php foreach($all_groups as $gid => $g) { ?>
                            <option value="<?php echo $gid; ?>" <?php echo ($filter_group_id === $gid) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['name']); ?>
                            </option>
                        <?php } ?>
                        <option value="unassigned" <?php echo $filter_unassigned ? 'selected' : ''; ?>>Unassigned (No Group)</option>
                    </select>

                    <label class="fw-semibold fs-13 text-dark mb-0" style="white-space:nowrap;">
                        <i class="ri-search-line me-1 text-success"></i>Search:
                    </label>
                    <input type="text" name="search" class="form-control form-control-sm" style="max-width:220px;"
                           placeholder="Name, email, mobile..." value="<?php echo htmlspecialchars($search_keyword); ?>">

                    <button type="submit" class="btn btn-sm btn-success px-3" style="background-color:#0B4F37; border-color:#0B4F37;">
                        <i class="ri-check-line me-1"></i>Apply
                    </button>
                    <?php if($filter_group_id > 0 || $filter_unassigned || $search_keyword !== ''): ?>
                    <a href="user.php" class="btn btn-sm btn-outline-secondary">
                        <i class="ri-close-line me-1"></i>Clear
                    </a>
                    <span class="fw-semibold fs-13 text-success">
                        <i class="ri-filter-line me-1"></i><?php echo $total_users; ?> member(s) found
                    </span>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Members Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th>Member Profile</th>
                                <th>Group Tag</th>
                                <th>Business Name</th>
                                <th>Category</th>
                                <th>Account Status</th>
                                <th class="text-center" style="min-width: 250px;">Action</th>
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
                                    
                                    $row_json = [
                                        'user' => $row,
                                        'group_id' => $assigned_group_id,
                                        'group_name' => $assigned_group_name,
                                        'img_src' => $img_src
                                    ];
                                    // Store for output AFTER table
                                    $all_row_json[$user_id] = $row_json;
                            ?>
                                <tr data-group="<?php echo htmlspecialchars(strtolower($assigned_group_name ?: '__unassigned__')); ?>" class="<?php echo $is_expired ? 'subscription-expired-row' : ''; ?>" style="<?php echo $is_expired ? 'background-color:#fff1f2 !important; border-left:5px solid #dc2626;' : ''; ?>" >

                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td data-order="<?php echo htmlspecialchars(strtolower($row['name'] ?: 'zzzz')); ?>">
                                        <div class="d-flex align-items-center gap-3">
                                            <a href="<?php echo $img_src; ?>" target="_blank">
                                                <img src="<?php echo $img_src; ?>" alt="Avatar" class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">
                                            </a>
                                            <div>
                                                <div class="fw-bold text-dark fs-14"><?php echo htmlspecialchars($row['name'] ?: 'N/A'); ?></div>
                                                <div class="text-muted fs-12"><?php echo htmlspecialchars($row['email'] ?: 'No Email'); ?> <?php echo !empty($row['mobile']) ? '| '.htmlspecialchars($row['mobile']) : ''; ?></div>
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
                                    
                                            <a href="<?php echo $url_file_name; ?>?status=0&id=<?php echo $row['sno']; ?>"
                                               class="badge-status status-approved text-decoration-none">
                                                <i class="ri-checkbox-circle-line me-1"></i>Active
                                            </a>
                                    
                                        <?php } else { ?>
                                    
                                            <a href="<?php echo $url_file_name; ?>?status=1&id=<?php echo $row['sno']; ?>"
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
                                            <a href="<?php echo $url_file_name; ?>?status=0&id=<?php echo $row['sno']; ?>" onclick="return confirm('Block this user? They will not be able to login.');" class="btn-action-icon d-flex flex-column align-items-center" title="Block User" style="background:rgba(234,88,12,0.10); color:#ea580c; height:auto; padding:6px 10px; gap:3px; min-width:46px; text-decoration:none;">
                                                <i class="ri-lock-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">Block</span>
                                            </a>
                                            <?php } else { ?>
                                            <a href="<?php echo $url_file_name; ?>?status=1&id=<?php echo $row['sno']; ?>" onclick="return confirm('Unblock this user? They will regain login access.');" class="btn-action-icon d-flex flex-column align-items-center" title="Unblock User" style="background:rgba(22,163,74,0.10); color:#16a34a; height:auto; padding:6px 10px; gap:3px; min-width:46px; text-decoration:none;">
                                                <i class="ri-lock-unlock-line" style="font-size:15px;"></i>
                                                <span style="font-size:9px; font-weight:600; line-height:1;">Unblock</span>
                                            </a>
                                            <?php } ?>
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
</script>