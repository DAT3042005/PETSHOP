<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
$pageTitle = 'Thức ăn cho chó mèo chính hãng';
$pageScripts = ['trang_chu.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <div>
            <span class="hero-tag"><?= icon('paw', 16) ?> Chính hãng 100% · Giao nhanh 2h</span>
            <h1>Bữa ăn ngon cho <span>bé cưng</span> mỗi ngày</h1>
            <p>Thức ăn hạt, pate, bánh thưởng cho chó mèo từ các thương hiệu uy tín: Royal Canin, Hill's, Orijen, Whiskas, Me-O...</p>
            <div class="hero-actions">
                <a href="<?= url('san_pham.php?pet=dog') ?>" class="btn">Mua cho chó <?= icon('arrow', 18) ?></a>
                <a href="<?= url('san_pham.php?pet=cat') ?>" class="btn btn-outline">Mua cho mèo <?= icon('arrow', 18) ?></a>
            </div>
            <div class="hero-stats" id="hero-stats">
                <div><strong>…</strong><span>Sản phẩm</span></div>
                <div><strong>…</strong><span>Thương hiệu</span></div>
                <div><strong>…</strong><span>Đã bán</span></div>
            </div>
        </div>
        <div class="hero-visual" id="hero-visual">
            <div class="hv hv-1 sk-block"></div><div class="hv hv-2 sk-block"></div><div class="hv hv-3 sk-block"></div>
            <div class="hero-bubble hb-1"><?= icon('shield', 18) ?> Hàng chính hãng</div>
            <div class="hero-bubble hb-2"><?= icon('truck', 18) ?> Freeship từ <?= money(FREE_SHIP_MIN) ?></div>
        </div>
    </div>
</section>

<div class="container">
    <div class="features">
        <div class="feature"><div class="fi"><?= icon('truck', 24) ?></div><div><strong>Giao hàng nhanh</strong><span>Nội thành trong 2 giờ</span></div></div>
        <div class="feature"><div class="fi"><?= icon('shield', 24) ?></div><div><strong>Chính hãng 100%</strong><span>Hoàn tiền nếu hàng giả</span></div></div>
        <div class="feature"><div class="fi"><?= icon('refresh', 24) ?></div><div><strong>Đổi trả 7 ngày</strong><span>Nếu bé không hợp</span></div></div>
        <div class="feature"><div class="fi"><?= icon('gift', 24) ?></div><div><strong>Ưu đãi thành viên</strong><span>Mã giảm giá mỗi tháng</span></div></div>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="section-head"><div><h2>Danh mục <span>nổi bật</span></h2><p>Chọn nhanh theo nhu cầu của bé</p></div></div>
        <div class="cat-grid" id="home-categories"><div class="sk-block"></div><div class="sk-block"></div><div class="sk-block"></div><div class="sk-block"></div><div class="sk-block"></div><div class="sk-block"></div></div>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head">
            <div><h2>Sản phẩm <span>nổi bật</span></h2><p>Được các sen tin chọn nhiều nhất</p></div>
            <a href="<?= url('san_pham.php?featured=1') ?>" class="link-more">Xem tất cả <?= icon('arrow', 16) ?></a>
        </div>
        <div class="product-grid" id="home-featured"></div>
    </div>
</section>

<section class="section">
    <div class="container pet-banners">
        <a href="<?= url('san_pham.php?pet=dog') ?>" class="pet-banner dog">
            <div class="pb-text">
                <span class="pill">Dành cho cún</span>
                <h3 class="mt-2">Thế giới của chó</h3>
                <p class="muted">Hạt khô, pate, xương gặm & bánh thưởng huấn luyện.</p>
                <span class="link-more">Khám phá ngay <?= icon('arrow', 16) ?></span>
            </div>
            <img id="banner-dog" src="<?= url('anh_tai_len/san_pham/3182550708180.jpg') ?>" alt="Thức ăn cho chó">
        </a>
        <a href="<?= url('san_pham.php?pet=cat') ?>" class="pet-banner cat">
            <div class="pb-text">
                <span class="pill">Dành cho mèo</span>
                <h3 class="mt-2">Thế giới của mèo</h3>
                <p class="muted">Hạt dinh dưỡng, pate, súp thưởng mèo mê tít.</p>
                <span class="link-more">Khám phá ngay <?= icon('arrow', 16) ?></span>
            </div>
            <img id="banner-cat" src="<?= url('anh_tai_len/san_pham/3182550702423.jpg') ?>" alt="Thức ăn cho mèo">
        </a>
    </div>
</section>

<section class="section section-alt" id="sale-section">
    <div class="container">
        <div class="section-head">
            <div><h2>Đang <span>giảm giá</span></h2><p>Số lượng có hạn, nhanh tay kẻo lỡ</p></div>
            <a href="<?= url('san_pham.php?sale=1') ?>" class="link-more">Xem tất cả <?= icon('arrow', 16) ?></a>
        </div>
        <div class="product-grid" id="home-sale"></div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="promo">
            <div style="position:relative;z-index:1">
                <h3>Giảm 10% cho đơn từ <?= money(300000) ?></h3>
                <p>Nhập mã khi thanh toán. Áp dụng cho tất cả sản phẩm.</p>
            </div>
            <div class="code">PINKPAW10</div>
        </div>
    </div>
</section>

<section class="section" style="padding-top:0">
    <div class="container">
        <div class="section-head">
            <div><h2>Bán <span>chạy nhất</span></h2><p>Top sản phẩm được mua nhiều</p></div>
            <a href="<?= url('san_pham.php?sort=bestseller') ?>" class="link-more">Xem tất cả <?= icon('arrow', 16) ?></a>
        </div>
        <div class="product-grid" id="home-best"></div>
    </div>
</section>

<section class="section section-alt" id="testi-section">
    <div class="container">
        <div class="section-head"><div><h2>Khách hàng <span>nói gì</span></h2><p>Đánh giá thật từ các sen</p></div></div>
        <div class="testimonials" id="home-testimonials"></div>
    </div>
</section>

<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
