<?php
/**
 * Shared helpers for the simplified cataloguing pages
 * (book_add.php, copy_add.php, book_detail.php).
 *
 * These pages write normal SLiMS records (biblio, biblio_author, biblio_topic,
 * item, item_custom), so everything they create can also be opened and edited
 * with the full SLiMS forms.
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

use SLiMS\DB;

/** HTML-escape */
function qc_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Clean one line of user input */
function qc_text(string $key, int $max = 255): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) return '';
    $value = trim(preg_replace('/\s+/u', ' ', strip_tags($value)));
    return mb_substr($value, 0, $max);
}

/** Start a form: returns the hidden fields SLiMS uses to protect forms (CSRF token) */
function qc_form_token(string $form_name): string
{
    $token = simbio_form_maker::genRandomToken();
    simbio_form_maker::addTokenToPool($form_name, $token);
    return '<input type="hidden" name="form_name" value="' . qc_e($form_name) . '">'
        . '<input type="hidden" name="csrf_token" value="' . qc_e($token) . '">';
}

/** Stop the request with an error message shown as a toast in the browser */
function qc_fail(string $title, $messages): void
{
    $messages = (array)$messages;
    utility::jsToastr($title, implode("\n", $messages), 'error');
    $html = '<strong>' . qc_e(__('Please check the form')) . '</strong><ul><li>' . implode('</li><li>', array_map('qc_e', $messages)) . '</li></ul>';
    echo '<script>(function(){var b=parent.document.getElementById("qc-errors");if(b){b.innerHTML=' . json_encode($html) . ';b.hidden=false;b.scrollIntoView({behavior:"smooth",block:"center"});}})();</script>';
    exit();
}

/** Open a page in the admin content area (called from the hidden submit frame) */
function qc_go(string $url): void
{
    echo '<script>parent.jQuery("#mainContent").simbioAJAX(' . json_encode($url) . ');</script>';
}

/** Look up a row id by name, creating the row when it does not exist yet */
function qc_author_id(string $name): int
{
    $db = DB::getInstance();
    $q = $db->prepare("SELECT author_id FROM mst_author WHERE author_name = ? AND authority_type = 'p' LIMIT 1");
    $q->execute([$name]);
    if ($id = $q->fetchColumn()) return (int)$id;
    $q = $db->prepare("INSERT INTO mst_author (author_name, authority_type, input_date, last_update) VALUES (?, 'p', CURDATE(), CURDATE())");
    $q->execute([$name]);
    return (int)$db->lastInsertId();
}

function qc_publisher_id(string $name): ?int
{
    if ($name === '') return null;
    $db = DB::getInstance();
    $q = $db->prepare('SELECT publisher_id FROM mst_publisher WHERE publisher_name = ? LIMIT 1');
    $q->execute([$name]);
    if ($id = $q->fetchColumn()) return (int)$id;
    $q = $db->prepare('INSERT INTO mst_publisher (publisher_name, input_date, last_update) VALUES (?, CURDATE(), CURDATE())');
    $q->execute([$name]);
    return (int)$db->lastInsertId();
}

function qc_topic_id(string $name): int
{
    $db = DB::getInstance();
    $q = $db->prepare("SELECT topic_id FROM mst_topic WHERE topic = ? ORDER BY topic_type = 't' DESC LIMIT 1");
    $q->execute([$name]);
    if ($id = $q->fetchColumn()) return (int)$id;
    $q = $db->prepare("INSERT INTO mst_topic (topic, topic_type, classification, input_date, last_update) VALUES (?, 't', '', CURDATE(), CURDATE())");
    $q->execute([$name]);
    return (int)$db->lastInsertId();
}

/**
 * Language code for what the librarian typed: matches the code ("id"),
 * the name ("Indonesia") or a longer form of the name ("Indonesian").
 * Unknown languages are added to the language list.
 */
function qc_language_id(string $text): ?string
{
    if ($text === '') return null;
    $db = DB::getInstance();
    $rows = $db->query('SELECT language_id, language_name FROM mst_language')->fetchAll(\PDO::FETCH_NUM);
    foreach ($rows as [$id, $name]) {
        if (strcasecmp($id, $text) === 0 || strcasecmp($name, $text) === 0) return $id;
    }
    foreach ($rows as [$id, $name]) {
        if (stripos($text, $name) === 0 || stripos($name, $text) === 0) return $id;
    }
    // new language: short code from the name, made unique
    $base = strtolower(preg_replace('/[^a-z]/i', '', $text));
    $base = substr($base !== '' ? $base : 'lang', 0, 3);
    $code = $base;
    $existing = array_map('strtolower', array_column($rows, 0));
    for ($i = 1; in_array(strtolower($code), $existing, true); $i++) $code = substr($base, 0, 3) . $i;
    $q = $db->prepare('INSERT INTO mst_language (language_id, language_name, input_date, last_update) VALUES (?, ?, CURDATE(), CURDATE())');
    $q->execute([$code, mb_substr($text, 0, 20)]);
    return $code;
}

/** Values for <datalist> suggestions */
function qc_suggestions(string $sql): array
{
    return DB::getInstance()->query($sql)->fetchAll(\PDO::FETCH_COLUMN);
}

function qc_datalist(string $id, array $values): string
{
    $html = '<datalist id="' . qc_e($id) . '">';
    foreach ($values as $v) $html .= '<option value="' . qc_e($v) . '"></option>';
    return $html . '</datalist>';
}

/**
 * The "Condition" of a copy is stored in a SLiMS custom field for items
 * (System > Custom Field), so it also shows in the full item form.
 * The field is created the first time it is needed.
 */
const QC_CONDITION_FIELD = 'cf_condition';

function qc_conditions(): array
{
    return [__('Good'), __('Fair'), __('Poor')];
}

function qc_ensure_condition_field(): void
{
    $db = DB::getInstance();
    $q = $db->prepare('SELECT COUNT(*) FROM mst_custom_field WHERE dbfield = ?');
    $q->execute([QC_CONDITION_FIELD]);
    if ((int)$q->fetchColumn() === 0) {
        $data = array_map(fn($c) => [$c, $c], qc_conditions());
        $q = $db->prepare("INSERT INTO mst_custom_field (primary_table, dbfield, label, type, `default`, data, is_public, width, note)
            VALUES ('item', ?, ?, 'dropdown', ?, ?, 0, 100, ?)");
        $q->execute([QC_CONDITION_FIELD, __('Condition'), qc_conditions()[0], serialize($data), __('Physical condition of the copy')]);
    }
    $col = $db->query("SHOW COLUMNS FROM item_custom LIKE '" . QC_CONDITION_FIELD . "'")->fetch();
    if (!$col) {
        $db->exec('ALTER TABLE item_custom ADD `' . QC_CONDITION_FIELD . '` VARCHAR(255) NULL');
    }
}

function qc_get_condition(int $item_id): string
{
    try {
        $q = DB::getInstance()->prepare('SELECT `' . QC_CONDITION_FIELD . '` FROM item_custom WHERE item_id = ?');
        $q->execute([$item_id]);
        return (string)($q->fetchColumn() ?: '');
    } catch (\Throwable $e) {
        return '';
    }
}

function qc_set_condition(int $item_id, string $condition): void
{
    qc_ensure_condition_field();
    $db = DB::getInstance();
    $q = $db->prepare('SELECT COUNT(*) FROM item_custom WHERE item_id = ?');
    $q->execute([$item_id]);
    if ((int)$q->fetchColumn() > 0) {
        $q = $db->prepare('UPDATE item_custom SET `' . QC_CONDITION_FIELD . '` = ? WHERE item_id = ?');
        $q->execute([$condition, $item_id]);
    } else {
        $q = $db->prepare('INSERT INTO item_custom (item_id, `' . QC_CONDITION_FIELD . '`) VALUES (?, ?)');
        $q->execute([$item_id, $condition]);
    }
}

/**
 * Suggest the next barcode by continuing the most recent one:
 * "BK-000128" -> "BK-000129", "B00010" -> "B00011". Starts at "BK-000001".
 */
function qc_next_barcode(): string
{
    $db = DB::getInstance();
    $last = $db->query("SELECT item_code FROM item WHERE item_code REGEXP '[0-9]+$' ORDER BY item_id DESC LIMIT 1")->fetchColumn();
    if (!$last || !preg_match('/^(.*?)(\d+)$/', $last, $m)) {
        $m = [null, 'BK-', '000000'];
    }
    [$prefix, $digits] = [$m[1], $m[2]];
    $n = (int)$digits;
    $exists = $db->prepare('SELECT COUNT(*) FROM item WHERE item_code = ?');
    for ($i = 0; $i < 1000; $i++) {
        $n++;
        $code = $prefix . str_pad((string)$n, strlen($digits), '0', STR_PAD_LEFT);
        $exists->execute([$code]);
        if ((int)$exists->fetchColumn() === 0) return $code;
    }
    return '';
}

/** Collection type that matches the book's category, e.g. "Fiction" -> Fiction */
function qc_default_coll_type(int $biblio_id): int
{
    $db = DB::getInstance();
    $q = $db->prepare('SELECT ct.coll_type_id FROM biblio_topic AS bt
        INNER JOIN mst_topic AS t ON t.topic_id = bt.topic_id
        INNER JOIN mst_coll_type AS ct ON ct.coll_type_name = t.topic
        WHERE bt.biblio_id = ? ORDER BY bt.level LIMIT 1');
    $q->execute([$biblio_id]);
    if ($id = $q->fetchColumn()) return (int)$id;
    return (int)$db->query('SELECT coll_type_id FROM mst_coll_type ORDER BY coll_type_id LIMIT 1')->fetchColumn();
}

/** Basic facts about a title, used by the detail and copy pages */
function qc_book(int $biblio_id): ?array
{
    $db = DB::getInstance();
    $q = $db->prepare('SELECT b.*, p.publisher_name, l.language_name, g.gmd_name
        FROM biblio AS b
        LEFT JOIN mst_publisher AS p ON p.publisher_id = b.publisher_id
        LEFT JOIN mst_language AS l ON l.language_id = b.language_id
        LEFT JOIN mst_gmd AS g ON g.gmd_id = b.gmd_id
        WHERE b.biblio_id = ?');
    $q->execute([$biblio_id]);
    $book = $q->fetch(\PDO::FETCH_ASSOC);
    if (!$book) return null;

    $q = $db->prepare('SELECT a.author_name FROM biblio_author AS ba INNER JOIN mst_author AS a ON a.author_id = ba.author_id
        WHERE ba.biblio_id = ? ORDER BY ba.level, a.author_name');
    $q->execute([$biblio_id]);
    $book['authors'] = $q->fetchAll(\PDO::FETCH_COLUMN);

    $q = $db->prepare('SELECT t.topic FROM biblio_topic AS bt INNER JOIN mst_topic AS t ON t.topic_id = bt.topic_id
        WHERE bt.biblio_id = ? ORDER BY bt.level, t.topic');
    $q->execute([$biblio_id]);
    $book['topics'] = $q->fetchAll(\PDO::FETCH_COLUMN);
    return $book;
}
