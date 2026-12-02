# Smart Crop Tracking System — Setup Guide

## 1. Install
Install XAMPP (Apache + MySQL + PHP). Open XAMPP Control Panel (Run as administrator) and Start Apache and MySQL.

## 2. Put the project in place
Create the folder `htdocs\smartcrop` (for example `C:\xampp\htdocs\smartcrop`) and copy everything from this zip into it,
so `index.html` and the `backend` folder sit directly inside `smartcrop`.

## 3. Create the database
1. Open http://localhost/phpmyadmin -> Import tab.
2. Import `backend/database/schema.sql` (creates database `smart_crop_tracking`, 18 tables, demo crops, admin account).
3. Import `backend/database/more_crops.sql` (adds 35 more crops to the crop list).
If schema.sql stops half way, import `schema_part2a_tables7-15.sql` and `schema_part2b_tables16-18_and_seed.sql` instead
(ask the project owner for those two files).

`backend/config/db.php` uses XAMPP defaults (user root, empty password). Change it only if your MySQL differs.

## 4. Email codes (backend/config/notify.php)
Open `backend/config/notify.php` and choose how verification codes are delivered:
- `define('EMAIL_METHOD', 'log');`  -> codes are NOT emailed; read them in `backend/logs/otp_log.txt` (newest line only).
- `define('EMAIL_METHOD', 'gmail');` -> real email via your own Gmail. Fill GMAIL_ADDRESS and GMAIL_APP_PASSWORD
  (create an App Password at myaccount.google.com/apppasswords; needs 2-Step Verification). Never share your App Password.
- `define('EMAIL_METHOD', 'brevo');` -> real email via a Brevo API key (works on most web hosts).
Each Resend replaces the previous code; a code lasts 10 minutes.

## 5. Open the site
Always use http://localhost/smartcrop/index.html  (never double-click an .html file, PHP will not run).
- Farmer: Register -> verify email code -> Login -> add a field -> Start journey (no recommendation needed) or Get recommendation.
- Admin: http://localhost/smartcrop/admin_login.html  admin@smartcrop.com / Admin@123  (change this password).

## How the dashboard works
Pick a Field in the top bar. Every page (Dashboard, Journeys, Activities, Irrigation, Fertilizer, Crop Health, Expenses,
Harvest, Sales, Reports) then shows only that field's data. If a field has several journeys, a Journey picker appears.

## Notes
- Password rule: 8+ characters, 1 uppercase, 1 lowercase, 1 number, 1 special character.
- Crops typed with "Other" become part of the shared crop list. Recommendations only cover crops that have
  requirement and economics rows (Admin panel -> Crop Requirements / Crop Economics).
- If the browser shows old pages after an update, press Ctrl+Shift+R.
- The PHP code was written without running it on a live PHP server in the build environment; test every step on XAMPP.
