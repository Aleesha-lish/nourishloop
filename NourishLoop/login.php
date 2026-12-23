<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();

if (current_user() !== null) {
    redirect(app_url('dashboard.php'));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Enter your email address and password.';
    } else {
        $statement = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                $error = 'This account is currently suspended. Please contact the NourishLoop administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                log_activity((int) $user['id'], 'SIGNED_IN', role_label($user['role']) . ' signed in.');
                flash('success', 'Welcome back, ' . explode(' ', $user['name'])[0] . '.');
                redirect(app_url('dashboard.php'));
            }
        } else {
            $error = 'The email address or password is incorrect.';
        }
    }
}

$demoAccounts = [
    ['Administrator', 'admin@nourishloop.local', 'Manage users, verify charities and explore reports.'],
    ['Food donor', 'donor@nourishloop.local', 'List food, manage requests and earn reward points.'],
    ['Recipient', 'recipient@nourishloop.local', 'Find food, request collections and track wellness.'],
    ['Charity', 'charity@nourishloop.local', 'Coordinate donations and community collections.'],
];

$pageTitle = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-layout container">
    <div class="auth-story">
        <p class="eyebrow eyebrow-light">Welcome back to the bridge</p>
        <h1>Small actions.<br>Shared impact.</h1>
        <p>Sign in to share surplus food, arrange a collection, or see how your community is growing stronger.</p>
        <div class="auth-impact">
            <div><?= animated_number((int) community_stats()['servings']) ?><span>servings shared</span></div>
            <div><?= animated_number((int) community_stats()['partners']) ?><span>verified partners</span></div>
        </div>
        <div class="auth-quote"><?= icon('hand-heart') ?><p>“Every shared meal is a small act of community care.”<span>The NourishLoop promise</span></p></div>
    </div>
    <div class="auth-panel">
        <div class="auth-panel-heading">
            <span class="auth-symbol"><?= icon('login') ?></span>
            <h2>Sign in to your account</h2>
            <p>Choose a demo account below to explore every role.</p>
        </div>
        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= icon('alert') ?><div><?= e($error) ?></div></div>
        <?php endif; ?>
        <form method="post" class="form-stack" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <label class="field">
                <span>Email address</span>
                <div class="input-wrap"><?= icon('mail') ?><input type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.org" autocomplete="email" required></div>
            </label>
            <label class="field">
                <span class="field-label-row">Password</span>
                <div class="input-wrap"><?= icon('lock') ?><input type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required><button class="password-toggle" type="button" data-toggle-password aria-label="Show password"><?= icon('eye') ?></button></div>
            </label>
            <button class="button button-primary button-block button-large" type="submit">Sign in <?= icon('arrow-right') ?></button>
        </form>
        <p class="auth-switch">New to NourishLoop? <a href="<?= e(app_url('register.php')) ?>">Create an account</a></p>
        <div class="demo-divider"><span>Explore a demo account</span></div>
        <div class="demo-account-grid">
            <?php foreach ($demoAccounts as $account): ?>
                <button type="button" class="demo-account" data-demo-email="<?= e($account[1]) ?>">
                    <span><?= e($account[0]) ?></span>
                    <small><?= e($account[2]) ?></small>
                    <?= icon('arrow-right') ?>
                </button>
            <?php endforeach; ?>
        </div>
        <p class="demo-password">Demo password: <code>NourishLoop123!</code></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
