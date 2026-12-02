/* SLiMS "Modern" admin template - small interactions */
(function ($) {
    'use strict';

    var $sidebar = $('#ux-sidebar');
    var $backdrop = $('.ux-backdrop');
    var lastPage = '';

    // phone / tablet: open and close the sidebar
    function setSidebar(open) {
        $('body').toggleClass('ux-side-open', open);
        $backdrop.prop('hidden', !open);
        $('.ux-side-toggle').attr('aria-expanded', open ? 'true' : 'false');
    }
    $(document).on('click', '.ux-side-toggle', function () { setSidebar(!$('body').hasClass('ux-side-open')); });
    $backdrop.on('click', function () { setSidebar(false); });
    $sidebar.on('click', '.subMenuItem', function () {
        lastPage = $(this).attr('href') || '';
        if (window.matchMedia('(max-width: 960px)').matches) setSidebar(false);
    });

    // user menu entries that open an admin page in the content area
    $(document).on('click', '.ux-load', function (e) {
        e.preventDefault();
        lastPage = $(this).attr('href');
        $('#mainContent').simbioAJAX(lastPage, { addData: { ajaxload: 1 } });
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
        if (e.key === 'Escape') { $('#ux-help').prop('hidden', true); setSidebar(false); }
    });
})(jQuery);
