<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
$admin = current_user();
$cur = basename($_SERVER['SCRIPT_NAME']);
$badge = db()->query("SELECT (SELECT COUNT(*) FROM orders WHERE status = 'pending') AS orders,
    (SELECT COUNT(*) FROM contacts WHERE is_read = 0) AS messages,
    (SELECT COUNT(*) FROM products WHERE stock <= 5) AS low")->fetch();
$nav = [
    ['index.php', 'chart', 'Tổng quan', null, ['index.php']],
    ['orders.php', 'box', 'Đơn hàng', $badge['orders'], ['orders.php', 'order-view.php']],
    ['products.php', 'store', 'Sản phẩm', $badge['low'] ?: null, ['products.php', 'product-form.php']],
    ['categories.php', 'grid', 'Danh mục', null, ['categories.php']],
    ['brands.php', 'tag', 'Thương hiệu', null, ['brands.php']],
    ['customers.php', 'users', 'Khách hàng', null, ['customers.php']],
    ['coupons.php', 'gift', 'Mã giảm giá', null, ['coupons.php']],
    ['reviews.php', 'star', 'Đánh giá', null, ['reviews.php']],
    ['messages.php', 'mail', 'Liên hệ', $badge['messages'], ['messages.php']],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Quản trị') ?> | Quản trị <?= e(SITE_NAME) ?></title>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= filemtime(ROOT_PATH . '/assets/css/style.css') ?>">
    <link rel="icon" href="<?= url('assets/img/logo.svg') ?>">
</head>
<body class="admin-body" data-base="<?= e(BASE_URL) ?>">
<div class="admin-layout">
    <aside class="admin-side">
        <a href="<?= url('admin/') ?>" class="logo">
            <img src="<?= url('assets/img/logo.svg') ?>" alt="" width="40" height="40">
            <span>Pink<b>Paw</b><small>QUẢN TRỊ</small></span>
        </a>
        <nav class="admin-nav">
            <?php foreach ($nav as [$href, $ic, $label, $count, $pages]): ?>
                <a href="<?= url('admin/' . $href) ?>" class="<?= in_array($cur, $pages) ? 'active' : '' ?>">
                    <?= icon($ic, 19) ?> <?= $label ?><?php if ($count): ?><span class="count"><?= (int)$count ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <div class="nav-label">Khác</div>
            <a href="<?= url() ?>" target="_blank"><?= icon('home', 19) ?> Xem cửa hàng</a>
            <a href="<?= url('api-docs.php') ?>" target="_blank"><?= icon('grid', 19) ?> Tài liệu API</a>
            <a href="<?= url('logout.php') ?>" data-logout><?= icon('logout', 19) ?> Đăng xuất</a>
        </nav>
    </aside>
    <main class="admin-main">
        <div class="admin-top">
            <h1><?= e($pageTitle ?? 'Quản trị') ?></h1>
            <div class="admin-user"><div class="avatar"><?= e(mb_substr($admin['name'], 0, 1)) ?></div><?= e($admin['name']) ?></div>
        </div>
        <div class="toast-wrap" id="toasts">
            <?php foreach (get_flashes() as $f): ?><div class="toast toast-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
        </div>
