<?php
// stylesheet of the simplified cataloguing pages (works with every admin template)
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}
$qc_css = SB . 'admin/admin_template/modern/components.css';
?>
<link rel="stylesheet" href="<?= AWB ?>admin_template/modern/components.css?v=<?= is_file($qc_css) ? filemtime($qc_css) : 1 ?>">
