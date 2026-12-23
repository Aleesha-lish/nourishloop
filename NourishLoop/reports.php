<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();
$user = require_roles(['charity', 'admin']);

$start = (string) ($_GET['start'] ?? date('Y-m-d', strtotime('-30 days')));
$end = (string) ($_GET['end'] ?? date('Y-m-d'));
$category = (string) ($_GET['category'] ?? '');
$postcode = strtoupper(trim((string) ($_GET['postcode'] ?? '')));
$startTime = strtotime($start);
$endTime = strtotime($end);
if (!$startTime || !$endTime || $startTime > $endTime || $startTime < strtotime('-730 days') || $endTime > strtotime('+1 day')) {
    $start = date('Y-m-d', strtotime('-30 days'));
    $end = date('Y-m-d');
    $startTime = strtotime($start);
    $endTime = strtotime($end);
}
$outwardCode = $postcode !== '' ? preg_split('/\s+/', $postcode)[0] : '';

$conditions = ['c.collected_at >= ?', 'c.collected_at < ?'];
$params = [$start . ' 00:00:00', date('Y-m-d', strtotime($end) + 86400) . ' 00:00:00'];
if ($user['role'] === 'charity') {
    $conditions[] = 'c.charity_id = ?';
    $params[] = (int) $user['organization_id'];
}
if (in_array($category, ['bakery', 'produce', 'dairy', 'meals', 'packaged', 'other'], true)) {
    $conditions[] = 'd.category = ?';
    $params[] = $category;
}
if ($outwardCode !== '') {
    $conditions[] = 'd.postcode LIKE ?';
    $params[] = $outwardCode . '%';
}
$where = implode(' AND ', $conditions);
$from = 'FROM collections c
         JOIN donations d ON d.id = c.donation_id
         JOIN users recipient ON recipient.id = c.recipient_id
         JOIN users donor ON donor.id = d.donor_id
         LEFT JOIN organizations donor_org ON donor_org.id = donor.organization_id';

$summaryStatement = db()->prepare(
    'SELECT COUNT(*) AS collections, COALESCE(SUM(c.servings_shared), 0) AS servings,
            COALESCE(SUM(c.weight_kg), 0) AS weight,
            COUNT(DISTINCT c.recipient_id) AS recipients,
            COUNT(DISTINCT d.donor_id) AS donors,
            COALESCE(SUM(CASE WHEN c.collected_at <= d.use_by THEN 1 ELSE 0 END), 0) AS fresh
     ' . $from . ' WHERE ' . $where
);
$summaryStatement->execute($params);
$summary = $summaryStatement->fetch();
$collectionCount = (int) $summary['collections'];
$freshRate = $collectionCount > 0 ? round((int) $summary['fresh'] / $collectionCount * 100) : 0;

$days = (int) (($endTime - $startTime) / 86400) + 1;
$periodFormat = $days <= 31 ? '%Y-%m-%d' : '%Y-%m';
$dailyStatement = db()->prepare(
    'SELECT DATE_FORMAT(c.collected_at, "' . $periodFormat . '") AS period, SUM(c.servings_shared) AS servings, COUNT(*) AS collections
     ' . $from . ' WHERE ' . $where . ' GROUP BY period ORDER BY period'
);
$dailyStatement->execute($params);
$dailyRows = $dailyStatement->fetchAll();

$categoryStatement = db()->prepare(
    'SELECT d.category, SUM(c.servings_shared) AS servings, COUNT(*) AS collections
     ' . $from . ' WHERE ' . $where . ' GROUP BY d.category ORDER BY servings DESC'
);
$categoryStatement->execute($params);
$categoryRows = $categoryStatement->fetchAll();

$accessConditions = ['w.checkin_date >= ?', 'w.checkin_date <= ?'];
$accessParams = [$start, $end];
if ($user['role'] === 'charity') {
    $accessConditions[] = 'w.user_id IN (SELECT DISTINCT recipient_id FROM collections WHERE charity_id = ?)';
    $accessParams[] = (int) $user['organization_id'];
}
$accessStatement = db()->prepare('SELECT w.food_access, COUNT(*) AS total FROM wellness_checkins w WHERE ' . implode(' AND ', $accessConditions) . ' GROUP BY w.food_access');
$accessStatement->execute($accessParams);
$accessCounts = ['low' => 0, 'steady' => 0, 'good' => 0];
foreach ($accessStatement->fetchAll() as $row) {
    $accessCounts[$row['food_access']] = (int) $row['total'];
}

$postcodeStatement = db()->prepare(
    'SELECT SUBSTRING_INDEX(d.postcode, " ", 1) AS area, SUM(c.servings_shared) AS servings, COUNT(*) AS collections
     ' . $from . ' WHERE ' . $where . ' GROUP BY area ORDER BY servings DESC LIMIT 5'
);
$postcodeStatement->execute($params);
$areas = $postcodeStatement->fetchAll();

$rowsStatement = db()->prepare(
    'SELECT c.*, d.title, d.category, d.use_by, d.postcode, recipient.name AS recipient_name,
            donor.name AS donor_name, donor_org.name AS donor_organization
     ' . $from . ' WHERE ' . $where . ' ORDER BY c.collected_at DESC LIMIT 50'
);
$rowsStatement->execute($params);
$rows = $rowsStatement->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="food-bridge-report-' . $start . '-to-' . $end . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Collected at', 'Donation', 'Category', 'Recipient', 'Donor', 'Postcode', 'Servings shared', 'Weight kg', 'Use by', 'Notes']);
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['collected_at'],
            $row['title'],
            category_label($row['category']),
            $row['recipient_name'],
            $row['donor_organization'] ?: $row['donor_name'],
            $row['postcode'],
            (int) $row['servings_shared'],
            (float) $row['weight_kg'],
            $row['use_by'],
            $row['notes'],
        ]);
    }
    fclose($output);
    exit;
}

$topCategory = $categoryRows[0]['category'] ?? '';
$topArea = $areas[0]['area'] ?? '';
$averageServings = $collectionCount > 0 ? round((int) $summary['servings'] / $collectionCount, 1) : 0;
$goodAccess = array_sum($accessCounts) > 0 ? round($accessCounts['good'] / array_sum($accessCounts) * 100) : 0;

$pageTitle = 'Custom reports';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-reports">
    <div class="container page-hero-grid"><div><p class="eyebrow">Community intelligence</p><h1>Custom impact reports.</h1><p>Turn donation activity and food access trends into clear, practical insights for your organisation.</p></div><div class="page-hero-note"><?= icon('chart') ?><div><strong><?= $user['role'] === 'admin' ? 'Community-wide view' : e($user['organization_name']) ?></strong><span>All figures reflect completed collections in your selected scope.</span></div></div></div>
</section>
<div class="container section reports-container">
    <?php if ($user['role'] === 'charity' && $user['verification_status'] !== 'verified'): ?><div class="alert alert-warning"><?= icon('clock') ?><div><strong>Verification pending.</strong> Reports will populate once your organisation is verified and completes collections.</div></div><?php endif; ?>
    <form class="report-filters" method="get">
        <label class="field"><span>From</span><input type="date" name="start" value="<?= e($start) ?>" max="<?= date('Y-m-d') ?>" required></label>
        <label class="field"><span>To</span><input type="date" name="end" value="<?= e($end) ?>" max="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></label>
        <label class="field"><span>Food category</span><select name="category"><option value="">All categories</option><?php foreach (['bakery', 'produce', 'dairy', 'meals', 'packaged', 'other'] as $value): ?><option value="<?= $value ?>" <?= $category === $value ? 'selected' : '' ?>><?= e(category_label($value)) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>Postcode area</span><input type="text" name="postcode" value="<?= e($postcode) ?>" placeholder="e.g. M4"></label>
        <button class="button button-primary" type="submit"><?= icon('refresh') ?> Update report</button>
        <button class="button button-secondary" type="submit" name="export" value="csv"><?= icon('download') ?> Export CSV</button>
    </form>
    <div class="report-range"><span><?= icon('calendar') ?><?= e(format_date($start)) ?> – <?= e(format_date($end)) ?></span><span><?= $user['role'] === 'admin' ? 'All verified community activity' : 'Collections made by your organisation' ?></span></div>
    <div class="metrics-grid report-metrics">
        <div class="metric-card"><span class="stat-icon stat-icon-green"><?= icon('package') ?></span><div><span>Completed collections</span><strong><?= number_format($collectionCount) ?></strong><small>In the selected period</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-orange"><?= icon('bowl') ?></span><div><span>Servings shared</span><strong><?= number_format((int) $summary['servings']) ?></strong><small>Across all completed donations</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-blue"><?= icon('leaf') ?></span><div><span>Food rescued</span><strong><?= number_format((float) $summary['weight'], 1) ?> kg</strong><small>Approximate collection weight</small></div></div>
        <div class="metric-card"><span class="stat-icon stat-icon-purple"><?= icon('users') ?></span><div><span>People reached</span><strong><?= number_format((int) $summary['recipients']) ?></strong><small>Unique recipients supported</small></div></div>
    </div>
    <div class="report-chart-grid">
        <section class="panel chart-panel"><div class="panel-heading"><div><h2>Donation activity</h2><span><?= $days <= 31 ? 'Daily servings shared' : 'Monthly servings shared' ?></span></div><span class="badge badge-success"><?= $days ?> days</span></div><div class="canvas-wrap"><canvas id="activityChart" aria-label="Servings shared over time" role="img"></canvas></div></section>
        <section class="panel chart-panel"><div class="panel-heading"><div><h2>Food category impact</h2><span>Servings shared by category</span></div><?= icon('chart') ?></div><div class="canvas-wrap"><canvas id="categoryChart" aria-label="Servings shared by food category" role="img"></canvas></div></section>
    </div>
    <div class="dashboard-grid report-insights-grid">
        <section class="panel">
            <div class="panel-heading"><div><h2>Community health insights</h2><span>Food access check-ins in the selected period</span></div><span class="badge badge-info">Aggregated</span></div>
            <div class="horizontal-bars report-access-bars">
                <?php foreach (['good' => 'Good access', 'steady' => 'Steady access', 'low' => 'Low access'] as $key => $label): $totalAccess = max(1, array_sum($accessCounts)); ?>
                    <div class="horizontal-bar-row"><div><span class="legend-<?= $key ?>"></span><strong><?= $label ?></strong><span><?= $accessCounts[$key] ?> check-ins</span></div><div class="horizontal-bar-track"><span class="horizontal-bar-<?= $key ?>" style="width: <?= round($accessCounts[$key] / $totalAccess * 100) ?>%"></span></div><strong><?= round($accessCounts[$key] / $totalAccess * 100) ?>%</strong></div>
                <?php endforeach; ?>
            </div>
            <div class="insight-callout"><?= icon('activity') ?><div><strong><?= $goodAccess ?>% report good food access</strong><p>These responses describe practical access to food. They are not clinical health measurements and should be interpreted alongside local knowledge.</p></div></div>
        </section>
        <aside class="panel insight-sidebar">
            <div class="panel-heading"><div><h2>Key signals</h2><span>Automatically calculated</span></div><?= icon('trend') ?></div>
            <div class="signal-list">
                <div><span class="signal-icon signal-green"><?= icon('star') ?></span><div><small>Leading category</small><strong><?= $topCategory !== '' ? e(category_label($topCategory)) : 'No data' ?></strong><span><?= $topCategory !== '' ? (int) $categoryRows[0]['servings'] . ' servings shared' : 'Try a wider date range' ?></span></div></div>
                <div><span class="signal-icon signal-orange"><?= icon('bowl') ?></span><div><small>Average collection</small><strong><?= $averageServings ?> servings</strong><span>Per completed donation</span></div></div>
                <div><span class="signal-icon signal-blue"><?= icon('clock') ?></span><div><small>Freshness-safe collections</small><strong><?= $freshRate ?>%</strong><span>Completed by the use-by time</span></div></div>
                <div><span class="signal-icon signal-purple"><?= icon('map-pin') ?></span><div><small>Most active area</small><strong><?= $topArea !== '' ? e($topArea) : 'No data' ?></strong><span><?= $topArea !== '' ? (int) $areas[0]['servings'] . ' servings shared' : 'No postcode activity' ?></span></div></div>
            </div>
        </aside>
    </div>
    <section class="panel">
        <div class="panel-heading"><div><h2>Collection detail</h2><span>Latest 50 completed collections in this report</span></div><a class="text-link" href="<?= e(app_url('reports.php?' . http_build_query(['start' => $start, 'end' => $end, 'category' => $category, 'postcode' => $postcode, 'export' => 'csv']))) ?>">Download CSV <?= icon('download') ?></a></div>
        <?php if ($rows): ?>
            <div class="table-wrap"><table><thead><tr><th>Collected</th><th>Donation</th><th>Recipient</th><th>Area</th><th>Servings</th><th>Weight</th><th>Freshness</th></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><td><?= e(format_date($row['collected_at'], true)) ?></td><td><strong><?= e($row['title']) ?></strong><small><?= e(category_label($row['category'])) ?></small></td><td><?= e($row['recipient_name']) ?></td><td><?= e($row['postcode']) ?></td><td><?= (int) $row['servings_shared'] ?></td><td><?= number_format((float) $row['weight_kg'], 1) ?> kg</td><td><span class="badge <?= strtotime($row['collected_at']) <= strtotime($row['use_by']) ? 'badge-success' : 'badge-warning' ?>"><?= strtotime($row['collected_at']) <= strtotime($row['use_by']) ? 'On time' : 'Review' ?></span></td></tr><?php endforeach; ?></tbody></table></div>
        <?php else: ?>
            <div class="empty-state empty-state-small"><span class="empty-icon"><?= icon('chart') ?></span><h3>No completed collections in this range</h3><p>Adjust the dates or filters to explore other community activity.</p></div>
        <?php endif; ?>
    </section>
    <div class="privacy-banner"><?= icon('lock') ?><div><strong>Responsible reporting.</strong><span>Exports contain collection activity and recipient names for authorised reporting only. Store exported files securely and do not publish personal information.</span></div></div>
</div>
<script src="<?= e(app_url('assets/js/chart.umd.min.js')) ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        document.querySelectorAll('.canvas-wrap').forEach(function (element) {
            element.innerHTML = '<p class="muted">Chart library unavailable. The summary metrics and collection table remain available.</p>';
        });
        return;
    }
    const activityData = <?= json_encode($dailyRows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const categoryData = <?= json_encode($categoryRows, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const green = '#176b4d';
    const orange = '#ee9b4a';
    Chart.defaults.font.family = 'DM Sans, sans-serif';
    Chart.defaults.color = '#6d7771';
    new Chart(document.getElementById('activityChart'), {
        type: 'line',
        data: { labels: activityData.map(function (row) { return row.period; }), datasets: [{ label: 'Servings shared', data: activityData.map(function (row) { return Number(row.servings); }), borderColor: green, backgroundColor: 'rgba(23,107,77,.10)', fill: true, tension: .35, pointRadius: 3 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: '#edf0eb' } }, x: { grid: { display: false } } } }
    });
    new Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: { labels: categoryData.map(function (row) { return row.category.replace('_', ' '); }), datasets: [{ data: categoryData.map(function (row) { return Number(row.servings); }), backgroundColor: [green, orange, '#6c8ebf', '#9b78b5', '#e5be55', '#df7a68'], borderWidth: 0 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } }
    });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
