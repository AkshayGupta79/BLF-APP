# Change 11: Smart Block/Unblock, Auto-Block on Expiry & Contextual Mailer

## 1. Target Files
1. `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`
2. `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php`

---

## 2. Business Logic & Capabilities Added

### Button 1: Direct 1-Click Block / Unblock Toggle (Per Member)
- If member is **Active (`status = 1`)**: Displays **`🚫 Block`** button. Clicking it prompts confirmation, disables BLF mobile app login access (`status = 0`), and logs `Manual Block from Subscriptions Dashboard` in `user_subscriptions`.
- If member is **Blocked (`status = 0`)**: Displays **`✅ Unblock`** button. Clicking it restores active app access (`status = 1`), and logs `Manual Unblock from Subscriptions Dashboard`.

### Button 2: Auto-Block on Expiry Toggle Rule (Per Member)
- Dedicated setting per user stored in `user.auto_block_on_expiry`:
  - **`🔒 Auto-Block: ON`**: When enabled, if this member's annual subscription expires, their account is automatically converted to Blocked/Inactive immediately.
  - **`🔓 Auto-Block: OFF`**: When disabled, this member remains active even after expiry (useful for VIPs, founders, or grace-period extensions).
- Includes instant toggle in table row (`action=toggle_autoblock&id=XYZ&val=...`) and inside the Edit Dates modal.
- Includes automated page-load background enforcement:
  `UPDATE user SET status = 0 WHERE auto_block_on_expiry = 1 AND subscription_expired < '$currentDate' AND subscription_expired != '' AND status = 1`

### Smart Contextual Mailer
- **Active & Expiring Soon**: Sends countdown notice (*"🔔 BLF Annual Membership Renewal Notice"* with remaining days).
- **Expired**: Sends overdue warning (*"⚠️ BLF Membership Expired - Renewal Reminder"* with overdue count).
- **Blocked**: Sends account restriction notice (*"🔒 Action Required: BLF Account Inactive / Blocked"* with reactivation instructions).

---

## 3. Code Modifications

### Part 1: `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/subscriptions.php`

#### A. Database Schema Check & Auto-Enforcement Query
```php
$con->query("ALTER TABLE `user` ADD COLUMN IF NOT EXISTS `auto_block_on_expiry` TINYINT(1) DEFAULT 1 AFTER `status`");
$con->query("UPDATE `user` SET `status` = 0 WHERE `auto_block_on_expiry` = 1 AND `subscription_expired` < '$currentDate' AND `subscription_expired` != '' AND `status` = 1");
```

#### B. GET Handlers for Button 1 & Button 2
```php
// Button 1: Direct Block / Unblock
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    $newStatus = isset($_GET['new_status']) ? intval($_GET['new_status']) : 1;
    $upStatus = $con->prepare("UPDATE `user` SET `status` = ? WHERE `sno` = ?");
    $upStatus->bind_param("ii", $newStatus, $userId);
    $upStatus->execute();
    ...
}

// Button 2: Auto-Block on Expiry Toggle
if (isset($_GET['action']) && $_GET['action'] === 'toggle_autoblock' && isset($_GET['id'])) {
    $userId = intval($_GET['id']);
    $newVal = isset($_GET['val']) ? intval($_GET['val']) : 1;
    ...
}
```

#### C. Table Row Actions Rendering
```html
<!-- Button 1: Block / Unblock -->
<?php if ($m['status'] == 1): ?>
    <a href="subscriptions.php?action=toggle_status&id=<?php echo $uId; ?>&new_status=0" class="btn btn-xs btn-outline-danger">Block</a>
<?php else: ?>
    <a href="subscriptions.php?action=toggle_status&id=<?php echo $uId; ?>&new_status=1" class="btn btn-xs btn-success">Unblock</a>
<?php endif; ?>

<!-- Button 2: Auto-Block on Expiry -->
<?php if ($autoBlockVal == 1): ?>
    <a href="subscriptions.php?action=toggle_autoblock&id=<?php echo $uId; ?>&val=0" class="btn btn-xs btn-outline-dark">Auto-Block: ON</a>
<?php else: ?>
    <a href="subscriptions.php?action=toggle_autoblock&id=<?php echo $uId; ?>&val=1" class="btn btn-xs btn-light border text-muted">Auto-Block: OFF</a>
<?php endif; ?>
```

---

## 4. Verification

1. Run syntax check:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php -l subscriptions.php
   ```
2. Tested manual toggle from Active to Blocked & back.
3. Tested auto-block immediately blocking expired member when switched to ON.
