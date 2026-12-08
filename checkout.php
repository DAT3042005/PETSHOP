<?php
require_once __DIR__ . '/includes/init.php';
require_login();
$user = current_user();
$pageTitle = 'Thanh toán';
$pageScripts = ['checkout.js'];
include __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div class="container">
        <div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <a href="<?= url('cart.php') ?>">Giỏ hàng</a> / <span>Thanh toán</span></div>
        <h1>Thanh toán</h1>
    </div>
</div>

<!-- Gửi tới POST /api/orders -->
<form class="container cart-layout" id="checkout-form" data-api="/orders" data-method="POST" data-success="redirect">
    <div>
        <div data-form-alert hidden></div>
        <div class="card">
            <div class="card-title"><?= icon('map') ?> Thông tin giao hàng</div>
            <div class="form-row">
                <div class="form-group"><label>Họ và tên *</label><input name="customer_name" class="form-control" value="<?= e($user['name']) ?>" required></div>
                <div class="form-group"><label>Số điện thoại *</label><input name="phone" class="form-control" value="<?= e($user['phone']) ?>" required placeholder="0912345678"></div>
            </div>
            <div class="form-group"><label>Email</label><input name="email" type="email" class="form-control" value="<?= e($user['email']) ?>"></div>
            <div class="form-group"><label>Địa chỉ nhận hàng *</label><input name="address" class="form-control" value="<?= e($user['address']) ?>" required placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành"></div>
            <div class="form-group mb-0"><label>Ghi chú</label><textarea name="note" class="form-control" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao..."></textarea></div>
        </div>
        <div class="card">
            <div class="card-title"><?= icon('shield') ?> Phương thức thanh toán</div>
            <label class="pay-option"><input type="radio" name="payment_method" value="cod" checked>
                <div><strong>Thanh toán khi nhận hàng (COD)</strong><div class="muted" style="font-size:14px">Kiểm tra hàng rồi thanh toán cho nhân viên giao hàng.</div></div></label>
            <label class="pay-option"><input type="radio" name="payment_method" value="bank">
                <div><strong>Chuyển khoản ngân hàng</strong><div class="muted" style="font-size:14px"><?= e(BANK_INFO) ?>. Nội dung: mã đơn hàng.</div></div></label>
        </div>
    </div>
    <aside class="card" id="checkout-summary"><div class="loading">Đang tải...</div></aside>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
