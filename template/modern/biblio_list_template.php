<?php
/**
 * Modern template - one search result (used by every SLiMS search engine)
 */
require_once __DIR__ . '/functions.php';

/**
 * Format one bibliographic record for the search result list
 *
 * @param object $dbs
 * @param array  $biblio_detail
 * @param int    $n
 * @param array  $settings
 * @param array  $return_back
 * @return string
 */
function biblio_list_format($dbs, $biblio_detail, $n, $settings = array(), &$return_back = array())
{
    $biblio_id = (int)$biblio_detail['biblio_id'];
    $title = (string)$biblio_detail['title'];
    $detail_url = ux_book_url($biblio_id, (filter_input_array(INPUT_GET) ?? []) + $settings);

    $authors = ux_authors($biblio_id);
    $meta = ux_meta_line($biblio_id);
    $copies = ux_copies($biblio_id);

    $year = trim((string)($biblio_detail['publish_year'] ?? ''));
    $call_number = trim((string)($biblio_detail['call_number'] ?? ''));
    $extra = array_filter([$year, $call_number !== '' ? __('Call number') . ' ' . $call_number : '']);

    [$badge_text, $badge_class] = ux_copy_status($copies);

    $bookmark = '';
    $basket = '';
    if (utility::isMemberLogin()) {
        $is_marked = in_array($biblio_id, $_SESSION['bookmark'] ?? []) || isset($_SESSION['bookmark'][$biblio_id]);
        $bookmark = '<a href="javascript:void(0)" data-id="' . $biblio_id . '" class="bookMarkBook ux-link ux-link-sm">'
            . '<label id="label-' . $biblio_id . '" class="m-0" style="cursor:pointer">' . ($is_marked ? __('Bookmarked') : __('Bookmark')) . '</label></a>';
        if (ux_can_reserve($copies)) {
            $basket = '<button type="button" class="add-to-chart-button ux-btn ux-btn-outline ux-btn-sm" data-biblio="' . $biblio_id . '">' . __('Add to reservation basket') . '</button>';
        }
    }

    $output = '<article class="ux-card ux-result" id="card-' . $biblio_id . '">';
    $output .= '<div class="ux-result-body">';
    $output .= '<h2 class="ux-result-title"><a href="' . ux_e($detail_url) . '">' . ux_e(mb_strimwidth($title, 0, 160, '…')) . '</a></h2>';
    if ($authors !== '') $output .= '<p class="ux-book-author">' . ux_e($authors) . '</p>';
    $meta_line = implode(' · ', array_filter(array_merge([$meta], $extra)));
    if ($meta_line !== '') $output .= '<p class="ux-book-meta ux-result-meta">' . ux_e($meta_line) . '</p>';
    $output .= '</div><div class="ux-result-stock"><span class="ux-badge ' . $badge_class . '">' . ux_e($badge_text) . '</span>';
    if ($copies['total'] > 0) {
        $output .= '<p>' . ux_e(ux_copies_available($copies)) . '</p>';
    }
    if ($copies['shelf'] !== '') {
        $output .= '<p>' . ux_e(sprintf(__('Shelf %s'), $copies['shelf'])) . '</p>';
    }
    $output .= '</div><div class="ux-result-actions"><a class="ux-btn ux-btn-outline ux-btn-sm" href="' . ux_e($detail_url) . '">' . __('View details') . '</a>' . $bookmark . $basket . '</div></article>';

    return $output;
}
