<?php
// ============================================================
// includes/footer.php
// Ko-UKM — Shared footer for customer pages
// ============================================================
?>
<!-- ── Footer ── -->
<footer class="footer mt-auto py-4">
    <div class="container">
        <div class="row gy-3">
            <div class="col-md-4">
                <h6 class="footer-brand"><i class="bi bi-bag-heart-fill me-2"></i>Ko-UKM Online Store</h6>
                <p class="text-muted small mb-0">The official cooperative store serving UKM students and staff. Quality products, fair prices.</p>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted text-uppercase small fw-semibold mb-2">Quick Links</h6>
                <ul class="list-unstyled small">
                    <li><a href="<?= SITE_URL ?>/index.php" class="footer-link">Home</a></li>
                    <li><a href="<?= SITE_URL ?>/customer/pages/catalog.php" class="footer-link">Product Catalog</a></li>
                    <li><a href="<?= SITE_URL ?>/customer/pages/cart.php" class="footer-link">Shopping Cart</a></li>
                    <li><a href="<?= SITE_URL ?>/customer/pages/orders.php" class="footer-link">My Orders</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted text-uppercase small fw-semibold mb-2">Contact</h6>
                <ul class="list-unstyled small text-muted">
                    <li><i class="bi bi-geo-alt me-2"></i>UKM Bangi, 43600 Selangor</li>
                    <li><i class="bi bi-envelope me-2"></i>ko@ukm.edu.my</li>
                    <li><i class="bi bi-telephone me-2"></i>+603-8921 5555</li>
                </ul>
            </div>
        </div>
        <hr class="my-3 opacity-25">
        <div class="text-center text-muted small">
            &copy; <?= date('Y') ?> Ko-UKM Online Store. All rights reserved.
        </div>
    </div>
</footer>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>