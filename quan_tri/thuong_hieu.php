<?php
$pageTitle = 'Thương hiệu';
$pageScripts = ['quan_tri_them_sua_xoa.js'];
include __DIR__ . '/_dau_trang.php';
?>
<div class="admin-grid-2">
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Thương hiệu</th><th>Slug</th><th>Sản phẩm</th><th></th></tr></thead>
                <tbody id="crud-rows"><tr><td colspan="5"><div class="loading">Đang tải...</div></td></tr></tbody>
            </table>
        </div>
    </div>
    <form class="card" id="crud-form" style="align-self:start">
        <div class="card-title"><span id="crud-title">Thêm mới</span> thương hiệu</div>
        <div class="form-group"><label>Tên thương hiệu *</label><input name="name" class="form-control" required></div>
        <div class="flex"><button type="submit" class="btn">Thêm mới</button><button type="button" class="btn btn-outline" id="crud-cancel" hidden>Huỷ</button></div>
    </form>
</div>
<script>
    // GET /api/brands · POST /api/admin/brands · PUT|DELETE /api/admin/brands/{id}
    document.addEventListener('DOMContentLoaded', () => adminCrud({
        listPath: '/brands', basePath: '/admin/brands',
        columns: [b => b.id, b => `<b>${esc(b.name)}</b>`, b => `<span class="muted">${esc(b.slug)}</span>`, b => b.product_count],
        fill: (f, b) => { f.name.value = b.name; },
    }));
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
