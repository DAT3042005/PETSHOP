// Form sản phẩm: GET /api/categories, /api/brands, /api/admin/products/{id};
// POST /api/admin/uploads (ảnh) → POST /api/admin/products hoặc PUT /api/admin/products/{id}
(async () => {
    const form = $('#product-form');
    const id = +form.dataset.id;

    const [cats, brands] = await Promise.all([API.get('/categories'), API.get('/brands')]);
    form.elements.category_id.innerHTML += cats.data.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
    form.elements.brand_id.innerHTML += brands.data.map(b => `<option value="${b.id}">${esc(b.name)}</option>`).join('');

    if (id) {
        try {
            const { data: p } = await API.get('/admin/products/' + id);
            Object.entries({
                name: p.name, slug: p.slug, category_id: p.category.id, brand_id: p.brand?.id || '', pet_type: p.pet_type, weight: p.weight || '',
                price: p.price, sale_price: p.sale_price ?? '', short_desc: p.short_desc || '', description: p.description || '', stock: p.stock, image: p.image,
            }).forEach(([k, v]) => form.elements[k].value = v);
            form.elements.status.checked = p.status;
            form.elements.is_featured.checked = p.is_featured;
            form.elements.slug.dataset.touched = 1;
            $('#preview').src = p.image_url;
        } catch (e) {
            toastAfterReload(e.message, 'error');
            location.href = url('quan_tri/san_pham.php');
        }
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('button:not([type=button])');
        btn.disabled = true;
        try {
            const file = $('#image-file').files[0];
            if (file) {
                const fd = new FormData();
                fd.append('image', file);
                const up = await API.post('/admin/uploads', fd);
                form.elements.image.value = up.data.path;
            }
            const body = formToObject(form);
            const r = id ? await API.put('/admin/products/' + id, body) : await API.post('/admin/products', body);
            toastAfterReload(r.message);
            location.href = url('quan_tri/san_pham.php');
        } catch (err) {
            showFormErrors(form, err);
            toast(err.message, 'error');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
        btn.disabled = false;
    });
})();
