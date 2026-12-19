<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
$slug = (string)($_GET['slug'] ?? '');
$pageTitle = 'Chi tiết sản phẩm';
$pageScripts = ['chi_tiet_san_pham.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head">
    <div class="container"><div class="breadcrumb" id="pd-breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Sản phẩm</span></div></div>
</div>

<div class="container" id="product-root" data-slug="<?= e($slug) ?>">
    <div class="pd" id="pd-main">
        <div class="pd-image"><div class="sk-block" style="height:420px"></div></div>
        <div><div class="sk-line"></div><div class="sk-line short"></div><div class="sk-block mt-2"></div></div>
    </div>

    <div class="card mb-3" id="reviews">
        <div class="tabs" data-tabs>
            <button class="active" data-tab="tab-desc">Mô tả sản phẩm</button>
            <button data-tab="tab-reviews">Đánh giá (<span id="review-count">0</span>)</button>
        </div>
        <div class="tab-panel active" id="tab-desc"><div class="desc" id="pd-desc"></div></div>
        <div class="tab-panel" id="tab-reviews">
            <div class="review-summary" id="review-summary"></div>
            <div id="review-form-wrap"></div>
            <div id="review-list"></div>
        </div>
    </div>

    <section class="section" style="padding-top:20px" id="related-section">
        <div class="section-head"><div><h2>Sản phẩm <span>liên quan</span></h2></div></div>
        <div class="product-grid" id="related"></div>
    </section>
</div>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
