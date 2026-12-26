<?php
// ================= Tiện ích chung =================

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function img_url(?string $path): string
{
    if (!$path) return url('tai_nguyen/hinh_anh/no-image.svg');
    if (preg_match('~^https?://~', $path)) return $path;
    return url($path);
}

function money($n): string
{
    return number_format((int)$n, 0, ',', '.') . '₫';
}

function redirect(string $path): void
{
    if (!preg_match('~^(https?:)?/~', $path)) $path = url($path);
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    return isset($_POST[$key]) ? (is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key]) : $default;
}

function slugify(string $s): string
{
    $map = [
        'a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ',
        'o' => 'òóọỏõôồốộổỗơờớợởỡ', 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ',
    ];
    $s = mb_strtolower($s);
    foreach ($map as $ascii => $chars) {
        $s = preg_replace('/[' . $chars . ']/u', $ascii, $s);
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'item';
}

// ================= CSRF =================

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) {
        http_response_code(419);
        exit('Phiên làm việc đã hết hạn, vui lòng tải lại trang.');
    }
}

// ================= Người dùng =================

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $st = db()->prepare('SELECT * FROM users WHERE id = ? AND status = 1');
            $st->execute([$_SESSION['user_id']]);
            $user = $st->fetch() ?: null;
            if (!$user) unset($_SESSION['user_id']);
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('info', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('dang_nhap.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
}

// Nhân viên hoặc quản trị viên (được vào trang quản trị)
function is_staff(): bool
{
    $u = current_user();
    return $u && in_array($u['role'], ['admin', 'staff'], true);
}

function require_staff(): void
{
    if (!is_staff()) {
        flash('error', 'Bạn không có quyền truy cập trang quản trị.');
        redirect('dang_nhap.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
}

// Trang chỉ dành cho quản trị viên; nhân viên bị đưa về trang Tổng quan
function require_admin(): void
{
    require_staff();
    if (!is_admin()) {
        flash('error', 'Chỉ quản trị viên mới được vào trang này.');
        redirect('quan_tri/');
    }
}

// Tên hiển thị của vai trò
function role_label(string $role): string
{
    return ['admin' => 'Quản trị viên', 'staff' => 'Nhân viên', 'customer' => 'Khách hàng'][$role] ?? $role;
}

function safe_next(string $next, string $fallback = 'index.php'): string
{
    // Chỉ cho phép chuyển hướng nội bộ
    if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) return $next;
    return url($fallback);
}

// ================= Sản phẩm =================

function final_price(array $p): int
{
    return ($p['sale_price'] !== null && (int)$p['sale_price'] > 0 && (int)$p['sale_price'] < (int)$p['price'])
        ? (int)$p['sale_price'] : (int)$p['price'];
}

function discount_percent(array $p): int
{
    $f = final_price($p);
    return $f < (int)$p['price'] ? (int)round(100 - $f * 100 / $p['price']) : 0;
}

function wishlist_ids(): array
{
    static $ids = null;
    if ($ids === null) {
        $ids = [];
        if ($u = current_user()) {
            $st = db()->prepare('SELECT product_id FROM wishlist WHERE user_id = ?');
            $st->execute([$u['id']]);
            $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
        }
    }
    return $ids;
}

function stars(float $rating, int $size = 14): string
{
    $html = '<span class="stars" title="' . number_format($rating, 1) . '/5">';
    for ($i = 1; $i <= 5; $i++) {
        $cls = $rating >= $i ? 'on' : ($rating >= $i - 0.5 ? 'half' : '');
        $html .= '<svg class="' . $cls . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg>';
    }
    return $html . '</span>';
}

function product_card(array $p): string
{
    $fp = final_price($p);
    $off = discount_percent($p);
    $liked = in_array((int)$p['id'], wishlist_ids(), true);
    $link = url('chi_tiet_san_pham.php?slug=' . urlencode($p['slug']));
    ob_start(); ?>
    <div class="product-card">
        <div class="pc-thumb">
            <?php if ($off): ?><span class="badge-sale">-<?= $off ?>%</span><?php endif; ?>
            <?php if ((int)$p['stock'] <= 0): ?><span class="badge-out">Hết hàng</span><?php endif; ?>
            <button class="pc-like <?= $liked ? 'active' : '' ?>" data-wishlist="<?= (int)$p['id'] ?>" title="Yêu thích"><?= icon('heart', 18) ?></button>
            <a href="<?= $link ?>"><img src="<?= e(img_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"></a>
        </div>
        <div class="pc-body">
            <div class="pc-meta">
                <span class="pc-brand"><?= e($p['brand_name'] ?? '') ?></span>
                <span class="pc-pet <?= $p['pet_type'] ?>"><?= $p['pet_type'] === 'dog' ? 'Chó' : 'Mèo' ?></span>
            </div>
            <a href="<?= $link ?>" class="pc-name"><?= e($p['name']) ?></a>
            <div class="pc-weight"><?= e($p['weight']) ?><?php if (!empty($p['sold'])): ?> · Đã bán <?= (int)$p['sold'] ?><?php endif; ?></div>
            <div class="pc-foot">
                <div class="pc-price">
                    <strong><?= money($fp) ?></strong>
                    <?php if ($off): ?><del><?= money($p['price']) ?></del><?php endif; ?>
                </div>
                <button class="btn-cart" data-add-cart="<?= (int)$p['id'] ?>" <?= (int)$p['stock'] <= 0 ? 'disabled' : '' ?> title="Thêm vào giỏ"><?= icon('cart', 18) ?></button>
            </div>
        </div>
    </div>
    <?php return ob_get_clean();
}

const PRODUCT_SELECT = 'SELECT p.*, b.name AS brand_name, c.name AS category_name, c.slug AS category_slug
    FROM products p LEFT JOIN brands b ON b.id = p.brand_id LEFT JOIN categories c ON c.id = p.category_id';

// ================= Giỏ hàng (lưu trong session) =================

function cart(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return array_sum(cart());
}

function cart_set(int $id, int $qty): void
{
    if ($qty <= 0) unset($_SESSION['cart'][$id]);
    else $_SESSION['cart'][$id] = $qty;
}

function cart_clear(): void
{
    unset($_SESSION['cart'], $_SESSION['coupon']);
}

/** Lấy chi tiết giỏ hàng + tổng tiền */
function cart_summary(): array
{
    $items = [];
    $subtotal = 0;
    $cart = cart();
    if ($cart) {
        $ids = implode(',', array_map('intval', array_keys($cart)));
        $rows = db()->query(PRODUCT_SELECT . " WHERE p.id IN ($ids) AND p.status = 1")->fetchAll();
        foreach ($rows as $p) {
            $qty = min($cart[$p['id']], max(0, (int)$p['stock']));
            if ($qty <= 0) { cart_set((int)$p['id'], 0); continue; }
            if ($qty !== $cart[$p['id']]) cart_set((int)$p['id'], $qty);
            $price = final_price($p);
            $items[] = ['product' => $p, 'qty' => $qty, 'price' => $price, 'line' => $price * $qty];
            $subtotal += $price * $qty;
        }
        // Loại bỏ sản phẩm không còn tồn tại
        $found = array_column(array_column($items, 'product'), 'id');
        foreach (array_keys(cart()) as $id) if (!in_array($id, $found)) cart_set((int)$id, 0);
    }

    $coupon = null;
    $discount = 0;
    $couponError = null;
    if (!empty($_SESSION['coupon'])) {
        [$coupon, $couponError] = validate_coupon($_SESSION['coupon'], $subtotal);
        if ($coupon) $discount = coupon_discount($coupon, $subtotal);
    }
    $shipping = ($subtotal === 0 || $subtotal >= FREE_SHIP_MIN) ? 0 : SHIPPING_FEE;
    $total = max(0, $subtotal - $discount + $shipping);

    return compact('items', 'subtotal', 'coupon', 'discount', 'couponError', 'shipping', 'total');
}

function validate_coupon(string $code, int $subtotal): array
{
    $st = db()->prepare('SELECT * FROM coupons WHERE code = ? AND status = 1');
    $st->execute([strtoupper(trim($code))]);
    $c = $st->fetch();
    if (!$c) return [null, 'Mã giảm giá không tồn tại.'];
    if ($c['expires_at'] && $c['expires_at'] < date('Y-m-d')) return [null, 'Mã giảm giá đã hết hạn.'];
    if ($c['max_uses'] > 0 && $c['used'] >= $c['max_uses']) return [null, 'Mã giảm giá đã hết lượt sử dụng.'];
    if ($subtotal < $c['min_order']) return [null, 'Đơn hàng tối thiểu ' . money($c['min_order']) . ' để dùng mã này.'];
    return [$c, null];
}

function coupon_discount(array $c, int $subtotal): int
{
    $d = $c['type'] === 'percent' ? (int)floor($subtotal * $c['value'] / 100) : (int)$c['value'];
    return min($d, $subtotal);
}

// ================= Đơn hàng =================

function order_statuses(): array
{
    return [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping'  => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã huỷ',
    ];
}

function status_badge(string $s): string
{
    return '<span class="status status-' . e($s) . '">' . e(order_statuses()[$s] ?? $s) . '</span>';
}

function payment_label(string $m): string
{
    return $m === 'bank' ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng (COD)';
}

/** Ghi lại một lần đổi trạng thái đơn: đổi từ gì sang gì, ai đổi. $old = null khi đơn vừa được tạo */
function log_order_status(int $orderId, ?string $old, string $new): void
{
    db()->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, changed_by) VALUES (?, ?, ?, ?)')
        ->execute([$orderId, $old, $new, current_user()['id'] ?? null]);
}

/** Huỷ đơn & hoàn kho (dùng luôn giao dịch đang mở nếu có) */
function cancel_order(int $orderId): void
{
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT status, coupon_code FROM orders WHERE id = ? FOR UPDATE');
    $st->execute([$orderId]);
    $order = $st->fetch();
    if ($order && $order['status'] !== 'cancelled') {
        // Cập nhật sản phẩm (theo thứ tự id) rồi mới tới mã giảm giá, cùng thứ tự với lúc đặt hàng để không khoá chéo nhau
        $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id');
        $items->execute([$orderId]);
        $up = $pdo->prepare('UPDATE products SET stock = stock + ?, sold = GREATEST(sold - ?, 0) WHERE id = ?');
        foreach ($items as $it) {
            if ($it['product_id']) $up->execute([$it['quantity'], $it['quantity'], $it['product_id']]);
        }
        if ($order['coupon_code']) {
            $pdo->prepare('UPDATE coupons SET used = GREATEST(used - 1, 0) WHERE code = ?')->execute([$order['coupon_code']]);
        }
        $pdo->prepare("UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ?")->execute([$orderId]);
        log_order_status($orderId, $order['status'], 'cancelled');
    }
    if ($own) $pdo->commit();
}

// ================= Phân trang =================

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage, 'total' => $total];
}

function pagination_links(array $pg): string
{
    if ($pg['pages'] <= 1) return '';
    $q = $_GET;
    $html = '<nav class="pagination">';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        $q['page'] = $i;
        $html .= '<a class="' . ($i === $pg['page'] ? 'active' : '') . '" href="?' . e(http_build_query($q)) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

// ================= Upload ảnh =================

function upload_image(array $file, string $dir = 'anh_tai_len/san_pham'): ?string
{
    if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Tải ảnh lên thất bại.');
    if ($file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Ảnh tối đa 5MB.');
    $info = @getimagesize($file['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'][$info[2] ?? 0] ?? null;
    if (!$ext) throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG, WEBP, GIF.');
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $abs = ROOT_PATH . '/' . $dir;
    if (!is_dir($abs)) mkdir($abs, 0775, true);
    if (!move_uploaded_file($file['tmp_name'], "$abs/$name")) throw new RuntimeException('Không lưu được ảnh.');
    return "$dir/$name";
}

// ================= Icon SVG =================

function icon(string $name, int $size = 20): string
{
    static $p = [
        'cart'   => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'heart'  => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21.2l7.8-7.8 1-1a5.5 5.5 0 0 0 0-7.8z"/>',
        'user'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users'  => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/>',
        'truck'  => '<path d="M1 3h15v13H1zM16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'gift'   => '<path d="M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>',
        'refresh'=> '<path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.5 9a9 9 0 0 1 14.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0 0 20.5 15"/>',
        'trash'  => '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>',
        'edit'   => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'eye'    => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'box'    => '<path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/>',
        'home'   => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'chart'  => '<path d="M18 20V10M12 20V4M6 20v-6"/>',
        'tag'    => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1"/>',
        'grid'   => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'mail'   => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="M22 6l-10 7L2 6"/>',
        'phone'  => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'map'    => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'check'  => '<path d="M20 6L9 17l-5-5"/>',
        'x'      => '<path d="M18 6L6 18M6 6l12 12"/>',
        'menu'   => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'star'   => '<path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
        'message'=> '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'arrow'  => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'store'  => '<path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/>',
        'paw'    => '<circle cx="5.5" cy="10" r="2"/><circle cx="9.5" cy="5.5" r="2"/><circle cx="14.5" cy="5.5" r="2"/><circle cx="18.5" cy="10" r="2"/><path d="M12 12c-3 0-6 3.5-6 6.5 0 1.8 1.5 2.5 3 2.5 1.2 0 2-.6 3-.6s1.8.6 3 .6c1.5 0 3-.7 3-2.5C18 15.5 15 12 12 12z"/>',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ($p[$name] ?? '') . '</svg>';
}
