    </main>
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-about">
                <a class="brand brand-footer" href="<?= e(app_url('index.php')) ?>"><img class="brand-icon" src="<?= e(app_url('assets/images/logo-mark.svg')) ?>" alt="" width="46" height="46"><span>Nourish<strong>Loop</strong></span></a>
                <p>Good food should nourish our communities, not end up in the bin. NourishLoop makes local redistribution simpler, safer and more visible.</p>
            </div>
            <div>
                <h3>Share food</h3>
                <a href="<?= e(app_url('listings.php')) ?>">Find available food</a>
                <a href="<?= e(app_url('donate.php')) ?>">Donate surplus food</a>
                <a href="<?= e(app_url('storage-guide.php')) ?>">Food storage guide</a>
                <a href="<?= e(app_url('register.php')) ?>">Create an account</a>
            </div>
            <div>
                <h3>Community</h3>
                <a href="<?= e(app_url('impact.php')) ?>">Our impact</a>
                <a href="<?= e(app_url('support.php')) ?>">Support a local fund</a>
                <a href="<?= e(app_url('index.php#how-it-works')) ?>">How it works</a>
                <a href="<?= e(app_url('register.php')) ?>">For charities</a>
                <a href="<?= e(app_url('login.php')) ?>">Member sign in</a>
            </div>
            <div>
                <h3>Food safety</h3>
                <p class="footer-small">Donors must provide accurate allergen and storage information. Recipients should check labels and collect food within the stated window.</p>
                <a href="<?= e(app_url('storage-guide.php')) ?>">Read safe storage tips <?= icon('arrow-right') ?></a>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>© <?= date('Y') ?> NourishLoop · Made for local communities</span>
            <span>Community wellness insights are operational indicators, not medical advice.</span>
        </div>
    </footer>
    <div class="toast-region" aria-label="Notifications" aria-live="polite" aria-relevant="additions"></div>
</body>
</html>
