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
