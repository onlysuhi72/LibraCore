LIBRACORE - MANUAL TEST CASES
=============================

This document is a step-by-step checklist to confirm that LibraCore works as expected.
Each case says what it is for, the steps to perform, and the expected result. Run the
cases after changes, before a demo, or before deploying.

Mark each case Pass or Fail on its Result line. If a case fails, note the ID (e.g.
TC-BORROW-06) so it can be traced.

BEFORE YOU START
----------------

1. Run the application

    composer run dev

Open http://localhost:8000. composer run dev starts the PHP server, the queue worker,
and Vite together.

Use two browsers or one normal plus one private window so you can stay signed in as the
admin in one and as a borrower in the other. That makes approval, return, pickup, and
notification cases much easier to show.

2. Demo accounts

All seeded accounts are active and use the password: password.

Admin: admin@libracore.test - Library staff account

Borrower: maria@libracore.test - Active loan due in 10 days

Borrower: juan@libracore.test - Overdue loan with an unpaid fine

Borrower: ana@libracore.test - Returned loan with a paid fine; queued reservation

Borrower: carlos@libracore.test - Pending borrowing request

Borrower: liza@libracore.test - Pending request; first in a reservation queue

Borrower: rosa@libracore.test - Two active loans: one due tomorrow, one with a pending
renewal

Borrower: marco@libracore.test - Overdue loan with an unpaid fine; one active loan

Borrower: grace@libracore.test - Reservation ready for pickup; waived fine in history

Borrower: ben@libracore.test - Pending request, queued reservation, and a rejected
request in history

3. Reset test data (optional)

This wipes all data and restores the demo seed, including book covers:

    php artisan migrate:fresh --seed

4. Notes

- Email uses MAIL_MAILER=log, so messages are written to storage/logs/laravel.log, not
  sent to a real inbox.
- Email verification is disabled. New accounts go to the login page with a success
  message.
- There is no "remember me"; sessions end when the browser closes. The Sign in link on the
  landing page always starts a fresh login.
- Default borrowing rules: limit 5 books, period 14 days, 1 renewal, fine PHP 5.00/day,
  grace 0 days.
- In-app notifications are reached through the bell in the top bar. The borrower sidebar
  no longer has a Notifications item.
- Priority: High = access, money, or data integrity; Medium = important workflow; Low =
  cosmetic or optional.
- Cases marked Optional depend on the machine (authenticator app, passkeys/Windows
  Hello) and can be skipped during the demo.

5. Suggested demo flow

1. Landing page - LAND-01, LAND-02, LAND-04
1. Authentication - AUTH-02, AUTH-04, AUTH-05, AUTH-09
1. Admin dashboard - ADASH-01, ADASH-02, ADASH-04
1. Books and copies - BOOK-07, BOOK-09, COPY-01, COPY-06
1. Borrower catalog - CATALOG-01, CATALOG-06, CATALOG-07
1. Borrowing workflow - BORROW-01, BORROW-06, BORROW-09, BORROW-10
1. Reservations - RES-01, RES-05, RES-06, RES-07
1. Fines - FINE-01, FINE-04, FINE-05
1. Reports - REP-01, REP-06, REP-08
1. Notifications - NOTIF-01, NOTIF-04, NOTIF-05
1. Settings and role security - SET-02, RBAC-02, RBAC-03

1. AUTHENTICATION & ACCOUNTS (AUTH)

---

TC-AUTH-01 - Landing page is public
Preconditions: Signed out
Steps: Open /
Expected result: Landing page loads with hero, features, and CTAs; no login required
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-02 - New borrower can register
Preconditions: Signed out; unused email
Steps: 1. Open /register 2. Fill name, email, password, confirmation 3. Submit
Expected result: Redirected to /login with green message "Your account has been
created successfully. Please sign in to continue."; user is not
logged in; account role is borrower with an auto-generated membership
code (LIB-XXXXXX)
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-03 - Registration validation
Preconditions: Signed out
Steps: Submit the form with blank fields, then with an existing email
Expected result: Inline errors appear (required fields, valid email, password
confirmation, email already taken); no account is created
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-04 - Admin login and welcome toast
Preconditions: Signed out
Steps: Log in as admin@libracore.test / password
Expected result: Taken to the admin dashboard (/dashboard shows the admin view) with
the admin sidebar; a success toast greets the admin by name (one of
several rotating welcome messages)
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-05 - Borrower login and welcome
Preconditions: Signed out
Steps: Log in as maria@libracore.test / password
Expected result: Redirected to /dashboard; borrower dashboard and borrower sidebar
appear; a success toast greets the borrower by name
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-06 - Wrong credentials rejected
Preconditions: Signed out
Steps: Log in with a valid email and wrong password
Expected result: Login fails with "These credentials do not match our records."; still
signed out
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-07 - Login throttling
Preconditions: Signed out
Steps: Attempt login 6 times quickly with wrong credentials
Expected result: After 5 attempts, a "Too many login attempts" message appears and
further attempts are blocked temporarily
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-AUTH-08 - Logout
Preconditions: Signed in
Steps: Click Logout
Expected result: Redirected to the landing page; protected pages now redirect to login
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-09 - Sign in clears an old session
Preconditions: Signed in as any user
Steps: From the landing page click Sign in
Expected result: The old session is cleared and the login form appears (no automatic
dashboard access)
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-10 - Deactivated account is blocked
Preconditions: Admin signed in; borrower deactivated
Steps: Log in as the deactivated borrower
Expected result: Login succeeds briefly but the user is logged out and returned to
login with "Your account has been deactivated. Please contact the
library."
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-11 - Profile update
Preconditions: Signed in
Steps: Open Settings -> Profile; change name, phone, address; save
Expected result: Toast "Profile updated."; new values appear after refresh; membership
ID is shown read-only (borrowers only)
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-AUTH-12 - Delete account
Preconditions: Signed in with a throwaway account
Steps: Settings -> Profile -> Delete account; confirm with the password
Expected result: Account is deleted, session ends, and the landing page loads; the
deleted email can no longer log in
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-AUTH-13 - Password confirmation gate
Preconditions: Signed in; recent login only
Steps: Open Settings -> Security
Expected result: "Confirm password" screen appears with the same large LibraCore logo
as the login page; a wrong password shows an error; the correct
password opens Security
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-14 - Password change
Preconditions: Security page unlocked
Steps: Change the password with current, new, and confirmation fields
Expected result: Toast "Password updated."; signing out and back in requires the new
password; the old password is rejected
Priority: High
Result: [ ] Pass [ ] Fail

TC-AUTH-15 - Forgot password email
Preconditions: Signed out
Steps: Open Forgot password; enter a registered email; submit
Expected result: Green status "We have emailed your password reset link."; the email
appears in storage/logs/laravel.log
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-AUTH-16 - Password reset with token
Preconditions: A reset link from the log
Steps: Open the link, set a new password, submit
Expected result: Redirected to login with "Your password has been reset."; the new
password works
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-AUTH-17 - Enable two-factor auth
Preconditions: Security page unlocked
Steps: Enable 2FA; scan the QR code with an authenticator app; enter the 6-digit code
Expected result: 2FA becomes enabled; the recovery codes can be viewed and regenerated
from the same page
Priority: Low
Result: [ ] Pass [ ] Fail

TC-AUTH-18 - 2FA login challenge
Preconditions: 2FA enabled on the account
Steps: Sign out, then log in with email and password
Expected result: "Authentication code" screen appears; a wrong code is rejected; the
app code or a recovery code signs the user in
Priority: Low
Result: [ ] Pass [ ] Fail

TC-AUTH-19 - Passkey sign-in (optional)
Preconditions: Security page unlocked; localhost
Steps: Add a passkey, sign out, then click Sign in with a passkey and confirm
Expected result: Browser prompts for Windows Hello/security key; after confirming, the
user is signed in and lands on the correct dashboard
Priority: Low
Result: [ ] Pass [ ] Fail

2. ROLE-BASED ACCESS CONTROL (RBAC)

---

TC-RBAC-01 - Guests cannot open the dashboard
Preconditions: Signed out
Steps: Open /dashboard
Expected result: Redirected to /login
Priority: High
Result: [ ] Pass [ ] Fail

TC-RBAC-02 - Borrowers cannot open the admin dashboard
Preconditions: Signed in as borrower
Steps: Open /admin
Expected result: 403 Forbidden page
Priority: High
Result: [ ] Pass [ ] Fail

TC-RBAC-03 - Borrowers cannot open admin features
Preconditions: Signed in as borrower
Steps: Open /admin/books, /admin/borrowings, /admin/settings, /admin/reports directly
Expected result: Each returns 403 Forbidden
Priority: High
Result: [ ] Pass [ ] Fail

TC-RBAC-04 - Borrowers cannot cancel someone else's request
Preconditions: Two borrowers exist
Steps: Signed in as borrower A; open the cancel URL for borrower B's pending request
Expected result: 403 Forbidden; request stays Pending
Priority: High
Result: [ ] Pass [ ] Fail

TC-RBAC-05 - Borrowers cannot cancel someone else's reservation
Preconditions: Two borrowers exist
Steps: Signed in as borrower A; cancel borrower B's reservation
Expected result: 403 Forbidden; reservation unchanged
Priority: High
Result: [ ] Pass [ ] Fail

TC-RBAC-06 - Navigation matches the role
Preconditions: Both roles available
Steps: Compare the sidebars
Expected result: Admin sees Dashboard, Books, Categories, Borrowing, Reservations,
Fines, Borrowers, Reports, Library Settings; borrower sees Dashboard,
Browse Books, My Borrowings, My Reservations, My Fines; no admin
links for borrowers
Priority: Medium
Result: [ ] Pass [ ] Fail

3. LANDING PAGE (LAND)

---

TC-LAND-01 - Live overview numbers
Preconditions: Seeded data
Steps: Compare the overview panel with the admin dashboard
Expected result: Books on loan, pending requests, available copies, and queue
reservations match the database/dashboard values; the numbers refresh
automatically (about every 30 seconds)
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-LAND-02 - Call-to-action links work
Preconditions: Signed out
Steps: Click Sign in, Create account, Staff sign in
Expected result: Sign in and Staff sign in open the login form; Create account opens
registration
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-LAND-03 - Responsive layout
Preconditions: Any device or narrow window
Steps: Resize to mobile width
Expected result: Sections stack cleanly; no horizontal scrolling; navigation remains
usable
Priority: Low
Result: [ ] Pass [ ] Fail

TC-LAND-04 - Signed-in visitor shortcut
Preconditions: Signed in
Steps: Open /
Expected result: The page offers Go to dashboard, which opens the correct dashboard
for the signed-in role
Priority: Low
Result: [ ] Pass [ ] Fail

4. ADMIN DASHBOARD (ADASH)

---

TC-ADASH-01 - Stat cards are accurate
Preconditions: Admin signed in
Steps: Open /admin and compare cards with the database
Expected result: Total books, copies, available, borrowed, borrowers, pending
requests, overdue, and active loans are correct
Priority: High
Result: [ ] Pass [ ] Fail

TC-ADASH-02 - Recent activity feed
Preconditions: Admin signed in
Steps: Open the dashboard
Expected result: The 8 most recent activities appear with the acting user and
description
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-ADASH-03 - Six-month chart
Preconditions: Admin signed in
Steps: Open the dashboard
Expected result: Chart shows the last 6 months with borrowed and returned counts per
month
Priority: Low
Result: [ ] Pass [ ] Fail

TC-ADASH-04 - Pending and overdue panels
Preconditions: Pending and overdue records exist
Steps: Open the dashboard
Expected result: Up to 5 pending requests and 5 overdue loans appear with borrower and
book
Priority: Medium
Result: [ ] Pass [ ] Fail

5. BORROWER DASHBOARD (BDASH)

---

TC-BDASH-01 - Personalised header/stats
Preconditions: Borrower signed in
Steps: Open /dashboard
Expected result: Header reads "Welcome back, {first name}"; Current loans, Upcoming
due, Overdue, and Outstanding fines match the account
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BDASH-02 - Current loans panel
Preconditions: Borrower has active loans
Steps: View "Currently borrowed"
Expected result: Each loan shows cover, title, due date, and status; "View all" opens
My Borrowings
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BDASH-03 - Pending, fines, holds
Preconditions: Borrower has pending records
Steps: View the side panels
Expected result: Pending requests, fines, and reservations match the account state;
empty panels show a friendly empty state
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BDASH-04 - Recent activity
Preconditions: Borrower has activity records
Steps: View "Recent activity"
Expected result: The latest activity entries appear with description and timestamp
Priority: Low
Result: [ ] Pass [ ] Fail

6. CATEGORIES (CAT)

---

TC-CAT-01 - Category list
Preconditions: Admin signed in
Steps: Open Admin -> Categories
Expected result: Categories are listed alphabetically with their book counts
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CAT-02 - Create a category
Preconditions: Admin signed in
Steps: Add a new category name and save
Expected result: Toast Category "Name" added.; category appears in the list
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CAT-03 - Duplicate category rejected
Preconditions: Admin signed in
Steps: Create a category with an existing name
Expected result: Validation error on the name; no duplicate is created
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CAT-04 - Edit a category
Preconditions: Admin signed in
Steps: Rename an existing category and save
Expected result: Toast Category "Name" updated.; the new name appears everywhere
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CAT-05 - Delete a category
Preconditions: Admin signed in; category has books
Steps: Delete a category and confirm
Expected result: Toast Category "Name" removed.; its books remain but become
uncategorized
Priority: Medium
Result: [ ] Pass [ ] Fail

7. BOOKS (BOOK)

---

TC-BOOK-01 - Create a book
Preconditions: Admin signed in
Steps: Open Admin -> Books -> Create; fill title, ISBN, author; save
Expected result: Toast "Title" was added to the catalog.; book appears in the list and
catalog
Priority: High
Result: [ ] Pass [ ] Fail

TC-BOOK-02 - ISBN must be unique
Preconditions: Admin signed in
Steps: Create a book using an existing ISBN
Expected result: Validation error on ISBN; no book is created
Priority: High
Result: [ ] Pass [ ] Fail

TC-BOOK-03 - Cover upload
Preconditions: Admin signed in
Steps: Create or edit a book with a JPG/PNG/WebP under 4 MB
Expected result: Cover saves and displays on the admin show page and borrower catalog
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BOOK-04 - Edit a book
Preconditions: Admin signed in
Steps: Change title, author, or category; save
Expected result: Toast "Title" was updated.; changes persist
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BOOK-05 - Delete a book
Preconditions: Admin signed in; no loans for the book
Steps: Open the book; Delete; confirm
Expected result: Toast "Title" was removed from the catalog.; book disappears from
list and catalog
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BOOK-06 - Delete blocked by active loans
Preconditions: Book has a pending or active loan
Steps: Try to delete the book and confirm
Expected result: Error toast "This book still has pending or active loans and cannot
be deleted."; book remains
Priority: High
Result: [ ] Pass [ ] Fail

TC-BOOK-07 - Search books
Preconditions: Admin signed in
Steps: Type part of a title, author, or ISBN; wait for the list to update
Expected result: Only matching books appear; the query stays in the search box
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BOOK-08 - Filter and sort books
Preconditions: Admin signed in
Steps: Choose category, availability, and sort; click Search
Expected result: Lists narrow correctly; combining filters works; Reset restores the
full list
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BOOK-09 - Pagination and cover cards
Preconditions: More than 12 books
Steps: Scroll to the pagination and move to page 2
Expected result: Exactly 12 books per page; covers load (or the gradient placeholder
appears); navigation keeps the filters
Priority: Low
Result: [ ] Pass [ ] Fail

TC-BOOK-10 - Book detail page
Preconditions: Admin signed in
Steps: Open a book's detail page
Expected result: Shows metadata, cover, copy list, total/available/on-loan counts, and
the 10 most recent transactions
Priority: Medium
Result: [ ] Pass [ ] Fail

8. PHYSICAL COPIES (COPY)

---

TC-COPY-01 - Add a copy
Preconditions: Admin signed in; book exists
Steps: On the book page, add a copy with code, shelf, condition, status
Expected result: Toast Copy CP-XXXX added.; copy appears with its own unique code
Priority: High
Result: [ ] Pass [ ] Fail

TC-COPY-02 - Copy code must be unique
Preconditions: Admin signed in
Steps: Add a copy using an existing copy code
Expected result: Validation error; no duplicate copy is created
Priority: High
Result: [ ] Pass [ ] Fail

TC-COPY-03 - Edit a copy
Preconditions: Admin signed in
Steps: Change condition, shelf, or status; save
Expected result: Toast Copy CP-XXXX updated.; changes persist
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-COPY-04 - Delete an unused copy
Preconditions: Admin signed in; copy has no open loan
Steps: Delete the copy and confirm
Expected result: Toast Copy CP-XXXX removed.; copy disappears
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-COPY-05 - Delete blocked by an open loan
Preconditions: Copy is attached to an active loan
Steps: Try to delete the copy
Expected result: Error toast "This copy is tied to an open loan and cannot be
deleted."; copy remains
Priority: High
Result: [ ] Pass [ ] Fail

TC-COPY-06 - Availability follows copy status
Preconditions: Admin signed in
Steps: Mark a copy Under maintenance, Reserved, or Lost
Expected result: The copy is no longer counted as available; book availability and
dashboard counts update
Priority: Medium
Result: [ ] Pass [ ] Fail

9. BORROWERS (BORR)

---

TC-BORR-01 - Borrower list
Preconditions: Admin signed in
Steps: Open Admin -> Borrowers
Expected result: Borrowers show with active loans, total loans, and unpaid fine
totals; Active and Inactive counts match
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORR-02 - Search and filter borrowers
Preconditions: Admin signed in
Steps: Search by name/email/membership; filter Active or Inactive; click Apply
Expected result: Only matching borrowers appear; filter persists
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORR-03 - Borrower history tabs
Preconditions: Admin signed in
Steps: Open a borrower and switch Active loans / Overdue / History tabs
Expected result: Each tab shows the correct loans; stats (active, overdue, total,
unpaid fines) are accurate; the page also lists the borrower's fines
and reservations
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORR-04 - Edit borrower details
Preconditions: Admin signed in
Steps: Change name, email, phone, or address; save
Expected result: Toast "Name"'s details were updated.; changes persist
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORR-05 - Deactivate an account
Preconditions: Admin signed in
Steps: Toggle a borrower to inactive
Expected result: Toast "Name"'s account was deactivated.; borrower is blocked at next
request (see TC-AUTH-10)
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORR-06 - Reactivate an account
Preconditions: Admin signed in; borrower inactive
Steps: Toggle the borrower back to active
Expected result: Toast "Name"'s account was activated.; borrower can log in and borrow
again
Priority: High
Result: [ ] Pass [ ] Fail

10. BORROWING WORKFLOW (BORROW)

---

TC-BORROW-01 - Request an available book
Preconditions: Borrower signed in; book has an available copy
Steps: Open the book; click Borrow
Expected result: Toast Your request for "Title" has been submitted.; request appears
as Pending in My Borrowings
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-02 - Request with no copies
Preconditions: All copies borrowed
Steps: Click Borrow
Expected result: Error "No copies are currently available. You can reserve this book
instead."; no request is created
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-03 - Borrowing limit enforced
Preconditions: Borrower has 5 active loans
Steps: Request another book
Expected result: Error "You have reached the borrowing limit of 5 books."; no request
is created
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-04 - Unpaid fines block borrowing
Preconditions: Borrower has an unpaid fine
Steps: Request a book
Expected result: Error "Please settle your outstanding fines before borrowing."; no
request is created
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-05 - Duplicate request blocked
Preconditions: Borrower already has a pending request for the book
Steps: Request the same book again
Expected result: Error "You already have a pending request for this book."; still one
request
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-06 - Approve a request
Preconditions: Admin signed in; pending request; available copy
Steps: Admin -> Borrowings -> Pending; Approve
Expected result: Toast "Borrowing request approved."; status becomes Borrowed; an
available copy is assigned; due date = today + 14 days; copy status
becomes Borrowed; borrower gets a notification
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-07 - Approve with no copies
Preconditions: Pending request; all copies unavailable
Steps: Approve the request
Expected result: Error "No available copies remain for this book."; request stays
Pending
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-08 - Reject a request
Preconditions: Pending request
Steps: Reject, enter a reason, confirm
Expected result: Toast "Borrowing request rejected."; status Rejected; reason is shown
in History; borrower is notified
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-09 - Return on time
Preconditions: Active loan not overdue
Steps: Find the loan; Return; confirm
Expected result: Toast "Book return processed."; status Returned; copy becomes
Available; no fine is created
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-10 - Late return creates a fine
Preconditions: Active loan overdue by 6 days; fine PHP 5/day
Steps: Process the return
Expected result: Status Returned; fine of PHP 30.00 (6 x PHP 5) is created; borrower
notification mentions the fine
Priority: High
Result: [ ] Pass [ ] Fail

TC-BORROW-11 - Admin tabs and counts
Preconditions: Pending, active, overdue, and renewal records exist
Steps: Open Admin -> Borrowings
Expected result: Pending, Borrowed, Overdue, Renewals, and History tabs show correct
counts and records
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORROW-12 - Search borrowings
Preconditions: Admin signed in
Steps: Search by borrower or book title
Expected result: Only matching transactions appear; the active tab and query persist
Priority: Low
Result: [ ] Pass [ ] Fail

TC-BORROW-13 - Borrower requests a renewal
Preconditions: Borrower has an active loan
Steps: My Borrowings -> Request renewal
Expected result: Toast "Renewal request submitted for approval."; request appears in
the admin Renewals tab
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORROW-14 - Approve a renewal
Preconditions: Renewal request pending
Steps: Admin -> Borrowings -> Renewals; Approve
Expected result: Toast "Renewal approved."; due date moves forward by 14 days; renewal
count increases; borrower is notified
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORROW-15 - Decline a renewal
Preconditions: Renewal request pending
Steps: Admin -> Borrowings -> Renewals; Decline
Expected result: Toast "Renewal declined."; renewal flag clears; due date is
unchanged; borrower is notified
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORROW-16 - Renewal limit enforced
Preconditions: Loan already renewed once (max 1)
Steps: Request another renewal
Expected result: Error "This borrowing has reached its renewal limit."; no new request
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-BORROW-17 - Cancel a pending request
Preconditions: Borrower has a pending request
Steps: Cancel it
Expected result: Toast "Borrowing request cancelled."; status becomes Cancelled
Priority: Medium
Result: [ ] Pass [ ] Fail

11. RESERVATIONS (RES)

---

TC-RES-01 - Join the queue
Preconditions: All copies borrowed; borrower signed in
Steps: Open the book; click Reserve
Expected result: Toast You joined the reservation queue for "Title".; reservation
shows In queue
Priority: High
Result: [ ] Pass [ ] Fail

TC-RES-02 - Cannot reserve when available
Preconditions: Book has an available copy
Steps: Click Reserve
Expected result: Error "Copies are available right now - place a borrowing request
instead."; no reservation
Priority: High
Result: [ ] Pass [ ] Fail

TC-RES-03 - Duplicate reservation blocked
Preconditions: Borrower already queued for the book
Steps: Reserve the same book again
Expected result: Error "You already have an active reservation for this book."; still
one reservation
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-RES-04 - Queue positions are ordered
Preconditions: Two reservations for one book
Steps: Check queue positions in the borrower pages
Expected result: The earlier reservation has position 1, the later one position 2
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-RES-05 - Borrower sees reservation details
Preconditions: Borrower has pending and ready reservations
Steps: Open My Reservations
Expected result: Cards show book, status, requested date, queue position or pickup
deadline, and a Cancel button while active
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-RES-06 - Return promotes the queue
Preconditions: Book borrowed; two reservations queued
Steps: Return the borrowed copy
Expected result: First reservation becomes Ready for pickup and expires in 3 days;
second stays In queue; first borrower is notified
Priority: High
Result: [ ] Pass [ ] Fail

TC-RES-07 - Admin marks a reservation ready
Preconditions: Queued reservation
Steps: Admin -> Reservations (Active tab); click Mark ready
Expected result: Toast "Reservation marked as ready for pickup."; status Ready;
expires in 3 days; borrower notified
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-RES-08 - Admin marks a reservation picked up
Preconditions: Reservation is Ready; a copy is available
Steps: Admin -> Reservations (Active tab); click Picked up
Expected result: Toast "Reservation picked up and borrowing started."; reservation
becomes Fulfilled; a loan is created with today's date and a due date
14 days out; copy becomes Borrowed; borrower is notified
Priority: High
Result: [ ] Pass [ ] Fail

TC-RES-09 - Pickup only from Ready
Preconditions: Reservation still In queue (pending)
Steps: Use the pickup URL directly or inspect the row
Expected result: Error "Only ready reservations can be picked up."; reservation and
loans are unchanged
Priority: High
Result: [ ] Pass [ ] Fail

TC-RES-10 - Admin rejects a reservation
Preconditions: Active reservation
Steps: Admin -> Reservations (Active tab); click Reject
Expected result: Toast "Reservation rejected."; status Rejected and the row moves to
the History tab; borrower is notified
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-RES-11 - Cancel own reservation
Preconditions: Borrower has an active reservation
Steps: Cancel it from My Reservations
Expected result: Toast "Reservation cancelled."; status Cancelled
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-RES-12 - Cannot cancel another's reservation
Preconditions: Another borrower has a reservation
Steps: Use its cancel URL while signed in as a different borrower
Expected result: 403 Forbidden; reservation unchanged
Priority: High
Result: [ ] Pass [ ] Fail

TC-RES-13 - Expire stale reservations
Preconditions: Ready reservation with expires_at in the past
Steps: Run php artisan library:expire-reservations
Expected result: Reservation becomes Expired; no notification is sent; the next queued
reservation is not promoted automatically
Priority: Medium
Result: [ ] Pass [ ] Fail

12. FINES (FINE)

---

TC-FINE-01 - Automatic fine on late return
Preconditions: Loan 6 days overdue; PHP 5/day; grace 0
Steps: Return the book
Expected result: A PHP 30.00 unpaid fine is created for the borrower
Priority: High
Result: [ ] Pass [ ] Fail

TC-FINE-02 - Grace period is respected
Preconditions: Grace set to 2 days; return 3 days late
Steps: Return the book
Expected result: Fine amount covers 1 chargeable day (PHP 5.00), not 3; the record
still shows 3 days late
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-FINE-03 - Admin tabs and summary
Preconditions: Unpaid, paid, and waived fines exist
Steps: Open Admin -> Fines; switch tabs
Expected result: Unpaid, Paid, and Waived tabs show correct records; unpaid total,
paid total, and unpaid count match
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-FINE-04 - Record a payment
Preconditions: Unpaid fine exists
Steps: Admin -> Fines -> Pay; confirm
Expected result: Toast Payment of PHP 30.00 recorded.; status Paid; paid date set
Priority: High
Result: [ ] Pass [ ] Fail

TC-FINE-05 - Waive a fine
Preconditions: Unpaid fine exists
Steps: Admin -> Fines -> Waive; confirm
Expected result: Toast "Fine waived."; status Waived
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-FINE-06 - Only unpaid fines can be settled
Preconditions: Fine already paid or waived
Steps: Try Pay and Waive again
Expected result: Error toast "Only unpaid fines can be recorded as paid." or "Only
unpaid fines can be waived."; status unchanged
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-FINE-07 - Search fines
Preconditions: Admin signed in
Steps: Search by borrower name
Expected result: Only that borrower's fines appear; the selected tab stays active
Priority: Low
Result: [ ] Pass [ ] Fail

TC-FINE-08 - Borrower sees fine history
Preconditions: Borrower has fines
Steps: Open My Fines
Expected result: Outstanding balance and total paid are correct; history shows book,
amount, days late, status, and dates
Priority: Medium
Result: [ ] Pass [ ] Fail

13. REPORTS (REP)

---

TC-REP-01 - Summary totals
Preconditions: Admin signed in
Steps: Open Admin -> Reports
Expected result: Titles, copies, available, borrowed, borrowers, transactions,
returned, overdue, and fine totals are correct
Priority: High
Result: [ ] Pass [ ] Fail

TC-REP-02 - Inventory report
Preconditions: Admin signed in
Steps: View the inventory table
Expected result: Each category shows its title count, copy count, and available count
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-REP-03 - Most borrowed report
Preconditions: Admin signed in
Steps: View the most-borrowed list
Expected result: Up to 10 titles are ordered by borrow count
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-REP-04 - Overdue report
Preconditions: Overdue loans exist
Steps: View the overdue list
Expected result: Up to 20 loans show borrower, membership code, book, due date, and
days late
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-REP-05 - Borrower activity report
Preconditions: Admin signed in
Steps: View the borrower activity list
Expected result: Up to 10 borrowers show total, active, and overdue loan counts
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-REP-06 - CSV downloads
Preconditions: Admin signed in
Steps: Click Export CSV and each section's CSV button
Expected result: Files download as libracore-<type>-YYYY-MM-DD.csv for inventory,
popular, overdue, borrowers, and borrowings
Priority: High
Result: [ ] Pass [ ] Fail

TC-REP-07 - CSV opens correctly
Preconditions: A downloaded CSV
Steps: Open it in Excel or a spreadsheet app
Expected result: UTF-8 characters render correctly (no garbled accents); headers and
rows match the report section
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-REP-08 - Print / PDF
Preconditions: Admin signed in
Steps: Click Print / PDF, then choose a printer or Save as PDF
Expected result: The browser print dialog opens for the Reports page; the report
tables are readable in the preview and the PDF saves successfully
Priority: Low
Result: [ ] Pass [ ] Fail

14. LIBRARY SETTINGS (SET)

---

TC-SET-01 - View current settings
Preconditions: Admin signed in
Steps: Open Admin -> Library Settings
Expected result: Shows borrowing limit 5, loan period 14 days, 1 renewal, PHP
5.00/day, 0 grace days by default
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-SET-02 - Update settings
Preconditions: Admin signed in
Steps: Change values and save
Expected result: Toast "Library settings saved."; new values persist after refresh
Priority: High
Result: [ ] Pass [ ] Fail

TC-SET-03 - Settings validation
Preconditions: Admin signed in
Steps: Try limit 51, period 366, renewals 11, fine 1001, grace 31
Expected result: Validation errors appear; nothing is saved
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-SET-04 - New period applies to loans
Preconditions: Period changed to 7 days
Steps: Approve a new borrowing request
Expected result: Due date = today + 7 days
Priority: High
Result: [ ] Pass [ ] Fail

TC-SET-05 - New fine rules apply
Preconditions: Fine changed to PHP 10/day, grace 1
Steps: Return a loan 3 days late
Expected result: Fine covers 2 chargeable days = PHP 20.00
Priority: High
Result: [ ] Pass [ ] Fail

TC-SET-06 - Sidebar label
Preconditions: Admin signed in
Steps: Check the System group in the sidebar
Expected result: The item is labelled Library Settings and opens the settings page
Priority: Low
Result: [ ] Pass [ ] Fail

15. BORROWER CATALOG (CATALOG)

---

TC-CATALOG-01 - Browse the catalog
Preconditions: Borrower signed in
Steps: Open Browse Books
Expected result: Books show with covers, title, author, and availability; 12 per page
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CATALOG-02 - Search
Preconditions: Borrower signed in
Steps: Type a title, author, or ISBN
Expected result: Matching books appear after typing (debounced); query persists
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CATALOG-03 - Category filter
Preconditions: Borrower signed in
Steps: Choose a category; click Search
Expected result: Only that category's books are listed
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CATALOG-04 - Availability filter
Preconditions: Borrower signed in
Steps: Choose Available or Unavailable; Search
Expected result: Only books with or without available copies are listed
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CATALOG-05 - Sort
Preconditions: Borrower signed in
Steps: Sort by Title A-Z and Newest first; Search
Expected result: Order updates correctly
Priority: Low
Result: [ ] Pass [ ] Fail

TC-CATALOG-06 - Grid and list toggle
Preconditions: Borrower signed in
Steps: Switch between grid and list; reload
Expected result: Grid shows cards; list shows a table with cover, ISBN, category,
copies, and available; the choice is remembered
Priority: Low
Result: [ ] Pass [ ] Fail

TC-CATALOG-07 - Book detail
Preconditions: Borrower signed in
Steps: Open a book
Expected result: Shows cover, metadata, available copy count, and queue length
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CATALOG-08 - Actions reflect state
Preconditions: Borrower signed in
Steps: Open available and unavailable books
Expected result: Available shows Borrow; unavailable shows Reserve; existing
requests/reservations show their status instead of a button
Priority: High
Result: [ ] Pass [ ] Fail

TC-CATALOG-09 - Clear filters
Preconditions: Filters applied
Steps: Click Reset / Clear filters
Expected result: Search, category, availability, and sort return to defaults and the
full list reappears
Priority: Low
Result: [ ] Pass [ ] Fail

TC-CATALOG-10 - Empty state
Preconditions: Borrower signed in
Steps: Search for text that matches nothing
Expected result: A friendly "no books match your search" message appears
Priority: Low
Result: [ ] Pass [ ] Fail

16. BORROWER LOANS (LOAN)

---

TC-LOAN-01 - Loan tabs and counts
Preconditions: Borrower with loans
Steps: Open My Borrowings
Expected result: Borrowed, Requests, and History tabs show correct records and counts
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-LOAN-02 - Cancel a pending request
Preconditions: Pending request exists
Steps: Cancel it from My Borrowings
Expected result: Toast "Borrowing request cancelled."; moves to History
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-LOAN-03 - Renewal button visibility
Preconditions: Active loan, no pending renewal, under limit
Steps: Open My Borrowings
Expected result: Renew button is available only when renewal is allowed
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-LOAN-04 - History details
Preconditions: Returned/rejected/cancelled loans exist
Steps: Open History
Expected result: Status, dates, and rejection reason are shown
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-LOAN-05 - Overdue display
Preconditions: Loan past due date
Steps: Open My Borrowings
Expected result: Overdue badge and days late are shown
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-LOAN-06 - Copy and fine details
Preconditions: Active loan with a fine
Steps: View the loan card
Expected result: The assigned copy code is shown, along with the linked fine amount
and status when one exists
Priority: Low
Result: [ ] Pass [ ] Fail

17. NOTIFICATIONS (NOTIF)

---

TC-NOTIF-01 - Unread badge
Preconditions: Unread notifications exist
Steps: Check the bell in the top bar
Expected result: Badge shows the correct unread count; more than 9 shows "9+"
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-NOTIF-02 - Notification list
Preconditions: Notifications exist
Steps: Open Notifications
Expected result: Newest first, 15 per page, with title, message, timestamp, and a
"New" marker for unread entries
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-NOTIF-03 - Mark all read
Preconditions: Unread notifications exist
Steps: Click Mark all as read
Expected result: Toast "All notifications marked as read."; bell count becomes 0; the
button disappears when nothing is unread
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-NOTIF-04 - Open a notification
Preconditions: A notification with a link exists
Steps: Click it or its View button
Expected result: It is marked read and the related page opens (for example My
Borrowings, My Fines, or My Reservations)
Priority: Low
Result: [ ] Pass [ ] Fail

TC-NOTIF-05 - Workflow notifications
Preconditions: Perform approvals/returns
Steps: Approve, reject, return, renew, mark ready, and run reminders
Expected result: Borrower receives the matching in-app notification (approved,
declined, returned, renewed, ready, due tomorrow, overdue)
Priority: High
Result: [ ] Pass [ ] Fail

TC-NOTIF-06 - Empty state
Preconditions: An account with no notifications
Steps: Open Notifications
Expected result: "No notifications" empty state appears; the bell has no badge
Priority: Low
Result: [ ] Pass [ ] Fail

18. SCHEDULED COMMANDS (CMD)

---

TC-CMD-01 - Mark overdue loans
Preconditions: An approved loan with due date yesterday
Steps: Run php artisan library:mark-overdue twice
Expected result: Loan becomes Overdue; borrower gets one overdue notification; the
second run reports 0 and creates no duplicates
Priority: High
Result: [ ] Pass [ ] Fail

TC-CMD-02 - Due-tomorrow reminders
Preconditions: A loan due tomorrow and another due later
Steps: Run php artisan library:send-due-reminders
Expected result: Only the loan due tomorrow gets a reminder; running again sends
another reminder (no duplicate guard)
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-CMD-03 - Expire reservations
Preconditions: A ready reservation whose expires_at is in the past
Steps: Run php artisan library:expire-reservations
Expected result: Reservation becomes Expired; no notification is sent; no automatic
queue promotion
Priority: Medium
Result: [ ] Pass [ ] Fail

19. COVERS AND MEDIA (MEDIA)

---

TC-MEDIA-01 - Seeded covers in admin
Preconditions: Fresh seed
Steps: Open Admin -> Books; open a seeded title
Expected result: The 24 seeded covers load in the list, detail page, and copy views
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-MEDIA-02 - Seeded covers for borrowers
Preconditions: Fresh seed; borrower signed in
Steps: Browse the catalog and open a book
Expected result: Covers load in grid and list views and on the book detail page
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-MEDIA-03 - Upload or replace a cover
Preconditions: Admin signed in
Steps: Edit a book; upload a valid image; save
Expected result: The new cover replaces the old one in admin and borrower views
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-MEDIA-04 - Placeholder for missing cover
Preconditions: Admin signed in
Steps: Create a book without a cover
Expected result: A gradient placeholder with a book icon and the title appears instead
of a broken image
Priority: Low
Result: [ ] Pass [ ] Fail

TC-MEDIA-05 - Covers survive a reseed
Preconditions: Seeded database
Steps: Run php artisan migrate:fresh --seed, then reload the pages
Expected result: All 24 demo covers still display; no broken images
Priority: Medium
Result: [ ] Pass [ ] Fail

20. UI AND FEEDBACK (UI)

---

TC-UI-01 - Mobile navigation
Preconditions: Narrow window or phone
Steps: Toggle the sidebar
Expected result: Sidebar opens and closes; links work; content remains usable
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-UI-02 - Table overflow
Preconditions: Narrow window
Steps: Open a page with a wide table
Expected result: Table scrolls horizontally; the page does not break
Priority: Low
Result: [ ] Pass [ ] Fail

TC-UI-03 - Success and error toasts
Preconditions: Signed in
Steps: Perform a successful action and a blocked action
Expected result: Green success and red error toasts appear and dismiss automatically
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-UI-04 - Confirmation dialogs
Preconditions: Signed in
Steps: Trigger a destructive action (delete, reject, return, pay, waive)
Expected result: A confirmation dialog explains the action; Cancel leaves everything
unchanged
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-UI-05 - Empty states
Preconditions: Remove/filter out records
Steps: Open an empty list
Expected result: A friendly empty-state message is shown instead of a blank table
Priority: Low
Result: [ ] Pass [ ] Fail

TC-UI-06 - Inline validation
Preconditions: Any form
Steps: Submit invalid values
Expected result: Errors appear under the correct fields; the form does not submit
Priority: Medium
Result: [ ] Pass [ ] Fail

TC-UI-07 - Header identity
Preconditions: Signed in
Steps: Check the top bar
Expected result: Role badge shows Administrator or Borrower; the bell is visible; the
profile menu opens
Priority: Low
Result: [ ] Pass [ ] Fail

SIGN-OFF
--------

Tester: ______________________
Date: ______________________
Build / commit: ______________________
Cases passed: ______________________
Cases failed: ______________________
Notes: ______________________
