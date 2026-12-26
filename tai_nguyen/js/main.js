/* =========================================================
   PinkPaw – Thư viện dùng chung: gọi REST API + render giao diện
   ========================================================= */
const BASE = document.body.dataset.base || '';
const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';

// ---------------- REST API client ----------------
class ApiError extends Error {
    constructor(message, status, errors, data) { super(message); this.status = status; this.errors = errors; this.data = data; }
}

const API = {
    base: BASE + '/api',
    async request(method, path, body, opts = {}) {
        const headers = { 'Accept': 'application/json', 'X-CSRF-Token': CSRF };
        let payload;
        if (body instanceof FormData) payload = body;
        else if (body !== undefined && body !== null) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
        let url = this.base + path;
        if (opts.query) {
            const q = new URLSearchParams(Object.entries(opts.query).filter(([, v]) => v !== '' && v !== null && v !== undefined && v !== false));
            if ([...q].length) url += (url.includes('?') ? '&' : '?') + q;
        }
        const res = await fetch(url, { method, headers, body: payload, credentials: 'same-origin' });
        let json;
        try { json = await res.json(); } catch { throw new ApiError('Máy chủ trả về dữ liệu không hợp lệ.', res.status); }
        if (!res.ok || !json.success) {
            if (res.status === 401 && opts.redirectOn401 !== false) {
                toastAfterReload(json.message || 'Vui lòng đăng nhập để tiếp tục.', 'error');
                location.href = BASE + '/dang_nhap.php?next=' + encodeURIComponent(location.pathname + location.search);
            }
            throw new ApiError(json.message || 'Có lỗi xảy ra.', res.status, json.errors, json);
        }
        return json;
    },
    get(path, query, opts = {}) { return this.request('GET', path, null, { ...opts, query }); },
    post(path, body, opts) { return this.request('POST', path, body ?? {}, opts); },
    put(path, body, opts) { return this.request('PUT', path, body ?? {}, opts); },
    patch(path, body, opts) { return this.request('PATCH', path, body ?? {}, opts); },
    del(path, opts) { return this.request('DELETE', path, null, opts); },
};

// ---------------- Tiện ích ----------------
const $ = (s, root = document) => root.querySelector(s);
const $$ = (s, root = document) => [...root.querySelectorAll(s)];
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const money = (n) => Number(n || 0).toLocaleString('vi-VN') + '₫';
const fmtDate = (s, withTime = true) => {
    const d = new Date(String(s).replace(' ', 'T'));
    const p = (n) => String(n).padStart(2, '0');
    return (withTime ? p(d.getHours()) + ':' + p(d.getMinutes()) + ' ' : '') + p(d.getDate()) + '/' + p(d.getMonth() + 1) + '/' + d.getFullYear();
};
const url = (p = '') => BASE + '/' + String(p).replace(/^\//, '');

const ICONS = {
    cart: '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
    heart: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.8 1-1a5.5 5.5 0 0 0 0-7.8z"/>',
    trash: '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>',
    edit: '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    eye: '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    check: '<path d="M20 6L9 17l-5-5"/>',
    search: '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/>',
    box: '<path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/>',
    arrow: '<path d="M5 12h14M12 5l7 7-7 7"/>',
    refresh: '<path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.5 9a9 9 0 0 1 14.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0 0 20.5 15"/>',
    mail: '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="M22 6l-10 7L2 6"/>',
};
const icon = (n, s = 18) => `<svg class="icon" width="${s}" height="${s}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">${ICONS[n] || ''}</svg>`;

function stars(rating, size = 14) {
    let h = `<span class="stars" title="${Number(rating || 0).toFixed(1)}/5">`;
    for (let i = 1; i <= 5; i++) {
        const cls = rating >= i ? 'on' : (rating >= i - 0.5 ? 'half' : '');
        h += `<svg class="${cls}" width="${size}" height="${size}" viewBox="0 0 24 24"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg>`;
    }
    return h + '</span>';
}

const STATUS_LABELS = { pending: 'Chờ xác nhận', confirmed: 'Đã xác nhận', shipping: 'Đang giao', completed: 'Hoàn thành', cancelled: 'Đã huỷ' };
const statusBadge = (s) => `<span class="status status-${esc(s)}">${esc(STATUS_LABELS[s] || s)}</span>`;

function productCard(p, opts = {}) {
    return `<div class="product-card">
        <div class="pc-thumb">
            ${p.discount_percent ? `<span class="badge-sale">-${p.discount_percent}%</span>` : ''}
            ${p.stock <= 0 ? '<span class="badge-out">Hết hàng</span>' : ''}
            <button class="pc-like ${p.liked ? 'active' : ''}" data-wishlist="${p.id}" ${opts.removeOnUnlike ? 'data-remove-card="1"' : ''} title="Yêu thích">${icon('heart')}</button>
            <a href="${esc(p.url)}"><img src="${esc(p.image_url)}" alt="${esc(p.name)}" loading="lazy"></a>
        </div>
        <div class="pc-body">
            <div class="pc-meta">
                <span class="pc-brand">${esc(p.brand?.name || '')}</span>
                <span class="pc-pet">${p.pet_type === 'dog' ? 'Chó' : 'Mèo'}</span>
            </div>
            <a href="${esc(p.url)}" class="pc-name">${esc(p.name)}</a>
            <div class="pc-weight">${esc(p.weight || '')}${p.sold ? ' · Đã bán ' + p.sold : ''}</div>
            ${p.review_count ? `<div class="pc-weight">${stars(p.rating, 12)} (${p.review_count})</div>` : ''}
            <div class="pc-foot">
                <div class="pc-price"><strong>${money(p.final_price)}</strong>${p.discount_percent ? `<del>${money(p.price)}</del>` : ''}</div>
                <button class="btn-cart" data-add-cart="${p.id}" ${p.stock <= 0 ? 'disabled' : ''} title="Thêm vào giỏ">${icon('cart')}</button>
            </div>
        </div>
    </div>`;
}

function skeleton(n = 4) {
    return Array.from({ length: n }, () => '<div class="product-card skeleton"><div class="pc-thumb"></div><div class="pc-body"><div class="sk-line"></div><div class="sk-line short"></div></div></div>').join('');
}

function renderPagination(el, pg, onPage) {
    if (!el) return;
    if (!pg || pg.pages <= 1) { el.innerHTML = ''; return; }
    el.innerHTML = Array.from({ length: pg.pages }, (_, i) => `<a href="#" data-page="${i + 1}" class="${i + 1 === pg.page ? 'active' : ''}">${i + 1}</a>`).join('');
    el.onclick = (e) => { const a = e.target.closest('[data-page]'); if (!a) return; e.preventDefault(); onPage(+a.dataset.page); };
}

function emptyBox(iconName, title, text = '', btn = '') {
    return `<div class="empty">${icon(iconName, 54)}<h3>${title}</h3>${text ? `<p class="muted">${text}</p>` : ''}${btn}</div>`;
}

function formToObject(form) {
    const o = {};
    new FormData(form).forEach((v, k) => {
        if (v instanceof File) return;
        if (k.endsWith('[]')) { (o[k.slice(0, -2)] ||= []).push(v); return; }
        o[k] = v;
    });
    $$('input[type=checkbox][name]', form).forEach(cb => { if (!cb.name.endsWith('[]')) o[cb.name] = cb.checked; });
    return o;
}

function showFormErrors(form, err) {
    $$('.field-error', form).forEach(e => e.remove());
    $$('.is-invalid', form).forEach(e => e.classList.remove('is-invalid'));
    const box = $('[data-form-alert]', form);
    if (box) { box.className = 'alert alert-error'; box.textContent = err.message; box.hidden = false; }
    Object.entries(err.errors || {}).forEach(([k, msg]) => {
        const inp = form.querySelector(`[name="${k}"]`);
        if (!inp) return;
        inp.classList.add('is-invalid');
        inp.insertAdjacentHTML('afterend', `<div class="field-error">${esc(msg)}</div>`);
    });
}

// ---------------- Toast ----------------
function toast(msg, type = 'success') {
    if (!msg) return;
    let wrap = document.getElementById('toasts');
    if (!wrap) { wrap = document.createElement('div'); wrap.id = 'toasts'; wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
    const t = document.createElement('div');
    t.className = 'toast toast-' + type;
    t.textContent = msg;
    wrap.appendChild(t);
    autoHide(t);
}
function autoHide(t) { setTimeout(() => { t.classList.add('hide'); setTimeout(() => t.remove(), 400); }, 3200); }
$$('.toast').forEach(autoHide);

// Lưu thông báo qua lần tải trang
function toastAfterReload(msg, type = 'success') { sessionStorage.setItem('toast', JSON.stringify([msg, type])); }
const pending = sessionStorage.getItem('toast');
if (pending) { sessionStorage.removeItem('toast'); const [m, t] = JSON.parse(pending); toast(m, t); }

function setCartCount(n) {
    $$('[data-cart-count]').forEach(el => { el.textContent = n; el.classList.remove('bump'); void el.offsetWidth; el.classList.add('bump'); });
}

// ---------------- Hành vi toàn cục ----------------

// Thêm vào giỏ: POST /api/cart/items
document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-add-cart]');
    if (!btn) return;
    ev.preventDefault();
    const qtyInput = btn.dataset.qtyInput ? $(btn.dataset.qtyInput) : null;
    btn.disabled = true;
    try {
        const r = await API.post('/cart/items', { product_id: +btn.dataset.addCart, quantity: qtyInput ? +qtyInput.value || 1 : 1 });
        setCartCount(r.data.count);
        if (btn.dataset.redirect) location.href = btn.dataset.redirect; else toast(r.message);
        document.dispatchEvent(new CustomEvent('cart:changed', { detail: r.data }));
    } catch (e) { if (e.status !== 401) toast(e.message, 'error'); }
    btn.disabled = false;
});

// Yêu thích: POST /api/wishlist  |  DELETE /api/wishlist/{id}
document.addEventListener('click', async (ev) => {
    const btn = ev.target.closest('[data-wishlist]');
    if (!btn) return;
    ev.preventDefault();
    const id = btn.dataset.wishlist;
    const liked = btn.classList.contains('active');
    try {
        const r = liked ? await API.del('/wishlist/' + id) : await API.post('/wishlist', { product_id: +id });
        toast(r.message);
        $$(`[data-wishlist="${id}"]`).forEach(b => b.classList.toggle('active', r.data.liked));
        if (!r.data.liked && btn.dataset.removeCard) {
            btn.closest('.product-card')?.remove();
            document.dispatchEvent(new Event('wishlist:changed'));
        }
    } catch (e) { if (e.status !== 401) toast(e.message, 'error'); }
});

// Đăng xuất: POST /api/auth/logout
document.addEventListener('click', async (ev) => {
    const a = ev.target.closest('[data-logout]');
    if (!a) return;
    ev.preventDefault();
    try { const r = await API.post('/auth/logout'); toastAfterReload(r.message); } catch (e) { /* bỏ qua */ }
    location.href = url('index.php');
});

/**
 * Form gửi thẳng tới REST API:
 * <form data-api="/path" data-method="PUT" data-success="reload|redirect|reset|none" data-confirm="...">
 */
document.addEventListener('submit', async (ev) => {
    const form = ev.target;
    if (form.dataset.confirm && !confirm(form.dataset.confirm)) { ev.preventDefault(); return; }
    if (!form.dataset.api) return;
    ev.preventDefault();
    const btn = form.querySelector('button[type=submit], button:not([type])');
    btn && (btn.disabled = true);
    try {
        const method = (form.dataset.method || 'POST').toUpperCase();
        const data = formToObject(form);
        delete data.csrf;
        const r = await API.request(method, form.dataset.api, method === 'GET' ? null : data, { redirectOn401: form.dataset.no401 === undefined });
        $$('.field-error', form).forEach(e => e.remove());
        const alertBox = $('[data-form-alert]', form);
        if (alertBox) alertBox.hidden = true;
        const after = form.dataset.success || 'toast';
        form.dispatchEvent(new CustomEvent('api:success', { detail: r }));
        if (after === 'reload') { toastAfterReload(r.message); location.reload(); }
        else if (after === 'redirect') { toastAfterReload(r.message); location.href = r.redirect || form.dataset.redirect || url(); }
        else { toast(r.message); if (after === 'reset') form.reset(); }
    } catch (e) {
        showFormErrors(form, e);
        toast(e.message, 'error');
    }
    btn && (btn.disabled = false);
});

// Nút tăng/giảm số lượng
document.addEventListener('click', (ev) => {
    const b = ev.target.closest('.qty button');
    if (!b) return;
    ev.preventDefault();
    const input = b.parentElement.querySelector('input');
    const max = parseInt(input.max || '999', 10);
    let v = parseInt(input.value || '1', 10) + (b.dataset.step === '-1' ? -1 : 1);
    v = Math.max(parseInt(input.min || '1', 10), Math.min(max, v));
    input.value = v;
    input.dispatchEvent(new Event('change', { bubbles: true }));
});

// Gợi ý khi gõ tìm kiếm: GET /api/search/suggest?q=
(() => {
    const box = $('[data-suggest]');
    const input = box?.closest('form').elements.q;
    if (!box || !input) return;
    let timer, last = '';
    const hide = () => { box.hidden = true; };

    async function load() {
        const q = input.value.trim();
        last = q;
        if (q.length < 2) return hide();
        try {
            const { data: d } = await API.get('/search/suggest', { q, limit: 5 });
            if (q !== last || document.activeElement !== input) return; // đã gõ tiếp hoặc rời ô tìm kiếm, bỏ kết quả cũ
            const tag = (type, items) => items.map(x => `<a class="ss-tag" href="${url('san_pham.php?' + type + '=' + encodeURIComponent(x.slug))}">${esc(x.name)}</a>`).join('');
            const tags = tag('category', d.categories) + tag('brand', d.brands);
            box.innerHTML = (tags ? `<div class="ss-tags">${tags}</div>` : '') + d.products.map(p => `
                <a class="ss-item" href="${url('chi_tiet_san_pham.php?slug=' + encodeURIComponent(p.slug))}">
                    <img src="${esc(p.image_url)}" alt=""><span>${esc(p.name)}</span><b>${money(p.final_price)}</b></a>`).join('')
                || '<div class="ss-empty">Không có gợi ý phù hợp.</div>';
            box.hidden = false;
        } catch { hide(); } // gợi ý lỗi thì thôi, vẫn tìm kiếm bình thường được
    }
    input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 250); });
    input.addEventListener('focus', () => { if (box.innerHTML && input.value.trim() === last && last.length >= 2) box.hidden = false; });
    // Phím mũi tên để chọn gợi ý, Esc để đóng
    input.form.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { hide(); return; }
        if (box.hidden || !['ArrowDown', 'ArrowUp'].includes(e.key)) return;
        const list = [input, ...$$('a', box)];
        const i = list.indexOf(document.activeElement);
        if (i < 0) return;
        e.preventDefault();
        list[(i + (e.key === 'ArrowDown' ? 1 : -1) + list.length) % list.length].focus();
    });
    document.addEventListener('click', (e) => { if (!input.form.contains(e.target)) hide(); });
    input.form.addEventListener('focusout', (e) => { if (e.relatedTarget && !input.form.contains(e.relatedTarget)) hide(); });
})();

// Menu mobile
$('[data-toggle-nav]')?.addEventListener('click', () => $('[data-nav]')?.classList.toggle('open'));

// Tabs
$$('[data-tabs]').forEach(tabs => {
    $$('button', tabs).forEach(btn => btn.addEventListener('click', () => {
        $$('button', tabs).forEach(b => b.classList.toggle('active', b === btn));
        $$('.tab-panel').forEach(p => p.classList.toggle('active', p.id === btn.dataset.tab));
    }));
});
if (location.hash === '#reviews') document.querySelector('[data-tab="tab-reviews"]')?.click();

// Xem trước ảnh upload
$$('input[type=file][data-preview]').forEach(inp => inp.addEventListener('change', () => {
    const f = inp.files[0]; const img = $(inp.dataset.preview);
    if (f && img) img.src = URL.createObjectURL(f);
}));

// Tự tạo slug
const slugify = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/g, 'd').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
document.addEventListener('input', (ev) => {
    if (ev.target.matches('[data-slug-target]')) { ev.target.dataset.touched = 1; return; }
    if (!ev.target.matches('[data-slug-source]')) return;
    const t = ev.target.form?.querySelector('[data-slug-target]');
    if (t && !t.dataset.touched) t.value = slugify(ev.target.value);
});
