<?php 
include('header.php'); 

$postData = json_encode([
    "action" => "fetch",
    "table" => "join",
    "where" => ["status" => 1]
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

$result = json_decode($response, true);
$joins = ($result && isset($result['status']) && $result['status']) ? $result['data'] : [];



if(isset($_GET['b_status'])) {
    $id = $_GET['id'];
    $b_status = $_GET['b_status'];

    $q = mysqli_query($con, "SELECT * FROM `join` WHERE sno='$id'");
    $joinData = mysqli_fetch_assoc($q);

    if($joinData) {
        unset($joinData['sno']);
        unset($joinData['koi_group_ke_member_ho']);
        unset($joinData['terms_condition_agree']);
        unset($joinData['meeting_fee_deposit_yearly_advance_agree']);

        $joinData['password'] = rand(100000,999999);
        $joinData['api_token'] = $id . 'Test' . rand(100000,999999);
        $joinData['api_token_expiry'] = "2026-02-04 16:44:01";
        $joinData['reset_token'] = "";
        $joinData['reset_token_expiry'] = "";

        $namePart = strtoupper(substr(preg_replace("/[^a-zA-Z]/", "", $joinData['name']), 0, 4));
        $joinData['referral_code'] = $namePart . date('YmdHis');
        $joinData['date'] = date("Y-m-d H:i:s");
        $joinData['group_create_limit'] = 0;
        $joinData['status'] = 1;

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

    mysqli_query($con, "UPDATE `join` SET status='$b_status' WHERE sno='$id'");
    echo ("<script LANGUAGE='JavaScript'>
            window.location.href='$url_file_name';
            </script>");
}

if(isset($_GET['did'])) {
    $did = $_GET['did'];
    $sql = "DELETE FROM `join` WHERE sno='$did'";
    $run = mysqli_query($con, $sql);
    if($run) {
        echo ("<script LANGUAGE='JavaScript'>
                window.location.href='$url_file_name';
                </script>");
    } else {
        echo "Error deleting record";
    }
}
?>

<!-- ============================================================== -->
<!-- Manage Join Requests -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Manage Join BLF Applications</h3>
                    <p class="text-muted mb-0 fs-13">Review pending membership applications, approve requests, and manage BLF membership history.</p>
                </div>
            </div>

            <!-- Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th>Applicant Name</th>
                                <th>Business Name</th>
                                <th>Category</th>
                                <th>Contact & City</th>
                                <th>Submitted Date</th>
                                <th>Status</th>
                                <th class="text-center" style="width: 140px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            if(!empty($joins)) {
                                foreach ($joins as $row) {
                                    $category = $row['business_category'] ?? '';
                                    $cat_class = 'badge-cat-blue';
                                    if(strpos(strtolower($category), 'real') !== false || strpos(strtolower($category), 'construction') !== false) $cat_class = 'badge-cat-orange';
                                    elseif(strpos(strtolower($category), 'clothing') !== false || strpos(strtolower($category), 'textile') !== false) $cat_class = 'badge-cat-purple';
                                    elseif(strpos(strtolower($category), 'legal') !== false || strpos(strtolower($category), 'auto') !== false) $cat_class = 'badge-cat-green';
                                    elseif(strpos(strtolower($category), 'interior') !== false || strpos(strtolower($category), 'design') !== false) $cat_class = 'badge-cat-pink';

                                    $is_pending = (isset($row['status']) && $row['status'] == '1');
                            ?>
                                <tr>
                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td>
                                        <div class="fw-bold text-dark fs-14"><?php echo htmlspecialchars($row['name'] ?: 'N/A'); ?></div>
                                        <div class="text-muted fs-12"><?php echo htmlspecialchars($row['email'] ?: 'N/A'); ?></div>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($row['business_name'] ?: 'N/A'); ?>
                                    </td>
                                    <td>
                                        <?php if(!empty($category)) { ?>
                                            <span class="badge-category <?php echo $cat_class; ?>">
                                                <?php echo htmlspecialchars($category); ?>
                                            </span>
                                        <?php } else { ?>
                                            <span class="text-muted fs-12">-</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark"><i class="ri-phone-line me-1 text-muted"></i><?php echo htmlspecialchars($row['mobile'] ?: 'N/A'); ?></div>
                                        <?php if(!empty($row['city'])) { ?>
                                            <div class="text-muted fs-12"><i class="ri-map-pin-line me-1"></i><?php echo htmlspecialchars($row['city']); ?></div>
                                        <?php } ?>
                                    </td>
                                    <td class="text-muted fs-12"><?php echo htmlspecialchars($row['date'] ?? '-'); ?></td>
                                    <td>
                                        <?php if($is_pending) { ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 rounded-pill">Pending Review</span>
                                        <?php } else { ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">Approved</span>
                                        <?php } ?>
                                    </td>
                                    <td class="text-center">
                                         <div class="d-flex align-items-center justify-content-center gap-1.5">
                                             <?php if($is_pending) { ?>
                                                 <a href="<?php echo $url_file_name; ?>?b_status=2&id=<?php echo $row['sno']; ?>" class="btn-action-icon btn-action-approve d-flex flex-column align-items-center" title="Approve Request" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;">
                                                     <i class="ri-checkbox-circle-line fs-14"></i>
                                                     <span style="font-size:10px; font-weight:600; line-height:1;">Approve</span>
                                                 </a>
                                             <?php } ?>
                                             <a href="<?php echo $url_file_name; ?>?did=<?php echo $row['sno']; ?>" onclick="return confirm('Are you sure you want to delete this join request?');" class="btn-action-icon btn-action-delete d-flex flex-column align-items-center" title="Delete Request" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none;">
                                                 <i class="ri-delete-bin-line fs-14"></i>
                                                 <span style="font-size:10px; font-weight:600; line-height:1;">Delete</span>
                                             </a>
                                         </div>
                                    </td>
                                </tr>
                            <?php
                                    $i++;
                                }
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
        <!-- container-fluid -->
    </div>
    <!-- End Page-content -->

<?php include('footer.php'); ?>