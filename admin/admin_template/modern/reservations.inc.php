<?php
/** Staff reservation list. Access is checked by the circulation report entry point. */
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$search = trim((string)filter_input(INPUT_GET, 'query'));
$status = in_array($_GET['status'] ?? '', ['requested', 'expired'], true) ? $_GET['status'] : '';
$page = is_scalar($_GET['page'] ?? null) ? max(1, (int)$_GET['page']) : 1;
$cutoff = date('Y-m-d 00:00:00', strtotime('-' . max(0, (int)$sysconf['reserve_expire_periode']) . ' days'));
$where = [];
$parameters = [];
if ($search !== '') {
    $where[] = '(b.title LIKE ? OR m.member_name LIKE ? OR r.member_id LIKE ? OR r.item_code LIKE ?)';
    $parameters = array_fill(0, 4, '%' . $search . '%');
}
if ($status !== '') {
    $where[] = $status === 'expired' ? 'r.reserve_date < ?' : 'r.reserve_date >= ?';
    $parameters[] = $cutoff;
}
$from = ' FROM reserve r LEFT JOIN biblio b ON b.biblio_id = r.biblio_id LEFT JOIN member m ON m.member_id = r.member_id';
if ($where) $from .= ' WHERE ' . implode(' AND ', $where);
$db = \SLiMS\DB::getInstance();
$count = $db->prepare('SELECT COUNT(*)' . $from);
$count->execute($parameters);
$total = (int)$count->fetchColumn();
$lastPage = max(1, (int)ceil($total / 20));
$page = min($page, $lastPage);
$rows = $db->prepare('SELECT r.reserve_id, r.member_id, r.item_code, r.reserve_date, m.member_name, b.title'
    . $from . ' ORDER BY r.reserve_date DESC, r.reserve_id DESC LIMIT 20 OFFSET ' . (($page - 1) * 20));
$rows->execute($parameters);
$url = MWB . 'reporting/customs/reserve_list.php';
$pageUrl = static fn(int $number) => $url . '?' . http_build_query(['query' => $search, 'status' => $status, 'page' => $number]);
?>
<div class="ux-quick ux-admin-tool">
    <div class="ux-page-head">
        <h1 class="ux-page-title"><?= __('Reservations') ?></h1>
        <p class="ux-page-lead"><?= __('Review requests before recording checkout at the library desk.') ?></p>
    </div>
    <div class="ux-panel-actions">
        <a class="ux-btn ux-btn-outline" href="<?= $escape($url . '?reportFilters=1') ?>"><?= __('Open reservation report') ?></a>
    </div>
    <section class="ux-card ux-panel">
        <form class="ux-tool-tools submitViaAJAX" action="<?= $escape($url) ?>" method="get" role="search">
            <div class="ux-field">
                <label for="ux-reservation-query"><?= __('Book, member, or barcode') ?></label>
                <input class="ux-input" type="search" name="query" id="ux-reservation-query" value="<?= $escape($search) ?>">
            </div>
            <div class="ux-field">
                <label for="ux-reservation-status"><?= __('Status') ?></label>
                <select class="ux-input" name="status" id="ux-reservation-status">
                    <option value=""><?= __('All statuses') ?></option>
                    <option value="requested"<?= $status === 'requested' ? ' selected' : '' ?>><?= __('Requested') ?></option>
                    <option value="expired"<?= $status === 'expired' ? ' selected' : '' ?>><?= __('Expired') ?></option>
                </select>
            </div>
            <button class="ux-btn ux-btn-primary" type="submit"><?= __('Filter') ?></button>
        </form>
    </section>
    <section class="ux-card ux-panel">
        <h2 class="ux-panel-title"><?= __('Reservation requests') ?></h2>
        <?php if ($total > 0): ?>
        <div class="ux-table-wrap"><table class="ux-table">
            <thead><tr><th><?= __('Book') ?></th><th><?= __('Student') ?></th><th><?= __('Barcode') ?></th><th><?= __('Requested') ?></th><th><?= __('Status') ?></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $record): ?>
                <tr>
                    <td><?= $escape($record['title'] ?? __('Title unavailable')) ?></td>
                    <td><?= $escape($record['member_name'] ?? $record['member_id']) ?><br><small><?= $escape($record['member_id']) ?></small></td>
                    <td><?= $escape($record['item_code']) ?></td>
                    <td><?= $escape($record['reserve_date']) ?></td>
                    <td><?= $record['reserve_date'] < $cutoff ? __('Expired') : __('Requested') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <div class="ux-table-foot">
            <?= $escape(sprintf(__('Page %1$d of %2$d'), $page, $lastPage)) ?>
            <?php if ($page > 1): ?><a class="ux-link" href="<?= $escape($pageUrl($page - 1)) ?>"><?= __('Previous') ?></a><?php endif; ?>
            <?php if ($page < $lastPage): ?><a class="ux-link" href="<?= $escape($pageUrl($page + 1)) ?>"><?= __('Next') ?></a><?php endif; ?>
        </div>
        <?php else: ?>
            <p class="ux-page-lead"><?= $where ? __('No matching requests. Try another search or status.') : __('Submitted requests will appear here.') ?></p>
        <?php endif; ?>
    </section>
</div>
