<?php
session_start();
include('config.php');

if(isset($_POST['login']))
{
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    $stmt = $con->prepare("SELECT * FROM `admin` WHERE role_login!='admin_PAPA_23_HJ' AND email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res && $res->num_rows > 0)
    {
        $admin_row = $res->fetch_assoc();
        $pwdMatch = false;

        if (password_verify($password, $admin_row['password'])) {
            $pwdMatch = true;
        } elseif ($password === $admin_row['password']) {
            $pwdMatch = true;
            // Auto-upgrade legacy plaintext password to secure bcrypt hash
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $uStmt = $con->prepare("UPDATE `admin` SET password=? WHERE sno=?");
            $uStmt->bind_param("si", $newHash, $admin_row['sno']);
            @$uStmt->execute();
        }

        if ($pwdMatch) {
            $_SESSION['OTHERits_ecom_b'] = $admin_row['email'];
            if (empty($admin_row['token'])) {
                $genToken = bin2hex(random_bytes(32));
                $uT = $con->prepare("UPDATE `admin` SET token=? WHERE sno=?");
                $uT->bind_param("si", $genToken, $admin_row['sno']);
                @$uT->execute();
                $_SESSION['OTHER_token'] = $genToken;
            } else {
                $_SESSION['OTHER_token'] = $admin_row['token'];
            }
            $_SESSION['OTHER_id'] = $admin_row['sno'];
            $_SESSION['OTHER_name'] = $admin_row['name'];

            echo ("<script LANGUAGE='JavaScript'>
                window.alert('Login Successfully');
                window.location.href='index.php';
                </script>");
            exit;
        }
    }
    else
    {
        echo ("<script LANGUAGE='JavaScript'>
        window.alert('Invalid Email or Password. Please try again.');
        window.location.href='login.php';
        </script>");
        exit;
    }
}

$ttname='OtherPanel';
?>
<!doctype html>
<html lang="en" data-layout="vertical" data-topbar="light" data-sidebar="dark" data-sidebar-size="lg" data-sidebar-image="none" data-preloader="disable" data-theme="default" data-theme-colors="default">

<head>

    <meta charset="utf-8" />
    <title><?php echo $ttname; ?> | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="<?php echo $ttname; ?> | Login" name="description" />
    
    <!-- Layout config Js -->
    <script src="assets/js/layout.js"></script>
    <!-- Bootstrap Css -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <!-- Icons Css -->
    <link href="assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <!-- App Css-->
    <link href="assets/css/app.min.css" rel="stylesheet" type="text/css" />
    <!-- custom Css-->
    <link href="assets/css/custom.min.css" rel="stylesheet" type="text/css" />

</head>

<body>

    <div class="auth-page-wrapper pt-5">
        <!-- auth page bg -->
        <div class="auth-one-bg-position auth-one-bg" id="auth-particles">
            <div class="bg-overlay"></div>

            <div class="shape">
                <svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 1440 120">
                    <path d="M 0,36 C 144,53.6 432,123.2 720,124 C 1008,124.8 1296,56.8 1440,40L1440 140L0 140z"></path>
                </svg>
            </div>
        </div>

        <!-- auth page content -->
        <div class="auth-page-content">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="text-center mt-sm-5 mb-4 text-white-50">
                            <p class="mt-3 fs-15 fw-medium">Welcome To <?php echo $ttname; ?></p>
                        </div>
                    </div>
                </div>
                <!-- end row -->

                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-6 col-xl-5">
                        <div class="card mt-4 card-bg-fill">

                            <div class="card-body p-4">
                                <div class="text-center mt-2">
                                    <h5 class="text-primary" style="margin-top: 15px;">Welcome Back !</h5>
                                    <p class="text-muted">Sign in to continue to <?php echo $ttname; ?></p>
                                </div>
                                <div class="p-2 mt-4">
                                    <form action="" method="POST">
                                        <div class="mb-3">
                                            <label for="username" class="form-label">Email</label>
                                            <input type="email" name="email" required class="form-control" id="username" placeholder="Enter Email" autocomplete="email">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label" for="password-input">Password</label>
                                            <div class="position-relative auth-pass-inputgroup mb-3">
                                                <input type="password" name="password" required class="form-control pe-5 password-input" placeholder="Enter password" id="password-input" autocomplete="current-password">
                                                <button class="btn btn-link position-absolute end-0 top-0 text-decoration-none text-muted password-addon material-shadow-none" type="button" id="password-addon"><i class="ri-eye-fill align-middle"></i></button>
                                            </div>
                                        </div>

                                        <div class="mt-4">
                                            <button class="btn btn-success w-100" type="submit" name="login">Log In</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <!-- end card body -->
                        </div>
                        <!-- end card -->

                    </div>
                </div>
                <!-- end row -->
            </div>
            <!-- end container -->
        </div>
        <!-- end auth page content -->

        <!-- footer -->
        <footer class="footer">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="text-center">
                            <p class="mb-0 text-muted">&copy;
                                <script>document.write(new Date().getFullYear())</script> <?php echo $ttname; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </footer>
        <!-- end Footer -->
    </div>
    <!-- end auth-page-wrapper -->

    <!-- JAVASCRIPT -->
    <script src="assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="assets/libs/simplebar/simplebar.min.js"></script>
    <script src="assets/libs/node-waves/waves.min.js"></script>
    <script src="assets/libs/feather-icons/feather.min.js"></script>
    <script src="assets/js/pages/plugins/lord-icon-2.1.0.js"></script>
    <script src="assets/js/plugins.js?v=<?php echo time(); ?>"></script>

    <!-- particles js -->
    <script src="assets/libs/particles.js/particles.js"></script>
    <!-- particles app js -->
    <script src="assets/js/pages/particles.app.js"></script>
    <!-- password-addon init -->
    <script src="assets/js/pages/password-addon.init.js"></script>
</body>

</html>