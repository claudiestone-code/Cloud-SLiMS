<?php
/**
 * Add physical copy / Edit copy - simplified item form
 * One copy = one physical book with its own unique barcode.
 */

define('INDEX_AUTH', '1');

require '../../../sysconfig.inc.php';
require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-bibliography');
require SB . 'admin/default/session.inc.php';
require SB . 'admin/default/session_check.inc.php';
require SIMBIO . 'simbio_GUI/form_maker/simbio_form_maker.inc.php';
require SIMBIO . 'simbio_DB/simbio_dbop.inc.php';
require MDLBS . 'system/biblio_indexer.inc.php';
require __DIR__ . '/quick_catalog.inc.php';

use SLiMS\DB;

$can_read = utility::havePrivilege('bibliography', 'r');
$can_write = utility::havePrivilege('bibliography', 'w');
if (!$can_read || !$can_write || ($_SESSION['uid'] != 1 && !utility::haveAccess('bibliography.item-list'))) {
    die('<div class="errorBox">' . __('You don\'t have enough privileges to access this area!') . '</div>');
}

$db = DB::getInstance();
$item_id = (int)($_POST['itemID'] ?? $_GET['itemID'] ?? 0);
$item = null;
if ($item_id > 0) {
    $q = $db->prepare('SELECT * FROM item WHERE item_id = ?');
    $q->execute([$item_id]);
    $item = $q->fetch(\PDO::FETCH_ASSOC) ?: null;
    if (!$item) die('<div class="errorBox">' . __('This copy could not be found. It may have been deleted.') . '</div>');
}
$biblio_id = (int)($item['biblio_id'] ?? $_GET['biblioID'] ?? 0);
$book = $biblio_id > 0 ? qc_book($biblio_id) : null;

$statuses = $db->query('SELECT item_status_id, item_status_name FROM mst_item_status ORDER BY item_status_name')->fetchAll(\PDO::FETCH_KEY_PAIR);
$coll_types = $db->query('SELECT coll_type_id, coll_type_name FROM mst_coll_type ORDER BY coll_type_name')->fetchAll(\PDO::FETCH_KEY_PAIR);
$locations = $db->query('SELECT location_id, location_name FROM mst_location ORDER BY location_name')->fetchAll(\PDO::FETCH_KEY_PAIR);

/* ---------- save ---------- */
if (isset($_POST['saveCopy'])) {
    if (!simbio_form_maker::isTokenValid()) {
        qc_fail(__('Copy'), __('This form has expired. Please reload the page and try again.'));
    }

    // the book: fixed when editing, otherwise taken from the "Title (#12)" suggestion
    if (!$item) {
        $biblio_id = (int)($_POST['biblioID'] ?? 0);
        if ($biblio_id < 1 && preg_match('/\(#(\d+)\)\s*$/', qc_text('biblioTitle', 1100), $m)) $biblio_id = (int)$m[1];
        $book = $biblio_id > 0 ? qc_book($biblio_id) : null;
    }
    $code = qc_text('itemCode', 20);
    $site = qc_text('site', 50);
    $condition = qc_text('condition', 30);
    $status = qc_text('status', 3);
    $coll_type = (int)($_POST['collType'] ?? 0);
    $location = qc_text('location', 3);

    $errors = [];
    if (!$book) $errors[] = __('Choose the book this copy belongs to from the list.');
    if ($code === '') $errors[] = __('The unique item barcode is required.');
    elseif (!preg_match('/^[A-Za-z0-9\-_.\/]+$/', $code)) $errors[] = __('The barcode may contain only letters, digits, dashes, dots and slashes.');
    else {
        $q = $db->prepare('SELECT COUNT(*) FROM item WHERE item_code = ? AND item_id <> ?');
        $q->execute([$code, $item_id]);
        if ((int)$q->fetchColumn() > 0) $errors[] = sprintf(__('Barcode %s is already used by another copy. Each copy needs its own barcode.'), $code);
    }
    if ($status !== '' && !isset($statuses[$status])) $errors[] = __('Choose a valid availability.');
    if (!in_array($condition, qc_conditions(), true)) $errors[] = __('Choose a valid condition.');
    if ($coll_types && !isset($coll_types[$coll_type])) $coll_type = qc_default_coll_type($biblio_id);
    if ($locations && !isset($locations[$location])) $location = $item['location_id'] ?? array_key_first($locations);
    if ($errors) qc_fail(__('Copy'), $errors);

    $data = [
        'biblio_id' => $biblio_id,
        'item_code' => $code,
        'call_number' => $book['call_number'] ?? null,
        'coll_type_id' => $coll_type ?: null,
        'location_id' => $location ?: null,
        'site' => $site !== '' ? $site : null,
        'item_status_id' => $status !== '' ? $status : '0',
        'last_update' => date('Y-m-d H:i:s'),
    ];
    if ($item) {
        unset($data['biblio_id']);
        $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
        $db->prepare("UPDATE item SET $sets WHERE item_id = ?")->execute(array_merge(array_values($data), [$item_id]));
    } else {
        $data += ['source' => 1, 'input_date' => date('Y-m-d H:i:s'), 'uid' => (int)$_SESSION['uid']];
        $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($data)));
        $db->prepare("INSERT INTO item ($cols) VALUES (" . implode(', ', array_fill(0, count($data), '?')) . ')')->execute(array_values($data));
        $item_id = (int)$db->lastInsertId();
    }
    qc_set_condition($item_id, $condition);

    // keep the search index (copies, locations) up to date
    (new biblio_indexer($dbs))->updateItems($biblio_id);

    writeLog('staff', $_SESSION['uid'], 'bibliography', $_SESSION['realname'] . ($item ? ' update' : ' insert') . ' item data (' . $code . ') with title (' . $book['title'] . ')', 'Item', $item ? 'Update' : 'Add');
    utility::jsToastr(__('Copy'), $item ? __('Copy saved.') : sprintf(__('Copy %s added and ready to borrow.'), $code), 'success');
    qc_go(MWB . 'bibliography/book_detail.php?id=' . $biblio_id);
    exit();
}

/* ---------- form ---------- */
$is_edit = (bool)$item;
$current_condition = $is_edit ? qc_get_condition($item_id) : '';
$v = [
    'code' => $item['item_code'] ?? qc_next_barcode(),
    'site' => $item['site'] ?? '',
    'condition' => $current_condition !== '' ? $current_condition : qc_conditions()[0],
    'status' => $is_edit ? (isset($statuses[$item['item_status_id']]) ? $item['item_status_id'] : '') : '',
    'coll' => (int)($item['coll_type_id'] ?? ($biblio_id ? qc_default_coll_type($biblio_id) : 0)),
    'location' => $item['location_id'] ?? array_key_first($locations),
];
// suggest the shelf used by the other copies of the same book
if (!$is_edit && $biblio_id) {
    $q = $db->prepare("SELECT site FROM item WHERE biblio_id = ? AND site <> '' ORDER BY item_id DESC LIMIT 1");
    $q->execute([$biblio_id]);
    $v['site'] = (string)($q->fetchColumn() ?: '');
}
$cancel_url = $book ? MWB . 'bibliography/book_detail.php?id=' . $biblio_id : MWB . 'bibliography/item.php';
$book_label = $book ? $book['title'] . ($book['authors'] ? ' — ' . $book['authors'][0] : '') : '';
?>
<?php include __DIR__ . '/quick_catalog_css.inc.php'; ?>
<div class="ux-quick">
    <div class="ux-page-head">
        <h1 class="ux-page-title"><?= $is_edit ? __('Edit copy') : __('Add physical copy') ?></h1>
        <p class="ux-page-lead"><?= __('Register a unique physical item, not an ISBN.') ?></p>
    </div>

    <form class="ux-card ux-panel notAJAX" method="post" action="<?= MWB ?>bibliography/copy_add.php" target="blindSubmit" novalidate>
        <h2 class="ux-panel-title"><?= __('Copy information') ?></h2>
        <div id="qc-errors" class="ux-alert ux-alert-danger" role="alert" hidden></div>
        <?= qc_form_token('qc_copy') ?>
        <?php if ($is_edit): ?><input type="hidden" name="itemID" value="<?= $item_id ?>"><?php endif; ?>

        <div class="ux-form-grid">
            <div class="ux-field">
                <label for="qc-book"><?= __('Bibliographic record') ?></label>
                <?php if ($book): ?>
                    <input class="ux-input" id="qc-book" value="<?= qc_e($book_label) ?>" readonly>
                    <input type="hidden" name="biblioID" value="<?= $biblio_id ?>">
                <?php else: ?>
                    <input class="ux-input" id="qc-book" name="biblioTitle" list="qc-books" required placeholder="<?= __('Start typing a title') ?>" autocomplete="off">
                    <?php
                    $books = $db->query('SELECT b.biblio_id, b.title, (SELECT a.author_name FROM biblio_author ba INNER JOIN mst_author a ON a.author_id = ba.author_id WHERE ba.biblio_id = b.biblio_id ORDER BY ba.level LIMIT 1) AS author
                        FROM biblio AS b ORDER BY b.last_update DESC LIMIT 500')->fetchAll(\PDO::FETCH_ASSOC);
                    echo qc_datalist('qc-books', array_map(fn($b) => mb_strimwidth($b['title'], 0, 90, '…') . ($b['author'] ? ' — ' . $b['author'] : '') . ' (#' . $b['biblio_id'] . ')', $books));
                    ?>
                    <div class="ux-hint"><?= __('The book must be added first (Bibliography › Add book).') ?></div>
                <?php endif; ?>
            </div>
            <div class="ux-field">
                <label for="qc-code"><?= __('Unique item barcode') ?></label>
                <input class="ux-input" id="qc-code" name="itemCode" required maxlength="20" value="<?= qc_e($v['code']) ?>" autocomplete="off">
            </div>
            <div class="ux-field">
                <label for="qc-site"><?= __('Shelf location') ?></label>
                <input class="ux-input" id="qc-site" name="site" maxlength="50" placeholder="<?= __('For example A-03') ?>" value="<?= qc_e($v['site']) ?>">
            </div>
            <div class="ux-field">
                <label for="qc-condition"><?= __('Condition') ?></label>
                <select class="ux-select" id="qc-condition" name="condition">
                    <?php foreach (qc_conditions() as $c): ?>
                        <option value="<?= qc_e($c) ?>"<?= $c === $v['condition'] ? ' selected' : '' ?>><?= qc_e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ux-field">
                <label for="qc-status"><?= __('Availability') ?></label>
                <select class="ux-select" id="qc-status" name="status">
                    <option value=""<?= $v['status'] === '' ? ' selected' : '' ?>><?= __('Available') ?></option>
                    <?php foreach ($statuses as $id => $name): ?>
                        <option value="<?= qc_e($id) ?>"<?= (string)$id === (string)$v['status'] ? ' selected' : '' ?>><?= qc_e(__($name)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($coll_types): ?>
            <div class="ux-field">
                <label for="qc-coll"><?= __('Collection type') ?></label>
                <select class="ux-select" id="qc-coll" name="collType">
                    <?php foreach ($coll_types as $id => $name): ?>
                        <option value="<?= (int)$id ?>"<?= (int)$id === $v['coll'] ? ' selected' : '' ?>><?= qc_e($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="ux-hint"><?= __('Loan rules can differ per collection type.') ?></div>
            </div>
            <?php endif; ?>
            <?php if (count($locations) > 1): ?>
            <div class="ux-field">
                <label for="qc-location"><?= __('Library location') ?></label>
                <select class="ux-select" id="qc-location" name="location">
                    <?php foreach ($locations as $id => $name): ?>
                        <option value="<?= qc_e($id) ?>"<?= (string)$id === (string)$v['location'] ? ' selected' : '' ?>><?= qc_e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php elseif ($locations): ?>
                <input type="hidden" name="location" value="<?= qc_e(array_key_first($locations)) ?>">
            <?php endif; ?>
        </div>

        <div class="ux-form-actions">
            <button class="ux-btn ux-btn-primary" type="submit" name="saveCopy" value="1"><?= __('Save copy') ?></button>
            <a class="ux-btn ux-btn-outline" href="<?= qc_e($cancel_url) ?>"><?= __('Cancel') ?></a>
        </div>
    </form>
</div>
