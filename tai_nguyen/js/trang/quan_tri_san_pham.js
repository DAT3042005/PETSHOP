// Quản lý sản phẩm: GET /api/admin/products, PATCH /api/admin/products/{id}, DELETE /api/admin/products/{id}
(() => {
    const form = $('#filter');
    const params = new URLSearchParams(location.search);
    let page = +params.get('page') || 1;
    ['q', 'stock'].forEach(k => form.elements[k].value = params.get(k) || '');

    API.get('/categories').then(({ data }) => {
        form.elements.category.innerHTML += data.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
        form.elements.category.value = params.get('category') || '';
    });

    async function load() {
        const query = { ...formToObject(form), page, limit: 15 };
        history.replaceState(null, '', '?' + new URLSearchParams(Object.entries(query).filter(([, v]) => v)));
        try {
            const { data } = await API.get('/admin/products', query);
            $('#count').textContent = `Có ${data.pagination.total} sản phẩm`;
            $('#rows').innerHTML = data.items.map(p => `
                <tr data-id="${p.id}">
                    <td><img class="thumb" src="${esc(p.image_url)}" alt=""></td>
                    <td style="max-width:280px"><b>${esc(p.name)}</b><br><small class="muted">${esc(p.brand?.name || '—')} · ${esc(p.weight || '')}</small></td>
                    <td>${esc(p.category.name)}</td>
                    <td><b class="text-pink">${money(p.final_price)}</b>${p.discount_percent ? `<br><del class="muted" style="font-size:12px">${money(p.price)}</del>` : ''}</td>
                    <td><input type="number" min="0" value="${p.stock}" data-stock class="form-control ${p.stock <= 5 ? 'low-stock' : ''}" style="width:80px;padding:6px 8px"></td>
                    <td>${p.sold}</td>
                    <td><label class="switch"><input type="checkbox" data-field="is_featured" ${p.is_featured ? 'checked' : ''}><span></span></label></td>
                    <td><label class="switch"><input type="checkbox" data-field="status" ${p.status ? 'checked' : ''}><span></span></label></td>
                    <td><div class="actions">
                        <a class="btn btn-light btn-icon" title="Xem" target="_blank" href="${esc(p.url)}">${icon('eye', 16)}</a>
                        <a class="btn btn-light btn-icon" title="Sửa" href="${url('quan_tri/them_sua_san_pham.php?id=' + p.id)}">${icon('edit', 16)}</a>
                        <button class="btn btn-danger btn-icon" title="Xoá" data-delete="${esc(p.name)}">${icon('trash', 16)}</button>
                    </div></td>
                </tr>`).join('') || '<tr><td colspan="9" class="text-center muted">Không có sản phẩm nào.</td></tr>';
            renderPagination($('#pages'), data.pagination, (p) => { page = p; load(); });
        } catch (e) { toast(e.message, 'error'); }
    }

    form.addEventListener('submit', (e) => { e.preventDefault(); page = 1; load(); });

    // Bật/tắt nổi bật, hiển thị & sửa nhanh tồn kho: PATCH
    $('#rows').addEventListener('change', async (e) => {
        const tr = e.target.closest('tr');
        const body = e.target.dataset.field ? { [e.target.dataset.field]: e.target.checked } : (e.target.dataset.stock !== undefined ? { stock: e.target.value } : null);
        if (!body) return;
        try {
            const r = await API.patch('/admin/products/' + tr.dataset.id, body);
            toast(r.message);
            if (body.stock !== undefined) e.target.classList.toggle('low-stock', r.data.stock <= 5);
        } catch (err) { toast(err.message, 'error'); load(); }
    });

    $('#rows').addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-delete]');
        if (!btn || !confirm(`Xoá sản phẩm “${btn.dataset.delete}”?`)) return;
        try {
            const r = await API.del('/admin/products/' + btn.closest('tr').dataset.id);
            toast(r.message);
            load();
        } catch (err) { toast(err.message, 'error'); }
    });

    load();
})();
