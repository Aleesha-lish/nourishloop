<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(app_url('dashboard.php'));
}

verify_csrf();
$user = current_user();
if ($user !== null) {
    log_activity((int) $user['id'], 'SIGNED_OUT', 'User signed out.');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
redirect(app_url('login.php'));
