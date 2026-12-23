<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$statement = db()->prepare(
    'SELECT c.*, f.title AS campaign_title FROM funding_contributions c
     JOIN funding_campaigns f ON f.id = c.campaign_id
     WHERE c.user_id = ? ORDER BY c.created_at DESC'
);
$statement->execute([(int) $user['id']]);
$contributions = $statement->fetchAll();
$pledged = 0.0;
$confirmed = 0.0;
$pending = 0;
foreach ($contributions as $contribution) {
    if ($contribution['status'] !== 'cancelled') {
        $pledged += (float) $contribution['amount'];
    }
    if ($contribution['status'] === 'confirmed') {
        $confirmed += (float) $contribution['amount'];
    } elseif ($contribution['status'] === 'pending') {
        $pending++;
    }
}
$pageTitle = 'My contributions';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-support">
    <div class="container page-hero-grid"><div><p class="eyebrow">Community backing</p><h1>Your support, all in one place.</h1><p>Track pledges to local pantry, collection and community meal funds.</p></div><a class="button button-light" href="<?= e(app_url('support.php')) ?>"><?= icon('plus') ?> Support another fund</a></div>
</section>
<div class="container section support-history-container">
    <div class="support-history-summary">
        <div><span class="stat-icon stat-icon-green"><?= icon('heart') ?></span><div><span>Total pledged</span><strong><?= e(format_money($pledged)) ?></strong></div></div>
        <div><span class="stat-icon stat-icon-orange"><?= icon('check') ?></span><div><span>Confirmed support</span><strong><?= e(format_money($confirmed)) ?></strong></div></div>
        <div><span class="stat-icon stat-icon-blue"><?= icon('clock') ?></span><div><span>Awaiting review</span><strong><?= $pending ?></strong></div></div>
    </div>
    <section class="panel admin-panel">
        <div class="panel-heading"><div><h2>Contribution history</h2><span><?= count($contributions) ?> pledge<?= count($contributions) === 1 ? '' : 's' ?> recorded</span></div><span class="badge badge-info">No payments taken</span></div>
        <?php if ($contributions): ?>
            <div class="table-wrap"><table><thead><tr><th>Community fund</th><th>Amount</th><th>Reference</th><th>Date</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($contributions as $contribution): ?><tr><td><strong><?= e($contribution['campaign_title']) ?></strong><?php if ($contribution['message']): ?><small><?= e($contribution['message']) ?></small><?php endif; ?></td><td><strong><?= e(format_money((float) $contribution['amount'])) ?></strong></td><td><code><?= e($contribution['reference']) ?></code></td><td><?= e(format_date($contribution['created_at'])) ?></td><td><?= status_badge($contribution['status']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div>
        <?php else: ?>
            <div class="empty-state"><span class="empty-icon"><?= icon('heart') ?></span><h3>You have not backed a fund yet</h3><p>You do not need surplus food to help. Choose a local cause and make a pledge.</p><a class="button button-primary" href="<?= e(app_url('support.php')) ?>">Explore community funds</a></div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
