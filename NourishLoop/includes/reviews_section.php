<?php

$reviews = $reviews ?? approved_reviews();
$reviewSummary = $reviewSummary ?? community_review_summary();
$reviewLink = current_user() !== null && current_user()['role'] !== 'admin'
    ? app_url('dashboard.php#community-review')
    : app_url('register.php');
?>
<section class="section reviews-section" id="community-reviews">
    <div class="container">
        <div class="section-heading section-heading-split">
            <div><p class="eyebrow">Community voices</p><h2>Kind words from every side of the table.</h2><p>Real experiences from donors, recipients and charity partners. Every public review is checked before publication.</p></div>
            <div class="review-summary-card">
                <strong><?= e(number_format((float) $reviewSummary['average'], 1)) ?></strong>
                <div><?= (int) $reviewSummary['total'] > 0 ? review_stars((int) round((float) $reviewSummary['average'])) : '<span class="muted">No ratings yet</span>' ?><span><?= (int) $reviewSummary['total'] ?> approved review<?= (int) $reviewSummary['total'] === 1 ? '' : 's' ?></span></div>
            </div>
        </div>
        <?php if ($reviews): ?>
            <div class="review-grid">
                <?php foreach ($reviews as $review): ?>
                    <?php $displayName = review_display_name($review); ?>
                    <article class="review-card reveal">
                        <div class="review-card-top">
                            <span class="avatar avatar-soft"><?= e(initials($displayName)) ?></span>
                            <div><strong><?= e($displayName) ?></strong><span><?= e(role_label($review['role'])) ?><?= $review['role'] === 'charity' && $review['organization_name'] ? ' · ' . e($review['name']) : '' ?></span></div>
                            <?= review_stars((int) $review['rating']) ?>
                        </div>
                        <blockquote>“<?= nl2br(e($review['review'])) ?>”</blockquote>
                        <div class="review-card-footer"><span><?= icon('shield') ?> Approved community review</span><time datetime="<?= e($review['created_at']) ?>"><?= e(format_date($review['created_at'])) ?></time></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><span class="empty-icon"><?= icon('heart') ?></span><h3>Community voices are growing</h3><p>Approved experiences from donors, recipients and charities will appear here.</p></div>
        <?php endif; ?>
        <div class="review-section-actions">
            <span><?= icon('users') ?> Voices from <?= (int) $reviewSummary['donors'] ?> donors, <?= (int) $reviewSummary['recipients'] ?> recipients and <?= (int) $reviewSummary['charities'] ?> charity partners.</span>
            <a class="button button-secondary" href="<?= e($reviewLink) ?>"><?= icon('heart') ?> Share your experience</a>
        </div>
    </div>
</section>
