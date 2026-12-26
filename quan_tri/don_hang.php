<?php
$pageTitle = 'Đơn hàng';
include __DIR__ . '/_dau_trang.php';
?>
<div class="card">
    <div class="chips mb-3" id="status-tabs"></div>
    <form class="toolbar" id="filter">
        <input name="q" class="form-control" placeholder="Mã đơn, tên, SĐT...">
        <label class="muted">Từ</label><input type="date" name="from" class="form-control">
        <label class="muted">Đến</label><input type="date" name="to" class="form-control">
        <button class="btn btn-light"><?= icon('search', 16) ?> Lọc</button>
        <button type="button" class="btn btn-outline btn-sm" id="clear">Xoá lọc</button>
        <a class="btn btn-outline btn-sm" id="export" href="#">Xuất Excel (CSV)</a>
    </form>
    <p class="muted" id="summary"></p>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>SL</th><th>Tổng tiền</th><th>Thanh toán</th><th>Trạng thái</th><th>Ngày đặt</th><th></th></tr></thead>
            <tbody id="rows"><tr><td colspan="8"><div class="loading">Đang tải...</div></td></tr></tbody>
        </table>
    </div>
    <nav class="pagination" id="pages"></nav>
</div>
<script>
    // GET /api/admin/orders?status=&q=&from=&to=&page=  ·  GET /api/admin/orders/export  ·   PATCH /api/admin/orders/{id}
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('filter');
        const qp = new URLSearchParams(location.search);
        let status = qp.get('status') || '', page = 1;
        ['q', 'from', 'to'].forEach(k => form.elements[k].value = qp.get(k) || '');

        async function load() {
            const query = { status, ...formToObject(form), page };
            const filter = new URLSearchParams(Object.entries(query).filter(([k, v]) => v && k !== 'page'));
            history.replaceState(null, '', '?' + filter);
            $('#export').href = API.base + '/admin/orders/export?' + filter; // xuất đúng những đơn đang lọc
            try {
                const { data } = await API.get('/admin/orders', query);
                const all = Object.values(data.status_counts).reduce((a, b) => a + b, 0);
                const act = 'background:var(--pink-500);color:#fff';
                $('#status-tabs').innerHTML = `<a href="#" class="chip" data-s="" style="${!status ? act : ''}">Tất cả (${all})</a>` +
                    Object.entries(data.statuses).map(([k, v]) => `<a href="#" class="chip" data-s="${k}" style="${status === k ? act : ''}">${v} (${data.status_counts[k] || 0})</a>`).join('');
                $('#summary').innerHTML = `${data.pagination.total} đơn hàng · Tổng giá trị: <b class="text-pink">${money(data.total_value)}</b>`;
                $('#rows').innerHTML = data.items.map(o => `<tr data-id="${o.id}">
                    <td><b class="text-pink">${esc(o.code)}</b></td>
                    <td>${esc(o.customer_name)}<br><small class="muted">${esc(o.phone)}</small></td>
                    <td>${o.item_count}</td>
                    <td><b>${money(o.total)}</b></td>
                    <td>${o.payment_method === 'bank' ? 'Chuyển khoản' : 'COD'}<br>${o.payment_status === 'paid' ? '<span class="pill green">Đã TT</span>' : '<span class="pill gray">Chưa TT</span>'}</td>
                    <td>${o.status === 'cancelled' ? statusBadge('cancelled') : `<select class="form-control" data-quick style="padding:5px 8px;width:auto">
                        ${Object.entries(data.statuses).map(([k, v]) => `<option value="${k}" ${o.status === k ? 'selected' : ''}>${v}</option>`).join('')}</select>`}</td>
                    <td><small>${fmtDate(o.created_at)}</small></td>
                    <td><a href="${url('quan_tri/chi_tiet_don_hang.php?id=' + o.id)}" class="btn btn-light btn-sm">Chi tiết</a></td>
                </tr>`).join('') || '<tr><td colspan="8" class="text-center muted">Không có đơn hàng nào.</td></tr>';
                renderPagination($('#pages'), data.pagination, (p) => { page = p; load(); });
            } catch (e) { toast(e.message, 'error'); }
        }

        $('#status-tabs').addEventListener('click', (e) => {
            const a = e.target.closest('[data-s]'); if (!a) return;
            e.preventDefault(); status = a.dataset.s; page = 1; load();
        });
        $('#rows').addEventListener('change', async (e) => {
            if (!e.target.matches('[data-quick]')) return;
            const v = e.target.value;
            if (v === 'cancelled' && !confirm('Huỷ đơn này? Số lượng sản phẩm sẽ được hoàn lại kho.')) { load(); return; }
            try { const r = await API.patch('/admin/orders/' + e.target.closest('tr').dataset.id, { status: v }); toast(r.message); load(); }
            catch (err) { toast(err.message, 'error'); load(); }
        });
        form.addEventListener('submit', (e) => { e.preventDefault(); page = 1; load(); });
        $('#clear').addEventListener('click', () => { form.reset(); page = 1; load(); });
        load();
    });
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
