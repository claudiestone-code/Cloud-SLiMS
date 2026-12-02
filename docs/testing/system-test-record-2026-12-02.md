# System test record: 2 December 2026

**Result:** 24 passed, 3 failed, 2 partial, 2 blocked out of 31 cases (Final Draft, Appendix A). Regression check REG-01 passed.

## Run details

| Item | Value |
| --- | --- |
| Revision tested | Branch `design-revisions`, commit `6002663b5b64e3eb16a087a405b3af8a9915c480` ("UI revisions"), exported with `git archive` |
| Date and time | 2 December 2026, 2026-12-02 15:27:08 UTC to 2026-12-02 15:28:30 UTC (22:27 to 22:28 WIB) |
| Tester | Automated run with the scripts in this folder, executed by Claude (AI assistant) at the team's request. Team reviewer: ____________________ |
| Environment | Ubuntu 24.04, Apache 2.4.58 with PHP 8.3.6 (mod_php), MariaDB 10.11.14, Chromium (Playwright) for browser cases. Deployed the way the Dockerfile does it: `composer install --no-dev`, installer folder removed, production mode, random first-start admin password, `files/backup` closed with `Require all denied`. |
| Difference from Docker | The Docker image could not be built in the test environment (no access to the Debian package mirror). The image uses PHP 8.3.13, Apache 2.4.62 and `mariadb:lts`; the application code, database scripts and settings are the same. |
| Database | New database from `install/senayan.sql` and `install/sampledata.sql` (as the Docker database container does), then the test data in `fixtures.sh`. |
| Test data | Fictional people only (NFR8): students 1740838 Siti Rahma and 1740839 Budi Santoso (active), 1740840 Dewi Lestari (expired), 1740841 Andi Pratama (pending); staff `admin` (Administrator) and `rina` (Librarian group: catalog, circulation, members, reports, no System). Member type Standard: 2 loans, 7 days, fine Rp 1,000 per late day, 2 reservations. One public PDF attachment on title 8. |
| Restore target (TC-23) | A second, separate copy of the same revision with its own empty database. |

## Summary

| ID | Requirement | Scenario | Outcome |
| --- | --- | --- | --- |
| TC-01 | FR5 | Valid staff sign-in | **Pass** |
| TC-02 | FR5, NFR1 | Wrong password and unknown username | **Pass** |
| TC-03 | NFR1 | Repeated failed sign-in | **Pass** |
| TC-04 | FR12 | Approved member sign-in | **Pass** |
| TC-05 | FR2 | Search known title and author | **Pass** |
| TC-06 | FR2 | Search known ISBN and copy barcode | **Fail** |
| TC-07 | FR3 | Reject empty title, then save valid title | **Pass** |
| TC-08 | FR3, NFR4 | Create copy, then reuse its barcode | **Pass** |
| TC-09 | FR4 | Create member and find by ID | **Pass** |
| TC-10 | FR6 | Checkout with eligible member and available copy | **Pass** |
| TC-11 | FR6 | Enter unknown member ID | **Pass** |
| TC-12 | FR6 | Try expired or pending member | **Pass** |
| TC-13 | FR6 | Try copy on loan to another member | **Pass** |
| TC-14 | FR6 | Try checkout beyond the loan limit | **Pass** |
| TC-15 | FR6, NFR4 | Scan unknown barcode | **Pass** |
| TC-16 | FR9 | Enter member and copy codes manually | **Pass** |
| TC-17 | FR6 | Abandon session and verify save on finish | **Pass** |
| TC-18 | FR7 | Return a non-overdue copy | **Pass** |
| TC-19 | FR7 | Return overdue copy with a configured fine | **Pass** |
| TC-20 | FR8, FR12 | Review current and past loans | **Pass** |
| TC-21 | FR13, FR6 | Check approved reservation limits | **Pass** |
| TC-22 | FR10, NFR3 | Run authorised database export | **Pass** |
| TC-23 | FR10, FR11 | Restore database and files to isolated environment | **Pass** |
| TC-24 | FR11, FR1 | Compare opening dataset counts against source | **Blocked** |
| TC-25 | FR5, NFR1 | Check staff and signed-out access restrictions | **Pass** |
| TC-26 | NFR1 | Check staging HTTPS and session settings | **Blocked** |
| TC-27 | NFR1 | Check installer is disabled after deployment | **Pass** |
| TC-28 | NFR2 | Review database isolation and account grants | **Fail** |
| TC-29 | NFR4 | Check school workstation and USB scanner | **Partial** |
| TC-30 | NFR5 | Check supported desktop and phone browsers | **Partial** |
| TC-31 | NFR8, NFR10 | Review public-facing patron data | **Fail** |
| REG-01 | FR5 | Back button after sign-in, then log out (regression for D-44) | **Pass** |

## Execution sheet

Each case lists the steps, the expected and actual result, the outcome and the evidence collected (HTTP responses, database queries, screenshots in `evidence/`).

### TC-01: Valid staff sign-in

- **Requirement:** FR5
- **Executed:** 2026-12-02 15:27:08 (UTC; WIB is UTC+7)
- **Steps:** (1) Open the sign-in page; (2) Enter staff username admin and the first-start password; (3) Select Sign in
- **Expected:** Staff dashboard opens.
- **Actual:** Redirected to /admin/index.php; dashboard shows the signed-in Administrator.
- **Outcome:** **Pass**
- **Evidence:**
  - `POST /index.php?p=signin (admin) -> /admin/index.php HTTP 200`

### TC-02: Wrong password and unknown username

- **Requirement:** FR5, NFR1
- **Executed:** 2026-12-02 15:27:08 (UTC; WIB is UTC+7)
- **Steps:** (1) Sign in as admin with a wrong password; (2) Sign in as nosuchuser; (3) Open /admin/index.php in the same browser
- **Expected:** Generic error and no authenticated session.
- **Actual:** Both attempts show the same message: "Unable to log in Invalid member ID, staff username, or password. Please try again.". The admin area then refuses the session.
- **Outcome:** **Pass**
- **Evidence:**
  - `wrong password -> /?p=login: Unable to log in Invalid member ID, staff username, or password. Please try again.`
  - `unknown username -> /?p=login: Unable to log in Invalid member ID, staff username, or password. Please try again.`
  - `GET /admin/index.php with that session -> You are not authorized to view this section`

### TC-03: Repeated failed sign-in

- **Requirement:** NFR1
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Enter a wrong password for rina 5 times; (2) Enter the correct password; (3) Remove the lock (handover note) and sign in again
- **Expected:** Configured rate limit applies and clears as documented.
- **Actual:** After 5 wrong passwords the correct password was refused with "Unable to log in Too many failed attempts. Please try again in 15 minute(s).". The account was locked after 5 failed attempts. After the documented reset the librarian signed in.
- **Outcome:** **Pass**
- **Note:** Limit: 5 failures per account or 20 per address in 15 minutes; lock lasts 15 minutes (lib/Auth/LoginThrottle.php).
- **Evidence:**
  - `6th attempt (correct password): Unable to log in Too many failed attempts. Please try again in 15 minute(s).`
  - `after reset -> /admin/index.php`
  - `login_throttle: account row locked after 5 attempts (message states 15 minutes)`

### TC-04: Approved member sign-in

- **Requirement:** FR12
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Sign in with member ID 1740838; (2) Check the member area; (3) Open /admin/index.php
- **Expected:** Member sees their own records. Administration remains restricted.
- **Actual:** Member area opened for Siti Rahma (/?p=member). Opening /admin/index.php with the member session: "You are not authorized to view this section".
- **Outcome:** **Pass**
- **Note:** Whether students may sign in is a school decision (TEAM INPUT U2).
- **Evidence:**
  - `POST signin 1740838 -> /?p=member`
  - `GET /admin/index.php -> You are not authorized to view this section`

### TC-05: Search known title and author

- **Requirement:** FR2
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Search the public catalog for Cathedral; (2) Search for the author Raymond
- **Expected:** Matching books and availability appear.
- **Actual:** Title word "Cathedral": found. Author "Raymond": found. Availability shown: Available.
- **Outcome:** **Pass**
- **Evidence:**
  - `GET /index.php?search=search&keywords=Cathedral`
  - `GET /index.php?search=search&keywords=Raymond`

### TC-06: Search known ISBN and copy barcode

- **Requirement:** FR2
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Search ISBN 0-596-00108-8 with and without dashes, in the search box and the advanced ISBN field; (2) Search copy barcode B00007; (3) Repeat in staff Bibliography search (field ISBN) and the staff copy list
- **Expected:** Correct title and copy appear.
- **Actual:** Public catalog: keywords=0-596-00108-8 (as printed): not found (0 results); keywords=0596001088 (no dashes): not found (0 results); advanced isbn=0-596-00108-8: found (1 results); advanced isbn=0596001088: not found (0 results); copy barcode B00007: not found. Staff side: staff Bibliography search ISBN 0-596-00108-8: 0 found; staff Bibliography search ISBN 0596001088: 0 found; staff copy list barcode B00007: 0 found. Search index holds 0 of 15 titles.
- **Outcome:** **Fail**
- **Note:** Defect D-45 (public ISBN search). The sample titles are also missing from the search index on a new install (D-50); see the index re-check in the run notes.
- **Evidence:**
  - `keywords=0-596-00108-8 (as printed) -> not found (0 results)`
  - `keywords=0596001088 (no dashes) -> not found (0 results)`
  - `advanced isbn=0-596-00108-8 -> found (1 results)`
  - `advanced isbn=0596001088 -> not found (0 results)`
  - `public keywords=B00007 -> not found`
  - `staff Bibliography search ISBN 0-596-00108-8: 0 found`
  - `staff Bibliography search ISBN 0596001088: 0 found`
  - `staff copy list barcode B00007: 0 found`
  - `search_biblio rows 0 / biblio rows 15`

### TC-07: Reject empty title, then save valid title

- **Requirement:** FR3
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Open Bibliography > Add book; (2) Save with an empty title; (3) Save Negeri 5 Menara with author, ISBN, publisher, year; (4) Search the catalog
- **Expected:** Validation rejects empty title. Valid title saves and opens.
- **Actual:** Empty title: "Title is required.", titles 15 -> 15. Valid title saved as biblio_id 16 and found by catalog search: True.
- **Outcome:** **Pass**
- **Evidence:**
  - `empty title -> Title is required.`
  - `biblio count 15 -> 15`
  - `saved biblio_id 16`
  - `GET /index.php?search=search&keywords=Menara -> listed`

### TC-08: Create copy, then reuse its barcode

- **Requirement:** FR3, NFR4
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Open Add physical copy for the new book; (2) Save with the suggested barcode, shelf A-04, condition Good; (3) Try to save another copy with the same barcode
- **Expected:** First copy saves. Duplicate is rejected.
- **Actual:** Copy saved: B00011 / A-04 / Good. Second copy with B00011: "Barcode B00011 is already used by another copy. Each copy needs its own barcode."; copies with that barcode: 1.
- **Outcome:** **Pass**
- **Evidence:**
  - `item row: B00011	A-04	Good`
  - `duplicate -> Barcode B00011 is already used by another copy. Each copy needs its own barcode.`
  - `COUNT(item_code=B00011) = 1`

### TC-09: Create member and find by ID

- **Requirement:** FR4
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Members > Add new member: 1740850 Rizky Ananda; (2) Search Members for 1740850; (3) Circulation: start a transaction for 1740850
- **Expected:** Record is findable in Membership and Circulation.
- **Actual:** Save: "New Member Data Successfully Saved". Membership search 1740850: found. Circulation start 1740850: loan screen for Rizky Ananda.
- **Outcome:** **Pass**
- **Evidence:**
  - `POST membership/index.php -> New Member Data Successfully Saved`
  - `membership search -> Rizky Ananda listed`
  - `circulation start -> member found`

### TC-10: Checkout with eligible member and available copy

- **Requirement:** FR6
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Circulation: start transaction for 1740838; (2) Scan copy B00001; (3) Finish transaction
- **Expected:** One loan and due date are recorded.
- **Actual:** Loan rows for 1740838: B00001 / 2026-12-02 / 2026-12-09 / 1 / 0. Expected due date 2026-12-09. Public book page shows the copy on loan: True.
- **Outcome:** **Pass**
- **Evidence:**
  - `loan: B00001	2026-12-02	2026-12-09	1	0`
  - `show_detail id=8 -> On loan shown`

### TC-11: Enter unknown member ID

- **Requirement:** FR6
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Circulation: start a transaction for member ID 9999999
- **Expected:** No loan screen or recorded loan.
- **Actual:** "Member ID 9999999 not valid (unregistered in database)"; loan rows 1 -> 1.
- **Outcome:** **Pass**
- **Evidence:**
  - `start 9999999 -> Member ID 9999999 not valid (unregistered in database)`
  - `COUNT(loan) 1 -> 1`

### TC-12: Try expired or pending member

- **Requirement:** FR6
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Start a transaction for expired member 1740840 and scan B00003; (2) Repeat for pending member 1740841
- **Expected:** Checkout is blocked.
- **Actual:** Expired 1740840: "Loan NOT PERMITTED! Membership already EXPIRED!". Pending 1740841: "Loan NOT PERMITTED! Membership under PENDING State!". Loan rows 1 -> 1.
- **Outcome:** **Pass**
- **Evidence:**
  - `expired -> Loan NOT PERMITTED! Membership already EXPIRED!`
  - `pending start -> Circulation Remember to click Finish Transaction once all loans/returns are complete. Unsaved data will not be saved if the session ends. Finish Transaction (Es`
  - `pending scan -> Loan NOT PERMITTED! Membership under PENDING State!`
  - `COUNT(loan) 1 -> 1`

### TC-13: Try copy on loan to another member

- **Requirement:** FR6
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Start a transaction for 1740839; (2) Scan B00001 (on loan to 1740838)
- **Expected:** Copy rejected. Existing loan is unchanged.
- **Actual:** "This Item is currently not available"; open loan of B00001 still belongs to 1740838.
- **Outcome:** **Pass**
- **Evidence:**
  - `scan B00001 for 1740839 -> This Item is currently not available`
  - `open loan owner: 1740838`

### TC-14: Try checkout beyond the loan limit

- **Requirement:** FR6
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Start a transaction for 1740838 (already holds 1 loan); (2) Scan B00002; (3) Scan B00003
- **Expected:** Limit is enforced and no extra loan is created.
- **Actual:** With a limit of 2: second copy accepted, third copy refused with "Loan Limit Reached!". Active loans for 1740838: 2.
- **Outcome:** **Pass**
- **Evidence:**
  - `scan B00003 -> Loan Limit Reached!`
  - `active loans: 2`

### TC-15: Scan unknown barcode

- **Requirement:** FR6, NFR4
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) In the 1740839 transaction from TC-13, scan XX-404
- **Expected:** Clear error and unchanged loan session.
- **Actual:** Scanning XX-404 for 1740839: "This Item is not registered in database". After finishing, loans for 1740839: 0.
- **Outcome:** **Pass**
- **Evidence:**
  - `scan XX-404 -> This Item is not registered in database`
  - `COUNT(loan 1740839) = 0`

### TC-16: Enter member and copy codes manually

- **Requirement:** FR9
- **Executed:** 2026-12-02 15:27:31 (UTC; WIB is UTC+7)
- **Steps:** (1) Circulation: click the member field and type 1740850 slowly, click Start checkout; (2) Type B00005 in the copy field and click the button; (3) Finish; (4) Repeat with expired member 1740840
- **Expected:** Same eligibility checks as scanned input.
- **Actual:** Typed by hand with mouse clicks: member 1740850 opened (true), copy B00005 added (true), loan saved (1 row). Expired member 1740840 typed by hand: blocked with the same "Membership already EXPIRED" check (true); loans for 1740840: 0.
- **Outcome:** **Pass**
- **Evidence:**
  - `manual member + copy -> loan rows 1`
  - `expired member, typed -> blocked (EXPIRED)`
  - `screenshots TC-16-manual-entry.png, TC-16-expired-member-blocked.png`

### TC-17: Abandon session and verify save on finish

- **Requirement:** FR6
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Start a transaction for 1740839 and scan B00004; (2) Log out without Finish; (3) Start again, scan B00004, press Finish twice
- **Expected:** No completed loan before finish. Successful finish creates one record.
- **Actual:** Loan rows for B00004: 0 while scanning, 0 after leaving without Finish, 1 after Finish (pressed twice).
- **Outcome:** **Pass**
- **Evidence:**
  - `COUNT(loan B00004): 0 / 0 / 1`

### TC-18: Return a non-overdue copy

- **Requirement:** FR7
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Circulation > Quick Return: scan B00004; (2) Scan B00004 again
- **Expected:** Loan closes, copy becomes available and no fine applies.
- **Actual:** Return of B00004: is_return=1, return_date=2026-12-02, open loans for the copy=0, fines for 1740839=0. Second return: "This is item already returned or not exists in loan database".
- **Outcome:** **Pass**
- **Evidence:**
  - `quick return -> Item B00004 successfully returned on&nbsp;2026-12-02 Title Pigs at the trough : how corporate greed and political corruption are undermining America Member Name`
  - `loan: ['1', '2026-12-02']`
  - `fines: 0`
  - `repeat return -> This is item already returned or not exists in loan database`

### TC-19: Return overdue copy with a configured fine

- **Requirement:** FR7
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Test set-up: move the loan of B00002 to 10 days ago (due 3 days ago) to simulate time passing; (2) Quick Return B00002
- **Expected:** Loan closes and the fine follows the approved rule.
- **Actual:** Copy B00002 returned 3 days after its due date. Loan closed: True. Fine recorded: 3000 / Overdue fines for item B00002 (rule: Rp 1,000 per day).
- **Outcome:** **Pass**
- **Note:** The fine rule under test (Rp 1,000 per day) is a test setting; the school must approve the real rule.
- **Evidence:**
  - `quick return -> Item B00002 successfully returned on&nbsp;2026-12-02 Title PostgreSQL : a comprehensive guide to building, programming, and administering PostgreSQL databases O`
  - `fines: 3000	Overdue fines for item B00002`

### TC-20: Review current and past loans

- **Requirement:** FR8, FR12
- **Executed:** 2026-12-02 15:27:09 (UTC; WIB is UTC+7)
- **Steps:** (1) Staff: start a transaction for 1740838; (2) Student 1740838: open My loans and loan history; (3) Student 1740839: open the same pages with Siti's ID in the address
- **Expected:** Staff see the chosen member's loans. An approved member sees only their own.
- **Actual:** Staff circulation screen for 1740838 lists B00001: True. Siti sees her current loan: True, her history: True. Budi, requesting Siti's ID in the URL, sees none of Siti's loans: True.
- **Outcome:** **Pass**
- **Evidence:**
  - `staff: circulation start 1740838 lists B00001`
  - `member 1740838 current loan page contains 'Ajax': True`
  - `member 1740838 history contains returned loan: True`
  - `member 1740839 with ?memberID=1740838 -> Siti's data shown: False`

### TC-21: Check approved reservation limits

- **Requirement:** FR13, FR6
- **Executed:** 2026-12-02 15:27:10 (UTC; WIB is UTC+7)
- **Steps:** (1) Student 1740839 adds Ajax to the basket and reserves it; (2) Reserves the same title again; (3) Adds two more titles and reserves them
- **Expected:** An eligible reservation is recorded. Over-limit or conflicting requests are blocked.
- **Actual:** Reserve Ajax: "Ajax : creating Web pages with asynchronous JavaScript and XML reserved successfully" (rows: 1). Same title again: "Ajax : creating Web pages with asynchronous JavaScript and XML already reseved" (rows: 1). Two more titles with a limit of 2: "Reserve limit reached" (rows: 1). Staff reservation page lists the request: True.
- **Outcome:** **Pass**
- **Note:** Whether students may reserve is a school decision (TEAM INPUT U2).
- **Evidence:**
  - `reserve biblio 8 -> Ajax : creating Web pages with asynchronous JavaScript and XML reserved successfully`
  - `again -> Ajax : creating Web pages with asynchronous JavaScript and XML already reseved`
  - `biblio 6 + 15 -> Reserve limit reached`
  - `rows: 1/1/1`
  - `admin Reservations page lists Budi: True`

### TC-22: Run authorised database export

- **Requirement:** FR10, NFR3
- **Executed:** 2026-12-02 15:27:13 (UTC; WIB is UTC+7)
- **Steps:** (1) System > Data & backups > Run backup now (admin); (2) Open the backup file's address directly; (3) Try to start a backup as librarian and signed out
- **Expected:** Dump is produced and only authorised users can access it.
- **Actual:** Backup backup_20261202_222712_390104744f2eb93f4ae2944f.sql.tar.gz (32 KB) created in 3.0 s. Direct download by URL: HTTP 403 (forbidden). Librarian: "You don't have enough privileges to view this section". Signed out: "You are not authorized to view this section".
- **Outcome:** **Pass**
- **Evidence:**
  - `backup file: files/backup/backup_20261202_222712_390104744f2eb93f4ae2944f.sql.tar.gz (33089 bytes)`
  - `GET /files/backup/backup_20261202_222712_390104744f2eb93f4ae2944f.sql.tar.gz -> HTTP 403 (re-checked after the run on the same file)`
  - `librarian POST backup_proc -> You don't have enough privileges to view this section`
  - `anonymous POST backup_proc -> You are not authorized to view this section`

### TC-23: Restore database and files to isolated environment

- **Requirement:** FR10, FR11
- **Executed:** 2026-12-02 15:27:15 (UTC; WIB is UTC+7)
- **Steps:** (1) Extract the SQL file from the backup; (2) Import it into an empty database; (3) Copy the images and repository folders; (4) Start a second copy of the application on the restored data; (5) Compare every table and test sign-in, a loan and an attachment
- **Expected:** Counts and sample relationships match. Sign-in, loans and attachments work.
- **Actual:** Database restored from backup_20261202_222712_390104744f2eb93f4ae2944f.sql.tar.gz into a separate database and a second copy of the application. 62 of 62 tables restored with identical row counts and checksums; images and repository folders copied separately. On the restored copy staff sign-in, Siti's open loan and the PDF attachment (same SHA-256) work.
- **Outcome:** **Pass**
- **Note:** SLiMS backups contain the database only. Files must be copied separately (done by hand in this test). Off-site copy, encryption and schedule: TEAM INPUT U4.
- **Evidence:**
  - `backup: backup_20261202_222712_390104744f2eb93f4ae2944f.sql.tar.gz`
  - `restore into slims_tc_restore: 0.2 s`
  - `tables: 62 source / 62 restored`
  - `tables with different row count or checksum: none (excluded: backup_log and system_log, which record the backup itself after the dump)`
  - `key counts (source = restored): biblio 16, item 11, member 5, open loans 1, fines 1, reserve 1`
  - `restored copy: admin sign-in True, Siti's open loan visible True`
  - `attachment test-guide.pdf via fstream-pdf: HTTP 200, sha256 equal True`

### TC-24: Compare opening dataset counts against source

- **Requirement:** FR11, FR1
- **Executed:** 2026-12-02 15:27:15 (UTC; WIB is UTC+7)
- **Steps:** (1) Run the counts on the imported school data; (2) Compare with the school's source counts; (3) Record and approve differences
- **Expected:** Titles, copies, members and active loans reconcile or differences are approved.
- **Actual:** Not run: no approved school dataset exists yet. Counts in the test build (demo data): titles 16, copies 11, members 5, active loans 1.
- **Outcome:** **Blocked**
- **Note:** Needs the school's recovered or approved records (TEAM INPUT U1).
- **Evidence:**
  - `Reconciliation query prepared: SELECT COUNT(*) FROM biblio / item / member / loan WHERE is_return=0`

### TC-25: Check staff and signed-out access restrictions

- **Requirement:** FR5, NFR1
- **Executed:** 2026-12-02 15:27:15 (UTC; WIB is UTC+7)
- **Steps:** (1) Open an admin page signed out; (2) Open System as librarian rina; (3) Open Members with a student session; (4) Submit an admin form from another website
- **Expected:** Unprivileged users cannot open restricted functions.
- **Actual:** Signed out: "You are not authorized to view this section". Librarian on System: "You don't have enough privileges to view this section" (Circulation still opens). Student session on Members: "You are not authorized to view this section". Form posted from another website: HTTP 403.
- **Outcome:** **Pass**
- **Evidence:**
  - `anonymous book_add.php -> You are not authorized to view this section`
  - `librarian system/index.php -> You don't have enough privileges to view this section`
  - `librarian circulation/index.php -> opens`
  - `student membership/index.php -> You are not authorized to view this section`
  - `cross-site POST -> HTTP 403`

### TC-26: Check staging HTTPS and session settings

- **Requirement:** NFR1
- **Executed:** 2026-12-02 15:27:15 (UTC; WIB is UTC+7)
- **Steps:** (1) Open the staging address over HTTPS; (2) Check the certificate and the HTTP-to-HTTPS redirect; (3) Check that cookies carry Secure, HttpOnly and SameSite
- **Expected:** Valid HTTPS, clear redirects and approved session security settings.
- **Actual:** Not run: there is no staging or production host with HTTPS yet. Over local HTTP the session cookie is set as: SenayanMember=3ickerb33ouvcf6kbr5s70l0ji; expires=Thu, 03 Dec 2026 03:27:15 GMT; Max-Age=43200; path=/; HttpOnly; SameSite=Lax
- **Outcome:** **Blocked**
- **Note:** Needs the hosting decision and an HTTPS address (TEAM INPUT U7).
- **Evidence:**
  - `Set-Cookie (HTTP, local): SenayanMember=3ickerb33ouvcf6kbr5s70l0ji; expires=Thu, 03 Dec 2026 03:27:15 GMT; Max-Age=43200; path=/; HttpOnly; SameSite=Lax`

### TC-27: Check installer is disabled after deployment

- **Requirement:** NFR1
- **Executed:** 2026-12-02 15:27:15 (UTC; WIB is UTC+7)
- **Steps:** (1) Open /install/ on the deployed site
- **Expected:** Installer unavailable to normal users.
- **Actual:** /install/ -> HTTP 404; /install/index.php -> HTTP 404. The Docker build deletes the installer folder.
- **Outcome:** **Pass**
- **Evidence:**
  - `GET /install/ -> 404`
  - `GET /install/index.php -> 404`

### TC-28: Review database isolation and account grants

- **Requirement:** NFR2
- **Executed:** 2026-12-02 15:27:15 (UTC; WIB is UTC+7)
- **Steps:** (1) Read .env.example and docker-compose.yml; (2) Check which account config/database.php uses and its grants
- **Expected:** External access is restricted and the app account uses least privilege.
- **Actual:** The database port is published on 127.0.0.1 only: True. But the shipped configuration connects as DB_USER=root (the MariaDB superuser), so the application has every privilege on every database.
- **Outcome:** **Fail**
- **Note:** Defect D-48 / DEF-30: create a dedicated account with rights on the SLiMS database only.
- **Evidence:**
  - `.env.example DB_USER=root`
  - `docker-compose.yml db port binding 127.0.0.1 only: True`
  - `entrypoint.sh writes these values into config/database.php`

### TC-29: Check school workstation and USB scanner

- **Requirement:** NFR4
- **Executed:** 2026-12-02 15:27:37 (UTC; WIB is UTC+7)
- **Steps:** (1) Open Circulation; (2) Send 1740839 + Enter at scanner speed; (3) Send B00009 + Enter at scanner speed; (4) Finish
- **Expected:** Complete card and copy codes enter the intended fields.
- **Actual:** Simulated only (no physical scanner): codes typed at scanner speed and ended with Enter. Cursor starts in the member field: true. After the card scan the cursor is in the copy field: true. Member found: true; copy B00009 added: true; loan saved: 1 row.
- **Outcome:** **Partial**
- **Note:** The real check with the school scanner and workstation is UAT-2 / TEAM INPUT U5.
- **Evidence:**
  - `focus on load: memberID`
  - `focus after member scan: tempLoanID`
  - `loan rows: 1`
  - `screenshot TC-29-scanner-simulation.png`

### TC-30: Check supported desktop and phone browsers

- **Requirement:** NFR5
- **Executed:** 2026-12-02 15:28:01 (UTC; WIB is UTC+7)
- **Steps:** (1) Open the public, member and staff pages at desktop and phone sizes
- **Expected:** Core pages render and work at expected viewport sizes.
- **Actual:** Chromium at 1366x768 and at phone size (390x844): 16 page checks, all HTTP 200 without horizontal scrolling or script errors: true. Firefox and Safari were not available in the test environment.
- **Outcome:** **Partial**
- **Note:** Pass for Chromium (Chrome/Edge engine). Firefox and Safari still need a manual check (UAT-4 on a student phone).
- **Evidence:**
  - `desktop 1366x768 home: HTTP 200, horizontal overflow 0px`
  - `desktop 1366x768 search: HTTP 200, horizontal overflow 0px`
  - `desktop 1366x768 detail: HTTP 200, horizontal overflow 0px`
  - `desktop 1366x768 login: HTTP 200, horizontal overflow 0px`
  - `desktop 1366x768 member-area: HTTP 200, horizontal overflow 0px`
  - `desktop 1366x768 admin-overview: HTTP 200, horizontal overflow 0px`
  - `desktop 1366x768 admin-circulation: HTTP 200, horizontal overflow 0px`
  - `desktop 1366x768 admin-bibliography: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 home: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 search: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 detail: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 login: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 member-area: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 admin-overview: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 admin-circulation: HTTP 200, horizontal overflow 0px`
  - `phone 390x844 admin-bibliography: HTTP 200, horizontal overflow 0px`

### TC-31: Review public-facing patron data

- **Requirement:** NFR8, NFR10
- **Executed:** 2026-12-02 15:27:15 (UTC; WIB is UTC+7)
- **Steps:** (1) Sign out; (2) Open the public pages and the public API addresses; (3) Look for member names, IDs or loans
- **Expected:** Public users cannot see private member or loan details.
- **Actual:** Signed out, the public API /index.php?p=api/member/top returns students' names, member type, photo and number of loans this year: [{"name":"Siti Rahma","type":"Standard","image":".\/lib\/minigalnano\/createthumb.php?filename=images\/default\/image.png&width=120","total":"2","total_title":2. Other public pages showed no member data.
- **Outcome:** **Fail**
- **Note:** New defect D-49 (matches DEF-33): remove or restrict /api/member/top.
- **Evidence:**
  - `api member/top: contains ['Siti Rahma', 'Budi Santoso']`
  - `checked: home, search, detail, api member/top, api loan/summary, api biblio/popular, member page signed out`
  - `note: /api/loan/summary and /api/item/total/* also answer signed-out requests, with totals only (no personal data)`

### REG-01: Back button after sign-in, then log out (regression for D-44)

- **Requirement:** FR5
- **Executed:** 2026-12-02 15:28:12 (UTC; WIB is UTC+7)
- **Steps:** (1) Sign in as admin; (2) Press Back; (3) Open the dashboard again; (4) Log out and wait
- **Expected:** Ends on the sign-in page, no redirect loop.
- **Actual:** Final page /index.php?p=login; page loads in the 4 s after logout: 0; alerts: none.
- **Outcome:** **Pass**
- **Evidence:**
  - `navigation: /index.php?p=login > /admin/index.php > /index.php?p=login > /admin/index.php > /admin/logout.php > /index.php?p=login`
  - `screenshot REG-01-after-logout.png`

## Defects found or retested in this run

| ID | Severity | Status | Found by | Description | Next action |
| --- | --- | --- | --- | --- | --- |
| D-45 | Medium | Open | TC-06 | Public catalog: searching an ISBN (with or without dashes, search box or advanced ISBN field) or a copy barcode does not find the book. Staff search finds it once the index is rebuilt (see D-50). | Fix the public search for ISBN/barcode, or confirm with the school that staff-side ISBN search is enough (TEAM INPUT U2). |
| D-48 / DEF-30 | Medium | Open | TC-28 | The shipped configuration connects to MariaDB as `root`, so the application has every privilege on every database (NFR2 not met). The database port itself is bound to 127.0.0.1 only. | Create a dedicated account with rights on the SLiMS database only and use it in `.env`; retest TC-28. |
| D-49 / DEF-33 | High | Open (new) | TC-31 | Signed-out visitors can open `index.php?p=api/member/top`, which returns the names, member type, photo and number of loans of the three most active borrowers this year (students are minors). | Remove the route or require a staff session; retest TC-31. |
| D-50 | Medium | Open (new) | TC-06 (run note) | On a new install the sample records are not in the search index, so staff Bibliography search and the copy list miss them. System > Biblio Indexes > Empty Index, then Re-create Index fixes it (verified after the run). Records added through the forms are indexed automatically. | Add the re-index step to the README and handover note, and run it after every bulk import of school records. |
| D-51 | Low | Open (new) | TC-16 screenshot | Circulation, Loans tab: the Loan button next to the barcode field is styled as plain text in the modern theme. | Style it as a button; scanning with Enter is not affected. |
| D-52 | Low | Open (new) | TC-31 (run note) | The dashboard statistics API (`api/loan/summary`, `api/item/total/*`, `api/biblio/total/all`) answers signed-out requests. Totals only, no personal data. | Restrict to staff sessions when D-49 is fixed. |
| DEF-29 | Medium | Open | Docker log of 2 Dec 2026 | `entrypoint.sh` prints the first-start admin password in the container log (seen in the team's own `docker logs slims` output). | Accept with a forced password change on first login, or write the password to a file readable only by root. |
| D-44 | High | Closed (retested) | REG-01 | Endless "not authorized" redirect loop after Back and logout (fixed in 1f0ab95). | Retest passed on 6002663. |

## Notes

- Time travel for TC-19: the loan of B00002 was moved 10 days into the past by the test script (database update) to simulate an overdue return; everything else went through the application.
- TC-03: the lock was cleared with the documented recovery (delete the row in `login_throttle`). The automatic 15-minute expiry was not waited for.
- TC-23: `backup_log` and `system_log` are excluded from the table comparison because they record the backup itself after the dump is written. All other 60 tables match in row count and checksum.
- TC-23: SLiMS backups contain the database only. The `images` and `repository` folders were copied by hand; the backup schedule, encryption and off-site copy are still TEAM INPUT U4.
- Search index re-check after the run (D-50): index rows before: 1 of 16 | BEFORE: ['Bibliography search 0-596-00108-8 (isbn): 0', 'Bibliography search Cathedral (0): 0', 'copy list B00007: 0'] | index rows after System > Biblio Indexes > Empty + Re-create: 16 | AFTER staff: ['Bibliography search 0-596-00108-8 (isbn): 1', 'Bibliography search Cathedral (0): 1', 'copy list B00007: 2'] | AFTER public: ["public {'keywords': '0-596-00108-8'}: not found", "public {'keywords': '0596001088'}: not found", "public {'isbn': '0596001088'}: not found", "public {'keywords': 'B00007'}: not found"]
- Cases that need the school or a host (TC-24, TC-26, the physical scanner in TC-29, other browsers in TC-30) are covered by the user acceptance test pack (TEAM INPUT U5) and TEAM INPUT U1/U7.

## How to re-run

See `README.md` in this folder. Re-run on the final submission revision before handing in, and attach the new record.
