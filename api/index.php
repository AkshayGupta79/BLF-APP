<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);

header("Content-Type: application/json");
date_default_timezone_set("Asia/Kolkata");

include("connect.php");
include_once("mailer.php");
include_once("fcm_helper.php");
include_once(__DIR__ . "/../event_helper.php");
include_once(__DIR__ . "/../support_helper.php");

/* ================= BASIC SECURITY ================= */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status"=>false,"message"=>"Only POST allowed"]);
    exit;
}

/* ================= INPUT SUPPORT (JSON + FORM-DATA) ================= */
$input = $_POST;
if (empty($input)) {
    $raw = json_decode(file_get_contents('php://input'), true);
    if ($raw) $input = $raw;
}

/* ================= FILE UPLOAD COMMON FUNCTION ================= */
function handleFileUploads($data = []) {

    if (!empty($_FILES)) {

        $uploadDir = "../img/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Allowed safe extensions and matching MIME types
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
        $allowedMimes = [
            'image/jpeg', 'image/png', 'image/webp', 'image/gif',
            'application/pdf', 'application/x-pdf'
        ];

        foreach ($_FILES as $fieldName => $file) {

            if (is_array($file['name'])) {
                // Multiple files
                $uploadedFiles = [];

                foreach ($file['name'] as $key => $name) {
                    if ($file['error'][$key] === 0) {
                        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                        $tmp = $file['tmp_name'][$key];
                        $mime = function_exists('finfo_open') && is_readable($tmp)
                            ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmp)
                            : (function_exists('mime_content_type') && is_readable($tmp) ? mime_content_type($tmp) : '');

                        if (in_array($ext, $allowedExts, true) && (empty($mime) || in_array(strtolower($mime), $allowedMimes, true))) {
                            $newName = uniqid('blf_', true) . '_' . time() . '.' . $ext;
                            $target = $uploadDir . $newName;
                            if (move_uploaded_file($tmp, $target)) {
                                $uploadedFiles[] = $target;
                            }
                        }
                    }
                }

                $data[$fieldName] = json_encode($uploadedFiles);

            } else {
                // Single file
                if ($file['error'] === 0) {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $tmp = $file['tmp_name'];
                    $mime = function_exists('finfo_open') && is_readable($tmp)
                        ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $tmp)
                        : (function_exists('mime_content_type') && is_readable($tmp) ? mime_content_type($tmp) : '');

                    if (in_array($ext, $allowedExts, true) && (empty($mime) || in_array(strtolower($mime), $allowedMimes, true))) {
                        $newName = uniqid('blf_', true) . '_' . time() . '.' . $ext;
                        $target = $uploadDir . $newName;
                        if (move_uploaded_file($tmp, $target)) {
                            $data[$fieldName] = $target;
                        }
                    }
                }
            }
        }
    }

    return $data;
}

/* ================= HELPERS ================= */
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function strongPassword($pass) {
    return preg_match('/^(?=.*[A-Za-z])(?=.*\d).{6,}$/', $pass);
}

/* ================= TABLE WHITELIST ================= */
$allowedTables = [
    "admin","admin_event_create","notification","join","group","group_join","group_post","group_post_comment",
    "meeting_one_to_one","referral","thankyou_given","support","feedback_testimonial","gallery",
    "user","visitor"
];

/* ================= AUTH ================= */
function auth($con) {
    $headers = getallheaders();
    if (!isset($headers['Authorization'])) {
        echo json_encode(["status"=>false,"message"=>"Token Missing"]);
        exit;
    }

    $token = $headers['Authorization'];

    // Admin
    $stmt = $con->prepare("SELECT sno,'admin' AS role FROM admin WHERE token=?");
    $stmt->bind_param("s",$token);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows>0) return $res->fetch_assoc();

    // User
    $stmt = $con->prepare("SELECT sno,'user' AS role, api_token_expiry FROM user WHERE api_token=?");
    $stmt->bind_param("s",$token);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows>0) {
        $u = $res->fetch_assoc();
        if (strtotime($u['api_token_expiry']) < time()) {
            echo json_encode(["status"=>false,"message"=>"Token Expired"]);
            exit;
        }
        return $u;
    }

    echo json_encode(["status"=>false,"message"=>"Invalid Token"]);
    exit;
}

function authAdmin($con) {
    $u = auth($con);
    if ($u['role'] !== 'admin') {
        echo json_encode(["status"=>false,"message"=>"Admin Only"]);
        exit;
    }
    return $u;
}

/* ================= REQUEST ================= */
$action = clean($input['action'] ?? '');
$table  = clean($input['table'] ?? '');
$data   = $input['data'] ?? [];
$where  = $input['where'] ?? [];

$data = handleFileUploads($data);

/* ================= ROUTER ================= */
switch ($action) {
        
    case 'user_login':
        userLogin($con,$input);
        break;

    case 'forgot_password':
        forgotPassword($con,$input);
        break;

    case 'subscription_history':
        subscriptionHistory($con,$input);
        break;

    case 'fetch_event_tags':
        fetchEventTagsApi($con);
        break;

    case 'member_event_tracking':
        memberEventTrackingApi($con, $input);
        break;

    case 'reset_password':
        resetPassword($con,$input);
        break;
        
    case 'user_dashboard':
        userDashboard($con,$input);
        break;
        
    case 'user_dashboard_monthly':
        userDashboardMonthlyDynamic($con,$input);
        break;
        
    case 'user_select_those_not_login':
        form_user_select_those_not_login($con,$input);
        break;
        
    case 'insert_referral':
        insertReferral($con,$data);
        break;

    case 'insert_user':
        insertUser($con,$table,$data);
        break;
        
    case 'insert_meeting':
        insertMeetingOneToOne($con,$data);
        break;

    case 'insert_thankyou':
        insertThankYouGiven($con,$data);
        break;

    case 'count_table_row':
        if ($table === 'support') {
            blfEnsureSupportSchema($con);
        }
        countTableRows($con,$table,$input);
        break;

    case 'sum_table_field':
        sumTableField($con,$table,$input);
        break;

    case 'delete':
        deleteData($con,$table,$input);
        break;
    
    case 'search_dynamic':
        searchDynamic($con, $input);
        break;
        
    case 'fetchWithFilters':
        $table = $input['table'] ?? '';
        $where = $input['where'] ?? [];
        $filters = $input['filters'] ?? [];
        $order_by = $input['order_by'] ?? [];
        $pagination = $input['pagination'] ?? [];
        if ($table === 'support') {
            blfEnsureSupportSchema($con);
        }
        fetchDataWithFilters($con, $table, $where, $filters, $order_by, $pagination);
        break;

    case 'insert':
    case 'update':
    case 'fetch':
        if (!in_array($table,$allowedTables)) {
            echo json_encode(["status"=>false,"message"=>"Invalid Table"]);
            exit;
        }
        if ($table === 'support') {
            blfEnsureSupportSchema($con);
        }

        if ($action=='insert') insertData($con,$table,$data);
        if ($action=='update') updateData($con,$table,$data,$where);
        if ($action=='fetch')  fetchData($con,$table,$where);
        break;

    case 'add_notification':
        $data = json_decode($_POST['data'] ?? '{}', true);
        addNotification($con, $data);
        break;

   case 'process_notification':
        if (!isset($input['user_id']) || !isset($input['notification_id'])) {
            echo json_encode([
                "status" => false,
                "message" => "user_id and notification_id required"
            ]);
            exit;
        }
        processNotification($con, $input['user_id'], $input['notification_id']);
        break;
        
    default:
        echo json_encode(["status"=>false,"message"=>"Invalid Action"]);
        exit;
}

/* ================= INSERT USER ================= */
function insertUser($con,$table,$data) 
{
    if(!is_array($data) || empty($data)) {
        echo json_encode(["status"=>false,"message"=>"Invalid data"]);
        exit;
    }

    /* EMAIL CHECK */
    if(isset($data['email']) && !empty($data['email']))
    {
        $email = $data['email'];

        $stmt = $con->prepare("SELECT sno FROM `$table` WHERE email=? AND status='1'");
        $stmt->bind_param("s",$email);
        $stmt->execute();
        $res = $stmt->get_result();

        if($res->num_rows > 0)
        {
            echo json_encode([
                "status"=>false,
                "message"=>"Email Already Used"
            ]);
            exit;
        }
    }

    /* INSERT DATA */


    // 1-Year Term: 365 days incl. joining day -> Joining Date + 364 days (e.g. 13 Apr 2026 -> 12 Apr 2027)
    $data['subscription_expired'] = date('Y-m-d', strtotime('+364 days'));

    // Securely hash password on new registration
    if (isset($data['password']) && !empty($data['password'])) {
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
    }

    $cleanData = [];
    foreach ($data as $k => $v) {
        $cleanK = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
        if ($cleanK !== '') {
            $cleanData[$cleanK] = $v;
        }
    }
    $data = $cleanData;

    $cols = "`" . implode("`,`", array_keys($data)) . "`";
    $place = implode(",", array_fill(0, count($data), "?"));
    $types = str_repeat("s", count($data));

    $stmt = $con->prepare("INSERT INTO `$table` ($cols) VALUES ($place)");
    $stmt->bind_param($types,...array_values($data));
    $stmt->execute();

    $insertedUserId = $stmt->insert_id;

    // Log initial 1-year subscription ledger record
    if ($insertedUserId > 0) {
        $regJoinDate = date('Y-m-d');
        $regExpDate  = $data['subscription_expired'];
        $subLog = @$con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 1, 'Initial 1-Year Membership on Registration', 'system')");
        if ($subLog) {
            $subLog->bind_param("iss", $insertedUserId, $regJoinDate, $regExpDate);
            @$subLog->execute();
            @$subLog->close();
        }
    }

    echo json_encode([
        "status"=>true,
        "id"=>$insertedUserId
    ]);
    exit;
}

/* ================= form_user_select_those_not_login ================= */
function form_user_select_those_not_login($con, $input) {
    $sno = clean($input['id'] ?? '');

    if (empty($sno)) {
        echo json_encode(["status"=>false,"message"=>"User ID required"]);
        exit;
    }

    $stmt = $con->prepare("SELECT sno, name FROM user WHERE sno != ?");
    $stmt->bind_param("i", $sno);
    $stmt->execute();
    $res = $stmt->get_result();

    $users = [];
    while ($row = $res->fetch_assoc()) {
        $users[] = $row;
    }

    if (!empty($users)) {
        echo json_encode(["status" => true, "users" => $users]);
    } else {
        echo json_encode(["status" => false, "message" => "No other users found"]);
    }
    exit;
}

/* ================= USER LOGIN ================= */
function userLogin($con, $input) {
    $email = clean($input['email'] ?? '');
    $password = clean($input['password'] ?? '');

    // Prefer the active account if the same email exists more than once
    $stmt = $con->prepare("SELECT * FROM user WHERE email=? ORDER BY status DESC, sno DESC LIMIT 1");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows==1) {
        $u = $res->fetch_assoc();

        $passwordMatches = false;
        if (password_verify($password, $u['password'])) {
            $passwordMatches = true;
        } elseif ($password === $u['password']) {
            $passwordMatches = true;
            // Transparently upgrade legacy plaintext password to secure bcrypt hash
            $newHashed = password_hash($password, PASSWORD_BCRYPT);
            $upHash = $con->prepare("UPDATE user SET password=? WHERE sno=?");
            $upHash->bind_param("si", $newHashed, $u['sno']);
            @$upHash->execute();
        }

        if (!$passwordMatches) {
            echo json_encode([
                "status" => false,
                "message" => "Incorrect password. Please check your password and try again."
            ]);
            exit;
        }

        // 1-year membership check: block on expiry (if auto-block is ON for this user)
        $expRaw = trim($u['subscription_expired'] ?? '');
        $expDate = $expRaw !== '' && strtotime($expRaw) ? date('Y-m-d', strtotime($expRaw)) : '';
        $autoBlock = intval($u['auto_block_on_expiry'] ?? 1) === 1;
        $inGrace = !empty($u['grace_until']) && $u['grace_until'] >= date('Y-m-d');
        if (intval($u['status']) === 1 && $autoBlock && !$inGrace && $expDate !== '' && $expDate < date('Y-m-d')) {
            $blk = $con->prepare("UPDATE user SET status=0 WHERE sno=?");
            $blk->bind_param("i", $u['sno']);
            $blk->execute();
            $log = @$con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, 0, 'Auto-blocked: 1-year membership expired', 'system')");
            if ($log) {
                $log->bind_param("is", $u['sno'], $expDate);
                @$log->execute();
            }
            $u['status'] = 0;
        }

        if (intval($u['status']) !== 1) {
            $msg = $expDate !== '' && $expDate < date('Y-m-d')
                ? "Your BLF membership expired on " . date('d M Y', strtotime($expDate)) . ". Please contact admin to renew your membership."
                : "Your account is blocked. Please contact admin.";
            echo json_encode([
                "status" => false,
                "blocked" => true,
                "message" => $msg
            ]);
            exit;
        }

        // Generate new token if expired
        if (!$u['api_token'] || strtotime($u['api_token_expiry']??'0') < time()) {
            $token = bin2hex(random_bytes(16));
            $expiry = date("Y-m-d H:i:s", strtotime("+30 days"));
            $up = $con->prepare("UPDATE user SET api_token=?, api_token_expiry=? WHERE sno=?");
            $up->bind_param("ssi",$token,$expiry,$u['sno']);
            $up->execute();
            $u['api_token'] = $token;
        }
        echo json_encode(["status"=>true,"token"=>$u['api_token']]);
    } else {
        echo json_encode([
            "status" => false,
            "message" => "This email ID is not registered. Please check your email ID."
        ]);
    }
    exit;
}

/* ================= MEMBERSHIP HISTORY (APP) ================= */
// Logged-in user's own membership timeline: joined -> renewals -> expiry events
function subscriptionHistory($con, $input) {
    $token = clean($input['token'] ?? '');
    if ($token === '') {
        echo json_encode(["status"=>false,"message"=>"Token Missing"]);
        exit;
    }

    $stmt = $con->prepare("SELECT * FROM user WHERE api_token=? LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc();
    if (!$u) {
        echo json_encode(["status"=>false,"message"=>"Invalid Token"]);
        exit;
    }

    $fmt = function ($d) {
        return (!empty($d) && strtotime($d)) ? date('Y-m-d', strtotime($d)) : '';
    };

    $history = [];
    $termNo = 0;
    $h = @$con->prepare("SELECT joining_date, expiry_date, remarks, created_at FROM user_subscriptions
        WHERE user_id=? AND expiry_date IS NOT NULL ORDER BY created_at ASC, id ASC");
    if ($h) {
        $h->bind_param("i", $u['sno']);
        $h->execute();
        $rows = $h->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($rows as $r) {
            $rem = $r['remarks'] ?? '';
            if (stripos($rem, 'Initial') === 0) {
                $type = 'joined';
                $termNo++;
            } elseif (stripos($rem, 'Renewal') !== false) {
                $type = 'renewed';
                $termNo++;
            } elseif (stripos($rem, 'Auto-blocked') === 0) {
                $type = 'expired';
            } elseif (stripos($rem, 'Grace access') === 0) {
                // Admin-given temporary access after expiry
                $type = 'grace';
            } else {
                // Admin date correction (admin notes are internal, not sent to app)
                $type = 'updated';
            }

            $history[] = [
                "type"        => $type,
                "term_no"     => in_array($type, ['joined', 'renewed']) ? $termNo : null,
                "start_date"  => $fmt($r['joining_date']),
                "end_date"    => $fmt($r['expiry_date']),
                "recorded_on" => $fmt($r['created_at']),
            ];
        }
    }

    $expiry = $fmt($u['subscription_expired']);
    echo json_encode([
        "status"       => true,
        "joining_date" => $fmt($u['date']),
        "expiry_date"  => $expiry,
        "days_left"    => $expiry !== '' ? (int)floor((strtotime($expiry) - strtotime(date('Y-m-d'))) / 86400) : null,
        "account_active" => intval($u['status']) === 1,
        "grace_until"  => (!empty($u['grace_until']) && $u['grace_until'] >= date('Y-m-d')) ? $fmt($u['grace_until']) : null,
        "total_terms"  => $termNo,
        "history"      => $history
    ]);
    exit;
}

/* ================= EVENT TAGS & MEMBER PARTICIPATION TRACKING ================= */
function fetchEventTagsApi($con) {
    blfEnsureEventTagSchema($con);
    echo json_encode([
        "status" => true,
        "tags"   => blfGetEventTags($con, true)
    ]);
    exit;
}

function memberEventTrackingApi($con, $input) {
    blfEnsureEventTagSchema($con);
    $userId = 0;
    $token = clean($input['token'] ?? '');
    if ($token !== '') {
        $stmt = $con->prepare("SELECT sno FROM user WHERE api_token = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                $userId = (int)$row['sno'];
            }
        }
        if ($userId <= 0) {
            echo json_encode(["status" => false, "message" => "Invalid Token"]);
            exit;
        }
    } else {
        $userId = (int)($input['user_id'] ?? $input['sno'] ?? 0);
    }

    if ($userId <= 0) {
        echo json_encode(["status" => false, "message" => "user_id or token required"]);
        exit;
    }

    $tracking = blfGetMemberEventTracking($con, $userId, [
        'event_tag' => clean($input['event_tag'] ?? ''),
        'from_date' => clean($input['from_date'] ?? ''),
        'to_date'   => clean($input['to_date'] ?? ''),
    ]);

    echo json_encode([
        "status"                       => true,
        "user_id"                      => $userId,
        "substitute_counts_as_present" => true,
        "tags"                         => blfGetEventTags($con, true),
        "overall"                      => $tracking['overall'],
        "by_tag"                       => $tracking['by_tag'],
        "events"                       => $tracking['events'],
    ]);
    exit;
}

/* ================= FORGOT PASSWORD ================= */
function forgotPassword($con, $input) {
    $email = clean($input['email'] ?? '');

    $stmt = $con->prepare("SELECT sno FROM user WHERE email=?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows!=1) {
        echo json_encode(["status"=>false,"message"=>"Email not found"]);
        exit;
    }

    $token = bin2hex(random_bytes(20));
    $hashed_token = password_hash($token, PASSWORD_DEFAULT);
    $expiry = date("Y-m-d H:i:s", strtotime("+15 minutes"));

    $up = $con->prepare("UPDATE user SET reset_token=?, reset_token_expiry=? WHERE email=?");
    $up->bind_param("sss",$hashed_token,$expiry,$email);
    $up->execute();

    $link = "https://blf.co.in/reset-password.php?token=".$token;
    $body = '
        <p>You requested a password reset for your BLF account.</p>
        <p>Click the link below to reset your password:</p>
        <div class="info-box" style="background-color:#f8fafc; border-left:5px solid #065f46; padding:16px 20px; margin:20px 0; border-radius:8px; border:1px solid #cbd5e1;">
            <a href="' . htmlspecialchars($link) . '" style="color:#065f46; font-weight:700; word-break:break-all;">' . htmlspecialchars($link) . '</a>
        </div>
        <p style="font-size:13px; color:#64748b;">This link expires in <strong>15 minutes</strong>. If you did not request this, please ignore this email.</p>';
    sendBlfMail($email, 'Member', 'Password Reset - BLF Account', $body, 'data');

    echo json_encode(["status"=>true,"message"=>"Reset link sent"]);
    exit;
}

/* ================= RESET PASSWORD ================= */
function resetPassword($con, $input) {
    $token = clean($input['token'] ?? '');
    $newpass = clean($input['new_password'] ?? '');

    if (!strongPassword($newpass)) {
        echo json_encode(["status"=>false,"message"=>"Password too weak"]);
        exit;
    }

    // Find user with valid token
    $stmt = $con->prepare("SELECT sno, reset_token FROM user WHERE reset_token_expiry > NOW()");
    $stmt->execute();
    $res = $stmt->get_result();
    $found = false;
    $user_sno = 0;

    while($row = $res->fetch_assoc()) {
        if (password_verify($token, $row['reset_token'])) {
            $found = true;
            $user_sno = $row['sno'];
            break;
        }
    }

    if (!$found) {
        echo json_encode(["status"=>false,"message"=>"Invalid or Expired Token"]);
        exit;
    }
    
    $hashedPassword = password_hash($newpass, PASSWORD_BCRYPT);
    $up = $con->prepare("UPDATE user SET password=?, reset_token=NULL, reset_token_expiry=NULL WHERE sno=?");
    $up->bind_param("si",$hashedPassword,$user_sno);
    $up->execute();

    echo json_encode(["status"=>true,"message"=>"Password Reset Successful"]);
    exit;
}

/* ================= USER DASHBOARD ================= */
function userDashboard($con, $input) {

    $user_id = clean($input['sno'] ?? '');

    /* ===== USER DETAILS ===== */
    $stmt = $con->prepare("SELECT sno,name,email FROM user WHERE sno=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $userData = $stmt->get_result()->fetch_assoc();

    /* ===== REFERRAL GIVEN ===== */
    $stmt = $con->prepare("SELECT COUNT(*) as total FROM referral WHERE user_id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $ref_given = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    /* ===== REFERRAL RECEIVED ===== */
    $stmt = $con->prepare("SELECT COUNT(*) as total FROM referral WHERE referral_user_id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $ref_received = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    /* ===== THANKYOU GIVEN COUNT ===== */
    $stmt = $con->prepare("SELECT COUNT(*) as total FROM thankyou_given WHERE user_id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $thankyou_countg = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
    /* ===== THANKYOU RECEIVED COUNT ===== */
    $stmt = $con->prepare("SELECT COUNT(*) as total FROM thankyou_given WHERE given_user_id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $thankyou_countr = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    /* ===== THANKYOU TOTAL AMOUNT ===== */
    $stmt = $con->prepare("SELECT SUM(amount) as total FROM thankyou_given WHERE user_id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $thankyou_sum = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    /* ===== MEETING COUNT ===== */
    $stmt = $con->prepare("SELECT COUNT(*) as total FROM meeting_one_to_one WHERE user_id=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $meeting_count = $stmt->get_result()->fetch_assoc()['total'] ?? 0;

    echo json_encode([
        "status" => true,
        "user" => $userData,
        "referral" => [
            "given" => (int)$ref_given,
            "received" => (int)$ref_received
        ],
        "thankyou" => [
            "given_Thankyou_count" => (int)$thankyou_countg,
            "received_Thankyou_count" => (int)$thankyou_countr,
            "total_amount" => (float)$thankyou_sum
        ],
        "meeting" => [
            "total" => (int)$meeting_count
        ]
    ]);
    exit;
}

/* ================= USER DASHBOARD MONTHLY ================= */
function userDashboardMonthlyDynamic($con, $input) {

    $user_id = clean($input['sno'] ?? '');
    $period_months = (int)($input['period_months'] ?? 3);
    $specific_month = $input['month'] ?? '';

    // USER DATA
    $stmt = $con->prepare("SELECT sno,name,email,referral_code,api_token FROM user WHERE sno=?");
    $stmt->bind_param("i",$user_id);
    $stmt->execute();
    $userData = $stmt->get_result()->fetch_assoc();

    if(!$userData){
        echo json_encode(["status"=>false,"message"=>"User not found"]);
        exit;
    }

    $referral_code = $userData['referral_code'];

    // DATE RANGE
    if($specific_month){

        if(preg_match('/^\d{4}-\d{2}$/',$specific_month)){
            $start_date = date('Y-m-01',strtotime($specific_month.'-01'));
        }else{
            $start_date = date('Y-m-01',strtotime($specific_month));
        }

        $end_date = date('Y-m-t',strtotime($start_date));

    }else{

        $end_date = date('Y-m-d');
        $start_date = date('Y-m-01',strtotime("-".($period_months-1)." months"));

    }

    /* ================= VISITOR ================= */

    $stmt = $con->prepare("
        SELECT COUNT(*) as total
        FROM visitor
        WHERE join_referral_id=?
        AND date BETWEEN ? AND ?
    ");

    $stmt->bind_param("sss",$referral_code,$start_date,$end_date);
    $stmt->execute();
    $visitor_count = $stmt->get_result()->fetch_assoc()['total'] ?? 0;


    /* ================= ONE TO ONE ================= */

    $stmt = $con->prepare("
        SELECT COUNT(*) as total
        FROM meeting_one_to_one
        WHERE user_id=?
        AND meeting_date BETWEEN ? AND ?
    ");

    $stmt->bind_param("iss",$user_id,$start_date,$end_date);
    $stmt->execute();
    $person_to_person = $stmt->get_result()->fetch_assoc()['total'] ?? 0;


    /* ================= REFERRAL ================= */

    $stmt = $con->prepare("
        SELECT referral_type,COUNT(*) as total
        FROM referral
        WHERE user_id=?
        AND date BETWEEN ? AND ?
        GROUP BY referral_type
    ");

    $stmt->bind_param("iss",$user_id,$start_date,$end_date);
    $stmt->execute();
    $referral_data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $Rinside = 0;
    $Routside = 0;

    foreach($referral_data as $r){

        if($r['referral_type']=="Inside"){
            $Rinside = $r['total'];
        }

        if($r['referral_type']=="Outside"){
            $Routside = $r['total'];
        }

    }


    /* ================= THANKYOU ================= */

    $stmt = $con->prepare("
        SELECT
        SUM(CASE WHEN user_id=? THEN amount ELSE 0 END) as given_amount,
        SUM(CASE WHEN given_user_id=? THEN amount ELSE 0 END) as received_amount,
        SUM(CASE WHEN user_id=? THEN 1 ELSE 0 END) as given_count,
        SUM(CASE WHEN given_user_id=? THEN 1 ELSE 0 END) as received_count
        FROM thankyou_given
        WHERE status=1
        AND date BETWEEN ? AND ?
    ");

    $stmt->bind_param("iiiiss",$user_id,$user_id,$user_id,$user_id,$start_date,$end_date);
    $stmt->execute();
    $thankyou = $stmt->get_result()->fetch_assoc();


    /* ================= RESPONSE ================= */

    echo json_encode([
        "status"=>true,
        "user"=>$userData,
        "visitor_count"=>(int)$visitor_count,
        "person_to_person_count"=>(int)$person_to_person,

        "referral"=>[
            "inside_count"=>(int)$Rinside,
            "outside_count"=>(int)$Routside
        ],

        "thankyou"=>[
            "given_Thankyou_count"=>(int)$thankyou['given_count'],
            "received_Thankyou_count"=>(int)$thankyou['received_count'],
            "given_Thankyou_total_amount"=>(float)$thankyou['given_amount'],
            "received_Thankyou_total_amount"=>(float)$thankyou['received_amount']
        ],

        "period"=>[
            "start_date"=>$start_date,
            "end_date"=>$end_date
        ]

    ]);

    exit;
}

/* ================= INSERT REFERRAL ================= */
function insertReferral($con, $data) {
    if (!isset($data['referral_user_id']) || !is_array($data['referral_user_id']) || empty($data['referral_user_id'])) {
        echo json_encode(["status"=>false,"message"=>"referral_user_id is required and should be an array"]);
        exit;
    }

    $referralUserIds = $data['referral_user_id'];
    unset($data['referral_user_id']);

    if (empty($data)) {
        echo json_encode(["status"=>false,"message"=>"No other data provided"]);
        exit;
    }

    $cleanData = [];
    foreach ($data as $k => $v) {
        $cleanK = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
        if ($cleanK !== '') {
            $cleanData[$cleanK] = $v;
        }
    }
    $data = $cleanData;

    $cols = "`" . implode("`,`", array_keys($data)) . "`, `referral_user_id`";
    $placeholders = implode(",", array_fill(0, count($data) + 1, "?"));
    $types = str_repeat("s", count($data)) . "i";

    $stmt = $con->prepare("INSERT INTO `referral` ($cols) VALUES ($placeholders)");

    $inserted_ids = [];
    $emailQueue = [];
    foreach ($referralUserIds as $uid) {
        $values = array_values($data);
        $values[] = $uid;
        $stmt->bind_param($types, ...$values);
        if ($stmt->execute()) {
            $inserted_ids[] = $stmt->insert_id;
            $emailQueue[] = $uid;
        }
    }

    // Send instant success response to mobile app so loader closes and success message shows immediately!
    echo json_encode(["status" => true, "inserted_ids" => $inserted_ids]);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    foreach ($emailQueue as $uid) {
        @sendReferralEmailNotification($con, $data['user_id'] ?? 0, $uid, $data['referral_type'] ?? '', $data['comment'] ?? '', $data['name'] ?? '', $data['mobile'] ?? '');
    }
    exit;
}

/* ================= INSERT MEETING ================= */
function insertMeetingOneToOne($con, $data) {

    if (!isset($data['with_user_id']) || !is_array($data['with_user_id']) || empty($data['with_user_id'])) {
        echo json_encode(["status"=>false,"message"=>"with_user_id is required and should be an array"]);
        exit;
    }

    if (empty($data['user_id'])) {
        echo json_encode(["status"=>false,"message"=>"user_id is required"]);
        exit;
    }

    $withUserIds = $data['with_user_id'];
    $user_id = (int)$data['user_id'];
    unset($data['with_user_id']);

    // Photo is optional in the app; `image` column has no default (fails in MySQL strict mode)
    if (!isset($data['image'])) {
        $data['image'] = '';
    }

    if (empty($data)) {
        echo json_encode(["status"=>false,"message"=>"No other data provided"]);
        exit;
    }

    /* ================= FETCH USER NAMES ================= */

    $placeholders = implode(',', array_fill(0, count($withUserIds), '?'));
    $types = str_repeat("i", count($withUserIds));

    $stmtUser = $con->prepare("SELECT sno, name FROM user WHERE sno IN ($placeholders)");
    $stmtUser->bind_param($types, ...$withUserIds);
    $stmtUser->execute();
    $resultUser = $stmtUser->get_result();

    $userNames = [];
    while ($row = $resultUser->fetch_assoc()) {
        $userNames[$row['sno']] = $row['name'];
    }

    $allNames = implode(", ", $userNames);

    /* ================= INSERT MEETING ================= */

    $cols = implode(",", array_keys($data)) . ", with_user_id";
    $placeholdersInsert = implode(",", array_fill(0, count($data) + 1, "?"));

    $stmtMeeting = $con->prepare("INSERT INTO meeting_one_to_one ($cols) VALUES ($placeholdersInsert)");

    $inserted_ids = [];
    $emailQueue = [];

    foreach ($withUserIds as $uid) {

        $values = array_values($data);
        $values[] = (int)$uid;

        // Dynamic type detection
        $typesInsert = "";
        foreach ($values as $val) {
            $typesInsert .= is_int($val) ? "i" : "s";
        }

        $stmtMeeting->bind_param($typesInsert, ...$values);

        if ($stmtMeeting->execute()) {
            $inserted_ids[] = $stmtMeeting->insert_id;
            $emailQueue[] = $uid;
        }
    }

    if (empty($inserted_ids)) {
        echo json_encode(["status"=>false,"message"=>"Meeting insert failed"]);
        exit;
    }

    /* ================= FINAL RESPONSE ================= */

    // Send instant success response to mobile app so loader closes and success message shows immediately!
    echo json_encode([
        "status" => true,
        "message" => "Meeting created successfully",
        "inserted_meeting_ids" => $inserted_ids,
        "notified_users" => $userNames
    ]);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    $meetingImage = !empty($data['image']) ? $data['image'] : '';
    if (!empty($meetingImage) && !preg_match('~^https?://~i', $meetingImage)) {
        $meetingImage = preg_replace('~^\.\./~', '', $meetingImage);
        $baseAppUrl = defined('API_BASE_URL')
            ? preg_replace('~api/index\.php$~', '', API_BASE_URL)
            : 'https://blf.co.in/app-admin-2026-oct/';
        $meetingImage = rtrim($baseAppUrl, '/') . '/' . ltrim($meetingImage, '/');
    }

    foreach ($emailQueue as $uid) {
        @sendMeetingOneToOneEmailNotification($con, $user_id, $uid, $data['location'] ?? '', $data['meeting_date'] ?? '', $data['agenda'] ?? '', $data['meeting_summary'] ?? '', $meetingImage);
    }
    exit;
}

/* ================= INSERT THANKYOU ================= */
function insertThankYouGiven($con, $data) {
    if (!isset($data['given_user_id']) || !is_array($data['given_user_id']) || empty($data['given_user_id'])) {
        echo json_encode(["status"=>false,"message"=>"given_user_id is required and should be an array"]);
        exit;
    }

    $givenUserIds = $data['given_user_id'];
    unset($data['given_user_id']);

    if (empty($data)) {
        echo json_encode(["status"=>false,"message"=>"No other data provided"]);
        exit;
    }

    $cols = implode(",", array_keys($data)) . ", given_user_id";
    $placeholders = implode(",", array_fill(0, count($data) + 1, "?"));
    $types = str_repeat("s", count($data)) . "i";

    $stmt = $con->prepare("INSERT INTO thankyou_given ($cols) VALUES ($placeholders)");

    $inserted_ids = [];
    $emailQueue = [];
    foreach ($givenUserIds as $uid) {
        $values = array_values($data);
        $values[] = $uid;
        $stmt->bind_param($types, ...$values);
        if ($stmt->execute()) {
            $inserted_ids[] = $stmt->insert_id;
            $emailQueue[] = $uid;
        }
    }

    // Send instant success response to mobile app so loader closes and success message shows immediately!
    echo json_encode(["status" => true, "inserted_ids" => $inserted_ids]);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    foreach ($emailQueue as $uid) {
        @sendBacEmailNotification($con, $data['user_id'] ?? 0, $uid, $data['amount'] ?? 0, $data['business_category'] ?? '', $data['description'] ?? '', $data['referral_type'] ?? 'Inside');
    }
    exit;
}

/* ================= CRUD ================= */
// function insertData($con,$table,$data) {
//     if(!is_array($data) || empty($data)) {
//         echo json_encode(["status"=>false,"message"=>"Invalid data"]);
//         exit;
//     }

//     $cols = implode(",",array_keys($data));
//     $place = implode(",",array_fill(0,count($data)," ? "));
//     $types = str_repeat("s",count($data));

//     $stmt = $con->prepare("INSERT INTO `$table` ($cols) VALUES ($place)");
//     $stmt->bind_param($types,...array_values($data));
//     if ($stmt->execute()) {
//         $new_id = $stmt->insert_id;

//         if ($table === 'feedback_testimonial') {
//             @sendAppreciationEmailNotification($con, $data['user_id'] ?? 0, $data['member_id'] ?? 0, $data['message'] ?? '');
//         }

//         if ($table === 'notification') {
//             if (!empty($data['notification_detail'])) {
//                 $data['notification_detail'] = fcmNormalizeNotificationDetail($data['notification_detail']);
//             }
//             @fcmSendNotificationByNotificationId($con, $new_id);
//         }

//         echo json_encode(["status"=>true,"id"=>$new_id]);
//         exit;
//     } else {
//         echo json_encode(["status"=>false,"message"=>"Insert Failed"]);
//         exit;
//     }
// }

function insertData($con, $table, $data) {

    if(!is_array($data) || empty($data)) {
        echo json_encode([
            "status" => false,
            "message" => "Invalid data"
        ]);
        exit;
    }

    /* =========================================================
       GALLERY LIMIT CHECK
       Maximum:
       - 5 Images per user
       - 2 Videos per user
       ========================================================= */
    if ($table === 'gallery') 
    {
    
        $user_id  = intval($data['user_id'] ?? 0);
        $file_name = trim($data['file_name'] ?? '');
    
        if ($user_id <= 0) {
            echo json_encode([
                "status" => false,
                "message" => "Invalid user_id"
            ]);
            exit;
        }
    
        if ($file_name === '') {
            echo json_encode([
                "status" => false,
                "message" => "File name is required"
            ]);
            exit;
        }
    
        $extension = strtolower(pathinfo(parse_url($file_name, PHP_URL_PATH), PATHINFO_EXTENSION));
    
        $image_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $video_extensions = ['mp4', 'mov', 'avi', 'mkv', 'webm'];
    
        /* ================= IMAGE ================= */
    
        if (in_array($extension, $image_extensions, true)) {
    
            $stmt = $con->prepare("
                SELECT COUNT(*) AS total
                FROM `gallery`
                WHERE user_id = ?
                AND LOWER(
                    SUBSTRING_INDEX(
                        file_name,
                        '.',
                        -1
                    )
                ) IN ('jpg','jpeg','png','gif','webp')
            ");
    
            if (!$stmt) {
                echo json_encode([
                    "status" => false,
                    "message" => "Gallery limit check failed."
                ]);
                exit;
            }
    
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
    
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
    
            $image_count = intval($row['total'] ?? 0);
    
            $stmt->close();
    
            if ($image_count >= 5) {
                echo json_encode([
                    "status" => false,
                    "message" => "Image limit full. Maximum 5 images are allowed for this user."
                ]);
                exit;
            }
    
        /* ================= VIDEO ================= */
    
        } elseif (in_array($extension, $video_extensions, true)) {
    
            $stmt = $con->prepare("
                SELECT COUNT(*) AS total
                FROM `gallery`
                WHERE user_id = ?
                AND LOWER(
                    SUBSTRING_INDEX(
                        file_name,
                        '.',
                        -1
                    )
                ) IN ('mp4','mov','avi','mkv','webm')
            ");
    
            if (!$stmt) {
                echo json_encode([
                    "status" => false,
                    "message" => "Gallery limit check failed."
                ]);
                exit;
            }
    
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
    
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
    
            $video_count = intval($row['total'] ?? 0);
    
            $stmt->close();
    
            if ($video_count >= 2) {
                echo json_encode([
                    "status" => false,
                    "message" => "Video limit full. Maximum 2 videos are allowed for this user."
                ]);
                exit;
            }
    
        } else {
    
            echo json_encode([
                "status" => false,
                "message" => "Unsupported gallery file type."
            ]);
            exit;
        }
    }


    /* ================= USER: 1-YEAR MEMBERSHIP ================= */
    // 365 days incl. joining day -> Joining Date + 364 days (e.g. 13 Apr 2026 -> 12 Apr 2027)
    $joinTs = !empty($data['date']) && strtotime($data['date']) ? strtotime($data['date']) : time();
    if ($table === 'user' && empty($data['subscription_expired'])) {
        $data['subscription_expired'] = date('Y-m-d', strtotime('+364 days', $joinTs));
    }

    // Ensure new user passwords inserted via CRUD action are never stored in plaintext
    if ($table === 'user' && !empty($data['password'])) {
        $pInfo = password_get_info($data['password']);
        if (empty($pInfo['algo'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }
    }

    /* ================= NORMAL INSERT ================= */

    if ($table === 'support') {
        $data = blfPrepareSupportInsertData($con, $data, isAdminRequest($con));
        if (empty($data)) {
            echo json_encode([
                "status" => false,
                "message" => "Invalid support payload"
            ]);
            exit;
        }
    }

    $escapedCols = array_map(function($col) {
        return "`" . preg_replace('/[^a-zA-Z0-9_]/', '', (string)$col) . "`";
    }, array_keys($data));
    $cols = implode(",", $escapedCols);
    $place = implode(",", array_fill(0, count($data), " ? "));
    $types = str_repeat("s", count($data));

    $stmt = $con->prepare(
        "INSERT INTO `$table` ($cols) VALUES ($place)"
    );

    $stmt->bind_param($types, ...array_values($data));

    if ($stmt->execute()) {

        $new_id = $stmt->insert_id;

        if ($table === 'user' && $new_id > 0) {
            $regJoinDate = date('Y-m-d', $joinTs);
            $regExpDate  = $data['subscription_expired'];
            $subLog = @$con->prepare("INSERT INTO `user_subscriptions` (`user_id`, `joining_date`, `expiry_date`, `status`, `remarks`, `updated_by`) VALUES (?, ?, ?, 1, 'Initial 1-Year Membership on Registration', 'system')");
            if ($subLog) {
                $subLog->bind_param("iss", $new_id, $regJoinDate, $regExpDate);
                @$subLog->execute();
                @$subLog->close();
            }
        }

        if ($table === 'feedback_testimonial') {
            @sendAppreciationEmailNotification(
                $con,
                $data['user_id'] ?? 0,
                $data['member_id'] ?? 0,
                $data['message'] ?? ''
            );
        }

        $supportMailSent = null;
        if ($table === 'support' && $new_id > 0) {
            $supportMailSent = (bool)@blfSendSupportCreatedEmail($con, $new_id, $data);
        }

        if ($table === 'notification') {

            if (!empty($data['notification_detail'])) {
                $data['notification_detail'] =
                    fcmNormalizeNotificationDetail(
                        $data['notification_detail']
                    );
            }

            @fcmSendNotificationByNotificationId(
                $con,
                $new_id
            );
        }

        $resp = [
            "status" => true,
            "id" => $new_id
        ];
        if ($supportMailSent !== null) {
            $resp["support_mail_sent"] = $supportMailSent;
        }
        echo json_encode($resp);

        exit;

    } else {

        echo json_encode([
            "status" => false,
            "message" => "Insert Failed"
        ]);

        exit;
    }
}

/* Admin panel sends its admin token in the Authorization header; the app does not */
function isAdminRequest($con) {
    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders(), CASE_LOWER) : [];
    $token = trim($headers['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
    if ($token === '') {
        return false;
    }
    $stmt = $con->prepare("SELECT sno FROM admin WHERE token=? AND token != '' LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    return $stmt->get_result()->num_rows > 0;
}

function updateData($con,$table,$data,$where) {
    if(!is_array($data) || empty($data) || !is_array($where) || empty($where)) {
        echo json_encode(["status"=>false,"message"=>"Invalid data or where"]);
        exit;
    }

    // Admin-only member fields: app users cannot change these (UI shows them read-only)
    if ($table === 'user' && !isAdminRequest($con)) {
        $adminOnlyFields = [
            'email', 'mobile', 'business_name', 'business_category',
            'status', 'subscription_expired', 'grace_until', 'auto_block_on_expiry', 'date', 'group_create_limit'
        ];
        // Column names are case-insensitive in MySQL ("EMAIL" == "email")
        foreach (array_keys($data) as $k) {
            if (in_array(strtolower(trim($k, " `")), $adminOnlyFields, true)) {
                unset($data[$k]);
            }
        }
        if (empty($data)) {
            echo json_encode(["status"=>true,"message"=>"Nothing to update"]);
            exit;
        }
    }

    if ($table === 'notification' && isset($data['notification_detail'])) {
        $data['notification_detail'] = fcmNormalizeNotificationDetail($data['notification_detail']);
    }

    // Ensure updated user passwords are securely hashed (skip if already hashed or empty)
    if ($table === 'user' && isset($data['password'])) {
        if ($data['password'] === '') {
            unset($data['password']);
        } else {
            $pInfo = password_get_info($data['password']);
            if (empty($pInfo['algo'])) {
                $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
            }
        }
    }

    $set=[]; $w=[];
    foreach($data as $k=>$v) {
        $cleanK = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
        if ($cleanK !== '') {
            $set[]="`$cleanK`=?";
        }
    }
    foreach($where as $k=>$v) {
        $cleanK = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
        if ($cleanK !== '') {
            $w[]="`$cleanK`=?";
        }
    }

    $values=array_merge(array_values($data),array_values($where));
    $types=str_repeat("s",count($values));

    $sql="UPDATE `$table` SET ".implode(",",$set)." WHERE ".implode(" AND ",$w);
    $stmt=$con->prepare($sql);
    $stmt->bind_param($types,...$values);
    $stmt->execute();

    echo json_encode(["status"=>true,"message"=>"Updated"]);
    exit;
}
function blfFilterAssignedEventNotifications($con, $rows) {
    if (empty($rows) || !$con) {
        return $rows;
    }
    $eventsById = [];
    $eventsByTitle = [];
    $evRes = @$con->query("SELECT sno, name, user_id FROM `admin_event_create`");
    if ($evRes) {
        while ($ev = $evRes->fetch_assoc()) {
            $eventsById[(int)$ev['sno']] = (string)($ev['user_id'] ?? '');
            $tKey = strtolower(trim((string)($ev['name'] ?? '')));
            if ($tKey !== '') {
                $eventsByTitle[$tKey][] = (string)($ev['user_id'] ?? '');
            }
        }
        $evRes->free();
    }

    $isUserAssigned = function ($rawIds, $uid) {
        $rawIds = trim((string)$rawIds);
        if ($rawIds === '') return false;
        if (strtolower($rawIds) === 'all' || $rawIds === '0') return true;
        $assigned = array_filter(array_map('intval', explode(',', $rawIds)));
        return in_array((int)$uid, $assigned, true);
    };

    $filtered = [];
    foreach ($rows as $r) {
        $uploadBy = strtolower(trim((string)($r['upload_by'] ?? '')));
        $uid = (int)($r['user_id'] ?? 0);
        $eid = (int)($r['event_id'] ?? 0);
        if (($uploadBy === 'admin' || $uploadBy === 'system') && $uid > 0) {
            if ($eid > 0) {
                if (!isset($eventsById[$eid]) || !$isUserAssigned($eventsById[$eid], $uid)) {
                    continue;
                }
            } elseif (strtolower(trim((string)($r['notification_type'] ?? ''))) === 'once') {
                $nTitle = strtolower(trim((string)($r['notification_title'] ?? '')));
                if ($nTitle !== '' && isset($eventsByTitle[$nTitle])) {
                    $anyMatch = false;
                    foreach ($eventsByTitle[$nTitle] as $rawUids) {
                        if ($isUserAssigned($rawUids, $uid)) {
                            $anyMatch = true;
                            break;
                        }
                    }
                    if (!$anyMatch) {
                        continue;
                    }
                }
            }
        }
        $filtered[] = $r;
    }
    return $filtered;
}

function fetchData($con,$table,$where=[]) {
    $sql="SELECT * FROM `$table`";
    $values=[];
    if($where){
        $w=[];
        foreach($where as $k=>$v){
            $cleanK = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
            if ($cleanK !== '') {
                $w[]="`$cleanK`=?";
                $values[]=$v;
            }
        }
        if(!empty($w)){
            $sql.=" WHERE ".implode(" AND ",$w);
        }
    }
    $sql.=" ORDER BY sno DESC";
    $stmt=$con->prepare($sql);
    if($values){
        $types=str_repeat("s",count($values));
        $stmt->bind_param($types,...$values);
    }
    $stmt->execute();
    $res=$stmt->get_result();
    $rows=$res->fetch_all(MYSQLI_ASSOC);
    if ($table === 'notification') {
        $rows = blfFilterAssignedEventNotifications($con, $rows);
    }
    echo json_encode(["status"=>true,"data"=>$rows]);
    exit;
}
function fetchDataWithFilters($con, $table, $where = [], $filters = [], $order_by = [], $pagination = []) {
    $sql = "SELECT * FROM `$table`";
    $values = [];
    $types = '';
    $w = [];

    // Exact match conditions (sanitized column names)
    if ($where) {
        foreach ($where as $k => $v) {
            $cleanK = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
            if ($cleanK !== '') {
                $w[] = "`$cleanK` = ?";
                $values[] = $v;
                $types .= "s";
            }
        }
    }

    // Custom filters (like date comparisons)
    if ($filters) {
        foreach ($filters as $k => $v) {
            if ($k === 'notification_push_date_after') {
                $w[] = "notification_push_date >= ?";
                $values[] = $v;
                $types .= "s";
            }
            if ($k === 'user_id_not') {
                $w[] = "user_id != ?";
                $values[] = $v;
                $types .= "s";
            }
            // future filters can be added here
        }
    }

    // Combine WHERE conditions
    if ($w) {
        $sql .= " WHERE " . implode(" AND ", $w);
    }

    // ORDER BY
    $allowed_order_fields = ['notification_push_date', 'sno', 'user_id']; // whitelist for safety
    if ($order_by && isset($order_by['field'], $order_by['direction']) && in_array($order_by['field'], $allowed_order_fields)) {
        $dir = strtoupper($order_by['direction']) === 'DESC' ? 'DESC' : 'ASC';
        $sql .= " ORDER BY " . $order_by['field'] . " $dir";
    }

    // Pagination
    if ($pagination && isset($pagination['limit'], $pagination['offset'])) {
        $sql .= " LIMIT ? OFFSET ?";
        $values[] = (int)$pagination['limit'];
        $values[] = (int)$pagination['offset'];
        $types .= "ii"; // integer types
    }

    // Prepare and execute
    $stmt = $con->prepare($sql);
    if (!$stmt) {
        echo json_encode(["status" => false, "error" => $con->error]);
        exit;
    }

    if ($values) {
        $stmt->bind_param($types, ...$values);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    if ($table === 'notification') {
        $rows = blfFilterAssignedEventNotifications($con, $rows);
    }

    echo json_encode([
        "status" => true,
        "data" => $rows,
        "message" => empty($rows) ? "No records found" : ""
    ]);
    exit;
}
function searchDynamic($con, $input) {

    $table = trim($input['table'] ?? '');
    $fields = $input['fields'] ?? [];
    $query  = trim($input['query'] ?? '');
    $limit  = (int)($input['limit'] ?? 10);
    $offset = (int)($input['offset'] ?? 0);

    // Table whitelist check
    $allowedTables = [
        "admin","admin_event_create","notification","join","group","group_join","group_post","group_post_comment",
        "meeting_one_to_one","referral","thankyou_given","support","feedback_testimonial",
        "user","visitor"
    ];

    if (!$table || !in_array($table, $allowedTables)) {
        echo json_encode(["status"=>false,"message"=>"Invalid Table"]);
        exit;
    }

    if (!$query || empty($fields) || !is_array($fields)) {
        echo json_encode(["status"=>false,"message"=>"Query and fields required"]);
        exit;
    }

    // Validate fields (only letters, numbers, underscores)
    foreach ($fields as $f) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $f)) {
            echo json_encode(["status"=>false,"message"=>"Invalid field: $f"]);
            exit;
        }
    }

    // Build SQL
    $likeClauses = [];
    foreach ($fields as $f) {
        $likeClauses[] = "$f LIKE ?";
    }

    $sql = "SELECT * FROM `$table` WHERE " . implode(" OR ", $likeClauses) . " ORDER BY sno DESC LIMIT ? OFFSET ?";
    
    $stmt = $con->prepare($sql);

    // Bind parameters dynamically
    $types = str_repeat("s", count($fields)) . "ii"; // fields = s, limit+offset = i
    $params = array_map(fn($q)=>"%$q%", array_fill(0, count($fields), $query));
    $params[] = $limit;
    $params[] = $offset;

    $stmt->bind_param($types, ...$params);
    $stmt->execute();

    $res = $stmt->get_result();
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    if ($table === 'notification') {
        $rows = blfFilterAssignedEventNotifications($con, $rows);
    }

    echo json_encode([
        "status" => true,
        "total" => count($rows),
        "data" => $rows
    ]);
    exit;
}

/* ================= Count Rows ================= */
function countTableRows($con, $table, $input = []) {

    global $allowedTables;

    $where      = $input['where'] ?? [];
    $dateField  = $input['date_field'] ?? '';
    $lastMonths = $input['last_months'] ?? 0;

    // Table whitelist check
    if (!in_array($table, $allowedTables)) {
        echo json_encode(["status"=>false,"message"=>"Invalid Table"]);
        exit;
    }

    $sql = "SELECT COUNT(*) as total FROM `$table`";
    $values = [];
    $conditions = [];

    // Normal WHERE conditions
    if (!empty($where)) {
        foreach ($where as $k => $v) {
            $conditions[] = "$k=?";
            $values[] = $v;
        }
    }

    // Date filter (last X months)
    if (!empty($dateField) && !empty($lastMonths)) {

        // Basic field validation (security)
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $dateField)) {
            echo json_encode(["status"=>false,"message"=>"Invalid Date Field"]);
            exit;
        }

        $conditions[] = "$dateField >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)";
        $values[] = (int)$lastMonths;
    }

    // Add WHERE clause if conditions exist
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $stmt = $con->prepare($sql);

    if (!empty($values)) {

        // Build types dynamically
        $types = "";
        foreach ($values as $val) {
            $types .= is_int($val) ? "i" : "s";
        }

        $stmt->bind_param($types, ...$values);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    echo json_encode([
        "status" => true,
        "table"  => $table,
        "count"  => (int)($row['total'] ?? 0)
    ]);
    exit;
}

/* ================= SUM Field value ================= */
function sumTableField($con, $table, $input) {

    global $allowedTables;

    $field = $input['field'] ?? '';
    $where = $input['where'] ?? [];
    $dateField = $input['date_field'] ?? '';
    $lastMonths = $input['last_months'] ?? 0;

    if (!in_array($table, $allowedTables)) {
        echo json_encode(["status"=>false,"message"=>"Invalid Table"]);
        exit;
    }

    if (empty($field)) {
        echo json_encode(["status"=>false,"message"=>"Field is required"]);
        exit;
    }

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $field)) {
        echo json_encode(["status"=>false,"message"=>"Invalid Field"]);
        exit;
    }

    $sql = "SELECT SUM($field) as total_sum FROM `$table`";
    $values = [];
    $conditions = [];

    // Normal WHERE conditions
    foreach ($where as $k => $v) {
        $conditions[] = "$k=?";
        $values[] = $v;
    }

    // Last X months condition
    if (!empty($dateField) && !empty($lastMonths)) {
        $conditions[] = "$dateField >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)";
        $values[] = $lastMonths;
    }

    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $stmt = $con->prepare($sql);

    if (!empty($values)) {
        $types = str_repeat("s", count($values));
        $stmt->bind_param($types, ...$values);
    }

    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();

    echo json_encode([
        "status" => true,
        "sum" => (float)($row['total_sum'] ?? 0)
    ]);
    exit;
}

/* ================= DEELETE RECORDS ================= */
function deleteData($con, $table, $input) {

    global $allowedTables;

    $id = (int)($input['id'] ?? 0);

    if (!in_array($table, $allowedTables, true)) {
        echo json_encode(["status"=>false,"message"=>"Invalid Table"]);
        exit;
    }

    // Critical identity protection: regular users/guests cannot delete accounts
    if (in_array($table, ['admin', 'user'], true) && !isAdminRequest($con)) {
        echo json_encode(["status"=>false,"message"=>"Unauthorized action"]);
        exit;
    }

    if (!$id || $id <= 0) {
        echo json_encode(["status"=>false,"message"=>"ID (sno) is required"]);
        exit;
    }

    $stmt = $con->prepare("DELETE FROM `$table` WHERE sno=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo json_encode(["status"=>true,"message"=>"Deleted Successfully"]);
    } else {
        echo json_encode(["status"=>false,"message"=>"No row found with this ID"]);
    }
    exit;
}

/* ================= NOTIFICATIONS ================= */

/**
 * Add notification
 */
function addNotification($con, $data) 
{
    if (!isset($data['user_id'],$data['notification_type'],$data['notification_title'],$data['notification_detail'],$data['notification_push_date'])) {
        echo json_encode(["status"=>false,"message"=>"Missing Fields"]);
        exit;
    }

    $now = date("Y-m-d H:i:s");

    $stmt = $con->prepare(
        "INSERT INTO notification (user_id, notification_type, notification_title, notification_detail, notification_push_date, date) 
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $data['notification_detail'] = fcmNormalizeNotificationDetail($data['notification_detail']);

    $stmt->bind_param(
        "isssss",
        $data['user_id'],
        $data['notification_type'],
        $data['notification_title'],
        $data['notification_detail'],
        $data['notification_push_date'],
        $now
    );

    if ($stmt->execute()) {
        $insert_id = $stmt->insert_id;
        @fcmSendNotificationByNotificationId($con, $insert_id);
        echo json_encode(["status"=>true,"id"=>$insert_id]);
    } else {
        echo json_encode(["status"=>false,"message"=>"Insert Failed"]);
    }
    exit;
}
/**
 * Process notifications for a user
 * Marks 'once' notifications as seen, and updates 'yearly' notifications for next year
 */
function processNotification($con, $user_sno, $notification_id)
{
    if(empty($notification_id)) {
        echo json_encode(["status"=>false,"message"=>"Notification ID missing"]);
        exit;
    }

    // Fetch notification info
    $stmt = $con->prepare("SELECT notification_type, notification_push_date FROM notification WHERE sno=? AND user_id=?");
    $stmt->bind_param("ii", $notification_id, $user_sno);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if (!$res) {
        echo json_encode(["status"=>false,"message"=>"Notification not found"]);
        exit;
    }

    if ($res['notification_type'] === 'once') {

        // Mark once notification as seen
        $stmt2 = $con->prepare("UPDATE notification SET user_seen=1 WHERE sno=?");
        $stmt2->bind_param("i", $notification_id);
        $stmt2->execute();

    } elseif ($res['notification_type'] === 'yearly') {

        // Update next year's push date
        $current_date = new DateTime($res['notification_push_date']);
        $current_date->modify('+1 year');
        $next_year_date = $current_date->format('Y-m-d H:i:s');

        $stmt2 = $con->prepare("UPDATE notification SET notification_push_date=? WHERE sno=?");
        $stmt2->bind_param("si", $next_year_date, $notification_id);
        $stmt2->execute();
    }

    echo json_encode([
        "status" => true,
        "message" => "Notification processed"
    ]);
    exit;
}

// ─── BAC Email Notification Helper ──────────────────────────────────────────
function sendBacEmailNotification($con, $sender_user_id, $recipient_user_id, $amount, $category = '', $description = '', $ref_type = 'Inside') {
    $s_res = @$con->query("SELECT name, business_name FROM user WHERE sno = " . intval($sender_user_id));
    $r_res = @$con->query("SELECT name, email FROM user WHERE sno = " . intval($recipient_user_id));

    if ($s_res && $r_res) {
        $sender = $s_res->fetch_assoc();
        $recipient = $r_res->fetch_assoc();

        if ($sender && $recipient) {
            $toEmail = trim($recipient['email']);
            $toName  = htmlspecialchars($recipient['name']);
            
            if (!empty($toEmail) && filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                $senderName = htmlspecialchars($sender['name']);
                $senderBiz  = !empty($sender['business_name']) ? htmlspecialchars($sender['business_name']) : 'BLF Member';
                $fmtAmount  = '₹ ' . number_format(floatval($amount), 2);
                $curDate    = date('d M Y');

                $subject = "🌟 BUSINESS ACKNOWLEDGEMENT SLIP: {$fmtAmount} from {$senderName}";

                $contentBody = '
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width:560px; margin:0 auto; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div style="background:linear-gradient(135deg, #065f46 0%, #047857 100%); color:#ffffff; padding:18px 20px; text-align:center;">
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-bottom:4px;">==================================</div>
                        <div style="font-size:18px; font-weight:800; letter-spacing:0.5px;">🌟 BUSINESS ACKNOWLEDGEMENT SLIP 🌟</div>
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-top:4px;">==================================</div>
                    </div>
                    
                    <div style="padding:24px;">
                        <table style="width:100%; border-collapse:collapse; font-size:14px; line-height:1.6;">
                            <tr>
                                <td style="padding:10px 0; color:#475569; width:42%; vertical-align:top;">👤 <strong>Given By:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700;">' . $senderName . ' <span style="font-weight:400; color:#64748b;">(' . $senderBiz . ')</span></td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">👤 <strong>Given To:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700; border-top:1px solid #f1f5f9;">' . $toName . '</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">💰 <strong>Business Amount:</strong></td>
                                <td style="padding:10px 0; color:#047857; font-weight:800; font-size:17px; border-top:1px solid #f1f5f9;">' . $fmtAmount . '</td>
                            </tr>
                            ' . (!empty($category) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📂 <strong>Business Category:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . htmlspecialchars($category) . '</td>
                            </tr>' : '') . '
                            ' . (!empty($ref_type) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📈 <strong>Referral Type:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . htmlspecialchars($ref_type) . '</td>
                            </tr>' : '') . '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📅 <strong>Date:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . $curDate . '</td>
                            </tr>
                            ' . (!empty($description) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📝 <strong>Description:</strong></td>
                                <td style="padding:10px 0; color:#334155; border-top:1px solid #f1f5f9;">' . nl2br(htmlspecialchars($description)) . '</td>
                            </tr>' : '') . '
                        </table>
                    </div>

                    <div style="background:#f8fafc; padding:14px 20px; border-top:1px solid #e2e8f0; text-align:center; font-size:12px; color:#64748b; font-style:italic;">
                        🏢 Shared via Business Leaders Forum (BLF) Application
                    </div>
                </div>';

                sendBlfMail($toEmail, $toName, $subject, $contentBody, 'data');
            }
        }
    }
}

// ─── Referral Email Notification Helper ──────────────────────────────────────
function sendReferralEmailNotification($con, $sender_user_id, $recipient_user_id, $ref_type = '', $comment = '', $pName = '', $pMobile = '') {
    $s_res = @$con->query("SELECT name, business_name FROM user WHERE sno = " . intval($sender_user_id));
    $r_res = @$con->query("SELECT name, email FROM user WHERE sno = " . intval($recipient_user_id));

    if ($s_res && $r_res) {
        $sender = $s_res->fetch_assoc();
        $recipient = $r_res->fetch_assoc();

        if ($sender && $recipient) {
            $toEmail = trim($recipient['email']);
            $toName  = htmlspecialchars($recipient['name']);
            
            if (!empty($toEmail) && filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                $senderName = htmlspecialchars($sender['name']);
                $senderBiz  = !empty($sender['business_name']) ? htmlspecialchars($sender['business_name']) : 'BLF Member';
                $curDate    = date('d M Y');

                $subject = "📢 BLF REFERRAL SLIP: New Referral from {$senderName}";

                $contentBody = '
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width:560px; margin:0 auto; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div style="background:linear-gradient(135deg, #065f46 0%, #047857 100%); color:#ffffff; padding:18px 20px; text-align:center;">
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-bottom:4px;">==================================</div>
                        <div style="font-size:18px; font-weight:800; letter-spacing:0.5px;">📢 BLF REFERRAL SLIP 🌟</div>
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-top:4px;">==================================</div>
                    </div>
                    
                    <div style="padding:24px;">
                        <table style="width:100%; border-collapse:collapse; font-size:14px; line-height:1.6;">
                            <tr>
                                <td style="padding:10px 0; color:#475569; width:42%; vertical-align:top;">👤 <strong>Given By:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700;">' . $senderName . ' <span style="font-weight:400; color:#64748b;">(' . $senderBiz . ')</span></td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">👤 <strong>Given To:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700; border-top:1px solid #f1f5f9;">' . $toName . '</td>
                            </tr>
                            ' . (!empty($ref_type) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📈 <strong>Referral Type:</strong></td>
                                <td style="padding:10px 0; color:#047857; font-weight:700; border-top:1px solid #f1f5f9;">' . htmlspecialchars($ref_type) . '</td>
                            </tr>' : '') . '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📊 <strong>Referral Status:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">New Referral</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📅 <strong>Referral Date:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . $curDate . '</td>
                            </tr>
                            ' . (!empty($pName) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">👤 <strong>Name:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700; border-top:1px solid #f1f5f9;">' . htmlspecialchars($pName) . '</td>
                            </tr>' : '') . '
                            ' . (!empty($pMobile) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📞 <strong>Phone:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;"><a href="tel:' . htmlspecialchars($pMobile) . '" style="color:#047857; text-decoration:none; font-weight:700;">' . htmlspecialchars($pMobile) . '</a></td>
                            </tr>' : '') . '
                            ' . (!empty($comment) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">💬 <strong>Comment:</strong></td>
                                <td style="padding:10px 0; color:#334155; border-top:1px solid #f1f5f9;">' . nl2br(htmlspecialchars($comment)) . '</td>
                            </tr>' : '') . '
                        </table>
                    </div>

                    <div style="background:#f8fafc; padding:14px 20px; border-top:1px solid #e2e8f0; text-align:center; font-size:12px; color:#64748b; font-style:italic;">
                        🏢 Shared via Business Leaders Forum (BLF) Application
                    </div>
                </div>';

                sendBlfMail($toEmail, $toName, $subject, $contentBody, 'data');
            }
        }
    }
}

// ─── Product Appreciation / Testimonial Email Notification Helper ────────────
function sendAppreciationEmailNotification($con, $sender_user_id, $recipient_user_id, $message = '') {
    $s_res = @$con->query("SELECT name, business_name FROM user WHERE sno = " . intval($sender_user_id));
    $r_res = @$con->query("SELECT name, email FROM user WHERE sno = " . intval($recipient_user_id));

    if ($s_res && $r_res) {
        $sender = $s_res->fetch_assoc();
        $recipient = $r_res->fetch_assoc();

        if ($sender && $recipient) {
            $toEmail = trim($recipient['email']);
            $toName  = htmlspecialchars($recipient['name']);
            
            if (!empty($toEmail) && filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                $senderName = htmlspecialchars($sender['name']);
                $senderBiz  = !empty($sender['business_name']) ? htmlspecialchars($sender['business_name']) : 'BLF Member';
                $curDate    = date('d M Y');

                $subject = "⭐ BLF TESTIMONIAL SLIP: Appreciation from {$senderName}";

                $contentBody = '
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width:560px; margin:0 auto; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div style="background:linear-gradient(135deg, #065f46 0%, #047857 100%); color:#ffffff; padding:18px 20px; text-align:center;">
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-bottom:4px;">==================================</div>
                        <div style="font-size:18px; font-weight:800; letter-spacing:0.5px;">⭐ BLF TESTIMONIAL SLIP ⭐</div>
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-top:4px;">==================================</div>
                    </div>
                    
                    <div style="padding:24px;">
                        <table style="width:100%; border-collapse:collapse; font-size:14px; line-height:1.6;">
                            <tr>
                                <td style="padding:10px 0; color:#475569; width:42%; vertical-align:top;">👤 <strong>Given By:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700;">' . $senderName . ' <span style="font-weight:400; color:#64748b;">(' . $senderBiz . ')</span></td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">👤 <strong>Given To:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700; border-top:1px solid #f1f5f9;">' . $toName . '</td>
                            </tr>
                            ' . (!empty($message) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📝 <strong>Testimonial:</strong></td>
                                <td style="padding:10px 0; color:#334155; font-style:italic; border-top:1px solid #f1f5f9;">&ldquo;' . nl2br(htmlspecialchars($message)) . '&rdquo;</td>
                            </tr>' : '') . '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📅 <strong>Date:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . $curDate . '</td>
                            </tr>
                        </table>
                    </div>

                    <div style="background:#f8fafc; padding:14px 20px; border-top:1px solid #e2e8f0; text-align:center; font-size:12px; color:#64748b; font-style:italic;">
                        🏢 Shared via Business Leaders Forum (BLF) Application
                    </div>
                </div>';

                sendBlfMail($toEmail, $toName, $subject, $contentBody, 'data');
            }
        }
    }
}

// ─── 1-to-1 / P2P Meeting Email Notification Helper ──────────────────────────
function sendMeetingOneToOneEmailNotification($con, $sender_user_id, $recipient_user_id, $location = '', $meeting_date = '', $agenda = '', $summary = '', $image_url = '') {
    $s_res = @$con->query("SELECT name, business_name FROM user WHERE sno = " . intval($sender_user_id));
    $r_res = @$con->query("SELECT name, email FROM user WHERE sno = " . intval($recipient_user_id));

    if ($s_res && $r_res) {
        $sender = $s_res->fetch_assoc();
        $recipient = $r_res->fetch_assoc();

        if ($sender && $recipient) {
            $toEmail = trim($recipient['email']);
            $toName  = htmlspecialchars($recipient['name']);
            
            if (!empty($toEmail) && filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                $senderName = htmlspecialchars($sender['name']);
                $senderBiz  = !empty($sender['business_name']) ? htmlspecialchars($sender['business_name']) : 'BLF Member';
                $curMeetingDate = !empty($meeting_date) ? htmlspecialchars($meeting_date) : date('d M Y');

                $subject = "🤝 BLF P2P MEETING SLIP: Meeting with {$senderName}";

                $contentBody = '
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:12px; overflow:hidden; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width:560px; margin:0 auto; box-shadow:0 4px 6px -1px rgba(0,0,0,0.05);">
                    <div style="background:linear-gradient(135deg, #065f46 0%, #047857 100%); color:#ffffff; padding:18px 20px; text-align:center;">
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-bottom:4px;">==================================</div>
                        <div style="font-size:18px; font-weight:800; letter-spacing:0.5px;">🤝 BLF P2P MEETING SLIP 🌟</div>
                        <div style="font-size:12px; letter-spacing:2px; opacity:0.85; margin-top:4px;">==================================</div>
                    </div>
                    
                    <div style="padding:24px;">
                        <table style="width:100%; border-collapse:collapse; font-size:14px; line-height:1.6;">
                            <tr>
                                <td style="padding:10px 0; color:#475569; width:42%; vertical-align:top;">👤 <strong>Met With:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700;">' . $toName . '</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">🙋‍♂️ <strong>Initiated By:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:700; border-top:1px solid #f1f5f9;">' . $senderName . ' <span style="font-weight:400; color:#64748b;">(' . $senderBiz . ')</span></td>
                            </tr>
                            ' . (!empty($location) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📍 <strong>Meeting Location:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . htmlspecialchars($location) . '</td>
                            </tr>' : '') . '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📅 <strong>Meeting Date:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . $curMeetingDate . '</td>
                            </tr>
                            ' . (!empty($agenda) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📋 <strong>Agenda:</strong></td>
                                <td style="padding:10px 0; color:#0f172a; font-weight:600; border-top:1px solid #f1f5f9;">' . htmlspecialchars($agenda) . '</td>
                            </tr>' : '') . '
                            ' . (!empty($summary) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📝 <strong>Meeting Summary:</strong></td>
                                <td style="padding:10px 0; color:#334155; border-top:1px solid #f1f5f9;">' . nl2br(htmlspecialchars($summary)) . '</td>
                            </tr>' : '') . '
                            ' . (!empty($image_url) ? '
                            <tr>
                                <td style="padding:10px 0; color:#475569; border-top:1px solid #f1f5f9; vertical-align:top;">📸 <strong>Meeting Photo:</strong></td>
                                <td style="padding:10px 0; border-top:1px solid #f1f5f9;"><a href="' . htmlspecialchars($image_url) . '" target="_blank" style="color:#047857; font-weight:700; text-decoration:none;">View Meeting Photo</a></td>
                            </tr>' : '') . '
                        </table>
                    </div>

                    <div style="background:#f8fafc; padding:14px 20px; border-top:1px solid #e2e8f0; text-align:center; font-size:12px; color:#64748b; font-style:italic;">
                        🏢 Shared via Business Leaders Forum (BLF) Application
                    </div>
                </div>';

                sendBlfMail($toEmail, $toName, $subject, $contentBody, 'data');
            }
        }
    }
}
?>

