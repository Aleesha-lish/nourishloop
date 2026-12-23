<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
$user = require_login();
if (!can_donate($user)) {
    flash('error', 'Only verified donors and charity partners can list food.');
    redirect(app_url('dashboard.php'));
}

$errors = [];
$form = [
    'title' => '',
    'description' => '',
    'category' => 'produce',
    'quantity' => '1',
    'unit' => 'boxes',
    'servings' => '4',
    'weight_kg' => '1',
    'allergens' => '',
    'storage_type' => 'chilled',
    'storage_instructions' => '',
    'use_by' => date('Y-m-d\TH:i', strtotime('+1 day')),
    'pickup_start' => date('Y-m-d\TH:i', strtotime('+2 hours')),
    'pickup_end' => date('Y-m-d\TH:i', strtotime('+6 hours')),
    'address' => $user['address'] ?? '',
    'postcode' => $user['postcode'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach ($form as $key => $default) {
        $form[$key] = trim((string) ($_POST[$key] ?? $default));
    }
    $quantity = (float) $form['quantity'];
    $servings = (int) $form['servings'];
    $weight = (float) $form['weight_kg'];
    $useBy = strtotime($form['use_by']);
    $pickupStart = strtotime($form['pickup_start']);
    $pickupEnd = strtotime($form['pickup_end']);

    if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 180) {
        $errors[] = 'Give your donation a title between 3 and 180 characters.';
    }
    if (mb_strlen($form['description']) < 20) {
        $errors[] = 'Add a description of at least 20 characters so recipients know what to expect.';
    }
    if (!in_array($form['category'], ['bakery', 'produce', 'dairy', 'meals', 'packaged', 'other'], true)) {
        $errors[] = 'Choose a valid food category.';
    }
    if (!in_array($form['storage_type'], ['ambient', 'chilled', 'frozen'], true)) {
        $errors[] = 'Choose a valid storage type.';
    }
    if ($quantity <= 0 || $servings < 1 || $weight < 0) {
        $errors[] = 'Enter a positive quantity and serving estimate, with a weight of zero or more.';
    }
    if (!$useBy || $useBy <= time()) {
        $errors[] = 'The use-by date and time must be in the future.';
    }
    if (!$pickupStart || !$pickupEnd || $pickupStart < time() - 300 || $pickupEnd <= $pickupStart) {
        $errors[] = 'Choose a valid collection window with an end time after the start time.';
    }
    if ($useBy && $pickupEnd && $pickupEnd > $useBy) {
        $errors[] = 'The collection window must finish before the use-by time.';
    }
    if ($form['address'] === '' || $form['postcode'] === '') {
        $errors[] = 'Add a pickup address and postcode.';
    }

    if ($errors === []) {
        $statement = db()->prepare(
            'INSERT INTO donations
             (donor_id, title, description, category, quantity, unit, servings, weight_kg, allergens, storage_type, storage_instructions, use_by, pickup_start, pickup_end, address, postcode)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            (int) $user['id'],
            $form['title'],
            $form['description'],
            $form['category'],
            $quantity,
            mb_substr($form['unit'], 0, 30),
            $servings,
            $weight,
            $form['allergens'] ?: null,
            $form['storage_type'],
            $form['storage_instructions'] ?: null,
            date('Y-m-d H:i:s', $useBy),
            date('Y-m-d H:i:s', $pickupStart),
            date('Y-m-d H:i:s', $pickupEnd),
            $form['address'],
            strtoupper($form['postcode']),
        ]);
        $donationId = (int) db()->lastInsertId();
        log_activity((int) $user['id'], 'DONATION_LISTED', $form['title']);
        flash('success', 'Your donation is live. Recipients can now find and request it.');
        redirect(app_url('donation.php?id=' . $donationId));
    }
}

$pageTitle = 'Donate food';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-donate">
    <div class="container page-hero-grid"><div><p class="eyebrow">Turn surplus into support</p><h1>List a food donation.</h1><p>Clear details help the right people collect quickly and safely.</p></div><div class="page-hero-note"><?= icon('award') ?><div><strong>Earn community recognition</strong><span>Completed donations earn 10–50 reward points.</span></div></div></div>
</section>
<section class="container section form-page-grid">
    <form method="post" class="form-card form-stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php if ($errors): ?><div class="alert alert-error"><?= icon('alert') ?><div><strong>Please check your donation:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
        <div class="form-section-heading"><span>01</span><div><h2>What are you sharing?</h2><p>Describe the food and estimate how many people it could serve.</p></div></div>
        <label class="field"><span>Donation title</span><input type="text" name="title" value="<?= e($form['title']) ?>" maxlength="180" placeholder="e.g. Seasonal vegetable boxes" required></label>
        <label class="field"><span>Description</span><textarea name="description" rows="4" minlength="20" maxlength="2000" placeholder="Include freshness, packaging, preparation date and anything else recipients should know." required><?= e($form['description']) ?></textarea></label>
        <div class="form-grid">
            <label class="field"><span>Food category</span><select name="category"><?php foreach (['bakery', 'produce', 'dairy', 'meals', 'packaged', 'other'] as $value): ?><option value="<?= $value ?>" <?= $form['category'] === $value ? 'selected' : '' ?>><?= e(category_label($value)) ?></option><?php endforeach; ?></select></label>
            <label class="field"><span>Unit</span><input type="text" name="unit" value="<?= e($form['unit']) ?>" maxlength="30" placeholder="boxes, loaves, meals" required></label>
            <label class="field"><span>Quantity available</span><input type="number" name="quantity" value="<?= e($form['quantity']) ?>" min="0.01" step="0.01" required></label>
            <label class="field"><span>Estimated servings</span><input type="number" name="servings" value="<?= e($form['servings']) ?>" min="1" step="1" required></label>
            <label class="field"><span>Approximate weight (kg) <small>Optional</small></span><input type="number" name="weight_kg" value="<?= e($form['weight_kg']) ?>" min="0" step="0.1"></label>
            <label class="field"><span>Storage type</span><select name="storage_type"><option value="ambient" <?= $form['storage_type'] === 'ambient' ? 'selected' : '' ?>>Room temperature</option><option value="chilled" <?= $form['storage_type'] === 'chilled' ? 'selected' : '' ?>>Keep chilled</option><option value="frozen" <?= $form['storage_type'] === 'frozen' ? 'selected' : '' ?>>Keep frozen</option></select></label>
        </div>
        <label class="field"><span>Allergens <small>Optional</small></span><input type="text" name="allergens" value="<?= e($form['allergens']) ?>" maxlength="255" placeholder="e.g. Contains gluten, milk and egg"></label>
        <label class="field"><span>Storage and handling instructions</span><textarea name="storage_instructions" rows="3" maxlength="255" placeholder="e.g. Refrigerate at 5°C or below and consume within 24 hours."><?= e($form['storage_instructions']) ?></textarea></label>
        <div class="form-section-heading"><span>02</span><div><h2>When and where can it be collected?</h2><p>Use a realistic pickup window that finishes before the use-by time.</p></div></div>
        <div class="form-grid">
            <label class="field"><span>Use-by date and time</span><input type="datetime-local" name="use_by" value="<?= e($form['use_by']) ?>" required></label>
            <label class="field"><span>Pickup address</span><input type="text" name="address" value="<?= e($form['address']) ?>" maxlength="255" required></label>
            <label class="field"><span>Collection starts</span><input type="datetime-local" name="pickup_start" value="<?= e($form['pickup_start']) ?>" required></label>
            <label class="field"><span>Postcode</span><input type="text" name="postcode" value="<?= e($form['postcode']) ?>" maxlength="12" required></label>
            <label class="field"><span>Collection ends</span><input type="datetime-local" name="pickup_end" value="<?= e($form['pickup_end']) ?>" required></label>
        </div>
        <label class="checkbox-label"><input type="checkbox" required><span>I confirm this food is safe to donate, the information is accurate, and I will follow applicable food safety guidance.</span></label>
        <button class="button button-primary button-large" type="submit">Publish donation <?= icon('arrow-right') ?></button>
    </form>
    <aside class="form-sidebar">
        <div class="sidebar-card sidebar-card-highlight"><span class="sidebar-icon"><?= icon('leaf') ?></span><h3>A great listing takes two minutes.</h3><p>Accurate details mean fewer unanswered requests and less food going to waste.</p></div>
        <div class="sidebar-card"><h3>Before you donate</h3><ul class="sidebar-checklist"><li><?= icon('check') ?> Check food is within its use-by date</li><li><?= icon('check') ?> Include complete allergen information</li><li><?= icon('check') ?> Keep chilled or frozen food cold</li><li><?= icon('check') ?> Use clean, food-safe packaging</li><li><?= icon('check') ?> Choose a window you can manage</li></ul></div>
        <div class="sidebar-card sidebar-points"><span class="stat-icon stat-icon-orange"><?= icon('award') ?></span><div><small>Your estimated reward</small><strong><?= reward_points_for_servings((int) $form['servings']) ?> points</strong><span>Added when collection is completed</span></div></div>
        <a class="sidebar-help" href="<?= e(app_url('storage-guide.php')) ?>"><?= icon('info') ?><span><strong>Need storage advice?</strong>Read our practical food safety guide.</span><?= icon('arrow-right') ?></a>
    </aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
