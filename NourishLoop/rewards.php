<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
$user = require_roles(['donor']);
$points = (int) db()->query('SELECT reward_points FROM users WHERE id = ' . (int) $user['id'])->fetchColumn();
$impact = db()->prepare(
    'SELECT COUNT(*) AS donations, COALESCE(SUM(c.servings_shared), 0) AS servings, COALESCE(SUM(c.weight_kg), 0) AS weight
     FROM collections c JOIN donations d ON d.id = c.donation_id WHERE d.donor_id = ?'
);
$impact->execute([(int) $user['id']]);
$impact = $impact->fetch();
$transactions = db()->prepare(
    'SELECT rt.*, d.title FROM reward_transactions rt JOIN donations d ON d.id = rt.donation_id
     WHERE rt.user_id = ? ORDER BY rt.created_at DESC'
);
$transactions->execute([(int) $user['id']]);
$transactions = $transactions->fetchAll();

$levels = [
    ['name' => 'Bridge Starter', 'threshold' => 0, 'description' => 'Every completed donation starts a chain of support.', 'icon' => 'leaf'],
    ['name' => 'Bridge Builder', 'threshold' => 50, 'description' => 'A reliable local donor making regular contributions.', 'icon' => 'award'],
    ['name' => 'Waste Warrior', 'threshold' => 100, 'description' => 'A sustained commitment to keeping good food in use.', 'icon' => 'shield'],
    ['name' => 'Community Champion', 'threshold' => 250, 'description' => 'Exceptional generosity recognised across NourishLoop.', 'icon' => 'star'],
];
$currentLevel = $levels[0];
$nextLevel = null;
foreach ($levels as $level) {
    if ($points >= $level['threshold']) {
        $currentLevel = $level;
    } else {
        $nextLevel = $level;
        break;
    }
}
$previousThreshold = $currentLevel['threshold'];
$progress = $nextLevel ? min(100, round(($points - $previousThreshold) / ($nextLevel['threshold'] - $previousThreshold) * 100)) : 100;

$pageTitle = 'Reward points';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-rewards">
    <div class="container rewards-hero">
        <div><p class="eyebrow">Donor recognition</p><h1>Good deeds add up.</h1><p>Every completed donation earns reward points based on the number of servings shared. Your progress recognises consistency, not competition.</p><a class="button button-light" href="<?= e(app_url('donate.php')) ?>"><?= icon('plus') ?> Make another donation</a></div>
        <div class="points-display"><span class="points-medal"><?= icon('award') ?></span><span>Your reward points</span><?= animated_number($points) ?><small><?= e($currentLevel['name']) ?></small><div class="points-progress" data-progress><span style="width: <?= $progress ?>%"></span></div><p><?= $nextLevel ? number_format($nextLevel['threshold'] - $points) . ' points to ' . e($nextLevel['name']) : 'You have reached the highest recognition level.' ?></p></div>
    </div>
</section>
<div class="container section rewards-container">
    <div class="metrics-grid">
        <div class="metric-card"><span class="stat-icon stat-icon-green"><?= icon('package') ?></span><div><span>Completed donations</span><strong><?= (int) $impact['donations'] ?></strong><small>Successfully collected</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-orange"><?= icon('bowl') ?></span><div><span>Servings shared</span><strong><?= number_format((int) $impact['servings']) ?></strong><small>People supported through your food</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-blue"><?= icon('leaf') ?></span><div><span>Food rescued</span><strong><?= number_format((float) $impact['weight'], 1) ?> kg</strong><small>Approximate completed collection weight</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-purple"><?= icon('star') ?></span><div><span>Recognition level</span><strong class="metric-text-value"><?= e($currentLevel['name']) ?></strong><small>Thank you for showing up locally</small></div></div>
    </div>
    <section class="panel">
        <div class="panel-heading"><div><h2>Recognition levels</h2><span>Milestones earned through completed donations</span></div><?= icon('award') ?></div>
        <div class="level-grid">
            <?php foreach ($levels as $level): $earned = $points >= $level['threshold']; ?>
                <article class="level-card <?= $earned ? 'earned' : '' ?>"><span class="level-icon"><?= icon($level['icon']) ?></span><span class="badge <?= $earned ? 'badge-success' : 'badge-neutral' ?>"><?= $earned ? 'Earned' : $level['threshold'] . ' points' ?></span><h3><?= e($level['name']) ?></h3><p><?= e($level['description']) ?></p></article>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><h2>Points history</h2><span>Points are added when a collection is completed</span></div></div>
        <?php if ($transactions): ?>
            <div class="table-wrap"><table><thead><tr><th>Date</th><th>Donation</th><th>Reason</th><th class="text-right">Points</th></tr></thead><tbody><?php foreach ($transactions as $transaction): ?><tr><td><?= e(format_date($transaction['created_at'])) ?></td><td><a href="<?= e(app_url('donation.php?id=' . (int) $transaction['donation_id'])) ?>"><?= e($transaction['title']) ?></a></td><td><?= e($transaction['reason']) ?></td><td class="text-right points-positive">+<?= (int) $transaction['points'] ?></td></tr><?php endforeach; ?></tbody></table></div>
        <?php else: ?>
            <div class="empty-state empty-state-small"><span class="empty-icon"><?= icon('award') ?></span><h3>Your first points are on the way</h3><p>Complete a donation collection to start your points history.</p></div>
        <?php endif; ?>
    </section>
    <div class="listing-safety-note"><?= icon('info') ?><p><strong>How points work:</strong> completed donations earn between 10 and 50 points depending on estimated servings. Levels are digital recognition within NourishLoop and do not have a cash value.</p></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
