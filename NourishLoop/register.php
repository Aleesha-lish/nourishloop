<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();

if (current_user() !== null) {
    redirect(app_url('dashboard.php'));
}

$errors = [];
$form = [
    'role' => 'recipient',
    'name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
    'postcode' => '',
    'organization_name' => '',
    'charity_number' => '',
    'organization_description' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $key => $default) {
        $form[$key] = trim((string) ($_POST[$key] ?? $default));
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!in_array($form['role'], ['donor', 'recipient', 'charity'], true)) {
        $errors[] = 'Choose a valid account type.';
    }
    if ($form['name'] === '' || $form['email'] === '' || $form['address'] === '' || $form['postcode'] === '') {
        $errors[] = 'Complete your name, email, address and postcode.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Use at least 8 characters, including a letter and a number.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'The passwords do not match.';
    }
    if ($form['role'] === 'charity' && ($form['organization_name'] === '' || $form['organization_description'] === '')) {
        $errors[] = 'Add your organisation name and a short description.';
    }

    $existing = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $existing->execute([$form['email']]);
    if ($existing->fetch()) {
        $errors[] = 'An account already exists for this email address.';
    }

    if ($errors === []) {
        try {
            db()->beginTransaction();
            $organizationId = null;
            if ($form['role'] === 'charity') {
                $organization = db()->prepare(
                    'INSERT INTO organizations (name, charity_number, contact_name, email, phone, address, postcode, description)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $organization->execute([
                    $form['organization_name'],
                    $form['charity_number'] ?: null,
                    $form['name'],
                    $form['email'],
                    $form['phone'] ?: null,
                    $form['address'],
                    strtoupper($form['postcode']),
                    $form['organization_description'],
                ]);
                $organizationId = (int) db()->lastInsertId();
            }

            $statement = db()->prepare(
                'INSERT INTO users (organization_id, name, email, password, role, phone, address, postcode)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $organizationId,
                $form['name'],
                $form['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $form['role'],
                $form['phone'] ?: null,
                $form['address'],
                strtoupper($form['postcode']),
            ]);
            $userId = (int) db()->lastInsertId();
            log_activity($userId, 'ACCOUNT_CREATED', role_label($form['role']) . ' account registered.');
            db()->commit();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            flash('success', $form['role'] === 'charity'
                ? 'Your charity account is ready. An administrator will verify your organisation before you can request food.'
                : 'Welcome to NourishLoop. Your account is ready.');
            redirect(app_url('dashboard.php'));
        } catch (Throwable $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $errors[] = 'We could not create your account. Please try again.';
        }
    }
}

$pageTitle = 'Join NourishLoop';
require __DIR__ . '/includes/header.php';
?>
<section class="container section register-section">
    <div class="page-heading page-heading-centered">
        <p class="eyebrow">Join the local food movement</p>
        <h1>Create your NourishLoop account</h1>
        <p>Whether you have food to share or need a little support, there is a place for you here.</p>
    </div>
    <?php if ($errors): ?>
        <div class="alert alert-error register-errors"><?= icon('alert') ?><div><strong>Please check the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
    <?php endif; ?>
    <form method="post" class="register-card form-stack" id="registration-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <fieldset class="role-picker">
            <legend>I am joining as</legend>
            <div class="role-options">
                <label class="role-option"><input type="radio" name="role" value="recipient" <?= $form['role'] === 'recipient' ? 'checked' : '' ?>><span class="role-option-icon"><?= icon('users') ?></span><strong>Food recipient</strong><small>Find and request local food</small><span class="radio-check"><?= icon('check') ?></span></label>
                <label class="role-option"><input type="radio" name="role" value="donor" <?= $form['role'] === 'donor' ? 'checked' : '' ?>><span class="role-option-icon"><?= icon('store') ?></span><strong>Food donor</strong><small>Share surplus from home or work</small><span class="radio-check"><?= icon('check') ?></span></label>
                <label class="role-option"><input type="radio" name="role" value="charity" <?= $form['role'] === 'charity' ? 'checked' : '' ?>><span class="role-option-icon"><?= icon('hand-heart') ?></span><strong>Charity partner</strong><small>Coordinate community collections</small><span class="radio-check"><?= icon('check') ?></span></label>
            </div>
        </fieldset>
        <div class="charity-fields" id="charity-fields" <?= $form['role'] === 'charity' ? '' : 'hidden' ?>>
            <h3>Organisation details</h3>
            <div class="form-grid">
                <label class="field"><span>Organisation name</span><input type="text" name="organization_name" value="<?= e($form['organization_name']) ?>" placeholder="e.g. Northside Community Pantry"></label>
                <label class="field"><span>Charity number <small>Optional</small></span><input type="text" name="charity_number" value="<?= e($form['charity_number']) ?>" placeholder="e.g. 1185221"></label>
                <label class="field field-full"><span>What does your organisation do?</span><textarea name="organization_description" rows="3" placeholder="Tell us about the people and services you support."><?= e($form['organization_description']) ?></textarea></label>
            </div>
        </div>
        <h3>Your details</h3>
        <div class="form-grid">
            <label class="field"><span>Full name</span><input type="text" name="name" value="<?= e($form['name']) ?>" autocomplete="name" required></label>
            <label class="field"><span>Email address</span><input type="email" name="email" value="<?= e($form['email']) ?>" autocomplete="email" required></label>
            <label class="field"><span>Phone number <small>Optional</small></span><input type="tel" name="phone" value="<?= e($form['phone']) ?>" autocomplete="tel"></label>
            <label class="field"><span>Postcode</span><input type="text" name="postcode" value="<?= e($form['postcode']) ?>" autocomplete="postal-code" placeholder="M1 2JB" required></label>
            <label class="field field-full"><span>Address</span><input type="text" name="address" value="<?= e($form['address']) ?>" autocomplete="street-address" placeholder="Street, town and city" required></label>
            <label class="field"><span>Password</span><input type="password" name="password" autocomplete="new-password" minlength="8" required><small>At least 8 characters with a letter and number.</small></label>
            <label class="field"><span>Confirm password</span><input type="password" name="confirm_password" autocomplete="new-password" minlength="8" required></label>
        </div>
        <label class="checkbox-label"><input type="checkbox" required><span>I agree to provide accurate food information, collect within the arranged window, and use NourishLoop respectfully.</span></label>
        <button class="button button-primary button-large" type="submit">Create my account <?= icon('arrow-right') ?></button>
        <p class="form-footnote">Already a member? <a href="<?= e(app_url('login.php')) ?>">Sign in instead</a></p>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
