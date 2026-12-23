<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
sync_expired_donations();

$query = trim((string) ($_GET['q'] ?? ''));
$category = (string) ($_GET['category'] ?? '');
$storage = (string) ($_GET['storage'] ?? '');
$postcode = strtoupper(trim((string) ($_GET['postcode'] ?? '')));
$sort = (string) ($_GET['sort'] ?? 'expiry');
$urgent = ($_GET['urgent'] ?? '') === '1';

$conditions = ['d.status = "available"', 'd.use_by > NOW()'];
$params = [];
if ($query !== '') {
    $conditions[] = '(d.title LIKE ? OR d.description LIKE ? OR d.postcode LIKE ?)';
    $params[] = '%' . $query . '%';
    $params[] = '%' . $query . '%';
    $params[] = '%' . $query . '%';
}
if (in_array($category, ['bakery', 'produce', 'dairy', 'meals', 'packaged', 'other'], true)) {
    $conditions[] = 'd.category = ?';
    $params[] = $category;
}
if (in_array($storage, ['ambient', 'chilled', 'frozen'], true)) {
    $conditions[] = 'd.storage_type = ?';
    $params[] = $storage;
}
if ($postcode !== '') {
    $outward = preg_split('/\s+/', $postcode)[0];
    $conditions[] = 'd.postcode LIKE ?';
    $params[] = $outward . '%';
}
if ($urgent) {
    $conditions[] = 'd.use_by <= DATE_ADD(NOW(), INTERVAL 24 HOUR)';
}
$order = match ($sort) {
    'newest' => 'd.created_at DESC',
    'servings' => 'd.servings DESC',
    default => 'd.use_by ASC',
};
$sql = 'SELECT d.*, u.name AS donor_name, o.name AS organization_name
        FROM donations d JOIN users u ON u.id = d.donor_id
        LEFT JOIN organizations o ON o.id = u.organization_id
        WHERE ' . implode(' AND ', $conditions) . '
        ORDER BY ' . $order . ' LIMIT 60';
$statement = db()->prepare($sql);
$statement->execute($params);
$donations = $statement->fetchAll();

$pageTitle = 'Find food';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-find">
    <div class="container page-hero-grid">
        <div><p class="eyebrow">Surplus food, ready to share</p><h1>Find food near you.</h1><p>Browse fresh local donations, check the collection window and request only what you can collect.</p></div>
        <div class="page-hero-note"><?= icon('shield') ?><div><strong>Safe, clear and local</strong><span>Every listing includes allergen and storage information.</span></div></div>
    </div>
</section>
<section class="container section listings-section">
    <form class="filter-panel" method="get">
        <label class="filter-search"><?= icon('search') ?><span class="sr-only">Search food</span><input type="search" name="q" value="<?= e($query) ?>" placeholder="Search food, keywords or area"></label>
        <label><span class="sr-only">Food category</span><select name="category"><option value="">All food types</option><?php foreach (['bakery', 'produce', 'dairy', 'meals', 'packaged', 'other'] as $value): ?><option value="<?= $value ?>" <?= $category === $value ? 'selected' : '' ?>><?= e(category_label($value)) ?></option><?php endforeach; ?></select></label>
        <label><span class="sr-only">Postcode</span><input type="text" name="postcode" value="<?= e($postcode) ?>" placeholder="Postcode e.g. M4"></label>
        <label><span class="sr-only">Storage type</span><select name="storage"><option value="">Any storage</option><option value="ambient" <?= $storage === 'ambient' ? 'selected' : '' ?>>Room temperature</option><option value="chilled" <?= $storage === 'chilled' ? 'selected' : '' ?>>Keep chilled</option><option value="frozen" <?= $storage === 'frozen' ? 'selected' : '' ?>>Keep frozen</option></select></label>
        <?php if ($urgent): ?><input type="hidden" name="urgent" value="1"><?php endif; ?>
        <button class="button button-primary" type="submit"><?= icon('filter') ?> Filter</button>
        <?php if ($query !== '' || $category !== '' || $storage !== '' || $postcode !== '' || $urgent): ?><a class="filter-clear" href="<?= e(app_url('listings.php')) ?>">Clear</a><?php endif; ?>
    </form>
    <div class="quick-filters" aria-label="Quick food filters">
        <a class="filter-chip<?= !$urgent && $category === '' && $storage === '' ? ' is-active' : '' ?>" href="<?= e(app_url('listings.php')) ?>">All food</a>
        <a class="filter-chip<?= $urgent ? ' is-active' : '' ?>" href="<?= e(app_url('listings.php?urgent=1')) ?>"><?= icon('clock') ?> Expiring in 24 hours</a>
        <a class="filter-chip<?= $category === 'produce' ? ' is-active' : '' ?>" href="<?= e(app_url('listings.php?category=produce')) ?>"><?= icon('leaf') ?> Fresh produce</a>
        <a class="filter-chip<?= $category === 'meals' ? ' is-active' : '' ?>" href="<?= e(app_url('listings.php?category=meals')) ?>"><?= icon('bowl') ?> Prepared meals</a>
        <a class="filter-chip<?= $storage === 'ambient' ? ' is-active' : '' ?>" href="<?= e(app_url('listings.php?storage=ambient')) ?>"><?= icon('package') ?> Pantry friendly</a>
    </div>
    <div class="results-toolbar">
        <div><strong><?= count($donations) ?> available donation<?= count($donations) === 1 ? '' : 's' ?></strong><span><?= $postcode !== '' ? 'near ' . e($postcode) : 'across Greater Manchester' ?></span></div>
        <label class="sort-control">Sort by <select name="sort" data-sort-select><option value="expiry" <?= $sort === 'expiry' ? 'selected' : '' ?>>Use-by soonest</option><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option><option value="servings" <?= $sort === 'servings' ? 'selected' : '' ?>>Most servings</option></select></label>
    </div>
    <?php if ($donations): ?>
        <div class="donation-grid">
            <?php foreach ($donations as $donation): ?>
                <?php require __DIR__ . '/includes/donation_card.php'; ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-icon"><?= icon('search') ?></span><h3>No donations match your search</h3><p>Try a wider postcode area, another food type or clear your filters.</p><a class="button button-secondary" href="<?= e(app_url('listings.php')) ?>">Show all donations</a></div>
    <?php endif; ?>
    <div class="listing-safety-note"><?= icon('info') ?><p><strong>Before you collect:</strong> bring suitable bags or containers, check allergen information, and only request food you can store and use safely. If plans change, cancel your request so someone else can benefit.</p></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
