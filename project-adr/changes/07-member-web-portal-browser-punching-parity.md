# Change 07: Member Web Portal Browser Punching & History Parity

## 1. Context & Objective
The user requested full browser capability for BLF members (`webapp/`) so that any member can log in from a laptop, desktop, tablet, or mobile browser and execute the exact same business activities as the Flutter mobile app:
- Punch 1-to-1 P2P Meetings (instant email notification to partner)
- Punch Referrals (Inside & Outside, with client details and email notification)
- Punch TYFCB (Thank You For Closed Business notes with revenue tracking)
- Register Visitors
- View Slips History (Given, Received, Meetings, TYFCB)
- View Live Dashboard Statistics (Revenue, Slips, P2P counts matching `user_dashboard` API)

## 2. Issues Discovered in Initial Webapp Prototype
1. **`loadDashboard` & `loadPerformance` Data Key Mismatches**:
   - The backend `user_dashboard` returns nested objects: `res.thankyou.given_Thankyou_total_amount`, `res.referral.inside_count`, `res.referral.outside_count`, and `res.person_to_person_count`.
   - The previous frontend code assumed flat properties (`res.business_given`, `res.referrals_given`) which resulted in `0` or `NaN` across dashboard metric cards.
2. **`insert_referral` Payload Discrepancy**:
   - `api/index.php` strictly requires `referral_user_id` as an array of integer IDs (`[partner_id]`).
   - The prospect/client name was previously sent as a non-existent `name` field; table `referral` stores client prospect in `address` (e.g. `clientName - clientAddress`), and notes in `comment` (not `remark`).
3. **`insert_meeting` Payload Discrepancy**:
   - `api/index.php` requires `with_user_id` as an array (`[partner_id]`), `meeting_date`, `initiated_by`, `agenda`, `meeting_summary`, and `image`.
   - The previous frontend sent `meeting_user_id` (scalar) and `topics`, triggering an API validation error.
4. **`insert_thankyou` Payload Discrepancy**:
   - `api/index.php` requires `given_user_id` as an array (`[partner_id]`), `business_category` (not `business_type`), `description` (not `remark`), `referral_type`, and `status: 1`.
5. **Member Dropdown & Slips History Filtering**:
   - `loadAllMembers` used unsupported `filters: { status: { operator: '=', value: '1' } }`. Changed to exact-match `where: { status: '1' }`.
   - `loadSlipsHistory` and table renderers updated to handle both legacy and current column naming conventions with robust null checks.

## 3. Files Modified
- [`webapp/assets/js/app.js`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/webapp/assets/js/app.js):
  - Fixed `loadDashboard()` and `loadPerformance()` nested data mappings.
  - Aligned `punchReferral()`, `punchMeeting()`, `punchTYFCB()`, `registerVisitor()` with strict backend signatures.
  - Updated `loadAllMembers()` and `loadNextMeeting()` queries.
  - Hardened `renderReferralsGivenTable()`, `renderReferralsReceivedTable()`, `renderMeetingsTable()`, and `renderTYFCBTable()`.
- Created deployment archive: [`blf-webapp-release.zip`](file:///Applications/XAMPP/xamppfiles/htdocs/blf-admin-7-oct/blf-webapp-release.zip) (30 KB).

## 4. Verification & Testing
- Node.js syntax linting passed with 0 errors across `config.js`, `api.js`, `auth.js`, and `app.js`.
- PHP linting passed with 0 errors across `api.php`, `index.php`, and `login.php`.
- Live API response contracts verified against `https://blf.co.in/app-admin-2026-oct/api/index.php`.
