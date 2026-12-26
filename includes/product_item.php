<?php // One product on the shelf. Expects $p from the products table. ?>
<a class="shelf-item" href="<?= SITE_URL ?>/customer/pages/product.php?id=<?= $p['product_id'] ?>">
    <span class="shelf-photo">
        <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>" alt=""
             onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'">
    </span>
    <span class="shelf-edge"><span class="price"><small>RM</small><?= number_format($p['product_price'], 2) ?></span></span>
    <span class="shelf-name"><?= htmlspecialchars($p['product_title']) ?></span>
    <?php if ($p['product_stock'] <= 10): ?>
        <span class="shelf-note">Only <?= $p['product_stock'] ?> left</span>
    <?php endif; ?>
</a>
