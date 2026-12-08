<?php
$pageTitle = 'Tổng quan';
$pageScripts = ['admin-dashboard.js'];
include __DIR__ . '/_header.php';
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
        <div class="flex-between mb-2"><div class="card-title mb-0"><?= icon('box') ?> Đơn hàng mới</div><a class="link-more" href="<?= url('admin/orders.php') ?>">Xem tất cả <?= icon('arrow', 16) ?></a></div>
        <div class="table-wrap" id="recent-orders"></div>
    </div>
    <div>
        <div class="card"><div class="card-title"><?= icon('star') ?> Bán chạy nhất</div><div id="top-products"></div></div>
        <div class="card"><div class="card-title"><?= icon('refresh') ?> Sắp hết hàng (≤ 5)</div><div id="low-stock"></div></div>
    </div>
</div>
<?php include __DIR__ . '/_footer.php'; ?>
