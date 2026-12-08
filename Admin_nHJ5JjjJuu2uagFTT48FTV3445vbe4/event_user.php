<?php include('header.php'); 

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
    $notification_title=$_GET['notification_title'];
    $notification_push_date=$_GET['notification_push_date'];
    $postData = json_encode([
        "action" => "fetch",
        "table" => "notification",
        "where" => ["upload_by" => "admin","notification_title" => "$notification_title","notification_push_date" => "$notification_push_date"]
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
                                <h4 class="mb-sm-0">Manage Event User Notification</h4>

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
                                                        if(in_array($field, ['admin_seen','user_seen','notification_type','date','sno','attend_status','upload_by'])) continue;
                                                        if ($field === 'user_id') {
                                                            echo "<th>User Name</th>";
                                                        }
                                                        else
                                                        {
                                                        echo "<th>".htmlspecialchars(ucwords(str_replace("_"," ",$field)))."</th>";
                                                        }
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
                                                        if($key == "attend_status" || $key == "upload_by" || $key == "admin_seen" || $key == "notification_type" || $key == "user_seen" || $key == "date" || $key == "sno") continue;
                                                        
                                                        if ($key === 'user_id') {
                                                            $uid = $value; 
                                                    
                                                            $query = mysqli_query($con, "SELECT name, referral_code FROM user WHERE sno='$uid'");
                                                            $userRow = mysqli_fetch_assoc($query);
                                                    
                                                            $userName = $userRow['name'] ?? 'Unknown';
                                                            $referralCode = $userRow['referral_code'] ?? '';
                                                    
                                                            echo '<td><a href="user?r_id='.$referralCode.'" target="_blank">'.htmlspecialchars($userName).'</a></td>';
                                                        } else {
                                                            echo "<td>".htmlspecialchars($value)."</td>";
                                                        }
                                                    }
                                                    ?>
                                                    <td>
                                                       <?php 
                                                        if(isset($row['attend_status']) && $row['attend_status']=='Absent') { ?>
                                                            <a class='edit btn btn-sm btn-danger' href='#'>Absent</a>
                                                        <?php } elseif(isset($row['attend_status']) && $row['attend_status']=='Present') { ?>
                                                            <a class='edit btn btn-sm btn-success' href='#'>Present</a>
                                                        <?php } elseif(isset($row['attend_status']) && $row['attend_status']=='Substitute') { ?>
                                                            <a class='edit btn btn-sm btn-success' href='#'>Substitute</a>
                                                        <?php } else { ?>
                                                            <span style="color:black;">Pending</span>
                                                        <?php } ?>
                                                        <!--<a class='edit btn btn-sm btn-danger' href='<?php echo $url_file_name ?>?did=<?php echo $row['sno']; ?>'>X</a>-->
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