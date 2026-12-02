# Testing

Test documentation for the Cloud-SLiMS project (audit items A7.1 to A7.5, B4.1 and B4.2).

| File | What it is |
| --- | --- |
| `system-test-record-2026-12-02.md` | Execution record of the 31 system test cases in the final report (Appendix A), run on commit `6002663` |
| `defect-log.md` | Open and retested defects |
| `results-2026-12-02.json` | The same results in machine-readable form |
| `evidence/` | Screenshots taken during the run (file names start with the test case ID) |
| `scripts/` | Everything needed to repeat the run |
| `user-acceptance-test-pack.md` | Script and sign-off sheet for the acceptance test with the librarian and school IT |

## Result of the 2 December 2026 run

24 passed, 3 failed, 2 partial, 2 blocked out of 31 cases.

- **Failed:** TC-06 public ISBN and barcode search (D-45), TC-28 database runs as root (D-48), TC-31 public API shows student names (D-49).
- **Partial:** TC-29 (scanner simulated, physical scanner still to test), TC-30 (Chromium only).
- **Blocked:** TC-24 (needs the school's approved records), TC-26 (needs an HTTPS host).

## Repeating the run

Re-run on the final tagged revision before submission. The scripts expect the application, its database and its files on one machine
(the run used Ubuntu 24.04 with Apache, PHP 8.3 and MariaDB 10.11).

1. Install the requirements: Apache with mod_php 8.3 and the PHP extensions in the `Dockerfile`, MariaDB, Composer, Python 3 with `requests`, Node.js with `playwright` and Chromium.
2. Export the revision and prepare it the way the Dockerfile does:
   ```bash
   git archive <commit> | tar -x -C /var/www/slims-tc
   cd /var/www/slims-tc && composer install --no-dev --optimize-autoloader
   cp -r install /var/www/slims-tc-install && rm -rf install
   ```
   Write `config/database.php` and `config/env.php` (production) as `entrypoint.sh` does, add `files/backup/.htaccess` with `Require all denied`, and serve the folder with `AllowOverride All`.
3. Make a second copy of the same revision for the restore test, pointing at the database `<db>_restore`.
4. Create a fresh database with the test data (this also sets a random admin password, written to the file you name):
   ```bash
   scripts/reset_env.sh slims_tc /var/www/slims-tc /var/www/slims-tc-install admin_pass.txt
   ```
5. Run the tests and build the record:
   ```bash
   export TC_BASE=http://127.0.0.1:8090 TC_DB=slims_tc TC_ADMIN_PASS=$(cat admin_pass.txt) TC_ROOT=/var/www/slims-tc
   export TC_RESTORE_BASE=http://127.0.0.1:8091 TC_RESTORE_ROOT=/var/www/slims-tc-restore
   python3 scripts/run_tests.py results_http.json
   node scripts/browser_tests.js results_browser.json evidence
   ```
   `scripts/make_report.py` turns the two result files into the record and the defect log. Update its run details first.

The test data contains fictional people only. Never run these scripts against the school's live database: `reset_env.sh` deletes and recreates the database it is given.

## After installing or importing records

Run **System > Biblio Indexes > Empty Index**, then **Re-create Index**. Without it, staff searches miss records that were loaded directly into the database (D-50).
