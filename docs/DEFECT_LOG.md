# Cloud-SLiMS defect log

The 3 December local retests apply to commit `88ddf88b`. See the [test record](TESTING.md) for scope and observed results.

| Reference | Issue and fix | Status and evidence |
|---|---|---|
| D-42 | Docker startup previously failed. The application startup fix is in `074346ab`. | Verified locally. The isolated stack started and staff sign-in opened the administration area. |
| D-43 | SQL backup previously failed under Docker. The database backup connection fix is in `602530c1`. | Verified locally. TC-22 created a compressed SQL archive and TC-23 restored it separately. |
| D-44 | Staff navigation could return to an authorization loop. The fix is in `1f0ab952`. | Partial retest. Normal staff logout prevented subsequent staff-console access. Browser Back still needs a user-interface retest. |
| D-45 | ISBN search missed an expected title. Commit `ec642a24` adds identifier lookup. | Verified locally. TC-06 found the synthetic title by the historical ISBN with and without hyphens, and by a copy barcode. |
| QA-01 | Direct staff home access could return a server error. The page now checks staff session state. | Verified locally on `88ddf88b`. Signed-in staff loaded the page and signed-out requests received the standard denial. |
| DEF-29 | The Docker startup log previously printed the first-start admin password. The updated entrypoint writes it to a root-only file. | Verified locally on `88ddf88b`. The file was owner-only and the value was absent from the startup log. |
| DEF-30 | Production database account permissions and network exposure still need verification. | Open. Validate permissions on the selected school hosting package. |
| DEF-31 | Scheduled independent backup and full recovery have yet to be verified. | Open. Demo SQL recovery passed. Validate database, files, and configuration in a full recovery exercise. |
| DEF-32 | Clean-start configuration was incomplete in the README. | Updated and checked locally. A fresh build loaded the demo catalog and supported first-start staff sign-in on `6cd22dad`. |
| DEF-33 | Public borrower-data privacy needs review. | Partial local check. TC-31 verified the default public top-members response was empty. Review remaining privacy surfaces before school rollout. |

For each new issue, record the date, commit, environment, expected and observed behavior, status, and relevant retest evidence.
