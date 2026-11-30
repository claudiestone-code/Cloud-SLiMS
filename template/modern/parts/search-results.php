<?php
/**
 * Modern template - search results
 */
$ux_found = isset($engine) ? (int)$engine->getNumRows() : 0;
$ux_keywords_text = trim(strip_tags((string)($keywords ?? '')));
?>
<main id="ux-main">
    <section class="ux-band">
        <div class="ux-container">
            <nav class="ux-breadcrumb" aria-label="<?= __('Breadcrumb') ?>"><a href="index.php"><?= __('Home') ?></a><span>/</span><?= __('Catalog') ?></nav>
            <h1 class="ux-page-title"><?= __('Catalog') ?></h1>
            <?php include __DIR__ . '/search-form.php'; ?>
        </div>
    </section>

    <div class="ux-container ux-results-layout">
        <aside class="ux-filters">
            <h2 class="ux-filters-title"><?= __('Filter by') ?></h2>
            <?= isset($engine) ? $engine->getFilter($opac, true) : '' ?>
        </aside>
        <section class="ux-results">
            <div class="ux-results-bar">
                <p class="ux-results-count">
                    <?php if ($ux_keywords_text !== ''): ?>
                        <?= sprintf(__('%1$s results for %2$s'), '<strong>' . $ux_found . '</strong>', '<strong>“' . ux_e(mb_strimwidth($ux_keywords_text, 0, 40, '…')) . '”</strong>') ?>
                    <?php else: ?>
                        <?= sprintf(__('%s books in the catalog'), '<strong>' . $ux_found . '</strong>') ?>
                    <?php endif; ?>
                </p>
                <label class="ux-sort">
                    <span><?= __('Sort by') ?></span>
                    <select class="custom-select custom-select-sm" id="search-order"><?= $sort_select ?? '' ?></select>
                </label>
            </div>
            <?php
            if (ENVIRONMENT == 'development' && isset($engine) && !empty($engine->getError())) {
                echo '<div class="ux-alert ux-alert-danger">' . ux_e($engine->getError()) . '</div>';
            }
            if (trim(strip_tags($main_content)) === '') {
                echo '<div class="ux-card ux-empty"><strong>' . __('No books found.') . '</strong> ' . __('Try a different word, or check the spelling.') . '</div>';
            } else {
                echo '<div class="ux-result-list">' . $main_content . '</div>';
            }
            ?>
        </section>
    </div>
</main>
