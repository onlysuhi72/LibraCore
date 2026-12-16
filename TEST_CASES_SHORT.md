LIBRACORE - SHORT TEST CHECKLIST
================================

The essential cases to run before the demo. These cover every major feature.
The full checklist (153 cases) is in TEST_CASES.md.

HOW TO USE

- Mark Pass or Fail for each case.
- Use two browsers: one signed in as admin, one as a borrower.
- All demo accounts use the password: password.

RUN
composer run dev
http://localhost:8000

RESET DATA (optional)
php artisan migrate:fresh --seed

DEMO ACCOUNTS
Admin: admin@libracore.test - staff account
Borrower: maria@libracore.test - active loan due in 10 days
Borrower: juan@libracore.test - overdue loan with unpaid fine
Borrower: ana@libracore.test - returned loan with paid fine; queued reservation
Borrower: carlos@libracore.test - pending borrowing request
Borrower: liza@libracore.test - pending request; first in reservation queue
Borrower: rosa@libracore.test - two active loans: Project Hail Mary due tomorrow;
Deep Work has a pending renewal
Borrower: marco@libracore.test - overdue loan with unpaid fine
Borrower: grace@libracore.test - reservation ready for pickup
Borrower: ben@libracore.test - queued reservation and rejected request

1. SIGN IN AND ACCESS

---

TC-AUTH-02 - Register a new borrower
Do: Open /register, fill in a new email, and submit.
Expect: Sent to login with "Your account has been created successfully. Please
sign in to continue." You are not signed in.
Result: [] Pass [ ] Fail

TC-AUTH-04 - Admin login
Do: Log in as admin@libracore.test.
Expect: Admin dashboard and admin sidebar; welcome toast greets you by name.
Result: [] Pass [ ] Fail

TC-AUTH-05 - Borrower login
Do: Log in as maria@libracore.test.
Expect: Borrower dashboard and borrower sidebar; welcome toast greets you by name.
Result: [] Pass [ ] Fail

TC-AUTH-08 - Logout
Do: Click Logout.
Expect: Sent to the landing page; protected pages redirect to login.
Result: [] Pass [ ] Fail

TC-AUTH-09 - Sign in starts a fresh session
Do: While signed in, open / and click Sign in.
Expect: Old session is cleared; the login form appears.
Result: [] Pass [ ] Fail

TC-AUTH-10 - Deactivated account is blocked
Before: As admin, open Borrowers and deactivate ben@libracore.test.
Do: Sign out, then try to log in as ben@libracore.test.
Expect: Bounced back to login with "Your account has been deactivated. Please
contact the library." Reactivate ben afterwards.
Result: [] Pass [ ] Fail

TC-AUTH-15/16 - Forgot and reset password
Do: Request a reset link for a registered email; open it and set a new password.
Expect: The forgot-password page shows a success card like email verification;
the reset email matches the OTP email design; reset page has the same large
LibraCore logo as login/signup; forgot/reset pages show the Magellan logo for
the current theme; the new password works.
Result: [] Pass [ ] Fail

TC-RBAC-02/03 - Borrowers cannot reach admin pages
Do: As maria, open /admin, /admin/books, /admin/reports, and /admin/settings.
Expect: Each page returns 403 Forbidden.
Result: [] Pass [ ] Fail

2. DASHBOARDS

---

TC-ADASH-01/04 - Admin dashboard
Do: As admin, open /admin.
Expect: The 8 stat cards are correct; up to 5 pending requests and 5 overdue
loans are listed; the 6-month chart and 8 recent activities appear.
Result: [] Pass [ ] Fail

3. BOOKS, COPIES, CATEGORIES

---

TC-BOOK-01/03 - Add a book with a cover
Do: Admin > Books > Add book; fill title, unique ISBN, author; upload a JPG/PNG
cover; save.
Expect: Toast shows "<book title> was added to the catalog."; the cover loads
here and in the borrower catalog.
Result: [] Pass [ ] Fail

TC-COPY-01 - Add a physical copy
Do: Open the book; add a copy with a unique code, shelf, and Available status.
Expect: "Copy CP-XXXX added."; the copy appears in the list.
Result: [] Pass [ ] Fail

TC-BOOK-06 - Delete is blocked by active loans
Do: Open a book that has an active loan (for example, The Midnight Library
while maria's loan is still open); try to delete it; confirm.
Expect: "This book still has pending or active loans and cannot be deleted.";
the book remains.
Result: [ ] Pass [] Fail

TC-CAT-02 - Create a category
Do: Admin > Categories; add "Science Fiction".
Expect: "Category "Science Fiction" added."; it appears in the list.
Result: [] Pass [ ] Fail

4. BORROWING

---

TC-BORROW-01 - Request an available book
Do: As ana, open any book that shows Available and click Borrow.
Expect: "Your request for "Title" has been submitted."; it shows as Pending
in My Borrowings.
Result: [] Pass [ ] Fail

TC-BORROW-04 - Unpaid fines block borrowing
Do: As juan (unpaid fine), request a book.
Expect: "Please settle your outstanding fines before borrowing."; no request
is created.
Result: [] Pass [ ] Fail

TC-BORROW-06 - Approve a request
Do: As admin, Borrowing > Pending > Approve carlos's request.
Expect: "Borrowing request approved."; status Borrowed; a copy is assigned;
due date is 14 days out; borrower is notified.
Result: [] Pass [ ] Fail

TC-BORROW-08 - Reject a request
Do: As admin, Borrowing > Pending > Reject liza's request with a reason.
Expect: "Borrowing request rejected."; status Rejected; the reason appears in
History; borrower is notified.
Result: [] Pass [ ] Fail

TC-BORROW-09 - Return on time
Do: As admin, Borrowing > Borrowed > Return maria's loan.
Expect: "Book return processed."; status Returned; copy becomes Available;
no fine is created.
Result: [] Pass [ ] Fail

TC-BORROW-10 - Return an overdue loan
Do: As admin, return juan's overdue loan (Sapiens).
Expect: "Book return processed."; status Returned; his existing unpaid fine
(PHP 75.00) is still attached and the borrower notification mentions
the fine.
Result: [] Pass [ ] Fail

TC-BORROW-13/14 - Request and approve a renewal
Do: As rosa, request a renewal on her Project Hail Mary loan (Deep Work
already has a pending renewal). As admin, Borrowing >
Renewals > Approve.
Expect: "Renewal request submitted for approval." then "Renewal approved.";
due date moves 14 days forward; renewal count increases; borrower is
notified.
Result: [] Pass [ ] Fail

5. RESERVATIONS

---

TC-RES-01 - Join the reservation queue
Do: As carlos (after his request is approved), open The Silent Patient (no
available copies); click Reserve.
Expect: "You joined the reservation queue for "The Silent Patient"."; it
shows as In queue with a queue position.
Result: [] Pass [ ] Fail

TC-RES-07 - Admin marks a reservation ready
Do: As admin, Reservations > Active > Mark ready on liza's queued
reservation.
Expect: "Reservation marked as ready for pickup."; status Ready; expires in
3 days; liza is notified.
Result: [] Pass [ ] Fail

TC-RES-08 - Reservation pickup starts a loan
Do: As admin, Reservations > Active > Picked up on grace's ready reservation.
Expect: "Reservation picked up and borrowing started."; reservation becomes
Fulfilled; a loan is created due in 14 days; the copy becomes Borrowed.
Result: [] Pass [ ] Fail

6. FINES

---

TC-FINE-04 - Record a payment
Do: As admin, Fines > Unpaid > Pay on juan's fine; confirm.
Expect: "Payment of PHP 75.00 recorded."; status Paid; paid date set.
Result: [] Pass [ ] Fail

TC-FINE-05 - Waive a fine
Do: As admin, Fines > Unpaid > Waive marco's fine; confirm.
Expect: "Fine waived."; status Waived.
Result: [] Pass [ ] Fail

7. REPORTS

---

TC-REP-01/06 - Report totals and CSV export
Do: As admin, open Reports; check the totals and the five tables (Inventory by
category, Most borrowed books, Overdue books, Borrower activity, Full
borrowing report); click Export CSV in the header and the CSV button on
each card.
Expect: Totals are correct; every table loads; each CSV button downloads a
libracore-<type>-YYYY-MM-DD.csv file.
Result: [] Pass [ ] Fail

TC-REP-08 - Print / PDF
Do: Click Print / PDF, then choose Save as PDF.
Expect: The browser print dialog opens; the report tables are readable; the
PDF saves.
Result: [] Pass [ ] Fail

8. LIBRARY SETTINGS

---

TC-SET-02/04 - Settings apply to new loans
Do: As admin, Library Settings; set the loan period to 7 days; save; approve
ben's pending request (reactivate ben first if needed).
Expect: "Library settings saved."; the new loan is due in 7 days.
Result: [] Pass [ ] Fail

9. BORROWER CATALOG

---

TC-CATALOG-01 - Browse the catalog
Do: As a borrower, open Browse Books.
Expect: Covers, titles, authors, and availability load; 12 books per page.
Result: [] Pass [ ] Fail

TC-CATALOG-06 - Grid and list view
Do: Switch between grid and list; reload the page.
Expect: Grid shows cards; list shows a table with cover, ISBN, category,
copies, and available; your choice is remembered.
Result: [] Pass [ ] Fail

TC-CATALOG-08 - Actions match availability
Do: Open an available book and an unavailable book.
Expect: Available shows Borrow; unavailable shows Reserve; an existing
request or reservation shows its status instead of a button.
Result: [] Pass [ ] Fail

10. MY BORROWINGS AND NOTIFICATIONS

---

TC-LOAN-01 - Borrower loan tabs
Do: As rosa, open My Borrowings.
Expect: Borrowed, Requests, and History tabs show the correct records and
counts.
Result: [] Pass [ ] Fail

TC-NOTIF-01/03 - Notifications
Do: After an approval, return, or ready action, sign in as that borrower
(for example, carlos). Check the bell in the top bar; open Notifications;
click Mark all as read.
Expect: Badge shows the unread count; the list is newest first; after marking
all read, the toast appears and the badge is cleared.
Result: [] Pass [ ] Fail

11. THEME AND LANDING PAGE

---

TC-UI-08 - Light/dark mode and logos
Do: Use the theme toggle on the landing page, login/signup, and the app; switch
modes and reload.
Expect: Light mode is the default; dark mode uses warm charcoal; the selection
persists; Magellan logos switch between regular and white versions on landing
and auth pages.
Result: [] Pass [ ] Fail

TC-LAND-01 - Landing page appearance
Do: Check the landing page in both modes, including the hero, role cards, final
callout, footer, and navbar hover.
Expect: Hero has no dotted background; librarian and borrower cards match; the
final callout matches their card style; dark-mode navbar hover only lightens
the text; the page looks close to the former 110% browser zoom at 100%.
Result: [] Pass [ ] Fail

SIGN-OFF
--------

Tester: ______________________
Date: ______________________
Build / commit: ______________________
Cases passed: ______________________
Cases failed: ______________________
Notes: ______________________
