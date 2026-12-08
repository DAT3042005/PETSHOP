<?php
/** @var Router $r */

// ================= Thống kê =================

$r->get('/admin/stats', function () {
    auth_admin();
    $pdo = db();
    $s = $pdo->query("SELECT
        (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed') AS revenue,
        (SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'completed' AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS revenue_month,
        (SELECT COUNT(*) FROM orders) AS orders,
        (SELECT COUNT(*) FROM orders WHERE status = 'pending') AS pending_orders,
        (SELECT COUNT(*) FROM products) AS products,
        (SELECT COUNT(*) FROM products WHERE stock <= 5) AS low_stock,
        (SELECT COUNT(*) FROM users WHERE role = 'customer') AS customers,
        (SELECT COUNT(*) FROM contacts WHERE is_read = 0) AS unread_messages")->fetch();

    $days = max(1, min(90, (int)qs('days', 7)));
    $rows = $pdo->query("SELECT DATE(created_at) d, SUM(total) t, COUNT(*) n FROM orders
        WHERE status <> 'cancelled' AND created_at >= CURDATE() - INTERVAL " . ($days - 1) . " DAY GROUP BY DATE(created_at)")->fetchAll();
    $map = [];
    foreach ($rows as $row) $map[$row['d']] = $row;
    $chart = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i day"));
        $chart[] = ['date' => $d, 'label' => date('d/m', strtotime($d)), 'revenue' => (int)($map[$d]['t'] ?? 0), 'orders' => (int)($map[$d]['n'] ?? 0)];
    }
    $byStatus = $pdo->query('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    $statusList = [];
    foreach (order_statuses() as $k => $label) $statusList[] = ['status' => $k, 'label' => $label, 'count' => (int)($byStatus[$k] ?? 0)];

    $mini = fn($sql) => array_map(fn($p) => ['id' => (int)$p['id'], 'name' => $p['name'], 'image_url' => img_url($p['image']), 'sold' => (int)$p['sold'], 'stock' => (int)$p['stock']], $pdo->query($sql)->fetchAll());
    ok([
        'summary' => array_map('intval', $s),
        'chart' => $chart,
        'orders_by_status' => $statusList,
        'recent_orders' => array_map(fn($o) => order_json($o), $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll()),
        'top_products' => $mini('SELECT id, name, image, sold, stock FROM products ORDER BY sold DESC LIMIT 5'),
        'low_stock' => $mini('SELECT id, name, image, sold, stock FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 6'),
    ]);
}, 'Thống kê tổng quan: doanh thu, biểu đồ (?days=7), trạng thái đơn, top sản phẩm, sắp hết hàng', 'admin');

// ================= Upload ảnh =================

$r->post('/admin/uploads', function () {
    auth_admin();
    try {
        $path = upload_image($_FILES['image'] ?? []);
    } catch (RuntimeException $e) {
        fail($e->getMessage(), 422);
    }
    if (!$path) fail('Vui lòng chọn ảnh (field "image").', 422);
    created(['path' => $path, 'url' => img_url($path)], 'Đã tải ảnh lên.');
}, 'Tải ảnh lên (multipart, field "image", cần header X-CSRF-Token) → trả về path', 'admin');

// ================= Sản phẩm =================

function api_product_payload(int $id = 0): array
{
    $p = [
        'name' => (string)in('name', ''), 'slug' => slugify((string)(in('slug') ?: in('name', ''))),
        'category_id' => (int)in('category_id'), 'brand_id' => in('brand_id') ? (int)in('brand_id') : null,
        'pet_type' => (string)in('pet_type', 'dog'), 'short_desc' => (string)in('short_desc', ''), 'description' => (string)in('description', ''),
        'price' => in('price'), 'sale_price' => in('sale_price', '') === '' ? null : in('sale_price'),
        'stock' => in('stock', 0), 'weight' => (string)in('weight', ''), 'image' => (string)in('image', ''),
        'is_featured' => filter_var(in('is_featured', false), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
        'status' => filter_var(in('status', true), FILTER_VALIDATE_BOOLEAN) ? 1 : 0,
    ];
    $isInt = fn($v) => is_int($v) || (is_string($v) && ctype_digit($v));
    $chkCat = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
    $chkCat->execute([$p['category_id']]);
    $chkSlug = db()->prepare('SELECT 1 FROM products WHERE slug = ? AND id <> ?');
    $chkSlug->execute([$p['slug'], $id]);
    validate([
        'name' => mb_strlen($p['name']) < 3 ? 'Tên sản phẩm tối thiểu 3 ký tự.' : null,
        'price' => !$isInt($p['price']) || (int)$p['price'] <= 0 ? 'Giá bán phải là số nguyên dương.' : null,
        'sale_price' => $p['sale_price'] !== null && (!$isInt($p['sale_price']) || (int)$p['sale_price'] >= (int)$p['price']) ? 'Giá khuyến mãi phải nhỏ hơn giá gốc.' : null,
        'stock' => !$isInt($p['stock']) ? 'Tồn kho phải là số nguyên ≥ 0.' : null,
        'pet_type' => !in_array($p['pet_type'], ['dog', 'cat'], true) ? 'Loại thú cưng không hợp lệ.' : null,
        'category_id' => !$chkCat->fetchColumn() ? 'Vui lòng chọn danh mục.' : null,
        'slug' => $chkSlug->fetchColumn() ? 'Đường dẫn (slug) đã tồn tại.' : null,
        'image' => $p['image'] === '' ? 'Vui lòng tải lên ảnh sản phẩm.' : null,
    ]);
    foreach (['price', 'stock'] as $k) $p[$k] = (int)$p[$k];
    if ($p['sale_price'] !== null) $p['sale_price'] = (int)$p['sale_price'];
    return $p;
}

$r->get('/admin/products', function () {
    auth_admin();
    ok(api_product_list(true));
}, 'Danh sách tất cả sản phẩm (kể cả ẩn). Lọc: q, category, brand, stock (low|out), sort, page, limit', 'admin');

$r->get('/admin/products/{id}', function ($a) {
    auth_admin();
    ok(product_json(api_find_product($a['id'], false), true));
}, 'Chi tiết sản phẩm', 'admin');

$r->post('/admin/products', function () {
    auth_admin();
    $p = api_product_payload();
    $cols = array_keys($p);
    db()->prepare('INSERT INTO products (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($p));
    created(product_json(api_find_product((string)db()->lastInsertId(), false), true), 'Đã thêm sản phẩm mới.');
}, 'Thêm sản phẩm: {name, slug?, category_id, brand_id?, pet_type, price, sale_price?, stock, weight, image, short_desc, description, is_featured, status}', 'admin');

$r->put('/admin/products/{id}', function ($a) {
    auth_admin();
    $id = (int)api_find_product($a['id'], false)['id'];
    $p = api_product_payload($id);
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($p)));
    db()->prepare("UPDATE products SET $set WHERE id = ?")->execute([...array_values($p), $id]);
    ok(product_json(api_find_product((string)$id, false), true), 'Đã cập nhật sản phẩm.');
}, 'Cập nhật toàn bộ sản phẩm (cùng body như POST)', 'admin');

$r->patch('/admin/products/{id}', function ($a) {
    auth_admin();
    $id = (int)api_find_product($a['id'], false)['id'];
    $set = [];
    $vals = [];
    foreach (['status', 'is_featured'] as $k) {
        if (in($k) !== null) { $set[] = "$k = ?"; $vals[] = filter_var(in($k), FILTER_VALIDATE_BOOLEAN) ? 1 : 0; }
    }
    if (in('stock') !== null) {
        if (!ctype_digit((string)in('stock'))) fail('Tồn kho phải là số nguyên ≥ 0.', 422);
        $set[] = 'stock = ?'; $vals[] = (int)in('stock');
    }
    if (in('price') !== null) { $set[] = 'price = ?'; $vals[] = max(1, (int)in('price')); }
    if (array_key_exists('sale_price', body())) { $set[] = 'sale_price = ?'; $vals[] = in('sale_price') === null || in('sale_price') === '' ? null : (int)in('sale_price'); }
    if (!$set) fail('Không có trường nào để cập nhật (status, is_featured, stock, price, sale_price).', 422);
    db()->prepare('UPDATE products SET ' . implode(', ', $set) . ' WHERE id = ?')->execute([...$vals, $id]);
    ok(product_json(api_find_product((string)$id, false)), 'Đã cập nhật sản phẩm.');
}, 'Cập nhật một phần: {status?, is_featured?, stock?, price?, sale_price?}', 'admin');

$r->delete('/admin/products/{id}', function ($a) {
    auth_admin();
    $p = api_find_product($a['id'], false);
    db()->prepare('DELETE FROM products WHERE id = ?')->execute([$p['id']]);
    $used = db()->prepare('SELECT COUNT(*) FROM order_items WHERE image = ?');
    $used->execute([$p['image']]);
    if ($p['image'] && !$used->fetchColumn() && str_starts_with($p['image'], 'uploads/') && is_file(ROOT_PATH . '/' . $p['image'])) @unlink(ROOT_PATH . '/' . $p['image']);
    ok(null, 'Đã xoá sản phẩm.');
}, 'Xoá sản phẩm', 'admin');

// ================= Danh mục =================

function api_category_payload(int $id = 0): array
{
    $c = ['name' => (string)in('name', ''), 'slug' => slugify((string)(in('slug') ?: in('name', ''))),
        'pet_type' => in_array(in('pet_type'), ['dog', 'cat', 'both'], true) ? in('pet_type') : 'both', 'description' => (string)in('description', '')];
    $chk = db()->prepare('SELECT 1 FROM categories WHERE slug = ? AND id <> ?');
    $chk->execute([$c['slug'], $id]);
    validate(['name' => mb_strlen($c['name']) < 2 ? 'Tên danh mục tối thiểu 2 ký tự.' : null, 'slug' => $chk->fetchColumn() ? 'Slug đã tồn tại.' : null]);
    return $c;
}

$r->post('/admin/categories', function () {
    auth_admin();
    $c = api_category_payload();
    db()->prepare('INSERT INTO categories (name, slug, pet_type, description) VALUES (?, ?, ?, ?)')->execute(array_values($c));
    created(['id' => (int)db()->lastInsertId()] + $c, 'Đã thêm danh mục.');
}, 'Thêm danh mục: {name, slug?, pet_type: dog|cat|both, description}', 'admin');

$r->put('/admin/categories/{id}', function ($a) {
    auth_admin();
    $id = (int)find_or_404('SELECT id FROM categories WHERE id = ?', [$a['id']], 'Không tìm thấy danh mục.')['id'];
    $c = api_category_payload($id);
    db()->prepare('UPDATE categories SET name = ?, slug = ?, pet_type = ?, description = ? WHERE id = ?')->execute([...array_values($c), $id]);
    ok(['id' => $id] + $c, 'Đã cập nhật danh mục.');
}, 'Cập nhật danh mục', 'admin');

$r->delete('/admin/categories/{id}', function ($a) {
    auth_admin();
    $id = (int)find_or_404('SELECT id FROM categories WHERE id = ?', [$a['id']], 'Không tìm thấy danh mục.')['id'];
    $n = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
    $n->execute([$id]);
    if ($n->fetchColumn()) fail('Không thể xoá: danh mục vẫn còn sản phẩm.', 409);
    db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    ok(null, 'Đã xoá danh mục.');
}, 'Xoá danh mục (chỉ khi không còn sản phẩm)', 'admin');

// ================= Thương hiệu =================

function api_brand_payload(int $id = 0): array
{
    $name = (string)in('name', '');
    $slug = slugify($name);
    $chk = db()->prepare('SELECT 1 FROM brands WHERE slug = ? AND id <> ?');
    $chk->execute([$slug, $id]);
    validate(['name' => mb_strlen($name) < 2 ? 'Tên thương hiệu tối thiểu 2 ký tự.' : ($chk->fetchColumn() ? 'Thương hiệu đã tồn tại.' : null)]);
    return ['name' => $name, 'slug' => $slug];
}

$r->post('/admin/brands', function () {
    auth_admin();
    $b = api_brand_payload();
    db()->prepare('INSERT INTO brands (name, slug) VALUES (?, ?)')->execute(array_values($b));
    created(['id' => (int)db()->lastInsertId()] + $b, 'Đã thêm thương hiệu.');
}, 'Thêm thương hiệu: {name}', 'admin');

$r->put('/admin/brands/{id}', function ($a) {
    auth_admin();
    $id = (int)find_or_404('SELECT id FROM brands WHERE id = ?', [$a['id']], 'Không tìm thấy thương hiệu.')['id'];
    $b = api_brand_payload($id);
    db()->prepare('UPDATE brands SET name = ?, slug = ? WHERE id = ?')->execute([...array_values($b), $id]);
    ok(['id' => $id] + $b, 'Đã cập nhật thương hiệu.');
}, 'Cập nhật thương hiệu', 'admin');

$r->delete('/admin/brands/{id}', function ($a) {
    auth_admin();
    find_or_404('SELECT id FROM brands WHERE id = ?', [$a['id']], 'Không tìm thấy thương hiệu.');
    db()->prepare('DELETE FROM brands WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá thương hiệu (sản phẩm liên quan được bỏ gán thương hiệu).');
}, 'Xoá thương hiệu', 'admin');

// ================= Đơn hàng =================

$r->get('/admin/orders', function () {
    auth_admin();
    $where = ['1'];
    $params = [];
    if (isset(order_statuses()[qs('status', '')])) { $where[] = 'o.status = ?'; $params[] = qs('status'); }
    if ($q = qs('q')) { $where[] = '(o.code LIKE ? OR o.customer_name LIKE ? OR o.phone LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)qs('from'))) { $where[] = 'DATE(o.created_at) >= ?'; $params[] = qs('from'); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)qs('to'))) { $where[] = 'DATE(o.created_at) <= ?'; $params[] = qs('to'); }
    if ($uid = (int)qs('user_id', 0)) { $where[] = 'o.user_id = ?'; $params[] = $uid; }
    $w = implode(' AND ', $where);
    $st = db()->prepare("SELECT COUNT(*), COALESCE(SUM(total), 0) FROM orders o WHERE $w");
    $st->execute($params);
    [$count, $sum] = $st->fetch(PDO::FETCH_NUM);
    $pg = paginate((int)$count, max(1, min(100, (int)qs('limit', 15))), (int)qs('page', 1));
    $st = db()->prepare("SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS item_count FROM orders o WHERE $w ORDER BY o.created_at DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
    $st->execute($params);
    $counts = db()->query('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    ok(paged(array_map(fn($o) => order_json($o), $st->fetchAll()), $pg) + [
        'total_value' => (int)$sum,
        'status_counts' => array_map('intval', $counts),
        'statuses' => order_statuses(),
    ]);
}, 'Danh sách đơn hàng. Lọc: status, q (mã/tên/SĐT), from, to (YYYY-MM-DD), user_id, page, limit', 'admin');

$r->get('/admin/orders/{id}', function ($a) {
    auth_admin();
    $o = find_or_404('SELECT * FROM orders WHERE id = ?', [(int)$a['id']], 'Không tìm thấy đơn hàng.');
    $data = order_json($o, api_order_items((int)$o['id']));
    if ($o['user_id']) {
        $st = db()->prepare('SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS orders FROM users u WHERE u.id = ?');
        $st->execute([$o['user_id']]);
        if ($u = $st->fetch()) $data['customer'] = user_json($u) + ['order_count' => (int)$u['orders']];
    }
    ok($data, null, 200, ['statuses' => order_statuses()]);
}, 'Chi tiết đơn hàng + thông tin khách', 'admin');

$r->patch('/admin/orders/{id}', function ($a) {
    auth_admin();
    $o = find_or_404('SELECT * FROM orders WHERE id = ?', [(int)$a['id']], 'Không tìm thấy đơn hàng.');
    $new = (string)in('status', $o['status']);
    $pay = in('payment_status', $o['payment_status']) === 'paid' ? 'paid' : 'unpaid';
    if (!isset(order_statuses()[$new])) fail('Trạng thái không hợp lệ.', 422);
    if ($o['status'] === 'cancelled' && $new !== 'cancelled') fail('Đơn hàng đã huỷ, không thể chuyển sang trạng thái khác.', 409);
    if ($new === 'cancelled' && $o['status'] !== 'cancelled') {
        cancel_order((int)$o['id']);
    } elseif ($new !== $o['status']) {
        if ($new === 'completed' && $o['payment_method'] === 'cod') $pay = 'paid';
        db()->prepare('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$new, $o['id']]);
    }
    db()->prepare('UPDATE orders SET payment_status = ? WHERE id = ?')->execute([$pay, $o['id']]);
    $o = find_or_404('SELECT * FROM orders WHERE id = ?', [(int)$a['id']]);
    ok(order_json($o), 'Đã cập nhật đơn hàng ' . $o['code'] . '.');
}, 'Cập nhật đơn: {status?, payment_status?: paid|unpaid}. Huỷ đơn sẽ hoàn kho.', 'admin');

// ================= Khách hàng =================

$r->get('/admin/customers', function () {
    auth_admin();
    $where = '1';
    $params = [];
    if ($q = qs('q')) { $where = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)'; $params = ["%$q%", "%$q%", "%$q%"]; }
    if (in_array(qs('role'), ['admin', 'customer'], true)) { $where .= ' AND role = ?'; $params[] = qs('role'); }
    $st = db()->prepare("SELECT COUNT(*) FROM users WHERE $where");
    $st->execute($params);
    $pg = paginate((int)$st->fetchColumn(), max(1, min(100, (int)qs('limit', 15))), (int)qs('page', 1));
    $st = db()->prepare("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS orders,
        (SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = u.id AND status = 'completed') AS spent
        FROM users u WHERE $where ORDER BY u.id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
    $st->execute($params);
    $me = (int)current_user()['id'];
    ok(paged(array_map(fn($u) => user_json($u) + ['order_count' => (int)$u['orders'], 'total_spent' => (int)$u['spent'], 'is_me' => (int)$u['id'] === $me], $st->fetchAll()), $pg));
}, 'Danh sách tài khoản. Lọc: q, role, page, limit', 'admin');

$r->get('/admin/customers/{id}', function ($a) {
    auth_admin();
    $u = find_or_404('SELECT * FROM users WHERE id = ?', [(int)$a['id']], 'Không tìm thấy tài khoản.');
    $st = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC');
    $st->execute([$u['id']]);
    ok(user_json($u) + ['orders' => array_map(fn($o) => order_json($o), $st->fetchAll())]);
}, 'Chi tiết tài khoản + lịch sử đơn', 'admin');

$r->patch('/admin/customers/{id}', function ($a) {
    $me = auth_admin();
    $u = find_or_404('SELECT * FROM users WHERE id = ?', [(int)$a['id']], 'Không tìm thấy tài khoản.');
    if ((int)$u['id'] === (int)$me['id']) fail('Bạn không thể thay đổi quyền/trạng thái của chính mình.', 409);
    if (in('status') !== null) db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([filter_var(in('status'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0, $u['id']]);
    if (in('role') !== null) {
        if (!in_array(in('role'), ['admin', 'customer'], true)) fail('Quyền không hợp lệ.', 422);
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([in('role'), $u['id']]);
    }
    $u = find_or_404('SELECT * FROM users WHERE id = ?', [(int)$a['id']]);
    ok(user_json($u), 'Đã cập nhật tài khoản ' . $u['name'] . '.');
}, 'Khoá/mở khoá, đổi quyền: {status?: true|false, role?: admin|customer}', 'admin');

// ================= Mã giảm giá =================

function api_coupon_json(array $c): array
{
    return ['id' => (int)$c['id'], 'code' => $c['code'], 'type' => $c['type'], 'value' => (int)$c['value'], 'min_order' => (int)$c['min_order'],
        'max_uses' => (int)$c['max_uses'], 'used' => (int)$c['used'], 'expires_at' => $c['expires_at'], 'status' => (bool)$c['status'],
        'expired' => $c['expires_at'] && $c['expires_at'] < date('Y-m-d')];
}

function api_coupon_payload(int $id = 0): array
{
    $c = [
        'code' => strtoupper(preg_replace('/\s+/', '', (string)in('code', ''))),
        'type' => in('type') === 'fixed' ? 'fixed' : 'percent',
        'value' => (int)in('value', 0), 'min_order' => max(0, (int)in('min_order', 0)), 'max_uses' => max(0, (int)in('max_uses', 0)),
        'expires_at' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)in('expires_at', '')) ? in('expires_at') : null,
    ];
    $chk = db()->prepare('SELECT 1 FROM coupons WHERE code = ? AND id <> ?');
    $chk->execute([$c['code'], $id]);
    validate([
        'code' => !preg_match('/^[A-Z0-9_-]{3,30}$/', $c['code']) ? 'Mã chỉ gồm chữ, số, -, _ (3–30 ký tự).' : ($chk->fetchColumn() ? 'Mã giảm giá đã tồn tại.' : null),
        'value' => $c['value'] <= 0 || ($c['type'] === 'percent' && $c['value'] > 100) ? 'Giá trị giảm không hợp lệ.' : null,
    ]);
    return $c;
}

$r->get('/admin/coupons', function () {
    auth_admin();
    ok(array_map('api_coupon_json', db()->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll()));
}, 'Danh sách mã giảm giá', 'admin');

$r->post('/admin/coupons', function () {
    auth_admin();
    $c = api_coupon_payload();
    db()->prepare('INSERT INTO coupons (code, type, value, min_order, max_uses, expires_at) VALUES (?, ?, ?, ?, ?, ?)')->execute(array_values($c));
    created(api_coupon_json(find_or_404('SELECT * FROM coupons WHERE id = ?', [db()->lastInsertId()])), 'Đã tạo mã giảm giá.');
}, 'Tạo mã: {code, type: percent|fixed, value, min_order, max_uses, expires_at}', 'admin');

$r->put('/admin/coupons/{id}', function ($a) {
    auth_admin();
    $id = (int)find_or_404('SELECT id FROM coupons WHERE id = ?', [(int)$a['id']], 'Không tìm thấy mã.')['id'];
    $c = api_coupon_payload($id);
    db()->prepare('UPDATE coupons SET code = ?, type = ?, value = ?, min_order = ?, max_uses = ?, expires_at = ? WHERE id = ?')->execute([...array_values($c), $id]);
    ok(api_coupon_json(find_or_404('SELECT * FROM coupons WHERE id = ?', [$id])), 'Đã cập nhật mã giảm giá.');
}, 'Cập nhật mã giảm giá', 'admin');

$r->patch('/admin/coupons/{id}', function ($a) {
    auth_admin();
    $id = (int)find_or_404('SELECT id FROM coupons WHERE id = ?', [(int)$a['id']], 'Không tìm thấy mã.')['id'];
    db()->prepare('UPDATE coupons SET status = ? WHERE id = ?')->execute([filter_var(in('status'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0, $id]);
    ok(api_coupon_json(find_or_404('SELECT * FROM coupons WHERE id = ?', [$id])), 'Đã cập nhật trạng thái mã.');
}, 'Bật/tắt mã: {status}', 'admin');

$r->delete('/admin/coupons/{id}', function ($a) {
    auth_admin();
    find_or_404('SELECT id FROM coupons WHERE id = ?', [(int)$a['id']], 'Không tìm thấy mã.');
    db()->prepare('DELETE FROM coupons WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá mã giảm giá.');
}, 'Xoá mã giảm giá', 'admin');

// ================= Đánh giá =================

$r->get('/admin/reviews', function () {
    auth_admin();
    $pg = paginate((int)db()->query('SELECT COUNT(*) FROM reviews')->fetchColumn(), max(1, min(100, (int)qs('limit', 15))), (int)qs('page', 1));
    $rows = db()->query("SELECT r.*, u.name, p.name AS product_name, p.image, p.slug FROM reviews r JOIN users u ON u.id = r.user_id
        JOIN products p ON p.id = r.product_id ORDER BY r.created_at DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}")->fetchAll();
    ok(paged(array_map(fn($x) => ['id' => (int)$x['id'], 'rating' => (int)$x['rating'], 'comment' => $x['comment'], 'status' => (bool)$x['status'],
        'created_at' => $x['created_at'], 'user_name' => $x['name'],
        'product' => ['name' => $x['product_name'], 'image_url' => img_url($x['image']), 'url' => url('product.php?slug=' . urlencode($x['slug']))]], $rows), $pg));
}, 'Danh sách đánh giá', 'admin');

$r->patch('/admin/reviews/{id}', function ($a) {
    auth_admin();
    find_or_404('SELECT id FROM reviews WHERE id = ?', [(int)$a['id']], 'Không tìm thấy đánh giá.');
    db()->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([filter_var(in('status'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0, (int)$a['id']]);
    ok(null, 'Đã cập nhật trạng thái hiển thị.');
}, 'Ẩn/hiện đánh giá: {status}', 'admin');

$r->delete('/admin/reviews/{id}', function ($a) {
    auth_admin();
    find_or_404('SELECT id FROM reviews WHERE id = ?', [(int)$a['id']], 'Không tìm thấy đánh giá.');
    db()->prepare('DELETE FROM reviews WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá đánh giá.');
}, 'Xoá đánh giá', 'admin');

// ================= Liên hệ =================

$r->get('/admin/contacts', function () {
    auth_admin();
    $rows = db()->query('SELECT * FROM contacts ORDER BY is_read ASC, created_at DESC')->fetchAll();
    ok(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'email' => $c['email'], 'phone' => $c['phone'],
        'message' => $c['message'], 'is_read' => (bool)$c['is_read'], 'created_at' => $c['created_at']], $rows));
}, 'Danh sách liên hệ của khách', 'admin');

$r->patch('/admin/contacts/{id}', function ($a) {
    auth_admin();
    find_or_404('SELECT id FROM contacts WHERE id = ?', [(int)$a['id']], 'Không tìm thấy liên hệ.');
    db()->prepare('UPDATE contacts SET is_read = ? WHERE id = ?')->execute([filter_var(in('is_read'), FILTER_VALIDATE_BOOLEAN) ? 1 : 0, (int)$a['id']]);
    ok(null, 'Đã cập nhật liên hệ.');
}, 'Đánh dấu đã đọc/chưa đọc: {is_read}', 'admin');

$r->delete('/admin/contacts/{id}', function ($a) {
    auth_admin();
    find_or_404('SELECT id FROM contacts WHERE id = ?', [(int)$a['id']], 'Không tìm thấy liên hệ.');
    db()->prepare('DELETE FROM contacts WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá liên hệ.');
}, 'Xoá liên hệ', 'admin');
