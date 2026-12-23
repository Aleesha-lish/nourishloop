<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();

$stats = community_stats();
$featuredStatement = db()->query(
    'SELECT d.*, u.name AS donor_name, o.name AS organization_name
     FROM donations d JOIN users u ON u.id = d.donor_id
     LEFT JOIN organizations o ON o.id = u.organization_id
     WHERE d.status = "available" AND d.use_by > NOW()
     ORDER BY d.use_by ASC LIMIT 3'
);
$featured = $featuredStatement->fetchAll();

$monthlyStatement = db()->query(
    'SELECT DATE_FORMAT(collected_at, "%b") AS label, SUM(servings_shared) AS servings
     FROM collections
     WHERE collected_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY YEAR(collected_at), MONTH(collected_at)
     ORDER BY MIN(collected_at)'
);
$monthly = $monthlyStatement->fetchAll();
$maxMonthly = max(1, ...array_map(static fn(array $row): int => (int) $row['servings'], $monthly));

$foodAccess = db()->query(
    'SELECT food_access, COUNT(*) AS total FROM wellness_checkins
     WHERE checkin_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY food_access'
)->fetchAll();
$accessCounts = ['low' => 0, 'steady' => 0, 'good' => 0];
foreach ($foodAccess as $row) {
    $accessCounts[$row['food_access']] = (int) $row['total'];
}
$accessTotal = max(1, array_sum($accessCounts));

$donorNames = db()->query('SELECT name FROM users WHERE role = "donor" AND status = "active" ORDER BY id LIMIT 4')->fetchAll();
$reviews = approved_reviews();
$reviewSummary = community_review_summary();
$pageTitle = 'Good food. New purpose.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero hero-editorial">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="hero-kicker"><span class="live-dot"></span> Surplus food. Shared purpose.</span>
            <h1>Good food.<br><em>New purpose.</em></h1>
            <p>NourishLoop turns local surplus into shared meals — connecting neighbours, charities and businesses in one simple, feel-good loop.</p>
            <div class="hero-actions">
                <a class="button button-primary button-large" href="<?= e(app_url('listings.php')) ?>">Explore food near you <?= icon('arrow-right') ?></a>
                <a class="button button-secondary button-large" href="<?= e(app_url('donate.php')) ?>"><?= icon('plus') ?> Share surplus food</a>
            </div>
            <div class="hero-social-proof">
                <div class="avatar-stack">
                    <?php foreach ($donorNames as $donor): ?>
                        <span class="avatar avatar-small" title="<?= e($donor['name']) ?>"><?= e(initials($donor['name'])) ?></span>
                    <?php endforeach; ?>
                </div>
                <div><strong><?= number_format((int) $stats['donors']) ?> local donors</strong><span>are already sharing more and wasting less</span></div>
            </div>
        </div>
        <div class="hero-visual" aria-label="Fresh surplus vegetables ready to be shared locally">
            <div class="hero-photo-frame">
                <img src="<?= e(app_url('assets/images/hero-vegetables-v2.jpg')) ?>" alt="A colourful market display of fresh surplus vegetables" fetchpriority="high">
                <div class="hero-photo-shade"></div>
                <div class="hero-photo-caption"><span class="live-dot"></span> Fresh food, moving locally</div>
            </div>
            <div class="hero-sticker" aria-hidden="true"><span>Rescue.</span><span>Share.</span><span>Repeat.</span></div>
            <div class="floating-card floating-card-impact"><span class="floating-icon"><?= icon('heart') ?></span><div><strong><?= number_format((int) $stats['servings']) ?> servings</strong><span>shared with the community</span></div></div>
            <div class="floating-card floating-card-expiry"><span class="floating-icon floating-icon-orange"><?= icon('clock') ?></span><div><strong>Freshness first</strong><span>Smart expiry countdowns</span></div></div>
            <div class="floating-card floating-card-verified"><?= icon('shield') ?><span>Verified local partners</span></div>
        </div>
    </div>
</section>
<div class="loop-ribbon" aria-hidden="true">
    <div class="loop-ribbon-track">
        <span>Rescue good food</span><i>✳</i><span>Nourish neighbours</span><i>✳</i><span>Build community</span><i>✳</i><span>Waste a little less</span><i>✳</i>
        <span>Rescue good food</span><i>✳</i><span>Nourish neighbours</span><i>✳</i><span>Build community</span><i>✳</i><span>Waste a little less</span><i>✳</i>
    </div>
</div>
<section class="trust-strip" aria-label="NourishLoop commitments">
    <div class="container trust-grid">
        <span><?= icon('shield') ?> Verified charity partners</span>
        <span><?= icon('clock') ?> Expiry-aware matching</span>
        <span><?= icon('info') ?> Clear allergen information</span>
        <span><?= icon('award') ?> Rewards for regular donors</span>
    </div>
</section>
<section class="container section impact-strip" id="impact">
    <div class="impact-stat reveal"><span class="stat-icon stat-icon-green"><?= icon('bowl') ?></span><div><?= animated_number((int) $stats['servings']) ?><span>servings shared</span></div></div>
    <div class="impact-stat reveal"><span class="stat-icon stat-icon-orange"><?= icon('package') ?></span><div><?= animated_number((float) $stats['weight'], 1, ' kg') ?><span>food rescued</span></div></div>
    <div class="impact-stat reveal"><span class="stat-icon stat-icon-blue"><?= icon('hand-heart') ?></span><div><?= animated_number((int) $stats['partners']) ?><span>verified partners</span></div></div>
    <div class="impact-stat reveal"><span class="stat-icon stat-icon-purple"><?= icon('users') ?></span><div><?= animated_number((int) $stats['recipients']) ?><span>community members</span></div></div>
</section>
<section class="section section-tinted" id="how-it-works">
    <div class="container">
        <div class="section-heading section-heading-split">
            <div><p class="eyebrow">Simple by design</p><h2>From surplus to supper<br>in three easy steps.</h2></div>
            <p>No complicated logistics. Just a clear, respectful way to connect extra food with people who can use it.</p>
        </div>
        <div class="steps-grid steps-bento">
            <article class="step-card step-card-featured reveal"><div class="step-photo"><img src="<?= e(app_url('assets/images/home-cooking.jpg')) ?>" alt="A neighbour preparing fresh food in a home kitchen" loading="lazy" width="800" height="520"></div><span class="step-number">01</span><div class="step-icon"><?= icon('store') ?></div><h3>List the good stuff</h3><p>Donors add quantities, allergen details, storage guidance and a collection window.</p><a href="<?= e(app_url('register.php')) ?>">Become a donor <?= icon('arrow-right') ?></a></article>
            <article class="step-card reveal"><div class="step-photo"><img src="<?= e(app_url('assets/images/community-volunteers.jpg')) ?>" alt="Crates of fresh produce ready for community distribution" loading="lazy" width="800" height="520"></div><span class="step-number">02</span><div class="step-icon step-icon-orange"><?= icon('search') ?></div><h3>Find your match</h3><p>Recipients and charities search by area, food type and urgency, then send a request.</p><a href="<?= e(app_url('listings.php')) ?>">Browse donations <?= icon('arrow-right') ?></a></article>
            <article class="step-card step-card-lime reveal"><div class="step-photo"><img src="<?= e(app_url('assets/images/shared-table-v3.jpg')) ?>" alt="Friends enjoying a shared meal together" loading="lazy" width="800" height="520"></div><span class="step-number">03</span><div class="step-icon step-icon-blue"><?= icon('hand-heart') ?></div><h3>Collect and share</h3><p>Approve a request, collect within the window and see your community impact grow.</p><a href="<?= e(app_url('impact.php')) ?>">See our impact <?= icon('arrow-right') ?></a></article>
        </div>
    </div>
</section>
<section class="container section">
    <div class="section-heading section-heading-split">
        <div><p class="eyebrow">Fresh on the loop</p><h2>Food ready to find a home.</h2><p>Listings closest to their use-by time appear first.</p></div>
        <a class="button button-secondary" href="<?= e(app_url('listings.php')) ?>">View all food <?= icon('arrow-right') ?></a>
    </div>
    <?php if ($featured): ?>
        <div class="donation-grid">
            <?php foreach ($featured as $donation): ?>
                <?php require __DIR__ . '/includes/donation_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-icon"><?= icon('package') ?></span><h3>No food is listed right now</h3><p>Check back soon or be the first to share surplus food.</p><a class="button button-primary" href="<?= e(app_url('donate.php')) ?>">List a donation</a></div>
    <?php endif; ?>
</section>
<section class="container section community-mosaic-section" aria-label="Moments from the NourishLoop community">
    <div class="section-heading section-heading-split"><div><p class="eyebrow">Food is better together</p><h2>Small moments.<br>A wider table.</h2></div><p>From a well-stocked market crate to a meal shared with friends, every picture represents what the loop makes possible.</p></div>
    <div class="community-mosaic">
        <figure class="mosaic-large reveal"><img src="<?= e(app_url('assets/images/produce-crates.jpg')) ?>" alt="Fresh produce packed into crates for local families" loading="lazy" width="1000" height="750"><figcaption>Packed with care</figcaption></figure>
        <figure class="reveal"><img src="<?= e(app_url('assets/images/chef-preparing.jpg')) ?>" alt="A chef preparing meals for the community" loading="lazy" width="700" height="550"><figcaption>Made to share</figcaption></figure>
        <figure class="reveal"><img src="<?= e(app_url('assets/images/fresh-bread-v2.jpg')) ?>" alt="Fresh artisan bread ready to be rescued" loading="lazy" width="700" height="550"><figcaption>Still good</figcaption></figure>
        <figure class="mosaic-wide reveal"><img src="<?= e(app_url('assets/images/community-meal.jpg')) ?>" alt="A colourful breakfast shared around a table" loading="lazy" width="1000" height="600"><figcaption>Passed around</figcaption></figure>
    </div>
</section>
<?php require __DIR__ . '/includes/reviews_section.php'; ?>
<section class="community-section">
    <div class="container community-grid">
        <div class="community-copy">
            <p class="eyebrow eyebrow-light">More than transactions</p>
            <h2>A healthier community starts with access to good food.</h2>
            <p>NourishLoop tracks the practical signs of community wellbeing: reliable food access, meals shared, fresh collections and the neighbourhoods being reached.</p>
            <ul class="check-list check-list-light">
                <li><?= icon('check') ?> Recipient wellness check-ins, kept private</li>
                <li><?= icon('check') ?> Community-level food access insights</li>
                <li><?= icon('check') ?> Charity reporting and custom data exports</li>
            </ul>
            <a class="button button-light" href="<?= e(app_url(current_user() && in_array(current_user()['role'], ['recipient', 'charity', 'admin'], true) ? 'wellness.php' : 'register.php')) ?>">Explore community wellness <?= icon('arrow-right') ?></a>
        </div>
        <div class="wellness-preview">
            <div class="wellness-preview-heading"><div><span>Community food access</span><strong>Last 30 days</strong></div><span class="badge badge-success">Live overview</span></div>
            <div class="access-overview">
                <div class="access-ring" style="--good: <?= round($accessCounts['good'] / $accessTotal * 100) ?>%; --steady: <?= round(($accessCounts['good'] + $accessCounts['steady']) / $accessTotal * 100) ?>%;"><div><strong><?= round($accessCounts['good'] / $accessTotal * 100) ?>%</strong><span>good access</span></div></div>
                <div class="access-legend"><span><i class="legend-good"></i>Good <strong><?= $accessCounts['good'] ?></strong></span><span><i class="legend-steady"></i>Steady <strong><?= $accessCounts['steady'] ?></strong></span><span><i class="legend-low"></i>Low <strong><?= $accessCounts['low'] ?></strong></span></div>
            </div>
            <div class="mini-chart-heading"><span>Servings shared</span><span>6-month view</span></div>
            <div class="mini-bar-chart" data-chart>
                <?php foreach ($monthly as $month): ?>
                    <div class="mini-bar-column"><span class="mini-bar-value"><?= (int) $month['servings'] ?></span><div class="mini-bar-track"><span style="height: <?= max(8, round((int) $month['servings'] / $maxMonthly * 100)) ?>%"></span></div><small><?= e($month['label']) ?></small></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<section class="container section">
    <div class="section-heading page-heading-centered"><p class="eyebrow">Made for the whole community</p><h2>Choose your way to make a difference.</h2></div>
    <div class="audience-grid">
        <article class="audience-card audience-donor reveal"><div class="audience-photo"><img src="<?= e(app_url('assets/images/fresh-bread.jpg')) ?>" alt="Fresh bread from a local bakery" loading="lazy" width="700" height="500"></div><span class="audience-icon"><?= icon('store') ?></span><h3>For food donors</h3><p>Turn surplus into support with easy listings, clear requests and recognition for every completed donation.</p><ul><li><?= icon('check') ?> Expiry countdowns and storage prompts</li><li><?= icon('check') ?> Approve requests in one click</li><li><?= icon('check') ?> Earn 10–50 reward points</li></ul><a href="<?= e(app_url('register.php')) ?>">Start donating <?= icon('arrow-right') ?></a></article>
        <article class="audience-card audience-recipient reveal"><div class="audience-photo"><img src="<?= e(app_url('assets/images/home-chopping.jpg')) ?>" alt="A neighbour cooking a fresh meal at home" loading="lazy" width="700" height="500"></div><span class="audience-icon"><?= icon('users') ?></span><h3>For recipients</h3><p>Find nutritious food nearby without navigating complicated referral systems or unnecessary stigma.</p><ul><li><?= icon('check') ?> Search by area and food type</li><li><?= icon('check') ?> Save favourites and track collections</li><li><?= icon('check') ?> Private wellness check-ins</li></ul><a href="<?= e(app_url('register.php')) ?>">Find support <?= icon('arrow-right') ?></a></article>
        <article class="audience-card audience-charity reveal"><div class="audience-photo"><img src="<?= e(app_url('assets/images/community-kitchen.jpg')) ?>" alt="A community meal being shared together" loading="lazy" width="700" height="500"></div><span class="audience-icon"><?= icon('hand-heart') ?></span><h3>For charities</h3><p>Coordinate larger collections, understand local needs and report the impact of your community work.</p><ul><li><?= icon('check') ?> Verified organisation accounts</li><li><?= icon('check') ?> Collection and recipient insights</li><li><?= icon('check') ?> Custom reports and CSV export</li></ul><a href="<?= e(app_url('register.php')) ?>">Partner with us <?= icon('arrow-right') ?></a></article>
    </div>
</section>
<section class="container section support-teaser-section">
    <div class="support-teaser reveal">
        <div class="support-teaser-photo"><img src="<?= e(app_url('assets/images/volunteers-boxes.jpg')) ?>" alt="Community volunteers moving boxes of fresh food" loading="lazy" width="1000" height="720"><span class="support-teaser-sticker">Every little helps</span></div>
        <div class="support-teaser-copy"><p class="eyebrow">More than food</p><h2>No surplus to share?<br>You can still nourish the loop.</h2><p>Fund pantry essentials, help neighbours reach collection points or support a community meal. Choose a cause and back the practical work that makes good food go further.</p><ul class="check-list"><li><?= icon('check') ?> Guest pledges welcome — no account required</li><li><?= icon('check') ?> Clear campaign goals and visible progress</li><li><?= icon('check') ?> No card details collected in this preview</li></ul><div class="hero-actions"><a class="button button-primary button-large" href="<?= e(app_url('support.php')) ?>">Support a local fund <?= icon('arrow-right') ?></a><a class="button button-secondary button-large" href="<?= e(app_url('support-history.php')) ?>">My contributions</a></div></div>
    </div>
</section>
<section class="container section cta-section">
    <div class="cta-panel cta-photo">
        <div><p class="eyebrow eyebrow-light">Every listing matters</p><h2>Have something extra?<br>Someone nearby could use it.</h2><p>List your surplus food in minutes and help build a more resilient local community.</p></div>
        <div class="cta-actions"><a class="button button-light button-large" href="<?= e(app_url(current_user() ? 'donate.php' : 'register.php')) ?>"><?= icon('plus') ?> Share food today</a><a class="cta-text-link" href="<?= e(app_url('impact.php')) ?>">See our community impact <?= icon('arrow-right') ?></a></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
