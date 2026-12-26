-- =========================================================
--  PinkPaw Pet Shop - Cơ sở dữ liệu
--  Import bằng phpMyAdmin hoặc chạy http://localhost/PETSHOP/cai_dat.php
-- =========================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS pinkpaw_petshop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pinkpaw_petshop;

DROP TABLE IF EXISTS order_status_history, order_items, orders, reviews, wishlist, coupons, contacts, products, brands, categories, users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(20) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE,
  pet_type ENUM('dog','cat','both') NOT NULL DEFAULT 'both',
  description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE brands (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  brand_id INT DEFAULT NULL,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(220) NOT NULL UNIQUE,
  pet_type ENUM('dog','cat') NOT NULL,
  short_desc VARCHAR(300) DEFAULT NULL,
  description TEXT,
  price INT NOT NULL,
  sale_price INT DEFAULT NULL,
  stock INT NOT NULL DEFAULT 0,
  weight VARCHAR(50) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  status TINYINT(1) NOT NULL DEFAULT 1,
  sold INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL,
  comment TEXT,
  status TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlist (
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  value INT NOT NULL,
  min_order INT NOT NULL DEFAULT 0,
  max_uses INT NOT NULL DEFAULT 0,
  used INT NOT NULL DEFAULT 0,
  expires_at DATE DEFAULT NULL,
  status TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  user_id INT DEFAULT NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(150) DEFAULT NULL,
  address VARCHAR(255) NOT NULL,
  note VARCHAR(500) DEFAULT NULL,
  subtotal INT NOT NULL,
  discount INT NOT NULL DEFAULT 0,
  shipping_fee INT NOT NULL DEFAULT 0,
  total INT NOT NULL,
  coupon_code VARCHAR(50) DEFAULT NULL,
  payment_method ENUM('cod','bank') NOT NULL DEFAULT 'cod',
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  status ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT DEFAULT NULL,
  product_name VARCHAR(200) NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  price INT NOT NULL,
  quantity INT NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  old_status ENUM('pending','confirmed','shipping','completed','cancelled') DEFAULT NULL,
  new_status ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL,
  changed_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contacts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- Tài khoản mẫu
--   Quản trị:   admin@petshop.vn  / admin123
--   Khách hàng: khach@petshop.vn  / 123456
-- ---------------------------------------------------------
INSERT INTO users (id, name, email, phone, address, password, role) VALUES
(1, 'Quản trị viên', 'admin@petshop.vn', '0909000111', '12 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', '$2y$10$35IiOwvQRjTy07BY2XtBm.jucVuVADidKTKNVtZ9JRQrDCLneT7B.', 'admin'),
(2, 'Nguyễn Thu Hà', 'khach@petshop.vn', '0912345678', '45 Lê Lợi, Quận Hải Châu, Đà Nẵng', '$2y$10$2hoXMOmX/pggxcmy5dKnWOiccFVkDc0/fGU729EsSCqXZ2Y.MS1tu', 'customer'),
(3, 'Trần Minh Khang', 'khang@petshop.vn', '0987654321', '88 Cầu Giấy, Hà Nội', '$2y$10$2hoXMOmX/pggxcmy5dKnWOiccFVkDc0/fGU729EsSCqXZ2Y.MS1tu', 'customer'),
(4, 'Lê Thị Mai', 'nhanvien@petshop.vn', '0935111222', NULL, '$2y$10$2hoXMOmX/pggxcmy5dKnWOiccFVkDc0/fGU729EsSCqXZ2Y.MS1tu', 'staff');

INSERT INTO categories (id, name, slug, pet_type, description) VALUES
(1, 'Hạt cho chó', 'hat-cho-cho', 'dog', 'Thức ăn hạt khô dinh dưỡng cho chó mọi lứa tuổi'),
(2, 'Pate cho chó', 'pate-cho-cho', 'dog', 'Pate, thức ăn ướt thơm ngon cho chó'),
(3, 'Bánh thưởng cho chó', 'banh-thuong-cho-cho', 'dog', 'Snack, xương gặm, bánh thưởng huấn luyện'),
(4, 'Hạt cho mèo', 'hat-cho-meo', 'cat', 'Thức ăn hạt khô cân bằng dinh dưỡng cho mèo'),
(5, 'Pate cho mèo', 'pate-cho-meo', 'cat', 'Pate, súp thưởng, thức ăn ướt cho mèo'),
(6, 'Snack cho mèo', 'snack-cho-meo', 'cat', 'Súp thưởng, bánh thưởng giòn cho mèo');

INSERT INTO brands (id, name, slug) VALUES
(1, 'Royal Canin', 'royal-canin'), (2, 'Purina', 'purina'), (3, 'Hill''s', 'hills'),
(4, 'Orijen', 'orijen'), (5, 'SmartHeart', 'smartheart'), (6, 'Cesar', 'cesar'),
(7, 'Pedigree', 'pedigree'), (8, 'Whiskas', 'whiskas'), (9, 'Me-O', 'me-o'),
(10, 'Sheba', 'sheba'), (11, 'Felix', 'felix');

INSERT INTO products (id, category_id, brand_id, name, slug, pet_type, short_desc, price, sale_price, stock, weight, image, is_featured, sold) VALUES
-- Hạt cho chó
(1, 1, 2, 'Purina Dog Chow Complete Adult vị gà', 'purina-dog-chow-complete-adult-vi-ga', 'dog', 'Thức ăn hạt hoàn chỉnh cho chó trưởng thành, vị gà thơm ngon, bổ sung vitamin và khoáng chất.', 245000, 219000, 40, '2 kg', 'anh_tai_len/san_pham/0017800410274.jpg', 0, 58),
(2, 1, 3, 'Hill''s Science Plan Puppy Medium', 'hills-science-plan-puppy-medium', 'dog', 'Dinh dưỡng chuẩn bác sĩ thú y cho chó con giống vừa, hỗ trợ phát triển não bộ và thị lực với DHA.', 890000, NULL, 15, '3 kg', 'anh_tai_len/san_pham/0052742769202.jpg', 1, 21),
(3, 1, 4, 'Orijen Regional Red cho chó', 'orijen-regional-red-cho-cho', 'dog', 'Công thức 85% nguyên liệu động vật từ thịt bò, cừu, heo rừng – không ngũ cốc, giàu protein.', 1150000, NULL, 10, '2 kg', 'anh_tai_len/san_pham/0064992184124.jpg', 1, 12),
(4, 1, 1, 'Royal Canin Medium Puppy', 'royal-canin-medium-puppy', 'dog', 'Hạt cho chó con giống vừa (11–25 kg) từ 2–12 tháng tuổi, tăng cường hệ miễn dịch và tiêu hoá.', 1250000, 1120000, 20, '4 kg', 'anh_tai_len/san_pham/3182550708180.jpg', 1, 47),
(5, 1, 1, 'Royal Canin Chihuahua Puppy', 'royal-canin-chihuahua-puppy', 'dog', 'Công thức riêng cho chó con Chihuahua, hạt nhỏ phù hợp hàm răng, hỗ trợ tiêu hoá nhạy cảm.', 485000, NULL, 25, '1.5 kg', 'anh_tai_len/san_pham/3182550722544.jpg', 0, 33),
(6, 1, 1, 'Royal Canin X-Small Puppy', 'royal-canin-x-small-puppy', 'dog', 'Cho chó con giống siêu nhỏ (dưới 4 kg) từ 2–10 tháng tuổi, hạt siêu nhỏ dễ nhai.', 455000, NULL, 30, '1.5 kg', 'anh_tai_len/san_pham/3182550793612.jpg', 1, 64),
(7, 1, 1, 'Royal Canin Mini Adult 8+', 'royal-canin-mini-adult-8', 'dog', 'Dành cho chó giống nhỏ trên 8 tuổi, hỗ trợ sức khoẻ khớp, thận và duy trì sức sống.', 520000, NULL, 18, '2 kg', 'anh_tai_len/san_pham/3182550831383.jpg', 0, 19),
(8, 1, 2, 'Purina Dog Chow Large Breed Adult', 'purina-dog-chow-large-breed-adult', 'dog', 'Cho chó trưởng thành giống lớn, vị gà tây, bổ sung glucosamine giúp khớp chắc khoẻ.', 1390000, 1290000, 8, '14 kg', 'anh_tai_len/san_pham/7613034487926.jpg', 0, 9),
(9, 1, 2, 'Purina Pro Plan Small & Mini Puppy Sensitive Skin', 'purina-pro-plan-small-mini-puppy-sensitive-skin', 'dog', 'Giàu cá hồi, hỗ trợ da nhạy cảm và bộ lông bóng mượt cho chó con giống nhỏ.', 780000, NULL, 14, '3 kg', 'anh_tai_len/san_pham/7613035123809.jpg', 0, 16),
(10, 1, 5, 'SmartHeart Gold Mother & Baby Dog', 'smartheart-gold-mother-baby-dog', 'dog', 'Dành cho chó mẹ mang thai, cho con bú và chó con tập ăn, bổ sung DHA, canxi.', 185000, 165000, 50, '1.3 kg', 'anh_tai_len/san_pham/8850477017764.jpg', 0, 72),
-- Pate cho chó
(11, 2, 6, 'Cesar Classic pate vị bò', 'cesar-classic-pate-vi-bo', 'dog', 'Pate mềm mịn vị thịt bò dành cho chó nhỏ, khay tiện lợi 150 g.', 39000, NULL, 120, '150 g', 'anh_tai_len/san_pham/4008429092749.jpg', 1, 210),
(12, 2, 1, 'Royal Canin Gastrointestinal pate cho chó', 'royal-canin-gastrointestinal-pate-cho-cho', 'dog', 'Thức ăn ướt hỗ trợ đường tiêu hoá (Veterinary Diet), dùng theo chỉ định bác sĩ thú y.', 125000, NULL, 35, '400 g', 'anh_tai_len/san_pham/9003579309445.jpg', 0, 28),
(13, 2, 7, 'Pedigree Adult pate bò hộp', 'pedigree-adult-pate-bo-hop', 'dog', 'Pate thịt bò dạng hộp cho chó trưởng thành, giàu protein và dễ ăn.', 55000, 49000, 90, '400 g', 'anh_tai_len/san_pham/9310022726408.jpg', 0, 145),
-- Bánh thưởng cho chó
(14, 3, 7, 'Pedigree Biscrok Multi Mix', 'pedigree-biscrok-multi-mix', 'dog', 'Bánh quy giòn hình xương 3 vị, dùng làm phần thưởng khi huấn luyện.', 115000, NULL, 60, '500 g', 'anh_tai_len/san_pham/5010394133852.jpg', 0, 51),
(15, 3, 7, 'Pedigree Dentastix chăm sóc răng', 'pedigree-dentastix-cham-soc-rang', 'dog', 'Que gặm sạch răng, giảm cao răng đến 80% – hộp 28 que cho chó 10–25 kg.', 289000, 259000, 45, '28 que', 'anh_tai_len/san_pham/5998749108093.jpg', 1, 88),
(16, 3, 7, 'Pedigree Jumbone xương gặm', 'pedigree-jumbone-xuong-gam', 'dog', 'Xương gặm vị bò và gà, giúp chó giải trí và giữ răng chắc khoẻ.', 79000, NULL, 70, '180 g', 'anh_tai_len/san_pham/5998749139974.jpg', 0, 40),
(17, 3, 5, 'SmartHeart Creamy Dog Treats vị dâu', 'smartheart-creamy-dog-treats-vi-dau', 'dog', 'Súp thưởng dạng kem cho chó vị dâu, gói 4 thanh x 15 g.', 35000, NULL, 150, '4 x 15 g', 'anh_tai_len/san_pham/8850477016934.jpg', 0, 132),
-- Hạt cho mèo
(18, 4, 3, 'Hill''s Science Plan Adult 1-6 vị gà', 'hills-science-plan-adult-1-6-vi-ga', 'cat', 'Hạt cho mèo trưởng thành 1–6 tuổi, không ngũ cốc, hỗ trợ hệ miễn dịch và tiết niệu.', 620000, NULL, 20, '1.5 kg', 'anh_tai_len/san_pham/0052742036984.jpg', 1, 37),
(19, 4, 4, 'Orijen Six Fish Cat', 'orijen-six-fish-cat', 'cat', 'Sáu loại cá tươi từ biển và hồ, 85% nguyên liệu động vật, giàu omega-3 cho mèo mọi lứa tuổi.', 1090000, NULL, 10, '1.8 kg', 'anh_tai_len/san_pham/0064992281182.jpg', 1, 14),
(20, 4, 8, 'Whiskas Adult vị cá ngừ', 'whiskas-adult-vi-ca-ngu', 'cat', 'Hạt giòn nhân mềm vị cá ngừ cho mèo trưởng thành, hỗ trợ làm sạch răng.', 235000, NULL, 55, '2 kg', 'anh_tai_len/san_pham/3065890071049.jpg', 0, 96),
(21, 4, 1, 'Royal Canin Kitten', 'royal-canin-kitten', 'cat', 'Dành cho mèo con 4–12 tháng tuổi, tăng cường hệ miễn dịch với phức hợp chất chống oxy hoá.', 545000, 499000, 30, '2 kg', 'anh_tai_len/san_pham/3182550702423.jpg', 1, 120),
(22, 4, 1, 'Royal Canin Persian Adult', 'royal-canin-persian-adult', 'cat', 'Hạt hình hạnh nhân đặc biệt cho mèo Ba Tư, hỗ trợ da và bộ lông dài óng mượt.', 595000, NULL, 16, '2 kg', 'anh_tai_len/san_pham/3182550702614.jpg', 0, 44),
(23, 4, 1, 'Royal Canin Sterilised 37', 'royal-canin-sterilised-37', 'cat', 'Cho mèo đã triệt sản, kiểm soát cân nặng và hỗ trợ đường tiết niệu khoẻ mạnh.', 1050000, NULL, 12, '4 kg', 'anh_tai_len/san_pham/3182550737616.jpg', 0, 39),
(24, 4, 8, 'Whiskas Sterilised vị cá hồi', 'whiskas-sterilised-vi-ca-hoi', 'cat', 'Hạt cho mèo triệt sản trên 1 tuổi, vị cá hồi, ít chất béo giúp duy trì vóc dáng.', 255000, 229000, 35, '1.75 kg', 'anh_tai_len/san_pham/5998749129111.jpg', 0, 52),
(25, 4, 2, 'Purina Cat Chow 3-in-1', 'purina-cat-chow-3-in-1', 'cat', 'Ba lợi ích: kiểm soát búi lông, chăm sóc răng và tiết niệu, vị gà tây.', 265000, NULL, 28, '1.5 kg', 'anh_tai_len/san_pham/7613034152664.jpg', 0, 30),
(26, 4, 2, 'Purina Friskies Sterilisé', 'purina-friskies-sterilise', 'cat', 'Hạt cho mèo triệt sản với rau củ, 5 lợi ích sức khoẻ cho mèo mỗi ngày.', 345000, 315000, 25, '3 kg', 'anh_tai_len/san_pham/8445290950154.jpg', 0, 41),
(27, 4, 9, 'Me-O Adult vị cá ngừ', 'me-o-adult-vi-ca-ngu', 'cat', 'Hạt cho mèo trưởng thành vị cá ngừ, bổ sung taurine tốt cho mắt và tim.', 125000, 109000, 80, '1.2 kg', 'anh_tai_len/san_pham/8994125000408.jpg', 1, 230),
-- Pate cho mèo
(28, 5, 11, 'Felix Tendres Effilés in Jelly', 'felix-tendres-effiles-in-jelly', 'cat', 'Hộp 12 gói pate thịt sợi trong thạch: bò, thỏ, cừu, gà – cho mèo trưởng thành.', 189000, NULL, 40, '12 x 85 g', 'anh_tai_len/san_pham/7613287328380.jpg', 0, 63),
(29, 5, 9, 'Me-O pouch cá mòi & gà', 'me-o-pouch-ca-moi-ga', 'cat', 'Pate gói vị cá mòi, gà và cơm cho mèo trưởng thành, tiện lợi từng bữa.', 15000, NULL, 300, '80 g', 'anh_tai_len/san_pham/8850477017184.jpg', 0, 512),
(30, 5, 8, 'Whiskas Junior pate cá ngừ', 'whiskas-junior-pate-ca-ngu', 'cat', 'Pate cá ngừ dành cho mèo con 2–12 tháng, mềm mịn dễ ăn, đầy đủ dưỡng chất.', 16000, NULL, 260, '85 g', 'anh_tai_len/san_pham/8853301550048.jpg', 0, 398),
(31, 5, 1, 'Royal Canin Sterilised in Gravy', 'royal-canin-sterilised-in-gravy', 'cat', 'Pate sốt cho mèo triệt sản, kiểm soát cân nặng và giữ đủ nước cho cơ thể.', 32000, NULL, 150, '85 g', 'anh_tai_len/san_pham/9003579311301.jpg', 1, 186),
(32, 5, 1, 'Royal Canin Mother & Babycat Mousse', 'royal-canin-mother-babycat-mousse', 'cat', 'Pate mousse mịn cho mèo con 1–4 tháng tuổi và mèo mẹ mang thai, cho con bú.', 75000, NULL, 45, '195 g', 'anh_tai_len/san_pham/9003579311660.jpg', 0, 57),
-- Snack cho mèo
(33, 6, 10, 'Sheba Creamy Snacks', 'sheba-creamy-snacks', 'cat', 'Súp thưởng dạng kem cao cấp vị gà, gói 4 thanh x 12 g.', 45000, NULL, 110, '4 x 12 g', 'anh_tai_len/san_pham/4008429140693.jpg', 0, 154),
(34, 6, 8, 'Whiskas Temptations', 'whiskas-temptations', 'cat', 'Bánh thưởng giòn ngoài mềm trong, mèo nào cũng mê.', 42000, NULL, 95, '60 g', 'anh_tai_len/san_pham/5998749108536.jpg', 0, 89),
(35, 6, 11, 'Felix Party Mix Original', 'felix-party-mix-original', 'cat', 'Bánh thưởng giòn nhiều vị gà, gan, gà tây – gói Maxi Pack 200 g.', 89000, 79000, 60, '200 g', 'anh_tai_len/san_pham/7613035939899.jpg', 1, 77),
(36, 6, 9, 'Me-O Creamy Treats vị cá hồi', 'me-o-creamy-treats-vi-ca-hoi', 'cat', 'Súp thưởng Me-O vị cá hồi, bổ sung nước và dinh dưỡng, gói 4 thanh x 15 g.', 32000, NULL, 200, '4 x 15 g', 'anh_tai_len/san_pham/8850477013698.jpg', 1, 340);

-- Mô tả chi tiết theo danh mục
UPDATE products SET description = CONCAT(short_desc, '\n\nĐẶC ĐIỂM NỔI BẬT\n• Công thức cân bằng protein, chất béo, vitamin và khoáng chất cho chó.\n• Hạt có kích thước phù hợp, giúp làm sạch răng khi nhai.\n• Bổ sung omega-3 và omega-6 giúp da khoẻ, lông bóng mượt.\n• Chất xơ tự nhiên hỗ trợ tiêu hoá, phân khuôn đẹp.\n\nHƯỚNG DẪN SỬ DỤNG\n• Cho ăn theo bảng định lượng trên bao bì, chia 2–3 bữa/ngày.\n• Luôn để sẵn nước sạch cho thú cưng.\n• Khi đổi thức ăn, trộn dần với thức ăn cũ trong 7 ngày.\n\nBẢO QUẢN\nĐóng kín miệng túi sau khi mở, để nơi khô ráo thoáng mát, tránh ánh nắng trực tiếp.') WHERE category_id = 1;
UPDATE products SET description = CONCAT(short_desc, '\n\nĐẶC ĐIỂM NỔI BẬT\n• Kết cấu mềm, thơm, kích thích vị giác kể cả với chó kén ăn.\n• Độ ẩm cao giúp bổ sung nước cho cơ thể.\n• Có thể ăn riêng hoặc trộn cùng hạt khô.\n\nHƯỚNG DẪN SỬ DỤNG\n• Cho ăn trực tiếp ở nhiệt độ phòng.\n• Phần thừa đậy kín, bảo quản ngăn mát tủ lạnh và dùng trong 24 giờ.') WHERE category_id = 2;
UPDATE products SET description = CONCAT(short_desc, '\n\nĐẶC ĐIỂM NỔI BẬT\n• Phần thưởng lý tưởng khi huấn luyện và gắn kết với thú cưng.\n• Hỗ trợ làm sạch răng, giảm mảng bám.\n\nLƯU Ý\n• Bánh thưởng không thay thế bữa ăn chính, không vượt quá 10% năng lượng mỗi ngày.\n• Luôn có nước sạch bên cạnh.') WHERE category_id = 3;
UPDATE products SET description = CONCAT(short_desc, '\n\nĐẶC ĐIỂM NỔI BẬT\n• Bổ sung taurine thiết yếu cho mắt và tim mèo.\n• Kiểm soát khoáng chất, hỗ trợ đường tiết niệu khoẻ mạnh.\n• Chất xơ giúp hạn chế búi lông trong dạ dày.\n• Hạt giòn thơm, mèo kén ăn cũng thích.\n\nHƯỚNG DẪN SỬ DỤNG\n• Cho ăn theo khối lượng cơ thể ghi trên bao bì, chia nhiều bữa nhỏ trong ngày.\n• Luôn để sẵn nước sạch.\n\nBẢO QUẢN\nĐóng kín túi sau khi mở, để nơi khô ráo, tránh ánh nắng.') WHERE category_id = 4;
UPDATE products SET description = CONCAT(short_desc, '\n\nĐẶC ĐIỂM NỔI BẬT\n• Thịt, cá thật mềm thơm, giàu protein.\n• Độ ẩm cao giúp mèo uống đủ nước, tốt cho thận và tiết niệu.\n• Có thể kết hợp cùng hạt khô để bữa ăn thêm hấp dẫn.\n\nHƯỚNG DẪN SỬ DỤNG\n• Cho ăn trực tiếp ở nhiệt độ phòng.\n• Phần thừa bảo quản ngăn mát tủ lạnh, dùng trong 24 giờ.') WHERE category_id = 5;
UPDATE products SET description = CONCAT(short_desc, '\n\nĐẶC ĐIỂM NỔI BẬT\n• Món thưởng hấp dẫn giúp tăng gắn kết giữa bạn và mèo.\n• Có thể dùng để trộn thuốc, kích thích mèo biếng ăn.\n\nLƯU Ý\n• Không thay thế bữa ăn chính, cho ăn 1–4 thanh/gói mỗi ngày tuỳ cân nặng.') WHERE category_id = 6;

INSERT INTO coupons (code, type, value, min_order, max_uses, used, expires_at, status) VALUES
('PINKPAW10', 'percent', 10, 300000, 100, 3, '2027-12-31', 1),
('FREESHIP', 'fixed', 30000, 200000, 0, 5, '2027-12-31', 1),
('GIAM50K', 'fixed', 50000, 500000, 50, 1, '2027-06-30', 1);

INSERT INTO reviews (product_id, user_id, rating, comment, created_at) VALUES
(21, 2, 5, 'Bé mèo nhà mình ăn rất hợp, lông mượt hẳn sau 1 tháng. Giao hàng nhanh, đóng gói cẩn thận!', NOW() - INTERVAL 10 DAY),
(21, 3, 4, 'Hàng chính hãng, date xa. Sẽ ủng hộ tiếp.', NOW() - INTERVAL 6 DAY),
(4, 3, 5, 'Cún nhà mình ăn ngon lành, tiêu hoá tốt.', NOW() - INTERVAL 8 DAY),
(36, 2, 5, 'Mèo mê lắm, cứ nghe tiếng xé gói là chạy tới!', NOW() - INTERVAL 3 DAY),
(11, 2, 4, 'Pate thơm, chó nhỏ ăn vừa miệng.', NOW() - INTERVAL 2 DAY),
(27, 3, 5, 'Giá tốt, mèo ăn hợp. Shop tư vấn nhiệt tình.', NOW() - INTERVAL 1 DAY);

INSERT INTO orders (id, code, user_id, customer_name, phone, email, address, note, subtotal, discount, shipping_fee, total, coupon_code, payment_method, payment_status, status, created_at) VALUES
(1, 'PP2412001', 2, 'Nguyễn Thu Hà', '0912345678', 'khach@petshop.vn', '45 Lê Lợi, Quận Hải Châu, Đà Nẵng', '', 563000, 0, 0, 563000, NULL, 'cod', 'paid', 'completed', NOW() - INTERVAL 6 DAY),
(2, 'PP2412002', 3, 'Trần Minh Khang', '0987654321', 'khang@petshop.vn', '88 Cầu Giấy, Hà Nội', 'Giao giờ hành chính', 1120000, 112000, 0, 1008000, 'PINKPAW10', 'bank', 'paid', 'completed', NOW() - INTERVAL 4 DAY),
(3, 'PP2412003', 2, 'Nguyễn Thu Hà', '0912345678', 'khach@petshop.vn', '45 Lê Lợi, Quận Hải Châu, Đà Nẵng', '', 155000, 0, 30000, 185000, NULL, 'cod', 'unpaid', 'shipping', NOW() - INTERVAL 2 DAY),
(4, 'PP2412004', 3, 'Trần Minh Khang', '0987654321', 'khang@petshop.vn', '88 Cầu Giấy, Hà Nội', '', 259000, 0, 30000, 289000, NULL, 'cod', 'unpaid', 'pending', NOW() - INTERVAL 3 HOUR);

INSERT INTO order_items (order_id, product_id, product_name, image, price, quantity) VALUES
(1, 21, 'Royal Canin Kitten', 'anh_tai_len/san_pham/3182550702423.jpg', 499000, 1),
(1, 36, 'Me-O Creamy Treats vị cá hồi', 'anh_tai_len/san_pham/8850477013698.jpg', 32000, 2),
(2, 4, 'Royal Canin Medium Puppy', 'anh_tai_len/san_pham/3182550708180.jpg', 1120000, 1),
(3, 29, 'Me-O pouch cá mòi & gà', 'anh_tai_len/san_pham/8850477017184.jpg', 15000, 5),
(3, 30, 'Whiskas Junior pate cá ngừ', 'anh_tai_len/san_pham/8853301550048.jpg', 16000, 5),
(4, 15, 'Pedigree Dentastix chăm sóc răng', 'anh_tai_len/san_pham/5998749108093.jpg', 259000, 1);

INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, created_at) VALUES
(1, NULL, 'pending', 2, NOW() - INTERVAL 6 DAY),
(1, 'pending', 'confirmed', 4, NOW() - INTERVAL 142 HOUR),
(1, 'confirmed', 'shipping', 4, NOW() - INTERVAL 125 HOUR),
(1, 'shipping', 'completed', 4, NOW() - INTERVAL 100 HOUR),
(2, NULL, 'pending', 3, NOW() - INTERVAL 4 DAY),
(2, 'pending', 'confirmed', 4, NOW() - INTERVAL 93 HOUR),
(2, 'confirmed', 'shipping', 4, NOW() - INTERVAL 76 HOUR),
(2, 'shipping', 'completed', 1, NOW() - INTERVAL 50 HOUR),
(3, NULL, 'pending', 2, NOW() - INTERVAL 2 DAY),
(3, 'pending', 'confirmed', 4, NOW() - INTERVAL 45 HOUR),
(3, 'confirmed', 'shipping', 4, NOW() - INTERVAL 26 HOUR),
(4, NULL, 'pending', 3, NOW() - INTERVAL 3 HOUR);

INSERT INTO contacts (name, email, phone, message, created_at) VALUES
('Lê Thảo Vy', 'vy.le@example.com', '0933111222', 'Shop có bán thức ăn cho mèo bị sỏi thận không ạ? Mình cần tư vấn thêm.', NOW() - INTERVAL 1 DAY);
