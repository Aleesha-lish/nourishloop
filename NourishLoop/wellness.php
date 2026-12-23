<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();
$user = require_roles(['recipient', 'charity', 'admin']);
$isRecipient = $user['role'] === 'recipient';

$scopeSql = '';
$scopeParams = [];
if ($user['role'] === 'charity') {
    $scopeSql = ' AND w.user_id IN (SELECT DISTINCT recipient_id FROM collections WHERE charity_id = ?)';
    $scopeParams = [(int) $user['organization_id']];
}

$accessStatement = db()->prepare(
    'SELECT w.food_access, COUNT(*) AS total FROM wellness_checkins w
     WHERE w.checkin_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)' . $scopeSql . '
     GROUP BY w.food_access'
);
$accessStatement->execute($scopeParams);
$accessCounts = ['low' => 0, 'steady' => 0, 'good' => 0];
foreach ($accessStatement->fetchAll() as $row) {
    $accessCounts[$row['food_access']] = (int) $row['total'];
}
$accessTotal = max(1, array_sum($accessCounts));

$mealStatement = db()->prepare(
    'SELECT COALESCE(SUM(w.meals_accessed), 0) FROM wellness_checkins w
     WHERE w.checkin_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)' . $scopeSql
);
$mealStatement->execute($scopeParams);
$mealsAccessed = (int) $mealStatement->fetchColumn();

$collectionScope = $user['role'] === 'admin' ? '' : ($user['role'] === 'charity' ? ' WHERE charity_id = ?' : ' WHERE recipient_id = ?');
$collectionParams = $user['role'] === 'admin' ? [] : [$user['role'] === 'charity' ? (int) $user['organization_id'] : (int) $user['id']];
$collectionStatement = db()->prepare(
    'SELECT COUNT(*) AS total, COALESCE(SUM(servings_shared), 0) AS servings,
            COALESCE(SUM(CASE WHEN c.collected_at <= d.use_by THEN 1 ELSE 0 END), 0) AS fresh
     FROM collections c JOIN donations d ON d.id = c.donation_id' . $collectionScope
);
$collectionStatement->execute($collectionParams);
$collections = $collectionStatement->fetch();
$freshRate = (int) $collections['total'] > 0 ? round((int) $collections['fresh'] / (int) $collections['total'] * 100) : 0;

$trendStatement = db()->prepare(
    'SELECT w.checkin_date, SUM(w.meals_accessed) AS meals, COUNT(*) AS checkins
     FROM wellness_checkins w
     WHERE w.checkin_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)' . $scopeSql . '
     GROUP BY w.checkin_date ORDER BY w.checkin_date'
);
$trendStatement->execute($scopeParams);
$trendRows = $trendStatement->fetchAll();
$trendData = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime('-' . $i . ' days'));
    $trendData[$date] = 0;
}
foreach ($trendRows as $row) {
    $trendData[$row['checkin_date']] = (int) $row['meals'];
}
$trendMax = max(1, ...array_values($trendData));

$personalCheckins = [];
$personalLatest = null;
if ($isRecipient) {
    $personalCheckins = db()->prepare('SELECT * FROM wellness_checkins WHERE user_id = ? ORDER BY checkin_date DESC LIMIT 10');
    $personalCheckins->execute([(int) $user['id']]);
    $personalCheckins = $personalCheckins->fetchAll();
    $personalLatest = $personalCheckins[0] ?? null;
}

$pageTitle = 'Community wellness';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-wellness">
    <div class="container page-hero-grid"><div><p class="eyebrow">Community wellness tracker</p><h1>Understand food access.<br>Strengthen local wellbeing.</h1><p>Private, simple check-ins reveal practical trends in food access — without collecting clinical health data.</p></div><div class="wellness-hero-badge"><?= icon('activity') ?><strong><?= round($accessCounts['good'] / $accessTotal * 100) ?>%</strong><span>of recent check-ins report good food access</span></div></div>
</section>
<div class="container section wellness-container">
    <div class="privacy-banner"><?= icon('shield') ?><div><strong>Your check-ins stay private.</strong><span>Recipients can see their own entries. Charities and administrators only see aggregated community trends and impact totals.</span></div></div>
    <div class="metrics-grid wellness-metrics">
        <div class="metric-card"><span class="stat-icon stat-icon-green"><?= icon('activity') ?></span><div><span>Good food access</span><strong><?= round($accessCounts['good'] / $accessTotal * 100) ?>%</strong><small>Of check-ins in the last 30 days</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-orange"><?= icon('bowl') ?></span><div><span>Meals accessed</span><strong><?= number_format($mealsAccessed) ?></strong><small>Reported through check-ins</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-blue"><?= icon('package') ?></span><div><span>Servings shared</span><strong><?= number_format((int) $collections['servings']) ?></strong><small><?= (int) $collections['total'] ?> completed collections</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-purple"><?= icon('clock') ?></span><div><span>Freshness-safe rate</span><strong><?= $freshRate ?>%</strong><small>Collections completed within safe window</small></div></div>
    </div>
    <div class="dashboard-grid wellness-grid">
        <section class="panel">
            <div class="panel-heading"><div><h2>Food access check-ins</h2><span>Last 30 days</span></div><span class="badge badge-success"><?= array_sum($accessCounts) ?> responses</span></div>
            <div class="horizontal-bars">
                <?php foreach (['good' => 'Good access', 'steady' => 'Steady access', 'low' => 'Low access'] as $key => $label): ?>
                    <div class="horizontal-bar-row"><div><span class="legend-<?= $key ?>"></span><strong><?= $label ?></strong><span><?= $accessCounts[$key] ?> check-ins</span></div><div class="horizontal-bar-track"><span class="horizontal-bar-<?= $key ?>" style="width: <?= round($accessCounts[$key] / $accessTotal * 100) ?>%"></span></div><strong><?= round($accessCounts[$key] / $accessTotal * 100) ?>%</strong></div>
                <?php endforeach; ?>
            </div>
            <div class="insight-callout"><?= icon('trend') ?><div><strong>What this tells us</strong><p><?= $accessCounts['low'] > 0 ? round($accessCounts['low'] / $accessTotal * 100) . '% of respondents reported low food access. More timely local listings and community collections could help close that gap.' : 'Recent responses show improving food access. Consistent donation supply and clear collection windows can help maintain it.' ?></p></div></div>
        </section>
        <section class="panel">
            <div class="panel-heading"><div><h2>Meals accessed over time</h2><span>Last 14 days</span></div><?= icon('chart') ?></div>
            <div class="dashboard-bar-chart chart-fourteen">
                <?php foreach ($trendData as $date => $meals): ?>
                    <div class="dashboard-bar-column"><span class="dashboard-bar-value"><?= $meals ?></span><div class="dashboard-bar-track"><span style="height: <?= max(3, round($meals / $trendMax * 100)) ?>%"></span></div><small><?= date('j M', strtotime($date)) ?></small></div>
                <?php endforeach; ?>
            </div>
            <div class="impact-summary"><span><?= icon('bowl') ?><strong><?= array_sum($trendData) ?></strong> meals</span><span><?= icon('activity') ?><strong><?= count(array_filter($trendData)) ?></strong> reporting days</span></div>
        </section>
    </div>
    <div class="insight-grid">
        <article class="insight-card"><span class="stat-icon stat-icon-green"><?= icon('leaf') ?></span><h3>Fresh food access</h3><p><strong><?= $freshRate ?>%</strong> of collections were completed within the safe collection window, supporting access to food while it is still fresh.</p></article>
        <article class="insight-card"><span class="stat-icon stat-icon-orange"><?= icon('users') ?></span><h3>Community connection</h3><p><strong><?= array_sum($accessCounts) ?></strong> recent check-ins help identify where practical food support could make the greatest difference.</p></article>
        <article class="insight-card"><span class="stat-icon stat-icon-blue"><?= icon('shield') ?></span><h3>Responsible insight</h3><p>Food access is a practical wellness indicator, not a diagnosis. Use these trends alongside local knowledge and safeguarding processes.</p></article>
    </div>
    <?php if ($isRecipient): ?>
        <div class="dashboard-grid personal-wellness-grid">
            <section class="panel">
                <div class="panel-heading"><div><h2>Add a private check-in</h2><span>One entry per day; you can update it later</span></div></div>
                <form method="post" action="<?= e(app_url('actions.php')) ?>" class="form-stack checkin-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="wellness_checkin">
                    <div class="form-grid">
                        <label class="field"><span>Check-in date</span><input type="date" name="checkin_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d', strtotime('-365 days')) ?>" required></label>
                        <label class="field"><span>Meals accessed through donations</span><input type="number" name="meals_accessed" value="<?= (int) ($personalLatest['meals_accessed'] ?? 0) ?>" min="0" max="10" required></label>
                    </div>
                    <fieldset class="access-picker"><legend>How would you describe your food access?</legend><label><input type="radio" name="food_access" value="low" <?= ($personalLatest['food_access'] ?? '') === 'low' ? 'checked' : '' ?>><span class="access-option-dot access-dot-low"></span><strong>Low</strong><small>Hard to access enough food</small></label><label><input type="radio" name="food_access" value="steady" <?= ($personalLatest['food_access'] ?? '') === 'steady' ? 'checked' : '' ?>><span class="access-option-dot access-dot-steady"></span><strong>Steady</strong><small>Usually enough, with some gaps</small></label><label><input type="radio" name="food_access" value="good" <?= ($personalLatest['food_access'] ?? 'good') === 'good' ? 'checked' : '' ?>><span class="access-option-dot access-dot-good"></span><strong>Good</strong><small>Reliable access to enough food</small></label></fieldset>
                    <label class="field"><span>Private note <small>Optional</small></span><textarea name="notes" rows="3" maxlength="500" placeholder="Anything you would like to remember about your food access this week."><?= e($personalLatest['notes'] ?? '') ?></textarea></label>
                    <button class="button button-primary" type="submit">Save check-in <?= icon('check') ?></button>
                </form>
            </section>
            <section class="panel">
                <div class="panel-heading"><div><h2>Your check-in history</h2><span>Only visible to you</span></div><?= icon('lock') ?></div>
                <?php if ($personalCheckins): ?>
                    <div class="checkin-list"><?php foreach ($personalCheckins as $checkin): ?><div class="checkin-row"><span class="access-option-dot access-dot-<?= $checkin['food_access'] ?>"></span><div><strong><?= e(format_date($checkin['checkin_date'])) ?></strong><span><?= ucfirst($checkin['food_access']) ?> access · <?= (int) $checkin['meals_accessed'] ?> meals</span><?php if ($checkin['notes']): ?><p><?= e($checkin['notes']) ?></p><?php endif; ?></div><span class="badge badge-<?= $checkin['food_access'] === 'good' ? 'success' : ($checkin['food_access'] === 'steady' ? 'warning' : 'danger') ?>"><?= ucfirst($checkin['food_access']) ?></span></div><?php endforeach; ?></div>
                <?php else: ?>
                    <div class="empty-state empty-state-small"><span class="empty-icon"><?= icon('activity') ?></span><h3>No check-ins yet</h3><p>Add your first check-in to begin your personal history.</p></div>
                <?php endif; ?>
            </section>
        </div>
    <?php else: ?>
        <div class="report-cta"><div><span class="report-cta-icon"><?= icon('chart') ?></span><div><h3>Explore these trends in more detail</h3><p>Build a custom date-range report, compare food categories and export community data.</p></div></div><a class="button button-primary" href="<?= e(app_url('reports.php')) ?>">Open custom reports <?= icon('arrow-right') ?></a></div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
