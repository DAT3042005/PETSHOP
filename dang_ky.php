<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
$next = (string)($_GET['next'] ?? '');
if (is_logged_in()) redirect(safe_next($next));

$pageTitle = 'Đăng ký';
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="auth-wrap">
    <!-- POST /api/auth/register -->
    <form class="auth-card" data-api="/auth/register" data-success="redirect" data-no401>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <h1>Tạo tài khoản</h1>
        <p class="sub">Đăng ký để theo dõi đơn hàng & nhận ưu đãi</p>
        <div data-form-alert hidden></div>
        <div class="form-group"><label>Họ và tên *</label><input name="name" class="form-control" required></div>
        <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required></div>
        <div class="form-group"><label>Số điện thoại</label><input name="phone" class="form-control"></div>
        <div class="form-row">
            <div class="form-group"><label>Mật khẩu *</label><input type="password" name="password" class="form-control" required minlength="6"></div>
            <div class="form-group"><label>Nhập lại *</label><input type="password" name="password_confirmation" class="form-control" required minlength="6"></div>
        </div>
        <button class="btn btn-block">Đăng ký</button>
        <p class="text-center mt-2 mb-0">Đã có tài khoản? <a class="text-pink" href="<?= url('dang_nhap.php') ?>"><b>Đăng nhập</b></a></p>
    </form>
</div>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
