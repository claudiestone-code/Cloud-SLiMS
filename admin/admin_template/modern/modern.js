/* SLiMS "Modern" admin template - small interactions */
(function ($) {
    'use strict';

    var $sidebar = $('#ux-sidebar');
    var $backdrop = $('.ux-backdrop');
    var lastPage = '';

    // phone / tablet: open and close the sidebar
    function setSidebar(open) {
        var wasOpen = $('body').hasClass('ux-side-open');
        $('body').toggleClass('ux-side-open', open);
        $backdrop.prop('hidden', !open);
        $('.ux-side-toggle').attr('aria-expanded', open ? 'true' : 'false');
        // the closed drawer is hidden, so focus goes back to the button that opens it
        if (wasOpen && !open && $sidebar[0] && $sidebar[0].contains(document.activeElement)) $('.ux-side-toggle').first().trigger('focus');
    }
    $(document).on('click', '.ux-side-toggle', function () { setSidebar(!$('body').hasClass('ux-side-open')); });
    $backdrop.on('click', function () { setSidebar(false); });
    $sidebar.on('click', '.subMenuItem', function () {
        lastPage = $(this).attr('href') || '';
        $('.ux-load').removeAttr('aria-current');
        if (window.matchMedia('(max-width: 960px)').matches) setSidebar(false);
    });

    // Account entries that open an admin page in the content area (e.g. "My profile and password")
    $(document).on('click', '.ux-load', function (e) {
        e.preventDefault();
        lastPage = $(this).attr('href');
        $('.ux-load').removeAttr('aria-current');
        $(this).attr('aria-current', 'page');
        $('#mainContent').simbioAJAX(lastPage, { addData: { ajaxload: 1 } });
        if (window.matchMedia('(max-width: 960px)').matches) setSidebar(false);
    });

    // help panel: shows the SLiMS help page of the screen that is open
    function helpPath(url) {
        // ".../modules/bibliography/index.php?x=1" -> "bibliography/index.md"
        var path = (url || '').split('?')[0].split('#')[0].split('/');
        if (path.length < 2) return '';
        var file = path[path.length - 1].replace(/\.php$/, '');
        return path[path.length - 2] + '/' + file + '.md';
    }
    $(document).on('click', '.ux-help-toggle', function (e) {
        e.preventDefault();
        var $panel = $('#ux-help');
        if (!$panel.prop('hidden')) { $panel.prop('hidden', true); return; }
        var page = lastPage || $('.ux-subnav .curModuleLink').attr('href') || $('.ux-subnav .subMenuItem').first().attr('href') || '';
        var path = helpPath(page);
        var $body = $panel.find('.ux-help-body').text('…');
        $panel.prop('hidden', false);
        if (!path) { $body.text(window.uxAdmin.noHelp); return; }
        $.get(window.uxAdmin.helpUrl + encodeURIComponent(path)).done(function (html) {
            if ($.trim($('<div>').html(html).text()) === '') $body.text(window.uxAdmin.noHelp);
            else $body.html(html);
        }).fail(function () { $body.text(window.uxAdmin.noHelp); });
    });
    $(document).on('click', '.ux-help-close', function () { $('#ux-help').prop('hidden', true); });
    $(document).on('click', '.ux-restore-review', function () {
        var dialog = document.getElementById('ux-restore-dialog');
        if (!dialog || dialog.open) return;
        dialog.querySelector('[data-restore-file]').textContent = this.dataset.file;
        dialog.querySelector('[data-restore-time]').textContent = this.dataset.time;
        dialog.querySelector('[data-restore-download]').href = this.dataset.download;
        dialog.showModal();
    });
    $(document).on('keydown', function (e) {
        // Escape inside the "Log out?" dialog cancels only that dialog; the drawer stays open
        if (e.key === 'Escape' && !document.querySelector('dialog[open]')) { $('#ux-help').prop('hidden', true); setSidebar(false); }
    });
    // reservation requests waiting for staff: keep the sidebar badge current and announce new requests
    $(function () {
        var cfg = window.uxReservations;
        if (!cfg) return;
        var $badges = $('.js-reserve-count');
        var key = 'uxReserveAnnounced:' + cfg.token;
        var memory = null;
        var busy = false, stopped = false;

        // the highest request number already announced; kept per sign-in so reloads and page changes do not repeat a toast
        function announced() {
            var v = null;
            try { v = window.localStorage.getItem(key); } catch (e) { v = memory; }
            return v === null || v === '' ? null : parseInt(v, 10);
        }
        function remember(id) {
            memory = String(id);
            try { window.localStorage.setItem(key, String(id)); } catch (e) { /* in-memory copy is used */ }
        }
        // requests that were already waiting when this sign-in started are not "new"
        if (announced() === null) remember(cfg.latest);

        function setCount(count) {
            $badges.each(function () {
                var $b = $(this);
                if ($b.text().trim() === String(count)) return;
                $b.text(count).removeClass('is-bumped');
                void this.offsetWidth;
                $b.addClass('is-bumped');
            });
        }
        function toast(count) {
            if (!window.toastr) return;
            var $box = $('<div>');
            $('<span>').text(count === 1 ? cfg.text.one : cfg.text.many.replace('%d', count)).appendTo($box);
            $box.append(' <br>');
            $('<a class="notAJAX ux-reserve-toast-link">').attr('href', cfg.link).text(cfg.text.view).appendTo($box);
            window.toastr.info($box, '', {
                iconClass: 'toast-info ux-reserve-toast', timeOut: 10000, extendedTimeOut: 5000,
                closeButton: true, progressBar: false, newestOnTop: true, positionClass: 'toast-bottom-right',
                preventDuplicates: false, tapToDismiss: false
            });
        }
        function handle(data) {
            setCount(data.count);
            var seen = announced();
            if (seen === null || data.latest < seen) {
                // request numbers restarted (table emptied): start again from here without a toast
                remember(data.latest);
                return;
            }
            if (data.latest <= seen) return;
            // move past every request the server has now, even one that was processed before any poll saw it
            // (it is not "waiting" any more, so it is not announced later either)
            var waiting = data.new;
            remember(data.latest);
            // another tab may have announced these already; the stored number says so (checked above)
            if (waiting > 0) toast(waiting);
        }
        function poll() {
            if (stopped || busy || document.hidden) return;
            busy = true;
            var seen = announced();
            fetch(cfg.url + '?after=' + encodeURIComponent(seen === null ? 0 : seen), {
                credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' }
            }).then(function (res) {
                // signed out, timed out or no permission: stop (a real page action shows the usual sign-in notice)
                if (res.status === 401 || res.status === 403) { stopped = true; return null; }
                return res.ok ? res.json() : null;
            }).then(function (data) {
                if (data && typeof data.count === 'number') handle(data);
            }).catch(function () { /* try again at the next interval */ }).then(function () { busy = false; });
        }
        window.setInterval(poll, cfg.interval);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
        poll();
    });

    // bulk actions for lists with row checkboxes: one toolbar that appears when rows are selected.
    // The datagrid's own "Delete Selected Data" button is moved into the toolbar and keeps its handler
    // (chboxFormSubmit: same confirmation, same form, same permission). The UCS upload link from the
    // search bar moves there too. Nothing else about the list changes.
    var bulkText = (window.uxAdmin && window.uxAdmin.bulk) || { selected: '%d selected', clear: 'Clear selection' };
    function createBulk($form) {
        var $del = $form.find('.datagrid-action-bar input[onclick*="chboxFormSubmit"]').first();
        if (!$del.length) return $();
        var $bar = $('<div class="ux-bulkbar" role="region" aria-label="Selected rows" hidden></div>');
        $bar.append('<span class="ux-bulk-count" aria-live="polite"></span>');
        $('<button type="button" class="btn btn-danger ux-bulk-delete"></button>')
            .text($del.val()).attr('onclick', $del.attr('onclick')).appendTo($bar);
        var $ucs = $('#search a[onclick^="ucsUpload"]').first();
        if ($ucs.length) {
            $('<button type="button" class="btn btn-default ux-bulk-ucs"></button>')
                .text($.trim($ucs.text())).attr('onclick', $ucs.attr('onclick')).appendTo($bar);
            $ucs.hide();
        }
        $('<button type="button" class="btn btn-default ux-bulk-clear"></button>').text(bulkText.clear)
            .on('click', function () { $form.find('.selected-row').prop('checked', false); syncBulk($form); })
            .appendTo($bar);
        // the datagrid prints its action bar above and below the list: keep only "Check All" (in the bar that stays)
        $form.find('.datagrid-action-bar input[onclick*="chboxFormSubmit"], .datagrid-action-bar .uncheck-all').remove();
        $form.prepend($bar);
        return $bar;
    }
    function syncBulk($form) {
        var $bar = $form.children('.ux-bulkbar');
        if (!$bar.length) $bar = createBulk($form);
        if (!$bar.length) return;
        var n = $form.find('.selected-row:checked').length;
        var text = bulkText.selected.replace('%d', n);
        var $count = $bar.find('.ux-bulk-count');
        // set the text only when it changes, so the observer below does not see a new mutation every time
        if ($count.text() !== text) $count.text(text);
        $bar.prop('hidden', n === 0);
    }
    function scanBulk() {
        $('#mainContent form').each(function () {
            var $form = $(this);
            if ($form.children('.ux-bulkbar').length || $form.find('.datagrid-action-bar input[onclick*="chboxFormSubmit"]').length) syncBulk($form);
        });
    }
    $(document).on('change', '.selected-row', function () { syncBulk($(this).closest('form')); });
    // "Check All" sets the boxes from script, so re-count after the click
    $(document).on('click', '.check-all', function () {
        var $form = $(this).closest('form');
        setTimeout(function () { syncBulk($form); }, 0);
    });
    // lists are loaded into #mainContent by AJAX: look again whenever it changes
    var mainContent = document.getElementById('mainContent');
    if (mainContent && window.MutationObserver) {
        new MutationObserver(function () { scanBulk(); }).observe(mainContent, { childList: true, subtree: true });
    }
    $(scanBulk);
})(jQuery);
