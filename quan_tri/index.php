<?php
$pageTitle = 'Tổng quan';
$pageScripts = ['quan_tri_tong_quan.js'];
include __DIR__ . '/_dau_trang.php';
?>
<div class="stat-grid" id="stats">
    <?php for ($i = 0; $i < 4; $i++): ?><div class="stat"><div class="sk-block" style="height:54px;width:100%"></div></div><?php endfor; ?>
</div>
<div class="admin-grid-2">
    <div class="card">
        <div class="flex-between">
            <div class="card-title mb-0"><?= icon('chart') ?> Doanh số</div>
            <select id="chart-days" class="form-control" style="width:auto;padding:6px 12px">
                <option value="7">7 ngày</option><option value="14">14 ngày</option><option value="30">30 ngày</option>
            </select>
        </div>
        <div class="bar-chart" id="chart"></div>
    </div>
    <div class="card"><div class="card-title"><?= icon('box') ?> Trạng thái đơn hàng</div><div id="status-list"></div></div>
</div>
<div class="admin-grid-2 mt-3">
    <div class="card">
        <div class="flex-between mb-2"><div class="card-title mb-0"><?= icon('box') ?> Đơn hàng mới</div><a class="link-more" href="<?= url('quan_tri/don_hang.php') ?>">Xem tất cả <?= icon('arrow', 16) ?></a></div>
        <div class="table-wrap" id="recent-orders"></div>
    </div>
    <div>
        <div class="card"><div class="card-title"><?= icon('star') ?> Bán chạy tháng này</div><p class="muted" style="margin:-8px 0 12px;font-size:13px">Tính theo đơn hoàn thành, khớp với doanh thu tháng này</p><div id="top-products"></div></div>
        <div class="card"><div class="card-title"><?= icon('refresh') ?> Sắp hết hàng (≤ 5)</div><div id="low-stock"></div></div>
    </div>
</div>
<?php include __DIR__ . '/_chan_trang.php'; ?>
