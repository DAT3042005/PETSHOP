<?php
$pageTitle = 'Liên hệ từ khách hàng';
include __DIR__ . '/_dau_trang.php';
?>
<div id="list"><div class="loading">Đang tải...</div></div>
<script>
    // GET /api/admin/contacts  ·  PATCH|DELETE /api/admin/contacts/{id}
    document.addEventListener('DOMContentLoaded', () => {
        const list = document.getElementById('list');
        async function load() {
            try {
                const { data } = await API.get('/admin/contacts');
                list.innerHTML = data.length ? data.map(m => `
                    <div class="card" data-id="${m.id}" style="${m.is_read ? '' : 'border-color:var(--pink-400);background:var(--pink-50)'}">
                        <div class="flex-between">
                            <div class="flex"><div class="avatar">${esc(m.name[0])}</div>
                                <div><b>${esc(m.name)}</b> ${m.is_read ? '' : '<span class="pill">Mới</span>'}<br>
                                <small class="muted"><a href="mailto:${esc(m.email)}">${esc(m.email)}</a>${m.phone ? ' · ' + esc(m.phone) : ''} · ${fmtDate(m.created_at)}</small></div></div>
                            <div class="actions">
                                <button class="btn btn-light btn-sm" data-read="${m.is_read ? 0 : 1}">${m.is_read ? 'Đánh dấu chưa đọc' : 'Đánh dấu đã đọc'}</button>
                                <button class="btn btn-danger btn-icon" data-del>${icon('trash', 16)}</button>
                            </div>
                        </div>
                        <p class="mt-2 mb-0" style="white-space:pre-line">${esc(m.message)}</p>
                    </div>`).join('') : emptyBox('mail', 'Chưa có liên hệ nào');
            } catch (e) { toast(e.message, 'error'); }
        }
        list.addEventListener('click', async (e) => {
            const card = e.target.closest('[data-id]'); if (!card) return;
            try {
                const read = e.target.closest('[data-read]');
                if (read) { await API.patch('/admin/contacts/' + card.dataset.id, { is_read: read.dataset.read === '1' }); load(); }
                else if (e.target.closest('[data-del]') && confirm('Xoá liên hệ này?')) { const r = await API.del('/admin/contacts/' + card.dataset.id); toast(r.message); load(); }
            } catch (err) { toast(err.message, 'error'); }
        });
        load();
    });
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
