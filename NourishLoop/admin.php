<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();
$user = require_roles(['admin']);
$view = (string) ($_GET['view'] ?? 'users');
if (!in_array($view, ['users', 'charities', 'donations', 'funding', 'reviews', 'activity'], true)) {
    $view = 'users';
}
$search = trim((string) ($_GET['q'] ?? ''));

$users = [];
$charities = [];
$donations = [];
$funding = [];
$reviews = [];
$logs = [];

if ($view === 'users') {
    $statement = db()->prepare(
        'SELECT u.*, o.name AS organization_name, o.verification_status
         FROM users u LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE u.name LIKE ? OR u.email LIKE ? OR u.postcode LIKE ?
         ORDER BY u.created_at DESC LIMIT 100'
    );
    $statement->execute(['%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
    $users = $statement->fetchAll();
} elseif ($view === 'charities') {
    $statement = db()->prepare(
        'SELECT o.*, COUNT(u.id) AS members,
                (SELECT COUNT(*) FROM collections c WHERE c.charity_id = o.id) AS collections
         FROM organizations o LEFT JOIN users u ON u.organization_id = o.id
         WHERE o.name LIKE ? OR o.postcode LIKE ?
         GROUP BY o.id
         ORDER BY FIELD(o.verification_status, "pending", "verified", "rejected"), o.created_at DESC'
    );
    $statement->execute(['%' . $search . '%', '%' . $search . '%']);
    $charities = $statement->fetchAll();
} elseif ($view === 'donations') {
    $statement = db()->prepare(
        'SELECT d.*, u.name AS donor_name, o.name AS organization_name,
                (SELECT COUNT(*) FROM donation_requests r WHERE r.donation_id = d.id AND r.status IN ("pending", "approved")) AS active_requests
         FROM donations d JOIN users u ON u.id = d.donor_id LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE d.title LIKE ? OR d.postcode LIKE ? OR u.name LIKE ?
         ORDER BY d.created_at DESC LIMIT 100'
    );
    $statement->execute(['%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
    $donations = $statement->fetchAll();
} elseif ($view === 'funding') {
    $statement = db()->prepare(
        'SELECT c.*, f.title AS campaign_title FROM funding_contributions c
         JOIN funding_campaigns f ON f.id = c.campaign_id
         WHERE c.contributor_name LIKE ? OR c.contributor_email LIKE ? OR c.reference LIKE ? OR f.title LIKE ?
         ORDER BY FIELD(c.status, "pending", "confirmed", "cancelled"), c.created_at DESC LIMIT 100'
    );
    $statement->execute(['%' . $search . '%', '%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
    $funding = $statement->fetchAll();
} elseif ($view === 'reviews') {
    $statement = db()->prepare(
        'SELECT r.*, u.name, u.role, u.status AS account_status, o.name AS organization_name
         FROM reviews r JOIN users u ON u.id = r.user_id
         LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE u.role <> "admin" AND (u.name LIKE ? OR r.review LIKE ?)
         ORDER BY FIELD(r.status, "pending", "approved", "rejected"), r.created_at DESC LIMIT 100'
    );
    $statement->execute(['%' . $search . '%', '%' . $search . '%']);
    $reviews = $statement->fetchAll();
} else {
    $statement = db()->prepare(
        'SELECT l.*, u.name AS user_name, u.role FROM activity_logs l
         LEFT JOIN users u ON u.id = l.user_id
         WHERE l.action LIKE ? OR l.details LIKE ?
         ORDER BY l.created_at DESC LIMIT 100'
    );
    $statement->execute(['%' . $search . '%', '%' . $search . '%']);
    $logs = $statement->fetchAll();
}

$counts = [
    'users' => (int) db()->query('SELECT COUNT(*) FROM users WHERE role <> "admin"')->fetchColumn(),
    'pending_charities' => (int) db()->query('SELECT COUNT(*) FROM organizations WHERE verification_status = "pending"')->fetchColumn(),
    'live_donations' => (int) db()->query('SELECT COUNT(*) FROM donations WHERE status IN ("available", "reserved") AND use_by > NOW()')->fetchColumn(),
    'collections' => (int) db()->query('SELECT COUNT(*) FROM collections')->fetchColumn(),
    'pending_reviews' => (int) db()->query('SELECT COUNT(*) FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.status = "pending" AND u.role <> "admin"')->fetchColumn(),
    'funding_raised' => (float) db()->query('SELECT COALESCE(SUM(amount), 0) FROM funding_contributions WHERE status = "confirmed"')->fetchColumn(),
    'funding_pending' => (int) db()->query('SELECT COUNT(*) FROM funding_contributions WHERE status = "pending"')->fetchColumn(),
];

$pageTitle = 'Administration';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-admin">
    <div class="container page-hero-grid"><div><p class="eyebrow">Platform administration</p><h1>Keep the community safe.</h1><p>Manage accounts, verify charities, monitor donations and review the activity trail.</p></div><a class="button button-light" href="<?= e(app_url('reports.php')) ?>"><?= icon('chart') ?> Community reports</a></div>
</section>
<div class="container section admin-container">
    <div class="admin-summary">
        <a href="<?= e(app_url('admin.php?view=users')) ?>"><?= icon('users') ?><strong><?= $counts['users'] ?></strong><span>community accounts</span></a>
        <a href="<?= e(app_url('admin.php?view=charities')) ?>"><?= icon('shield') ?><strong><?= $counts['pending_charities'] ?></strong><span>charities awaiting review</span></a>
        <a href="<?= e(app_url('admin.php?view=donations')) ?>"><?= icon('package') ?><strong><?= $counts['live_donations'] ?></strong><span>live donations</span></a>
        <a href="<?= e(app_url('admin.php?view=activity')) ?>"><?= icon('activity') ?><strong><?= $counts['collections'] ?></strong><span>completed collections</span></a>
        <a href="<?= e(app_url('admin.php?view=reviews')) ?>"><?= icon('star') ?><strong data-count-up="<?= $counts['pending_reviews'] ?>"><?= $counts['pending_reviews'] ?></strong><span>reviews awaiting approval</span></a>
        <a href="<?= e(app_url('admin.php?view=funding')) ?>"><?= icon('heart') ?><?= animated_number($counts['funding_raised'], 0, '', '£') ?><span>confirmed funding</span></a>
    </div>
    <div class="admin-toolbar">
        <nav class="tabs" aria-label="Administration sections">
            <a class="<?= $view === 'users' ? 'active' : '' ?>" href="<?= e(app_url('admin.php?view=users')) ?>"><?= icon('users') ?> Users</a>
            <a class="<?= $view === 'charities' ? 'active' : '' ?>" href="<?= e(app_url('admin.php?view=charities')) ?>"><?= icon('hand-heart') ?> Charities <?php if ($counts['pending_charities']): ?><span><?= $counts['pending_charities'] ?></span><?php endif; ?></a>
            <a class="<?= $view === 'donations' ? 'active' : '' ?>" href="<?= e(app_url('admin.php?view=donations')) ?>"><?= icon('package') ?> Donations</a>
            <a class="<?= $view === 'funding' ? 'active' : '' ?>" href="<?= e(app_url('admin.php?view=funding')) ?>"><?= icon('heart') ?> Funding <?php if ($counts['funding_pending']): ?><span><?= $counts['funding_pending'] ?></span><?php endif; ?></a>
            <a class="<?= $view === 'reviews' ? 'active' : '' ?>" href="<?= e(app_url('admin.php?view=reviews')) ?>"><?= icon('star') ?> Reviews <?php if ($counts['pending_reviews']): ?><span><?= $counts['pending_reviews'] ?></span><?php endif; ?></a>
            <a class="<?= $view === 'activity' ? 'active' : '' ?>" href="<?= e(app_url('admin.php?view=activity')) ?>"><?= icon('activity') ?> Activity</a>
        </nav>
        <form class="admin-search" method="get"><input type="hidden" name="view" value="<?= e($view) ?>"><?= icon('search') ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search this section"><button class="button button-secondary button-small" type="submit">Search</button></form>
    </div>
    <?php if ($view === 'users'): ?>
        <section class="panel admin-panel">
            <div class="panel-heading"><div><h2>Community accounts</h2><span><?= count($users) ?> account<?= count($users) === 1 ? '' : 's' ?> shown</span></div></div>
            <div class="table-wrap"><table><thead><tr><th>Member</th><th>Role</th><th>Organisation</th><th>Area</th><th>Joined</th><th>Status</th><th class="text-right">Access</th></tr></thead><tbody>
                <?php foreach ($users as $account): ?><tr><td><div class="table-person"><span class="avatar avatar-small avatar-soft"><?= e(initials($account['name'])) ?></span><div><strong><?= e($account['name']) ?></strong><small><?= e($account['email']) ?></small></div></div></td><td><span class="badge badge-neutral"><?= e(role_label($account['role'])) ?></span></td><td><?= e($account['organization_name'] ?: '—') ?><?php if ($account['verification_status']): ?><small><?= e(ucfirst($account['verification_status'])) ?></small><?php endif; ?></td><td><?= e($account['postcode'] ?: '—') ?></td><td><?= e(format_date($account['created_at'])) ?></td><td><?= status_badge($account['status']) ?></td><td class="text-right"><?php if ((int) $account['id'] !== (int) $user['id']): ?><form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="user_id" value="<?= (int) $account['id'] ?>"><button class="button button-small <?= $account['status'] === 'active' ? 'button-ghost button-danger-text' : 'button-secondary' ?>" type="submit"><?= $account['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button></form><?php else: ?><span class="muted">You</span><?php endif; ?></td></tr>
                <?php endforeach; ?>
            </tbody></table></div>
        </section>
    <?php elseif ($view === 'charities'): ?>
        <div class="admin-charity-grid">
            <?php foreach ($charities as $charity): ?>
                <article class="panel charity-review-card">
                    <div class="charity-review-heading"><span class="avatar avatar-large avatar-soft"><?= e(initials($charity['name'])) ?></span><div><h2><?= e($charity['name']) ?></h2><span><?= icon('map-pin') ?><?= e($charity['postcode']) ?> · <?= (int) $charity['members'] ?> account<?= (int) $charity['members'] === 1 ? '' : 's' ?></span></div><?= status_badge($charity['verification_status']) ?></div>
                    <p><?= e($charity['description']) ?></p>
                    <div class="charity-review-details"><span><?= icon('user') ?><strong><?= e($charity['contact_name']) ?></strong></span><span><?= icon('mail') ?><a href="mailto:<?= e($charity['email']) ?>"><?= e($charity['email']) ?></a></span><span><?= icon('phone') ?><?= e($charity['phone'] ?: 'No phone') ?></span><span><?= icon('clipboard') ?>Charity no. <?= e($charity['charity_number'] ?: 'Not supplied') ?></span><span><?= icon('package') ?><?= (int) $charity['collections'] ?> completed collections</span></div>
                    <?php if ($charity['verification_status'] !== 'verified'): ?>
                        <div class="charity-review-actions"><form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="verify_charity"><input type="hidden" name="organization_id" value="<?= (int) $charity['id'] ?>"><button class="button button-primary button-small" type="submit" name="verification_status" value="verified"><?= icon('check') ?> Verify organisation</button></form><?php if ($charity['verification_status'] !== 'rejected'): ?><form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="verify_charity"><input type="hidden" name="organization_id" value="<?= (int) $charity['id'] ?>"><button class="button button-ghost button-small button-danger-text" type="submit" name="verification_status" value="rejected">Reject</button></form><?php endif; ?></div>
                    <?php else: ?>
                        <div class="verified-note"><?= icon('shield') ?> Verified organisations can request food, coordinate collections and create donations.</div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?php if (!$charities): ?><div class="empty-state"><span class="empty-icon"><?= icon('hand-heart') ?></span><h3>No charities found</h3><p>Try a different search.</p></div><?php endif; ?>
        </div>
    <?php elseif ($view === 'donations'): ?>
        <section class="panel admin-panel"><div class="panel-heading"><div><h2>Donation oversight</h2><span><?= count($donations) ?> listings shown</span></div><a class="button button-primary button-small" href="<?= e(app_url('donate.php')) ?>"><?= icon('plus') ?> Add donation</a></div><div class="table-wrap"><table><thead><tr><th>Donation</th><th>Donor</th><th>Amount</th><th>Use by</th><th>Requests</th><th>Status</th><th class="text-right">Action</th></tr></thead><tbody>
            <?php foreach ($donations as $donation): ?><tr><td><strong><a href="<?= e(app_url('donation.php?id=' . (int) $donation['id'])) ?>"><?= e($donation['title']) ?></a></strong><small><?= e(category_label($donation['category'])) ?> · <?= e($donation['postcode']) ?></small></td><td><?= e($donation['organization_name'] ?: $donation['donor_name']) ?></td><td><?= e($donation['quantity']) ?> <?= e($donation['unit']) ?></td><td><?= e(format_date($donation['use_by'], true)) ?></td><td><?= (int) $donation['active_requests'] ?> active</td><td><?= status_badge($donation['status']) ?></td><td class="text-right"><?php if (in_array($donation['status'], ['available', 'reserved'], true)): ?><form method="post" action="<?= e(app_url('actions.php')) ?>" onsubmit="return confirm('Cancel this donation and close its active requests?');"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel_donation"><input type="hidden" name="donation_id" value="<?= (int) $donation['id'] ?>"><button class="button button-ghost button-small button-danger-text" type="submit">Cancel</button></form><?php else: ?><span class="muted">—</span><?php endif; ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div></section>
    <?php elseif ($view === 'funding'): ?>
        <section class="panel admin-panel">
            <div class="panel-heading"><div><h2>Community funding oversight</h2><span>Review pledges before they count towards campaign totals</span></div><span class="badge badge-info"><?= icon('shield') ?> No payment data stored</span></div>
            <div class="funding-admin-summary">
                <div><span>Confirmed funding</span><strong><?= e(format_money($counts['funding_raised'])) ?></strong></div>
                <div><span>Pledges awaiting review</span><strong><?= $counts['funding_pending'] ?></strong></div>
                <div><span>Open community funds</span><strong><?= (int) db()->query('SELECT COUNT(*) FROM funding_campaigns WHERE status = "active"')->fetchColumn() ?></strong></div>
            </div>
            <?php if ($funding): ?>
                <div class="table-wrap"><table><thead><tr><th>Supporter</th><th>Community fund</th><th>Amount</th><th>Message</th><th>Reference</th><th>Status</th><th class="text-right">Action</th></tr></thead><tbody>
                    <?php foreach ($funding as $contribution): ?><tr><td><strong><?= e($contribution['contributor_name']) ?></strong><small><?= e($contribution['contributor_email']) ?></small></td><td><strong><?= e($contribution['campaign_title']) ?></strong><small><?= e(format_date($contribution['created_at'])) ?></small></td><td><strong><?= e(format_money((float) $contribution['amount'])) ?></strong></td><td><?= e($contribution['message'] ?: '—') ?></td><td><code><?= e($contribution['reference']) ?></code></td><td><?= status_badge($contribution['status']) ?></td><td class="text-right"><div class="table-actions">
                        <form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="moderate_funding"><input type="hidden" name="contribution_id" value="<?= (int) $contribution['id'] ?>"><button class="button button-primary button-small" type="submit" name="decision" value="confirmed" <?= $contribution['status'] === 'confirmed' ? 'disabled' : '' ?>><?= icon('check') ?> Confirm</button></form>
                        <form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="moderate_funding"><input type="hidden" name="contribution_id" value="<?= (int) $contribution['id'] ?>"><button class="button button-ghost button-small" type="submit" name="decision" value="pending" <?= $contribution['status'] === 'pending' ? 'disabled' : '' ?>>Pending</button></form>
                        <form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="moderate_funding"><input type="hidden" name="contribution_id" value="<?= (int) $contribution['id'] ?>"><button class="button button-ghost button-small button-danger-text" type="submit" name="decision" value="cancelled" <?= $contribution['status'] === 'cancelled' ? 'disabled' : '' ?>>Cancel</button></form>
                    </div></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            <?php else: ?>
                <div class="empty-state"><span class="empty-icon"><?= icon('heart') ?></span><h3>No contributions found</h3><p>New community pledges will appear here for review.</p></div>
            <?php endif; ?>
        </section>
    <?php elseif ($view === 'reviews'): ?>
        <section class="panel admin-panel">
            <div class="panel-heading"><div><h2>Community review moderation</h2><span>Only approved donor, recipient and charity reviews appear publicly</span></div><span class="badge badge-warning"><?= icon('shield') ?> Admin reviews excluded</span></div>
            <?php if ($reviews): ?>
                <div class="moderation-grid">
                    <?php foreach ($reviews as $review): ?>
                        <article class="moderation-card">
                            <div class="moderation-card-heading"><span class="avatar avatar-soft"><?= e(initials($review['name'])) ?></span><div><strong><?= e($review['name']) ?></strong><span><?= e(role_label($review['role'])) ?><?= $review['organization_name'] ? ' · ' . e($review['organization_name']) : '' ?></span></div><?= status_badge($review['status']) ?></div>
                            <div class="moderation-rating"><?= review_stars((int) $review['rating']) ?><span><?= (int) $review['rating'] ?> / 5</span></div>
                            <p class="moderation-text"><?= nl2br(e($review['review'])) ?></p>
                            <div class="moderation-footer"><span>Submitted <?= e(format_date($review['created_at'])) ?> · Account <?= e($review['account_status']) ?></span><div class="moderation-actions">
                                <form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="moderate_review"><input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>"><button class="button button-primary button-small" type="submit" name="decision" value="approved" <?= $review['status'] === 'approved' ? 'disabled' : '' ?>><?= icon('check') ?> Approve</button></form>
                                <form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="moderate_review"><input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>"><button class="button button-ghost button-small button-danger-text" type="submit" name="decision" value="rejected" <?= $review['status'] === 'rejected' ? 'disabled' : '' ?>><?= icon('close') ?> Reject</button></form>
                            </div></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state"><span class="empty-icon"><?= icon('star') ?></span><h3>No reviews found</h3><p>New donor, recipient and charity reviews will appear here for moderation.</p></div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <section class="panel admin-panel"><div class="panel-heading"><div><h2>Activity trail</h2><span>Latest 100 recorded events</span></div></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>User</th><th>Action</th><th>Details</th></tr></thead><tbody><?php foreach ($logs as $log): ?><tr><td><?= e(format_date($log['created_at'], true)) ?></td><td><?= e($log['user_name'] ?: 'System') ?><?php if ($log['role']): ?><small><?= e(role_label($log['role'])) ?></small><?php endif; ?></td><td><span class="badge badge-neutral"><?= e(str_replace('_', ' ', $log['action'])) ?></span></td><td><?= e($log['details']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
