<?php
/** @var Router $r */

// ================= Thống kê =================

$r->get('/admin/stats', function () {
    auth_staff();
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

    $mini = fn($sql) => array_map(fn($p) => ['id' => $p['id'] ? (int)$p['id'] : null, 'name' => $p['name'], 'image_url' => img_url($p['image']), 'sold' => (int)$p['sold'], 'stock' => (int)$p['stock']]
        + (isset($p['revenue']) ? ['revenue' => (int)$p['revenue']] : []), $pdo->query($sql)->fetchAll());
    ok([
        'summary' => array_map('intval', $s),
        'chart' => $chart,
        'orders_by_status' => $statusList,
        'recent_orders' => array_map(fn($o) => order_json($o), $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6')->fetchAll()),
        // Bán chạy tháng này: cộng số lượng trong các đơn HOÀN THÀNH đặt từ đầu tháng
        // (cùng tiêu chí với "Doanh thu tháng này" ở trên)
        'top_products' => $mini("SELECT oi.product_id AS id, COALESCE(MAX(p.name), MAX(oi.product_name)) AS name,
                COALESCE(MAX(p.image), MAX(oi.image)) AS image, SUM(oi.quantity) AS sold, COALESCE(MAX(p.stock), 0) AS stock,
                SUM(oi.price * oi.quantity) AS revenue
            FROM order_items oi JOIN orders o ON o.id = oi.order_id LEFT JOIN products p ON p.id = oi.product_id
            WHERE o.status = 'completed' AND o.created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')
            GROUP BY COALESCE(oi.product_id, CONCAT('x', oi.product_name))
            ORDER BY sold DESC, revenue DESC LIMIT 5"),
        'low_stock' => $mini('SELECT id, name, image, sold, stock FROM products WHERE stock <= 5 ORDER BY stock ASC LIMIT 6'),
    ]);
}, 'Thống kê tổng quan: doanh thu, biểu đồ (?days=7), trạng thái đơn, top sản phẩm, sắp hết hàng', 'staff');

// ================= Upload ảnh =================

$r->post('/admin/uploads', function () {
    auth_staff();
    try {
        $path = upload_image($_FILES['image'] ?? []);
    } catch (RuntimeException $e) {
        fail($e->getMessage(), 422);
    }
    if (!$path) fail('Vui lòng chọn ảnh (field "image").', 422);
    created(['path' => $path, 'url' => img_url($path)], 'Đã tải ảnh lên.');
}, 'Tải ảnh lên (multipart, field "image", cần header X-CSRF-Token) → trả về path', 'staff');

// ================= Sản phẩm =================

const API_MAX_PRICE = 1000000000;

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
    $chkBrand = db()->prepare('SELECT 1 FROM brands WHERE id = ?');
    $chkBrand->execute([$p['brand_id']]);
    $chkSlug = db()->prepare('SELECT 1 FROM products WHERE slug = ? AND id <> ?');
    $chkSlug->execute([$p['slug'], $id]);
    validate([
        'name' => mb_strlen($p['name']) < 3 ? 'Tên sản phẩm tối thiểu 3 ký tự.' : too_long($p['name'], 200, 'Tên sản phẩm'),
        'price' => !$isInt($p['price']) || (int)$p['price'] <= 0 || (int)$p['price'] > API_MAX_PRICE ? 'Giá bán phải là số nguyên từ 1 đến 1 tỷ.' : null,
        'sale_price' => $p['sale_price'] !== null && (!$isInt($p['sale_price']) || (int)$p['sale_price'] < 0 || (int)$p['sale_price'] >= (int)$p['price']) ? 'Giá khuyến mãi phải nhỏ hơn giá gốc.' : null,
        'stock' => !$isInt($p['stock']) || (int)$p['stock'] < 0 || (int)$p['stock'] > 1000000 ? 'Tồn kho phải là số nguyên từ 0 đến 1000000.' : null,
        'pet_type' => !in_array($p['pet_type'], ['dog', 'cat'], true) ? 'Loại thú cưng không hợp lệ.' : null,
        'category_id' => !$chkCat->fetchColumn() ? 'Vui lòng chọn danh mục.' : null,
        'brand_id' => $p['brand_id'] !== null && !$chkBrand->fetchColumn() ? 'Thương hiệu không tồn tại.' : null,
        'short_desc' => too_long($p['short_desc'], 300, 'Mô tả ngắn'),
        'description' => too_long($p['description'], 15000, 'Mô tả chi tiết'),
        'weight' => too_long($p['weight'], 50, 'Khối lượng'),
        'slug' => $chkSlug->fetchColumn() ? 'Đường dẫn (slug) đã tồn tại.' : too_long($p['slug'], 220, 'Đường dẫn (slug)'),
        'image' => $p['image'] === '' ? 'Vui lòng tải lên ảnh sản phẩm.' : too_long($p['image'], 255, 'Đường dẫn ảnh'),
    ]);
    foreach (['price', 'stock'] as $k) $p[$k] = (int)$p[$k];
    if ($p['sale_price'] !== null) $p['sale_price'] = (int)$p['sale_price'];
    return $p;
}

$r->get('/admin/products', function () {
    auth_staff();
    ok(api_product_list(true));
}, 'Danh sách tất cả sản phẩm (kể cả ẩn). Lọc: q, category, brand, stock (low|out), sort, page, limit', 'staff');

$r->get('/admin/products/{id}', function ($a) {
    auth_staff();
    ok(product_json(api_find_product($a['id'], false), true));
}, 'Chi tiết sản phẩm', 'staff');

$r->post('/admin/products', function () {
    auth_staff();
    $p = api_product_payload();
    $cols = array_keys($p);
    db()->prepare('INSERT INTO products (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($p));
    created(product_json(api_find_product((string)db()->lastInsertId(), false), true), 'Đã thêm sản phẩm mới.');
}, 'Thêm sản phẩm: {name, slug?, category_id, brand_id?, pet_type, price, sale_price?, stock, weight, image, short_desc, description, is_featured, status}', 'staff');

$r->put('/admin/products/{id}', function ($a) {
    auth_staff();
    $id = (int)api_find_product($a['id'], false)['id'];
    $p = api_product_payload($id);
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($p)));
    db()->prepare("UPDATE products SET $set WHERE id = ?")->execute([...array_values($p), $id]);
    ok(product_json(api_find_product((string)$id, false), true), 'Đã cập nhật sản phẩm.');
}, 'Cập nhật toàn bộ sản phẩm (cùng body như POST)', 'staff');

$r->patch('/admin/products/{id}', function ($a) {
    auth_staff();
    $old = api_find_product($a['id'], false);
    $id = (int)$old['id'];
    $set = [];
    $vals = [];
    foreach (['status', 'is_featured'] as $k) {
        if (in($k) !== null) { $set[] = "$k = ?"; $vals[] = in_bool($k); }
    }
    if (in('stock') !== null) {
        $set[] = 'stock = ?'; $vals[] = in_int('stock', 'Tồn kho', 0, 1000000);
    }
    $price = (int)$old['price'];
    $sale = $old['sale_price'] !== null ? (int)$old['sale_price'] : null;
    if (in('price') !== null) { $price = in_int('price', 'Giá bán', 1, API_MAX_PRICE); $set[] = 'price = ?'; $vals[] = $price; }
    if (array_key_exists('sale_price', body())) {
        $sale = in('sale_price', '') === '' ? null : in_int('sale_price', 'Giá khuyến mãi', 0, API_MAX_PRICE);
        $set[] = 'sale_price = ?'; $vals[] = $sale;
    }
    if ((in('price') !== null || in('sale_price') !== null) && $sale !== null && $sale >= $price) validate(['sale_price' => 'Giá khuyến mãi phải nhỏ hơn giá gốc.']);
    if (!$set) fail('Không có trường nào để cập nhật (status, is_featured, stock, price, sale_price).', 422);
    db()->prepare('UPDATE products SET ' . implode(', ', $set) . ' WHERE id = ?')->execute([...$vals, $id]);
    ok(product_json(api_find_product((string)$id, false)), 'Đã cập nhật sản phẩm.');
}, 'Cập nhật một phần: {status?, is_featured?, stock?, price?, sale_price?}', 'staff');

$r->delete('/admin/products/{id}', function ($a) {
    auth_staff();
    $p = api_find_product($a['id'], false);
    db()->prepare('DELETE FROM products WHERE id = ?')->execute([$p['id']]);
    $used = db()->prepare('SELECT (SELECT COUNT(*) FROM order_items WHERE image = ?) + (SELECT COUNT(*) FROM products WHERE image = ?)');
    $used->execute([$p['image'], $p['image']]);
    if ($p['image'] && !$used->fetchColumn() && str_starts_with($p['image'], 'anh_tai_len/') && is_file(ROOT_PATH . '/' . $p['image'])) @unlink(ROOT_PATH . '/' . $p['image']);
    ok(null, 'Đã xoá sản phẩm.');
}, 'Xoá sản phẩm', 'staff');

// ================= Danh mục =================

function api_category_payload(int $id = 0): array
{
    $c = ['name' => (string)in('name', ''), 'slug' => slugify((string)(in('slug') ?: in('name', ''))),
        'pet_type' => (string)in('pet_type', 'both'), 'description' => (string)in('description', '')];
    $chk = db()->prepare('SELECT 1 FROM categories WHERE slug = ? AND id <> ?');
    $chk->execute([$c['slug'], $id]);
    validate(['name' => mb_strlen($c['name']) < 2 ? 'Tên danh mục tối thiểu 2 ký tự.' : too_long($c['name'], 100, 'Tên danh mục'),
        'slug' => $chk->fetchColumn() ? 'Slug đã tồn tại.' : too_long($c['slug'], 120, 'Slug'),
        'pet_type' => !in_array($c['pet_type'], ['dog', 'cat', 'both'], true) ? 'Loại thú cưng chỉ nhận: dog, cat, both.' : null,
        'description' => too_long($c['description'], 255, 'Mô tả')]);
    return $c;
}

$r->post('/admin/categories', function () {
    auth_staff();
    $c = api_category_payload();
    db()->prepare('INSERT INTO categories (name, slug, pet_type, description) VALUES (?, ?, ?, ?)')->execute(array_values($c));
    created(['id' => (int)db()->lastInsertId()] + $c, 'Đã thêm danh mục.');
}, 'Thêm danh mục: {name, slug?, pet_type: dog|cat|both, description}', 'staff');

$r->put('/admin/categories/{id}', function ($a) {
    auth_staff();
    $id = (int)find_or_404('SELECT id FROM categories WHERE id = ?', [$a['id']], 'Không tìm thấy danh mục.')['id'];
    $c = api_category_payload($id);
    db()->prepare('UPDATE categories SET name = ?, slug = ?, pet_type = ?, description = ? WHERE id = ?')->execute([...array_values($c), $id]);
    ok(['id' => $id] + $c, 'Đã cập nhật danh mục.');
}, 'Cập nhật danh mục', 'staff');

$r->delete('/admin/categories/{id}', function ($a) {
    auth_staff();
    $id = (int)find_or_404('SELECT id FROM categories WHERE id = ?', [$a['id']], 'Không tìm thấy danh mục.')['id'];
    $n = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
    $n->execute([$id]);
    if ($n->fetchColumn()) fail('Không thể xoá: danh mục vẫn còn sản phẩm.', 409);
    db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    ok(null, 'Đã xoá danh mục.');
}, 'Xoá danh mục (chỉ khi không còn sản phẩm)', 'staff');

// ================= Thương hiệu =================

function api_brand_payload(int $id = 0): array
{
    $name = (string)in('name', '');
    $slug = slugify($name);
    $chk = db()->prepare('SELECT 1 FROM brands WHERE slug = ? AND id <> ?');
    $chk->execute([$slug, $id]);
    validate(['name' => mb_strlen($name) < 2 ? 'Tên thương hiệu tối thiểu 2 ký tự.' : ($chk->fetchColumn() ? 'Thương hiệu đã tồn tại.' : too_long($name, 100, 'Tên thương hiệu'))]);
    return ['name' => $name, 'slug' => $slug];
}

$r->post('/admin/brands', function () {
    auth_staff();
    $b = api_brand_payload();
    db()->prepare('INSERT INTO brands (name, slug) VALUES (?, ?)')->execute(array_values($b));
    created(['id' => (int)db()->lastInsertId()] + $b, 'Đã thêm thương hiệu.');
}, 'Thêm thương hiệu: {name}', 'staff');

$r->put('/admin/brands/{id}', function ($a) {
    auth_staff();
    $id = (int)find_or_404('SELECT id FROM brands WHERE id = ?', [$a['id']], 'Không tìm thấy thương hiệu.')['id'];
    $b = api_brand_payload($id);
    db()->prepare('UPDATE brands SET name = ?, slug = ? WHERE id = ?')->execute([...array_values($b), $id]);
    ok(['id' => $id] + $b, 'Đã cập nhật thương hiệu.');
}, 'Cập nhật thương hiệu', 'staff');

$r->delete('/admin/brands/{id}', function ($a) {
    auth_staff();
    find_or_404('SELECT id FROM brands WHERE id = ?', [$a['id']], 'Không tìm thấy thương hiệu.');
    db()->prepare('DELETE FROM brands WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá thương hiệu (sản phẩm liên quan được bỏ gán thương hiệu).');
}, 'Xoá thương hiệu', 'staff');

// ================= Đơn hàng =================

/** Điều kiện lọc đơn hàng từ query string, dùng chung cho danh sách và xuất file */
function api_order_filter(): array
{
    $where = ['1'];
    $params = [];
    if (isset(order_statuses()[qs('status', '')])) { $where[] = 'o.status = ?'; $params[] = qs('status'); }
    if ($q = qs('q')) { $where[] = '(o.code LIKE ? OR o.customer_name LIKE ? OR o.phone LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)qs('from'))) { $where[] = 'DATE(o.created_at) >= ?'; $params[] = qs('from'); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)qs('to'))) { $where[] = 'DATE(o.created_at) <= ?'; $params[] = qs('to'); }
    if ($uid = (int)qs('user_id', 0)) { $where[] = 'o.user_id = ?'; $params[] = $uid; }
    return [implode(' AND ', $where), $params];
}

$r->get('/admin/orders', function () {
    auth_staff();
    [$w, $params] = api_order_filter();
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
}, 'Danh sách đơn hàng. Lọc: status, q (mã/tên/SĐT), from, to (YYYY-MM-DD), user_id, page, limit', 'staff');

/** Một ô CSV: ô bắt đầu bằng = + - @ bị Excel hiểu là công thức nên thêm dấu nháy; số điện thoại giữ được số 0 đầu */
function csv_cell($v): string
{
    $s = (string)$v;
    if (is_string($v) && preg_match('/^0\d+$/', $s)) $s = '="' . $s . '"';
    elseif (is_string($v) && preg_match('/^[\s]*[=+\-@]/', $s)) $s = "'" . $s;
    return '"' . str_replace('"', '""', $s) . '"';
}

// Phải khai báo trước /admin/orders/{id}, nếu không "export" sẽ bị hiểu là một id
$r->get('/admin/orders/export', function () {
    auth_staff();
    [$w, $params] = api_order_filter();
    $st = db()->prepare("SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS item_count FROM orders o WHERE $w ORDER BY o.created_at DESC, o.id DESC");
    $st->execute($params);
    header('Content-Type: text/csv; charset=utf-16le');
    header('Content-Disposition: attachment; filename="don_hang_' . date('Ymd_His') . '.csv"');
    // Ghi UTF-16 và ngăn cột bằng tab: Excel tách đúng cột và đọc đúng tiếng Việt dù máy cài dấu phân cách là , hay ;
    echo "\xFF\xFE";
    $line = fn(array $cells) => print(mb_convert_encoding(implode("\t", array_map('csv_cell', $cells)) . "\r\n", 'UTF-16LE', 'UTF-8'));
    $line(['Mã đơn', 'Ngày đặt', 'Người nhận', 'Điện thoại', 'Email', 'Địa chỉ', 'Số lượng', 'Tạm tính', 'Giảm giá', 'Phí giao', 'Tổng tiền', 'Mã giảm giá', 'Thanh toán', 'Trạng thái', 'Ghi chú']);
    foreach ($st as $o) {
        $line([$o['code'], $o['created_at'], $o['customer_name'], $o['phone'], $o['email'], $o['address'], (int)$o['item_count'],
            (int)$o['subtotal'], (int)$o['discount'], (int)$o['shipping_fee'], (int)$o['total'], $o['coupon_code'],
            $o['payment_status'] === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán', order_statuses()[$o['status']] ?? $o['status'], $o['note']]);
    }
    exit;
}, 'Xuất đơn hàng ra file CSV mở bằng Excel. Lọc giống danh sách đơn: status, q, from, to, user_id', 'staff');

$r->get('/admin/orders/{id}', function ($a) {
    auth_staff();
    $o = find_or_404('SELECT * FROM orders WHERE id = ?', [(int)$a['id']], 'Không tìm thấy đơn hàng.');
    $data = order_json($o, api_order_items((int)$o['id']));
    if ($o['user_id']) {
        $st = db()->prepare('SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id = u.id) AS orders FROM users u WHERE u.id = ?');
        $st->execute([$o['user_id']]);
        if ($u = $st->fetch()) $data['customer'] = user_json($u) + ['order_count' => (int)$u['orders']];
    }
    ok($data, null, 200, ['statuses' => order_statuses()]);
}, 'Chi tiết đơn hàng + thông tin khách', 'staff');

$r->get('/admin/orders/{id}/history', function ($a) {
    auth_staff();
    $o = find_or_404('SELECT id, code, status FROM orders WHERE id = ?', [path_id($a['id'])], 'Không tìm thấy đơn hàng.');
    $st = db()->prepare('SELECT h.*, u.name, u.role FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by WHERE h.order_id = ? ORDER BY h.id');
    $st->execute([$o['id']]);
    $labels = order_statuses();
    ok(['order_id' => (int)$o['id'], 'code' => $o['code'], 'status' => $o['status'], 'items' => array_map(fn($h) => [
        'id' => (int)$h['id'],
        'old_status' => $h['old_status'], 'old_label' => $labels[$h['old_status']] ?? null,
        'new_status' => $h['new_status'], 'new_label' => $labels[$h['new_status']],
        'changed_by' => $h['changed_by'] ? ['id' => (int)$h['changed_by'], 'name' => $h['name'], 'role' => $h['role']] : null,
        'created_at' => $h['created_at'],
    ], $st->fetchAll())]);
}, 'Lịch sử trạng thái đơn: đổi từ gì sang gì, ai đổi, lúc nào', 'staff');

/** Đổi trạng thái và/hoặc thanh toán của một đơn (gọi bên trong giao dịch). Tham số null = giữ nguyên */
function api_order_update(PDO $pdo, int $id, ?string $new, ?string $pay): void
{
    // Khoá dòng để không ghi đè khi khách huỷ đơn cùng lúc
    $o = find_or_404('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$id], "Không tìm thấy đơn hàng id $id.");
    $new ??= $o['status'];
    $pay ??= $o['payment_status'];
    validate(['payment_status' => !in_array($pay, ['paid', 'unpaid'], true) ? 'Trạng thái thanh toán chỉ nhận: paid, unpaid.' : null]);
    if (!isset(order_statuses()[$new])) fail('Trạng thái không hợp lệ.', 422);
    if ($o['status'] === 'cancelled' && $new !== 'cancelled') fail('Đơn hàng ' . $o['code'] . ' đã huỷ, không thể chuyển sang trạng thái khác.', 409);
    if ($new === 'cancelled' && $o['status'] !== 'cancelled') {
        cancel_order($id);
    } elseif ($new !== $o['status']) {
        if ($new === 'completed' && $o['payment_method'] === 'cod') $pay = 'paid';
        $pdo->prepare('UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$new, $id]);
        log_order_status($id, $o['status'], $new);
    }
    $pdo->prepare('UPDATE orders SET payment_status = ? WHERE id = ?')->execute([$pay, $id]);
}

$r->patch('/admin/orders/{id}', function ($a) {
    auth_staff();
    $new = in('status');
    $pay = in('payment_status');
    api_transaction(fn(PDO $pdo) => api_order_update($pdo, (int)$a['id'], $new === null ? null : (string)$new, $pay === null ? null : (string)$pay));
    $o = find_or_404('SELECT * FROM orders WHERE id = ?', [(int)$a['id']]);
    ok(order_json($o), 'Đã cập nhật đơn hàng ' . $o['code'] . '.');
}, 'Cập nhật đơn: {status?, payment_status?: paid|unpaid}. Huỷ đơn sẽ hoàn kho.', 'staff');

$r->patch('/admin/orders', function () {
    auth_staff();
    $d = input_check(body(), [
        'status' => ['type' => 'enum', 'in' => array_keys(order_statuses()), 'label' => 'Trạng thái đơn'],
        'payment_status' => ['type' => 'enum', 'in' => ['paid', 'unpaid'], 'label' => 'Trạng thái thanh toán'],
    ]);
    $ids = body()['ids'] ?? null;
    validate([
        'ids' => !is_array($ids) || !array_is_list($ids) || !$ids || count($ids) > 50 ? 'ids phải là danh sách 1–50 mã đơn.' : null,
        'status' => $d['status'] === null && $d['payment_status'] === null ? 'Gửi ít nhất một trường: status, payment_status.' : null,
    ]);
    $errors = [];
    foreach ($ids as $i => $v) {
        [$ids[$i], $err] = input_value($v, ['type' => 'int', 'min' => 1, 'label' => 'Mã đơn']);
        if ($err) $errors["ids.$i"] = 'Dòng ' . ($i + 1) . ": $err";
    }
    validate($errors);
    $ids = array_values(array_unique($ids));
    sort($ids); // khoá theo thứ tự id để hai người cập nhật cùng lúc không khoá chéo nhau
    $marks = implode(',', array_fill(0, count($ids), '?'));

    api_transaction(function (PDO $pdo) use ($ids, $d, $marks) {
        $pdo->prepare("SELECT id FROM orders WHERE id IN ($marks) ORDER BY id FOR UPDATE")->execute($ids);
        if ($d['status'] === 'cancelled') {
            // Huỷ nhiều đơn sẽ hoàn kho nhiều sản phẩm: khoá trước tất cả theo thứ tự id
            $pdo->prepare("SELECT id FROM products WHERE id IN (SELECT product_id FROM order_items WHERE order_id IN ($marks)) ORDER BY id FOR UPDATE")->execute($ids);
        }
        foreach ($ids as $id) api_order_update($pdo, $id, $d['status'], $d['payment_status']);
    });
    $st = db()->prepare("SELECT * FROM orders WHERE id IN ($marks) ORDER BY id");
    $st->execute($ids);
    ok(['updated' => count($ids), 'items' => array_map(fn($o) => order_json($o), $st->fetchAll())], 'Đã cập nhật ' . count($ids) . ' đơn hàng.');
}, 'Cập nhật nhiều đơn một lúc: {ids: [1, 2], status?, payment_status?} – một đơn lỗi thì không đơn nào được lưu', 'staff');

// ================= Khách hàng =================

$r->get('/admin/customers', function () {
    auth_admin();
    $where = '1';
    $params = [];
    if ($q = qs('q')) { $where = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)'; $params = ["%$q%", "%$q%", "%$q%"]; }
    if (in_array(qs('role'), ['admin', 'staff', 'customer'], true)) { $where .= ' AND role = ?'; $params[] = qs('role'); }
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
    // Kiểm tra hết đầu vào rồi mới ghi, để không lưu dở dang
    if (in('status') === null && in('role') === null) fail('Gửi ít nhất một trường: status, role.', 422);
    if (in('role') !== null) validate(['role' => !in_array(in('role'), ['admin', 'staff', 'customer'], true) ? 'Quyền không hợp lệ.' : null]);
    if (in('status') !== null) db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([in_bool('status'), $u['id']]);
    if (in('role') !== null) {
        db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([in('role'), $u['id']]);
    }
    $u = find_or_404('SELECT * FROM users WHERE id = ?', [(int)$a['id']]);
    ok(user_json($u), 'Đã cập nhật tài khoản ' . $u['name'] . '.');
}, 'Khoá/mở khoá, đổi quyền: {status?: true|false, role?: admin|staff|customer}', 'admin');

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
    ] + input_check(body(), [
        'type' => ['type' => 'enum', 'in' => ['percent', 'fixed'], 'default' => 'percent', 'label' => 'Loại giảm giá'],
        'value' => ['type' => 'int', 'min' => 1, 'max' => API_MAX_PRICE, 'required' => true, 'label' => 'Giá trị giảm'],
        'min_order' => ['type' => 'int', 'min' => 0, 'max' => API_MAX_PRICE, 'default' => 0, 'label' => 'Đơn tối thiểu'],
        'max_uses' => ['type' => 'int', 'min' => 0, 'max' => 1000000, 'default' => 0, 'label' => 'Số lượt dùng'],
        'expires_at' => ['type' => 'date', 'label' => 'Ngày hết hạn'],
    ]);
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

$r->get('/admin/coupons/{id}', function ($a) {
    auth_admin();
    $c = find_or_404('SELECT * FROM coupons WHERE id = ?', [path_id($a['id'])], 'Không tìm thấy mã giảm giá.');
    $st = db()->prepare("SELECT COUNT(*) AS orders, COALESCE(SUM(discount), 0) AS total_discount FROM orders WHERE coupon_code = ? AND status <> 'cancelled'");
    $st->execute([$c['code']]);
    ok(api_coupon_json($c) + array_map('intval', $st->fetch()));
}, 'Chi tiết mã giảm giá + số đơn đã dùng, tổng tiền đã giảm (không tính đơn huỷ)', 'admin');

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
    db()->prepare('UPDATE coupons SET status = ? WHERE id = ?')->execute([in_bool('status'), $id]);
    ok(api_coupon_json(find_or_404('SELECT * FROM coupons WHERE id = ?', [$id])), 'Đã cập nhật trạng thái mã.');
}, 'Bật/tắt mã: {status}', 'admin');

$r->delete('/admin/coupons/{id}', function ($a) {
    auth_admin();
    find_or_404('SELECT id FROM coupons WHERE id = ?', [(int)$a['id']], 'Không tìm thấy mã.');
    db()->prepare('DELETE FROM coupons WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá mã giảm giá.');
}, 'Xoá mã giảm giá', 'admin');

// ================= Nhân viên (chỉ quản trị viên) =================

function api_staff_find($id): array
{
    return find_or_404("SELECT * FROM users WHERE id = ? AND role = 'staff'", [(int)$id], 'Không tìm thấy nhân viên.');
}

// Kiểm tra dữ liệu nhân viên; khi sửa ($id khác null) thì mật khẩu để trống = giữ nguyên
function api_staff_input(?int $id): array
{
    $d = ['name' => (string)in('name', ''), 'email' => mb_strtolower((string)in('email', '')), 'phone' => (string)in('phone', '')];
    $pass = (string)in('password', '');
    validate([
        'name' => mb_strlen($d['name']) < 2 ? 'Vui lòng nhập họ tên.' : too_long($d['name'], 100, 'Họ tên'),
        'email' => !filter_var($d['email'], FILTER_VALIDATE_EMAIL) ? 'Email không hợp lệ.' : too_long($d['email'], 150, 'Email'),
        'phone' => $d['phone'] !== '' && !preg_match('/^0\d{9,10}$/', $d['phone']) ? 'Số điện thoại không hợp lệ.' : null,
        'password' => ($id === null || $pass !== '') && strlen($pass) < 6 ? 'Mật khẩu phải có ít nhất 6 ký tự.' : null,
    ]);
    $st = db()->prepare('SELECT 1 FROM users WHERE email = ? AND id <> ?');
    $st->execute([$d['email'], $id ?? 0]);
    if ($st->fetchColumn()) fail('Email này đã được dùng cho tài khoản khác.', 409, ['email' => 'Email này đã được dùng cho tài khoản khác.']);
    return [$d, $pass];
}

$r->get('/admin/staff', function () {
    auth_admin();
    $rows = db()->query("SELECT * FROM users WHERE role = 'staff' ORDER BY id DESC")->fetchAll();
    ok(array_map('user_json', $rows));
}, 'Danh sách nhân viên', 'admin');

$r->get('/admin/staff/{id}', function ($a) {
    auth_admin();
    $u = api_staff_find(path_id($a['id']));
    $st = db()->prepare('SELECT h.old_status, h.new_status, h.created_at, o.id AS order_id, o.code FROM order_status_history h JOIN orders o ON o.id = h.order_id WHERE h.changed_by = ? ORDER BY h.id DESC LIMIT 10');
    $st->execute([$u['id']]);
    ok(user_json($u) + ['recent_changes' => out_rows($st->fetchAll(), ['order_id' => 'int', 'code' => 'string', 'old_status' => 'string', 'new_status' => 'string', 'created_at' => 'string'])]);
}, 'Chi tiết nhân viên + 10 lần đổi trạng thái đơn gần nhất', 'admin');

$r->post('/admin/staff', function () {
    auth_admin();
    [$d, $pass] = api_staff_input(null);
    db()->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'staff')")
        ->execute([$d['name'], $d['email'], $d['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
    created(user_json(api_staff_find(db()->lastInsertId())), 'Đã thêm nhân viên ' . $d['name'] . '.');
}, 'Thêm nhân viên: {name, email, phone?, password}', 'admin');

$r->put('/admin/staff/{id}', function ($a) {
    auth_admin();
    $u = api_staff_find($a['id']);
    [$d, $pass] = api_staff_input((int)$u['id']);
    db()->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?')->execute([$d['name'], $d['email'], $d['phone'] ?: null, $u['id']]);
    if ($pass !== '') db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
    ok(user_json(api_staff_find($u['id'])), 'Đã cập nhật nhân viên ' . $d['name'] . '.');
}, 'Sửa nhân viên: {name, email, phone?, password? (để trống = giữ nguyên)}', 'admin');

$r->patch('/admin/staff/{id}', function ($a) {
    auth_admin();
    $u = api_staff_find($a['id']);
    $on = in_bool('status');
    db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$on ? 1 : 0, $u['id']]);
    ok(user_json(api_staff_find($u['id'])), ($on ? 'Đã mở khoá ' : 'Đã khoá ') . 'tài khoản ' . $u['name'] . '.');
}, 'Khoá/mở khoá nhân viên: {status: true|false}', 'admin');

$r->delete('/admin/staff/{id}', function ($a) {
    auth_admin();
    $u = api_staff_find($a['id']);
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$u['id']]);
    ok(null, 'Đã xoá nhân viên ' . $u['name'] . '.');
}, 'Xoá tài khoản nhân viên', 'admin');

// ================= Đánh giá =================

$r->get('/admin/reviews', function () {
    auth_staff();
    $pg = paginate((int)db()->query('SELECT COUNT(*) FROM reviews')->fetchColumn(), max(1, min(100, (int)qs('limit', 15))), (int)qs('page', 1));
    $rows = db()->query("SELECT r.*, u.name, p.name AS product_name, p.image, p.slug FROM reviews r JOIN users u ON u.id = r.user_id
        JOIN products p ON p.id = r.product_id ORDER BY r.created_at DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}")->fetchAll();
    ok(paged(array_map(fn($x) => ['id' => (int)$x['id'], 'rating' => (int)$x['rating'], 'comment' => $x['comment'], 'status' => (bool)$x['status'],
        'created_at' => $x['created_at'], 'user_name' => $x['name'],
        'product' => ['name' => $x['product_name'], 'image_url' => img_url($x['image']), 'url' => url('chi_tiet_san_pham.php?slug=' . urlencode($x['slug']))]], $rows), $pg));
}, 'Danh sách đánh giá', 'staff');

$r->patch('/admin/reviews/{id}', function ($a) {
    auth_staff();
    find_or_404('SELECT id FROM reviews WHERE id = ?', [(int)$a['id']], 'Không tìm thấy đánh giá.');
    db()->prepare('UPDATE reviews SET status = ? WHERE id = ?')->execute([in_bool('status'), (int)$a['id']]);
    ok(null, 'Đã cập nhật trạng thái hiển thị.');
}, 'Ẩn/hiện đánh giá: {status}', 'staff');

$r->delete('/admin/reviews/{id}', function ($a) {
    auth_staff();
    find_or_404('SELECT id FROM reviews WHERE id = ?', [(int)$a['id']], 'Không tìm thấy đánh giá.');
    db()->prepare('DELETE FROM reviews WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá đánh giá.');
}, 'Xoá đánh giá', 'staff');

// ================= Liên hệ =================

$r->get('/admin/contacts', function () {
    auth_staff();
    $rows = db()->query('SELECT * FROM contacts ORDER BY is_read ASC, created_at DESC')->fetchAll();
    ok(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name'], 'email' => $c['email'], 'phone' => $c['phone'],
        'message' => $c['message'], 'is_read' => (bool)$c['is_read'], 'created_at' => $c['created_at']], $rows));
}, 'Danh sách liên hệ của khách', 'staff');

$r->get('/admin/contacts/{id}', function ($a) {
    auth_staff();
    $c = find_or_404('SELECT * FROM contacts WHERE id = ?', [path_id($a['id'])], 'Không tìm thấy liên hệ.');
    ok(out_row($c, ['id' => 'int', 'user_id' => 'int', 'name' => 'string', 'email' => 'string', 'phone' => 'string', 'message' => 'string', 'is_read' => 'bool', 'created_at' => 'string']));
}, 'Chi tiết một liên hệ (không tự đánh dấu đã đọc)', 'staff');

$r->patch('/admin/contacts/{id}', function ($a) {
    auth_staff();
    find_or_404('SELECT id FROM contacts WHERE id = ?', [(int)$a['id']], 'Không tìm thấy liên hệ.');
    db()->prepare('UPDATE contacts SET is_read = ? WHERE id = ?')->execute([in_bool('is_read'), (int)$a['id']]);
    ok(null, 'Đã cập nhật liên hệ.');
}, 'Đánh dấu đã đọc/chưa đọc: {is_read}', 'staff');

$r->delete('/admin/contacts/{id}', function ($a) {
    auth_staff();
    find_or_404('SELECT id FROM contacts WHERE id = ?', [(int)$a['id']], 'Không tìm thấy liên hệ.');
    db()->prepare('DELETE FROM contacts WHERE id = ?')->execute([(int)$a['id']]);
    ok(null, 'Đã xoá liên hệ.');
}, 'Xoá liên hệ', 'staff');
