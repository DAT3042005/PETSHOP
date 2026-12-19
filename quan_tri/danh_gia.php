<?php
$pageTitle = 'Đánh giá sản phẩm';
include __DIR__ . '/_dau_trang.php';
?>
<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Sản phẩm</th><th>Khách hàng</th><th>Đánh giá</th><th>Ngày</th><th>Hiển thị</th><th></th></tr></thead>
            <tbody id="rows"><tr><td colspan="6"><div class="loading">Đang tải...</div></td></tr></tbody>
        </table>
    </div>
    <nav class="pagination" id="pages"></nav>
</div>
<script>
    // GET /api/admin/reviews  ·  PATCH|DELETE /api/admin/reviews/{id}
    document.addEventListener('DOMContentLoaded', () => {
        let page = 1;
        async function load() {
            try {
                const { data } = await API.get('/admin/reviews', { page });
                $('#rows').innerHTML = data.items.map(r => `<tr data-id="${r.id}">
                    <td style="max-width:240px"><div class="flex"><img class="thumb" src="${esc(r.product.image_url)}" alt=""><a target="_blank" href="${esc(r.product.url)}">${esc(r.product.name)}</a></div></td>
                    <td>${esc(r.user_name)}</td>
                    <td style="max-width:340px">${stars(r.rating)}<br>${esc(r.comment || '')}</td>
                    <td><small>${fmtDate(r.created_at, false)}</small></td>
                    <td><label class="switch"><input type="checkbox" data-toggle ${r.status ? 'checked' : ''}><span></span></label></td>
                    <td><button class="btn btn-danger btn-icon" data-del>${icon('trash', 16)}</button></td>
                </tr>`).join('') || '<tr><td colspan="6" class="text-center muted">Chưa có đánh giá nào.</td></tr>';
                renderPagination($('#pages'), data.pagination, (p) => { page = p; load(); });
            } catch (e) { toast(e.message, 'error'); }
        }
        $('#rows').addEventListener('change', async (e) => {
            if (!e.target.matches('[data-toggle]')) return;
            try { const r = await API.patch('/admin/reviews/' + e.target.closest('tr').dataset.id, { status: e.target.checked }); toast(r.message); }
            catch (err) { toast(err.message, 'error'); }
        });
        $('#rows').addEventListener('click', async (e) => {
            if (!e.target.closest('[data-del]') || !confirm('Xoá đánh giá này?')) return;
            try { const r = await API.del('/admin/reviews/' + e.target.closest('tr').dataset.id); toast(r.message); load(); }
            catch (err) { toast(err.message, 'error'); }
        });
        load();
    });
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
