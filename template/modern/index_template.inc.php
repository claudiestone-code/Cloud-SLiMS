<?php
/**
 * Modern public (OPAC) template - page router
 *
 * Layout and look follow the "SMPN 174 Jakarta" UI design:
 * header with library name and menu, light-blue search hero,
 * card based content and a one-line footer.
 */

if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

$ux_p = isset($_GET['p']) && is_string($_GET['p']) ? $_GET['p'] : '';

// the visitor counter is a full-screen kiosk page: keep the default template's version
if ($ux_p === 'visitor') {
    $sysconf['template']['theme'] = 'default';
    require SB . $sysconf['template']['dir'] . '/default/login_template.inc.php';
    return;
}

require_once __DIR__ . '/functions.php';

// grid / list view of search results (kept for compatibility with SLiMS search engines)
$_SESSION['LIST_VIEW'] = 'list';

include __DIR__ . '/parts/head.php';
// guests get the white header; a signed-in student gets the sidebar (a drawer on phones) and no header.
// footer.php closes the wrapper opened here, so the footer lines up with the page content.
$ux_signed_in = utility::isMemberLogin();
if ($ux_signed_in) {
    echo '<div class="ux-member-shell">';
    include __DIR__ . '/parts/student-nav.php';
    echo '<div class="ux-member-main">';
} else {
    include __DIR__ . '/parts/header.php';
}

if (isset($_GET['search'])) {
    include __DIR__ . '/parts/search-results.php';
} elseif ($ux_p === '') {
    include __DIR__ . '/parts/home.php';
} elseif (($ux_p === 'login' && empty($_GET['update'])) || ($ux_p === 'member' && !utility::isMemberLogin())) {
    include __DIR__ . '/parts/login.php';
} else {
    include __DIR__ . '/parts/page.php';
}

include __DIR__ . '/parts/footer.php';
