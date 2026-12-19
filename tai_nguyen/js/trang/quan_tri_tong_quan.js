// Tổng quan quản trị: GET /api/admin/stats?days=
(() => {
    const kfmt = (n) => n >= 1e6 ? (n / 1e6).toFixed(1).replace('.0', '') + 'tr' : Math.round(n / 1000) + 'k';
    // Sản phẩm đã bị xoá (id = null) thì chỉ hiện tên, không có link sửa
    const mini = (p, right) => `<div class="mini-item"><img src="${esc(p.image_url)}" alt="">
        ${p.id ? `<a class="mi-name" href="${url('quan_tri/them_sua_san_pham.php?id=' + p.id)}">${esc(p.name)}</a>` : `<span class="mi-name">${esc(p.name)}</span>`}${right}</div>`;

    async function load(days = 7) {
        try {
            const { data } = await API.get('/admin/stats', { days });
            const s = data.summary;
            $('#stats').innerHTML = `
                <div class="stat"><div class="si">💰</div><div><strong>${money(s.revenue)}</strong><span>Doanh thu (đơn hoàn thành)</span></div></div>
                <div class="stat"><div class="si">📅</div><div><strong>${money(s.revenue_month)}</strong><span>Doanh thu tháng này</span></div></div>
                <div class="stat"><div class="si">📦</div><div><strong>${s.orders}</strong><span>Đơn hàng · <b class="text-pink">${s.pending_orders} chờ xử lý</b></span></div></div>
                <div class="stat"><div class="si">👥</div><div><strong>${s.customers}</strong><span>Khách hàng · ${s.products} sản phẩm</span></div></div>`;

            const max = Math.max(1, ...data.chart.map(d => d.revenue));
            const showLabel = data.chart.length <= 14;
            $('#chart').innerHTML = data.chart.map((d, i) => `
                <div class="bc" title="${d.label}: ${money(d.revenue)} · ${d.orders} đơn">
                    <div class="bar" style="height:${Math.max(2, Math.round(d.revenue * 100 / max))}%">${d.revenue && showLabel ? `<span>${kfmt(d.revenue)}</span>` : ''}</div>
                    <small>${showLabel || i % 5 === 0 ? d.label : '&nbsp;'}</small>
                </div>`).join('');

            const total = data.orders_by_status.reduce((a, b) => a + b.count, 0) || 1;
            $('#status-list').innerHTML = data.orders_by_status.map(x => `
                <div class="summary-row"><a href="${url('quan_tri/don_hang.php?status=' + x.status)}">${statusBadge(x.status)}</a><b>${x.count}</b></div>
                <div class="progress" style="margin:0 0 6px"><div style="width:${Math.round(x.count * 100 / total)}%"></div></div>`).join('');

            $('#recent-orders').innerHTML = `<table class="table">
                <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
                <tbody>${data.recent_orders.map(o => `<tr>
                    <td><a class="text-pink" href="${url('quan_tri/chi_tiet_don_hang.php?id=' + o.id)}"><b>${esc(o.code)}</b></a></td>
                    <td>${esc(o.customer_name)}<br><small class="muted">${esc(o.phone)}</small></td>
                    <td><b>${money(o.total)}</b></td><td>${statusBadge(o.status)}</td><td><small>${fmtDate(o.created_at)}</small></td>
                </tr>`).join('')}</tbody></table>`;

            $('#top-products').innerHTML = data.top_products.length
                ? data.top_products.map(p => mini(p, `<span class="pill" title="Doanh thu: ${money(p.revenue)}">${p.sold} đã bán</span>`)).join('')
                : '<p class="muted mb-0">Tháng này chưa có đơn hoàn thành.</p>';
            $('#low-stock').innerHTML = data.low_stock.length
                ? data.low_stock.map(p => mini(p, `<span class="low-stock">Còn ${p.stock}</span>`)).join('')
                : '<p class="muted mb-0">Tất cả sản phẩm đều đủ hàng 🎉</p>';
        } catch (e) { toast(e.message, 'error'); }
    }
    $('#chart-days').addEventListener('change', (e) => load(e.target.value));
    load();
})();
