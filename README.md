# Hospital Management System (HMS)

A standalone PHP and SQLite application for managing a hospital pharmacy. HMS provides staff sign-in, medicine and category management, stock tracking, dispensing, and pharmacy reports.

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

- PHP 8.1 or later with `PDO`, `pdo_sqlite`, and `readline`
- Apache with PHP (for example, XAMPP), or PHP's built-in development server

## Installation

### 1. Initialize the SQLite database

Start HMS normally. On first database access, it creates `var\hms.sqlite` and applies `database\migrations\001_initial_schema.sql`. The migration imports the pharmacy, administrator, categories, and medicines from `hms_database.sql`; it also creates the dispense and stock-history tables. Existing SQLite databases are not overwritten.

The database directory must be writable by the PHP process. For Docker, Compose stores the SQLite file in the persistent `hms_sqlite_data` volume.

### 2. Set an administrator password

Use the imported `admin` account or create/reset an administrator password from the project directory:

```powershell
php scripts\create_admin.php admin
```

Enter and confirm a password of at least 12 characters when prompted. The script stores only a password hash.

### 3. Start the application

Choose one option:

- **XAMPP:** Start Apache, then open `http://localhost/Devops/HMS/` when this project is located at `C:\xampp\htdocs\Devops\HMS`.
- **PHP development server:** From this project directory, run:

  ```powershell
  php -S 127.0.0.1:8081
  ```

  Then open `http://127.0.0.1:8081`.

Sign in with the administrator account you created.

## Configuration

The database connection is defined in [`config/database.php`](config/database.php). It uses `var\hms.sqlite` by default. Set `HMS_DB_PATH` to use a different SQLite file path.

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

The unit tests cover input validation and verify that SQLite initializes with the imported records. To exercise the workflow, set an administrator password, then use the application to add a category and medicine, receive stock, and record a dispense.

## Project structure

```text
HMS/
├── assets/                 Stylesheet and local login background
├── config/                 Database connection
├── database/migrations/    SQLite schema and imported source data
├── includes/               Shared bootstrap, header, and footer
├── scripts/                Command-line administrator setup
├── tests/                  Unit checks
├── var/                    Runtime SQLite database
├── categories.php          Category management
├── dispense.php            Pharmacy dispensing
├── index.php               Overview dashboard
├── login.php               Staff sign-in
├── medicines.php           Medicine catalog
├── reports.php             Pharmacy reports
└── stock.php               Stock movements
```

## Database and data handling

- HMS uses a local SQLite database and does not require a separate database server.
- The initial migration contains the supplied pharmacy, administrator, category, and medicine records from `hms_database.sql`.
- HMS never modifies the supplied SQL dump. It creates a new SQLite database file and refuses to initialize a non-empty, unversioned database file.
