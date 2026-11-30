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
})(jQuery);
