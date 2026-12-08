<?php include('header.php'); 

// JSON payload for fetch action
$postData = json_encode([
    "action" => "fetch",
    "table" => "join",
    "where" => ["status" => 2] // fetch all users
]);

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
    $id = $_GET['id'];
    $b_status = $_GET['b_status'];

    // fetch join data
    $q = mysqli_query($con,"SELECT * FROM `join` WHERE sno='$id'");
    $joinData = mysqli_fetch_assoc($q);

    if($joinData){

        unset($joinData['sno']); // remove primary keyunset($joinData['sno']);
        unset($joinData['koi_group_ke_member_ho']);
        unset($joinData['terms_condition_agree']);
        unset($joinData['meeting_fee_deposit_yearly_advance_agree']);

        // generate extra fields required for user table
        $joinData['password'] = rand(100000,999999);
        $joinData['api_token'] = $id . 'Test' . rand(100000,999999);
        $joinData['api_token_expiry'] = "2026-02-04 16:44:01";
        $joinData['reset_token'] = "";
        $joinData['reset_token_expiry'] = "";

        $namePart = strtoupper(substr(preg_replace("/[^a-zA-Z]/", "", $joinData['name']),0,4));
        $timePart = date('YmdHis'); 
        $joinData['referral_code'] = $namePart . $timePart;

        $joinData['date'] = date("Y-m-d H:i:s");
        $joinData['group_create_limit'] = 0;
        $joinData['status'] = 1;

        // API payload
        $postData = json_encode([
            "action" => "insert_user",
            "table" => "user",
            "data" => $joinData
        ]);

        $ch = curl_init($api_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "Authorization: $admin_token"
        ]);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);

        $response = curl_exec($ch);
        curl_close($ch);
    }
    // $response = curl_exec($ch);

    // echo "<pre>";
    // print_r($response);
    // exit;

    curl_close($ch);
    // update join status
    mysqli_query($con,"UPDATE `join` SET status='$b_status' WHERE sno='$id'");

    echo ("<script LANGUAGE='JavaScript'>
            window.location.href='$url_file_name';
            </script>");
}
if(isset($_GET['did']))
{
    $did = $_GET['did'];
    $sql = "DELETE FROM `join` WHERE sno='$did'";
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
                                <h4 class="mb-sm-0">Manage Join User Request</h4>

                                <div class="page-title-right">
                                    <ol class="breadcrumb m-0">
                                        <li class="breadcrumb-item"><a href="javascript: void(0);"><?php echo $ttname; ?></a></li>
                                        <li class="breadcrumb-item active">Dashboard</li>
                                    </ol>
                                </div>

                            </div>
                        </div>
                    </div>


                    <!--<div class="row">-->
                    <!--    <div class="col-sm-9"></div>-->
                    <!--    <div class="col-sm-3">-->
                    <!--        <a href="user_add">-->
                    <!--        <button type="button" class="btn btn-primary btn-xs">Add New</button>-->
                    <!--        </a>-->
                    <!--    </div>-->
                    <!--</div>-->
                   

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
                                                       if(in_array($field, ['sno'])) continue;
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
                                                        
                                                        if($key == "sno") continue;
                                                        if($key == "password") {
                                                            $value = "******"; // Mask password
                                                        } elseif($key == "join_referral_id1" && !empty($value)) {
                                                           $value = '<a href="user?r_id='.$value.'" target="blank">'.htmlspecialchars($value).'</a>';
                                                        } elseif($key == "join_referral_id2" && !empty($value)) {
                                                           $value = '<a href="user?r_id='.$value.'" target="blank">'.htmlspecialchars($value).'</a>';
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
                                                        <?php if(isset($row['status']) && $row['status']=='1') { ?>
                                                            <a class='edit btn btn-sm btn-primary' href='<?php echo $url_file_name ?>?b_status=2&id=<?php echo $row['sno']; ?>'>Approve Pending</a>
                                                        <?php } else { ?>
                                                            <span style="color:green;">Approved</span>
                                                        <?php } ?>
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