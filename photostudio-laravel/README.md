# Lumen Studio — Photo Studio Booking & Management System

> **Project:** Photo Studio Booking and Management System with Package Customization  
> **Researcher:** George Rovic B. De La Peña  
> **Stack:** Laravel 11/12 · PHP 8.2+ · Bootstrap 5.3 · PostgreSQL 16 · Vite + Sass  

---

## 1. Features & Modules

### 🌐 Public Portal
- **Hero & Presentation:** Daylight photography studio showcase with featured packages and studio story.
- **Package Catalog (`/packages`):** Active photography package listings with formatted prices, durations, and included services.
- **Service Catalog (`/services`):** Categorized add-on services (Shoot Time, Digital & Retouching, Prints & Keepsakes, Styling & Glam).
- **Inquiries & Contact (`/contact`):** Rate-limited inquiry form feeding into the Admin communication center.
- **Authentication:** Custom Bootstrap auth screens for Registration, Login, and Password Reset.

### 👤 Client Area (`/client`)
- **Interactive Booking Wizard (`/client/bookings/create`):**
  1. **Book as Is:** Curated package with all base inclusions frozen at ₱0.00 line totals.
  2. **Customize Package:** Base package with custom add-on services and quantity counters.
  3. **Build Your Own:** Flexible service selection with an enforced 60-minute studio minimum.
  4. **Live Estimation Sidebar:** Real-time client preview recalculates upon change; **server recalculates all subtotals, durations, and downpayment requirements upon submit**.
  5. **Availability Calendar:** Dynamic time slots constrained by studio business hours, operating days, lead time, advance window, and conflicting sessions.
- **Booking Management (`/client/bookings`):** Itemized breakdown, status timeline, and self-cancellation prior to studio cutoff.
- **Payment History (`/client/payments`):** Audit of recorded downpayments and balance tracking.
- **Profile (`/client/profile`):** Client contact and security settings.

### 🛡️ Admin Dashboard & Operations (`/admin`)
- **KPI Overview (`/admin/dashboard`):** Real-time metrics for pending approvals, monthly collections, confirmed revenue, today's schedule, and top-performing packages.
- **Package & Service Management (`/admin/packages`, `/admin/services`):** Full catalog CRUD, inclusion configuration, active toggles, and archival.
- **Booking Transitions (`/admin/bookings`):**
  - **Approve:** Locks the schedule slot inside a `DB::transaction()` re-verifying availability.
  - **Reject:** Requires a stated reason and alerts the client.
  - **Reschedule:** Re-checks slot availability for the new date and time.
  - **Custom Quote:** Admin adds custom pricing for off-catalog special requests.
  - **Complete & Cancel:** Session lifecycle management.
- **Studio Calendar & Unavailable Blocks (`/admin/calendar`, `/admin/schedule-blocks`):** Interactive FullCalendar grid showing approved bookings, pending sessions, and studio maintenance blocks.
- **Payment Collection Management (`/admin/payments`):** Record downpayment and balance payments via Cash, GCash, Bank Transfer; confirm or reject pending records.
- **Studio Configuration (`/admin/settings`):** Configurable business hours, open days, minimum lead time, advance reservation limits, slot intervals, downpayment percentage, and cancellation cutoff.

---

## 2. Double-Booking Prevention Architecture

To guarantee zero double-bookings:
1. **Application-Level Pre-check:** `ScheduleService` validates business operating hours, open days, advance limits, lead time, unavailable blocks, and existing approved sessions.
2. **Atomic Approval Transaction:** Approvals execute inside `DB::transaction()` with `lockForUpdate()`, asserting slot availability before committing status changes.
3. **Database-Level Exclusion Constraint (PostgreSQL):**
   ```sql
   CREATE EXTENSION IF NOT EXISTS btree_gist;

   ALTER TABLE bookings
   ADD CONSTRAINT no_overlapping_approved_bookings
   EXCLUDE USING gist (
       session_date WITH =,
       tsrange(
           (session_date::timestamp + start_time),
           (session_date::timestamp + end_time)
       ) WITH &&
   ) WHERE (status = 'approved');
   ```

---

## 3. Demo Credentials

The database seeder produces pre-configured demo accounts:

| Role | Email | Password | Access |
|---|---|---|---|
| **Administrator** | `admin@photostudio.local` | `Admin@12345` | `/admin/dashboard` |
| **Client** | `client@photostudio.local` | `Client@12345` | `/client/dashboard` |
| **Client 2** | `juan.delacruz@example.com` | `Password@12345` | `/client/dashboard` |

---

## 4. Local Installation & Setup

### Prerequisites
- PHP 8.2 or 8.3 with `pdo_pgsql`, `pdo_sqlite`, `bcmath`, `mbstring`
- Composer
- Node.js (v18+) & NPM
- PostgreSQL 16 (or SQLite for testing)

### Setup Steps
```bash
# 1. Install dependencies
composer install
npm install

# 2. Build assets
npm run build

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# Configure your PostgreSQL connection in .env:
# DB_CONNECTION=pgsql
# DB_HOST=127.0.0.1
# DB_PORT=5432
# DB_DATABASE=photostudio_laravel
# DB_USERNAME=postgres
# DB_PASSWORD=

# 4. Run migrations with seeders
php artisan migrate --seed

# 5. Run tests
php artisan test

# 6. Start the local server
php artisan serve
```

### Mail configuration

Laravel's built-in password-reset notifications remain enabled through the configured mail transport. Local development defaults to `MAIL_MAILER=log`, which writes messages to the application log instead of delivering them to real inboxes. Configure a mail transport in `.env` if password-reset messages need to reach a real inbox. Booking, payment, and appointment emails and the Email Log/History interfaces are not enabled. Existing email-log database records and migrations are retained.

### Booking notifications and appointment reminders

Booking approvals, rejections, reschedules, cancellations, and scheduled session reminders create client-only in-app alerts. A scheduled command sends deduplicated reminders 24 hours, one hour, and five minutes before each currently approved session; reminders are invalidated when a booking is cancelled, declined, or rescheduled. The client notification center is available from the bell in the public navigation.

The application timezone defaults to `Asia/Manila` and can be overridden with `APP_TIMEZONE`. Run Laravel's scheduler once per minute so reminder windows are processed on time. Add this to the server's crontab:

```cron
* * * * * cd /path/to/photostudio-laravel && php artisan schedule:run >> /dev/null 2>&1
```

When the scheduler is not running, reminder processing will be delayed; reminders whose scheduled time has already passed are marked missed rather than sent for an outdated appointment.

---

## 5. Automated Tests

The test suite covers unit logic for pricing, schedule validation, duration rules, authentication, client booking wizards, admin approval concurrency, payments, and scheduled reminders:

```bash
php artisan test
```

Expected result:
```
PASS Tests\Unit\PricingServiceTest
PASS Tests\Unit\ScheduleServiceTest
PASS Tests\Feature\AuthTest
PASS Tests\Feature\BookingFlowTest
PASS Tests\Feature\AdminBookingTest
PASS Tests\Feature\PaymentTest
PASS Tests\Feature\CatalogTest
PASS Tests\Feature\ReminderCommandsTest
```
