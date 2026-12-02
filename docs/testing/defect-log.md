# Defect log

Last updated: 2 December 2026, after the system test run on commit 6002663 (see `system-test-record-2026-12-02.md`).
Severity for V1 to V24 and B1 to B17 (fixed on 19 November 2026) is recorded in the final report; this log tracks what is open or newly retested.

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
