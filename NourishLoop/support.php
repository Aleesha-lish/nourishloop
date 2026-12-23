<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

$user = current_user();
$campaignStatement = db()->query(
    'SELECT f.*,
            COALESCE(SUM(CASE WHEN c.status = "confirmed" THEN c.amount ELSE 0 END), 0) AS raised,
            COUNT(CASE WHEN c.status = "confirmed" THEN 1 END) AS supporters
     FROM funding_campaigns f
     LEFT JOIN funding_contributions c ON c.campaign_id = f.id
     WHERE f.status = "active"
     GROUP BY f.id
     ORDER BY f.created_at DESC'
);
$campaigns = $campaignStatement->fetchAll();
$totalsStatement = db()->query(
    'SELECT COALESCE(SUM(amount), 0) AS raised, COUNT(*) AS supporters
     FROM funding_contributions WHERE status = "confirmed"'
);
$totals = $totalsStatement->fetch() ?: ['raised' => 0, 'supporters' => 0];
$selectedId = (int) ($_GET['campaign'] ?? 0);
$selectedCampaign = null;
foreach ($campaigns as $campaign) {
    if ((int) $campaign['id'] === $selectedId) {
        $selectedCampaign = $campaign;
        break;
    }
}
$selectedCampaign ??= $campaigns[0] ?? null;

$receipt = null;
$reference = (string) ($_SESSION['support_reference'] ?? '');
if ($reference !== '' && isset($_GET['submitted'])) {
    $statement = db()->prepare(
        'SELECT c.*, f.title AS campaign_title FROM funding_contributions c
         JOIN funding_campaigns f ON f.id = c.campaign_id WHERE c.reference = ? LIMIT 1'
    );
    $statement->execute([$reference]);
    $receipt = $statement->fetch() ?: null;
}

$pageTitle = 'Support the loop';
$pageDescription = 'Fund pantry essentials, safer collections and community meals. You do not need food to donate to make a difference.';
require __DIR__ . '/includes/header.php';
?>
<section class="support-hero">
    <div class="container support-hero-grid">
        <div class="support-hero-copy reveal">
            <p class="eyebrow eyebrow-light">No surplus food? No problem.</p>
            <h1>Good food grows when <em>we all chip in.</em></h1>
            <p>Back the practical things that make redistribution work: nutritious pantry food, safe collections and welcoming community meals.</p>
            <div class="hero-actions">
                <a class="button button-light button-large" href="#support-form">Choose a local fund <?= icon('arrow-right') ?></a>
                <?php if ($user !== null): ?>
                    <a class="button button-outline-light button-large" href="<?= e(app_url('support-history.php')) ?>">My contributions</a>
                <?php else: ?>
                    <a class="button button-outline-light button-large" href="<?= e(app_url('login.php')) ?>">Sign in for history</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="support-hero-visual reveal">
            <img src="<?= e(app_url('assets/images/community-volunteers-v3.jpg')) ?>" alt="Volunteers passing boxes of fresh food into a community collection vehicle" width="1000" height="720" fetchpriority="high">
            <div class="support-hero-note"><span class="floating-icon"><?= icon('hand-heart') ?></span><div><strong>Every amount helps</strong><span>Food, time or funding — there is a place for you.</span></div></div>
        </div>
    </div>
</section>
<section class="container support-totals" aria-label="Community funding totals">
    <div class="reveal"><span class="stat-icon stat-icon-green"><?= icon('heart') ?></span><div><?= animated_number((float) $totals['raised'], 0, '', '£') ?><span>confirmed community funding</span></div></div>
    <div class="reveal"><span class="stat-icon stat-icon-orange"><?= icon('users') ?></span><div><?= animated_number((int) $totals['supporters']) ?><span>community backers</span></div></div>
    <div class="reveal"><span class="stat-icon stat-icon-blue"><?= icon('hand-heart') ?></span><div><?= animated_number(count($campaigns)) ?><span>local causes to support</span></div></div>
</section>
<section class="container section" id="funds">
    <div class="section-heading section-heading-split">
        <div><p class="eyebrow">Small actions. Practical impact.</p><h2>Choose where your support goes.</h2></div>
        <p>Each fund supports a specific part of the local food loop. Confirmed pledges are reflected in public campaign progress.</p>
    </div>
    <div class="funding-grid">
        <?php foreach ($campaigns as $campaign): ?>
            <?php $progress = min(100, round(((float) $campaign['raised'] / (float) $campaign['goal_amount']) * 100)); ?>
            <article class="funding-card reveal">
                <div class="funding-card-photo"><img src="<?= e(app_url('assets/images/' . $campaign['image'])) ?>" alt="<?= e($campaign['title']) ?>" loading="lazy" width="800" height="520"><span class="badge badge-success">Open fund</span></div>
                <div class="funding-card-body">
                    <h3><?= e($campaign['title']) ?></h3>
                    <p><?= e($campaign['summary']) ?></p>
                    <div class="funding-amounts"><strong><?= e(format_money((float) $campaign['raised'])) ?></strong><span>of <?= e(format_money((float) $campaign['goal_amount'])) ?></span></div>
                    <div class="progress-track" data-progress><span style="width: <?= $progress ?>%"></span></div>
                    <div class="funding-card-meta"><span><?= $progress ?>% funded</span><span><?= (int) $campaign['supporters'] ?> backer<?= (int) $campaign['supporters'] === 1 ? '' : 's' ?></span></div>
                    <a class="button button-primary button-block" href="<?= e(app_url('support.php?campaign=' . (int) $campaign['id'] . '#support-form')) ?>">Support this cause <?= icon('arrow-right') ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<section class="support-form-section section" id="support-form">
    <div class="container support-form-grid">
        <div class="support-form-copy reveal">
            <p class="eyebrow">Make a difference today</p>
            <h2>A little support goes a long way.</h2>
            <p>Choose an amount and leave a note for the community team. You can contribute as a guest or sign in to keep everything in one place.</p>
            <?php if ($selectedCampaign): ?>
                <div class="selected-fund-card">
                    <img src="<?= e(app_url('assets/images/' . $selectedCampaign['image'])) ?>" alt="" width="160" height="120" loading="lazy">
                    <div><span>Your selected fund</span><h3><?= e($selectedCampaign['title']) ?></h3><p><?= e($selectedCampaign['description']) ?></p></div>
                </div>
            <?php endif; ?>
            <div class="support-assurance">
                <span><?= icon('shield') ?> No card details collected</span>
                <span><?= icon('check') ?> Guest contributions welcome</span>
                <span><?= icon('heart') ?> Admin-reviewed before confirmation</span>
            </div>
        </div>
        <div class="support-form-card reveal">
            <?php if ($receipt): ?>
                <div class="support-receipt">
                    <span class="receipt-icon"><?= icon('check') ?></span>
                    <p class="eyebrow">Pledge recorded</p>
                    <h2>Thank you, <?= e(explode(' ', $receipt['contributor_name'])[0]) ?>.</h2>
                    <p>Your support for <strong><?= e($receipt['campaign_title']) ?></strong> has been recorded.</p>
                    <div class="receipt-details"><span>Amount<strong><?= e(format_money((float) $receipt['amount'])) ?></strong></span><span>Reference<strong><?= e($receipt['reference']) ?></strong></span><span>Status<?= status_badge($receipt['status']) ?></span></div>
                    <div class="alert alert-info"><?= icon('info') ?><div>This is a demonstration pledge. No payment has been taken and no bank details are requested.</div></div>
                    <a class="button button-secondary button-block" href="<?= e(app_url('support.php')) ?>">Back to community funds</a>
                </div>
            <?php elseif ($selectedCampaign): ?>
                <form method="post" action="<?= e(app_url('actions.php')) ?>" class="form-stack">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="support_funding">
                    <input type="hidden" name="campaign_id" value="<?= (int) $selectedCampaign['id'] ?>">
                    <input class="hp-field" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <div class="form-heading"><span class="stat-icon stat-icon-orange"><?= icon('heart') ?></span><div><h2>Back this local fund</h2><p><?= e($selectedCampaign['title']) ?></p></div></div>
                    <label class="field"><span>Community fund</span><select name="campaign_id" disabled><option><?= e($selectedCampaign['title']) ?></option></select><small>Use the cards above to choose another cause.</small></label>
                    <fieldset class="amount-picker"><legend>Choose an amount</legend><div class="amount-options">
                        <?php foreach ([5, 10, 25, 50] as $amount): ?><button class="amount-button" type="button" data-amount="<?= $amount ?>">£<?= $amount ?></button><?php endforeach; ?>
                    </div><label class="field"><span>Or enter your own amount</span><span class="money-input"><span>£</span><input type="number" name="amount" min="1" max="10000" step="0.01" value="25" required></span></label></fieldset>
                    <div class="form-grid">
                        <label class="field"><span>Your name</span><input type="text" name="contributor_name" value="<?= e($user['name'] ?? '') ?>" autocomplete="name" maxlength="120" required></label>
                        <label class="field"><span>Email address</span><input type="email" name="contributor_email" value="<?= e($user['email'] ?? '') ?>" autocomplete="email" maxlength="190" required></label>
                    </div>
                    <label class="field"><span>Message of support <small>Optional</small></span><textarea name="message" rows="3" maxlength="500" placeholder="Share why this cause matters to you."></textarea></label>
                    <label class="checkbox-label"><input type="checkbox" name="consent" value="1" required><span>I understand this preview records a pledge only and does not take payment.</span></label>
                    <button class="button button-primary button-large button-block" type="submit">Record my pledge <?= icon('arrow-right') ?></button>
                    <p class="form-footnote">No card or bank details are collected. An administrator reviews each pledge before it is confirmed.</p>
                </form>
            <?php else: ?>
                <div class="empty-state"><span class="empty-icon"><?= icon('heart') ?></span><h3>No funds are open right now</h3><p>Please check back soon or share surplus food instead.</p><a class="button button-primary" href="<?= e(app_url('donate.php')) ?>">Share food</a></div>
            <?php endif; ?>
        </div>
    </div>
</section>
<section class="container section support-transparency">
    <div class="section-heading page-heading-centered"><p class="eyebrow">Clear by design</p><h2>Your support, handled with care.</h2></div>
    <div class="support-values-grid">
        <article class="reveal"><span class="stat-icon stat-icon-green"><?= icon('eye') ?></span><h3>Visible progress</h3><p>Confirmed contributions update each campaign total so community backers can see progress.</p></article>
        <article class="reveal"><span class="stat-icon stat-icon-orange"><?= icon('shield') ?></span><h3>Reviewed first</h3><p>Pledges stay pending until an administrator checks them. Nothing is confirmed automatically.</p></article>
        <article class="reveal"><span class="stat-icon stat-icon-blue"><?= icon('lock') ?></span><h3>No payment data</h3><p>This preview never asks for or stores card numbers, bank details or other sensitive payment information.</p></article>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
