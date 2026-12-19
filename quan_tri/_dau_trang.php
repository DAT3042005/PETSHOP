<?php
require_once __DIR__ . '/../thanh_phan/khoi_tao.php';
// Trang đặt $adminOnly = true trước khi include thì chỉ quản trị viên được vào; còn lại nhân viên cũng vào được
empty($adminOnly) ? require_staff() : require_admin();
$admin = current_user();
$isAdmin = $admin['role'] === 'admin';
$cur = basename($_SERVER['SCRIPT_NAME']);
$badge = db()->query("SELECT (SELECT COUNT(*) FROM orders WHERE status = 'pending') AS orders,
    (SELECT COUNT(*) FROM contacts WHERE is_read = 0) AS messages,
    (SELECT COUNT(*) FROM products WHERE stock <= 5) AS low")->fetch();
$nav = [
    ['index.php', 'chart', 'Tổng quan', null, ['index.php']],
    ['don_hang.php', 'box', 'Đơn hàng', $badge['orders'], ['don_hang.php', 'chi_tiet_don_hang.php']],
    ['san_pham.php', 'store', 'Sản phẩm', $badge['low'] ?: null, ['san_pham.php', 'them_sua_san_pham.php']],
    ['danh_muc.php', 'grid', 'Danh mục', null, ['danh_muc.php']],
    ['thuong_hieu.php', 'tag', 'Thương hiệu', null, ['thuong_hieu.php']],
    ['danh_gia.php', 'star', 'Đánh giá', null, ['danh_gia.php']],
    ['tin_nhan.php', 'mail', 'Liên hệ', $badge['messages'], ['tin_nhan.php']],
];
// Mục chỉ quản trị viên thấy
if ($isAdmin) {
    array_push($nav,
        ['khach_hang.php', 'users', 'Khách hàng', null, ['khach_hang.php']],
        ['nhan_vien.php', 'user', 'Nhân viên', null, ['nhan_vien.php']],
        ['ma_giam_gia.php', 'gift', 'Mã giảm giá', null, ['ma_giam_gia.php']]
    );
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Quản trị') ?> | Quản trị <?= e(SITE_NAME) ?></title>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('tai_nguyen/css/style.css') ?>?v=<?= filemtime(ROOT_PATH . '/tai_nguyen/css/style.css') ?>">
    <link rel="icon" href="<?= url('tai_nguyen/hinh_anh/logo.svg') ?>">
</head>
<body class="admin-body" data-base="<?= e(BASE_URL) ?>">
<div class="admin-layout">
    <aside class="admin-side">
        <a href="<?= url('quan_tri/') ?>" class="logo">
            <img src="<?= url('tai_nguyen/hinh_anh/logo.svg') ?>" alt="" width="40" height="40">
            <span>Pink<b>Paw</b><small>QUẢN TRỊ</small></span>
        </a>
        <nav class="admin-nav">
            <?php foreach ($nav as [$href, $ic, $label, $count, $pages]): ?>
                <a href="<?= url('quan_tri/' . $href) ?>" class="<?= in_array($cur, $pages) ? 'active' : '' ?>">
                    <?= icon($ic, 19) ?> <?= $label ?><?php if ($count): ?><span class="count"><?= (int)$count ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <div class="nav-label">Khác</div>
            <a href="<?= url() ?>"><?= icon('home', 19) ?> Xem cửa hàng</a>
            <a href="<?= url('dang_xuat.php') ?>" data-logout><?= icon('logout', 19) ?> Đăng xuất</a>
        </nav>
    </aside>
    <main class="admin-main">
        <div class="admin-top">
            <h1><?= e($pageTitle ?? 'Quản trị') ?></h1>
            <div class="admin-user"><div class="avatar"><?= e(mb_substr($admin['name'], 0, 1)) ?></div><div><?= e($admin['name']) ?><br><small class="muted"><?= e(role_label($admin['role'])) ?></small></div></div>
        </div>
        <div class="toast-wrap" id="toasts">
            <?php foreach (get_flashes() as $f): ?><div class="toast toast-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
        </div>
