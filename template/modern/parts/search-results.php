<?php
/**
 * Modern template - search results
 */
$ux_found = isset($engine) ? (int)$engine->getNumRows() : 0;
$ux_keywords_text = trim(strip_tags((string)($keywords ?? '')));
$ux_filters = isset($engine) ? $engine->getFilter($opac) : [];
$ux_order = array_flip(['availability', 'colltype', 'lang', 'years', 'location', 'gmd', 'attachment']);
usort($ux_filters, static fn($a, $b) => ($ux_order[$a['name']] ?? 99) <=> ($ux_order[$b['name']] ?? 99));
$ux_query = filter_input_array(INPUT_GET) ?? [];
$ux_request = is_string($ux_query['filter'] ?? null) ? json_decode($ux_query['filter'], true) : [];
$ux_selected = is_array($ux_request) ? $ux_request : [];
$ux_active = [];
foreach ($ux_filters as &$ux_filter) {
    $name = $ux_filter['name'];
    if ($name === 'availability') $ux_filter['items'][0]['label'] = __('Available copies only');
    if ($ux_filter['type'] === 'range') {
        $value = $ux_selected[$name] ?? '';
        if (is_string($value) && preg_match('/^\d{4};\d{4}$/D', $value) && $value !== $ux_filter['from'] . ';' . $ux_filter['to']) {
            $ux_active[] = str_replace(';', '–', $value);
        }
        continue;
    }
    foreach (($ux_filter['items'] ?? []) as $index => $item) {
        $key = $ux_filter['type'] === 'checkbox' ? $name . '[' . $index . ']' : $name;
        $value = $ux_selected[$key] ?? null;
        if ((is_scalar($value) && (string)$value === (string)$item['value']) || ($ux_query[$name] ?? null) === $item['label']) {
            $ux_active[] = $item['label'];
        }
    }
}
unset($ux_filter);
$ux_reset = ux_catalog_query($ux_query);
unset($ux_reset['filter'], $ux_reset['page'], $ux_reset['gmd'], $ux_reset['colltype'], $ux_reset['location'], $ux_reset['lang'], $ux_reset['year']);
if (isset($ux_selected['sort']) && is_scalar($ux_selected['sort'])) {
    $ux_reset['filter'] = json_encode(['sort' => $ux_selected['sort']]);
}
?>
<main id="ux-main">
    <section class="ux-band">
        <div class="ux-container">
            <h1 class="ux-page-title"><?= __('Search the library catalog') ?></h1>
            <p class="ux-page-lead"><?= __('Search for a book, check availability, and find its shelf.') ?></p>
            <?php include __DIR__ . '/search-form.php'; ?>
            <?php if (!utility::isMemberLogin()): ?><p class="ux-hero-note"><?= __('Browse as a guest. Sign in to reserve a book.') ?></p><?php endif; ?>
        </div>
    </section>

    <div class="ux-container ux-results-layout" data-catalog-layout>
        <div class="ux-results-controls">
            <button type="button" class="ux-btn ux-btn-outline ux-filter-toggle" aria-controls="catalog-filters" aria-expanded="false" hidden>
                <?= $ux_active ? sprintf(__('Filters (%d)'), count($ux_active)) : __('Filters') ?>
            </button>
            <label class="ux-sort">
                <span><?= __('Sort by') ?></span>
                <select class="custom-select" id="search-order"><?= $sort_select ?? '' ?></select>
            </label>
        </div>
        <aside class="ux-card ux-filters" id="catalog-filters" aria-labelledby="ux-filters-title">
            <div class="ux-filter-heading">
                <h2 id="ux-filters-title" class="ux-filters-title"><?= __('Filter results') ?></h2>
                <?php if ($ux_active): ?><a href="<?= ux_e(ux_page_url($ux_reset)) ?>"><?= __('Reset') ?></a><?php endif; ?>
            </div>
            <?= isset($engine) ? $engine->buildFilter($opac, $ux_filters) : '' ?>
        </aside>
        <section class="ux-results">
            <div class="ux-results-bar">
                <p class="ux-results-count">
                    <?php if ($ux_keywords_text !== ''): ?>
                        <?= sprintf($ux_found === 1 ? __('%1$s result for %2$s') : __('%1$s results for %2$s'), '<strong>' . $ux_found . '</strong>', '<strong>“' . ux_e(mb_strimwidth($ux_keywords_text, 0, 40, '…')) . '”</strong>') ?>
                    <?php else: ?>
                        <?= sprintf($ux_found === 1 ? __('%s title') : __('%s titles'), '<strong>' . $ux_found . '</strong>') ?>
                    <?php endif; ?>
                </p>
                <?php if ($ux_active): ?>
                <ul class="ux-active-filters" aria-label="<?= __('Active filters') ?>">
                    <?php foreach (array_unique($ux_active) as $label): ?><li class="ux-badge ux-badge-muted"><?= ux_e($label) ?></li><?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            <?php
            if (ENVIRONMENT == 'development' && isset($engine) && !empty($engine->getError())) {
                echo '<div class="ux-alert ux-alert-danger">' . ux_e($engine->getError()) . '</div>';
            }
            if (trim(strip_tags($main_content)) === '') {
                echo '<div class="ux-card ux-empty"><strong>' . __('No books found.') . '</strong> ' . __('Try a different title or remove a filter.') . '</div>';
            } else {
                echo '<div class="ux-result-list">' . $main_content . '</div>';
            }
            ?>
        </section>
    </div>
</main>
