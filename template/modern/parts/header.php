<?php
/**
 * Modern template - site header with library name and main menu.
 * Shown to guests only: a signed-in student gets the sidebar (student-nav.php) instead.
 */
$ux_page = ux_current_page();
$ux_menu = [
    'catalog' => [__('Catalog'), 'index.php?search=search&keywords='],
    'guide' => [__('Library guide'), SWB . 'index.php#library-guide'],
];
?>
<header class="ux-header">
    <div class="ux-container ux-header-inner">
        <a class="ux-brand" href="index.php">
            <?= ux_logo() ?>
            <span class="ux-brand-text">
                <span class="ux-brand-name"><?= ux_e(ux_library_name()) ?></span>
                <?php if (ux_library_subname() !== ''): ?>
                <span class="ux-brand-sub"><?= ux_e(ux_library_subname()) ?></span>
                <?php endif; ?>
            </span>
        </a>

        <button class="ux-menu-toggle" type="button" aria-controls="ux-nav" aria-expanded="false">
            <?= ux_icon('menu') ?><span class="sr-only"><?= __('Menu') ?></span>
        </button>

        <nav class="ux-nav" id="ux-nav" aria-label="<?= __('Main menu') ?>">
            <ul class="ux-nav-links">
                <?php foreach ($ux_menu as $key => [$label, $url]): ?>
                <li><a href="<?= ux_e($url) ?>"<?= $ux_page === $key ? ' class="is-active" aria-current="page"' : '' ?><?= str_contains($url, '#library-guide') ? ' data-guide-link' : '' ?>><?= ux_e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <a class="ux-btn ux-btn-outline ux-login-btn<?= $ux_page === 'login' ? ' is-active' : '' ?>" href="index.php?p=login"><?= __('Sign in') ?></a>
    </div>
</header>
