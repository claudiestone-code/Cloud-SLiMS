<?php
/**
 * Signed-in member screens using the existing SLiMS loan, reservation and bookmark records.
 *
 * My library: catalog search, counts and a short due-date summary.
 * My loans: the full loan table, loan history and their downloads (current loans and history tabs).
 * Account alerts (pending or expired membership) show on every screen. The welcome text is on My library only.
 */
require_once dirname(__DIR__) . '/functions.php';
$memberUrl = static fn(string $view) => ux_page_url(['p' => 'member', 'sec' => $view]);
$views = [
    'dashboard' => __('My library'),
    'current_loan' => __('My loans'),
    'loan_history' => __('Loan history'),
    'reservations' => __('My reservations'),
    'title_basket' => __('My reservations'),
    'my_account' => __('Profile'),
    'bookmark' => __('Bookmarks'),
];
$section = isset($views[$section]) ? $section : 'dashboard';
$memberId = (string)$_SESSION['mid'];
$database = \SLiMS\DB::getInstance();
$reservations = [];
$reservationCutoff = date('Y-m-d 00:00:00', strtotime('-' . max(0, (int)$sysconf['reserve_expire_periode']) . ' days'));
if (in_array($section, ['dashboard', 'reservations', 'title_basket'], true) && !empty($sysconf['reserve_direct_database'])) {
    $query = $database->prepare('SELECT r.biblio_id, r.item_code, r.reserve_date, b.title, b.opac_hide
        FROM reserve AS r LEFT JOIN biblio AS b ON r.biblio_id = b.biblio_id
        WHERE r.member_id = ? ORDER BY r.reserve_date DESC');
    $query->execute([$memberId]);
    $reservations = $query->fetchAll(\PDO::FETCH_ASSOC);
}
// counts that decide between the list and its empty state
$memberCount = static function (string $sql) use ($database, $memberId): int {
    $query = $database->prepare($sql);
    $query->execute([$memberId]);
    return (int)$query->fetchColumn();
};
$loanCount = $memberCount('SELECT COUNT(*) FROM loan WHERE member_id = ? AND is_lent = 1 AND is_return = 0');
$historyCount = $memberCount('SELECT COUNT(*) FROM loan WHERE member_id = ? AND is_lent = 1 AND is_return = 1');
$bookmarkCount = $memberCount('SELECT COUNT(*) FROM biblio_mark WHERE member_id = ?');
$basketCount = is_array($_SESSION['m_mark_biblio'] ?? null) ? count($_SESSION['m_mark_biblio']) : 0;
?>
<div class="ux-member-workspace" id="member_content">
    <div class="ux-page-heading">
        <h1 class="ux-page-title"><?= $section === 'dashboard' ? ux_e(sprintf(__('Welcome, %s'), $_SESSION['m_name'] ?? '')) : ux_e($views[$section]) ?></h1>
        <?php if (in_array($section, ['dashboard', 'my_account'], true)): ?>
        <a class="ux-btn ux-btn-outline" href="<?= ux_e($memberUrl('membercard')) ?>" target="_blank" rel="noopener"><?= __('View library card') ?></a>
        <?php endif; ?>
    </div>
    <?php if (!empty($_SESSION['m_membership_pending'])): ?>
        <p class="ux-callout"><?= __('Your membership is pending. Contact the librarian for help.') ?></p>
    <?php elseif (!empty($_SESSION['m_is_expired'])): ?>
        <p class="ux-callout"><?= __('Your membership has expired. Contact the librarian to renew it.') ?></p>
    <?php elseif (!empty($info)): ?>
        <p class="ux-note-text"><?= ux_e(strip_tags($info)) ?></p>
    <?php endif; ?>
    <?php if ($section === 'dashboard'): ?>
        <?php
        $query = $database->prepare('SELECT COUNT(*), COALESCE(SUM(due_date < CURRENT_DATE), 0)
            FROM loan WHERE member_id = ? AND is_lent = 1 AND is_return = 0');
        $query->execute([$memberId]);
        [$loans, $overdue] = $query->fetch(\PDO::FETCH_NUM);
        // the next three loans by due date (overdue ones first)
        $query = $database->prepare('SELECT l.due_date, l.item_code, b.biblio_id, b.title
            FROM loan AS l
            LEFT JOIN item AS i ON l.item_code = i.item_code
            LEFT JOIN biblio AS b ON i.biblio_id = b.biblio_id
            WHERE l.member_id = ? AND l.is_lent = 1 AND l.is_return = 0
            ORDER BY l.due_date ASC LIMIT 3');
        $query->execute([$memberId]);
        $dueRows = $query->fetchAll(\PDO::FETCH_ASSOC);
        ?>
        <p class="ux-note-text"><?= ux_e($ux_welcome ?? '') ?></p>
        <section class="ux-card ux-panel ux-member-search">
            <h2 class="ux-panel-title"><?= __('Find your next book') ?></h2>
            <?php include __DIR__ . '/search-form.php'; ?>
        </section>
        <div class="ux-member-metrics">
            <a class="ux-card ux-panel" href="<?= ux_e($memberUrl('current_loan')) ?>"><strong><?= (int)$loans ?></strong><?= __('Current loans') ?></a>
            <a class="ux-card ux-panel" href="<?= ux_e($memberUrl('current_loan')) ?>"><strong><?= (int)$overdue ?></strong><?= __('Overdue loans') ?></a>
            <a class="ux-card ux-panel" href="<?= ux_e($memberUrl('reservations')) ?>"><strong><?= count($reservations) ?></strong><?= __('Recorded reservations') ?></a>
        </div>
        <section class="ux-card ux-panel" aria-labelledby="member-due-title">
            <h2 class="ux-panel-title" id="member-due-title"><?= __('Due dates') ?></h2>
            <?php if (!$dueRows): ?>
                <p class="ux-empty"><?= __('No current loans.') ?></p>
            <?php else: ?>
                <ul class="ux-due-list">
                <?php foreach ($dueRows as $due): $isOverdue = $due['due_date'] < date('Y-m-d'); ?>
                    <li>
                        <span class="ux-due-title"><?= $due['biblio_id'] !== null && $due['title'] !== null
                            ? '<a href="' . ux_e(ux_book_url((int)$due['biblio_id'])) . '">' . ux_e($due['title']) . '</a>'
                            : ux_e(__('Title unavailable in catalog')) ?></span>
                        <span class="ux-due-date"><?= ux_e($due['due_date']) ?></span>
                        <span class="ux-badge <?= $isOverdue ? 'ux-badge-warning' : 'ux-badge-muted' ?>"><?= $isOverdue ? __('Overdue') : __('On time') ?></span>
                    </li>
                <?php endforeach; ?>
                </ul>
                <a class="ux-btn ux-btn-outline" href="<?= ux_e($memberUrl('current_loan')) ?>"><?= __('All my loans') ?></a>
            <?php endif; ?>
        </section>
    <?php elseif (in_array($section, ['current_loan', 'loan_history'], true)): ?>
        <p class="ux-page-lead"><?= __('Bring books and your library card to the desk for returns or renewals.') ?></p>
        <section class="ux-card ux-panel">
            <div class="ux-panel-actions">
                <a class="ux-btn ux-btn-outline" href="<?= ux_e($memberUrl('current_loan')) ?>"<?= $section === 'current_loan' ? ' aria-current="page"' : '' ?>><?= __('Current loans') ?></a>
                <a class="ux-btn ux-btn-outline" href="<?= ux_e($memberUrl('loan_history')) ?>"<?= $section === 'loan_history' ? ' aria-current="page"' : '' ?>><?= __('Loan history') ?></a>
            </div>
            <?php if ($section === 'current_loan'): ?>
                <?php if ($loanCount === 0): ?>
                    <p class="ux-empty"><?= __('No current loans.') ?></p>
                <?php else: ?>
                    <div class="ux-table-wrap"><?= showLoanList() ?></div>
                <?php endif; ?>
            <?php else: ?>
                <?php if ($historyCount === 0): ?>
                    <p class="ux-empty"><?= __('No loan history yet. Returned books appear here.') ?></p>
                <?php else: ?>
                    <div class="ux-table-wrap"><?= showLoanHist() ?></div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    <?php elseif (in_array($section, ['reservations', 'title_basket'], true)): ?>
        <?php
        // the basket is the SLiMS session basket; its size is the number beside "My reservations" in the menu
        $basketIds = array_values(array_unique(array_map('intval', array_keys(is_array($_SESSION['m_mark_biblio'] ?? null) ? $_SESSION['m_mark_biblio'] : []))));
        $basketTitles = [];
        if ($basketIds) {
            $query = $database->prepare('SELECT biblio_id, title, opac_hide FROM biblio WHERE biblio_id IN (' . implode(',', array_fill(0, count($basketIds), '?')) . ')');
            $query->execute($basketIds);
            foreach ($query->fetchAll(\PDO::FETCH_ASSOC) as $book) $basketTitles[(int)$book['biblio_id']] = $book;
        }
        $basketCountText = static fn(int $n) => $n === 1 ? __('1 title') : sprintf(__('%d titles'), $n);
        $basketHint = __('The number beside “My reservations” in the menu counts the titles in this basket. Nothing is requested until you submit.');
        ?>
        <?php if ($basketIds): ?>
        <section class="ux-card ux-panel ux-basket" aria-labelledby="reservation-basket-title">
            <h2 class="ux-panel-title" id="reservation-basket-title"><?= __('Reservation basket') ?> <span class="ux-basket-count"><?= ux_e($basketCountText(count($basketIds))) ?></span></h2>
            <p class="ux-muted"><?= ux_e($basketHint) ?></p>
            <ul class="ux-basket-list">
                <?php foreach ($basketIds as $id): $book = $basketTitles[$id] ?? null; $visible = $book && (int)$book['opac_hide'] === 0; ?>
                <li class="ux-basket-item">
                    <span class="ux-basket-title"><?php if ($visible): ?><a href="<?= ux_e(ux_book_url($id)) ?>"><?= ux_e($book['title']) ?></a><?php else: ?><?= __('Title unavailable in catalog') ?><?php endif; ?></span>
                    <a class="ux-btn ux-btn-outline ux-btn-sm" href="<?= ux_e(ux_page_url(['p' => 'member', 'sec' => 'reservations', 'rm_biblio' => $id])) ?>"><?= __('Remove') ?><span class="sr-only">: <?= ux_e($visible ? $book['title'] : __('Title unavailable in catalog')) ?></span></a>
                </li>
                <?php endforeach; ?>
            </ul>
            <div class="ux-basket-actions">
                <a class="reserve ux-btn ux-btn-primary" href="<?= ux_e($memberUrl('title_basket')) ?>"><?= __('Submit requests') ?></a>
            </div>
        </section>
        <?php endif; ?>
        <section class="ux-card ux-panel" aria-labelledby="submitted-requests">
            <h2 class="ux-panel-title" id="submitted-requests"><?= __('Submitted requests') ?></h2>
            <p class="ux-muted ux-request-lead"><?= __('Submit requests online and check with the librarian before collecting a copy.') ?></p>
            <?php if ($reservations): ?>
                <div class="ux-table-wrap">
                    <table class="ux-table ux-request-table">
                        <thead><tr><th><?= __('Book') ?></th><th><?= __('Status') ?></th><th><?= __('Requested') ?></th><th><?= __('Copy') ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($reservations as $request): $expired = $request['reserve_date'] < $reservationCutoff; ?>
                        <tr>
                            <td class="ux-req-title"><?php if ($request['title'] !== null && (int)$request['opac_hide'] === 0): ?>
                                <a href="<?= ux_e(ux_book_url((int)$request['biblio_id'])) ?>"><?= ux_e($request['title']) ?></a>
                            <?php else: ?><?= __('Title unavailable in catalog') ?><?php endif; ?></td>
                            <td class="ux-req-status"><span class="ux-badge <?= $expired ? 'ux-badge-muted' : 'ux-badge-info' ?>"><?= $expired ? __('Expired') : __('Requested') ?></span></td>
                            <td class="ux-req-date" data-label="<?= ux_e(__('Requested')) ?>"><?= ux_e(substr((string)$request['reserve_date'], 0, 10)) ?></td>
                            <td class="ux-req-copy" data-label="<?= ux_e(__('Copy')) ?>"><?= ux_e($request['item_code']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="ux-muted"><?= __('No submitted requests are recorded here.') ?></p>
            <?php endif; ?>
        </section>
        <?php if (!$basketIds): ?>
        <section class="ux-card ux-panel ux-basket-empty" aria-labelledby="reservation-basket-title">
            <h2 class="ux-panel-title" id="reservation-basket-title"><?= __('Reservation basket') ?></h2>
            <p class="ux-basket-empty-text"><strong><?= __('Your basket is empty') ?></strong></p>
            <p class="ux-muted"><?= ux_e($basketHint) ?> <a class="ux-link" href="<?= ux_e(ux_page_url(['search' => 'search', 'keywords' => ''])) ?>"><?= __('Find a book') ?></a></p>
        </section>
        <?php endif; ?>
    <?php elseif ($section === 'my_account'): ?>
        <section class="ux-card ux-panel">
            <h2 class="ux-panel-title"><?= __('Member information') ?></h2>
            <div class="ux-table-wrap"><?= showMemberDetail() ?></div>
        </section>
        <?php if (config('auth.sections.member') === 'native'): ?>
            <section class="ux-card ux-panel"><h2 class="ux-panel-title"><?= __('Change password') ?></h2><?= changePassword() ?></section>
        <?php endif; ?>
    <?php else: ?>
        <section class="ux-card ux-panel">
            <?php if ($bookmarkCount === 0): ?>
                <p class="ux-empty"><?= __('No bookmarks yet. Bookmark a title from its book details page.') ?></p>
            <?php else: ?>
                <div class="ux-table-wrap"><?= showBookmarkList() ?></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
