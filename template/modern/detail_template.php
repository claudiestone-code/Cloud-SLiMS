<?php
/**
 * Modern template - book detail page in the public catalog
 * Variables come from lib/detail.inc.php (extracted record detail).
 */
require_once __DIR__ . '/functions.php';

$ux_id = (int)$biblio_id;
// this template is included inside the detail class, so read the globals explicitly
$ux_db = $GLOBALS['dbs'];
$ux_conf = $GLOBALS['sysconf'];
$ux_authors = ux_authors($ux_id);
$ux_copies = ux_copies($ux_id);
$ux_subjects_plain = trim(strip_tags(str_replace('<br />', ', ', (string)$subjects)), " ,\n");
$ux_first_subject = trim(explode(',', $ux_subjects_plain)[0] ?? '');

// status of each copy
$ux_rows = [];
foreach ((array)($copies ?? []) as $ux_copy) {
    $ux_due = null;
    $ux_q = $ux_db->query("SELECT due_date FROM loan WHERE item_code='" . $ux_db->escape_string($ux_copy['item_code']) . "' AND is_lent=1 AND is_return=0 LIMIT 1");
    if ($ux_q && ($ux_d = $ux_q->fetch_row())) $ux_due = $ux_d[0];
    if ($ux_due) {
        $ux_status = [sprintf(__('On loan, due %s'), date($ux_conf['date_format'] ?? 'Y-m-d', strtotime($ux_due))), 'ux-status-loan'];
    } elseif (!empty($ux_copy['no_loan'])) {
        $ux_status = [__('Library use only') . (!empty($ux_copy['item_status_name']) ? ' (' . $ux_copy['item_status_name'] . ')' : ''), 'ux-status-muted'];
    } else {
        $ux_status = [__('Available'), 'ux-status-ok'];
    }
    $ux_rows[] = [
        'code' => $ux_copy['item_code'],
        'location' => implode(' · ', array_filter([trim($ux_copy['location_name'] ?? ''), empty($ux_copy['site']) ? '' : sprintf(__('Shelf %s'), $ux_copy['site'])])),
        'call' => $ux_copy['call_number'] ?? '',
        'status' => $ux_status,
    ];
}

$ux_line1 = array_filter([$ux_authors, $publisher_name ?? '', $publish_year ?? '']);
$ux_line2 = array_filter([
    !empty($isbn_issn) ? 'ISBN ' . $isbn_issn : '',
    $ux_first_subject !== '' ? $ux_first_subject : ($gmd_name ?? ''),
    $call_number ?? '',
]);
[$ux_status_label, $ux_status_class] = ux_copy_status($ux_copies);
$ux_catalog = ux_catalog_return_query();
$ux_reservable = ux_can_reserve($ux_copies);
$ux_signin_url = ux_page_url(['p' => 'login', 'destination' => ux_book_url($ux_id, $ux_catalog)]);

$ux_details = [
    __('Publisher') => trim(($publish_place ? $publish_place . ' : ' : '') . ($publisher_name ?? '')),
    __('Publication year') => $publish_year ?? '',
    __('Edition') => $edition ?? '',
    __('Collation') => $collation ?? '',
    __('Series title') => $series_title ?? '',
    __('Language') => ux_language_label($language_name ?? ''),
    __('ISBN/ISSN') => $isbn_issn ?? '',
    __('Classification') => $classification ?? '',
    __('Call number') => $call_number ?? '',
    __('Media type') => $gmd_name ?? '',
    __('Statement of responsibility') => $sor ?? '',
    __('Specific detail info') => $spec_detail_info ?? '',
];
foreach ((array)($biblio_custom ?? []) as $ux_custom) {
    $ux_details[$ux_custom['label']] = is_array($ux_custom['value']) ? implode(', ', $ux_custom['value']) : (string)$ux_custom['value'];
}
$ux_is_member = utility::isMemberLogin();
$ux_bookmarked = in_array($ux_id, $_SESSION['bookmark'] ?? []) || isset($_SESSION['bookmark'][$ux_id]);
?>
<article class="ux-detail">
    <div class="ux-detail-grid">
      <section class="ux-card ux-detail-head">
        <div class="ux-detail-cover"><?= $image ?></div>
        <div class="ux-detail-main">
            <h1 class="ux-detail-title"><?= ux_e(stripslashes($title)) ?></h1>
            <?php if ($ux_line1): ?><p class="ux-detail-line"><?= implode(' · ', array_map('ux_e', $ux_line1)) ?></p><?php endif; ?>
            <?php if ($ux_line2): ?><p class="ux-detail-line"><?= implode(' · ', array_map('ux_e', $ux_line2)) ?></p><?php endif; ?>
            <div class="ux-detail-actions">
                <?php if ($ux_is_member): ?>
                    <a href="javascript:void(0)" data-id="<?= $ux_id ?>" data-detail="true" class="bookMarkBook ux-btn ux-btn-outline ux-btn-sm"><?= $ux_bookmarked ? __('Bookmarked') : __('Bookmark') ?></a>
                <?php endif; ?>
                <a class="ux-link ux-link-sm openPopUp citationLink" href="index.php?p=cite&amp;id=<?= $ux_id ?>" title="<?= __('Citation') ?>"><?= __('Cite') ?></a>
            </div>
        </div>
      </section>
      <aside class="ux-card ux-panel ux-availability" aria-labelledby="copy-availability">
        <span class="ux-badge <?= $ux_status_class ?>"><?= ux_e($ux_status_label) ?></span>
        <h2 class="ux-panel-title" id="copy-availability">
            <?= ux_e($ux_copies['total'] === 0 ? __('No copies to borrow') : ux_copies_available($ux_copies)) ?>
        </h2>
        <?php if ($ux_copies['shelf'] !== ''): ?><p class="ux-shelf"><?= ux_e(sprintf(__('Shelf %s'), $ux_copies['shelf'])) ?></p><?php endif; ?>
        <?php if (!empty($call_number) && $ux_copies['available'] > 0): ?>
            <p><?= ux_e(sprintf(__('Use call number %s to find the book.'), $call_number)) ?></p>
        <?php endif; ?>
        <?php if ($ux_reservable && $ux_is_member): ?>
            <button type="button" class="add-to-chart-button ux-btn ux-btn-primary ux-btn-block" data-biblio="<?= $ux_id ?>"><?= __('Add to reservation basket') ?></button>
            <p><?= __('Submit your request from My reservations, then collect the copy at the library desk.') ?></p>
        <?php elseif ($ux_reservable): ?>
            <a class="ux-btn ux-btn-primary ux-btn-block" href="<?= ux_e($ux_signin_url) ?>"><?= __('Sign in to reserve') ?></a>
            <p><?= __('After signing in, you’ll return to this book.') ?></p>
        <?php elseif ($ux_copies['total'] === 0): ?>
            <p><?= __('The library has a record for this title. No physical copies have been added yet.') ?></p>
        <?php elseif ($ux_copies['available'] === 0): ?>
            <p><?= __('Ask the librarian about availability.') ?></p>
        <?php endif; ?>
      </aside>
    </div>

    <?php if (!empty(trim(strip_tags((string)$notes)))): ?>
    <section class="ux-card ux-panel">
        <h2 class="ux-panel-title"><?= __('Description') ?></h2>
        <div class="ux-prose"><?= $notes ?></div>
    </section>
    <?php endif; ?>

    <section class="ux-card ux-panel">
        <h2 class="ux-panel-title"><?= __('Copies in the library') ?></h2>
        <?php if ($ux_rows): ?>
        <div class="ux-table-wrap">
            <table class="ux-table">
                <thead><tr><th><?= __('Barcode') ?></th><th><?= __('Location') ?></th><th><?= __('Call number') ?></th><th><?= __('Status') ?></th></tr></thead>
                <tbody>
                <?php foreach ($ux_rows as $ux_row): ?>
                    <tr>
                        <td><?= ux_e($ux_row['code']) ?></td>
                        <td><?= ux_e($ux_row['location']) ?></td>
                        <td><?= ux_e($ux_row['call']) ?></td>
                        <td><span class="ux-status <?= $ux_row['status'][1] ?>"><?= ux_e($ux_row['status'][0]) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p class="ux-muted"><?= __('No copies of this book have been registered yet.') ?></p>
        <?php endif; ?>
    </section>

    <section class="ux-card ux-panel">
        <h2 class="ux-panel-title"><?= __('Book information') ?></h2>
        <dl class="ux-details">
            <?php foreach ($ux_details as $ux_label => $ux_value): if (trim((string)$ux_value) === '') continue; ?>
                <dt><?= ux_e($ux_label) ?></dt><dd><?= ux_e($ux_value) ?></dd>
            <?php endforeach; ?>
            <?php if ($ux_subjects_plain !== ''): ?>
                <dt><?= __('Subjects') ?></dt><dd class="ux-subjects"><?= str_replace('<br />', ' ', (string)$subjects) ?></dd>
            <?php endif; ?>
        </dl>
    </section>

    <?php if (!empty($file_att)): ?>
    <section class="ux-card ux-panel" id="attachment">
        <h2 class="ux-panel-title"><?= __('File attachments') ?></h2>
        <div itemprop="associatedMedia"><?= $file_att ?></div>
    </section>
    <?php endif; ?>

    <?php if (!empty($related)): ?>
    <section class="ux-card ux-panel">
        <h2 class="ux-panel-title"><?= __('Other versions and related titles') ?></h2>
        <div><?= $related ?></div>
    </section>
    <?php endif; ?>

    <?php if (!empty($ux_conf['comment']['enable'])): ?>
    <section class="ux-card ux-panel" id="comment">
        <h2 class="ux-panel-title"><?= __('Comments') ?></h2>
        <?= showComment($ux_id) ?>
        <?php if (!isset($_SESSION['mid'])): ?>
            <a href="index.php?p=login" class="ux-link"><?= __('Log in to post a comment') ?></a>
        <?php endif; ?>
    </section>
    <?php endif; ?>

</article>
