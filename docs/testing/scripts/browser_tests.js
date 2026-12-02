// Cloud-SLiMS browser tests: TC-16, TC-29 (simulated scanner), TC-30, REG-01 and evidence screenshots.
// Usage: TC_BASE=... TC_DB=... TC_ADMIN_PASS=... node browser_tests.js <out.json> <screenshot dir>
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const B = process.env.TC_BASE.replace(/\/$/, '');
const DB = process.env.TC_DB;
const PW = process.env.TC_ADMIN_PASS;
const OUT = process.argv[2] || 'results_browser.json';
const SHOTS = process.argv[3] || 'evidence';
fs.mkdirSync(SHOTS, { recursive: true });
const results = [];
const sql = (q) => execFileSync('mysql', ['-N', DB, '-e', q]).toString().trim();
const now = () => new Date().toISOString().replace('T', ' ').slice(0, 19);
function record(id, req, scenario, expected, actual, outcome, evidence, steps, note = '') {
  results.push({ id, req, scenario, expected, steps, actual, outcome, evidence, note, time: now() });
  console.log(id.padEnd(7), outcome.padEnd(8), scenario, '->', actual.slice(0, 120));
}

async function signin(page, id, pw) {
  await page.goto(B + '/index.php?p=login', { waitUntil: 'networkidle' });
  await page.fill('#loginID', id);
  await page.fill('#loginPassword', pw);
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}), page.click('form.ux-form [type=submit]')]);
}
const shot = async (page, name, full = false) => { const f = path.join(SHOTS, name + '.png'); await page.screenshot({ path: f, fullPage: full }); return f; };
const loanFrame = (page) => page.frames().find((f) => /circulation\/(loan|loan_list)\.php/.test(f.url()));

async function startCirculation(page, member, how) {
  await page.goto(B + '/admin/index.php?mod=circulation', { waitUntil: 'networkidle' });
  await page.click('#memberID');
  if (how === 'manual') { await page.keyboard.type(member, { delay: 150 }); await page.click('#start'); }
  else { await page.keyboard.type(member, { delay: 5 }); await page.keyboard.press('Enter'); }
  await page.waitForTimeout(1500);
}
async function scanItem(page, code, how) {
  const f = loanFrame(page);
  await f.waitForSelector('#tempLoanID');
  await f.click('#tempLoanID');
  if (how === 'manual') { await f.type('#tempLoanID', code, { delay: 150 }); await f.click('input[type=submit]'); }
  else { await page.keyboard.type(code, { delay: 5 }); await page.keyboard.press('Enter'); }
  await page.waitForTimeout(1500);
}
const frameText = async (page) => { const f = loanFrame(page); return f ? (await f.locator('body').innerText()).replace(/\s+/g, ' ') : ''; };

(async () => {
  const browser = await chromium.launch();
  const dialogs = [];
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
  const page = await ctx.newPage();
  page.on('dialog', (d) => { dialogs.push(d.message()); d.accept(); });
  await signin(page, 'admin', PW);

  // ---------------- TC-16: manual entry (typed slowly, mouse clicks) versus scanner-style entry
  await startCirculation(page, '1740850', 'manual');
  const manualMember = (await page.locator('body').innerText()).includes('Rizky Ananda');
  await scanItem(page, 'B00005', 'manual');
  const manualItem = (await frameText(page)).includes('B00005');
  await shot(page, 'TC-16-manual-entry');
  await page.click('#circFinish'); await page.waitForTimeout(1500);
  dialogs.length = 0;
  await startCirculation(page, '1740840', 'manual');
  await scanItem(page, 'B00006', 'manual');
  const manualExpired = (await frameText(page)) + ' ' + (await page.locator('body').innerText()) + ' ' + dialogs.join(' ');
  await shot(page, 'TC-16-expired-member-blocked');
  const expiredBlocked = /Loan NOT PERMITTED! Membership already EXPIRED/i.test(manualExpired);
  await page.click('#circFinish').catch(() => {}); await page.waitForTimeout(1000);
  const loan16 = sql("SELECT COUNT(*) FROM loan WHERE member_id='1740850' AND item_code='B00005' AND is_return=0");
  const loanExp = sql("SELECT COUNT(*) FROM loan WHERE member_id='1740840'");
  record('TC-16', 'FR9', 'Enter member and copy codes manually', 'Same eligibility checks as scanned input.',
    `Typed by hand with mouse clicks: member 1740850 opened (${manualMember}), copy B00005 added (${manualItem}), loan saved (${loan16} row). ` +
    `Expired member 1740840 typed by hand: blocked with the same "Membership already EXPIRED" check (${expiredBlocked}); loans for 1740840: ${loanExp}.`,
    manualMember && manualItem && loan16 === '1' && expiredBlocked && loanExp === '0' ? 'Pass' : 'Fail',
    [`manual member + copy -> loan rows ${loan16}`, `expired member, typed -> ${expiredBlocked ? 'blocked (EXPIRED)' : manualExpired.slice(0, 120)}`, 'screenshots TC-16-manual-entry.png, TC-16-expired-member-blocked.png'],
    ['Circulation: click the member field and type 1740850 slowly, click Start checkout', 'Type B00005 in the copy field and click the button', 'Finish', 'Repeat with expired member 1740840']);

  // ---------------- TC-29: keyboard-wedge scanner simulation (fast typing + Enter, no mouse after start)
  await page.goto(B + '/admin/index.php?mod=circulation', { waitUntil: 'networkidle' });
  const memberFocus = await page.evaluate(() => document.activeElement && document.activeElement.id);
  await startCirculation(page, '1740839', 'scanner');
  const scanMember = (await page.locator('body').innerText()).includes('Budi Santoso');
  const f = loanFrame(page);
  await f.waitForSelector('#tempLoanID');
  const itemFocus = await f.evaluate(() => document.activeElement && document.activeElement.id);
  await page.keyboard.type('B00009', { delay: 5 }); await page.keyboard.press('Enter'); await page.waitForTimeout(1500);
  const scanItemOk = (await frameText(page)).includes('B00009');
  await shot(page, 'TC-29-scanner-simulation');
  await page.click('#circFinish'); await page.waitForTimeout(1500);
  const loan29 = sql("SELECT COUNT(*) FROM loan WHERE member_id='1740839' AND item_code='B00009' AND is_return=0");
  record('TC-29', 'NFR4', 'Check school workstation and USB scanner', 'Complete card and copy codes enter the intended fields.',
    `Simulated only (no physical scanner): codes typed at scanner speed and ended with Enter. Cursor starts in the member field: ${memberFocus === 'memberID'}. ` +
    `After the card scan the cursor is in the copy field: ${itemFocus === 'tempLoanID'}. Member found: ${scanMember}; copy B00009 added: ${scanItemOk}; loan saved: ${loan29} row.`,
    'Partial',
    [`focus on load: ${memberFocus}`, `focus after member scan: ${itemFocus}`, `loan rows: ${loan29}`, 'screenshot TC-29-scanner-simulation.png'],
    ['Open Circulation', 'Send 1740839 + Enter at scanner speed', 'Send B00009 + Enter at scanner speed', 'Finish'],
    'The real check with the school scanner and workstation is UAT-2 / TEAM INPUT U5.');

  // ---------------- TC-30: desktop and phone sizes (Chromium)
  const pages = [['home', '/'], ['search', '/index.php?search=search&keywords=Linux'], ['detail', '/index.php?p=show_detail&id=2'],
    ['login', '/index.php?p=login']];
  const staffPages = [['admin-overview', '/admin/index.php'], ['admin-circulation', '/admin/index.php?mod=circulation'],
    ['admin-bibliography', '/admin/index.php?mod=bibliography']];
  const rows = []; let ok30 = true;
  for (const [label, vp] of [['desktop 1366x768', { viewport: { width: 1366, height: 768 } }], ['phone 390x844', { ...devices['iPhone 13'], defaultBrowserType: undefined }]]) {
    const c = await browser.newContext(vp);
    const pg = await c.newPage(); const errors = [];
    pg.on('pageerror', (e) => errors.push(e.message));
    pg.on('dialog', (d) => d.accept());
    const check = async (name, url) => {
      const resp = await pg.goto(B + url, { waitUntil: 'networkidle' });
      await pg.waitForTimeout(500);
      const over = await pg.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
      const good = resp.status() === 200 && over <= 1;
      if (!good) ok30 = false;
      rows.push(`${label} ${name}: HTTP ${resp.status()}, horizontal overflow ${over}px`);
      await shot(pg, `TC-30-${label.split(' ')[0]}-${name}`);
    };
    for (const [n, u] of pages) await check(n, u);
    await signin(pg, '1740838', 'Student#2026');
    await check('member-area', '/index.php?p=member');
    await pg.goto(B + '/index.php?p=member&logout=1');
    await signin(pg, 'admin', PW);
    for (const [n, u] of staffPages) await check(n, u);
    if (errors.length) { ok30 = false; rows.push(`${label} script errors: ${errors.join(' | ')}`); }
    await c.close();
  }
  record('TC-30', 'NFR5', 'Check supported desktop and phone browsers', 'Core pages render and work at expected viewport sizes.',
    `Chromium at 1366x768 and at phone size (390x844): ${rows.length} page checks, all HTTP 200 without horizontal scrolling or script errors: ${ok30}. Firefox and Safari were not available in the test environment.`,
    ok30 ? 'Partial' : 'Fail', rows, ['Open the public, member and staff pages at desktop and phone sizes'],
    'Pass for Chromium (Chrome/Edge engine). Firefox and Safari still need a manual check (UAT-4 on a student phone).');

  // ---------------- REG-01: Back button after sign-in, then log out (D-44)
  {
    const c = await browser.newContext(); const pg = await c.newPage(); const seen = []; const al = [];
    pg.on('framenavigated', (fr) => { if (fr === pg.mainFrame()) seen.push(fr.url().replace(B, '')); });
    pg.on('dialog', (d) => { al.push(d.message()); d.accept(); });
    await signin(pg, 'admin', PW);
    await pg.goBack().catch(() => {}); await pg.waitForTimeout(2000);
    await pg.goto(B + '/admin/index.php', { waitUntil: 'networkidle' });
    await pg.goto(B + '/admin/logout.php'); await pg.waitForTimeout(2500);
    const before = seen.length; await pg.waitForTimeout(4000); const after = seen.length;
    const finalUrl = pg.url().replace(B, '');
    await shot(pg, 'REG-01-after-logout');
    const loop = after - before > 1;
    record('REG-01', 'FR5', 'Back button after sign-in, then log out (regression for D-44)', 'Ends on the sign-in page, no redirect loop.',
      `Final page ${finalUrl}; page loads in the 4 s after logout: ${after - before}; alerts: ${al.length ? al.join(' | ') : 'none'}.`,
      !loop && /p=login/.test(finalUrl) ? 'Pass' : 'Fail', [`navigation: ${seen.join(' > ')}`, 'screenshot REG-01-after-logout.png'],
      ['Sign in as admin', 'Press Back', 'Open the dashboard again', 'Log out and wait']);
    await c.close();
  }

  // ---------------- evidence screenshots for HTTP-tested cases
  {
    const c = await browser.newContext({ viewport: { width: 1366, height: 900 } }); const pg = await c.newPage();
    pg.on('dialog', (d) => d.accept());
    await signin(pg, 'admin', PW); await shot(pg, 'TC-01-staff-dashboard');
    await pg.goto(B + '/admin/logout.php'); await pg.waitForTimeout(1500);
    await signin(pg, 'admin', 'wrong-password'); await shot(pg, 'TC-02-wrong-password');
    await pg.goto(B + '/index.php?search=search&keywords=Cathedral', { waitUntil: 'networkidle' }); await shot(pg, 'TC-05-title-search', true);
    await pg.goto(B + '/index.php?search=search&keywords=0-596-00108-8', { waitUntil: 'networkidle' }); await shot(pg, 'TC-06-isbn-search');
    await pg.goto(B + '/index.php?p=api/member/top', { waitUntil: 'networkidle' }); await shot(pg, 'TC-31-public-member-api');
    await signin(pg, '1740839', 'Student#2026');
    await pg.goto(B + '/index.php?p=member&sec=reservations', { waitUntil: 'networkidle' }); await shot(pg, 'TC-21-member-reservations');
    await pg.goto(B + '/index.php?p=member&logout=1');
    await signin(pg, 'admin', PW);
    await pg.goto(B + '/admin/index.php?mod=circulation&page=reserve_list', { waitUntil: 'networkidle' }); await pg.waitForTimeout(1000); await shot(pg, 'TC-21-staff-reservations');
    await pg.goto(B + '/admin/index.php?mod=system&page=backup', { waitUntil: 'networkidle' }); await pg.waitForTimeout(1000); await shot(pg, 'TC-22-backup-history');
    await pg.goto(B + '/admin/index.php?mod=circulation&page=fines_list', { waitUntil: 'networkidle' }).catch(() => {});
    await pg.goto(B + '/admin/logout.php'); await pg.waitForTimeout(1500);
    await signin(pg, 'rina', 'Library#2026');
    await pg.goto(B + '/admin/index.php?mod=system', { waitUntil: 'networkidle' }); await pg.waitForTimeout(1000); await shot(pg, 'TC-25-librarian-system-refused');
    await c.close();
  }

  fs.writeFileSync(OUT, JSON.stringify(results, null, 1));
  await browser.close();
})();
