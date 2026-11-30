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

// show a captcha when it is switched on for the staff or the member login
$ux_captcha = Captcha::section('librarian');
if (!$ux_captcha->isSectionActive()) $ux_captcha = Captcha::section('memberarea');
?>
<main id="ux-main" class="ux-page">
    <div class="ux-container">
        <nav class="ux-breadcrumb" aria-label="<?= __('Breadcrumb') ?>"><a href="index.php"><?= __('Home') ?></a><span>/</span><?= __('Login') ?></nav>
        <h1 class="ux-page-title"><?= __('Library login') ?></h1>
        <p class="ux-page-lead"><?= __('One login for students and library staff.') ?></p>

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

                <form class="ux-form" action="index.php?p=signin<?= !empty($_GET['destination']) ? '&amp;destination=' . urlencode(simbio_security::xssFree($_GET['destination'])) : '' ?>" method="post" autocomplete="on">
                    <div class="ux-field">
                        <label for="loginID"><?= __('Member ID or staff username') ?></label>
                        <input class="ux-input" type="text" id="loginID" name="loginID" required autocomplete="username" autofocus>
                    </div>
                    <div class="ux-field">
                        <label for="loginPassword"><?= __('Password') ?></label>
                        <div class="ux-password">
                            <input class="ux-input" type="password" id="loginPassword" name="loginPassword" required autocomplete="current-password">
                            <button type="button" class="ux-password-toggle" data-show="<?= __('Show') ?>" data-hide="<?= __('Hide') ?>" aria-controls="loginPassword"><?= __('Show') ?></button>
                        </div>
                    </div>
                    <?= \Volnix\CSRF\CSRF::getHiddenInputString() ?>
                    <?php if ($ux_captcha->isSectionActive()): ?>
                        <div class="ux-field"><?= $ux_captcha->getCaptcha() ?></div>
                    <?php endif; ?>
                    <button class="ux-btn ux-btn-primary ux-btn-block" type="submit" name="logMeIn" value="1"><?= __('Login') ?></button>
                </form>
                <p class="ux-muted ux-login-help"><?= __('Forgot your password? Contact the librarian.') ?></p>
                <div class="ux-divider"></div>
                <p class="ux-note-text"><?= __('Your account type is identified automatically after login.') ?></p>
            </section>

            <div class="ux-login-side">
                <section class="ux-card ux-panel" aria-labelledby="workspace-title">
                    <h2 id="workspace-title" class="ux-panel-title"><?= __('The right workspace, automatically') ?></h2>
                    <p class="ux-panel-lead"><?= __('There is no need to select a role. Your account determines access.') ?></p>
                    <div class="ux-divider"></div>
                    <h3 class="ux-role-title"><?= __('Students') ?></h3>
                    <p class="ux-muted"><?= __('View loans, check due dates, reserve books, and manage your profile.') ?></p>
                    <h3 class="ux-role-title"><?= __('Library staff') ?></h3>
                    <p class="ux-muted"><?= __('Open library administration for cataloging and circulation.') ?></p>
                    <div class="ux-divider"></div>
                    <p class="ux-note-text"><?= __('Physical checkout and returns are processed by the librarian only.') ?></p>
                </section>
                <section class="ux-callout" aria-labelledby="shared-title">
                    <h2 id="shared-title" class="ux-callout-title"><?= __('Using a shared school computer?') ?></h2>
                    <p><?= __('Do not share your password. Log out when you have finished.') ?></p>
                    <p class="ux-callout-small"><?= __('You can browse the catalog without logging in.') ?></p>
                </section>
            </div>
        </div>

        <a class="ux-link ux-back-link" href="index.php"><?= ux_icon('arrow-left', 'ux-icon-sm') ?> <?= __('Back to the public catalog') ?></a>
    </div>
</main>
