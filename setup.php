<?php
// Trang cài đặt nhanh: tạo CSDL "petshop" và nạp dữ liệu mẫu từ database/petshop.sql
require_once __DIR__ . '/config/config.php';
mysqli_report(MYSQLI_REPORT_OFF);

$msg = '';
$ok = false;
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS);
$connError = $conn->connect_error;

$installed = false;
if (!$connError) {
    $r = $conn->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = '" . $conn->real_escape_string(DB_NAME) . "' AND table_name = 'users'");
    $installed = $r && (int)$r->fetch_row()[0] > 0;
}

if (!$connError && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($installed && empty($_POST['confirm'])) {
        $msg = 'Vui lòng tích chọn xác nhận ghi đè dữ liệu.';
    } else {
        $sql = str_replace('pinkpaw_petshop', DB_NAME, file_get_contents(__DIR__ . '/database/petshop.sql'));
        $conn->set_charset('utf8mb4');
        if ($conn->multi_query($sql)) {
            do { if ($res = $conn->store_result()) $res->free(); } while ($conn->more_results() && $conn->next_result());
        }
        if ($conn->errno) $msg = 'Lỗi: ' . $conn->error;
        else { $ok = true; $installed = true; $msg = 'Cài đặt dữ liệu thành công!'; }
    }
}
$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cài đặt PinkPaw Pet Shop</title>
    <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <form method="post" class="auth-card">
        <div class="text-center mb-2"><img src="<?= $base ?>/assets/img/logo.svg" width="64" alt="" style="margin:auto"></div>
        <h1>Cài đặt PinkPaw</h1>
        <p class="sub">Tạo cơ sở dữ liệu <b><?= htmlspecialchars(DB_NAME) ?></b> và nạp dữ liệu mẫu</p>
        <?php if ($connError): ?>
            <div class="alert alert-error">Không kết nối được MySQL: <?= htmlspecialchars($connError) ?><br>Hãy bật MySQL trong XAMPP Control Panel rồi tải lại trang.</div>
        <?php else: ?>
            <?php if ($msg): ?><div class="alert <?= $ok ? 'alert-success' : 'alert-error' ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if ($ok): ?>
                <a href="<?= $base ?>/" class="btn btn-block">Vào cửa hàng</a>
                <a href="<?= $base ?>/login.php" class="btn btn-outline btn-block mt-2">Đăng nhập quản trị</a>
            <?php else: ?>
                <?php if ($installed): ?>
                    <div class="alert alert-info">Cơ sở dữ liệu đã tồn tại. Cài đặt lại sẽ <b>xoá toàn bộ dữ liệu hiện có</b>.</div>
                    <label class="checkbox mb-2"><input type="checkbox" name="confirm" value="1"> Tôi đồng ý ghi đè dữ liệu</label>
                <?php endif; ?>
                <button class="btn btn-block"><?= $installed ? 'Cài đặt lại dữ liệu mẫu' : 'Bắt đầu cài đặt' ?></button>
                <?php if ($installed): ?><a href="<?= $base ?>/" class="btn btn-outline btn-block mt-2">Bỏ qua, vào cửa hàng</a><?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
        <div class="demo-box">
            <b>Tài khoản mẫu</b><br>Quản trị: admin@petshop.vn / admin123<br>Khách hàng: khach@petshop.vn / 123456
        </div>
    </form>
</div>
</body>
</html>
