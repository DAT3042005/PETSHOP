<?php
$id = (int)($_GET['id'] ?? 0);
$pageTitle = 'Chi tiết đơn hàng';
include __DIR__ . '/_dau_trang.php';
?>
<div id="order-root" data-id="<?= $id ?>"><div class="loading">Đang tải đơn hàng...</div></div>
<script>
    // GET /api/admin/orders/{id}  ·  GET /api/admin/orders/{id}/history  ·   PATCH /api/admin/orders/{id}
    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('order-root');
        const id = root.dataset.id;

        function render(o, statuses, history) {
            document.querySelector('.admin-top h1').textContent = 'Đơn hàng ' + o.code;
            const cancelled = o.status === 'cancelled';
            root.innerHTML = `
            <div class="admin-grid-2">
                <div>
                    <div class="card">
                        <div class="flex-between mb-2"><div class="card-title mb-0">Sản phẩm trong đơn</div>${statusBadge(o.status)}</div>
                        <div class="table-wrap"><table class="table">
                            <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th class="text-right">Thành tiền</th></tr></thead>
                            <tbody>${o.items.map(it => `<tr>
                                <td><div class="flex"><img class="thumb" src="${esc(it.image_url)}" alt=""><b>${esc(it.product_name)}</b></div></td>
                                <td>${money(it.price)}</td><td>${it.quantity}</td><td class="text-right"><b>${money(it.line_total)}</b></td></tr>`).join('')}</tbody>
                        </table></div>
                        <div style="max-width:340px;margin-left:auto">
                            <div class="summary-row"><span>Tạm tính</span><span>${money(o.subtotal)}</span></div>
                            ${o.discount ? `<div class="summary-row text-pink"><span>Giảm giá (${esc(o.coupon_code)})</span><span>−${money(o.discount)}</span></div>` : ''}
                            <div class="summary-row"><span>Phí vận chuyển</span><span>${money(o.shipping_fee)}</span></div>
                            <div class="summary-row total"><span>Tổng cộng</span><span>${money(o.total)}</span></div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-title">Thông tin giao hàng</div>
                        <dl class="pd-attrs mb-0">
                            <dt>Người nhận</dt><dd>${esc(o.customer_name)}</dd><dt>Điện thoại</dt><dd>${esc(o.phone)}</dd>
                            <dt>Email</dt><dd>${esc(o.email || '—')}</dd><dt>Địa chỉ</dt><dd>${esc(o.address)}</dd>
                            <dt>Ghi chú</dt><dd>${esc(o.note || '—')}</dd><dt>Đặt lúc</dt><dd>${fmtDate(o.created_at)}</dd>
                            ${o.updated_at ? `<dt>Cập nhật</dt><dd>${fmtDate(o.updated_at)}</dd>` : ''}
                        </dl>
                    </div>
                </div>
                <div>
                    <form class="card" id="status-form">
                        <div class="card-title">Cập nhật đơn hàng</div>
                        <div class="form-group"><label>Trạng thái đơn</label>
                            <select name="status" class="form-control" ${cancelled ? 'disabled' : ''}>
                                ${Object.entries(statuses).map(([k, v]) => `<option value="${k}" ${o.status === k ? 'selected' : ''}>${v}</option>`).join('')}
                            </select>
                            <div class="form-hint">Chọn “Đã huỷ” sẽ tự động hoàn lại tồn kho.</div></div>
                        <div class="form-group"><label>Thanh toán (${o.payment_method === 'bank' ? 'Chuyển khoản' : 'COD'})</label>
                            <select name="payment_status" class="form-control">
                                <option value="unpaid" ${o.payment_status === 'unpaid' ? 'selected' : ''}>Chưa thanh toán</option>
                                <option value="paid" ${o.payment_status === 'paid' ? 'selected' : ''}>Đã thanh toán</option>
                            </select></div>
                        <button class="btn btn-block">Lưu thay đổi</button>
                    </form>
                    <div class="card"><div class="card-title">Lịch sử đơn hàng</div>
                        ${history.map(h => `<div class="flex-between mb-2"><div>${statusBadge(h.new_status)}<br><small class="muted">${h.changed_by ? esc(h.changed_by.name) : 'Không rõ người đổi'}</small></div>
                            <small class="muted">${fmtDate(h.created_at)}</small></div>`).join('') || '<p class="muted mb-0">Chưa có dữ liệu.</p>'}</div>
                    ${o.customer ? `<div class="card"><div class="card-title">Khách hàng</div>
                        <div class="flex"><div class="avatar">${esc(o.customer.name[0])}</div><div><b>${esc(o.customer.name)}</b><br><small class="muted">${esc(o.customer.email)}</small></div></div>
                        <p class="muted mt-2 mb-0">Đã đặt ${o.customer.order_count} đơn hàng · <a class="text-pink" href="${url('quan_tri/don_hang.php?q=' + encodeURIComponent(o.customer.phone || o.customer.name))}">Xem các đơn</a></p></div>` : ''}
                    <div class="flex"><a href="${url('quan_tri/don_hang.php')}" class="btn btn-outline">← Danh sách đơn</a><button type="button" class="btn btn-light" onclick="window.print()">In đơn</button></div>
                </div>
            </div>`;

            document.getElementById('status-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const body = formToObject(e.target);
                if (body.status === 'cancelled' && o.status !== 'cancelled' && !confirm('Huỷ đơn này? Số lượng sản phẩm sẽ được hoàn lại kho.')) return;
                try { const r = await API.patch('/admin/orders/' + id, body); toast(r.message); load(); }
                catch (err) { toast(err.message, 'error'); }
            });
        }

        async function load() {
            try {
                const [r, h] = await Promise.all([API.get('/admin/orders/' + id), API.get('/admin/orders/' + id + '/history')]);
                render(r.data, r.statuses, h.data.items);
            }
            catch (e) { root.innerHTML = emptyBox('box', 'Không tìm thấy đơn hàng', esc(e.message), `<a href="${url('quan_tri/don_hang.php')}" class="btn">Về danh sách</a>`); }
        }
        load();
    });
</script>
<?php include __DIR__ . '/_chan_trang.php'; ?>
