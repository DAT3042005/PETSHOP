<?php
/** @var Router $r */

const API_PRODUCT_SELECT = 'SELECT p.*, b.name AS brand_name, c.name AS category_name, c.slug AS category_slug,
    (SELECT ROUND(AVG(rating), 1) FROM reviews WHERE product_id = p.id AND status = 1) AS rating,
    (SELECT COUNT(*) FROM reviews WHERE product_id = p.id AND status = 1) AS review_count
    FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id';

/** Tìm sản phẩm theo id hoặc slug */
function api_find_product(string $key, bool $onlyActive = true): array
{
    $col = ctype_digit($key) ? 'p.id' : 'p.slug';
    return find_or_404(API_PRODUCT_SELECT . " WHERE $col = ?" . ($onlyActive ? ' AND p.status = 1' : ''), [$key], 'Không tìm thấy sản phẩm.');
}

/** Lọc + phân trang danh sách sản phẩm (dùng chung cho cửa hàng và quản trị) */
function api_product_list(bool $admin = false): array
{
    $where = $admin ? ['1'] : ['p.status = 1'];
    $params = [];
    $priceExpr = 'COALESCE(NULLIF(p.sale_price, 0), p.price)';

    if ($q = qs('q')) { $where[] = '(p.name LIKE ? OR b.name LIKE ? OR p.short_desc LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
    if (in_array(qs('pet'), ['dog', 'cat'], true)) { $where[] = 'p.pet_type = ?'; $params[] = qs('pet'); }
    if ($c = qs('category')) { $where[] = ctype_digit((string)$c) ? 'p.category_id = ?' : 'c.slug = ?'; $params[] = $c; }
    if ($b = qs('brand')) { $where[] = ctype_digit((string)$b) ? 'p.brand_id = ?' : 'b.slug = ?'; $params[] = $b; }
    if (qs('sale')) $where[] = 'p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price';
    if (qs('featured')) $where[] = 'p.is_featured = 1';
    if (qs('min') !== null) { $where[] = "$priceExpr >= ?"; $params[] = (int)qs('min'); }
    if (qs('max') !== null) { $where[] = "$priceExpr <= ?"; $params[] = (int)qs('max'); }
    if ($ids = qs('ids')) {
        $ids = array_filter(array_map('intval', explode(',', $ids)));
        if ($ids) $where[] = 'p.id IN (' . implode(',', $ids) . ')';
    }
    if ($admin && qs('stock') === 'low') $where[] = 'p.stock <= 5';
    if ($admin && qs('stock') === 'out') $where[] = 'p.stock = 0';

    $sorts = [
        'newest' => 'p.created_at DESC, p.id DESC', 'bestseller' => 'p.sold DESC', 'name' => 'p.name ASC',
        'price_asc' => "$priceExpr ASC", 'price_desc' => "$priceExpr DESC", 'discount' => '(p.price - ' . $priceExpr . ') / p.price DESC',
        'id_desc' => 'p.id DESC',
    ];
    $sort = $sorts[qs('sort', $admin ? 'id_desc' : 'newest')] ?? $sorts['newest'];

    $w = implode(' AND ', $where);
    $from = 'FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id';
    $st = db()->prepare("SELECT COUNT(*) $from WHERE $w");
    $st->execute($params);
    $limit = max(1, min(100, (int)qs('limit', 12)));
    $pg = paginate((int)$st->fetchColumn(), $limit, (int)qs('page', 1));

    $st = db()->prepare(API_PRODUCT_SELECT . " WHERE $w ORDER BY $sort LIMIT {$pg['limit']} OFFSET {$pg['offset']}");
    $st->execute($params);
    return paged(array_map('product_json', $st->fetchAll()), $pg);
}

// ---------- Sản phẩm ----------

$r->get('/products', fn() => ok(api_product_list()),
    'Danh sách sản phẩm. Tham số: q, pet (dog|cat), category (id|slug), brand (id|slug), sale, featured, min, max, ids, sort (newest|bestseller|price_asc|price_desc|name|discount), page, limit');

$r->get('/products/{key}', fn($p) => ok(product_json(api_find_product($p['key']), true)),
    'Chi tiết sản phẩm theo id hoặc slug');

$r->get('/products/{key}/related', function ($p) {
    $prod = api_find_product($p['key']);
    $st = db()->prepare(API_PRODUCT_SELECT . ' WHERE p.status = 1 AND p.id <> ? AND (p.category_id = ? OR p.brand_id = ?) ORDER BY p.category_id = ? DESC, p.sold DESC LIMIT ' . max(1, min(12, (int)qs('limit', 4))));
    $st->execute([$prod['id'], $prod['category_id'], $prod['brand_id'], $prod['category_id']]);
    ok(array_map('product_json', $st->fetchAll()));
}, 'Sản phẩm liên quan (cùng danh mục/thương hiệu)');

$r->get('/products/{key}/reviews', function ($p) {
    $prod = api_find_product($p['key']);
    $st = db()->prepare('SELECT r.id, r.rating, r.comment, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? AND r.status = 1 ORDER BY r.created_at DESC');
    $st->execute([$prod['id']]);
    $rows = $st->fetchAll();
    $dist = array_fill_keys([5, 4, 3, 2, 1], 0);
    foreach ($rows as $row) $dist[(int)$row['rating']]++;

    $canReview = false;
    if ($u = current_user()) {
        $st = db()->prepare("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.user_id = ? AND i.product_id = ? AND o.status = 'completed' LIMIT 1");
        $st->execute([$u['id'], $prod['id']]);
        $canReview = (bool)$st->fetchColumn();
    }
    ok([
        'average' => $rows ? round(array_sum(array_column($rows, 'rating')) / count($rows), 1) : 0,
        'count' => count($rows),
        'distribution' => $dist,
        'can_review' => $canReview,
        'logged_in' => (bool)current_user(),
        'items' => array_map(fn($x) => ['id' => (int)$x['id'], 'rating' => (int)$x['rating'], 'comment' => $x['comment'], 'name' => $x['name'], 'created_at' => $x['created_at']], $rows),
    ]);
}, 'Danh sách đánh giá + thống kê sao của sản phẩm');

$r->post('/products/{key}/reviews', function ($p) {
    $u = auth_user();
    $prod = api_find_product($p['key']);
    $rating = in_int('rating', 'Số sao', 1, 5);
    $comment = mb_substr((string)in('comment', ''), 0, 1000);
    $st = db()->prepare("SELECT 1 FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.user_id = ? AND i.product_id = ? AND o.status = 'completed' LIMIT 1");
    $st->execute([$u['id'], $prod['id']]);
    if (!$st->fetchColumn()) fail('Bạn chỉ có thể đánh giá sản phẩm đã mua và nhận hàng thành công.', 403);

    $st = db()->prepare('SELECT id FROM reviews WHERE product_id = ? AND user_id = ?');
    $st->execute([$prod['id'], $u['id']]);
    if ($id = $st->fetchColumn()) {
        db()->prepare('UPDATE reviews SET rating = ?, comment = ?, created_at = NOW() WHERE id = ?')->execute([$rating, $comment, $id]);
        ok(['id' => (int)$id], 'Đã cập nhật đánh giá của bạn.');
    }
    db()->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)')->execute([$prod['id'], $u['id'], $rating, $comment]);
    created(['id' => (int)db()->lastInsertId()], 'Cảm ơn bạn đã đánh giá sản phẩm!');
}, 'Gửi/cập nhật đánh giá (chỉ khi đã mua và nhận hàng)', 'user');

// ---------- Danh mục & thương hiệu ----------

$r->get('/categories', function () {
    $rows = db()->query('SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id AND status = 1) AS product_count,
        (SELECT image FROM products WHERE category_id = c.id AND status = 1 ORDER BY sold DESC LIMIT 1) AS image FROM categories c ORDER BY c.id')->fetchAll();
    if (in_array(qs('pet'), ['dog', 'cat'], true)) $rows = array_values(array_filter($rows, fn($c) => in_array($c['pet_type'], [qs('pet'), 'both'], true)));
    ok(array_map(fn($c) => [
        'id' => (int)$c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'pet_type' => $c['pet_type'],
        'description' => $c['description'], 'product_count' => (int)$c['product_count'], 'image_url' => img_url($c['image']),
    ], $rows));
}, 'Danh sách danh mục (lọc ?pet=dog|cat)');

$r->get('/categories/{key}', function ($p) {
    $col = ctype_digit($p['key']) ? 'id' : 'slug';
    $c = find_or_404("SELECT * FROM categories WHERE $col = ?", [$p['key']], 'Không tìm thấy danh mục.');
    ok(['id' => (int)$c['id'], 'name' => $c['name'], 'slug' => $c['slug'], 'pet_type' => $c['pet_type'], 'description' => $c['description']]);
}, 'Chi tiết danh mục theo id hoặc slug');

$r->get('/brands', function () {
    $rows = db()->query('SELECT b.*, (SELECT COUNT(*) FROM products WHERE brand_id = b.id AND status = 1) AS product_count FROM brands b ORDER BY b.name')->fetchAll();
    ok(array_map(fn($b) => ['id' => (int)$b['id'], 'name' => $b['name'], 'slug' => $b['slug'], 'product_count' => (int)$b['product_count']], $rows));
}, 'Danh sách thương hiệu');

// ---------- Trang chủ & khác ----------

$r->get('/home', function () {
    $pdo = db();
    $q = fn(string $where, string $order, int $limit) => array_map('product_json', $pdo->query(API_PRODUCT_SELECT . " WHERE p.status = 1 $where ORDER BY $order LIMIT $limit")->fetchAll());
    $stats = $pdo->query('SELECT (SELECT COUNT(*) FROM products WHERE status = 1) AS products, (SELECT COUNT(*) FROM brands) AS brands, (SELECT COALESCE(SUM(sold), 0) FROM products) AS sold')->fetch();
    $reviews = $pdo->query('SELECT r.rating, r.comment, u.name, p.name AS product_name FROM reviews r JOIN users u ON u.id = r.user_id JOIN products p ON p.id = r.product_id WHERE r.status = 1 AND r.rating >= 4 ORDER BY r.created_at DESC LIMIT 3')->fetchAll();
    ok([
        'stats' => array_map('intval', $stats),
        'featured' => $q('AND p.is_featured = 1', 'p.id DESC', 8),
        'on_sale' => $q('AND p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price', '(p.price - p.sale_price) / p.price DESC', 4),
        'bestsellers' => $q('', 'p.sold DESC', 8),
        'testimonials' => array_map(fn($x) => ['rating' => (int)$x['rating'], 'comment' => $x['comment'], 'name' => $x['name'], 'product_name' => $x['product_name']], $reviews),
    ]);
}, 'Dữ liệu trang chủ: thống kê, nổi bật, giảm giá, bán chạy, đánh giá');

$r->get('/coupons', function () {
    $d = input_check($_GET, ['subtotal' => ['type' => 'int', 'min' => 0, 'max' => API_MAX_PRICE, 'label' => 'Tạm tính']]);
    $subtotal = $d['subtotal'] ?? (int)cart_summary()['subtotal'];
    $st = db()->prepare('SELECT * FROM coupons WHERE status = 1 AND (expires_at IS NULL OR expires_at >= ?) AND (max_uses = 0 OR used < max_uses) ORDER BY min_order, id');
    $st->execute([date('Y-m-d')]);
    ok(array_map(fn($c) => [
        'code' => $c['code'], 'type' => $c['type'], 'value' => (int)$c['value'], 'min_order' => (int)$c['min_order'], 'expires_at' => $c['expires_at'],
        'usable' => $subtotal >= $c['min_order'],
        'need_more' => max(0, (int)$c['min_order'] - $subtotal),
        'discount' => $subtotal >= $c['min_order'] ? coupon_discount($c, $subtotal) : 0,
    ], $st->fetchAll()));
}, 'Các mã giảm giá còn dùng được, kèm số tiền được giảm (?subtotal=, mặc định lấy theo giỏ hàng)');

$r->get('/coupons/{code}', function ($p) {
    $subtotal = (int)qs('subtotal', cart_summary()['subtotal']);
    [$c, $err] = validate_coupon($p['code'], $subtotal);
    if (!$c) fail($err, 422);
    ok(['code' => $c['code'], 'type' => $c['type'], 'value' => (int)$c['value'], 'min_order' => (int)$c['min_order'],
        'expires_at' => $c['expires_at'], 'discount' => coupon_discount($c, $subtotal)], 'Mã giảm giá hợp lệ.');
}, 'Kiểm tra mã giảm giá (?subtotal=)');

$r->post('/contacts', function () {
    $d = ['name' => (string)in('name', ''), 'email' => (string)in('email', ''), 'phone' => (string)in('phone', ''), 'message' => (string)in('message', '')];
    validate([
        'name' => mb_strlen($d['name']) < 2 ? 'Vui lòng nhập họ tên.' : too_long($d['name'], 100, 'Họ tên'),
        'email' => !filter_var($d['email'], FILTER_VALIDATE_EMAIL) ? 'Email không hợp lệ.' : too_long($d['email'], 150, 'Email'),
        'phone' => too_long($d['phone'], 20, 'Số điện thoại'),
        'message' => mb_strlen($d['message']) < 10 ? 'Nội dung tối thiểu 10 ký tự.' : null,
    ]);
    // Nếu khách đã đăng nhập thì lưu lại người gửi (khách vãng lai: user_id = NULL)
    $u = current_user();
    db()->prepare('INSERT INTO contacts (user_id, name, email, phone, message) VALUES (?, ?, ?, ?, ?)')->execute([$u['id'] ?? null, $d['name'], $d['email'], $d['phone'] ?: null, mb_substr($d['message'], 0, 2000)]);
    created(['id' => (int)db()->lastInsertId()], 'Cảm ơn bạn! Chúng tôi sẽ phản hồi trong vòng 24 giờ.');
}, 'Gửi liên hệ / góp ý');
