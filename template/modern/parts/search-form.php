<?php
/**
 * Modern template - catalog search box
 */
$ux_query = '';
foreach (['keywords', 'title', 'author', 'subject', 'isbn'] as $ux_field) {
    if (!empty($_GET[$ux_field]) && is_string($_GET[$ux_field])) {
        $ux_query = trim(strip_tags($_GET[$ux_field]));
        break;
    }
}
?>
<form class="ux-search" action="index.php" method="get" role="search">
    <input type="hidden" name="search" value="search">
    <label class="ux-search-field">
        <span class="sr-only"><?= __('Search the catalog') ?></span>
        <?= ux_icon('search', 'ux-search-icon') ?>
        <input type="search" name="keywords" value="<?= ux_e($ux_query) ?>" autocomplete="off"
               placeholder="<?= __('Search by title, author, subject, or ISBN') ?>">
    </label>
    <button class="ux-btn ux-btn-primary ux-search-btn" type="submit"><?= __('Search') ?></button>
</form>
