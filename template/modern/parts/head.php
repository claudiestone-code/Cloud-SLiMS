<?php
/**
 * Modern template - <head> and opening <body>
 */
$ux_icon_url = SWB . 'webicon.ico';
$ux_images = \SLiMS\Filesystems\Storage::images();
if (!empty($sysconf['webicon']) && $ux_images->isExists($ux_icon_path = 'default/' . $sysconf['webicon'])) {
    $ux_icon_url = SWB . 'lib/minigalnano/createthumb.php?filename=images/' . $ux_icon_path . '&width=130';
}
$ux_description = (isset($_GET['p']) && $_GET['p'] === 'show_detail' && !empty($notes))
    ? mb_substr(strip_tags($notes), 0, 152)
    : ux_site_title();
$ux_page_label = strip_tags($page_title ?? ux_site_title());
$ux_default_title = 'Open Source Library Management System | Senayan';
if ($ux_page_label === $ux_default_title) $ux_page_label = ux_site_title();
elseif (str_ends_with($ux_page_label, ' | Senayan')) $ux_page_label = substr($ux_page_label, 0, -strlen('Senayan')) . ux_library_name();
?>
<!DOCTYPE html>
<html lang="<?= ux_e(substr($sysconf['default_lang'] ?? 'en', 0, 2)) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= ux_e($ux_page_label) ?></title>
    <meta name="description" content="<?= ux_e($ux_description) ?>">
    <meta name="generator" content="<?= ux_e(SENAYAN_VERSION) ?>">
    <meta name="theme-color" content="#174A8B">
    <?= $metadata ?? '' ?>
    <link rel="shortcut icon" href="<?= ux_e($ux_icon_url) ?>" type="image/x-icon">

    <!-- shared libraries (used by SLiMS content such as the member area and search filters) -->
    <link rel="stylesheet" href="<?= ux_shared('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= ux_shared('plugin/font-awesome/css/fontawesome-all.min.css') ?>">
    <link rel="stylesheet" href="<?= ux_shared('css/tailwind.min.css') ?>">
    <link rel="stylesheet" href="<?= JWB ?>toastr/toastr.min.css">
    <link rel="stylesheet" href="<?= JWB ?>colorbox/colorbox.css">
    <link rel="stylesheet" href="<?= JWB ?>ion.rangeSlider/css/ion.rangeSlider.min.css">

    <!-- modern template -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= ux_asset('modern.css') ?>">
    <link rel="stylesheet" href="<?= SWB . 'css/' . v('logout_confirm.css') ?>">

    <script src="<?= ux_shared('js/jquery.min.js') ?>"></script>
    <script src="<?= ux_shared('js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= JWB ?>toastr/toastr.min.js"></script>
    <script src="<?= JWB ?>colorbox/jquery.colorbox-min.js"></script>
    <script src="<?= JWB . v('gui.js') ?>"></script>
    <script src="<?= JWB ?>ion.rangeSlider/js/ion.rangeSlider.min.js"></script>
    <?= $js ?? '' ?>
</head>
<body class="ux-body ux-page-<?= ux_e(ux_current_page()) ?>">
<a class="ux-skip" href="#ux-main"><?= __('Skip to content') ?></a>
