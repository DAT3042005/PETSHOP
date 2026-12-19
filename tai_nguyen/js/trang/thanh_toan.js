// Thanh toán: GET /api/cart để hiển thị tóm tắt; form gửi POST /api/orders (xử lý bởi data-api trong main.js)

// ---------- Chọn địa chỉ: Tỉnh/Thành phố -> Phường/Xã -> Số nhà, tên đường ----------
// Dữ liệu: tai_nguyen/du_lieu/vn-address.json = [{ n: "Thành phố Hà Nội", w: ["Phường Ba Đình", ...] }, ...]
(async () => {
    const selP = $('#addr-province'), selW = $('#addr-ward'), street = $('#addr-street');
    const hidden = $('#checkout-form [name="address"]');
    // Bỏ tiền tố để danh sách dễ đọc và gõ chữ cái đầu là nhảy tới đúng mục
    const short = s => s.replace(/^(Thành phố|Tỉnh|Phường|Xã|Đặc khu) /, '');
    const byName = (a, b) => short(a).localeCompare(short(b), 'vi');
    let data = [];

    const compose = () => {
        hidden.value = [street.value.trim(), selW.value, selP.value].filter(Boolean).join(', ');
    };

    const fillWards = (wardName = '') => {
        const p = data.find(x => x.n === selP.value);
        selW.disabled = !p;
        if (!p) { selW.innerHTML = '<option value="">Chọn tỉnh/thành trước</option>'; return; }
        // Nhóm theo loại: Phường / Xã / Đặc khu
        const groups = {};
        [...p.w].sort(byName).forEach(w => { (groups[w.split(' ')[0] === 'Đặc' ? 'Đặc khu' : w.split(' ')[0]] ||= []).push(w); });
        selW.innerHTML = '<option value="">-- Chọn phường/xã --</option>' + Object.entries(groups).map(([g, list]) =>
            `<optgroup label="${esc(g)}">${list.map(w => `<option value="${esc(w)}"${w === wardName ? ' selected' : ''}>${esc(short(w))}</option>`).join('')}</optgroup>`).join('');
    };

    try {
        const res = await fetch(url('tai_nguyen/du_lieu/vn-address.json'));
        data = await res.json();
    } catch (e) {
        selP.innerHTML = '<option value="">Không tải được danh sách tỉnh/thành</option>';
        return toast('Không tải được danh sách địa chỉ, vui lòng tải lại trang.', 'error');
    }
    selP.innerHTML = '<option value="">-- Chọn tỉnh/thành phố --</option>' +
        data.map(p => p.n).sort(byName).map(n => `<option value="${esc(n)}">${esc(short(n))}</option>`).join('');

    // Điền sẵn từ địa chỉ đã lưu nếu đúng dạng "số nhà, phường/xã, tỉnh/thành"
    let saved = hidden.value.trim();
    const p = data.find(x => saved === x.n || saved.endsWith(', ' + x.n));
    if (p) {
        selP.value = p.n;
        saved = saved.slice(0, -p.n.length).replace(/,\s*$/, '');
        const w = p.w.find(x => saved === x || saved.endsWith(', ' + x));
        if (w) saved = saved.slice(0, -w.length).replace(/,\s*$/, '');
        fillWards(w || '');
    }
    street.value = saved;
    compose();

    selP.addEventListener('change', () => { fillWards(); compose(); });
    selW.addEventListener('change', compose);
    street.addEventListener('input', compose);
})();

(async () => {
    try {
        const { data: c } = await API.get('/cart');
        if (!c.items.length) {
            toastAfterReload('Giỏ hàng trống, hãy chọn sản phẩm trước khi thanh toán.', 'error');
            location.href = url('gio_hang.php');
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
            <a href="${url('gio_hang.php')}" class="btn btn-outline btn-block mt-2">Quay lại giỏ hàng</a>`;
    } catch (e) { toast(e.message, 'error'); }
})();
