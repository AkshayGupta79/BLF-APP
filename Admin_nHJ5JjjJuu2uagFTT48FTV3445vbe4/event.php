<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('config.php');
require_once(__DIR__ . '/../api/fcm_helper.php');

if (isset($_GET['did'])) {
    require_once __DIR__ . '/delete_helper.php';
    $did = intval($_GET['did']);
    $is_backup = isset($_GET['backup']) && $_GET['backup'] == '1';

    if ($is_backup) {
        $backupInfo = createRecordBackup($con, 'admin_event_create', $did);
        if ($backupInfo) {
            performCascadeDelete($con, 'admin_event_create', $did);
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="' . $backupInfo['filename'] . '"');
            echo $backupInfo['json'];
            exit;
        }
    }

    performCascadeDelete($con, 'admin_event_create', $did);
    echo ("<script LANGUAGE='JavaScript'>
        window.location.href='event.php';
        </script>");
    exit;
}

include('header.php'); 
include_once('mailer.php');

// Fetch Group Joins map for events filter
$group_join_res = $con->query("SELECT group_id, user_id FROM group_join");
$user_group_map = [];
if($group_join_res) {
    while($gj = $group_join_res->fetch_assoc()) {
        $user_group_map[$gj['user_id']] = $gj['group_id'];
    }
}

// Fetch Events List (API + Direct MySQL Fallback)
$events = [];

if (!empty($api_url)) {
    $postData = json_encode([
        "action" => "fetch",
        "table" => "admin_event_create",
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
    if ($result && isset($result['status']) && $result['status']) {
        $events = $result['data'];
    }
}

if (empty($events)) {
    $eq = $con->query("SELECT * FROM `admin_event_create` ORDER BY sno DESC");
    if ($eq) {
        while ($er = $eq->fetch_assoc()) {
            $events[] = $er;
        }
    }
}

// ─── Email Dispatcher Helper for Events ───────────────────────────────────────
function dispatchEventEmails($con, $user_ids, $name, $location, $event_date, $about_event, $isUpdate = false) {
    if (empty($user_ids) || !function_exists('sendBlfMail')) return 0;

    $uids_clean = array_filter(array_map('intval', $user_ids));
    if (empty($uids_clean)) return 0;

    $uids_str = implode(',', $uids_clean);
    $u_res = $con->query("SELECT name, email FROM user WHERE sno IN ($uids_str) AND email IS NOT NULL AND email != ''");
    
    $sentCount = 0;
    if ($u_res) {
        $subjectTag = $isUpdate ? "UPDATE: Event Details Modified" : "INVITATION: New BLF Meeting Scheduled";
        $subject = "{$subjectTag} - {$name}";

        while ($u = $u_res->fetch_assoc()) {
            $mName = htmlspecialchars($u['name']);
            $mEmail = trim($u['email']);
            if (empty($mEmail) || !filter_var($mEmail, FILTER_VALIDATE_EMAIL)) continue;

            $body = '
            <p>Dear <strong>' . $mName . '</strong>,</p>
            <p>' . ($isUpdate ? 'Please note that the following Business Leaders Forum (BLF) meeting details have been updated by Admin:' : 'You have been scheduled and invited to participate in a new Business Leaders Forum (BLF) meeting:') . '</p>

            <div class="info-box" style="background-color:#f8fafc; border-left:4px solid #0B4F37; padding:16px 20px; margin:18px 0; border-radius:6px; border:1px solid #e2e8f0; border-left-width:4px;">
                <h3 style="margin-top:0; color:#0B4F37; font-size:16px; margin-bottom:10px;">📌 ' . htmlspecialchars($name) . '</h3>
                <p style="margin:5px 0; font-size:13px;"><strong>📅 Date &amp; Time:</strong> ' . htmlspecialchars($event_date) . '</p>
                <p style="margin:5px 0; font-size:13px;"><strong>📍 Venue / Location:</strong> ' . htmlspecialchars($location) . '</p>
                <p style="margin:5px 0; font-size:13px;"><strong>📝 Agenda / Details:</strong> ' . nl2br(htmlspecialchars($about_event)) . '</p>
            </div>

            <p style="font-size:13px; color:#475569; line-height:1.5;">Please log into your <strong>BLF Mobile App</strong> or Member Portal to confirm your attendance status (Present / Absent / Substitute).</p>
            <p style="margin-top:20px; margin-bottom:0; font-size:13px; color:#334155;">Best Regards,<br><strong>Business Leaders Forum (BLF) Executive Team</strong></p>
            ';

            $sent = sendBlfMail($mEmail, $mName, $subject, $body, 'admin');
            if ($sent) $sentCount++;
            usleep(150000); // 150ms throttle between emails

        }
    }
    return $sentCount;
}


// ─── Add Event ───────────────────────────────────────────────────────────────
if (isset($_POST['add_event'])) {
    $user_ids = $_POST['user_ids'] ?? [];
    $name = mysqli_real_escape_string($con, trim($_POST['name'] ?? ''));
    $location = mysqli_real_escape_string($con, trim($_POST['location'] ?? ''));
    $event_date = mysqli_real_escape_string($con, trim($_POST['event_date'] ?? $_POST['start_date_time'] ?? ''));
    $start_date_time = $event_date;
    $end_date_time = $event_date;
    $about_event = mysqli_real_escape_string($con, trim($_POST['about_event'] ?? ''));
    $date = date('Y-m-d H:i:s');

    $uuid = !empty($user_ids) ? implode(',', array_map('intval', $user_ids)) : '';

    $insert_sql = "INSERT INTO admin_event_create (`user_id`, `name`, `location`, `start_date_time`, `end_date_time`, `about_event`, `date`) 
                   VALUES ('$uuid', '$name', '$location', '$start_date_time', '$end_date_time', '$about_event', '$date')";
    
    $res = $con->query($insert_sql);
    
    if ($res) {
        if (!empty($user_ids)) {
            $notification_detail = mysqli_real_escape_string($con, "Location - $location | Detail - $about_event");
            foreach ($user_ids as $uid) {
                $safe_uid = intval($uid);
                $con->query("INSERT INTO notification (`upload_by`, `user_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`)
                             VALUES ('admin', '$safe_uid', 'once', '$name', '$notification_detail', '$start_date_time', '$date')");
                $new_notification_id = $con->insert_id;
                if ($new_notification_id) {
                    @fcmSendNotificationByNotificationId($con, $new_notification_id);
                }
            }

            // Dispatch Email Notifications to all selected members
            $sentCount = dispatchEventEmails($con, $user_ids, $_POST['name'] ?? '', $_POST['location'] ?? '', $event_date, $_POST['about_event'] ?? '', false);
        }
        header("Location: event.php?msg=added&emails=" . $sentCount);
        exit;

    } else {
        die("Database Error: " . $con->error);
    }
}

// ─── Edit Event ──────────────────────────────────────────────────────────────
if (isset($_POST['edit_event'])) {
    $event_id = intval($_POST['event_id'] ?? 0);
    $user_ids = $_POST['user_ids'] ?? [];
    $name = mysqli_real_escape_string($con, trim($_POST['name'] ?? ''));
    $location = mysqli_real_escape_string($con, trim($_POST['location'] ?? ''));
    $event_date = mysqli_real_escape_string($con, trim($_POST['event_date'] ?? ''));
    $start_date_time = $event_date;
    $end_date_time = $event_date;
    $about_event = mysqli_real_escape_string($con, trim($_POST['about_event'] ?? ''));

    $uuid = !empty($user_ids) ? implode(',', array_map('intval', $user_ids)) : '';

    $update_sql = "UPDATE admin_event_create 
                   SET user_id='$uuid', name='$name', location='$location', start_date_time='$start_date_time', end_date_time='$end_date_time', about_event='$about_event' 
                   WHERE sno='$event_id'";
    
    $res = $con->query($update_sql);
    
    if ($res) {
        if (!empty($user_ids)) {
            $notification_detail = mysqli_real_escape_string($con, "Location - $location | Detail - $about_event");
            $date = date('Y-m-d H:i:s');
            foreach ($user_ids as $uid) {
                $safe_uid = intval($uid);
                $chk = $con->query("SELECT sno FROM notification WHERE user_id='$safe_uid' AND notification_title='$name'");
                if ($chk && $chk->num_rows == 0) {
                    $con->query("INSERT INTO notification (`upload_by`, `user_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`)
                                 VALUES ('admin', '$safe_uid', 'once', '$name', '$notification_detail', '$start_date_time', '$date')");
                    $new_notification_id = $con->insert_id;
                    if ($new_notification_id) {
                        @fcmSendNotificationByNotificationId($con, $new_notification_id);
                    }
                } else {
                    $con->query("UPDATE notification SET notification_detail='$notification_detail', notification_push_date='$start_date_time' WHERE user_id='$safe_uid' AND notification_title='$name'");
                }
            }

            // Dispatch Event Update Email Notifications
            $sentCount = dispatchEventEmails($con, $user_ids, $_POST['name'] ?? '', $_POST['location'] ?? '', $event_date, $_POST['about_event'] ?? '', true);
        }
        header("Location: event.php?msg=updated&emails=" . $sentCount);
        exit;

    } else {
        die("Database Error: " . $con->error);
    }
}

?>

<!-- ============================================================== -->
<!-- Manage Events Directory -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Manage Events Directory</h3>
                    <p class="text-muted mb-0 fs-13">Schedule new events, edit details, assign members, view event attendees, and export event PDF reports.</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex gap-2">
                    <button class="btn btn-success d-flex align-items-center gap-2 px-3 py-2" style="background-color:#0B4F37; border-color:#0B4F37; border-radius:8px;" data-bs-toggle="modal" data-bs-target="#eventModal">
                        <i class="ri-calendar-event-line fs-16"></i>
                        <span>+ Add New Event</span>
                    </button>
                </div>
            </div>

            <?php if(isset($_GET['msg']) && $_GET['msg'] === 'added'): 
                $email_cnt = intval($_GET['emails'] ?? 0);
            ?>
                <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                    <i class="ri-checkbox-circle-line me-1 fs-15"></i> <strong>Success!</strong> Event created successfully! <?php echo $email_cnt > 0 ? "Email notifications &amp; invitations sent to <strong>{$email_cnt}</strong> members." : "In-app notifications generated for members."; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['msg']) && $_GET['msg'] === 'updated'): 
                $email_cnt = intval($_GET['emails'] ?? 0);
            ?>
                <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                    <i class="ri-checkbox-circle-line me-1 fs-15"></i> <strong>Success!</strong> Event details updated successfully! <?php echo $email_cnt > 0 ? "Updated email notifications sent to <strong>{$email_cnt}</strong> members." : ""; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>



            <!-- Add Event Modal -->
            <div class="modal fade" id="eventModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold"><i class="ri-calendar-event-line me-2"></i>Schedule New Event</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" action="">
                            <div class="modal-body p-4">
                                
                                <!-- Multi-Select Member Picker with Group Filter -->
                                <div class="mb-4">
                                    <div class="card border border-light-subtle shadow-xs rounded-3 overflow-hidden">
                                        <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="ri-team-line text-success fs-16"></i>
                                                <span class="fs-13 fw-bold text-dark">Select Participating Members <span class="text-danger">*</span></span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" onclick="selectAllEventMembers(true)" class="btn btn-link p-0 text-success text-decoration-none fs-12 fw-semibold">Select All</button>
                                                <span class="text-muted fs-12">|</span>
                                                <button type="button" onclick="selectAllEventMembers(false)" class="btn btn-link p-0 text-muted text-decoration-none fs-12">Clear All</button>
                                            </div>
                                        </div>
                                        
                                        <div class="p-2 border-bottom bg-white">
                                            <div class="row g-2">
                                                <div class="col-md-7">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white text-muted border-end-0"><i class="ri-search-line"></i></span>
                                                        <input type="text" id="event_member_search" onkeyup="filterEventMembers()" class="form-control form-control-sm border-start-0" placeholder="Search members by name or business...">
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white text-muted border-end-0"><i class="ri-community-line text-success"></i></span>
                                                        <select id="event_group_filter" onchange="filterEventMembers()" class="form-select form-select-sm border-start-0 fw-semibold">
                                                            <option value="ALL">-- Filter by Group --</option>
                                                            <?php 
                                                            $g_res = $con->query("SELECT sno, name FROM `group` ORDER BY name ASC");
                                                            while($g = $g_res->fetch_assoc()) {
                                                                echo '<option value="'.$g['sno'].'">'.htmlspecialchars($g['name']).'</option>';
                                                            }
                                                            ?>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-2 bg-white" style="max-height: 220px; overflow-y: auto;">
                                            <div class="row g-2" id="event_member_cards_container">
                                                <?php
                                                $Apusers = mysqli_query($con, "SELECT sno, name, business_name, profile_image FROM user WHERE status='1' ORDER BY name ASC");
                                                while ($u = mysqli_fetch_assoc($Apusers)) {
                                                    $u_img = (!empty($u['profile_image']) && file_exists("../img/".$u['profile_image'])) ? "../img/".htmlspecialchars($u['profile_image']) : "assets/images/users/avatar-1.jpg";
                                                    $u_bname = $u['business_name'] ? htmlspecialchars($u['business_name']) : 'BLF Member';
                                                    $u_name = htmlspecialchars($u['name']);
                                                    $u_gid = $user_group_map[$u['sno']] ?? 0;
                                                ?>
                                                    <div class="col-md-6 event-member-item" data-search="<?php echo strtolower($u_name . ' ' . $u_bname); ?>" data-group-id="<?php echo $u_gid; ?>">
                                                        <label class="d-flex align-items-center gap-2 p-2 border rounded-3 cursor-pointer m-0" style="cursor: pointer; background-color: #FAFAFA; transition: all 0.2s ease;">
                                                            <input type="checkbox" name="user_ids[]" value="<?php echo $u['sno']; ?>" class="form-check-input event-member-checkbox mt-0 me-1">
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

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Event Title <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" required placeholder="Enter event name">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Location <span class="text-danger">*</span></label>
                                        <input type="text" name="location" class="form-control" required placeholder="Venue / Address / Online link">
                                    </div>
                                    <div class="col-md-12">
                                         <label class="form-label fs-13 fw-semibold text-dark">Event Date <span class="text-danger">*</span></label>
                                         <input type="date" name="event_date" class="form-control" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Event Description / Agenda <span class="text-danger">*</span></label>
                                    <textarea name="about_event" rows="4" class="form-control" required placeholder="Provide event details, schedule, or agenda..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="add_event" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">Create Event</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Edit Event Modal -->
            <div class="modal fade" id="editEventModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold"><i class="ri-pencil-line me-2"></i>Edit Event Details</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="event_id" id="edit_event_id">
                            <div class="modal-body p-4">
                                
                                <!-- Multi-Select Member Picker with Group Filter for Edit -->
                                <div class="mb-4">
                                    <div class="card border border-light-subtle shadow-xs rounded-3 overflow-hidden">
                                        <div class="card-header bg-light py-2 px-3 d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="ri-team-line text-success fs-16"></i>
                                                <span class="fs-13 fw-bold text-dark">Select Participating Members <span class="text-danger">*</span></span>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" onclick="selectAllEditEventMembers(true)" class="btn btn-link p-0 text-success text-decoration-none fs-12 fw-semibold">Select All</button>
                                                <span class="text-muted fs-12">|</span>
                                                <button type="button" onclick="selectAllEditEventMembers(false)" class="btn btn-link p-0 text-muted text-decoration-none fs-12">Clear All</button>
                                            </div>
                                        </div>
                                        
                                        <div class="p-2 border-bottom bg-white">
                                            <div class="row g-2">
                                                <div class="col-md-7">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white text-muted border-end-0"><i class="ri-search-line"></i></span>
                                                        <input type="text" id="edit_event_member_search" onkeyup="filterEditEventMembers()" class="form-control form-control-sm border-start-0" placeholder="Search members by name or business...">
                                                    </div>
                                                </div>
                                                <div class="col-md-5">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text bg-white text-muted border-end-0"><i class="ri-community-line text-success"></i></span>
                                                        <select id="edit_event_group_filter" onchange="filterEditEventMembers()" class="form-select form-select-sm border-start-0 fw-semibold">
                                                            <option value="ALL">-- Filter by Group --</option>
                                                            <?php 
                                                            $g_res = $con->query("SELECT sno, name FROM `group` ORDER BY name ASC");
                                                            while($g = $g_res->fetch_assoc()) {
                                                                echo '<option value="'.$g['sno'].'">'.htmlspecialchars($g['name']).'</option>';
                                                            }
                                                            ?>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="p-2 bg-white" style="max-height: 220px; overflow-y: auto;">
                                            <div class="row g-2" id="edit_event_member_cards_container">
                                                <?php
                                                $Apusers = mysqli_query($con, "SELECT sno, name, business_name, profile_image FROM user WHERE status='1' ORDER BY name ASC");
                                                while ($u = mysqli_fetch_assoc($Apusers)) {
                                                    $u_img = (!empty($u['profile_image']) && file_exists("../img/".$u['profile_image'])) ? "../img/".htmlspecialchars($u['profile_image']) : "assets/images/users/avatar-1.jpg";
                                                    $u_bname = $u['business_name'] ? htmlspecialchars($u['business_name']) : 'BLF Member';
                                                    $u_name = htmlspecialchars($u['name']);
                                                    $u_gid = $user_group_map[$u['sno']] ?? 0;
                                                ?>
                                                    <div class="col-md-6 edit-event-member-item" data-search="<?php echo strtolower($u_name . ' ' . $u_bname); ?>" data-group-id="<?php echo $u_gid; ?>">
                                                        <label class="d-flex align-items-center gap-2 p-2 border rounded-3 cursor-pointer m-0" style="cursor: pointer; background-color: #FAFAFA; transition: all 0.2s ease;">
                                                            <input type="checkbox" name="user_ids[]" value="<?php echo $u['sno']; ?>" class="form-check-input edit-event-member-checkbox mt-0 me-1">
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

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Event Title <span class="text-danger">*</span></label>
                                        <input type="text" name="name" id="edit_name" class="form-control" required placeholder="Enter event name">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Location <span class="text-danger">*</span></label>
                                        <input type="text" name="location" id="edit_location" class="form-control" required placeholder="Venue / Address / Online link">
                                    </div>
                                    <div class="col-md-12">
                                         <label class="form-label fs-13 fw-semibold text-dark">Event Date <span class="text-danger">*</span></label>
                                         <input type="date" name="event_date" id="edit_event_date" class="form-control" required>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Event Description / Agenda <span class="text-danger">*</span></label>
                                    <textarea name="about_event" id="edit_about_event" rows="4" class="form-control" required placeholder="Provide event details, schedule, or agenda..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" name="edit_event" class="btn btn-warning px-4 text-white fw-bold" style="background-color:#d97706; border-color:#d97706;">Update Event</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- View Attendees Modal -->
            <div class="modal fade" id="attendeesModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-md modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold"><i class="ri-group-line me-2"></i>Event Attendees Roster</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div id="attendeesContainer" class="d-flex flex-column gap-2" style="max-height: 320px; overflow-y: auto;">
                                <!-- Attendees list injected via JS -->
                            </div>
                        </div>
                        <div class="modal-footer bg-light px-4 py-2 border-top">
                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Events Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th>Event Title & Agenda</th>
                                <th>Location / Venue</th>
                                <th>Event Date</th>
                                <th>Attendees</th>
                                <th class="text-center" style="width: 260px;">Action</th>

                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            if(!empty($events)) {
                                foreach ($events as $row) {
                                    $user_ids = !empty($row['user_id']) ? explode(',', $row['user_id']) : [];
                                    $attendees = [];
                                    if(!empty($user_ids)) {
                                        $uids_clean = array_filter(array_map('intval', $user_ids));
                                        if(!empty($uids_clean)) {
                                            $uids_str = implode(',', $uids_clean);
                                            
                                            $att_map = [];
                                            if(!empty($row['name'])) {
                                                $n_esc = mysqli_real_escape_string($con, $row['name']);
                                                $n_res = $con->query("SELECT user_id, attend_status, attend_remark FROM notification WHERE user_id IN ($uids_str) AND LOWER(notification_title) = LOWER('$n_esc')");
                                                if($n_res) {
                                                    while($n = $n_res->fetch_assoc()) {
                                                        $att_map[$n['user_id']] = [
                                                            'status' => !empty($n['attend_status']) ? trim($n['attend_status']) : 'Pending',
                                                            'remark' => !empty($n['attend_remark']) ? trim($n['attend_remark']) : ''
                                                        ];
                                                    }
                                                }
                                            }

                                            $stmt = $con->prepare("SELECT sno, name, business_name, profile_image FROM user WHERE sno IN ($uids_str)");
                                            $stmt->execute();
                                            $resA = $stmt->get_result();
                                            while($aRow = $resA->fetch_assoc()) {
                                                $info = $att_map[$aRow['sno']] ?? ['status' => 'Pending', 'remark' => ''];
                                                $aRow['attend_status'] = $info['status'];
                                                $aRow['attend_remark'] = $info['remark'];
                                                $attendees[] = $aRow;
                                            }
                                        }
                                    }
                                    
                                    $attendees_json = htmlspecialchars(json_encode($attendees), ENT_QUOTES, 'UTF-8');

                                    $event_edit_json = htmlspecialchars(json_encode([
                                        'id' => $row['sno'],
                                        'name' => $row['name'],
                                        'location' => $row['location'],
                                        'event_date' => $row['start_date_time'] ?: $row['end_date_time'],
                                        'about_event' => $row['about_event'],
                                        'user_ids' => !empty($row['user_id']) ? array_map('intval', explode(',', $row['user_id'])) : []
                                    ]), ENT_QUOTES, 'UTF-8');

                            ?>
                                <tr>
                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td>
                                        <div class="fw-bold text-dark fs-14"><?php echo htmlspecialchars($row['name'] ?: 'N/A'); ?></div>
                                        <?php if (!empty($row['about_event'])) { ?>
                                            <div class="text-muted fs-12 text-truncate" style="max-width: 240px;"><?php echo htmlspecialchars($row['about_event']); ?></div>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark"><i class="ri-map-pin-line me-1 text-muted"></i><?php echo htmlspecialchars($row['location'] ?: 'N/A'); ?></div>
                                    </td>
                                    <td class="fw-medium text-dark"><?php echo htmlspecialchars($row['start_date_time'] ?: $row['end_date_time'] ?: '-'); ?></td>
                                    <td>
                                        <button type="button" data-attendees="<?php echo $attendees_json; ?>" onclick="showAttendeesFromBtn(this)" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold fs-12">
                                            <i class="ri-user-shared-line me-1"></i><?php echo count($attendees); ?> Members
                                        </button>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-1.5">
                                            <button type="button" 
                                                    data-event-id="<?php echo $row['sno']; ?>"
                                                    data-event-name="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-event-location="<?php echo htmlspecialchars($row['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-event-date="<?php echo htmlspecialchars($row['start_date_time'] ?: $row['end_date_time'] ?: '', ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-event-about="<?php echo htmlspecialchars($row['about_event'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-event-users="<?php echo htmlspecialchars(json_encode(!empty($row['user_id']) ? array_map('intval', explode(',', $row['user_id'])) : []), ENT_QUOTES, 'UTF-8'); ?>"
                                                    onclick="openEditModalFromBtn(this)" 
                                                    class="btn-action-icon d-flex flex-column align-items-center" 
                                                    style="background:#fef3c7; color:#d97706; border-radius:6px; height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;" 
                                                    title="Edit Event Details">
                                                <i class="ri-pencil-line fs-14"></i>
                                                <span style="font-size:10px; font-weight:600; line-height:1;">Edit</span>
                                            </button>
                                            <button type="button" data-attendees="<?php echo $attendees_json; ?>" onclick="showAttendeesFromBtn(this)" class="btn-action-icon btn-action-approve d-flex flex-column align-items-center" title="View Attendees Roster & Status" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px;">
                                                <i class="ri-group-line fs-14"></i>
                                                <span style="font-size:10px; font-weight:600; line-height:1;">Roster</span>
                                            </button>
                                            <a href="event_detail.php?id=<?php echo $row['sno']; ?>" target="_blank" class="btn-action-icon btn-action-pdf d-flex flex-column align-items-center" title="Export PDF Event Details" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;">
                                                <i class="ri-file-text-line fs-14"></i>
                                                <span style="font-size:10px; font-weight:600; line-height:1;">PDF</span>
                                            </a>
                                            <a href="event_excel.php?id=<?php echo $row['sno']; ?>" class="btn-action-icon d-flex flex-column align-items-center" style="background:#dcfce7; color:#15803d; border-radius:6px; height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;" title="Export Excel Attendance">
                                                <i class="ri-file-excel-2-line fs-14"></i>
                                                <span style="font-size:10px; font-weight:600; line-height:1;">Excel</span>
                                            </a>
                                            <a href="event.php?did=<?php echo $row['sno']; ?>" class="btn-action-icon btn-action-delete btn-delete-event d-flex flex-column align-items-center" data-id="<?php echo $row['sno']; ?>" data-name="<?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?>" title="Delete Event" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;">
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
    function selectAllEventMembers(status) {
        var checkboxes = document.querySelectorAll('.event-member-checkbox');
        checkboxes.forEach(function(cb) {
            cb.checked = status;
        });
    }

    function filterEventMembers() {
        var query = (document.getElementById('event_member_search').value || '').toLowerCase();
        var selectedGid = document.getElementById('event_group_filter').value || 'ALL';
        var items = document.querySelectorAll('.event-member-item');
        
        items.forEach(function(item) {
            var searchData = item.getAttribute('data-search') || '';
            var rowGid = item.getAttribute('data-group-id') || '0';
            
            var matchesText = (searchData.indexOf(query) !== -1);
            var matchesGroup = (selectedGid === 'ALL' || rowGid === selectedGid);
            
            if(matchesText && matchesGroup) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function openEditModalFromBtn(btn) {
        try {
            var id = btn.getAttribute('data-event-id') || '';
            var name = btn.getAttribute('data-event-name') || '';
            var location = btn.getAttribute('data-event-location') || '';
            var rawDate = btn.getAttribute('data-event-date') || '';
            var about = btn.getAttribute('data-event-about') || '';
            var usersJson = btn.getAttribute('data-event-users') || '[]';
            var assignedIds = JSON.parse(usersJson);

            document.getElementById('edit_event_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_location').value = location;
            
            if (rawDate && rawDate.length >= 10) {
                document.getElementById('edit_event_date').value = rawDate.substring(0, 10);
            } else {
                document.getElementById('edit_event_date').value = '';
            }

            document.getElementById('edit_about_event').value = about;

            var checkboxes = document.querySelectorAll('.edit-event-member-checkbox');
            checkboxes.forEach(function(cb) {
                var val = parseInt(cb.value);
                cb.checked = (assignedIds.indexOf(val) !== -1);
            });

            var modalElement = document.getElementById('editEventModal');
            var editModal = new bootstrap.Modal(modalElement);
            editModal.show();
        } catch(e) {
            console.error("Error opening edit modal:", e);
        }
    }

    function showAttendeesFromBtn(btn) {
        var jsonStr = btn.getAttribute('data-attendees') || '[]';
        showAttendees(jsonStr);
    }

    function selectAllEditEventMembers(status) {
        var checkboxes = document.querySelectorAll('.edit-event-member-checkbox');
        checkboxes.forEach(function(cb) {
            cb.checked = status;
        });
    }

    function filterEditEventMembers() {
        var query = (document.getElementById('edit_event_member_search').value || '').toLowerCase();
        var selectedGid = document.getElementById('edit_event_group_filter').value || 'ALL';
        var items = document.querySelectorAll('.edit-event-member-item');
        
        items.forEach(function(item) {
            var searchData = item.getAttribute('data-search') || '';
            var rowGid = item.getAttribute('data-group-id') || '0';
            
            var matchesText = (searchData.indexOf(query) !== -1);
            var matchesGroup = (selectedGid === 'ALL' || rowGid === selectedGid);
            
            if(matchesText && matchesGroup) {
                item.style.display = '';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function showAttendees(attendeesJsonStr) {
        try {
            var attendees = JSON.parse(attendeesJsonStr || '[]');
            var container = document.getElementById('attendeesContainer');
            container.innerHTML = '';

            if(attendees && attendees.length > 0) {
                attendees.forEach(function(a) {
                    var aImg = (a.profile_image && a.profile_image !== '') ? ('../img/' + a.profile_image.replace('../img/','')) : 'assets/images/users/avatar-1.jpg';
                    var aBName = a.business_name ? a.business_name : 'BLF Registered Member';
                    var aStatus = a.attend_status || 'Pending';
                    var aRemark = a.attend_remark ? ('<div class="text-muted fs-11 fst-italic mt-0.5"><i class="ri-chat-1-line me-1"></i>' + a.attend_remark + '</div>') : '';
                    
                    var badgeClass = 'bg-secondary-subtle text-secondary border border-secondary-subtle';
                    var stLower = aStatus.toLowerCase();
                    if (stLower.indexOf('present') !== -1) {
                        badgeClass = 'bg-success-subtle text-success border border-success-subtle';
                    } else if (stLower.indexOf('absent') !== -1) {
                        badgeClass = 'bg-danger-subtle text-danger border border-danger-subtle';
                    } else if (stLower.indexOf('substitute') !== -1) {
                        badgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';
                    }

                    var item = document.createElement('div');
                    item.className = 'd-flex align-items-center justify-content-between p-2.5 border rounded-3 bg-white mb-2 shadow-sm';
                    item.innerHTML = '<div class="d-flex align-items-center gap-3">' +
                                     '<img src="' + aImg + '" class="rounded-circle border" style="width:42px; height:42px; object-fit:cover;">' +
                                     '<div>' +
                                     '<div class="fw-bold text-dark fs-13">' + (a.name || 'Member') + '</div>' +
                                     '<div class="text-muted fs-11"><i class="ri-building-line me-1"></i>' + aBName + '</div>' +
                                     aRemark +
                                     '</div>' +
                                     '</div>' +
                                     '<span class="badge ' + badgeClass + ' px-2.5 py-1 rounded-pill fs-11 fw-bold">' + aStatus + '</span>';
                    container.appendChild(item);
                });
            } else {
                container.innerHTML = '<div class="text-center text-muted fs-12 py-3">No members registered for this event.</div>';
            }

            var modalElement = document.getElementById('attendeesModal');
            var attModal = new bootstrap.Modal(modalElement);
            attModal.show();
        } catch(e) {
            console.error("Error opening attendees modal:", e);
        }
    }

    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.btn-delete-event');
        if (!btn) return;

        var id = btn.getAttribute('data-id');
        var name = btn.getAttribute('data-name') || 'this event';

        if (typeof confirmDeleteWithBackup === 'function') {
            e.preventDefault();
            confirmDeleteWithBackup('event.php', id, name);
        } else {
            if (!confirm('Are you sure you want to delete event: ' + name + '?')) {
                e.preventDefault();
            }
        }
    });
    </script>
<script src="assets/libs/sweetalert2/sweetalert2.min.js"></script>
<script src="assets/js/delete_backup_modal.js"></script>
<?php include('footer.php'); ?>