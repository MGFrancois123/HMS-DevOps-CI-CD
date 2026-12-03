# Hospital Management System (HMS)

A standalone PHP and MySQL application for managing a hospital pharmacy. HMS provides staff sign-in, medicine and category management, stock tracking, dispensing, and pharmacy reports.

> **Scope:** This application covers the pharmacy workflow only. It has no OpenMRS or Bridge integration and does not import data from MIDLINK RWANDA SMARTCARE.

## Contents

- [Features](#features)
- [Technology requirements](#technology-requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Using the application](#using-the-application)
- [Tests](#tests)
- [Project structure](#project-structure)
- [Database isolation and data handling](#database-isolation-and-data-handling)

## Features

- **Overview:** Active medicine count, low-stock and upcoming-expiry alerts, today's dispenses, and recent transactions.
- **Medicine catalog:** Create and update medicine records with category, price, quantity, reorder level, batch number, and expiry date. Records can be disabled instead of deleted.
- **Categories:** Add and manage medicine categories.
- **Stock management:** Receive or remove stock and keep a per-user movement history. Stock removal is rejected when there is not enough stock or the medicine is expired.
- **Dispensing:** Record a patient or walk-in dispense, save receipt line items, and update inventory and stock history together. Expired and insufficient stock are rejected.
- **Reports:** Review daily dispensing totals for the last 30 days, low-stock medicines, and medicines expiring within 90 days (including expired items).
- **Staff authentication:** Sign in with an administrator account created from the command line.

State-changing forms use session-bound CSRF tokens. Database access uses PDO prepared statements; inventory and dispense updates use transactions.

## Technology requirements

- PHP 8.1 or later with `PDO`, `pdo_mysql`, and `readline`
- MySQL 8 or later, or MariaDB 10.4 or later
- Apache with PHP (for example, XAMPP), or PHP's built-in development server

## Installation

### 1. Prepare the separate HMS database

The migration creates a database named `hms_db`. Before running it, confirm that this database does **not** already exist. Do not import this migration into `hms_database`, `mdlink2`, or any other existing database.

From the repository root in PowerShell, run the migration once:

```powershell
cmd.exe /c "C:\xampp\mysql\bin\mysql.exe -u root < HMS\database\migrations\001_initial_schema.sql"
```

The migration creates `hms_db` and its tables. It contains no sample data, `DROP`, or alteration of existing schemas. If database creation reports that `hms_db` already exists, stop and inspect the database; do not rerun or overwrite anything.

### 2. Configure database connection settings

HMS reads the connection settings below from the environment. The database name is fixed as `hms_db` and cannot be overridden.

| Variable | Default | Description |
| --- | --- | --- |
| `HMS_DB_HOST` | `127.0.0.1` | MySQL server hostname |
| `HMS_DB_PORT` | `3306` | MySQL server port |
| `HMS_DB_USER` | `root` | MySQL username |
| `HMS_DB_PASSWORD` | empty | MySQL password |

Set these variables for the PHP process that serves the application. For local XAMPP installations, the defaults work when MySQL uses the default root account without a password.

### 3. Create an administrator

From the HMS project directory, create an account using the command line:

```powershell
php scripts\create_admin.php admin
```

Enter and confirm a password of at least 12 characters when prompted. HMS stores a password hash; it does not ship with a default administrator or password. The username must be unique.

### 4. Start the application

Choose one option:

- **XAMPP:** Start Apache and MySQL, then open `http://localhost/Devops/HMS/` when this project is located at `C:\xampp\htdocs\Devops\HMS`.
- **PHP development server:** From this project directory, run:

  ```powershell
  php -S 127.0.0.1:8081
  ```

  Then open `http://127.0.0.1:8081`.

Sign in with the administrator account you created.

## Configuration

The database connection is defined in [`config/database.php`](config/database.php). The application always selects `hms_db` and checks the selected database at runtime. The migration is deliberately not run by the application; database creation is an explicit manual step.

## Using the application

After signing in, use the navigation to access these pages:

| Page | Purpose |
| --- | --- |
| Overview | Monitor stock and expiry alerts and see recent dispensing activity. |
| Medicines | Add or edit medicine records, search the catalog, and enable or disable records. |
| Stock | Record stock received or removed, with an optional note or reference. |
| Dispensing | Record a dispense and its patient or recipient, if applicable. |
| Reports | Review recent dispensing totals, low stock, and expiry status. |

For a typical first use, add one or more categories, add medicines, record incoming stock, then use Dispensing to create a transaction. The overview and reports update from recorded activity.

## Tests

Run the PHP syntax checks and unit tests from the project directory:

```powershell
php -l login.php
php -l medicines.php
php -l stock.php
php -l dispense.php
php tests\unit.php
```

The unit tests cover positive-integer validation and expiry-date checks. The application does not include automated database-backed end-to-end tests. To exercise the complete workflow, initialize the separate HMS database, create an administrator, then use the application to add a category and medicine, receive stock, and record a dispense.

## Project structure

```text
HMS/
├── assets/                 Stylesheet and local login background
├── config/                 Database connection
├── database/migrations/    Initial HMS schema
├── includes/               Shared bootstrap, header, and footer
├── scripts/                Command-line administrator setup
├── tests/                  Unit checks
├── categories.php          Category management
├── dispense.php            Pharmacy dispensing
├── index.php               Overview dashboard
├── login.php               Staff sign-in
├── medicines.php           Medicine catalog
├── reports.php             Pharmacy reports
└── stock.php               Stock movements
```

## Database isolation and data handling

- HMS connects only to the database named `hms_db` and verifies the selected database at runtime.
- The database migration is isolated to `hms_db`; it does not drop or modify existing schemas.
- HMS does not read or modify the original project files, `hms_database`, `mdlink2`, OpenMRS, Bridge, SMS services, or existing pharmacy data.
- Review the migration and confirm the target database is available before running it. Do not point the application at an existing system database.
