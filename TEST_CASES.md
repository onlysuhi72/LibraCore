# LibraCore — Manual Test Cases

This document is a step-by-step checklist to confirm that LibraCore works as expected. Each case says **what it is for**, the **steps to perform**, and the **expected result**. Run the cases after changes, before a demo, or before deploying.

Mark each case **Pass** or **Fail** in the Result column. If a case fails, note the ID (e.g. `TC-BORROW-06`) so it can be traced.

---

## Before you start

### 1. Run the application

```bash
composer run dev
```

Open **http://localhost:8000**.

### 2. Demo accounts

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

### 3. Reset test data (optional)

This wipes all data and restores the demo seed:

```bash
php artisan migrate:fresh --seed
```

### 4. Notes

- Email uses `MAIL_MAILER=log`, so messages are written to `storage/logs/laravel.log`, not sent to a real inbox.
- Email verification is disabled. New accounts go to the login page with a success message.
- Default borrowing rules: limit **5** books, period **14** days, **1** renewal, fine **₱5.00/day**, grace **0** days.
- Priority: **High** = access, money, or data integrity; **Medium** = important workflow; **Low** = cosmetic or optional.

---

## 1. Authentication & Accounts (AUTH)

| ID         | What it's for                  | Preconditions                         | Steps                                                                           | Expected result                                                                                                                                                                                                 | Priority | Result        |
| ---------- | ------------------------------ | ------------------------------------- | ------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-AUTH-01 | Landing page is public         | Signed out                            | Open `/`                                                                        | Landing page loads with hero, features, and CTAs; no login required                                                                                                                                             | High     | ☐ Pass ☐ Fail |
| TC-AUTH-02 | New borrower can register      | Signed out; unused email              | 1. Open `/register`<br>2. Fill name, email, password, confirmation<br>3. Submit | Redirected to `/login` with green message "Your account has been created successfully. Please sign in to continue."; user is **not** logged in; account role is borrower with an auto-generated membership code | High     | ☐ Pass ☐ Fail |
| TC-AUTH-03 | Registration validation        | Signed out                            | Submit the form with blank fields, then with an existing email                  | Inline errors appear (required fields, valid email, password confirmation, email already taken); no account is created                                                                                          | High     | ☐ Pass ☐ Fail |
| TC-AUTH-04 | Admin login                    | Signed out                            | Log in as `admin@libracore.test`                                                | Redirected to `/admin`; admin dashboard and admin sidebar appear                                                                                                                                                | High     | ☐ Pass ☐ Fail |
| TC-AUTH-05 | Borrower login                 | Signed out                            | Log in as `maria@libracore.test`                                                | Redirected to `/dashboard`; borrower dashboard and borrower sidebar appear                                                                                                                                      | High     | ☐ Pass ☐ Fail |
| TC-AUTH-06 | Wrong credentials rejected     | Signed out                            | Log in with a valid email and wrong password                                    | Login fails with "These credentials do not match our records."; still signed out                                                                                                                                | High     | ☐ Pass ☐ Fail |
| TC-AUTH-07 | Login throttling               | Signed out                            | Attempt login 6 times quickly with wrong credentials                            | After 5 attempts, a "Too many login attempts" message appears and further attempts are blocked temporarily                                                                                                      | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-08 | Logout                         | Signed in                             | Click Logout                                                                    | Redirected to the landing page; protected pages now redirect to login                                                                                                                                           | High     | ☐ Pass ☐ Fail |
| TC-AUTH-09 | Sign in clears an old session  | Signed in as any user                 | From the landing page click **Sign in**                                         | The old session is cleared and the login form appears (no automatic dashboard access)                                                                                                                           | High     | ☐ Pass ☐ Fail |
| TC-AUTH-10 | Deactivated account is blocked | Admin signed in; borrower deactivated | Log in as the deactivated borrower                                              | Login succeeds briefly but the user is logged out and returned to login with "Your account has been deactivated. Please contact the library."                                                                   | High     | ☐ Pass ☐ Fail |
| TC-AUTH-11 | Profile update                 | Signed in                             | Open Settings → Profile; change name, phone, address; save                      | Toast "Profile updated."; new values appear after refresh                                                                                                                                                       | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-12 | Password change                | Signed in                             | Open Settings → Security; change password                                       | Toast "Password updated."; old password no longer works, new password works                                                                                                                                     | High     | ☐ Pass ☐ Fail |
| TC-AUTH-13 | Forgot password email          | Signed out                            | Open Forgot password; enter a registered email; submit                          | Green status "We have emailed your password reset link."; the email appears in `storage/logs/laravel.log`                                                                                                       | Medium   | ☐ Pass ☐ Fail |
| TC-AUTH-14 | Password reset with token      | A reset link from the log             | Open the link, set a new password, submit                                       | Redirected to login with "Your password has been reset."; the new password works                                                                                                                                | Medium   | ☐ Pass ☐ Fail |

---

## 2. Role-Based Access Control (RBAC)

| ID         | What it's for                                      | Preconditions         | Steps                                                                                  | Expected result                                                                                                                                        | Priority | Result        |
| ---------- | -------------------------------------------------- | --------------------- | -------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-RBAC-01 | Guests cannot open the dashboard                   | Signed out            | Open `/dashboard`                                                                      | Redirected to `/login`                                                                                                                                 | High     | ☐ Pass ☐ Fail |
| TC-RBAC-02 | Borrowers cannot open the admin dashboard          | Signed in as borrower | Open `/admin`                                                                          | 403 Forbidden page                                                                                                                                     | High     | ☐ Pass ☐ Fail |
| TC-RBAC-03 | Borrowers cannot open admin features               | Signed in as borrower | Open `/admin/books`, `/admin/borrowings`, `/admin/settings`, `/admin/reports` directly | Each returns 403 Forbidden                                                                                                                             | High     | ☐ Pass ☐ Fail |
| TC-RBAC-04 | Borrowers cannot cancel someone else's request     | Two borrowers exist   | Signed in as borrower A; open the cancel URL for borrower B's pending request          | 403 Forbidden; request stays Pending                                                                                                                   | High     | ☐ Pass ☐ Fail |
| TC-RBAC-05 | Borrowers cannot cancel someone else's reservation | Two borrowers exist   | Signed in as borrower A; cancel borrower B's reservation                               | 403 Forbidden; reservation unchanged                                                                                                                   | High     | ☐ Pass ☐ Fail |
| TC-RBAC-06 | Navigation matches the role                        | Both roles available  | Compare sidebars                                                                       | Admin sees catalog/borrowing/fine/report/settings links; borrower sees catalog, my borrowings, my reservations, my fines; no admin links for borrowers | Medium   | ☐ Pass ☐ Fail |

---

## 3. Landing Page (LAND)

| ID         | What it's for             | Preconditions               | Steps                                               | Expected result                                                                                         | Priority | Result        |
| ---------- | ------------------------- | --------------------------- | --------------------------------------------------- | ------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-LAND-01 | Live overview numbers     | Seeded data                 | Compare the overview panel with the admin dashboard | Books on loan, pending requests, available copies, and reservations match the database/dashboard values | Medium   | ☐ Pass ☐ Fail |
| TC-LAND-02 | Call-to-action links work | Signed out                  | Click Sign in, Create account, Staff sign in        | Sign in and Staff sign in open the login form; Create account opens registration                        | Medium   | ☐ Pass ☐ Fail |
| TC-LAND-03 | Responsive layout         | Any device or narrow window | Resize to mobile width                              | Sections stack cleanly; no horizontal scrolling; navigation remains usable                              | Low      | ☐ Pass ☐ Fail |

---

## 4. Admin Dashboard (ADASH)

| ID          | What it's for              | Preconditions                     | Steps                                             | Expected result                                                                                              | Priority | Result        |
| ----------- | -------------------------- | --------------------------------- | ------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-ADASH-01 | Stat cards are accurate    | Admin signed in                   | Open `/admin` and compare cards with the database | Total books, copies, available, borrowed, borrowers, pending requests, overdue, and active loans are correct | High     | ☐ Pass ☐ Fail |
| TC-ADASH-02 | Recent activity feed       | Admin signed in                   | Open the dashboard                                | The 8 most recent activities appear with the acting user and description                                     | Medium   | ☐ Pass ☐ Fail |
| TC-ADASH-03 | Six-month chart            | Admin signed in                   | Open the dashboard                                | Chart shows the last 6 months with borrowed and returned counts per month                                    | Low      | ☐ Pass ☐ Fail |
| TC-ADASH-04 | Pending and overdue panels | Pending and overdue records exist | Open the dashboard                                | Up to 5 pending requests and 5 overdue loans appear with borrower and book                                   | Medium   | ☐ Pass ☐ Fail |

---

## 5. Categories (CAT)

| ID        | What it's for               | Preconditions                       | Steps                                   | Expected result                                                             | Priority | Result        |
| --------- | --------------------------- | ----------------------------------- | --------------------------------------- | --------------------------------------------------------------------------- | -------- | ------------- |
| TC-CAT-01 | Category list               | Admin signed in                     | Open Admin → Categories                 | Categories are listed alphabetically with their book counts                 | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-02 | Create a category           | Admin signed in                     | Add a new category name and save        | Toast `Category "Name" added.`; category appears in the list                | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-03 | Duplicate category rejected | Admin signed in                     | Create a category with an existing name | Validation error on the name; no duplicate is created                       | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-04 | Edit a category             | Admin signed in                     | Rename an existing category and save    | Toast `Category "Name" updated.`; the new name appears everywhere           | Medium   | ☐ Pass ☐ Fail |
| TC-CAT-05 | Delete a category           | Admin signed in; category has books | Delete a category                       | Toast `Category "Name" removed.`; its books remain but become uncategorized | Medium   | ☐ Pass ☐ Fail |

---

## 6. Books (BOOK)

| ID         | What it's for                       | Preconditions                          | Steps                                                       | Expected result                                                                                | Priority | Result        |
| ---------- | ----------------------------------- | -------------------------------------- | ----------------------------------------------------------- | ---------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-BOOK-01 | Create a book                       | Admin signed in                        | Open Admin → Books → Create; fill title, ISBN, author; save | Toast `"Title" was added to the catalog.`; book appears in the list and catalog                | High     | ☐ Pass ☐ Fail |
| TC-BOOK-02 | ISBN must be unique                 | Admin signed in                        | Create a book using an existing ISBN                        | Validation error on ISBN; no book is created                                                   | High     | ☐ Pass ☐ Fail |
| TC-BOOK-03 | Cover upload                        | Admin signed in                        | Create or edit a book with a JPG/PNG/WebP under 4 MB        | Cover saves and displays on the admin show page and borrower catalog                           | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-04 | Edit a book                         | Admin signed in                        | Change title, author, or category; save                     | Toast `"Title" was updated.`; changes persist                                                  | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-05 | Delete a book                       | Admin signed in; no loans for the book | Delete the book                                             | Toast `"Title" was removed from the catalog.`; book disappears from list and catalog           | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-06 | Delete blocked by active loans      | Book has a pending or active loan      | Try to delete the book                                      | Error toast "This book still has pending or active loans and cannot be deleted."; book remains | High     | ☐ Pass ☐ Fail |
| TC-BOOK-07 | Search books                        | Admin signed in                        | Search by part of a title, author, or ISBN                  | Only matching books appear; the query stays in the search box                                  | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-08 | Filter by category and availability | Admin signed in                        | Apply a category filter, then available/unavailable filters | Lists narrow correctly; combining filters works                                                | Medium   | ☐ Pass ☐ Fail |
| TC-BOOK-09 | Book detail page                    | Admin signed in                        | Open a book's detail page                                   | Shows metadata, cover, copy list, active loan count, and the 10 most recent transactions       | Medium   | ☐ Pass ☐ Fail |

---

## 7. Physical Copies (COPY)

| ID         | What it's for                    | Preconditions                          | Steps                                                            | Expected result                                                                      | Priority | Result        |
| ---------- | -------------------------------- | -------------------------------------- | ---------------------------------------------------------------- | ------------------------------------------------------------------------------------ | -------- | ------------- |
| TC-COPY-01 | Add a copy                       | Admin signed in; book exists           | On the book page, add a copy with code, shelf, condition, status | Toast `Copy CP-XXXX added.`; copy appears with its own unique code                   | High     | ☐ Pass ☐ Fail |
| TC-COPY-02 | Copy code must be unique         | Admin signed in                        | Add a copy using an existing copy code                           | Validation error; no duplicate copy is created                                       | High     | ☐ Pass ☐ Fail |
| TC-COPY-03 | Edit a copy                      | Admin signed in                        | Change condition, shelf, or status; save                         | Toast `Copy CP-XXXX updated.`; changes persist                                       | Medium   | ☐ Pass ☐ Fail |
| TC-COPY-04 | Delete an unused copy            | Admin signed in; copy has no open loan | Delete the copy                                                  | Toast `Copy CP-XXXX removed.`; copy disappears                                       | Medium   | ☐ Pass ☐ Fail |
| TC-COPY-05 | Delete blocked by an open loan   | Copy is attached to an active loan     | Try to delete the copy                                           | Error toast "This copy is tied to an open loan and cannot be deleted."; copy remains | High     | ☐ Pass ☐ Fail |
| TC-COPY-06 | Availability follows copy status | Admin signed in                        | Mark a copy Under maintenance or Lost                            | The copy is no longer counted as available; book availability updates                | Medium   | ☐ Pass ☐ Fail |

---

## 8. Borrowers (BORR)

| ID         | What it's for               | Preconditions                      | Steps                                                      | Expected result                                                                                 | Priority | Result        |
| ---------- | --------------------------- | ---------------------------------- | ---------------------------------------------------------- | ----------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-BORR-01 | Borrower list               | Admin signed in                    | Open Admin → Borrowers                                     | Borrowers show with active loans, total loans, and unpaid fine totals                           | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-02 | Search and filter borrowers | Admin signed in                    | Search by name/email/membership; filter Active or Inactive | Only matching borrowers appear; filter persists                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-03 | Borrower history tabs       | Admin signed in                    | Open a borrower and switch Active / Overdue / History tabs | Each tab shows the correct loans; stats (active, overdue, total, unpaid fines) are accurate     | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-04 | Edit borrower details       | Admin signed in                    | Change name, email, phone, or address; save                | Toast `"Name"'s details were updated.`; changes persist                                         | Medium   | ☐ Pass ☐ Fail |
| TC-BORR-05 | Deactivate an account       | Admin signed in                    | Toggle a borrower to inactive                              | Toast `"Name"'s account was deactivated.`; borrower is blocked at next request (see TC-AUTH-10) | High     | ☐ Pass ☐ Fail |
| TC-BORR-06 | Reactivate an account       | Admin signed in; borrower inactive | Toggle the borrower back to active                         | Toast `"Name"'s account was activated.`; borrower can log in and borrow again                   | High     | ☐ Pass ☐ Fail |

---

## 9. Borrowing Workflow (BORROW)

| ID           | What it's for                | Preconditions                                       | Steps                                  | Expected result                                                                                                                                                                     | Priority | Result        |
| ------------ | ---------------------------- | --------------------------------------------------- | -------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-BORROW-01 | Request an available book    | Borrower signed in; book has an available copy      | Open the book; click Borrow            | Toast `Your request for "Title" has been submitted.`; request appears as Pending in My Borrowings                                                                                   | High     | ☐ Pass ☐ Fail |
| TC-BORROW-02 | Request with no copies       | All copies borrowed                                 | Click Borrow                           | Error "No copies are currently available. You can reserve this book instead."; no request is created                                                                                | High     | ☐ Pass ☐ Fail |
| TC-BORROW-03 | Borrowing limit enforced     | Borrower has 5 active loans                         | Request another book                   | Error "You have reached the borrowing limit of 5 books."; no request is created                                                                                                     | High     | ☐ Pass ☐ Fail |
| TC-BORROW-04 | Unpaid fines block borrowing | Borrower has an unpaid fine                         | Request a book                         | Error "Please settle your outstanding fines before borrowing."; no request is created                                                                                               | High     | ☐ Pass ☐ Fail |
| TC-BORROW-05 | Duplicate request blocked    | Borrower already has a pending request for the book | Request the same book again            | Error "You already have a pending request for this book."; still one request                                                                                                        | High     | ☐ Pass ☐ Fail |
| TC-BORROW-06 | Approve a request            | Admin signed in; pending request; available copy    | Admin → Borrowings → Pending; Approve  | Toast "Borrowing request approved."; status becomes Borrowed; an available copy is assigned; due date = today + 14 days; copy status becomes Borrowed; borrower gets a notification | High     | ☐ Pass ☐ Fail |
| TC-BORROW-07 | Approve with no copies       | Pending request; all copies unavailable             | Approve the request                    | Error "No available copies remain for this book."; request stays Pending                                                                                                            | High     | ☐ Pass ☐ Fail |
| TC-BORROW-08 | Reject a request             | Pending request                                     | Reject with a reason                   | Toast "Borrowing request rejected."; status Rejected; reason is shown; borrower is notified                                                                                         | High     | ☐ Pass ☐ Fail |
| TC-BORROW-09 | Return on time               | Active loan not overdue                             | Process the return                     | Toast "Book return processed."; status Returned; copy becomes Available; no fine is created                                                                                         | High     | ☐ Pass ☐ Fail |
| TC-BORROW-10 | Late return creates a fine   | Active loan overdue by 6 days; fine ₱5/day          | Process the return                     | Status Returned; fine of ₱30.00 (6 × ₱5) is created; borrower notification mentions the fine                                                                                        | High     | ☐ Pass ☐ Fail |
| TC-BORROW-11 | Borrower requests a renewal  | Borrower has an active loan                         | My Borrowings → Request renewal        | Toast "Renewal request submitted for approval."; request appears in the admin Renewals tab                                                                                          | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-12 | Approve a renewal            | Renewal request pending                             | Admin → Borrowings → Renewals; Approve | Toast "Renewal approved."; due date moves forward by 14 days; renewal count increases                                                                                               | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-13 | Decline a renewal            | Renewal request pending                             | Admin → Borrowings → Renewals; Decline | Toast "Renewal declined."; renewal flag clears; due date is unchanged                                                                                                               | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-14 | Renewal limit enforced       | Loan already renewed once (max 1)                   | Request another renewal                | Error "This borrowing has reached its renewal limit."; no new request                                                                                                               | Medium   | ☐ Pass ☐ Fail |
| TC-BORROW-15 | Cancel a pending request     | Borrower has a pending request                      | Cancel it                              | Toast "Borrowing request cancelled."; status becomes Cancelled                                                                                                                      | Medium   | ☐ Pass ☐ Fail |

---

## 10. Reservations (RES)

| ID        | What it's for                       | Preconditions                                   | Steps                                                      | Expected result                                                                                                     | Priority | Result        |
| --------- | ----------------------------------- | ----------------------------------------------- | ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-RES-01 | Join the queue                      | All copies borrowed                             | Open the book; click Reserve                               | Toast `You joined the reservation queue for "Title".`; reservation shows In queue                                   | High     | ☐ Pass ☐ Fail |
| TC-RES-02 | Cannot reserve when available       | Book has an available copy                      | Click Reserve                                              | Error "Copies are available right now — place a borrowing request instead."; no reservation                         | High     | ☐ Pass ☐ Fail |
| TC-RES-03 | Duplicate reservation blocked       | Borrower already queued for the book            | Reserve the same book again                                | Error "You already have an active reservation for this book."; still one reservation                                | Medium   | ☐ Pass ☐ Fail |
| TC-RES-04 | Queue positions are ordered         | Two reservations for one book                   | Check queue positions in the borrower pages                | The earlier reservation has position 1, the later one position 2                                                    | Medium   | ☐ Pass ☐ Fail |
| TC-RES-05 | Return promotes the queue           | Book borrowed; two reservations queued          | Return the borrowed copy                                   | First reservation becomes Ready for pickup and expires in 3 days; second stays In queue; first borrower is notified | High     | ☐ Pass ☐ Fail |
| TC-RES-06 | Cancel own reservation              | Borrower has an active reservation              | Cancel it                                                  | Toast "Reservation cancelled."; status Cancelled                                                                    | Medium   | ☐ Pass ☐ Fail |
| TC-RES-07 | Cannot cancel another's reservation | Another borrower has a reservation              | Use its cancel URL while signed in as a different borrower | 403 Forbidden; reservation unchanged                                                                                | High     | ☐ Pass ☐ Fail |
| TC-RES-08 | Admin marks a reservation ready     | Queued reservation                              | Admin → Reservations; mark ready                           | Toast "Reservation marked as ready for pickup."; status Ready; expires in 3 days; borrower notified                 | Medium   | ☐ Pass ☐ Fail |
| TC-RES-09 | Admin rejects a reservation         | Active reservation                              | Admin → Reservations; reject                               | Toast "Reservation rejected."; status Rejected                                                                      | Medium   | ☐ Pass ☐ Fail |
| TC-RES-10 | Expire stale reservations           | Ready reservation with `expires_at` in the past | Run `php artisan library:expire-reservations`              | Reservation becomes Expired; if a copy is available, the next queued reservation is promoted                        | Medium   | ☐ Pass ☐ Fail |

---

## 11. Fines (FINE)

| ID         | What it's for                    | Preconditions                           | Steps                      | Expected result                                                                                                  | Priority | Result        |
| ---------- | -------------------------------- | --------------------------------------- | -------------------------- | ---------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-FINE-01 | Automatic fine on late return    | Loan 6 days overdue; ₱5/day; grace 0    | Return the book            | A ₱30.00 unpaid fine is created for the borrower                                                                 | High     | ☐ Pass ☐ Fail |
| TC-FINE-02 | Grace period is respected        | Grace set to 2 days; return 3 days late | Return the book            | Fine covers 1 chargeable day (₱5.00), not 3                                                                      | Medium   | ☐ Pass ☐ Fail |
| TC-FINE-03 | Record a payment                 | Unpaid fine exists                      | Admin → Fines; click Pay   | Toast `Payment of ₱30.00 recorded.`; status Paid; paid date set                                                  | High     | ☐ Pass ☐ Fail |
| TC-FINE-04 | Waive a fine                     | Unpaid fine exists                      | Admin → Fines; click Waive | Toast "Fine waived."; status Waived                                                                              | Medium   | ☐ Pass ☐ Fail |
| TC-FINE-05 | Only unpaid fines can be settled | Fine already paid or waived             | Try Pay and Waive again    | Error toast "Only unpaid fines can be recorded as paid." or "Only unpaid fines can be waived."; status unchanged | Medium   | ☐ Pass ☐ Fail |
| TC-FINE-06 | Borrower sees fine history       | Borrower has fines                      | Open My Fines              | Fines show book, amount, days late, status, and dates; totals match                                              | Medium   | ☐ Pass ☐ Fail |

---

## 12. Reports (REP)

| ID        | What it's for            | Preconditions       | Steps                                                | Expected result                                                                                                      | Priority | Result        |
| --------- | ------------------------ | ------------------- | ---------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-REP-01 | Summary totals           | Admin signed in     | Open Admin → Reports                                 | Titles, copies, available, borrowed, borrowers, transactions, returned, overdue, and fine totals match the dashboard | High     | ☐ Pass ☐ Fail |
| TC-REP-02 | Inventory report         | Admin signed in     | View the inventory table                             | Each category shows its title count, copy count, and available count                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-REP-03 | Most borrowed report     | Admin signed in     | View the most-borrowed list                          | Top 10 titles are ordered by borrow count                                                                            | Medium   | ☐ Pass ☐ Fail |
| TC-REP-04 | Overdue report           | Overdue loans exist | View the overdue list                                | Borrower, membership code, book, due date, and days late are correct                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-REP-05 | Borrower activity report | Admin signed in     | View the borrower activity list                      | Top 10 borrowers show total, active, and overdue loan counts                                                         | Medium   | ☐ Pass ☐ Fail |
| TC-REP-06 | CSV export               | Admin signed in     | Click each export option                             | A file named `libracore-<type>-YYYY-MM-DD.csv` downloads and opens in Excel with the correct columns and rows        | High     | ☐ Pass ☐ Fail |
| TC-REP-07 | Print view               | Admin signed in     | Open the print-friendly report and use browser print | Print preview shows the report without the app navigation                                                            | Low      | ☐ Pass ☐ Fail |

---

## 13. Library Settings (SET)

| ID        | What it's for               | Preconditions                    | Steps                                       | Expected result                                                       | Priority | Result        |
| --------- | --------------------------- | -------------------------------- | ------------------------------------------- | --------------------------------------------------------------------- | -------- | ------------- |
| TC-SET-01 | View current settings       | Admin signed in                  | Open Admin → Settings                       | Shows 5 books, 14 days, 1 renewal, ₱5.00/day, 0 grace days by default | Medium   | ☐ Pass ☐ Fail |
| TC-SET-02 | Update settings             | Admin signed in                  | Change values and save                      | Toast "Library settings saved."; new values persist after refresh     | High     | ☐ Pass ☐ Fail |
| TC-SET-03 | Settings validation         | Admin signed in                  | Enter 0 limit, 400 days, or a negative fine | Validation errors appear; nothing is saved                            | Medium   | ☐ Pass ☐ Fail |
| TC-SET-04 | New period applies to loans | Period changed to 7 days         | Approve a new borrowing request             | Due date = today + 7 days                                             | High     | ☐ Pass ☐ Fail |
| TC-SET-05 | New fine rules apply        | Fine changed to ₱10/day, grace 1 | Return a loan 3 days late                   | Fine covers 2 chargeable days = ₱20.00                                | High     | ☐ Pass ☐ Fail |

---

## 14. Borrower Catalog (CATALOG)

| ID            | What it's for         | Preconditions      | Steps                                | Expected result                                                                                                         | Priority | Result        |
| ------------- | --------------------- | ------------------ | ------------------------------------ | ----------------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-CATALOG-01 | Browse the catalog    | Borrower signed in | Open Catalog                         | Books show with covers, title, author, and availability; 12 per page                                                    | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-02 | Search                | Borrower signed in | Search title, author, or ISBN        | Matching books appear; query persists                                                                                   | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-03 | Category filter       | Borrower signed in | Choose a category                    | Only that category's books are listed                                                                                   | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-04 | Availability filter   | Borrower signed in | Choose Available or Unavailable      | Only books with or without available copies are listed                                                                  | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-05 | Sort                  | Borrower signed in | Sort by title and by year            | Order updates correctly                                                                                                 | Low      | ☐ Pass ☐ Fail |
| TC-CATALOG-06 | Book detail           | Borrower signed in | Open a book                          | Shows cover, metadata, available copy count, and queue length                                                           | Medium   | ☐ Pass ☐ Fail |
| TC-CATALOG-07 | Actions reflect state | Borrower signed in | Open available and unavailable books | Available shows Borrow; unavailable shows Reserve; existing requests/reservations show their status instead of a button | High     | ☐ Pass ☐ Fail |
| TC-CATALOG-08 | Empty state           | Borrower signed in | Search for text that matches nothing | A friendly "no results" message appears                                                                                 | Low      | ☐ Pass ☐ Fail |

---

## 15. Borrower Loans (LOAN)

| ID         | What it's for             | Preconditions                                | Steps                        | Expected result                                                   | Priority | Result        |
| ---------- | ------------------------- | -------------------------------------------- | ---------------------------- | ----------------------------------------------------------------- | -------- | ------------- |
| TC-LOAN-01 | Loan tabs and counts      | Borrower with loans                          | Open My Borrowings           | Active, Pending, and History tabs show correct records and counts | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-02 | Cancel a pending request  | Pending request exists                       | Cancel it from My Borrowings | Toast "Borrowing request cancelled."; moves to History            | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-03 | Renewal button visibility | Active loan, no pending renewal, under limit | Open My Borrowings           | Renew button is available only when renewal is allowed            | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-04 | History details           | Returned/rejected/cancelled loans exist      | Open History                 | Status, dates, and rejection reason are shown                     | Medium   | ☐ Pass ☐ Fail |
| TC-LOAN-05 | Overdue display           | Loan past due date                           | Open My Borrowings           | Overdue badge and days late are shown                             | Medium   | ☐ Pass ☐ Fail |

---

## 16. Notifications (NOTIF)

| ID          | What it's for          | Preconditions                    | Steps                                                  | Expected result                                                                                                 | Priority | Result        |
| ----------- | ---------------------- | -------------------------------- | ------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-NOTIF-01 | Unread count           | Unread notifications exist       | Check the sidebar bell                                 | Badge shows the correct unread count                                                                            | Medium   | ☐ Pass ☐ Fail |
| TC-NOTIF-02 | Notification list      | Notifications exist              | Open Notifications                                     | Newest first, 15 per page, with title and message                                                               | Medium   | ☐ Pass ☐ Fail |
| TC-NOTIF-03 | Mark all read          | Unread notifications exist       | Click Mark all as read                                 | Toast "All notifications marked as read."; bell count becomes 0                                                 | Medium   | ☐ Pass ☐ Fail |
| TC-NOTIF-04 | Notification links     | A notification with a URL exists | Click it                                               | Opens the related page (e.g. My Borrowings or My Fines)                                                         | Low      | ☐ Pass ☐ Fail |
| TC-NOTIF-05 | Workflow notifications | Perform approvals/returns        | Approve, reject, return, mark ready, and run reminders | Borrower receives the matching in-app notification (approved, declined, returned, ready, due tomorrow, overdue) | High     | ☐ Pass ☐ Fail |

---

## 17. Scheduled Commands (CMD)

| ID        | What it's for          | Preconditions                            | Steps                                         | Expected result                                                                                      | Priority | Result        |
| --------- | ---------------------- | ---------------------------------------- | --------------------------------------------- | ---------------------------------------------------------------------------------------------------- | -------- | ------------- |
| TC-CMD-01 | Mark overdue loans     | An approved loan with due date yesterday | Run `php artisan library:mark-overdue`        | Loan becomes Overdue; borrower gets one overdue notification; running it again creates no duplicates | High     | ☐ Pass ☐ Fail |
| TC-CMD-02 | Due-tomorrow reminders | Loans due tomorrow and due later         | Run `php artisan library:send-due-reminders`  | Only the loan due tomorrow gets a reminder                                                           | Medium   | ☐ Pass ☐ Fail |
| TC-CMD-03 | Expire reservations    | Ready reservation past `expires_at`      | Run `php artisan library:expire-reservations` | Reservation becomes Expired; next queued reservation is promoted when a copy is free                 | Medium   | ☐ Pass ☐ Fail |

---

## 18. UI & Feedback (UI)

| ID       | What it's for            | Preconditions             | Steps                                            | Expected result                                                     | Priority | Result        |
| -------- | ------------------------ | ------------------------- | ------------------------------------------------ | ------------------------------------------------------------------- | -------- | ------------- |
| TC-UI-01 | Mobile navigation        | Narrow window or phone    | Toggle the sidebar                               | Sidebar opens and closes; links work                                | Medium   | ☐ Pass ☐ Fail |
| TC-UI-02 | Table overflow           | Narrow window             | Open a page with a wide table                    | Table scrolls horizontally; page does not break                     | Low      | ☐ Pass ☐ Fail |
| TC-UI-03 | Success and error toasts | Signed in                 | Perform a successful action and a blocked action | Green success and red error toasts appear and dismiss automatically | Medium   | ☐ Pass ☐ Fail |
| TC-UI-04 | Empty states             | Remove/filter out records | Open an empty list                               | A friendly empty-state message is shown instead of a blank table    | Low      | ☐ Pass ☐ Fail |
| TC-UI-05 | Inline validation        | Any form                  | Submit invalid values                            | Errors appear under the correct fields; the form does not submit    | Medium   | ☐ Pass ☐ Fail |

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
