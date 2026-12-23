<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();
$user = current_user();
$donationId = (int) ($_GET['id'] ?? 0);
$statement = db()->prepare(
    'SELECT d.*, u.name AS donor_name, u.phone AS donor_phone, o.name AS organization_name, o.verification_status
     FROM donations d JOIN users u ON u.id = d.donor_id
     LEFT JOIN organizations o ON o.id = u.organization_id
     WHERE d.id = ? LIMIT 1'
);
$statement->execute([$donationId]);
$donation = $statement->fetch();

if (!$donation) {
    http_response_code(404);
    $pageTitle = 'Donation not found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="container section"><div class="empty-state"><span class="empty-icon">' . icon('package') . '</span><h1>Donation not found</h1><p>This listing may have been removed or is no longer available.</p><a class="button button-primary" href="' . e(app_url('listings.php')) . '">Browse available food</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$activeRequest = null;
$myRequest = null;
if ($user !== null) {
    $requestStatement = db()->prepare('SELECT * FROM donation_requests WHERE donation_id = ? AND status IN ("pending", "approved") LIMIT 1');
    $requestStatement->execute([$donationId]);
    $activeRequest = $requestStatement->fetch() ?: null;
    $myStatement = db()->prepare('SELECT * FROM donation_requests WHERE donation_id = ? AND recipient_id = ? ORDER BY id DESC LIMIT 1');
    $myStatement->execute([$donationId, (int) $user['id']]);
    $myRequest = $myStatement->fetch() ?: null;
}

$isOwner = $user !== null && ((int) $user['id'] === (int) $donation['donor_id'] || $user['role'] === 'admin');
$hasApprovedAccess = $myRequest && in_array($myRequest['status'], ['approved', 'collected'], true);
$canSeeAddress = $isOwner || $hasApprovedAccess;
$canRequest = $user !== null && in_array($user['role'], ['recipient', 'charity'], true)
    && $donation['status'] === 'available' && strtotime($donation['use_by']) > time()
    && $activeRequest === null
    && ($user['role'] !== 'charity' || $user['verification_status'] === 'verified');
$expiry = time_left($donation['use_by']);

$pageTitle = $donation['title'];
$pageDescription = truncate($donation['description'], 150);
require __DIR__ . '/includes/header.php';
?>
<section class="container section detail-section">
    <a class="back-link" href="<?= e(app_url('listings.php')) ?>"><?= icon('arrow-left') ?> Back to all food</a>
    <div class="detail-grid">
        <article class="detail-main">
            <div class="detail-heading">
                <div class="detail-badges"><span class="food-category food-category-<?= e($donation['category']) ?>"><?= icon(category_icon($donation['category'])) ?><?= e(category_label($donation['category'])) ?></span><?= status_badge($donation['status']) ?></div>
                <h1><?= e($donation['title']) ?></h1>
                <div class="detail-donor"><span class="avatar"><?= e(initials($donation['donor_name'])) ?></span><div><small>Shared by</small><strong><?= e($donation['organization_name'] ?: $donation['donor_name']) ?></strong><?= $donation['verification_status'] === 'verified' ? '<span class="inline-verified">' . icon('shield') . ' Verified partner</span>' : '' ?></div></div>
            </div>
            <div class="detail-category-photo">
                <img src="<?= e(app_url('assets/images/' . category_image($donation['category']))) ?>" alt="<?= e(category_label($donation['category'])) ?> food ready to share" width="1200" height="720" fetchpriority="high">
                <div><span>Food category</span><strong><?= e(category_label($donation['category'])) ?></strong><small>Freshness and handling details below</small></div>
            </div>
            <section class="detail-block"><h2>About this donation</h2><p class="detail-description"><?= nl2br(e($donation['description'])) ?></p></section>
            <div class="detail-info-grid">
                <div class="detail-info-card"><span class="stat-icon stat-icon-green"><?= icon('package') ?></span><div><small>Amount available</small><strong><?= e(rtrim(rtrim(number_format((float) $donation['quantity'], 2), '0'), '.')) ?> <?= e($donation['unit']) ?></strong><span>Approximately <?= (int) $donation['servings'] ?> servings</span></div></div>
                <div class="detail-info-card"><span class="stat-icon stat-icon-orange"><?= icon('clock') ?></span><div><small>Use by</small><strong><?= e(format_date($donation['use_by'], true)) ?></strong><span class="expiry-text expiry-<?= e($expiry['class']) ?>" data-expiry="<?= e($donation['use_by']) ?>"><?= e($expiry['label']) ?></span></div></div>
                <div class="detail-info-card"><span class="stat-icon stat-icon-blue"><?= icon(storage_label($donation['storage_type']) === 'Keep frozen' ? 'snowflake' : 'bowl') ?></span><div><small>Storage</small><strong><?= e(storage_label($donation['storage_type'])) ?></strong><span><?= e($donation['storage_instructions'] ?: 'Follow the label and storage instructions.') ?></span></div></div>
                <div class="detail-info-card"><span class="stat-icon stat-icon-purple"><?= icon('map-pin') ?></span><div><small>Pickup area</small><strong><?= e($donation['postcode']) ?></strong><span><?= e($canSeeAddress ? $donation['address'] : 'Exact address shared after approval') ?></span></div></div>
            </div>
            <section class="detail-block">
                <h2>Pickup window</h2>
                <div class="pickup-timeline"><div><span class="timeline-dot"></span><small>From</small><strong><?= e(format_date($donation['pickup_start'], true)) ?></strong></div><span class="timeline-line"></span><div><span class="timeline-dot timeline-dot-end"></span><small>Until</small><strong><?= e(format_date($donation['pickup_end'], true)) ?></strong></div></div>
            </section>
            <div class="allergen-panel"><span><?= icon('alert') ?></span><div><strong>Allergen information</strong><p><?= e($donation['allergens'] ?: 'No allergens were declared. Please confirm with the donor before collection.') ?></p></div></div>
        </article>
        <aside class="detail-sidebar">
            <div class="detail-tools">
                <?php if ($user !== null): ?>
                    <?php $isSaved = in_array($donationId, saved_donation_ids(), true); ?>
                    <form method="post" action="<?= e(app_url('actions.php')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="toggle_save">
                        <input type="hidden" name="donation_id" value="<?= $donationId ?>">
                        <button class="button button-secondary button-small<?= $isSaved ? ' is-saved' : '' ?>" type="submit" aria-pressed="<?= $isSaved ? 'true' : 'false' ?>"><?= icon('heart') ?> <?= $isSaved ? 'Saved' : 'Save' ?></button>
                    </form>
                <?php endif; ?>
                <button class="button button-ghost button-small" type="button" data-share data-share-url="<?= e(app_url('donation.php?id=' . $donationId)) ?>" data-share-title="<?= e($donation['title']) ?>"><?= icon('share') ?> Share</button>
            </div>
            <?php if ($isOwner): ?>
                <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('store') ?></span><h3>Your donation</h3><p>Review incoming requests and confirm collection from your dashboard.</p><a class="button button-primary button-block" href="<?= e(app_url('requests.php')) ?>">Manage requests <?= icon('arrow-right') ?></a>
                    <?php if (in_array($donation['status'], ['available', 'reserved'], true)): ?>
                        <form class="sidebar-danger-zone" method="post" action="<?= e(app_url('actions.php')) ?>" onsubmit="return confirm('Cancel this donation and close any active requests?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel_donation"><input type="hidden" name="donation_id" value="<?= (int) $donation['id'] ?>"><button class="button button-ghost button-danger-text" type="submit">Cancel this listing</button></form>
                    <?php endif; ?>
                </div>
            <?php elseif ($myRequest && in_array($myRequest['status'], ['pending', 'approved', 'collected'], true)): ?>
                <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('clipboard') ?></span><h3>Your request is <?= e($myRequest['status']) ?></h3><p><?= $myRequest['status'] === 'pending' ? 'The donor will review your request. You will see the decision here and in your dashboard.' : ($myRequest['status'] === 'approved' ? 'Your collection is approved. Use the pickup window and address shown on this page.' : 'This donation has been collected. Thank you for taking part.') ?></p><a class="button button-secondary button-block" href="<?= e(app_url('requests.php')) ?>">View my requests</a></div>
            <?php elseif ($canRequest): ?>
                <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('hand-heart') ?></span><h3>Request this food</h3><p>Send a short message and collect within the agreed window.</p>
                    <form method="post" action="<?= e(app_url('actions.php')) ?>" class="form-stack">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="request_donation"><input type="hidden" name="donation_id" value="<?= (int) $donation['id'] ?>">
                        <label class="field"><span>Quantity needed (<?= e($donation['unit']) ?>)</span><input type="number" name="quantity" value="<?= e($donation['quantity']) ?>" min="0.01" max="<?= e($donation['quantity']) ?>" step="0.01" required></label>
                        <label class="field"><span>Message to the donor <small>Optional</small></span><textarea name="message" rows="4" maxlength="500" placeholder="Share when you can collect or how the food will be used."></textarea></label>
                        <button class="button button-primary button-block" type="submit">Send request <?= icon('arrow-right') ?></button>
                    </form>
                    <p class="sidebar-footnote">Requests are reviewed by the donor. Please do not travel until approved.</p>
                </div>
            <?php elseif ($activeRequest !== null): ?>
                <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('clock') ?></span><h3>A request is in progress</h3><p>This donation has an active request and is not accepting new requests right now.</p><a class="button button-secondary button-block" href="<?= e(app_url('listings.php')) ?>">Find other food</a></div>
            <?php elseif ($user === null): ?>
                <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('login') ?></span><h3>Ready to request?</h3><p>Create a free recipient or charity account to connect with the donor.</p><a class="button button-primary button-block" href="<?= e(app_url('register.php')) ?>">Join NourishLoop</a><a class="button button-ghost button-block" href="<?= e(app_url('login.php')) ?>">Sign in</a></div>
            <?php elseif ($user['role'] === 'charity' && $user['verification_status'] !== 'verified'): ?>
                <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('shield') ?></span><h3>Verification in progress</h3><p>Your organisation can request food once an administrator verifies your charity account.</p></div>
            <?php else: ?>
                <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('info') ?></span><h3>Currently <?= e($donation['status']) ?></h3><p>This donation is not accepting new requests. Browse other local listings.</p><a class="button button-secondary button-block" href="<?= e(app_url('listings.php')) ?>">Browse food</a></div>
            <?php endif; ?>
            <div class="sidebar-card"><h3>Collect safely</h3><ul class="sidebar-checklist"><li><?= icon('check') ?> Bring clean, suitable containers</li><li><?= icon('check') ?> Check use-by dates and allergens</li><li><?= icon('check') ?> Store food as soon as possible</li><li><?= icon('check') ?> Cancel if you cannot collect</li></ul><a class="text-link" href="<?= e(app_url('storage-guide.php')) ?>">Read the storage guide <?= icon('arrow-right') ?></a></div>
            <div class="sidebar-card sidebar-points"><span class="stat-icon stat-icon-orange"><?= icon('award') ?></span><div><small>Donor recognition</small><strong><?= reward_points_for_servings((int) $donation['servings']) ?> points on completion</strong><span>Based on servings shared</span></div></div>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
