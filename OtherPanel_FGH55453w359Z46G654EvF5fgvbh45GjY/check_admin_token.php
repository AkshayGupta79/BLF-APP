<?php
include('config.php');

$res = $con->query("SHOW COLUMNS FROM admin");
while($r = $res->fetch_assoc()) {
    echo $r['Field'] . " (" . $r['Type'] . ")\n";
}
echo "\n--- ADMIN ROW DATA ---\n";
$res2 = $con->query("SELECT * FROM admin");
while($r2 = $res2->fetch_assoc()) {
    print_r($r2);
}
?>
