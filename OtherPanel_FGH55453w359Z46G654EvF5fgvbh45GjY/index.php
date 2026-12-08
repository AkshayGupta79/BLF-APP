<?php 
include('header.php'); 

// Fetch Metrics Counts
$q_users = mysqli_query($con, "SELECT sno FROM `user`");
$total_users = mysqli_num_rows($q_users);

$q_visitors = mysqli_query($con, "SELECT sno FROM `visitor`");
$total_visitors = mysqli_num_rows($q_visitors);

$q_joins = mysqli_query($con, "SELECT sno, status FROM `join`");
$total_joins = mysqli_num_rows($q_joins);

$q_pending_joins = mysqli_query($con, "SELECT sno FROM `join` WHERE status = '0'");
$pending_joins = mysqli_num_rows($q_pending_joins);

$q_groups = mysqli_query($con, "SELECT sno FROM `group`");
$total_groups = mysqli_num_rows($q_groups);

$q_events = mysqli_query($con, "SELECT sno FROM `admin_event_create`");
$total_events = mysqli_num_rows($q_events);

$q_support = mysqli_query($con, "SELECT sno FROM `support`");
$total_support = mysqli_num_rows($q_support);

// Category Color Helper Function
function getCategoryBadgeClass($category) {
    $cat = strtolower(trim($category));
    if (strpos($cat, 'human') !== false || strpos($cat, 'hr') !== false) return 'badge-cat-blue';
    if (strpos($cat, 'real estate') !== false || strpos($cat, 'construction') !== false) return 'badge-cat-orange';
    if (strpos($cat, 'clothing') !== false || strpos($cat, 'textile') !== false) return 'badge-cat-purple';
    if (strpos($cat, 'auto') !== false || strpos($cat, 'vehicle') !== false) return 'badge-cat-green';
    if (strpos($cat, 'interior') !== false || strpos($cat, 'design') !== false) return 'badge-cat-pink';
    return 'badge-cat-blue';
}
?>

<!-- ============================================================== -->
<!-- Main Content Area -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Welcome Hero Banner -->
            <div class="welcome-hero-banner d-md-flex align-items-center justify-content-between">
                <div>
                    <h2 class="welcome-title">Welcome back, <?php echo htmlspecialchars($u_name); ?>!</h2>
                    <p class="welcome-sub">Control the dynamic content and view user applications for the Business Leaders Forum website.</p>
                </div>
                <div class="mt-3 mt-md-0">
                    <div class="server-time-badge d-flex align-items-center gap-2">
                        <span>📅 <?php echo date('l, F j, Y'); ?></span>
                        <span class="opacity-50">|</span>
                        <span>⏰ Server Time: <?php echo date('h:i A'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Top Metric Cards Grid -->
            <div class="row g-3 mb-4">
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="blf-metric-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="metric-number"><?php echo $total_joins; ?></div>
                            <div class="metric-label">JOIN BLF SUBMISSIONS</div>
                            <?php if ($pending_joins > 0) { ?>
                                <div class="mt-2"><span class="badge-pending"><?php echo $pending_joins; ?> PENDING</span></div>
                            <?php } ?>
                        </div>
                        <div class="metric-icon-box metric-icon-blue">
                            <i class="ri-mail-open-line"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="blf-metric-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="metric-number"><?php echo $total_visitors; ?></div>
                            <div class="metric-label">VISITOR PASS SUBMISSIONS</div>
                        </div>
                        <div class="metric-icon-box metric-icon-red">
                            <i class="ri-ticket-line"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="blf-metric-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="metric-number"><?php echo $total_users; ?></div>
                            <div class="metric-label">MEMBERS DIRECTORY</div>
                        </div>
                        <div class="metric-icon-box metric-icon-green">
                            <i class="ri-user-star-line"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="blf-metric-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="metric-number"><?php echo $total_groups; ?></div>
                            <div class="metric-label">TOTAL GROUPS</div>
                        </div>
                        <div class="metric-icon-box metric-icon-teal">
                            <i class="ri-community-line"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="blf-metric-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="metric-number"><?php echo $total_events; ?></div>
                            <div class="metric-label">TOTAL EVENTS</div>
                        </div>
                        <div class="metric-icon-box metric-icon-purple">
                            <i class="ri-calendar-event-line"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="blf-metric-card d-flex align-items-center justify-content-between">
                        <div>
                            <div class="metric-number"><?php echo $total_support; ?></div>
                            <div class="metric-label">SUPPORT ENQUIRIES</div>
                        </div>
                        <div class="metric-icon-box metric-icon-amber">
                            <i class="ri-customer-service-2-line"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Two Column Dashboard Body Grid -->
            <div class="row g-4">
                <!-- Left Column (2/3 width) -->
                <div class="col-xl-8">
                    <!-- Recent Join Applications Table Card -->
                    <div class="blf-card-section">
                        <div class="blf-card-header">
                            <h3 class="blf-card-title">
                                <span>🎏</span> Recent Join Applications
                            </h3>
                            <a href="join.php" class="btn-view-all">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="blf-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Business Name</th>
                                        <th>Submitted</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $recent_joins = mysqli_query($con, "SELECT * FROM `join` ORDER BY sno DESC LIMIT 5");
                                    if (mysqli_num_rows($recent_joins) > 0) {
                                        while ($r_join = mysqli_fetch_array($recent_joins)) {
                                            $cat_badge = getCategoryBadgeClass($r_join['business_category']);
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($r_join['name'] ?: 'N/A'); ?></td>
                                        <td>
                                            <?php if ($r_join['business_category']) { ?>
                                                <span class="badge-category <?php echo $cat_badge; ?>">
                                                    <?php echo htmlspecialchars($r_join['business_category']); ?>
                                                </span>
                                            <?php } else { ?>
                                                <span class="text-muted fs-12">N/A</span>
                                            <?php } ?>
                                        </td>
                                        <td class="text-muted"><?php echo htmlspecialchars($r_join['business_name'] ?: 'N/A'); ?></td>
                                        <td class="text-muted fs-12"><?php echo htmlspecialchars($r_join['date']); ?></td>
                                        <td>
                                            <a href="join.php" class="btn-details">View Details</a>
                                        </td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                    ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No recent join applications found.</td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Recent Visitor Pass Registrations Table Card -->
                    <div class="blf-card-section">
                        <div class="blf-card-header">
                            <h3 class="blf-card-title">
                                <span>🎟️</span> Recent Visitor Pass Registrations
                            </h3>
                            <a href="visitor.php" class="btn-view-all">View All</a>
                        </div>
                        <div class="table-responsive">
                            <table class="blf-table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Mobile</th>
                                        <th>Business Name</th>
                                        <th>Date</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $recent_visitors = mysqli_query($con, "SELECT * FROM `visitor` ORDER BY sno DESC LIMIT 5");
                                    if (mysqli_num_rows($recent_visitors) > 0) {
                                        while ($r_vis = mysqli_fetch_array($recent_visitors)) {
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?php echo htmlspecialchars($r_vis['name'] ?: 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($r_vis['mobile'] ?: 'N/A'); ?></td>
                                        <td class="text-muted"><?php echo htmlspecialchars($r_vis['business_name'] ?: 'N/A'); ?></td>
                                        <td class="text-muted fs-12"><?php echo htmlspecialchars($r_vis['date']); ?></td>
                                        <td>
                                            <a href="visitor.php" class="btn-details">View Details</a>
                                        </td>
                                    </tr>
                                    <?php 
                                        }
                                    } else {
                                    ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No recent visitor pass registrations.</td>
                                    </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Right Column (1/3 width) -->
                <div class="col-xl-4">
                    <!-- Quick Editor Links -->
                    <div class="blf-card-section">
                        <div class="blf-card-header">
                            <h3 class="blf-card-title">
                                <span class="text-warning">⚡</span> Quick Editor Links
                            </h3>
                        </div>
                        <div class="quick-editor-grid">
                            <a href="user.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">👥</div>
                                <div class="quick-editor-label">Members Directory</div>
                            </a>

                            <a href="join.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">🎏</div>
                                <div class="quick-editor-label">Join Requests</div>
                            </a>

                            <a href="visitor.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">🎟️</div>
                                <div class="quick-editor-label">Visitor Passes</div>
                            </a>

                            <a href="group.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">🏢</div>
                                <div class="quick-editor-label">Manage Groups</div>
                            </a>

                            <a href="event.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">📅</div>
                                <div class="quick-editor-label">Manage Events</div>
                            </a>

                            <a href="support.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">💬</div>
                                <div class="quick-editor-label">Support Enquiries</div>
                            </a>

                            <a href="join_history.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">📜</div>
                                <div class="quick-editor-label">Join History</div>
                            </a>

                            <a href="profile.php" class="quick-editor-tile">
                                <div class="quick-editor-icon">⚙️</div>
                                <div class="quick-editor-label">Settings & Profile</div>
                            </a>

                            <a href="logout.php" class="quick-editor-tile text-danger">
                                <div class="quick-editor-icon">🚪</div>
                                <div class="quick-editor-label text-danger">Logout</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <!-- container-fluid -->
    </div>
    <!-- End Page-content -->

    <?php include('footer.php'); ?>
</div>