</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a href="<?= url() ?>" class="logo">
                <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="40" height="40">
                <span>Pink<b>Paw</b></span>
            </a>
            <p class="muted">Cửa hàng thức ăn chính hãng cho chó mèo. Chăm từng bữa ăn, thương từng bé cưng.</p>
        </div>
        <div>
            <h4>Mua sắm</h4>
            <a href="<?= url('products.php?pet=dog') ?>">Thức ăn cho chó</a>
            <a href="<?= url('products.php?pet=cat') ?>">Thức ăn cho mèo</a>
            <a href="<?= url('products.php?sale=1') ?>">Đang khuyến mãi</a>
            <a href="<?= url('products.php?sort=bestseller') ?>">Bán chạy nhất</a>
        </div>
        <div>
            <h4>Hỗ trợ</h4>
            <a href="<?= url('orders.php') ?>">Tra cứu đơn hàng</a>
            <a href="<?= url('contact.php') ?>">Liên hệ – góp ý</a>
            <a href="<?= url('account.php') ?>">Tài khoản</a>
            <a href="<?= url('api-docs.php') ?>">Tài liệu REST API</a>
        </div>
        <div>
            <h4>Liên hệ</h4>
            <p><?= icon('map', 15) ?> <?= e(SITE_ADDRESS) ?></p>
            <p><?= icon('phone', 15) ?> <?= e(SITE_PHONE) ?></p>
            <p><?= icon('mail', 15) ?> <?= e(SITE_EMAIL) ?></p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">© <?= date('Y') ?> <?= e(SITE_NAME) ?>. Ảnh sản phẩm: Open Pet Food Facts (CC BY-SA).</div>
    </div>
</footer>

<script src="<?= url('assets/js/main.js') ?>?v=<?= filemtime(ROOT_PATH . '/assets/js/main.js') ?>"></script>
<?php foreach ($pageScripts ?? [] as $js): ?><script src="<?= url('assets/js/pages/' . $js) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/pages/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
