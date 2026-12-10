# Lumen Studio — Installation and System Utilization Manual

This manual explains how to install, configure, operate, and maintain the Lumen Studio photography booking system.

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [System Requirements](#2-system-requirements)
3. [Installation and Configuration Manual](#3-installation-and-configuration-manual)
   - [3.1 Download or Clone the Project](#31-download-or-clone-the-project)
   - [3.2 Install Dependencies](#32-install-dependencies)
   - [3.3 Environment Configuration](#33-environment-configuration)
   - [3.4 Database Setup](#34-database-setup)
   - [3.5 Run the Application](#35-run-the-application)
   - [3.6 TextBee SMS Configuration](#36-textbee-sms-configuration)
4. [System Utilization Manual](#4-system-utilization-manual)
   - [4.1 Client User Manual](#41-client-user-manual)
   - [4.2 Administrator User Manual](#42-administrator-user-manual)
5. [Booking and Payment Rules](#5-booking-and-payment-rules)
6. [SMS Notification Guide](#6-sms-notification-guide)
7. [Troubleshooting Guide](#7-troubleshooting-guide)
8. [Security and Maintenance](#8-security-and-maintenance)

---

## 1. Project Overview

**Project name:** Lumen Studio  
**System title:** Photography Studio Booking and Management System

Lumen Studio is a Laravel web application for clients to browse photography services, request bookings, review quotations, track payments, and receive booking updates. Administrators use the studio dashboard to manage the catalog, bookings, schedules, payments, settings, and SMS delivery logs.

### Main Purpose

The system centralizes photography studio operations and helps prevent unavailable or conflicting appointment slots while giving clients a clear view of booking status and payment balances.

### Problems Addressed

- Manual or conflicting appointment scheduling
- Unclear photography package and extra-service pricing
- Difficulty tracking downpayments and outstanding balances
- Lack of a central booking history
- Delayed communication about approved, rescheduled, cancelled, or completed sessions
- Manual monitoring of unavailable studio periods

### Main Features

| Area | Features |
|---|---|
| Public | Landing page, package catalog, package details, service catalog, studio information, contact page |
| Authentication | Client registration, login, passkey support, password reset, inactive-account protection |
| Client | Dashboard, booking wizard, live estimate, booking history, booking details, cancellation, quotation acceptance or decline, payment history, profile management, notification center |
| Packages | Create, edit, archive, restore, activate/deactivate, and assign package inclusions |
| Services | Create, edit, activate/deactivate, quantity limits, pricing, and duration |
| Booking Administration | Search/filter bookings, approve, reject, reschedule, cancel, complete, and send custom quotations |
| Scheduling | Configurable business hours, open days, lead time, advance window, slot interval, cleanup buffer, unavailable periods, and conflict detection |
| Payments | Record payments, confirm or reject them, refund confirmed payments, and calculate balances |
| Notifications | In-app notification center and TextBee SMS logs |
| Administration | Studio details, schedule rules, pricing/downpayment settings, cancellation cutoff, and administrator password |

### Technologies and Tools

- PHP 8.3
- Laravel Framework 13
- Laravel Fortify and Laravel Passkeys
- Blade templates
- Bootstrap 5.3
- Bootstrap Icons
- Vite 8
- SASS
- JavaScript
- FullCalendar
- Flatpickr
- Composer
- npm
- PHPUnit
- PostgreSQL as the configured `.env.example` database
- SQLite and MySQL configuration support are also present in the Laravel database configuration
- TextBee SMS API

### System Roles

| Role | Primary Access |
|---|---|
| Administrator | `/admin/dashboard`, booking, catalog, client, calendar, payment, SMS log, and studio settings management |
| Client | `/client/dashboard`, package and service browsing, bookings, payments, alerts, and profile management |

---

## 2. System Requirements

### Required Software

| Requirement | Details |
|---|---|
| PHP | 8.3 or newer |
| Framework | Laravel 13 |
| Database | PostgreSQL is recommended. SQLite is suitable for local/testing use. MySQL configuration is available in the project. |
| Composer | Required for PHP packages |
| Node.js and npm | Required for frontend assets |
| Web server | Laravel development server for local use |
| Web browser | A current version of Chrome, Edge, Firefox, or Safari |

### PHP Extensions

The exact extensions available depend on the operating system. Typical Laravel requirements include:

- `pdo`
- A matching PDO driver: `pdo_pgsql`, `pdo_sqlite`, or `pdo_mysql`
- `mbstring`
- `openssl`
- `fileinfo`
- `bcmath`
- `ctype`
- `curl`
- `json`
- `tokenizer`
- `xml`

For PostgreSQL, install `pdo_pgsql` and `pgsql`. If an installed package reports a missing extension, install that extension before continuing.

### Optional Development Tools

- Visual Studio Code
- Git
- PostgreSQL management tools such as pgAdmin
- Laravel Pail
- Laravel Pint
- PHPUnit

These tools are optional for running the application, except Git is needed when cloning through Git.

### TextBee Requirement

TextBee SMS is an implemented optional integration. The application can run without TextBee configuration, but SMS delivery will be skipped and a failed SMS log will be created for the attempted event.

---

## 3. Installation and Configuration Manual

The application is located in the `photostudio-laravel` directory.

### 3.1 Download or Clone the Project

1. Download the repository or clone it with Git:

   ```bash
   git clone https://github.com/georgerovic13/photo-studio-project
   cd Photo Studio Project-photostudio-laravel
   ```

2. Open the project root in Visual Studio Code:

   ```bash
   code .
   ```

3. Open the terminal in VS Code and enter the application directory:

   ```bash
   cd photostudio-laravel
   ```

> If you downloaded a ZIP file instead of using Git, extract it, open it in VS Code, and then run commands from `photostudio-laravel`.

### 3.2 Install Dependencies

Install the PHP dependencies:

```bash
composer install
```

Install the frontend dependencies using the lock file:

```bash
npm ci
```

Build the frontend assets:

```bash
npm run build
```

The project also provides this Composer setup script:

```bash
composer run setup
```

Before using `composer run setup`, review the `.env.example` database settings and configure the database as described below. The setup script creates `.env` if needed, generates an application key, runs migrations, installs npm dependencies, and builds assets.

### 3.3 Environment Configuration

1. Create the environment file:

   ```bash
   cp .env.example .env
   ```

   On Windows Command Prompt, use:

   ```cmd
   copy .env.example .env
   ```

2. Generate a private application key:

   ```bash
   php artisan key:generate
   ```

3. Configure the application URL:

   ```dotenv
   APP_NAME="Lumen Studio"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Manila
   ```

4. Configure only the database section you intend to use.

#### PostgreSQL Example

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=<database-name>
DB_USERNAME=<database-user>
DB_PASSWORD=<database-password>
```

Create a database with the same name before running migrations.

#### SQLite Example

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/photostudio-laravel/database/database.sqlite
```

Create the SQLite file if necessary:

```bash
touch database/database.sqlite
```

> PostgreSQL is recommended for full schedule protection because the project adds a PostgreSQL exclusion constraint for overlapping approved bookings. Application-level checks also protect bookings on SQLite and MySQL.

#### TextBee Example

```dotenv
TEXTBEE_API_KEY=<your-textbee-api-key>
TEXTBEE_DEVICE_ID=<your-textbee-device-id>
TEXTBEE_BASE_URL=https://api.textbee.dev/api/v1
```

Do not commit or paste real API keys. Keep the `.env` file private.

After changing database or service settings, clear cached configuration:

```bash
php artisan config:clear
php artisan cache:clear
```

### 3.4 Database Setup

1. Start PostgreSQL or prepare SQLite.
2. Create the database using the database name selected in `.env`.
3. Confirm database connectivity:

   ```bash
   php artisan db:show
   ```

4. Run migrations:

   ```bash
   php artisan migrate
   ```

5. Seed the initial studio settings, account records, catalog, and demo booking data:

   ```bash
   php artisan migrate --seed
   ```

To completely reset a local database and reapply migrations and seeders:

```bash
php artisan migrate:fresh --seed
```

> `migrate:fresh --seed` deletes all existing local database data. Never run it on a production database.

The DatabaseSeeder installs studio settings, an administrator record, demo client records, package/service catalog records, and demo booking records. The project may be configured to use PostgreSQL, SQLite, or MySQL. Obtain account credentials from the person who created or deployed the database. Do not place passwords in this README.

### 3.5 Run the Application

Build assets once for a production-style local run:

```bash
npm run build
php artisan serve
```

For active frontend development, run Vite in a second terminal:

```bash
npm run dev
```

Keep `php artisan serve` running and open:

- `http://127.0.0.1:8000`

The server's default port is 8000. If Artisan selects or is assigned a different port, use the URL printed in the terminal.

To stop the server, press `Ctrl+C` in the terminal running it.

You can verify that Laravel is responding with:

```bash
php artisan route:list
php artisan about
```

The `/` route should display the Lumen Studio landing page.

### 3.6 TextBee SMS Configuration

TextBee is implemented through `App\Services\TextBeeSmsService`.

1. Create a TextBee account.
2. Register or connect the device that will send messages.
3. Copy the TextBee API key and device ID.
4. Add these values to `.env` using placeholders or private environment values:

   ```dotenv
   TEXTBEE_API_KEY=<your-api-key>
   TEXTBEE_DEVICE_ID=<your-device-id>
   TEXTBEE_BASE_URL=https://api.textbee.dev/api/v1
   ```

5. Clear the configuration cache:

   ```bash
   php artisan config:clear
   ```

TextBee sends HTTP SMS requests to the configured device endpoint. The system normalizes Philippine `09XXXXXXXXX` numbers to `+63XXXXXXXXXX`, preserves valid `+` numbers, and records each attempt in the administrator SMS log.

To verify delivery:

1. Create or update a valid booking under a client profile containing a usable phone number.
2. Change the booking status or session schedule as an administrator.
3. Open **Admin → SMS logs**.
4. Check the recipient, event, status, response code, and error message.

The SMS integration is not a payment gateway and does not send payment confirmation text automatically.

---

## 4. System Utilization Manual

## 4.1 Client User Manual

### 1. Access the Landing Page

Open `http://127.0.0.1:8000/`. Public navigation provides access to packages, services, the studio story, and contact information.

### 2. Create a Client Account

1. Select **Register** or open `/register`.
2. Enter your first name, last name, email, optional phone number, password, and password confirmation.
3. Accept the booking terms.
4. Submit the form.

Registration creates an active client account and logs the user in automatically.

### 3. Log In

Open **Sign in** or `/login`. Enter the email and password associated with the account. Password reset is available from the login page.

Administrators are redirected according to their account role. Inactive accounts cannot access the authenticated areas.

### 4. Browse Photography Packages

Open **Packages** or `/packages`. Active packages are listed with prices and durations. Select a package to view descriptions and inclusions.

Archived or inactive packages are not offered as normal client selections.

### 5. Browse Extra Services

Open **Services** or `/services`. Services are grouped by category and display prices and durations where applicable.

### 6. Open the Booking Wizard

1. Sign in.
2. Open **Dashboard** and select the booking action, or visit `/client/bookings/create`.
3. The wizard shows active packages, active extra services, and studio scheduling settings.

Administrators cannot submit client booking requests.

### 7. Choose a Booking Type

The system implements three booking types:

| Booking Type | What It Means |
|---|---|
| Book as Is | Uses the selected package exactly as offered and does not accept extra services |
| Customize Package | Starts with a package and allows chargeable extra services |
| Build Your Own | Does not require a package; requires at least one active service and defaults to a minimum of 60 minutes |

### 8. Select a Package

For **Book as Is** or **Customize Package**, select an active package. Package name, base price, duration, and inclusions appear in the estimate.

Build Your Own does not require a package.

### 9. Add, Remove, or Adjust Extra Services

For Custom or Build Your Own bookings:

1. Select extra services from the wizard.
2. Increase or decrease quantities.
3. Remove a service by setting its quantity to zero.

The maximum quantity is controlled by the service configuration. Package-included services are shown as inclusions and are not charged again in the base estimate.

### 10. Review the Automatic Estimate

The system recalculates:

- Base package price
- Chargeable extra-service totals
- Session duration
- Downpayment amount
- Line-item details

The final server-side quote is used when the request is submitted. Package inclusions may be listed at zero cost.

### 11. Choose Date and Time

1. Select a date.
2. Choose one of the displayed available start times.
3. Unavailable times are disabled when they conflict with a schedule block or active/pending booking.

The date and duration must comply with studio settings.

### 12. Review and Submit

The booking form also provides optional preferences:

- Theme
- Color palette
- Backdrop
- Poses
- Special requests

Submitting a booking creates a pending booking and a unique booking reference. The client is redirected to the booking details page.

### 13. View Status and History

Open **My Bookings** at `/client/bookings`.

Status meanings:

| Status | Meaning |
|---|---|
| Pending review | Waiting for administrator review |
| Quotation sent | A custom quotation or discount is waiting for the client's response |
| Approved | The booking was approved and the slot is reserved |
| Rejected | The administrator declined the request |
| Cancelled | The booking was cancelled |
| Completed | The approved session was marked complete |

Use filters for status, date scope, and search where available.

### 14. Accept or Decline a Custom Quotation

When an administrator sends a quote:

1. Open the booking details.
2. Review the custom quote and discount.
3. Select **Accept Quote** to return it to the review queue.
4. Select **Decline Quote** to cancel the booking.

### 15. Cancel a Booking

Open the booking details and submit cancellation if the booking status is pending, quoted, or approved and if the cancellation cutoff permits client cancellation.

The system compares the cancellation time with the configured studio cutoff. If the cutoff has closed, contact the studio directly instead of submitting an online cancellation.

A successful cancellation releases the time slot.

### 16. Monitor Payments

Open **Payments** at `/client/payments`. Select a booking to view:

- Total amount
- Required downpayment
- Confirmed payments
- Remaining balance
- Payment records

Clients cannot record or confirm payments; an administrator performs these operations.

### 17. Manage Profile

Open `/client/profile` to update:

- First name
- Last name
- Email
- Phone number
- Address
- Password, with the current password for confirmation

### 18. Read Notifications

Open `/client/alerts` to view in-app alerts. Alerts can be marked individually or all at once. Rejected bookings also receive an in-app alert.

## 4.2 Administrator User Manual

Open `/login` using an active administrator account. A successful login leads to an administrator-accessible dashboard.

### 1. View the Dashboard

Open **Dashboard** at `/admin/dashboard`.

The dashboard summarizes studio activity, including pending approvals, monthly collections, confirmed revenue, today's schedule, and top-performing packages. The displayed metrics come from database and payment records.

### 2. Manage Packages

Open **Packages** at `/admin/packages`.

Available operations:

- Create a package
- Edit package details and price
- Set package duration
- Assign and set included quantities for services
- Activate or deactivate a package
- Archive or restore a package

Package price, duration, and inclusions affect booking estimates.

### 3. Manage Services

Open **Services** at `/admin/services`.

Available operations:

- Create or edit services
- Assign category and description
- Set price
- Set duration in minutes
- Set maximum quantity
- Activate or deactivate the service

Zero-duration services do not add time to the booking, while shoot and styling services with durations add to the session duration.

### 4. Manage Clients

Open **Clients** at `/admin/clients`.

The administrator can search and view client records and the client's associated booking/payment activity.

### 5. Review and Filter Bookings

Open **Bookings** at `/admin/bookings`.

Use filters for status, package, payment status, date, reference, client name, and sort order. Open a booking to review client information, package or service selections, preferences, payment summary, approver, and activity.

### 6. Approve a Booking

1. Open a pending booking.
2. Confirm client, package or service details, date, time, and duration.
3. Select **Approve**.

The system rechecks the schedule before approval. A conflict, schedule block, invalid lead time, or overlapping session can prevent approval. When successful:

- The status becomes approved.
- The approver and approval time are recorded.
- An in-app alert and approved SMS are attempted.
- Session reminders are synchronized.

### 7. Reject or Decline a Booking

1. Open the booking.
2. Select **Reject** or **Decline**.
3. Enter an optional rejection reason.

The status becomes rejected. Rejected bookings:

- Do not remain active schedule reservations.
- Receive an in-app alert.
- Do not currently send a TextBee SMS.

### 8. Reschedule a Booking

1. Open a pending, quoted, or approved booking.
2. Select the reschedule operation.
3. Enter a new date and start time.
4. Add an optional reschedule note.

The schedule is validated again. A conflict prevents the change. Successful rescheduling:

- Updates the session date and end time
- Keeps approved status for an approved booking or returns a pending/quoted booking to pending
- Creates an in-app alert
- Attempts a rescheduled SMS
- Updates reminder records

### 9. Cancel a Booking

Open the booking and select **Cancel**, then enter an optional reason.

Cancellation is available for pending, quoted, and approved bookings. It changes the status to cancelled, attempts an SMS and in-app alert, invalidates reminders, and releases the slot.

### 10. Complete a Booking

Open an approved booking and select **Complete**.

The status becomes completed and the system attempts an in-app alert and completed SMS. Reminders are cancelled.

### 11. Send a Custom Quote

For a pending or quoted booking:

1. Open the booking.
2. Enter a custom quote amount greater than zero.
3. Enter an optional discount.

The total becomes the package/subtotal amount plus custom quote, minus the discount. The status becomes quoted. The client can accept or decline the quote.

### 12. Manage the Calendar

Open **Calendar** at `/admin/calendar`.

The calendar displays bookings and unavailable schedule blocks according to the selected calendar view.

### 13. Manage Unavailable Schedule Blocks

Open **Schedule Blocks** at `/admin/schedule-blocks`.

Create blocks for the date, start time, end time, and reason. Blocks prevent matching session slots from being selected or approved. Edit or delete blocks when the unavailable period changes.

### 14. Manage Payments

Open **Payments** at `/admin/payments`.

Record a payment by selecting an active booking and entering:

- Amount
- Method: Cash, GCash, Bank transfer, or Other
- Optional reference number
- Payment date
- Status
- Optional notes

New payments default to confirmed. A payment cannot be recorded for a rejected or cancelled booking, and the confirmed-payment total cannot exceed the booking total.

Administrators can confirm, reject, or refund individual payment records. Refunded and rejected payments are excluded from confirmed totals.

### 15. Review SMS Logs

Open **SMS Logs** at `/admin/sms-logs`.

Filter logs by status or search recipient, booking reference, event, message, or error text. The table shows sent/failed status, response code, timestamp, and error details.

### 16. Configure Studio Settings

Open **Studio Settings** at `/admin/settings`.

The administrator can configure:

- Studio name, email, phone, address, Facebook URL, and about text
- Business opening and closing times
- Available days
- Minimum lead days
- Maximum advance booking days
- Slot interval
- Cleanup buffer
- Downpayment percentage
- Client cancellation cutoff

Settings affect availability and booking calculations immediately after they are saved.

The same page can change the administrator password; the current password is required.

---

## 5. Booking and Payment Rules

### Booking Types

- **Book as Is:** package price plus package duration; no extra charged services.
- **Customize Package:** package price plus quantities of active extra services.
- **Build Your Own:** no package price and at least one active extra service; duration is at least 60 minutes.

### Pricing Rules

- Package included services are line items with zero charge.
- Extra-service totals are `service price × quantity`.
- Session duration is the package duration plus each extra service's duration × quantity.
- Build Your Own duration is forced to at least 60 minutes.
- The server recalculates the quote during submission.
- Custom quotations and discounts are applied separately by the administrator.

### Duration and Quantity Rules

- Extra-service quantities must be positive and cannot exceed the service's configured maximum quantity.
- Store requests limit service quantities to 20 in general validation, while individual services may have a lower configured maximum.
- Build Your Own requires at least one service.
- Schedule requests require durations from 30 to 1440 minutes.

### Date and Time Rules

The defaults are:

- Studio opens at 09:00
- Studio closes at 18:00
- Open days are Monday through Saturday
- Minimum lead time is 2 days
- Maximum advance window is 120 days
- Slot interval is 30 minutes
- Cleanup buffer is 30 minutes
- Cancellation cutoff is 48 hours

These values are configurable in **Admin → Studio Settings**.

The system rejects dates:

- Earlier than the configured lead-time date
- Later than the configured advance window
- On closed days
- Outside business hours
- That would end after closing time
- That do not fit the configured slot interval

Pending, quoted, and approved bookings reserve active slots. Rejected, cancelled, and completed statuses do not block a slot as active bookings, although complete may occur after the session date.

Schedule blocks and cleanup buffers are considered when generating available times.

### Approval Process

1. Client submits a booking.
2. Status begins at pending.
3. Administrator can approve, reject, reschedule, cancel, or send a custom quotation.
4. A quotation is pending for client acceptance or decline.
5. Approval rechecks availability, locks the booking process, and creates approved status.
6. Approval reserves the slot and starts reminder synchronization.

PostgreSQL also has a database-level exclusion constraint for overlapping approved bookings.

### Downpayment and Balances

- The default downpayment percentage is 30%.
- The percentage is configurable in studio settings and is calculated using the final booking total.
- The required downpayment is rounded to cents using the system's money helper.
- Confirmed payments count toward the booking balance.
- Pending, rejected, and refunded payments do not count as confirmed totals.
- The outstanding balance is the total amount minus confirmed payments, with a minimum of zero.

### Booking Status Definitions

| Status | Description |
|---|---|
| Pending | Client submitted a request; administrator review is still required |
| Quotation sent | An administrator custom quote or discount is waiting for client action |
| Approved | Schedule and booking were approved |
| Rejected | Administrator declined the booking |
| Cancelled | Booking was cancelled by a client or administrator |
| Completed | Approved session was marked complete |

---

## 6. SMS Notification Guide

TextBee attempts SMS notifications for these booking events:

| Event | TextBee SMS | In-App Alert |
|---|---|---|
| Approved | Yes | Yes |
| Declined/rejected | No | Yes |
| Rescheduled | Yes | Yes |
| Cancelled | Yes | Yes |
| Completed | Yes | Yes |

The administrator performs the status or schedule update in the booking details. The system then creates the in-app alert and attempts SMS delivery to the client's stored phone number.

Session reminders are in-app alerts only. The scheduled reminder system supports one day, one hour, and five-minute reminders for approved sessions.

### SMS Delivery Troubleshooting

1. Confirm `TEXTBEE_API_KEY` and `TEXTBEE_DEVICE_ID` exist in `.env`.
2. Confirm `TEXTBEE_BASE_URL` uses the TextBee API base URL.
3. Confirm the client phone number is usable. Local Philippine mobile numbers should begin with `09`.
4. Confirm TextBee is reachable and the configured device is active.
5. Run `php artisan config:clear`.
6. Repeat the booking status operation.
7. Open **Admin → SMS logs** and inspect the response status or error message.

If the credentials or recipient are missing, TextBee is skipped and the attempt is logged as failed.

---

## 7. Troubleshooting Guide

| Problem | Possible Cause | Solution |
|---|---|---|
| Composer install fails | Composer/PHP version mismatch or missing PHP extensions | Check `php -v` and `composer --version`; install PHP 8.3-compatible extensions and rerun `composer install` |
| npm install/build fails | Node/npm mismatch or incomplete lockfile install | Run `node -v`, `npm -v`, and `npm ci`; then run `npm run build` |
| `artisan` cannot run | Dependencies missing or PHP unavailable | Run `composer install`, then `php artisan about` |
| Application will not start | `.env` missing, port in use, or key missing | Copy `.env.example` to `.env`, run `php artisan key:generate`, and try `php artisan serve --port=8001` |
| Database connection error | Wrong database host, name, user, password, or PDO driver | Verify the matching `.env` values, start PostgreSQL, and run `php artisan db:show` |
| SQLite database error | SQLite file missing or PDO SQLite unavailable | Create `database/database.sqlite`, set `DB_CONNECTION=sqlite`, and verify `pdo_sqlite` |
| Migration error | Existing schema conflict or PostgreSQL extension permission | Check migration output and database user privileges; use a clean local database or restore a backup |
| Migration view error | Unsupported SQL or stale database objects | On a disposable local database, run `php artisan migrate:fresh --seed`; restore known-good backups otherwise |
| Missing `.env` settings | Environment file was not created | Copy `.env.example` to `.env`, run `php artisan key:generate`, and clear configuration |
| Login fails | Wrong credentials, inactive account, or account not seeded | Verify the account status and obtain credentials from the system owner; reseed only on a local database |
| Password reset email does not arrive | Mailer defaults to log in local environment | This project uses the log mailer locally unless an external mail transport is configured |
| Booking submission fails | Missing package, missing service, invalid date/time, or conflict | Follow the validation message, choose an active package/service, and select an available slot |
| No available session times | Closed day, duration too long, conflict, lead/advance rule, or schedule block | Review studio settings and choose another date or shorter service selection |
| Schedule conflict | Pending, quoted, or approved booking already reserves the time | Choose another suggested slot; pending bookings are also active reservations |
| Double approval prevented | Another approval changed the same slot | Refresh the booking page and choose a different schedule |
| Incorrect price/duration | Catalog, inclusions, quantity, or downpayment settings changed | Reopen the wizard for a fresh server calculation and verify admin package/service/settings |
| Custom quote validation fails | Quote missing or discount exceeds allowed total | Enter a custom quote over zero and keep discount within the booking total |
| SMS remains failed | TextBee credentials, device, phone format, or network issue | Check SMS log/error text, `.env`, device availability, and recipient phone |
| SMS log missing | SMS skipped before delivery or database log insertion failed | Check Laravel logs and TextBee configuration |
| 404 page appears | Incorrect URL or route not generated | Run `php artisan route:list` and use the listed route |
| 403 page appears | Administrator/client role mismatch or inactive account | Sign in with the correct role and account status |
| Stale settings or routes | Laravel cached configuration or routes | Run `php artisan optimize:clear` |

### Useful Recovery Commands

```bash
php artisan optimize:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
php artisan migrate:status
php artisan route:list
```

Run tests:

```bash
php artisan test
```

---

## 8. Security and Maintenance

- Never commit `.env`, database files, API keys, passwords, or private SMS credentials.
- Use a unique `APP_KEY` for each deployment.
- Replace all seeded or demo credentials before production use.
- Use secure, unique passwords and limit administrator access.
- Give database users only the permissions required for migrations and application operations.
- Keep PostgreSQL, PHP, Composer dependencies, npm dependencies, and the operating system updated.
- Back up the database and any uploaded files before updates or migrations.
- Test migrations and dependency updates on a staging copy before production.
- Never run `migrate:fresh` against a production database.
- Avoid directly editing database rows for active bookings or payments; use the application interface or controlled maintenance scripts.
- Review Laravel logs and TextBee SMS logs when delivery or booking operations fail.
- Before deploying, set `APP_ENV=production`, `APP_DEBUG=false`, and a valid public `APP_URL`.
