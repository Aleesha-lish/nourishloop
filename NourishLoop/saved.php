<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();
$user = require_login();

$statement = db()->prepare(
    'SELECT d.*, u.name AS donor_name, o.name AS organization_name
     FROM saved_donations s
     JOIN donations d ON d.id = s.donation_id
     JOIN users u ON u.id = d.donor_id
     LEFT JOIN organizations o ON o.id = u.organization_id
     WHERE s.user_id = ?
     ORDER BY s.created_at DESC'
);
$statement->execute([(int) $user['id']]);
$donations = $statement->fetchAll();
$activeSaved = count(array_filter($donations, static fn(array $donation): bool => in_array($donation['status'], ['available', 'reserved'], true)));

$pageTitle = 'Saved food';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-saved">
    <div class="container page-hero-grid">
        <div><p class="eyebrow">Your personal shortlist</p><h1>Saved for later.</h1><p>Keep interesting donations in one place, compare collection windows and come back when you are ready.</p></div>
        <div class="saved-summary"><span class="saved-summary-icon"><?= icon('heart') ?></span><div><strong><?= $activeSaved ?></strong><span>active donation<?= $activeSaved === 1 ? '' : 's' ?> saved</span></div></div>
    </div>
</section>
<section class="container section saved-section">
    <div class="section-heading section-heading-split">
        <div><p class="eyebrow">Your food shortlist</p><h2><?= count($donations) ? 'Good things worth coming back to.' : 'Your next good meal could be here.' ?></h2></div>
        <a class="button button-secondary" href="<?= e(app_url('listings.php')) ?>"><?= icon('search') ?> Browse all food</a>
    </div>
    <?php if ($donations): ?>
        <div class="donation-grid">
            <?php foreach ($donations as $donation): ?>
                <?php require __DIR__ . '/includes/donation_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state empty-state-saved">
            <span class="empty-icon"><?= icon('heart') ?></span>
            <h3>No saved food yet</h3>
            <p>Tap the heart on any donation to build your shortlist. Saved items stay here even when a listing expires, so you can see its status.</p>
            <a class="button button-primary" href="<?= e(app_url('listings.php')) ?>">Find food to save <?= icon('arrow-right') ?></a>
        </div>
    <?php endif; ?>
    <div class="listing-safety-note"><?= icon('info') ?><p><strong>Saved does not mean reserved.</strong> Send a request when you are ready, and wait for the donor to approve before travelling to collect.</p></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
