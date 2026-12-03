<?php
/**
 * Helpers for the modern look of the Circulation transaction screens.
 *
 * The transaction header (circulation_action.php) and its tabs (loan.php, reserve_list.php, ...)
 * are separate requests. Module pages do not resolve a user's own admin theme by themselves, so
 * this asks for it (the same call the page template makes) and tells whether the modern theme is on.
 */
if (!defined('INDEX_AUTH') || INDEX_AUTH != 1) {
    die('can not access this file directly');
}

/** Is the signed-in staff member using the modern admin theme? */
function ux_circ_modern(): bool
{
    global $dbs, $sysconf;
    static $modern = null;
    if ($modern === null) {
        utility::loadUserTemplate($dbs, $_SESSION['uid']);
        $modern = ($sysconf['admin_template']['theme'] ?? '') === 'modern';
    }
    return $modern;
}

/** Styles for the pages shown inside the transaction's tab frame (modern theme only). */
function ux_circ_frame_css(): string
{
    if (!ux_circ_modern()) return '';
    return <<<'CSS'
<style type="text/css">
    body { font-family: "Inter", "Segoe UI", system-ui, -apple-system, Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 14.5px; color: #3c434c; }
    .s-circulation__loan, .s-circulation__reserve { padding: 16px 18px; border-bottom: 1px solid #e8eaed; }
    .ux-add-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; padding: 0 18px; margin-left: 8px; border: 1px solid #2164b5; border-radius: 6px; background: #fff; color: #2164b5; font-size: 15px; font-weight: 600; line-height: 1; cursor: pointer; }
    .ux-add-btn:hover { background: #eef5fc; }
    .ux-add-btn:disabled { opacity: .6; cursor: default; }
    .ux-add-btn:focus-visible, #tempLoanID:focus-visible { outline: 3px solid #2164b5; outline-offset: 2px; }
    .ux-rsv { padding: 14px 18px 12px; border-bottom: 1px solid #e8eaed; background: #f7fafd; }
    .ux-rsv-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 12px; margin: 0 0 6px; }
    .ux-rsv-head h3 { margin: 0; font-size: 15px; font-weight: 600; color: #1f2328; }
    .ux-rsv-count { font-size: 13px; color: #5f6670; }
    .ux-rsv-list { margin: 0; padding: 0; list-style: none; }
    .ux-rsv-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 0; border-top: 1px solid #e1ebf5; }
    .ux-rsv-item:first-child { border-top: 0; }
    .ux-rsv-item form { margin: 0; flex: none; }
    .ux-rsv-item .ux-add-btn { margin-left: 0; }
    .ux-rsv-title { display: block; font-weight: 600; color: #1f2328; overflow-wrap: anywhere; }
    .ux-rsv-meta { display: block; font-size: 13px; color: #5f6670; }
    .ux-rsv-more { margin: 6px 0 0; font-size: 13px; color: #5f6670; }
    .ux-save-hint { margin: 10px 18px 14px; font-size: 13.5px; color: #5f6670; }
    .s-circulation__loan-list { width: calc(100% - 36px) !important; margin: 14px 18px 0 !important; }
    #dataList .dataListHeader td, #dataList .dataListHeader th, table .dataListHeader td { background: #f3f4f6 !important; color: #1f2328 !important; font-weight: 600; border: 0; padding: 10px 12px; }
    #dataList td, table td.alterCell, table td.alterCell2 { background: #fff !important; padding: 10px 12px; border-bottom: 1px solid #e8eaed; }
    .btn-danger.btn-sm { background: #fff; color: #b3202f; border: 1px solid #e3b1b8; font-weight: 500; }
    .btn-danger.btn-sm:hover { background: #fde9ec; }
    .ux-status-note { color: #5f6670; font-size: 13px; }
    @media (max-width: 640px) {
        .loanItemCodeInput .form-inline { display: block; }
        .loanItemCodeInput #tempLoanID { width: 100%; max-width: none; margin: 6px 0; }
        .ux-add-btn { width: 100%; margin-left: 0; }
        .ux-rsv-item { align-items: stretch; flex-direction: column; }
        .ux-rsv-item .ux-add-btn { width: 100%; }
    }
</style>
CSS;
}
