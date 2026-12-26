// Giỏ hàng: GET /api/cart, PUT/DELETE /api/cart/items/{id}, DELETE /api/cart, POST/DELETE /api/cart/coupon, GET /api/coupons
(() => {
    const root = $('#cart-root');

    function render(c) {
        setCartCount(c.count);
        if (!c.items.length) {
            root.innerHTML = `<div style="margin:40px 0 60px">${emptyBox('cart', 'Giỏ hàng đang trống', 'Bé cưng đang chờ món ngon đó! Cùng chọn vài món nhé.', `<a href="${url('san_pham.php')}" class="btn">Tiếp tục mua sắm</a>`)}</div>`;
            return;
        }
        root.innerHTML = `
        <div class="cart-layout">
            <div>
                <div class="card">
                    <div class="card-title">${icon('cart')} ${c.count} sản phẩm</div>
                    ${c.items.map(it => `
                    <div class="cart-item" data-id="${it.product.id}">
                        <a href="${esc(it.product.url)}"><img src="${esc(it.product.image_url)}" alt=""></a>
                        <div>
                            <a class="ci-name" href="${esc(it.product.url)}">${esc(it.product.name)}</a>
                            <div class="muted" style="font-size:13px">${esc(it.product.weight || '')} · ${money(it.unit_price)}
                                ${it.unit_price < it.product.price ? `<del>${money(it.product.price)}</del>` : ''}</div>
                        </div>
                        <div class="qty sm">
                            <button type="button" data-step="-1">−</button>
                            <input type="number" value="${it.quantity}" min="0" max="${it.product.stock}" data-qty="${it.product.id}">
                            <button type="button" data-step="1">+</button>
                        </div>
                        <div class="ci-line">${money(it.line_total)}</div>
                        <button class="icon-btn" data-remove="${it.product.id}" title="Xoá">${icon('trash')}</button>
                    </div>`).join('')}
                </div>
                <div class="flex-between mt-2">
                    <a href="${url('san_pham.php')}" class="btn btn-outline">← Tiếp tục mua sắm</a>
                    <button class="btn btn-danger btn-sm" data-clear-cart>${icon('trash', 16)} Xoá giỏ hàng</button>
                </div>
            </div>
            <aside class="card">
                <div class="card-title">Tóm tắt đơn hàng</div>
                ${c.need_for_free_ship > 0
                    ? `<div class="ship-note">Mua thêm ${money(c.need_for_free_ship)} để được miễn phí giao hàng!
                        <div class="progress"><div style="width:${Math.min(100, Math.round(c.subtotal * 100 / c.free_ship_min))}%"></div></div></div>`
                    : '<div class="ship-note">🎉 Đơn hàng của bạn được miễn phí giao hàng!</div>'}
                <div class="summary-row"><span>Tạm tính</span><span>${money(c.subtotal)}</span></div>
                ${c.coupon
                    ? `<div class="summary-row text-pink"><span>Mã <b>${esc(c.coupon.code)}</b> <button class="icon-btn" style="display:inline;padding:0 4px" data-remove-coupon title="Gỡ mã">✕</button></span><span>−${money(c.discount)}</span></div>`
                    : `<form class="coupon-form" id="coupon-form"><input type="text" name="code" class="form-control" placeholder="Mã giảm giá" required><button class="btn btn-light">Áp dụng</button></form><div class="coupon-list" id="coupon-list"></div>`}
                <div class="summary-row"><span>Phí vận chuyển</span><span>${c.shipping_fee ? money(c.shipping_fee) : 'Miễn phí'}</span></div>
                <div class="summary-row total"><span>Tổng cộng</span><span>${money(c.total)}</span></div>
                <a href="${url('thanh_toan.php')}" class="btn btn-block mt-2">Tiến hành thanh toán ${icon('arrow')}</a>
            </aside>
        </div>`;
        if (c.coupon_error) toast(c.coupon_error, 'error');
        loadCoupons($('#coupon-list'));
    }

    // Các mã đang dùng được, bấm "Dùng" để áp dụng ngay
    async function loadCoupons(el) {
        if (!el) return;
        try {
            const { data } = await API.get('/coupons');
            el.innerHTML = data.map(m => `
                <div class="coupon-item ${m.usable ? '' : 'off'}">
                    <div><b>${esc(m.code)}</b> · giảm ${m.type === 'percent' ? m.value + '%' : money(m.value)}
                        <div class="muted">${m.usable ? 'Bạn được giảm ' + money(m.discount) : 'Mua thêm ' + money(m.need_more) + ' để dùng'}</div></div>
                    ${m.usable ? `<button type="button" class="btn btn-light btn-sm" data-use-coupon="${esc(m.code)}">Dùng</button>` : ''}
                </div>`).join('');
        } catch { el.remove(); } // không tải được danh sách thì vẫn nhập mã bằng tay được
    }

    async function run(promise) {
        try { const r = await promise; if (r.message) toast(r.message); render(r.data); }
        catch (e) { toast(e.message, 'error'); }
    }

    // Đổi số lượng (debounce)
    let timer;
    root.addEventListener('change', (e) => {
        const inp = e.target.closest('[data-qty]');
        if (!inp) return;
        clearTimeout(timer);
        timer = setTimeout(() => run(API.put('/cart/items/' + inp.dataset.qty, { quantity: +inp.value })), 350);
    });
    root.addEventListener('click', (e) => {
        const rm = e.target.closest('[data-remove]');
        if (rm) return run(API.del('/cart/items/' + rm.dataset.remove));
        if (e.target.closest('[data-clear-cart]') && confirm('Xoá toàn bộ giỏ hàng?')) return run(API.del('/cart'));
        const use = e.target.closest('[data-use-coupon]');
        if (use) return run(API.post('/cart/coupon', { code: use.dataset.useCoupon }));
        if (e.target.closest('[data-remove-coupon]')) return run(API.del('/cart/coupon'));
    });
    root.addEventListener('submit', (e) => {
        if (e.target.id !== 'coupon-form') return;
        e.preventDefault();
        run(API.post('/cart/coupon', { code: e.target.code.value }));
    });

    API.get('/cart').then(r => render(r.data)).catch(e => root.innerHTML = emptyBox('cart', 'Không tải được giỏ hàng', esc(e.message)));
})();
