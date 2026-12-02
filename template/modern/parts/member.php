<?php
/** Signed-in member screens using the existing SLiMS loan and reservation records. */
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
?>
<div class="ux-member-workspace" id="member_content">
    <div class="ux-page-heading">
        <h1 class="ux-page-title"><?= $section === 'dashboard' ? ux_e(sprintf(__('Welcome, %s'), $_SESSION['m_name'] ?? '')) : ux_e($views[$section]) ?></h1>
        <a class="ux-btn ux-btn-outline" href="<?= ux_e($memberUrl('membercard')) ?>" target="_blank" rel="noopener"><?= __('View library card') ?></a>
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
        ?>
        <section class="ux-card ux-panel ux-member-search">
            <h2 class="ux-panel-title"><?= __('Find your next book') ?></h2>
            <?php include __DIR__ . '/search-form.php'; ?>
        </section>
        <div class="ux-member-metrics">
            <a class="ux-card ux-panel" href="<?= ux_e($memberUrl('current_loan')) ?>"><strong><?= (int)$loans ?></strong><?= __('Current loans') ?></a>
            <a class="ux-card ux-panel" href="<?= ux_e($memberUrl('current_loan')) ?>"><strong><?= (int)$overdue ?></strong><?= __('Overdue loans') ?></a>
            <a class="ux-card ux-panel" href="<?= ux_e($memberUrl('reservations')) ?>"><strong><?= count($reservations) ?></strong><?= __('Recorded reservations') ?></a>
        </div>
        <section class="ux-card ux-panel" aria-labelledby="member-loans-title">
            <h2 class="ux-panel-title" id="member-loans-title"><?= __('Current loans') ?></h2>
            <div class="ux-table-wrap"><?= showLoanList(5) ?></div>
        </section>
    <?php elseif (in_array($section, ['current_loan', 'loan_history'], true)): ?>
        <p class="ux-page-lead"><?= __('Bring books and your library card to the desk for returns or renewals.') ?></p>
        <section class="ux-card ux-panel">
            <div class="ux-panel-actions">
                <a class="ux-btn ux-btn-outline" href="<?= ux_e($memberUrl('current_loan')) ?>"<?= $section === 'current_loan' ? ' aria-current="page"' : '' ?>><?= __('Current loans') ?></a>
                <a class="ux-btn ux-btn-outline" href="<?= ux_e($memberUrl('loan_history')) ?>"<?= $section === 'loan_history' ? ' aria-current="page"' : '' ?>><?= __('Loan history') ?></a>
            </div>
            <div class="ux-table-wrap"><?= $section === 'current_loan' ? showLoanList() : showLoanHist() ?></div>
        </section>
    <?php elseif (in_array($section, ['reservations', 'title_basket'], true)): ?>
        <p class="ux-page-lead"><?= __('Submit requests online and check with the librarian before collecting a copy.') ?></p>
        <section class="ux-card ux-panel" aria-labelledby="submitted-requests">
            <h2 class="ux-panel-title" id="submitted-requests"><?= __('Submitted requests') ?></h2>
            <?php if ($reservations): ?>
                <div class="ux-table-wrap">
                    <table class="ux-table">
                        <thead><tr><th><?= __('Book') ?></th><th><?= __('Copy') ?></th><th><?= __('Requested') ?></th><th><?= __('Status') ?></th></tr></thead>
                        <tbody>
                        <?php foreach ($reservations as $request): ?>
                        <tr>
                            <td><?php if ($request['title'] !== null && (int)$request['opac_hide'] === 0): ?>
                                <a href="<?= ux_e(ux_book_url((int)$request['biblio_id'])) ?>"><?= ux_e($request['title']) ?></a>
                            <?php else: ?><?= __('Title unavailable in catalog') ?><?php endif; ?></td>
                            <td><?= ux_e($request['item_code']) ?></td>
                            <td><?= ux_e($request['reserve_date']) ?></td>
                            <td><span class="ux-badge ux-badge-muted"><?= $request['reserve_date'] < $reservationCutoff ? __('Expired') : __('Requested') ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="ux-muted"><?= __('No submitted requests are recorded here.') ?></p>
            <?php endif; ?>
        </section>
        <section class="ux-card ux-panel" aria-labelledby="reservation-basket-title">
            <h2 class="ux-panel-title" id="reservation-basket-title"><?= __('Reservation basket') ?></h2>
            <p class="ux-muted"><?= __('Submit the titles in your basket when you’re ready to request them.') ?></p>
            <div class="ux-table-wrap"><?= showBasket() ?></div>
        </section>
    <?php elseif ($section === 'my_account'): ?>
        <section class="ux-card ux-panel">
            <h2 class="ux-panel-title"><?= __('Member information') ?></h2>
            <div class="ux-table-wrap"><?= showMemberDetail() ?></div>
        </section>
        <?php if (config('auth.sections.member') === 'native'): ?>
            <section class="ux-card ux-panel"><h2 class="ux-panel-title"><?= __('Change password') ?></h2><?= changePassword() ?></section>
        <?php endif; ?>
    <?php else: ?>
        <section class="ux-card ux-panel"><div class="ux-table-wrap"><?= showBookmarkList() ?></div></section>
    <?php endif; ?>
</div>
