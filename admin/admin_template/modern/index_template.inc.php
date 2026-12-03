<?php
/**
 * Modern admin template
 *
 * Dark-blue sidebar with the main library tasks and the signed-in user's Account section,
 * a top bar with the breadcrumb, and the SLiMS module pages in the content area.
 * Module pages are still loaded by SLiMS' own AJAX loader into #mainContent,
 * so every existing admin page and plugin keeps working.
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

$ux_e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$ux_theme_url = $sysconf['admin_template']['dir'] . '/' . $sysconf['admin_template']['theme'] . '/';
$ux_version = static fn($file) => is_file(__DIR__ . '/' . $file) ? filemtime(__DIR__ . '/' . $file) : '1';

// modules the signed-in user may open
$ux_allowed = [];
foreach ($module->getModuleMainMenu($dbs) as $ux_mod) {
    $ux_allowed[$ux_mod['path']] = $ux_mod;
}
$ux_view = isset($_GET['page']) && is_string($_GET['page']) ? preg_replace('/[^a-z0-9_]/i', '', $_GET['page']) : '';

/**
 * Open a specific page of a module, e.g. index.php?mod=system&page=backup.
 * Only pages listed in the module menu the user is allowed to see can be opened.
 */
if ($current_module !== '' && $ux_view !== '' && isset($defaultUrl)) {
    foreach ($module->getSubMenuItems($current_module) as $ux_items) {
        foreach ($ux_items as $ux_item) {
            $ux_item_path = parse_url($ux_item[1] ?? '', PHP_URL_PATH) ?? '';
            if (basename($ux_item_path) === $ux_view . '.php') {
                $sysconf['page_footer'] = str_replace("simbioAJAX('" . $defaultUrl . "'", "simbioAJAX('" . $ux_item[1] . "'", $sysconf['page_footer']);
                // highlight that page in the module menu instead of the first one
                $sub_menu = str_replace('subMenuItem curModuleLink', 'subMenuItem ', $sub_menu);
                $sub_menu = preg_replace('/<a class="subMenuItem\s*"(\s+href="' . preg_quote($ux_item[1], '/') . '")/', '<a class="subMenuItem curModuleLink"$1', $sub_menu, 1);
                break 2;
            }
        }
    }
}

// Reservations has its own entry (with the live count) in the main sidebar, so it is not repeated under Circulation
if ($current_module === 'circulation') {
    $sub_menu = preg_replace('#<a class="subMenuItem[^"]*"\s+href="[^"]*reporting/customs/reserve_list\.php[^"]*"[^>]*>.*?</a>#s', '', $sub_menu);
}
// on the dashboard no module page is open, so no shortcut is highlighted
if ($current_module === '') {
    $sub_menu = str_replace('subMenuItem curModuleLink', 'subMenuItem ', $sub_menu);
    // "My profile and password" lives in Account; Theme and Shortcut Setting live under Settings.
    // Shortcuts a user added themselves stay.
    foreach (['system/app_user.php?changecurrent=true&action=detail', 'system/shortcut.php', 'system/theme.php'] as $ux_dupe) {
        $sub_menu = preg_replace('#<a class="subMenuItem[^"]*"\s+href="[^"]*' . preg_quote($ux_dupe, '#') . '"[^>]*>.*?</a>#s', '', $sub_menu);
    }
    // a group header with no links left under it goes too
    $sub_menu = preg_replace('#<div class="subMenuHeader[^"]*">[^<]*</div>\s*(?=<div class="subMenuHeader|&nbsp;|$)#', '', $sub_menu);
    // the remaining shortcuts take little room on the dashboard once they are collapsed
    if (trim(strip_tags(str_replace('&nbsp;', '', $sub_menu))) !== '') {
        $sub_menu = '<details class="ux-subtools ux-subtools-shortcuts"><summary>' . __('Shortcuts') . '</summary>' . $sub_menu . '</details>';
    }
}

// sidebar: main library tasks (shown only when the user has access to the module)
$ux_nav = [
    ['key' => 'overview', 'label' => __('Overview'), 'icon' => 'home', 'mod' => '', 'href' => 'index.php'],
    ['key' => 'circulation', 'label' => __('Circulation'), 'icon' => 'swap', 'mod' => 'circulation'],
    ['key' => 'bibliography', 'label' => __('Bibliography'), 'icon' => 'book', 'mod' => 'bibliography'],
    ['key' => 'membership', 'label' => __('Members'), 'icon' => 'users', 'mod' => 'membership'],
    ['key' => 'reservations', 'label' => __('Reservations'), 'icon' => 'bookmark', 'mod' => 'circulation', 'page' => 'reserve_list'],
    ['key' => 'reporting', 'label' => __('Reports'), 'icon' => 'chart', 'mod' => 'reporting'],
    ['key' => 'backup', 'label' => __('Data & backups'), 'icon' => 'shield', 'mod' => 'system', 'page' => 'backup'],
    ['key' => 'system', 'label' => __('Settings'), 'icon' => 'gear', 'mod' => 'system'],
];
// other modules (master file, stock take, serial control, plugin modules)
$ux_mapped = ['circulation', 'bibliography', 'membership', 'reporting', 'system'];
$ux_more = [];
foreach ($ux_allowed as $ux_path => $ux_mod) {
    if (in_array($ux_path, $ux_mapped, true)) continue;
    $ux_more[] = [
        'key' => $ux_path, 'label' => __(ucwords(str_replace('_', ' ', $ux_mod['name']))), 'icon' => 'folder',
        'mod' => $ux_path, 'title' => $ux_mod['desc'] ?? '',
    ];
}

// which sidebar entry is active
$ux_active = $current_module === '' ? 'overview' : $current_module;
if ($current_module === 'system' && $ux_view === 'backup') $ux_active = 'backup';
if ($current_module === 'circulation' && $ux_view === 'reserve_list') $ux_active = 'reservations';

$ux_icons = [
    'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h5v-6h4v6h5V9.5"/>',
    'swap' => '<path d="M4 8h15"/><path d="m15 4 4 4-4 4"/><path d="M20 16H5"/><path d="m9 12-4 4 4 4"/>',
    'book' => '<path d="M2 4.5h6.5A3.5 3.5 0 0 1 12 8v12a2.5 2.5 0 0 0-2.5-2.5H2z"/><path d="M22 4.5h-6.5A3.5 3.5 0 0 0 12 8v12a2.5 2.5 0 0 1 2.5-2.5H22z"/>',
    'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0"/><path d="M16 4a4 4 0 0 1 0 8"/><path d="M22 21a7 7 0 0 0-4-6.3"/>',
    'bookmark' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
    'chart' => '<path d="M3 3v18h18"/><path d="M8 17v-6"/><path d="M12 17V8"/><path d="M16 17v-4"/>',
    'shield' => '<path d="M12 3 4 6v6c0 4.5 3.4 8.3 8 9 4.6-.7 8-4.5 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
    'folder' => '<path d="M3 6.5A1.5 1.5 0 0 1 4.5 5H10l2 2.5h7.5A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5z"/>',
    'external' => '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/>',
    'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14"/><path d="M12 17.5h.01"/>',
    'chevron' => '<path d="m6 9 6 6 6-6"/>',
    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'logout' => '<path d="M15 4h4v16h-4"/><path d="M10 17l-5-5 5-5"/><path d="M5 12h11"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
];
$ux_icon = static function ($name) use ($ux_icons) {
    return '<svg class="ux-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($ux_icons[$name] ?? '') . '</svg>';
};

// Bibliography and Members: infrequent entries (copy cataloguing, advanced cataloguing, printing,
// import and export) go into one collapsible "Tools" group under the everyday entries.
// Only the grouping changes; each link keeps its destination and the menu keeps its permission filter.
if (in_array($current_module, ['bibliography', 'membership'], true) && trim(strip_tags(str_replace('&nbsp;', '', $sub_menu))) !== '') {
    $ux_sub_clean = preg_replace('/&nbsp;\s*$/', '', $sub_menu);
    // Advanced cataloging is the bibliography form, not the "Add book" short form; it moves to Tools
    $ux_sub_tools_items = '';
    $ux_sub_main = '';
    $ux_sub_tools = '';
    $ux_sub_tools_open = false;
    if ($current_module === 'bibliography') {
        // the sub-menu writes two spaces before href (class="subMenuItem " href=...)
        $ux_sub_clean = preg_replace_callback('/<a class="subMenuItem[^"]*"\s+href="[^"]*bibliography\/index\.php\?action=detail".*?<\/a>/s',
            static function ($m) use (&$ux_sub_tools_items) { $ux_sub_tools_items .= $m[0]; return ''; }, $ux_sub_clean);
    }
    // each block is one group header with its links
    foreach (preg_split('/(?=<div class="subMenuHeader)/', $ux_sub_clean, -1, PREG_SPLIT_NO_EMPTY) as $ux_block) {
        if (preg_match('/subMenuHeader-(tools|copy)/', $ux_block)) {
            $ux_sub_tools .= $ux_block;
            $ux_sub_tools_open = $ux_sub_tools_open || strpos($ux_block, 'curModuleLink') !== false;
        } else {
            $ux_sub_main .= $ux_block;
        }
    }
    $ux_sub_tools_open = $ux_sub_tools_open || strpos($ux_sub_tools_items, 'curModuleLink') !== false;
    if ($ux_sub_tools_items !== '' || $ux_sub_tools !== '') {
        $sub_menu = $ux_sub_main
            . '<details class="ux-subtools"' . ($ux_sub_tools_open ? ' open' : '') . '><summary>' . __('Tools') . '</summary>'
            . $ux_sub_tools_items . $ux_sub_tools . '</details>&nbsp;';
    } else {
        $sub_menu = $ux_sub_main . '&nbsp;';
    }
}
// requests waiting for staff (filled in when the Reservations entry is shown to this user)
$ux_reserve = null;
$ux_render_item = static function (array $item) use ($ux_active, $ux_allowed, $ux_icon, $ux_e, $sub_menu, &$ux_reserve) {
    if ($item['mod'] !== '' && !isset($ux_allowed[$item['mod']])) return '';
    if ($item['key'] === 'reservations' && (int)($_SESSION['uid'] ?? 0) !== 1 && !utility::haveAccess('circulation.reserve-list')) return '';
    $href = $item['href'] ?? ('index.php?mod=' . rawurlencode($item['mod']) . (isset($item['page']) ? '&page=' . rawurlencode($item['page']) : ''));
    $active = $ux_active === $item['key'];
    $html = '<li class="ux-nav-item' . ($active ? ' is-active' : '') . '">';
    $html .= '<a class="ux-nav-link notAJAX" href="' . $ux_e($href) . '"' . ($active ? ' aria-current="page"' : '')
        . (!empty($item['title']) ? ' title="' . $ux_e($item['title']) . '"' : '') . '>'
        . $ux_icon($item['icon']) . '<span>' . $ux_e($item['label']) . '</span>';
    if ($item['key'] === 'reservations') {
        // submitted requests only: a title in a student's basket is not counted until it is submitted
        $ux_reserve = \SLiMS\Reservation\Queue::summary();
        $html .= ' <span class="ux-count js-reserve-count" title="' . $ux_e(__('Reservation requests waiting for review')) . '">' . $ux_reserve['count'] . '</span>';
    }
    $html .= '</a>';
    // pages of the open module
    if ($active && !in_array($item['key'], ['reservations', 'backup'], true) && trim(strip_tags(str_replace('&nbsp;', '', $sub_menu))) !== '') {
        $html .= '<div class="ux-subnav">' . $sub_menu . '</div>';
    }
    return $html . '</li>';
};

// signed-in user
$ux_user_name = $_SESSION['realname'] ?? '';
$ux_user_role = __('Librarian');
if (!empty($_SESSION['groups']) && is_array($_SESSION['groups'])) {
    $ux_gid = (int)reset($_SESSION['groups']);
    $ux_gq = $dbs->query('SELECT group_name FROM user_group WHERE group_id = ' . $ux_gid);
    if ($ux_gq && ($ux_gd = $ux_gq->fetch_row())) $ux_user_role = $ux_gd[0];
} elseif ((int)($_SESSION['uid'] ?? 0) === 1) {
    $ux_user_role = __('Administrator');
}

// breadcrumb: name of the open section
$ux_section = __('Overview');
foreach (array_merge($ux_nav, $ux_more) as $ux_item) {
    if ($ux_item['key'] === $ux_active) { $ux_section = $ux_item['label']; break; }
}

$ux_library = trim(strip_tags($sysconf['library_name'] ?? ''));
$ux_library_sub = trim(strip_tags($sysconf['library_subname'] ?? ''));
if ($ux_library === '' || $ux_library === 'Senayan') $ux_library = 'SMPN 174 Jakarta';
$ux_footer_name = preg_match('/(library|perpustakaan)/i', $ux_library) ? $ux_library : trim($ux_library . ' ' . __('Library'));
// "SLiMS 9 (Bulian D Ace)" -> "SLiMS 9 Bulian"
$ux_short_version = preg_match('/^(.+?)\s*\((\S+)/', SENAYAN_VERSION, $ux_m) ? $ux_m[1] . ' ' . $ux_m[2] : SENAYAN_VERSION;

$ux_icon_url = SWB . 'webicon.ico';
$ux_images = \SLiMS\Filesystems\Storage::images();
if (!empty($sysconf['webicon']) && $ux_images->isExists($ux_icon_path = 'default/' . $sysconf['webicon'])) {
    $ux_icon_url = SWB . 'lib/minigalnano/createthumb.php?filename=images/' . $ux_icon_path . '&width=130';
}

// split "SMPN 174 Jakarta" into two lines like the design: "SMPN 174" / "JAKARTA LIBRARY"
$ux_brand_words = preg_split('/\s+/', $ux_library);
$ux_brand_top = count($ux_brand_words) > 2 ? implode(' ', array_slice($ux_brand_words, 0, 2)) : $ux_library;
$ux_brand_bottom = count($ux_brand_words) > 2 ? implode(' ', array_slice($ux_brand_words, 2)) . ' ' . __('Library') : ($ux_library_sub !== '' ? $ux_library_sub : __('Library'));
?>
<!doctype html>
<html lang="<?= $ux_e(substr($sysconf['default_lang'] ?? 'en', 0, 2)) ?>">
<head>
    <title><?= $ux_e(strip_tags($page_title)) ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="env" content="<?= isDev() ? 'dev' : 'prod' ?>"/>
    <link rel="icon" href="<?= $ux_e($ux_icon_url) ?>" type="image/x-icon" />

    <link href="<?= SWB ?>css/bootstrap.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= SWB ?>css/core.css" rel="stylesheet" type="text/css" />
    <link href="<?= JWB ?>colorbox/colorbox.css" rel="stylesheet" type="text/css" />
    <link href="<?= JWB ?>chosen/chosen.css" rel="stylesheet" type="text/css" />
    <link href="<?= JWB ?>toastr/toastr.min.css" rel="stylesheet" type="text/css" />
    <link href="<?= JWB ?>jquery.imgareaselect/css/imgareaselect-default.css" rel="stylesheet" type="text/css" />
    <link href="<?= JWB ?>datepicker/css/datepicker-bs4.min.css" rel="stylesheet" />
    <link href="<?= JWB ?>croppie/croppie.css" rel="stylesheet" type="text/css" />
    <link href="<?= $sysconf['admin_template']['dir'] ?>/default/css/font-awesome.min.css" rel="stylesheet" type="text/css" />
    <!-- base styles of the SLiMS admin pages, then the modern look on top -->
    <link href="<?= $sysconf['admin_template']['dir'] ?>/default/style.css" rel="stylesheet" type="text/css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link href="<?= $ux_theme_url ?>style.css?v=<?= $ux_version('style.css') ?>" rel="stylesheet" type="text/css" />
    <link href="<?= $ux_theme_url ?>components.css?v=<?= $ux_version('components.css') ?>" rel="stylesheet" type="text/css" />
    <link href="<?= SWB ?>css/<?= v('logout_confirm.css') ?>" rel="stylesheet" type="text/css" />

    <script src="<?= JWB ?>jquery.js"></script>
    <script src="<?= JWB ?>updater.js"></script>
    <script src="<?= JWB ?>gui.js"></script>
    <script src="<?= JWB ?>form.js"></script>
    <script src="<?= JWB ?>calendar.js"></script>
    <script src="<?= JWB ?>chosen/chosen.jquery.min.js"></script>
    <script src="<?= JWB ?>chosen/ajax-chosen.min.js"></script>
    <script src="<?= JWB ?>ckeditor5/ckeditor.js"></script>
    <script src="<?= JWB ?>tooltipsy.js"></script>
    <script src="<?= JWB ?>colorbox/jquery.colorbox-min.js"></script>
    <script src="<?= JWB ?>jquery.imgareaselect/scripts/jquery.imgareaselect.pack.js"></script>
    <script src="<?= JWB ?>webcam.js"></script>
    <script src="<?= JWB ?>scanner.js"></script>
    <script src="<?= SWB ?>js/popper.min.js"></script>
    <script src="<?= SWB ?>js/bootstrap.min.js"></script>
    <script src="<?= JWB ?>toastr/toastr.min.js"></script>
    <script src="<?= JWB ?>datepicker/js/datepicker-full.min.js"></script>
    <script src="<?= JWB ?>croppie/croppie.js"></script>
    <?php if (file_exists(SB . 'js/datepicker/js/locales/' . substr($sysconf['default_lang'], 0, 2) . '.js')): ?>
    <script src="<?= JWB ?>datepicker/js/locales/<?= substr($sysconf['default_lang'], 0, 2) ?>.js"></script>
    <?php endif; ?>
    <?php if (!empty($sysconf['chat_system']['enabled'])): ?>
    <script src="<?= JWB ?>fancywebsocket.js"></script>
    <?php endif; ?>
</head>
<body class="ux-admin">

<aside class="ux-sidebar ajaxRegister" id="ux-sidebar" aria-label="<?= __('Library workspace') ?>">
    <a class="ux-side-brand notAJAX" href="index.php">
        <svg class="ux-side-logo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $ux_icons['book'] ?></svg>
        <span>
            <span class="ux-side-name"><?= $ux_e($ux_brand_top) ?></span>
            <span class="ux-side-sub"><?= $ux_e($ux_brand_bottom) ?></span>
        </span>
    </a>
    <div class="ux-side-scroll">
        <div class="ux-side-heading"><?= __('Library workspace') ?></div>
        <ul class="ux-nav-list">
            <?php foreach ($ux_nav as $ux_item) echo $ux_render_item($ux_item); ?>
        </ul>
        <?php if ($ux_more): ?>
        <div class="ux-side-heading ux-side-heading-more"><?= __('More tools') ?></div>
        <ul class="ux-nav-list ux-nav-list-more">
            <?php foreach ($ux_more as $ux_item) echo $ux_render_item($ux_item); ?>
        </ul>
        <?php endif; ?>
    </div>
    <div class="ux-side-foot">
        <div class="ux-side-utility">
            <a class="ux-side-foot-link notAJAX" href="<?= SWB ?>index.php" target="_blank" rel="noopener"><?= $ux_icon('external') ?><span><?= __('Open student catalog') ?></span></a>
            <a class="ux-side-foot-link notAJAX ux-help-toggle" href="#" role="button"><?= $ux_icon('help') ?><span><?= __('Help & user guide') ?></span></a>
        </div>
        <section class="ux-side-account" aria-labelledby="ux-account-title">
            <h2 class="ux-account-heading" id="ux-account-title"><?= __('Account') ?></h2>
            <p class="ux-account-name" title="<?= $ux_e($ux_user_role) ?>">
                <span class="ux-account-avatar" aria-hidden="true"><?= $ux_e(mb_strtoupper(mb_substr(trim((string)$ux_user_name), 0, 1)) ?: '?') ?></span>
                <span class="ux-account-text"><span class="sr-only"><?= __('Signed in as') ?> </span><?= $ux_e($ux_user_name) ?></span>
            </p>
            <a class="ux-side-foot-link notAJAX ux-load" href="<?= MWB ?>system/app_user.php?changecurrent=true&amp;action=detail"><?= $ux_icon('user') ?><span><?= __('My profile and password') ?></span></a>
            <button type="button" class="ux-side-foot-link ux-side-logout" data-logout-confirm data-logout-url="<?= $ux_e(AWB . 'logout.php') ?>"><?= $ux_icon('logout') ?><span><?= __('Log out') ?></span></button>
        </section>
        <div class="ux-side-version"><?= $ux_e($ux_short_version) ?></div>
    </div>
</aside>
<div class="ux-backdrop" hidden></div>

<div class="ux-shell">
    <header class="ux-topbar">
        <button class="ux-side-toggle" type="button" aria-controls="ux-sidebar" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><?= $ux_icons['menu'] ?></svg><span class="sr-only"><?= __('Menu') ?></span></button>
        <nav class="ux-crumbs" aria-label="<?= __('Breadcrumb') ?>">
            <a class="notAJAX" href="index.php"><?= __('Library administration') ?></a>
            <span class="ux-crumb-sep" aria-hidden="true">/</span>
            <span class="ux-crumb-current"><?= $ux_e($ux_section) ?></span>
        </nav>
        <div class="ux-topbar-right">
            <?php if ((int)($sysconf['admin_template']['modern_sample_badge'] ?? 1) === 1): ?>
                <span class="ux-sample-badge"><?= __('Sample data') ?></span>
            <?php endif; ?>
        </div>
    </header>

    <div class="loader">
        <div style="display:none;">Error</div>
        <div class="bounce1"></div>
        <div class="bounce2"></div>
        <div class="bounce3"></div>
    </div>

    <main id="mainContent" class="ux-main">
        <?= $main_content ?>
    </main>

    <footer class="ux-footer">
        <div class="ux-footer-row">
            <span><?= $ux_e($ux_footer_name) ?></span>
            <span><?= __('Powered by') ?> <?= $ux_e($ux_short_version) ?></span>
        </div>
        <!-- licence notice and SLiMS page scripts (these load the module page into #mainContent) -->
        <div class="ux-legal"><?= $sysconf['page_footer'] ?></div>
    </footer>
</div>

<aside class="ux-help-panel" id="ux-help" hidden aria-label="<?= __('Help') ?>">
    <div class="ux-help-head">
        <strong><?= __('Help & user guide') ?></strong>
        <button type="button" class="ux-help-close" aria-label="<?= __('Close') ?>">&times;</button>
    </div>
    <div class="ux-help-body"></div>
</aside>

<!-- fake submit iframe for search form, DONT REMOVE THIS! -->
<iframe name="blindSubmit" style="display: none; visibility: hidden; width: 0; height: 0;"></iframe>

<?php if ($ux_reserve !== null):
    // one token per sign-in, so what was announced during an earlier sign-in is not announced again
    if (empty($_SESSION['reserve_watch'])) $_SESSION['reserve_watch'] = bin2hex(random_bytes(8));
?>
<script>
    window.uxReservations = <?= json_encode([
        'url' => MWB . 'circulation/reserve_count.php',
        'link' => 'index.php?mod=circulation&page=reserve_list',
        'interval' => 15000,
        'token' => $_SESSION['reserve_watch'],
        'latest' => $ux_reserve['latest'],
        'text' => [
            'one' => __('New reservation request.'),
            'many' => __('%d new reservation requests.'),
            'view' => __('View reservations'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<?php endif; ?>
<script>
    window.uxAdmin = {
        helpUrl: <?= json_encode(AWB . 'help.php?url=') ?>,
        noHelp: <?= json_encode(__('There is no help page for this screen yet. The SLiMS user guide is at slims.web.id/docs.')) ?>,
        bulk: <?= json_encode(['selected' => __('%d selected'), 'clear' => __('Clear selection')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    };
    $('.loader').toggleClass('hidden').hide();
</script>
<script>
    window.uxLogoutConfirm = <?= json_encode([
        'title' => __('Log out?'),
        'text' => __('You will need to sign in again to use the library system.'),
        'cancel' => __('Cancel'),
        'confirm' => __('Log out'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= JWB . v('logout_confirm.js') ?>"></script>
<script src="<?= $ux_theme_url ?>modern.js?v=<?= $ux_version('modern.js') ?>"></script>
<?php include 'chat.php'; ?>
</body>
</html>
