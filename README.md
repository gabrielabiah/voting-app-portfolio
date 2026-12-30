# Church Leadership Voting App | Portfolio Edition

A full-stack Laravel application developed for a church session/elders election. This portfolio edition presents the application's engineering and workflows using a clean source snapshot. It omits operational documentation, live account credentials, deployment configuration, original Git history and election records. Use fictional data only.

## Problem and client benefit

Church leadership elections need a practical way to verify eligibility, issue voting credentials, guide members through the ballot, and consolidate results. The application provides a structured staff workflow and a dedicated voting portal, designed to reduce manual administration, streamline participation, and make election progress and results easier to manage.

## Features

- Administrative and election officer portals with role-based routes.
- Position and candidate configuration, including multi-selection ballots.
- Voting token generation, import, verification and reactivation workflows; printable token cards and exports.
- Token/PIN voter access, voting sessions, ballot submission and confirmation.
- Session opening/closing controls, live progress, voting lists and results.
- Laravel migrations, Eloquent models, separated service classes, and feature tests covering key workflows.

## Stack

PHP, Laravel 13, SQL (SQLite for this local demo; database-backed application design), Blade, JavaScript, Vite, PHPUnit, Dompdf and PhpSpreadsheet.

## Run locally

Prerequisites: a PHP runtime compatible with the locked Composer dependencies (PHP 8.5 recommended), Composer, Node.js 22.22+ and npm, and PDO SQLite. Use a disposable local environment; never connect this demo to production.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci --ignore-scripts
npm run build
```

Create fictional staff accounts by supplying a unique local-only password in your shell (do not commit it):

```bash
read -rsp "Set a local demo staff password (12+ characters): " DEMO_STAFF_PASSWORD
echo
export DEMO_STAFF_PASSWORD
php artisan db:seed
unset DEMO_STAFF_PASSWORD
php artisan serve --host=127.0.0.1
```

Open http://127.0.0.1:8000/login. Use `demo-admin` or `demo-officer` and the password you supplied locally. Configure fictional positions/candidates and tokens, verify credentials, and open voting via the staff portal before testing the ballot at the home page. No real election materials are supplied.

## Tests

```bash
php artisan test
```

The included test configuration uses a disposable in-memory SQLite database. The suite exercises role-specific functionality, token verification, multi-select voting, session controls and result feeds. This portfolio copy is for code review and local demonstration, not an independently audited election system or a production deployment.

## Portfolio validation

Validated locally on December 30, 2026, with a disposable SQLite database and locally installed dependencies:

- Front-end build completed successfully.
- 102 automated tests passed (472 assertions).
- Database migrations and the local-only fictional staff seeder completed successfully.

Portfolio-specific changes include removal of operational files, replacement of credential and identifying test fixtures, and correction of a missing model import and stale UI-label assertion in the results-feed test. The original operational project was not changed.

## Source and permissions

Prepared as a portfolio snapshot of Gabriel Abiah's work. No blanket open-source licence or permission to use live election infrastructure is granted by this README. Do not publish private records, credentials or infrastructure details.
