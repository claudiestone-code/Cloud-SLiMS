<?php
/**
 * Modern template - one login page for members (students) and library staff.
 * The form is processed by lib/contents/signin.inc.php, which decides whether
 * the ID belongs to a staff account or to a member and logs in accordingly.
 */
use SLiMS\Captcha\Factory as Captcha;

$ux_error = trim(strip_tags((string)($login_error ?? '')));
$ux_generic = [
    trim(__('Wrong Username or Password. ACCESS DENIED')),
    trim(__('Username or Password not exists in database!')),
    trim(__('Wrong password')),
];
// wrong ID / wrong password messages are replaced by one neutral message;
// other messages (too many attempts, wrong captcha, expired form) are shown as they are
$ux_is_credential_error = in_array($ux_error, $ux_generic, true) || preg_match('/(wrong|denied|not exists)/i', $ux_error);
$ux_error_text = $ux_is_credential_error ? __('Invalid member ID, staff username, or password. Please try again.') : $ux_error;
$ux_destination = is_string($_GET['destination'] ?? null) ? $_GET['destination'] : '';
$ux_book_title = ux_reservation_signin_book($ux_destination);
$ux_signin_label = $ux_book_title ? __('Sign in and return to book') : __('Sign in');

// show a captcha when it is switched on for the staff or the member login
$ux_captcha = Captcha::section('librarian');
if (!$ux_captcha->isSectionActive()) $ux_captcha = Captcha::section('memberarea');
?>
<main id="ux-main" class="ux-page">
    <div class="ux-container">
        <h1 class="ux-page-title"><?= $ux_book_title ? __('Sign in to reserve') : __('Library sign-in') ?></h1>
        <p class="ux-page-lead"><?= $ux_book_title ? __('Sign in with your library account to continue.') : __('One library account for students and staff.') ?></p>

        <div class="ux-login-grid">
            <section class="ux-card ux-panel ux-login-card" aria-labelledby="signin-title">
                <h2 id="signin-title" class="ux-panel-title"><?= __('Sign in to your account') ?></h2>
                <p class="ux-panel-lead"><?= __('Use the account provided by the librarian.') ?></p>

                <?php if ($ux_error !== ''): ?>
                <div class="ux-alert ux-alert-danger" role="alert">
                    <strong><?= __('Unable to log in') ?></strong>
                    <span><?= ux_e($ux_error_text) ?></span>
                </div>
                <?php endif; ?>

                <form class="ux-form" action="<?= ux_e(ux_page_url(['p' => 'signin'] + ($ux_destination !== '' ? ['destination' => $ux_destination] : []))) ?>" method="post" autocomplete="on">
                    <div class="ux-field">
                        <label for="loginID"><?= __('Member ID or staff username') ?></label>
                        <input class="ux-input" type="text" id="loginID" name="loginID" required autocomplete="username" placeholder="<?= ux_e(__('Enter your ID or username')) ?>">
                    </div>
                    <div class="ux-field">
                        <label for="loginPassword"><?= __('Password') ?></label>
                        <div class="ux-password">
                            <input class="ux-input" type="password" id="loginPassword" name="loginPassword" required autocomplete="current-password" placeholder="<?= ux_e(__('Enter your password')) ?>">
                            <button type="button" class="ux-password-toggle" data-show="<?= __('Show') ?>" data-hide="<?= __('Hide') ?>" aria-controls="loginPassword"><?= __('Show') ?></button>
                        </div>
                    </div>
                    <?= \Volnix\CSRF\CSRF::getHiddenInputString() ?>
                    <?php if ($ux_captcha->isSectionActive()): ?>
                        <div class="ux-field"><?= $ux_captcha->getCaptcha() ?></div>
                    <?php endif; ?>
                    <button class="ux-btn ux-btn-primary ux-btn-block" type="submit" name="logMeIn" value="1"><?= ux_e($ux_signin_label) ?></button>
                </form>
                <p class="ux-muted ux-login-help"><?= __('Forgot your password? Contact the librarian.') ?></p>
            </section>

            <div class="ux-login-side">
                <?php if ($ux_book_title): ?>
                <section class="ux-card ux-panel ux-reserve-context" aria-labelledby="reserve-context-title">
                    <h2 id="reserve-context-title" class="ux-panel-title"><?= __('Book to reserve') ?></h2>
                    <p class="ux-reserve-context-book"><?= ux_e($ux_book_title) ?></p>
                    <p class="ux-muted"><?= __('After signing in, you’ll return to this book to review your request.') ?></p>
                </section>
                <?php else: ?>
                <section class="ux-card ux-panel" aria-labelledby="workspace-title">
                    <h2 id="workspace-title" class="ux-panel-title"><?= __('Student and staff access') ?></h2>
                    <h3 class="ux-role-title"><?= __('Students') ?></h3>
                    <p class="ux-muted"><?= __('View loans, check due dates, reserve books, and manage your profile.') ?></p>
                    <h3 class="ux-role-title"><?= __('Library staff') ?></h3>
                    <p class="ux-muted"><?= __('Open library administration for cataloging and circulation.') ?></p>
                    <div class="ux-divider"></div>
                    <p class="ux-note-text"><?= __('Physical checkout and returns are processed by the librarian only.') ?></p>
                </section>
                <?php endif; ?>
                <section class="ux-callout" aria-labelledby="shared-title">
                    <h2 id="shared-title" class="ux-callout-title"><?= __('Using a shared school computer?') ?></h2>
                    <p><?= __('Do not share your password. Log out when you have finished.') ?></p>
                    <p class="ux-callout-small"><?= __('You can browse the catalog without logging in.') ?></p>
                </section>
            </div>
        </div>

        <a class="ux-link ux-back-link" href="<?= ux_e($ux_book_title ? $ux_destination : ux_page_url(ux_catalog_query([]))) ?>"><?= ux_icon('arrow-left', 'ux-icon-sm') ?> <?= $ux_book_title ? __('Back to book details') : __('Back to catalog') ?></a>
    </div>
</main>
