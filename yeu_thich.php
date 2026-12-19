<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_login();
$pageTitle = 'Sản phẩm yêu thích';
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Yêu thích</span></div><h1>Sản phẩm yêu thích</h1></div></div>
<div class="container account-layout">
    <?php include __DIR__ . '/thanh_phan/menu_tai_khoan.php'; ?>
    <div id="wishlist-root"><div class="loading">Đang tải...</div></div>
</div>
<script>
    // GET /api/wishlist (bỏ thích sẽ gọi DELETE /api/wishlist/{id} trong main.js)
    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('wishlist-root');
        const empty = () => emptyBox('heart', 'Chưa có sản phẩm yêu thích', 'Bấm vào biểu tượng trái tim trên sản phẩm để lưu lại nhé.', `<a href="${url('san_pham.php')}" class="btn">Khám phá sản phẩm</a>`);
        API.get('/wishlist').then(({ data }) => {
            root.innerHTML = data.length ? `<div class="product-grid cols-3">${data.map(p => productCard(p, { removeOnUnlike: true })).join('')}</div>` : empty();
        }).catch(e => root.innerHTML = emptyBox('heart', 'Không tải được danh sách', esc(e.message)));
        document.addEventListener('wishlist:changed', () => { if (!root.querySelector('.product-card')) root.innerHTML = empty(); });
    });
</script>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
