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
                <p class="mb-3"><a class="logo" href="<?= SITE_URL ?>/index.php">Ko-UKM</a></p>
                <p class="text-muted mb-0" style="max-width:34ch">Stationery, food, clothing and books for UKM students and staff.</p>
            </div>
            <div class="col-6 col-md-2">
                <h2>Shop</h2>
                <ul>
                    <li><a href="<?= SITE_URL ?>/customer/pages/catalog.php">All products</a></li>
                    <li><a href="<?= SITE_URL ?>/customer/pages/cart.php">Cart</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-2">
                <h2>Account</h2>
                <ul>
                    <li><a href="<?= SITE_URL ?>/customer/pages/orders.php">My orders</a></li>
                    <li><a href="<?= SITE_URL ?>/customer/pages/register.php">Create an account</a></li>
                    <li><a href="<?= SITE_URL ?>/admin/login.php">Staff log in</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h2>Opening hours</h2>
                <ul>
                    <li>Monday to Friday, 8am to 5pm</li>
                    <li>UKM Bangi, Selangor</li>
                </ul>
            </div>
        </div>
        <p class="note">A final year project at Universiti Kebangsaan Malaysia. Payments run in test mode, so no real money moves.</p>
    </div>
</footer>

<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
