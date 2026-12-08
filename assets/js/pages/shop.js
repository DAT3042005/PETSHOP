// Trang danh sách sản phẩm: GET /api/products, /api/categories, /api/brands
(() => {
    const KEYS = ['q', 'pet', 'category', 'brand', 'sale', 'featured', 'min', 'max', 'sort', 'page'];
    const params = new URLSearchParams(location.search);
    const state = {};
    KEYS.forEach(k => state[k] = params.get(k) || '');
    // Tương thích link cũ ?cat=
    if (params.get('cat')) state.category = params.get('cat');

    let categories = [], brands = [];

    const searchBox = $('.search-box input');
    if (searchBox) searchBox.value = state.q;
    $('#sort').value = state.sort || 'newest';
    $('#f-price [name=min]').value = state.min;
    $('#f-price [name=max]').value = state.max;

    function syncUrl() {
        const q = new URLSearchParams(Object.entries(state).filter(([, v]) => v));
        history.replaceState(null, '', location.pathname + (q.toString() ? '?' + q : ''));
    }

    function set(changes, resetPage = true) {
        Object.assign(state, changes);
        if (resetPage) state.page = '';
        syncUrl();
        renderFilters();
        load();
    }

    function title() {
        const cat = categories.find(c => c.slug === state.category || String(c.id) === state.category);
        if (state.q) return `Kết quả tìm kiếm: “${state.q}”`;
        if (state.sale) return 'Sản phẩm khuyến mãi';
        if (cat) return cat.name;
        if (state.featured) return 'Sản phẩm nổi bật';
        if (state.pet) return state.pet === 'dog' ? 'Thức ăn cho chó' : 'Thức ăn cho mèo';
        return 'Tất cả sản phẩm';
    }

    function renderFilters() {
        $$('#f-pet a').forEach(a => a.classList.toggle('active', a.dataset.value === state.pet));
        $('#f-category').innerHTML = categories
            .filter(c => !state.pet || c.pet_type === state.pet || c.pet_type === 'both')
            .map(c => `<a href="#" data-cat="${c.slug}" class="${state.category === c.slug ? 'active' : ''}">${esc(c.name)} <small>${c.product_count}</small></a>`).join('');
        $('#f-brand').innerHTML = brands.filter(b => b.product_count)
            .map(b => `<a href="#" data-brand="${b.slug}" class="${state.brand === b.slug ? 'active' : ''}">${esc(b.name)} <small>${b.product_count}</small></a>`).join('');
        $('#f-sale').classList.toggle('active', !!state.sale);
        $('#f-featured').classList.toggle('active', !!state.featured);
        const t = title();
        $('#shop-title').textContent = t;
        document.title = t + ' | PinkPaw Pet Shop';
    }

    function chips(total) {
        const c = [`<span class="muted">Tìm thấy <strong>${total}</strong> sản phẩm</span>`];
        const chip = (label, keys) => `<span class="chip">${esc(label)} <a href="#" data-clear="${keys}">✕</a></span>`;
        if (state.q) c.push(chip('“' + state.q + '”', 'q'));
        if (state.brand) c.push(chip(brands.find(b => b.slug === state.brand)?.name || state.brand, 'brand'));
        if (state.min || state.max) c.push(chip((state.min ? money(state.min) : '0₫') + ' – ' + (state.max ? money(state.max) : '∞'), 'min,max'));
        if (state.sale) c.push(chip('Giảm giá', 'sale'));
        if (state.featured) c.push(chip('Nổi bật', 'featured'));
        $('#shop-chips').innerHTML = c.join('');
    }

    let reqId = 0;
    async function load() {
        const my = ++reqId;
        $('#shop-grid').innerHTML = skeleton(6);
        try {
            const { data } = await API.get('/products', { ...state, limit: 12 });
            if (my !== reqId) return;
            chips(data.pagination.total);
            $('#shop-grid').innerHTML = data.items.length
                ? data.items.map(p => productCard(p)).join('')
                : emptyBox('search', 'Không tìm thấy sản phẩm phù hợp', 'Thử thay đổi từ khoá hoặc bỏ bớt bộ lọc nhé.', `<a href="#" class="btn" data-clear="all">Xoá bộ lọc</a>`);
            $('#shop-grid').style.display = data.items.length ? '' : 'block';
            renderPagination($('#shop-pages'), data.pagination, (p) => { set({ page: String(p) }, false); window.scrollTo({ top: 0, behavior: 'smooth' }); });
        } catch (e) { $('#shop-grid').innerHTML = emptyBox('search', 'Không tải được sản phẩm', esc(e.message)); }
    }

    // Sự kiện bộ lọc
    document.addEventListener('click', (e) => {
        const a = e.target.closest('[data-set],[data-cat],[data-brand],[data-clear],#f-sale,#f-featured');
        if (!a) return;
        e.preventDefault();
        if (a.dataset.set) set({ pet: a.dataset.value, category: '' });
        else if (a.dataset.cat) set({ category: state.category === a.dataset.cat ? '' : a.dataset.cat });
        else if (a.dataset.brand) set({ brand: state.brand === a.dataset.brand ? '' : a.dataset.brand });
        else if (a.id === 'f-sale') set({ sale: state.sale ? '' : '1' });
        else if (a.id === 'f-featured') set({ featured: state.featured ? '' : '1' });
        else if (a.dataset.clear === 'all') { KEYS.forEach(k => state[k] = ''); if (searchBox) searchBox.value = ''; set({}); }
        else {
            const ch = {};
            a.dataset.clear.split(',').forEach(k => ch[k] = '');
            if (ch.q !== undefined && searchBox) searchBox.value = '';
            if (ch.min !== undefined) { $('#f-price [name=min]').value = ''; $('#f-price [name=max]').value = ''; }
            set(ch);
        }
    });
    $('#sort').addEventListener('change', (e) => set({ sort: e.target.value }));
    $('#f-price').addEventListener('submit', (e) => {
        e.preventDefault();
        set({ min: e.target.min.value, max: e.target.max.value });
    });
    // Ô tìm kiếm trên header: tìm ngay không tải lại trang
    $('.search-box')?.addEventListener('submit', (e) => { e.preventDefault(); set({ q: searchBox.value.trim() }); });

    Promise.all([API.get('/categories'), API.get('/brands')]).then(([c, b]) => {
        categories = c.data; brands = b.data;
        renderFilters();
    });
    renderFilters();
    load();
})();
