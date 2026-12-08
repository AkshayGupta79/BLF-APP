<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include('config.php'); // mysqli connection $con
include_once('mailer.php');
$group_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$blf_csrf = blfGetCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_group_creds' && $group_id > 0) {
    if (empty($_SESSION['admin_token'])) {
        header("Location: login.php");
        exit;
    }
    if (!blfVerifyCsrfToken($_POST['csrf_token'] ?? '')) {
        header("Location: group_detail.php?" . http_build_query(['id' => $group_id, 'cred_msg' => 'failed', 'cred_err' => 'Invalid or expired security token.']));
        exit;
    }
    $bulkMode = (($_POST['bulk_mode'] ?? '') === 'reset_all') ? 'reset_all' : 'safe_unhashed_only';
    $bulkRes = sendBlfCredentialsBulk($con, $group_id, true, $bulkMode);
    $qParams = [
        'id'                  => $group_id,
        'cred_msg'            => 'bulk',
        'cred_sent'           => $bulkRes['sent'],
        'cred_skipped'        => $bulkRes['skipped'],
        'cred_skipped_hashed' => $bulkRes['skipped_hashed'] ?? 0,
        'cred_failed'         => $bulkRes['failed']
    ];
    if (!empty($bulkRes['last_error'])) {
        $qParams['cred_err'] = $bulkRes['last_error'];
    }
    header("Location: group_detail.php?" . http_build_query($qParams));
    exit;
}

// 1. Get Group Details (with prepared statement + direct query fallback)
$group = null;
if ($stmt = $con->prepare("SELECT * FROM `group` WHERE sno = ?")) {
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) $group = $result->fetch_assoc();
    $stmt->close();
}
if (!$group) {
    $res = $con->query("SELECT * FROM `group` WHERE sno = $group_id");
    if ($res) $group = $res->fetch_assoc();
}
if (!$group) {
    die("<div style='font-family:sans-serif; padding:40px; text-align:center;'><h2>Group Not Found</h2><p>No group found with ID: " . htmlspecialchars($group_id) . "</p><a href='group.php'>Back to Groups Directory</a></div>");
}

// 2. Get Posts with user info (safe check)
$posts = [];
if ($stmt = $con->prepare("SELECT gp.*, u.name, u.business_name, u.profile_image FROM `group_post` gp JOIN `user` u ON gp.user_id = u.sno WHERE gp.group_id = ? ORDER BY gp.date DESC")) {
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) $posts[] = $row;
    }
    $stmt->close();
}

// 3. Get comments for each post (safe check)
foreach ($posts as &$post) {
    $post['comments'] = [];
    if (!empty($post['sno'])) {
        $post_sno = intval($post['sno']);
        if ($stmt = $con->prepare("SELECT c.comment, c.date, u.name, u.profile_image FROM group_post_comment c JOIN `user` u ON c.user_id = u.sno WHERE c.group_post_id = ? ORDER BY c.date ASC")) {
            $stmt->bind_param("i", $post_sno);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) $post['comments'][] = $row;
            }
            $stmt->close();
        }
    }
}

// 4. Get joined users with business information (safe check + fallback)
$joined_users = [];
if ($stmt = $con->prepare("SELECT u.sno, u.name, u.business_name, u.business_category, u.profile_image FROM group_join gj JOIN `user` u ON gj.user_id = u.sno WHERE gj.group_id = ? ORDER BY u.name ASC")) {
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) $joined_users[] = $row;
    }
    $stmt->close();
}

if (empty($joined_users)) {
    $res = $con->query("SELECT u.sno, u.name, u.business_name, u.business_category, u.profile_image FROM group_join gj JOIN `user` u ON gj.user_id = u.sno WHERE gj.group_id = $group_id ORDER BY u.name ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) $joined_users[] = $row;
    }
}

$total_joined = count($joined_users);

function userImage($img) {
    if (!empty($img)) {
        if (file_exists("../img/" . $img)) return "../img/" . htmlspecialchars($img);
        if (file_exists("img/" . $img)) return "img/" . htmlspecialchars($img);
        if (strpos($img, 'http') === 0) return htmlspecialchars($img);
    }
    return "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 24 24' fill='%2394a3b8'><path d='M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 4c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm0 14c-2.03 0-3.8-1.03-4.83-2.58.04-1.59 3.22-2.46 4.83-2.46s4.79.87 4.83 2.46C15.8 18.97 14.03 20 12 20z'/></svg>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($group['name']) ?> | Executive Group Hub & Members</title>
    
    <!-- Bootstrap CSS + RemixIcon CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">

    <style>
        body {
            background-color: #F4F7F5 !important;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: #334155;
            margin: 0;
            padding: 0;
        }

        /* BLF Custom Utilities */
        .bg-light-subtle { background-color: #F8FAFC !important; }
        .serif-font { font-family: 'Playfair Display', Georgia, serif; }
        .fs-11 { font-size: 11px !important; }
        .fs-12 { font-size: 12px !important; }
        .fs-13 { font-size: 13px !important; }
        .fs-14 { font-size: 14px !important; }
        .fs-15 { font-size: 15px !important; }
        .fs-16 { font-size: 16px !important; }
        .fs-18 { font-size: 18px !important; }

        /* Top Action Bar */
        .top-nav-bar {
            background: #FFFFFF;
            border-bottom: 1px solid #E2E8E5;
            padding: 12px 32px;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        /* Hero Group Header Card */
        .group-hero-card {
            background: linear-gradient(135deg, #004D36 0%, #0B4F37 100%);
            border-radius: 16px;
            padding: 32px;
            color: #FFFFFF;
            margin-bottom: 24px;
            box-shadow: 0 4px 16px rgba(11,79,55,0.12);
            position: relative;
            overflow: hidden;
        }
        .group-hero-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255,255,255,0.06) 0%, transparent 70%);
            border-radius: 50%;
        }

        .group-avatar {
            width: 88px;
            height: 88px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid rgba(255,255,255,0.85);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        /* Member Card Styles (Professional & Executive Grid Layout) */
        .members-grid-container {
            display: grid !important;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)) !important;
            gap: 16px !important;
        }
        .member-search-item {
            width: 100% !important;
            margin: 0 !important;
            float: none !important;
        }
        .member-card-wrapper {
            background: #FFFFFF;
            border: 1px solid #E2E8E5;
            border-radius: 12px;
            padding: 12px 14px;
            display: flex;
            align-items: center;
            gap: 12px;
            height: 100%;
            transition: all 0.2s ease-in-out;
        }
        .member-card-wrapper:hover {
            border-color: #0B4F37;
            box-shadow: 0 4px 12px rgba(11,79,55,0.08);
            transform: translateY(-1px);
        }
        .member-avatar {
            width: 44px;
            height: 44px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #E2E8E5;
            flex-shrink: 0;
        }
        .member-name {
            font-weight: 600;
            font-size: 14px;
            color: #0f172a;
            line-height: 1.3;
            margin-bottom: 2px;
        }
        .member-business {
            font-size: 12px;
            color: #64748b;
            line-height: 1.2;
        }
        .member-category-badge {
            font-size: 10px;
            font-weight: 600;
            background: #EBF1ED;
            color: #0B4F37;
            padding: 2px 7px;
            border-radius: 10px;
            display: inline-block;
            margin-top: 3px;
        }

        /* Section Container Cards */
        .content-card {
            background: #FFFFFF;
            border: 1px solid #E2E8E5;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            margin-bottom: 24px;
            overflow: hidden;
        }
        .content-card-header {
            background: #F8FAFC;
            padding: 16px 20px;
            border-bottom: 1px solid #E2E8E5;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .content-card-title {
            font-size: 16px;
            font-weight: 700;
            color: #0B4F37;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Forum Post Cards */
        .post-card {
            background: #FFFFFF;
            border: 1px solid #E2E8E5;
            border-radius: 14px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            transition: all 0.2s ease;
        }
        .post-card:hover {
            box-shadow: 0 6px 16px rgba(0,0,0,0.05);
        }
        .post-author-img {
            width: 44px;
            height: 44px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px solid #0B4F37;
        }
        .post-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin-top: 12px;
            margin-bottom: 8px;
        }
        .post-body {
            font-size: 14px;
            color: #334155;
            line-height: 1.6;
        }

        /* Comment Section */
        .comments-container {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #F1F5F9;
        }
        .comment-bubble {
            background: #F8FAFC;
            border: 1px solid #E2E8E5;
            border-radius: 12px;
            padding: 10px 14px;
            margin-bottom: 10px;
        }
        .comment-author-img {
            width: 32px;
            height: 32px;
            object-fit: cover;
            border-radius: 50%;
        }
    </style>
</head>
<body>

    <!-- Sticky Navigation Control Bar -->
    <div class="top-nav-bar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <a href="group.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg> Back to Groups
            </a>
            <h5 class="fw-bold mb-0 text-dark">Group Community & Member Roster</h5>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form method="post" class="d-flex align-items-center gap-2 m-0" onsubmit="return confirm('Send BLF App login credentials & subscription dates privately 1-to-1 via official@blf.co.in to active members in this group?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($blf_csrf) ?>">
                <input type="hidden" name="action" value="send_group_creds">
                <select name="bulk_mode" class="form-select form-select-sm rounded-pill" style="width:auto; max-width:210px; font-size:12px;">
                    <option value="safe_unhashed_only">Safe: Unhashed Only</option>
                    <option value="reset_all">Issue Fresh Passwords to All</option>
                </select>
                <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" style="background-color:#0B4F37; border-color:#0B4F37;">
                    <i class="ri-mail-send-line me-1"></i> Send App Credentials
                </button>
            </form>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill fw-semibold">
                <i class="ri-team-line me-1"></i> <?= $total_joined ?> Active Members
            </span>
        </div>
    </div>

    <div class="container py-4">

        <?php if (isset($_GET['cred_msg']) && $_GET['cred_msg'] === 'failed'): ?>
            <div class="alert alert-danger d-flex align-items-center justify-content-between shadow-sm mb-3" role="alert">
                <div><i class="ri-error-warning-line me-2"></i><strong>Error:</strong> <?= htmlspecialchars($_GET['cred_err'] ?? 'Request blocked.') ?></div>
                <button type="button" class="btn-close" onclick="this.parentElement.remove();" aria-label="Close"></button>
            </div>
        <?php elseif (isset($_GET['cred_msg']) && $_GET['cred_msg'] === 'bulk'): ?>
            <?php
                $bSent          = intval($_GET['cred_sent'] ?? 0);
                $bSkipped       = intval($_GET['cred_skipped'] ?? 0);
                $bSkippedHashed = intval($_GET['cred_skipped_hashed'] ?? 0);
                $bFailed        = intval($_GET['cred_failed'] ?? 0);
                $bClass         = ($bSent > 0 && $bFailed === 0) ? 'alert-success' : (($bSent > 0 || $bSkippedHashed > 0) ? 'alert-warning' : 'alert-danger');
            ?>
            <div class="alert <?= $bClass ?> d-flex align-items-center justify-content-between shadow-sm mb-3" role="alert">
                <div>
                    <i class="ri-mail-send-line me-2"></i>
                    <strong>Group Credentials Dispatch:</strong>
                    Sent privately (1-to-1) to <strong><?= $bSent ?></strong> active member(s) via <code>official@blf.co.in</code>
                    <?php if ($bSkippedHashed > 0): ?> | Skipped (already encrypted): <strong><?= $bSkippedHashed ?></strong><?php endif; ?>
                    <?php if ($bSkipped > 0): ?> | Skipped (invalid email/empty): <strong><?= $bSkipped ?></strong><?php endif; ?>
                    <?php if ($bFailed > 0): ?> | Failed: <strong><?= $bFailed ?></strong> <?php if (!empty($_GET['cred_err'])): ?>(<?= htmlspecialchars($_GET['cred_err']) ?>)<?php endif; ?><?php endif; ?>
                </div>
                <button type="button" class="btn-close" onclick="this.parentElement.remove();" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Hero Group Header Card -->
        <div class="group-hero-card">
            <div class="d-md-flex align-items-center gap-4">
                <img src="<?= htmlspecialchars(userImage($group['profile_image'] ?? '')) ?>" alt="Group Logo" class="group-avatar mb-3 mb-md-0">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h2 class="serif-font fw-bold text-white mb-0"><?= htmlspecialchars($group['name']) ?></h2>
                        <span class="badge bg-white text-dark fw-bold px-3 py-1 fs-12 rounded-pill"><?= htmlspecialchars($group['group_type'] ?: 'Business Network') ?></span>
                    </div>
                    
                    <div class="fs-14 text-white opacity-90 mb-2">
                        <i class="ri-global-line me-1"></i> Language: <?= htmlspecialchars($group['language'] ?: 'English') ?> 
                        <span class="mx-2">|</span> 
                        <i class="ri-calendar-line me-1"></i> Established: <?= htmlspecialchars($group['since_year'] ?: '2025') ?>
                        <span class="mx-2">|</span> 
                        <i class="ri-lock-unlock-line me-1"></i> Access: <?= htmlspecialchars($group['access_type'] ?: 'Public') ?>
                    </div>
                    
                    <?php if (!empty($group['group_description'])) { ?>
                        <p class="fs-13 text-white opacity-75 mb-0" style="max-width: 800px;"><?= htmlspecialchars($group['group_description']) ?></p>
                    <?php } ?>
                </div>
            </div>
        </div>

        <!-- Section 1: Executive Member Directory -->
        <div class="content-card mb-4">
            <div class="content-card-header">
                <h3 class="content-card-title">
                    <i class="ri-user-star-line text-success fs-18"></i>
                    Joined Group Members (<?= $total_joined ?>)
                </h3>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <span class="input-group-text bg-white text-muted border-end-0"><i class="ri-search-line"></i></span>
                        <input type="text" id="searchMembersInput" onkeyup="searchGroupMembers()" class="form-control form-control-sm border-start-0" placeholder="Search members by name...">
                    </div>
                </div>
            </div>
            
            <div class="p-3 bg-light-subtle">
                <div class="members-grid-container" id="membersGridContainer">
                    <?php if (!empty($joined_users)): ?>
                        <?php foreach ($joined_users as $u): 
                            $u_name = htmlspecialchars($u['name'] ?: 'BLF Member');
                            $u_bname = htmlspecialchars($u['business_name'] ?: 'Company Not Listed');
                            $u_cat = htmlspecialchars($u['business_category'] ?: '');
                            $u_img = userImage($u['profile_image']);
                        ?>
                            <div class="col-xl-3 col-lg-4 col-md-6 member-search-item" data-name="<?= strtolower($u_name . ' ' . $u_bname . ' ' . $u_cat) ?>">
                                <div class="member-card-wrapper">
                                    <img src="<?= $u_img ?>" alt="<?= $u_name ?>" class="member-avatar">
                                    <div class="overflow-hidden flex-grow-1">
                                        <div class="member-name text-truncate" title="<?= $u_name ?>"><?= $u_name ?></div>
                                        <div class="member-business text-truncate" title="<?= $u_bname ?>"><?= $u_bname ?></div>
                                        <?php if (!empty($u_cat)): ?>
                                            <span class="member-category-badge text-truncate" style="max-width: 100%;"><?= $u_cat ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-4 text-muted">
                            <i class="ri-user-unfollow-line fs-24 d-block mb-1"></i> No members joined in this group yet.
                        </div>
                    <?php endif; ?>
            </div>
            
            <!-- End of Roster Footer Badge -->
            <div class="text-center py-4 my-2 border-top" style="border-color: #E2E8E5 !important; background: #FFFFFF; border-bottom-left-radius: 16px; border-bottom-right-radius: 16px;">
                <div class="d-inline-flex align-items-center gap-2 px-4 py-2 rounded-pill bg-light border shadow-sm">
                    <i class="ri-checkbox-circle-fill text-success fs-18"></i>
                    <span class="fs-13 fw-semibold text-dark">End of Group Roster • <?= $total_joined ?> Active Members</span>
                </div>
            </div>
        </div>

    </div>

    <!-- Executive Footer -->
    <footer class="mt-5 py-4 bg-white border-top shadow-sm">
        <div class="container">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1 rounded-pill fw-bold fs-11">BLF DIRECTORY</span>
                    <span class="fs-13 text-muted fw-medium">BUSINESS LEADERS FORUM (BLF)</span>
                </div>
                <div class="fs-12 text-muted">
                    Showing all <?= $total_joined ?> verified members of <strong><?= htmlspecialchars($group['name']) ?></strong> chapter
                </div>
            </div>
        </div>
    </footer>

    <!-- Live Filter Search Script for Members -->
    <script>
    function searchGroupMembers() {
        var input = document.getElementById('searchMembersInput');
        var filter = input.value.toLowerCase().trim();
        var items = document.getElementsByClassName('member-search-item');

        for (var i = 0; i < items.length; i++) {
            var searchData = items[i].getAttribute('data-name') || '';
            if (searchData.indexOf(filter) > -1) {
                items[i].style.display = "";
            } else {
                items[i].style.display = "none";
            }
        }
    }
    </script>
</body>
</html>