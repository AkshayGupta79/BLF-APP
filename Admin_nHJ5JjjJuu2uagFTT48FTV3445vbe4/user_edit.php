<?php
include('header.php');

$id = $_GET['id'] ?? '';

if(empty($id)){
    die("Invalid User ID");
}

/* FETCH USER */
$postData = [
    "action" => "fetch",
    "table"  => "user",
    "where"  => [
        "sno" => $id
    ]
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

curl_close($ch);

$result = json_decode($response, true);

$user = $result['data'][0] ?? [];


/* UPDATE USER */

if(isset($_POST['update_user']))
{
    $data = $_POST;

    unset($data['update_user']);

    if (isset($data['password'])) {
        $rawP = trim((string)$data['password']);
        if ($rawP === '') {
            unset($data['password']);
        } else {
            $pInfo = password_get_info($rawP);
            $data['password'] = empty($pInfo['algo']) ? password_hash($rawP, PASSWORD_BCRYPT) : $rawP;
        }
    }

    $postData = [
        "action" => "update",
        "table"  => "user",
        "data"   => $data,
        "where"  => [
            "sno" => $id
        ]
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

    curl_close($ch);

    $result = json_decode($response,true);

    if(isset($result['status']) && $result['status'])
    {
        echo "<script>
        alert('User Updated Successfully');
        window.location.href='user.php';
        </script>";
        exit;
    }
}
?>

<div class="main-content">
<div class="page-content">
<div class="container-fluid">

<div class="card">
<div class="card-header">
<h4>Edit User</h4>
</div>

<div class="card-body">

<form method="post">

<div class="row">

<?php

$fields = [
"name","dob","anniversary","email","password","mobile",
"address1","address2",
"city","state","pincode",
"business_name",
"business_category",
"business_registration_no",
"business_address",
"business_website",
"social_media_link",
"business_year"
];

foreach($fields as $f){

$type = "text";

if($f=="email") $type="email";
if($f=="dob") $type="date";
if($f=="anniversary") $type="date";

$value = ($f === 'password') ? '' : ($user[$f] ?? '');
$placeholderAttr = ($f === 'password') ? 'placeholder="Leave blank to keep existing password"' : '';

?>

<div class="col-md-6 mb-3">

<label>
<?php echo ucwords(str_replace("_"," ",$f)); ?>
</label>

<input
type="<?php echo $type; ?>"
name="<?php echo $f; ?>"
value="<?php echo htmlspecialchars($value); ?>"
<?php echo $placeholderAttr; ?>
class="form-control">

</div>

<?php } ?>

</div>

<button
type="submit"
name="update_user"
class="btn btn-success">
Update User
</button>

<a href="user.php"
class="btn btn-secondary">
Back
</a>

</form>

</div>
</div>

</div>
</div>
</div>

<?php include('footer.php'); ?>