<?php
ob_start();
include('header.php');
include_once('mailer.php');

$msg = '';
$msg_type = '';

$selectedGroup = isset($_GET['filter_group']) ? intval($_GET['filter_group']) : 0;

// Auto-select "Mammoth" test group if present and no filter_group param explicitly passed
if (!isset($_GET['filter_group']) && isset($con)) {
    $m_chk = $con->query("SELECT sno FROM `group` WHERE LOWER(name) LIKE '%mammoth%' LIMIT 1");
    if ($m_chk && $m_chk->num_rows > 0) {
        $selectedGroup = intval($m_chk->fetch_assoc()['sno']);
    }
}


// ─── Handle Direct Email Trigger Actions ─────────────────────────────────────
if (isset($_GET['action'], $_GET['user_id'], $_GET['type'])) {
    $action = $_GET['action'];
    $userId = intval($_GET['user_id']);
    $type = $_GET['type']; // 'birthday' or 'anniversary'
    $targetGroupId = isset($_GET['group_id']) ? intval($_GET['group_id']) : $selectedGroup;

    // Fetch celebrating member details
    $u_res = $con->query("SELECT sno, name, email, mobile, business_name FROM user WHERE sno = '$userId' AND status = '1'");
    if ($u_res && $u_res->num_rows > 0) {
        $celUser = $u_res->fetch_assoc();
        $cName = htmlspecialchars($celUser['name']);
        $cEmail = trim($celUser['email']);
        $cBiz = !empty($celUser['business_name']) ? htmlspecialchars($celUser['business_name']) : 'BLF Member';
        $dateNow = date('Y-m-d H:i:s');

        // 1. Personal Wish Trigger (Sent STRICTLY to Celebrating Member via official@blf.co.in)
        if ($action === 'send_personal_wish') {
            if (!empty($cEmail) && filter_var($cEmail, FILTER_VALIDATE_EMAIL)) {
                if ($type === 'birthday') {
                    $subject = "🎂 HAPPY BIRTHDAY FROM BUSINESS LEADERS FORUM! 🎉";
                    $body = '
                    <h3 style="margin-top:0; color:#0B4F37; font-size:18px;">Dear ' . $cName . ',</h3>
                    <p style="font-size:15px; color:#334155; line-height:1.6;">
                        On behalf of the entire <strong>Business Leaders Forum (BLF)</strong> executive family, we send you our warmest and most heartfelt wishes on your <strong>Birthday</strong>!
                    </p>
                    <div class="info-box" style="background-color:#f0fdf4; border-left:4px solid #0B4F37; padding:18px; margin:20px 0; border-radius:6px;">
                        <p style="margin:0; font-size:14px; color:#064e3b; font-weight:600;">
                            ✨ May this special day bring you great happiness, abundant health, prosperity, and continued executive excellence in all your business endeavors!
                        </p>
                    </div>
                    <p style="font-size:13px; color:#475569;">Thank you for being an indispensable pillar of our business community.</p>
                    <p style="margin-top:20px; margin-bottom:0; font-size:13px; color:#334155;">With Executive Regards,<br><strong>Business Leaders Forum (BLF) Board</strong></p>
                    ';
                } else {
                    $subject = "🥂 HAPPY ANNIVERSARY FROM BUSINESS LEADERS FORUM! ✨";
                    $body = '
                    <h3 style="margin-top:0; color:#0B4F37; font-size:18px;">Dear ' . $cName . ',</h3>
                    <p style="font-size:15px; color:#334155; line-height:1.6;">
                        The <strong>Business Leaders Forum (BLF)</strong> executive team warmly congratulates you on your <strong>Anniversary Milestone</strong>!
                    </p>
                    <div class="info-box" style="background-color:#fff1f2; border-left:4px solid #be123c; padding:18px; margin:20px 0; border-radius:6px;">
                        <p style="margin:0; font-size:14px; color:#881337; font-weight:600;">
                            ✨ Wishing you continued togetherness, joy, success, and everlasting prosperity on this significant anniversary!
                        </p>
                    </div>
                    <p style="font-size:13px; color:#475569;">Thank you for your dedicated presence inside BLF.</p>
                    <p style="margin-top:20px; margin-bottom:0; font-size:13px; color:#334155;">With Warm Regards,<br><strong>Business Leaders Forum (BLF) Team</strong></p>
                    ';
                }

                // Send via official@blf.co.in (channel: 'official')
                $sent = sendBlfMail($cEmail, $cName, $subject, $body, 'official');

                // In-App Notification
                $notifTitle = ($type === 'birthday') ? "🎂 Happy Birthday {$cName}!" : "🥂 Happy Anniversary {$cName}!";
                $notifDetail = mysqli_real_escape_string($con, "Official BLF wishes sent to {$cName}");
                $con->query("INSERT INTO notification (`upload_by`, `user_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`) 
                             VALUES ('admin', '$userId', 'once', '$notifTitle', '$notifDetail', '$dateNow', '$dateNow')");

                $msgStatus = $sent ? 'personal_sent' : 'personal_failed';
                $errParam  = (!$sent && !empty($GLOBALS['BLF_LAST_MAIL_ERROR'])) ? '&reason=' . urlencode($GLOBALS['BLF_LAST_MAIL_ERROR']) : '';
                header("Location: celebrations.php?msg=" . $msgStatus . "&name=" . urlencode($cName) . "&filter_group=" . $selectedGroup . $errParam);
                exit;
            } else {
                $msg = "Member {$cName} does not have a valid email address.";
                $msg_type = "danger";
            }
        }

        // 2. Group Broadcast Alert Trigger (Sent to MEMBERS OF SELECTED GROUP ONLY, EXCLUDING celebrating member)
        elseif ($action === 'send_group_broadcast') {
            $groupNameTag = "All Active Members";

            if ($targetGroupId > 0) {
                // Fetch group name
                $gn_res = $con->query("SELECT name FROM `group` WHERE sno = '$targetGroupId'");
                if ($gn_res && $gn_res->num_rows > 0) {
                    $groupNameTag = "Group '" . htmlspecialchars($gn_res->fetch_assoc()['name']) . "'";
                }

                // Query members of specific group ONLY (EXCLUDING celebrating member $userId)
                $other_res = $con->query("SELECT u.sno, u.name, u.email 
                                          FROM user u 
                                          INNER JOIN group_join gj ON gj.user_id = u.sno 
                                          WHERE u.sno != '$userId' 
                                            AND u.status = '1' 
                                            AND u.email IS NOT NULL 
                                            AND u.email != '' 
                                            AND gj.group_id = '$targetGroupId'");
            } else {
                // Fetch all active members (EXCLUDING celebrating member $userId)
                $other_res = $con->query("SELECT sno, name, email 
                                          FROM user 
                                          WHERE sno != '$userId' 
                                            AND status = '1' 
                                            AND email IS NOT NULL 
                                            AND email != ''");
            }

            $bSentCount = 0;

            if ($other_res && $other_res->num_rows > 0) {
                if ($type === 'birthday') {
                    $bSubject = "🎂 MEMBER BIRTHDAY ALERT: Today is {$cName}'s Birthday!";
                    $channel  = 'birthday'; // birthday-alerts@blf.co.in
                } else {
                    $bSubject = "🥂 MEMBER ANNIVERSARY ALERT: Today is {$cName}'s Anniversary!";
                    $channel  = 'anniversary'; // anniversary-alerts@blf.co.in
                }

                while ($other = $other_res->fetch_assoc()) {
                    $oName = htmlspecialchars($other['name']);
                    $oEmail = trim($other['email']);
                    if (empty($oEmail) || !filter_var($oEmail, FILTER_VALIDATE_EMAIL)) continue;

                    if ($type === 'birthday') {
                        $bBody = '
                        <p>Dear <strong>' . $oName . '</strong>,</p>
                        <p>Today is a special celebration day in our Business Leaders Forum family!</p>

                        <div class="info-box" style="background-color:#fef3c7; border-left:4px solid #d97706; padding:18px; margin:20px 0; border-radius:6px;">
                            <h3 style="margin-top:0; color:#92400e; font-size:16px;">🎂 ' . $cName . ' (' . $cBiz . ')</h3>
                            <p style="margin:4px 0; font-size:13px; color:#78350f;">is celebrating their <strong>Birthday Today!</strong></p>
                        </div>

                        <p style="font-size:13px; color:#475569;">Please take a moment to connect, call, or send your warmest birthday wishes inside the BLF Mobile Application!</p>
                        <p style="margin-top:20px; margin-bottom:0; font-size:13px; color:#334155;">Best Regards,<br><strong>Business Leaders Forum (BLF) Team</strong></p>
                        ';
                    } else {
                        $bBody = '
                        <p>Dear <strong>' . $oName . '</strong>,</p>
                        <p>Today is a joyous milestone day in our Business Leaders Forum family!</p>

                        <div class="info-box" style="background-color:#fff1f2; border-left:4px solid #be123c; padding:18px; margin:20px 0; border-radius:6px;">
                            <h3 style="margin-top:0; color:#881337; font-size:16px;">🥂 ' . $cName . ' (' . $cBiz . ')</h3>
                            <p style="margin:4px 0; font-size:13px; color:#9f1239;">is celebrating their <strong>Anniversary Today!</strong></p>
                        </div>

                        <p style="font-size:13px; color:#475569;">Please take a moment to connect and send your anniversary wishes inside the BLF Mobile Application!</p>
                        <p style="margin-top:20px; margin-bottom:0; font-size:13px; color:#334155;">Best Regards,<br><strong>Business Leaders Forum (BLF) Team</strong></p>
                        ';
                    }

                    $sent = sendBlfMail($oEmail, $oName, $bSubject, $bBody, $channel);
                    if ($sent) $bSentCount++;
                    usleep(150000); // 150ms throttle between emails

                    // In-App Notification for targeted members
                    $oUid = intval($other['sno']);
                    $notifTitle = ($type === 'birthday') ? "🎂 Birthday Alert: {$cName}" : "🥂 Anniversary Alert: {$cName}";
                    $notifDetail = mysqli_real_escape_string($con, "Today is {$cName}'s " . ucfirst($type) . "! Wish them on BLF!");
                    $con->query("INSERT INTO notification (`upload_by`, `user_id`, `notification_type`, `notification_title`, `notification_detail`, `notification_push_date`, `date`) 
                                 VALUES ('admin', '$oUid', 'once', '$notifTitle', '$notifDetail', '$dateNow', '$dateNow')");
                }
            }

            header("Location: celebrations.php?msg=broadcast_sent&count=" . $bSentCount . "&name=" . urlencode($cName) . "&type=" . $type . "&group_name=" . urlencode($groupNameTag) . "&filter_group=" . $selectedGroup);
            exit;
        }
    }
}

// ─── Fetch Members Celebrating Today & This Month ───────────────────────────
$todayMonthDay = date('m-d');
$currentMonth  = date('m');

$bdayTodayRes = $con->query("SELECT sno, name, email, mobile, business_name, dob FROM user WHERE status = '1' AND DATE_FORMAT(dob, '%m-%d') = '$todayMonthDay'");
$bdayMonthRes = $con->query("SELECT sno, name, email, mobile, business_name, dob FROM user WHERE status = '1' AND DATE_FORMAT(dob, '%m') = '$currentMonth' AND DATE_FORMAT(dob, '%m-%d') != '$todayMonthDay' ORDER BY DATE_FORMAT(dob, '%d') ASC");

$annivTodayRes = $con->query("SELECT sno, name, email, mobile, business_name, anniversary FROM user WHERE status = '1' AND DATE_FORMAT(anniversary, '%m-%d') = '$todayMonthDay'");
$annivMonthRes = $con->query("SELECT sno, name, email, mobile, business_name, anniversary FROM user WHERE status = '1' AND DATE_FORMAT(anniversary, '%m') = '$currentMonth' AND DATE_FORMAT(anniversary, '%m-%d') != '$todayMonthDay' ORDER BY DATE_FORMAT(anniversary, '%d') ASC");

$groupQueryParam = ($selectedGroup > 0) ? "&group_id={$selectedGroup}" : "";

?>

<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header with Broadcast Target Group Filter -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1"><i class="ri-cake-2-line text-warning me-2"></i>Member Celebrations & Wishes</h3>
                    <p class="text-muted mb-0 fs-13">View member birthdays & anniversaries and trigger 1-click personal greetings (`official@blf.co.in`) & group alerts (`birthday-alerts@blf.co.in` / `anniversary-alerts@blf.co.in`).</p>
                </div>
                <div class="mt-3 mt-md-0 d-flex align-items-center gap-2 bg-light p-2 rounded-3 border">
                    <label class="fw-bold text-dark fs-12 mb-0 ms-1 me-1"><i class="ri-team-line text-success me-1"></i>Broadcast Target:</label>
                    <select onchange="location.href='celebrations.php?filter_group=' + this.value" class="form-select form-select-sm fw-bold border-success-subtle" style="width: 240px; cursor:pointer;">
                        <option value="0" <?php echo ($selectedGroup == 0) ? 'selected' : ''; ?>>🌐 All Active Members (Production)</option>
                        <?php 
                        $g_res = $con->query("SELECT sno, name FROM `group` ORDER BY name ASC");
                        if ($g_res) {
                            while($g = $g_res->fetch_assoc()) {
                                $sel = ($selectedGroup == $g['sno']) ? 'selected' : '';
                                echo '<option value="'.$g['sno'].'" '.$sel.'>📁 '.htmlspecialchars($g['name']).' Only (Testing)</option>';
                            }
                        }
                        ?>
                    </select>
                </div>
            </div>

            <!-- Toast Alert Banners -->
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'personal_sent'): ?>
                <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                    <i class="ri-checkbox-circle-fill me-2 fs-16"></i> <strong>Official Wish Sent!</strong> Personal congratulatory email dispatched to <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> strictly via <strong>official@blf.co.in</strong>.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'personal_failed'): ?>
                <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                    <i class="ri-error-warning-fill me-2 fs-16"></i> <strong>Email Sending Failed!</strong> Could not dispatch email to <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong>.
                    <?php if (!empty($_GET['reason'])): ?>
                        <div class="mt-1 fs-12"><strong>Server Report:</strong> <?php echo htmlspecialchars($_GET['reason']); ?></div>
                    <?php else: ?>
                        <div class="mt-1 fs-12">Please verify that the <code>phpmailer/</code> folder is uploaded to the server.</div>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'broadcast_sent'): ?>
                <div class="alert alert-primary alert-dismissible fade show mb-4" role="alert">
                    <i class="ri-notification-3-fill me-2 fs-16"></i> <strong>Group Broadcast Alert Dispatched!</strong> Celebration alert for <strong><?php echo htmlspecialchars($_GET['name'] ?? ''); ?></strong> sent to <strong><?php echo intval($_GET['count'] ?? 0); ?></strong> members of <strong><?php echo htmlspecialchars($_GET['group_name'] ?? 'Target Group'); ?></strong> via <strong><?php echo ($_GET['type'] === 'birthday') ? 'birthday-alerts@blf.co.in' : 'anniversary-alerts@blf.co.in'; ?></strong> (Celebrating member excluded).
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- ─── TODAY'S CELEBRATIONS SECTION ──────────────────────────────── -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius:12px; overflow:hidden;">
                <div class="card-header bg-gradient-success text-white py-3 px-4" style="background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%);">
                    <h5 class="card-title text-white mb-0 serif-font fw-bold"><i class="ri-gift-line me-2 text-warning"></i>Today's Member Celebrations (<?php echo date('d M Y'); ?>)</h5>
                </div>
                <div class="card-body p-4">
                    <?php if (($bdayTodayRes && $bdayTodayRes->num_rows > 0) || ($annivTodayRes && $annivTodayRes->num_rows > 0)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Member Name</th>
                                        <th>Business Name</th>
                                        <th>Event Type</th>
                                        <th>Date</th>
                                        <th>Email Address</th>
                                        <th class="text-center">Action Triggers</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($bdayTodayRes) while ($bUser = $bdayTodayRes->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($bUser['name']); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($bUser['business_name'] ?: 'BLF Member'); ?></span></td>
                                            <td><span class="badge bg-purple text-white" style="background-color:#7e22ce;">🎂 Birthday Today</span></td>
                                            <td><?php echo date('d M', strtotime($bUser['dob'])); ?></td>
                                            <td><small class="text-muted"><?php echo htmlspecialchars($bUser['email']); ?></small></td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-2">
                                                    <a href="celebrations.php?action=send_personal_wish&user_id=<?php echo $bUser['sno']; ?>&type=birthday&filter_group=<?php echo $selectedGroup; ?>" class="btn btn-sm btn-success d-flex align-items-center gap-1" style="background-color:#004D36; border-color:#004D36;" onclick="return confirm('Send personal birthday wish from official@blf.co.in to <?php echo addslashes($bUser['name']); ?>?');">
                                                        <i class="ri-mail-send-line"></i> <span>Send Official Wish (`official@blf.co.in`)</span>
                                                    </a>
                                                    <a href="celebrations.php?action=send_group_broadcast&user_id=<?php echo $bUser['sno']; ?>&type=birthday<?php echo $groupQueryParam; ?>&filter_group=<?php echo $selectedGroup; ?>" class="btn btn-sm btn-warning d-flex align-items-center gap-1 text-dark fw-bold" onclick="return confirm('Broadcast birthday alert from birthday-alerts@blf.co.in?');">
                                                        <i class="ri-notification-badge-line"></i> <span>Broadcast to Group (`birthday-alerts@blf.co.in`)</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>

                                    <?php if ($annivTodayRes) while ($aUser = $annivTodayRes->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold text-dark"><?php echo htmlspecialchars($aUser['name']); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($aUser['business_name'] ?: 'BLF Member'); ?></span></td>
                                            <td><span class="badge bg-danger text-white" style="background-color:#be123c;">🥂 Anniversary Today</span></td>
                                            <td><?php echo date('d M', strtotime($aUser['anniversary'])); ?></td>
                                            <td><small class="text-muted"><?php echo htmlspecialchars($aUser['email']); ?></small></td>
                                            <td class="text-center">
                                                <div class="d-flex justify-content-center gap-2">
                                                    <a href="celebrations.php?action=send_personal_wish&user_id=<?php echo $aUser['sno']; ?>&type=anniversary&filter_group=<?php echo $selectedGroup; ?>" class="btn btn-sm btn-success d-flex align-items-center gap-1" style="background-color:#004D36; border-color:#004D36;" onclick="return confirm('Send personal anniversary wish from official@blf.co.in to <?php echo addslashes($aUser['name']); ?>?');">
                                                        <i class="ri-mail-send-line"></i> <span>Send Official Wish (`official@blf.co.in`)</span>
                                                    </a>
                                                    <a href="celebrations.php?action=send_group_broadcast&user_id=<?php echo $aUser['sno']; ?>&type=anniversary<?php echo $groupQueryParam; ?>&filter_group=<?php echo $selectedGroup; ?>" class="btn btn-sm btn-danger d-flex align-items-center gap-1 text-white fw-bold" style="background-color:#be123c; border-color:#be123c;" onclick="return confirm('Broadcast anniversary alert from anniversary-alerts@blf.co.in?');">
                                                        <i class="ri-notification-badge-line"></i> <span>Broadcast to Group (`anniversary-alerts@blf.co.in`)</span>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-muted">
                            <i class="ri-calendar-check-line fs-32 d-block mb-2 text-secondary"></i>
                            <p class="mb-0">No member birthdays or anniversaries scheduled for today (<?php echo date('d M Y'); ?>).</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ─── UPCOMING THIS MONTH SECTION ────────────────────────────────── -->
            <div class="row">
                <!-- Birthdays This Month -->
                <div class="col-lg-6 mb-4">
                    <div class="card border-0 shadow-sm h-100" style="border-radius:12px;">
                        <div class="card-header bg-light py-3 px-4 border-bottom">
                            <h6 class="card-title mb-0 fw-bold text-dark"><i class="ri-cake-3-line text-purple me-2"></i>Birthdays This Month (<?php echo date('F Y'); ?>)</h6>
                        </div>
                        <div class="card-body p-0">
                            <?php if ($bdayMonthRes && $bdayMonthRes->num_rows > 0): ?>
                                <div class="list-group list-group-flush">
                                    <?php while ($mBday = $bdayMonthRes->fetch_assoc()): ?>
                                        <div class="list-group-item p-3 d-flex align-items-center justify-content-between">
                                            <div>
                                                <h6 class="mb-1 text-dark fw-bold"><?php echo htmlspecialchars($mBday['name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($mBday['business_name'] ?: 'BLF Member'); ?> | <?php echo htmlspecialchars($mBday['email']); ?></small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-light text-dark border px-2 py-1 mb-1 d-block"><?php echo date('d M', strtotime($mBday['dob'])); ?></span>
                                                <a href="celebrations.php?action=send_personal_wish&user_id=<?php echo $mBday['sno']; ?>&type=birthday&filter_group=<?php echo $selectedGroup; ?>" class="btn btn-xs btn-outline-success fs-11 py-1 px-2" onclick="return confirm('Send early birthday wish email to <?php echo addslashes($mBday['name']); ?>?');">
                                                    Wish Early (`official@blf.co.in`)
                                                </a>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted fs-13">No upcoming birthdays remaining for this month.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Anniversaries This Month -->
                <div class="col-lg-6 mb-4">
                    <div class="card border-0 shadow-sm h-100" style="border-radius:12px;">
                        <div class="card-header bg-light py-3 px-4 border-bottom">
                            <h6 class="card-title mb-0 fw-bold text-dark"><i class="ri-heart-pulse-line text-danger me-2"></i>Anniversaries This Month (<?php echo date('F Y'); ?>)</h6>
                        </div>
                        <div class="card-body p-0">
                            <?php if ($annivMonthRes && $annivMonthRes->num_rows > 0): ?>
                                <div class="list-group list-group-flush">
                                    <?php while ($mAnniv = $annivMonthRes->fetch_assoc()): ?>
                                        <div class="list-group-item p-3 d-flex align-items-center justify-content-between">
                                            <div>
                                                <h6 class="mb-1 text-dark fw-bold"><?php echo htmlspecialchars($mAnniv['name']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($mAnniv['business_name'] ?: 'BLF Member'); ?> | <?php echo htmlspecialchars($mAnniv['email']); ?></small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-light text-dark border px-2 py-1 mb-1 d-block"><?php echo date('d M', strtotime($mAnniv['anniversary'])); ?></span>
                                                <a href="celebrations.php?action=send_personal_wish&user_id=<?php echo $mAnniv['sno']; ?>&type=anniversary&filter_group=<?php echo $selectedGroup; ?>" class="btn btn-xs btn-outline-danger fs-11 py-1 px-2" onclick="return confirm('Send early anniversary wish email to <?php echo addslashes($mAnniv['name']); ?>?');">
                                                    Wish Early (`official@blf.co.in`)
                                                </a>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted fs-13">No upcoming anniversaries remaining for this month.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include('footer.php'); ?>
