<?php
require_once __DIR__ . '/includes/init.php';
require_login();
$pageTitle = 'Giỏ hàng';
$pageScripts = ['cart.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container">
        <div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Giỏ hàng</span></div>
        <h1>Giỏ hàng của bạn</h1>
    </div>
</div>
<div class="container" id="cart-root"><div class="loading">Đang tải giỏ hàng...</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
