<footer class="app-footer mt-auto">
    <div class="container py-4">
        <div class="row gy-4">
            <div class="col-md-5">
               <div class="d-flex align-items-center gap-2 mb-2 fw-semibold">
    <img
        src="<?= e(url('assets/images/logo.png')) ?>"
        alt="<?= e(APP_NAME) ?> Logo"
        class="footer-logo"
         style="height: 34px !important;
               width: auto !important;
               max-width: 130px !important;
               max-height: 34px !important;
               object-fit: contain;
               display: block;
               flex-shrink: 0;"
    >
    <?= e(APP_NAME) ?>
</div>
                <p class="small text-muted mb-0">Official notices, events and safety updates for our residential community, in one place.</p>
            </div>
            <div class="col-6 col-md-3">
                <h2 class="h6">Explore</h2>
                <ul class="list-unstyled small mb-0">
                    <li><a href="<?= e(url('notices.php')) ?>">All notices</a></li>
                    <li><a href="<?= e(url('search.php')) ?>">Search</a></li>
                    <li><a href="<?= e(url('login.php')) ?>">Resident login</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h2 class="h6">Management office</h2>
                <ul class="list-unstyled small mb-0 text-muted">
                    <li><i class="bi bi-envelope me-1"></i> weiern@unimy.com</li>
                    <li><i class="bi bi-telephone me-1"></i> 0164333905</li>
                    <li><i class="bi bi-clock me-1"></i> Mon to Fri, 9:00 AM to 5:00 PM</li>
                </ul>
            </div>
        </div>
        <hr>
        <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. UniMy Diploma project.</span>
        </div>
    </div>
</footer>
