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
        <?php if (!$ux_is_member): ?><nav class="ux-breadcrumb" aria-label="<?= __('Breadcrumb') ?>">
            <a href="index.php"><?= __('Home') ?></a><span>/</span>
            <?php if ($ux_is_detail): ?>
                <a href="<?= ux_e(ux_page_url(ux_catalog_return_query())) ?>"><?= __('Catalog') ?></a><span>/</span><?= __('Book details') ?>
            <?php else: ?>
                <?= ux_e($ux_title) ?>
            <?php endif; ?>
        </nav><?php endif; ?>
        <?php if ($ux_is_detail): ?>
            <div class="ux-page-heading">
                <p class="ux-page-title"><?= __('Book details') ?></p>
                <a class="ux-link" href="<?= ux_e(ux_page_url(ux_catalog_return_query())) ?>"><?= ux_icon('arrow-left', 'ux-icon-sm') ?> <?= __('Back to results') ?></a>
            </div>
        <?php endif; ?>
        <?php if (!$ux_is_detail && !$ux_is_member && $ux_title !== ''): ?>
            <h1 class="ux-page-title"><?= ux_e($ux_title) ?></h1>
        <?php endif; ?>
        <div class="ux-content<?= $ux_is_detail ? ' ux-content-detail' : ($ux_is_member ? ' ux-content-member' : ' ux-card ux-content-card') ?>">
            <?= $main_content ?>
        </div>
    </div>
</main>
