<?php
// ================= Thư viện REST API =================

class ApiException extends Exception
{
    public function __construct(string $message, public int $status = 400, public array $errors = [])
    {
        parent::__construct($message);
    }
}

/** Router tối giản: hỗ trợ tham số dạng /products/{id} */
class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler, string $desc = '', string $access = 'public'): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'pattern', 'regex', 'handler', 'desc', 'access');
    }

    public function get(string $p, callable $h, string $d = '', string $a = 'public'): void { $this->add('GET', $p, $h, $d, $a); }
    public function post(string $p, callable $h, string $d = '', string $a = 'public'): void { $this->add('POST', $p, $h, $d, $a); }
    public function put(string $p, callable $h, string $d = '', string $a = 'public'): void { $this->add('PUT', $p, $h, $d, $a); }
    public function patch(string $p, callable $h, string $d = '', string $a = 'public'): void { $this->add('PATCH', $p, $h, $d, $a); }
    public function delete(string $p, callable $h, string $d = '', string $a = 'public'): void { $this->add('DELETE', $p, $h, $d, $a); }

    public function routes(): array
    {
        return array_map(fn($r) => ['method' => $r['method'], 'path' => '/api' . $r['pattern'], 'description' => $r['desc'], 'access' => $r['access']], $this->routes);
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        $allowed = [];
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) continue;
            if ($r['method'] !== $method) { $allowed[] = $r['method']; continue; }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            ($r['handler'])($params);
            return;
        }
        if ($allowed) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            throw new ApiException('Phương thức ' . $method . ' không được hỗ trợ cho ' . $path, 405);
        }
        throw new ApiException('Không tìm thấy endpoint ' . $method . ' ' . $path, 404);
    }
}

// ----- Phản hồi -----

function json_out(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    // In JSON có xuống dòng, thụt lề để dễ đọc khi gọi API bằng terminal (curl)
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
    exit;
}

function ok($data = null, ?string $message = null, int $status = 200, array $extra = []): never
{
    json_out(['success' => true, 'message' => $message, 'data' => $data] + $extra, $status);
}

function created($data = null, ?string $message = null): never
{
    ok($data, $message, 201);
}

function fail(string $message, int $status = 400, array $errors = []): never
{
    throw new ApiException($message, $status, $errors);
}

// ----- Dữ liệu vào -----

function body(): array
{
    static $data = null;
    if ($data === null) {
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($type, 'application/json')) {
            $raw = file_get_contents('php://input');
            $data = trim($raw) === '' ? [] : json_decode($raw, true);
            if (!is_array($data)) throw new ApiException('Body JSON không hợp lệ: ' . json_last_error_msg(), 400);
        } elseif ($_POST) {
            $data = $_POST;
        } else {
            parse_str(file_get_contents('php://input'), $data);
        }
        array_walk_recursive($data, function (&$v) { if (is_string($v)) $v = trim($v); });
    }
    return $data;
}

/** Trường đơn chỉ nhận chuỗi/số/đúng-sai; gửi mảng hoặc chuỗi sai mã hoá -> 422 */
function scalar_or_422(string $key, $v)
{
    if (!is_scalar($v) || (is_string($v) && !mb_check_encoding($v, 'UTF-8'))) validate([$key => "Trường $key không đúng kiểu dữ liệu."]);
    return $v;
}

function in(string $key, $default = null)
{
    $b = body();
    return array_key_exists($key, $b) && $b[$key] !== null ? scalar_or_422($key, $b[$key]) : $default;
}

function qs(string $key, $default = null)
{
    return isset($_GET[$key]) && $_GET[$key] !== '' ? scalar_or_422($key, $_GET[$key]) : $default;
}

/** Ném lỗi 422 nếu có lỗi kiểm tra dữ liệu */
function validate(array $errors): void
{
    $errors = array_filter($errors);
    if ($errors) throw new ApiException(reset($errors), 422, $errors);
}

// ----- Xác thực -----

function auth_user(): array
{
    $u = current_user();
    if (!$u) fail('Bạn cần đăng nhập để thực hiện thao tác này.', 401);
    return $u;
}

function auth_admin(): array
{
    $u = auth_user();
    if ($u['role'] !== 'admin') fail('Chỉ quản trị viên mới có quyền thực hiện thao tác này.', 403);
    return $u;
}

// Nhân viên hoặc quản trị viên (được vào trang quản trị)
function auth_staff(): array
{
    $u = auth_user();
    if (!in_array($u['role'], ['admin', 'staff'], true)) fail('Bạn không có quyền truy cập trang quản trị.', 403);
    return $u;
}

/**
 * Chống CSRF cho request thay đổi dữ liệu:
 * - Request JSON (application/json) được chấp nhận vì trình duyệt không thể gửi chéo trang nếu không có CORS.
 * - Request dạng form/multipart phải kèm header X-CSRF-Token.
 */
function api_csrf_check(): void
{
    // Chỉ POST mới có thể bị gửi chéo trang bằng form HTML; PUT/PATCH/DELETE luôn cần preflight CORS
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($type, 'application/json')) return;
    $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!hash_equals(csrf_token(), (string)$t)) fail('CSRF token không hợp lệ. Gửi JSON (Content-Type: application/json) hoặc kèm header X-CSRF-Token.', 403);
}

// ----- Chuyển đổi dữ liệu sang JSON -----

function product_json(array $p, bool $full = false): array
{
    $out = [
        'id' => (int)$p['id'],
        'name' => $p['name'],
        'slug' => $p['slug'],
        'pet_type' => $p['pet_type'],
        'brand' => isset($p['brand_id']) && $p['brand_id'] ? ['id' => (int)$p['brand_id'], 'name' => $p['brand_name'] ?? null] : null,
        'category' => ['id' => (int)$p['category_id'], 'name' => $p['category_name'] ?? null, 'slug' => $p['category_slug'] ?? null],
        'price' => (int)$p['price'],
        'sale_price' => $p['sale_price'] !== null ? (int)$p['sale_price'] : null,
        'final_price' => final_price($p),
        'discount_percent' => discount_percent($p),
        'stock' => (int)$p['stock'],
        'weight' => $p['weight'],
        'sold' => (int)$p['sold'],
        'image' => $p['image'],
        'image_url' => img_url($p['image']),
        'url' => url('chi_tiet_san_pham.php?slug=' . urlencode($p['slug'])),
        'short_desc' => $p['short_desc'],
        'is_featured' => (bool)$p['is_featured'],
        'status' => (bool)$p['status'],
        'rating' => isset($p['rating']) ? (float)$p['rating'] : null,
        'review_count' => isset($p['review_count']) ? (int)$p['review_count'] : null,
        'liked' => in_array((int)$p['id'], wishlist_ids(), true),
    ];
    if ($full) $out['description'] = $p['description'];
    return $out;
}

function user_json(array $u): array
{
    return [
        'id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'phone' => $u['phone'],
        'address' => $u['address'], 'role' => $u['role'], 'status' => (bool)$u['status'], 'created_at' => $u['created_at'],
    ];
}

function order_json(array $o, ?array $items = null): array
{
    $out = [
        'id' => (int)$o['id'], 'code' => $o['code'], 'user_id' => $o['user_id'] ? (int)$o['user_id'] : null,
        'customer_name' => $o['customer_name'], 'phone' => $o['phone'], 'email' => $o['email'],
        'address' => $o['address'], 'note' => $o['note'],
        'subtotal' => (int)$o['subtotal'], 'discount' => (int)$o['discount'], 'shipping_fee' => (int)$o['shipping_fee'], 'total' => (int)$o['total'],
        'coupon_code' => $o['coupon_code'],
        'payment_method' => $o['payment_method'], 'payment_label' => payment_label($o['payment_method']),
        'payment_status' => $o['payment_status'],
        'status' => $o['status'], 'status_label' => order_statuses()[$o['status']] ?? $o['status'],
        'created_at' => $o['created_at'], 'updated_at' => $o['updated_at'],
    ];
    if (isset($o['item_count'])) $out['item_count'] = (int)$o['item_count'];
    if (isset($o['thumb'])) $out['thumb_url'] = img_url($o['thumb']);
    if ($items !== null) {
        $out['items'] = array_map(fn($i) => [
            'id' => (int)$i['id'], 'product_id' => $i['product_id'] ? (int)$i['product_id'] : null,
            'product_name' => $i['product_name'], 'image_url' => img_url($i['image']),
            'slug' => $i['slug'] ?? null, 'price' => (int)$i['price'], 'quantity' => (int)$i['quantity'],
            'line_total' => (int)$i['price'] * (int)$i['quantity'],
        ], $items);
    }
    return $out;
}

function cart_json(): array
{
    $s = cart_summary();
    return [
        'items' => array_map(fn($it) => [
            'product' => product_json($it['product']),
            'quantity' => $it['qty'],
            'unit_price' => $it['price'],
            'line_total' => $it['line'],
        ], $s['items']),
        'count' => cart_count(),
        'subtotal' => $s['subtotal'],
        'coupon' => $s['coupon'] ? ['code' => $s['coupon']['code'], 'type' => $s['coupon']['type'], 'value' => (int)$s['coupon']['value']] : null,
        'coupon_error' => $s['couponError'],
        'discount' => $s['discount'],
        'shipping_fee' => $s['shipping'],
        'total' => $s['total'],
        'free_ship_min' => FREE_SHIP_MIN,
        'need_for_free_ship' => max(0, FREE_SHIP_MIN - $s['subtotal']),
    ];
}

function paged(array $items, array $pg): array
{
    return ['items' => $items, 'pagination' => ['page' => $pg['page'], 'pages' => $pg['pages'], 'per_page' => $pg['limit'], 'total' => $pg['total']]];
}

/** Chạy một nhóm lệnh trong giao dịch: lỗi ở đâu cũng hoàn tác toàn bộ */
function api_transaction(callable $fn): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $fn($pdo);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function find_or_404(string $sql, array $params, string $message = 'Không tìm thấy dữ liệu.'): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $row = $st->fetch();
    if (!$row) fail($message, 404);
    return $row;
}
