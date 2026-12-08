<?php 
ob_start();
include('config.php');

// सुरक्षित GET values
$notification_title = $_GET['notification_title'] ?? '';
$notification_push_date = $_GET['notification_push_date'] ?? '';

// Tables to fetch
$tables_list = ['notification'];

// Columns to hide
$hidden_columns = [
    'notification' => ['admin_seen','user_seen','notification_type','date','sno','attend_status','upload_by']
];

// 🔵 Preload all users (Performance fix)
$users_map = [];
$user_query = mysqli_query($con, "SELECT sno, name, referral_code FROM user");
while ($u = mysqli_fetch_assoc($user_query)) {
    $users_map[$u['sno']] = $u;
}

// Fetch data
$tables = [];
foreach($tables_list as $table){
    $stmt = $con->prepare("SELECT * FROM `$table` 
        WHERE upload_by='admin' 
        AND notification_title=? 
        AND notification_push_date=?");

    if(!$stmt) continue;

    $stmt->bind_param("ss", $notification_title, $notification_push_date);
    $stmt->execute();
    $tables[$table] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Event Details</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body { background: #f1f3f5; }
        .card { margin-bottom: 20px; }
        table img { max-width: 80px; max-height: 80px; object-fit: cover; }
    </style>
</head>

<body>

<!-- 🔽 Download Button -->
<div class="text-center mt-3">
    <button id="downloadPdf" class="btn btn-success px-4 py-2">
        Download PDF
    </button>
</div>

<!-- JS Libraries -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<script>
document.getElementById('downloadPdf').addEventListener('click', async () => {

    const button = document.getElementById('downloadPdf');
    button.style.display = 'none';

    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('l', 'pt', 'a3');

    const element = document.querySelector('.container'); // ✅ better capture

    const canvas = await html2canvas(element, {
        scale: 2,
        scrollY: -window.scrollY
    });

    const imgData = canvas.toDataURL('image/png');
    const imgProps = pdf.getImageProperties(imgData);

    const pdfWidth = pdf.internal.pageSize.getWidth();
    const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;

    let heightLeft = pdfHeight;
    let position = 0;

    pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, pdfHeight);
    heightLeft -= pdf.internal.pageSize.getHeight();

    while (heightLeft > 0) {
        position = heightLeft - pdfHeight;
        pdf.addPage();
        pdf.addImage(imgData, 'PNG', 0, position, pdfWidth, pdfHeight);
        heightLeft -= pdf.internal.pageSize.getHeight();
    }

    pdf.save("event_user_details.pdf");

    button.style.display = 'inline-block';
});
</script>

<div class="container py-4">

    <h2 class="text-center mb-4">
        Event Details 
        <small class="text-muted">(<?php echo htmlspecialchars($notification_title); ?>)</small>
    </h2>

    <?php foreach($tables as $table => $rows): ?>

        <div class="card shadow-sm mt-4">

            <div class="card-header bg-primary text-white d-flex justify-content-between">
                <strong>
                    <?php echo ($table == 'notification') ? 'Event User Detail' : ucfirst($table); ?>
                </strong>
                <span class="badge bg-light text-dark">
                    <?php echo count($rows); ?> Records
                </span>
            </div>

            <div class="card-body p-0">

                <?php if(count($rows) > 0): ?>

                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">

                        <thead class="table-dark">
                            <tr>
                                <?php 
                                foreach(array_keys($rows[0]) as $col_name): 
                                    if(in_array($col_name, $hidden_columns[$table] ?? [])) continue;

                                    $header = ucwords(str_replace('_',' ',$col_name));
                                    if(stripos($col_name,'user_id') !== false) {
                                        $header = 'User Name';
                                    }
                                ?>
                                    <th><?php echo htmlspecialchars($header); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach($rows as $row): ?>
                                <tr>

                                    <?php foreach($row as $col_name => $cell): 
                                        if(in_array($col_name, $hidden_columns[$table] ?? [])) continue;
                                    ?>

                                    <td>
                                        <?php 
                                        if (stripos($col_name, 'user_id') !== false){

                                            $userName = $users_map[$cell]['name'] ?? 'Unknown';
                                            $referralCode = $users_map[$cell]['referral_code'] ?? '';

                                            echo '<a href="user?r_id='.$referralCode.'" target="_blank">'
                                                . htmlspecialchars($userName) .
                                            '</a>';

                                        } else {
                                            echo htmlspecialchars($cell);
                                        }
                                        ?>
                                    </td>

                                    <?php endforeach; ?>

                                </tr>
                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

                <?php else: ?>

                    <div class="p-3 text-center text-muted">
                        No records found
                    </div>

                <?php endif; ?>

            </div>
        </div>

    <?php endforeach; ?>

</div>

<!-- Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>