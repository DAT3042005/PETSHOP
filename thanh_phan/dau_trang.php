<?php
/** @var string $pageTitle */
$pageTitle = $pageTitle ?? SITE_NAME;
$user = current_user();
$navCats = db()->query('SELECT id, name, slug, pet_type FROM categories ORDER BY id')->fetchAll();
$curPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('tai_nguyen/css/style.css') ?>?v=<?= filemtime(ROOT_PATH . '/tai_nguyen/css/style.css') ?>">
    <link rel="icon" href="<?= url('tai_nguyen/hinh_anh/logo.svg') ?>">
</head>
<body data-base="<?= e(BASE_URL) ?>">

<div class="topbar">
    <div class="container topbar-inner">
        <span><?= icon('truck', 15) ?> Miễn phí giao hàng cho đơn từ <?= money(FREE_SHIP_MIN) ?></span>
        <span class="hide-sm"><?= icon('phone', 15) ?> Hotline: <?= e(SITE_PHONE) ?></span>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <button class="menu-toggle" aria-label="Menu" data-toggle-nav><?= icon('menu', 24) ?></button>
        <a href="<?= url() ?>" class="logo">
            <img src="<?= url('tai_nguyen/hinh_anh/logo.svg') ?>" alt="" width="42" height="42">
            <span>Pink<b>Paw</b></span>
        </a>

        <form class="search-box" action="<?= url('san_pham.php') ?>" method="get">
            <input type="text" name="q" placeholder="Tìm thức ăn, pate, snack cho chó mèo..." value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit" aria-label="Tìm kiếm"><?= icon('search', 18) ?></button>
        </form>

        <div class="header-actions">
            <a href="<?= url('yeu_thich.php') ?>" class="h-action" title="Yêu thích"><?= icon('heart', 22) ?><span class="hide-sm">Yêu thích</span></a>
            <?php if ($user): ?>
                <div class="dropdown">
                    <button class="h-action"><?= icon('user', 22) ?><span class="hide-sm"><?= e(mb_strimwidth($user['name'], 0, 14, '…')) ?></span></button>
                    <div class="dropdown-menu">
                        <?php if (is_staff()): ?>
                            <a href="<?= url('quan_tri/') ?>"><?= icon('chart', 16) ?> Trang quản trị</a>
                        <?php endif; ?>
                        <a href="<?= url('tai_khoan.php') ?>"><?= icon('user', 16) ?> Tài khoản của tôi</a>
                        <a href="<?= url('don_hang.php') ?>"><?= icon('box', 16) ?> Đơn hàng của tôi</a>
                        <a href="<?= url('dang_xuat.php') ?>" data-logout><?= icon('logout', 16) ?> Đăng xuất</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= url('dang_nhap.php') ?>" class="h-action"><?= icon('user', 22) ?><span class="hide-sm">Đăng nhập</span></a>
            <?php endif; ?>
            <a href="<?= url('gio_hang.php') ?>" class="h-action cart-link" title="Giỏ hàng">
                <?= icon('cart', 22) ?><span class="cart-count" data-cart-count><?= cart_count() ?></span><span class="hide-sm">Giỏ hàng</span>
            </a>
        </div>
    </div>

    <nav class="main-nav" data-nav>
        <div class="container nav-inner">
            <a href="<?= url() ?>" class="<?= $curPage === 'index.php' ? 'active' : '' ?>">Trang chủ</a>
            <div class="nav-drop">
                <a href="<?= url('san_pham.php?pet=dog') ?>">Cho chó ▾</a>
                <div class="nav-drop-menu">
                    <?php foreach ($navCats as $c) if ($c['pet_type'] === 'dog'): ?>
                        <a href="<?= url('san_pham.php?category=' . $c['slug']) ?>"><?= e($c['name']) ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="nav-drop">
                <a href="<?= url('san_pham.php?pet=cat') ?>">Cho mèo ▾</a>
                <div class="nav-drop-menu">
                    <?php foreach ($navCats as $c) if ($c['pet_type'] === 'cat'): ?>
                        <a href="<?= url('san_pham.php?category=' . $c['slug']) ?>"><?= e($c['name']) ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <a href="<?= url('san_pham.php') ?>" class="<?= $curPage === 'san_pham.php' ? 'active' : '' ?>">Tất cả sản phẩm</a>
            <a href="<?= url('san_pham.php?sale=1') ?>">Khuyến mãi</a>
            <a href="<?= url('lien_he.php') ?>" class="<?= $curPage === 'lien_he.php' ? 'active' : '' ?>">Liên hệ</a>
        </div>
    </nav>
</header>

<div class="toast-wrap" id="toasts">
    <?php foreach (get_flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
</div>

<main class="site-main">
