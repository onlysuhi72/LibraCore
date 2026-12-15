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
| Database        | MySQL (SQLite in-memory for tests)                                            |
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
| `reservations`           | Queue for unavailable titles: pending → ready → fulfilled / cancelled / expired   |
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
- Reservation queue management (ready, fulfilled, rejected)
- Fine assessment, payment recording, and waivers
- Reports: inventory, borrowings, overdue, borrower activity, most borrowed — with CSV export and print view
- Library policy settings

### Borrower

- Dashboard with current loans, due dates, reservations, and outstanding fines
- Catalog browse, search, filter, and sort
- Book detail with borrowing request or reservation when unavailable
- Cancel pending requests, request renewals, view loan history
- Reservation queue positions and status
- Fine and payment history
- Profile and password management
- In-app notifications with unread indicator

### Automation

Scheduled commands keep state accurate:

- `library:mark-overdue` — flags loans past their due date and notifies borrowers
- `library:send-due-reminders` — notifies borrowers whose loans are due tomorrow
- `library:expire-reservations` — expires uncollected reservations and advances the queue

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

## Commands

| Command                               | Purpose                                                         |
| ------------------------------------- | --------------------------------------------------------------- |
| `composer ci:check`                   | Full pipeline: frontend check, TypeScript, Pint, PHPStan, tests |
| `composer lint`                       | Auto-fix PHP style with Pint                                    |
| `npm run check` / `npm run check:fix` | Lint / auto-fix frontend code with `vp`                         |
| `npm run types:check`                 | Type-check Vue/TypeScript                                       |
| `composer types:check`                | PHPStan static analysis                                         |
| `php artisan test`                    | Pest test suite                                                 |

### Pre-commit hook

The repository ships a Git hook in `.githooks/pre-commit` that runs `npx vp check --fix` and `composer lint` before every commit. Enable it once per clone:

```bash
git config core.hooksPath .githooks
```

If the hook applies formatting changes, the commit is stopped so you can review and stage the fixes, then commit again.

## Notes

- Covers are stored on the `public` disk (`storage/app/public/covers`) and served through `storage:link`.
- Email is written to `storage/logs/laravel.log` by default (`MAIL_MAILER=log`). Configure SMTP in `.env` for real delivery.
- Reports export as UTF-8 CSV (Excel-friendly) and a print-friendly report page; no extra PDF/Excel packages are required.
- Borrowing rules (limit, period, renewals, fine per day, grace period) are editable from **Admin → Settings**.
