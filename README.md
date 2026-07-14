# DELL Trucks — Coursework Simulation Backend Setup

This connects your existing DELL Trucks front-end to a real PHP + MySQL
backend on cPanel shared hosting, replacing localStorage/sessionStorage.

**Reminder:** this remains a classroom simulation. Don't wire it to a real
payment gateway or open it up for the public to deposit real money — the
returns model (10%/day forever, 25% referral cut funded by other users'
deposits) only works as a teaching example, not a real product.

## 1. Upload the files

Upload this whole folder to your hosting, e.g. into
`public_html/dell-trucks/`. So you'll have:

```
public_html/dell-trucks/
  index.html
  config.php
  setup_admin.php
  run_auto_profits.php
  schema.sql
  api/
    register.php, login.php, logout.php, get_dashboard.php,
    deposit.php, withdraw.php, buy_share.php, claim.php
    admin/
      approve_deposit.php, approve_withdrawal.php, reject_withdrawal.php,
      add_balance.php, get_profile.php, update_settings.php, mark_notif_read.php
```

## 2. Create the database

1. In cPanel, go to **MySQL Databases**, create a new database and a new
   database user, and add that user to the database with **All Privileges**.
2. Note the full database name/user — cPanel usually prefixes them with your
   cPanel username, e.g. `myuser_dell`.
3. Open **phpMyAdmin**, select your new database, go to the **Import** tab,
   and upload `schema.sql`.

## 3. Configure the connection

Open `config.php` and fill in:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_cpanel_db_name');
define('DB_USER', 'your_cpanel_db_user');
define('DB_PASS', 'your_cpanel_db_password');
```

## 4. Set the admin password

Visit `https://yoursite.com/dell-trucks/setup_admin.php` once in your
browser. It sets a real bcrypt hash for the admin account (default
phone `0000000000`, password `admin123` unless you edit the file first).

**Then delete `setup_admin.php` from the server** — it should not stay
publicly accessible.

## 5. Set up the profit cron job (optional but recommended)

In cPanel, go to **Cron Jobs** and add one that runs every 10–15 minutes:

```
*/10 * * * * php /home/yourcpaneluser/public_html/dell-trucks/run_auto_profits.php
```

This pays out the 10%/24h share profits server-side, so it keeps working
even when no browser tab is open (the old version only ran while the page
was open, via `setInterval`).

## 6. Test it

Visit `https://yoursite.com/dell-trucks/index.html`, register a test
account, log in as admin (`0000000000` / your new password) to approve
deposits/withdrawals, etc.

## What changed from the localStorage version

- All data now lives in MySQL instead of the browser's localStorage
- Login uses real PHP sessions (`$_SESSION`) instead of sessionStorage
- Passwords are hashed with `password_hash()`/`password_verify()` — the
  admin panel no longer displays anyone's plaintext password (it couldn't
  even if it wanted to, since the plaintext is never stored)
- The 24h auto-profit engine can run server-side via cron, not just while a
  browser tab is open
- Every page load calls `get_dashboard.php` to fetch fresh data instead of
  reading from a local JS object
