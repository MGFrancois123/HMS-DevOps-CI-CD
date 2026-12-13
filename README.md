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

State-changing forms use session-bound CSRF tokens. Database access uses prepared statements; inventory and dispense updates use transactions.

## Technology requirements

- PHP 8.3 or later with `PDO`, `pdo_sqlite`, `FFI`, and Composer
- Apache with PHP (for example, XAMPP), or PHP's built-in development server

## Installation

### 1. Initialize the database

Run `composer install`, then start HMS. If Turso is not configured, first database access creates `var\hms.sqlite` and applies `database\migrations\001_initial_schema.sql`. The migration imports the pharmacy, administrator, categories, and medicines from `hms_database.sql`; it also creates the dispense and stock-history tables.

For local Docker use, Compose stores the SQLite file in the persistent `hms_sqlite_data` volume.

### 2. Configure Turso for Render Free

Render Free services have an ephemeral filesystem, so their local SQLite file is lost on restart or redeploy. To use persistent SQLite-compatible storage without upgrading Render:

1. Create a Turso database and an authentication token using the [Turso CLI](https://docs.turso.tech/quickstart).
2. In Render, open the service's **Environment** settings and add:

   | Variable | Value |
   | --- | --- |
   | `TURSO_URL` | The database URL returned by Turso |
   | `TURSO_AUTH_TOKEN` | The database authentication token |

3. Save and redeploy. On first connection, HMS creates its schema and imports the supplied database records into Turso.

Do not put the Turso token in source control or share it in chat. The local `.env` file is not loaded by the application; configure these values in Render's environment settings.

### 3. Set an administrator password

After configuring Turso and redeploying, open Render Shell and run:

```powershell
php scripts\create_admin.php admin
```

Enter and confirm a password of at least 12 characters when prompted. This resets the `admin` password in the database selected by the Render environment. The script stores only a password hash.

### 4. Start the application

Choose one option:

- **XAMPP:** Start Apache, then open `http://localhost/Devops/HMS/` when this project is located at `C:\xampp\htdocs\Devops\HMS`.
- **PHP development server:** From this project directory, run:

  ```powershell
  php -S 127.0.0.1:8081
  ```

  Then open `http://127.0.0.1:8081`.

Sign in with the administrator account you created.

## Configuration

The database connection is defined in [`config/database.php`](config/database.php). It connects to Turso when both `TURSO_URL` and `TURSO_AUTH_TOKEN` are set; otherwise it uses the local SQLite file at `var\hms.sqlite`. `HMS_DB_PATH` can override the local SQLite path.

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

The unit tests cover input validation, imported SQLite records, and the Turso adapter when FFI is available. To exercise the workflow, set an administrator password, then use the application to add a category and medicine, receive stock, and record a dispense.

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

- HMS uses SQLite locally and can connect to a persistent Turso database for Render Free deployments.
- The initial migration contains the supplied pharmacy, administrator, category, and medicine records from `hms_database.sql`.
- HMS never modifies the supplied SQL dump. It initializes a new local SQLite file or an empty Turso database from the migration.
