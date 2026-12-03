<?php
/**
 * Copyright (C) 2007,2008  Arie Nugraha (dicarve@yahoo.com)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 *
 */

// key to authenticate
define('INDEX_AUTH', '1');

require '../../../sysconfig.inc.php';
// IP based access limitation
require LIB.'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-membership');
require SB.'admin/default/session.inc.php';

// privileges checking
$can_read = utility::havePrivilege('membership', 'r');
if (!$can_read) { die(); }

// "Browse members" picker (Circulation > Start Transaction): one page of members that match a search.
// Same permission as the autocomplete below (membership read); it also needs a live, unexpired staff session.
if (isset($_POST['browse'])) {
    require SB.'admin/default/session_check.inc.php';
    $per_page = 10;
    $keywords = isset($_POST['keywords']) && is_string($_POST['keywords']) ? trim($_POST['keywords']) : '';
    $page = isset($_POST['page']) && is_scalar($_POST['page']) ? max(1, (int)$_POST['page']) : 1;
    $db = \SLiMS\DB::getInstance();
    $where = '';
    $params = array();
    if ($keywords !== '') {
        // search by name or member ID, like the autocomplete (a literal % or _ typed by staff is not a wildcard)
        $like = '%'.addcslashes($keywords, '\\%_').'%';
        $where = ' WHERE member_id LIKE ? OR member_name LIKE ?';
        $params = array($like, $like);
    }
    $count = $db->prepare('SELECT COUNT(*) FROM member'.$where);
    $count->execute($params);
    $total = (int)$count->fetchColumn();
    $pages = max(1, (int)ceil($total / $per_page));
    $page = min($page, $pages);
    // expired / pending are the same conditions the member class uses when a transaction is started
    $list = $db->prepare('SELECT member_id, member_name, (expire_date < CURDATE()) AS is_expired, is_pending
        FROM member'.$where.' ORDER BY member_name ASC, member_id ASC LIMIT '.$per_page.' OFFSET '.(($page - 1) * $per_page));
    $list->execute($params);
    $items = array();
    foreach ($list->fetchAll(\PDO::FETCH_ASSOC) as $row) {
        $items[] = array(
            'id' => (string)$row['member_id'],
            'name' => (string)$row['member_name'],
            'expired' => (bool)$row['is_expired'],
            'pending' => (bool)$row['is_pending'],
        );
    }
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode(array('items' => $items, 'page' => $page, 'pages' => $pages, 'total' => $total, 'perPage' => $per_page));
    exit();
}

header('Content-type: text/json');
$json_array = array();

// get search value
if (isset($_POST['inputSearchVal'])) {
    $searchVal = $dbs->escape_string(trim($_POST['inputSearchVal']));
} else {
    $json_array[] = '';
    echo json_encode($json_array);
    exit();
}
// query to database
$member_q = $dbs->query("SELECT member_id, member_name
    FROM member WHERE member_id LIKE '%$searchVal%' OR member_name LIKE '%$searchVal%' LIMIT 10");
if ($member_q->num_rows < 1) {
    $json_array[] = 'NO DATA FOUND';
    echo json_encode($json_array);
    exit();
}

// loop data
while ($member_d = $member_q->fetch_row()) {
    $json_array[] = $member_d[0].' &lt;'.$member_d[1].'&gt;';
}
// encode to JSON array
if (!function_exists('json_encode')) {
    echo json_encode($json_array);
    exit();
}

echo json_encode($json_array);
