# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.0.0] - 2026-07-06

### Initial Release

We are excited to release `ajaylove1shi/mp-online-service-center-management-system`, Automatic API documentation for any Laravel application — no matter how the business logic is organised, generate OpenAPI 3.1 / Postman documentation and a beautiful interactive dashboard for any Laravel application.

### Added

* **Dashboard**: Total customers/services, today's transactions, collections, income, expenses, net profit, Cash/Bank/UPI balances, pending customer dues, monthly & yearly summaries, 7-day chart, and low-balance alerts.
* **Service & Category Management**: 8 pre-configured MP Online/CSC categories and 23 services with charges, portal costs, other costs, and auto-calculated profit margins.
* **Customer Management**: Profiles, transaction history, pending dues, partial & advance payments, printable & CSV account statements.
* **Transaction Management**: Fast billing with auto-calculated totals, discounts, portal fees, paid/pending amounts, status workflow (`pending`, `processing`, `completed`, `failed`, `cancelled`) with automatic financial reversals, and printable A4/80mm thermal receipts.
* **Complete Financial Management**: Cash Counter, Bank Accounts, UPI Wallets, Cash Deposits/Withdrawals, Bank Transfers, and an atomic `account_ledger_logs` audit trail.
* **Income & Expense Management**: Categorized expenses (Shop Rent, Electricity & Internet, Paper/Printing, Ink & Maintenance, Salaries) and other income with automatic balance updates.
* **Provider / Portal Balance Management**: Track MP Online, CSC, NSDL, AEPS, and BBPS wallet balances, recharges from Cash/Bank/UPI, automatic transaction deductions, and commissions.
* **Reports**: Daily/Monthly/Yearly P&L, Service-wise Earnings, Expenses, Pending Dues, Cashbook & Bankbook, and Provider Balances — all printable and exportable to CSV.
* **Staff & RBAC**: Role-based access control (`Admin`, `Manager`, `Operator`, `Accountant`) tracking who performed every transaction.
* **Settings, Daily Closing & Backups**: Business profile, logo upload, receipt customization, daily cash denomination reconciliation, and one-click database backup/restore.
* Compatible with Laravel **10, 11, 12**.
* Supports PHP **8.1, 8.2, 8.3, and 8.4**.

*This project is currently in its initial stable release. For feature requests or bug reports, please open an issue in the repository.*
