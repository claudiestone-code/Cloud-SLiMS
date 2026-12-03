<?php
/**
 * Modern template - footer and scripts
 */
$ux_footer_info = array_filter([ux_opt('modern_hours_short'), ux_borrow_rule_text()]);
?>
<footer class="ux-footer">
    <div class="ux-container ux-footer-inner">
        <div class="ux-footer-name"><?= ux_e(ux_site_title()) ?></div>
        <div class="ux-footer-info"><?= implode(' <span aria-hidden="true">·</span> ', array_map('ux_e', $ux_footer_info)) ?></div>
        <div class="ux-footer-credit">
            <?php if ((int)ux_opt('modern_sample_badge', 0) === 1): ?><?= __('Sample data') ?> · <?php endif; ?>
            <?= __('Powered by') ?> <a href="https://slims.web.id" target="_blank" rel="noopener">SLiMS</a>
        </div>
    </div>
</footer>
<?php if (utility::isMemberLogin()): ?></div></div><?php endif; ?>

<?php if (!empty($sysconf['chat_system']['enabled']) && !empty($sysconf['chat_system']['opac'])): ?>
    <div id="show-pchat2" class="ux-chat-button">
        <button title="Chat" class="ux-btn ux-btn-primary" type="button"><?= __('Chat') ?></button>
    </div>
<?php endif; ?>
<?php include LIB . 'contents/chat.php'; ?>

<script src="<?= JWB ?>highlight.js"></script>
<?php if (isset($engine) && isset($opac) && method_exists($opac, 'generateKeywords') && ($ux_keywords_js = $opac->generateKeywords($engine->searchable_fields ?? []))): ?>
<script>$('.ux-result-title, .ux-result-meta').highlight(<?= $ux_keywords_js ?>);</script>
<?php endif; ?>
<script src="<?= ux_shared('js/app_jquery.js') ?>"></script>
<script>window.uxLogoutConfirm = <?= json_encode([
    'title' => __('Log out?'),
    'text' => __('You will need to sign in again to use your library account.'),
    'cancel' => __('Cancel'),
    'confirm' => __('Log out'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= JWB . v('logout_confirm.js') ?>"></script>
<script src="<?= ux_asset('modern.js') ?>"></script>
<?php if (!empty($sysconf['chat_system']['enabled']) && !empty($sysconf['chat_system']['opac'])): ?>
<script>
    $('#show-pchat').click(function () { $('.s-chat').hide(); $('#show-pchat2').show(); });
    $('#show-pchat2').click(function () { $('.s-chat').show(300, function () { $('#show-pchat2').hide(); }); });
</script>
<?php endif; ?>
</body>
</html>
