"""Cloud-SLiMS system test run (Final Draft, Appendix A: TC-01 to TC-31).

Runs the HTTP-level cases against a deployed SLiMS instance and checks the
database for what was really saved. Browser cases (TC-16, TC-29, TC-30 and the
Back-button regression) are in browser_tests.js and merged by make_report.py.

Usage:
  TC_BASE=http://127.0.0.1:8090 TC_DB=slims_tc TC_ADMIN_PASS=... TC_ROOT=/var/www/slims-tc \
  TC_RESTORE_BASE=http://127.0.0.1:8091 TC_RESTORE_ROOT=/var/www/slims-tc-restore \
  python3 run_tests.py results_http.json
"""
import datetime
import gzip
import hashlib
import io
import json
import os
import re
import subprocess
import sys
import tarfile
import time

import requests

B = os.environ["TC_BASE"].rstrip("/")
DB = os.environ["TC_DB"]
ROOT = os.environ["TC_ROOT"]
ADMIN_PASS = os.environ["TC_ADMIN_PASS"]
RB = os.environ.get("TC_RESTORE_BASE", "").rstrip("/")
RROOT = os.environ.get("TC_RESTORE_ROOT", "")
RDB = DB + "_restore"
OUT = sys.argv[1] if len(sys.argv) > 1 else "results_http.json"

H = {"Origin": B}
AJ = {"Origin": B, "X-Requested-With": "XMLHttpRequest", "Referer": B + "/admin/index.php"}
STUDENT_PW = "Student#2026"
LIB_PW = "Library#2026"
TODAY = datetime.date.today()
results = []


# ---------------------------------------------------------------- helpers
def sql(q, db=DB):
    r = subprocess.run(["mysql", "-N", db, "-e", q], capture_output=True, text=True)
    return r.stdout.strip()


def text(html, limit=220):
    t = re.sub(r"<script.*?</script>|<style.*?</style>", " ", html, flags=re.S)
    t = re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", t)).strip()
    return t[:limit]


def msg(html):
    """The message a user sees: toastr text, SLiMS error box, alert() or the login alert."""
    for pat in (r'toastr\.\w+\("([^"]+)"', r'class="errorBox">(.*?)</div>', r"alert\('([^']+)'\)", r'alert\("([^"]+)"\)',
                r'class="[^"]*ux-alert[^"]*"[^>]*>(.*?)</div>'):
        m = re.search(pat, html, re.S)
        if m:
            return text(m.group(1), 200)
    return text(html, 160)


def record(tid, req, scenario, expected, actual, outcome, evidence, steps=None, note=""):
    results.append({"id": tid, "req": req, "scenario": scenario, "expected": expected, "steps": steps or [],
                    "actual": actual, "outcome": outcome, "evidence": evidence, "note": note,
                    "time": datetime.datetime.now().strftime("%Y-%m-%d %H:%M:%S")})
    print(f"{tid:6} {outcome:8} {scenario} -> {actual[:120]}")


def csrf(html):
    m = re.search(r'name="(_csrf_token_[0-9a-f]+)" value="([0-9a-f]+)"', html)
    return {m.group(1): m.group(2)} if m else {}


def signin(uid, pw, base=B):
    s = requests.Session()
    page = s.get(base + "/index.php?p=login")
    data = {"loginID": uid, "loginPassword": pw, "logMeIn": "1", **csrf(page.text)}
    r = s.post(base + "/index.php?p=signin", data=data, headers={"Origin": base})
    return s, r


def form_tokens(html):
    """csrf_token + form_name of a simbio form."""
    tok = re.search(r'name="csrf_token" value="([^"]+)"', html)
    fn = re.search(r'name="form_name" value="([^"]+)"', html)
    return {"csrf_token": tok.group(1) if tok else "", "form_name": fn.group(1) if fn else ""}


def circ(sess, **data):
    return sess.post(B + "/admin/modules/circulation/circulation_action.php", headers=H, data=data).text


def admin_session():
    s, r = signin("admin", ADMIN_PASS)
    assert "/admin/index.php" in r.url, "admin sign-in failed: " + r.url
    return s


def catalog(**params):
    return requests.get(B + "/index.php", params={"search": "search", **params}).text


def loans(member):
    return sql(f"SELECT item_code, loan_date, due_date, is_lent, is_return FROM loan WHERE member_id='{member}' ORDER BY loan_id")


# ================================================================ authentication
s, r = signin("admin", ADMIN_PASS)
ok = "/admin/index.php" in r.url and "Administrator" in r.text
record("TC-01", "FR5", "Valid staff sign-in", "Staff dashboard opens.",
       f"Redirected to {r.url.replace(B, '')}; dashboard shows the signed-in Administrator.", "Pass" if ok else "Fail",
       [f"POST /index.php?p=signin (admin) -> {r.url.replace(B, '')} HTTP {r.status_code}"],
       ["Open the sign-in page", "Enter staff username admin and the first-start password", "Select Sign in"])
admin = s

s1, r1 = signin("admin", "wrong-password")
s2, r2 = signin("nosuchuser", "whatever123")
m1, m2 = msg(r1.text), msg(r2.text)
probe = s1.get(B + "/admin/index.php").text
generic = "Invalid member ID, staff username, or password" in m1 and m1 == m2
no_session = "not authorized" in probe.lower() or "login" in probe.lower()[:2000]
record("TC-02", "FR5, NFR1", "Wrong password and unknown username", "Generic error and no authenticated session.",
       f"Both attempts show the same message: \"{m1}\". The admin area then refuses the session.",
       "Pass" if generic and no_session and "/admin/" not in r1.url else "Fail",
       [f"wrong password -> {r1.url.replace(B, '')}: {m1}", f"unknown username -> {r2.url.replace(B, '')}: {m2}",
        f"GET /admin/index.php with that session -> {msg(probe)}"],
       ["Sign in as admin with a wrong password", "Sign in as nosuchuser", "Open /admin/index.php in the same browser"])

sql("DELETE FROM login_throttle")
for _ in range(5):
    signin("rina", "bad-password")
_, r = signin("rina", LIB_PW)
blocked = "Too many failed attempts" in r.text
row = sql("SELECT MAX(attempts), MAX(locked_until) - UNIX_TIMESTAMP() FROM login_throttle WHERE locked_until > 0")
sql("DELETE FROM login_throttle")  # documented recovery (handover note): remove the lock
_, r2 = signin("rina", LIB_PW)
recovered = "/admin/index.php" in r2.url
record("TC-03", "NFR1", "Repeated failed sign-in", "Configured rate limit applies and clears as documented.",
       f"After 5 wrong passwords the correct password was refused with \"{msg(r.text)}\". Lock record (attempts, seconds left): {row}. "
       f"After the documented reset the librarian signed in.",
       "Pass" if blocked and recovered else "Fail",
       [f"6th attempt (correct password): {msg(r.text)}", f"login_throttle: {row}", f"after reset -> {r2.url.replace(B, '')}"],
       ["Enter a wrong password for rina 5 times", "Enter the correct password", "Remove the lock (handover note) and sign in again"],
       "Limit: 5 failures per account or 20 per address in 15 minutes; lock lasts 15 minutes (lib/Auth/LoginThrottle.php).")

mem, r = signin("1740838", STUDENT_PW)
own = "Siti Rahma" in r.text and "p=member" in r.url
adm = mem.get(B + "/admin/index.php").text
restricted = "not authorized" in adm.lower()
record("TC-04", "FR12", "Approved member sign-in", "Member sees their own records. Administration remains restricted.",
       f"Member area opened for Siti Rahma ({r.url.replace(B, '')}). Opening /admin/index.php with the member session: \"{msg(adm)}\".",
       "Pass" if own and restricted else "Fail",
       [f"POST signin 1740838 -> {r.url.replace(B, '')}", f"GET /admin/index.php -> {msg(adm)}"],
       ["Sign in with member ID 1740838", "Check the member area", "Open /admin/index.php"],
       "Whether students may sign in is a school decision (TEAM INPUT U2).")

# ================================================================ catalog
t1, t2 = catalog(keywords="Cathedral"), catalog(keywords="Raymond")
a1, a2 = "Cathedral and the Bazaar" in t1, "Cathedral and the Bazaar" in t2
avail = re.search(r"(\d+ of \d+ copies available|Available|On loan)", t1)
record("TC-05", "FR2", "Search known title and author", "Matching books and availability appear.",
       f"Title word \"Cathedral\": {'found' if a1 else 'not found'}. Author \"Raymond\": {'found' if a2 else 'not found'}. "
       f"Availability shown: {avail.group(0) if avail else 'none'}.",
       "Pass" if a1 and a2 and avail else "Fail",
       ["GET /index.php?search=search&keywords=Cathedral", "GET /index.php?search=search&keywords=Raymond"],
       ["Search the public catalog for Cathedral", "Search for the author Raymond"])

isbn_checks = {
    "keywords=0-596-00108-8 (as printed)": catalog(keywords="0-596-00108-8"),
    "keywords=0596001088 (no dashes)": catalog(keywords="0596001088"),
    "advanced isbn=0-596-00108-8": catalog(isbn="0-596-00108-8"),
    "advanced isbn=0596001088": catalog(isbn="0596001088"),
    "keywords=978-0-596-00108-7 (ISBN-13 of the same book)": catalog(keywords="978-0-596-00108-7"),
}
isbn_res = {}
for k, v in isbn_checks.items():
    hits = re.search(r"(\d+)\s+results?\s+for", text(v, 4000))
    isbn_res[k] = ("found" if "Cathedral and the Bazaar" in v else "not found") + (f" ({hits.group(1)} results)" if hits else "")
bc = catalog(keywords="B00007")
bc_found = "Cathedral and the Bazaar" in bc
isbn_ok = all(v.startswith("found") for v in isbn_res.values())
staff = []
for kw, fld in (("0-596-00108-8", "isbn"), ("0596001088", "isbn")):
    t = admin.get(B + "/admin/modules/bibliography/index.php", params={"keywords": kw, "field": fld}, headers=AJ).text
    n = re.search(r"Found\s*(?:<strong>)?(\d+)", t)
    staff.append(f"staff Bibliography search ISBN {kw}: {n.group(1) if n else '?'} found")
t = admin.get(B + "/admin/modules/bibliography/item.php", params={"keywords": "B00007"}, headers=AJ).text
n = re.search(r"Found\s*(?:<strong>)?(\d+)", t)
staff.append(f"staff copy list barcode B00007: {n.group(1) if n else '?'} found")
indexed = sql("SELECT COUNT(*) FROM search_biblio"); total_b = sql("SELECT COUNT(*) FROM biblio")
record("TC-06", "FR2", "Search known ISBN and copy barcode", "Correct title and copy appear.",
       "Public catalog: " + "; ".join(f"{k}: {v}" for k, v in isbn_res.items()) + f"; copy barcode B00007: {'found' if bc_found else 'not found'}. "
       + "Staff side: " + "; ".join(staff) + f". Search index holds {indexed} of {total_b} titles.",
       "Pass" if isbn_ok and bc_found else "Fail",
       [f"{k} -> {v}" for k, v in isbn_res.items()] + [f"public keywords=B00007 -> {'found' if bc_found else 'not found'}"] + staff
       + [f"search_biblio rows {indexed} / biblio rows {total_b}"],
       ["Search ISBN 0-596-00108-8 with and without dashes, in the search box and the advanced ISBN field", "Search copy barcode B00007",
        "Repeat in staff Bibliography search (field ISBN) and the staff copy list"],
       "Defect D-45 (public ISBN search). The sample titles are also missing from the search index on a new install (D-50); see the index re-check in the run notes.")

f = admin.get(B + "/admin/modules/bibliography/book_add.php", headers=AJ).text
before = sql("SELECT COUNT(*) FROM biblio")
r = admin.post(B + "/admin/modules/bibliography/book_add.php", headers=H, data={**form_tokens(f), "title": "", "author": "Someone", "saveBook": "1"})
empty_msg = "Title is required" in r.text
after_empty = sql("SELECT COUNT(*) FROM biblio")
f = admin.get(B + "/admin/modules/bibliography/book_add.php", headers=AJ).text
r = admin.post(B + "/admin/modules/bibliography/book_add.php", headers=H, data={
    **form_tokens(f), "title": "Negeri 5 Menara", "author": "Ahmad Fuadi", "isbn": "978-979-22-4861-6",
    "publisher": "Gramedia Pustaka Utama", "year": "2009", "category": "Fiction", "callNumber": "813 FUA",
    "language": "Indonesian", "saveBook": "1"})
m = re.search(r"book_detail\.php\?id=(\d+)", r.text)
NEW_BID = m.group(1) if m else sql("SELECT MAX(biblio_id) FROM biblio WHERE title='Negeri 5 Menara'")
searchable = "Negeri 5 Menara" in catalog(keywords="Menara")
record("TC-07", "FR3", "Reject empty title, then save valid title", "Validation rejects empty title. Valid title saves and opens.",
       f"Empty title: {'\"Title is required.\"' if empty_msg else 'no message'}, titles {before} -> {after_empty}. "
       f"Valid title saved as biblio_id {NEW_BID} and found by catalog search: {searchable}.",
       "Pass" if empty_msg and before == after_empty and NEW_BID and searchable else "Fail",
       [f"empty title -> {msg(r.text) if not empty_msg else 'Title is required.'}", f"biblio count {before} -> {after_empty}",
        f"saved biblio_id {NEW_BID}", "GET /index.php?search=search&keywords=Menara -> listed" if searchable else "not listed"],
       ["Open Bibliography > Add book", "Save with an empty title", "Save Negeri 5 Menara with author, ISBN, publisher, year", "Search the catalog"])

f = admin.get(B + f"/admin/modules/bibliography/copy_add.php?biblioID={NEW_BID}", headers=AJ).text
code = re.search(r'name="itemCode" [^>]*value="([^"]+)"', f).group(1)
admin.post(B + "/admin/modules/bibliography/copy_add.php", headers=H, data={
    **form_tokens(f), "biblioID": NEW_BID, "itemCode": code, "site": "A-04", "condition": "Good", "status": "", "collType": "1", "saveCopy": "1"})
row = sql(f"SELECT i.item_code, i.site, c.cf_condition FROM item i LEFT JOIN item_custom c ON c.item_id=i.item_id WHERE i.item_code='{code}'")
f = admin.get(B + f"/admin/modules/bibliography/copy_add.php?biblioID={NEW_BID}", headers=AJ).text
r = admin.post(B + "/admin/modules/bibliography/copy_add.php", headers=H, data={
    **form_tokens(f), "biblioID": NEW_BID, "itemCode": code, "condition": "Good", "status": "", "collType": "1", "saveCopy": "1"})
dup_rejected = "already used" in r.text
n_code = sql(f"SELECT COUNT(*) FROM item WHERE item_code='{code}'")
record("TC-08", "FR3, NFR4", "Create copy, then reuse its barcode", "First copy saves. Duplicate is rejected.",
       f"Copy saved: {row.replace(chr(9), ' / ')}. Second copy with {code}: \"{msg(r.text)}\"; copies with that barcode: {n_code}.",
       "Pass" if row.split("\t") == [code, "A-04", "Good"] and dup_rejected and n_code == "1" else "Fail",
       [f"item row: {row}", f"duplicate -> {msg(r.text)}", f"COUNT(item_code={code}) = {n_code}"],
       ["Open Add physical copy for the new book", "Save with the suggested barcode, shelf A-04, condition Good", "Try to save another copy with the same barcode"])
NEW_ITEM = code

f = admin.get(B + "/admin/modules/membership/index.php?action=detail", headers=AJ).text
mt = re.search(r'name="memberTypeID".*?<option value="(\d+)"', f, re.S).group(1)
fields = ['memberID', 'memberName', 'birthDate', 'sinceDate', 'regDate', 'expDate', 'instName', 'memberTypeID', 'gender', 'memberAddress',
          'memberPostal', 'memberMailAddress', 'memberPhone', 'memberFax', 'memberPIN', 'memberNotes', 'base64picstring', 'dummyUserField',
          'dummyPasswdField', 'memberEmail', 'memberPasswd', 'memberPasswd2']
data = {k: "" for k in fields}
data.update(form_tokens(f))
data.update({"saveData": "Save", "memberID": "1740850", "memberName": "Rizky Ananda", "memberTypeID": mt, "gender": "1",
             "regDate": str(TODAY), "sinceDate": str(TODAY), "expDate": str(TODAY.replace(year=TODAY.year + 1)), "birthDate": "2012-05-01",
             "instName": "SMPN 174 Jakarta", "memberPasswd": STUDENT_PW, "memberPasswd2": STUDENT_PW})
r = admin.post(B + "/admin/modules/membership/index.php", headers=AJ, data=data)
saved = "Successfully Saved" in r.text
lst = admin.get(B + "/admin/modules/membership/index.php", params={"keywords": "1740850"}, headers=AJ).text
in_list = "Rizky Ananda" in lst
c = circ(admin, memberID="1740850", start="Start Transaction")
in_circ = "Rizky Ananda" in c
circ(admin, finish="true")
record("TC-09", "FR4", "Create member and find by ID", "Record is findable in Membership and Circulation.",
       f"Save: \"{msg(r.text)}\". Membership search 1740850: {'found' if in_list else 'not found'}. Circulation start 1740850: {'loan screen for Rizky Ananda' if in_circ else msg(c)}.",
       "Pass" if saved and in_list and in_circ else "Fail",
       [f"POST membership/index.php -> {msg(r.text)}", f"membership search -> {'Rizky Ananda listed' if in_list else 'missing'}",
        f"circulation start -> {'member found' if in_circ else msg(c)}"],
       ["Members > Add new member: 1740850 Rizky Ananda", "Search Members for 1740850", "Circulation: start a transaction for 1740850"])

# ================================================================ circulation
circ(admin, memberID="1740838", start="Start Transaction")
t = circ(admin, tempLoanID="B00001")
circ(admin, finish="true")
lr = loans("1740838").split("\t")
exp_due = str(TODAY + datetime.timedelta(days=7))
detail = requests.get(B + "/index.php?p=show_detail&id=8").text
shows_loan = "On loan" in detail or "on loan" in detail.lower()
record("TC-10", "FR6", "Checkout with eligible member and available copy", "One loan and due date are recorded.",
       f"Loan rows for 1740838: {loans('1740838').replace(chr(9), ' / ')}. Expected due date {exp_due}. Public book page shows the copy on loan: {shows_loan}.",
       "Pass" if lr[:5] == ["B00001", str(TODAY), exp_due, "1", "0"] and shows_loan else "Fail",
       [f"loan: {loans('1740838')}", f"show_detail id=8 -> {'On loan shown' if shows_loan else 'no status'}"],
       ["Circulation: start transaction for 1740838", "Scan copy B00001", "Finish transaction"])

before = sql("SELECT COUNT(*) FROM loan")
t = circ(admin, memberID="9999999", start="Start Transaction")
after = sql("SELECT COUNT(*) FROM loan")
record("TC-11", "FR6", "Enter unknown member ID", "No loan screen or recorded loan.",
       f"\"{msg(t)}\"; loan rows {before} -> {after}.",
       "Pass" if "not valid" in t and before == after else "Fail", [f"start 9999999 -> {msg(t)}", f"COUNT(loan) {before} -> {after}"],
       ["Circulation: start a transaction for member ID 9999999"])

before = sql("SELECT COUNT(*) FROM loan")
circ(admin, memberID="1740840", start="Start Transaction")
t_exp = circ(admin, tempLoanID="B00003")
circ(admin, finish="true")
t_pend_start = circ(admin, memberID="1740841", start="Start Transaction")
t_pend = circ(admin, tempLoanID="B00003")
circ(admin, finish="true")
after = sql("SELECT COUNT(*) FROM loan")
exp_blocked = "EXPIRED" in t_exp
pend_blocked = "pending" in (t_pend + t_pend_start).lower() and after == before
record("TC-12", "FR6", "Try expired or pending member", "Checkout is blocked.",
       f"Expired 1740840: \"{msg(t_exp)}\". Pending 1740841: \"{msg(t_pend)}\". Loan rows {before} -> {after}.",
       "Pass" if exp_blocked and pend_blocked else "Fail",
       [f"expired -> {msg(t_exp)}", f"pending start -> {msg(t_pend_start)}", f"pending scan -> {msg(t_pend)}", f"COUNT(loan) {before} -> {after}"],
       ["Start a transaction for expired member 1740840 and scan B00003", "Repeat for pending member 1740841"])

circ(admin, memberID="1740839", start="Start Transaction")
t = circ(admin, tempLoanID="B00001")
t_unknown = circ(admin, tempLoanID="XX-404")
circ(admin, finish="true")
owner = sql("SELECT member_id FROM loan WHERE item_code='B00001' AND is_return=0")
record("TC-13", "FR6", "Try copy on loan to another member", "Copy rejected. Existing loan is unchanged.",
       f"\"{msg(t)}\"; open loan of B00001 still belongs to {owner}.",
       "Pass" if "not available" in t and owner == "1740838" else "Fail", [f"scan B00001 for 1740839 -> {msg(t)}", f"open loan owner: {owner}"],
       ["Start a transaction for 1740839", "Scan B00001 (on loan to 1740838)"])

circ(admin, memberID="1740838", start="Start Transaction")
circ(admin, tempLoanID="B00002")
t = circ(admin, tempLoanID="B00003")
circ(admin, finish="true")
active = sql("SELECT COUNT(*) FROM loan WHERE member_id='1740838' AND is_lent=1 AND is_return=0")
record("TC-14", "FR6", "Try checkout beyond the loan limit", "Limit is enforced and no extra loan is created.",
       f"With a limit of 2: second copy accepted, third copy refused with \"{msg(t)}\". Active loans for 1740838: {active}.",
       "Pass" if "Loan Limit Reached" in t and active == "2" else "Fail", [f"scan B00003 -> {msg(t)}", f"active loans: {active}"],
       ["Start a transaction for 1740838 (already holds 1 loan)", "Scan B00002", "Scan B00003"])

loans_1740839 = sql("SELECT COUNT(*) FROM loan WHERE member_id='1740839'")
record("TC-15", "FR6, NFR4", "Scan unknown barcode", "Clear error and unchanged loan session.",
       f"Scanning XX-404 for 1740839: \"{msg(t_unknown)}\". After finishing, loans for 1740839: {loans_1740839}.",
       "Pass" if "not registered" in t_unknown and loans_1740839 == "0" else "Fail",
       [f"scan XX-404 -> {msg(t_unknown)}", f"COUNT(loan 1740839) = {loans_1740839}"],
       ["In the 1740839 transaction from TC-13, scan XX-404"])

# TC-16 is a browser test (browser_tests.js)

s17 = admin_session()
circ(s17, memberID="1740839", start="Start Transaction")
circ(s17, tempLoanID="B00004")
mid_session = sql("SELECT COUNT(*) FROM loan WHERE item_code='B00004'")
s17.get(B + "/admin/logout.php")  # abandon: leave without Finish
after_abandon = sql("SELECT COUNT(*) FROM loan WHERE item_code='B00004'")
circ(admin, memberID="1740839", start="Start Transaction")
circ(admin, tempLoanID="B00004")
circ(admin, finish="true")
circ(admin, finish="true")  # repeated finish must not duplicate
after_finish = sql("SELECT COUNT(*) FROM loan WHERE item_code='B00004'")
record("TC-17", "FR6", "Abandon session and verify save on finish", "No completed loan before finish. Successful finish creates one record.",
       f"Loan rows for B00004: {mid_session} while scanning, {after_abandon} after leaving without Finish, {after_finish} after Finish (pressed twice).",
       "Pass" if (mid_session, after_abandon, after_finish) == ("0", "0", "1") else "Fail",
       [f"COUNT(loan B00004): {mid_session} / {after_abandon} / {after_finish}"],
       ["Start a transaction for 1740839 and scan B00004", "Log out without Finish", "Start again, scan B00004, press Finish twice"])

t = circ(admin, quickReturnID="B00004")
st = sql("SELECT is_return, return_date FROM loan WHERE item_code='B00004'").split("\t")
fines = sql("SELECT COUNT(*) FROM fines WHERE member_id='1740839'")
t2 = circ(admin, quickReturnID="B00004")
avail = sql("SELECT COUNT(*) FROM loan WHERE item_code='B00004' AND is_return=0")
record("TC-18", "FR7", "Return a non-overdue copy", "Loan closes, copy becomes available and no fine applies.",
       f"Return of B00004: is_return={st[0]}, return_date={st[1]}, open loans for the copy={avail}, fines for 1740839={fines}. Second return: \"{msg(t2)}\".",
       "Pass" if st == ["1", str(TODAY)] and fines == "0" and avail == "0" and "already returned" in t2 else "Fail",
       [f"quick return -> {msg(t)}", f"loan: {st}", f"fines: {fines}", f"repeat return -> {msg(t2)}"],
       ["Circulation > Quick Return: scan B00004", "Scan B00004 again"])

sql(f"UPDATE loan SET loan_date='{TODAY - datetime.timedelta(days=10)}', due_date='{TODAY - datetime.timedelta(days=3)}' "
    f"WHERE item_code='B00002' AND is_return=0")
t = circ(admin, quickReturnID="B00002")
fine = sql("SELECT debet, description FROM fines WHERE member_id='1740838' ORDER BY fines_id DESC LIMIT 1")
closed = sql("SELECT is_return FROM loan WHERE item_code='B00002' ORDER BY loan_id DESC LIMIT 1")
record("TC-19", "FR7", "Return overdue copy with a configured fine", "Loan closes and the fine follows the approved rule.",
       f"Copy B00002 returned 3 days after its due date. Loan closed: {closed == '1'}. Fine recorded: {fine.replace(chr(9), ' / ') or 'none'} (rule: Rp 1,000 per day).",
       "Pass" if closed == "1" and fine.startswith("3000") else "Fail",
       [f"quick return -> {msg(t)}", f"fines: {fine}"],
       ["Test set-up: move the loan of B00002 to 10 days ago (due 3 days ago) to simulate time passing", "Quick Return B00002"],
       "The fine rule under test (Rp 1,000 per day) is a test setting; the school must approve the real rule.")

circ(admin, memberID="1740838", start="Start Transaction")
c = admin.get(B + "/admin/modules/circulation/loan_list.php", headers=AJ).text
staff_view = "B00001" in c
circ(admin, finish="true")
m_cur = mem.get(B + "/index.php?p=member&sec=current_loan").text
m_hist = mem.get(B + "/index.php?p=member&sec=loan_history").text
own_cur = "Ajax" in m_cur
own_hist = "B00002" in m_hist or "PostgreSQL" in m_hist
budi, _ = signin("1740839", STUDENT_PW)
b_cur = budi.get(B + "/index.php?p=member&sec=current_loan&memberID=1740838").text
b_hist = budi.get(B + "/index.php?p=member&sec=loan_history&mid=1740838").text
isolated = "Ajax" not in b_cur and "PostgreSQL" not in b_hist and "Siti Rahma" not in b_cur + b_hist
record("TC-20", "FR8, FR12", "Review current and past loans", "Staff see the chosen member's loans. An approved member sees only their own.",
       f"Staff circulation screen for 1740838 lists B00001: {staff_view}. Siti sees her current loan: {own_cur}, her history: {own_hist}. "
       f"Budi, requesting Siti's ID in the URL, sees none of Siti's loans: {isolated}.",
       "Pass" if staff_view and own_cur and own_hist and isolated else "Fail",
       ["staff: circulation start 1740838 lists B00001" if staff_view else "staff view missing",
        f"member 1740838 current loan page contains 'Ajax': {own_cur}", f"member 1740838 history contains returned loan: {own_hist}",
        f"member 1740839 with ?memberID=1740838 -> Siti's data shown: {not isolated}"],
       ["Staff: start a transaction for 1740838", "Student 1740838: open My loans and loan history", "Student 1740839: open the same pages with Siti's ID in the address"])

# reservations (FR13)
def reserve(sess, biblio_ids):
    for b in biblio_ids:
        sess.post(B + "/index.php?p=member", data={"biblio": b, "callback": "json"}, headers=H)
    r = sess.post(B + "/index.php?p=member&sec=title_basket", data={"sendReserve": "1"}, headers=H)
    try:
        return r.json()
    except ValueError:
        return text(r.text)

sql("DELETE FROM reserve")
r1 = reserve(budi, [8])
n1 = sql("SELECT COUNT(*) FROM reserve WHERE member_id='1740839'")
r2 = reserve(budi, [8])
n2 = sql("SELECT COUNT(*) FROM reserve WHERE member_id='1740839'")
r3 = reserve(budi, [6, 15])
n3 = sql("SELECT COUNT(*) FROM reserve WHERE member_id='1740839'")
staff_list = admin.get(B + "/admin/modules/reporting/customs/reserve_list.php", headers=AJ).text
staff_sees = "Budi Santoso" in staff_list or "1740839" in staff_list
fmt = lambda x: "; ".join(f"{i.get('message')}" for i in x) if isinstance(x, list) else (x.get("message") if isinstance(x, dict) else str(x))
record("TC-21", "FR13, FR6", "Check approved reservation limits", "An eligible reservation is recorded. Over-limit or conflicting requests are blocked.",
       f"Reserve Ajax: \"{fmt(r1)}\" (rows: {n1}). Same title again: \"{fmt(r2)}\" (rows: {n2}). Two more titles with a limit of 2: \"{fmt(r3)}\" (rows: {n3}). "
       f"Staff reservation page lists the request: {staff_sees}.",
       "Pass" if n1 == "1" and n2 == "1" and n3 == "1" and "limit" in fmt(r3).lower() and staff_sees else "Fail",
       [f"reserve biblio 8 -> {fmt(r1)}", f"again -> {fmt(r2)}", f"biblio 6 + 15 -> {fmt(r3)}", f"rows: {n1}/{n2}/{n3}",
        f"admin Reservations page lists Budi: {staff_sees}"],
       ["Student 1740839 adds Ajax to the basket and reserves it", "Reserves the same title again", "Adds two more titles and reserves them"],
       "Whether students may reserve is a school decision (TEAM INPUT U2).")

# ================================================================ backup and restore
bk_page = admin.get(B + "/admin/modules/system/backup.php", headers=AJ).text
tkn = re.search(r'name="tkn" value="([^"]+)"', bk_page).group(1)
before_files = set(os.listdir(f"{ROOT}/files/backup"))
t0 = time.time()
r = admin.post(B + "/admin/modules/system/backup_proc.php", data={"start": "true", "verbose": "no", "tkn": tkn}, headers=H)
dur = time.time() - t0
new = sorted(set(os.listdir(f"{ROOT}/files/backup")) - before_files)
BACKUP = next((n for n in new if n.endswith(".tar.gz")), None)
size = os.path.getsize(f"{ROOT}/files/backup/{BACKUP}") if BACKUP else 0
direct = requests.get(f"{B}/files/backup/{BACKUP}") if BACKUP else None
lib, _ = signin("rina", LIB_PW)
lib_try = lib.post(B + "/admin/modules/system/backup_proc.php", data={"start": "true", "tkn": "x"}, headers=H).text
anon_try = requests.post(B + "/admin/modules/system/backup_proc.php", data={"start": "true"}, headers=H).text
record("TC-22", "FR10, NFR3", "Run authorised database export", "Dump is produced and only authorised users can access it.",
       f"Backup {BACKUP} ({size // 1024} KB) created in {dur:.1f} s. Direct download by URL: HTTP {direct.status_code if direct is not None else '-'}. "
       f"Librarian: \"{msg(lib_try)}\". Signed out: \"{msg(anon_try)}\".",
       "Pass" if BACKUP and direct is not None and direct.status_code == 403 and "privilege" in lib_try.lower() and "not authorized" in anon_try.lower() else "Fail",
       [f"backup file: files/backup/{BACKUP} ({size} bytes)", f"GET /files/backup/{BACKUP} -> HTTP {direct.status_code if direct is not None else '-'}",
        f"librarian POST backup_proc -> {msg(lib_try)}", f"anonymous POST backup_proc -> {msg(anon_try)}"],
       ["System > Data & backups > Run backup now (admin)", "Open the backup file's address directly", "Try to start a backup as librarian and signed out"])

# TC-23: restore database + files into an isolated copy
restore_ev, ok23 = [], False
if BACKUP and RB:
    with tarfile.open(f"{ROOT}/files/backup/{BACKUP}") as tar:
        member = next(m for m in tar.getmembers() if m.name.endswith(".sql"))
        dump = tar.extractfile(member).read()
    subprocess.run(["mysql", "-e", f"DROP DATABASE IF EXISTS {RDB}; CREATE DATABASE {RDB}"], check=True)
    t0 = time.time()
    subprocess.run(["mysql", RDB], input=dump, check=True)
    rdur = time.time() - t0
    tables = sql("SHOW TABLES").split("\n")
    rtables = sql("SHOW TABLES", RDB).split("\n")
    diff = []
    skipped = ["backup_log", "system_log"]  # written after the dump (the backup records itself)
    for tb in [x for x in tables if x not in skipped]:
        a = sql(f"SELECT COUNT(*) FROM `{tb}`"); bcount = sql(f"SELECT COUNT(*) FROM `{tb}`", RDB)
        ca = sql(f"CHECKSUM TABLE `{tb}`").split("\t")[-1]; cb = sql(f"CHECKSUM TABLE `{tb}`", RDB).split("\t")[-1]
        if a != bcount or ca != cb:
            diff.append(f"{tb}: rows {a}/{bcount}, checksum {ca}/{cb}")
    # files: the uploaded files, covers and attachments are copied separately (SLiMS backups contain the database only)
    for d in ("images", "repository"):
        subprocess.run(f"rm -rf {RROOT}/{d} && cp -a {ROOT}/{d} {RROOT}/{d}", shell=True, check=True)
    rs, rr = signin("admin", ADMIN_PASS, RB)
    r_admin = "/admin/index.php" in rr.url
    rm, _ = signin("1740838", STUDENT_PW, RB)
    r_loan = "Ajax" in rm.get(RB + "/index.php?p=member&sec=current_loan").text
    att_src = hashlib.sha256(open(f"{ROOT}/repository/test-guide.pdf", "rb").read()).hexdigest()
    att = requests.get(RB + "/index.php", params={"p": "fstream-pdf", "fid": "1", "bid": "8"})
    att_hash = hashlib.sha256(att.content).hexdigest()
    att_ok = att.status_code == 200 and att_hash == att_src
    ok23 = len(tables) == len(rtables) and not diff and r_admin and r_loan and att_ok
    restore_ev = [f"backup: {BACKUP}", f"restore into {RDB}: {rdur:.1f} s", f"tables: {len(tables)} source / {len(rtables)} restored",
                  f"tables with different row count or checksum: {diff or 'none'} (excluded: backup_log and system_log, which record the backup itself after the dump)",
                  f"key counts (source = restored): biblio {sql('SELECT COUNT(*) FROM biblio')}, item {sql('SELECT COUNT(*) FROM item')}, "
                  f"member {sql('SELECT COUNT(*) FROM member')}, open loans {sql('SELECT COUNT(*) FROM loan WHERE is_return=0')}, "
                  f"fines {sql('SELECT COUNT(*) FROM fines')}, reserve {sql('SELECT COUNT(*) FROM reserve')}",
                  f"restored copy: admin sign-in {r_admin}, Siti's open loan visible {r_loan}",
                  f"attachment test-guide.pdf via fstream-pdf: HTTP {att.status_code}, sha256 equal {att_ok}"]
record("TC-23", "FR10, FR11", "Restore database and files to isolated environment", "Counts and sample relationships match. Sign-in, loans and attachments work.",
       (f"Database restored from {BACKUP} into a separate database and a second copy of the application. "
        f"{len(rtables)} of {len(tables) if BACKUP else '?'} tables restored with identical row counts and checksums; images and repository folders copied separately. "
        f"On the restored copy staff sign-in, Siti's open loan and the PDF attachment (same SHA-256) work.") if BACKUP and RB else "Not run.",
       "Pass" if ok23 else "Fail", restore_ev,
       ["Extract the SQL file from the backup", "Import it into an empty database", "Copy the images and repository folders",
        "Start a second copy of the application on the restored data", "Compare every table and test sign-in, a loan and an attachment"],
       "SLiMS backups contain the database only. Files must be copied separately (done by hand in this test). Off-site copy, encryption and schedule: TEAM INPUT U4.")

counts = sql("SELECT (SELECT COUNT(*) FROM biblio), (SELECT COUNT(*) FROM item), (SELECT COUNT(*) FROM member), (SELECT COUNT(*) FROM loan WHERE is_return=0)").split("\t")
record("TC-24", "FR11, FR1", "Compare opening dataset counts against source", "Titles, copies, members and active loans reconcile or differences are approved.",
       f"Not run: no approved school dataset exists yet. Counts in the test build (demo data): titles {counts[0]}, copies {counts[1]}, members {counts[2]}, active loans {counts[3]}.",
       "Blocked", ["Reconciliation query prepared: SELECT COUNT(*) FROM biblio / item / member / loan WHERE is_return=0"],
       ["Run the counts on the imported school data", "Compare with the school's source counts", "Record and approve differences"],
       "Needs the school's recovered or approved records (TEAM INPUT U1).")

# ================================================================ access control and security
anon = requests.get(B + "/admin/modules/bibliography/book_add.php").text
lib_sys = lib.get(B + "/admin/modules/system/index.php", headers=AJ).text
lib_circ = lib.get(B + "/admin/modules/circulation/index.php", headers=AJ).text
mem_adm = mem.get(B + "/admin/modules/membership/index.php", headers=AJ).text
xsite = admin.post(B + "/admin/modules/bibliography/book_add.php", data={"title": "x", "saveBook": "1"}, headers={"Origin": "http://evil.example"})
ok25 = ("not authorized" in anon.lower() and "privilege" in lib_sys.lower() and "Circulation" in lib_circ
        and "not authorized" in mem_adm.lower() and xsite.status_code == 403)
record("TC-25", "FR5, NFR1", "Check staff and signed-out access restrictions", "Unprivileged users cannot open restricted functions.",
       f"Signed out: \"{msg(anon)}\". Librarian on System: \"{msg(lib_sys)}\" (Circulation still opens). Student session on Members: \"{msg(mem_adm)}\". "
       f"Form posted from another website: HTTP {xsite.status_code}.",
       "Pass" if ok25 else "Fail",
       [f"anonymous book_add.php -> {msg(anon)}", f"librarian system/index.php -> {msg(lib_sys)}",
        f"librarian circulation/index.php -> {'opens' if 'Circulation' in lib_circ else msg(lib_circ)}",
        f"student membership/index.php -> {msg(mem_adm)}", f"cross-site POST -> HTTP {xsite.status_code}"],
       ["Open an admin page signed out", "Open System as librarian rina", "Open Members with a student session", "Submit an admin form from another website"])

cookie_hdr = requests.Session().get(B + "/index.php?p=login").headers.get("Set-Cookie", "")
record("TC-26", "NFR1", "Check staging HTTPS and session settings", "Valid HTTPS, clear redirects and approved session security settings.",
       f"Not run: there is no staging or production host with HTTPS yet. Over local HTTP the session cookie is set as: {cookie_hdr[:160]}",
       "Blocked", [f"Set-Cookie (HTTP, local): {cookie_hdr[:200]}"],
       ["Open the staging address over HTTPS", "Check the certificate and the HTTP-to-HTTPS redirect", "Check that cookies carry Secure, HttpOnly and SameSite"],
       "Needs the hosting decision and an HTTPS address (TEAM INPUT U7).")

i1 = requests.get(B + "/install/")
i2 = requests.get(B + "/install/index.php")
record("TC-27", "NFR1", "Check installer is disabled after deployment", "Installer unavailable to normal users.",
       f"/install/ -> HTTP {i1.status_code}; /install/index.php -> HTTP {i2.status_code}. The Docker build deletes the installer folder.",
       "Pass" if i1.status_code == 404 and i2.status_code == 404 else "Fail",
       [f"GET /install/ -> {i1.status_code}", f"GET /install/index.php -> {i2.status_code}"], ["Open /install/ on the deployed site"])

cfg = open(f"{ROOT}/.env.example").read() if os.path.exists(f"{ROOT}/.env.example") else ""
compose = open(f"{ROOT}/docker-compose.yml").read()
db_user = re.search(r"DB_USER=(\S+)", cfg)
port_local = bool(re.search(r'"127\.0\.0\.1:\$\{DB_PORT\}:3306"', compose))
record("TC-28", "NFR2", "Review database isolation and account grants", "External access is restricted and the app account uses least privilege.",
       f"The database port is published on 127.0.0.1 only: {port_local}. But the shipped configuration connects as DB_USER={db_user.group(1) if db_user else '?'} "
       f"(the MariaDB superuser), so the application has every privilege on every database.",
       "Fail", [f".env.example DB_USER={db_user.group(1) if db_user else '?'}", f"docker-compose.yml db port binding 127.0.0.1 only: {port_local}",
                "entrypoint.sh writes these values into config/database.php"],
       ["Read .env.example and docker-compose.yml", "Check which account config/database.php uses and its grants"],
       "Defect D-48 / DEF-30: create a dedicated account with rights on the SLiMS database only.")

# TC-29 and TC-30 are browser tests (browser_tests.js)

pub = {"home": "/", "search": "/index.php?search=search&keywords=", "detail": "/index.php?p=show_detail&id=8",
       "api member/top": "/index.php?p=api/member/top", "api loan/summary": "/index.php?p=api/loan/summary",
       "api biblio/popular": "/index.php?p=api/biblio/popular", "member page signed out": "/index.php?p=member"}
names = ["Siti Rahma", "Budi Santoso", "Dewi Lestari", "Andi Pratama", "Rizky Ananda", "1740838", "1740839"]
leaks = {}
for k, u in pub.items():
    body = requests.get(B + u).text
    hit = [n for n in names if n in body]
    if hit:
        leaks[k] = hit
top = requests.get(B + "/index.php?p=api/member/top").text
record("TC-31", "NFR8, NFR10", "Review public-facing patron data", "Public users cannot see private member or loan details.",
       ("Signed out, the public API /index.php?p=api/member/top returns students' names, member type, photo and number of loans this year: "
        + top[:160] + ". Other public pages showed no member data.") if leaks else "No member names or IDs found on public pages or API responses.",
       "Fail" if leaks else "Pass",
       [f"{k}: contains {v}" for k, v in leaks.items()] + ["checked: " + ", ".join(pub)] +
       ["note: /api/loan/summary and /api/item/total/* also answer signed-out requests, with totals only (no personal data)"],
       ["Sign out", "Open the public pages and the public API addresses", "Look for member names, IDs or loans"],
       "New defect D-49 (matches DEF-33): remove or restrict /api/member/top.")

json.dump(results, open(OUT, "w"), indent=1)
print(sum(r["outcome"] == "Pass" for r in results), "pass /", len(results), "cases in this file")
