<?php
$pageTitle = 'Danh mục';
$pageScripts = ['quan_tri_them_sua_xoa.js'];
include __DIR__ . '/_dau_trang.php';
?>
<div class="admin-grid-2">
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>#</th><th>Tên danh mục</th><th>Dành cho</th><th>Sản phẩm</th><th></th></tr></thead>
                <tbody id="crud-rows"><tr><td colspan="5"><div class="loading">Đang tải...</div></td></tr></tbody>
            </table>
        </div>
    </div>
    <form class="card" id="crud-form" style="align-self:start">
        <div class="card-title"><span id="crud-title">Thêm mới</span> danh mục</div>
        <div class="form-group"><label>Tên danh mục *</label><input name="name" class="form-control" required data-slug-source></div>
        <div class="form-group"><label>Slug</label><input name="slug" class="form-control" data-slug-target></div>
        <div class="form-group"><label>Dành cho</label>
            <select name="pet_type" class="form-control"><option value="dog">Chó</option><option value="cat">Mèo</option><option value="both">Chó & Mèo</option></select></div>
        <div class="form-group"><label>Mô tả</label><input name="description" class="form-control"></div>
        <div class="flex"><button type="submit" class="btn">Thêm mới</button><button type="button" class="btn btn-outline" id="crud-cancel" hidden>Huỷ</button></div>
    </form>
</div>
<script>
    // GET /api/categories · POST /api/admin/categories · PUT|DELETE /api/admin/categories/{id}
    document.addEventListener('DOMContentLoaded', () => {
        const pets = { dog: 'Chó', cat: 'Mèo', both: 'Chó & Mèo' };
        adminCrud({
            listPath: '/categories', basePath: '/admin/categories',
            columns: [
                c => c.id,
                c => `<b>${esc(c.name)}</b><br><small class="muted">${esc(c.description || '')}</small>`,
                c => `<span class="pill">${pets[c.pet_type]}</span>`,
                c => c.product_count,
            ],
            fill: (f, c) => { f.name.value = c.name; f.slug.value = c.slug; f.pet_type.value = c.pet_type; f.description.value = c.description || ''; },
        });
    });
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
