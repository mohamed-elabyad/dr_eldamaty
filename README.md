# Dr. Eldamaty — Clinic Booking API

A Laravel 13 REST API powering a clinic appointment booking platform: patient-facing booking & payments, and an admin panel for managing clinics, schedules, staff, and notifications.

## Overview

The API serves two kinds of clients against the same backend:

- **Patients** — register/login (with email OTP verification), browse clinic availability, book/cancel appointments, pay via Stripe, and receive push/in-app notifications.
- **Admins/staff** — authenticate on a separate guard, manage clinics and doctor profiles, control the booking calendar (unavailable dates/slots), manage bookings, send grouped notifications, and manage admin users, roles & permissions.

All endpoints are versioned and namespaced under `/api/v1`.

## Tech Stack

| Concern | Choice |
|---|---|
| Framework | Laravel 13 (PHP 8.3+) |
| Database | MySQL |
| Auth | Laravel Sanctum — two guards: `sanctum` (patients) and `admin` (staff) |
| Authorization | spatie/laravel-permission (roles & granular permissions) |
| Payments | Stripe (`stripe/stripe-php`) — Checkout + webhooks |
| Push notifications | Firebase Cloud Messaging (`kreait/laravel-firebase`) |
| Media | spatie/laravel-medialibrary |
| Translations | spatie/laravel-translatable |
| Testing | Pest 4 |
| Assets | Vite + Tailwind CSS 4 |
| AI tooling | Laravel Boost |

## Core Features

- **OTP-based auth flows** — email verification and password reset via one-time codes, rate-limited (`throttle:10,1`).
- **Dual-guard authentication** — patients and admins are fully separate identities (separate models, guards, and token scopes).
- **Booking engine** — available-slot calculation per clinic, booking creation/cancellation, and an admin-facing booking calendar for blocking dates/time slots.
- **Stripe payments** — hosted Checkout sessions with success/cancel redirects and signed webhook handling, tracked via `payments` and `stripe_webhook_events`.
- **Notifications** — per-user in-app notifications, FCM push delivery with device-token management (with automatic pruning of invalid tokens), and admin-triggered grouped/broadcast notifications targeted by segment.
- **RBAC** — admin roles and permissions managed through `spatie/laravel-permission`, enforced via route-level `can:` middleware.
- **Scheduled jobs** — automatic booking status transitions (in-progress → completed) and appointment reminders.
- **Localization** — translatable clinic/article content and locale-aware notifications.

## Architecture

```
app/
├── Console/Commands/     # Scheduled artisan commands (reminders, status transitions)
├── Enums/                # BookingStatus, PaymentStatus/Method, OtpType, WebhookStatus, Locale, Platform, WeekDays...
├── Http/
│   ├── Controllers/Api/V1/        # Patient-facing controllers
│   │   └── Admin/                 # Admin-facing controllers
│   ├── Requests/V1/                # Form Request validation, versioned
│   └── Resources/V1/               # API response transformers
├── Jobs/                 # Queued work (notifications, media, etc.)
├── Models/               # Eloquent models
├── Notifications/        # Mail/database/FCM notification classes
├── Policies/             # Authorization policies
├── Repositories/         # Data access layer
├── Services/V1/          # Business logic, versioned (Admin/ subset for staff flows)
└── Traits/
```

Routes are split by audience and mounted under a versioned prefix:

```
routes/api.php                     → routes/api/v1/routes.php        (patients)
                                    → routes/api/v1/admin/routes.php  (admins, prefixed /admin)
```

## Getting Started

### Requirements

- PHP 8.3+
- Composer
- MySQL
- Node.js (for building front-end assets via Vite)

### Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Update `.env` with your MySQL credentials (see [Environment](#environment) below), then:

```bash
php artisan migrate --seed
npm install
npm run build
```

### Local development

```bash
composer run dev
```

This runs the PHP dev server, the queue listener, and the Vite dev server concurrently.

## Environment

The app is configured entirely through `.env`. Copy `.env.example` and fill in the values relevant to your environment — see the comments in that file for details on each group:

- **App** — `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_URL`
- **Database** — MySQL only (`DB_CONNECTION=mysql`, host/port/database/credentials)
- **Session / Cache / Queue** — default to the `database` driver
- **Mail** — used for OTP delivery
- **Stripe** — `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET` (test keys from your [Stripe dashboard](https://dashboard.stripe.com/test/apikeys))
- **Firebase** — web app config for FCM, plus `FIREBASE_CREDENTIALS` pointing at a service-account JSON file (never commit this file — see `.gitignore`)

## Testing

```bash
composer test
# or
php artisan test
```

Tests are written with Pest 4 under `tests/`.

## Code Style

```bash
vendor/bin/pint
```


### License

This project is open-source software licensed under the MIT license.

---

**Built with Laravel, Filament, and modern web technologies to deliver a seamless healthcare booking experience.**

### Author

Developed by **Mohamed Elabyad**

📧 [m.elabyad.work@gmail.com](mailto:m.elabyad.work@gmail.com)

Feel free to reach out for questions, feedback, or collaboration opportunities!
