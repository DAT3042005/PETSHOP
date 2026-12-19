<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_login();
$pageTitle = 'Giỏ hàng';
$pageScripts = ['gio_hang.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head">
    <div class="container">
        <div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Giỏ hàng</span></div>
        <h1>Giỏ hàng của bạn</h1>
    </div>
</div>
<div class="container" id="cart-root"><div class="loading">Đang tải giỏ hàng...</div></div>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
