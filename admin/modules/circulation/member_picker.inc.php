<?php
/**
 * "Browse members" picker for Circulation > Start Transaction.
 *
 * Included by index.php next to the Member ID field. The button opens a dialog with a
 * searchable, paginated list of members (data: membership/member_AJAX_response.php, mode "browse").
 * Choosing a member only fills the Member ID field: the normal Start Transaction button then runs
 * the existing member checks (unknown ID, expired or pending membership) as always.
 * Styles live here so the picker looks the same with every admin theme.
 */
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}
$picker_text = [
    'title' => __('Browse members'),
    'search' => __('Search by name or Member ID'),
    'close' => __('Close'),
    'previous' => __('Previous'),
    'next' => __('Next'),
    'none' => __('No members found.'),
    'failed' => __('Members could not be loaded. Try again.'),
    'loading' => __('Loading members...'),
    'count' => __('%d members'),
    'one' => __('1 member'),
    'page' => __('Page %1 of %2'),
    'id' => __('Member ID'),
    'expired' => __('Membership expired'),
    'pending' => __('Membership pending'),
];
?>
<style>
    .ux-member-picker { width: min(560px, calc(100vw - 24px)); max-height: calc(100vh - 48px); padding: 0; border: 1px solid #dcdfe4; border-radius: 8px; background: #fff; color: #3c434c; box-shadow: 0 18px 48px rgba(15, 30, 60, .28); font-family: "Inter", "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif; }
    .ux-member-picker::backdrop { background: rgba(10, 25, 50, .5); }
    .ux-mp-box { display: flex; flex-direction: column; gap: 10px; padding: 20px 22px 18px; max-height: calc(100vh - 50px); }
    .ux-mp-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .ux-mp-title { margin: 0; font-size: 20px; font-weight: 600; color: #1f2328; }
    .ux-mp-x { width: 40px; height: 40px; border: 0; border-radius: 6px; background: transparent; font-size: 26px; line-height: 1; color: #5f6670; cursor: pointer; }
    .ux-mp-x:hover { background: #f3f4f6; }
    .ux-mp-label { margin: 0; font-size: 14px; font-weight: 500; color: #1f2328; }
    .ux-mp-search { width: 100%; height: 44px; padding: 0 14px; font-size: 15px; border: 1px solid #dcdfe4; border-radius: 6px; }
    .ux-mp-status { margin: 0; min-height: 20px; font-size: 13px; color: #5f6670; }
    .ux-mp-list { flex: 1 1 auto; margin: 0; padding: 0; list-style: none; overflow-y: auto; border: 1px solid #e8eaed; border-radius: 6px; }
    .ux-mp-list li + li { border-top: 1px solid #e8eaed; }
    .ux-mp-item { display: flex; align-items: center; flex-wrap: wrap; gap: 4px 12px; width: 100%; min-height: 48px; padding: 8px 14px; border: 0; background: #fff; text-align: left; cursor: pointer; font-size: 15px; color: #1f2328; }
    .ux-mp-item:hover { background: #eef5fc; }
    .ux-mp-name { flex: 1 1 200px; min-width: 0; font-weight: 600; overflow-wrap: anywhere; }
    .ux-mp-id { color: #5f6670; font-size: 14px; font-variant-numeric: tabular-nums; }
    .ux-mp-tag { padding: 2px 8px; border-radius: 4px; background: #fff4e0; color: #8a5300; font-size: 12px; font-weight: 600; }
    .ux-mp-empty { padding: 18px 14px; color: #5f6670; }
    .ux-mp-pager { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .ux-mp-pager .btn { min-width: 96px; min-height: 40px; }
    .ux-mp-page { font-size: 14px; color: #5f6670; text-align: center; }
    .ux-member-picker :focus-visible { outline: 3px solid #2164b5; outline-offset: -2px; }
    .ux-mp-search:focus-visible, .ux-mp-pager .btn:focus-visible, .ux-mp-x:focus-visible { outline-offset: 2px; }
    @media (max-width: 480px) { .ux-mp-box { padding: 16px 14px 14px; } .ux-mp-pager .btn { min-width: 80px; } }
</style>
<script type="text/javascript">
(function ($) {
    var text = <?= json_encode($picker_text, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var url = <?= json_encode(MWB . 'membership/member_AJAX_response.php') ?>;
    var $button = $('#browseMembers');
    var $field = $('#memberID');
    var $start = $('#start');
    if (!$button.length || !$field.length || typeof HTMLDialogElement !== 'function') { $button.hide(); return; }

    // a page that was opened before leaves its dialog in <body>
    $('#ux-member-picker').remove();
    var $dialog = $(
        '<dialog id="ux-member-picker" class="ux-member-picker" aria-labelledby="ux-mp-title">' +
        '<div class="ux-mp-box">' +
        '<div class="ux-mp-head"><h2 class="ux-mp-title" id="ux-mp-title"></h2>' +
        '<button type="button" class="ux-mp-x"></button></div>' +
        '<label class="ux-mp-label" for="ux-mp-search"></label>' +
        '<input type="text" role="searchbox" id="ux-mp-search" class="ux-mp-search" autocomplete="off" spellcheck="false" />' +
        '<p class="ux-mp-status" role="status" aria-live="polite"></p>' +
        '<ul class="ux-mp-list"></ul>' +
        '<div class="ux-mp-pager"><button type="button" class="btn btn-default ux-mp-prev"></button>' +
        '<span class="ux-mp-page"></span><button type="button" class="btn btn-default ux-mp-next"></button></div>' +
        '</div></dialog>'
    ).appendTo(document.body);
    var dialog = $dialog[0];
    var $search = $dialog.find('.ux-mp-search'), $list = $dialog.find('.ux-mp-list'), $status = $dialog.find('.ux-mp-status');
    var $prev = $dialog.find('.ux-mp-prev'), $next = $dialog.find('.ux-mp-next'), $pageText = $dialog.find('.ux-mp-page');
    $dialog.find('.ux-mp-title').text(text.title);
    $dialog.find('.ux-mp-label').text(text.search);
    $dialog.find('.ux-mp-x').text('\u00d7').attr('aria-label', text.close);
    $prev.text(text.previous);
    $next.text(text.next);

    var page = 1, pages = 1, request = 0, timer = null;

    function render(data, focusFirst) {
        pages = data.pages; page = data.page;
        $list.empty();
        if (!data.items.length) {
            $('<li class="ux-mp-empty">').text(text.none).appendTo($list);
        }
        $.each(data.items, function (i, m) {
            var $b = $('<button type="button" class="ux-mp-item">').attr('data-id', m.id);
            $('<span class="ux-mp-name">').text(m.name).appendTo($b);
            $('<span class="ux-mp-id">').text(text.id + ': ' + m.id).appendTo($b);
            if (m.expired) $('<span class="ux-mp-tag">').text(text.expired).appendTo($b);
            if (m.pending) $('<span class="ux-mp-tag">').text(text.pending).appendTo($b);
            $('<li>').append($b).appendTo($list);
        });
        $status.text(data.total === 1 ? text.one : text.count.replace('%d', data.total));
        $pageText.text(text.page.replace('%1', data.page).replace('%2', data.pages));
        $prev.prop('disabled', data.page <= 1);
        $next.prop('disabled', data.page >= data.pages);
        if (focusFirst) {
            var $first = $list.find('.ux-mp-item').first();
            if ($first.length) $first.focus(); else $search.focus();
        }
    }
    function load(p, focusFirst) {
        var mine = ++request;
        $status.text(text.loading);
        $.ajax({ url: url, type: 'POST', dataType: 'json', data: { browse: 1, keywords: $search.val(), page: p } })
            .done(function (data) { if (mine === request && data && $.isArray(data.items)) render(data, focusFirst); })
            .fail(function () { if (mine === request) { $list.empty(); $status.text(text.failed); } });
    }

    function open() {
        $search.val('');
        load(1, false);
        dialog.showModal();
        $search.focus();
    }
    function choose(id) {
        $field.val(id);
        dialog.close();
        // the next step is the normal Start Transaction button
        $start.focus();
    }

    $button.on('click', function (e) { e.preventDefault(); open(); });
    $dialog.find('.ux-mp-x').on('click', function () { dialog.close(); });
    // Escape (built in) and a click on the dim backdrop both close it and give focus back to the button
    $dialog.on('click', function (e) { if (e.target === dialog) dialog.close(); });
    $dialog.on('close', function () { if (!$field.is(':focus') && !$start.is(':focus')) $button.focus(); });
    // keep key presses and clicks inside the dialog from reaching page-level shortcuts
    $dialog.on('keyup click', function (e) { e.stopPropagation(); });

    $search.on('input', function () { clearTimeout(timer); timer = setTimeout(function () { load(1, false); }, 250); });
    $search.on('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); $list.find('.ux-mp-item').first().focus(); }
        else if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); load(1, false); }
    });
    $list.on('click', '.ux-mp-item', function () { choose($(this).attr('data-id')); });
    $list.on('keydown', '.ux-mp-item', function (e) {
        var $items = $list.find('.ux-mp-item'), i = $items.index(this);
        if (e.key === 'ArrowDown') { e.preventDefault(); if (i < $items.length - 1) $items.eq(i + 1).focus(); else if (!$next.prop('disabled')) $next.focus(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); if (i > 0) $items.eq(i - 1).focus(); else $search.focus(); }
    });
    $prev.on('click', function () { load(page - 1, true); });
    $next.on('click', function () { load(page + 1, true); });
})(jQuery);
</script>
