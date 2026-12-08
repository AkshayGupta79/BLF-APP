<?php

include("config.php"); 
$currentDate = date('Y-m-d');
$currentDateTime = date('Y-m-d H:i:s');
/*
|--------------------------------------------------------------------------
| Daily check
|--------------------------------------------------------------------------
*/
$lockFile = __DIR__ . '/subscription_check_date.txt';
// Agar aaj already check ho chuka hai
if (file_exists($lockFile)) {

    $lastCheckDate = trim(file_get_contents($lockFile));

    if ($lastCheckDate === $currentDate) {
        return;
    }
}
/*
|--------------------------------------------------------------------------
| Expired subscriptions update
|--------------------------------------------------------------------------
*/
$sql = "UPDATE `user`
        SET
            `status` = 0,
            `subscription_expired` = ?
        WHERE
            `date` IS NOT NULL
            AND `subscription_expired` != ''
            AND `subscription_expired` <= ?";
$stmt = $con->prepare($sql);
if (!$stmt) {
    return;
}
$stmt->bind_param("ss", $currentDate, $currentDateTime);
if ($stmt->execute()) {
    // Aaj ka check complete
    file_put_contents($lockFile, $currentDate);
}
$stmt->close();
?>

<!--UPDATE `user`-->
<!--SET `subscription_expired` = DATE(`date`)-->
<!--WHERE `date` IS NOT NULL-->
<!--  AND `date` != '';-->

