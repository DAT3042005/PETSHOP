<?php
$adminOnly = true; // chỉ quản trị viên
$pageTitle = 'Mã giảm giá';
$pageScripts = ['quan_tri_them_sua_xoa.js'];
include __DIR__ . '/_dau_trang.php';
?>
<div class="admin-grid-2">
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mã</th><th>Giảm</th><th>Đơn tối thiểu</th><th>Đã dùng</th><th>Hết hạn</th><th>Bật</th><th></th></tr></thead>
                <tbody id="crud-rows"><tr><td colspan="7"><div class="loading">Đang tải...</div></td></tr></tbody>
            </table>
        </div>
    </div>
    <form class="card" id="crud-form" style="align-self:start">
        <div class="card-title"><span id="crud-title">Thêm mới</span> mã giảm giá</div>
        <div class="form-group"><label>Mã *</label><input name="code" class="form-control" required style="text-transform:uppercase"></div>
        <div class="form-row">
            <div class="form-group"><label>Loại</label><select name="type" class="form-control"><option value="percent">Phần trăm (%)</option><option value="fixed">Số tiền (₫)</option></select></div>
            <div class="form-group"><label>Giá trị *</label><input type="number" name="value" min="1" class="form-control" required></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Đơn tối thiểu (₫)</label><input type="number" name="min_order" min="0" value="0" class="form-control"></div>
            <div class="form-group"><label>Lượt dùng tối đa</label><input type="number" name="max_uses" min="0" value="0" class="form-control"><div class="form-hint">0 = không giới hạn</div></div>
        </div>
        <div class="form-group"><label>Ngày hết hạn</label><input type="date" name="expires_at" class="form-control"></div>
        <div class="flex"><button type="submit" class="btn">Thêm mới</button><button type="button" class="btn btn-outline" id="crud-cancel" hidden>Huỷ</button></div>
    </form>
</div>
<script>
    // GET|POST /api/admin/coupons · PUT|PATCH|DELETE /api/admin/coupons/{id}
    document.addEventListener('DOMContentLoaded', () => adminCrud({
        listPath: '/admin/coupons', basePath: '/admin/coupons', toggleField: 'status',
        columns: [
            c => `<b class="text-pink">${esc(c.code)}</b>`,
            c => c.type === 'percent' ? c.value + '%' : money(c.value),
            c => money(c.min_order),
            c => `${c.used} / ${c.max_uses || '∞'}`,
            c => (c.expires_at ? fmtDate(c.expires_at, false) : 'Không') + (c.expired ? ' <span class="pill red">Hết hạn</span>' : ''),
        ],
        fill: (f, c) => { f.code.value = c.code; f.type.value = c.type; f.value.value = c.value; f.min_order.value = c.min_order; f.max_uses.value = c.max_uses; f.expires_at.value = c.expires_at || ''; },
    }));
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
