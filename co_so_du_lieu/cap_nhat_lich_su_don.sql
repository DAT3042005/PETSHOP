-- =========================================================
--  Dành cho máy ĐÃ cài PinkPaw từ trước: thêm bảng lịch sử trạng thái đơn, GIỮ NGUYÊN dữ liệu cũ.
--  Import bằng phpMyAdmin. Chạy lại nhiều lần không sao. Cài mới thì chỉ cần petshop.sql.
-- =========================================================
SET NAMES utf8mb4;
USE pinkpaw_petshop;

CREATE TABLE IF NOT EXISTS order_status_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  old_status ENUM('pending','confirmed','shipping','completed','cancelled') DEFAULT NULL,
  new_status ENUM('pending','confirmed','shipping','completed','cancelled') NOT NULL,
  changed_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Đơn cũ: ghi lại lúc đặt, và trạng thái hiện tại nếu biết giờ cập nhật (không rõ ai đổi, các bước ở giữa không có dữ liệu)
INSERT INTO order_status_history (order_id, old_status, new_status, changed_by, created_at)
SELECT t.order_id, NULL, t.new_status, t.changed_by, t.created_at FROM (
  SELECT id AS order_id, 'pending' AS new_status, user_id AS changed_by, created_at, 1 AS step FROM orders
  UNION ALL
  SELECT id, status, NULL, updated_at, 2 FROM orders WHERE status <> 'pending' AND updated_at IS NOT NULL
) t
WHERE t.order_id NOT IN (SELECT order_id FROM order_status_history)
ORDER BY t.order_id, t.step;
