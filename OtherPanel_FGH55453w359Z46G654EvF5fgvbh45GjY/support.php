<?php 
include('header.php'); 

if(isset($_GET['r_id'])) {
    $r_id = $_GET['r_id'];
    $postData = json_encode([
        "action" => "fetch",
        "table" => "support",
        "where" => ["user_id" => $r_id]
    ]);
} else {
    $postData = json_encode([
        "action" => "fetch",
        "table" => "support",
        "where" => []
    ]);
}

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
$enquiries = ($result && isset($result['status']) && $result['status']) ? $result['data'] : [];



if(isset($_GET['did'])) {
    $did = $_GET['did'];
    $sql = "DELETE FROM `support` WHERE sno='$did'";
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
<!-- Manage Support Enquiries -->
<!-- ============================================================== -->
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <!-- Page Title Header -->
            <div class="d-md-flex align-items-center justify-content-between mb-4">
                <div>
                    <h3 class="serif-font fw-bold text-dark mb-1">Manage Support Enquiries</h3>
                    <p class="text-muted mb-0 fs-13">View and respond to support queries, messages, and contact requests submitted by members.</p>
                </div>
            </div>

            <!-- Data Table Card -->
            <div class="blf-card-section">
                <div class="table-responsive">
                    <table id="example" class="blf-table align-middle dt-responsive nowrap" style="width:100%">
                        <thead>
                            <tr>
                                <th style="width: 50px;">S.No</th>
                                <th>Contact Person</th>
                                <th>Contact Info</th>
                                <th>Subject / Query</th>
                                <th>Enquiry Message</th>
                                <th>Date</th>
                                <th class="text-center" style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            if(!empty($enquiries)) {
                                foreach ($enquiries as $row) {
                            ?>
                                <tr>
                                    <td class="fw-semibold text-muted"><?php echo $i; ?></td>
                                    <td>
                                        <div class="fw-bold text-dark fs-14"><?php echo htmlspecialchars($row['name'] ?? $row['user_name'] ?? 'N/A'); ?></div>
                                    </td>
                                    <td>
                                        <?php if(!empty($row['mobile'])) { ?>
                                            <div class="fw-medium text-dark"><i class="ri-phone-line me-1 text-muted"></i><?php echo htmlspecialchars($row['mobile']); ?></div>
                                        <?php } ?>
                                        <?php if(!empty($row['email'])) { ?>
                                            <div class="text-muted fs-12"><?php echo htmlspecialchars($row['email']); ?></div>
                                        <?php } ?>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($row['subject'] ?? $row['title'] ?? 'General Enquiry'); ?>
                                    </td>
                                    <td>
                                        <div class="text-muted fs-13 text-wrap" style="max-width: 350px;">
                                            <?php echo htmlspecialchars($row['message'] ?? $row['detail'] ?? $row['query'] ?? 'No message content'); ?>
                                        </div>
                                    </td>
                                    <td class="text-muted fs-12"><?php echo htmlspecialchars($row['date'] ?? '-'); ?></td>
                                     <td class="text-center">
                                         <a href="<?php echo $url_file_name; ?>?did=<?php echo $row['sno']; ?>" onclick="return confirm('Are you sure you want to delete this enquiry?');" class="btn-action-icon btn-action-delete d-flex flex-column align-items-center" title="Delete Enquiry" style="height:auto; padding:6px 10px; gap:3px; font-size:10px; min-width:44px; text-decoration:none; margin:0 auto;">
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