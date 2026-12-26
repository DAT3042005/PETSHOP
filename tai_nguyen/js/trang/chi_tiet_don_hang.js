// Chi tiết đơn: GET /api/orders/{code}; GET /api/orders/{code}/tracking; POST /api/orders/{code}/cancel; POST /api/orders/{code}/reorder
(() => {
    const root = $('#order-root');
    const code = root.dataset.code;

    function render(o, steps) {
        root.innerHTML = `
        <div class="card">
            <div class="flex-between mb-2"><div>Đặt lúc ${fmtDate(o.created_at)}</div>${statusBadge(o.status)}</div>
            ${o.status === 'cancelled' ? '<div class="alert alert-error">Đơn hàng này đã bị huỷ.</div>' : ''}
            <div class="order-track">${steps.map((s, i) => `
                <div class="ot-step ${s.done ? 'done' : ''}"><div class="dot">${s.done ? icon('check', 16) : i + 1}</div>${esc(s.label)}${s.time ? `<small>${fmtDate(s.time)}</small>` : ''}</div>`).join('')}</div>
        </div>
        <div class="card">
            <div class="card-title">${icon('box')} Sản phẩm</div>
            ${o.items.map(it => `<div class="mini-item">
                <img src="${esc(it.image_url)}" alt="">
                <div class="mi-name">${it.slug ? `<a href="${url('chi_tiet_san_pham.php?slug=' + encodeURIComponent(it.slug))}">${esc(it.product_name)}</a>` : esc(it.product_name)}
                    <div class="muted" style="font-size:13px">${money(it.price)} x ${it.quantity}</div></div>
                <strong>${money(it.line_total)}</strong>
                ${o.status === 'completed' && it.slug ? `<a class="btn btn-light btn-sm" href="${url('chi_tiet_san_pham.php?slug=' + encodeURIComponent(it.slug) + '#reviews')}">Đánh giá</a>` : ''}
            </div>`).join('')}
            <hr style="border:0;border-top:1px solid var(--border);margin:12px 0">
            <div class="summary-row"><span>Tạm tính</span><span>${money(o.subtotal)}</span></div>
            ${o.discount ? `<div class="summary-row text-pink"><span>Giảm giá (${esc(o.coupon_code)})</span><span>−${money(o.discount)}</span></div>` : ''}
            <div class="summary-row"><span>Phí vận chuyển</span><span>${o.shipping_fee ? money(o.shipping_fee) : 'Miễn phí'}</span></div>
            <div class="summary-row total"><span>Tổng cộng</span><span>${money(o.total)}</span></div>
        </div>
        <div class="card">
            <div class="card-title">Thông tin nhận hàng</div>
            <p class="mb-0"><b>${esc(o.customer_name)}</b> · ${esc(o.phone)}<br>${esc(o.address)}<br>
            <span class="muted">Thanh toán: ${esc(o.payment_label)} – ${o.payment_status === 'paid' ? '<span class="pill green">Đã thanh toán</span>' : '<span class="pill gray">Chưa thanh toán</span>'}</span>
            ${o.note ? `<br><span class="muted">Ghi chú: ${esc(o.note)}</span>` : ''}</p>
        </div>
        <div class="flex mt-2">
            <a href="${url('don_hang.php')}" class="btn btn-outline">← Danh sách đơn</a>
            <button class="btn btn-light" data-reorder>${icon('refresh', 16)} Mua lại</button>
            ${o.status === 'pending' ? '<button class="btn btn-danger" data-cancel>Huỷ đơn hàng</button>' : ''}
        </div>`;
    }

    root.addEventListener('click', async (e) => {
        try {
            if (e.target.closest('[data-cancel]')) {
                if (!confirm('Bạn chắc chắn muốn huỷ đơn hàng này?')) return;
                const r = await API.post(`/orders/${code}/cancel`);
                toast(r.message);
                load();
            } else if (e.target.closest('[data-reorder]')) {
                const r = await API.post(`/orders/${code}/reorder`);
                toastAfterReload(r.message);
                location.href = r.redirect;
            }
        } catch (err) { toast(err.message, 'error'); }
    });

    async function load() {
        const path = '/orders/' + encodeURIComponent(code);
        try {
            const [o, t] = await Promise.all([API.get(path), API.get(path + '/tracking')]);
            render(o.data, t.data.steps);
        }
        catch (e) { root.innerHTML = emptyBox('box', 'Không tìm thấy đơn hàng', esc(e.message), `<a href="${url('don_hang.php')}" class="btn">Về danh sách đơn</a>`); }
    }
    load();
})();
