# MP Online Service Center Management System (Laravel 12)

A complete, production-ready **MP Online & CSC Service Center Management System** built with **Laravel 12** to manage services, customers, transactions, cash/bank/UPI balances, provider wallets, income & expenses, daily cash reconciliation, staff roles, receipts, reports, and database backups from a single admin dashboard.

## Included Modules

1. **Dashboard**: Total customers/services, today's transactions, collections, income, expenses, net profit, Cash/Bank/UPI balances, pending customer dues, monthly & yearly summaries, 7-day chart, and low-balance alerts.
2. **Service & Category Management**: 8 pre-configured MP Online/CSC categories and 23 services with charges, portal costs, other costs, and auto-calculated profit margins.
3. **Customer Management**: Profiles, transaction history, pending dues, partial & advance payments, printable & CSV account statements.
4. **Transaction Management**: Fast billing with auto-calculated totals, discounts, portal fees, paid/pending amounts, status workflow (`pending`, `processing`, `completed`, `failed`, `cancelled`) with automatic financial reversals, and printable A4/80mm thermal receipts.
5. **Complete Financial Management**: Cash Counter, Bank Accounts, UPI Wallets, Cash Deposits/Withdrawals, Bank Transfers, and an atomic `account_ledger_logs` audit trail.
6. **Income & Expense Management**: Categorized expenses (Shop Rent, Electricity & Internet, Paper/Printing, Ink & Maintenance, Salaries) and other income with automatic balance updates.
7. **Provider / Portal Balance Management**: Track MP Online, CSC, NSDL, AEPS, and BBPS wallet balances, recharges from Cash/Bank/UPI, automatic transaction deductions, and commissions.
8. **Reports**: Daily/Monthly/Yearly P&L, Service-wise Earnings, Expenses, Pending Dues, Cashbook & Bankbook, and Provider Balances — all printable and exportable to CSV.
9. **Staff & RBAC**: Role-based access control (`Admin`, `Manager`, `Operator`, `Accountant`) tracking who performed every transaction.
10. **Settings, Daily Closing & Backups**: Business profile, logo upload, receipt customization, daily cash denomination reconciliation, and one-click database backup/restore.

## How the money works (read once)
* Every movement in/out of a Cash/Bank/UPI/Wallet account is an immutable ledger entry (corrections post reversing entries).
* Income per bill = service charge + extra charges - discount + commission. Portal fee and GST are pass-through (not income).
* Profit per bill = income - service cost. Net profit = profit - expenses - purchases.
* Customer payments, advances, transfers, provider recharges are balance movements, never income -> no double counting.
* Provider wallet is separate from business accounts. Bill with a provider deducts (portal fee + service cost) from it.
* Cancelled / failed bills: dues cleared, provider deduction restored, paid money refunded (to account or customer advance).

## Installation

Follow these steps to install and run the project locally.

### Prerequisites

Make sure the following software is installed:

- PHP 8.2 or higher
- Composer
- Git
- MySQL (optional, if you prefer MySQL over SQLite)

### 1. Clone the Repository

```bash
git clone https://github.com/ajaylove1shi/mp-online-service-center-management-system.git

cd mp-online-service-center-management-system
```

### 2. Install PHP Dependencies

```bash
composer install
```

### 3. Configure Environment

Copy the example environment file:

**Linux / macOS / Git Bash:**
```bash
cp .env.example .env
```

**Windows (Command Prompt):**
```cmd
copy .env.example .env
```

Generate the application key:

```bash
php artisan key:generate --force
```

### 4. Configure Database

Choose either SQLite or MySQL.

**Option A: MySQL  (Default / Recommended for Quick Setup)**

Create a database in MySQL and update your `.env` configuration:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=oscm
DB_USERNAME=root
DB_PASSWORD=
```

**Option B: SQLite**

Create the SQLite database file:

```bash
touch database/database.sqlite
```

Update your `.env`:

```env
DB_CONNECTION=sqlite
```

On Windows PowerShell, create the file using:

```powershell
New-Item database/database.sqlite -ItemType File
```

Update the database credentials according to your local environment.

### 5. Run Migrations and Seed Initial Data

```bash
php artisan migrate --seed --force
```

### 6. Link Storage

Create the symbolic link required for uploaded files and logo storage:

```bash
php artisan storage:link
```

### 7. Clear Application Cache

```bash
php artisan optimize:clear
```

### 8. Start the Development Server

```bash
php artisan serve
```

Open the application in your browser:

```text
http://127.0.0.1:8000
```

**Installation completed!**

Your MP Online Service Center Management System should now be ready to use.

## Default Login Credentials

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@mponline.local` | `password` |

> **Security Tip:** Change all default passwords immediately after first login under **Staff & Roles**.

## Changelog

See [Changelog.md](Changelog) for recent changes.

## Contributing

We welcome contributions from the community to make this library more stable and powerful! To submit changes:

1. Fork the Project Repository.
2. Create a feature branch tracking changes (`git checkout -b feature/new-feature`).
3. Commit your changes safely (`git commit -m 'Add some new-feature'`).
4. Push code updates to your remote fork branch (`git push origin feature/new-feature`).
5. Open a formal Pull Request against our development pipeline.

## License

This software package is distributed under the conditions of the **MIT License**. For deep-dive conditions regarding reuse permissions, please check the [License](License.md) file included inside this source root folder.