<?php
$pageTitle = 'Sản phẩm';
$pageScripts = ['quan_tri_san_pham.js'];
include __DIR__ . '/_dau_trang.php';
?>
<div class="card">
    <div class="flex-between">
        <form class="toolbar mb-0" id="filter">
            <input name="q" class="form-control" placeholder="Tìm tên, thương hiệu...">
            <select name="category" class="form-control"><option value="">Tất cả danh mục</option></select>
            <select name="stock" class="form-control">
                <option value="">Tồn kho: tất cả</option>
                <option value="low">Sắp hết (≤ 5)</option>
                <option value="out">Hết hàng</option>
            </select>
            <button class="btn btn-light"><?= icon('search', 16) ?> Lọc</button>
        </form>
        <a href="<?= url('quan_tri/them_sua_san_pham.php') ?>" class="btn"><?= icon('plus', 18) ?> Thêm sản phẩm</a>
    </div>
    <p class="muted mt-2" id="count"></p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Ảnh</th><th>Tên sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Kho</th><th>Đã bán</th><th>Nổi bật</th><th>Hiển thị</th><th></th></tr></thead>
            <tbody id="rows"><tr><td colspan="9"><div class="loading">Đang tải...</div></td></tr></tbody>
        </table>
    </div>
    <nav class="pagination" id="pages"></nav>
</div>
<?php include __DIR__ . '/_chan_trang.php'; ?>
