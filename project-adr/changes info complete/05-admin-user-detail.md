# 05: Changes in `Admin_.../user_detail.php`

- **File Path**: `Admin_nHJ5JjjJuu2uagFTT48FTV3445vbe4/user_detail.php`
- **Category**: Admin Member Profile Detail View
- **Impact on Running App**: Zero. Read-only presentation enhancement for Admin.

---

## 1. Problem Solved
When viewing a member's complete detail page (`user_detail.php?id=...`), there was no information about the member's assigned Chapter/Group, their Joining Date, their Membership Expiry Date, countdown days, or their past renewal audit history.

---

## 2. Exact Changes Made

### A. PHP Helper Queries Added (around Line 52)
```diff
  $groups_post_map[$row['sno']] = $row['title'];
}

+ // NEW: Fetch Group Membership & Subscription Validity Details
+ $ug_stmt = $con->prepare("SELECT g.sno, g.name FROM group_join gj JOIN `group` g ON g.sno = gj.group_id WHERE gj.user_id = ? LIMIT 1");
+ $ug_stmt->bind_param("i", $user_id);
+ $ug_stmt->execute();
+ $ug_res = $ug_stmt->get_result();
+ $user_group_info = $ug_res ? $ug_res->fetch_assoc() : null;
+ $user_group_name = $user_group_info['name'] ?? 'Unassigned';
+ $ug_stmt->close();
+ 
+ $joining_date_raw = $user_info['date'] ?? '';
+ $joining_date_formatted = !empty($joining_date_raw) ? date('d M Y', strtotime($joining_date_raw)) : 'N/A';
+ 
+ $expiry_date_raw = $user_info['subscription_expired'] ?? '';
+ $expiry_date_formatted = !empty($expiry_date_raw) ? date('d M Y', strtotime($expiry_date_raw)) : 'Not Configured';
+ 
+ $today_date = date('Y-m-d');
+ $is_sub_expired = (!empty($expiry_date_raw) && $expiry_date_raw < $today_date);
+ $thirty_days_later = date('Y-m-d', strtotime('+30 days'));
+ $is_sub_expiring_soon = (!empty($expiry_date_raw) && $expiry_date_raw >= $today_date && $expiry_date_raw <= $thirty_days_later);
+ $is_sub_active = (!empty($expiry_date_raw) && $expiry_date_raw > $thirty_days_later);
+ 
+ $days_left = !empty($expiry_date_raw) ? max(0, (int)ceil((strtotime($expiry_date_raw) - strtotime($today_date)) / 86400)) : 0;
+ $days_overdue = !empty($expiry_date_raw) ? max(0, (int)floor((strtotime($today_date) - strtotime($expiry_date_raw)) / 86400)) : 0;
+ 
+ $user_sub_history = [];
+ $sub_hist_check = $con->query("SHOW TABLES LIKE 'user_subscriptions'");
+ if ($sub_hist_check && $sub_hist_check->num_rows > 0) {
+     $sub_hist_stmt = $con->prepare("SELECT * FROM `user_subscriptions` WHERE user_id = ? ORDER BY id DESC LIMIT 5");
+     $sub_hist_stmt->bind_param("i", $user_id);
+     $sub_hist_stmt->execute();
+     $sub_hist_res = $sub_hist_stmt->get_result();
+     $user_sub_history = $sub_hist_res ? $sub_hist_res->fetch_all(MYSQLI_ASSOC) : [];
+     $sub_hist_stmt->close();
+ }
```

### B. Group Membership & Annual Subscription Card Added (around Line 530)
Right below `<!-- User Profile Summary Header -->`:

```html
<!-- Group Membership & Annual Subscription Card -->
<div class="detail-card mb-4" style="border-left: 4px solid #0B4F37 !important;">
    <div class="detail-card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="fs-18 text-warning"><i class="ri-vip-crown-line"></i></span>
            <h4 class="detail-card-title mb-0">Group Membership & Annual Subscription</h4>
        </div>
        <div>
            <a href="subscriptions.php?search=<?php echo urlencode($user_name); ?>" target="_blank" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1 btn-action-hide-pdf" style="font-size: 12px; font-weight: 600;">
                <i class="ri-external-link-line"></i> Manage in Subscriptions Panel
            </a>
        </div>
    </div>
    <div class="p-3">
        <div class="row g-3">
            <!-- Chapter / Group -->
            <div class="col-md-3 col-sm-6">
                <div class="p-3 bg-light rounded border">
                    <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">Chapter / Group</span>
                    <span class="fs-14 fw-bold text-dark"><?php echo htmlspecialchars($user_group_name); ?></span>
                </div>
            </div>

            <!-- Joining Date -->
            <div class="col-md-3 col-sm-6">
                <div class="p-3 bg-light rounded border">
                    <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">Joining Date</span>
                    <span class="fs-14 fw-bold text-dark"><?php echo htmlspecialchars($joining_date_formatted); ?></span>
                </div>
            </div>

            <!-- Expiry Date -->
            <div class="col-md-3 col-sm-6">
                <div class="p-3 bg-light rounded border">
                    <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">Membership Expiry</span>
                    <span class="fs-14 fw-bold <?php echo $is_sub_expired ? 'text-danger' : ($is_sub_expiring_soon ? 'text-warning' : 'text-dark'); ?>">
                        <?php echo htmlspecialchars($expiry_date_formatted); ?>
                    </span>
                </div>
            </div>

            <!-- Status Badge -->
            <div class="col-md-3 col-sm-6">
                <div class="p-3 bg-light rounded border">
                    <span class="fs-11 text-muted text-uppercase fw-bold d-block mb-1">Validity Status</span>
                    <?php if ($is_sub_expired): ?>
                        <span class="badge bg-danger px-2 py-1 fs-12 fw-semibold">Expired (<?php echo $days_overdue; ?>d overdue)</span>
                    <?php elseif ($is_sub_expiring_soon): ?>
                        <span class="badge bg-warning text-dark px-2 py-1 fs-12 fw-bold">Expiring Soon (<?php echo $days_left; ?>d left)</span>
                    <?php elseif ($is_sub_active): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 fs-12 fw-semibold">Active (<?php echo $days_left; ?>d left)</span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary px-2 py-1 fs-11">Not Configured</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
```
