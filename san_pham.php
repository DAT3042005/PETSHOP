<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
$pageTitle = 'Sản phẩm';
$pageScripts = ['san_pham.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>

<div class="page-head">
    <div class="container">
        <div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Sản phẩm</span></div>
        <h1 id="shop-title">Tất cả sản phẩm</h1>
    </div>
</div>

<div class="container shop-layout">
    <aside>
        <div class="filter-box">
            <h4><?= icon('paw', 18) ?> Thú cưng</h4>
            <div class="filter-list" id="f-pet">
                <a href="#" data-set="pet" data-value="">Tất cả</a>
                <a href="#" data-set="pet" data-value="dog">Chó</a>
                <a href="#" data-set="pet" data-value="cat">Mèo</a>
            </div>
        </div>
        <div class="filter-box">
            <h4><?= icon('grid', 18) ?> Danh mục</h4>
            <div class="filter-list" id="f-category"><div class="sk-line"></div><div class="sk-line"></div><div class="sk-line"></div></div>
        </div>
        <div class="filter-box">
            <h4><?= icon('tag', 18) ?> Thương hiệu</h4>
            <div class="filter-list" id="f-brand"><div class="sk-line"></div><div class="sk-line"></div><div class="sk-line"></div></div>
        </div>
        <div class="filter-box">
            <h4>Khoảng giá</h4>
            <form id="f-price">
                <div class="price-inputs">
                    <input type="number" name="min" class="form-control" placeholder="Từ" min="0" step="10000">
                    <span>–</span>
                    <input type="number" name="max" class="form-control" placeholder="Đến" min="0" step="10000">
                </div>
                <button class="btn btn-sm btn-block mt-2">Áp dụng</button>
            </form>
            <div class="filter-list mt-2">
                <a href="#" id="f-sale">Chỉ hàng giảm giá</a>
                <a href="#" id="f-featured">Chỉ sản phẩm nổi bật</a>
            </div>
        </div>
    </aside>

    <section>
        <div class="shop-toolbar">
            <div class="chips" id="shop-chips"></div>
            <div class="flex">
                <label class="muted" for="sort">Sắp xếp:</label>
                <select id="sort" class="form-control">
                    <option value="newest">Mới nhất</option>
                    <option value="bestseller">Bán chạy</option>
                    <option value="discount">Giảm nhiều nhất</option>
                    <option value="price_asc">Giá tăng dần</option>
                    <option value="price_desc">Giá giảm dần</option>
                    <option value="name">Tên A → Z</option>
                </select>
            </div>
        </div>
        <div class="product-grid cols-3" id="shop-grid"></div>
        <nav class="pagination" id="shop-pages"></nav>
    </section>
</div>

<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
