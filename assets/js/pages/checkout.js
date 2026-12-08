// Thanh toán: GET /api/cart để hiển thị tóm tắt; form gửi POST /api/orders (xử lý bởi data-api trong main.js)
(async () => {
    try {
        const { data: c } = await API.get('/cart');
        if (!c.items.length) {
            toastAfterReload('Giỏ hàng trống, hãy chọn sản phẩm trước khi thanh toán.', 'error');
            location.href = url('cart.php');
            return;
        }
        $('#checkout-summary').innerHTML = `
            <div class="card-title">Đơn hàng (${c.count} sản phẩm)</div>
            ${c.items.map(it => `<div class="mini-item"><img src="${esc(it.product.image_url)}" alt="">
                <div class="mi-name">${esc(it.product.name)}<div class="muted" style="font-size:13px">x${it.quantity}</div></div>
                <strong>${money(it.line_total)}</strong></div>`).join('')}
            <hr style="border:0;border-top:1px solid var(--border);margin:12px 0">
            <div class="summary-row"><span>Tạm tính</span><span>${money(c.subtotal)}</span></div>
            ${c.discount ? `<div class="summary-row text-pink"><span>Giảm giá (${esc(c.coupon.code)})</span><span>−${money(c.discount)}</span></div>` : ''}
            <div class="summary-row"><span>Phí vận chuyển</span><span>${c.shipping_fee ? money(c.shipping_fee) : 'Miễn phí'}</span></div>
            <div class="summary-row total"><span>Tổng cộng</span><span>${money(c.total)}</span></div>
            <button type="submit" class="btn btn-block mt-2">${icon('check')} Đặt hàng</button>
            <a href="${url('cart.php')}" class="btn btn-outline btn-block mt-2">Quay lại giỏ hàng</a>`;
    } catch (e) { toast(e.message, 'error'); }
})();
