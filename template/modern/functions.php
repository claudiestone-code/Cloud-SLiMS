<?php
/**
 * Modern public (OPAC) template - helper functions
 * All helpers are prefixed with "ux_" so they never clash with the
 * functions of other templates or of the SLiMS core.
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

// this file can be loaded from inside a function (e.g. by the search engine), so read the
// global configuration explicitly instead of relying on a local $sysconf variable
if (!defined('UX_TEMPLATE_URL')) {
    define('UX_TEMPLATE_URL', $GLOBALS['sysconf']['template']['dir'] . '/' . basename(__DIR__) . '/');
    // third-party libraries (bootstrap, jquery, font awesome...) are shared with the default template
    define('UX_SHARED_URL', $GLOBALS['sysconf']['template']['dir'] . '/default/assets/');
}

/** HTML-escape a value */
function ux_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** URL of a file inside this template, with a cache-busting version */
function ux_asset(string $path): string
{
    $file = __DIR__ . '/assets/' . $path;
    $version = is_file($file) ? filemtime($file) : '1';
    return UX_TEMPLATE_URL . 'assets/' . $path . '?v=' . $version;
}

/** URL of a shared third-party library from the default template */
function ux_shared(string $path): string
{
    return UX_SHARED_URL . $path;
}

/** Read a template option, falling back to a default */
function ux_opt(string $key, $default = '')
{
    global $sysconf;
    $value = $sysconf['template'][$key] ?? null;
    return ($value === null || $value === '') ? $default : $value;
}

function ux_library_name(): string
{
    global $sysconf;
    return trim(strip_tags($sysconf['library_name'] ?? 'Library'));
}

function ux_library_subname(): string
{
    global $sysconf;
    return trim(strip_tags($sysconf['library_subname'] ?? ''));
}

/** Title used on the home page and in the footer, e.g. "SMPN 174 Jakarta Library" */
function ux_site_title(): string
{
    $custom = trim(strip_tags((string)ux_opt('modern_hero_title')));
    if ($custom !== '') return $custom;
    $name = ux_library_name();
    return preg_match('/(library|perpustakaan)/i', $name) ? $name : $name . ' ' . __('Library');
}

function ux_audience(): string
{
    $custom = trim(strip_tags((string)ux_opt('modern_audience')));
    if ($custom !== '') return $custom;
    return sprintf(__('For students and teachers of %s.'), ux_library_name());
}

/**
 * Loan limit and loan period of the default member type
 * (the member type with the lowest ID), as set in Membership > Member Type.
 */
function ux_loan_rules(): array
{
    static $rules = null;
    global $dbs;
    if ($rules !== null) return $rules;
    $rules = ['limit' => 0, 'days' => 0];
    $q = $dbs->query('SELECT loan_limit, loan_periode FROM mst_member_type ORDER BY member_type_id ASC LIMIT 1');
    if ($q && ($d = $q->fetch_row())) {
        $rules = ['limit' => (int)$d[0], 'days' => (int)$d[1]];
    }
    return $rules;
}

function ux_borrow_rule_text(): string
{
    $rules = ux_loan_rules();
    if ($rules['limit'] < 1 || $rules['days'] < 1) return '';
    return sprintf(__('Borrow up to %1$d books for %2$d days'), $rules['limit'], $rules['days']);
}

/**
 * Number of copies of a title and how many of them can be borrowed now
 * (not on loan, and not in a "no loan" status such as Repair or Missing).
 */
function ux_copies(int $biblio_id): array
{
    global $dbs;
    $total = 0;
    $available = 0;
    $q = $dbs->query('SELECT COUNT(*) AS total,
            SUM(CASE WHEN l.loan_id IS NULL AND (s.no_loan IS NULL OR s.no_loan = 0) THEN 1 ELSE 0 END) AS available
        FROM item AS i
        LEFT JOIN mst_item_status AS s ON s.item_status_id = i.item_status_id
        LEFT JOIN loan AS l ON l.item_code = i.item_code AND l.is_lent = 1 AND l.is_return = 0
        WHERE i.biblio_id = ' . $biblio_id);
    if ($q && ($d = $q->fetch_row())) {
        $total = (int)$d[0];
        $available = (int)$d[1];
    }
    return ['total' => $total, 'available' => $available];
}

/** "2 copies available", "1 copy available" or "No copies available" */
function ux_copies_label(int $available): string
{
    if ($available < 1) return __('No copies available');
    return $available === 1 ? __('1 copy available') : sprintf(__('%d copies available'), $available);
}

/** Main title without the subtitle ("Title : subtitle" -> "Title") */
function ux_short_title(string $title): string
{
    $parts = preg_split('/\s+[:\/]\s+/', $title, 2);
    return trim($parts[0] ?? $title);
}

/** "3 copies" / "1 copy" */
function ux_copies_count(int $total): string
{
    return $total === 1 ? __('1 copy') : sprintf(__('%d copies'), $total);
}

/** Authors of a title as a plain string */
function ux_authors(int $biblio_id): string
{
    global $dbs;
    $names = [];
    $q = $dbs->query('SELECT a.author_name FROM biblio_author AS ba
        INNER JOIN mst_author AS a ON a.author_id = ba.author_id
        WHERE ba.biblio_id = ' . $biblio_id . ' ORDER BY ba.level ASC, a.author_name ASC');
    while ($q && ($d = $q->fetch_row())) $names[] = $d[0];
    return implode(', ', $names);
}

/** Short "Fiction · Indonesian" line: first subject (or media type) and language */
function ux_meta_line(int $biblio_id): string
{
    global $dbs;
    $parts = [];
    $q = $dbs->query('SELECT
            (SELECT t.topic FROM biblio_topic AS bt INNER JOIN mst_topic AS t ON t.topic_id = bt.topic_id
              WHERE bt.biblio_id = b.biblio_id ORDER BY bt.level ASC, t.topic ASC LIMIT 1) AS topic,
            g.gmd_name, lang.language_name
        FROM biblio AS b
        LEFT JOIN mst_gmd AS g ON g.gmd_id = b.gmd_id
        LEFT JOIN mst_language AS lang ON lang.language_id = b.language_id
        WHERE b.biblio_id = ' . $biblio_id);
    if ($q && ($d = $q->fetch_assoc())) {
        $parts[] = $d['topic'] ?: $d['gmd_name'];
        $parts[] = ux_language_label($d['language_name']);
    }
    return implode(' · ', array_filter($parts));
}

/** "Indonesia" is stored as a country-style name in the default data; show the language name */
function ux_language_label(?string $name): string
{
    $name = (string)$name;
    return strcasecmp($name, 'Indonesia') === 0 ? 'Indonesian' : $name;
}

/** Most recently added titles that are visible in the catalog */
function ux_recent_books(int $limit = 3): array
{
    global $dbs;
    $limit = max(1, min(12, $limit));
    $books = [];
    $q = $dbs->query('SELECT biblio_id, title FROM biblio WHERE opac_hide = 0
        ORDER BY input_date DESC, biblio_id DESC LIMIT ' . $limit);
    while ($q && ($d = $q->fetch_assoc())) {
        $id = (int)$d['biblio_id'];
        $copies = ux_copies($id);
        $books[] = [
            'id' => $id,
            'title' => $d['title'],
            'authors' => ux_authors($id),
            'meta' => ux_meta_line($id),
            'total' => $copies['total'],
            'available' => $copies['available'],
        ];
    }
    return $books;
}

/** Library logo: the uploaded logo (System > System Configuration) or a book icon */
function ux_logo(string $class = 'ux-logo-icon'): string
{
    global $sysconf;
    $disk = \SLiMS\Filesystems\Storage::images();
    if (!empty($sysconf['logo_image']) && $disk->isExists($path = 'default/' . $sysconf['logo_image'])) {
        return '<img class="ux-logo-img" alt="" src="' . SWB . 'lib/minigalnano/createthumb.php?filename=images/' . ux_e($path) . '&amp;width=120">';
    }
    return ux_icon('book', $class);
}

/** Small inline SVG icons (stroke based, inherit the text colour) */
function ux_icon(string $name, string $class = 'ux-icon'): string
{
    $paths = [
        'book' => '<path d="M2 4.5h6.5A3.5 3.5 0 0 1 12 8v12a2.5 2.5 0 0 0-2.5-2.5H2z"/><path d="M22 4.5h-6.5A3.5 3.5 0 0 0 12 8v12a2.5 2.5 0 0 1 2.5-2.5H22z"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'basket' => '<path d="M3 6h18l-2 12H5z"/><path d="M9 6a3 3 0 0 1 6 0"/>',
        'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/>',
    ];
    $svg = $paths[$name] ?? '';
    return '<svg class="' . ux_e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
}

/** Which top-level page is being shown (for highlighting the menu) */
function ux_current_page(): string
{
    if (isset($_GET['search'])) return 'catalog';
    $p = $_GET['p'] ?? '';
    if ($p === 'show_detail') return 'catalog';
    if (in_array($p, ['login', 'member', 'forgot', 'newpass', '2fa'], true)) return 'login';
    return $p === '' ? 'home' : $p;
}
