/* SLiMS "Modern" public template - small interactions (no framework needed) */
(function ($) {
    'use strict';

    // mobile menu
    $(document).on('click', '.ux-menu-toggle', function () {
        var $nav = $('#ux-nav');
        var open = !$nav.hasClass('is-open');
        $nav.toggleClass('is-open', open);
        $(this).attr('aria-expanded', open ? 'true' : 'false');
    });

    // "Library guide" is the current page only when the URL ends in #library-guide.
    // Every other homepage link (the school logo, Home) leaves the highlight off.
    // Runs on load, on in-page anchor clicks (hashchange) and on Back/Forward (popstate).
    function syncGuideLinks() {
        var on = window.location.hash === '#library-guide';
        $('[data-guide-link]').each(function () {
            if (on) this.setAttribute('aria-current', 'page');
            else this.removeAttribute('aria-current');
            $(this).toggleClass('is-active', on);
        });
    }
    $(syncGuideLinks);
    $(window).on('hashchange popstate pageshow', syncGuideLinks);

    // signed-in student menu: a drawer on phones, a fixed sidebar on larger screens
    $(function () {
        var side = document.getElementById('ux-student-side');
        var menu = document.querySelector('.ux-mobilebar-menu');
        if (!side || !menu) return;
        var backdrop = document.querySelector('.ux-drawer-backdrop');
        var main = document.querySelector('.ux-member-main');
        var closeBtn = side.querySelector('.ux-side-close');
        var phone = window.matchMedia('(max-width: 860px)');

        function isOpen() { return side.classList.contains('is-open'); }
        function setOpen(open) {
            side.classList.toggle('is-open', open);
            document.body.classList.toggle('ux-drawer-open', open);
            menu.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (backdrop) backdrop.hidden = !open;
            // keyboard and screen reader users stay inside the open drawer
            if (main) main.inert = open;
        }
        function close(returnFocus) {
            if (!isOpen()) return;
            setOpen(false);
            if (returnFocus === false) return;
            menu.focus();
            // jumping to an in-page anchor (Library guide) clears focus, so set it once more afterwards
            setTimeout(function () { if (!document.activeElement || document.activeElement === document.body) menu.focus(); }, 0);
        }

        menu.addEventListener('click', function () {
            if (isOpen()) { close(); return; }
            setOpen(true);
            if (closeBtn) closeBtn.focus();
        });
        if (closeBtn) closeBtn.addEventListener('click', function () { close(); });
        if (backdrop) backdrop.addEventListener('click', function () { close(); });
        // after choosing a destination (an in-page link such as Library guide does not reload the page)
        side.addEventListener('click', function (e) {
            var link = e.target.closest ? e.target.closest('a') : null;
            if (link && phone.matches && !link.hasAttribute('data-logout-confirm')) close();
        });
        document.addEventListener('keydown', function (e) {
            if (!isOpen()) return;
            // Escape inside the "Log out?" dialog only closes that dialog
            if (document.querySelector('dialog[open]')) return;
            if (e.key === 'Escape') { e.preventDefault(); close(); return; }
            if (e.key !== 'Tab') return;
            var items = Array.prototype.filter.call(side.querySelectorAll('a[href], button'), function (el) {
                return el.offsetParent !== null;
            });
            if (!items.length) return;
            var first = items[0], last = items[items.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        });
        // turning the phone sideways or resizing to desktop: the sidebar is always visible there
        phone.addEventListener('change', function () { if (!phone.matches) close(false); });
    });
    // show / hide password
    $(document).on('click', '.ux-password-toggle', function () {
        var $btn = $(this);
        var $input = $('#' + $btn.attr('aria-controls'));
        var show = $input.attr('type') === 'password';
        $input.attr('type', show ? 'text' : 'password');
        $btn.text(show ? $btn.data('hide') : $btn.data('show'));
    });

    $(function () {
        var layout = document.querySelector('[data-catalog-layout]');
        if (!layout) return;

        var button = layout.querySelector('.ux-filter-toggle');
        var mobile = window.matchMedia('(max-width: 900px)');
        var sort = layout.querySelector('#search-order');
        var sortValue = layout.querySelector('#sort');
        if (sort && sortValue) sortValue.value = sort.value;

        function syncWidth() {
            button.hidden = !mobile.matches;
            layout.classList.toggle('has-mobile-filters', mobile.matches);
        }

        function toggleFilters(open) {
            layout.classList.toggle('filters-open', open);
            button.setAttribute('aria-expanded', String(open));
        }

        button.addEventListener('click', function () {
            toggleFilters(button.getAttribute('aria-expanded') !== 'true');
        });
        layout.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape' || button.hidden || button.getAttribute('aria-expanded') !== 'true') return;
            toggleFilters(false);
            button.focus();
        });
        mobile.addEventListener('change', syncWidth);
        syncWidth();
    });
})(jQuery);
