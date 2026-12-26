<?php
/** @var Router $r */

// ================= Xác thực =================

$r->get('/auth/csrf', fn() => ok(['csrf_token' => csrf_token()]), 'Lấy CSRF token (dùng cho request form/multipart)');

$r->get('/auth/me', function () {
    $u = current_user();
    ok($u ? user_json($u) : null, $u ? null : 'Chưa đăng nhập', 200, ['cart_count' => cart_count()]);
}, 'Thông tin người dùng đang đăng nhập (null nếu chưa đăng nhập)');

$r->post('/auth/login', function () {
    $email = mb_strtolower((string)in('email', ''));
    validate(['email' => $email === '' ? 'Vui lòng nhập email.' : null, 'password' => in('password', '') === '' ? 'Vui lòng nhập mật khẩu.' : null]);
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();
    if (!$u || !password_verify((string)in('password'), $u['password'])) fail('Email hoặc mật khẩu không đúng.', 401);
    if (!$u['status']) fail('Tài khoản của bạn đã bị khoá. Vui lòng liên hệ cửa hàng.', 403);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id'];
    $next = (string)in('next', '');
    ok(user_json($u), 'Xin chào ' . $u['name'] . '!', 200, ['redirect' => safe_next($next, in_array($u['role'], ['admin', 'staff'], true) ? 'quan_tri/' : 'index.php')]);
}, 'Đăng nhập: {email, password, next?}');

$r->post('/auth/register', function () {
    $d = ['name' => (string)in('name', ''), 'email' => mb_strtolower((string)in('email', '')), 'phone' => (string)in('phone', '')];
    $pass = (string)in('password', '');
    $errors = [
        'name' => mb_strlen($d['name']) < 2 ? 'Vui lòng nhập họ tên.' : too_long($d['name'], 100, 'Họ tên'),
        'email' => !filter_var($d['email'], FILTER_VALIDATE_EMAIL) ? 'Email không hợp lệ.' : too_long($d['email'], 150, 'Email'),
        'phone' => $d['phone'] !== '' && !preg_match('/^0\d{9,10}$/', $d['phone']) ? 'Số điện thoại không hợp lệ.' : null,
        'password' => strlen($pass) < 6 ? 'Mật khẩu phải có ít nhất 6 ký tự.' : null,
        'password_confirmation' => $pass !== (string)in('password_confirmation', '') ? 'Mật khẩu nhập lại không khớp.' : null,
    ];
    validate($errors);
    $st = db()->prepare('SELECT 1 FROM users WHERE email = ?');
    $st->execute([$d['email']]);
    if ($st->fetchColumn()) fail('Email này đã được đăng ký.', 409, ['email' => 'Email này đã được đăng ký.']);
    db()->prepare('INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)')
        ->execute([$d['name'], $d['email'], $d['phone'] ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
    $id = (int)db()->lastInsertId();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    json_out(['success' => true, 'message' => 'Đăng ký thành công! Chào mừng bạn đến với PinkPaw.', 'data' => user_json($st->fetch()),
        'redirect' => safe_next((string)in('next', ''))], 201);
}, 'Đăng ký: {name, email, phone?, password, password_confirmation}');

$r->post('/auth/logout', function () {
    unset($_SESSION['user_id']);
    cart_clear(); // giỏ hàng gắn với người dùng, không để lại cho người dùng sau trên cùng máy
    session_regenerate_id(true);
    ok(null, 'Bạn đã đăng xuất.');
}, 'Đăng xuất', 'user');

// ================= Tài khoản =================

$r->get('/account', function () {
    $u = auth_user();
    $st = db()->prepare("SELECT COUNT(*) AS orders, COALESCE(SUM(CASE WHEN status = 'completed' THEN total END), 0) AS spent FROM orders WHERE user_id = ?");
    $st->execute([$u['id']]);
    $s = $st->fetch();
    ok(user_json($u) + ['order_count' => (int)$s['orders'], 'total_spent' => (int)$s['spent']]);
}, 'Hồ sơ + thống kê mua hàng của tôi', 'user');

$r->put('/account', function () {
    $u = auth_user();
    $name = (string)in('name', '');
    $phone = (string)in('phone', '');
    validate([
        'name' => mb_strlen($name) < 2 ? 'Vui lòng nhập họ tên.' : too_long($name, 100, 'Họ tên'),
        'address' => too_long((string)in('address', ''), 255, 'Địa chỉ'),
        'phone' => $phone !== '' && !preg_match('/^0\d{9,10}$/', $phone) ? 'Số điện thoại không hợp lệ.' : null,
    ]);
    db()->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?')->execute([$name, $phone ?: null, in('address') ?: null, $u['id']]);
    ok(null, 'Đã cập nhật thông tin tài khoản.');
}, 'Cập nhật hồ sơ: {name, phone, address}', 'user');

$r->put('/account/password', function () {
    $u = auth_user();
    validate([
        'current_password' => !password_verify((string)in('current_password', ''), $u['password']) ? 'Mật khẩu hiện tại không đúng.' : null,
        'new_password' => strlen((string)in('new_password', '')) < 6 ? 'Mật khẩu mới phải có ít nhất 6 ký tự.' : null,
        'new_password_confirmation' => in('new_password') !== in('new_password_confirmation') ? 'Mật khẩu nhập lại không khớp.' : null,
    ]);
    db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash((string)in('new_password'), PASSWORD_DEFAULT), $u['id']]);
    ok(null, 'Đổi mật khẩu thành công.');
}, 'Đổi mật khẩu: {current_password, new_password, new_password_confirmation}', 'user');

// ================= Giỏ hàng (session) =================

function api_cart_product(int $id): array
{
    return find_or_404('SELECT id, name, stock FROM products WHERE id = ? AND status = 1', [$id], 'Sản phẩm không tồn tại.');
}

/** Giỏ hàng chỉ dành cho người đã đăng nhập */
function api_cart_auth(): array
{
    if (!current_user()) fail('Vui lòng đăng nhập để sử dụng giỏ hàng.', 401);
    return auth_user();
}

$r->get('/cart', function () {
    api_cart_auth();
    ok(cart_json());
}, 'Giỏ hàng hiện tại + tổng tiền', 'user');

$r->post('/cart/items', function () {
    api_cart_auth();
    $p = api_cart_product((int)in('product_id'));
    $qty = in_int('quantity', 'Số lượng', 1, 1000000, 1);
    if ($p['stock'] <= 0) fail('Sản phẩm đã hết hàng.', 409);
    $current = cart()[$p['id']] ?? 0;
    $msg = 'Đã thêm "' . $p['name'] . '" vào giỏ hàng.';
    if ($current + $qty > $p['stock']) {
        $qty = $p['stock'] - $current;
        $msg = 'Chỉ còn ' . $p['stock'] . ' sản phẩm, đã thêm tối đa vào giỏ.';
    }
    cart_set((int)$p['id'], $current + max(0, $qty));
    ok(cart_json(), $msg, 201);
}, 'Thêm sản phẩm vào giỏ: {product_id, quantity}', 'user');

$r->put('/cart/items/{id}', function ($a) {
    api_cart_auth();
    $p = api_cart_product((int)$a['id']);
    if (!isset(cart()[$p['id']])) fail('Sản phẩm không có trong giỏ hàng.', 404);
    $qty = in_int('quantity', 'Số lượng', 0, 1000000);
    $msg = null;
    if ($qty > $p['stock']) { $qty = (int)$p['stock']; $msg = 'Chỉ còn ' . $p['stock'] . ' sản phẩm trong kho.'; }
    cart_set((int)$p['id'], $qty);
    ok(cart_json(), $msg ?? ($qty ? 'Đã cập nhật số lượng.' : 'Đã xoá sản phẩm khỏi giỏ.'));
}, 'Cập nhật số lượng: {quantity} (0 = xoá)', 'user');

$r->delete('/cart/items/{id}', function ($a) {
    api_cart_auth();
    if (!isset(cart()[(int)$a['id']])) fail('Sản phẩm không có trong giỏ hàng.', 404);
    cart_set((int)$a['id'], 0);
    ok(cart_json(), 'Đã xoá sản phẩm khỏi giỏ hàng.');
}, 'Xoá một sản phẩm khỏi giỏ', 'user');

$r->delete('/cart', function () {
    api_cart_auth();
    cart_clear();
    ok(cart_json(), 'Đã xoá toàn bộ giỏ hàng.');
}, 'Xoá toàn bộ giỏ hàng', 'user');

$r->post('/cart/coupon', function () {
    api_cart_auth();
    [$c, $err] = validate_coupon((string)in('code', ''), cart_summary()['subtotal']);
    if (!$c) fail($err, 422);
    $_SESSION['coupon'] = $c['code'];
    ok(cart_json(), 'Áp dụng mã ' . $c['code'] . ' thành công!');
}, 'Áp dụng mã giảm giá: {code}', 'user');

$r->delete('/cart/coupon', function () {
    api_cart_auth();
    unset($_SESSION['coupon']);
    ok(cart_json(), 'Đã gỡ mã giảm giá.');
}, 'Gỡ mã giảm giá', 'user');

// ================= Yêu thích =================

$r->get('/wishlist', function () {
    $u = auth_user();
    $st = db()->prepare(API_PRODUCT_SELECT . ' JOIN wishlist w ON w.product_id = p.id WHERE w.user_id = ? AND p.status = 1 ORDER BY w.created_at DESC');
    $st->execute([$u['id']]);
    ok(array_map('product_json', $st->fetchAll()));
}, 'Danh sách sản phẩm yêu thích', 'user');

$r->post('/wishlist', function () {
    $u = auth_user();
    $id = (int)in('product_id');
    find_or_404('SELECT id FROM products WHERE id = ?', [$id], 'Sản phẩm không tồn tại.');
    db()->prepare('INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)')->execute([$u['id'], $id]);
    created(['product_id' => $id, 'liked' => true], 'Đã thêm vào danh sách yêu thích ♥');
}, 'Thêm vào yêu thích: {product_id}', 'user');

$r->post('/wishlist/to-cart', function () {
    $u = auth_user();
    $st = db()->prepare('SELECT p.id, p.name, p.stock FROM wishlist w JOIN products p ON p.id = w.product_id WHERE w.user_id = ? AND p.status = 1 ORDER BY w.created_at DESC, p.id');
    $st->execute([$u['id']]);
    $rows = $st->fetchAll();
    if (!$rows) fail('Danh sách yêu thích đang trống.', 409);
    $added = $skipped = [];
    foreach ($rows as $p) {
        $id = (int)$p['id'];
        // Đã có trong giỏ thì giữ nguyên số lượng, để bấm hai lần không bị cộng dồn
        $why = isset(cart()[$id]) ? 'Đã có trong giỏ' : ($p['stock'] <= 0 ? 'Hết hàng' : null);
        if ($why) { $skipped[] = ['product_id' => $id, 'name' => $p['name'], 'reason' => $why]; continue; }
        cart_set($id, 1);
        $added[] = $id;
    }
    if (!$added) fail('Các sản phẩm yêu thích đều đã có trong giỏ hoặc đang hết hàng.', 409);
    ok(['added' => $added, 'skipped' => $skipped, 'cart' => cart_json()], 'Đã thêm ' . count($added) . ' sản phẩm yêu thích vào giỏ hàng.');
}, 'Thêm tất cả sản phẩm yêu thích vào giỏ, mỗi món 1 (bỏ qua món hết hàng hoặc đã có trong giỏ)', 'user');

$r->delete('/wishlist', function () {
    $u = auth_user();
    $st = db()->prepare('DELETE FROM wishlist WHERE user_id = ?');
    $st->execute([$u['id']]);
    ok(['removed' => $st->rowCount()], 'Đã xoá toàn bộ danh sách yêu thích.');
}, 'Xoá toàn bộ danh sách yêu thích', 'user');

$r->delete('/wishlist/{id}', function ($a) {
    $u = auth_user();
    db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?')->execute([$u['id'], (int)$a['id']]);
    ok(['product_id' => (int)$a['id'], 'liked' => false], 'Đã bỏ khỏi danh sách yêu thích.');
}, 'Bỏ sản phẩm khỏi yêu thích', 'user');

// ================= Đơn hàng của khách =================

function api_my_order(string $code): array
{
    return find_or_404('SELECT * FROM orders WHERE code = ? AND user_id = ?', [$code, auth_user()['id']], 'Không tìm thấy đơn hàng.');
}

function api_order_items(int $orderId): array
{
    $st = db()->prepare('SELECT i.*, p.slug FROM order_items i LEFT JOIN products p ON p.id = i.product_id WHERE i.order_id = ?');
    $st->execute([$orderId]);
    return $st->fetchAll();
}

$r->get('/orders', function () {
    $u = auth_user();
    $sql = 'SELECT o.*, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) AS item_count,
        (SELECT image FROM order_items WHERE order_id = o.id LIMIT 1) AS thumb FROM orders o WHERE o.user_id = ?';
    $params = [$u['id']];
    if (isset(order_statuses()[qs('status', '')])) { $sql .= ' AND o.status = ?'; $params[] = qs('status'); }
    $st = db()->prepare($sql . ' ORDER BY o.created_at DESC');
    $st->execute($params);
    ok(array_map(fn($o) => order_json($o), $st->fetchAll()), null, 200, ['statuses' => order_statuses()]);
}, 'Danh sách đơn hàng của tôi (?status=)', 'user');

$r->get('/orders/{code}', function ($a) {
    $o = api_my_order($a['code']);
    ok(order_json($o, api_order_items((int)$o['id'])));
}, 'Chi tiết đơn hàng của tôi', 'user');

$r->post('/orders', function () {
    $u = auth_user();
    $before = cart();
    $sum = cart_summary(); // tự bớt số lượng nếu kho không đủ, nên phải so lại với giỏ ban đầu
    if ($before != cart()) fail('Có sản phẩm trong giỏ không còn đủ hàng nên giỏ đã được cập nhật. Vui lòng kiểm tra lại giỏ hàng.', 409);
    if ($sum['items'] && $sum['couponError']) {
        unset($_SESSION['coupon']);
        fail($sum['couponError'] . ' Mã đã được gỡ khỏi giỏ, vui lòng kiểm tra lại tổng tiền.', 409);
    }
    if (!$sum['items']) fail('Giỏ hàng trống, hãy chọn sản phẩm trước khi đặt hàng.', 422);
    $d = [
        'name' => (string)in('customer_name', ''), 'phone' => (string)in('phone', ''), 'email' => (string)in('email', ''),
        'address' => (string)in('address', ''), 'note' => mb_substr((string)in('note', ''), 0, 500),
        'payment' => 'cod', // Chỉ hỗ trợ thanh toán khi nhận hàng
    ];
    validate([
        'customer_name' => mb_strlen($d['name']) < 2 ? 'Vui lòng nhập họ tên người nhận.' : too_long($d['name'], 100, 'Họ tên người nhận'),
        'phone' => !preg_match('/^0\d{9,10}$/', $d['phone']) ? 'Số điện thoại không hợp lệ (VD: 0912345678).' : null,
        'email' => $d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL) ? 'Email không hợp lệ.' : too_long($d['email'], 150, 'Email'),
        'address' => mb_strlen($d['address']) < 8 ? 'Vui lòng nhập địa chỉ giao hàng đầy đủ.' : too_long($d['address'], 255, 'Địa chỉ giao hàng'),
    ]);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT stock, status FROM products WHERE id = ? FOR UPDATE');
        $sorted = $sum['items'];
        usort($sorted, fn($x, $y) => $x['product']['id'] <=> $y['product']['id']); // khoá theo thứ tự id để không khoá chéo nhau
        foreach ($sorted as $it) {
            $lock->execute([$it['product']['id']]);
            $row = $lock->fetch();
            if (!$row || !$row['status'] || $row['stock'] < $it['qty']) {
                throw new ApiException('Sản phẩm "' . $it['product']['name'] . '" không đủ hàng. Vui lòng kiểm tra lại giỏ hàng.', 409);
            }
        }
        $couponCode = null;
        if ($sum['coupon']) {
            $upd = $pdo->prepare('UPDATE coupons SET used = used + 1 WHERE id = ? AND (max_uses = 0 OR used < max_uses)');
            $upd->execute([$sum['coupon']['id']]);
            if (!$upd->rowCount()) throw new ApiException('Mã giảm giá vừa hết lượt sử dụng.', 409);
            $couponCode = $sum['coupon']['code'];
        }
        $code = 'PP' . date('ymd') . strtoupper(bin2hex(random_bytes(2)));
        $pdo->prepare('INSERT INTO orders (code, user_id, customer_name, phone, email, address, note, subtotal, discount, shipping_fee, total, coupon_code, payment_method)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$code, $u['id'], $d['name'], $d['phone'], $d['email'] ?: null, $d['address'], $d['note'],
                $sum['subtotal'], $sum['discount'], $sum['shipping'], $sum['total'], $couponCode, $d['payment']]);
        $orderId = (int)$pdo->lastInsertId();
        log_order_status($orderId, null, 'pending');
        $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, image, price, quantity) VALUES (?, ?, ?, ?, ?, ?)');
        $dec = $pdo->prepare('UPDATE products SET stock = stock - ?, sold = sold + ? WHERE id = ?');
        foreach ($sum['items'] as $it) {
            $p = $it['product'];
            $ins->execute([$orderId, $p['id'], $p['name'], $p['image'], $it['price'], $it['qty']]);
            $dec->execute([$it['qty'], $it['qty'], $p['id']]);
        }
        $pdo->prepare("UPDATE users SET phone = COALESCE(NULLIF(phone, ''), ?), address = COALESCE(NULLIF(address, ''), ?) WHERE id = ?")
            ->execute([$d['phone'], $d['address'], $u['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    cart_clear();
    $o = api_my_order($code);
    json_out(['success' => true, 'message' => 'Đặt hàng thành công!', 'data' => order_json($o, api_order_items($orderId)),
        'redirect' => url('dat_hang_thanh_cong.php?code=' . $code)], 201);
}, 'Đặt hàng từ giỏ: {customer_name, phone, email?, address, note?} (thanh toán khi nhận hàng - COD)', 'user');

$r->post('/orders/{code}/cancel', function ($a) {
    $o = api_my_order($a['code']);
    api_transaction(function () use ($o) {
        // Khoá dòng rồi mới kiểm tra, để không huỷ nhầm đơn vừa được nhân viên xác nhận
        $status = find_or_404('SELECT status FROM orders WHERE id = ? FOR UPDATE', [$o['id']], 'Không tìm thấy đơn hàng.')['status'];
        if ($status === 'cancelled') fail('Đơn hàng này đã được huỷ trước đó.', 409);
        if ($status !== 'pending') fail('Đơn hàng đã được xác nhận, không thể huỷ. Vui lòng liên hệ hotline.', 409);
        cancel_order((int)$o['id']);
    });
    ok(order_json(api_my_order($a['code'])), 'Đã huỷ đơn hàng ' . $o['code'] . '.');
}, 'Huỷ đơn hàng (chỉ khi đang chờ xác nhận) – hoàn kho tự động', 'user');

$r->post('/orders/{code}/reorder', function ($a) {
    $o = api_my_order($a['code']);
    $st = db()->prepare('SELECT i.product_id, i.quantity, p.stock FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ? AND p.status = 1');
    $st->execute([$o['id']]);
    $added = 0;
    foreach ($st as $it) {
        $q = min((int)$it['stock'], (cart()[$it['product_id']] ?? 0) + (int)$it['quantity']);
        if ($q > 0) { cart_set((int)$it['product_id'], $q); $added++; }
    }
    if (!$added) fail('Các sản phẩm trong đơn hiện đã hết hàng.', 409);
    ok(cart_json(), 'Đã thêm ' . $added . ' sản phẩm vào giỏ hàng.', 200, ['redirect' => url('gio_hang.php')]);
}, 'Mua lại: thêm toàn bộ sản phẩm của đơn vào giỏ', 'user');
