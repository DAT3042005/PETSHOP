<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_login();
$code = (string)($_GET['code'] ?? '');
$pageTitle = 'Đơn hàng ' . $code;
$pageScripts = ['chi_tiet_don_hang.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <a href="<?= url('don_hang.php') ?>">Đơn hàng</a> / <span><?= e($code) ?></span></div><h1>Đơn hàng <?= e($code) ?></h1></div></div>
<div class="container account-layout">
    <?php include __DIR__ . '/thanh_phan/menu_tai_khoan.php'; ?>
    <div id="order-root" data-code="<?= e($code) ?>"><div class="loading">Đang tải đơn hàng...</div></div>
</div>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
