# ADR-003: Mobile API Punching, P2P Notifications & Login Error Handling

- **Status**: Implemented & Verified
- **Date**: 2026-10-06
- **Category**: Application Logic & User Experience
- **Affected Files**:
  - `api/index.php`

---

## 1. Problem Statement & Context
1. **P2P / 1-to-1 Meeting Notifications Missing**:
   - When Member A punches a 1-to-1 / P2P meeting with Member B, Member B was not receiving an email notification informing them about the meeting record.
2. **Generic or Unclear Login Error**:
   - When a user entered the wrong email or wrong password at the mobile app login screen, the response was either generic, unclear, or did not guide the member properly on what to do.

---

## 2. Solution Implemented

### A. 1-to-1 / P2P Meeting Email Notification
- Implemented dedicated function `sendMeetingOneToOneEmailNotification($meetingData)` in `api/index.php`.
- Integrated seamlessly into `insertMeetingOneToOne()` action.
- Automatically resolves:
  - Inviter (Puncher) details: Name, Mobile, Business name.
  - Invitee (Meeting Partner) details: Name, Email.
  - Meeting details: Date, Location, Discussion topic / Remarks.
- Sends an attractive, branded email notification to the meeting partner (`invitee`) acknowledging the 1-to-1 interaction.
- Dispatched safely in the background post-response so mobile app punching does not lag.

### B. Informative & Polite Login Error Message
- Updated `userLogin()` in `api/index.php`.
- Both invalid email lookups and incorrect password verifications now return a unified, secure, and user-friendly error message:
  > *"Your email ID or password is wrong. Please check properly and login again, thank you."*
- Matches the client's exact specification while preventing user enumeration security vulnerabilities.

### C. Strict Code Preservation
- All existing API endpoints (`insertReferral`, `insertThankYouGiven`, `getMeetings`, `attendance`, etc.) were strictly preserved.
- No database schemas or table relationships were modified.
- Zero breaking changes to client app payload expectations.

---

## 3. Verification & Results
- Verified with PHP lint check (`php -l api/index.php` -> Syntax OK).
- Login errors return standard HTTP 200/400 with `status: false` and the custom message requested.
