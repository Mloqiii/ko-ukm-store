<?php // One product in a grid. Expects $p from the products table. ?>
<article class="product">
    <div class="photo">
        <img src="<?= PRODUCT_IMG_URL . htmlspecialchars($p['product_image']) ?>" alt="" loading="lazy"
             onerror="this.onerror=null;this.src='<?= SITE_URL ?>/assets/images/placeholder.png'">
    </div>
    <h3><a href="<?= SITE_URL ?>/customer/pages/product.php?id=<?= $p['product_id'] ?>"><?= htmlspecialchars($p['product_title']) ?></a></h3>
    <p class="cost num">RM <?= number_format($p['product_price'], 2) ?></p>
    <?php if ($p['product_stock'] <= 10): ?><p class="few">Only <?= $p['product_stock'] ?> left</p><?php endif; ?>
    <form method="POST" action="<?= SITE_URL ?>/customer/pages/product.php?id=<?= $p['product_id'] ?>">
        <button type="submit" name="add_cart" value="1" class="btn btn-quiet btn-sm"
                aria-label="Add <?= htmlspecialchars($p['product_title']) ?> to cart">Add to cart</button>
    </form>
</article>
