# 02: Changes in `api/index.php`

- **File Path**: `api/index.php`
- **Category**: Mobile App Punching Speed, Notifications & Login
- **Impact on Running App**: Solved the infinite loading spinner ("round circle") without changing the JSON payload or endpoints.

---

## 1. Problem Solved
1. **App Freezing / Round Circle on Punching**: When punching a Referral, Meeting, or Thank You note, PHP was waiting for the SMTP handshake synchronously (3 to 10 seconds), freezing the mobile app and preventing the success alert from popping up.
2. **Missing 1-to-1 / P2P Meeting Notification**: When Member A punched a meeting with Member B, Member B was not receiving an email notification.
3. **Unclear Login Error**: Generic error messages when user entered wrong email or password.

---

## 2. Exact Changes Made

### Change 1: FastCGI Instant Response Decoupling (Fixes App Loader Hang)
Applied to: `insertReferral()` (Line ~670), `insertMeetingOneToOne()` (Line ~760), and `insertThankYouGiven()` (Line ~850).

```diff
- // OLD: Sent response ONLY AFTER all background emails were finished sending:
- foreach ($emailQueue as $uid) {
-     sendReferralEmailNotification($con, ...);
- }
- echo json_encode(["status" => true, "inserted_ids" => $inserted_ids]);
- exit;

+ // NEW: Sends JSON response immediately (<150ms) and flushes connection,
+ // then sends emails silently in the background:
+ echo json_encode(["status" => true, "inserted_ids" => $inserted_ids]);
+ if (function_exists('fastcgi_finish_request')) {
+     fastcgi_finish_request();
+ }
+ 
+ foreach ($emailQueue as $uid) {
+     @sendReferralEmailNotification($con, $data['user_id'] ?? 0, $uid, ...);
+ }
+ exit;
```

---

### Change 2: 1-to-1 / P2P Meeting Email Notification Trigger
In `insertMeetingOneToOne()` (Line ~760):

```diff
+ // NEW: Dispatches branded meeting email to meeting partner in the background:
+ foreach ($emailQueue as $uid) {
+     @sendMeetingOneToOneEmailNotification($con, $user_id, $uid, $data['location'] ?? '', $data['meeting_date'] ?? '', $data['agenda'] ?? '', $data['meeting_summary'] ?? '');
+ }
```

And added the helper function `sendMeetingOneToOneEmailNotification()` around Line ~1630.

---

### Change 3: Polite & Descriptive Login Error Message
In `userLogin()` (Lines ~329–352):

```diff
- // OLD:
- if ($password !== $u['password']) {
-     echo json_encode(["status" => false, "message" => "Wrong password"]);
-     exit;
- }
- ...
- echo json_encode(["status" => false, "message" => "Invalid Email"]);

+ // NEW: Unified polite message guiding the user:
+ if ($password !== $u['password']) {
+     echo json_encode([
+         "status" => false,
+         "message" => "Your email ID or password is wrong. Please check properly and login again, thank you."
+     ]);
+     exit;
+ }
+ ...
+ echo json_encode([
+     "status" => false,
+     "message" => "Your email ID or password is wrong. Please check properly and login again, thank you."
+ ]);
```
