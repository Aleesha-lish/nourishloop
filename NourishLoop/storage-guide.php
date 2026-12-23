<?php

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
$pageTitle = 'Food storage guide';
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero page-hero-guide">
    <div class="container page-hero-grid"><div><p class="eyebrow">Share confidently</p><h1>Good food, handled well.</h1><p>Practical storage and collection guidance to help surplus food stay safe and useful for longer.</p></div><div class="guide-hero-icon"><?= icon('shield') ?><span>Safety first, always</span></div></div>
</section>
<div class="container section guide-container">
    <div class="safety-callout"><?= icon('alert') ?><div><strong>When in doubt, leave it out.</strong><p>Do not donate food that is mouldy, contaminated, past its use-by date or has been stored unsafely. Follow current guidance from the Food Standards Agency and the instructions on the product label.</p></div></div>
    <div class="section-heading section-heading-split"><div><p class="eyebrow">Storage essentials</p><h2>Match the food to the right conditions.</h2></div><p>Every NourishLoop donation states whether it should be kept at room temperature, chilled or frozen.</p></div>
    <div class="storage-grid">
        <article class="storage-card storage-ambient"><span class="storage-icon"><?= icon('home') ?></span><h3>Room temperature</h3><p>Best for sealed pantry staples, whole fruit and some bakery items.</p><ul><li>Store in a clean, dry cupboard</li><li>Keep food off the floor</li><li>Protect from pests and direct sunlight</li><li>Follow individual use-by instructions</li></ul></article>
        <article class="storage-card storage-chilled"><span class="storage-icon"><?= icon('snowflake') ?></span><h3>Keep chilled</h3><p>Best for dairy, prepared meals, cooked rice and cut produce.</p><ul><li>Refrigerate at 5°C or below</li><li>Use insulated bags for transport</li><li>Do not leave food in a warm car</li><li>Consume within the stated time</li></ul></article>
        <article class="storage-card storage-frozen"><span class="storage-icon"><?= icon('package') ?></span><h3>Keep frozen</h3><p>Best for soups, bread and meals that will not be used in time.</p><ul><li>Freeze before the use-by date</li><li>Use sealed, food-safe containers</li><li>Label contents and freezing date</li><li>Defrost safely in a refrigerator</li></ul></article>
    </div>
    <section class="panel guide-table-panel">
        <div class="panel-heading"><div><h2>Quick reference by food type</h2><span>Always prioritise the product label and donor instructions</span></div></div>
        <div class="table-wrap"><table><thead><tr><th>Food</th><th>Recommended storage</th><th>Donor checklist</th><th>Recipient tip</th></tr></thead><tbody>
            <tr><td><strong>Bread and bakery</strong></td><td>Cool, dry place or freeze</td><td>Cool fully; use clean packaging</td><td>Freeze portions you will not use that day</td></tr>
            <tr><td><strong>Fresh fruit and vegetables</strong></td><td>Cool place; refrigerate cut produce</td><td>Remove damaged items; keep dry</td><td>Wash only before use and separate damaged produce</td></tr>
            <tr><td><strong>Dairy and eggs</strong></td><td>Refrigerate at 5°C or below</td><td>Maintain the cold chain</td><td>Check individual use-by dates</td></tr>
            <tr><td><strong>Prepared meals</strong></td><td>Chilled or frozen</td><td>Cool, seal, label and refrigerate promptly</td><td>Reheat thoroughly and consume within guidance</td></tr>
            <tr><td><strong>Tinned and packaged food</strong></td><td>Clean, dry cupboard</td><td>Check seals, dents and labels</td><td>Do not use bulging or badly damaged tins</td></tr>
        </tbody></table></div>
    </section>
    <div class="collection-grid">
        <section><p class="eyebrow">For donors</p><h2>Prepare food for a safe handover.</h2><ol class="numbered-guide"><li><span>1</span><div><strong>Check quality and dates</strong><p>Only list food that is safe, traceable and within its use-by period.</p></div></li><li><span>2</span><div><strong>Label clearly</strong><p>Include contents, allergens, storage instructions and the use-by date.</p></div></li><li><span>3</span><div><strong>Protect the cold chain</strong><p>Keep chilled and frozen food at the correct temperature until handover.</p></div></li><li><span>4</span><div><strong>Be ready on time</strong><p>Confirm the collection and update NourishLoop if plans change.</p></div></li></ol></section>
        <section><p class="eyebrow">For recipients</p><h2>Collect, check and store with care.</h2><ol class="numbered-guide"><li><span>1</span><div><strong>Bring suitable containers</strong><p>Use clean bags or insulated boxes appropriate for the food.</p></div></li><li><span>2</span><div><strong>Check before accepting</strong><p>Review packaging, smell, appearance, dates and allergen information.</p></div></li><li><span>3</span><div><strong>Store promptly</strong><p>Get chilled and frozen food into correct storage as soon as possible.</p></div></li><li><span>4</span><div><strong>Use or freeze in time</strong><p>Plan meals around the use-by date and freeze suitable food safely.</p></div></li></ol></section>
    </div>
    <section class="faq-section"><div class="section-heading page-heading-centered"><p class="eyebrow">Common questions</p><h2>Food safety, made clearer.</h2></div><div class="faq-list">
        <details><summary>What is the difference between “use by” and “best before”?<span><?= icon('plus') ?></span></summary><p>“Use by” dates are about safety. Food must not be donated or used after its use-by date. “Best before” dates usually relate to quality, but storage instructions and allergen information still need to be accurate.</p></details>
        <details><summary>Can I donate food prepared in my home?<span><?= icon('plus') ?></span></summary><p>NourishLoop allows household donors to list suitable surplus, but donors must follow current food safety guidance and local regulations. Higher-risk foods, such as cooked meals, require particular care around cooling, refrigeration and temperature control.</p></details>
        <details><summary>What if I cannot collect after approval?<span><?= icon('plus') ?></span></summary><p>Cancel the request from your dashboard as soon as possible. The donor can then make the food available to someone else while it is still fresh.</p></details>
        <details><summary>Does NourishLoop guarantee food safety?<span><?= icon('plus') ?></span></summary><p>No platform can replace safe handling. Donors are responsible for accurate information and safe preparation; recipients should check labels, dates, packaging and storage conditions at collection.</p></details>
    </div></section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
