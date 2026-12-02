<?php
/**
 * Modern template - site header with library name and main menu
 */
$ux_page = ux_current_page();
$ux_member = utility::isMemberLogin();
$ux_menu = [
    'catalog' => [__('Catalog'), 'index.php?search=search&keywords='],
    'borrowing' => [__('Borrowing guide'), 'index.php#borrowing-guide'],
    'libinfo' => [__('Library information'), 'index.php#library-information'],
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
                <li><a href="<?= ux_e($url) ?>"<?= $ux_page === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= ux_e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($ux_member): ?>
            <div class="ux-account dropdown">
                <button class="ux-btn ux-btn-outline dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <?= ux_icon('user') ?> <?= ux_e($_SESSION['m_name'] ?? __('My account')) ?>
                </button>
                <div class="dropdown-menu dropdown-menu-right">
                    <a class="dropdown-item" href="index.php?p=member"><?= __('My library') ?></a>
                    <a class="dropdown-item" href="index.php?p=member&amp;sec=reservations"><?= __('My reservations') ?>
                        <span id="count-basket" class="badge badge-primary"><?= count($_SESSION['m_mark_biblio'] ?? []) ?></span></a>
                    <a class="dropdown-item" href="index.php?p=member&amp;sec=bookmark"><?= __('Bookmarks') ?></a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="index.php?p=member&amp;logout=1"><?= __('Log out') ?></a>
                </div>
            </div>
            <?php endif; ?>
        </nav>
        <?php if (!$ux_member): ?>
            <a class="ux-btn ux-btn-outline ux-login-btn<?= $ux_page === 'login' ? ' is-active' : '' ?>" href="index.php?p=login"><?= __('Sign in') ?></a>
        <?php endif; ?>
    </div>
    <?php if ($ux_member): ?>
        <?php
        $ux_tab = $ux_page === 'login' && is_string($_GET['sec'] ?? null) ? $_GET['sec'] : '';
        $ux_tab = ['loan_history' => 'current_loan', 'title_basket' => 'reservations'][$ux_tab] ?? $ux_tab;
        $ux_tabs = [
            'dashboard' => __('My library'),
            'current_loan' => __('My loans'),
            'reservations' => __('My reservations'),
            'my_account' => __('Profile'),
        ];
        ?>
        <nav class="ux-student-nav" aria-label="<?= __('Member menu') ?>">
            <div class="ux-container">
                <?php foreach ($ux_tabs as $key => $label): ?>
                    <a href="<?= ux_e(ux_page_url(['p' => 'member', 'sec' => $key])) ?>"<?= ($ux_tab === $key || ($ux_page === 'login' && $ux_tab === '' && $key === 'dashboard')) ? ' aria-current="page"' : '' ?>><?= ux_e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>
</header>
