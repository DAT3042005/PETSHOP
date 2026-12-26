<?php
/** @var Router $r */
// Nhóm API bổ sung. Mọi đầu vào đi qua input_check(), mọi đầu ra đi qua out_row()/product_json()/order_json().

function api_rows(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

// ================= Công khai =================

$r->get('/shop', fn() => ok([
    'name' => SITE_NAME, 'phone' => SITE_PHONE, 'email' => SITE_EMAIL, 'address' => SITE_ADDRESS,
    'shipping_fee' => (int)SHIPPING_FEE, 'free_ship_min' => (int)FREE_SHIP_MIN,
    'payment_methods' => [['code' => 'cod', 'label' => payment_label('cod')]],
    'order_statuses' => order_statuses(),
]), 'Thông tin cửa hàng: liên hệ, phí giao hàng, cách thanh toán, các trạng thái đơn');

$r->get('/search/suggest', function () {
    $d = input_check($_GET, [
        'q' => ['type' => 'string', 'required' => true, 'min' => 2, 'max' => 100, 'label' => 'Từ khoá'],
        'limit' => ['type' => 'int', 'min' => 1, 'max' => 10, 'default' => 5, 'label' => 'Số gợi ý'],
    ]);
    $like = like_term($d['q']);
    $products = api_rows(API_PRODUCT_SELECT . " WHERE p.status = 1 AND (p.name LIKE ? OR b.name LIKE ?) ORDER BY p.sold DESC, p.id LIMIT {$d['limit']}", [$like, $like]);
    $schema = ['id' => 'int', 'name' => 'string', 'slug' => 'string'];
    ok([
        'q' => $d['q'],
        'products' => array_map(fn($p) => out_row($p, $schema + ['image' => 'image']) + ['final_price' => final_price($p)], $products),
        'categories' => out_rows(api_rows("SELECT id, name, slug FROM categories WHERE name LIKE ? ORDER BY name LIMIT {$d['limit']}", [$like]), $schema),
        'brands' => out_rows(api_rows("SELECT id, name, slug FROM brands WHERE name LIKE ? ORDER BY name LIMIT {$d['limit']}", [$like]), $schema),
    ]);
}, 'Gợi ý khi gõ tìm kiếm: ?q= (2–100 ký tự), limit (1–10)');

$r->get('/filters', function () {
    $d = input_check($_GET, ['pet' => ['type' => 'enum', 'in' => ['dog', 'cat'], 'label' => 'Loại thú cưng']]);
    $where = 'p.status = 1' . ($d['pet'] ? ' AND p.pet_type = ?' : '');
    $params = $d['pet'] ? [$d['pet']] : [];
    $price = 'COALESCE(NULLIF(p.sale_price, 0), p.price)';
    $schema = ['id' => 'int', 'name' => 'string', 'slug' => 'string', 'product_count' => 'int'];
    ok([
        'pet' => $d['pet'],
        'price' => out_row(api_rows("SELECT COALESCE(MIN($price), 0) AS min, COALESCE(MAX($price), 0) AS max FROM products p WHERE $where", $params)[0], ['min' => 'int', 'max' => 'int']),
        'categories' => out_rows(api_rows("SELECT c.id, c.name, c.slug, COUNT(*) AS product_count FROM products p JOIN categories c ON c.id = p.category_id WHERE $where GROUP BY c.id, c.name, c.slug ORDER BY c.name", $params), $schema),
        'brands' => out_rows(api_rows("SELECT b.id, b.name, b.slug, COUNT(*) AS product_count FROM products p JOIN brands b ON b.id = p.brand_id WHERE $where GROUP BY b.id, b.name, b.slug ORDER BY b.name", $params), $schema),
    ]);
}, 'Dữ liệu cho bộ lọc: khoảng giá, danh mục, thương hiệu kèm số sản phẩm (?pet=dog|cat)');

$r->get('/compare', function () {
    $d = input_check($_GET, ['ids' => ['type' => 'string', 'required' => true, 'max' => 60, 'label' => 'Danh sách id']]);
    validate(['ids' => !preg_match('/^[1-9]\d{0,8}(,[1-9]\d{0,8})*$/', $d['ids']) ? 'Danh sách id phải là các số cách nhau bằng dấu phẩy (VD: 1,2,3).' : null]);
    $ids = array_values(array_unique(array_map('intval', explode(',', $d['ids']))));
    validate(['ids' => count($ids) < 2 || count($ids) > 4 ? 'Chỉ so sánh từ 2 đến 4 sản phẩm khác nhau.' : null]);

    $marks = implode(',', array_fill(0, count($ids), '?'));
    $found = array_column(api_rows(API_PRODUCT_SELECT . " WHERE p.status = 1 AND p.id IN ($marks)", $ids), null, 'id');
    $missing = array_diff($ids, array_keys($found));
    if ($missing) fail('Không tìm thấy sản phẩm: ' . implode(', ', $missing) . '.', 404);

    $items = array_map(fn($id) => product_json($found[$id]), $ids);
    $prices = array_column($items, 'final_price', 'id');
    $ratings = array_filter(array_column($items, 'rating', 'id'), fn($x) => $x !== null);
    ok([
        'items' => $items,
        'cheapest_id' => array_search(min($prices), $prices, true),
        'best_rated_id' => $ratings ? array_search(max($ratings), $ratings, true) : null,
    ]);
}, 'So sánh 2–4 sản phẩm: ?ids=1,2,3');

$r->get('/brands/{key}', function ($a) {
    $col = ctype_digit($a['key']) ? 'id' : 'slug';
    $b = find_or_404("SELECT b.*, (SELECT COUNT(*) FROM products WHERE brand_id = b.id AND status = 1) AS product_count FROM brands b WHERE b.$col = ?", [$a['key']], 'Không tìm thấy thương hiệu.');
    ok(out_row($b, ['id' => 'int', 'name' => 'string', 'slug' => 'string', 'product_count' => 'int']));
}, 'Chi tiết thương hiệu theo id hoặc slug');

// ================= Khách hàng =================

$r->get('/account/reviews', function () {
    $u = auth_user();
    $d = input_check($_GET, page_rules());
    $pg = paginate((int)api_rows('SELECT COUNT(*) AS n FROM reviews WHERE user_id = ?', [$u['id']])[0]['n'], $d['limit'], $d['page']);
    $rows = api_rows("SELECT r.id, r.rating, r.comment, r.status AS visible, r.created_at, r.product_id, p.name AS product_name, p.slug AS product_slug, p.image
        FROM reviews r JOIN products p ON p.id = r.product_id WHERE r.user_id = ? ORDER BY r.created_at DESC, r.id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}", [$u['id']]);
    ok(paged(out_rows($rows, ['id' => 'int', 'rating' => 'int', 'comment' => 'string', 'visible' => 'bool', 'created_at' => 'string',
        'product_id' => 'int', 'product_name' => 'string', 'product_slug' => 'string', 'image' => 'image']), $pg));
}, 'Các đánh giá tôi đã viết (?page=, limit=)', 'user');

$r->delete('/account/reviews/{id}', function ($a) {
    $u = auth_user();
    $id = path_id($a['id']);
    find_or_404('SELECT id FROM reviews WHERE id = ? AND user_id = ?', [$id, $u['id']], 'Không tìm thấy đánh giá của bạn.');
    db()->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?')->execute([$id, $u['id']]);
    ok(['id' => $id], 'Đã xoá đánh giá của bạn.');
}, 'Xoá đánh giá của chính mình', 'user');

$r->get('/account/contacts', function () {
    $u = auth_user();
    $d = input_check($_GET, page_rules());
    $pg = paginate((int)api_rows('SELECT COUNT(*) AS n FROM contacts WHERE user_id = ?', [$u['id']])[0]['n'], $d['limit'], $d['page']);
    $rows = api_rows("SELECT id, message, is_read, created_at FROM contacts WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT {$pg['limit']} OFFSET {$pg['offset']}", [$u['id']]);
    ok(paged(out_rows($rows, ['id' => 'int', 'message' => 'string', 'is_read' => 'bool', 'created_at' => 'string']), $pg));
}, 'Các liên hệ tôi đã gửi và cửa hàng đã đọc chưa (?page=, limit=)', 'user');

$r->get('/orders/{code}/tracking', function ($a) {
    auth_user();
    $o = api_my_order($a['code']);
    $labels = order_statuses();
    // Lần gần nhất đơn chuyển sang từng trạng thái
    $times = array_column(api_rows('SELECT new_status, created_at FROM order_status_history WHERE order_id = ? ORDER BY id', [$o['id']]), 'created_at', 'new_status');
    $flow = ['pending', 'confirmed', 'shipping', 'completed'];
    // Đơn huỷ: chỉ hiện những bước đơn đã đi qua rồi tới bước huỷ
    if ($o['status'] === 'cancelled') $flow = [...array_filter($flow, fn($s) => $s === 'pending' || isset($times[$s])), 'cancelled'];
    $current = array_search($o['status'], $flow, true);
    $steps = [];
    foreach ($flow as $i => $s) {
        // Bước bị bỏ qua (VD: chuyển thẳng từ chờ xác nhận sang đang giao) thì không có thời gian
        $time = $i === 0 ? $o['created_at'] : ($i <= $current ? $times[$s] ?? null : null);
        $steps[] = ['status' => $s, 'label' => $labels[$s], 'done' => $i <= $current, 'current' => $i === $current, 'time' => $time];
    }
    ok(['code' => $o['code'], 'status' => $o['status'], 'status_label' => $labels[$o['status']],
        'can_cancel' => $o['status'] === 'pending', 'can_edit' => $o['status'] === 'pending', 'steps' => $steps]);
}, 'Theo dõi tiến trình đơn hàng của tôi theo từng bước', 'user');

$r->patch('/orders/{code}', function ($a) {
    auth_user();
    $code = api_my_order($a['code'])['code'];
    $rules = [
        'customer_name' => ['type' => 'string', 'min' => 2, 'max' => 100, 'label' => 'Họ tên người nhận'],
        'phone' => ['type' => 'phone', 'label' => 'Số điện thoại'],
        'address' => ['type' => 'string', 'min' => 8, 'max' => 255, 'label' => 'Địa chỉ giao hàng'],
        'note' => ['type' => 'string', 'max' => 500, 'default' => '', 'label' => 'Ghi chú'],
    ];
    // Chỉ sửa trường được gửi lên; riêng ghi chú được phép để trống
    $rules = array_intersect_key($rules, body());
    if (!$rules) fail('Gửi ít nhất một trường: customer_name, phone, address, note.', 422);
    foreach ($rules as $k => $_) $rules[$k]['required'] = $k !== 'note';
    $d = input_check(body(), $rules);

    api_transaction(function (PDO $pdo) use ($code, $d) {
        // Khoá dòng để nhân viên không xác nhận đơn đúng lúc khách đang sửa
        $o = find_or_404('SELECT id, status FROM orders WHERE code = ? FOR UPDATE', [$code], 'Không tìm thấy đơn hàng.');
        if ($o['status'] !== 'pending') fail('Chỉ sửa được thông tin nhận hàng khi đơn đang chờ xác nhận.', 409);
        $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($d)));
        $pdo->prepare("UPDATE orders SET $set, updated_at = NOW() WHERE id = ?")->execute([...array_values($d), $o['id']]);
    });
    ok(order_json(api_my_order($code)), 'Đã cập nhật thông tin nhận hàng.');
}, 'Sửa thông tin nhận hàng khi đơn chờ xác nhận: {customer_name?, phone?, address?, note?}', 'user');

// ================= Quản trị: báo cáo, kho =================

$r->get('/admin/reports/revenue', function () {
    auth_staff();
    $d = input_period(['group' => ['type' => 'enum', 'in' => ['day', 'month'], 'default' => 'day', 'label' => 'Kiểu nhóm']]);
    [$sqlFmt, $phpFmt, $step] = $d['group'] === 'month' ? ['%Y-%m', 'Y-m', '+1 month'] : ['%Y-%m-%d', 'Y-m-d', '+1 day'];
    // Doanh thu chỉ tính đơn hoàn thành, cùng cách tính với /admin/stats
    $rows = array_column(api_rows("SELECT DATE_FORMAT(created_at, '$sqlFmt') AS period, COUNT(*) AS orders, SUM(total) AS revenue, SUM(discount) AS discount
        FROM orders WHERE status = 'completed' AND created_at >= ? AND created_at < ? + INTERVAL 1 DAY GROUP BY period", [$d['from'], $d['to']]), null, 'period');
    $items = [];
    $cursor = new DateTime($d['group'] === 'month' ? substr($d['from'], 0, 7) . '-01' : $d['from']);
    for ($end = new DateTime($d['to']); $cursor <= $end; $cursor->modify($step)) {
        $k = $cursor->format($phpFmt);
        $items[] = out_row($rows[$k] ?? ['period' => $k, 'orders' => 0, 'revenue' => 0, 'discount' => 0],
            ['period' => 'string', 'orders' => 'int', 'revenue' => 'int', 'discount' => 'int']);
    }
    $orders = array_sum(array_column($items, 'orders'));
    $revenue = array_sum(array_column($items, 'revenue'));
    ok($d + ['total_orders' => $orders, 'total_revenue' => $revenue, 'average_order' => $orders ? (int)round($revenue / $orders) : 0, 'items' => $items]);
}, 'Báo cáo doanh thu đơn hoàn thành: ?from, to (YYYY-MM-DD, tối đa 366 ngày), group=day|month', 'staff');

$r->get('/admin/reports/products', function () {
    auth_staff();
    $d = input_period([
        'sort' => ['type' => 'enum', 'in' => ['quantity', 'revenue'], 'default' => 'quantity', 'label' => 'Kiểu sắp xếp'],
        'limit' => ['type' => 'int', 'min' => 1, 'max' => 100, 'default' => 10, 'label' => 'Số dòng'],
    ]);
    $rows = api_rows("SELECT i.product_id, MAX(i.product_name) AS product_name, MAX(i.image) AS image, SUM(i.quantity) AS quantity,
            SUM(i.price * i.quantity) AS revenue, COUNT(DISTINCT i.order_id) AS orders
        FROM order_items i JOIN orders o ON o.id = i.order_id
        WHERE o.status = 'completed' AND o.created_at >= ? AND o.created_at < ? + INTERVAL 1 DAY
        GROUP BY i.product_id, IF(i.product_id IS NULL, i.product_name, '') ORDER BY {$d['sort']} DESC, product_name LIMIT {$d['limit']}", [$d['from'], $d['to']]);
    ok($d + ['items' => out_rows($rows, ['product_id' => 'int', 'product_name' => 'string', 'image' => 'image', 'quantity' => 'int', 'revenue' => 'int', 'orders' => 'int'])]);
}, 'Báo cáo sản phẩm bán ra (chưa trừ mã giảm giá): ?from, to, sort=quantity|revenue, limit', 'staff');

$r->get('/admin/reports/inventory', function () {
    auth_staff();
    $d = input_check($_GET, ['threshold' => ['type' => 'int', 'min' => 0, 'max' => 1000, 'default' => 5, 'label' => 'Ngưỡng sắp hết']]);
    $cats = out_rows(api_rows('SELECT c.id, c.name, COUNT(p.id) AS products, COALESCE(SUM(p.stock), 0) AS stock, COALESCE(SUM(p.stock * p.price), 0) AS value
        FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id, c.name ORDER BY c.id'),
        ['id' => 'int', 'name' => 'string', 'products' => 'int', 'stock' => 'int', 'value' => 'int']);
    $low = out_rows(api_rows('SELECT id, name, stock, status FROM products WHERE stock <= ? ORDER BY stock, name', [$d['threshold']]),
        ['id' => 'int', 'name' => 'string', 'stock' => 'int', 'status' => 'bool']);
    ok([
        'threshold' => $d['threshold'],
        'total_products' => array_sum(array_column($cats, 'products')),
        'total_stock' => array_sum(array_column($cats, 'stock')),
        'total_value' => array_sum(array_column($cats, 'value')),
        'out_of_stock' => count(array_filter($low, fn($p) => $p['stock'] === 0)),
        'by_category' => $cats,
        'low_stock' => $low,
    ]);
}, 'Báo cáo tồn kho: số lượng, giá trị (theo giá gốc) từng danh mục, hàng sắp hết (?threshold=5)', 'staff');

$r->post('/admin/inventory', function () {
    auth_staff();
    $mode = input_check(body(), ['mode' => ['type' => 'enum', 'in' => ['add', 'set'], 'required' => true, 'label' => 'Chế độ']])['mode'];
    $items = body()['items'] ?? null;
    validate(['items' => !is_array($items) || !array_is_list($items) || !$items || count($items) > 100 ? 'items phải là danh sách 1–100 sản phẩm.' : null]);

    // Kiểm tra từng dòng, báo lỗi kèm vị trí để người dùng biết dòng nào sai
    $rules = [
        'product_id' => ['type' => 'int', 'min' => 1, 'label' => 'Mã sản phẩm'],
        'quantity' => ['type' => 'int', 'min' => $mode === 'add' ? 1 : 0, 'max' => 1000000, 'label' => 'Số lượng'],
    ];
    $want = [];
    $errors = [];
    foreach ($items as $i => $row) {
        $clean = [];
        foreach ($rules as $k => $rule) {
            [$clean[$k], $err] = input_value(is_array($row) ? ($row[$k] ?? null) : null, $rule);
            if ($err) $errors["items.$i.$k"] = 'Dòng ' . ($i + 1) . ": $err";
        }
        if ($clean['product_id'] !== null && isset($want[$clean['product_id']])) $errors["items.$i.product_id"] = 'Dòng ' . ($i + 1) . ': Sản phẩm bị lặp lại.';
        if ($clean['product_id'] !== null) $want[$clean['product_id']] = (int)$clean['quantity'];
    }
    validate($errors);

    $out = [];
    api_transaction(function (PDO $pdo) use ($want, $mode, &$out) {
        ksort($want); // khoá theo thứ tự id để hai người cập nhật cùng lúc không khoá chéo nhau
        $lock = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? FOR UPDATE');
        $upd = $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?');
        foreach ($want as $id => $qty) {
            $lock->execute([$id]);
            $p = $lock->fetch();
            if (!$p) fail("Không tìm thấy sản phẩm id $id. Chưa có thay đổi nào được lưu.", 404);
            $new = $mode === 'add' ? (int)$p['stock'] + $qty : $qty;
            if ($new > 2000000000) fail("Tồn kho sản phẩm id $id vượt giới hạn.", 422);
            $upd->execute([$new, $id]);
            $out[] = ['product_id' => $id, 'name' => $p['name'], 'old_stock' => (int)$p['stock'], 'new_stock' => $new];
        }
    });
    ok(['mode' => $mode, 'updated' => count($out), 'items' => $out], 'Đã cập nhật tồn kho ' . count($out) . ' sản phẩm.');
}, 'Nhập kho/kiểm kê nhiều sản phẩm: {mode: add|set, items: [{product_id, quantity}]} – sai một dòng thì không lưu dòng nào', 'staff');
