<?php
// Khởi tạo chung cho mọi trang
mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Ho_Chi_Minh');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../cau_hinh/cau_hinh.php';

// Đường dẫn gốc của site (ví dụ /PETSHOP)
$__root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? $__root));
$__base = ($__doc && str_starts_with($__root, $__doc)) ? substr($__root, strlen($__doc)) : '';
define('BASE_URL', rtrim($__base, '/'));
define('ROOT_PATH', $__root);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            if (defined('API_MODE')) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Không kết nối được cơ sở dữ liệu. Hãy bật MySQL và chạy cai_dat.php'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            echo '<div style="font-family:sans-serif;max-width:600px;margin:60px auto;padding:24px;border:1px solid #f5c2d3;border-radius:12px;background:#fff5f8">';
            echo '<h2 style="color:#d6457a">Chưa kết nối được cơ sở dữ liệu</h2>';
            echo '<p>Hãy bật MySQL trong XAMPP Control Panel, sau đó mở <a href="' . BASE_URL . '/cai_dat.php">cai_dat.php</a> để tạo dữ liệu mẫu.</p>';
            echo '<p style="color:#888;font-size:13px">' . htmlspecialchars($e->getMessage()) . '</p></div>';
            exit;
        }
    }
    return $pdo;
}

require_once __DIR__ . '/ham_tien_ich.php';
