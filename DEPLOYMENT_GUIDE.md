# Deploying to InfinityFree

1. Sign in to InfinityFree and create a hosting account (pick a free subdomain, e.g. kusinajay.infinityfreeapp.com).
2. Open the Control Panel (cPanel) > MySQL Databases > create a database named `kusina`.
   Note the full DB name (if0_XXXXXXXX_kusina), MySQL username (if0_XXXXXXXX), password, and MySQL hostname (sqlXXX.infinityfree.com).
3. Open phpMyAdmin from the control panel, select your database, go to the Import tab, choose `database.sql`, and click Go.
4. Edit `config.php` and fill in DB_HOST, DB_NAME, DB_USER, DB_PASS. Leave BASE_URL empty when the site is in the htdocs root.
   If you upload into a subfolder (htdocs/kusina), set BASE_URL to '/kusina'.
5. Upload all files and folders to `htdocs` using the Online File Manager or FTP (FileZilla).
   index.php must sit directly in htdocs (or in your subfolder).
6. Visit your public URL. You should see the login page. Sign in with the accounts in CREDENTIALS.md.
7. Change the default passwords after testing (Admin > User Accounts > Reset Password).

## Screenshots to submit
- Login page and Registration page on the live URL
- Successful login as admin, staff, customer (browser address bar visible)
- Each role dashboard
- Bookings, Customers, Packages, Schedules, Reports, User Accounts (admin); My Bookings and New Booking (customer)
- Browser showing the InfinityFree URL

## Troubleshooting
- "Database connection failed": recheck config.php values (host is NOT localhost on InfinityFree).
- Blank styling: BASE_URL is wrong.
- New site may take a few minutes to become reachable after account creation.
