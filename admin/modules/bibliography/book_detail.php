<?php
/**
 * Book details - title information and its physical copies
 */

define('INDEX_AUTH', '1');

require '../../../sysconfig.inc.php';
require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-bibliography');
require SB . 'admin/default/session.inc.php';
require SB . 'admin/default/session_check.inc.php';
require SIMBIO . 'simbio_GUI/form_maker/simbio_form_maker.inc.php';
require __DIR__ . '/quick_catalog.inc.php';

use SLiMS\DB;

$can_read = utility::havePrivilege('bibliography', 'r');
$can_write = utility::havePrivilege('bibliography', 'w');
if (!$can_read || ($_SESSION['uid'] != 1 && !utility::haveAccess('bibliography.bibliography-list'))) {
    die('<div class="errorBox">' . __('You don\'t have enough privileges to access this area!') . '</div>');
}
$can_edit_book = $can_write && ($_SESSION['uid'] == 1 || utility::haveAccess('bibliography.bibliography-add'));
$can_edit_copy = $can_write && ($_SESSION['uid'] == 1 || utility::haveAccess('bibliography.item-list'));

$db = DB::getInstance();
$biblio_id = (int)($_GET['id'] ?? $_GET['biblioID'] ?? 0);
$book = $biblio_id > 0 ? qc_book($biblio_id) : null;
if (!$book) {
    die('<div class="errorBox">' . __('This book could not be found. It may have been deleted.') . '</div>');
}

// copies with their loan status and condition
$per_page = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$q = $db->prepare('SELECT COUNT(*) FROM item WHERE biblio_id = ?');
$q->execute([$biblio_id]);
$total = (int)$q->fetchColumn();
$pages = max(1, (int)ceil($total / $per_page));
$page = min($page, $pages);

$has_condition = (bool)$db->query("SHOW COLUMNS FROM item_custom LIKE '" . QC_CONDITION_FIELD . "'")->fetch();
$q = $db->prepare('SELECT i.item_id, i.item_code, i.site, i.item_status_id, s.item_status_name, s.no_loan, loc.location_name,
        l.due_date, ' . ($has_condition ? 'c.`' . QC_CONDITION_FIELD . '`' : 'NULL') . ' AS item_condition
    FROM item AS i
    LEFT JOIN mst_item_status AS s ON s.item_status_id = i.item_status_id
    LEFT JOIN mst_location AS loc ON loc.location_id = i.location_id
    LEFT JOIN loan AS l ON l.item_code = i.item_code AND l.is_lent = 1 AND l.is_return = 0
    ' . ($has_condition ? 'LEFT JOIN item_custom AS c ON c.item_id = i.item_id' : '') . '
    WHERE i.biblio_id = ? ORDER BY i.item_code LIMIT ' . (($page - 1) * $per_page) . ', ' . $per_page);
$q->execute([$biblio_id]);
$copies = $q->fetchAll(\PDO::FETCH_ASSOC);

// summary numbers over all copies (not only this page)
$q = $db->prepare('SELECT
        SUM(CASE WHEN l.loan_id IS NULL AND (s.no_loan IS NULL OR s.no_loan = 0) THEN 1 ELSE 0 END),
        (SELECT site FROM item WHERE biblio_id = ? AND site <> \'\' ORDER BY item_id LIMIT 1)
    FROM item AS i
    LEFT JOIN mst_item_status AS s ON s.item_status_id = i.item_status_id
    LEFT JOIN loan AS l ON l.item_code = i.item_code AND l.is_lent = 1 AND l.is_return = 0
    WHERE i.biblio_id = ?');
$q->execute([$biblio_id, $biblio_id]);
[$available, $shelf] = $q->fetch(\PDO::FETCH_NUM);
$available = (int)$available;

$line1 = array_filter([implode(', ', $book['authors']), $book['publisher_name'] ?? '', $book['publish_year'] ?? '']);
$line2 = array_filter([
    !empty($book['isbn_issn']) ? 'ISBN ' . $book['isbn_issn'] : '',
    $book['topics'][0] ?? ($book['gmd_name'] ?? ''),
    $book['call_number'] ?? '',
]);
$line3 = [
    $total === 1 ? __('1 copy') : sprintf(__('%d copies'), $total),
    sprintf(__('%d available'), $available),
];
if ($shelf) $line3[] = __('Shelf') . ' ' . $shelf;

$status_label = static function (array $c): array {
    if (!empty($c['due_date'])) return [__('On loan'), 'ux-status-loan', sprintf(__('Due %s'), $c['due_date'])];
    if (!empty($c['no_loan'])) return [__($c['item_status_name']), 'ux-status-muted', __('Not for loan')];
    if (!empty($c['item_status_name'])) return [__($c['item_status_name']), '', ''];
    return [__('Available'), '', ''];
};
$self = MWB . 'bibliography/book_detail.php?id=' . $biblio_id;
?>
<?php include __DIR__ . '/quick_catalog_css.inc.php'; ?>
<div class="ux-quick">
    <div class="ux-page-head">
        <h1 class="ux-page-title"><?= __('Book details') ?></h1>
        <p class="ux-page-lead"><?= __('Review title information and inventory.') ?></p>
    </div>

    <section class="ux-card ux-panel ux-book-head">
        <h2 class="ux-book-title"><?= qc_e($book['title']) ?></h2>
        <?php if ($line1): ?><p class="ux-book-line"><?= implode(' · ', array_map('qc_e', $line1)) ?></p><?php endif; ?>
        <?php if ($line2): ?><p class="ux-book-line"><?= implode('<span class="ux-sep" aria-hidden="true"></span>', array_map('qc_e', $line2)) ?></p><?php endif; ?>
        <p class="ux-book-line"><?= implode(' · ', array_map('qc_e', $line3)) ?></p>
        <div class="ux-actions">
            <?php if ($can_edit_book): ?>
                <a class="ux-btn ux-btn-outline" href="<?= MWB ?>bibliography/book_add.php?id=<?= $biblio_id ?>"><?= __('Edit book') ?></a>
            <?php endif; ?>
            <?php if ($can_edit_copy): ?>
                <a class="ux-btn ux-btn-primary" href="<?= MWB ?>bibliography/copy_add.php?biblioID=<?= $biblio_id ?>"><?= __('Add physical copy') ?></a>
            <?php endif; ?>
            <?php if ($can_edit_book): ?>
                <a class="ux-link ux-full-form" href="<?= MWB ?>bibliography/index.php" postdata="itemID=<?= $biblio_id ?>&amp;detail=true"><?= __('Open full cataloguing form') ?></a>
            <?php endif; ?>
        </div>
    </section>

    <section class="ux-card ux-panel">
        <h2 class="ux-panel-title"><?= __('Physical copies') ?></h2>
        <div class="ux-table-wrap">
            <table class="ux-table">
                <thead>
                    <tr>
                        <th><?= __('Barcode') ?></th>
                        <th><?= __('Title') ?></th>
                        <th><?= __('Location') ?></th>
                        <th><?= __('Condition') ?></th>
                        <th><?= __('Status') ?></th>
                        <th><?= __('Action') ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$copies): ?>
                    <tr><td colspan="6" class="ux-empty-row"><?= __('No physical copies yet. Use "Manage copies" to register the first one.') ?></td></tr>
                <?php endif; ?>
                <?php foreach ($copies as $c): [$st, $st_class, $st_hint] = $status_label($c); ?>
                    <tr>
                        <td><?= qc_e($c['item_code']) ?></td>
                        <td><?= qc_e(mb_strimwidth($book['title'], 0, 40, '…')) ?></td>
                        <td><?= qc_e($c['site'] ?: ($c['location_name'] ?? '-')) ?></td>
                        <td><?= qc_e($c['item_condition'] ?: '-') ?></td>
                        <td><span class="<?= $st_class ?>"<?= $st_hint ? ' title="' . qc_e($st_hint) . '"' : '' ?>><?= qc_e($st) ?></span></td>
                        <td class="ux-col-action">
                            <?php if ($can_edit_copy): ?><a href="<?= MWB ?>bibliography/copy_add.php?itemID=<?= (int)$c['item_id'] ?>"><?= __('Edit') ?></a><?php else: ?>-<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="ux-table-foot">
            <span><?= $total === 1 ? __('Showing 1 record') : sprintf(__('Showing %d records'), $total) ?></span>
            <span aria-hidden="true">·</span>
            <?php if ($page > 1): ?><a href="<?= qc_e($self . '&page=' . ($page - 1)) ?>"><?= __('Previous') ?></a><?php else: ?><span><?= __('Previous') ?></span><?php endif; ?>
            <span><?= $page ?></span>
            <?php if ($page < $pages): ?><a href="<?= qc_e($self . '&page=' . ($page + 1)) ?>"><?= __('Next') ?></a><?php else: ?><span><?= __('Next') ?></span><?php endif; ?>
        </div>
    </section>
</div>
