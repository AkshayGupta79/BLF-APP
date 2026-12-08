<?php 
include('header.php'); 

// Fetch All Users list for adding to group
$all_users_res = $con->query("SELECT sno, name, business_name, business_category, profile_image FROM user ORDER BY name ASC");
$all_users_list = [];
if($all_users_res) {
    while($u = $all_users_res->fetch_assoc()) {
        $all_users_list[] = $u;
    }
}

// Build a map of user_id -> existing group name (for single-group enforcement in dropdown)
$users_in_group_res = $con->query("SELECT gj.user_id, g.name as group_name FROM group_join gj JOIN `group` g ON gj.group_id = g.sno");
$users_already_in_group = []; // user_id => group_name
if($users_in_group_res) {
    while($uig = $users_in_group_res->fetch_assoc()) {
        $users_already_in_group[$uig['user_id']] = $uig['group_name'];
    }
}

// 1. Add Member to Group Handler (Single-group policy enforced)
if(isset($_POST['add_member_to_group'])) {
    $g_id = intval($_POST['group_id'] ?? 0);
    $u_id = intval($_POST['user_id'] ?? 0);

    if($g_id > 0 && $u_id > 0) {
        $today = date('Y-m-d');

        // Check if user is already in ANY group
        $existing = $con->query("SELECT gj.group_id, g.name FROM group_join gj JOIN `group` g ON gj.group_id = g.sno WHERE gj.user_id = $u_id LIMIT 1");
        if($existing && $existing->num_rows > 0) {
            $ex_row = $existing->fetch_assoc();
            $ex_group_name = addslashes($ex_row['name']);
            echo "<script>alert('This member is already part of the group \"$ex_group_name\". A member can only belong to one group at a time. Remove them from that group first.'); window.location.href='$url_file_name';</script>";
            exit;
        }

        // Not in any group — insert safely
        $check = $con->query("SELECT sno FROM group_join WHERE group_id=$g_id AND user_id=$u_id");
        if($check && $check->num_rows == 0) {
            $con->query("INSERT INTO group_join (group_id, user_id, role, date) VALUES ($g_id, $u_id, 'User', '$today')");
        }

        // Recalculate connection count
        $con->query("UPDATE `group` SET invite_connection = (SELECT COUNT(*) FROM group_join WHERE group_id=$g_id) WHERE sno=$g_id");
    }
    echo "<script>window.location.href='$url_file_name';</script>";
    exit;
}

// 2. Remove Member from Group Handler
if(isset($_GET['remove_user_id'], $_GET['group_id'])) {
    $g_id = intval($_GET['group_id']);
    $u_id = intval($_GET['remove_user_id']);
    
    if($g_id > 0 && $u_id > 0) {
        $con->query("DELETE FROM group_join WHERE group_id=$g_id AND user_id=$u_id");
        $con->query("UPDATE `group` SET invite_connection = (SELECT COUNT(*) FROM group_join WHERE group_id=$g_id) WHERE sno=$g_id");
    }
    echo "<script>window.location.href='$url_file_name';</script>";
    exit;
}

// Fetch Groups directly from database first for instant real-time updates
$groups = [];
$g_query = $con->query("SELECT * FROM `group` ORDER BY sno DESC");
if($g_query && $g_query->num_rows > 0) {
    while($g_row = $g_query->fetch_assoc()) {
        $groups[] = $g_row;
    }
} else {
    // API Fallback
    $postData = json_encode([
        "action" => "fetch",
        "table" => "group",
        "where" => []
    ]);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $admin_token"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    $groups = ($result && isset($result['status']) && $result['status']) ? $result['data'] : [];
}



// Fetch Group Members map with full user details for executive roster display
$members_res = $con->query("
    SELECT gj.group_id, u.sno, u.name, u.business_name, u.business_category, u.profile_image 
    FROM group_join gj 
    JOIN `user` u ON gj.user_id = u.sno 
    ORDER BY u.name ASC
");
$group_members_map = [];
if($members_res) {
    while($m = $members_res->fetch_assoc()) {
        $group_members_map[$m['group_id']][] = $m;
    }
}

if (isset($_GET['b_status'], $_GET['id'])) {
    $id = intval($_GET['id']);
    $b_status = mysqli_real_escape_string($con, $_GET['b_status']);
    
    mysqli_query($con, "UPDATE `group` SET status='$b_status' WHERE sno='$id'");
    echo "<script>window.location.href='$url_file_name';</script>";
    exit;
}

if (isset($_GET['did'])) {
    $did = intval($_GET['did']);
    $run = mysqli_query($con, "DELETE FROM `group` WHERE sno='$did'");
    
    if ($run) {
        $con->query("DELETE FROM group_join WHERE group_id='$did'");
        echo "<script>window.location.href='$url_file_name';</script>";
    } else {
        echo "Error: Could not delete record.";
    }
    exit;
}

// Add Group Handler (Single-group policy enforced)
if (isset($_POST['add_Group'])) {
    $user_ids = $_POST['user_ids'] ?? [];
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $group_type = mysqli_real_escape_string($con, $_POST['group_type']);
    $language = mysqli_real_escape_string($con, $_POST['language']);
    $group_description = mysqli_real_escape_string($con, $_POST['group_description']);
    $since_year = mysqli_real_escape_string($con, $_POST['since_year']);
    $date = date('Y-m-d');

    $profile_image = "";
    if(isset($_FILES['profile_image']['name']) && $_FILES['profile_image']['name'] != ''){
        $img_name = time().'_'.basename($_FILES['profile_image']['name']);
        if(move_uploaded_file($_FILES['profile_image']['tmp_name'], "../img/".$img_name)) {
            $profile_image = '../img/'.$img_name;
        }
    }

    // Filter out users already in any group (single-group policy)
    $eligible_uids = [];
    $skipped_uids  = [];
    foreach ($user_ids as $uid) {
        $uid_int = intval($uid);
        $chk = $con->query("SELECT sno FROM group_join WHERE user_id=$uid_int LIMIT 1");
        if ($chk && $chk->num_rows > 0) {
            $skipped_uids[] = $uid_int;
        } else {
            $eligible_uids[] = $uid_int;
        }
    }

    $invite_connection = count($eligible_uids);
    $stmt = $con->prepare("INSERT INTO `group` (access_type, name, group_type, language, group_description, since_year, invite_connection, profile_image, date) VALUES ('All',?,?,?,?,?,?,?,?)");
    $stmt->bind_param("sssssiss", $name, $group_type, $language, $group_description, $since_year, $invite_connection, $profile_image, $date);

    if ($stmt->execute()) {
        $group_id = $stmt->insert_id;
        if (!empty($eligible_uids)) {
            $stmtNotif = $con->prepare("INSERT INTO group_join (group_id, user_id, role, date) VALUES (?, ?, 'User', ?)");
            foreach ($eligible_uids as $uid_int) {
                $stmtNotif->bind_param("iis", $group_id, $uid_int, $date);
                $stmtNotif->execute();
            }
            $con->query("UPDATE `group` SET invite_connection = (SELECT COUNT(*) FROM group_join WHERE group_id=$group_id) WHERE sno=$group_id");
        }
        $skip_msg = count($skipped_uids) > 0 ? ' Note: ' . count($skipped_uids) . ' member(s) were skipped as they already belong to another group.' : '';
        echo "<script>alert('Group added successfully!$skip_msg'); window.location.href='$url_file_name';</script>";
        exit;
    } else {
        $err = addslashes($stmt->error ?: $con->error);
        echo "<script>alert('Error adding group: $err'); window.location.href='$url_file_name';</script>";
        exit;
    }
}
?>

<!-- ============================================================== -->
<!-- Manage Groups Directory -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Manage Groups Directory</h3>
                    <p class="text-muted mb-0 fs-13">Create business groups, assign members, view member rosters, and manage community forums.</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <button class="btn btn-success d-flex align-items-center gap-2 px-3 py-2" style="background-color:#0B4F37; border-color:#0B4F37; border-radius:8px;" data-bs-toggle="modal" data-bs-target="#GroupModal">
                        <i class="ri-community-line fs-16"></i>
                        <span>+ Add New Group</span>
                    </button>
                </div>
            </div>

            <!-- View & Manage Group Executive Pop-Up Modal -->
            <div class="modal fade" id="viewGroupModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <div class="d-flex align-items-center gap-3">
                                <img id="view_group_avatar" src="assets/images/users/avatar-1.jpg" class="rounded-circle border border-2 border-white" style="width: 56px; height: 56px; object-fit: cover;">
                                <div>
                                    <h5 class="modal-title text-white serif-font fw-bold mb-0" id="view_group_name">Group Name</h5>
                                    <div class="fs-13 text-white-50" id="view_group_category">Category / Type</div>
                                </div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        
                        <div class="modal-body p-4" style="background-color: #F8FAFC;">
                            <!-- Overview Stats Bar -->
                            <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
                                <div class="card-body p-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div>
                                        <span class="fs-12 text-muted fw-semibold">GROUP TYPE:</span>
                                        <span id="view_group_type_badge" class="ms-2 badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill">General</span>
                                    </div>
                                    <div>
                                        <span class="fs-12 text-muted fw-semibold">PRIMARY LANGUAGE:</span>
                                        <span id="view_group_language" class="ms-2 fw-semibold text-dark">English</span>
                                    </div>
                                    <div>
                                        <span class="fs-12 text-muted fw-semibold">ESTABLISHED:</span>
                                        <span id="view_group_since" class="ms-2 fw-semibold text-dark">2026</span>
                                    </div>
                                    <div>
                                        <span class="fs-12 text-muted fw-semibold">MEMBERS:</span>
                                        <span id="view_group_member_count" class="ms-2 badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 fs-12 rounded-pill">0 Members</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Group Description Card -->
                            <div class="card border-0 shadow-sm mb-3" style="border-radius: 12px;">
                                <div class="card-header bg-white border-bottom py-2.5 fw-bold fs-13" style="color: #0B4F37 !important;">
                                    <i class="ri-information-line me-1"></i> About Group & Mission
                                </div>
                                <div class="card-body p-3 fs-13 text-dark" id="view_group_desc" style="line-height: 1.6;">
                                    No description available.
                                </div>
                            </div>

                            <!-- Executive Group Members Roster & Management Card -->
                            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="ri-team-line text-success fs-18"></i>
                                        <span class="fw-bold fs-14" style="color: #0B4F37 !important;">Group Members Roster</span>
                                    </div>
                                    <span id="view_roster_count" class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill fw-semibold">0 Members</span>
                                </div>
                                <div class="card-body p-3">
                                    
                                    <!-- Add Member & Search Controls Bar -->
                                    <div class="row g-2 mb-3 align-items-center">
                                        <div class="col-md-7">
                                            <form method="post" class="d-flex align-items-center gap-2">
                                                <input type="hidden" name="group_id" id="modal_add_group_id">
                                                <select name="user_id" required class="form-select form-select-sm border-success-subtle">
                                                    <option value="">-- Select Member to Add --</option>
                                                    <?php foreach($all_users_list as $u) {
                                                        $uid = $u['sno'];
                                                        $already_in = isset($users_already_in_group[$uid]) ? $users_already_in_group[$uid] : null;
                                                    ?>
                                                        <?php if($already_in) { ?>
                                                        <option value="<?php echo $uid; ?>" disabled style="color:#aaa;">
                                                            <?php echo htmlspecialchars($u['name']); ?> — Already in &ldquo;<?php echo htmlspecialchars($already_in); ?>&rdquo;
                                                        </option>
                                                        <?php } else { ?>
                                                        <option value="<?php echo $uid; ?>">
                                                            <?php echo htmlspecialchars($u['name']); ?> (<?php echo htmlspecialchars($u['business_name'] ?: 'No Company'); ?>)
                                                        </option>
                                                        <?php } ?>
                                                    <?php } ?>
                                                </select>
                                                <button type="submit" name="add_member_to_group" class="btn btn-sm btn-success text-nowrap px-3" style="background-color:#0B4F37; border-color:#0B4F37; border-radius: 6px;">
                                                    <i class="ri-user-add-line me-1"></i> Add
                                                </button>
                                            </form>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-white text-muted border-end-0"><i class="ri-search-line"></i></span>
                                                <input type="text" id="group_member_search" onkeyup="filterGroupMembers()" class="form-control form-control-sm border-start-0" placeholder="Filter members by name...">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Executive Member Cards Grid -->
                                    <div class="row g-2" id="view_group_members_container" style="max-height: 280px; overflow-y: auto;">
                                        <!-- Dynamically pre-filled executive member cards -->
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="modal-footer bg-light px-4 py-3 border-top justify-content-between">
                            <a id="view_group_forum_btn" href="#" target="_blank" class="btn btn-outline-success btn-sm rounded-pill px-3">
                                <i class="ri-chat-voice-line me-1"></i> Open Community Forum & Posts
                            </a>
                            <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Add Group Modal -->
            <div class="modal fade" id="GroupModal" tabindex="-1" aria-labelledby="GroupModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold" id="GroupModalLabel"><i class="ri-community-line me-2"></i>Create New Business Group</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="post" enctype="multipart/form-data">
                            <div class="modal-body p-4">
                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Group Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" required class="form-control" placeholder="Enter Group Title (e.g. Triumph)">
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Group Category / Type</label>
                                        <input type="text" name="group_type" class="form-control" placeholder="e.g. Business Networking, Real Estate">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Primary Language</label>
                                        <input type="text" name="language" class="form-control" placeholder="e.g. English, Hindi">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Since Year</label>
                                        <input type="text" name="since_year" class="form-control" placeholder="e.g. 2026">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Group Cover / Avatar Image</label>
                                        <input type="file" name="profile_image" class="form-control">
                                    </div>
                                </div>

                                <!-- Executive Multi-Select Member Picker for Group -->
                                <div class="mb-3">
                                    <div class="card border border-light-subtle shadow-xs rounded-3 overflow-hidden">
                                        <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="ri-team-line text-success fs-16"></i>
                                                <span class="fs-13 fw-bold text-dark">Select Initial Group Members</span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" onclick="selectAllGroupMembers(true)" class="btn btn-link p-0 text-success text-decoration-none fs-12 fw-semibold">Select All</button>
                                                <span class="text-muted fs-12">|</span>
                                                <button type="button" onclick="selectAllGroupMembers(false)" class="btn btn-link p-0 text-muted text-decoration-none fs-12">Clear All</button>
                                            </div>
                                        </div>
                                        
                                        <div class="p-2 border-bottom bg-white">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text bg-white text-muted border-end-0"><i class="ri-search-line"></i></span>
                                                <input type="text" id="create_group_member_search" onkeyup="filterCreateGroupMembers()" class="form-control form-control-sm border-start-0" placeholder="Search members by name or business...">
                                            </div>
                                        </div>

                                        <div class="p-2 bg-white" style="max-height: 200px; overflow-y: auto;">
                                            <div class="row g-2" id="create_group_member_container">
                                                <?php foreach($all_users_list as $u_row) { 
                                                    $u_img = (!empty($u_row['profile_image']) && file_exists("../img/".$u_row['profile_image'])) ? "../img/".htmlspecialchars($u_row['profile_image']) : "assets/images/users/avatar-1.jpg";
                                                    $u_bname = $u_row['business_name'] ? htmlspecialchars($u_row['business_name']) : 'BLF Member';
                                                    $u_name = htmlspecialchars($u_row['name']);
                                                ?>
                                                    <div class="col-md-6 create-group-member-item" data-search="<?php echo strtolower($u_name . ' ' . $u_bname); ?>">
                                                        <label class="d-flex align-items-center gap-2 p-2 border rounded-3 cursor-pointer m-0" style="cursor: pointer; background-color: #FAFAFA; transition: all 0.2s ease;">
                                                            <input type="checkbox" name="user_ids[]" value="<?php echo $u_row['sno']; ?>" class="form-check-input create-group-member-checkbox mt-0 me-1">
                                                            <img src="<?php echo $u_img; ?>" class="rounded-circle border" style="width: 32px; height: 32px; object-fit: cover;">
                                                            <div class="text-truncate">
                                                                <div class="fw-bold text-dark fs-12 text-truncate"><?php echo $u_name; ?></div>
                                                                <div class="text-muted fs-11 text-truncate"><?php echo $u_bname; ?></div>
                                                            </div>
                                                        </label>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Group Description</label>
                                    <textarea name="group_description" rows="3" class="form-control" placeholder="Describe the purpose, guidelines, or mission of this group..."></textarea>
                                </div>
                                <input type="hidden" name="add_Group" value="1">
                            </div>

                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">Save Group</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Groups Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th>Group Name</th>
                                <th>Category / Type</th>
                                <th>Language</th>
                                <th>Since</th>
                                <th>Connections</th>
                                <th class="text-center" style="width: 150px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            if(!empty($groups)) {
                                foreach ($groups as $row) {
                                    $img_src = (!empty($row['profile_image']) && file_exists("../img/".basename($row['profile_image'])))
                                        ? "../img/".basename($row['profile_image'])
                                        : "assets/images/users/avatar-1.jpg";
                                    
                                    $g_id = $row['sno'];
                                    $g_members = $group_members_map[$g_id] ?? [];
                            ?>
                                <tr>
                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td>
                                        <!-- Safe JSON payload container -->
                                        <script id="group_data_<?php echo $g_id; ?>" type="application/json">
                                        <?php echo json_encode(['group' => $row, 'members' => $g_members, 'img_src' => $img_src], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
                                        </script>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?php echo $img_src; ?>" alt="Group" class="rounded-circle border" style="width: 44px; height: 44px; object-fit: cover;">
                                            <div>
                                                <div class="fw-bold text-dark fs-14"><?php echo htmlspecialchars($row['name'] ?: 'N/A'); ?></div>
                                                <?php if(!empty($row['group_description'])) { ?>
                                                    <div class="text-muted fs-12 text-truncate" style="max-width: 220px;"><?php echo htmlspecialchars($row['group_description']); ?></div>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-category badge-cat-blue"><?php echo htmlspecialchars($row['group_type'] ?: 'General'); ?></span>
                                    </td>
                                    <td class="fw-medium text-dark"><?php echo htmlspecialchars($row['language'] ?: 'English'); ?></td>
                                    <td class="text-muted fs-12"><?php echo htmlspecialchars($row['since_year'] ?: '-'); ?></td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                            <i class="ri-user-follow-line me-1"></i><?php echo count($g_members) ?: htmlspecialchars($row['invite_connection'] ?: '0'); ?> Members
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-1.5">
                                            <button type="button" onclick="openViewGroupModal(<?php echo $g_id; ?>)" class="btn-action-icon btn-action-approve d-flex flex-column align-items-center" title="View Group & Manage Members" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px;">
                                                <i class="ri-eye-line fs-14"></i>
                                                <span style="font-size:10px; font-weight:600; line-height:1;">View</span>
                                            </button>
                                            <a href="group_detail.php?id=<?php echo $row['sno']; ?>" target="_blank" class="btn-action-icon btn-action-pdf d-flex flex-column align-items-center" title="Open Group Community Forum & Posts" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;">
                                                <i class="ri-chat-voice-line fs-14"></i>
                                                <span style="font-size:10px; font-weight:600; line-height:1;">Posts</span>
                                            </a>
                                            <a href="<?php echo $url_file_name; ?>?did=<?php echo $row['sno']; ?>" onclick="return confirm('Are you sure you want to permanently delete this group? This action cannot be undone.');" class="btn-action-icon btn-action-delete d-flex flex-column align-items-center" title="Delete Group" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;">
                                                <i class="ri-delete-bin-line fs-14"></i>
                                                <span style="font-size:10px; font-weight:600; line-height:1;">Delete</span>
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
        <!-- container-fluid -->
    </div>
    <!-- End Page-content -->

    <script>
    function selectAllGroupMembers(status) {
        var checkboxes = document.querySelectorAll('.create-group-member-checkbox');
        checkboxes.forEach(function(cb) {
            cb.checked = status;
        });
    }

    function filterCreateGroupMembers() {
        var query = (document.getElementById('create_group_member_search').value || '').toLowerCase();
        var items = document.querySelectorAll('.create-group-member-item');
        items.forEach(function(item) {
            var searchData = item.getAttribute('data-search') || '';
            if(searchData.indexOf(query) !== -1) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function openViewGroupModal(groupId) {
        try {
            var dataEl = document.getElementById('group_data_' + groupId);
            if(!dataEl) return;
            var data = JSON.parse(dataEl.textContent);
            var group = data.group;
            var members = data.members || [];
            var imgSrc = data.img_src;

            document.getElementById('modal_add_group_id').value = group.sno || '';
            document.getElementById('view_group_avatar').src = imgSrc || 'assets/images/users/avatar-1.jpg';
            document.getElementById('view_group_name').innerText = group.name || 'N/A';
            document.getElementById('view_group_category').innerText = group.group_type || 'General Group';
            document.getElementById('view_group_type_badge').innerText = group.group_type || 'General';
            document.getElementById('view_group_language').innerText = group.language || 'English';
            document.getElementById('view_group_since').innerText = group.since_year || 'N/A';
            document.getElementById('view_group_member_count').innerText = members.length + ' Members';
            document.getElementById('view_roster_count').innerText = members.length + ' Members';
            
            document.getElementById('view_group_desc').innerText = group.group_description || 'No description available for this group.';

            var membersContainer = document.getElementById('view_group_members_container');
            membersContainer.innerHTML = '';

            if(members && members.length > 0) {
                members.forEach(function(m) {
                    var mImg = (m.profile_image && m.profile_image !== '') ? ('../img/' + m.profile_image.replace('../img/','')) : 'assets/images/users/avatar-1.jpg';
                    var bName = m.business_name ? m.business_name : 'No Company Specified';
                    
                    var colDiv = document.createElement('div');
                    colDiv.className = 'col-md-6 member-card-item';
                    colDiv.setAttribute('data-name', (m.name || '').toLowerCase() + ' ' + (bName).toLowerCase());
                    
                    colDiv.innerHTML = 
                        '<div class="card border border-light-subtle shadow-xs mb-2 p-2.5 rounded-3 bg-white" style="transition: all 0.2s ease;">' +
                            '<div class="d-flex align-items-center justify-content-between gap-2">' +
                                '<div class="d-flex align-items-center gap-2.5 text-truncate">' +
                                    '<img src="' + mImg + '" class="rounded-circle border" style="width:40px; height:40px; object-fit:cover;">' +
                                    '<div class="text-truncate">' +
                                        '<div class="fw-bold text-dark fs-13 text-truncate">' + (m.name || 'Member') + '</div>' +
                                        '<div class="text-muted fs-11 text-truncate"><i class="ri-building-line me-1"></i>' + bName + '</div>' +
                                    '</div>' +
                                '</div>' +
                                '<a href="group.php?group_id=' + group.sno + '&remove_user_id=' + m.sno + '" onclick="return confirm(\'Are you sure you want to remove ' + (m.name || 'this member') + ' from ' + group.name + '?\');" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1.5" title="Remove Member from Group">' +
                                    '<i class="ri-delete-bin-7-line fs-16"></i>' +
                                '</a>' +
                            '</div>' +
                        '</div>';
                    membersContainer.appendChild(colDiv);
                });
            } else {
                membersContainer.innerHTML = '<div class="col-12 text-center text-muted fs-12 py-3">No members assigned to this group yet. Use the selector above to add members.</div>';
            }

            document.getElementById('view_group_forum_btn').href = 'group_detail.php?id=' + group.sno;

            var modalElement = document.getElementById('viewGroupModal');
            var viewModal = new bootstrap.Modal(modalElement);
            viewModal.show();
        } catch(e) {
            console.error("Error opening view group modal:", e);
        }
    }

    function filterGroupMembers() {
        var query = (document.getElementById('group_member_search').value || '').toLowerCase();
        var items = document.querySelectorAll('.member-card-item');
        items.forEach(function(item) {
            var dataName = item.getAttribute('data-name') || '';
            if(dataName.indexOf(query) !== -1) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }
    </script>

<?php include('footer.php'); ?>