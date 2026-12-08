<?php include('header.php');
require_once(__DIR__ . '/../api/fcm_helper.php');

if(isset($_GET['r_id']))
{
    $r_id=$_GET['r_id'];
    // JSON payload for fetch action
    $postData = json_encode([
        "action" => "fetch",
        "table" => "notification",
        "where" => ["user_id" => $r_id]
    ]);
}
else
{
    $postData = json_encode([
        "action" => "fetch",
        "table" => "notification",
        "where" => ["upload_by" => "admin_notification"]
    ]);
}

// Initialize cURL
$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: $admin_token"
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

// Execute API call
$response = curl_exec($ch);
curl_close($ch);

// Decode JSON response
$result = json_decode($response, true);
$users = $result['status'] ? $result['data'] : [];

if(isset($_GET['b_status']))
{
    $id=$_GET['id'];
    $b_status=$_GET['b_status'];
    
    $booking=mysqli_query($con,"UPDATE `notification` SET status='$b_status' WHERE sno ='$id'");
    echo ("<script LANGUAGE='JavaScript'>
            window.location.href='$url_file_name';
            </script>");
}
if(isset($_GET['did']))
{
    $did = $_GET['did'];
    $sql = "DELETE FROM `notification` WHERE sno='$did'";
    $run = mysqli_query($con,$sql);
    if($run)
    {
        echo ("<script LANGUAGE='JavaScript'>
                window.location.href='$url_file_name';
                </script>");
    }
    else 
    {
        echo "Error: record not Added " ;
    }
}
if(isset($_POST['add_notification'])) {
    $user_ids = $_POST['user_ids'] ?? [];
    $title = mysqli_real_escape_string($con, $_POST['notification_title'] ?? '');
    $detail = mysqli_real_escape_string($con, $_POST['notification_detail'] ?? '');
    $detail = str_replace(['\\r\\n', '\\n', '\\r'], ["\r\n", "\n", "\r"], $detail);
    $notification_push_date = mysqli_real_escape_string($con, $_POST['notification_push_date'] ?? '');
    $date = date('Y-m-d H:i:s');

    $sql = "INSERT INTO notification (upload_by, user_id, notification_type, notification_title, notification_detail, notification_push_date, date)
            VALUES ('admin_notification', '0', 'once', '$title', '$detail', '$notification_push_date', '$date')";
    mysqli_query($con, $sql);
    $new_notification_id = mysqli_insert_id($con);
    if ($new_notification_id) {
        @fcmSendNotificationByNotificationId($con, $new_notification_id);
    }

    // Dispatch Email Notifications to active BLF members using 'admin' mail channel (admin-alerts@blf.co.in)
    $sentCount = 0;
    if (function_exists('sendBlfMail')) {
        $all_users = $con->query("SELECT name, email FROM user WHERE status='1' AND email IS NOT NULL AND email != ''");
        if ($all_users) {
            $raw_title  = $_POST['notification_title'] ?? '';
            $raw_detail = $_POST['notification_detail'] ?? '';
            $subject    = "ANNOUNCEMENT: " . $raw_title;

            while ($u = $all_users->fetch_assoc()) {
                $mName  = htmlspecialchars($u['name']);
                $mEmail = trim($u['email']);
                if (empty($mEmail) || !filter_var($mEmail, FILTER_VALIDATE_EMAIL)) continue;

                $body = '
                <p>Dear <strong>' . $mName . '</strong>,</p>
                <p>An official administrative announcement has been published on the Business Leaders Forum (BLF) Portal:</p>

                <div class="info-box" style="background-color:#f8fafc; border-left:5px solid #004D36; padding:18px 22px; margin:20px 0; border-radius:8px; border:1px solid #cbd5e1; border-left-width:5px;">
                    <h3 style="margin-top:0; color:#004D36; font-size:16px; margin-bottom:8px;">📢 ' . htmlspecialchars($raw_title) . '</h3>
                    <p style="margin:6px 0; font-size:13.5px; color:#1e293b;">' . nl2br(htmlspecialchars($raw_detail)) . '</p>
                    <p style="margin-top:10px; font-size:12px; color:#64748b;"><strong>Scheduled Date:</strong> ' . htmlspecialchars($notification_push_date) . '</p>
                </div>

                <p style="font-size:13px; color:#475569;">You can also view this announcement inside your <strong>BLF Mobile App</strong> under Notifications.</p>
                <p style="margin-top:20px; margin-bottom:0; font-size:13px; color:#334155;">Best Regards,<br><strong>BLF Executive Directorate</strong></p>
                ';

                $sent = sendBlfMail($mEmail, $mName, $subject, $body, 'admin');
                if ($sent) $sentCount++;
                usleep(150000); // 150ms throttle between emails
            }
        }
    }
   
    echo "<script>alert('Notification published successfully! Emails sent to {$sentCount} members.'); window.location.href='$url_file_name';</script>";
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
                                <h4 class="mb-sm-0">Manage Notification</h4>

                                <div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item"><a href="javascript: void(0);"><?php echo $ttname; ?></a></li>
                                        <li class="breadcrumb-item active">Dashboard</li>
                                    </ol>
                                </div>

                            </div>
                        </div>
                    </div>


                    <div class="row">
                        <div class="col-sm-9"></div>
                        <div class="col-sm-3">
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#notificationModal">
                            Add Notification
                            </button>
                            <!-- <a href="user_add">
                                <button type="button" class="btn btn-primary btn-xs">Add New</button>
                                </a> -->
                        </div>
                    </div>
                    <div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                        <form method="POST" action="">
                            <div class="modal-header">
                            <h5 class="modal-title" id="notificationModalLabel">Add Notification</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                            
                            <label>Event Title:</label>
                            <input type="text" name="notification_title" class="form-control" required><br>

                            <label>Event Detail:</label>
                            <textarea name="notification_detail" rows="4" class="form-control" required></textarea><br>

                            <label>Event Date:</label>
                            <input type="date" name="notification_push_date" class="form-control" required><br>

                            </div>
                            <div class="modal-footer">
                            <button type="submit" name="add_notification" class="btn btn-success">Add Notification</button>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </form>
                        </div>
                    </div>
                    </div>
                   

                    <div class="row">
                        <div class="col-lg-12">
                            <div class="card">
                                
                                <div class="card-body">
                                    <table id="example" class="table table-bordered dt-responsive nowrap table-striped align-middle" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>S.No</th> <!-- Serial number manually -->
                                                <?php
                                                // Dynamically create table headers based on first user
                                                if(!empty($users)){
                                                    foreach(array_keys($users[0]) as $field){
                                                        if(in_array($field, ['admin_seen','user_seen','attend_status','date','user_id','sno'])) continue;
                                                        echo "<th>".htmlspecialchars(ucwords(str_replace("_"," ",$field)))."</th>";
                                                    }
                                                }
                                                ?>
                                                <th>Action</th>	
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $i = 1;
                                            foreach ($users as $row) {
                                            ?>
                                                <tr>
                                                    <td><?php echo $i; ?></td>
                                                    <?php
                                                    foreach($row as $key => $value){
                                                        if($key == "admin_seen" || $key == "user_id" || $key == "attend_status" || $key == "user_seen" || $key == "date" || $key == "sno") continue;
                                                        
                                                            $value = htmlspecialchars($value);
                                                       
                                                        echo "<td>$value</td>";
                                                    }
                                                    ?>
                                                    <td>
                                                        
                                                        <a class='edit btn btn-sm btn-danger' href='<?php echo $url_file_name ?>?did=<?php echo $row['sno']; ?>'>X</a>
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
                        </div><!--end col-->
                    </div><!--end row-->

                    

                </div>
                <!-- container-fluid -->
            </div>
            <!-- End Page-content -->

            
<?php include('footer.php'); ?>