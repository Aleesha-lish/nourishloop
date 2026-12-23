<?php

declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $messages;
}

function current_user(): ?array
{
    static $user = null;
    static $loaded = false;

    if ($loaded) {
        return $user;
    }

    $loaded = true;
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT u.*, o.name AS organization_name, o.verification_status
         FROM users u
         LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE u.id = ? AND u.status = "active"
         LIMIT 1'
    );
    $statement->execute([(int) $_SESSION['user_id']]);
    $user = $statement->fetch() ?: null;

    if ($user === null) {
        unset($_SESSION['user_id']);
    }

    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('info', 'Please sign in to continue.');
        redirect(app_url('login.php'));
    }
    return $user;
}

function require_roles(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        flash('error', 'You do not have access to that area.');
        redirect(app_url('dashboard.php'));
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        exit('Your session has expired. Please go back and try again.');
    }
}

function format_money(float $amount): string
{
    return '£' . number_format($amount, 2);
}

function format_date(?string $date, bool $withTime = false): string
{
    if ($date === null || $date === '') {
        return '—';
    }
    $timestamp = strtotime($date);
    return date($withTime ? 'j M Y, H:i' : 'j M Y', $timestamp ?: time());
}

function time_left(string $date): array
{
    $seconds = strtotime($date) - time();
    if ($seconds <= 0) {
        return ['label' => 'Expired', 'class' => 'danger', 'urgent' => true];
    }
    if ($seconds < 3600) {
        $minutes = max(1, (int) floor($seconds / 60));
        return ['label' => $minutes . ' min left', 'class' => 'danger', 'urgent' => true];
    }
    if ($seconds < 86400) {
        $hours = (int) floor($seconds / 3600);
        return ['label' => $hours . ' hr' . ($hours === 1 ? '' : 's') . ' left', 'class' => 'warning', 'urgent' => $hours <= 4];
    }
    $days = (int) floor($seconds / 86400);
    return ['label' => $days . ' day' . ($days === 1 ? '' : 's') . ' left', 'class' => 'success', 'urgent' => false];
}

function sync_expired_donations(): void
{
    db()->exec(
        'UPDATE donation_requests r
         JOIN donations d ON d.id = r.donation_id
         SET r.status = "rejected", r.decided_at = NOW()
         WHERE d.status IN ("available", "reserved") AND d.use_by < NOW()
           AND r.status IN ("pending", "approved")'
    );
    db()->exec('UPDATE donations SET status = "expired" WHERE status IN ("available", "reserved") AND use_by < NOW()');
}

function category_label(string $category): string
{
    return [
        'bakery' => 'Bakery',
        'produce' => 'Fresh produce',
        'dairy' => 'Dairy & eggs',
        'meals' => 'Prepared meals',
        'packaged' => 'Packaged food',
        'other' => 'Other food',
    ][$category] ?? ucfirst($category);
}

function category_icon(string $category): string
{
    return [
        'bakery' => 'wheat',
        'produce' => 'leaf',
        'dairy' => 'box',
        'meals' => 'bowl',
        'packaged' => 'package',
        'other' => 'gift',
    ][$category] ?? 'package';
}

function category_image(string $category): string
{
    return [
        'bakery' => 'cat-bakery.jpg',
        'produce' => 'cat-produce.jpg',
        'dairy' => 'cat-dairy.jpg',
        'meals' => 'cat-meals.jpg',
        'packaged' => 'cat-packaged.jpg',
        'other' => 'cat-other.jpg',
    ][$category] ?? 'cat-other.jpg';
}

function review_stars(int $rating): string
{
    $rating = max(1, min(5, $rating));
    return '<span class="review-stars" role="img" aria-label="' . $rating . ' out of 5 stars"><span aria-hidden="true">' . str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) . '</span></span>';
}

function review_display_name(array $review): string
{
    if ($review['role'] === 'recipient') {
        $parts = preg_split('/\s+/', trim($review['name'])) ?: [];
        $firstName = $parts[0] ?? 'Community member';
        $lastInitial = count($parts) > 1 ? ' ' . mb_substr($parts[count($parts) - 1], 0, 1) . '.' : '';
        return $firstName . $lastInitial;
    }
    if ($review['role'] === 'charity' && !empty($review['organization_name'])) {
        return $review['organization_name'];
    }
    return $review['name'];
}

function approved_reviews(int $limit = 6): array
{
    $statement = db()->prepare(
        'SELECT r.*, u.name, u.role, o.name AS organization_name
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         LEFT JOIN organizations o ON o.id = u.organization_id
         WHERE r.status = "approved" AND u.status = "active" AND u.role IN ("donor", "recipient", "charity")
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT ' . max(1, min(12, $limit))
    );
    $statement->execute();
    return $statement->fetchAll();
}

function community_review_summary(): array
{
    $statement = db()->query(
        'SELECT COUNT(*) AS total, COALESCE(ROUND(AVG(r.rating), 1), 0) AS average,
                COALESCE(SUM(u.role = "donor"), 0) AS donors,
                COALESCE(SUM(u.role = "recipient"), 0) AS recipients,
                COALESCE(SUM(u.role = "charity"), 0) AS charities
         FROM reviews r JOIN users u ON u.id = r.user_id
         WHERE r.status = "approved" AND u.status = "active" AND u.role IN ("donor", "recipient", "charity")'
    );
    return $statement->fetch() ?: ['total' => 0, 'average' => 0, 'donors' => 0, 'recipients' => 0, 'charities' => 0];
}

function animated_number(float $value, int $decimals = 0, string $suffix = '', string $prefix = ''): string
{
    return '<strong class="count-up" data-count-up="' . e(number_format($value, $decimals, '.', '')) . '" data-decimals="' . $decimals . '" data-suffix="' . e($suffix) . '" data-prefix="' . e($prefix) . '">' . e($prefix . number_format($value, $decimals) . $suffix) . '</strong>';
}

function storage_label(string $storage): string
{
    return ['ambient' => 'Room temperature', 'chilled' => 'Keep chilled', 'frozen' => 'Keep frozen'][$storage] ?? $storage;
}

function role_label(string $role): string
{
    return [
        'admin' => 'Administrator',
        'donor' => 'Food donor',
        'recipient' => 'Food recipient',
        'charity' => 'Charity partner',
    ][$role] ?? ucfirst($role);
}

function status_badge(string $status): string
{
    $classes = [
        'available' => 'success',
        'reserved' => 'info',
        'collected' => 'success',
        'confirmed' => 'success',
        'closed' => 'neutral',
        'pending' => 'warning',
        'approved' => 'info',
        'rejected' => 'danger',
        'cancelled' => 'neutral',
        'expired' => 'danger',
        'verified' => 'success',
        'active' => 'success',
        'suspended' => 'danger',
    ];
    $class = $classes[$status] ?? 'neutral';
    return '<span class="badge badge-' . $class . '">' . e(ucfirst($status)) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $first = $parts[0] ?? '';
    $last = count($parts) > 1 ? end($parts) : '';
    return strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
}

function can_donate(?array $user): bool
{
    if ($user === null) {
        return false;
    }
    return $user['role'] === 'donor' || ($user['role'] === 'charity' && $user['verification_status'] === 'verified');
}

function saved_donation_ids(): array
{
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }

    $user = current_user();
    if ($user === null) {
        return $ids = [];
    }

    $statement = db()->prepare('SELECT donation_id FROM saved_donations WHERE user_id = ?');
    $statement->execute([(int) $user['id']]);
    return $ids = array_map('intval', array_column($statement->fetchAll(), 'donation_id'));
}

function reward_points_for_servings(int $servings): int
{
    return min(50, max(10, intdiv(max(1, $servings), 5) * 5));
}

function community_stats(): array
{
    static $stats = null;
    if ($stats !== null) {
        return $stats;
    }

    $statement = db()->query(
        'SELECT
            (SELECT COUNT(*) FROM donations WHERE status = "available" AND use_by > NOW()) AS active_listings,
            (SELECT COUNT(*) FROM organizations WHERE verification_status = "verified") AS partners,
            (SELECT COUNT(*) FROM users WHERE role = "donor" AND status = "active") AS donors,
            (SELECT COALESCE(SUM(servings_shared), 0) FROM collections) AS servings,
            (SELECT COALESCE(SUM(weight_kg), 0) FROM collections) AS weight,
            (SELECT COUNT(*) FROM collections) AS collections,
            (SELECT COUNT(*) FROM users WHERE role = "recipient" AND status = "active") AS recipients,
            (SELECT COUNT(*) FROM collections c JOIN donations d ON d.id = c.donation_id WHERE c.collected_at <= d.use_by) AS fresh_collections,
            (SELECT COUNT(DISTINCT SUBSTRING_INDEX(d.postcode, " ", 1)) FROM collections c JOIN donations d ON d.id = c.donation_id) AS neighbourhoods'
    );
    $stats = $statement->fetch() ?: [];
    return $stats;
}

function truncate(string $text, int $length = 120): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    if (mb_strlen($text) <= $length) {
        return $text;
    }
    return mb_substr($text, 0, $length - 1) . '…';
}

function log_activity(?int $userId, string $action, string $details): void
{
    $statement = db()->prepare('INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)');
    $statement->execute([$userId, $action, mb_substr($details, 0, 500)]);
}

function icon(string $name, string $class = ''): string
{
    $paths = [
        'leaf' => '<path d="M20 4c-7.5 0-14 2.5-14 9a6 6 0 0 0 6 6c6.5 0 8-7.5 8-15Z"/><path d="M4 21c2-6 6-10 12-13"/>',
        'logo' => '<path d="M20 7a8.5 8.5 0 0 0-14.8-2L3 7m0-5v5h5"/><path d="M4 17a8.5 8.5 0 0 0 14.8 2L21 17m0 5v-5h-5"/><path d="M8.5 12c2.2-3.2 4.8-3.2 7 0-2.2 3.2-4.8 3.2-7 0Z"/>',
        'arrow-right' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5m6 6-6-6 6-6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'map-pin' => '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Z"/><path d="m9 12 2 2 4-4"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4M8.6 13.5l6.8 4"/>',
        'sparkles' => '<path d="m12 3 1.7 4.3L18 9l-4.3 1.7L12 15l-1.7-4.3L6 9l4.3-1.7L12 3Z"/><path d="m5 15 .9 2.1L8 18l-2.1.9L5 21l-.9-2.1L2 18l2.1-.9L5 15ZM19 13l.8 1.7L22 16l-2.2.8L19 19l-.8-2.2L16 16l2.2-1.3L19 13Z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'package' => '<path d="m12 3 9 5-9 5-9-5 9-5ZM3 8v9l9 5 9-5V8M12 13v9M7.5 5.5l9 5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'logout' => '<path d="M10 17l5-5-5-5M15 12H3M15 3h5a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1h-5"/>',
        'login' => '<path d="m14 17 5-5-5-5M19 12H9M9 3H4a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h5"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close' => '<path d="m6 6 12 12M6 18 18 6"/>',
        'chevron' => '<path d="m9 18 6-6-6-6"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'alert' => '<path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5M12 18h.01"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>',
        'box' => '<path d="M4 7h16v14H4V7ZM2 3h20v4H2zM9 11h6"/>',
        'wheat' => '<path d="M12 22V4M12 9C8 9 6 7 6 4c4 0 6 2 6 5ZM12 14c-4 0-6-2-6-5 4 0 6 2 6 5ZM12 9c4 0 6-2 6-5-4 0-6 2-6 5ZM12 14c4 0 6-2 6-5-4 0-6 2-6 5ZM12 19c-4 0-6-2-6-5 4 0 6 2 6 5ZM12 19c4 0 6-2 6-5-4 0-6 2-6 5Z"/>',
        'snowflake' => '<path d="M12 2v20M4 7l16 10M4 17 20 7M9 4l3 3 3-3M9 20l3-3 3 3M4 11l4-1-1-4M20 13l-4 1 1 4M4 13l4 1-1 4M20 11l-4-1 1-4"/>',
        'fire' => '<path d="M12 22c4 0 7-3 7-7 0-3-2-5-3-7 0 3-2 4-3 4 1-5-2-8-5-10 1 5-4 7-4 12 0 5 4 8 8 8Z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 21h16"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-4V21a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 3 14H2.8v-4H3a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1a1.7 1.7 0 0 0 1.9.3A1.7 1.7 0 0 0 10 3v-.2h4V3a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2v4H21a1.7 1.7 0 0 0-1.6 1Z"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 3.1 5.2 2 2 0 0 1 5.1 3h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.9a2 2 0 0 1-.5 2.1L9 10.9a16 16 0 0 0 4.1 4.1l1.2-1.3a2 2 0 0 1 2.1-.5c.9.3 1.9.6 2.9.7a2 2 0 0 1 1.7 2Z"/>',
        'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8H7a2.5 2.5 0 1 1 2.4-3.2L12 8ZM12 8h5a2.5 2.5 0 1 0-2.4-3.2L12 8Z"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v2M9 10h6M9 15h6"/>',
        'activity' => '<path d="M2 12h4l3-8 5 16 3-8h5"/>',
        'trend' => '<path d="m3 17 6-6 4 4 8-10M15 5h6v6"/>',
        'home' => '<path d="m3 11 9-8 9 8M5 10v11h14V10M9 21v-7h6v7"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/>',
        'hand-heart' => '<path d="M11 14 8 11a2.1 2.1 0 0 1 3-3l1 1 1-1a2.1 2.1 0 0 1 3 3l-3 3M2 12l3-3 4 1 3-3 3 3 4-1 3 3-4 7H6l-4-7Z"/>',
        'store' => '<path d="M3 10v11h18V10M3 4h18l1 6H2l1-6ZM8 21v-7h8v7"/>',
        'bowl' => '<path d="M3 11h18a9 9 0 0 1-18 0ZM8 7c-2-2 2-3 0-5M13 7c-2-2 2-3 0-5M18 7c-2-2 2-3 0-5"/>',
        'filter' => '<path d="M4 5h16M7 12h10M10 19h4"/>',
        'refresh' => '<path d="M20 7v5h-5M4 17v-5h5M6 8a7 7 0 0 1 12-2l2 3M18 16a7 7 0 0 1-12 2l-2-3"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
        'award' => '<circle cx="12" cy="8" r="5"/><path d="m8 12-2 9 6-3 6 3-2-9"/>',
    ];

    $content = $paths[$name] ?? $paths['package'];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $content . '</svg>';
}
