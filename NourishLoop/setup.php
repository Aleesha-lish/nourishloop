<?php

declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';
session_start();

$error = '';
$success = false;
$installed = false;

try {
    $check = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET),
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $installed = (int) $check->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
} catch (PDOException) {
    $installed = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['setup_token'] ?? '', $token)) {
        $error = 'The setup session expired. Please try again.';
    } else {
        try {
            $server = new PDO(
                sprintf('mysql:host=%s;port=%d;charset=%s', DB_HOST, DB_PORT, DB_CHARSET),
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
                ]
            );
            $server->exec(file_get_contents(__DIR__ . '/database/schema.sql') ?: '');
            $connection = new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET),
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
                ]
            );

            $userCount = (int) $connection->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($userCount === 0) {
                $connection->exec(file_get_contents(__DIR__ . '/database/seed.sql') ?: '');
                $connection->exec(file_get_contents(__DIR__ . '/database/impact_seed.sql') ?: '');
                $connection->exec(file_get_contents(__DIR__ . '/database/funding_seed.sql') ?: '');
                $connection->exec(file_get_contents(__DIR__ . '/database/demo_account_seed.sql') ?: '');
            }
            $success = true;
            $installed = $userCount > 0;
        } catch (Throwable $exception) {
            $error = $exception->getMessage();
        }
    }
}

if (empty($_SESSION['setup_token'])) {
    $_SESSION['setup_token'] = bin2hex(random_bytes(32));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup · NourishLoop</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/images/logo-mark.svg')) ?>">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="setup-page">
<main class="setup-card">
    <a class="brand" href="<?= e(app_url('index.php')) ?>"><img class="brand-icon" src="<?= e(app_url('assets/images/logo-mark.svg')) ?>" alt="" width="40" height="40"><span>Nourish<strong>Loop</strong></span></a>
    <div class="setup-icon"><?= icon('box') ?></div>
    <p class="eyebrow">One-time installation</p>
    <h1><?= $success ? 'NourishLoop is ready.' : 'Connect your MySQL database.' ?></h1>
    <p class="muted">This installer creates the application database and tables. It only adds demonstration data when no users exist, so your records are not overwritten.</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= icon('alert') ?><div><strong>Setup could not finish.</strong><br><?= e($error) ?></div></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= icon('check') ?><div><strong>Installation complete.</strong><br>You can now sign in with a demonstration account or create your own.</div></div>
        <div class="demo-credentials">
            <div><span>Administrator</span><strong>admin@nourishloop.local</strong></div>
            <div><span>Food donor</span><strong>donor@nourishloop.local</strong></div>
            <div><span>Recipient</span><strong>recipient@nourishloop.local</strong></div>
            <div><span>Charity</span><strong>charity@nourishloop.local</strong></div>
            <div class="credential-password"><span>Password for all demo accounts</span><strong>NourishLoop123!</strong></div>
        </div>
        <a class="button button-primary button-block" href="<?= e(app_url('login.php')) ?>">Open NourishLoop <?= icon('arrow-right') ?></a>
    <?php elseif ($installed): ?>
        <div class="alert alert-info"><?= icon('shield') ?><div><strong>Database already installed.</strong><br>NourishLoop contains user accounts and has not been reseeded.</div></div>
        <a class="button button-primary button-block" href="<?= e(app_url('login.php')) ?>">Go to sign in <?= icon('arrow-right') ?></a>
    <?php else: ?>
        <ul class="setup-checklist">
            <li><?= icon('check') ?> Start Apache and MySQL in XAMPP</li>
            <li><?= icon('check') ?> Keep the database settings in <code>config.php</code></li>
            <li><?= icon('check') ?> Run the installer once for local development</li>
        </ul>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['setup_token']) ?>">
            <button class="button button-primary button-block" type="submit">Create database and demo data <?= icon('arrow-right') ?></button>
        </form>
    <?php endif; ?>
    <p class="setup-note">Default connection: <code>127.0.0.1</code> · user <code>root</code> · no password. Change these before deploying publicly.</p>
</main>
</body>
</html>
