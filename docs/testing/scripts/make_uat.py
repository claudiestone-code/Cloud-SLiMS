"""Build the user acceptance test pack (Markdown for the repository, HTML for a printable Google Doc)."""
import html
import sys

OUT_MD, OUT_HTML = sys.argv[1], sys.argv[2]

INTRO = ("This pack is for the acceptance test of the new library system with the people who will use it. "
         "The librarian, school IT and one student volunteer each work through their part on the test service, "
         "write down what happened, and sign at the end. Plan about 90 minutes. Anything marked \"No\" goes into the issue log; "
         "the team fixes it, the participant repeats the step, and only then is the pack signed.")

PREP = [
    "Test service address written on the cover page and opening in the library workstation's browser.",
    "Accounts ready: a librarian account (not admin), the admin account for school IT, and one test student account with a password. No real student data.",
    "The school's loan rules entered in Circulation > Loan Rules / Members > Member Type: loan limit, loan period, fine per day (see Decisions).",
    "The USB barcode scanner plugged into the library workstation.",
    "Printed: one member card for the test student (Members > Member Card Printing) and barcode labels for the copies used in UAT-1 to UAT-3 (Bibliography > Item Barcodes Printing).",
    "For UAT-3: one loan prepared in advance with a due date in the past (the team records which copy).",
    "For UAT-5: a second, separate machine or Docker stack for the restore. Never restore onto the live service.",
    "For UAT-6: the opening dataset loaded and its source counts (titles, copies, members, active loans) on paper.",
    "System > Biblio Indexes: Empty Index, then Re-create Index (after any import, otherwise staff search misses records).",
]

DECISIONS = [
    "Students may sign in to see their own loans (FR12)",
    "Students may reserve books online (FR13)",
    "Searching by ISBN in the public catalog is required for go-live (currently fails, D-45)",
    "Loan limit per student: ______  Loan period: ______ days  Fine per late day: Rp ______",
    "Operational owner of the service (name and position): ______________________",
]

# (id, title, participant, criterion, before, steps[(action, expected)])
SCENARIOS = [
    ("UAT-1", "Add a book and its copies, then find it", "Librarian", "The title and both barcodes are visible and correct.", "Signed in as the librarian.", [
        ("Open Bibliography > Add book. Enter a real book from the shelf: title, author, ISBN, publisher, year, call number. Save.",
         "The Book details page opens and shows what you typed."),
        ("Select Add physical copy. Accept the suggested barcode or scan the label you will stick on the book. Choose the shelf and condition. Save.",
         "The copy appears in the Physical copies table as Available."),
        ("Add a second copy the same way.", "Both barcodes are listed, each Available."),
        ("Try to save a third copy with a barcode that is already used.", "The system refuses: the barcode is already used."),
        ("Open the student catalog in a new window (signed out) and search for the title.", "The book appears with 2 of 2 copies available and the shelf."),
    ]),
    ("UAT-2", "Lend books with the barcode scanner", "Librarian", "A valid loan gets the right due date and the limit is enforced; the scanner fills the right fields.", "Signed in as the librarian at the library workstation, scanner connected. Test student card and copy labels ready.", [
        ("Open Circulation. Without clicking anything, scan the test student's card.", "The student's name and details appear. The cursor jumps to the copy field."),
        ("Scan the first copy from UAT-1.", "It appears in the loan list with due date = today + the agreed loan period."),
        ("Scan copies until the student reaches the loan limit, then scan one more.", "The extra copy is refused with \"Loan Limit Reached!\"."),
        ("Scan a label that is not in the system (or type XX-404 and press Enter).", "\"This Item is not registered in database\"; the list does not change."),
        ("Select Finish Transaction.", "The loans are saved. The Current Loans tab shows them with the right due dates."),
        ("Start a new transaction and type the student number by hand instead of scanning.", "Same result as scanning (use this if a card is damaged)."),
        ("Start a transaction for an expired or blocked test member (if prepared).", "Loan NOT PERMITTED, with the reason."),
    ]),
    ("UAT-3", "Return books, on time and late", "Librarian", "Loans close and the approved fine rule is applied.", "Loans from UAT-2 and the overdue loan prepared by the team.", [
        ("Open Circulation > Quick Return. Scan a copy lent in UAT-2.", "Returned. No fine. The copy shows as Available in the catalog."),
        ("Scan the same copy again.", "\"Already returned\"; nothing else changes."),
        ("Scan the copy of the overdue loan prepared by the team.", "Returned with a fine = days late x the agreed fine per day."),
        ("Open the student's Fines tab in Circulation.", "The fine is listed with the date and the copy."),
    ]),
    ("UAT-4", "Use the catalog on a phone", "Student volunteer (with the librarian)", "Availability is clear. If approved, the student sees their own records only.", "The student's own phone, on the school network or mobile data. Write the phone and browser below.", [
        ("Open the catalog address in the phone's browser and search for a book you know by title.", "The book appears; availability and shelf are readable without zooming."),
        ("Open the book.", "Copies, shelf and status are shown."),
        ("Only if student sign-in is approved: sign in with the test student account and open My loans.", "Only this student's loans and due dates are shown."),
        ("Only if reservations are approved: reserve an available book.", "A confirmation is shown, and the librarian sees the request under Reservations."),
        ("Sign out.", "The sign-in page is shown again."),
    ]),
    ("UAT-5", "Back up and restore", "School IT", "Database and files recover, records reconcile, and sign-in and checkout work.", "Admin account. A second machine or Docker stack that is NOT the live service.", [
        ("On the live service: Data & backups > Run backup now.", "A new backup file appears in Backup history."),
        ("Download it. Copy the images and repository folders from the server as well (the SLiMS backup contains the database only).", "Three items saved on the school's backup storage."),
        ("On the separate stack: start a fresh install, unpack the backup (tar -xzf backup_....sql.tar.gz) and import it: docker exec -i db mariadb -uroot -p<DB_PASS> senayan < backup_....sql. Copy the two folders into the slims container.",
         "The import finishes without errors."),
        ("Sign in on the restored copy. Run System > Biblio Indexes > Re-create Index.", "Sign-in works; searches find books."),
        ("Compare totals with the live service: titles, copies, members, active loans. Open one loan and one attachment.", "Totals match; the loan and the attachment open."),
        ("Write down how long the restore took.", "Time: ______ minutes."),
    ]),
    ("UAT-6", "Check the opening inventory", "Librarian (with school IT)", "Counts and differences are documented and accepted.", "The opening dataset is loaded; source counts are on paper.", [
        ("Note the system totals: titles, copies, members, active loans (Reports or the dashboard).", "Totals written in the table below."),
        ("Compare with the source counts. Spot-check 10 books from the shelf by barcode.", "Each spot-checked book is found with the right title and shelf."),
        ("List every difference and its reason.", "Differences listed and accepted, or sent back for correction."),
    ]),
]

OPEN_ITEMS = [
    ("D-45", "Public catalog does not find books by ISBN or barcode (staff search does)."),
    ("D-48", "The application connects to the database as the administrator account (root)."),
    ("D-49", "A public web address shows the names and photos of the most active borrowers."),
    ("D-50", "After an install or import the search index must be rebuilt (procedure step)."),
]

SIGNERS = ["Librarian", "School IT", "School representative (client)", "Team leader (Miracle Rizaldy Suthelie)"]

# ---------------------------------------------------------------- Markdown
m = ["# User acceptance test pack", "", "SMPN 174 Jakarta library system (Cloud-SLiMS). TEAM INPUT U5.", "",
     "| Item | To fill in |", "| --- | --- |",
     "| Test service address | |", "| Version (commit or tag) | |", "| Date | |", "| Place | |", "| Participants | |", "| Team members present | |", "",
     INTRO, "", "## Before the session (team checklist)", ""] + [f"- [ ] {p}" for p in PREP] + [""]
m += ["## Decisions for the school", "", "| Decision | Yes | No | Initials |", "| --- | --- | --- | --- |"] + [f"| {d} | ☐ | ☐ | |" for d in DECISIONS] + [""]
for sid, title, who, crit, before, steps in SCENARIOS:
    m += [f"## {sid}. {title}", "", f"**Participant:** {who}  ", f"**Acceptance criterion:** {crit}  ", f"**Before you start:** {before}", "",
          "| # | Do this | Expected | OK? | Notes |", "| --- | --- | --- | --- | --- |"]
    m += [f"| {i} | {a} | {e} | ☐ Yes ☐ No | |" for i, (a, e) in enumerate(steps, 1)]
    if sid == "UAT-4":
        m += ["", "Phone and browser used: ______________________"]
    if sid == "UAT-6":
        m += ["", "| Count | Source | System | Difference and reason |", "| --- | --- | --- | --- |",
              "| Titles | | | |", "| Copies | | | |", "| Members | | | |", "| Active loans | | | |"]
    m += ["", f"**{sid} result:** ☐ Accepted ☐ Accepted after retest ☐ Not accepted   Participant's signature: ____________", ""]
m += ["## Issue log", "", "| No. | Scenario and step | What happened | Severity | Fixed by team (date) | Retested OK (date, initials) |",
      "| --- | --- | --- | --- | --- | --- |"] + [f"| {i} | | | | | |" for i in range(1, 9)] + [""]
m += ["## Feedback", "", "What was easy? What was confusing? What would you change before go-live?", "", "_" * 60, "", "_" * 60, ""]
m += ["## Acceptance and sign-off", "",
      "We tested the scenarios above on the version named on the cover page. With the issues in the issue log resolved or accepted below, we accept the system for use at the SMPN 174 Jakarta library.", "",
      "Known open items at the time of testing:", "", "| Item | Description | Must fix before go-live | Accepted for now |", "| --- | --- | --- | --- |"]
m += [f"| {d} | {t} | ☐ | ☐ |" for d, t in OPEN_ITEMS] + ["", "| Role | Name | Signature | Date |", "| --- | --- | --- | --- |"]
m += [f"| {s} | | | |" for s in SIGNERS]
open(OUT_MD, "w").write("\n".join(m) + "\n")

# ---------------------------------------------------------------- HTML for Google Docs
e = lambda s: html.escape(s, quote=False)
box = "&#9744;"
h = ["<html><head><meta charset='utf-8'><style>body{font-family:Arial;font-size:10.5pt} table{border-collapse:collapse;width:100%} "
     "td,th{border:1px solid #777;padding:5px;vertical-align:top;font-size:10pt} th{background:#e8edf5;text-align:left} h2{margin-top:18pt}</style></head><body>",
     "<h1>User acceptance test pack</h1><p><b>SMPN 174 Jakarta library system (Cloud-SLiMS)</b><br>TEAM INPUT U5</p>",
     "<table>"] + [f"<tr><th style='width:30%'>{k}</th><td>&nbsp;</td></tr>" for k in
                   ["Test service address", "Version (commit or tag)", "Date", "Place", "Participants (name, role)", "Team members present"]] + ["</table>",
     f"<p>{e(INTRO)}</p>", "<h2>Before the session (team checklist)</h2><table><tr><th style='width:6%'>Done</th><th>Item</th></tr>"]
h += [f"<tr><td>{box}</td><td>{e(p)}</td></tr>" for p in PREP] + ["</table>"]
h += ["<h2>Decisions for the school</h2><p>The school decides these before or during the session. They change what is tested in UAT-2 to UAT-4.</p>",
      "<table><tr><th>Decision</th><th style='width:8%'>Yes</th><th style='width:8%'>No</th><th style='width:14%'>Initials</th></tr>"]
h += [f"<tr><td>{e(d)}</td><td>{box}</td><td>{box}</td><td>&nbsp;</td></tr>" for d in DECISIONS] + ["</table>"]
for sid, title, who, crit, before, steps in SCENARIOS:
    h += [f"<h2>{sid}. {e(title)}</h2>", f"<p><b>Participant:</b> {e(who)}<br><b>Acceptance criterion:</b> {e(crit)}<br><b>Before you start:</b> {e(before)}</p>",
          "<table><tr><th style='width:4%'>#</th><th style='width:38%'>Do this</th><th style='width:30%'>Expected</th><th style='width:12%'>OK?</th><th>Notes</th></tr>"]
    h += [f"<tr><td>{i}</td><td>{e(a)}</td><td>{e(x)}</td><td>{box} Yes<br>{box} No</td><td>&nbsp;</td></tr>" for i, (a, x) in enumerate(steps, 1)]
    h.append("</table>")
    if sid == "UAT-4":
        h.append("<p>Phone and browser used: ______________________________</p>")
    if sid == "UAT-6":
        h += ["<table><tr><th>Count</th><th>Source</th><th>System</th><th>Difference and reason</th></tr>"] + \
             [f"<tr><td>{c}</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr>" for c in ("Titles", "Copies", "Members", "Active loans")] + ["</table>"]
    h.append(f"<p><b>{sid} result:</b> {box} Accepted &nbsp; {box} Accepted after retest &nbsp; {box} Not accepted &nbsp;&nbsp; Participant's signature: ________________</p>")
h += ["<h2>Issue log</h2><table><tr><th style='width:5%'>No.</th><th>Scenario and step</th><th>What happened</th><th style='width:11%'>Severity</th>"
      "<th style='width:15%'>Fixed by team (date)</th><th style='width:15%'>Retested OK (date, initials)</th></tr>"]
h += [f"<tr><td>{i}</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr>" for i in range(1, 9)] + ["</table>"]
h += ["<h2>Feedback</h2><p>What was easy? What was confusing? What would you change before go-live?</p>",
      "<table><tr><td style='height:90pt'>&nbsp;</td></tr></table>",
      "<h2>Acceptance and sign-off</h2>",
      "<p>We tested the scenarios above on the version named on the cover page. With the issues in the issue log resolved or accepted below, "
      "we accept the system for use at the SMPN 174 Jakarta library.</p><p><b>Known open items at the time of testing</b></p>",
      "<table><tr><th style='width:8%'>Item</th><th>Description</th><th style='width:16%'>Must fix before go-live</th><th style='width:14%'>Accepted for now</th></tr>"]
h += [f"<tr><td>{d}</td><td>{e(t)}</td><td>{box}</td><td>{box}</td></tr>" for d, t in OPEN_ITEMS] + ["</table><p>&nbsp;</p>",
      "<table><tr><th style='width:32%'>Role</th><th>Name</th><th>Signature</th><th style='width:14%'>Date</th></tr>"]
h += [f"<tr><td>{e(s)}</td><td>&nbsp;</td><td style='height:34pt'>&nbsp;</td><td>&nbsp;</td></tr>" for s in SIGNERS] + ["</table></body></html>"]
open(OUT_HTML, "w").write("\n".join(h))
print("ok")
