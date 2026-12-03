/**
 * Ask "Log out?" before a user-initiated sign-out.
 *
 * Any button with the attribute data-logout-confirm opens a dialog. The URL to call
 * after confirming is in data-logout-url (a plain <a href> is also accepted). The
 * button is not a link, so a new-tab, middle or Ctrl/Cmd click cannot sign the user
 * out without the dialog.
 * Confirming goes to the normal SLiMS logout (student: index.php?p=member&logout=1,
 * staff: admin/logout.php). Cancel, Escape and a click outside the dialog close it,
 * keep the session and return focus to the button that opened it.
 * Automatic session expiry never goes through this script.
 *
 * Texts come from window.uxLogoutConfirm (set by the page, translated);
 * English is the fallback. Styles are in css/logout_confirm.css.
 */
(function () {
    'use strict';
    var text = Object.assign({
        title: 'Log out?',
        text: 'You will need to sign in again to use your library account.',
        cancel: 'Cancel',
        confirm: 'Log out'
    }, window.uxLogoutConfirm || {});
    var dialog = null;
    var opener = null;
    var targetUrl = '';
    var confirmed = false;
    function build() {
        var d = document.createElement('dialog');
        d.className = 'ux-logout-dialog';
        d.setAttribute('aria-labelledby', 'ux-logout-title');
        d.setAttribute('aria-describedby', 'ux-logout-text');
        d.innerHTML =
            '<form method="dialog" class="ux-logout-box">' +
            '<h2 id="ux-logout-title" class="ux-logout-title"></h2>' +
            '<p id="ux-logout-text" class="ux-logout-text"></p>' +
            '<div class="ux-logout-actions">' +
            '<button type="button" class="ux-logout-btn ux-logout-cancel"></button>' +
            '<button type="button" class="ux-logout-btn ux-logout-confirm"></button>' +
            '</div></form>';
        d.querySelector('.ux-logout-title').textContent = text.title;
        d.querySelector('.ux-logout-text').textContent = text.text;
        d.querySelector('.ux-logout-cancel').textContent = text.cancel;
        d.querySelector('.ux-logout-confirm').textContent = text.confirm;
        d.querySelector('.ux-logout-cancel').addEventListener('click', function () { d.close(); });
        d.querySelector('.ux-logout-confirm').addEventListener('click', function () {
            confirmed = true;
            var url = targetUrl;
            d.close();
            window.location.href = url;
        });
        // a click on the dim backdrop (outside the box) counts as Cancel
        d.addEventListener('click', function (e) {
            if (e.target === d) d.close();
        });
        // Escape and Cancel both end here: stay signed in and give focus back
        d.addEventListener('close', function () {
            if (!confirmed && opener) opener.focus();
        });
        // keep clicks and key presses inside the dialog from reaching menus that
        // close themselves on outside interaction (e.g. the staff user dropdown),
        // so the Log out control is still visible when focus returns to it
        ['click', 'keyup'].forEach(function (type) {
            d.addEventListener(type, function (e) { e.stopPropagation(); });
        });
        document.body.appendChild(d);
        return d;
    }
    function ask(button, url) {
        if (dialog && dialog.open) return;
        opener = button;
        targetUrl = url;
        confirmed = false;
        if (typeof HTMLDialogElement !== 'function') {
            // very old browsers: the built-in prompt does the same job
            if (window.confirm(text.title)) window.location.href = url;
            else button.focus();
            return;
        }
        if (!dialog) dialog = build();
        dialog.showModal();
        dialog.querySelector('.ux-logout-cancel').focus();
    }
    function onClick(e) {
        var button = e.target.closest ? e.target.closest('[data-logout-confirm]') : null;
        if (!button) return;
        var url = button.getAttribute('data-logout-url') || (button.tagName === 'A' ? button.href : '');
        if (!url) return;
        e.preventDefault();
        e.stopPropagation();
        ask(button, url);
    }
    // capture phase: runs before menus or AJAX link handlers see the click
    document.addEventListener('click', onClick, true);
})();
