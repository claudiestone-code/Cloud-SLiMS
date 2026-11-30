<?php
/**
 * Modern template - generic content page (library information, news,
 * book detail, member area, help pages...)
 */
$ux_p = $_GET['p'] ?? '';
$ux_title = trim(strip_tags((string)($page_title ?? '')));
// page titles look like "Page | Library name": keep the first part
if (strpos($ux_title, '|') !== false) $ux_title = trim(explode('|', $ux_title)[0]);
$ux_is_detail = $ux_p === 'show_detail';
$ux_is_member = $ux_p === 'member';
?>
<main id="ux-main" class="ux-page">
    <div class="ux-container">
        <nav class="ux-breadcrumb" aria-label="<?= __('Breadcrumb') ?>">
            <a href="index.php"><?= __('Home') ?></a><span>/</span>
            <?php if ($ux_is_detail): ?>
                <a href="index.php?search=search&amp;keywords="><?= __('Catalog') ?></a><span>/</span><?= __('Book details') ?>
            <?php elseif ($ux_is_member): ?>
                <?= __('My account') ?>
            <?php else: ?>
                <?= ux_e($ux_title) ?>
            <?php endif; ?>
        </nav>
        <?php if (!$ux_is_detail && !$ux_is_member && $ux_title !== ''): ?>
            <h1 class="ux-page-title"><?= ux_e($ux_title) ?></h1>
        <?php endif; ?>
        <div class="ux-content<?= $ux_is_detail ? ' ux-content-detail' : ' ux-card ux-content-card' ?><?= $ux_is_member ? ' ux-content-member' : '' ?>">
            <?= $main_content ?>
        </div>
    </div>
</main>
