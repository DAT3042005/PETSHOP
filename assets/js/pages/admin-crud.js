/**
 * Khung CRUD dùng chung cho trang quản trị (danh mục, thương hiệu, mã giảm giá).
 * Gọi: GET list → render bảng; POST {base} tạo mới; PUT {base}/{id} sửa; DELETE {base}/{id} xoá; PATCH {base}/{id} bật/tắt.
 */
function adminCrud({ listPath, basePath, columns, fill, toggleField, emptyText = 'Chưa có dữ liệu.' }) {
    const form = $('#crud-form');
    const titleEl = $('#crud-title');
    const cancelBtn = $('#crud-cancel');
    let rows = [];
    let editing = null;

    function resetForm() {
        editing = null;
        form.reset();
        $$('.field-error', form).forEach(e => e.remove());
        $$('[data-slug-target]', form).forEach(i => delete i.dataset.touched);
        titleEl.textContent = 'Thêm mới';
        cancelBtn.hidden = true;
        form.querySelector('button[type=submit]').textContent = 'Thêm mới';
    }

    async function load() {
        try {
            const r = await API.get(listPath);
            rows = Array.isArray(r.data) ? r.data : r.data.items;
            $('#crud-rows').innerHTML = rows.map(row => `
                <tr data-id="${row.id}">
                    ${columns.map(c => `<td>${c(row)}</td>`).join('')}
                    ${toggleField ? `<td><label class="switch"><input type="checkbox" data-toggle ${row[toggleField] ? 'checked' : ''}><span></span></label></td>` : ''}
                    <td><div class="actions">
                        <button class="btn btn-light btn-icon" data-edit title="Sửa">${icon('edit', 16)}</button>
                        <button class="btn btn-danger btn-icon" data-del title="Xoá">${icon('trash', 16)}</button>
                    </div></td>
                </tr>`).join('') || `<tr><td colspan="9" class="text-center muted">${emptyText}</td></tr>`;
        } catch (e) { toast(e.message, 'error'); }
    }

    $('#crud-rows').addEventListener('click', async (e) => {
        const tr = e.target.closest('tr[data-id]');
        if (!tr) return;
        const row = rows.find(x => String(x.id) === tr.dataset.id);
        if (e.target.closest('[data-edit]')) {
            editing = row.id;
            fill(form.elements, row);
            $$('[data-slug-target]', form).forEach(i => i.dataset.touched = 1);
            titleEl.textContent = 'Sửa #' + row.id;
            cancelBtn.hidden = false;
            form.querySelector('button[type=submit]').textContent = 'Cập nhật';
            form.scrollIntoView({ behavior: 'smooth' });
        } else if (e.target.closest('[data-del]')) {
            if (!confirm('Xoá mục này?')) return;
            try { const r = await API.del(`${basePath}/${row.id}`); toast(r.message); if (editing === row.id) resetForm(); load(); }
            catch (err) { toast(err.message, 'error'); }
        }
    });

    $('#crud-rows').addEventListener('change', async (e) => {
        if (!e.target.matches('[data-toggle]')) return;
        const id = e.target.closest('tr').dataset.id;
        try { const r = await API.patch(`${basePath}/${id}`, { [toggleField]: e.target.checked }); toast(r.message); }
        catch (err) { toast(err.message, 'error'); e.target.checked = !e.target.checked; }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const body = formToObject(form);
            const r = editing ? await API.put(`${basePath}/${editing}`, body) : await API.post(basePath, body);
            toast(r.message);
            resetForm();
            load();
        } catch (err) { showFormErrors(form, err); toast(err.message, 'error'); }
    });
    cancelBtn.addEventListener('click', resetForm);

    resetForm();
    load();
}
