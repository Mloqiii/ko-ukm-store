<?php
// ============================================================
// includes/footer.php
// Ko-UKM — Shared footer for customer pages
// ============================================================
?>
<footer class="site-footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-md-5">
                <p class="mb-2"><span class="brand-label">Ko-UKM</span></p>
                <p class="mb-0">A final year project at Universiti Kebangsaan Malaysia. Payments run in test mode, so no real money moves.</p>
            </div>
            <div class="col-6 col-md-3 offset-md-1">
                <h2>Your account</h2>
                <ul>
                    <li><a href="<?= SITE_URL ?>/customer/pages/orders.php">My orders</a></li>
                    <li><a href="<?= SITE_URL ?>/customer/pages/cart.php">Cart</a></li>
                    <li><a href="<?= SITE_URL ?>/admin/login.php">Staff log in</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-3">
                <h2>Shop hours</h2>
                <ul>
                    <li>Monday to Friday</li>
                    <li>8am to 5pm</li>
                    <li>UKM Bangi, Selangor</li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
