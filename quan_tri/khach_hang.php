<?php
$adminOnly = true; // chỉ quản trị viên
$pageTitle = 'Khách hàng';
include __DIR__ . '/_dau_trang.php';
?>
<div class="card">
    <form class="toolbar" id="filter">
        <input name="q" class="form-control" placeholder="Tên, email, số điện thoại...">
        <select name="role" class="form-control"><option value="">Tất cả quyền</option><option value="customer">Khách hàng</option><option value="staff">Nhân viên</option><option value="admin">Quản trị</option></select>
        <button class="btn btn-light"><?= icon('search', 16) ?> Tìm</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Khách hàng</th><th>Liên hệ</th><th>Đơn hàng</th><th>Đã chi tiêu</th><th>Quyền</th><th>Ngày tham gia</th><th>Trạng thái</th></tr></thead>
            <tbody id="rows"><tr><td colspan="7"><div class="loading">Đang tải...</div></td></tr></tbody>
        </table>
    </div>
    <nav class="pagination" id="pages"></nav>
</div>
<script>
    // GET /api/admin/customers  ·  PATCH /api/admin/customers/{id} {status|role}
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('filter');
        let page = 1;
        async function load() {
            try {
                const { data } = await API.get('/admin/customers', { ...formToObject(form), page });
                $('#rows').innerHTML = data.items.map(u => `<tr data-id="${u.id}">
                    <td><div class="flex"><div class="avatar">${esc(u.name[0])}</div><b>${esc(u.name)}</b></div></td>
                    <td>${esc(u.email)}<br><small class="muted">${esc(u.phone || '—')}</small></td>
                    <td>${u.order_count ? `<a class="text-pink" href="${url('quan_tri/don_hang.php?q=' + encodeURIComponent(u.phone || u.name))}"><b>${u.order_count}</b></a>` : 0}</td>
                    <td><b>${money(u.total_spent)}</b></td>
                    <td>${u.is_me ? '<span class="pill">Quản trị (bạn)</span>' : `<select class="form-control" data-role style="padding:5px 10px;width:auto">
                        <option value="customer" ${u.role === 'customer' ? 'selected' : ''}>Khách hàng</option>
                        <option value="staff" ${u.role === 'staff' ? 'selected' : ''}>Nhân viên</option>
                        <option value="admin" ${u.role === 'admin' ? 'selected' : ''}>Quản trị</option></select>`}</td>
                    <td>${fmtDate(u.created_at, false)}</td>
                    <td>${u.is_me ? '<span class="pill green">Hoạt động</span>' : `<label class="switch" title="Bật = hoạt động, tắt = khoá"><input type="checkbox" data-status ${u.status ? 'checked' : ''}><span></span></label>`}</td>
                </tr>`).join('') || '<tr><td colspan="7" class="text-center muted">Không có tài khoản nào.</td></tr>';
                renderPagination($('#pages'), data.pagination, (p) => { page = p; load(); });
            } catch (e) { toast(e.message, 'error'); }
        }
        $('#rows').addEventListener('change', async (e) => {
            const id = e.target.closest('tr').dataset.id;
            let body;
            if (e.target.matches('[data-role]')) {
                if (!confirm('Đổi quyền tài khoản này?')) { load(); return; }
                body = { role: e.target.value };
            } else if (e.target.matches('[data-status]')) {
                if (!confirm(e.target.checked ? 'Mở khoá tài khoản này?' : 'Khoá tài khoản này? Người dùng sẽ không đăng nhập được.')) { e.target.checked = !e.target.checked; return; }
                body = { status: e.target.checked };
            } else return;
            try { const r = await API.patch('/admin/customers/' + id, body); toast(r.message); }
            catch (err) { toast(err.message, 'error'); load(); }
        });
        form.addEventListener('submit', (e) => { e.preventDefault(); page = 1; load(); });
        load();
    });
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
