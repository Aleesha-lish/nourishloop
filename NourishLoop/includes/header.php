<?php

declare(strict_types=1);

$user = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$stats = community_stats();
$pageTitle = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'NourishLoop connects surplus food with neighbours, charities and communities across Greater Manchester.';
$bodyClass = $bodyClass ?? '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#123c32">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(app_url('assets/images/logo-mark.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,600;1,9..144,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
    <script defer src="<?= e(app_url('assets/js/app.js')) ?>"></script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<div class="scroll-progress" aria-hidden="true"></div>
<div class="announcement">
    <div class="container announcement-inner">
        <span><span class="live-dot"></span> Surplus food. Shared purpose.</span>
        <a href="<?= e(app_url('impact.php')) ?>">See the difference we are making <?= icon('arrow-right') ?></a>
    </div>
</div>
<header class="site-header">
    <div class="container navbar">
        <a class="brand" href="<?= e(app_url('index.php')) ?>" aria-label="NourishLoop home">
            <img class="brand-icon" src="<?= e(app_url('assets/images/logo-mark.svg')) ?>" alt="" width="40" height="40"><span>Nourish<strong>Loop</strong></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" aria-label="Toggle navigation">
            <?= icon('menu') ?>
        </button>
        <nav class="nav-links" id="primary-navigation" aria-label="Main navigation">
            <a href="<?= e(app_url('index.php')) ?>" <?= $currentPage === 'index.php' ? 'aria-current="page"' : '' ?>>Home</a>
            <a href="<?= e(app_url('listings.php')) ?>" <?= $currentPage === 'listings.php' || $currentPage === 'donation.php' ? 'aria-current="page"' : '' ?>>Find food</a>
            <a href="<?= e(app_url('index.php#how-it-works')) ?>">How it works</a>
            <a href="<?= e(app_url('impact.php')) ?>" <?= $currentPage === 'impact.php' ? 'aria-current="page"' : '' ?>>Our impact</a>
            <a href="<?= e(app_url('support.php')) ?>" <?= in_array($currentPage, ['support.php', 'support-history.php'], true) ? 'aria-current="page"' : '' ?>>Support</a>
            <a href="<?= e(app_url('storage-guide.php')) ?>" <?= $currentPage === 'storage-guide.php' ? 'aria-current="page"' : '' ?>>Storage guide</a>
            <?php if ($user !== null): ?>
                <a href="<?= e(app_url('saved.php')) ?>" <?= $currentPage === 'saved.php' ? 'aria-current="page"' : '' ?>><?= icon('heart') ?> Saved</a>
                <a class="nav-dashboard-link" href="<?= e(app_url('dashboard.php')) ?>" <?= $currentPage === 'dashboard.php' ? 'aria-current="page"' : '' ?>>Dashboard</a>
                <?php if (in_array($user['role'], ['charity', 'admin'], true)): ?>
                    <a href="<?= e(app_url('reports.php')) ?>" <?= $currentPage === 'reports.php' ? 'aria-current="page"' : '' ?>>Reports</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="nav-actions">
            <?php if ($user !== null): ?>
                <?php if (can_donate($user)): ?>
                    <a class="button button-primary button-small nav-donate" href="<?= e(app_url('donate.php')) ?>"><?= icon('plus') ?> Donate food</a>
                <?php endif; ?>
                <details class="user-menu">
                    <summary><span class="avatar avatar-small"><?= e(initials($user['name'])) ?></span><span class="user-menu-name"><?= e(explode(' ', $user['name'])[0]) ?></span><?= icon('chevron') ?></summary>
                    <div class="dropdown-menu">
                        <div class="dropdown-heading"><strong><?= e($user['name']) ?></strong><span><?= e(role_label($user['role'])) ?></span></div>
                        <a href="<?= e(app_url('dashboard.php')) ?>"><?= icon('dashboard') ?> My dashboard</a>
                        <a href="<?= e(app_url('saved.php')) ?>"><?= icon('heart') ?> Saved food</a>
                        <a href="<?= e(app_url('support-history.php')) ?>"><?= icon('hand-heart') ?> My contributions</a>
                        <?php if ($user['role'] === 'donor'): ?>
                            <a href="<?= e(app_url('requests.php')) ?>"><?= icon('clipboard') ?> Manage requests</a>
                            <a href="<?= e(app_url('rewards.php')) ?>"><?= icon('award') ?> Reward points</a>
                        <?php elseif ($user['role'] === 'recipient'): ?>
                            <a href="<?= e(app_url('requests.php')) ?>"><?= icon('clipboard') ?> My requests</a>
                            <a href="<?= e(app_url('wellness.php')) ?>"><?= icon('activity') ?> Wellness tracker</a>
                        <?php elseif ($user['role'] === 'charity'): ?>
                            <a href="<?= e(app_url('requests.php')) ?>"><?= icon('clipboard') ?> Collection requests</a>
                            <a href="<?= e(app_url('wellness.php')) ?>"><?= icon('activity') ?> Community wellness</a>
                        <?php else: ?>
                            <a href="<?= e(app_url('admin.php')) ?>"><?= icon('settings') ?> Administration</a>
                            <a href="<?= e(app_url('wellness.php')) ?>"><?= icon('activity') ?> Community wellness</a>
                        <?php endif; ?>
                        <form method="post" action="<?= e(app_url('logout.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="dropdown-danger" type="submit"><?= icon('logout') ?> Sign out</button></form>
                    </div>
                </details>
            <?php else: ?>
                <a class="button button-ghost button-small nav-signin" href="<?= e(app_url('login.php')) ?>">Sign in</a>
                <a class="button button-primary button-small nav-join" href="<?= e(app_url('register.php')) ?>">Join the loop</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main id="main-content">
<?php foreach (get_flashes() as $message): ?>
    <div class="container flash-container">
        <div class="alert alert-<?= e($message['type']) ?>"><?= icon($message['type'] === 'success' ? 'check' : ($message['type'] === 'error' ? 'alert' : 'info')) ?><div><?= e($message['message']) ?></div></div>
    </div>
<?php endforeach; ?>
