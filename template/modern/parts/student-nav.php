<?php
/**
 * Modern template - signed-in student navigation.
 *
 * On desktop this is the blue left sidebar (brand, library links, catalog links and
 * the member's account actions). On phones the same markup is a drawer that a
 * "Menu" button in a compact brand bar opens.
 * Every destination appears once.
 */
$ux_page = ux_current_page();
$ux_tab = $ux_page === 'login' && is_string($_GET['sec'] ?? null) ? $_GET['sec'] : '';
$ux_tab = ['loan_history' => 'current_loan', 'title_basket' => 'reservations'][$ux_tab] ?? $ux_tab;
if ($ux_page === 'login' && $ux_tab === '') $ux_tab = 'dashboard';
$ux_member_url = static fn(string $sec) => ux_page_url(['p' => 'member', 'sec' => $sec]);
// [label, icon, url, is the current page, shows the basket count]
$ux_groups = [
    'library' => [
        [__('My library'), 'home', $ux_member_url('dashboard'), $ux_tab === 'dashboard', false],
        [__('My loans'), 'swap', $ux_member_url('current_loan'), $ux_tab === 'current_loan', false],
        [__('My reservations'), 'basket', $ux_member_url('reservations'), $ux_tab === 'reservations', true],
    ],
    'browse' => [
        [__('Catalog'), 'search', SWB . 'index.php?search=search&keywords=', $ux_page === 'catalog', false],
        // current only when the URL has #library-guide; assets/modern.js sets aria-current on this link
        [__('Library guide'), 'info', SWB . 'index.php#library-guide', false, false],
    ],
    'account' => [
        [__('Bookmarks'), 'bookmark', $ux_member_url('bookmark'), $ux_tab === 'bookmark', false],
        [__('Profile'), 'user', $ux_member_url('my_account'), $ux_tab === 'my_account', false],
    ],
];
$ux_group_labels = ['library' => __('Your library'), 'browse' => __('Browse'), 'account' => __('Account')];
$ux_brand = static function (string $class) {
    return '<a class="' . $class . '" href="' . SWB . 'index.php">' . ux_logo('ux-logo-icon')
        . '<span class="ux-brand-text"><span class="ux-brand-name">' . ux_e(ux_library_name()) . '</span> '
        . (ux_library_subname() !== '' ? '<span class="ux-brand-sub">' . ux_e(ux_library_subname()) . '</span>' : '')
        . '</span></a>';
};
$ux_count = static fn() => '<span class="ux-count js-basket-count" title="' . ux_e(__('Titles in your reservation basket')) . '">' . ux_basket_count() . '</span>';
?>
<div class="ux-mobilebar">
    <?= $ux_brand('ux-brand ux-mobilebar-brand') ?>
    <button class="ux-mobilebar-menu" type="button" aria-controls="ux-student-side" aria-expanded="false">
        <?= ux_icon('menu') ?><span><?= __('Menu') ?></span>
    </button>
</div>
<div class="ux-drawer-backdrop" hidden></div>
<aside class="ux-student-side" id="ux-student-side" aria-label="<?= ux_e(__('Member menu')) ?>">
    <div class="ux-student-panel">
        <div class="ux-side-top">
            <?= $ux_brand('ux-brand ux-side-brand') ?>
            <button class="ux-side-close" type="button"><?= ux_icon('close') ?><span class="sr-only"><?= __('Close menu') ?></span></button>
        </div>
        <?php foreach (['library', 'browse'] as $ux_key): ?>
        <nav class="ux-side-group" aria-label="<?= ux_e($ux_group_labels[$ux_key]) ?>">
            <ul>
            <?php foreach ($ux_groups[$ux_key] as [$label, $icon, $url, $here, $has_count]): ?>
                <li><a href="<?= ux_e($url) ?>"<?= $here ? ' aria-current="page"' : '' ?><?= str_contains($url, '#library-guide') ? ' data-guide-link' : '' ?>>
                    <?= ux_icon($icon, 'ux-icon ux-side-icon') ?>
                    <span class="ux-side-label"><?= ux_e($label) ?></span>
                    <?= $has_count ? $ux_count() : '' ?>
                </a></li>
            <?php endforeach; ?>
            </ul>
        </nav>
        <?php endforeach; ?>
        <nav class="ux-side-group ux-side-account" aria-label="<?= ux_e($ux_group_labels['account']) ?>">
            <p class="ux-side-member" title="<?= ux_e($_SESSION['m_name'] ?? '') ?>">
                <span class="ux-side-avatar" aria-hidden="true"><?= ux_e(mb_strtoupper(mb_substr(trim((string)($_SESSION['m_name'] ?? '?')), 0, 1)) ?: '?') ?></span>
                <span class="ux-side-label"><span class="sr-only"><?= __('Signed in as') ?> </span><?= ux_e($_SESSION['m_name'] ?? __('My account')) ?></span>
            </p>
            <ul>
            <?php foreach ($ux_groups['account'] as [$label, $icon, $url, $here]): ?>
                <li><a href="<?= ux_e($url) ?>"<?= $here ? ' aria-current="page"' : '' ?>>
                    <?= ux_icon($icon, 'ux-icon ux-side-icon') ?>
                    <span class="ux-side-label"><?= ux_e($label) ?></span>
                </a></li>
            <?php endforeach; ?>
                <li><button type="button" data-logout-confirm data-logout-url="<?= ux_e(SWB . 'index.php?p=member&logout=1') ?>">
                    <?= ux_icon('logout', 'ux-icon ux-side-icon') ?>
                    <span class="ux-side-label"><?= __('Log out') ?></span>
                </button></li>
            </ul>
        </nav>
    </div>
</aside>
