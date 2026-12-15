# LibraCore

LibraCore is a complete library management system for tracking a physical book collection and running day-to-day circulation: cataloging, copy inventory, borrowing requests, approvals, returns, renewals, reservations, fines, notifications, and reporting.

It is built as a server-driven SPA with two roles — **Admin** (library staff) and **Borrower** — each with its own dashboard and navigation.

## Stack

| Layer           | Technology                                                                    |
| --------------- | ----------------------------------------------------------------------------- |
| Backend         | Laravel 13 (PHP 8.5), Eloquent, form requests, middleware, scheduled commands |
| Frontend        | Inertia.js v3, Vue 3 (Composition API, `<script setup>`), TypeScript          |
| Styling         | Tailwind CSS v4, shadcn-style component primitives, custom design tokens      |
| Auth            | Laravel Fortify (login, registration, password reset, 2FA, passkeys)          |
| Routing helpers | Laravel Wayfinder (generated TypeScript route functions)                      |
| Build           | Vite+ (`vp`), Laravel Vite plugin                                             |
| Database        | SQLite by default; MySQL supported; in-memory SQLite for tests                |
| Tests           | Pest 5 + PHPUnit, Larastan (PHPStan level 7)                                  |
| Code style      | Pint (PHP), Vite+ formatter/linter (JS/TS/Vue), `vue-tsc`                     |

## Domain model

| Table                    | Purpose                                                                           |
| ------------------------ | --------------------------------------------------------------------------------- |
| `users`                  | Admins and borrowers (`role`, `membership_code`, `phone`, `address`, `is_active`) |
| `categories`             | Genre / collection of titles                                                      |
| `books`                  | Bibliographic records (title, ISBN, author, publisher, year, description, cover)  |
| `book_copies`            | Physical copies with a unique copy code, shelf location, condition, and status    |
| `borrowing_transactions` | Request → approval → loan → return flow, renewals, due dates                      |
| `reservations`           | Queue: pending → ready → fulfilled (picked up) / cancelled / rejected / expired   |
| `fines`                  | Overdue charges with paid / waived states                                         |
| `activities`             | Audit feed of important transactions                                              |
| `library_settings`       | Configurable borrowing limit, loan period, renewals, fine rate, grace days        |
| `notifications`          | Database notifications (approval, rejection, due, overdue, reservation ready)     |

## Features

### Admin

- Dashboard with collection stats, pending requests, overdue loans, fines, activity feed, and a custom chart
- Book CRUD with cover upload, search, category and availability filters
- Category management
- Physical copy management with unique IDs, shelf, condition, and manual availability control
- Borrower management, account activation/deactivation, loan and fine history
- Borrowing approvals, rejections, returns, renewal approvals/rejections with copy assignment under a database lock
- Reservation queue management: mark ready, record pickup (starts the loan), reject
- Fine assessment, payment recording, and waivers
- Reports: inventory, borrowings, overdue, borrower activity, most borrowed — with one-click CSV download and browser print
- Library settings for borrowing limit, loan period, renewals, fine rate, and grace days

### Borrower

- Dashboard with current loans, due dates, reservations, and outstanding fines
- Catalog browse, search, category and availability filters, sort, and a grid/list toggle remembered per browser
- Book detail with borrowing request or reservation when unavailable
- Cancel pending requests, request renewals, view loan history
- Reservation queue positions and status
- Fine and payment history
- Profile and password management
- Notification bell in the top bar with an unread badge

### Accounts and sessions

- Only admins can reach `/admin` routes; borrowers are blocked by role middleware.
- Registering does not sign you in. A success message appears and the new account is sent to the login page.
- The landing page **Sign in** link clears any existing session so the next login is always fresh.
- There is no "remember me", and sessions end when the browser closes (`SESSION_EXPIRE_ON_CLOSE`).
- Email verification is disabled, so a new account can sign in immediately.
- Deactivated borrowers are signed out on their next request and told to contact the library.
- A short welcome toast greets the user after a successful login.

### Automation

Scheduled commands keep state accurate:

- `library:mark-overdue` — flags loans past their due date and notifies borrowers
- `library:send-due-reminders` — notifies borrowers whose loans are due tomorrow
- `library:expire-reservations` — expires ready reservations that were not collected in time

## Getting started

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
composer run dev
```

`composer run dev` starts the PHP server, queue listener, and Vite dev server together.

`.env.example` ships configured for SQLite. To use MySQL instead, set `DB_CONNECTION=mysql` and the `DB_` values in `.env` before running the migrations. Seeding loads the demo catalog, borrowers, and bundled cover images.

### Demo accounts

| Role     | Email                   | Password   | Seeded state                                                           |
| -------- | ----------------------- | ---------- | ---------------------------------------------------------------------- |
| Admin    | `admin@libracore.test`  | `password` | Library staff account                                                  |
| Borrower | `maria@libracore.test`  | `password` | Active loan due in 10 days                                             |
| Borrower | `juan@libracore.test`   | `password` | Overdue loan with an unpaid fine                                       |
| Borrower | `ana@libracore.test`    | `password` | Returned loan with a paid fine; queued reservation                     |
| Borrower | `carlos@libracore.test` | `password` | Pending borrowing request                                              |
| Borrower | `liza@libracore.test`   | `password` | Pending request; first in a reservation queue                          |
| Borrower | `rosa@libracore.test`   | `password` | Two active loans: one due tomorrow, one with a pending renewal         |
| Borrower | `marco@libracore.test`  | `password` | Overdue loan with an unpaid fine; one active loan                      |
| Borrower | `grace@libracore.test`  | `password` | Reservation ready for pickup; waived fine in history                   |
| Borrower | `ben@libracore.test`    | `password` | Pending request, queued reservation, and a rejected request in history |

All seeded accounts are active. To test the blocked-login flow, deactivate a borrower from **Admin → Borrowers** and try to sign in as them.

## Commands

| Command                               | Purpose                                                         |
| ------------------------------------- | --------------------------------------------------------------- |
| `composer run setup`                  | One-time install: dependencies, `.env`, key, migrate, build     |
| `composer run dev`                    | Run the server, queue worker, and Vite together                 |
| `php artisan migrate:fresh --seed`    | Reset the database and reload demo data (including covers)      |
| `composer ci:check`                   | Full pipeline: frontend check, TypeScript, Pint, PHPStan, tests |
| `composer lint`                       | Auto-fix PHP style with Pint                                    |
| `npm run check` / `npm run check:fix` | Lint / auto-fix frontend code with `vp`                         |
| `npm run types:check`                 | Type-check Vue/TypeScript                                       |
| `composer types:check`                | PHPStan static analysis                                         |
| `npm run build`                       | Build production frontend assets                                |
| `php artisan test`                    | Pest test suite                                                 |

### Pre-commit hook

The repository ships a Git hook in `.githooks/pre-commit` that runs `npx vp check --fix` and `composer lint` before every commit. Enable it once per clone:

```bash
git config core.hooksPath .githooks
```

If the hook applies formatting changes, it stages them automatically and the commit continues. Real lint errors still stop the commit.

## Notes

- Uploaded covers live on the `public` disk (`storage/app/public/covers`) and are served through `storage:link`.
- The 24 demo covers are committed under `database/seeders/covers/`; the seeder copies them to the public disk, so `php artisan migrate:fresh --seed` restores covers automatically.
- Set `APP_URL` to the address you actually open (for example a LAN IP when using another PC) so cover URLs and links resolve correctly. Set `VITE_HMR_HOST` when running the Vite dev server for another device.
- Email is written to `storage/logs/laravel.log` by default (`MAIL_MAILER=log`). Configure SMTP in `.env` for real delivery.
- Reports download as UTF-8 CSV (Excel-friendly) and use the browser's print dialog for the print view; no extra PDF/Excel packages are required.
- Borrowing rules (limit, period, renewals, fine per day, grace period) are editable from **Admin → Library Settings**.
- The queue uses the database driver (`QUEUE_CONNECTION=database`); `composer run dev` starts the worker. Scheduled reminders and overdue checks are listed under **Automation**.
