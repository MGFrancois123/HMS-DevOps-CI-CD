# Hospital Management System (HMS)

HMS is a standalone PHP/MySQL application retaining the Pharmacy workflow: medicine and category management, batch/expiry tracking, stock receiving and adjustment, dispensing, and pharmacy reports. Its sign-in screen follows the existing Pharmacy page layout and uses a local copy of the pharmacy background, with HMS branding and staff-only authentication. It has no OpenMRS or Bridge integration and does not import data from MIDLINK RWANDA SMARTCARE.

The pharmacy data model follows the existing MdLink concepts (`medicines`, `categories`, `stock_movements`, `order_history` / order items), while this app uses a small, isolated schema suited to its retained features. `hms_database` was already present on the server, so with approval this HMS instance uses the newly created `hms_db` instead and leaves the existing database untouched. Its connection code hard-codes `hms_db` and checks the selected database at runtime.

## Requirements

- PHP 8.1+ with PDO MySQL
- MySQL 8+ or MariaDB 10.4+
- Apache/XAMPP or PHP's development server

## Installation

1. Make sure a database named `hms_db` does not already exist. Do not select or import into `hms_database` or the original `mdlink2` database.
2. From the repository root, initialize the *new* database once:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root < HMS\database\migrations\001_initial_schema.sql
   ```

   This migration creates `hms_db` (without `IF NOT EXISTS`) and its Pharmacy-only tables. It contains no sample data, `DROP`, or alteration of existing schemas. If database creation reports that it already exists, stop; do not rerun or overwrite anything.
3. Configure credentials in the process environment if needed:

   - `HMS_DB_HOST` (default `127.0.0.1`)
   - `HMS_DB_PORT` (default `3306`)
   - `HMS_DB_USER` (default `root`)
   - `HMS_DB_PASSWORD` (default empty for local XAMPP)

   The database name (`hms_db`) cannot be changed through environment configuration.
4. Create an HMS administrator from a terminal in this folder:

   ```powershell
   php scripts\create_admin.php admin
   ```

   The command stores a PHP `password_hash`; it does not create a default or hard-coded password.
5. Serve the app at `http://localhost/FYP_F/HMS/` with XAMPP, or run `php -S 127.0.0.1:8081` from this folder and open `http://127.0.0.1:8081`.

## Pharmacy workflows

- **Medicines**: catalog details, category, price, stock, reorder level, batch, and expiry; deactivate rather than hard-delete records.
- **Stock**: receive or remove stock with a per-user movement log; stock-out rejects insufficient quantity and expired batches.
- **Dispensing**: records a receipt and item line, atomically decreases inventory, and writes the linked stock movement. Expired and insufficient stock are rejected.
- **Reports**: recent daily dispensing totals, low-stock list, and expiry list.

All state-changing forms require a session-bound CSRF token. SQL statements use PDO prepared statements and dispensing/stock changes are transactional.

## Tests

```powershell
php -l login.php
php -l medicines.php
php -l stock.php
php -l dispense.php
php tests\unit.php
```

The unit checks cover shared stock/expiry validation. For a live end-to-end check, initialize only the new database, create an HMS user, then add a category and medicine and exercise stock receiving and dispensing in the UI.

## Isolation and data handling

- HMS source, configuration, migration, tests, and documentation are contained in this folder.
- It always connects to the literal database name `hms_db`, then checks `SELECT DATABASE()` before use.
- No original project files, original database, OpenMRS, Bridge, SMS, or existing pharmacy data are read or modified by HMS.
- The database migration is intentionally not run by the application. Review and run it only when ready to create the separate HMS database.
