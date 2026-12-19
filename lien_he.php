<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
$u = current_user();
$pageTitle = 'Liên hệ';
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head"><div class="container"><div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>Liên hệ</span></div><h1>Liên hệ với PinkPaw</h1></div></div>
<div class="container contact-grid">
    <div class="card contact-info">
        <div class="card-title">Thông tin cửa hàng</div>
        <div><div class="fi"><?= icon('map') ?></div><div><b>Địa chỉ</b><br><span class="muted"><?= e(SITE_ADDRESS) ?></span></div></div>
        <div><div class="fi"><?= icon('phone') ?></div><div><b>Hotline</b><br><span class="muted"><?= e(SITE_PHONE) ?> (8:00 – 21:00)</span></div></div>
        <div><div class="fi"><?= icon('mail') ?></div><div><b>Email</b><br><span class="muted"><?= e(SITE_EMAIL) ?></span></div></div>
        <div><div class="fi"><?= icon('message') ?></div><div><b>Tư vấn dinh dưỡng</b><br><span class="muted">Đội ngũ của chúng tôi sẵn sàng tư vấn chế độ ăn phù hợp cho từng bé.</span></div></div>
    </div>
    <!-- POST /api/contacts -->
    <form class="card" data-api="/contacts" data-success="reset">
        <div class="card-title"><?= icon('message') ?> Gửi tin nhắn cho chúng tôi</div>
        <div data-form-alert hidden></div>
        <div class="form-row">
            <div class="form-group"><label>Họ và tên *</label><input name="name" class="form-control" value="<?= e($u['name'] ?? '') ?>" required></div>
            <div class="form-group"><label>Số điện thoại</label><input name="phone" class="form-control" value="<?= e($u['phone'] ?? '') ?>"></div>
        </div>
        <div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" value="<?= e($u['email'] ?? '') ?>" required></div>
        <div class="form-group"><label>Nội dung *</label><textarea name="message" class="form-control" required placeholder="Bạn cần tư vấn về sản phẩm nào?"></textarea></div>
        <button class="btn">Gửi liên hệ</button>
    </form>
</div>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
