
<?php include('header.php'); ?> 

<?php 
    if(isset($_POST['save']))
    {
        $datetime = date('YmdHis') . '_';
        $name = mysqli_real_escape_string($con, stripcslashes($_POST['name'] ?? ''));
        $password = mysqli_real_escape_string($con, stripcslashes($_POST['password'] ?? ''));
        
        $profile_image = $_FILES['profile_image']['name'] ?? '';
        $upi_scanner = $_FILES['upi_scanner']['name'] ?? '';
       
        if(!empty($profile_image))
        {
            $profile_image1 = $datetime . preg_replace('/[^a-zA-Z0-9._-]/', '', $profile_image);
            move_uploaded_file($_FILES['profile_image']['tmp_name'], '../img/' . $profile_image1);
            mysqli_query($con, "UPDATE `admin` SET profile_image='$profile_image1' WHERE `sno` = '$u_user_id'");
        }

        if(!empty($upi_scanner))
        {
            $upi_scanner1 = $datetime . preg_replace('/[^a-zA-Z0-9._-]/', '', $upi_scanner);
            move_uploaded_file($_FILES['upi_scanner']['tmp_name'], '../img/' . $upi_scanner1);
            mysqli_query($con, "UPDATE `admin` SET upi_scanner='$upi_scanner1' WHERE `sno` = '$u_user_id'");
        }
        
        if(!empty($name))
        {
            mysqli_query($con, "UPDATE `admin` SET name='$name' WHERE `sno` = '$u_user_id'");
            $_SESSION['admin_name'] = $name;
        }

        if(!empty($password))
        {
            mysqli_query($con, "UPDATE `admin` SET password='$password' WHERE `sno` = '$u_user_id'");
        }

        echo ("<script LANGUAGE='JavaScript'>
        window.alert('Profile Updated Successfully');
        window.location.href='$url_file_name';
        </script>");
        exit;
    }
?>

        <!-- ============================================================== -->
        <!-- Start right Content here -->
        <!-- ============================================================== -->
        <div class="main-content">

            <div class="page-content">
                <div class="container-fluid">

                    <div class="row">
                        <div class="col-12">
                            <div class="page-title-box d-sm-flex align-items-center justify-content-between bg-galaxy-transparent">
                                <h4 class="mb-sm-0">Update Profile</h4>

                                <div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item active">Update Profile</li>
                                    </ol>
                                </div>

                            </div>
                        </div>
                    </div>




                    <div class="row" style="margin-top: 40px;">
                        
                        <form action="" method="POST" enctype="multipart/form-data">
                            <div class="col-xxl-12">
                                <div class="card mt-n5">
                                    <div class="card-body p-4">
                                         <div class="row g-4 align-items-center justify-content-center">
                                             <!-- 1. Admin Profile Picture -->
                                             <div class="col-md-5 text-center">
                                                 <label class="form-label fw-bold d-block mb-2">Admin Profile Picture</label>
                                                 <div class="profile-user position-relative d-inline-block mx-auto mb-2">
                                                     <?php if(!empty($u_profile_image) && file_exists('../img/'.$u_profile_image)) { ?>
                                                         <img src="../img/<?php echo htmlspecialchars($u_profile_image); ?>" style='width:120px; height:120px; object-fit:cover;' class="rounded-circle img-thumbnail material-shadow" alt="Admin Profile Picture">
                                                     <?php } else { ?>
                                                         <img src="assets/images/users/avatar-1.jpg" style='width:120px; height:120px; object-fit:cover;' class="rounded-circle img-thumbnail material-shadow" alt="Admin Profile Picture">
                                                     <?php } ?>
                                                     <div class="avatar-xs p-0 rounded-circle profile-photo-edit">
                                                         <input id="profile-img-file-input" type="file" name='profile_image' accept="image/jpeg, image/png, image/jpg" class="profile-img-file-input">
                                                         <label for="profile-img-file-input" class="profile-photo-edit avatar-xs">
                                                             <span class="avatar-title rounded-circle bg-light text-body material-shadow">
                                                                 <i class="ri-camera-fill"></i>
                                                             </span>
                                                         </label>
                                                     </div>
                                                 </div>
                                                 <h5 class="fs-15 mb-1 fw-bold"><?php echo htmlspecialchars($u_name); ?></h5>
                                                 <p class="text-muted mb-0 fs-12">Administrator</p>
                                             </div>

                                             <!-- 2. Visitor Meeting Payment UPI QR Code -->
                                             <div class="col-md-5 text-center">
                                                 <label class="form-label fw-bold d-block mb-2">Visitor Meeting Payment QR Code</label>
                                                 <div class="profile-user position-relative d-inline-block mx-auto mb-2">
                                                     <?php if(!empty($u_upi_scanner) && file_exists('../img/'.$u_upi_scanner)) { ?>
                                                         <img src="../img/<?php echo htmlspecialchars($u_upi_scanner); ?>" style='width:120px; height:120px; object-fit:contain;' class="rounded img-thumbnail material-shadow" alt="Visitor Payment QR Code">
                                                     <?php } else { ?>
                                                         <img src="assets/images/users/avatar-1.jpg" style='width:120px; height:120px; object-fit:contain;' class="rounded img-thumbnail material-shadow" alt="Visitor Payment QR Code">
                                                     <?php } ?>
                                                 </div>
                                                 <input type="file" name='upi_scanner' accept="image/jpeg, image/png, image/jpg" class="form-control form-control-sm mx-auto" style="max-width: 250px;">
                                                 <p class="text-muted mb-0 fs-12 mt-1">Official QR Code scanned by visitors for paying meeting attendance fees</p>
                                             </div>
                                         </div></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!--end col-->
                            <div class="col-xxl-12" style="margin-top:80px;">
                                <div class="card mt-xxl-n5">
                                    <div class="card-header">
                                        <ul class="nav nav-tabs-custom rounded card-header-tabs border-bottom-0" role="tablist">
                                            <li class="nav-item">
                                                <a class="nav-link active" data-bs-toggle="tab" href="#personalDetails" role="tab">
                                                    <i class="fas fa-home"></i> Personal Details
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="card-body p-4">
                                        <div class="tab-content">
                                            <div class="tab-pane active" id="personalDetails" role="tabpanel">
                                                <div class="row">
                                                     <div class="col-lg-6">
                                                         <div class="mb-3">
                                                             <label for="firstnameInput" class="form-label">Name <span class="text-muted fs-12">(Optional)</span></label>
                                                             <input type="text" class="form-control" placeholder="Enter admin name" value='<?php echo htmlspecialchars($u_name); ?>' name="name">
                                                         </div>
                                                     </div>
                                                     <div class="col-lg-6">
                                                         <div>
                                                             <label for="newpasswordInput" class="form-label">Password <span class="text-muted fs-12">(Optional - Leave blank to keep current password)</span></label>
                                                             <input type="password" class="form-control" id="newpasswordInput" name='password' value='' placeholder="Leave blank to keep current password">
                                                         </div>
                                                     </div>
                                                    <div class="col-lg-12">
                                                        <div class="hstack gap-2 justify-content-end">
                                                            <button type="submit" name="save" class="btn btn-primary">Update</button>
                                                        </div>
                                                    </div>
                                                    <!--end col-->
                                                </div>
                                            </div>
                                           
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!--end col-->
                        </form>
                    </div>
                    <!--end row-->
                  
                </div>
                <!-- container-fluid -->
            </div>
            <!-- End Page-content -->

            
<?php include('footer.php'); ?>