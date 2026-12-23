<?php

$expiry = time_left($donation['use_by']);
$isSaved = in_array((int) $donation['id'], saved_donation_ids(), true);
$donationUrl = app_url('donation.php?id=' . (int) $donation['id']);
?>
<article class="donation-card reveal">
    <div class="donation-card-media">
        <img src="<?= e(app_url('assets/images/' . category_image($donation['category']))) ?>" alt="<?= e(category_label($donation['category'])) ?> food ready to share" loading="lazy" width="800" height="520">
    </div>
    <div class="donation-card-top">
        <span class="food-category food-category-<?= e($donation['category']) ?>"><?= icon(category_icon($donation['category'])) ?><?= e(category_label($donation['category'])) ?></span>
        <?php if (in_array($donation['status'], ['available', 'reserved'], true)): ?>
            <span class="expiry-pill expiry-<?= e($expiry['class']) ?>"><?= icon('clock') ?><span data-expiry="<?= e($donation['use_by']) ?>"><?= e($expiry['label']) ?></span></span>
        <?php else: ?>
            <?= status_badge($donation['status']) ?>
        <?php endif; ?>
    </div>
    <h3><a href="<?= e($donationUrl) ?>"><?= e($donation['title']) ?></a></h3>
    <p class="donation-description"><?= e(truncate($donation['description'], 118)) ?></p>
    <div class="donation-meta">
        <span><?= icon('package') ?><?= e(rtrim(rtrim(number_format((float) $donation['quantity'], 2), '0'), '.')) ?> <?= e($donation['unit']) ?></span>
        <span><?= icon('map-pin') ?><?= e($donation['postcode']) ?></span>
        <span><?= icon(storage_label($donation['storage_type']) === 'Keep frozen' ? 'snowflake' : 'bowl') ?><?= e(storage_label($donation['storage_type'])) ?></span>
    </div>
    <div class="donation-card-footer">
        <div class="donor-mini"><span class="avatar avatar-small avatar-soft"><?= e(initials($donation['donor_name'])) ?></span><span><small>Shared by</small><strong><?= e($donation['organization_name'] ?: $donation['donor_name']) ?></strong></span></div>
        <div class="donation-card-links">
            <?php if (current_user() !== null): ?>
                <form method="post" action="<?= e(app_url('actions.php')) ?>" class="save-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle_save">
                    <input type="hidden" name="donation_id" value="<?= (int) $donation['id'] ?>">
                    <button class="save-button<?= $isSaved ? ' is-saved' : '' ?>" type="submit" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>" aria-label="<?= $isSaved ? 'Remove from saved food' : 'Save this donation' ?>" title="<?= $isSaved ? 'Remove from saved food' : 'Save this donation' ?>"><?= icon('heart') ?></button>
                </form>
            <?php endif; ?>
            <a class="circle-link" href="<?= e($donationUrl) ?>" aria-label="View <?= e($donation['title']) ?>"><?= icon('arrow-right') ?></a>
        </div>
    </div>
</article>
