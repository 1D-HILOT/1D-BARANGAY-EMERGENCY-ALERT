# ACTIONAGAD — Mamburao Emergency Alert & Response

PHP/MySQL emergency reporting application for residents across all barangays in the Municipality of Mamburao, Occidental Mindoro.

## Included
- Resident registration, login, logout, and password hashing.
- Resident profiles and emergency contact details.
- Medical, fire, police, and flood/disaster reporting.
- One-time browser GPS capture when a resident presses the location button; no continuous tracking.
- Resident report history and status.
- Responder/admin response desk to acknowledge, dispatch, resolve, or cancel reports.
- Tap-to-call local hotline links.
- Prepared SQL statements, CSRF protection, session ID regeneration, and output escaping.

## Install on InfinityFree
1. Upload repository contents into your site's htdocs directory, preserving folder structure.
2. Open phpMyAdmin for database if0_43696139_bea.
3. Import database/schema.sql.
4. Edit config.php and enter your MySQL password in DB_PASS. The password field is intentionally blank in GitHub.
5. Visit your website root and register your own account.
6. To make your account an administrator, run this in phpMyAdmin SQL (replace the email):
   UPDATE users SET role='admin' WHERE email='your-email@example.com';
7. Sign out and sign back in. The Response Desk link will appear for admin/responder accounts.
8. Test all flows on HTTPS before public use.

## Password reset
The application creates expiring, single-use reset tokens and attempts delivery using PHP mail(). Email delivery depends on host support. Configure a working SMTP service if PHP mail is unavailable. Do not expose reset tokens.

## Emergency contact numbers
The current values in index.php are:
- Medical / Municipal Health Office: 0956-478-1967
- Fire / BFP Mamburao: 0945-726-4206
- Police / Mamburao Municipal Police Station: 0927-557-9620
- Flood & Disaster / MDRRMO: 0977-337-9723

Verify every number with the Municipality and the respective agency before production use. Hotline numbers can change.

## Important launch checks
- Browser geolocation requires HTTPS and user permission. Residents can type their location manually if GPS is unavailable.
- GPS coordinates are captured once on button press, saved with the report, and shown as a map link. This is not live tracking.
- This app records and displays reports; it does not automatically dispatch vehicles or guarantee that municipal responders are monitoring the website. Agree on staffing and response procedures with the LGU.
- Confirm the official barangay list, privacy notice, data retention, backups, administrator accounts, and emergency contacts before public use.
- In a life-threatening emergency, residents should call the appropriate hotline directly.
