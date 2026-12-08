# Change 10: Smart Subscription Date Auto-Calculation & Stacking System

## 1. Target Files
1. `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`
2. `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php`
3. `api/index.php`

---

## 2. Business Logic & Calculation Formula

### Rule A: Inclusive 1-Year Membership Term
- A standard 1-year membership starting on `05-Oct-2026` is valid through and inclusive of 365 days, expiring on `04-Oct-2027` (`+1 year - 1 day`).

### Rule B: Smart Renewal Stacking (Queueing)
- If an active member whose plan expires on `04-Oct-2027` renews early on `16-Mar-2027`, the new renewal does **NOT** start from today.
- It **stacks on top of the existing expiry date**:
  `2027-10-04 + 1 year` => `2028-10-04`.
  **Zero remaining days are lost.**

### Rule C: Expired Member Renewal
- If an already expired member renews today, fresh 1-year validity starts from today:
  `Today + 1 year - 1 day`.

### Rule D: Admin Edit Modal Auto-Calculation
- When an admin selects or changes the **Joining Date** in the Edit Modal, JavaScript automatically sets the **Expiry Date** to `Joining Date + 1 Year - 1 Day` with real-time visual confirmation and `+1 Yr` / `+2 Yrs` preset buttons.

---

## 3. Code Modifications

### Part 1: `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`

#### A. Edit Dates POST Handler Auto-Fallback (Line ~28)

**Old Code:**
```php
    $userId = intval($_POST['user_id'] ?? 0);
    $joiningDate = !empty($_POST['joining_date']) ? date('Y-m-d', strtotime($_POST['joining_date'])) : '';
    $expiryDate = !empty($_POST['expiry_date']) ? date('Y-m-d', strtotime($_POST['expiry_date'])) : '';
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    $remarks = isset($_POST['remarks']) ? trim($con->real_escape_string($_POST['remarks'])) : '';

    if ($userId > 0) {
```

**New Code:**
```php
    $userId = intval($_POST['user_id'] ?? 0);
    $joiningDate = !empty($_POST['joining_date']) ? date('Y-m-d', strtotime($_POST['joining_date'])) : '';
    $expiryDate = !empty($_POST['expiry_date']) ? date('Y-m-d', strtotime($_POST['expiry_date'])) : '';
    $status = isset($_POST['status']) ? intval($_POST['status']) : 1;
    $remarks = isset($_POST['remarks']) ? trim($con->real_escape_string($_POST['remarks'])) : '';

    // If joining date provided but expiry date is omitted, auto-compute 1-year inclusive expiry (+1 year - 1 day)
    if (!empty($joiningDate) && empty($expiryDate)) {
        $expiryDate = date('Y-m-d', strtotime('+1 year - 1 day', strtotime($joiningDate)));
    }

    if ($userId > 0) {
```

---

#### B. Renew Action Handler Smart Stacking (Line ~204)

**Old Code:**
```php
        // If current expiry is in the future, extend from that date; otherwise from today
        if (!empty($currExp) && $currExp > $currentDate) {
            $newExpiry = date('Y-m-d', strtotime('+1 year', strtotime($currExp)));
        } else {
            $newExpiry = date('Y-m-d', strtotime('+1 year'));
        }

        // 1. Insert into dedicated user_subscriptions table using prepared statement
        $rem1 = '1-Year Renewal from Admin Panel';
```

**New Code:**
```php
        // SMART SUBSCRIPTION STACKING CALCULATION:
        // Case 1: Member has active unexpired plan ($currExp >= $currentDate).
        // Stacking rule: Add exactly +1 year onto existing expiry date (no days lost).
        // e.g. Expires 4th Oct 2027 -> renewed early on 16th Mar 2027 -> New expiry is 4th Oct 2028.
        // Case 2: Member has expired plan or no expiry date ($currExp < $currentDate or empty).
        // Fresh rule: Start 1-year inclusive validity from today (Today + 1 year - 1 day).
        // e.g. Renewed on 5th Oct 2026 -> Valid until 4th Oct 2027.
        if (!empty($currExp) && $currExp >= $currentDate) {
            $newExpiry = date('Y-m-d', strtotime('+1 year', strtotime($currExp)));
            $rem1 = 'Smart 1-Year Stacking Renewal (Extended from ' . date('d M Y', strtotime($currExp)) . ')';
        } else {
            $newExpiry = date('Y-m-d', strtotime('+1 year - 1 day', strtotime($currentDate)));
            $rem1 = 'Fresh 1-Year Renewal from Admin Panel';
        }

        // 1. Insert into dedicated user_subscriptions table using prepared statement
```

---

#### C. Table Row Smart Confirmation & Modal Controls (Line ~590 & ~705)

**New Variables in Row Loop:**
```php
// Projected Smart Stacking Expiry for tooltips & confirmation prompts
if (!empty($uExpRaw) && $uExpRaw >= $currentDate) {
    $projectedNewExp = date('d M Y', strtotime('+1 year', strtotime($uExpRaw)));
    $renewConfirmText = "Smart Stacking Renewal:\\n" . addslashes($m['name'] ?? 'Member') . " has active validity until " . date('d M Y', strtotime($uExpRaw)) . ".\\n\\nRenewing now will STACK +1 Year onto the existing expiry date, setting new validity to " . $projectedNewExp . " (no days lost).\\n\\nProceed with renewal?";
} else {
    $projectedNewExp = date('d M Y', strtotime('+1 year - 1 day', strtotime($currentDate)));
    $renewConfirmText = "Fresh 1-Year Renewal:\\n" . addslashes($m['name'] ?? 'Member') . " is currently expired or has no active plan.\\n\\nRenewing now will start a fresh 1-Year validity starting today until " . $projectedNewExp . ".\\n\\nProceed with renewal?";
}
```

**Edit Modal Inputs:**
```html
<input type="date" name="joining_date" id="join_date_<?php echo $uId; ?>" class="form-control" value="<?php echo $uJoinInputVal; ?>" onchange="autoCalcExpiry(<?php echo $uId; ?>)" required>
...
<div class="d-flex justify-content-between align-items-center mb-1">
    <label class="form-label fw-semibold fs-13 text-dark mb-0">Membership Expiry Date:</label>
    <button type="button" class="btn btn-link p-0 text-success fs-11 text-decoration-none fw-semibold" onclick="autoCalcExpiry(<?php echo $uId; ?>)">
        <i class="ri-magic-line me-1"></i>Auto +1 Yr (-1 Day)
    </button>
</div>
<input type="date" name="expiry_date" id="exp_date_<?php echo $uId; ?>" class="form-control" value="<?php echo $uExpRaw; ?>" required>
```

---

### Part 2: `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user.php` (Line ~320)

**Old Code:**
```php
if (isset($_GET['renew_id'])) {
    $renew_id = intval($_GET['renew_id']);
    // Aaj se 1 saal baad
    $new_expiry_date = date('Y-m-d', strtotime('+1 year'));
    ...
```

**New Code:**
```php
if (isset($_GET['renew_id'])) {
    $renew_id = intval($_GET['renew_id']);

    // SMART SUBSCRIPTION STACKING CALCULATION
    $currentDate = date('Y-m-d');
    $checkQ = $con->query("SELECT subscription_expired FROM `user` WHERE sno = $renew_id LIMIT 1");
    $currExp = ($checkQ && $cRow = $checkQ->fetch_assoc()) ? $cRow['subscription_expired'] : '';

    if (!empty($currExp) && $currExp >= $currentDate) {
        $new_expiry_date = date('Y-m-d', strtotime('+1 year', strtotime($currExp)));
        $auditRem = 'Smart 1-Year Stacking Renewal from user.php';
    } else {
        $new_expiry_date = date('Y-m-d', strtotime('+1 year - 1 day', strtotime($currentDate)));
        $auditRem = 'Fresh 1-Year Renewal from user.php';
    }
    ...
```

---

### Part 3: `api/index.php` (Line ~272)

**Old Code:**
```php
    /* INSERT DATA */

    $data['subscription_expired'] = date('Y-m-d', strtotime('+1 year'));

    $cols = implode(",",array_keys($data));
    $place = implode(",",array_fill(0,count($data)," ? "));
    $types = str_repeat("s",count($data));

    $stmt = $con->prepare("INSERT INTO `$table` ($cols) VALUES ($place)");
    $stmt->bind_param($types,...array_values($data));
    $stmt->execute();

    echo json_encode([
        "status"=>true,
        "id"=>$stmt->insert_id
    ]);
    exit;
```

**New Code:**
```php
    /* INSERT DATA */

    // 1-Year Inclusive Term: Joining Date + 1 Year - 1 Day (e.g. 5th Oct 2026 -> 4th Oct 2027)
    $data['subscription_expired'] = date('Y-m-d', strtotime('+1 year - 1 day'));

    $cols = implode(",",array_keys($data));
    $place = implode(",",array_fill(0,count($data)," ? "));
    $types = str_repeat("s",count($data));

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
```

---

## 4. Verification & Testing

Run the following test in CLI to verify exact arithmetic:
```bash
/Applications/XAMPP/xamppfiles/bin/php -r '
// Scenario 1: Join 5th Oct 2026 -> Expiry 4th Oct 2027
$j = "2026-10-05";
assert(date("Y-m-d", strtotime("+1 year - 1 day", strtotime($j))) === "2027-10-04");

// Scenario 2: Active expiry 2027-10-04 renewed early on 2027-03-16 -> Stacked Expiry 2028-10-04
$curr = "2027-10-04";
assert(date("Y-m-d", strtotime("+1 year", strtotime($curr))) === "2028-10-04");

echo "All tests passed successfully!\n";
'
```
