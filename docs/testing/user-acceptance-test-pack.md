# User acceptance test pack

SMPN 174 Jakarta library system (Cloud-SLiMS). TEAM INPUT U5.

| Item | To fill in |
| --- | --- |
| Test service address | |
| Version (commit or tag) | |
| Date | |
| Place | |
| Participants | |
| Team members present | |

This pack is for the acceptance test of the new library system with the people who will use it. The librarian, school IT and one student volunteer each work through their part on the test service, write down what happened, and sign at the end. Plan about 90 minutes. Anything marked "No" goes into the issue log; the team fixes it, the participant repeats the step, and only then is the pack signed.

## Before the session (team checklist)

- [ ] Test service address written on the cover page and opening in the library workstation's browser.
- [ ] Accounts ready: a librarian account (not admin), the admin account for school IT, and one test student account with a password. No real student data.
- [ ] The school's loan rules entered in Circulation > Loan Rules / Members > Member Type: loan limit, loan period, fine per day (see Decisions).
- [ ] The USB barcode scanner plugged into the library workstation.
- [ ] Printed: one member card for the test student (Members > Member Card Printing) and barcode labels for the copies used in UAT-1 to UAT-3 (Bibliography > Item Barcodes Printing).
- [ ] For UAT-3: one loan prepared in advance with a due date in the past (the team records which copy).
- [ ] For UAT-5: a second, separate machine or Docker stack for the restore. Never restore onto the live service.
- [ ] For UAT-6: the opening dataset loaded and its source counts (titles, copies, members, active loans) on paper.
- [ ] System > Biblio Indexes: Empty Index, then Re-create Index (after any import, otherwise staff search misses records).

## Decisions for the school

| Decision | Yes | No | Initials |
| --- | --- | --- | --- |
| Students may sign in to see their own loans (FR12) | ☐ | ☐ | |
| Students may reserve books online (FR13) | ☐ | ☐ | |
| Searching by ISBN in the public catalog is required for go-live (fixed in ec642a2; check it in UAT-4) | ☐ | ☐ | |
| Loan limit per student: ______  Loan period: ______ days  Fine per late day: Rp ______ | ☐ | ☐ | |
| Operational owner of the service (name and position): ______________________ | ☐ | ☐ | |

## UAT-1. Add a book and its copies, then find it

**Participant:** Librarian  
**Acceptance criterion:** The title and both barcodes are visible and correct.  
**Before you start:** Signed in as the librarian.

| # | Do this | Expected | OK? | Notes |
| --- | --- | --- | --- | --- |
| 1 | Open Bibliography > Add book. Enter a real book from the shelf: title, author, ISBN, publisher, year, call number. Save. | The Book details page opens and shows what you typed. | ☐ Yes ☐ No | |
| 2 | Select Add physical copy. Accept the suggested barcode or scan the label you will stick on the book. Choose the shelf and condition. Save. | The copy appears in the Physical copies table as Available. | ☐ Yes ☐ No | |
| 3 | Add a second copy the same way. | Both barcodes are listed, each Available. | ☐ Yes ☐ No | |
| 4 | Try to save a third copy with a barcode that is already used. | The system refuses: the barcode is already used. | ☐ Yes ☐ No | |
| 5 | Open the student catalog in a new window (signed out) and search for the title. | The book appears with 2 of 2 copies available and the shelf. | ☐ Yes ☐ No | |

**UAT-1 result:** ☐ Accepted ☐ Accepted after retest ☐ Not accepted   Participant's signature: ____________

## UAT-2. Lend books with the barcode scanner

**Participant:** Librarian  
**Acceptance criterion:** A valid loan gets the right due date and the limit is enforced; the scanner fills the right fields.  
**Before you start:** Signed in as the librarian at the library workstation, scanner connected. Test student card and copy labels ready.

| # | Do this | Expected | OK? | Notes |
| --- | --- | --- | --- | --- |
| 1 | Open Circulation. Without clicking anything, scan the test student's card. | The student's name and details appear. The cursor jumps to the copy field. | ☐ Yes ☐ No | |
| 2 | Scan the first copy from UAT-1. | It appears in the loan list with due date = today + the agreed loan period. | ☐ Yes ☐ No | |
| 3 | Scan copies until the student reaches the loan limit, then scan one more. | The extra copy is refused with "Loan Limit Reached!". | ☐ Yes ☐ No | |
| 4 | Scan a label that is not in the system (or type XX-404 and press Enter). | "This Item is not registered in database"; the list does not change. | ☐ Yes ☐ No | |
| 5 | Select Finish Transaction. | The loans are saved. The Current Loans tab shows them with the right due dates. | ☐ Yes ☐ No | |
| 6 | Start a new transaction and type the student number by hand instead of scanning. | Same result as scanning (use this if a card is damaged). | ☐ Yes ☐ No | |
| 7 | Start a transaction for an expired or blocked test member (if prepared). | Loan NOT PERMITTED, with the reason. | ☐ Yes ☐ No | |

**UAT-2 result:** ☐ Accepted ☐ Accepted after retest ☐ Not accepted   Participant's signature: ____________

## UAT-3. Return books, on time and late

**Participant:** Librarian  
**Acceptance criterion:** Loans close and the approved fine rule is applied.  
**Before you start:** Loans from UAT-2 and the overdue loan prepared by the team.

| # | Do this | Expected | OK? | Notes |
| --- | --- | --- | --- | --- |
| 1 | Open Circulation > Quick Return. Scan a copy lent in UAT-2. | Returned. No fine. The copy shows as Available in the catalog. | ☐ Yes ☐ No | |
| 2 | Scan the same copy again. | "Already returned"; nothing else changes. | ☐ Yes ☐ No | |
| 3 | Scan the copy of the overdue loan prepared by the team. | Returned with a fine = days late x the agreed fine per day. | ☐ Yes ☐ No | |
| 4 | Open the student's Fines tab in Circulation. | The fine is listed with the date and the copy. | ☐ Yes ☐ No | |

**UAT-3 result:** ☐ Accepted ☐ Accepted after retest ☐ Not accepted   Participant's signature: ____________

## UAT-4. Use the catalog on a phone

**Participant:** Student volunteer (with the librarian)  
**Acceptance criterion:** Availability is clear. If approved, the student sees their own records only.  
**Before you start:** The student's own phone, on the school network or mobile data. Write the phone and browser below.

| # | Do this | Expected | OK? | Notes |
| --- | --- | --- | --- | --- |
| 1 | Open the catalog address in the phone's browser and search for a book you know by title. | The book appears; availability and shelf are readable without zooming. | ☐ Yes ☐ No | |
| 2 | Open the book. | Copies, shelf and status are shown. | ☐ Yes ☐ No | |
| 3 | Only if student sign-in is approved: sign in with the test student account and open My loans. | Only this student's loans and due dates are shown. | ☐ Yes ☐ No | |
| 4 | Only if reservations are approved: reserve an available book. | A confirmation is shown, and the librarian sees the request under Reservations. | ☐ Yes ☐ No | |
| 5 | Sign out. | The sign-in page is shown again. | ☐ Yes ☐ No | |

Phone and browser used: ______________________

**UAT-4 result:** ☐ Accepted ☐ Accepted after retest ☐ Not accepted   Participant's signature: ____________

## UAT-5. Back up and restore

**Participant:** School IT  
**Acceptance criterion:** Database and files recover, records reconcile, and sign-in and checkout work.  
**Before you start:** Admin account. A second machine or Docker stack that is NOT the live service.

| # | Do this | Expected | OK? | Notes |
| --- | --- | --- | --- | --- |
| 1 | On the live service: Data & backups > Run backup now. | A new backup file appears in Backup history. | ☐ Yes ☐ No | |
| 2 | Download it. Copy the images and repository folders from the server as well (the SLiMS backup contains the database only). | Three items saved on the school's backup storage. | ☐ Yes ☐ No | |
| 3 | On the separate stack: start a fresh install, unpack the backup (tar -xzf backup_....sql.tar.gz) and import it: docker exec -i db mariadb -uroot -p<DB_PASS> senayan < backup_....sql. Copy the two folders into the slims container. | The import finishes without errors. | ☐ Yes ☐ No | |
| 4 | Sign in on the restored copy. Run System > Biblio Indexes > Re-create Index. | Sign-in works; searches find books. | ☐ Yes ☐ No | |
| 5 | Compare totals with the live service: titles, copies, members, active loans. Open one loan and one attachment. | Totals match; the loan and the attachment open. | ☐ Yes ☐ No | |
| 6 | Write down how long the restore took. | Time: ______ minutes. | ☐ Yes ☐ No | |

**UAT-5 result:** ☐ Accepted ☐ Accepted after retest ☐ Not accepted   Participant's signature: ____________

## UAT-6. Check the opening inventory

**Participant:** Librarian (with school IT)  
**Acceptance criterion:** Counts and differences are documented and accepted.  
**Before you start:** The opening dataset is loaded; source counts are on paper.

| # | Do this | Expected | OK? | Notes |
| --- | --- | --- | --- | --- |
| 1 | Note the system totals: titles, copies, members, active loans (Reports or the dashboard). | Totals written in the table below. | ☐ Yes ☐ No | |
| 2 | Compare with the source counts. Spot-check 10 books from the shelf by barcode. | Each spot-checked book is found with the right title and shelf. | ☐ Yes ☐ No | |
| 3 | List every difference and its reason. | Differences listed and accepted, or sent back for correction. | ☐ Yes ☐ No | |

| Count | Source | System | Difference and reason |
| --- | --- | --- | --- |
| Titles | | | |
| Copies | | | |
| Members | | | |
| Active loans | | | |

**UAT-6 result:** ☐ Accepted ☐ Accepted after retest ☐ Not accepted   Participant's signature: ____________

## Issue log

| No. | Scenario and step | What happened | Severity | Fixed by team (date) | Retested OK (date, initials) |
| --- | --- | --- | --- | --- | --- |
| 1 | | | | | |
| 2 | | | | | |
| 3 | | | | | |
| 4 | | | | | |
| 5 | | | | | |
| 6 | | | | | |
| 7 | | | | | |
| 8 | | | | | |

## Feedback

What was easy? What was confusing? What would you change before go-live?

____________________________________________________________

____________________________________________________________

## Acceptance and sign-off

We tested the scenarios above on the version named on the cover page. With the issues in the issue log resolved or accepted below, we accept the system for use at the SMPN 174 Jakarta library.

Known open items at the time of testing:

| Item | Description | Must fix before go-live | Accepted for now |
| --- | --- | --- | --- |
| D-45 | Fixed in ec642a2: the public catalog now finds books by ISBN or barcode. Tick "Accepted" once UAT-4 confirms it. | ☐ | ☐ |
| D-48 | The application connects to the database as the administrator account (root). | ☐ | ☐ |
| D-49 | Fixed in ec642a2: the public list of the most active borrowers is switched off. Turn it on only with the school's and parents' consent. | ☐ | ☐ |
| D-50 | After an install or import the search index must be rebuilt (System > Biblio Indexes > Re-create Index), otherwise searches miss records. | ☐ | ☐ |

| Role | Name | Signature | Date |
| --- | --- | --- | --- |
| Librarian | | | |
| School IT | | | |
| School representative (client) | | | |
| Team leader (Miracle Rizaldy Suthelie) | | | |
