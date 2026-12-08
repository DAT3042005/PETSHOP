<?php
require_once __DIR__ . '/includes/init.php';
$next = (string)($_GET['next'] ?? '');
if (is_logged_in()) redirect(safe_next($next, is_admin() ? 'admin/' : 'index.php'));

$pageTitle = 'Đăng nhập';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <!-- POST /api/auth/login -->
    <form class="auth-card" data-api="/auth/login" data-success="redirect" data-no401>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <h1>Đăng nhập</h1>
        <p class="sub">Chào mừng bạn quay lại PinkPaw 🐾</p>
        <div data-form-alert hidden></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" required autofocus></div>
        <div class="form-group"><label>Mật khẩu</label><input type="password" name="password" class="form-control" required></div>
        <button class="btn btn-block">Đăng nhập</button>
        <p class="text-center mt-2 mb-0">Chưa có tài khoản? <a class="text-pink" href="<?= url('register.php' . ($next ? '?next=' . urlencode($next) : '')) ?>"><b>Đăng ký ngay</b></a></p>
        <div class="demo-box">
            <b>Tài khoản dùng thử</b><br>
            Quản trị: admin@petshop.vn / admin123<br>
            Khách hàng: khach@petshop.vn / 123456
        </div>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
