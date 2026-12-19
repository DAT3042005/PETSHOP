// Đơn hàng của tôi: GET /api/orders?status=
(() => {
    let status = new URLSearchParams(location.search).get('status') || '';
    const tabs = $('#order-tabs');
    const active = 'background:var(--pink-500);color:#fff';

    function renderTabs() {
        tabs.innerHTML = [['', 'Tất cả'], ...Object.entries(STATUS_LABELS)]
            .map(([k, v]) => `<a href="#" class="chip" data-status="${k}" style="${status === k ? active : ''}">${v}</a>`).join('');
    }

    async function load() {
        renderTabs();
        $('#order-list').innerHTML = '<div class="loading">Đang tải đơn hàng...</div>';
        try {
            const { data } = await API.get('/orders', { status });
            $('#order-list').innerHTML = data.length ? `
                <div class="table-wrap"><table class="table">
                    <thead><tr><th>Mã đơn</th><th>Ngày đặt</th><th>Sản phẩm</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
                    <tbody>${data.map(o => `<tr>
                        <td><b class="text-pink">${esc(o.code)}</b></td>
                        <td>${fmtDate(o.created_at)}</td>
                        <td><div class="flex"><img class="thumb" src="${esc(o.thumb_url)}" alt="">${o.item_count} sản phẩm</div></td>
                        <td><b>${money(o.total)}</b></td>
                        <td>${statusBadge(o.status)}</td>
                        <td><a href="${url('chi_tiet_don_hang.php?code=' + o.code)}" class="btn btn-light btn-sm">Chi tiết</a></td>
                    </tr>`).join('')}</tbody></table></div>`
                : emptyBox('box', 'Chưa có đơn hàng nào', '', `<a href="${url('san_pham.php')}" class="btn">Mua sắm ngay</a>`);
        } catch (e) { $('#order-list').innerHTML = emptyBox('box', 'Không tải được đơn hàng', esc(e.message)); }
    }

    tabs.addEventListener('click', (e) => {
        const a = e.target.closest('[data-status]');
        if (!a) return;
        e.preventDefault();
        status = a.dataset.status;
        history.replaceState(null, '', status ? '?status=' + status : location.pathname);
        load();
    });
    load();
})();
