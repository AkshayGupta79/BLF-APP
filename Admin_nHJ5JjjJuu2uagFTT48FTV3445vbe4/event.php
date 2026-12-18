<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include_once('config.php');
require_once(__DIR__ . '/../api/fcm_helper.php');
require_once(__DIR__ . '/../event_helper.php');
include_once('mailer.php');
blfEnsureEventTagSchema($con);

// ─── AJAX Actions (Event Tag Management & Roster Attendance Override) ─────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json; charset=UTF-8');
    if (empty($_SESSION['admin_token']) && empty($_SESSION['ADMINits_ecom_b']) && empty($_SESSION['OTHER_token'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Session expired. Please log in again.']);
        exit;
    }

    $ajaxAction = trim((string)$_POST['ajax_action']);
    if ($ajaxAction === 'save_event_tag') {
        $res = blfSaveEventTag($con, $_POST['tag_name'] ?? '', $_POST['tag_color'] ?? '#0B4F37');
        $res['tags'] = blfGetEventTags($con, false);
        echo json_encode($res);
        exit;
    }
    if ($ajaxAction === 'delete_event_tag') {
        $ok = blfDeleteEventTag($con, $_POST['tag_id'] ?? 0);
        echo json_encode(['ok' => $ok, 'tags' => blfGetEventTags($con, false)]);
        exit;
    }
    if ($ajaxAction === 'admin_update_attendance') {
        $res = blfAdminUpdateMemberAttendance(
            $con,
            $_POST['event_id'] ?? 0,
            $_POST['user_id'] ?? 0,
            $_POST['status'] ?? '',
            $_POST['remark'] ?? ''
        );
        echo json_encode($res);
        exit;
    }
    if ($ajaxAction === 'bulk_verify_present') {
        echo json_encode(blfAdminBulkVerifyPresent($con, $_POST['event_id'] ?? 0));
        exit;
    }
    if ($ajaxAction === 'bulk_mark_uninformed') {
        echo json_encode(blfAdminBulkMarkPendingUninformed($con, $_POST['event_id'] ?? 0));
        exit;
    }
    if ($ajaxAction === 'send_event_email_single') {
        $evId = (int)($_POST['event_id'] ?? 0);
        $uid  = (int)($_POST['user_id'] ?? 0);
        $isUpd = !empty($_POST['is_update']);
        if ($evId <= 0 || $uid <= 0) {
            echo json_encode(['ok' => false, 'message' => 'Invalid event or user ID']);
            exit;
        }
        $evStmt = $con->prepare("SELECT name, event_tag, location, start_date_time, about_event FROM `admin_event_create` WHERE sno = ? LIMIT 1");
        if (!$evStmt) {
            echo json_encode(['ok' => false, 'message' => 'Query error']);
            exit;
        }
        $evStmt->bind_param("i", $evId);
        $evStmt->execute();
        $evRow = $evStmt->get_result()->fetch_assoc();
        $evStmt->close();
        if (!$evRow) {
            echo json_encode(['ok' => false, 'message' => 'Event not found']);
            exit;
        }
        $sent = dispatchEventEmails(
            $con,
            [$uid],
            $evRow['name'] ?? '',
            $evRow['location'] ?? '',
            $evRow['start_date_time'] ?? '',
            $evRow['about_event'] ?? '',
            $isUpd,
            $evRow['event_tag'] ?? 'Monthly Meeting'
        );
        echo json_encode(['ok' => ($sent > 0), 'sent' => $sent, 'error' => ($sent > 0 ? '' : ($GLOBALS['BLF_LAST_MAIL_ERROR'] ?? 'SMTP send failed'))]);
        exit;
    }
    echo json_encode(['ok' => false, 'message' => 'Unknown action.']);
    exit;
}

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

// Fetch Group Joins map for events filter (supports multiple groups per user)
$group_join_res = $con->query("SELECT group_id, user_id FROM group_join");
$user_group_map = [];
if ($group_join_res) {
    while ($gj = $group_join_res->fetch_assoc()) {
        $uidKey = (int)$gj['user_id'];
        $gidVal = (string)(int)$gj['group_id'];
        if (!isset($user_group_map[$uidKey])) {
            $user_group_map[$uidKey] = [];
        }
        if (!in_array($gidVal, $user_group_map[$uidKey], true)) {
            $user_group_map[$uidKey][] = $gidVal;
        }
    }
}

// Fetch Active Event Tags & Color Map
$event_tags_list = blfGetEventTags($con, false);
$active_event_tags = array_values(array_filter($event_tags_list, function($t) { return !empty($t['is_active']); }));
$event_tag_colors = blfGetEventTagColorMap($con);
$selected_tag_filter = trim((string)($_GET['tag'] ?? ''));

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
function dispatchEventEmails($con, $user_ids, $name, $location, $event_date, $about_event, $isUpdate = false, $event_tag = 'Monthly Meeting') {
    if (empty($user_ids) || !function_exists('sendBlfMail')) return 0;

    $uids_clean = array_filter(array_map('intval', $user_ids));
    if (empty($uids_clean)) return 0;

    $uids_str = implode(',', $uids_clean);
    $u_res = $con->query("SELECT name, email FROM user WHERE sno IN ($uids_str) AND email IS NOT NULL AND email != ''");
    
    $sentCount = 0;
    $tagClean = trim((string)$event_tag) ?: 'Monthly Meeting';
    if ($u_res) {
        $subjectTag = $isUpdate ? "UPDATE" : "INVITATION";
        $subject = "{$subjectTag} [{$tagClean}]: {$name}";

        while ($u = $u_res->fetch_assoc()) {
            $mName = htmlspecialchars($u['name']);
            $mEmail = trim($u['email']);
            if (empty($mEmail) || !filter_var($mEmail, FILTER_VALIDATE_EMAIL)) continue;

            $body = '
            <p>Dear <strong>' . $mName . '</strong>,</p>
            <p>' . ($isUpdate ? 'Please note that the following Business Leaders Forum (BLF) event details have been updated by Admin:' : 'You have been scheduled and invited to participate in a new Business Leaders Forum (BLF) event:') . '</p>

            <div class="info-box" style="background-color:#f8fafc; border-left:4px solid #0B4F37; padding:16px 20px; margin:18px 0; border-radius:6px; border:1px solid #e2e8f0; border-left-width:4px;">
                <div style="display:inline-block; background:#0B4F37; color:#ffffff; font-size:11px; font-weight:700; padding:3px 10px; border-radius:999px; margin-bottom:8px; text-transform:uppercase;">' . htmlspecialchars($tagClean) . '</div>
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
    $raw_name = trim($_POST['name'] ?? '');
    $raw_tag = trim($_POST['event_tag'] ?? 'Monthly Meeting');
    if ($raw_tag === '') $raw_tag = 'Monthly Meeting';
    $raw_location = trim($_POST['location'] ?? '');
    $raw_date = trim($_POST['event_date'] ?? $_POST['start_date_time'] ?? '');
    $raw_time = trim($_POST['event_time'] ?? '');
    if ($raw_date !== '' && $raw_time !== '') {
        $tsTime = strtotime($raw_time);
        $raw_date .= ' ' . ($tsTime !== false ? date('h:i A', $tsTime) : $raw_time);
    }
    $raw_about = trim($_POST['about_event'] ?? '');
    $date = date('Y-m-d H:i:s');

    $uids_clean = array_values(array_unique(array_filter(array_map('intval', $user_ids))));
    $uuid = !empty($uids_clean) ? implode(',', $uids_clean) : '';

    $ins_stmt = $con->prepare("INSERT INTO admin_event_create (`user_id`, `name`, `event_tag`, `location`, `start_date_time`, `end_date_time`, `about_event`, `date`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$ins_stmt) {
        die("Database Error: " . $con->error);
    }
    $ins_stmt->bind_param("ssssssss", $uuid, $raw_name, $raw_tag, $raw_location, $raw_date, $raw_date, $raw_about, $date);
    $res = $ins_stmt->execute();
    $new_event_id = (int)$ins_stmt->insert_id;
    $ins_stmt->close();

    if ($res) {
        $sendMailEventId = 0;
        if (!empty($uids_clean)) {
            $notification_detail = "Tag: $raw_tag | Location - $raw_location | Detail - $raw_about";
            $n_ins = $con->prepare("INSERT INTO notification (`upload_by`, `user_id`, `event_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`) VALUES ('admin', ?, ?, 'once', ?, ?, ?, ?)");
            foreach ($uids_clean as $safe_uid) {
                if ($n_ins) {
                    $n_ins->bind_param("iissss", $safe_uid, $new_event_id, $raw_name, $notification_detail, $raw_date, $date);
                    $n_ins->execute();
                    $new_notification_id = (int)$n_ins->insert_id;
                    if ($new_notification_id) {
                        @fcmSendNotificationByNotificationId($con, $new_notification_id);
                    }
                }
            }
            if ($n_ins) $n_ins->close();

            if (!empty($_POST['send_email_alert'])) {
                $sendMailEventId = $new_event_id;
            }
        }
        $redir = "event.php?msg=added";
        if ($sendMailEventId > 0) {
            $redir .= "&send_mail_event_id=" . $sendMailEventId . "&is_update=0";
        }
        header("Location: " . $redir);
        exit;

    } else {
        die("Database Error: " . $con->error);
    }
}

// ─── Edit Event ──────────────────────────────────────────────────────────────
if (isset($_POST['edit_event'])) {
    $event_id = intval($_POST['event_id'] ?? 0);
    $user_ids = $_POST['user_ids'] ?? [];
    $raw_name = trim($_POST['name'] ?? '');
    $raw_tag = trim($_POST['event_tag'] ?? 'Monthly Meeting');
    if ($raw_tag === '') $raw_tag = 'Monthly Meeting';
    $raw_location = trim($_POST['location'] ?? '');
    $raw_date = trim($_POST['event_date'] ?? '');
    $raw_time = trim($_POST['event_time'] ?? '');
    if ($raw_date !== '' && $raw_time !== '') {
        $tsTime = strtotime($raw_time);
        $raw_date .= ' ' . ($tsTime !== false ? date('h:i A', $tsTime) : $raw_time);
    }
    $raw_about = trim($_POST['about_event'] ?? '');

    $prev_name = $raw_name;
    $prev_q = $con->prepare("SELECT name FROM admin_event_create WHERE sno = ? LIMIT 1");
    if ($prev_q) {
        $prev_q->bind_param("i", $event_id);
        $prev_q->execute();
        $prev_row = $prev_q->get_result()->fetch_assoc();
        $prev_q->close();
        if ($prev_row && !empty($prev_row['name'])) {
            $prev_name = $prev_row['name'];
        }
    }

    $uids_clean = array_values(array_unique(array_filter(array_map('intval', $user_ids))));
    $uuid = !empty($uids_clean) ? implode(',', $uids_clean) : '';

    $up_stmt = $con->prepare("UPDATE admin_event_create SET user_id=?, name=?, event_tag=?, location=?, start_date_time=?, end_date_time=?, about_event=? WHERE sno=?");
    if (!$up_stmt) {
        die("Database Error: " . $con->error);
    }
    $up_stmt->bind_param("sssssssi", $uuid, $raw_name, $raw_tag, $raw_location, $raw_date, $raw_date, $raw_about, $event_id);
    $res = $up_stmt->execute();
    $up_stmt->close();

    if ($res) {
        // Remove notifications for members unselected from this event (both event_id-linked & legacy title-matched)
        if ($event_id > 0) {
            if (!empty($uids_clean)) {
                $keep_str = implode(',', $uids_clean);
                $con->query("DELETE FROM notification WHERE upload_by IN ('admin', 'system') AND event_id = $event_id AND user_id NOT IN ($keep_str)");
                $delLeg = $con->prepare("DELETE FROM notification WHERE upload_by IN ('admin', 'system') AND (event_id IS NULL OR event_id = 0) AND (LOWER(notification_title) = LOWER(?) OR LOWER(notification_title) = LOWER(?)) AND user_id NOT IN ($keep_str)");
            } else {
                $con->query("DELETE FROM notification WHERE upload_by IN ('admin', 'system') AND event_id = $event_id");
                $delLeg = $con->prepare("DELETE FROM notification WHERE upload_by IN ('admin', 'system') AND (event_id IS NULL OR event_id = 0) AND (LOWER(notification_title) = LOWER(?) OR LOWER(notification_title) = LOWER(?))");
            }
            if (!empty($delLeg)) {
                $delLeg->bind_param("ss", $prev_name, $raw_name);
                $delLeg->execute();
                $delLeg->close();
            }
        }

        $sentCount = 0;
        if (!empty($uids_clean)) {
            $notification_detail = "Tag: $raw_tag | Location - $raw_location | Detail - $raw_about";
            $date = date('Y-m-d H:i:s');

            $chk_by_id = $con->prepare("SELECT sno FROM notification WHERE user_id = ? AND event_id = ? LIMIT 1");
            $chk_legacy = $con->prepare("SELECT sno FROM notification WHERE user_id = ? AND (event_id IS NULL OR event_id = 0) AND LOWER(notification_title) = LOWER(?) LIMIT 1");
            $up_notif = $con->prepare("UPDATE notification SET event_id = ?, notification_title = ?, notification_detail = ?, notification_push_date = ? WHERE sno = ?");
            $ins_notif = $con->prepare("INSERT INTO notification (`upload_by`, `user_id`, `event_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`) VALUES ('admin', ?, ?, 'once', ?, ?, ?, ?)");

            foreach ($uids_clean as $safe_uid) {
                $existingNid = 0;
                if ($chk_by_id) {
                    $chk_by_id->bind_param("ii", $safe_uid, $event_id);
                    $chk_by_id->execute();
                    $r1 = $chk_by_id->get_result()->fetch_assoc();
                    if ($r1) $existingNid = (int)$r1['sno'];
                }
                if ($existingNid === 0 && $chk_legacy) {
                    $chk_legacy->bind_param("is", $safe_uid, $prev_name);
                    $chk_legacy->execute();
                    $r2 = $chk_legacy->get_result()->fetch_assoc();
                    if ($r2) $existingNid = (int)$r2['sno'];
                }

                if ($existingNid > 0 && $up_notif) {
                    $up_notif->bind_param("isssi", $event_id, $raw_name, $notification_detail, $raw_date, $existingNid);
                    $up_notif->execute();
                } elseif ($ins_notif) {
                    $ins_notif->bind_param("iissss", $safe_uid, $event_id, $raw_name, $notification_detail, $raw_date, $date);
                    $ins_notif->execute();
                    $new_notification_id = (int)$ins_notif->insert_id;
                    if ($new_notification_id) {
                        @fcmSendNotificationByNotificationId($con, $new_notification_id);
                    }
                }
            }
            if ($chk_by_id) $chk_by_id->close();
            if ($chk_legacy) $chk_legacy->close();
            if ($up_notif) $up_notif->close();
            if ($ins_notif) $ins_notif->close();

            $sendMailEventId = 0;
            if (!empty($_POST['send_email_alert'])) {
                $sendMailEventId = $event_id;
            }
        }
        $redir = "event.php?msg=updated";
        if (!empty($sendMailEventId)) {
            $redir .= "&send_mail_event_id=" . $sendMailEventId . "&is_update=1";
        }
        header("Location: " . $redir);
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
                <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-success d-flex align-items-center gap-2 px-3 py-2" style="border-radius:8px;" data-bs-toggle="modal" data-bs-target="#manageEventTagsModal">
                        <i class="ri-price-tag-3-line fs-16"></i>
                        <span>Manage Event Tags</span>
                    </button>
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
                                                <span id="event_selected_count" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-11">0 selected</span>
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
                                                    $u_gids = !empty($user_group_map[(int)$u['sno']]) ? implode(',', $user_group_map[(int)$u['sno']]) : '0';
                                                ?>
                                                    <div class="col-md-6 event-member-item" data-search="<?php echo strtolower($u_name . ' ' . $u_bname); ?>" data-group-id="<?php echo $u_gids; ?>">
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
                                        <div class="d-flex align-items-center justify-content-between">
                                            <label class="form-label fs-13 fw-semibold text-dark mb-1">Event Tag <span class="text-danger">*</span></label>
                                            <button type="button" onclick="openManageTagsFromEventModal()" class="btn btn-link p-0 fs-11 fw-semibold text-success text-decoration-none">+ Add / Manage Tags</button>
                                        </div>
                                        <select name="event_tag" id="create_event_tag" class="form-select event-tag-select" required>
                                            <?php foreach ($active_event_tags as $et): ?>
                                                <option value="<?php echo htmlspecialchars($et['name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($et['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Location <span class="text-danger">*</span></label>
                                        <input type="text" name="location" class="form-control" required placeholder="Venue / Address / Online link">
                                    </div>
                                    <div class="col-md-3">
                                         <label class="form-label fs-13 fw-semibold text-dark">Event Date <span class="text-danger">*</span></label>
                                         <input type="date" name="event_date" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                         <label class="form-label fs-13 fw-semibold text-dark">Event Time</label>
                                         <input type="time" name="event_time" class="form-control">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Event Description / Agenda <span class="text-danger">*</span></label>
                                    <textarea name="about_event" rows="4" class="form-control" required placeholder="Provide event details, schedule, or agenda..."></textarea>
                                </div>
                                <div class="form-check p-2 px-3 rounded border bg-light">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="send_email_alert" value="1" id="create_send_email_alert">
                                    <label class="form-check-label fs-13 fw-semibold text-dark" for="create_send_email_alert">
                                        Send Email Notification to Selected Members (optional)
                                    </label>
                                </div>
                            </div>
                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <input type="hidden" name="add_event" value="1">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" id="createEventSubmitBtn" class="btn btn-success px-4" style="background-color:#0B4F37; border-color:#0B4F37;">
                                    <span class="spinner-border spinner-border-sm me-1 d-none" id="createEventSpinner" role="status" aria-hidden="true"></span>
                                    <span id="createEventBtnText">Create Event</span>
                                </button>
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
                                                <span id="edit_event_selected_count" class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-11">0 selected</span>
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
                                                    $u_gids = !empty($user_group_map[(int)$u['sno']]) ? implode(',', $user_group_map[(int)$u['sno']]) : '0';
                                                ?>
                                                    <div class="col-md-6 edit-event-member-item" data-search="<?php echo strtolower($u_name . ' ' . $u_bname); ?>" data-group-id="<?php echo $u_gids; ?>">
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
                                        <div class="d-flex align-items-center justify-content-between">
                                            <label class="form-label fs-13 fw-semibold text-dark mb-1">Event Tag <span class="text-danger">*</span></label>
                                            <button type="button" onclick="openManageTagsFromEventModal()" class="btn btn-link p-0 fs-11 fw-semibold text-success text-decoration-none">+ Add / Manage Tags</button>
                                        </div>
                                        <select name="event_tag" id="edit_event_tag" class="form-select event-tag-select" required>
                                            <?php foreach ($active_event_tags as $et): ?>
                                                <option value="<?php echo htmlspecialchars($et['name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($et['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-semibold text-dark">Location <span class="text-danger">*</span></label>
                                        <input type="text" name="location" id="edit_location" class="form-control" required placeholder="Venue / Address / Online link">
                                    </div>
                                    <div class="col-md-3">
                                         <label class="form-label fs-13 fw-semibold text-dark">Event Date <span class="text-danger">*</span></label>
                                         <input type="date" name="event_date" id="edit_event_date" class="form-control" required>
                                    </div>
                                    <div class="col-md-3">
                                         <label class="form-label fs-13 fw-semibold text-dark">Event Time</label>
                                         <input type="time" name="event_time" id="edit_event_time" class="form-control">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fs-13 fw-semibold text-dark">Event Description / Agenda <span class="text-danger">*</span></label>
                                    <textarea name="about_event" id="edit_about_event" rows="4" class="form-control" required placeholder="Provide event details, schedule, or agenda..."></textarea>
                                </div>
                                <div class="form-check p-2 px-3 rounded border bg-light">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="send_email_alert" value="1" id="edit_send_email_alert">
                                    <label class="form-check-label fs-13 fw-semibold text-dark" for="edit_send_email_alert">
                                        Send Update Email Notification to Selected Members (optional)
                                    </label>
                                </div>
                            </div>
                            <div class="modal-footer bg-light px-4 py-3 border-top">
                                <input type="hidden" name="edit_event" value="1">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" id="editEventSubmitBtn" class="btn btn-warning px-4 text-white fw-bold" style="background-color:#d97706; border-color:#d97706;">
                                    <span class="spinner-border spinner-border-sm me-1 d-none" id="editEventSpinner" role="status" aria-hidden="true"></span>
                                    <span id="editEventBtnText">Update Event</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Manage Event Tags Modal -->
            <div class="modal fade" id="manageEventTagsModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-md modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <h5 class="modal-title text-white serif-font fw-bold"><i class="ri-price-tag-3-line me-2"></i>Manage Event Tags</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <form id="addEventTagForm" onsubmit="return saveEventTagSubmit(event)" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
                                <div class="col-7">
                                    <label class="form-label fs-12 fw-semibold mb-1">Tag Name</label>
                                    <input type="text" id="new_event_tag_name" class="form-control form-control-sm" placeholder="e.g. Monthly Meeting, Field Visit" required>
                                </div>
                                <div class="col-2">
                                    <label class="form-label fs-12 fw-semibold mb-1">Color</label>
                                    <input type="color" id="new_event_tag_color" class="form-control form-control-color form-control-sm w-100" value="#0B4F37">
                                </div>
                                <div class="col-3">
                                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold" style="background-color:#0B4F37; border-color:#0B4F37;">+ Add Tag</button>
                                </div>
                            </form>
                            <div id="eventTagsListContainer" class="d-flex flex-column gap-2" style="max-height: 260px; overflow-y: auto;">
                                <!-- Tag list rendered via JS -->
                            </div>
                        </div>
                        <div class="modal-footer bg-light px-4 py-2 border-top">
                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Done</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- View Attendees Modal -->
            <div class="modal fade" id="attendeesModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                        <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                            <div>
                                <h5 class="modal-title text-white serif-font fw-bold mb-0"><i class="ri-group-line me-2"></i>Event Attendees Roster</h5>
                                <small id="attendeesModalSubtitle" class="text-white-50 fs-12"></small>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                <div id="attendeesSummaryBar" class="d-flex flex-wrap gap-2"></div>
                                <div class="d-flex gap-1">
                                    <button type="button" id="evBulkVerifyBtn" onclick="bulkVerifyEventPresent()" class="btn btn-sm btn-outline-success fw-semibold fs-11">
                                        <i class="ri-check-double-line me-1"></i>Present &rarr; Attended
                                    </button>
                                    <button type="button" id="evBulkUninformedBtn" onclick="bulkMarkEventUninformed()" class="btn btn-sm btn-outline-danger fw-semibold fs-11">
                                        <i class="ri-user-unfollow-line me-1"></i>Pending &rarr; Uninformed
                                    </button>
                                </div>
                            </div>
                            <div id="attendeesContainer" class="d-flex flex-column gap-2" style="max-height: 360px; overflow-y: auto;">
                                <!-- Attendees list injected via JS -->
                            </div>
                        </div>
                        <div class="modal-footer bg-light px-4 py-2 border-top justify-content-between">
                            <small class="text-muted fs-11"><i class="ri-information-line me-1"></i>Substitute counts as Present in attendance tracking. Click status to update.</small>
                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar by Event Tag -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <a href="event.php" class="btn btn-sm <?php echo ($selected_tag_filter === '') ? 'btn-success' : 'btn-outline-secondary'; ?> rounded-pill px-3">All Events</a>
                    <?php foreach ($event_tags_list as $tg):
                        $isCur = (strcasecmp($selected_tag_filter, $tg['name']) === 0);
                    ?>
                        <a href="event.php?tag=<?php echo urlencode($tg['name']); ?>"
                           class="btn btn-sm rounded-pill px-3 <?php echo $isCur ? 'text-white' : 'btn-outline-secondary'; ?>"
                           style="<?php echo $isCur ? 'background-color:' . htmlspecialchars($tg['color']) . '; border-color:' . htmlspecialchars($tg['color']) . ';' : ''; ?>">
                            <?php echo htmlspecialchars($tg['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Events Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th>Event Tag &amp; Title</th>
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
                                    $row_tag = trim((string)($row['event_tag'] ?? ''));
                                    if ($row_tag === '') $row_tag = 'Monthly Meeting';
                                    if ($selected_tag_filter !== '' && strcasecmp($row_tag, $selected_tag_filter) !== 0) {
                                        continue;
                                    }
                                    $tag_color = $event_tag_colors[strtolower($row_tag)] ?? '#0B4F37';

                                    $user_ids = !empty($row['user_id']) ? explode(',', $row['user_id']) : [];
                                    $attendees = [];
                                    if(!empty($user_ids)) {
                                        $uids_clean = array_filter(array_map('intval', $user_ids));
                                        if(!empty($uids_clean)) {
                                            $uids_str = implode(',', $uids_clean);
                                            $att_map = blfFetchEventAttendanceMap($con, $row, $uids_clean);

                                            $stmt = $con->prepare("SELECT sno, name, business_name, profile_image FROM user WHERE sno IN ($uids_str)");
                                            $stmt->execute();
                                            $resA = $stmt->get_result();
                                            while($aRow = $resA->fetch_assoc()) {
                                                $info = $att_map[(int)$aRow['sno']] ?? ['punch_status' => 'Pending', 'actual_status' => 'Pending', 'status' => 'Pending', 'remark' => ''];
                                                $aRow['punch_status'] = $info['punch_status'] ?? 'Pending';
                                                $aRow['actual_status'] = $info['actual_status'] ?? 'Pending';
                                                $aRow['attend_status'] = $info['status'];
                                                $aRow['attend_remark'] = $info['remark'];
                                                $attendees[] = $aRow;
                                            }
                                            $stmt->close();
                                        }
                                    }
                                    $att_counts = blfCountEventAttendance($attendees);
                                    $attendees_json = htmlspecialchars(json_encode($attendees), ENT_QUOTES, 'UTF-8');
                            ?>
                                <tr>
                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td>
                                        <span class="badge text-white fs-10 mb-1" style="background-color: <?php echo htmlspecialchars($tag_color); ?>;"><?php echo htmlspecialchars($row_tag); ?></span>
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
                                        <button type="button"
                                                data-event-id="<?php echo (int)$row['sno']; ?>"
                                                data-event-name="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                data-event-tag="<?php echo htmlspecialchars($row_tag, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-attendees="<?php echo $attendees_json; ?>"
                                                onclick="showAttendeesFromBtn(this)"
                                                class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-semibold fs-12">
                                            <i class="ri-user-shared-line me-1"></i><?php echo count($attendees); ?> Members
                                        </button>
                                        <div class="text-muted fs-11 mt-1">
                                            Attended: <strong><?php echo (int)$att_counts['attended']; ?></strong> (P:<?php echo (int)$att_counts['present']; ?> + Sub:<?php echo (int)$att_counts['substitute']; ?>)
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-1.5">
                                            <button type="button" 
                                                    data-event-id="<?php echo $row['sno']; ?>"
                                                    data-event-name="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-event-tag="<?php echo htmlspecialchars($row_tag, ENT_QUOTES, 'UTF-8'); ?>"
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
                                            <button type="button"
                                                    data-event-id="<?php echo (int)$row['sno']; ?>"
                                                    data-event-name="<?php echo htmlspecialchars($row['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-event-tag="<?php echo htmlspecialchars($row_tag, ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-attendees="<?php echo $attendees_json; ?>"
                                                    onclick="showAttendeesFromBtn(this)"
                                                    class="btn-action-icon btn-action-approve d-flex flex-column align-items-center"
                                                    title="View Attendees Roster & Status"
                                                    style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px;">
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
    var EVENT_MODAL_CONFIGS = {
        create: {
            itemSelector: '.event-member-item',
            checkboxSelector: '.event-member-checkbox',
            searchId: 'event_member_search',
            groupId: 'event_group_filter',
            countId: 'event_selected_count',
            containerId: 'event_member_cards_container'
        },
        edit: {
            itemSelector: '.edit-event-member-item',
            checkboxSelector: '.edit-event-member-checkbox',
            searchId: 'edit_event_member_search',
            groupId: 'edit_event_group_filter',
            countId: 'edit_event_selected_count',
            containerId: 'edit_event_member_cards_container'
        }
    };

    function itemMatchesEventFilter(item, query, selectedGid) {
        var searchData = (item.getAttribute('data-search') || '').toLowerCase();
        var rowGids = (item.getAttribute('data-group-id') || '0').split(',');
        var matchesText = (searchData.indexOf(query) !== -1);
        var matchesGroup = (selectedGid === 'ALL' || rowGids.indexOf(selectedGid) !== -1);
        return matchesText && matchesGroup;
    }

    function updateEventSelectedCount(mode) {
        var cfg = EVENT_MODAL_CONFIGS[mode];
        if (!cfg) return;
        var badge = document.getElementById(cfg.countId);
        if (!badge) return;
        var checkedCount = document.querySelectorAll(cfg.checkboxSelector + ':checked').length;
        badge.textContent = checkedCount + ' selected';
    }

    function filterMembersByMode(mode) {
        var cfg = EVENT_MODAL_CONFIGS[mode];
        if (!cfg) return;
        var query = (document.getElementById(cfg.searchId).value || '').trim().toLowerCase();
        var selectedGid = document.getElementById(cfg.groupId).value || 'ALL';

        document.querySelectorAll(cfg.itemSelector).forEach(function(item) {
            item.style.display = itemMatchesEventFilter(item, query, selectedGid) ? '' : 'none';
        });
    }

    function bindEventFormLoading(modalId, btnId, spinnerId, textId, loadingLabel) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        var form = modal.querySelector('form');
        if (!form) return;
        form.addEventListener('submit', function(e) {
            var btn = document.getElementById(btnId);
            if (!btn) return;
            if (btn.dataset.submitting === '1') {
                e.preventDefault();
                return false;
            }
            btn.dataset.submitting = '1';
            btn.disabled = true;
            var sp = document.getElementById(spinnerId);
            var txt = document.getElementById(textId);
            if (sp) sp.classList.remove('d-none');
            if (txt) txt.textContent = loadingLabel;
        });
    }
    bindEventFormLoading('addEventModal', 'createEventSubmitBtn', 'createEventSpinner', 'createEventBtnText', 'Creating...');
    bindEventFormLoading('editEventModal', 'editEventSubmitBtn', 'editEventSpinner', 'editEventBtnText', 'Updating...');

    function toggleMembersByMode(mode, status) {
        var cfg = EVENT_MODAL_CONFIGS[mode];
        if (!cfg) return;
        var query = (document.getElementById(cfg.searchId).value || '').trim().toLowerCase();
        var selectedGid = document.getElementById(cfg.groupId).value || 'ALL';

        document.querySelectorAll(cfg.itemSelector).forEach(function(item) {
            var cb = item.querySelector(cfg.checkboxSelector);
            if (!cb) return;
            var matches = itemMatchesEventFilter(item, query, selectedGid);
            if (status) {
                cb.checked = matches;
            } else if (matches) {
                cb.checked = false;
            }
        });
        updateEventSelectedCount(mode);
    }

    function selectAllEventMembers(status) {
        toggleMembersByMode('create', status);
    }

    function filterEventMembers() {
        filterMembersByMode('create');
    }

    function openEditModalFromBtn(btn) {
        try {
            var id = btn.getAttribute('data-event-id') || '';
            var name = btn.getAttribute('data-event-name') || '';
            var evTag = btn.getAttribute('data-event-tag') || 'Monthly Meeting';
            var location = btn.getAttribute('data-event-location') || '';
            var rawDate = btn.getAttribute('data-event-date') || '';
            var about = btn.getAttribute('data-event-about') || '';
            var usersJson = btn.getAttribute('data-event-users') || '[]';
            var assignedIds = JSON.parse(usersJson);

            document.getElementById('edit_event_id').value = id;
            document.getElementById('edit_name').value = name;
            var tagSel = document.getElementById('edit_event_tag');
            if (tagSel) {
                var hasOpt = Array.prototype.some.call(tagSel.options, function(o) { return o.value === evTag; });
                if (!hasOpt && evTag) {
                    var extraOpt = document.createElement('option');
                    extraOpt.value = evTag;
                    extraOpt.textContent = evTag;
                    tagSel.appendChild(extraOpt);
                }
                tagSel.value = evTag;
            }
            document.getElementById('edit_location').value = location;
            
            if (rawDate && rawDate.length >= 10) {
                document.getElementById('edit_event_date').value = rawDate.substring(0, 10);
                var timeMatch = rawDate.match(/(\d{1,2}):(\d{2})\s*(AM|PM)?/i);
                if (timeMatch) {
                    var hh = parseInt(timeMatch[1], 10);
                    var mm = timeMatch[2];
                    var ampm = (timeMatch[3] || '').toUpperCase();
                    if (ampm === 'PM' && hh < 12) hh += 12;
                    if (ampm === 'AM' && hh === 12) hh = 0;
                    document.getElementById('edit_event_time').value = String(hh).padStart(2, '0') + ':' + mm;
                } else {
                    document.getElementById('edit_event_time').value = '';
                }
            } else {
                document.getElementById('edit_event_date').value = '';
                document.getElementById('edit_event_time').value = '';
            }

            document.getElementById('edit_about_event').value = about;
            var editMailCb = document.getElementById('edit_send_email_alert');
            if (editMailCb) editMailCb.checked = false;

            document.getElementById('edit_event_member_search').value = '';
            document.getElementById('edit_event_group_filter').value = 'ALL';
            filterEditEventMembers();

            var checkboxes = document.querySelectorAll('.edit-event-member-checkbox');
            checkboxes.forEach(function(cb) {
                var val = parseInt(cb.value, 10);
                cb.checked = (assignedIds.indexOf(val) !== -1);
            });
            updateEventSelectedCount('edit');

            var modalElement = document.getElementById('editEventModal');
            var editModal = new bootstrap.Modal(modalElement);
            editModal.show();
        } catch(e) {
            console.error("Error opening edit modal:", e);
        }
    }

    var EVENT_TAGS_STATE = <?php echo json_encode($event_tags_list); ?>;
    var activeRosterContext = { eventId: 0, eventName: '', eventTag: '', attendees: [], triggerBtn: null };

    function renderEventTagsList() {
        var container = document.getElementById('eventTagsListContainer');
        if (!container) return;
        container.innerHTML = '';
        if (!EVENT_TAGS_STATE || EVENT_TAGS_STATE.length === 0) {
            container.innerHTML = '<div class="text-center text-muted fs-12 py-3">No tags created yet.</div>';
            return;
        }
        EVENT_TAGS_STATE.forEach(function(t) {
            var row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between p-2 border rounded-3 bg-white';
            var left = document.createElement('div');
            left.className = 'd-flex align-items-center gap-2';
            var pill = document.createElement('span');
            pill.className = 'badge text-white fs-11 px-2.5 py-1';
            pill.style.backgroundColor = t.color || '#0B4F37';
            pill.textContent = t.name;
            left.appendChild(pill);
            var delBtn = document.createElement('button');
            delBtn.type = 'button';
            delBtn.className = 'btn btn-sm btn-outline-danger py-0 px-2 fs-11';
            delBtn.textContent = 'Delete';
            delBtn.onclick = function() { deleteEventTagItem(t.id); };
            row.appendChild(left);
            row.appendChild(delBtn);
            container.appendChild(row);
        });
    }

    function syncEventTagDropdowns(selectedValue) {
        document.querySelectorAll('.event-tag-select').forEach(function(sel) {
            var cur = selectedValue || sel.value;
            sel.innerHTML = '';
            EVENT_TAGS_STATE.forEach(function(t) {
                var opt = document.createElement('option');
                opt.value = t.name;
                opt.textContent = t.name;
                sel.appendChild(opt);
            });
            if (cur) sel.value = cur;
        });
    }

    function openManageTagsFromEventModal() {
        renderEventTagsList();
        var modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('manageEventTagsModal'));
        modal.show();
    }

    document.addEventListener('DOMContentLoaded', function() {
        var tagModalEl = document.getElementById('manageEventTagsModal');
        if (tagModalEl) {
            tagModalEl.addEventListener('show.bs.modal', renderEventTagsList);
        }
    });

    function saveEventTagSubmit(e) {
        e.preventDefault();
        var nameInput = document.getElementById('new_event_tag_name');
        var colorInput = document.getElementById('new_event_tag_color');
        var fd = new FormData();
        fd.append('ajax_action', 'save_event_tag');
        fd.append('tag_name', (nameInput.value || '').trim());
        fd.append('tag_color', colorInput.value || '#0B4F37');
        fetch('event.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    EVENT_TAGS_STATE = data.tags || EVENT_TAGS_STATE;
                    renderEventTagsList();
                    syncEventTagDropdowns(data.name);
                    nameInput.value = '';
                } else {
                    alert(data.message || 'Could not save tag');
                }
            })
            .catch(function() { alert('Error saving event tag.'); });
        return false;
    }

    function deleteEventTagItem(tagId) {
        if (!confirm('Delete this tag? Existing events will keep their saved tag text.')) return;
        var fd = new FormData();
        fd.append('ajax_action', 'delete_event_tag');
        fd.append('tag_id', tagId);
        fetch('event.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.ok) {
                    EVENT_TAGS_STATE = data.tags || [];
                    renderEventTagsList();
                    syncEventTagDropdowns();
                }
            });
    }

    function showAttendeesFromBtn(btn) {
        var jsonStr = btn.getAttribute('data-attendees') || '[]';
        activeRosterContext.eventId = parseInt(btn.getAttribute('data-event-id') || '0', 10);
        activeRosterContext.eventName = btn.getAttribute('data-event-name') || '';
        activeRosterContext.eventTag = btn.getAttribute('data-event-tag') || '';
        activeRosterContext.triggerBtn = btn;
        showAttendees(jsonStr);
    }

    function selectAllEditEventMembers(status) {
        toggleMembersByMode('edit', status);
    }

    function filterEditEventMembers() {
        filterMembersByMode('edit');
    }

    Object.keys(EVENT_MODAL_CONFIGS).forEach(function(mode) {
        var container = document.getElementById(EVENT_MODAL_CONFIGS[mode].containerId);
        if (container) {
            container.addEventListener('change', function(e) {
                if (e.target && e.target.type === 'checkbox') {
                    updateEventSelectedCount(mode);
                }
            });
        }
    });

    function computeRosterSummary(attendees) {
        var c = { total: attendees.length, present: 0, substitute: 0, absent: 0, pending: 0, attended: 0 };
        attendees.forEach(function(a) {
            var st = (a.attend_status || 'Pending').toLowerCase();
            if (st.indexOf('present') !== -1) c.present++;
            else if (st.indexOf('substitute') !== -1) c.substitute++;
            else if (st.indexOf('absent') !== -1) c.absent++;
            else c.pending++;
        });
        c.attended = c.present + c.substitute;
        return c;
    }

    function renderAttendeesRoster() {
        var attendees = activeRosterContext.attendees || [];
        var subtitle = document.getElementById('attendeesModalSubtitle');
        if (subtitle) {
            subtitle.textContent = (activeRosterContext.eventTag ? '[' + activeRosterContext.eventTag + '] ' : '') + (activeRosterContext.eventName || '');
        }

        var c = computeRosterSummary(attendees);
        var sumBar = document.getElementById('attendeesSummaryBar');
        if (sumBar) {
            sumBar.innerHTML =
                '<span class="badge bg-light text-dark border px-2.5 py-1.5 fs-11">Assigned: ' + c.total + '</span>' +
                '<span class="badge bg-success text-white px-2.5 py-1.5 fs-11">Attended (P + Sub): ' + c.attended + '</span>' +
                '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 fs-11">Present: ' + c.present + '</span>' +
                '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1.5 fs-11">Substitute: ' + c.substitute + '</span>' +
                (c.excused ? ('<span class="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1.5 fs-11">Medical / Excused: ' + c.excused + '</span>') : '') +
                '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2.5 py-1.5 fs-11">Absent: ' + c.absent + '</span>' +
                '<span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2.5 py-1.5 fs-11">Pending: ' + c.pending + '</span>';
        }

        var container = document.getElementById('attendeesContainer');
        container.innerHTML = '';

        if (attendees.length === 0) {
            container.innerHTML = '<div class="text-center text-muted fs-12 py-3">No members registered for this event.</div>';
            return;
        }

        attendees.forEach(function(a, idx) {
            var aImg = (a.profile_image && a.profile_image !== '') ? ('../img/' + a.profile_image.replace('../img/','')) : 'assets/images/users/avatar-1.jpg';
            var aBName = a.business_name ? a.business_name : 'BLF Registered Member';
            var aName = a.name || 'Member';
            var aStatus = a.attend_status || 'Pending';
            var punchVal = a.punch_status || aStatus;
            var actualVal = a.actual_status || 'Pending';
            var isMismatch = (punchVal.toLowerCase().indexOf('present') !== -1 && actualVal.toLowerCase() === 'no-show');

            var item = document.createElement('div');
            item.className = 'd-flex flex-wrap align-items-center justify-content-between gap-2 p-2.5 border rounded-3 mb-2 shadow-sm ' + (isMismatch ? 'border-danger bg-danger-subtle' : 'bg-white');

            var left = document.createElement('div');
            left.className = 'd-flex align-items-center gap-3';
            var imgEl = document.createElement('img');
            imgEl.src = aImg;
            imgEl.className = 'rounded-circle border';
            imgEl.style.cssText = 'width:40px;height:40px;object-fit:cover;';
            var txtBox = document.createElement('div');
            var nameDiv = document.createElement('div');
            nameDiv.className = 'fw-bold text-dark fs-13';
            nameDiv.textContent = aName;
            if (isMismatch) {
                var misBadge = document.createElement('span');
                misBadge.className = 'badge bg-dark text-white ms-2 fs-10';
                misBadge.textContent = 'Mismatch / Violation';
                nameDiv.appendChild(misBadge);
            }
            var bizDiv = document.createElement('div');
            bizDiv.className = 'text-muted fs-11 mt-1';
            var pBadgeClass = 'bg-secondary-subtle text-secondary';
            if (punchVal.toLowerCase().indexOf('present') !== -1) pBadgeClass = 'bg-success-subtle text-success';
            else if (punchVal.toLowerCase().indexOf('substitute') !== -1) pBadgeClass = 'bg-warning-subtle text-warning';
            else if (punchVal.toLowerCase().indexOf('medical') !== -1 || punchVal.toLowerCase().indexOf('excused') !== -1) pBadgeClass = 'bg-info-subtle text-info';
            else if (punchVal.toLowerCase().indexOf('absent') !== -1) pBadgeClass = 'bg-danger-subtle text-danger';
            var pLbl = document.createElement('span');
            pLbl.className = 'me-1 fw-semibold';
            pLbl.textContent = 'Member Punch:';
            var pBadge = document.createElement('span');
            pBadge.className = 'badge ' + pBadgeClass + ' fs-10 me-2';
            pBadge.textContent = punchVal;
            bizDiv.appendChild(pLbl);
            bizDiv.appendChild(pBadge);
            bizDiv.appendChild(document.createTextNode(aBName));
            txtBox.appendChild(nameDiv);
            txtBox.appendChild(bizDiv);
            if (a.attend_remark) {
                var remDiv = document.createElement('div');
                remDiv.className = 'text-muted fs-11 fst-italic mt-0.5';
                remDiv.textContent = 'Note: ' + a.attend_remark;
                txtBox.appendChild(remDiv);
            }
            left.appendChild(imgEl);
            left.appendChild(txtBox);

            var rightWrap = document.createElement('div');
            rightWrap.className = 'd-flex flex-column align-items-end';
            var actLbl = document.createElement('div');
            actLbl.className = 'fs-10 text-muted fw-semibold mb-1';
            actLbl.textContent = 'Meeting Day Status';

            var sel = document.createElement('select');
            sel.className = 'form-select form-select-sm w-auto fw-semibold fs-12';
            ['Pending', 'Attended', 'Substitute Attended', 'Medical Emergency', 'Excused Absent', 'Uninformed Absent', 'No-Show'].forEach(function(optVal) {
                var opt = document.createElement('option');
                opt.value = optVal;
                if (optVal === 'No-Show') opt.textContent = 'No-Show (Punched Present)';
                else if (optVal === 'Excused Absent') opt.textContent = 'Excused Absent (Valid Reason)';
                else if (optVal === 'Pending') opt.textContent = 'Pending Verification';
                else opt.textContent = optVal;
                sel.appendChild(opt);
            });
            var cur = actualVal;
            if (cur === 'Present') cur = 'Attended';
            if (cur === 'Substitute') cur = 'Substitute Attended';
            if (cur === 'Absent') cur = 'Uninformed Absent';
            if (['Pending', 'Attended', 'Substitute Attended', 'Medical Emergency', 'Excused Absent', 'Uninformed Absent', 'No-Show'].indexOf(cur) !== -1) sel.value = cur;
            else sel.value = 'Pending';

            sel.onchange = function() {
                var newStatus = sel.value;
                var prevStatus = cur;
                if ((newStatus === 'No-Show' || newStatus === 'Uninformed Absent') && !confirm('Mark "' + aName + '" as ' + newStatus + '? 1st time sends a Warning email via official@blf.co.in; 2 times in a row blocks the account immediately.')) {
                    sel.value = prevStatus;
                    return;
                }
                var fd = new FormData();
                fd.append('ajax_action', 'admin_update_attendance');
                fd.append('event_id', activeRosterContext.eventId);
                fd.append('user_id', a.sno);
                fd.append('status', newStatus);
                fd.append('remark', a.attend_remark || '');
                sel.disabled = true;
                fetch('event.php', { method: 'POST', body: fd })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        sel.disabled = false;
                        if (data.ok) {
                            activeRosterContext.attendees[idx].actual_status = newStatus;
                            activeRosterContext.attendees[idx].attend_status = (newStatus === 'Pending') ? punchVal : newStatus;
                            var updatedJson = JSON.stringify(activeRosterContext.attendees);
                            document.querySelectorAll('[data-event-id="' + activeRosterContext.eventId + '"][data-attendees]').forEach(function(b) {
                                b.setAttribute('data-attendees', updatedJson);
                            });
                            if ((newStatus === 'No-Show' || newStatus === 'Uninformed Absent') && data.action_taken === 'blocked') {
                                alert(aName + ' marked ' + newStatus + ' (2 in a row). Account BLOCKED immediately.' + (!data.mail_sent && data.mail_error ? ('\nMail Error: ' + data.mail_error) : ''));
                            } else if ((newStatus === 'No-Show' || newStatus === 'Uninformed Absent') && !data.already_recorded) {
                                alert(aName + ' marked ' + newStatus + ' (1st Warning). Warning email' + (data.mail_sent ? ' sent via official@blf.co.in.' : (' failed: ' + (data.mail_error || 'Unknown error'))));
                            }
                            renderAttendeesRoster();
                        } else {
                            sel.value = prevStatus;
                            alert(data.message || 'Could not update status');
                        }
                    })
                    .catch(function() {
                        sel.disabled = false;
                        sel.value = prevStatus;
                        alert('Network error while updating attendance.');
                    });
            };

            rightWrap.appendChild(actLbl);
            rightWrap.appendChild(sel);
            item.appendChild(left);
            item.appendChild(rightWrap);
            container.appendChild(item);
        });
    }

    function bulkVerifyEventPresent() {
        if (!activeRosterContext.eventId) return;
        if (!confirm('Mark all members who punched Present (and are still Pending verification) as Attended?')) return;
        var btn = document.getElementById('evBulkVerifyBtn');
        btn.disabled = true;
        var fd = new FormData();
        fd.append('ajax_action', 'bulk_verify_present');
        fd.append('event_id', activeRosterContext.eventId);
        fetch('event.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                btn.disabled = false;
                if (data.ok) {
                    activeRosterContext.attendees.forEach(function(a) {
                        var p = (a.punch_status || a.attend_status || '').toLowerCase();
                        var act = (a.actual_status || 'Pending').toLowerCase();
                        if (p.indexOf('present') !== -1 && (act === 'pending' || act === '')) {
                            a.actual_status = 'Attended';
                            a.attend_status = 'Attended';
                        }
                    });
                    renderAttendeesRoster();
                    alert('Verified ' + (data.updated_count || 0) + ' Present member(s) as Attended.');
                } else {
                    alert(data.message || 'Could not bulk verify.');
                }
            })
            .catch(function() { btn.disabled = false; alert('Network error.'); });
    }

    function bulkMarkEventUninformed() {
        if (!activeRosterContext.eventId) return;
        if (!confirm('Mark all unverified Pending members (who did not punch Present/Substitute) as Uninformed Absent? 1st time sends a Warning email; 2 in a row blocks the account.')) return;
        var btn = document.getElementById('evBulkUninformedBtn');
        btn.disabled = true;
        var fd = new FormData();
        fd.append('ajax_action', 'bulk_mark_uninformed');
        fd.append('event_id', activeRosterContext.eventId);
        fetch('event.php', { method: 'POST', body: fd })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                btn.disabled = false;
                if (data.ok) {
                    activeRosterContext.attendees.forEach(function(a) {
                        var p = (a.punch_status || a.attend_status || '').toLowerCase();
                        var act = (a.actual_status || 'Pending').toLowerCase();
                        if ((act === 'pending' || act === '') && p.indexOf('present') === -1 && p.indexOf('substitute') === -1 && p.indexOf('medical') === -1 && p.indexOf('excused') === -1) {
                            a.actual_status = 'Uninformed Absent';
                            a.attend_status = 'Uninformed Absent';
                        }
                    });
                    renderAttendeesRoster();
                    alert('Processed ' + (data.updated_count || 0) + ' unmarked member(s) as Uninformed Absent (Warnings: ' + (data.warnings_sent || 0) + ', Blocked: ' + (data.accounts_blocked || 0) + ').');
                } else {
                    alert(data.message || 'Could not process unmarked members.');
                }
            })
            .catch(function() { btn.disabled = false; alert('Network error.'); });
    }

    function showAttendees(attendeesJsonStr) {
        try {
            activeRosterContext.attendees = JSON.parse(attendeesJsonStr || '[]');
            renderAttendeesRoster();
            var modalElement = document.getElementById('attendeesModal');
            var attModal = bootstrap.Modal.getOrCreateInstance(modalElement);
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
<!-- Live Event Mail Progress Modal -->
<div class="modal fade" id="eventMailProgressModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header px-4 py-3" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%); color: white;">
                <div>
                    <h5 class="modal-title text-white serif-font fw-bold mb-0"><i class="ri-mail-send-line me-2"></i>Sending Event Email Notifications</h5>
                    <div class="fs-12 text-white-50" id="empSubtitle">Preparing recipients...</div>
                </div>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fs-12 fw-semibold text-dark" id="empProgressLabel">0 / 0</span>
                    <span class="fs-12 fw-semibold text-success" id="empSummaryLabel">Sent: 0 &bull; Failed: 0</span>
                </div>
                <div class="progress mb-3" style="height: 10px;">
                    <div id="empProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%"></div>
                </div>
                <div id="empList" class="d-flex flex-column gap-2" style="max-height: 300px; overflow-y: auto;"></div>
            </div>
            <div class="modal-footer bg-light px-4 py-2 border-top justify-content-between">
                <a href="mail_logs.php" class="btn btn-sm btn-outline-primary">View Full Mail Logs</a>
                <button type="button" id="empCloseBtn" class="btn btn-sm btn-secondary px-3" data-bs-dismiss="modal" disabled>Close</button>
            </div>
        </div>
    </div>
</div>

<?php
$empRecipients = [];
$empEventTitle = '';
$empEventId = isset($_GET['send_mail_event_id']) ? (int)$_GET['send_mail_event_id'] : 0;
$empIsUpdate = !empty($_GET['is_update']) ? 1 : 0;
if ($empEventId > 0) {
    $eQ = $con->prepare("SELECT name, user_id FROM `admin_event_create` WHERE sno = ? LIMIT 1");
    if ($eQ) {
        $eQ->bind_param("i", $empEventId);
        $eQ->execute();
        $eR = $eQ->get_result()->fetch_assoc();
        $eQ->close();
        if ($eR) {
            $empEventTitle = (string)($eR['name'] ?? '');
            $uIds = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($eR['user_id'] ?? ''))))));
            if (!empty($uIds)) {
                $uRes = $con->query("SELECT sno, name, email FROM `user` WHERE sno IN (" . implode(',', $uIds) . ") ORDER BY name ASC");
                if ($uRes) {
                    while ($u = $uRes->fetch_assoc()) {
                        $empRecipients[] = [
                            'sno'   => (int)$u['sno'],
                            'name'  => $u['name'] ?: ('Member #' . (int)$u['sno']),
                            'email' => trim((string)($u['email'] ?? '')),
                        ];
                    }
                    $uRes->free();
                }
            }
        }
    }
}
?>
<?php include('footer.php'); ?>
<script>
(function() {
    var empEventId = <?php echo (int)$empEventId; ?>;
    var empIsUpdate = <?php echo (int)$empIsUpdate; ?>;
    var empRecipients = <?php echo json_encode($empRecipients); ?>;
    var empEventTitle = <?php echo json_encode($empEventTitle); ?>;
    if (!empEventId || !empRecipients.length) return;

    var modalEl = document.getElementById('eventMailProgressModal');
    if (!modalEl) return;
    document.getElementById('empSubtitle').textContent = (empIsUpdate ? 'Update Alert: ' : 'New Event: ') + empEventTitle;

    var listEl = document.getElementById('empList');
    var barEl = document.getElementById('empProgressBar');
    var lblEl = document.getElementById('empProgressLabel');
    var sumEl = document.getElementById('empSummaryLabel');
    var closeBtn = document.getElementById('empCloseBtn');

    empRecipients.forEach(function(r, i) {
        var row = document.createElement('div');
        row.id = 'emp_row_' + i;
        row.className = 'p-2 px-3 rounded border bg-white d-flex align-items-center justify-content-between gap-2';
        var left = document.createElement('div');
        var nm = document.createElement('div');
        nm.className = 'fw-bold text-dark fs-13';
        nm.textContent = r.name;
        var em = document.createElement('div');
        em.className = 'fs-11 text-muted';
        em.textContent = r.email || 'No email address';
        left.appendChild(nm);
        left.appendChild(em);

        var st = document.createElement('span');
        st.id = 'emp_st_' + i;
        st.className = 'badge bg-secondary-subtle text-secondary fs-11';
        st.textContent = 'Queued';
        row.appendChild(left);
        row.appendChild(st);
        listEl.appendChild(row);
    });

    new bootstrap.Modal(modalEl).show();

    var total = empRecipients.length;
    var sentCnt = 0;
    var failCnt = 0;

    async function runQueue() {
        for (var i = 0; i < total; i++) {
            var r = empRecipients[i];
            var stEl = document.getElementById('emp_st_' + i);
            stEl.className = 'badge bg-warning-subtle text-warning fs-11';
            stEl.textContent = 'Sending...';
            lblEl.textContent = 'Sending ' + (i + 1) + ' / ' + total + '...';

            if (!r.email) {
                failCnt++;
                stEl.className = 'badge bg-danger-subtle text-danger fs-11';
                stEl.textContent = 'No Email';
            } else {
                try {
                    var fd = new FormData();
                    fd.append('ajax_action', 'send_event_email_single');
                    fd.append('event_id', empEventId);
                    fd.append('user_id', r.sno);
                    fd.append('is_update', empIsUpdate);
                    var resp = await fetch('event.php', { method: 'POST', body: fd });
                    var json = await resp.json();
                    if (json && json.ok) {
                        sentCnt++;
                        stEl.className = 'badge bg-success-subtle text-success fs-11';
                        stEl.textContent = 'Sent';
                    } else {
                        failCnt++;
                        stEl.className = 'badge bg-danger-subtle text-danger fs-11';
                        stEl.textContent = (json && json.error) ? ('Failed: ' + json.error) : 'Failed';
                    }
                } catch (e) {
                    failCnt++;
                    stEl.className = 'badge bg-danger-subtle text-danger fs-11';
                    stEl.textContent = 'Error';
                }
            }

            var pct = Math.round(((i + 1) / total) * 100);
            barEl.style.width = pct + '%';
            sumEl.textContent = 'Sent: ' + sentCnt + ' • Failed: ' + failCnt;
        }

        barEl.classList.remove('progress-bar-animated', 'progress-bar-striped');
        lblEl.textContent = 'Completed (' + total + ' / ' + total + ')';
        closeBtn.disabled = false;
        if (window.history && window.history.replaceState) {
            window.history.replaceState({}, '', 'event.php?msg=' + (empIsUpdate ? 'updated' : 'added') + '&emails=' + sentCnt);
        }
    }
    runQueue();
})();
</script>