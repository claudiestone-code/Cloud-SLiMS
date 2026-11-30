<?php
/**
 * Modern template - home page
 */
$ux_books = ux_recent_books((int)ux_opt('modern_recent_items', 3));
$ux_rules = ux_loan_rules();
?>
<main id="ux-main">
    <section class="ux-hero">
        <div class="ux-container">
            <h1 class="ux-hero-title"><?= ux_e(ux_site_title()) ?></h1>
            <p class="ux-hero-text"><?= ux_e(ux_opt('modern_hero_subtitle')) ?></p>
            <?php include __DIR__ . '/search-form.php'; ?>
            <p class="ux-hero-note"><?= __('Browse without an account. Log in to view your loans and reserve books.') ?></p>
        </div>
    </section>

    <div class="ux-container ux-home">
        <section class="ux-section" aria-labelledby="recent-title">
            <div class="ux-section-head">
                <h2 id="recent-title" class="ux-section-title"><?= __('Recently added books') ?></h2>
                <a class="ux-link" href="index.php?search=search&amp;keywords="><?= __('View all books') ?> <?= ux_icon('arrow-right', 'ux-icon-sm') ?></a>
            </div>
            <?php if ($ux_books): ?>
            <div class="ux-book-grid">
                <?php foreach ($ux_books as $book): ?>
                <article class="ux-card ux-book-card">
                    <h3 class="ux-book-title"><a href="index.php?p=show_detail&amp;id=<?= $book['id'] ?>" title="<?= ux_e($book['title']) ?>"><?= ux_e(ux_short_title($book['title'])) ?></a></h3>
                    <?php if ($book['authors'] !== ''): ?><p class="ux-book-author"><?= ux_e($book['authors']) ?></p><?php endif; ?>
                    <?php if ($book['meta'] !== ''): ?><p class="ux-book-meta"><?= ux_e($book['meta']) ?></p><?php endif; ?>
                    <div class="ux-book-foot">
                        <span class="ux-badge <?= $book['available'] > 0 ? 'ux-badge-success' : 'ux-badge-muted' ?>"><?= ux_e(ux_copies_label($book['available'])) ?></span>
                        <a class="ux-link ux-link-sm" href="index.php?p=show_detail&amp;id=<?= $book['id'] ?>"><?= __('View details') ?> <?= ux_icon('arrow-right', 'ux-icon-sm') ?></a>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="ux-card ux-empty"><?= __('No books have been added to the catalog yet.') ?></div>
            <?php endif; ?>
        </section>

        <div class="ux-info-grid">
            <section class="ux-card ux-panel" id="borrowing-guide" aria-labelledby="borrow-title">
                <h2 id="borrow-title" class="ux-panel-title"><?= __('How to borrow') ?></h2>
                <p class="ux-panel-lead">
                    <?= __('Use your member card.') ?>
                    <?php if ($ux_rules['limit'] > 0 && $ux_rules['days'] > 0): ?>
                        <?= ux_e(ux_borrow_rule_text()) ?>.
                    <?php endif; ?>
                </p>
                <ol class="ux-steps">
                    <li class="ux-step">
                        <span class="ux-step-num">1</span>
                        <div>
                            <h3 class="ux-step-title"><?= __('Find a book') ?></h3>
                            <p><?= __('Search the catalog and check the shelf location.') ?></p>
                        </div>
                    </li>
                    <li class="ux-step">
                        <span class="ux-step-num">2</span>
                        <div>
                            <h3 class="ux-step-title"><?= __('Reserve or visit the library') ?></h3>
                            <p><?= __('Log in to reserve a copy, or choose a book from the shelves.') ?></p>
                        </div>
                    </li>
                    <li class="ux-step">
                        <span class="ux-step-num">3</span>
                        <div>
                            <h3 class="ux-step-title"><?= __('Check out at the library desk') ?></h3>
                            <p><?= __('Bring your member card. The librarian records all loans and returns.') ?></p>
                        </div>
                    </li>
                </ol>
            </section>

            <section class="ux-card ux-panel" id="library-information" aria-labelledby="info-title">
                <h2 id="info-title" class="ux-panel-title"><?= __('Library information') ?></h2>
                <p class="ux-panel-lead"><?= ux_e(ux_audience()) ?></p>
                <div class="ux-divider"></div>
                <h3 class="ux-subtitle"><?= __('Opening hours') ?></h3>
                <dl class="ux-hours">
                    <dt><?= ux_e(ux_opt('modern_hours_weekday_label')) ?></dt>
                    <dd><?= ux_e(ux_opt('modern_hours_weekday')) ?></dd>
                    <dt><?= ux_e(ux_opt('modern_hours_weekend_label')) ?></dt>
                    <dd><?= ux_e(ux_opt('modern_hours_weekend')) ?></dd>
                </dl>
                <div class="ux-divider"></div>
                <h3 class="ux-subtitle"><?= __('Need help with your account?') ?></h3>
                <p class="ux-muted"><?= __('Visit the library desk during opening hours.') ?></p>
                <a class="ux-link" href="index.php?p=login"><?= __('Member and staff login') ?> <?= ux_icon('arrow-right', 'ux-icon-sm') ?></a>
            </section>
        </div>
    </div>
</main>
