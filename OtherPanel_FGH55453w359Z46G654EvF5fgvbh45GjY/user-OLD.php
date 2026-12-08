<?php include('header.php'); 

if(isset($_GET['r_id']))
{
    $r_id=$_GET['r_id'];
    // JSON payload for fetch action
    $postData = json_encode([
        "action" => "fetch",
        "table" => "user",
        "where" => ["referral_code" => $r_id]
    ]);
}
else
{
    // JSON payload for fetch action
    $postData = json_encode([
        "action" => "fetch",
        "table" => "user",
        "where" => [] // fetch all users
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
    
    $booking=mysqli_query($con,"UPDATE `user` SET status='$b_status' WHERE sno ='$id'");
    echo ("<script LANGUAGE='JavaScript'>
            window.location.href='$url_file_name';
            </script>");
}
if(isset($_GET['did']))
{
    $did = $_GET['did'];
    $sql = "DELETE FROM `user` WHERE sno='$did'";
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

if(isset($_POST['add_user']))
{

    $data = $_POST;
    unset($data['add_user']);
    
    /* API STRUCTURE */
    $postData = [
        "action" => "insert_user",
        "table" => "user",
        "data" => $data
    ];
    
    $ch = curl_init($api_url);
    
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Authorization: $admin_token"
    ]);
    
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    
    $response = curl_exec($ch);
    
    if(curl_errno($ch)){
        echo "Curl Error: " . curl_error($ch);
    }
    
    curl_close($ch);
    
    $result = json_decode($response,true);
    
    if(isset($result['status']) && $result['status'])
    {
        echo "<script>
        alert('User Added Successfully');
        window.location.href='$url_file_name';
        </script>";
    }
    else
    {
        $msg = $result['message'] ?? 'Something went wrong';
        echo "<script>alert('$msg');
        window.location.href='$url_file_name';
        </script>";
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
                                <h4 class="mb-sm-0">Manage User</h4>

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
                            <!--<a href="user_add">-->
                            <!--<button type="button" class="btn btn-primary btn-xs">Add New</button>-->
                            <!--</a>-->
                            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addUserModal">
                            Add User
                            </button>
                        </div>
                    </div>
                   
                        <!-- Modal -->
                    <div class="modal fade" id="addUserModal" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                        
                        <div class="modal-header">
                        <h5 class="modal-title">Add User</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        
                        <form method="post" enctype="multipart/form-data">
                        <div class="modal-body">
                        <div class="row">
                        
                        <?php
                        // $fields = [
                        // "name","dob","email","password","mobile","address1","address2","city","state","pincode",
                        // "profile_image","business_name","business_category","business_registration_no",
                        // "business_address","business_website","social_media_link","business_year","previous_job",
                        // "spouse_children","pets","hobbies","city_residence","city_year","business_desire",
                        // "something_aboutme","keyto_success"
                        // ];
                        $fields = [
                        "name","dob","email","mobile","address1","address2","city","state","pincode",
                        "business_name","business_category","business_registration_no",
                        "business_address","business_website","social_media_link","business_year"
                        ];
                        
                        foreach($fields as $f){
                        $type = "text";
                        if($f == "email") $type="email";
                        if($f == "dob") $type="date";
                        if($f == "password") $type="password";
                        // if($f == "profile_image") $type="file";
                        echo '<div class="col-md-6 mb-3">';
                        echo '<label>'.ucwords(str_replace("_"," ",$f)).'</label>';
                        echo '<input type="'.$type.'" name="'.$f.'" class="form-control">';
                        echo '</div>';
                        }
                        ?>
                        <input type="hidden" name="password" value="123" class="form-control">
                        <input type="hidden" name="api_token" 
                        value="<?php echo rand(100000,999999) . 'Test' . rand(100000,999999); ?>" 
                        class="form-control">
                        <input type="hidden" name="api_token_expiry" 
                        value="2026-02-04 16:44:01" 
                        class="form-control">
                        <input type="hidden" name="referral_code" 
                        value="<?php 
                        $timePart = date('YmdHis'); 
                        $referral_code = 'T'.rand(100000,999999).$timePart; 
                        echo $referral_code; 
                        ?>" 
                        class="form-control">
                        <input type="hidden" name="date" 
                        value="<?php echo date('Y-m-d H:i:s'); ?>" 
                        class="form-control">
                        
                        <input type="hidden" name="add_user" value="1">
                        
                        </div>
                        </div>
                        
                        <div class="modal-footer">
                        <button type="submit" class="btn btn-success">Save User</button>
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
                                                        if(in_array($field, ['api_token','api_token_expiry','reset_token','reset_token_expiry','sno'])) continue;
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
                                                        if($key == "api_token" || $key == "api_token_expiry" || $key == "reset_token" || $key == "reset_token_expiry" || $key == "sno") continue;
                                                        if($key == "password") {
                                                            $value = "******"; // Mask password
                                                        } elseif($key == "profile_image" && !empty($value)) {
                                                            // Display image if exists
                                                           $value = '<a href="../img/'.htmlspecialchars($value).'" target="blank"><img src="../img/'.htmlspecialchars($value).'" alt="Profile" style="width:50px;height:50px;object-fit:cover;border-radius:50%;"></a>';
                                                        } else {
                                                            $value = htmlspecialchars($value);
                                                        }
                                                        echo "<td>$value</td>";
                                                    }
                                                    ?>
                                                    <td>
                                                        <?php if(isset($row['status']) && $row['status']=='2') { ?>
                                                            <a class='edit btn btn-sm btn-primary' href='<?php echo $url_file_name ?>?b_status=2&id=<?php echo $row['sno']; ?>'>Un-Block?</a>
                                                        <?php } else { ?>
                                                            <a class='edit btn btn-sm btn-success' href='<?php echo $url_file_name ?>?b_status=1&id=<?php echo $row['sno']; ?>'>Block?</a>
                                                        <?php } ?>
                                                        </br>
                                                        <a class='edit btn btn-sm btn-primary' href='user_detail?name=<?php echo $row['name']; ?>&id=<?php echo $row['sno']; ?>' target="_blank">View & PDF</a>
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