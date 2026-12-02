"""Build the system test record (Markdown for the repository, HTML for Google Docs) from the run results."""
import html
import json
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))
OUT_MD = sys.argv[1]
OUT_HTML = sys.argv[2]
OUT_DEFECTS = sys.argv[3]
OUT_JSON = sys.argv[4]

res = json.load(open(os.path.join(HERE, "results_http.json"))) + json.load(open(os.path.join(HERE, "results_browser.json")))
order = [f"TC-{i:02d}" for i in range(1, 32)] + ["REG-01"]
res.sort(key=lambda r: order.index(r["id"]))
json.dump(res, open(OUT_JSON, "w"), indent=1)
started = open(os.path.join(HERE, "run_started.txt")).read().strip()
finished = open(os.path.join(HERE, "run_finished.txt")).read().strip()
index_log = open(os.path.join(HERE, "index_recheck.log")).read().strip().splitlines()

cases = [r for r in res if r["id"].startswith("TC-")]
count = {k: sum(r["outcome"] == k for r in cases) for k in ("Pass", "Fail", "Partial", "Blocked")}

META = [
    ("Revision tested", os.environ.get("TC_REV_DESC", "Branch `design-revisions`, commit `6002663b5b64e3eb16a087a405b3af8a9915c480` (\"UI revisions\"), exported with `git archive`")),
    ("Date and time", f"2 December 2026, {started} to {finished} " + os.environ.get("TC_WIB", "(22:27 to 22:28 WIB)")),
    ("Tester", "Automated run with the scripts in this folder, executed by Claude (AI assistant) at the team's request. Team reviewer: ____________________"),
    ("Environment", "Ubuntu 24.04, Apache 2.4.58 with PHP 8.3.6 (mod_php), MariaDB 10.11.14, Chromium (Playwright) for browser cases. "
                    "Deployed the way the Dockerfile does it: `composer install --no-dev`, installer folder removed, production mode, "
                    "random first-start admin password, `files/backup` closed with `Require all denied`."),
    ("Difference from Docker", "The Docker image could not be built in the test environment (no access to the Debian package mirror). "
                               "The image uses PHP 8.3.13, Apache 2.4.62 and `mariadb:lts`; the application code, database scripts and settings are the same."),
    ("Database", "New database from `install/senayan.sql` and `install/sampledata.sql` (as the Docker database container does), then the test data in `fixtures.sh`."),
    ("Test data", "Fictional people only (NFR8): students 1740838 Siti Rahma and 1740839 Budi Santoso (active), 1740840 Dewi Lestari (expired), "
                  "1740841 Andi Pratama (pending); staff `admin` (Administrator) and `rina` (Librarian group: catalog, circulation, members, reports, no System). "
                  "Member type Standard: 2 loans, 7 days, fine Rp 1,000 per late day, 2 reservations. One public PDF attachment on title 8."),
    ("Restore target (TC-23)", "A second, separate copy of the same revision with its own empty database."),
]

DEFECTS = [
    ("D-45", "Medium", os.environ.get("TC_D45", "Open"), "TC-06",
     "Public catalog: searching an ISBN (with or without dashes, search box or advanced ISBN field) or a copy barcode does not find the book. Staff search finds it once the index is rebuilt (see D-50).",
     "Fix the public search for ISBN/barcode, or confirm with the school that staff-side ISBN search is enough (TEAM INPUT U2)."),
    ("D-48 / DEF-30", "Medium", "Open", "TC-28",
     "The shipped configuration connects to MariaDB as `root`, so the application has every privilege on every database (NFR2 not met). The database port itself is bound to 127.0.0.1 only.",
     "Create a dedicated account with rights on the SLiMS database only and use it in `.env`; retest TC-28."),
    ("D-49 / DEF-33", "High", os.environ.get("TC_D49", "Open (new)"), "TC-31",
     "Signed-out visitors can open `index.php?p=api/member/top`, which returns the names, member type, photo and number of loans of the three most active borrowers this year (students are minors).",
     "Remove the route or require a staff session; retest TC-31."),
    ("D-50", "Medium", "Open (new)", "TC-06 (run note)",
     "On a new install the sample records are not in the search index, so staff Bibliography search and the copy list miss them. "
     "System > Biblio Indexes > Empty Index, then Re-create Index fixes it (verified after the run). Records added through the forms are indexed automatically.",
     "Add the re-index step to the README and handover note, and run it after every bulk import of school records."
     + os.environ.get("TC_D50_EXTRA", "")),
    ("D-51", "Low", "Open (new)", "TC-16 screenshot",
     "Circulation, Loans tab: the Loan button next to the barcode field is styled as plain text in the modern theme.",
     "Style it as a button; scanning with Enter is not affected."),
    ("D-52", "Low", "Open (new)", "TC-31 (run note)",
     "The dashboard statistics API (`api/loan/summary`, `api/item/total/*`, `api/biblio/total/all`) answers signed-out requests. Totals only, no personal data.",
     "Restrict to staff sessions when D-49 is fixed."),
    ("DEF-29", "Medium", "Open", "Docker log of 2 Dec 2026",
     "`entrypoint.sh` prints the first-start admin password in the container log (seen in the team's own `docker logs slims` output).",
     "Accept with a forced password change on first login, or write the password to a file readable only by root."),
    ("D-44", "High", "Closed (retested)", "REG-01",
     "Endless \"not authorized\" redirect loop after Back and logout (fixed in 1f0ab95).", "Retest passed on 6002663."),
]

NOTES = [
    "Time travel for TC-19: the loan of B00002 was moved 10 days into the past by the test script (database update) to simulate an overdue return; everything else went through the application.",
    "TC-03: the lock was cleared with the documented recovery (delete the row in `login_throttle`). The automatic 15-minute expiry was not waited for.",
    "TC-23: `backup_log` and `system_log` are excluded from the table comparison because they record the backup itself after the dump is written. All other 60 tables match in row count and checksum.",
    "TC-23: SLiMS backups contain the database only. The `images` and `repository` folders were copied by hand; the backup schedule, encryption and off-site copy are still TEAM INPUT U4.",
    "Search index re-check after the run (D-50): " + " | ".join(index_log),
    "Cases that need the school or a host (TC-24, TC-26, the physical scanner in TC-29, other browsers in TC-30) are covered by the user acceptance test pack (TEAM INPUT U5) and TEAM INPUT U1/U7.",
]


def md_escape(s):
    return s.replace("|", "\\|").replace("\n", " ")


# ------------------------------------------------------------------ Markdown
md = [os.environ.get("TC_TITLE", "# System test record: 2 December 2026"), "",
      f"**Result:** {count['Pass']} passed, {count['Fail']} failed, {count['Partial']} partial, {count['Blocked']} blocked "
      f"out of {len(cases)} cases (Final Draft, Appendix A). Regression check REG-01 passed.", ""]
md += ["## Run details", "", "| Item | Value |", "| --- | --- |"] + [f"| {k} | {md_escape(v)} |" for k, v in META] + [""]
md += ["## Summary", "", "| ID | Requirement | Scenario | Outcome |", "| --- | --- | --- | --- |"]
md += [f"| {r['id']} | {r['req']} | {md_escape(r['scenario'])} | **{r['outcome']}** |" for r in res] + [""]
md += ["## Execution sheet", "", "Each case lists the steps, the expected and actual result, the outcome and the evidence collected (HTTP responses, database queries, screenshots in `evidence/`).", ""]
for r in res:
    md += [f"### {r['id']}: {r['scenario']}", "",
           f"- **Requirement:** {r['req']}",
           f"- **Executed:** {r['time']} (UTC; WIB is UTC+7)",
           "- **Steps:** " + "; ".join(f"({i}) {s}" for i, s in enumerate(r["steps"], 1)),
           f"- **Expected:** {r['expected']}",
           f"- **Actual:** {r['actual']}",
           f"- **Outcome:** **{r['outcome']}**"]
    if r["note"]:
        md.append(f"- **Note:** {r['note']}")
    md.append("- **Evidence:**")
    md += [f"  - `{md_escape(e)}`" if len(e) < 200 else f"  - {md_escape(e)}" for e in r["evidence"]]
    md.append("")
md += ["## Defects found or retested in this run", "", "| ID | Severity | Status | Found by | Description | Next action |", "| --- | --- | --- | --- | --- | --- |"]
md += [f"| {d[0]} | {d[1]} | {d[2]} | {d[3]} | {md_escape(d[4])} | {md_escape(d[5])} |" for d in DEFECTS] + [""]
md += ["## Notes", ""] + [f"- {n}" for n in NOTES] + [""]
md += ["## How to re-run", "", "See `README.md` in this folder. Re-run on the final submission revision before handing in, and attach the new record."]
open(OUT_MD, "w").write("\n".join(md) + "\n")

dl = ["# Defect log", "", "Last updated: 2 December 2026, after the system test run on commit 6002663 (see `system-test-record-2026-12-02.md`).",
      "Severity for V1 to V24 and B1 to B17 (fixed on 19 November 2026) is recorded in the final report; this log tracks what is open or newly retested.", "",
      "| ID | Severity | Status | Found by | Description | Next action |", "| --- | --- | --- | --- | --- | --- |"]
dl += [f"| {d[0]} | {d[1]} | {d[2]} | {d[3]} | {md_escape(d[4])} | {md_escape(d[5])} |" for d in DEFECTS]
open(OUT_DEFECTS, "w").write("\n".join(dl) + "\n")

# ------------------------------------------------------------------ HTML (for Google Docs)
e = lambda s: html.escape(s, quote=False).replace("`", "")
colour = {"Pass": "#1e7b34", "Fail": "#b42318", "Partial": "#9a6700", "Blocked": "#57606a"}
h = ["<html><head><meta charset='utf-8'><style>body{font-family:Arial;font-size:10pt} table{border-collapse:collapse;width:100%} "
     "td,th{border:1px solid #999;padding:4px;vertical-align:top;font-size:9pt} th{background:#e8edf5}</style></head><body>",
     "<h1>System test record (TEAM INPUT U3)</h1>",
     "<p>Cloud-SLiMS, SMPN 174 Jakarta library. Use this record to fill in §6.1, §6.2, §6.4 and Appendix A of the Final Draft. "
     "Full evidence (screenshots, scripts, raw results) is in the repository folder <b>docs/testing</b> on branch claude/awesome-mendel-jjtq8l.</p>",
     f"<p><b>Result:</b> {count['Pass']} passed, {count['Fail']} failed, {count['Partial']} partial, {count['Blocked']} blocked out of {len(cases)} cases. "
     "Regression check REG-01 (redirect loop, D-44) passed.</p>",
     "<h2>1. Run details</h2><table>"]
h += [f"<tr><th style='width:22%'>{e(k)}</th><td>{e(v)}</td></tr>" for k, v in META] + ["</table>"]
h += ["<h2>2. Results by test case (replaces the last column of Appendix A, Table A1)</h2>",
      "<table><tr><th>ID</th><th>Req.</th><th>Scenario</th><th>Expected</th><th>Actual result</th><th>Outcome</th></tr>"]
for r in res:
    note = f"<br><i>{e(r['note'])}</i>" if r["note"] else ""
    h.append(f"<tr><td>{r['id']}</td><td>{e(r['req'])}</td><td>{e(r['scenario'])}</td><td>{e(r['expected'])}</td>"
             f"<td>{e(r['actual'])}{note}</td><td><b style='color:{colour[r['outcome']]}'>{r['outcome']}</b></td></tr>")
h += ["</table>", "<h2>3. Defects found or retested (for §6.4, Table 10)</h2>",
      "<table><tr><th>ID</th><th>Severity</th><th>Status</th><th>Found by</th><th>Description</th><th>Next action</th></tr>"]
h += [f"<tr><td>{d[0]}</td><td>{d[1]}</td><td>{d[2]}</td><td>{e(d[3])}</td><td>{e(d[4])}</td><td>{e(d[5])}</td></tr>" for d in DEFECTS] + ["</table>"]
h += ["<h2>4. Notes and limits of this run</h2><ul>"] + [f"<li>{e(n)}</li>" for n in NOTES] + ["</ul>"]
h += ["<h2>5. Suggested text for the Final Draft</h2>",
      "<p><b>§6.2, Table 9, new row</b> (Evidence group: <i>Formal run on 6002663, 2 Dec 2026</i>): "
      f"{count['Pass']} of {len(cases)} cases passed; TC-06 (ISBN search, D-45), TC-28 (database root account, D-48) and TC-31 (public member API, D-49) failed; "
      "TC-29 and TC-30 were partial (simulated scanner, Chromium only); TC-24 and TC-26 were blocked pending school data and an HTTPS host. "
      "Record, scripts and screenshots: repository docs/testing.</p>",
      "<p><b>§6.1, closing sentence:</b> The system tests were executed on 2 December 2026 against commit 6002663 in a clean deployment that mirrors the Dockerfile, "
      "using fictional test data; the execution record, scripts and evidence are kept in the repository under docs/testing and must be re-run on the final tagged revision.</p>",
      "<p><b>Remaining for the team:</b> name the reviewer in the Tester row; re-run the scripts on the final tagged revision if anything changes after 6002663; "
      "decide on D-45, D-48 and D-49 before submission.</p>",
      "</body></html>"]
open(OUT_HTML, "w").write("\n".join(h))
print(count, len(res), "records")
