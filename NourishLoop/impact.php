<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();

$stats = community_stats();
$freshRate = (int) $stats['collections'] > 0 ? round((int) $stats['fresh_collections'] / (int) $stats['collections'] * 100) : 0;
$averageWeight = (int) $stats['servings'] > 0 ? (float) $stats['weight'] / (int) $stats['servings'] : 0.35;

$heroes = db()->query(
    'SELECT u.name, o.name AS organization_name, COUNT(c.id) AS collections, SUM(c.servings_shared) AS servings
     FROM collections c
     JOIN donations d ON d.id = c.donation_id
     JOIN users u ON u.id = d.donor_id
     LEFT JOIN organizations o ON o.id = u.organization_id
     GROUP BY u.id, u.name, o.name
     ORDER BY servings DESC, collections DESC LIMIT 5'
)->fetchAll();

$areas = db()->query(
    'SELECT SUBSTRING_INDEX(d.postcode, " ", 1) AS area, SUM(c.servings_shared) AS servings, COUNT(*) AS collections
     FROM collections c JOIN donations d ON d.id = c.donation_id
     GROUP BY area ORDER BY servings DESC LIMIT 6'
)->fetchAll();

$categories = db()->query(
    'SELECT d.category, SUM(c.servings_shared) AS servings
     FROM collections c JOIN donations d ON d.id = c.donation_id
     GROUP BY d.category ORDER BY servings DESC'
)->fetchAll();

$monthlyRows = db()->query(
    'SELECT DATE_FORMAT(collected_at, "%Y-%m") AS month_key, SUM(servings_shared) AS servings
     FROM collections WHERE collected_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY month_key ORDER BY month_key'
)->fetchAll();
$monthly = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime('-' . $i . ' months'));
    $monthly[$key] = ['label' => date('M', strtotime($key . '-01')), 'servings' => 0];
}
foreach ($monthlyRows as $row) {
    if (isset($monthly[$row['month_key']])) {
        $monthly[$row['month_key']]['servings'] = (int) $row['servings'];
    }
}
$maxMonthly = max(1, ...array_map(static fn(array $row): int => $row['servings'], array_values($monthly)));
$maxCategory = max(1, ...array_map(static fn(array $row): int => (int) $row['servings'], $categories));
$maxArea = max(1, ...array_map(static fn(array $row): int => (int) $row['servings'], $areas));

$milestones = [100, 250, 500, 1000, 2500, 5000];
$nextMilestone = end($milestones);
$previousMilestone = 0;
foreach ($milestones as $milestone) {
    if ((int) $stats['servings'] < $milestone) {
        $nextMilestone = $milestone;
        break;
    }
    $previousMilestone = $milestone;
}
$milestoneProgress = min(100, round(((int) $stats['servings'] - $previousMilestone) / max(1, $nextMilestone - $previousMilestone) * 100));

$reviews = approved_reviews();
$reviewSummary = community_review_summary();
$pageTitle = 'Our impact';
$pageDescription = 'See how NourishLoop turns surplus food into shared meals, stronger neighbourhoods and less waste.';
require __DIR__ . '/includes/header.php';
?>
<section class="impact-hero">
    <div class="container impact-hero-grid">
        <div class="impact-hero-copy">
            <p class="eyebrow">Small actions. Visible change.</p>
            <h1>Good food moves.<br><em>Communities grow.</em></h1>
            <p>Every completed collection is a meal shared, a neighbour supported and a little less food wasted. Here is the real picture of what our community has achieved together.</p>
            <div class="hero-actions">
                <a class="button button-primary button-large" href="<?= e(app_url('listings.php')) ?>">Find food to share <?= icon('arrow-right') ?></a>
                <button class="button button-secondary button-large" type="button" data-share data-share-url="<?= e(app_url('impact.php')) ?>" data-share-title="NourishLoop community impact"><?= icon('share') ?> Share our impact</button>
            </div>
        </div>
        <div class="impact-hero-card">
            <div class="impact-orbit impact-orbit-one"></div>
            <div class="impact-orbit impact-orbit-two"></div>
            <span class="impact-hero-icon"><?= icon('bowl') ?></span>
            <?= animated_number((int) $stats['servings']) ?>
            <span>servings shared by the community</span>
            <div class="impact-freshness"><span class="live-dot"></span> <?= $freshRate ?>% collected within the use-by window</div>
        </div>
    </div>
</section>
<section class="container section impact-metrics-section">
    <div class="impact-metrics-grid">
        <article class="impact-metric-card impact-metric-green reveal"><span class="stat-icon stat-icon-green"><?= icon('package') ?></span><?= animated_number((float) $stats['weight'], 1, ' kg') ?><span>food rescued from waste</span></article>
        <article class="impact-metric-card impact-metric-orange reveal"><span class="stat-icon stat-icon-orange"><?= icon('hand-heart') ?></span><?= animated_number((int) $stats['collections']) ?><span>completed community collections</span></article>
        <article class="impact-metric-card impact-metric-blue reveal"><span class="stat-icon stat-icon-blue"><?= icon('map-pin') ?></span><?= animated_number((int) $stats['neighbourhoods']) ?><span>postcode areas reached</span></article>
        <article class="impact-metric-card impact-metric-purple reveal"><span class="stat-icon stat-icon-purple"><?= icon('shield') ?></span><?= animated_number((int) $stats['partners']) ?><span>verified community partners</span></article>
    </div>
</section>
<section class="section section-tinted">
    <div class="container">
        <div class="section-heading section-heading-split">
            <div><p class="eyebrow">The community picture</p><h2>Impact you can explore.</h2></div>
            <p>Live totals from completed collections, grouped so supporters can see where food is making the biggest difference.</p>
        </div>
        <div class="impact-dashboard-grid">
            <section class="panel impact-panel-custom impact-trend-panel">
                <div class="panel-heading"><div><h2>Servings shared over time</h2><span>Last six months</span></div><span class="badge badge-success"><?= icon('trend') ?> Live data</span></div>
                <div class="impact-trend-chart" data-chart>
                    <?php foreach ($monthly as $month): ?>
                        <div class="impact-trend-column"><span class="impact-trend-value"><?= $month['servings'] ?></span><div class="impact-trend-track"><span style="height: <?= max(4, round($month['servings'] / $maxMonthly * 100)) ?>%"></span></div><small><?= e($month['label']) ?></small></div>
                    <?php endforeach; ?>
                </div>
            </section>
            <section class="panel impact-panel-custom">
                <div class="panel-heading"><div><h2>Food types shared</h2><span>Servings by category</span></div></div>
                <div class="impact-bar-list">
                    <?php foreach ($categories as $category): ?>
                        <div class="impact-bar-row"><div><span><?= icon(category_icon($category['category'])) ?> <?= e(category_label($category['category'])) ?></span><strong><?= (int) $category['servings'] ?></strong></div><span class="impact-bar-track"><span style="width: <?= max(5, round((int) $category['servings'] / $maxCategory * 100)) ?>%"></span></span></div>
                    <?php endforeach; ?>
                    <?php if (!$categories): ?><p class="muted">Completed collections will appear here.</p><?php endif; ?>
                </div>
            </section>
            <section class="panel impact-panel-custom">
                <div class="panel-heading"><div><h2>Neighbourhood reach</h2><span>Top postcode areas by servings</span></div></div>
                <div class="impact-bar-list">
                    <?php foreach ($areas as $area): ?>
                        <div class="impact-bar-row"><div><span><?= icon('map-pin') ?> <?= e($area['area']) ?></span><strong><?= (int) $area['servings'] ?></strong></div><span class="impact-bar-track impact-bar-track-orange"><span style="width: <?= max(5, round((int) $area['servings'] / $maxArea * 100)) ?>%"></span></span></div>
                    <?php endforeach; ?>
                    <?php if (!$areas): ?><p class="muted">Neighbourhood activity will appear after the first collection.</p><?php endif; ?>
                </div>
            </section>
            <section class="panel impact-panel-custom impact-heroes-panel">
                <div class="panel-heading"><div><h2>Community heroes</h2><span>Donors behind completed collections</span></div><span class="badge badge-warning"><?= icon('award') ?> Thank you</span></div>
                <div class="impact-leaderboard">
                    <?php foreach ($heroes as $index => $hero): ?>
                        <div class="impact-person"><span class="impact-rank"><?= $index + 1 ?></span><span class="avatar avatar-soft"><?= e(initials($hero['name'])) ?></span><div><strong><?= e($hero['organization_name'] ?: $hero['name']) ?></strong><span><?= (int) $hero['collections'] ?> collection<?= (int) $hero['collections'] === 1 ? '' : 's' ?></span></div><strong><?= number_format((int) $hero['servings']) ?> <small>servings</small></strong></div>
                    <?php endforeach; ?>
                    <?php if (!$heroes): ?><p class="muted">The first community heroes will appear here after a collection.</p><?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</section>
<section class="container section">
    <div class="impact-story-banner reveal"><img src="<?= e(app_url('assets/images/hero-vegetables.jpg')) ?>" alt="Fresh surplus food organised into community donation crates" loading="lazy" width="1400" height="900"><div><p class="eyebrow eyebrow-light">Behind every number</p><h2>People, picking up<br>and passing it on.</h2><p>Our impact grows through everyday acts of care from neighbours, businesses and community organisations.</p></div></div>
</section>
<?php require __DIR__ . '/includes/reviews_section.php'; ?>
<section class="container section impact-bottom-grid">
    <div class="impact-milestone">
        <p class="eyebrow">Our next shared milestone</p>
        <h2><?= number_format((int) $stats['servings']) ?> of <?= number_format($nextMilestone) ?> servings.</h2>
        <p>We are <?= number_format(max(0, $nextMilestone - (int) $stats['servings'])) ?> servings away from the next community milestone. Every donation helps close the gap.</p>
        <div class="milestone-track" data-progress><span style="width: <?= $milestoneProgress ?>%"></span></div>
        <div class="milestone-labels"><span><?= number_format($previousMilestone) ?></span><strong><?= number_format($nextMilestone) ?> servings</strong></div>
        <a class="button button-primary" href="<?= e(app_url(current_user() && can_donate(current_user()) ? 'donate.php' : 'register.php')) ?>"><?= icon('plus') ?> Help us get there</a>
    </div>
    <div class="impact-calculator">
        <span class="calculator-icon"><?= icon('sparkles') ?></span>
        <p class="eyebrow">Donation impact planner</p>
        <h2>What could your surplus become?</h2>
        <p>Estimate the reach of a donation before you list it. This planning tool uses the community’s current average weight per serving.</p>
        <label class="field"><span>Estimated servings</span><input type="number" min="1" max="10000" value="25" data-impact-input data-average-weight="<?= e(number_format($averageWeight, 3)) ?>"></label>
        <div class="calculator-results"><div><strong data-impact-meals>25</strong><span>meals enabled</span></div><div><strong><span data-impact-weight>8.8</span> kg</strong><span>estimated food shared</span></div></div>
        <small>Planning estimate only. Actual impact is recorded when a collection is completed.</small>
    </div>
</section>
<section class="container section">
    <div class="impact-method"><?= icon('info') ?><div><strong>How we count impact</strong><p>Servings and weight come from completed collection records, not listings or requests. Freshness shows the share of collections completed before the donation’s use-by time. Public totals are aggregated; personal wellness check-ins and exact pickup addresses are never shown here.</p></div></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
