<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();
$user = require_login();
$role = $user['role'];
$status = (string) ($_GET['status'] ?? '');
$allowedStatuses = ['pending', 'approved', 'collected', 'rejected', 'cancelled'];

$baseSelect = 'SELECT r.*, d.title, d.category, d.donor_id, d.use_by, d.pickup_start, d.pickup_end, d.address, d.postcode,
               recipient.name AS recipient_name, recipient.organization_id AS recipient_organization_id,
               recipient_org.name AS recipient_organization,
               donor.name AS donor_name, donor_org.name AS donor_organization
               FROM donation_requests r
               JOIN donations d ON d.id = r.donation_id
               JOIN users recipient ON recipient.id = r.recipient_id
               LEFT JOIN organizations recipient_org ON recipient_org.id = recipient.organization_id
               JOIN users donor ON donor.id = d.donor_id
               LEFT JOIN organizations donor_org ON donor_org.id = donor.organization_id';
$where = '';
$params = [];
if ($role === 'donor') {
    $where = ' WHERE d.donor_id = ?';
    $params[] = (int) $user['id'];
} elseif ($role === 'recipient' || $role === 'charity') {
    $where = ' WHERE r.recipient_id = ?';
    $params[] = (int) $user['id'];
}
if (in_array($status, $allowedStatuses, true)) {
    $where .= ($where === '' ? ' WHERE ' : ' AND ') . 'r.status = ?';
    $params[] = $status;
}
$statement = db()->prepare($baseSelect . $where . ' ORDER BY r.requested_at DESC LIMIT 100');
$statement->execute($params);
$requests = $statement->fetchAll();

$countStatement = db()->prepare('SELECT r.status, COUNT(*) AS total FROM donation_requests r JOIN donations d ON d.id = r.donation_id ' . ($role === 'donor' ? 'WHERE d.donor_id = ?' : ($role === 'admin' ? '' : 'WHERE r.recipient_id = ?')) . ' GROUP BY r.status');
$countStatement->execute($role === 'admin' ? [] : [(int) $user['id']]);
$counts = ['pending' => 0, 'approved' => 0, 'collected' => 0, 'rejected' => 0, 'cancelled' => 0];
foreach ($countStatement->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['total'];
}

$pageTitle = $role === 'donor' ? 'Manage requests' : ($role === 'admin' ? 'All requests' : 'My requests');
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-compact">
    <div class="container page-hero-grid"><div><p class="eyebrow">Keep the bridge moving</p><h1><?= e($pageTitle) ?></h1><p><?= $role === 'donor' ? 'Review who would like your food and confirm completed collections.' : ($role === 'admin' ? 'Monitor and support donation requests across the community.' : 'Follow your requests from pending to safely collected.') ?></p></div><div class="request-summary"><span><strong><?= $counts['pending'] ?></strong> pending</span><span><strong><?= $counts['approved'] ?></strong> approved</span><span><strong><?= $counts['collected'] ?></strong> collected</span></div></div>
</section>
<section class="container section requests-section">
    <div class="tabs" role="navigation" aria-label="Filter requests">
        <a href="<?= e(app_url('requests.php')) ?>" class="<?= $status === '' ? 'active' : '' ?>">All <span><?= array_sum($counts) ?></span></a>
        <?php foreach (['pending', 'approved', 'collected', 'rejected', 'cancelled'] as $value): ?><a href="<?= e(app_url('requests.php?status=' . $value)) ?>" class="<?= $status === $value ? 'active' : '' ?>"><?= ucfirst($value) ?> <span><?= $counts[$value] ?></span></a><?php endforeach; ?>
    </div>
    <?php if ($requests): ?>
        <div class="request-list">
            <?php foreach ($requests as $request): ?>
                <article class="request-card">
                    <div class="request-card-heading">
                        <span class="food-category food-category-<?= e($request['category']) ?>"><?= icon(category_icon($request['category'])) ?><?= e(category_label($request['category'])) ?></span>
                        <div><h2><a href="<?= e(app_url('donation.php?id=' . (int) $request['donation_id'])) ?>"><?= e($request['title']) ?></a></h2><span>Request #<?= (int) $request['id'] ?> · <?= e(format_date($request['requested_at'], true)) ?></span></div>
                        <?= status_badge($request['status']) ?>
                    </div>
                    <div class="request-card-body">
                        <div class="request-party"><span class="avatar avatar-soft"><?= e(initials($request['recipient_name'])) ?></span><div><small><?= in_array($role, ['donor', 'admin'], true) ? 'Requested by' : 'Shared by' ?></small><strong><?= in_array($role, ['donor', 'admin'], true) ? e($request['recipient_organization'] ?: $request['recipient_name']) : e($request['donor_organization'] ?: $request['donor_name']) ?></strong><span><?= e($request['postcode']) ?> · <?= e(rtrim(rtrim(number_format((float) $request['quantity'], 2), '0'), '.')) ?> requested</span></div></div>
                        <div class="request-facts"><span><?= icon('clock') ?> Collect <?= e(format_date($request['pickup_start'], true)) ?> – <?= e(date('H:i', strtotime($request['pickup_end']))) ?></span><span><?= icon('calendar') ?> Use by <?= e(format_date($request['use_by'], true)) ?></span><span><?= icon('map-pin') ?> <?= e(in_array($request['status'], ['approved', 'collected'], true) || $role === 'donor' || $role === 'admin' ? $request['address'] : 'Address shared after approval') ?></span></div>
                        <?php if ($request['message']): ?><p class="request-message">“<?= e($request['message']) ?>”</p><?php endif; ?>
                    </div>
                    <?php if (in_array($request['status'], ['pending', 'approved'], true)): ?>
                        <div class="request-actions">
                            <?php if ($role === 'donor' || $role === 'admin'): ?>
                                <?php if ($request['status'] === 'pending'): ?>
                                    <form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="respond_request"><input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>"><button class="button button-primary button-small" name="decision" value="approve"><?= icon('check') ?> Approve</button><button class="button button-ghost button-small button-danger-text" name="decision" value="reject">Decline</button></form>
                                <?php else: ?>
                                    <form method="post" action="<?= e(app_url('actions.php')) ?>" class="complete-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="collect_donation"><input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>"><input type="text" name="notes" maxlength="255" placeholder="Collection note (optional)"><button class="button button-primary button-small" type="submit"><?= icon('hand-heart') ?> Mark collected</button></form>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="request-pending-note"><?= icon('info') ?><?= $request['status'] === 'pending' ? 'Waiting for the donor to review your request.' : 'Collection approved. Please arrive within the pickup window.' ?></span>
                                <form method="post" action="<?= e(app_url('actions.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="cancel_request"><input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>"><button class="button button-ghost button-small button-danger-text" type="submit">Cancel request</button></form>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-icon"><?= icon('clipboard') ?></span><h3>No requests in this view</h3><p>Try another status filter or browse available donations.</p><a class="button button-primary" href="<?= e(app_url($role === 'donor' ? 'donate.php' : 'listings.php')) ?>"><?= $role === 'donor' ? 'Create a donation' : 'Find food' ?></a></div>
    <?php endif; ?>
    <?php if ($role === 'donor'): ?>
        <section class="panel cancel-listings-panel"><div><h2>Need to close a listing?</h2><p>If the food is no longer available, cancel it from the listing page so recipients are not left waiting.</p></div><a class="button button-secondary" href="<?= e(app_url('listings.php')) ?>">View public listings</a></section>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
