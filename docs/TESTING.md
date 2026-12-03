# Cloud-SLiMS local verification

Date: 3 December 2026 (Jakarta).

Source: the tested source snapshot matches local `design-revisions` commit `88ddf88b7d3cf06b37cf1cc25b756eacd2508b48` file for file. This revision includes the updated interface, the dashboard access fix and the first-start credential fix.

Source snapshot SHA-256: `d215aa0a8533d86626ef31000de9aca7c0b5c486fcbb5884f2b4c72fcaf1428d`.

Environment: PHP 8.3.13 and MariaDB 12.3.3-MariaDB-ubu2404 in an isolated, loopback-only Docker stack. Tests used the project demo seed and synthetic fixtures. No school records, existing Docker volumes, or hosting accounts were used.

25 of 25 narrowly scoped checks passed. Some checks cover only part of a corresponding case in Appendix B.

PHP syntax checks passed for the 30 PHP files changed in `88ddf88b`. The startup shell script also passed `sh -n`.

A separate fresh-build smoke check used application revision `6cd22dad` and the Part B documentation. Docker Compose built the application and initialized a fresh demo database. The catalog returned the seeded copy `B00009`, and the generated first-start credential opened the staff dashboard. The table below records the earlier 25-check run on `88ddf88b`.

| Reference | Check | Expected | Observed | Result |
|---|---|---|---|---|
| TC-01 | Staff sign-in | Administration opens | Staff sign-in opened the administration shell at /admin/index.php. | Pass |
| TC-02 | Invalid sign-in | Wrong password and unknown account give an error | Sign-in failed for a wrong password and an unknown username. Each response rendered the same error heading without staff content. | Pass |
| TC-04 | Demo member sign-in | Member area opens and staff console stays restricted | Synthetic member entered the member area. The staff console returned access denied. School approval and full record isolation were outside this check. | Pass |
| TC-05 | Catalog title and author search | Search terms return the known title | The seeded Linux In a Nutshell title appeared in both title and author searches. | Pass |
| TC-06 | ISBN and barcode search | All identifiers return the correct record | The historical ISBN 978-979-3062-79-2, its unhyphenated form and a generated copy barcode each found the synthetic test title. | Pass |
| TC-07 | Title form | Blank title rejected; valid title saved | The form rejected a blank title and wrote one valid synthetic title. | Pass |
| TC-08 | Copy form | Unique copies saved; duplicate refused | Three distinct copies saved. Reusing the first barcode returned the duplicate message and left one record for that barcode. | Pass |
| TC-09 | Member creation and ID lookup | Creation succeeds and Membership and Circulation find the member | Created a synthetic member with the Membership form. Searching by ID in Membership and opening Circulation found the same record. | Pass |
| TC-10 | Checkout | One active loan and the due date are recorded | The transaction saved one active loan for the correct member with a due date seven days later. | Pass |
| TC-11 | Unknown member | Unregistered member blocked | An unregistered member ID was rejected before opening a transaction. | Pass |
| TC-12 | Ineligible member | Expired and pending members cannot borrow | Both expired and pending synthetic members were refused; neither attempt created an active loan. | Pass |
| TC-13 | Copy on loan | Second member cannot borrow an already-loaned copy | A second member could not queue the borrowed copy. The original active loan remained. | Pass |
| TC-14 | Loan limit | Allow up to two copies; refuse a third | The member reached the two-copy limit. The second loan saved and the third remained unloaned. | Pass |
| TC-15 | Unknown copy | Unknown barcode rejected without a new loan | An unregistered barcode produced an error and no active loan. | Pass |
| TC-17 | Unfinished checkout | An unfinished checkout creates no active loan | An unfinished checkout left no active loan when a new staff session started. Duplicate finishing was not exercised. | Pass |
| TC-18 | On-time return | Close the active loan, no fine and no repeated return | Quick Return closed the on-time loan and added no fine. Repeating the return was refused. | Pass |
| TC-19 | Overdue return | An overdue loan closes and the configured fine is applied | A demo loan overdue by two days closed with a fine of 2,000 under the configured rate of 1,000 per day. | Pass |
| TC-22 | Database export | SLiMS writes a valid compressed SQL archive | SLiMS created a 32,049-byte compressed demo SQL archive with table definitions. | Pass |
| TC-23 | SQL-only restore | Database restored with matching selected counts and checksums | Separate database restored 62 tables; title, copy, member and loan counts (16, 13, 4, 2) and those four checksums matched. Files and configuration were outside this test. | Pass |
| TC-25 | Signed-out Circulation | No staff access when signed out | Signed-out visitor received the access-denied response; no circulation form was rendered. | Pass |
| TC-27 | Local installer absence | Docker image does not serve installer | The local Docker image returned HTTP 404 for the installer. Shared-host deployment was outside this test. | Pass |
| TC-31 | Public top members | Default public response is empty | The public top-members response was an empty JSON array with the default setting. Other privacy surfaces were not tested. | Pass |
| D-44 | Staff logout | Staff console no longer opens after logout | Normal staff logout removed access to the administration shell. Browser history behaviour was outside this HTTP check. | Pass |
| DEF-29 | Initial credential handling | First-start credential absent from logs; owner-only file | Fresh startup wrote a root-owned 0600 password file. The value was absent from startup logs. | Pass |
| QA-01 | Direct staff home | Guest denied; staff home loads | Signed-out session received the normal access-denied response. Signed-in staff opened Library Administration. | Pass |

## Backup and acceptance evidence

The team reported no recorded school backup. This test generated a new compressed SQL export from synthetic and demonstration records and imported it into a separate empty database. It restored 62 tables, and counts and checksums matched for the four selected tables. The archive recovery did not cover files or configuration. The SQL archive is test data and is excluded from this report.

Items requiring school participation include recovery assessment, opening dataset reconciliation, physical scanner checks, user acceptance, production hosting approval and live verification, and complete backup and restore.

## Repeat the demonstration checks

1. Follow the [README](../README.md) with a separate demo database. Record the commit from `git rev-parse HEAD`, runtime versions, test date, and tester.
2. Use the [user guide](USER_GUIDE.md) to reproduce catalog and circulation flows. Add a synthetic member and copy, then verify that checkout creates an active loan, Quick Return closes it, and a repeated return is refused.
3. For each case, record inputs, expected and observed output, outcome, and a redacted evidence reference. Keep personal records and credentials out of screenshots and logs.
4. For SQL recovery, export from the demo database and restore it into a separate empty database. Compare record counts and selected checksums. File and configuration recovery require a separate full restore test.
5. Record failures and partial outcomes in the [defect log](DEFECT_LOG.md). Track school testing separately with its own date, participants, feedback, and acceptance result.
