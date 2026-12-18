<?php
if (!defined('API_BASE_URL')) {
    include_once __DIR__ . '/config.php';
}

if (!function_exists('createRecordBackup')) {
/**
 * Creates a JSON backup file for a target record and all its associated child database records.
 * Saves backup file to backups/ directory.
 */
function createRecordBackup($con, $table, $id) {
    $id = intval($id);
    $backupData = [
        'export_date' => date('Y-m-d H:i:s'),
        'table' => $table,
        'record_id' => $id,
        'main_record' => null,
        'related_records' => []
    ];

    // Fetch main record
    $res = mysqli_query($con, "SELECT * FROM `$table` WHERE sno = $id");
    if ($res && mysqli_num_rows($res) > 0) {
        $backupData['main_record'] = mysqli_fetch_assoc($res);
    } else {
        return false;
    }

    // Fetch related records based on entity type
    if ($table === 'user') {
        $related_queries = [
            'group_join'           => "SELECT * FROM `group_join` WHERE user_id = $id",
            'referral'             => "SELECT * FROM `referral` WHERE user_id = $id OR referral_user_id = $id",
            'thankyou_given'       => "SELECT * FROM `thankyou_given` WHERE user_id = $id OR given_user_id = $id",
            'feedback_testimonial' => "SELECT * FROM `feedback_testimonial` WHERE user_id = $id OR member_id = $id",
            'meeting_one_to_one'   => "SELECT * FROM `meeting_one_to_one` WHERE user_id = $id OR with_user_id = $id",
            'notification'         => "SELECT * FROM `notification` WHERE user_id = $id",
            'gallery'              => "SELECT * FROM `gallery` WHERE user_id = $id",
            'group_post'           => "SELECT * FROM `group_post` WHERE user_id = $id",
            'group_post_comment'   => "SELECT * FROM `group_post_comment` WHERE user_id = $id",
            'support'              => "SELECT * FROM `support` WHERE user_id = $id",
            'admin_event_create'   => "SELECT * FROM `admin_event_create` WHERE user_id = $id"
        ];
        foreach ($related_queries as $rel_key => $sql) {
            $r_res = mysqli_query($con, $sql);
            $backupData['related_records'][$rel_key] = [];
            if ($r_res) {
                while ($row = mysqli_fetch_assoc($r_res)) {
                    $backupData['related_records'][$rel_key][] = $row;
                }
            }
        }
    } elseif ($table === 'group') {
        $related_queries = [
            'group_join'         => "SELECT * FROM `group_join` WHERE group_id = $id",
            'group_post'         => "SELECT * FROM `group_post` WHERE group_id = $id",
            'group_post_comment' => "SELECT * FROM `group_post_comment` WHERE group_post_id IN (SELECT sno FROM `group_post` WHERE group_id = $id)"
        ];
        foreach ($related_queries as $rel_key => $sql) {
            $r_res = mysqli_query($con, $sql);
            $backupData['related_records'][$rel_key] = [];
            if ($r_res) {
                while ($row = mysqli_fetch_assoc($r_res)) {
                    $backupData['related_records'][$rel_key][] = $row;
                }
            }
        }
    }

    $backup_dir = __DIR__ . '/backups';
    if (!file_exists($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }

    $filename = "{$table}_{$id}_backup_" . date('Ymd_His') . ".json";
    $filepath = $backup_dir . '/' . $filename;
    
    $json_content = json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    @file_put_contents($filepath, $json_content);

    return [
        'filename' => $filename,
        'filepath' => $filepath,
        'json' => $json_content
    ];
}
}

if (!function_exists('performCascadeDelete')) {
/**
 * Performs complete cascade deletion of a record and all associated child database records.
 */
function performCascadeDelete($con, $table, $id) {
    $id = intval($id);

    if ($table === 'user') {
        $con->query("DELETE FROM `user` WHERE sno = $id");
        $con->query("DELETE FROM `group_join` WHERE user_id = $id");
        $con->query("DELETE FROM `referral` WHERE user_id = $id OR referral_user_id = $id");
        $con->query("DELETE FROM `thankyou_given` WHERE user_id = $id OR given_user_id = $id");
        $con->query("DELETE FROM `feedback_testimonial` WHERE user_id = $id OR member_id = $id");
        $con->query("DELETE FROM `meeting_one_to_one` WHERE user_id = $id OR with_user_id = $id");
        $con->query("DELETE FROM `notification` WHERE user_id = $id");
        $con->query("DELETE FROM `gallery` WHERE user_id = $id");
        $con->query("DELETE FROM `group_post` WHERE user_id = $id");
        $con->query("DELETE FROM `group_post_comment` WHERE user_id = $id");
        $con->query("DELETE FROM `support` WHERE user_id = $id");
        $con->query("DELETE FROM `admin_event_create` WHERE user_id = $id");

        // Recalculate group connection totals
        $con->query("UPDATE `group` g SET invite_connection = (SELECT COUNT(*) FROM group_join WHERE group_id = g.sno)");
        return true;
    } elseif ($table === 'group') {
        $con->query("DELETE FROM `group_post_comment` WHERE group_post_id IN (SELECT sno FROM `group_post` WHERE group_id = $id)");
        $con->query("DELETE FROM `group_post` WHERE group_id = $id");
        $con->query("DELETE FROM `group_join` WHERE group_id = $id");
        $con->query("DELETE FROM `group` WHERE sno = $id");
        return true;
    } elseif ($table === 'admin_event_create') {
        $blkRes = @$con->query("SELECT DISTINCT user_id FROM `attendance_violations` WHERE event_id = $id AND action_taken = 'blocked'");
        if ($blkRes) {
            $unblockIds = [];
            while ($br = $blkRes->fetch_assoc()) {
                if ((int)$br['user_id'] > 0) $unblockIds[] = (int)$br['user_id'];
            }
            $blkRes->free();
            if (!empty($unblockIds)) {
                $con->query("UPDATE `user` SET `status` = 1 WHERE sno IN (" . implode(',', $unblockIds) . ") AND `status` = 0");
            }
        }
        @$con->query("DELETE FROM `attendance_violations` WHERE event_id = $id");
        $con->query("DELETE FROM `notification` WHERE `event_id` = $id");
        $con->query("DELETE FROM `admin_event_create` WHERE sno = $id");
        $con->query("DELETE FROM `event_user` WHERE event_id = $id OR admin_event_id = $id");
        return true;
    } else {
        $con->query("DELETE FROM `$table` WHERE sno = $id");
        return true;
    }
}
}
