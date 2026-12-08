<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include('header.php');

if(empty($_SESSION['admin_token']) && empty($_SESSION['ADMINits_ecom_b'])) {
    header('location:login.php'); exit;
}


// ─── Fetch groups for filter dropdown ───────────────────────────────────────
$all_groups_res = $con->query("SELECT sno, name FROM `group` ORDER BY name ASC");
$all_groups = [];
if($all_groups_res) {
    while($g = $all_groups_res->fetch_assoc()) $all_groups[] = $g;
}

// ─── Filter values from GET ──────────────────────────────────────────────────
$sel_group = intval($_GET['group_id'] ?? 0);
$sel_from  = trim($_GET['date_from'] ?? '');
$sel_to    = trim($_GET['date_to']   ?? '');

// ─── Group user IDs ──────────────────────────────────────────────────────────
$g_uids = [];
if($sel_group) {
    $gres = $con->query("SELECT user_id FROM group_join WHERE group_id=$sel_group");
    if($gres) while($gr = $gres->fetch_assoc()) $g_uids[] = intval($gr['user_id']);
}
$g_in = !empty($g_uids) ? implode(',', $g_uids) : '';

// If a group is selected but has NO members — all counts are 0, skip queries
$group_has_no_members = ($sel_group > 0 && empty($g_uids));

if (!function_exists('countQ')) {
function countQ($con, $table, $alias, $col, $g_in, $date_col, $from, $to) {
    $w = "WHERE u.sno IS NOT NULL";
    if($g_in) $w .= " AND $alias.$col IN ($g_in)";
    if($from) $w .= " AND $alias.$date_col >= '".mysqli_real_escape_string($con,$from)."'";
    if($to)   $w .= " AND $alias.$date_col <= '".mysqli_real_escape_string($con,$to)."'";
    $r = $con->query("SELECT COUNT(*) as c FROM `$table` $alias JOIN user u ON $alias.$col = u.sno $w");
    return $r ? intval($r->fetch_assoc()['c']) : 0;
}
}

// P2P count
$p2p_count = 0;
if(!$group_has_no_members) {
    $p2p_where = "WHERE (u1.sno IS NOT NULL OR u2.sno IS NOT NULL)";
    if($g_in) $p2p_where .= " AND (m.user_id IN ($g_in) OR m.with_user_id IN ($g_in))";
    if($sel_from) $p2p_where .= " AND m.meeting_date >= '".mysqli_real_escape_string($con,$sel_from)."'";
    if($sel_to)   $p2p_where .= " AND m.meeting_date <= '".mysqli_real_escape_string($con,$sel_to)."'";
    $p2p_res   = $con->query("SELECT COUNT(*) as c FROM meeting_one_to_one m LEFT JOIN user u1 ON m.user_id = u1.sno LEFT JOIN user u2 ON m.with_user_id = u2.sno $p2p_where");
    $p2p_count = $p2p_res ? intval($p2p_res->fetch_assoc()['c']) : 0;
}

$counts = [
    'referral_given'    => $group_has_no_members ? 0 : countQ($con,'referral','r','user_id',$g_in,'date',$sel_from,$sel_to),
    'referral_received' => $group_has_no_members ? 0 : countQ($con,'referral','r','referral_user_id',$g_in,'date',$sel_from,$sel_to),
    'bac_given'         => $group_has_no_members ? 0 : countQ($con,'thankyou_given','t','user_id',$g_in,'date',$sel_from,$sel_to),
    'bac_received'      => $group_has_no_members ? 0 : countQ($con,'thankyou_given','t','given_user_id',$g_in,'date',$sel_from,$sel_to),
    'feedback_given'    => $group_has_no_members ? 0 : countQ($con,'feedback_testimonial','f','user_id',$g_in,'date',$sel_from,$sel_to),
    'feedback_received' => $group_has_no_members ? 0 : countQ($con,'feedback_testimonial','f','member_id',$g_in,'date',$sel_from,$sel_to),
    'p2p'               => $p2p_count,
];


?>

<!-- ============================================================== -->
<!-- Excel Activity Reports Panel -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">
                        <i class="ri-file-excel-2-line text-success me-2"></i>Excel Activity Reports
                    </h3>
                    <p class="text-muted mb-0 fs-13">Download member activity reports filtered by group and date range. Each report exports as a formatted Excel (.xlsx) file.</p>
                </div>
            </div>

            <!-- ── FILTER BAR ──────────────────────────────────────────── -->
            <div class="blf-card-section mb-4" style="padding: 20px 24px;">
                <form method="GET" action="bulk_reports.php">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold fs-13 text-dark mb-1">
                                <i class="ri-community-line me-1 text-success"></i>Filter by Group
                            </label>
                            <select name="group_id" class="form-select form-select-sm">
                                <option value="0">— All Groups —</option>
                                <?php foreach($all_groups as $g) { ?>
                                    <option value="<?php echo $g['sno']; ?>" <?php echo $sel_group==$g['sno']?'selected':''; ?>>
                                        <?php echo htmlspecialchars($g['name']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold fs-13 text-dark mb-1">
                                <i class="ri-calendar-line me-1 text-success"></i>Date From
                            </label>
                            <input type="date" name="date_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($sel_from); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold fs-13 text-dark mb-1">
                                <i class="ri-calendar-check-line me-1 text-success"></i>Date To
                            </label>
                            <input type="date" name="date_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($sel_to); ?>">
                        </div>
                        <div class="col-md-3 d-flex gap-2 align-items-end">
                            <button type="submit" class="btn btn-success btn-sm px-4" style="background:#0B4F37; border-color:#0B4F37;">
                                <i class="ri-filter-line me-1"></i>Apply Filters
                            </button>
                            <a href="bulk_reports.php" class="btn btn-outline-secondary btn-sm px-3">
                                <i class="ri-refresh-line me-1"></i>Reset
                            </a>
                        </div>
                        <?php if($sel_group || $sel_from || $sel_to) { ?>
                        <div class="col-12 mt-1">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 fs-12 rounded-pill fw-semibold">
                                <i class="ri-filter-3-line me-1"></i>
                                Filters Active:
                                <?php
                                    if($sel_group) foreach($all_groups as $g) if($g['sno']==$sel_group) echo ' Group: '.htmlspecialchars($g['name']).';';
                                    if($sel_from) echo ' From: '.$sel_from.';';
                                    if($sel_to)   echo ' To: '.$sel_to.';';
                                ?>
                            </span>
                        </div>
                        <?php } ?>
                    </div>
                </form>
            </div>

            <!-- ── INFO NOTE ─────────────────────────────────────────────── -->
            <?php if(!$sel_group) { ?>
            <div class="alert border-0 mb-4 d-flex align-items-start gap-3" style="background:rgba(29,78,216,0.06); border-radius:12px; padding:14px 18px;">
                <i class="ri-information-line fs-18 mt-1" style="color:#1d4ed8; flex-shrink:0;"></i>
                <div>
                    <div class="fw-semibold fs-13" style="color:#1d4ed8;">Why do Given &amp; Received show the same count?</div>
                    <div class="text-muted fs-12 mt-1">
                        Without a group filter, every record has both a giver and a receiver — so the total count is always equal for Given &amp; Received.
                        <strong>Select a specific group</strong> to see meaningful differences: e.g. how many referrals Group A members gave vs. how many they received from outside/inside the group.
                        The downloaded Excel files are still <strong>different</strong> — they show data from each perspective with different columns.
                    </div>
                </div>
            </div>
            <?php } ?>

            <!-- ── REPORT CARDS GRID ───────────────────────────────────── -->
            <div class="row g-4">


                <?php
                $report_cards = [
                    [
                        'type'  => 'referral_given',
                        'title' => 'Referrals Given',
                        'desc'  => 'All referrals given by members to others',
                        'icon'  => 'ri-share-forward-2-line',
                        'color' => '#0B4F37',
                        'bg'    => 'rgba(11,79,55,0.08)',
                        'count' => $counts['referral_given'],
                        'label' => 'Referrals Given',
                        'cols'  => 'Member Name, Business, Referred To, Type, Status, Rating, Comment, Date',
                    ],
                    [
                        'type'  => 'referral_received',
                        'title' => 'Referrals Received',
                        'desc'  => 'All referrals received by members from others',
                        'icon'  => 'ri-share-box-line',
                        'color' => '#1a6b4a',
                        'bg'    => 'rgba(26,107,74,0.08)',
                        'count' => $counts['referral_received'],
                        'label' => 'Referrals Received',
                        'cols'  => 'Member Name, Business, Referred By, Type, Status, Rating, Date',
                    ],
                    [
                        'type'  => 'bac_given',
                        'title' => 'BAC Given',
                        'desc'  => 'Business amount / closed business given by members',
                        'icon'  => 'ri-hand-coin-line',
                        'color' => '#1d4ed8',
                        'bg'    => 'rgba(29,78,216,0.08)',
                        'count' => $counts['bac_given'],
                        'label' => 'BAC Entries Given',
                        'cols'  => 'Member Name, Given To, Amount (Rs), Category, Type, Description, Date',
                    ],
                    [
                        'type'  => 'bac_received',
                        'title' => 'BAC Received',
                        'desc'  => 'Business amount / closed business received by members',
                        'icon'  => 'ri-money-rupee-circle-line',
                        'color' => '#7c3aed',
                        'bg'    => 'rgba(124,58,237,0.08)',
                        'count' => $counts['bac_received'],
                        'label' => 'BAC Entries Received',
                        'cols'  => 'Member Name, Given By, Amount (Rs), Category, Type, Date',
                    ],
                    [
                        'type'  => 'feedback_given',
                        'title' => 'Feedback Given',
                        'desc'  => 'Testimonials / feedback written by members',
                        'icon'  => 'ri-star-line',
                        'color' => '#b45309',
                        'bg'    => 'rgba(180,83,9,0.08)',
                        'count' => $counts['feedback_given'],
                        'label' => 'Feedback Entries Given',
                        'cols'  => 'Member Name, Given To, Message, Date',
                    ],
                    [
                        'type'  => 'feedback_received',
                        'title' => 'Feedback Received',
                        'desc'  => 'Testimonials / feedback received by members',
                        'icon'  => 'ri-star-smile-line',
                        'color' => '#d97706',
                        'bg'    => 'rgba(217,119,6,0.08)',
                        'count' => $counts['feedback_received'],
                        'label' => 'Feedback Entries Received',
                        'cols'  => 'Member Name, Given By, Message, Date',
                    ],
                    [
                        'type'  => 'p2p',
                        'title' => 'P2P Meetings',
                        'desc'  => 'One-to-one meetings between members',
                        'icon'  => 'ri-team-line',
                        'color' => '#0e7490',
                        'bg'    => 'rgba(14,116,144,0.08)',
                        'count' => $counts['p2p'],
                        'label' => 'P2P Meetings',
                        'cols'  => 'Member Name, Met With, Initiated By, Location, Meeting Date, Agenda, Summary',
                    ],
                ];

                foreach($report_cards as $card) { ?>

                <div class="col-xl-4 col-md-6">
                    <div class="card border-0 shadow-sm h-100" style="border-radius:14px; overflow:hidden;">
                        <div style="height:5px; background:<?php echo $card['color']; ?>;"></div>
                        <div class="card-body p-4">
                            <div class="d-flex align-items-start gap-3 mb-3">
                                <div style="width:48px;height:48px;border-radius:12px;background:<?php echo $card['bg']; ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                    <i class="<?php echo $card['icon']; ?>" style="font-size:22px;color:<?php echo $card['color']; ?>;"></i>
                                </div>
                                <div>
                                    <div class="fw-bold fs-15 text-dark"><?php echo $card['title']; ?></div>
                                    <div class="text-muted fs-12"><?php echo $card['desc']; ?></div>
                                </div>
                            </div>

                            <!-- Count -->
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="fw-bold" style="font-size:30px;color:<?php echo $card['color']; ?>;line-height:1;">
                                    <?php echo number_format($card['count']); ?>
                                </span>
                                <span class="text-muted fs-12 lh-sm">
                                    <?php echo $card['label']; ?><br>
                                    <?php echo ($sel_group||$sel_from||$sel_to)
                                        ? '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 rounded-pill" style="font-size:10px;">Filtered</span>'
                                        : '<span class="text-muted" style="font-size:11px;">All Records</span>'; ?>
                                </span>
                            </div>

                            <!-- Columns preview -->
                            <div class="mb-3 p-2 rounded-2" style="background:#f8f9fa;">
                                <div class="text-muted fw-semibold mb-1" style="font-size:10px;">EXCEL COLUMNS:</div>
                                <div class="text-muted" style="font-size:11px;"><?php echo $card['cols']; ?></div>
                            </div>

                            <!-- Download form → bulk_download.php (no HTML output conflict) -->
                            <form method="POST" action="bulk_download.php">
                                <input type="hidden" name="download_report" value="1">
                                <input type="hidden" name="report_type"    value="<?php echo $card['type']; ?>">
                                <input type="hidden" name="group_id"       value="<?php echo $sel_group; ?>">
                                <input type="hidden" name="date_from"      value="<?php echo htmlspecialchars($sel_from); ?>">
                                <input type="hidden" name="date_to"        value="<?php echo htmlspecialchars($sel_to); ?>">
                                <button type="submit" class="btn btn-sm w-100 fw-semibold" style="background:<?php echo $card['color']; ?>;color:#fff;border-radius:8px;padding:9px;">
                                    <i class="ri-download-2-line me-2"></i>Download Excel
                                    <?php if($card['count'] > 0) { ?>
                                        <span class="ms-1 badge bg-white" style="color:<?php echo $card['color']; ?>;font-size:10px;">
                                            <?php echo number_format($card['count']); ?> rows
                                        </span>
                                    <?php } ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <?php } ?>

            </div><!-- end row -->

        </div><!-- end container-fluid -->
    </div><!-- end page-content -->

<?php include('footer.php'); ?>
