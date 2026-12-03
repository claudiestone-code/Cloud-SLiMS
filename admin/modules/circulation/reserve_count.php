<?php
/**
 * Reservation requests waiting for staff: JSON for the badge in the staff sidebar.
 *
 *   GET reserve_count.php?after=<highest request number the page has already announced>
 *   -> {"count": waiting requests, "new": waiting requests newer than "after", "latest": highest request number}
 *
 * The sidebar polls this while a page is open. A poll must not keep a signed-in session
 * alive, so unlike session_check.inc.php this file never renews the login time and never
 * saves the session. A timed-out or signed-out session just gets a 401.
 */
define('INDEX_AUTH', '1');
require '../../../sysconfig.inc.php';
require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-circulation');
require SB . 'admin/default/session.inc.php';

$reply = static function (int $status, array $body): void {
    while (ob_get_level()) ob_end_clean();
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($body);
    exit;
};

// same checks as session_check.inc.php, without its side effects
if (!isset($_SESSION['uname'], $_SESSION['checksum'], $_SESSION['logintime'])) {
    $reply(401, ['error' => 'signed_out']);
}
$server_addr = config('loadbalanced.env')
    ? ip()->getProxyIp()
    : ($_SERVER['SERVER_ADDR'] ?? ($_SERVER['LOCAL_ADDR'] ?? gethostbyname($_SERVER['SERVER_NAME'])));
if ($_SESSION['checksum'] != md5($server_addr . SB . 'admin')) {
    $reply(401, ['error' => 'signed_out']);
}
if ((time() - $_SESSION['logintime']) >= $sysconf['session_timeout'] && !isset($_SESSION['remember_me'])) {
    $reply(401, ['error' => 'timed_out']);
}
// only staff who can open the Reservations page
if (!\SLiMS\Reservation\Queue::canView()) {
    $reply(403, ['error' => 'not_allowed']);
}
// leave the session untouched (abort = no write, so the session file is not even re-timestamped)
if (session_status() === PHP_SESSION_ACTIVE) session_abort();

$after = isset($_GET['after']) && is_scalar($_GET['after']) ? (int)$_GET['after'] : 0;
$summary = \SLiMS\Reservation\Queue::summary();
$reply(200, [
    'count' => $summary['count'],
    'new' => \SLiMS\Reservation\Queue::newSince($after),
    'latest' => $summary['latest'],
]);
