<?php
// Cấu hình kết nối MySQL (mặc định của XAMPP)
define('DB_HOST', 'localhost');
define('DB_NAME', 'pinkpaw_petshop');
define('DB_USER', 'root');
define('DB_PASS', '');

// Thông tin cửa hàng
define('SITE_NAME', 'PinkPaw Pet Shop');
define('SITE_PHONE', '1900 6868');
define('SITE_EMAIL', 'hotro@pinkpaw.vn');
define('SITE_ADDRESS', '123 Đường Hoa Hồng, Quận 3, TP. Hồ Chí Minh');

// Phí vận chuyển: miễn phí khi đơn từ FREE_SHIP_MIN trở lên
define('SHIPPING_FEE', 30000);
define('FREE_SHIP_MIN', 300000);

// Thông tin chuyển khoản
define('BANK_INFO', 'Vietcombank – STK 0123 456 789 – CTY TNHH PINKPAW');
