<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(app_url('dashboard.php'));
}

$action = (string) ($_POST['action'] ?? '');
$user = $action === 'support_funding' ? current_user() : require_login();
verify_csrf();
sync_expired_donations();

$target = app_url('dashboard.php');

try {
    switch ($action) {
        case 'support_funding':
            $target = app_url('support.php?submitted=1#support-form');
            if (trim((string) ($_POST['website'] ?? '')) !== '') {
                flash('error', 'Your contribution could not be submitted. Please try again.');
                break;
            }
            $campaignId = (int) ($_POST['campaign_id'] ?? 0);
            $campaign = db()->prepare('SELECT id, title FROM funding_campaigns WHERE id = ? AND status = "active" LIMIT 1');
            $campaign->execute([$campaignId]);
            $campaign = $campaign->fetch();
            if (!$campaign) {
                flash('error', 'Choose an active community fund.');
                break;
            }
            $name = trim((string) ($_POST['contributor_name'] ?? ''));
            $email = trim((string) ($_POST['contributor_email'] ?? ''));
            $amountInput = trim((string) ($_POST['amount'] ?? ''));
            $message = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 500);
            if ($user !== null) {
                $name = $name !== '' ? $name : $user['name'];
                $email = $email !== '' ? $email : $user['email'];
            }
            if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Enter your name and a valid email address.');
                break;
            }
            if (!preg_match('/^\d{1,4}(?:\.\d{1,2})?$/', $amountInput)) {
                flash('error', 'Enter a contribution between £1 and £10,000.');
                break;
            }
            $amount = (float) $amountInput;
            if ($amount < 1 || $amount > 10000) {
                flash('error', 'Enter a contribution between £1 and £10,000.');
                break;
            }
            if (($_POST['consent'] ?? '') !== '1') {
                flash('error', 'Please confirm that you understand this preview records a pledge and does not take payment.');
                break;
            }
            $reference = 'NL-' . strtoupper(bin2hex(random_bytes(8)));
            $statement = db()->prepare(
                'INSERT INTO funding_contributions (campaign_id, user_id, contributor_name, contributor_email, amount, message, reference)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $campaignId,
                $user !== null ? (int) $user['id'] : null,
                $name,
                $email,
                $amount,
                $message ?: null,
                $reference,
            ]);
            $_SESSION['support_reference'] = $reference;
            log_activity($user !== null ? (int) $user['id'] : null, 'FUNDING_PLEDGED', 'Pledged ' . format_money($amount) . ' to ' . $campaign['title'] . '.');
            flash('success', 'Your pledge has been recorded. No payment has been taken in this preview.');
            break;

        case 'request_donation':
            $target = app_url('donation.php?id=' . (int) ($_POST['donation_id'] ?? 0));
            if (!in_array($user['role'], ['recipient', 'charity'], true)) {
                flash('error', 'Only recipients and verified charities can request food.');
                break;
            }
            if ($user['role'] === 'charity' && $user['verification_status'] !== 'verified') {
                flash('error', 'Your organisation must be verified before requesting food.');
                break;
            }

            $donationId = (int) ($_POST['donation_id'] ?? 0);
            $quantity = (float) ($_POST['quantity'] ?? 0);
            $statement = db()->prepare('SELECT * FROM donations WHERE id = ? LIMIT 1');
            $statement->execute([$donationId]);
            $donation = $statement->fetch();

            if (!$donation || $donation['status'] !== 'available' || strtotime($donation['use_by']) <= time()) {
                flash('error', 'This food is no longer available. Please choose another listing.');
                break;
            }
            if ($quantity <= 0 || $quantity > (float) $donation['quantity']) {
                flash('error', 'Enter a quantity between 0 and the amount available.');
                break;
            }

            $activeRequest = db()->prepare('SELECT id FROM donation_requests WHERE donation_id = ? AND status IN ("pending", "approved") LIMIT 1');
            $activeRequest->execute([$donationId]);
            if ($activeRequest->fetch()) {
                flash('info', 'Another request is already being processed for this donation.');
                break;
            }

            $request = db()->prepare('INSERT INTO donation_requests (donation_id, recipient_id, quantity, message) VALUES (?, ?, ?, ?)');
            $request->execute([$donationId, (int) $user['id'], $quantity, mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 500) ?: null]);
            log_activity((int) $user['id'], 'FOOD_REQUESTED', 'Requested donation #' . $donationId . ': ' . $donation['title']);
            flash('success', 'Your request has been sent. The donor will review it shortly.');
            break;

        case 'toggle_save':
            $target = app_url('saved.php');
            $donationId = (int) ($_POST['donation_id'] ?? 0);
            $donation = db()->prepare('SELECT id, title FROM donations WHERE id = ? LIMIT 1');
            $donation->execute([$donationId]);
            $donation = $donation->fetch();
            if (!$donation) {
                flash('error', 'This donation could not be found.');
                break;
            }

            $saved = db()->prepare('SELECT donation_id FROM saved_donations WHERE user_id = ? AND donation_id = ? LIMIT 1');
            $saved->execute([(int) $user['id'], $donationId]);
            if ($saved->fetch()) {
                $remove = db()->prepare('DELETE FROM saved_donations WHERE user_id = ? AND donation_id = ?');
                $remove->execute([(int) $user['id'], $donationId]);
                flash('success', 'Donation removed from your saved food.');
            } else {
                $insert = db()->prepare('INSERT INTO saved_donations (user_id, donation_id) VALUES (?, ?)');
                $insert->execute([(int) $user['id'], $donationId]);
                flash('success', 'Donation saved. Find it anytime in your saved food.');
            }
            break;

        case 'respond_request':
            $target = app_url('requests.php');
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $decision = (string) ($_POST['decision'] ?? '');
            $statement = db()->prepare(
                'SELECT r.*, d.donor_id, d.title, d.status AS donation_status
                 FROM donation_requests r JOIN donations d ON d.id = r.donation_id
                 WHERE r.id = ? LIMIT 1'
            );
            $statement->execute([$requestId]);
            $request = $statement->fetch();

            if (!$request || ($user['role'] !== 'admin' && (int) $request['donor_id'] !== (int) $user['id'])) {
                flash('error', 'You cannot manage this request.');
                break;
            }
            if ($request['status'] !== 'pending') {
                flash('info', 'This request has already been updated.');
                break;
            }
            if (!in_array($decision, ['approve', 'reject'], true)) {
                flash('error', 'Choose a valid decision.');
                break;
            }

            db()->beginTransaction();
            if ($decision === 'approve') {
                if ($request['donation_status'] !== 'available') {
                    db()->rollBack();
                    flash('error', 'This donation is no longer available.');
                    break;
                }
                $rejectOthers = db()->prepare('UPDATE donation_requests SET status = "rejected", decided_at = NOW() WHERE donation_id = ? AND id <> ? AND status = "pending"');
                $rejectOthers->execute([(int) $request['donation_id'], $requestId]);
                $updateRequest = db()->prepare('UPDATE donation_requests SET status = "approved", decided_at = NOW() WHERE id = ?');
                $updateRequest->execute([$requestId]);
                db()->exec('UPDATE donations SET status = "reserved" WHERE id = ' . (int) $request['donation_id']);
                $message = 'Request approved. Arrange collection within the pickup window.';
            } else {
                $updateRequest = db()->prepare('UPDATE donation_requests SET status = "rejected", decided_at = NOW() WHERE id = ?');
                $updateRequest->execute([$requestId]);
                $remaining = db()->prepare('SELECT id FROM donation_requests WHERE donation_id = ? AND status IN ("pending", "approved") LIMIT 1');
                $remaining->execute([(int) $request['donation_id']]);
                if (!$remaining->fetch()) {
                    db()->exec('UPDATE donations SET status = "available" WHERE id = ' . (int) $request['donation_id']);
                }
                $message = 'Request declined. The donation remains available for others.';
            }
            log_activity((int) $user['id'], 'REQUEST_' . strtoupper($decision) . 'D', 'Request #' . $requestId . ' for ' . $request['title']);
            db()->commit();
            flash('success', $message);
            break;

        case 'cancel_request':
            $target = app_url('requests.php');
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $statement = db()->prepare('SELECT * FROM donation_requests WHERE id = ? LIMIT 1');
            $statement->execute([$requestId]);
            $request = $statement->fetch();
            if (!$request || ($user['role'] !== 'admin' && (int) $request['recipient_id'] !== (int) $user['id'])) {
                flash('error', 'You cannot cancel this request.');
                break;
            }
            if (!in_array($request['status'], ['pending', 'approved'], true)) {
                flash('info', 'This request can no longer be cancelled.');
                break;
            }

            db()->beginTransaction();
            $update = db()->prepare('UPDATE donation_requests SET status = "cancelled", decided_at = NOW() WHERE id = ?');
            $update->execute([$requestId]);
            if ($request['status'] === 'approved') {
                $otherApproved = db()->prepare('SELECT id FROM donation_requests WHERE donation_id = ? AND status = "approved" AND id <> ? LIMIT 1');
                $otherApproved->execute([(int) $request['donation_id'], $requestId]);
                if (!$otherApproved->fetch()) {
                    db()->exec('UPDATE donations SET status = "available" WHERE id = ' . (int) $request['donation_id'] . ' AND status = "reserved"');
                }
            }
            db()->commit();
            flash('success', 'Your request has been cancelled.');
            break;

        case 'collect_donation':
            $target = app_url('requests.php');
            $requestId = (int) ($_POST['request_id'] ?? 0);
            $statement = db()->prepare(
                'SELECT r.*, d.donor_id, d.title, d.status AS donation_status, d.servings, d.weight_kg, d.use_by, u.organization_id AS recipient_organization_id
                 FROM donation_requests r
                 JOIN donations d ON d.id = r.donation_id
                 JOIN users u ON u.id = r.recipient_id
                 WHERE r.id = ? LIMIT 1'
            );
            $statement->execute([$requestId]);
            $request = $statement->fetch();

            if (!$request || ($user['role'] !== 'admin' && (int) $request['donor_id'] !== (int) $user['id'])) {
                flash('error', 'You cannot complete this collection.');
                break;
            }
            if ($request['status'] !== 'approved' || $request['donation_status'] !== 'reserved') {
                flash('info', 'This collection is not ready to complete.');
                break;
            }
            if (strtotime($request['use_by']) <= time()) {
                flash('error', 'The use-by time has passed. The donation has expired.');
                sync_expired_donations();
                break;
            }

            $points = reward_points_for_servings((int) $request['servings']);
            db()->beginTransaction();
            $collection = db()->prepare(
                'INSERT INTO collections (request_id, donation_id, recipient_id, collector_id, charity_id, servings_shared, weight_kg, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $collection->execute([
                $requestId,
                (int) $request['donation_id'],
                (int) $request['recipient_id'],
                (int) $user['id'],
                $request['recipient_organization_id'],
                (int) $request['servings'],
                (float) $request['weight_kg'],
                mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 255) ?: null,
            ]);
            $completeRequest = db()->prepare('UPDATE donation_requests SET status = "collected", decided_at = NOW() WHERE id = ?');
            $completeRequest->execute([$requestId]);
            db()->exec('UPDATE donations SET status = "collected" WHERE id = ' . (int) $request['donation_id']);
            $pointsUpdate = db()->prepare('UPDATE users SET reward_points = reward_points + ? WHERE id = ?');
            $pointsUpdate->execute([$points, (int) $request['donor_id']]);
            $reward = db()->prepare('INSERT INTO reward_transactions (user_id, donation_id, points, reason) VALUES (?, ?, ?, ?)');
            $reward->execute([(int) $request['donor_id'], (int) $request['donation_id'], $points, 'Completed donation: ' . $request['servings'] . ' servings shared']);
            log_activity((int) $user['id'], 'DONATION_COLLECTED', 'Completed donation #' . $request['donation_id'] . ': ' . $request['title']);
            db()->commit();
            flash('success', 'Collection completed. ' . $points . ' reward points were added to the donor account.');
            break;

        case 'cancel_donation':
            $target = app_url('requests.php');
            $donationId = (int) ($_POST['donation_id'] ?? 0);
            $statement = db()->prepare('SELECT * FROM donations WHERE id = ? LIMIT 1');
            $statement->execute([$donationId]);
            $donation = $statement->fetch();
            if (!$donation || ($user['role'] !== 'admin' && (int) $donation['donor_id'] !== (int) $user['id'])) {
                flash('error', 'You cannot cancel this donation.');
                break;
            }
            if (!in_array($donation['status'], ['available', 'reserved'], true)) {
                flash('info', 'This donation can no longer be cancelled.');
                break;
            }
            db()->beginTransaction();
            $requests = db()->prepare('UPDATE donation_requests SET status = "rejected", decided_at = NOW() WHERE donation_id = ? AND status IN ("pending", "approved")');
            $requests->execute([$donationId]);
            db()->exec('UPDATE donations SET status = "cancelled" WHERE id = ' . $donationId);
            log_activity((int) $user['id'], 'DONATION_CANCELLED', 'Cancelled donation #' . $donationId);
            db()->commit();
            flash('success', 'Donation cancelled and active requests were closed.');
            break;

        case 'verify_charity':
            $target = app_url('admin.php?view=charities');
            if ($user['role'] !== 'admin') {
                flash('error', 'Only administrators can verify charities.');
                break;
            }
            $organizationId = (int) ($_POST['organization_id'] ?? 0);
            $status = (string) ($_POST['verification_status'] ?? '');
            if (!in_array($status, ['verified', 'rejected'], true)) {
                flash('error', 'Choose a valid verification status.');
                break;
            }
            $organization = db()->prepare('SELECT name FROM organizations WHERE id = ? LIMIT 1');
            $organization->execute([$organizationId]);
            $name = $organization->fetchColumn();
            if (!$name) {
                flash('error', 'Organisation not found.');
                break;
            }
            $update = db()->prepare('UPDATE organizations SET verification_status = ? WHERE id = ?');
            $update->execute([$status, $organizationId]);
            log_activity((int) $user['id'], 'CHARITY_' . strtoupper($status), $name . ' marked as ' . $status . '.');
            flash('success', $name . ' was marked as ' . $status . '.');
            break;

        case 'toggle_user':
            $target = app_url('admin.php?view=users');
            if ($user['role'] !== 'admin') {
                flash('error', 'Only administrators can change account access.');
                break;
            }
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId === (int) $user['id']) {
                flash('error', 'You cannot suspend your own administrator account.');
                break;
            }
            $account = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $account->execute([$userId]);
            $account = $account->fetch();
            if (!$account) {
                flash('error', 'Account not found.');
                break;
            }
            $status = $account['status'] === 'active' ? 'suspended' : 'active';
            db()->beginTransaction();
            $update = db()->prepare('UPDATE users SET status = ? WHERE id = ?');
            $update->execute([$status, $userId]);
            if ($status === 'suspended') {
                $cancelDonations = db()->prepare('UPDATE donations SET status = "cancelled" WHERE donor_id = ? AND status IN ("available", "reserved")');
                $cancelDonations->execute([$userId]);
                $closeRequests = db()->prepare('UPDATE donation_requests SET status = "rejected", decided_at = NOW() WHERE recipient_id = ? AND status IN ("pending", "approved")');
                $closeRequests->execute([$userId]);
            }
            log_activity((int) $user['id'], 'ACCOUNT_' . strtoupper($status), $account['name'] . ' was ' . $status . '.');
            db()->commit();
            flash('success', $account['name'] . ' is now ' . $status . '.');
            break;

        case 'save_profile':
            $target = app_url('dashboard.php');
            $name = trim((string) ($_POST['name'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $address = trim((string) ($_POST['address'] ?? ''));
            $postcode = strtoupper(trim((string) ($_POST['postcode'] ?? '')));
            if ($name === '' || $address === '' || $postcode === '') {
                flash('error', 'Name, address and postcode are required.');
                break;
            }
            $update = db()->prepare('UPDATE users SET name = ?, phone = ?, address = ?, postcode = ? WHERE id = ?');
            $update->execute([$name, $phone ?: null, $address, $postcode, (int) $user['id']]);
            flash('success', 'Your profile has been updated.');
            break;

        case 'update_organization':
            $target = app_url('dashboard.php');
            if ($user['role'] !== 'charity' || empty($user['organization_id'])) {
                flash('error', 'Only charity accounts can update organisation details.');
                break;
            }
            $name = trim((string) ($_POST['organization_name'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $address = trim((string) ($_POST['address'] ?? ''));
            $postcode = strtoupper(trim((string) ($_POST['postcode'] ?? '')));
            $description = trim((string) ($_POST['description'] ?? ''));
            if ($name === '' || $address === '' || $postcode === '' || $description === '') {
                flash('error', 'Complete the organisation name, address, postcode and description.');
                break;
            }
            $update = db()->prepare('UPDATE organizations SET name = ?, phone = ?, address = ?, postcode = ?, description = ? WHERE id = ?');
            $update->execute([$name, $phone ?: null, $address, $postcode, $description, (int) $user['organization_id']]);
            flash('success', 'Organisation details updated.');
            break;

        case 'submit_review':
            $target = app_url('dashboard.php#community-review');
            if ($user['role'] === 'admin') {
                flash('error', 'Administrator accounts cannot publish community reviews.');
                break;
            }
            $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
            $review = trim((string) ($_POST['review'] ?? ''));
            $length = mb_strlen($review);
            if ($rating === false || $length < 20 || $length > 600) {
                flash('error', 'Choose a rating and write between 20 and 600 characters.');
                break;
            }
            if (($_POST['consent'] ?? '') !== '1') {
                flash('error', 'Please confirm that you are happy for your review to be displayed after approval.');
                break;
            }
            $statement = db()->prepare(
                'INSERT INTO reviews (user_id, rating, review, status) VALUES (?, ?, ?, "pending")
                 ON DUPLICATE KEY UPDATE rating = VALUES(rating), review = VALUES(review), status = "pending"'
            );
            $statement->execute([(int) $user['id'], $rating, $review]);
            log_activity((int) $user['id'], 'REVIEW_SUBMITTED', 'Submitted a community review for moderation.');
            flash('success', 'Thank you. Your review has been sent for approval before it appears publicly.');
            break;

        case 'moderate_review':
            $target = app_url('admin.php?view=reviews');
            if ($user['role'] !== 'admin') {
                flash('error', 'Only administrators can moderate reviews.');
                break;
            }
            $reviewId = (int) ($_POST['review_id'] ?? 0);
            $decision = (string) ($_POST['decision'] ?? '');
            if (!in_array($decision, ['approved', 'rejected'], true)) {
                flash('error', 'Choose a valid moderation decision.');
                break;
            }
            $statement = db()->prepare(
                'SELECT r.*, u.name, u.role FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.id = ? LIMIT 1'
            );
            $statement->execute([$reviewId]);
            $review = $statement->fetch();
            if (!$review || $review['role'] === 'admin') {
                flash('error', 'Only reviews from donors, recipients and charities can be moderated.');
                break;
            }
            $update = db()->prepare('UPDATE reviews SET status = ? WHERE id = ?');
            $update->execute([$decision, $reviewId]);
            log_activity((int) $user['id'], 'REVIEW_' . strtoupper($decision), $review['name'] . '\'s review was ' . $decision . '.');
            flash('success', 'The review was marked as ' . $decision . '.');
            break;

        case 'moderate_funding':
            $target = app_url('admin.php?view=funding');
            if ($user['role'] !== 'admin') {
                flash('error', 'Only administrators can manage funding contributions.');
                break;
            }
            $contributionId = (int) ($_POST['contribution_id'] ?? 0);
            $decision = (string) ($_POST['decision'] ?? '');
            if (!in_array($decision, ['pending', 'confirmed', 'cancelled'], true)) {
                flash('error', 'Choose a valid contribution status.');
                break;
            }
            $statement = db()->prepare('SELECT * FROM funding_contributions WHERE id = ? LIMIT 1');
            $statement->execute([$contributionId]);
            $contribution = $statement->fetch();
            if (!$contribution) {
                flash('error', 'Contribution not found.');
                break;
            }
            $update = db()->prepare('UPDATE funding_contributions SET status = ? WHERE id = ?');
            $update->execute([$decision, $contributionId]);
            log_activity((int) $user['id'], 'FUNDING_' . strtoupper($decision), $contribution['contributor_name'] . '\'s contribution ' . $contribution['reference'] . ' was ' . $decision . '.');
            flash('success', 'The contribution was marked as ' . $decision . '.');
            break;

        case 'wellness_checkin':
            $target = app_url('wellness.php');
            if ($user['role'] !== 'recipient') {
                flash('error', 'Only recipient accounts can submit personal wellness check-ins.');
                break;
            }
            $date = (string) ($_POST['checkin_date'] ?? '');
            $foodAccess = (string) ($_POST['food_access'] ?? '');
            $meals = (int) ($_POST['meals_accessed'] ?? 0);
            $notes = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 500);
            $dateTimestamp = strtotime($date);
            if (!$dateTimestamp || $date > date('Y-m-d') || $date < date('Y-m-d', strtotime('-365 days'))) {
                flash('error', 'Choose a valid check-in date within the past year.');
                break;
            }
            if (!in_array($foodAccess, ['low', 'steady', 'good'], true) || $meals < 0 || $meals > 10) {
                flash('error', 'Choose a food access level and enter between 0 and 10 meals.');
                break;
            }
            $checkin = db()->prepare(
                'INSERT INTO wellness_checkins (user_id, checkin_date, food_access, meals_accessed, notes)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE food_access = VALUES(food_access), meals_accessed = VALUES(meals_accessed), notes = VALUES(notes)'
            );
            $checkin->execute([(int) $user['id'], $date, $foodAccess, $meals, $notes ?: null]);
            flash('success', 'Wellness check-in saved. Thank you for helping us understand community needs.');
            break;

        default:
            flash('error', 'Unknown action.');
    }
} catch (Throwable $exception) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    flash('error', 'That action could not be completed. Please try again.');
}

redirect($target);
