<?php
require_once __DIR__ . '/includes/init.php';
require_login();
$code = (string)($_GET['code'] ?? '');
$pageTitle = 'Đơn hàng ' . $code;
$pageScripts = ['order-detail.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <a href="<?= url('orders.php') ?>">Đơn hàng</a> / <span><?= e($code) ?></span></div><h1>Đơn hàng <?= e($code) ?></h1></div></div>
<div class="container account-layout">
    <?php include __DIR__ . '/includes/account-menu.php'; ?>
    <div id="order-root" data-code="<?= e($code) ?>"><div class="loading">Đang tải đơn hàng...</div></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
