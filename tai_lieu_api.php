<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
require_once __DIR__ . '/api/routes.php';

$routes = build_router()->routes();
$groups = [];
$groupNames = [
    'products' => 'Sản phẩm', 'categories' => 'Danh mục', 'brands' => 'Thương hiệu', 'home' => 'Trang chủ', 'coupons' => 'Mã giảm giá',
    'contacts' => 'Liên hệ', 'auth' => 'Xác thực', 'account' => 'Tài khoản', 'cart' => 'Giỏ hàng', 'wishlist' => 'Yêu thích',
    'orders' => 'Đơn hàng (khách)', 'admin' => 'Quản trị', 'staff' => 'Nhân viên', '' => 'Chung',
    'shop' => 'Cửa hàng', 'search' => 'Tìm kiếm', 'filters' => 'Bộ lọc', 'compare' => 'So sánh', 'reports' => 'Báo cáo', 'inventory' => 'Kho hàng',
];
foreach ($routes as $r) {
    $seg = explode('/', trim(substr($r['path'], 4), '/'));
    $key = $seg[0] === 'admin' ? 'admin/' . ($seg[1] ?? '') : $seg[0];
    $groups[$key][] = $r;
}
$counts = array_count_values(array_column($routes, 'method'));
$accessLabel = ['public' => ['Công khai', 'gray'], 'user' => ['Cần đăng nhập', ''], 'staff' => ['Nhân viên', 'amber'], 'admin' => ['Chỉ quản trị viên', 'red']];

$pageTitle = 'Tài liệu REST API';
include __DIR__ . '/thanh_phan/dau_trang.php';
?>
<div class="page-head">
    <div class="container">
        <div class="breadcrumb"><a href="<?= url() ?>">Trang chủ</a> / <span>REST API</span></div>
        <h1>Tài liệu REST API – <?= count($routes) ?> endpoint</h1>
    </div>
</div>

<div class="container" style="padding:28px 0 60px">
    <div class="stat-grid">
        <?php foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $m): if (empty($counts[$m])) continue; ?>
            <div class="stat"><span class="api-badge m-<?= $m ?>"><?= $m ?></span><div><strong><?= $counts[$m] ?></strong><span>endpoint</span></div></div>
        <?php endforeach; ?>
    </div>

    <div class="card mb-3">
        <div class="card-title">Quy ước chung</div>
        <ul style="margin:0;padding-left:20px;line-height:1.9">
            <li>Base URL: <code><?= e((isset($_SERVER['HTTP_HOST']) ? 'http://' . $_SERVER['HTTP_HOST'] : '') . BASE_URL) ?>/api</code></li>
            <li>Gửi dữ liệu dạng JSON với header <code>Content-Type: application/json</code>. Upload ảnh dùng <code>multipart/form-data</code> + header <code>X-CSRF-Token</code> (lấy từ <code>GET /api/auth/csrf</code>).</li>
            <li>Phản hồi luôn có dạng <code>{"success": true|false, "message": "...", "data": ...}</code>; lỗi kiểm tra dữ liệu trả thêm <code>errors</code> theo từng trường.</li>
            <li>Mã HTTP: <code>200</code> OK · <code>201</code> Created · <code>401</code> chưa đăng nhập · <code>403</code> không có quyền · <code>404</code> không tìm thấy · <code>405</code> sai phương thức · <code>409</code> xung đột (hết hàng…) · <code>422</code> dữ liệu không hợp lệ · <code>500</code> lỗi máy chủ.</li>
            <li>Xác thực bằng session cookie: gọi <code>POST /api/auth/login</code> trước (Postman sẽ tự lưu cookie).</li>
            <li>Client không hỗ trợ PUT/PATCH/DELETE có thể gửi POST kèm <code>?_method=PUT</code> hoặc header <code>X-HTTP-Method-Override</code>.</li>
        </ul>
    </div>

    <div class="admin-grid-2" style="grid-template-columns:1.3fr 1fr;align-items:start">
        <div>
            <?php foreach ($groups as $key => $list):
                $name = str_starts_with($key, 'admin/') ? 'Quản trị · ' . ($groupNames[substr($key, 6)] ?? ucfirst(substr($key, 6))) : ($groupNames[$key] ?? $key); ?>
                <div class="card">
                    <div class="card-title"><?= e($name) ?> <span class="pill"><?= count($list) ?></span></div>
                    <table class="table">
                        <tbody>
                        <?php foreach ($list as $r): [$al, $ac] = $accessLabel[$r['access']]; ?>
                            <tr class="api-row" style="cursor:pointer" data-method="<?= $r['method'] ?>" data-path="<?= e(substr($r['path'], 4)) ?>" title="Bấm để thử">
                                <td style="width:80px"><span class="api-badge m-<?= $r['method'] ?>"><?= $r['method'] ?></span></td>
                                <td><code><b><?= e($r['path']) ?></b></code><br><small class="muted"><?= e($r['description']) ?></small></td>
                                <td style="width:120px"><span class="pill <?= $ac ?>"><?= $al ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card" style="position:sticky;top:140px">
            <div class="card-title">🧪 Thử API ngay</div>
            <form id="tryit">
                <div class="flex mb-2">
                    <select name="method" class="form-control" style="width:120px">
                        <?php foreach (['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as $m): ?><option><?= $m ?></option><?php endforeach; ?>
                    </select>
                    <input name="path" class="form-control" value="/products?limit=2" placeholder="/products">
                </div>
                <label class="label">Body (JSON)</label>
                <textarea name="body" class="form-control" style="min-height:110px;font-family:Consolas,monospace;font-size:13px" placeholder='{"email": "khach@petshop.vn", "password": "123456"}'></textarea>
                <button class="btn btn-block mt-2">Gửi request</button>
            </form>
            <div class="flex-between mt-2"><b>Phản hồi</b><span id="res-status" class="pill gray">—</span></div>
            <pre class="code mt-2" id="res-body">Bấm vào một endpoint bên trái hoặc nhập đường dẫn rồi gửi.</pre>
            <p class="muted mb-0" style="font-size:13px">Request dùng chung phiên đăng nhập của trình duyệt. Đổi <code>{id}</code>, <code>{key}</code>, <code>{code}</code> thành giá trị thật (VD: <code>/products/21</code>).</p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const f = document.getElementById('tryit');
        const samples = {
            'POST /auth/login': { email: 'khach@petshop.vn', password: '123456' },
            'POST /auth/register': { name: 'Khách mới', email: 'moi@example.com', phone: '0901234567', password: '123456', password_confirmation: '123456' },
            'POST /cart/items': { product_id: 21, quantity: 1 },
            'PUT /cart/items/{id}': { quantity: 2 },
            'POST /cart/coupon': { code: 'PINKPAW10' },
            'POST /wishlist': { product_id: 21 },
            'POST /orders': { customer_name: 'Nguyễn Thu Hà', phone: '0912345678', address: '45 Lê Lợi, Hải Châu, Đà Nẵng', payment_method: 'cod' },
            'POST /contacts': { name: 'Lan', email: 'lan@example.com', message: 'Tư vấn giúp mình thức ăn cho mèo con nhé' },
            'PUT /account': { name: 'Nguyễn Thu Hà', phone: '0912345678', address: 'Đà Nẵng' },
            'POST /products/{key}/reviews': { rating: 5, comment: 'Rất tốt!' },
            'PATCH /admin/products/{id}': { is_featured: true, stock: 50 },
            'PATCH /admin/orders': { ids: [3, 4], status: 'confirmed' },
            'PATCH /admin/orders/{id}': { status: 'confirmed', payment_status: 'unpaid' },
            'PATCH /admin/customers/{id}': { status: false },
            'POST /admin/categories': { name: 'Sữa cho chó mèo', pet_type: 'both', description: 'Sữa bột thay thế' },
            'POST /admin/brands': { name: 'Nutrience' },
            'POST /admin/coupons': { code: 'HELLO20', type: 'percent', value: 20, min_order: 200000, max_uses: 50, expires_at: '2027-12-31' },
            'PATCH /admin/reviews/{id}': { status: false },
            'PATCH /admin/contacts/{id}': { is_read: true },
            'PATCH /orders/{code}': { phone: '0912345678', address: '12 Lê Lợi, Quận 1, TP.HCM' },
            'POST /admin/inventory': { mode: 'add', items: [{ product_id: 1, quantity: 10 }, { product_id: 2, quantity: 5 }] },
        };
        document.querySelectorAll('.api-row').forEach(tr => tr.addEventListener('click', () => {
            f.method.value = tr.dataset.method;
            f.path.value = tr.dataset.path.replace('{id}', '1').replace('{key}', '21').replace('{code}', tr.dataset.path.startsWith('/orders') ? 'PP2412003' : 'PINKPAW10');
            const s = samples[tr.dataset.method + ' ' + tr.dataset.path];
            f.body.value = s ? JSON.stringify(s, null, 2) : '';
            f.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }));
        f.addEventListener('submit', async (e) => {
            e.preventDefault();
            const out = document.getElementById('res-body'), st = document.getElementById('res-status');
            out.textContent = 'Đang gửi...';
            const opt = { method: f.method.value, headers: { 'Accept': 'application/json', 'X-CSRF-Token': CSRF }, credentials: 'same-origin' };
            if (f.method.value !== 'GET' && f.body.value.trim()) {
                try { JSON.parse(f.body.value); } catch { out.textContent = 'Body không phải JSON hợp lệ.'; return; }
                opt.headers['Content-Type'] = 'application/json';
                opt.body = f.body.value;
            }
            const t0 = performance.now();
            try {
                const res = await fetch(API.base + f.path.value.trim(), opt);
                const text = await res.text();
                st.textContent = res.status + ' · ' + Math.round(performance.now() - t0) + 'ms';
                st.className = 'pill ' + (res.ok ? 'green' : 'red');
                try { out.textContent = JSON.stringify(JSON.parse(text), null, 2); } catch { out.textContent = text; }
                if (/^\/(auth|cart)/.test(f.path.value)) API.get('/auth/me').then(r => setCartCount(r.cart_count)).catch(() => {});
            } catch (err) { out.textContent = err.message; }
        });
    });
</script>
<?php include __DIR__ . '/thanh_phan/chan_trang.php'; ?>
