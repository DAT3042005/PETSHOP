<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_login();
$user = current_user();
$pageTitle = 'Thanh toán';
$pageScripts = ['thanh_toan.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head">
    <div class="container">
        <div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <a href="<?= url('gio_hang.php') ?>">Giỏ hàng</a> / <span>Thanh toán</span></div>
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
            <!-- Chọn địa chỉ theo đơn vị hành chính mới (34 tỉnh/thành, 2 cấp). JS ghép lại thành ô ẩn "address" để gửi lên API -->
            <div class="form-row">
                <div class="form-group"><label for="addr-province">Tỉnh / Thành phố *</label>
                    <select id="addr-province" class="form-control" required><option value="">Đang tải...</option></select></div>
                <div class="form-group"><label for="addr-ward">Phường / Xã *</label>
                    <select id="addr-ward" class="form-control" required disabled><option value="">Chọn tỉnh/thành trước</option></select></div>
            </div>
            <div class="form-group"><label for="addr-street">Số nhà, tên đường *</label>
                <input id="addr-street" class="form-control" required placeholder="Ví dụ: 12 Nguyễn Trãi">
                <input type="hidden" name="address" value="<?= e($user['address']) ?>"></div>
            <div class="form-group mb-0"><label>Ghi chú</label><textarea name="note" class="form-control" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao..."></textarea></div>
        </div>
        <div class="card">
            <div class="card-title"><?= icon('shield') ?> Phương thức thanh toán</div>
            <label class="pay-option"><input type="radio" name="payment_method" value="cod" checked>
                <div><strong>Thanh toán khi nhận hàng (COD)</strong><div class="muted" style="font-size:14px">Kiểm tra hàng rồi thanh toán cho nhân viên giao hàng.</div></div></label>        </div>
    </div>
    <aside class="card" id="checkout-summary"><div class="loading">Đang tải...</div></aside>
</form>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
