<?php
/**
 * One login form for library members and library staff
 * (used by the "modern" public template).
 *
 * The form posts one ID and one password. This page decides which kind of
 * account the ID belongs to and hands the request to the normal staff login
 * (lib/contents/login.inc.php) or member login (lib/contents/member.inc.php),
 * so CSRF checks, captcha, brute-force throttling, 2FA, logging and redirects
 * all keep working exactly as before.
 *
 * Order: a staff username wins. Only when no staff account has this username
 * and a member with this member ID exists is the member login used.
 * (When neither exists the staff login runs, which also covers LDAP staff
 * accounts that are not stored in the database yet.)
 */

// be sure that this file not accessed directly
if (!defined('INDEX_AUTH')) {
    die("can not access this file directly");
} elseif (INDEX_AUTH != 1) {
    die("can not access this file directly");
}

use SLiMS\DB;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !isset($_POST['logMeIn'])) {
    redirect()->toPath('login');
    exit();
}

$signin_id = is_string($_POST['loginID'] ?? null) ? trim(strip_tags($_POST['loginID'])) : '';
$signin_password = is_string($_POST['loginPassword'] ?? null) ? $_POST['loginPassword'] : '';
$signin_login_url = '?p=login';
if (($sysconf['template']['theme'] ?? '') === 'modern' && is_string($_GET['destination'] ?? null)) {
    require_once SB . 'template/modern/functions.php';
    if (ux_reservation_signin_book($_GET['destination']) !== null) {
        $signin_login_url = ux_page_url(['p' => 'login', 'destination' => $_GET['destination']]);
    }
}

$signin_is_staff = false;
$signin_is_member = false;
if ($signin_id !== '') {
    $signin_q = DB::getInstance()->prepare('SELECT COUNT(*) FROM user WHERE username = ?');
    $signin_q->execute([$signin_id]);
    $signin_is_staff = (int)$signin_q->fetchColumn() > 0;

    if (!$signin_is_staff) {
        $signin_q = DB::getInstance()->prepare('SELECT COUNT(*) FROM member WHERE member_id = ?');
        $signin_q->execute([$signin_id]);
        $signin_is_member = (int)$signin_q->fetchColumn() > 0;
    }
}

if ($signin_is_member) {
    $_POST['memberID'] = $signin_id;
    $_POST['memberPassWord'] = $signin_password;
    unset($_POST['loginID'], $_POST['loginPassword']);
    $path = 'member';
    require __DIR__ . '/member.inc.php';
} else {
    $_POST['userName'] = $signin_id;
    $_POST['passWord'] = $signin_password;
    unset($_POST['loginID'], $_POST['loginPassword']);
    $path = 'login';
    require __DIR__ . '/login.inc.php';
}
exit();
