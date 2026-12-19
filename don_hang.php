<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_login();
$pageTitle = 'Đơn hàng của tôi';
$pageScripts = ['don_hang.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Đơn hàng</span></div><h1>Đơn hàng của tôi</h1></div></div>
<div class="container account-layout">
    <?php include __DIR__ . '/thanh_phan/menu_tai_khoan.php'; ?>
    <div class="card">
        <div class="chips mb-3" id="order-tabs"></div>
        <div id="order-list"><div class="loading">Đang tải đơn hàng...</div></div>
    </div>
</div>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
