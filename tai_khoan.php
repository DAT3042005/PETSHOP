<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_login();
$pageTitle = 'Tài khoản của tôi';
$pageScripts = ['tai_khoan.js'];
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Tài khoản</span></div><h1>Tài khoản của tôi</h1></div></div>
<div class="container account-layout">
    <?php include __DIR__ . '/thanh_phan/menu_tai_khoan.php'; ?>
    <div>
        <div class="stat-grid" style="grid-template-columns:repeat(2,1fr)">
            <div class="stat"><div class="si"><?= icon('box', 26) ?></div><div><strong id="st-orders">…</strong><span>Đơn hàng đã đặt</span></div></div>
            <div class="stat"><div class="si"><?= icon('gift', 26) ?></div><div><strong id="st-spent">…</strong><span>Tổng chi tiêu</span></div></div>
        </div>
        <!-- PUT /api/account -->
        <form class="card" id="profile-form" data-api="/account" data-method="PUT">
            <div class="card-title"><?= icon('user') ?> Thông tin cá nhân</div>
            <div data-form-alert hidden></div>
            <div class="form-row">
                <div class="form-group"><label>Họ và tên</label><input name="name" class="form-control" required></div>
                <div class="form-group"><label>Email</label><input id="acc-email" class="form-control" disabled></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Số điện thoại</label><input name="phone" class="form-control"></div>
                <div class="form-group"><label>Ngày tham gia</label><input id="acc-joined" class="form-control" disabled></div>
            </div>
            <div class="form-group"><label>Địa chỉ giao hàng mặc định</label><input name="address" class="form-control"></div>
            <button class="btn">Lưu thay đổi</button>
        </form>
        <!-- PUT /api/account/password -->
        <form class="card" data-api="/account/password" data-method="PUT" data-success="reset">
            <div class="card-title"><?= icon('shield') ?> Đổi mật khẩu</div>
            <div data-form-alert hidden></div>
            <div class="form-group"><label>Mật khẩu hiện tại</label><input type="password" name="current_password" class="form-control" required></div>
            <div class="form-row">
                <div class="form-group"><label>Mật khẩu mới</label><input type="password" name="new_password" class="form-control" required minlength="6"></div>
                <div class="form-group"><label>Nhập lại mật khẩu mới</label><input type="password" name="new_password_confirmation" class="form-control" required minlength="6"></div>
            </div>
            <button class="btn btn-outline">Đổi mật khẩu</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
