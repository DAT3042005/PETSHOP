<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_login();
$code = (string)($_GET['code'] ?? '');
$pageTitle = 'Đặt hàng thành công';
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="container">
    <div class="success-box">
        <div class="ok"><?= icon('check', 48) ?></div>
        <h1>Đặt hàng thành công!</h1>
        <p class="muted">Cảm ơn bạn đã tin tưởng PinkPaw. Chúng tôi sẽ liên hệ xác nhận đơn hàng trong thời gian sớm nhất.</p>
        <div class="card" style="text-align:left" id="success-info"><div class="loading">Đang tải...</div></div>
        <div class="hero-actions" style="justify-content:center">
            <a href="<?= url('chi_tiet_don_hang.php?code=' . urlencode($code)) ?>" class="btn">Xem đơn hàng</a>
            <a href="<?= url('san_pham.php') ?>" class="btn btn-outline">Tiếp tục mua sắm</a>
        </div>
    </div>
</div>
<script>
    // GET /api/orders/{code}
    document.addEventListener('DOMContentLoaded', async () => {
        const box = document.getElementById('success-info');
        try {
            const { data: o } = await API.get('/orders/<?= rawurlencode($code) ?>');
            box.innerHTML = `
                <div class="summary-row"><span>Mã đơn hàng</span><strong class="text-pink">${esc(o.code)}</strong></div>
                <div class="summary-row"><span>Tổng thanh toán</span><strong>${money(o.total)}</strong></div>
                <div class="summary-row"><span>Thanh toán</span><span>${esc(o.payment_label)}</span></div>
                ${o.payment_method === 'bank' ? `<div class="alert alert-info mt-2 mb-0">Vui lòng chuyển khoản <b>${money(o.total)}</b> tới <?= e(BANK_INFO) ?> với nội dung <b>${esc(o.code)}</b>.</div>` : ''}`;
        } catch (e) { box.innerHTML = `<div class="alert alert-error mb-0">${esc(e.message)}</div>`; }
    });
</script>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
