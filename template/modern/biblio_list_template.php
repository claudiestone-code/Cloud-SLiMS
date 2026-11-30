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
    $detail_url = 'index.php?p=show_detail&id=' . $biblio_id . '&keywords=' . urlencode((string)($settings['keywords'] ?? ''));

    // cover thumbnail
    $image = !empty($biblio_detail['image']) ? 'images/docs/' . $biblio_detail['image'] : 'images/default/image.png';
    $thumb_url = './lib/minigalnano/createthumb.php?filename=' . urlencode($image) . '&width=160';

    $authors = ux_authors($biblio_id);
    $meta = ux_meta_line($biblio_id);
    $copies = ux_copies($biblio_id);

    $year = trim((string)($biblio_detail['publish_year'] ?? ''));
    $call_number = trim((string)($biblio_detail['call_number'] ?? ''));
    $extra = array_filter([$year, $call_number !== '' ? __('Call number') . ' ' . $call_number : '']);

    $badge_class = $copies['available'] > 0 ? 'ux-badge-success' : 'ux-badge-muted';
    $badge_text = $copies['total'] > 0 ? ux_copies_label($copies['available']) : __('No copies registered');

    $bookmark = '';
    $basket = '';
    if (utility::isMemberLogin()) {
        $is_marked = in_array($biblio_id, $_SESSION['bookmark'] ?? []) || isset($_SESSION['bookmark'][$biblio_id]);
        $bookmark = '<a href="javascript:void(0)" data-id="' . $biblio_id . '" class="bookMarkBook ux-link ux-link-sm">'
            . '<label id="label-' . $biblio_id . '" class="m-0" style="cursor:pointer">' . ($is_marked ? __('Bookmarked') : __('Bookmark')) . '</label></a>';
        $basket = '<a href="javascript:void(0)" class="add-to-chart-button ux-link ux-link-sm" data-biblio="' . $biblio_id . '">' . __('Add to reservation basket') . '</a>';
    }

    $output = '<article class="ux-card ux-result" id="card-' . $biblio_id . '">';
    $output .= '<a class="ux-result-cover" href="' . ux_e($detail_url) . '" tabindex="-1" aria-hidden="true"><img loading="lazy" src="' . ux_e($thumb_url) . '" alt=""></a>';
    $output .= '<div class="ux-result-body">';
    $output .= '<h2 class="ux-result-title"><a href="' . ux_e($detail_url) . '">' . ux_e(mb_strimwidth($title, 0, 160, '…')) . '</a></h2>';
    if ($authors !== '') $output .= '<p class="ux-book-author">' . ux_e($authors) . '</p>';
    $meta_line = implode(' · ', array_filter(array_merge([$meta], $extra)));
    if ($meta_line !== '') $output .= '<p class="ux-book-meta ux-result-meta">' . ux_e($meta_line) . '</p>';
    $output .= '<div class="ux-book-foot">';
    $output .= '<span class="ux-badge ' . $badge_class . '">' . ux_e($badge_text) . '</span>';
    $output .= '<span class="ux-result-actions">' . $bookmark . $basket
        . '<a class="ux-link ux-link-sm" href="' . ux_e($detail_url) . '">' . __('View details') . ' ' . ux_icon('arrow-right', 'ux-icon-sm') . '</a></span>';
    $output .= '</div></div></article>';

    return $output;
}
