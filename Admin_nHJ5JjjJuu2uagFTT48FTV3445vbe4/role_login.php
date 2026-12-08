<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once('config.php');

/*
|--------------------------------------------------------------------------
| ADMIN MANAGEMENT
|--------------------------------------------------------------------------
|
| admin.role_login will store:
|
| user
| event
| group
| user,event
| user,event,group
|
|--------------------------------------------------------------------------
*/

/* ============================================================
   DELETE ADMIN
   ============================================================ */
if (isset($_GET['delete_id'])) {

    $delete_id = intval($_GET['delete_id']);

    if ($delete_id > 0) {

        // Current logged-in admin ko delete na hone dein
        $current_admin_id = intval($_SESSION['admin_id'] ?? 0);

        if ($delete_id == $current_admin_id) {
            header("Location: role_login.php?msg=self_delete");
            exit;
        }

        $stmt = $con->prepare("DELETE FROM admin WHERE sno = ?");
        $stmt->bind_param("i", $delete_id);

        if ($stmt->execute()) {
            header("Location: role_login.php?msg=deleted");
            exit;
        } else {
            header("Location: role_login.php?msg=delete_error");
            exit;
        }

        $stmt->close();
    }

    header("Location: role_login.php");
    exit;
}


/* ============================================================
   ADD ADMIN
   ============================================================ */
if (isset($_POST['add_admin'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $roles = $_POST['role_login'] ?? [];

    /*
    |--------------------------------------------------------------------------
    | Only these permissions are allowed
    |--------------------------------------------------------------------------
    */
    $allowed_roles = [
        'user',
        'event',
        'group'
    ];

    if (!is_array($roles)) {
        $roles = [];
    }

    $roles = array_intersect($roles, $allowed_roles);

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */
    if ($name === '' || $email === '' || $password === '') {
        header("Location: role_login.php?msg=required");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: role_login.php?msg=invalid_email");
        exit;
    }

    if (empty($roles)) {
        header("Location: role_login.php?msg=no_permission");
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Check duplicate email
    |--------------------------------------------------------------------------
    */
    $check = $con->prepare("SELECT sno FROM admin WHERE email = ? LIMIT 1");
    $check->bind_param("s", $email);
    $check->execute();
    $check_result = $check->get_result();

    if ($check_result->num_rows > 0) {
        $check->close();

        header("Location: role_login.php?msg=email_exists");
        exit;
    }

    $check->close();

    /*
    |--------------------------------------------------------------------------
    | Multiple roles => comma separated
    |--------------------------------------------------------------------------
    |
    | Example:
    | user,event,group
    |
    */
    $role_login = implode(',', $roles);

    /*
    |--------------------------------------------------------------------------
    | Secure password
    |--------------------------------------------------------------------------
    */
    $password_hash = $password;

    $profile_image = '';

    /*
    |--------------------------------------------------------------------------
    | Profile Image Upload
    |--------------------------------------------------------------------------
    */
    if (
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error'] === UPLOAD_ERR_OK
    ) {

        $upload_dir = __DIR__ . '/../img/admin/';

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }

        $tmp_name = $_FILES['profile_image']['tmp_name'];
        $original_name = $_FILES['profile_image']['name'];

        $extension = strtolower(
            pathinfo($original_name, PATHINFO_EXTENSION)
        );

        $allowed_extensions = [
            'jpg',
            'jpeg',
            'png',
            'webp'
        ];

        if (in_array($extension, $allowed_extensions, true)) {

            $profile_image = 'admin_' .
                time() . '_' .
                bin2hex(random_bytes(4)) .
                '.' .
                $extension;

            move_uploaded_file(
                $tmp_name,
                $upload_dir . $profile_image
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Insert Admin
    |--------------------------------------------------------------------------
    */
    $stmt = $con->prepare("
        INSERT INTO admin
        (
            role_login,
            name,
            email,
            password,
            profile_image
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "sssss",
        $role_login,
        $name,
        $email,
        $password_hash,
        $profile_image
    );

    if ($stmt->execute()) {

        $stmt->close();

        header("Location: role_login.php?msg=added");
        exit;

    } else {

        $stmt->close();

        header("Location: role_login.php?msg=error");
        exit;
    }
}


/* ============================================================
   EDIT ADMIN
   ============================================================ */
if (isset($_POST['edit_admin'])) {

    $admin_id = intval($_POST['admin_id'] ?? 0);

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $roles = $_POST['role_login'] ?? [];

    $allowed_roles = [
        'user',
        'event',
        'group'
    ];

    if (!is_array($roles)) {
        $roles = [];
    }

    $roles = array_intersect($roles, $allowed_roles);

    if ($admin_id <= 0) {
        header("Location: role_login.php?msg=error");
        exit;
    }

    if ($name === '' || $email === '') {
        header("Location: role_login.php?msg=required");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: role_login.php?msg=invalid_email");
        exit;
    }

    if (empty($roles)) {
        header("Location: role_login.php?msg=no_permission");
        exit;
    }

    /*
    |--------------------------------------------------------------------------
    | Check duplicate email except current admin
    |--------------------------------------------------------------------------
    */
    $check = $con->prepare("
        SELECT sno
        FROM admin
        WHERE email = ?
        AND sno != ?
        LIMIT 1
    ");

    $check->bind_param(
        "si",
        $email,
        $admin_id
    );

    $check->execute();

    $check_result = $check->get_result();

    if ($check_result->num_rows > 0) {

        $check->close();

        header("Location: role_login.php?msg=email_exists");
        exit;
    }

    $check->close();

    $role_login = implode(',', $roles);

    /*
    |--------------------------------------------------------------------------
    | Profile image
    |--------------------------------------------------------------------------
    */
    $new_profile_image = '';

    if (
        isset($_FILES['profile_image']) &&
        $_FILES['profile_image']['error'] === UPLOAD_ERR_OK
    ) {

        $upload_dir = __DIR__ . '/../img/admin/';

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0775, true);
        }

        $tmp_name = $_FILES['profile_image']['tmp_name'];
        $original_name = $_FILES['profile_image']['name'];

        $extension = strtolower(
            pathinfo($original_name, PATHINFO_EXTENSION)
        );

        $allowed_extensions = [
            'jpg',
            'jpeg',
            'png',
            'webp'
        ];

        if (in_array($extension, $allowed_extensions, true)) {

            $new_profile_image = 'admin_' .
                time() . '_' .
                bin2hex(random_bytes(4)) .
                '.' .
                $extension;

            move_uploaded_file(
                $tmp_name,
                $upload_dir . $new_profile_image
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Update
    |--------------------------------------------------------------------------
    */
    if ($password !== '') {

        $password_hash = $password;

        if ($new_profile_image !== '') {

            $stmt = $con->prepare("
                UPDATE admin
                SET
                    role_login = ?,
                    name = ?,
                    email = ?,
                    password = ?,
                    profile_image = ?
                WHERE sno = ?
            ");

            $stmt->bind_param(
                "sssssi",
                $role_login,
                $name,
                $email,
                $password_hash,
                $new_profile_image,
                $admin_id
            );

        } else {

            $stmt = $con->prepare("
                UPDATE admin
                SET
                    role_login = ?,
                    name = ?,
                    email = ?,
                    password = ?
                WHERE sno = ?
            ");

            $stmt->bind_param(
                "ssssi",
                $role_login,
                $name,
                $email,
                $password_hash,
                $admin_id
            );
        }

    } else {

        if ($new_profile_image !== '') {

            $stmt = $con->prepare("
                UPDATE admin
                SET
                    role_login = ?,
                    name = ?,
                    email = ?,
                    profile_image = ?
                WHERE sno = ?
            ");

            $stmt->bind_param(
                "ssssi",
                $role_login,
                $name,
                $email,
                $new_profile_image,
                $admin_id
            );

        } else {

            $stmt = $con->prepare("
                UPDATE admin
                SET
                    role_login = ?,
                    name = ?,
                    email = ?
                WHERE sno = ?
            ");

            $stmt->bind_param(
                "sssi",
                $role_login,
                $name,
                $email,
                $admin_id
            );
        }
    }

    if ($stmt->execute()) {

        $stmt->close();

        header("Location: role_login.php?msg=updated");
        exit;

    } else {

        $stmt->close();

        header("Location: role_login.php?msg=error");
        exit;
    }
}


/* ============================================================
   FETCH ADMINS
   ============================================================ */
$admins = [];

$admin_query = $con->query("
    SELECT
        sno,
        role_login,
        name,
        email,
        password,
        profile_image
    FROM admin WHERE role_login!='admin_PAPA_23_HJ'
    ORDER BY sno DESC
");

if ($admin_query) {

    while ($admin_row = $admin_query->fetch_assoc()) {
        $admins[] = $admin_row;
    }
}


include('header.php');

?>

<style>

.admin-role-card {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px;
    background: #fff;
    cursor: pointer;
    transition: all .2s ease;
}

.admin-role-card:hover {
    border-color: #0B4F37;
    background: #f0fdf4;
}

.admin-role-card input:checked + .role-content {
    color: #0B4F37;
}

.role-icon {
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    background: #ecfdf5;
    color: #0B4F37;
    font-size: 18px;
}

.permission-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 9px;
    border-radius: 50px;
    font-size: 11px;
    font-weight: 600;
    margin: 2px;
}

.permission-user {
    background: #dbeafe;
    color: #1d4ed8;
}

.permission-event {
    background: #dcfce7;
    color: #15803d;
}

.permission-group {
    background: #fef3c7;
    color: #b45309;
}

.admin-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e2e8f0;
}

</style>


<div class="main-content">

    <div class="page-content">

        <div class="container-fluid">

            <!-- =====================================================
                 PAGE HEADER
                 ===================================================== -->

            <div class="d-md-flex align-items-center justify-content-between mb-4">

                <div>

                    <h3 class="serif-font fw-bold text-dark mb-1">
                        Manage Admins
                    </h3>

                    <p class="text-muted mb-0 fs-13">
                        Create administrators and assign User, Event and Group permissions.
                    </p>

                </div>

                <div class="mt-3 mt-md-0">

                    <button
                        type="button"
                        class="btn btn-success d-flex align-items-center gap-2 px-3 py-2"
                        style="
                            background-color:#0B4F37;
                            border-color:#0B4F37;
                            border-radius:8px;
                        "
                        onclick="openAddAdminModal()">

                        <i class="ri-admin-line fs-16"></i>

                        <span>
                            + Add New Admin
                        </span>

                    </button>

                </div>

            </div>


            <!-- =====================================================
                 ALERTS
                 ===================================================== -->

            <?php if (isset($_GET['msg'])) { ?>

                <?php if ($_GET['msg'] === 'added') { ?>

                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="ri-checkbox-circle-line me-1"></i>
                        <strong>Success!</strong>
                        Admin created successfully.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'updated') { ?>

                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="ri-checkbox-circle-line me-1"></i>
                        <strong>Success!</strong>
                        Admin details updated successfully.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'deleted') { ?>

                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="ri-checkbox-circle-line me-1"></i>
                        <strong>Success!</strong>
                        Admin deleted successfully.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'email_exists') { ?>

                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="ri-error-warning-line me-1"></i>
                        This email is already registered.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'no_permission') { ?>

                    <div class="alert alert-danger alert-dismissible fade show">
                        Please select at least one permission.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'required') { ?>

                    <div class="alert alert-danger alert-dismissible fade show">
                        Please fill all required fields.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'invalid_email') { ?>

                    <div class="alert alert-danger alert-dismissible fade show">
                        Please enter a valid email address.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'self_delete') { ?>

                    <div class="alert alert-warning alert-dismissible fade show">
                        You cannot delete your own admin account.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } elseif ($_GET['msg'] === 'error') { ?>

                    <div class="alert alert-danger alert-dismissible fade show">
                        Something went wrong. Please try again.
                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="alert">
                        </button>
                    </div>

                <?php } ?>

            <?php } ?>


            <!-- =====================================================
                 ADMIN TABLE
                 ===================================================== -->

            <div class="blf-card-section">

                <div class="table-responsive">

                    <table
                        id="example"
                        class="blf-table align-middle dt-responsive nowrap"
                        style="width:100%">

                        <thead>

                            <tr>

                                <th style="width:60px;">
                                    S.No
                                </th>

                                <th>
                                    Administrator
                                </th>

                                <th>
                                    Email
                                </th>

                                <th>
                                    Permissions
                                </th>

                                <th
                                    class="text-center"
                                    style="width:150px;">

                                    Action

                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php

                        $i = 1;

                        foreach ($admins as $admin) {

                            $profile = '';

                            if (!empty($admin['profile_image'])) {

                                $profile =
                                    '../img/admin/' .
                                    $admin['profile_image'];

                            } else {

                                $profile =
                                    'assets/images/users/avatar-1.jpg';
                            }


                            $roles = [];

                            if (!empty($admin['role_login'])) {

                                $roles = array_filter(
                                    array_map(
                                        'trim',
                                        explode(
                                            ',',
                                            strtolower(
                                                $admin['role_login']
                                            )
                                        )
                                    )
                                );
                            }

                        ?>

                            <tr>

                                <td class="fw-semibold text-muted">

                                    <?php echo $i; ?>

                                </td>


                                <!-- ADMIN -->
                                <td>

                                    <div
                                        class="d-flex align-items-center gap-2">

                                        <img
                                            src="<?php echo htmlspecialchars($profile); ?>"
                                            class="admin-avatar"
                                            onerror="this.src='assets/images/users/avatar-1.jpg';">

                                        <div>

                                            <div
                                                class="fw-bold text-dark fs-13">

                                                <?php
                                                echo htmlspecialchars(
                                                    $admin['name']
                                                );
                                                ?>

                                            </div>

                                            <div
                                                class="text-muted fs-11">

                                                Admin ID:
                                                #<?php echo $admin['sno']; ?>

                                            </div>

                                        </div>

                                    </div>

                                </td>


                                <!-- EMAIL -->
                                <td>

                                    <span
                                        class="text-dark fs-13">

                                        <?php
                                        echo htmlspecialchars(
                                            $admin['email']
                                        );
                                        ?>

                                    </span>

                                </td>


                                <!-- PERMISSIONS -->
                                <td>

                                    <?php if (in_array('user', $roles, true)) { ?>

                                        <span
                                            class="permission-badge permission-user">

                                            <i class="ri-user-line"></i>
                                            User

                                        </span>

                                    <?php } ?>


                                    <?php if (in_array('event', $roles, true)) { ?>

                                        <span
                                            class="permission-badge permission-event">

                                            <i class="ri-calendar-event-line"></i>
                                            Event

                                        </span>

                                    <?php } ?>


                                    <?php if (in_array('group', $roles, true)) { ?>

                                        <span
                                            class="permission-badge permission-group">

                                            <i class="ri-group-line"></i>
                                            Group

                                        </span>

                                    <?php } ?>

                                </td>


                                <!-- ACTION -->
                                <td>

                                    <div
                                        class="d-flex align-items-center justify-content-center gap-2">

                                        <button
                                            type="button"
                                            class="btn btn-sm"
                                            style="
                                                background:#fef3c7;
                                                color:#d97706;
                                                border-radius:7px;
                                            "
                                            onclick="openEditAdminModal(
                                                <?php echo htmlspecialchars(
                                                    json_encode([
                                                        'id' => $admin['sno'],
                                                        'name' => $admin['name'],
                                                        'email' => $admin['email'],
                                                        'roles' => $roles,
                                                        'profile_image' => $admin['profile_image']
                                                    ]),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>
                                            )">

                                            <i class="ri-pencil-line"></i>

                                        </button>


                                        <button
                                            type="button"
                                            class="btn btn-sm"
                                            style="
                                                background:#fee2e2;
                                                color:#dc2626;
                                                border-radius:7px;
                                            "
                                            onclick="deleteAdmin(
                                                <?php echo $admin['sno']; ?>,
                                                '<?php echo htmlspecialchars(
                                                    $admin['name'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ); ?>'
                                            )">

                                            <i class="ri-delete-bin-line"></i>

                                        </button>

                                    </div>

                                </td>

                            </tr>

                        <?php

                            $i++;

                        }

                        ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>


    <!-- =============================================================
         ADD ADMIN MODAL
         ============================================================= -->

    <div
        class="modal fade"
        id="addAdminModal"
        tabindex="-1"
        aria-hidden="true">

        <div
            class="modal-dialog modal-lg modal-dialog-centered">

            <div
                class="modal-content border-0 shadow-lg"
                style="
                    border-radius:16px;
                    overflow:hidden;
                ">


                <!-- HEADER -->
                <div
                    class="modal-header px-4 py-3"
                    style="
                        background:linear-gradient(
                            135deg,
                            #004D36 0%,
                            #0B4F37 100%
                        );
                        color:white;
                    ">

                    <h5
                        class="modal-title text-white serif-font fw-bold">

                        <i
                            class="ri-admin-line me-2">
                        </i>

                        Create New Admin

                    </h5>

                    <button
                        type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                    </button>

                </div>


                <!-- FORM -->
                <form
                    method="POST"
                    enctype="multipart/form-data">

                    <div class="modal-body p-4">

                        <div class="row g-3">


                            <!-- NAME -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    Admin Name
                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="text"
                                    name="name"
                                    class="form-control"
                                    required
                                    placeholder="Enter admin name">

                            </div>


                            <!-- EMAIL -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    Email
                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    required
                                    placeholder="admin@example.com">

                            </div>


                            <!-- PASSWORD -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    Password
                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    required
                                    minlength="6"
                                    placeholder="Enter password">

                            </div>


                            <!-- PROFILE -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    Profile Image

                                </label>

                                <input
                                    type="file"
                                    name="profile_image"
                                    class="form-control"
                                    accept=".jpg,.jpeg,.png,.webp">

                            </div>


                            <!-- PERMISSION -->
                            <div class="col-12">

                                <div
                                    class="d-flex align-items-center justify-content-between mb-2">

                                    <label
                                        class="form-label fw-semibold fs-13 mb-0">

                                        Assign Permissions
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div>

                                        <button
                                            type="button"
                                            class="btn btn-link btn-sm text-success p-0"
                                            onclick="setAllPermissions('add', true)">

                                            Select All

                                        </button>

                                        <span class="text-muted mx-1">
                                            |
                                        </span>

                                        <button
                                            type="button"
                                            class="btn btn-link btn-sm text-muted p-0"
                                            onclick="setAllPermissions('add', false)">

                                            Clear All

                                        </button>

                                    </div>

                                </div>


                                <div class="row g-2">


                                    <!-- USER -->
                                    <div class="col-md-4">

                                        <label
                                            class="admin-role-card d-flex align-items-center gap-2">

                                            <input
                                                type="checkbox"
                                                name="role_login[]"
                                                value="user"
                                                class="form-check-input mt-0 add-role-checkbox">

                                            <div class="role-icon">

                                                <i class="ri-user-line"></i>

                                            </div>

                                            <div class="role-content">

                                                <div
                                                    class="fw-bold fs-13">

                                                    User

                                                </div>

                                                <small
                                                    class="text-muted fs-11">

                                                    Manage users

                                                </small>

                                            </div>

                                        </label>

                                    </div>


                                    <!-- EVENT -->
                                    <div class="col-md-4">

                                        <label
                                            class="admin-role-card d-flex align-items-center gap-2">

                                            <input
                                                type="checkbox"
                                                name="role_login[]"
                                                value="event"
                                                class="form-check-input mt-0 add-role-checkbox">

                                            <div
                                                class="role-icon">

                                                <i
                                                    class="ri-calendar-event-line">
                                                </i>

                                            </div>

                                            <div class="role-content">

                                                <div
                                                    class="fw-bold fs-13">

                                                    Event

                                                </div>

                                                <small
                                                    class="text-muted fs-11">

                                                    Manage events

                                                </small>

                                            </div>

                                        </label>

                                    </div>


                                    <!-- GROUP -->
                                    <div class="col-md-4">

                                        <label
                                            class="admin-role-card d-flex align-items-center gap-2">

                                            <input
                                                type="checkbox"
                                                name="role_login[]"
                                                value="group"
                                                class="form-check-input mt-0 add-role-checkbox">

                                            <div
                                                class="role-icon">

                                                <i
                                                    class="ri-group-line">
                                                </i>

                                            </div>

                                            <div class="role-content">

                                                <div
                                                    class="fw-bold fs-13">

                                                    Group

                                                </div>

                                                <small
                                                    class="text-muted fs-11">

                                                    Manage groups

                                                </small>

                                            </div>

                                        </label>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <div
                        class="modal-footer bg-light px-4 py-3">

                        <button
                            type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button
                            type="submit"
                            name="add_admin"
                            class="btn btn-success px-4"
                            style="
                                background:#0B4F37;
                                border-color:#0B4F37;
                            ">

                            <i class="ri-save-line me-1"></i>

                            Create Admin

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    <!-- =============================================================
         EDIT ADMIN MODAL
         ============================================================= -->

    <div
        class="modal fade"
        id="editAdminModal"
        tabindex="-1"
        aria-hidden="true">

        <div
            class="modal-dialog modal-lg modal-dialog-centered">

            <div
                class="modal-content border-0 shadow-lg"
                style="
                    border-radius:16px;
                    overflow:hidden;
                ">


                <!-- HEADER -->
                <div
                    class="modal-header px-4 py-3"
                    style="
                        background:linear-gradient(
                            135deg,
                            #004D36 0%,
                            #0B4F37 100%
                        );
                        color:white;
                    ">

                    <h5
                        class="modal-title text-white serif-font fw-bold">

                        <i
                            class="ri-pencil-line me-2">
                        </i>

                        Edit Admin

                    </h5>

                    <button
                        type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal">
                    </button>

                </div>


                <form
                    method="POST"
                    enctype="multipart/form-data">

                    <input
                        type="hidden"
                        name="admin_id"
                        id="edit_admin_id">


                    <div class="modal-body p-4">

                        <div class="row g-3">


                            <!-- NAME -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    Admin Name
                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="text"
                                    name="name"
                                    id="edit_admin_name"
                                    class="form-control"
                                    required>

                            </div>


                            <!-- EMAIL -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    Email
                                    <span class="text-danger">*</span>

                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    id="edit_admin_email"
                                    class="form-control"
                                    required>

                            </div>


                            <!-- PASSWORD -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    New Password

                                </label>

                                <input
                                    type="password"
                                    name="password"
                                    class="form-control"
                                    minlength="6"
                                    placeholder="Leave blank to keep current password">

                                <small class="text-muted fs-11">
                                    Password change nahi karna ho to blank chhodein.
                                </small>

                            </div>


                            <!-- IMAGE -->
                            <div class="col-md-6">

                                <label
                                    class="form-label fw-semibold fs-13">

                                    New Profile Image

                                </label>

                                <input
                                    type="file"
                                    name="profile_image"
                                    class="form-control"
                                    accept=".jpg,.jpeg,.png,.webp">

                            </div>


                            <!-- PERMISSION -->
                            <div class="col-12">

                                <div
                                    class="d-flex align-items-center justify-content-between mb-2">

                                    <label
                                        class="form-label fw-semibold fs-13 mb-0">

                                        Assign Permissions
                                        <span class="text-danger">*</span>

                                    </label>

                                    <div>

                                        <button
                                            type="button"
                                            class="btn btn-link btn-sm text-success p-0"
                                            onclick="setAllPermissions('edit', true)">

                                            Select All

                                        </button>

                                        <span class="text-muted mx-1">
                                            |
                                        </span>

                                        <button
                                            type="button"
                                            class="btn btn-link btn-sm text-muted p-0"
                                            onclick="setAllPermissions('edit', false)">

                                            Clear All

                                        </button>

                                    </div>

                                </div>


                                <div class="row g-2">


                                    <!-- USER -->
                                    <div class="col-md-4">

                                        <label
                                            class="admin-role-card d-flex align-items-center gap-2">

                                            <input
                                                type="checkbox"
                                                name="role_login[]"
                                                value="user"
                                                class="form-check-input mt-0 edit-role-checkbox">

                                            <div
                                                class="role-icon">

                                                <i
                                                    class="ri-user-line">
                                                </i>

                                            </div>

                                            <div class="role-content">

                                                <div
                                                    class="fw-bold fs-13">

                                                    User

                                                </div>

                                                <small
                                                    class="text-muted fs-11">

                                                    Manage users

                                                </small>

                                            </div>

                                        </label>

                                    </div>


                                    <!-- EVENT -->
                                    <div class="col-md-4">

                                        <label
                                            class="admin-role-card d-flex align-items-center gap-2">

                                            <input
                                                type="checkbox"
                                                name="role_login[]"
                                                value="event"
                                                class="form-check-input mt-0 edit-role-checkbox">

                                            <div
                                                class="role-icon">

                                                <i
                                                    class="ri-calendar-event-line">
                                                </i>

                                            </div>

                                            <div class="role-content">

                                                <div
                                                    class="fw-bold fs-13">

                                                    Event

                                                </div>

                                                <small
                                                    class="text-muted fs-11">

                                                    Manage events

                                                </small>

                                            </div>

                                        </label>

                                    </div>


                                    <!-- GROUP -->
                                    <div class="col-md-4">

                                        <label
                                            class="admin-role-card d-flex align-items-center gap-2">

                                            <input
                                                type="checkbox"
                                                name="role_login[]"
                                                value="group"
                                                class="form-check-input mt-0 edit-role-checkbox">

                                            <div
                                                class="role-icon">

                                                <i
                                                    class="ri-group-line">
                                                </i>

                                            </div>

                                            <div class="role-content">

                                                <div
                                                    class="fw-bold fs-13">

                                                    Group

                                                </div>

                                                <small
                                                    class="text-muted fs-11">

                                                    Manage groups

                                                </small>

                                            </div>

                                        </label>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    <div
                        class="modal-footer bg-light px-4 py-3">

                        <button
                            type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">

                            Cancel

                        </button>

                        <button
                            type="submit"
                            name="edit_admin"
                            class="btn btn-warning px-4 text-white fw-bold"
                            style="
                                background:#d97706;
                                border-color:#d97706;
                            ">

                            <i class="ri-save-line me-1"></i>

                            Update Admin

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


</div>


<script>

/*
|--------------------------------------------------------------------------
| OPEN ADD MODAL
|--------------------------------------------------------------------------
*/
function openAddAdminModal() {

    // Reset form
    var form = document.querySelector(
        '#addAdminModal form'
    );

    if (form) {
        form.reset();
    }

    // Clear permissions
    document
        .querySelectorAll('.add-role-checkbox')
        .forEach(function(cb) {
            cb.checked = false;
        });

    var modalElement =
        document.getElementById('addAdminModal');

    var modal =
        bootstrap.Modal.getOrCreateInstance(
            modalElement
        );

    modal.show();
}


/*
|--------------------------------------------------------------------------
| OPEN EDIT MODAL
|--------------------------------------------------------------------------
*/
function openEditAdminModal(admin) {

    try {

        document.getElementById(
            'edit_admin_id'
        ).value = admin.id || '';

        document.getElementById(
            'edit_admin_name'
        ).value = admin.name || '';

        document.getElementById(
            'edit_admin_email'
        ).value = admin.email || '';


        /*
        |--------------------------------------------------------------------------
        | Clear all permissions first
        |--------------------------------------------------------------------------
        */
        document
            .querySelectorAll('.edit-role-checkbox')
            .forEach(function(cb) {

                cb.checked = false;

            });


        /*
        |--------------------------------------------------------------------------
        | Select assigned permissions
        |--------------------------------------------------------------------------
        */
        var roles = admin.roles || [];

        roles.forEach(function(role) {

            var checkbox =
                document.querySelector(
                    '.edit-role-checkbox[value="' +
                    role +
                    '"]'
                );

            if (checkbox) {
                checkbox.checked = true;
            }

        });


        /*
        |--------------------------------------------------------------------------
        | Show modal
        |--------------------------------------------------------------------------
        */
        var modalElement =
            document.getElementById(
                'editAdminModal'
            );

        var modal =
            bootstrap.Modal.getOrCreateInstance(
                modalElement
            );

        modal.show();

    } catch (error) {

        console.error(
            'Edit Admin Error:',
            error
        );

    }
}


/*
|--------------------------------------------------------------------------
| SELECT / CLEAR ALL PERMISSIONS
|--------------------------------------------------------------------------
*/
function setAllPermissions(type, status) {

    var selector =
        type === 'add'
            ? '.add-role-checkbox'
            : '.edit-role-checkbox';

    document
        .querySelectorAll(selector)
        .forEach(function(cb) {

            cb.checked = status;

        });
}


/*
|--------------------------------------------------------------------------
| DELETE ADMIN
|--------------------------------------------------------------------------
*/
function deleteAdmin(id, name) {

    if (!id) {
        return;
    }

    var message =
        'Are you sure you want to delete admin "' +
        name +
        '"?';

    /*
    |--------------------------------------------------------------------------
    | SweetAlert if available
    |--------------------------------------------------------------------------
    */
    if (typeof Swal !== 'undefined') {

        Swal.fire({

            title: 'Delete Admin?',

            html:
                'You are about to delete <strong>' +
                escapeHtml(name) +
                '</strong>.',

            icon: 'warning',

            showCancelButton: true,

            confirmButtonColor: '#dc2626',

            cancelButtonColor: '#64748b',

            confirmButtonText:
                'Yes, Delete',

            cancelButtonText:
                'Cancel'

        }).then(function(result) {

            if (result.isConfirmed) {

                window.location.href =
                    'role_login.php?delete_id=' +
                    encodeURIComponent(id);

            }

        });

    } else {

        if (confirm(message)) {

            window.location.href =
                'role_login.php?delete_id=' +
                encodeURIComponent(id);

        }

    }
}


/*
|--------------------------------------------------------------------------
| ESCAPE HTML
|--------------------------------------------------------------------------
*/
function escapeHtml(text) {

    var div =
        document.createElement('div');

    div.textContent = text;

    return div.innerHTML;
}

</script>


<?php include('footer.php'); ?>
