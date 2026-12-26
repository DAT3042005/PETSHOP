<?php
// Điểm vào duy nhất của REST API: /PETSHOP/api/...
define('API_MODE', true);
ini_set('display_errors', '0'); // cảnh báo PHP chỉ ghi vào nhật ký, không chen vào JSON
require_once __DIR__ . '/../thanh_phan/khoi_tao.php';
require_once __DIR__ . '/routes.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

try {
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    // Cho phép giả lập PUT/PATCH/DELETE qua POST (?_method=PUT hoặc header X-HTTP-Method-Override)
    if ($method === 'POST') {
        $override = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? ($_GET['_method'] ?? ''));
        if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) $method = $override;
    }
    if ($method === 'OPTIONS') { header('Allow: GET, POST, PUT, PATCH, DELETE, OPTIONS'); http_response_code(204); exit; }

    // Lấy đường dẫn sau /api (hỗ trợ cả /api/products và /api/index.php/products)
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = rawurldecode($path);
    $prefix = BASE_URL . '/api';
    if (str_starts_with($path, $prefix)) $path = substr($path, strlen($prefix));
    if (str_starts_with($path, '/index.php')) $path = substr($path, 10);
    if (!empty($_GET['route'])) $path = '/' . $_GET['route'];

    api_csrf_check();
    $router = build_router();
    $GLOBALS['__router'] = $router;
    $router->dispatch($method, $path ?: '/');
} catch (ApiException $e) {
    json_out(['success' => false, 'message' => $e->getMessage(), 'errors' => $e->errors ?: null], $e->status);
} catch (Throwable $e) {
    error_log('[API] ' . $e);
    json_out(['success' => false, 'message' => 'Lỗi máy chủ, vui lòng thử lại sau.'], 500);
}
