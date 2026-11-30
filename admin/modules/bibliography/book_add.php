<?php
/**
 * Add book / Edit book - simplified cataloguing form
 * (title-level record; physical copies are added with copy_add.php)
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
require SIMBIO . 'simbio_FILE/simbio_file_upload.inc.php';
require MDLBS . 'system/biblio_indexer.inc.php';
require __DIR__ . '/quick_catalog.inc.php';

use SLiMS\DB;
use SLiMS\Filesystems\Storage;

$can_read = utility::havePrivilege('bibliography', 'r');
$can_write = utility::havePrivilege('bibliography', 'w');
if (!$can_read || !$can_write || ($_SESSION['uid'] != 1 && !utility::haveAccess('bibliography.bibliography-add'))) {
    die('<div class="errorBox">' . __('You don\'t have enough privileges to access this area!') . '</div>');
}

$db = DB::getInstance();
$biblio_id = (int)($_POST['biblioID'] ?? $_GET['id'] ?? 0);
$book = $biblio_id > 0 ? qc_book($biblio_id) : null;
if ($biblio_id > 0 && !$book) {
    die('<div class="errorBox">' . __('This book could not be found. It may have been deleted.') . '</div>');
}

/* ---------- save ---------- */
if (isset($_POST['saveBook'])) {
    if (!simbio_form_maker::isTokenValid()) {
        qc_fail(__('Book'), __('This form has expired. Please reload the page and try again.'));
    }

    $title = qc_text('title', 1000);
    $authors_text = qc_text('author', 500);
    $isbn = qc_text('isbn', 32);
    $publisher = qc_text('publisher', 100);
    $year = qc_text('year', 20);
    $category = qc_text('category', 50);
    $call_number = qc_text('callNumber', 50);
    $language = qc_text('language', 20);
    $description = trim(strip_tags((string)($_POST['description'] ?? '')));

    $errors = [];
    if ($title === '') $errors[] = __('Title is required.');
    if ($year !== '' && !preg_match('/^\d{4}$/', $year)) $errors[] = __('Publication year must be a 4-digit year, for example 2005.');
    if ($isbn !== '' && !preg_match('/^[0-9Xx\- ]{8,32}$/', $isbn)) $errors[] = __('ISBN may contain only digits, X and dashes.');
    if ($errors) qc_fail(__('Book'), $errors);

    $data = [
        'title' => $title,
        'isbn_issn' => $isbn !== '' ? $isbn : null,
        'publisher_id' => qc_publisher_id($publisher),
        'publish_year' => $year !== '' ? $year : null,
        'call_number' => $call_number !== '' ? $call_number : null,
        // "813 HIR" -> classification "813"
        'classification' => preg_match('/^(\d[\d.]*)/', $call_number, $m) ? $m[1] : ($book['classification'] ?? null),
        'language_id' => qc_language_id($language) ?? ($book['language_id'] ?? 'en'),
        'notes' => $description !== '' ? $description : null,
        'last_update' => date('Y-m-d H:i:s'),
    ];

    // cover image (same checks as the full bibliography form)
    if (!empty($_FILES['image']) && !empty($_FILES['image']['size'])) {
        $img_title = mb_substr($title, 0, 70) . '_' . date('YmdHis');
        $upload = Storage::images()->upload('image', function ($images) use ($sysconf) {
            $images->isExtensionAllowed($sysconf['allowed_images']);
            $images->isLimitExceeded($sysconf['max_image_upload'] * 1024);
            if (!empty($images->getError())) $images->destroyIfFailed();
            if (empty($images->getError())) $images->cleanExifInfo();
            $images->sanitizeImageWithGD();
        })->as('docs/' . strtolower('cover_' . preg_replace('/[^a-zA-Z0-9]+/', '-', $img_title)));
        if ($upload->getUploadStatus()) {
            $data['image'] = $upload->getUploadedFileName();
        } else {
            qc_fail(__('Book'), __('The cover image could not be uploaded.') . ' ' . strip_tags((string)$upload->getError()));
        }
    }

    $indexer = new biblio_indexer($dbs);
    if ($book) {
        $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($data)));
        $q = $db->prepare("UPDATE biblio SET $sets WHERE biblio_id = ?");
        $q->execute(array_merge(array_values($data), [$biblio_id]));
    } else {
        $gmd = $db->query("SELECT gmd_id FROM mst_gmd WHERE gmd_name = 'Text' LIMIT 1")->fetchColumn();
        $data += [
            'gmd_id' => $gmd ? (int)$gmd : null,
            'opac_hide' => 0,
            'promoted' => 0,
            'frequency_id' => 0,
            'input_date' => date('Y-m-d H:i:s'),
            'uid' => (int)$_SESSION['uid'],
        ];
        $cols = implode(', ', array_map(fn($k) => "`$k`", array_keys($data)));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $q = $db->prepare("INSERT INTO biblio ($cols) VALUES ($marks)");
        $q->execute(array_values($data));
        $biblio_id = (int)$db->lastInsertId();
    }

    // authors: "Andrea Hirata; Second Author" (first one is the primary author)
    $authors = array_values(array_unique(array_filter(array_map('trim', explode(';', $authors_text)))));
    if (!$book || $authors !== $book['authors']) {
        $db->prepare('DELETE FROM biblio_author WHERE biblio_id = ?')->execute([$biblio_id]);
        $ins = $db->prepare('INSERT IGNORE INTO biblio_author (biblio_id, author_id, level) VALUES (?, ?, ?)');
        foreach ($authors as $i => $name) {
            $ins->execute([$biblio_id, qc_author_id(mb_substr($name, 0, 100)), $i === 0 ? 1 : 2]);
        }
    }

    // category is the first subject of the book
    $old_category = $book['topics'][0] ?? '';
    if ($category !== $old_category) {
        if ($old_category !== '') {
            $q = $db->prepare('DELETE bt FROM biblio_topic AS bt INNER JOIN mst_topic AS t ON t.topic_id = bt.topic_id WHERE bt.biblio_id = ? AND t.topic = ?');
            $q->execute([$biblio_id, $old_category]);
        }
        if ($category !== '') {
            $db->prepare('INSERT IGNORE INTO biblio_topic (biblio_id, topic_id, level) VALUES (?, ?, 1)')->execute([$biblio_id, qc_topic_id($category)]);
        }
    }

    // search index used by the catalog and the bibliography list
    if ($book) {
        $indexer->updateIndex($biblio_id);
    } else {
        $indexer->makeIndex($biblio_id);
        $indexer->makeIndexWord($biblio_id);
    }
    $indexer->updateItems($biblio_id);

    writeLog('staff', $_SESSION['uid'], 'bibliography', $_SESSION['realname'] . ($book ? ' update' : ' insert') . ' bibliographic data (' . $title . ') with biblio_id (' . $biblio_id . ')', 'Bibliography', $book ? 'Update' : 'Add');
    utility::jsToastr(__('Book'), $book ? __('Book information saved.') : __('Book added. Now add its physical copies.'), 'success');
    qc_go(MWB . 'bibliography/book_detail.php?id=' . $biblio_id);
    exit();
}

/* ---------- form ---------- */
$v = [
    'title' => $book['title'] ?? '',
    'author' => implode('; ', $book['authors'] ?? []),
    'isbn' => $book['isbn_issn'] ?? '',
    'publisher' => $book['publisher_name'] ?? '',
    'year' => $book['publish_year'] ?? '',
    'category' => $book['topics'][0] ?? '',
    'callNumber' => $book['call_number'] ?? '',
    'language' => $book['language_name'] ?? '',
    'description' => $book['notes'] ?? '',
];
$is_edit = (bool)$book;
$cancel_url = $is_edit ? MWB . 'bibliography/book_detail.php?id=' . $biblio_id : MWB . 'bibliography/index.php';
?>
<?php include __DIR__ . '/quick_catalog_css.inc.php'; ?>
<div class="ux-quick">
    <div class="ux-page-head">
        <h1 class="ux-page-title"><?= $is_edit ? __('Edit book') : __('Add book') ?></h1>
        <p class="ux-page-lead"><?= $is_edit ? __('Update the title information. Physical copies are managed on the book details page.') : __('Create a bibliographic record before registering physical copies.') ?></p>
    </div>

    <form class="ux-card ux-panel notAJAX" method="post" action="<?= MWB ?>bibliography/book_add.php" target="blindSubmit" enctype="multipart/form-data" novalidate>
        <h2 class="ux-panel-title"><?= __('Book information') ?></h2>
        <div id="qc-errors" class="ux-alert ux-alert-danger" role="alert" hidden></div>
        <?= qc_form_token('qc_book') ?>
        <?php if ($is_edit): ?><input type="hidden" name="biblioID" value="<?= $biblio_id ?>"><?php endif; ?>

        <div class="ux-form-grid">
            <div class="ux-field">
                <label for="qc-title"><?= __('Title') ?> <span class="ux-req" aria-hidden="true">*</span></label>
                <input class="ux-input" id="qc-title" name="title" required maxlength="1000" placeholder="<?= __('Enter title') ?>" value="<?= qc_e($v['title']) ?>">
            </div>
            <div class="ux-field">
                <label for="qc-author"><?= __('Author') ?></label>
                <input class="ux-input" id="qc-author" name="author" maxlength="500" list="qc-authors" placeholder="<?= __('Enter author') ?>" value="<?= qc_e($v['author']) ?>">
                <?= qc_datalist('qc-authors', qc_suggestions('SELECT author_name FROM mst_author ORDER BY last_update DESC LIMIT 300')) ?>
            </div>
            <div class="ux-field">
                <label for="qc-isbn"><?= __('ISBN') ?></label>
                <input class="ux-input" id="qc-isbn" name="isbn" maxlength="32" inputmode="numeric" placeholder="<?= __('Enter isbn') ?>" value="<?= qc_e($v['isbn']) ?>">
            </div>
            <div class="ux-field">
                <label for="qc-publisher"><?= __('Publisher') ?></label>
                <input class="ux-input" id="qc-publisher" name="publisher" maxlength="100" list="qc-publishers" placeholder="<?= __('Enter publisher') ?>" value="<?= qc_e($v['publisher']) ?>">
                <?= qc_datalist('qc-publishers', qc_suggestions('SELECT publisher_name FROM mst_publisher ORDER BY publisher_name LIMIT 300')) ?>
            </div>
            <div class="ux-field">
                <label for="qc-year"><?= __('Publication year') ?></label>
                <input class="ux-input" id="qc-year" name="year" maxlength="4" inputmode="numeric" pattern="\d{4}" placeholder="<?= __('Enter publication year') ?>" value="<?= qc_e($v['year']) ?>">
            </div>
            <div class="ux-field">
                <label for="qc-category"><?= __('Category') ?></label>
                <input class="ux-input" id="qc-category" name="category" maxlength="50" list="qc-categories" placeholder="<?= __('Enter category') ?>" value="<?= qc_e($v['category']) ?>">
                <?= qc_datalist('qc-categories', qc_suggestions('SELECT DISTINCT topic FROM mst_topic ORDER BY topic LIMIT 300')) ?>
            </div>
            <div class="ux-field">
                <label for="qc-call"><?= __('Call number') ?></label>
                <input class="ux-input" id="qc-call" name="callNumber" maxlength="50" placeholder="<?= __('Enter call number') ?>" value="<?= qc_e($v['callNumber']) ?>">
            </div>
            <div class="ux-field">
                <label for="qc-language"><?= __('Language') ?></label>
                <input class="ux-input" id="qc-language" name="language" maxlength="20" list="qc-languages" placeholder="<?= __('Enter language') ?>" value="<?= qc_e($v['language']) ?>">
                <?= qc_datalist('qc-languages', qc_suggestions('SELECT language_name FROM mst_language ORDER BY language_name')) ?>
            </div>
            <div class="ux-field">
                <label for="qc-description"><?= __('Description') ?></label>
                <textarea class="ux-textarea" id="qc-description" name="description" rows="1" placeholder="<?= __('Enter description') ?>"><?= qc_e($v['description']) ?></textarea>
            </div>
            <div class="ux-field">
                <label for="qc-image"><?= __('Cover image') ?></label>
                <input class="ux-input ux-input-file" id="qc-image" name="image" type="file" accept="<?= qc_e(implode(',', array_unique(array_map('strtolower', $sysconf['allowed_images'])))) ?>">
                <?php if ($is_edit && !empty($book['image'])): ?>
                    <div class="ux-hint"><?= sprintf(__('Current cover: %s. Choose a file to replace it.'), qc_e($book['image'])) ?></div>
                <?php else: ?>
                    <div class="ux-hint"><?= sprintf(__('JPG, PNG or GIF, up to %d KB.'), (int)$sysconf['max_image_upload']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="ux-form-actions">
            <button class="ux-btn ux-btn-primary" type="submit" name="saveBook" value="1"><?= __('Save book') ?></button>
            <a class="ux-btn ux-btn-outline" href="<?= qc_e($cancel_url) ?>"><?= __('Cancel') ?></a>
        </div>
    </form>
</div>
<script>
    // the form is sent to a hidden frame; reset the error box before each try
    jQuery('.ux-quick form').on('submit', function () {
        var box = document.getElementById('qc-errors');
        var title = this.elements['title'];
        if (!title.value.trim()) { box.innerHTML = <?= json_encode('<strong>' . __('Please check the form') . '</strong><ul><li>' . __('Title is required.') . '</li></ul>') ?>; box.hidden = false; title.focus(); return false; }
        box.hidden = true;
    });
</script>
