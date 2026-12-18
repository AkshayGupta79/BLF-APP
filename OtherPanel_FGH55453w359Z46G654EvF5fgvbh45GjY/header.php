<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include("config.php");
include_once("mailer.php");

/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['OTHER_token'])) {
    header('Location: login.php');
    exit;
}


/*
|--------------------------------------------------------------------------
| BASIC SETTINGS
|--------------------------------------------------------------------------
*/
$api_url = defined('API_BASE_URL') ? API_BASE_URL : '';

$admin_token = !empty($_SESSION['OTHER_token'])
    ? $_SESSION['OTHER_token']
    : '';

$current_page = basename($_SERVER['SCRIPT_NAME']);


/*
|--------------------------------------------------------------------------
| CURRENT ADMIN ID / EMAIL
|--------------------------------------------------------------------------
*/
$u_user_id = intval($_SESSION['OTHER_id'] ?? 0);
$admin_email = trim($_SESSION['OTHERits_ecom_b'] ?? '');

$u_name = $_SESSION['OTHER_name'] ?? 'Admin';
$u_role_login = '';
$u_password = '';
$u_profile_image = '';
$u_upi_scanner = '';


/*
|--------------------------------------------------------------------------
| FETCH CURRENT ADMIN
|--------------------------------------------------------------------------
|
| IMPORTANT:
| Previous query had:
|
| WHERE role_login!='admin_PAPA_23_HJ'
| AND sno='$u_user_id'
| OR email='$admin_email'
|
| Due to SQL AND/OR precedence, that could return the wrong admin.
|
| Now ID/email are checked safely.
|
|--------------------------------------------------------------------------
*/

$admin_data = false;

/*
| First preference: session admin ID
*/
if ($u_user_id > 0) {

    $stmt_admin = $con->prepare("
        SELECT *
        FROM `admin`
        WHERE sno = ?
        LIMIT 1
    ");

    if ($stmt_admin) {

        $stmt_admin->bind_param("i", $u_user_id);
        $stmt_admin->execute();

        $admin_result = $stmt_admin->get_result();

        if ($admin_result && $admin_result->num_rows > 0) {
            $admin_data = $admin_result->fetch_assoc();
        }

        $stmt_admin->close();
    }
}


/*
| If ID was not found, try email
*/
if (!$admin_data && $admin_email !== '') {

    $stmt_admin = $con->prepare("
        SELECT *
        FROM `admin`
        WHERE email = ?
        LIMIT 1
    ");

    if ($stmt_admin) {

        $stmt_admin->bind_param("s", $admin_email);
        $stmt_admin->execute();

        $admin_result = $stmt_admin->get_result();

        if ($admin_result && $admin_result->num_rows > 0) {
            $admin_data = $admin_result->fetch_assoc();
        }

        $stmt_admin->close();
    }
}


/*
|--------------------------------------------------------------------------
| ADMIN DATA
|--------------------------------------------------------------------------
*/
if ($admin_data) {

    $u_user_id = intval($admin_data['sno'] ?? 0);

    $u_role_login = trim($admin_data['role_login'] ?? '');

    $u_name = $admin_data['name'] ?? 'Admin';

    $u_password = $admin_data['password'] ?? '';

    $u_profile_image = $admin_data['profile_image'] ?? '';

    $u_upi_scanner = $admin_data['upi_scanner'] ?? '';
}


/*
|--------------------------------------------------------------------------
| ROLE PERMISSION PROCESSING
|--------------------------------------------------------------------------
|
| Database examples:
|
| user
| event
| group
| user,event
| user,event,group
|
|--------------------------------------------------------------------------
*/

$admin_roles = [];

if ($u_role_login !== '') {

    $admin_roles = explode(',', $u_role_login);

    $admin_roles = array_map('trim', $admin_roles);

    $admin_roles = array_filter($admin_roles);

    $admin_roles = array_unique($admin_roles);
}


/*
|--------------------------------------------------------------------------
| SUPER ADMIN
|--------------------------------------------------------------------------
|
| admin_PAPA_23_HJ = FULL ACCESS
|
|--------------------------------------------------------------------------
*/

$is_super_admin = false;

foreach ($admin_roles as $role) {

    if ($role === 'admin_PAPA_23_HJ') {
        $is_super_admin = true;
        break;
    }
}


/*
|--------------------------------------------------------------------------
| PERMISSION HELPER
|--------------------------------------------------------------------------
*/

function hasAdminRole($role)
{
    global $admin_roles, $is_super_admin;

    if ($is_super_admin) {
        return true;
    }

    return in_array($role, $admin_roles, true);
}


/*
|--------------------------------------------------------------------------
| PAGE PERMISSION MAP
|--------------------------------------------------------------------------
|
| Agar koi page is list mein hai to us page ko open karne ke liye
| specified role required hoga.
|
|--------------------------------------------------------------------------
*/

$page_permissions = [

    /*
    |--------------------------------------------------------------------------
    | USER MODULE
    |--------------------------------------------------------------------------
    */
    'user.php'        => 'user',
    'user_detail.php' => 'user',
    'user_edit.php'   => 'user',

    /*
    |--------------------------------------------------------------------------
    | EVENT MODULE
    |--------------------------------------------------------------------------
    */
    'event.php'       => 'event',
    'event_user.php'  => 'event',
    'event_detail.php'=> 'event',
    'event_excel.php' => 'event',

    /*
    |--------------------------------------------------------------------------
    | GROUP MODULE
    |--------------------------------------------------------------------------
    */
    'group.php'        => 'group',
    'group_detail.php' => 'group',

];


/*
|--------------------------------------------------------------------------
| CURRENT PAGE ACCESS CHECK
|--------------------------------------------------------------------------
|
| This is the REAL security check.
|
| Sidebar hide hone ke alawa direct URL access bhi block hoga.
|
|--------------------------------------------------------------------------
*/

if (!$is_super_admin && isset($page_permissions[$current_page])) {

    $required_role = $page_permissions[$current_page];

    if (!hasAdminRole($required_role)) {

        /*
        | Agar permission nahi hai to dashboard par bhej do.
        */
        header('Location: index.php?msg=no_permission');
        exit;
    }
}


/*
|--------------------------------------------------------------------------
| OPTIONAL MODULE PERMISSION VARIABLES
|--------------------------------------------------------------------------
*/

$can_user  = hasAdminRole('user');
$can_event = hasAdminRole('event');
$can_group = hasAdminRole('group');


/*
|--------------------------------------------------------------------------
| PROFILE / SUBSCRIPTION
|--------------------------------------------------------------------------
*/

require_once 'subscription_check.php';

?>
<!doctype html>

<html
    lang="en"
    data-layout="vertical"
    data-topbar="light"
    data-sidebar="dark"
    data-sidebar-size="lg"
    data-sidebar-image="none"
    data-preloader="disable"
    data-theme="default"
    data-theme-colors="default"
>

<head>

    <meta charset="utf-8" />

    <title>OtherPanel | Dashboard</title>

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        content="OtherPanel | Dashboard"
        name="description"
    />

    <!-- DataTables -->
    <link
        rel="stylesheet"
        href="assets/css/vendor/dataTables.bootstrap5.min.css"
    />

    <link
        rel="stylesheet"
        href="assets/css/vendor/responsive.bootstrap.min.css"
    />

    <link
        rel="stylesheet"
        href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css"
    >

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css"
        integrity="sha512-Evv84Mr4qVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer"
    />

    <!-- Layout -->
    <script src="assets/js/layout.js"></script>

    <!-- Bootstrap -->
    <link
        href="assets/css/bootstrap.min.css"
        rel="stylesheet"
        type="text/css"
    />

    <!-- Icons -->
    <link
        href="assets/css/icons.min.css"
        rel="stylesheet"
        type="text/css"
    />

    <!-- App -->
    <link
        href="assets/css/app.min.css"
        rel="stylesheet"
        type="text/css"
    />

    <link
        href="assets/css/custom.min.css"
        rel="stylesheet"
        type="text/css"
    />

    <link
        href="assets/css/blf-theme.css?v=<?php echo time(); ?>"
        rel="stylesheet"
        type="text/css"
    />

    <!-- CKEditor -->
    <script src="ckeditor/ckeditor.js"></script>

</head>

<body>

<div id="layout-wrapper">


    <!-- ========================================================= -->
    <!-- TOP HEADER -->
    <!-- ========================================================= -->

    <header id="page-topbar">

        <div class="layout-width">

            <div class="navbar-header">

                <div class="d-flex">

                    <!-- LOGO -->

                    <div class="navbar-brand-box horizontal-logo">

                        <a
                            href="index.php"
                            class="logo logo-dark"
                        >

                            <span class="logo-sm">

                                <img
                                    src="assets/images/logo-sm.png"
                                    alt=""
                                    height="22"
                                >

                            </span>

                            <span class="logo-lg">

                                <img
                                    src="assets/images/logo-dark.png"
                                    alt=""
                                    height="17"
                                >

                            </span>

                        </a>


                        <a
                            href="index.php"
                            class="logo logo-light"
                        >

                            <span class="logo-sm">

                                <img
                                    src="assets/images/logo-sm.png"
                                    alt=""
                                    height="22"
                                >

                            </span>

                            <span class="logo-lg">

                                <img
                                    src="assets/images/logo-light.png"
                                    alt=""
                                    height="17"
                                >

                            </span>

                        </a>

                    </div>


                    <!-- MOBILE MENU -->

                    <button
                        type="button"
                        class="btn btn-sm px-3 fs-16 header-item vertical-menu-btn topnav-hamburger shadow-none"
                        id="topnav-hamburger-icon"
                    >

                        <span class="hamburger-icon">
                            <span></span>
                            <span></span>
                            <span></span>
                        </span>

                    </button>

                </div>


                <!-- USER PROFILE -->

                <div class="d-flex align-items-center">

                    <div class="dropdown ms-sm-3 header-item topbar-user">

                        <button
                            type="button"
                            class="btn shadow-none"
                            id="page-header-user-dropdown"
                            data-bs-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                        >

                            <span class="d-flex align-items-center">

                                <img
                                    class="rounded-circle header-profile-user"
                                    src="<?php
                                    echo (
                                        !empty($u_profile_image)
                                        && file_exists('../img/' . $u_profile_image)
                                    )
                                    ?
                                    '../img/' . htmlspecialchars($u_profile_image)
                                    :
                                    'assets/images/users/avatar-1.jpg';
                                    ?>"
                                    alt="Header Avatar"
                                >

                                <span class="text-start ms-xl-2">

                                    <span class="d-none d-xl-inline-block ms-1 fw-medium user-name-text">
                                        <?php echo htmlspecialchars($u_name ?: 'OtherPanel'); ?>
                                    </span>

                                    <span class="d-none d-xl-block ms-1 fs-12 user-name-sub-text">
                                        <?php
                                        echo $is_super_admin
                                            ? 'Super Administrator'
                                            : 'Administrator';
                                        ?>
                                    </span>

                                </span>

                            </span>

                        </button>


                        <div class="dropdown-menu dropdown-menu-end">

                            <h6 class="dropdown-header">
                                Welcome <?php echo htmlspecialchars($u_name ?: 'Admin'); ?>!
                            </h6>

                            <a
                                class="dropdown-link"
                                href="profile.php"
                            >

                                <i class="ri-user-line text-muted fs-16 align-middle me-1"></i>

                                Profile

                            </a>


                            <a
                                class="dropdown-link"
                                href="logout.php"
                            >

                                <i class="ri-logout-box-line text-muted fs-16 align-middle me-1"></i>

                                Logout

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </header>


    <!-- ========================================================= -->
    <!-- LEFT SIDEBAR -->
    <!-- ========================================================= -->

    <div class="app-menu navbar-menu">


        <!-- LOGO -->

        <div class="navbar-brand-box">

            <a
                href="index.php"
                class="logo logo-dark"
            >

                <span class="logo-sm">

                    <img
                        src="assets/images/logo-sm.png"
                        alt=""
                        height="22"
                    >

                </span>

                <span class="logo-lg">

                    <h3
                        style="color:white;margin-top:20px;"
                    >
                        OtherPanel
                    </h3>

                </span>

            </a>


            <a
                href="index.php"
                class="logo logo-light"
            >

                <span class="logo-sm">

                    <img
                        src="assets/images/logo-sm.png"
                        alt=""
                        height="22"
                    >

                </span>

                <span class="logo-lg">

                    <h3
                        style="color:white;margin-top:20px;"
                    >
                        OtherPanel
                    </h3>

                </span>

            </a>


            <button
                type="button"
                class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover"
                id="vertical-hover"
            >

                <i class="ri-record-circle-line"></i>

            </button>

        </div>


        <!-- SIDEBAR SCROLL -->

        <div id="scrollbar">

            <div class="container-fluid">

                <div id="two-column-menu"></div>


                <ul
                    class="navbar-nav"
                    id="navbar-nav"
                >


                    <!-- ================================================= -->
                    <!-- MAIN -->
                    <!-- ================================================= -->

                    <li class="menu-title">

                        <span>MAIN</span>

                    </li>


                    <!-- DASHBOARD -->

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo (
                                $current_page == 'index.php'
                                || $current_page == 'index'
                            )
                            ? 'active'
                            : '';
                            ?>"
                            href="index.php"
                        >

                            <i class="ri-dashboard-3-line"></i>

                            <span>Dashboard</span>

                        </a>

                    </li>


                    <!-- ================================================= -->
                    <!-- MANAGEMENT -->
                    <!-- ================================================= -->

                    <li class="menu-title">

                        <span>MANAGEMENT</span>

                    </li>


                    <!-- ================================================= -->
                    <!-- JOIN -->
                    <!-- ================================================= -->

                    <?php if ($is_super_admin || $can_user): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo (
                                $current_page == 'join.php'
                                || $current_page == 'join_history.php'
                            )
                            ? 'active'
                            : '';
                            ?>"
                            href="#sidebarAuthHOME"
                            data-bs-toggle="collapse"
                            role="button"
                            aria-expanded="<?php
                            echo (
                                $current_page == 'join.php'
                                || $current_page == 'join_history.php'
                            )
                            ? 'true'
                            : 'false';
                            ?>"
                            aria-controls="sidebarAuthHOME"
                        >

                            <i class="ri-user-add-line"></i>

                            <span>Manage Join</span>

                        </a>


                        <div
                            class="collapse menu-dropdown <?php
                            echo (
                                $current_page == 'join.php'
                                || $current_page == 'join_history.php'
                            )
                            ? 'show'
                            : '';
                            ?>"
                            id="sidebarAuthHOME"
                        >

                            <ul class="nav nav-sm flex-column">

                                <li class="nav-item">

                                    <a
                                        href="join.php"
                                        class="nav-link <?php
                                        echo $current_page == 'join.php'
                                            ? 'active'
                                            : '';
                                        ?>"
                                    >
                                        Join Requests
                                    </a>

                                </li>


                                <li class="nav-item">

                                    <a
                                        href="join_history.php"
                                        class="nav-link <?php
                                        echo $current_page == 'join_history.php'
                                            ? 'active'
                                            : '';
                                        ?>"
                                    >
                                        Join History
                                    </a>

                                </li>

                            </ul>

                        </div>

                    </li>

                    <?php endif; ?>


                    <!-- ================================================= -->
                    <!-- VISITORS -->
                    <!-- ================================================= -->

                    <?php if ($is_super_admin || $can_user): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo $current_page == 'visitor.php'
                                ? 'active'
                                : '';
                            ?>"
                            href="visitor.php"
                        >

                            <i class="ri-user-shared-line"></i>

                            <span>Manage Visitors</span>

                        </a>

                    </li>

                    <?php endif; ?>


                    <!-- ================================================= -->
                    <!-- USERS -->
                    <!-- ================================================= -->

                    <?php if ($is_super_admin || $can_user): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo (
                                $current_page == 'user.php'
                                || $current_page == 'user_detail.php'
                                || $current_page == 'user_edit.php'
                            )
                            ? 'active'
                            : '';
                            ?>"
                            href="user.php"
                        >

                            <i class="ri-team-line"></i>

                            <span>Manage Users</span>

                        </a>

                    </li>

                    <?php endif; ?>


                    <!-- ================================================= -->
                    <!-- EVENTS -->
                    <!-- ================================================= -->

                    <?php if ($is_super_admin || $can_event): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo (
                                $current_page == 'event.php'
                                || $current_page == 'event_user.php'
                                || $current_page == 'event_detail.php'
                                || $current_page == 'event_excel.php'
                            )
                            ? 'active'
                            : '';
                            ?>"
                            href="event.php"
                        >

                            <i class="ri-calendar-event-line"></i>

                            <span>Manage Events</span>

                        </a>

                    </li>

                    <?php endif; ?>


                    <!-- ================================================= -->
                    <!-- CELEBRATIONS -->
                    <!-- ================================================= -->

                    <?php if ($is_super_admin || $can_user): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo $current_page == 'celebrations.php'
                                ? 'active'
                                : '';
                            ?>"
                            href="celebrations.php"
                        >

                            <i
                                class="ri-cake-2-line"
                                style="color:#d97706;"
                            ></i>

                            <span>Celebrations & Wishes</span>

                        </a>

                    </li>

                    <?php endif; ?>


                    <!-- ================================================= -->
                    <!-- GROUP -->
                    <!-- ================================================= -->

                    <?php if ($is_super_admin || $can_group): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo (
                                $current_page == 'group.php'
                                || $current_page == 'group_detail.php'
                            )
                            ? 'active'
                            : '';
                            ?>"
                            href="group.php"
                        >

                            <i class="ri-community-line"></i>

                            <span>Manage Groups</span>

                        </a>

                    </li>

                    <?php endif; ?>


                    <!-- ================================================= -->
                    <!-- REPORTS -->
                    <!-- ================================================= -->

                    <?php if ($is_super_admin || $can_user || $can_event || $can_group): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo $current_page == 'bulk_reports.php'
                                ? 'active'
                                : '';
                            ?>"
                            href="bulk_reports.php"
                        >

                            <i
                                class="ri-file-excel-2-line"
                                style="color:#16a34a;"
                            ></i>

                            <span>Excel Activity Reports</span>

                        </a>

                    </li>

                    <?php endif; ?>


                    <!-- ================================================= -->
                    <!-- OTHERS -->
                    <!-- ================================================= -->

                    <li class="menu-title">

                        <span>OTHERS</span>

                    </li>


                    <!-- SUPPORT -->

                    <?php if ($is_super_admin): ?>

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo $current_page == 'support.php'
                                ? 'active'
                                : '';
                            ?>"
                            href="support.php"
                        >

                            <i class="ri-questionnaire-line"></i>

                            <span>Support Enquiries</span>

                        </a>

                    </li>

                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page == 'mail_logs.php' ? 'active' : ''; ?>" href="mail_logs.php">
                            <i class="ri-mail-send-line"></i>
                            <span>Mail Logs</span>
                        </a>
                    </li>

                    <?php endif; ?>

                    <!-- PROFILE -->

                    <li class="nav-item">

                        <a
                            class="nav-link <?php
                            echo $current_page == 'profile.php'
                                ? 'active'
                                : '';
                            ?>"
                            href="profile.php"
                        >

                            <i class="ri-user-settings-line"></i>

                            <span>Profile</span>

                        </a>

                    </li>


                </ul>

            </div>

        </div>


        <div class="sidebar-background"></div>

    </div>


    <!-- Left Sidebar End -->


    <div class="vertical-overlay"></div>
