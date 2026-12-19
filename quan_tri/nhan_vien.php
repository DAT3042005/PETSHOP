<?php
$adminOnly = true; // chỉ quản trị viên
$pageTitle = 'Nhân viên';
$pageScripts = ['quan_tri_them_sua_xoa.js'];
include __DIR__ . '/_dau_trang.php';
?>
<div class="admin-grid-2">
    <div class="card">
        <p class="muted mt-0">Nhân viên được vào trang quản trị để xử lý đơn hàng, sản phẩm, danh mục, thương hiệu, đánh giá và liên hệ. Chỉ quản trị viên mới quản lý được khách hàng, nhân viên và mã giảm giá.</p>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nhân viên</th><th>Liên hệ</th><th>Ngày tạo</th><th>Hoạt động</th><th></th></tr></thead>
                <tbody id="crud-rows"><tr><td colspan="5"><div class="loading">Đang tải...</div></td></tr></tbody>
            </table>
        </div>
    </div>
    <form class="card" id="crud-form" style="align-self:start" autocomplete="off">
        <div class="card-title"><span id="crud-title">Thêm mới</span> nhân viên</div>
        <div class="form-group"><label>Họ và tên *</label><input name="name" class="form-control" required></div>
        <div class="form-group"><label>Email đăng nhập *</label><input type="email" name="email" class="form-control" required autocomplete="off"></div>
        <div class="form-group"><label>Số điện thoại</label><input name="phone" class="form-control" placeholder="0912345678"></div>
        <div class="form-group"><label>Mật khẩu</label><input type="password" name="password" class="form-control" minlength="6" autocomplete="new-password">
            <div class="form-hint">Ít nhất 6 ký tự. Khi sửa, để trống nếu không đổi mật khẩu.</div></div>
        <div class="flex"><button type="submit" class="btn">Thêm mới</button><button type="button" class="btn btn-outline" id="crud-cancel" hidden>Huỷ</button></div>
    </form>
</div>
<script>
    // GET|POST /api/admin/staff · PUT|PATCH|DELETE /api/admin/staff/{id}
    document.addEventListener('DOMContentLoaded', () => adminCrud({
        listPath: '/admin/staff', basePath: '/admin/staff', toggleField: 'status',
        emptyText: 'Chưa có nhân viên nào.',
        columns: [
            u => `<div class="flex"><div class="avatar">${esc(u.name[0])}</div><b>${esc(u.name)}</b></div>`,
            u => `${esc(u.email)}<br><small class="muted">${esc(u.phone || '—')}</small>`,
            u => fmtDate(u.created_at, false),
        ],
        fill: (f, u) => { f.name.value = u.name; f.email.value = u.email; f.phone.value = u.phone || ''; f.password.value = ''; },
    }));
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
