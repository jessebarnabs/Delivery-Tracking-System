# TrackIt

TrackIt is a small PHP and MySQL/MariaDB delivery-tracking school project. It runs locally with XAMPP. The website reads and writes delivery information in its own database named `trackit`; the public home page displays live aggregate counts and looks up a parcel by tracking code.

## Run with XAMPP

1. Copy the `TrackIt` folder into `C:\xampp\htdocs\`.
2. Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open <http://localhost/phpmyadmin>, choose **Import**, select `TrackIt/database/trackit.sql`, and click **Import** or **Go**. The SQL file creates and selects the project database named `trackit`.
4. Open <http://localhost/TrackIt/>.
5. Sign in at <http://localhost/TrackIt/login.php> for dispatcher or rider actions.

The default connection is in `config/config.php`: host `localhost`, database `trackit`, username `root`, and no password. If you configured a MySQL/MariaDB password in XAMPP, set it as `DB_PASS` there. PHP must have the PDO MySQL extension enabled (the standard XAMPP PHP build includes it).

**Important:** `database/trackit.sql` is a fresh-demo import: it drops and recreates the tables inside the `trackit` database and reloads sample records. Back up any data in that database before importing again. It does not create tables in another named database.

## Demo accounts

All demo accounts use password `Passw0rd!`.

| Role | Email |
| --- | --- |
| Dispatcher | `dispatcher@trackit.test` |
| Rider | `brian@trackit.test` |
| Rider | `faith@trackit.test` |

Sample public tracking code: **TRK-4KD9PM**. Sample handover PIN: **1234**.

## Main screens

- `index.php` — public tracking form, masked parcel result, timeline, and database-backed aggregate counts.
- `login.php` — staff sign-in.
- `dashboard.php` — one dispatcher workspace for summary counts, booking, delivery search/filter, details, timeline, and rider assignment.
- `rider.php` — assigned deliveries, status updates, and PIN-confirmed completion.
- `logout.php` — staff sign-out action.

Shared PHP code is in `config/` and `includes/`. Responsive styling is in `assets/css/style.css`. The schema and sample data are in `database/trackit.sql`.

## JavaScript and validation

`assets/js/validation.js` provides small browser-side checks and feedback: it normalizes tracking codes to uppercase and checks their `TRK-XXXXXX` format, checks phone-number length, and requires a four-digit delivery PIN. The forms also use HTML validation attributes such as `required` and `pattern`. PHP validates submitted values again on the server; JavaScript is for immediate feedback and is not a replacement for server-side validation. The pages handle invalid requests and database errors with basic user-facing messages.

## Basic demonstration

1. Open the public page and track `TRK-4KD9PM`; the result is read from MySQL.
2. Sign in as the dispatcher, create a delivery, and note the tracking code and one-time PIN.
3. Assign a rider from the same dispatcher page.
4. Sign in as that rider, advance the status, and enter the PIN at handover.
5. Return to the public page and search the tracking code to see the updated status and timeline.

## Assessment checklist

- The source uses HTML structure, responsive CSS, JavaScript client-side checks, PHP server-side logic, and MySQL/MariaDB.
- Use XAMPP to run Apache and MySQL locally; import `database/trackit.sql` through phpMyAdmin.
- The ZIP includes the application source and database script. The separate six-slide presentation covers the title, problem statement, objectives, technologies, key features/screenshots, conclusion, and future improvements.
- To meet the GitHub part of the assessment, create a private GitHub repository and upload this project source. No GitHub repository is currently connected to this copy of TrackIt.

This is a classroom prototype, not a production courier system. It uses sample records and does not provide GPS, maps, SMS, email notifications, or online hosting.
