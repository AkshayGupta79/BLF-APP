<?php 
include('header.php'); 

$postData = json_encode([
    "action" => "fetch",
    "table" => "visitor",
    "where" => []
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
$visitors = ($result && isset($result['status']) && $result['status']) ? $result['data'] : [];



if(isset($_GET['did'])) {
    $did = $_GET['did'];
    $sql = "DELETE FROM `visitor` WHERE sno='$did'";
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
<!-- Manage Visitor Pass Registrations -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Manage Visitor Pass Registrations</h3>
                    <p class="text-muted mb-0 fs-13">View and manage all visitor pass registrations and payment submissions.</p>
                </div>
            </div>

            <!-- Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th>Visitor Name</th>
                                <th>Contact Info</th>
                                <th>Business Name</th>
                                <th>Category</th>
                                <th>Referral ID</th>
                                <th>Payment Proof</th>
                                <th>Date</th>
                                <th class="text-center" style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            if(!empty($visitors)) {
                                foreach ($visitors as $row) {
                                    $category = $row['business_category'] ?? '';
                                    $cat_class = 'badge-cat-blue';
                                    if(strpos(strtolower($category), 'real') !== false || strpos(strtolower($category), 'construction') !== false) $cat_class = 'badge-cat-orange';
                                    elseif(strpos(strtolower($category), 'clothing') !== false || strpos(strtolower($category), 'textile') !== false) $cat_class = 'badge-cat-purple';
                                    elseif(strpos(strtolower($category), 'legal') !== false || strpos(strtolower($category), 'auto') !== false) $cat_class = 'badge-cat-green';
                                    elseif(strpos(strtolower($category), 'interior') !== false || strpos(strtolower($category), 'design') !== false) $cat_class = 'badge-cat-pink';

                                    $pay_img = (!empty($row['payment_screenshot']) && file_exists("../img/".$row['payment_screenshot']))
                                        ? "../img/".htmlspecialchars($row['payment_screenshot'])
                                        : "";
                            ?>
                                <tr>
                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td>
                                        <div class="fw-bold text-dark fs-14"><?php echo htmlspecialchars($row['name'] ?: 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-medium text-dark"><i class="ri-phone-line me-1 text-muted"></i><?php echo htmlspecialchars($row['mobile'] ?: 'N/A'); ?></div>
                                        <?php if(!empty($row['email'])) { ?>
                                            <div class="text-muted fs-12"><?php echo htmlspecialchars($row['email']); ?></div>
                                        <?php } ?>
                                    </td>
                                    <td class="text-muted fw-semibold">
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
                                        <?php if(!empty($row['join_referral_id'])) { ?>
                                            <a href="user.php?r_id=<?php echo urlencode($row['join_referral_id']); ?>" class="badge bg-light text-dark border px-2 py-1 fs-11 font-monospace">
                                                <?php echo htmlspecialchars($row['join_referral_id']); ?>
                                            </a>
                                        <?php } else { ?>
                                            <span class="text-muted fs-12">-</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if($pay_img) { ?>
                                            <a href="<?php echo $pay_img; ?>" target="_blank">
                                                <img src="<?php echo $pay_img; ?>" alt="Proof" class="rounded border" style="width: 44px; height: 44px; object-fit: cover;">
                                            </a>
                                        <?php } else { ?>
                                            <span class="text-muted fs-12">No Proof</span>
                                        <?php } ?>
                                    </td>
                                    <td class="text-muted fs-12"><?php echo htmlspecialchars($row['date'] ?? '-'); ?></td>
                                    <td class="text-center">
                                         <a href="<?php echo $url_file_name; ?>?did=<?php echo $row['sno']; ?>" onclick="return confirm('Are you sure you want to delete this visitor registration?');" class="btn-action-icon btn-action-delete d-flex flex-column align-items-center" title="Delete Visitor" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none; margin:0 auto;">
                                             <i class="ri-delete-bin-line fs-14"></i>
                                             <span style="font-size:10px; font-weight:600; line-height:1;">Delete</span>
                                         </a>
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