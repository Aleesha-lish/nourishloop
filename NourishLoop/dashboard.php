<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();
$user = require_login();
$role = $user['role'];

$metric = static function (string $label, string $value, string $detail, string $icon, string $color, string $link = ''): string {
    $number = e($value);
    if (preg_match('/^([0-9][0-9,]*(?:\.[0-9]+)?)(\s*kg)?$/', $value, $matches)) {
        $decimals = str_contains($matches[1], '.') ? strlen($matches[1]) - strpos($matches[1], '.') - 1 : 0;
        $suffix = $matches[2] ?? '';
        $number = '<strong class="count-up" data-count-up="' . e(str_replace(',', '', $matches[1])) . '" data-decimals="' . $decimals . '" data-suffix="' . e($suffix) . '">' . e($value) . '</strong>';
    } else {
        $number = '<strong>' . $number . '</strong>';
    }
    $content = '<span class="stat-icon stat-icon-' . e($color) . '">' . icon($icon) . '</span><div><span>' . e($label) . '</span>' . $number . '<small>' . e($detail) . '</small></div>';
    return $link !== '' ? '<a class="metric-card" href="' . e($link) . '">' . $content . icon('chevron', 'metric-chevron') . '</a>' : '<div class="metric-card">' . $content . '</div>';
};

$chartStatement = db()->prepare(
    'SELECT DATE(collected_at) AS day, SUM(servings_shared) AS servings
     FROM collections
     WHERE ' . ($role === 'admin' ? 'collected_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)' : ($role === 'donor' ? 'donation_id IN (SELECT id FROM donations WHERE donor_id = ?) AND collected_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)' : ($role === 'charity' ? 'charity_id = ? AND collected_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)' : 'recipient_id = ? AND collected_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)'))) . '
     GROUP BY DATE(collected_at)'
);
$chartParams = $role === 'admin' ? [] : [$role === 'charity' ? (int) $user['organization_id'] : (int) $user['id']];
$chartStatement->execute($chartParams);
$chartRows = $chartStatement->fetchAll();
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime('-' . $i . ' days'));
    $chartData[$date] = 0;
}
foreach ($chartRows as $row) {
    $chartData[$row['day']] = (int) $row['servings'];
}
$chartMax = max(1, ...array_values($chartData));

if ($role === 'donor') {
    $heading = 'Your food is making a difference.';
    $subheading = 'Manage listings, respond to requests and see the meals your donations make possible.';
    $active = db()->prepare('SELECT COUNT(*) FROM donations WHERE donor_id = ? AND status IN ("available", "reserved")');
    $active->execute([(int) $user['id']]);
    $pending = db()->prepare('SELECT COUNT(*) FROM donation_requests r JOIN donations d ON d.id = r.donation_id WHERE d.donor_id = ? AND r.status = "pending"');
    $pending->execute([(int) $user['id']]);
    $servings = db()->prepare('SELECT COALESCE(SUM(c.servings_shared), 0) FROM collections c JOIN donations d ON d.id = c.donation_id WHERE d.donor_id = ?');
    $servings->execute([(int) $user['id']]);
    $metrics = [
        $metric('Active listings', (string) $active->fetchColumn(), 'Available or reserved', 'package', 'green', app_url('requests.php')),
        $metric('Pending requests', (string) $pending->fetchColumn(), 'Waiting for your decision', 'clipboard', 'orange', app_url('requests.php')),
        $metric('Servings shared', number_format((int) $servings->fetchColumn()), 'Across completed donations', 'bowl', 'blue'),
        $metric('Reward points', number_format((int) $user['reward_points']), 'Community recognition', 'award', 'purple', app_url('rewards.php')),
    ];
    $itemsStatement = db()->prepare(
        'SELECT r.*, d.title, d.postcode, d.status AS donation_status, u.name AS recipient_name, o.name AS organization_name
         FROM donation_requests r JOIN donations d ON d.id = r.donation_id
         JOIN users u ON u.id = r.recipient_id LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE d.donor_id = ? ORDER BY r.requested_at DESC LIMIT 5'
    );
    $itemsStatement->execute([(int) $user['id']]);
    $items = $itemsStatement->fetchAll();
    $panelTitle = 'Recent donation requests';
    $panelLink = app_url('requests.php');
    $sideTitle = 'Your donation impact';
} elseif ($role === 'recipient') {
    $heading = 'Welcome to your community table.';
    $subheading = 'Find fresh food nearby, manage collections and check in on your food access.';
    $requests = db()->prepare('SELECT COUNT(*) FROM donation_requests WHERE recipient_id = ?');
    $requests->execute([(int) $user['id']]);
    $approved = db()->prepare('SELECT COUNT(*) FROM donation_requests WHERE recipient_id = ? AND status = "approved"');
    $approved->execute([(int) $user['id']]);
    $servings = db()->prepare('SELECT COALESCE(SUM(servings_shared), 0) FROM collections WHERE recipient_id = ?');
    $servings->execute([(int) $user['id']]);
    $checkin = db()->prepare('SELECT * FROM wellness_checkins WHERE user_id = ? ORDER BY checkin_date DESC LIMIT 1');
    $checkin->execute([(int) $user['id']]);
    $latestCheckin = $checkin->fetch();
    $metrics = [
        $metric('My requests', (string) $requests->fetchColumn(), 'Total food requests', 'clipboard', 'green', app_url('requests.php')),
        $metric('Approved collections', (string) $approved->fetchColumn(), 'Ready to collect', 'package', 'orange', app_url('requests.php')),
        $metric('Servings received', number_format((int) $servings->fetchColumn()), 'From completed collections', 'bowl', 'blue'),
        $metric('Food access', $latestCheckin ? ucfirst($latestCheckin['food_access']) : 'Not checked', $latestCheckin ? 'Last check-in ' . format_date($latestCheckin['checkin_date']) : 'Add your first check-in', 'activity', 'purple', app_url('wellness.php')),
    ];
    $itemsStatement = db()->prepare(
        'SELECT r.*, d.title, d.postcode, d.use_by, u.name AS donor_name, o.name AS organization_name
         FROM donation_requests r JOIN donations d ON d.id = r.donation_id
         JOIN users u ON u.id = d.donor_id LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE r.recipient_id = ? ORDER BY r.requested_at DESC LIMIT 5'
    );
    $itemsStatement->execute([(int) $user['id']]);
    $items = $itemsStatement->fetchAll();
    $panelTitle = 'Your recent requests';
    $panelLink = app_url('requests.php');
    $sideTitle = 'Your food access journey';
} elseif ($role === 'charity') {
    $heading = 'Your organisation is nourishing neighbours.';
    $subheading = 'Coordinate collections, support your community and see the difference your team is making.';
    $organizationId = (int) $user['organization_id'];
    $pending = db()->prepare('SELECT COUNT(*) FROM donation_requests WHERE recipient_id = ? AND status = "pending"');
    $pending->execute([(int) $user['id']]);
    $approved = db()->prepare('SELECT COUNT(*) FROM donation_requests WHERE recipient_id = ? AND status = "approved"');
    $approved->execute([(int) $user['id']]);
    $servings = db()->prepare('SELECT COALESCE(SUM(servings_shared), 0) FROM collections WHERE charity_id = ?');
    $servings->execute([$organizationId]);
    $reach = db()->prepare('SELECT COUNT(DISTINCT recipient_id) FROM collections WHERE charity_id = ?');
    $reach->execute([$organizationId]);
    $metrics = [
        $metric('Pending requests', (string) $pending->fetchColumn(), 'Awaiting donor approval', 'clipboard', 'orange', app_url('requests.php')),
        $metric('Approved collections', (string) $approved->fetchColumn(), 'Arrange your transport', 'package', 'green', app_url('requests.php')),
        $metric('Servings shared', number_format((int) $servings->fetchColumn()), 'Distributed by your organisation', 'bowl', 'blue'),
        $metric('People reached', (string) $reach->fetchColumn(), 'Unique collection recipients', 'users', 'purple'),
    ];
    $itemsStatement = db()->prepare(
        'SELECT r.*, d.title, d.postcode, d.use_by, u.name AS donor_name, o.name AS organization_name
         FROM donation_requests r JOIN donations d ON d.id = r.donation_id
         JOIN users u ON u.id = d.donor_id LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE r.recipient_id = ? ORDER BY r.requested_at DESC LIMIT 5'
    );
    $itemsStatement->execute([(int) $user['id']]);
    $items = $itemsStatement->fetchAll();
    $panelTitle = 'Your collection requests';
    $panelLink = app_url('requests.php');
    $sideTitle = 'Organisation impact';
} else {
    $heading = 'Community overview.';
    $subheading = 'Keep NourishLoop safe, verify partners and turn local activity into useful insight.';
    $metrics = [
        $metric('Community members', number_format((int) db()->query('SELECT COUNT(*) FROM users WHERE role <> "admin"')->fetchColumn()), 'Active account records', 'users', 'green', app_url('admin.php?view=users')),
        $metric('Charities to verify', (string) db()->query('SELECT COUNT(*) FROM organizations WHERE verification_status = "pending"')->fetchColumn(), 'Pending administrator review', 'shield', 'orange', app_url('admin.php?view=charities')),
        $metric('Live donations', number_format((int) community_stats()['active_listings']), 'Currently available', 'package', 'blue', app_url('admin.php?view=donations')),
        $metric('Servings shared', number_format((int) community_stats()['servings']), 'Community-wide impact', 'bowl', 'purple', app_url('reports.php')),
    ];
    $items = db()->query(
        'SELECT d.*, d.id AS donation_id, u.name AS donor_name, o.name AS organization_name
         FROM donations d JOIN users u ON u.id = d.donor_id LEFT JOIN organizations o ON o.id = u.organization_id
         ORDER BY d.created_at DESC LIMIT 5'
    )->fetchAll();
    $panelTitle = 'Latest donation activity';
    $panelLink = app_url('admin.php?view=donations');
    $sideTitle = 'Servings shared this week';
}

$recommendations = [];
if ($role === 'recipient') {
    $recommendations = db()->prepare(
        'SELECT d.*, u.name AS donor_name, o.name AS organization_name
         FROM donations d JOIN users u ON u.id = d.donor_id LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE d.status = "available" AND d.use_by > NOW()
         ORDER BY CASE WHEN d.postcode LIKE ? THEN 0 ELSE 1 END, d.use_by ASC LIMIT 3'
    );
    $recommendations->execute([substr($user['postcode'] ?? '', 0, 3) . '%']);
    $recommendations = $recommendations->fetchAll();
}

$myReview = null;
if ($role !== 'admin') {
    $reviewStatement = db()->prepare('SELECT * FROM reviews WHERE user_id = ? LIMIT 1');
    $reviewStatement->execute([(int) $user['id']]);
    $myReview = $reviewStatement->fetch() ?: null;
}

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<section class="dashboard-welcome">
    <div class="container dashboard-welcome-inner">
        <div class="dashboard-greeting"><span class="avatar avatar-large"><?= e(initials($user['name'])) ?></span><div><p class="eyebrow"><?= e(role_label($role)) ?> dashboard</p><h1><?= e($heading === 'Community overview.' ? 'Hello, ' . explode(' ', $user['name'])[0] . '.' : $heading) ?></h1><p><?= e($subheading) ?></p></div></div>
        <div class="dashboard-welcome-actions">
            <?php if ($role === 'recipient'): ?><a class="button button-light" href="<?= e(app_url('listings.php')) ?>"><?= icon('search') ?> Find food</a><?php endif; ?>
            <?php if (can_donate($user)): ?><a class="button button-light" href="<?= e(app_url('donate.php')) ?>"><?= icon('plus') ?> New donation</a><?php endif; ?>
            <?php if (in_array($role, ['charity', 'admin'], true)): ?><a class="button button-light" href="<?= e(app_url('reports.php')) ?>"><?= icon('chart') ?> View reports</a><?php endif; ?>
        </div>
    </div>
</section>
<div class="container dashboard-container">
    <?php if ($role === 'charity' && $user['verification_status'] !== 'verified'): ?>
        <div class="alert alert-warning"><?= icon('clock') ?><div><strong>Your organisation is awaiting verification.</strong><br>You can explore the dashboard now. An administrator must verify <?= e($user['organization_name']) ?> before you can request food or create donations.</div></div>
    <?php endif; ?>
    <div class="metrics-grid"><?= implode('', $metrics) ?></div>
    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-heading"><div><h2><?= e($panelTitle) ?></h2><span>Your latest activity at a glance</span></div><a class="text-link" href="<?= e($panelLink) ?>">View all <?= icon('arrow-right') ?></a></div>
            <?php if ($items): ?>
                <div class="activity-list">
                    <?php foreach ($items as $item): ?>
                        <div class="activity-row">
                            <span class="activity-icon"><?= icon($role === 'admin' || $role === 'donor' ? category_icon($item['category'] ?? 'produce') : 'package') ?></span>
                            <div class="activity-content"><strong><a href="<?= e(app_url('donation.php?id=' . (int) $item['donation_id'])) ?>"><?= e($item['title']) ?></a></strong><span><?= $role === 'donor' || $role === 'admin' && isset($item['recipient_name']) ? 'Requested by ' . e($item['recipient_name'] ?? $item['donor_name']) : 'Shared by ' . e($item['organization_name'] ?: $item['donor_name']) ?> · <?= e($item['postcode']) ?></span></div>
                            <div class="activity-status"><?= status_badge($item['status']) ?><small><?= e(format_date($item['requested_at'] ?? $item['created_at'])) ?></small></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state empty-state-small"><span class="empty-icon"><?= icon('clipboard') ?></span><h3>No activity yet</h3><p><?= $role === 'donor' ? 'Create your first donation to start receiving requests.' : 'Your requests will appear here.' ?></p></div>
            <?php endif; ?>
        </section>
        <aside class="panel impact-panel">
            <div class="panel-heading"><div><h2><?= e($sideTitle) ?></h2><span>Last 7 days</span></div><span class="badge badge-success"><?= icon('trend') ?> Live</span></div>
            <div class="dashboard-bar-chart" data-chart>
                <?php foreach ($chartData as $date => $servings): ?>
                    <div class="dashboard-bar-column"><span class="dashboard-bar-value"><?= $servings ?></span><div class="dashboard-bar-track"><span style="height: <?= max(3, round($servings / $chartMax * 100)) ?>%"></span></div><small><?= date('D', strtotime($date)) ?></small></div>
                <?php endforeach; ?>
            </div>
            <div class="impact-summary"><span><?= icon('bowl') ?><strong class="count-up" data-count-up="<?= array_sum($chartData) ?>"><?= array_sum($chartData) ?></strong> servings</span><span><?= icon('calendar') ?><strong class="count-up" data-count-up="<?= count(array_filter($chartData)) ?>"><?= count(array_filter($chartData)) ?></strong> active days</span></div>
            <?php if ($role === 'recipient'): ?><a class="button button-secondary button-block" href="<?= e(app_url('wellness.php')) ?>">Open wellness tracker <?= icon('arrow-right') ?></a><?php elseif ($role === 'donor'): ?><a class="button button-secondary button-block" href="<?= e(app_url('rewards.php')) ?>">View reward progress <?= icon('arrow-right') ?></a><?php elseif ($role === 'charity'): ?><a class="button button-secondary button-block" href="<?= e(app_url('reports.php')) ?>">Build a custom report <?= icon('arrow-right') ?></a><?php else: ?><a class="button button-secondary button-block" href="<?= e(app_url('reports.php')) ?>">Community intelligence <?= icon('arrow-right') ?></a><?php endif; ?>
        </aside>
    </div>
    <?php if ($role === 'recipient' && $recommendations): ?>
        <section class="panel dashboard-recommendations"><div class="panel-heading"><div><h2>Recommended near <?= e($user['postcode']) ?></h2><span>Available food that may suit your area</span></div><a class="text-link" href="<?= e(app_url('listings.php')) ?>">Browse all <?= icon('arrow-right') ?></a></div><div class="donation-grid donation-grid-compact"><?php foreach ($recommendations as $donation): ?><?php require __DIR__ . '/includes/donation_card.php'; ?><?php endforeach; ?></div></section>
    <?php endif; ?>
    <?php if ($role !== 'admin'): ?>
        <section class="panel review-form-panel reveal" id="community-review">
            <div class="review-form-photo"><img src="<?= e(app_url('assets/images/shared-table.jpg')) ?>" alt="Neighbours sharing a meal around a table" loading="lazy" width="900" height="700"><span><?= icon('heart') ?> Your experience matters</span></div>
            <div class="review-form-content">
                <p class="eyebrow">Community voices</p>
                <h2>Share your experience.</h2>
                <p>Tell donors, neighbours and charities what worked well. Reviews are checked by an administrator before publication; recipient names appear as a first name and last initial.</p>
                <?php if ($myReview): ?>
                    <div class="my-review-status"><?= status_badge($myReview['status']) ?><span>Last submitted <?= e(format_date($myReview['updated_at'])) ?>. Editing a published review sends it back for approval.</span></div>
                <?php endif; ?>
                <form method="post" action="<?= e(app_url('actions.php')) ?>" class="review-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="submit_review">
                    <fieldset class="rating-field"><legend>Your rating</legend><div class="rating-options">
                        <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                            <label><input type="radio" name="rating" value="<?= $rating ?>" <?= (int) ($myReview['rating'] ?? 5) === $rating ? 'checked' : '' ?> required><span aria-hidden="true"><?= $rating ?> ★</span><span class="sr-only"><?= $rating ?> star<?= $rating === 1 ? '' : 's' ?></span></label>
                        <?php endfor; ?>
                    </div></fieldset>
                    <label class="field"><span>Your review</span><textarea name="review" rows="5" minlength="20" maxlength="600" required placeholder="What made your experience useful, welcoming or impactful?"><?= e($myReview['review'] ?? '') ?></textarea><small>20–600 characters. Please do not include private addresses or personal information.</small></label>
                    <label class="consent-field"><input type="checkbox" name="consent" value="1" required><span>I am happy for this review to be displayed publicly after administrator approval.</span></label>
                    <button class="button button-primary" type="submit"><?= icon('heart') ?> <?= $myReview ? 'Update and resubmit' : 'Submit for approval' ?></button>
                </form>
            </div>
        </section>
    <?php endif; ?>
    <section class="panel profile-panel">
        <details>
            <summary><span class="profile-summary-icon"><?= icon('settings') ?></span><span><strong>Profile and contact settings</strong><small>Keep your collection details up to date</small></span><?= icon('chevron') ?></summary>
            <div class="profile-forms">
                <form method="post" action="<?= e(app_url('actions.php')) ?>" class="form-grid">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_profile">
                    <label class="field"><span>Full name</span><input name="name" value="<?= e($user['name']) ?>" required></label>
                    <label class="field"><span>Phone</span><input name="phone" value="<?= e($user['phone']) ?>"></label>
                    <label class="field field-full"><span>Address</span><input name="address" value="<?= e($user['address']) ?>" required></label>
                    <label class="field"><span>Postcode</span><input name="postcode" value="<?= e($user['postcode']) ?>" required></label>
                    <div class="field field-full"><button class="button button-primary" type="submit">Save profile</button></div>
                </form>
                <?php if ($role === 'charity'): ?>
                    <form method="post" action="<?= e(app_url('actions.php')) ?>" class="form-grid organisation-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_organization">
                        <label class="field field-full"><span>Organisation name</span><input name="organization_name" value="<?= e($user['organization_name']) ?>" required></label>
                        <label class="field"><span>Organisation phone</span><input name="phone" value="<?= e($user['phone']) ?>"></label>
                        <label class="field"><span>Organisation postcode</span><input name="postcode" value="<?= e($user['postcode']) ?>" required></label>
                        <label class="field field-full"><span>Organisation description</span><textarea name="description" rows="3" required><?= e(db()->query('SELECT description FROM organizations WHERE id = ' . (int) $user['organization_id'])->fetchColumn()) ?></textarea></label>
                        <div class="field field-full"><button class="button button-secondary" type="submit">Update organisation</button></div>
                    </form>
                <?php endif; ?>
            </div>
        </details>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
