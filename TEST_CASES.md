# LibraCore — Manual Test Cases

This document is a step-by-step checklist to confirm that LibraCore works as expected. Each case says **what it is for**, the **steps to perform**, and the **expected result**. Run the cases after changes, before a demo, or before deploying.

Mark each case **Pass** or **Fail** in the Result column. If a case fails, note the ID (e.g. `TC-BORROW-06`) so it can be traced.

---

## Before you start

### 1. Run the application

```bash
composer run dev
```

Open **http://localhost:8000**. `composer run dev` starts the PHP server, the queue worker, and Vite together.

Use **two browsers or one normal plus one private window** so you can stay signed in as the admin in one and as a borrower in the other. That makes approval, return, pickup, and notification cases much easier to show.

### 2. Demo accounts

All seeded accounts are active and use the password `password`.

| Role     | Email                   | Seeded state                                                           |
| -------- | ----------------------- | ---------------------------------------------------------------------- |
| Admin    | `admin@libracore.test`  | Library staff account                                                  |
| Borrower | `maria@libracore.test`  | Active loan due in 10 days                                             |
| Borrower | `juan@libracore.test`   | Overdue loan with an unpaid fine                                       |
| Borrower | `ana@libracore.test`    | Returned loan with a paid fine; queued reservation                     |
| Borrower | `carlos@libracore.test` | Pending borrowing request                                              |
| Borrower | `liza@libracore.test`   | Pending request; first in a reservation queue                          |
| Borrower | `rosa@libracore.test`   | Two active loans: one due tomorrow, one with a pending renewal         |
| Borrower | `marco@libracore.test`  | Overdue loan with an unpaid fine; one active loan                      |
| Borrower | `grace@libracore.test`  | Reservation ready for pickup; waived fine in history                   |
| Borrower | `ben@libracore.test`    | Pending request, queued reservation, and a rejected request in history |

### 3. Reset test data (optional)

This wipes all data and restores the demo seed, including book covers:

```bash
php artisan migrate:fresh --seed
```

### 4. Notes

- Email uses `MAIL_MAILER=log`, so messages are written to `storage/logs/laravel.log`, not sent to a real inbox.
- Email verification is disabled. New accounts go to the login page with a success message.
- There is no "remember me"; sessions end when the browser closes. The landing page **Sign in** link always starts a fresh login.
- Default borrowing rules: limit **5** books, period **14** days, **1** renewal, fine **₱5.00/day**, grace **0** days.
- In-app notifications are reached through the **bell in the top bar**. The borrower sidebar no longer has a Notifications item.
- Priority: **High** = access, money, or data integrity; **Medium** = important workflow; **Low** = cosmetic or optional.
- Cases marked **Optional** depend on the machine (authenticator app, passkeys/Windows Hello) and can be skipped during the demo.

### 5. Suggested demo flow

| Order | Section                    | Cases to show live                         |
| ----- | -------------------------- | ------------------------------------------ |
| 1     | Landing page               | LAND-01, LAND-02, LAND-04                  |
| 2     | Authentication             | AUTH-02, AUTH-04, AUTH-05, AUTH-09         |
| 3     | Admin dashboard            | ADASH-01, ADASH-02, ADASH-04               |
| 4     | Books and copies           | BOOK-07, BOOK-09, COPY-01, COPY-06         |
| 5     | Borrower catalog           | CATALOG-01, CATALOG-06, CATALOG-07         |
| 6     | Borrowing workflow         | BORROW-01, BORROW-06, BORROW-09, BORROW-10 |
| 7     | Reservations               | RES-01, RES-05, RES-06, RES-07             |
| 8     | Fines                      | FINE-01, FINE-04, FINE-05                  |
| 9     | Reports                    | REP-01, REP-06, REP-08                     |
| 10    | Notifications              | NOTIF-01, NOTIF-04, NOTIF-05               |
| 11    | Settings and role security | SET-02, RBAC-02, RBAC-03                   |

---

## 1. Authentication & Accounts (AUTH)

| ID         | What it's for                  | Preconditions                         | Steps                                                                           | Expected result                                                                                                                                                                                                              | Priority | Result        |
| ---------- | ------------------------------ | ------------------------------------- | ------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-AUTH-01 | Landing page is public         | Signed out                            | Open `/`                                                                        | Landing page loads with hero, features, and CTAs; no login required                                                                                                                                                          | High     | ☐ Pass ☐ Fail |
| TC-AUTH-02 | New borrower can register      | Signed out; unused email              | 1. Open `/register`<br>2. Fill name, email, password, confirmation<br>3. Submit | Redirected to `/login` with green message "Your account has been created successfully. Please sign in to continue."; user is **not** logged in; account role is borrower with an auto-generated membership code (LIB-XXXXXX) | High     | ☐ Pass ☐ Fail |
| TC-AUTH-03 | Registration validation        | Signed out                            | Submit the form with blank fields, then with an existing email                  | Inline errors appear (required fields, valid email, password confirmation, email already taken); no account is created                                                                                                       | High     | ☐ Pass ☐ Fail |
| TC-AUTH-04 | Admin login and welcome toast  | Signed out                            | Log in as `admin@libracore.test` / `password`                                   | Taken to the admin dashboard (`/dashboard` shows the admin view) with the admin sidebar; a success toast greets the admin by name (one of several rotating welcome messages)                                                 | High     | ☐ Pass ☐ Fail |
| TC-AUTH-05 | Borrower login and welcome     | Signed out                            | Log in as `maria@libracore.test` / `password`                                   | Redirected to `/dashboard`; borrower dashboard and borrower sidebar appear; a success toast greets the borrower by name                                                                                                      | High     | ☐ Pass ☐ Fail |
| TC-AUTH-06 | Wrong credentials rejected     | Signed out                            | Log in with a valid email and wrong password                                    | Login fails with "These credentials do not match our records."; still signed out                                                                                                                                             | High     | ☐ Pass ☐ Fail |
| TC-AUTH-07 | Login throttling               | Signed out                            | Attempt login 6 times quickly with wrong credentials                            | After 5 attempts, a "Too many login attempts" message appears and further attempts are blocked temporarily                                                                                                                   | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-08 | Logout                         | Signed in                             | Click Logout                                                                    | Redirected to the landing page; protected pages now redirect to login                                                                                                                                                        | High     | ☐ Pass ☐ Fail |
| TC-AUTH-09 | Sign in clears an old session  | Signed in as any user                 | From the landing page click **Sign in**                                         | The old session is cleared and the login form appears (no automatic dashboard access)                                                                                                                                        | High     | ☐ Pass ☐ Fail |
| TC-AUTH-10 | Deactivated account is blocked | Admin signed in; borrower deactivated | Log in as the deactivated borrower                                              | Login succeeds briefly but the user is logged out and returned to login with "Your account has been deactivated. Please contact the library."                                                                                | High     | ☐ Pass ☐ Fail |
| TC-AUTH-11 | Profile update                 | Signed in                             | Open Settings → Profile; change name, phone, address; save                      | Toast "Profile updated."; new values appear after refresh; membership ID is shown read-only (borrowers only)                                                                                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-12 | Delete account                 | Signed in with a throwaway account    | Settings → Profile → Delete account; confirm with the password                  | Account is deleted, session ends, and the landing page loads; the deleted email can no longer log in                                                                                                                         | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-13 | Password confirmation gate     | Signed in; recent login only          | Open Settings → Security                                                        | "Confirm password" screen appears with the same large LibraCore logo as the login page; a wrong password shows an error; the correct password opens Security                                                                 | High     | ☐ Pass ☐ Fail |
| TC-AUTH-14 | Password change                | Security page unlocked                | Change the password with current, new, and confirmation fields                  | Toast "Password updated."; signing out and back in requires the new password; the old password is rejected                                                                                                                   | High     | ☐ Pass ☐ Fail |
| TC-AUTH-15 | Forgot password email          | Signed out                            | Open Forgot password; enter a registered email; submit                          | Green status "We have emailed your password reset link."; the email appears in `storage/logs/laravel.log`                                                                                                                    | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-16 | Password reset with token      | A reset link from the log             | Open the link, set a new password, submit                                       | Redirected to login with "Your password has been reset."; the new password works                                                                                                                                             | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-17 | Enable two-factor auth         | Security page unlocked                | Enable 2FA; scan the QR code with an authenticator app; enter the 6-digit code  | 2FA becomes enabled; the recovery codes can be viewed and regenerated from the same page                                                                                                                                     | Low      | ☐ Pass ☐ Fail |
| TC-AUTH-18 | 2FA login challenge            | 2FA enabled on the account            | Sign out, then log in with email and password                                   | "Authentication code" screen appears; a wrong code is rejected; the app code or a recovery code signs the user in                                                                                                            | Low      | ☐ Pass ☐ Fail |
| TC-AUTH-19 | Passkey sign-in (optional)     | Security page unlocked; localhost     | Add a passkey, sign out, then click **Sign in with a passkey** and confirm      | Browser prompts for Windows Hello/security key; after confirming, the user is signed in and lands on the correct dashboard                                                                                                   | Low      | ☐ Pass ☐ Fail |

---

## 2. Role-Based Access Control (RBAC)

| ID         | What it's for                                      | Preconditions         | Steps                                                                                  | Expected result                                                                                                                                                                                                              | Priority | Result        |
| ---------- | -------------------------------------------------- | --------------------- | -------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-RBAC-01 | Guests cannot open the dashboard                   | Signed out            | Open `/dashboard`                                                                      | Redirected to `/login`                                                                                                                                                                                                       | High     | ☐ Pass ☐ Fail |
| TC-RBAC-02 | Borrowers cannot open the admin dashboard          | Signed in as borrower | Open `/admin`                                                                          | 403 Forbidden page                                                                                                                                                                                                           | High     | ☐ Pass ☐ Fail |
| TC-RBAC-03 | Borrowers cannot open admin features               | Signed in as borrower | Open `/admin/books`, `/admin/borrowings`, `/admin/settings`, `/admin/reports` directly | Each returns 403 Forbidden                                                                                                                                                                                                   | High     | ☐ Pass ☐ Fail |
| TC-RBAC-04 | Borrowers cannot cancel someone else's request     | Two borrowers exist   | Signed in as borrower A; open the cancel URL for borrower B's pending request          | 403 Forbidden; request stays Pending                                                                                                                                                                                         | High     | ☐ Pass ☐ Fail |
| TC-RBAC-05 | Borrowers cannot cancel someone else's reservation | Two borrowers exist   | Signed in as borrower A; cancel borrower B's reservation                               | 403 Forbidden; reservation unchanged                                                                                                                                                                                         | High     | ☐ Pass ☐ Fail |
| TC-RBAC-06 | Navigation matches the role                        | Both roles available  | Compare the sidebars                                                                   | Admin sees Dashboard, Books, Categories, Borrowing, Reservations, Fines, Borrowers, Reports, Library Settings; borrower sees Dashboard, Browse Books, My Borrowings, My Reservations, My Fines; no admin links for borrowers | Medium   | ☐ Pass ☐ Fail |

---

## 3. Landing Page (LAND)

| ID         | What it's for              | Preconditions               | Steps                                               | Expected result                                                                                                                                                           | Priority | Result        |
| ---------- | -------------------------- | --------------------------- | --------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-LAND-01 | Live overview numbers      | Seeded data                 | Compare the overview panel with the admin dashboard | Books on loan, pending requests, available copies, and queue reservations match the database/dashboard values; the numbers refresh automatically (about every 30 seconds) | Medium   | ☐ Pass ☐ Fail |
| TC-LAND-02 | Call-to-action links work  | Signed out                  | Click Sign in, Create account, Staff sign in        | Sign in and Staff sign in open the login form; Create account opens registration                                                                                          | Medium   | ☐ Pass ☐ Fail |
| TC-LAND-03 | Responsive layout          | Any device or narrow window | Resize to mobile width                              | Sections stack cleanly; no horizontal scrolling; navigation remains usable                                                                                                | Low      | ☐ Pass ☐ Fail |
| TC-LAND-04 | Signed-in visitor shortcut | Signed in                   | Open `/`                                            | The page offers **Go to dashboard**, which opens the correct dashboard for the signed-in role                                                                             | Low      | ☐ Pass ☐ Fail |

---

## 4. Admin Dashboard (ADASH)

| ID          | What it's for              | Preconditions                     | Steps                                             | Expected result                                                                                              | Priority | Result        |
| ----------- | -------------------------- | --------------------------------- | ------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-ADASH-01 | Stat cards are accurate    | Admin signed in                   | Open `/admin` and compare cards with the database | Total books, copies, available, borrowed, borrowers, pending requests, overdue, and active loans are correct | High     | ☐ Pass ☐ Fail |
| TC-ADASH-02 | Recent activity feed       | Admin signed in                   | Open the dashboard                                | The 8 most recent activities appear with the acting user and description                                     | Medium   | ☐ Pass ☐ Fail |
| TC-ADASH-03 | Six-month chart            | Admin signed in                   | Open the dashboard                                | Chart shows the last 6 months with borrowed and returned counts per month                                    | Low      | ☐ Pass ☐ Fail |
| TC-ADASH-04 | Pending and overdue panels | Pending and overdue records exist | Open the dashboard                                | Up to 5 pending requests and 5 overdue loans appear with borrower and book                                   | Medium   | ☐ Pass ☐ Fail |

---

## 5. Borrower Dashboard (BDASH)

| ID          | What it's for             | Preconditions                 | Steps                     | Expected result                                                                                                          | Priority | Result        |
| ----------- | ------------------------- | ----------------------------- | ------------------------- | ------------------------------------------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-BDASH-01 | Personalised header/stats | Borrower signed in            | Open `/dashboard`         | Header reads "Welcome back, {first name}"; Current loans, Upcoming due, Overdue, and Outstanding fines match the account | Medium   | ☐ Pass ☐ Fail |
| TC-BDASH-02 | Current loans panel       | Borrower has active loans     | View "Currently borrowed" | Each loan shows cover, title, due date, and status; "View all" opens My Borrowings                                       | Medium   | ☐ Pass ☐ Fail |
| TC-BDASH-03 | Pending, fines, holds     | Borrower has pending records  | View the side panels      | Pending requests, fines, and reservations match the account state; empty panels show a friendly empty state              | Medium   | ☐ Pass ☐ Fail |
| TC-BDASH-04 | Recent activity           | Borrower has activity records | View "Recent activity"    | The latest activity entries appear with description and timestamp                                                        | Low      | ☐ Pass ☐ Fail |

---

## 6. Categories (CAT)

| ID        | What it's for               | Preconditions                       | Steps                                   | Expected result                                                             | Priority | Result        |
| --------- | --------------------------- | ----------------------------------- | --------------------------------------- | --------------------------------------------------------------------------- | -------- | ------------- |
| TC-CAT-01 | Category list               | Admin signed in                     | Open Admin → Categories                 | Categories are listed alphabetically with their book counts                 | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-02 | Create a category           | Admin signed in                     | Add a new category name and save        | Toast `Category "Name" added.`; category appears in the list                | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-03 | Duplicate category rejected | Admin signed in                     | Create a category with an existing name | Validation error on the name; no duplicate is created                       | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-04 | Edit a category             | Admin signed in                     | Rename an existing category and save    | Toast `Category "Name" updated.`; the new name appears everywhere           | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-05 | Delete a category           | Admin signed in; category has books | Delete a category and confirm           | Toast `Category "Name" removed.`; its books remain but become uncategorized | Medium   | ☐ Pass ☐ Fail |

---

## 7. Books (BOOK)

| ID         | What it's for                  | Preconditions                          | Steps                                                              | Expected result                                                                                            | Priority | Result        |
| ---------- | ------------------------------ | -------------------------------------- | ------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-BOOK-01 | Create a book                  | Admin signed in                        | Open Admin → Books → Create; fill title, ISBN, author; save        | Toast `"Title" was added to the catalog.`; book appears in the list and catalog                            | High     | ☐ Pass ☐ Fail |
| TC-BOOK-02 | ISBN must be unique            | Admin signed in                        | Create a book using an existing ISBN                               | Validation error on ISBN; no book is created                                                               | High     | ☐ Pass ☐ Fail |
| TC-BOOK-03 | Cover upload                   | Admin signed in                        | Create or edit a book with a JPG/PNG/WebP under 4 MB               | Cover saves and displays on the admin show page and borrower catalog                                       | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-04 | Edit a book                    | Admin signed in                        | Change title, author, or category; save                            | Toast `"Title" was updated.`; changes persist                                                              | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-05 | Delete a book                  | Admin signed in; no loans for the book | Open the book; Delete; confirm                                     | Toast `"Title" was removed from the catalog.`; book disappears from list and catalog                       | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-06 | Delete blocked by active loans | Book has a pending or active loan      | Try to delete the book and confirm                                 | Error toast "This book still has pending or active loans and cannot be deleted."; book remains             | High     | ☐ Pass ☐ Fail |
| TC-BOOK-07 | Search books                   | Admin signed in                        | Type part of a title, author, or ISBN; wait for the list to update | Only matching books appear; the query stays in the search box                                              | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-08 | Filter and sort books          | Admin signed in                        | Choose category, availability, and sort; click **Search**          | Lists narrow correctly; combining filters works; **Reset** restores the full list                          | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-09 | Pagination and cover cards     | More than 12 books                     | Scroll to the pagination and move to page 2                        | Exactly 12 books per page; covers load (or the gradient placeholder appears); navigation keeps the filters | Low      | ☐ Pass ☐ Fail |
| TC-BOOK-10 | Book detail page               | Admin signed in                        | Open a book's detail page                                          | Shows metadata, cover, copy list, total/available/on-loan counts, and the 10 most recent transactions      | Medium   | ☐ Pass ☐ Fail |

---

## 8. Physical Copies (COPY)

| ID         | What it's for                    | Preconditions                          | Steps                                                            | Expected result                                                                           | Priority | Result        |
| ---------- | -------------------------------- | -------------------------------------- | ---------------------------------------------------------------- | ----------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-COPY-01 | Add a copy                       | Admin signed in; book exists           | On the book page, add a copy with code, shelf, condition, status | Toast `Copy CP-XXXX added.`; copy appears with its own unique code                        | High     | ☐ Pass ☐ Fail |
| TC-COPY-02 | Copy code must be unique         | Admin signed in                        | Add a copy using an existing copy code                           | Validation error; no duplicate copy is created                                            | High     | ☐ Pass ☐ Fail |
| TC-COPY-03 | Edit a copy                      | Admin signed in                        | Change condition, shelf, or status; save                         | Toast `Copy CP-XXXX updated.`; changes persist                                            | Medium   | ☐ Pass ☐ Fail |
| TC-COPY-04 | Delete an unused copy            | Admin signed in; copy has no open loan | Delete the copy and confirm                                      | Toast `Copy CP-XXXX removed.`; copy disappears                                            | Medium   | ☐ Pass ☐ Fail |
| TC-COPY-05 | Delete blocked by an open loan   | Copy is attached to an active loan     | Try to delete the copy                                           | Error toast "This copy is tied to an open loan and cannot be deleted."; copy remains      | High     | ☐ Pass ☐ Fail |
| TC-COPY-06 | Availability follows copy status | Admin signed in                        | Mark a copy Under maintenance, Reserved, or Lost                 | The copy is no longer counted as available; book availability and dashboard counts update | Medium   | ☐ Pass ☐ Fail |

---

## 9. Borrowers (BORR)

| ID         | What it's for               | Preconditions                      | Steps                                                                       | Expected result                                                                                                                                        | Priority | Result        |
| ---------- | --------------------------- | ---------------------------------- | --------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-BORR-01 | Borrower list               | Admin signed in                    | Open Admin → Borrowers                                                      | Borrowers show with active loans, total loans, and unpaid fine totals; Active and Inactive counts match                                                | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-02 | Search and filter borrowers | Admin signed in                    | Search by name/email/membership; filter Active or Inactive; click **Apply** | Only matching borrowers appear; filter persists                                                                                                        | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-03 | Borrower history tabs       | Admin signed in                    | Open a borrower and switch Active loans / Overdue / History tabs            | Each tab shows the correct loans; stats (active, overdue, total, unpaid fines) are accurate; the page also lists the borrower's fines and reservations | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-04 | Edit borrower details       | Admin signed in                    | Change name, email, phone, or address; save                                 | Toast `"Name"'s details were updated.`; changes persist                                                                                                | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-05 | Deactivate an account       | Admin signed in                    | Toggle a borrower to inactive                                               | Toast `"Name"'s account was deactivated.`; borrower is blocked at next request (see TC-AUTH-10)                                                        | High     | ☐ Pass ☐ Fail |
| TC-BORR-06 | Reactivate an account       | Admin signed in; borrower inactive | Toggle the borrower back to active                                          | Toast `"Name"'s account was activated.`; borrower can log in and borrow again                                                                          | High     | ☐ Pass ☐ Fail |

---

## 10. Borrowing Workflow (BORROW)

| ID           | What it's for                | Preconditions                                       | Steps                                  | Expected result                                                                                                                                                                     | Priority | Result        |
| ------------ | ---------------------------- | --------------------------------------------------- | -------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-BORROW-01 | Request an available book    | Borrower signed in; book has an available copy      | Open the book; click Borrow            | Toast `Your request for "Title" has been submitted.`; request appears as Pending in My Borrowings                                                                                   | High     | ☐ Pass ☐ Fail |
| TC-BORROW-02 | Request with no copies       | All copies borrowed                                 | Click Borrow                           | Error "No copies are currently available. You can reserve this book instead."; no request is created                                                                                | High     | ☐ Pass ☐ Fail |
| TC-BORROW-03 | Borrowing limit enforced     | Borrower has 5 active loans                         | Request another book                   | Error "You have reached the borrowing limit of 5 books."; no request is created                                                                                                     | High     | ☐ Pass ☐ Fail |
| TC-BORROW-04 | Unpaid fines block borrowing | Borrower has an unpaid fine                         | Request a book                         | Error "Please settle your outstanding fines before borrowing."; no request is created                                                                                               | High     | ☐ Pass ☐ Fail |
| TC-BORROW-05 | Duplicate request blocked    | Borrower already has a pending request for the book | Request the same book again            | Error "You already have a pending request for this book."; still one request                                                                                                        | High     | ☐ Pass ☐ Fail |
| TC-BORROW-06 | Approve a request            | Admin signed in; pending request; available copy    | Admin → Borrowings → Pending; Approve  | Toast "Borrowing request approved."; status becomes Borrowed; an available copy is assigned; due date = today + 14 days; copy status becomes Borrowed; borrower gets a notification | High     | ☐ Pass ☐ Fail |
| TC-BORROW-07 | Approve with no copies       | Pending request; all copies unavailable             | Approve the request                    | Error "No available copies remain for this book."; request stays Pending                                                                                                            | High     | ☐ Pass ☐ Fail |
| TC-BORROW-08 | Reject a request             | Pending request                                     | Reject, enter a reason, confirm        | Toast "Borrowing request rejected."; status Rejected; reason is shown in History; borrower is notified                                                                              | High     | ☐ Pass ☐ Fail |
| TC-BORROW-09 | Return on time               | Active loan not overdue                             | Find the loan; Return; confirm         | Toast "Book return processed."; status Returned; copy becomes Available; no fine is created                                                                                         | High     | ☐ Pass ☐ Fail |
| TC-BORROW-10 | Late return creates a fine   | Active loan overdue by 6 days; fine ₱5/day          | Process the return                     | Status Returned; fine of ₱30.00 (6 × ₱5) is created; borrower notification mentions the fine                                                                                        | High     | ☐ Pass ☐ Fail |
| TC-BORROW-11 | Admin tabs and counts        | Pending, active, overdue, and renewal records exist | Open Admin → Borrowings                | Pending, Borrowed, Overdue, Renewals, and History tabs show correct counts and records                                                                                              | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-12 | Search borrowings            | Admin signed in                                     | Search by borrower or book title       | Only matching transactions appear; the active tab and query persist                                                                                                                 | Low      | ☐ Pass ☐ Fail |
| TC-BORROW-13 | Borrower requests a renewal  | Borrower has an active loan                         | My Borrowings → Request renewal        | Toast "Renewal request submitted for approval."; request appears in the admin Renewals tab                                                                                          | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-14 | Approve a renewal            | Renewal request pending                             | Admin → Borrowings → Renewals; Approve | Toast "Renewal approved."; due date moves forward by 14 days; renewal count increases; borrower is notified                                                                         | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-15 | Decline a renewal            | Renewal request pending                             | Admin → Borrowings → Renewals; Decline | Toast "Renewal declined."; renewal flag clears; due date is unchanged; borrower is notified                                                                                         | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-16 | Renewal limit enforced       | Loan already renewed once (max 1)                   | Request another renewal                | Error "This borrowing has reached its renewal limit."; no new request                                                                                                               | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-17 | Cancel a pending request     | Borrower has a pending request                      | Cancel it                              | Toast "Borrowing request cancelled."; status becomes Cancelled                                                                                                                      | Medium   | ☐ Pass ☐ Fail |

---

## 11. Reservations (RES)

| ID        | What it's for                       | Preconditions                                   | Steps                                                      | Expected result                                                                                                                                                                                  | Priority | Result        |
| --------- | ----------------------------------- | ----------------------------------------------- | ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-RES-01 | Join the queue                      | All copies borrowed; borrower signed in         | Open the book; click Reserve                               | Toast `You joined the reservation queue for "Title".`; reservation shows In queue                                                                                                                | High     | ☐ Pass ☐ Fail |
| TC-RES-02 | Cannot reserve when available       | Book has an available copy                      | Click Reserve                                              | Error "Copies are available right now — place a borrowing request instead."; no reservation                                                                                                      | High     | ☐ Pass ☐ Fail |
| TC-RES-03 | Duplicate reservation blocked       | Borrower already queued for the book            | Reserve the same book again                                | Error "You already have an active reservation for this book."; still one reservation                                                                                                             | Medium   | ☐ Pass ☐ Fail |
| TC-RES-04 | Queue positions are ordered         | Two reservations for one book                   | Check queue positions in the borrower pages                | The earlier reservation has position 1, the later one position 2                                                                                                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-RES-05 | Borrower sees reservation details   | Borrower has pending and ready reservations     | Open My Reservations                                       | Cards show book, status, requested date, queue position or pickup deadline, and a Cancel button while active                                                                                     | Medium   | ☐ Pass ☐ Fail |
| TC-RES-06 | Return promotes the queue           | Book borrowed; two reservations queued          | Return the borrowed copy                                   | First reservation becomes Ready for pickup and expires in 3 days; second stays In queue; first borrower is notified                                                                              | High     | ☐ Pass ☐ Fail |
| TC-RES-07 | Admin marks a reservation ready     | Queued reservation                              | Admin → Reservations (Active tab); click **Mark ready**    | Toast "Reservation marked as ready for pickup."; status Ready; expires in 3 days; borrower notified                                                                                              | Medium   | ☐ Pass ☐ Fail |
| TC-RES-08 | Admin marks a reservation picked up | Reservation is Ready; a copy is available       | Admin → Reservations (Active tab); click **Picked up**     | Toast "Reservation picked up and borrowing started."; reservation becomes Fulfilled; a loan is created with today's date and a due date 14 days out; copy becomes Borrowed; borrower is notified | High     | ☐ Pass ☐ Fail |
| TC-RES-09 | Pickup only from Ready              | Reservation still In queue (pending)            | Use the pickup URL directly or inspect the row             | Error "Only ready reservations can be picked up."; reservation and loans are unchanged                                                                                                           | High     | ☐ Pass ☐ Fail |
| TC-RES-10 | Admin rejects a reservation         | Active reservation                              | Admin → Reservations (Active tab); click Reject            | Toast "Reservation rejected."; status Rejected and the row moves to the History tab; borrower is notified                                                                                        | Medium   | ☐ Pass ☐ Fail |
| TC-RES-11 | Cancel own reservation              | Borrower has an active reservation              | Cancel it from My Reservations                             | Toast "Reservation cancelled."; status Cancelled                                                                                                                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-RES-12 | Cannot cancel another's reservation | Another borrower has a reservation              | Use its cancel URL while signed in as a different borrower | 403 Forbidden; reservation unchanged                                                                                                                                                             | High     | ☐ Pass ☐ Fail |
| TC-RES-13 | Expire stale reservations           | Ready reservation with `expires_at` in the past | Run `php artisan library:expire-reservations`              | Reservation becomes Expired; no notification is sent; the next queued reservation is **not** promoted automatically                                                                              | Medium   | ☐ Pass ☐ Fail |

---

## 12. Fines (FINE)

| ID         | What it's for                    | Preconditions                           | Steps                           | Expected result                                                                                                  | Priority | Result        |
| ---------- | -------------------------------- | --------------------------------------- | ------------------------------- | ---------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-FINE-01 | Automatic fine on late return    | Loan 6 days overdue; ₱5/day; grace 0    | Return the book                 | A ₱30.00 unpaid fine is created for the borrower                                                                 | High     | ☐ Pass ☐ Fail |
| TC-FINE-02 | Grace period is respected        | Grace set to 2 days; return 3 days late | Return the book                 | Fine amount covers 1 chargeable day (₱5.00), not 3; the record still shows 3 days late                           | Medium   | ☐ Pass ☐ Fail |
| TC-FINE-03 | Admin tabs and summary           | Unpaid, paid, and waived fines exist    | Open Admin → Fines; switch tabs | Unpaid, Paid, and Waived tabs show correct records; unpaid total, paid total, and unpaid count match             | Medium   | ☐ Pass ☐ Fail |
| TC-FINE-04 | Record a payment                 | Unpaid fine exists                      | Admin → Fines → Pay; confirm    | Toast `Payment of ₱30.00 recorded.`; status Paid; paid date set                                                  | High     | ☐ Pass ☐ Fail |
| TC-FINE-05 | Waive a fine                     | Unpaid fine exists                      | Admin → Fines → Waive; confirm  | Toast "Fine waived."; status Waived                                                                              | Medium   | ☐ Pass ☐ Fail |
| TC-FINE-06 | Only unpaid fines can be settled | Fine already paid or waived             | Try Pay and Waive again         | Error toast "Only unpaid fines can be recorded as paid." or "Only unpaid fines can be waived."; status unchanged | Medium   | ☐ Pass ☐ Fail |
| TC-FINE-07 | Search fines                     | Admin signed in                         | Search by borrower name         | Only that borrower's fines appear; the selected tab stays active                                                 | Low      | ☐ Pass ☐ Fail |
| TC-FINE-08 | Borrower sees fine history       | Borrower has fines                      | Open My Fines                   | Outstanding balance and total paid are correct; history shows book, amount, days late, status, and dates         | Medium   | ☐ Pass ☐ Fail |

---

## 13. Reports (REP)

| ID        | What it's for            | Preconditions       | Steps                                                   | Expected result                                                                                                                   | Priority | Result        |
| --------- | ------------------------ | ------------------- | ------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-REP-01 | Summary totals           | Admin signed in     | Open Admin → Reports                                    | Titles, copies, available, borrowed, borrowers, transactions, returned, overdue, and fine totals are correct                      | High     | ☐ Pass ☐ Fail |
| TC-REP-02 | Inventory report         | Admin signed in     | View the inventory table                                | Each category shows its title count, copy count, and available count                                                              | Medium   | ☐ Pass ☐ Fail |
| TC-REP-03 | Most borrowed report     | Admin signed in     | View the most-borrowed list                             | Up to 10 titles are ordered by borrow count                                                                                       | Medium   | ☐ Pass ☐ Fail |
| TC-REP-04 | Overdue report           | Overdue loans exist | View the overdue list                                   | Up to 20 loans show borrower, membership code, book, due date, and days late                                                      | Medium   | ☐ Pass ☐ Fail |
| TC-REP-05 | Borrower activity report | Admin signed in     | View the borrower activity list                         | Up to 10 borrowers show total, active, and overdue loan counts                                                                    | Medium   | ☐ Pass ☐ Fail |
| TC-REP-06 | CSV downloads            | Admin signed in     | Click Export CSV and each section's CSV button          | Files download as `libracore-<type>-YYYY-MM-DD.csv` for inventory, popular, overdue, borrowers, and borrowings                    | High     | ☐ Pass ☐ Fail |
| TC-REP-07 | CSV opens correctly      | A downloaded CSV    | Open it in Excel or a spreadsheet app                   | UTF-8 characters render correctly (no garbled accents); headers and rows match the report section                                 | Medium   | ☐ Pass ☐ Fail |
| TC-REP-08 | Print / PDF              | Admin signed in     | Click Print / PDF, then choose a printer or Save as PDF | The browser print dialog opens for the Reports page; the report tables are readable in the preview and the PDF saves successfully | Low      | ☐ Pass ☐ Fail |

---

## 14. Library Settings (SET)

| ID        | What it's for               | Preconditions                    | Steps                                                      | Expected result                                                                             | Priority | Result        |
| --------- | --------------------------- | -------------------------------- | ---------------------------------------------------------- | ------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-SET-01 | View current settings       | Admin signed in                  | Open Admin → Library Settings                              | Shows borrowing limit 5, loan period 14 days, 1 renewal, ₱5.00/day, 0 grace days by default | Medium   | ☐ Pass ☐ Fail |
| TC-SET-02 | Update settings             | Admin signed in                  | Change values and save                                     | Toast "Library settings saved."; new values persist after refresh                           | High     | ☐ Pass ☐ Fail |
| TC-SET-03 | Settings validation         | Admin signed in                  | Try limit 51, period 366, renewals 11, fine 1001, grace 31 | Validation errors appear; nothing is saved                                                  | Medium   | ☐ Pass ☐ Fail |
| TC-SET-04 | New period applies to loans | Period changed to 7 days         | Approve a new borrowing request                            | Due date = today + 7 days                                                                   | High     | ☐ Pass ☐ Fail |
| TC-SET-05 | New fine rules apply        | Fine changed to ₱10/day, grace 1 | Return a loan 3 days late                                  | Fine covers 2 chargeable days = ₱20.00                                                      | High     | ☐ Pass ☐ Fail |
| TC-SET-06 | Sidebar label               | Admin signed in                  | Check the System group in the sidebar                      | The item is labelled **Library Settings** and opens the settings page                       | Low      | ☐ Pass ☐ Fail |

---

## 15. Borrower Catalog (CATALOG)

| ID            | What it's for         | Preconditions      | Steps                                      | Expected result                                                                                                         | Priority | Result        |
| ------------- | --------------------- | ------------------ | ------------------------------------------ | ----------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-CATALOG-01 | Browse the catalog    | Borrower signed in | Open Browse Books                          | Books show with covers, title, author, and availability; 12 per page                                                    | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-02 | Search                | Borrower signed in | Type a title, author, or ISBN              | Matching books appear after typing (debounced); query persists                                                          | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-03 | Category filter       | Borrower signed in | Choose a category; click **Search**        | Only that category's books are listed                                                                                   | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-04 | Availability filter   | Borrower signed in | Choose Available or Unavailable; Search    | Only books with or without available copies are listed                                                                  | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-05 | Sort                  | Borrower signed in | Sort by Title A–Z and Newest first; Search | Order updates correctly                                                                                                 | Low      | ☐ Pass ☐ Fail |
| TC-CATALOG-06 | Grid and list toggle  | Borrower signed in | Switch between grid and list; reload       | Grid shows cards; list shows a table with cover, ISBN, category, copies, and available; the choice is remembered        | Low      | ☐ Pass ☐ Fail |
| TC-CATALOG-07 | Book detail           | Borrower signed in | Open a book                                | Shows cover, metadata, available copy count, and queue length                                                           | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-08 | Actions reflect state | Borrower signed in | Open available and unavailable books       | Available shows Borrow; unavailable shows Reserve; existing requests/reservations show their status instead of a button | High     | ☐ Pass ☐ Fail |
| TC-CATALOG-09 | Clear filters         | Filters applied    | Click Reset / Clear filters                | Search, category, availability, and sort return to defaults and the full list reappears                                 | Low      | ☐ Pass ☐ Fail |
| TC-CATALOG-10 | Empty state           | Borrower signed in | Search for text that matches nothing       | A friendly "no books match your search" message appears                                                                 | Low      | ☐ Pass ☐ Fail |

---

## 16. Borrower Loans (LOAN)

| ID         | What it's for             | Preconditions                                | Steps                        | Expected result                                                                               | Priority | Result        |
| ---------- | ------------------------- | -------------------------------------------- | ---------------------------- | --------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-LOAN-01 | Loan tabs and counts      | Borrower with loans                          | Open My Borrowings           | Borrowed, Requests, and History tabs show correct records and counts                          | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-02 | Cancel a pending request  | Pending request exists                       | Cancel it from My Borrowings | Toast "Borrowing request cancelled."; moves to History                                        | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-03 | Renewal button visibility | Active loan, no pending renewal, under limit | Open My Borrowings           | Renew button is available only when renewal is allowed                                        | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-04 | History details           | Returned/rejected/cancelled loans exist      | Open History                 | Status, dates, and rejection reason are shown                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-05 | Overdue display           | Loan past due date                           | Open My Borrowings           | Overdue badge and days late are shown                                                         | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-06 | Copy and fine details     | Active loan with a fine                      | View the loan card           | The assigned copy code is shown, along with the linked fine amount and status when one exists | Low      | ☐ Pass ☐ Fail |

---

## 17. Notifications (NOTIF)

| ID          | What it's for          | Preconditions                     | Steps                                                         | Expected result                                                                                                          | Priority | Result        |
| ----------- | ---------------------- | --------------------------------- | ------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-NOTIF-01 | Unread badge           | Unread notifications exist        | Check the bell in the top bar                                 | Badge shows the correct unread count; more than 9 shows "9+"                                                             | Medium   | ☐ Pass ☐ Fail |
| TC-NOTIF-02 | Notification list      | Notifications exist               | Open Notifications                                            | Newest first, 15 per page, with title, message, timestamp, and a "New" marker for unread entries                         | Medium   | ☐ Pass ☐ Fail |
| TC-NOTIF-03 | Mark all read          | Unread notifications exist        | Click Mark all as read                                        | Toast "All notifications marked as read."; bell count becomes 0; the button disappears when nothing is unread            | Medium   | ☐ Pass ☐ Fail |
| TC-NOTIF-04 | Open a notification    | A notification with a link exists | Click it or its View button                                   | It is marked read and the related page opens (for example My Borrowings, My Fines, or My Reservations)                   | Low      | ☐ Pass ☐ Fail |
| TC-NOTIF-05 | Workflow notifications | Perform approvals/returns         | Approve, reject, return, renew, mark ready, and run reminders | Borrower receives the matching in-app notification (approved, declined, returned, renewed, ready, due tomorrow, overdue) | High     | ☐ Pass ☐ Fail |
| TC-NOTIF-06 | Empty state            | An account with no notifications  | Open Notifications                                            | "No notifications" empty state appears; the bell has no badge                                                            | Low      | ☐ Pass ☐ Fail |

---

## 18. Scheduled Commands (CMD)

| ID        | What it's for          | Preconditions                                         | Steps                                         | Expected result                                                                                                  | Priority | Result        |
| --------- | ---------------------- | ----------------------------------------------------- | --------------------------------------------- | ---------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-CMD-01 | Mark overdue loans     | An approved loan with due date yesterday              | Run `php artisan library:mark-overdue` twice  | Loan becomes Overdue; borrower gets one overdue notification; the second run reports 0 and creates no duplicates | High     | ☐ Pass ☐ Fail |
| TC-CMD-02 | Due-tomorrow reminders | A loan due tomorrow and another due later             | Run `php artisan library:send-due-reminders`  | Only the loan due tomorrow gets a reminder; running again sends another reminder (no duplicate guard)            | Medium   | ☐ Pass ☐ Fail |
| TC-CMD-03 | Expire reservations    | A ready reservation whose `expires_at` is in the past | Run `php artisan library:expire-reservations` | Reservation becomes Expired; no notification is sent; no automatic queue promotion                               | Medium   | ☐ Pass ☐ Fail |

---

## 19. Covers and Media (MEDIA)

| ID          | What it's for                 | Preconditions                  | Steps                                                         | Expected result                                                                         | Priority | Result        |
| ----------- | ----------------------------- | ------------------------------ | ------------------------------------------------------------- | --------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-MEDIA-01 | Seeded covers in admin        | Fresh seed                     | Open Admin → Books; open a seeded title                       | The 24 seeded covers load in the list, detail page, and copy views                      | Medium   | ☐ Pass ☐ Fail |
| TC-MEDIA-02 | Seeded covers for borrowers   | Fresh seed; borrower signed in | Browse the catalog and open a book                            | Covers load in grid and list views and on the book detail page                          | Medium   | ☐ Pass ☐ Fail |
| TC-MEDIA-03 | Upload or replace a cover     | Admin signed in                | Edit a book; upload a valid image; save                       | The new cover replaces the old one in admin and borrower views                          | Medium   | ☐ Pass ☐ Fail |
| TC-MEDIA-04 | Placeholder for missing cover | Admin signed in                | Create a book without a cover                                 | A gradient placeholder with a book icon and the title appears instead of a broken image | Low      | ☐ Pass ☐ Fail |
| TC-MEDIA-05 | Covers survive a reseed       | Seeded database                | Run `php artisan migrate:fresh --seed`, then reload the pages | All 24 demo covers still display; no broken images                                      | Medium   | ☐ Pass ☐ Fail |

---

## 20. UI and Feedback (UI)

| ID       | What it's for            | Preconditions             | Steps                                                             | Expected result                                                                         | Priority | Result        |
| -------- | ------------------------ | ------------------------- | ----------------------------------------------------------------- | --------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-UI-01 | Mobile navigation        | Narrow window or phone    | Toggle the sidebar                                                | Sidebar opens and closes; links work; content remains usable                            | Medium   | ☐ Pass ☐ Fail |
| TC-UI-02 | Table overflow           | Narrow window             | Open a page with a wide table                                     | Table scrolls horizontally; the page does not break                                     | Low      | ☐ Pass ☐ Fail |
| TC-UI-03 | Success and error toasts | Signed in                 | Perform a successful action and a blocked action                  | Green success and red error toasts appear and dismiss automatically                     | Medium   | ☐ Pass ☐ Fail |
| TC-UI-04 | Confirmation dialogs     | Signed in                 | Trigger a destructive action (delete, reject, return, pay, waive) | A confirmation dialog explains the action; Cancel leaves everything unchanged           | Medium   | ☐ Pass ☐ Fail |
| TC-UI-05 | Empty states             | Remove/filter out records | Open an empty list                                                | A friendly empty-state message is shown instead of a blank table                        | Low      | ☐ Pass ☐ Fail |
| TC-UI-06 | Inline validation        | Any form                  | Submit invalid values                                             | Errors appear under the correct fields; the form does not submit                        | Medium   | ☐ Pass ☐ Fail |
| TC-UI-07 | Header identity          | Signed in                 | Check the top bar                                                 | Role badge shows Administrator or Borrower; the bell is visible; the profile menu opens | Low      | ☐ Pass ☐ Fail |

---

## Sign-off

| Field          | Value |
| -------------- | ----- |
| Tester         |       |
| Date           |       |
| Build / commit |       |
| Cases passed   |       |
| Cases failed   |       |
| Notes          |       |
