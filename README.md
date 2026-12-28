# TakaTrack
TakaTrack is a Laravel web app for students to track income and expenses, set monthly budgets and savings goals, manage bills and loans, and split shared costs with friends. Built with PHP, MySQL and MVC.

TakaTrack is a web application that helps students and young people record
income and expenses, plan monthly budgets, reach savings goals and split bills
with friends or roommates, so they know where their money goes each month.

## Features
- Income and expense tracking with custom categories and subcategories
- Multiple accounts (cash, bank, wallet) and transfers between them
- Recurring transactions generated automatically
- Monthly budgets with limit warnings
- Savings goals with progress tracking
- Bill reminders, and loan and debt tracking
- Shared expense groups with splitting and settlement tracking
- Monthly reports, category analysis and period comparison
- CSV export and backup
- Rule-based budget recommendations
- Admin dashboard

## Tech Stack
Laravel (PHP), MySQL, Blade, Chart.js. MVC architecture.

## Getting Started
1. Clone the repository
2. composer install
3. Copy .env.example to .env and set your database details
4. php artisan key:generate
5. php artisan migrate --seed
6. php artisan serve
7. Open a second terminal and run php artisan schedule:work (creates recurring entries and sends bill reminders every day)

### After pulling Sprint 2
Run `php artisan migrate` once. It adds one column to the recurring rules and bills tables and keeps all data.

### After pulling Sprint 3
1. Run `composer install`. Sprint 3 uses a new package (laravel-dompdf) to make the PDF report.
2. Run `php artisan migrate`. It adds one column to the group members and expense splits tables and keeps all data.

### After pulling Sprint 4
Run `php artisan migrate`. It adds one column to the recommendations and users tables and keeps all data.
The charts use Chart.js, which is already in `public/js`, so nothing has to be installed.

### Admin area
Log in as an admin and open "Admin" in the menu. The seeder creates admin@takatrack.test with the password `password`. Change it before any real use.

### Daily jobs
| Command | What it does | Time |
| --- | --- | --- |
| `php artisan recurring:generate` | Creates the transactions of recurring rules that are due | 00:05 |
| `php artisan bills:send-reminders` | Emails users about bills due within 3 days | 08:00 |

With `MAIL_MAILER=log` the emails are written to `storage/logs/laravel.log`. Set the SMTP values in `.env` to send real ones.

### Tests
`php artisan test`

## Progress
- Sprint 1: login and roles, categories, accounts, income and expense tracking
- Sprint 2: transfers, search and filter, recurring transactions, monthly budgets, budget warnings, savings goals, bill reminders
- Sprint 3: loans and debts, shared expense groups, expense splitting, settlements, monthly report with PDF download
- Sprint 4: category analysis with charts, period comparison, CSV export, backup and restore, rule-based recommendations, admin area

