# 🐾 PinkPaw Pet Shop

Website bán thức ăn cho chó mèo, tông màu trắng – hồng nhạt. Có đầy đủ chức năng cho **khách hàng** (xem, tìm, mua hàng, theo dõi đơn) và **quản lý cửa hàng** (sản phẩm, đơn hàng, khách hàng, mã giảm giá...).

Toàn bộ dữ liệu được trao đổi qua **REST API** (93 endpoint): các trang PHP chỉ dựng khung giao diện, còn JavaScript gọi API để lấy và gửi dữ liệu.

- **Công nghệ:** PHP 8.1+, MySQL/MariaDB (PDO), HTML/CSS, JavaScript thuần (không dùng framework).
- **Môi trường chạy:** XAMPP (Apache + MySQL).

---

## 1. Cài đặt trên XAMPP

### Yêu cầu
- XAMPP có PHP **8.1 trở lên** (đã thử với XAMPP PHP 8.2).
- Apache bật `mod_rewrite` (XAMPP mặc định đã bật).

### Các bước
1. **Chép mã nguồn** vào thư mục `htdocs` của XAMPP, đặt tên thư mục là `PETSHOP`:
   ```
   C:\xampp\htdocs\PETSHOP
   ```
2. **Khởi động** Apache và MySQL trong XAMPP Control Panel.
3. **Tạo cơ sở dữ liệu:** mở trình duyệt, vào
   ```
   http://localhost/PETSHOP/cai_dat.php
   ```
   rồi bấm nút xác nhận. Trang này sẽ tạo database `pinkpaw_petshop` cùng dữ liệu mẫu (36 sản phẩm, danh mục, thương hiệu, tài khoản, đơn hàng mẫu).

   > Cách khác: vào phpMyAdmin → tab **Import** → chọn file `co_so_du_lieu/petshop.sql`.

   > **Máy đã cài từ trước** và muốn giữ dữ liệu cũ: vào phpMyAdmin → **Import** → chọn file `co_so_du_lieu/cap_nhat_lich_su_don.sql`. File này chỉ thêm bảng lịch sử trạng thái đơn. Thiếu bảng này thì không đặt hàng được.

4. **Mở website:**
   - Trang khách hàng: http://localhost/PETSHOP/
   - Trang quản trị: http://localhost/PETSHOP/quan_tri/
   - Tài liệu API: http://localhost/PETSHOP/tai_lieu_api.php

### Cấu hình (nếu cần)
Sửa file `cau_hinh/cau_hinh.php` khi MySQL của bạn không dùng mặc định:

| Hằng số | Mặc định | Ý nghĩa |
|---|---|---|
| `DB_HOST` | `localhost` | Máy chủ MySQL |
| `DB_NAME` | `pinkpaw_petshop` | Tên database |
| `DB_USER` | `root` | Tài khoản MySQL |
| `DB_PASS` | *(trống)* | Mật khẩu MySQL |
| `SHIPPING_FEE` | `30000` | Phí giao hàng (₫) |
| `FREE_SHIP_MIN` | `300000` | Đơn từ mức này được miễn phí giao hàng |

Có thể đặt thư mục với tên khác `PETSHOP`, website tự nhận đường dẫn.

> ⚠️ Chạy lại `cai_dat.php` sẽ **xoá và tạo lại** toàn bộ dữ liệu trong database `pinkpaw_petshop`. Chỉ làm khi muốn đưa dữ liệu về trạng thái ban đầu.

---

## 2. Tài khoản dùng thử

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị viên | `admin@petshop.vn` | `admin123` |
| Nhân viên | `nhanvien@petshop.vn` | `123456` |
| Khách hàng | `khach@petshop.vn` | `123456` |
| Khách hàng | `khang@petshop.vn` | `123456` |

Bạn cũng có thể tự đăng ký tài khoản mới ở trang **Đăng ký**.

---

## 3. Hướng dẫn cho khách hàng

### Xem và tìm sản phẩm
- **Trang chủ:** sản phẩm nổi bật, đang giảm giá, bán chạy, danh mục cho chó và cho mèo.
- **Cửa hàng** (`san_pham.php`): lọc theo **chó / mèo**, danh mục, thương hiệu, khoảng giá, hàng đang giảm giá; sắp xếp theo mới nhất, giá, bán chạy.
- **Ô tìm kiếm** ở đầu trang: tìm theo tên sản phẩm.
- **Trang chi tiết sản phẩm:** ảnh, giá, mô tả, đánh giá và sản phẩm liên quan.

### Mua hàng
> Phải **đăng nhập** mới thêm được hàng vào giỏ. Nếu chưa đăng nhập, website sẽ chuyển sang trang đăng nhập và quay lại trang đang xem sau khi đăng nhập xong.

1. Bấm **Thêm vào giỏ** (hoặc **Mua ngay**) ở sản phẩm.
2. Vào **Giỏ hàng** để đổi số lượng, xoá sản phẩm hoặc nhập **mã giảm giá**.
3. Bấm **Thanh toán**, điền thông tin người nhận. Đơn hàng được **thanh toán khi nhận hàng (COD)**.
4. Bấm **Đặt hàng**. Trang xác nhận sẽ hiện mã đơn (dạng `PP...`).

**Mã giảm giá có sẵn để thử:**

| Mã | Ưu đãi |
|---|---|
| `PINKPAW10` | Giảm 10% cho đơn từ 300.000₫ |
| `FREESHIP` | Giảm 30.000₫ |
| `GIAM50K` | Giảm 50.000₫ |

### Tài khoản của tôi
- **Đơn hàng của tôi:** xem trạng thái đơn, xem chi tiết, **huỷ đơn** khi đơn còn ở trạng thái *Chờ xác nhận*, hoặc **mua lại** đơn cũ.
- **Yêu thích:** bấm biểu tượng ♥ trên sản phẩm để lưu lại.
- **Thông tin tài khoản:** sửa họ tên, số điện thoại, địa chỉ, đổi mật khẩu.
- **Đánh giá sản phẩm:** chỉ khách **đã mua và nhận hàng thành công** mới đánh giá được.
- **Liên hệ:** gửi tin nhắn cho cửa hàng.

---

## 4. Hướng dẫn cho quản trị viên và nhân viên

Vào thẳng trang web http://localhost/PETSHOP/, bấm **Đăng nhập** và dùng tài khoản quản trị viên hoặc nhân viên. Đăng nhập xong, website tự chuyển sang trang quản trị, không cần gõ đường dẫn riêng.

- **Quản trị viên** dùng được tất cả các mục bên dưới.
- **Nhân viên** dùng được mọi mục **trừ** Khách hàng, Nhân viên và Mã giảm giá (các mục này không hiện trong menu của nhân viên).

| Mục | Chức năng |
|---|---|
| **Tổng quan** | Doanh thu, số đơn, khách hàng, biểu đồ doanh thu theo ngày, sản phẩm bán chạy, hàng sắp hết |
| **Sản phẩm** | Thêm / sửa / xoá, tải ảnh lên, bật tắt hiển thị, đánh dấu nổi bật, sửa nhanh tồn kho và giá |
| **Danh mục** | Thêm / sửa / xoá (không xoá được danh mục còn sản phẩm) |
| **Thương hiệu** | Thêm / sửa / xoá |
| **Đơn hàng** | Lọc theo trạng thái, ngày, từ khoá; xem chi tiết; cập nhật trạng thái đơn và thanh toán |
| **Khách hàng** | Xem danh sách, lịch sử mua hàng, khoá / mở khoá tài khoản, cấp quyền (khách hàng / nhân viên / quản trị) |
| **Nhân viên** | Thêm / sửa / xoá tài khoản nhân viên, đặt lại mật khẩu, khoá / mở khoá |
| **Mã giảm giá** | Tạo mã giảm theo % hoặc số tiền, giới hạn số lượt, đơn tối thiểu, ngày hết hạn |
| **Đánh giá** | Ẩn / hiện hoặc xoá đánh giá của khách |
| **Liên hệ** | Đọc và xoá tin nhắn liên hệ |

**Quy trình trạng thái đơn hàng:**
`Chờ xác nhận` → `Đã xác nhận` → `Đang giao` → `Hoàn thành`

- Khi đơn chuyển sang **Đã huỷ**: hệ thống tự cộng lại tồn kho và trả lại lượt dùng mã giảm giá.
- Khi đơn **COD** chuyển sang **Hoàn thành**: tự đánh dấu *Đã thanh toán*.

---

## 5. REST API

- **Địa chỉ gốc:** `http://localhost/PETSHOP/api`
- **Danh sách toàn bộ endpoint:** `GET /api/`
- **Tài liệu và thử API ngay trên trình duyệt:** http://localhost/PETSHOP/tai_lieu_api.php
- **Hướng dẫn chạy API bằng terminal (curl) từng bước:** xem file [HUONG_DAN_API.md](HUONG_DAN_API.md)

### Quy ước
- Dữ liệu gửi lên dạng **JSON** (`Content-Type: application/json`).
- Mọi phản hồi có dạng:
  ```json
  { "success": true, "message": "...", "data": { } }
  ```
  Khi dữ liệu không hợp lệ (`422`), phản hồi có thêm `errors` chỉ rõ lỗi của từng trường.
- **Mã trạng thái:**

  | Mã | Ý nghĩa |
  |---|---|
  | `200` / `201` | Thành công / Đã tạo mới |
  | `400` | Yêu cầu sai (ví dụ JSON lỗi) |
  | `401` | Chưa đăng nhập |
  | `403` | Không có quyền |
  | `404` | Không tìm thấy |
  | `405` | Sai phương thức HTTP |
  | `409` | Xung đột (ví dụ huỷ đơn đã giao) |
  | `422` | Dữ liệu không hợp lệ |
  | `500` | Lỗi máy chủ |

- **Đăng nhập** dùng session (cookie). Gọi `POST /api/auth/login` trước rồi mới gọi các API cần đăng nhập.

### Các nhóm endpoint chính

| Nhóm | Ví dụ | Quyền |
|---|---|---|
| Sản phẩm, danh mục, thương hiệu | `GET /products?pet=cat&sort=price_asc`, `GET /products/{id hoặc slug}`, `GET /categories` | Công khai |
| Xác thực | `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me` | Công khai |
| Giỏ hàng | `GET /cart`, `POST /cart/items`, `PUT /cart/items/{id}`, `DELETE /cart/items/{id}`, `POST /cart/coupon` | Đăng nhập |
| Đơn hàng | `POST /orders`, `GET /orders`, `POST /orders/{code}/cancel` | Đăng nhập |
| Yêu thích, tài khoản | `GET /wishlist`, `POST /wishlist/to-cart`, `PUT /account`, `PUT /account/password` | Đăng nhập |
| Mã giảm giá | `GET /coupons` (các mã đang dùng được), `GET /coupons/{code}` | Công khai |
| Tìm kiếm, bộ lọc, so sánh | `GET /search/suggest?q=royal`, `GET /filters?pet=cat`, `GET /compare?ids=1,2` | Công khai |
| Đơn hàng (quản trị) | `PATCH /admin/orders` (nhiều đơn), `GET /admin/orders/{id}/history`, `GET /admin/orders/export` | Nhân viên |
| Báo cáo, kho | `GET /admin/reports/revenue?group=month`, `POST /admin/inventory` | Nhân viên |
| Quản trị | `GET /admin/stats`, `POST /admin/products`, `PATCH /admin/orders/{id}`... | Admin |

### Thử bằng curl
```bash
# Lấy danh sách sản phẩm cho mèo
curl "http://localhost/PETSHOP/api/products?pet=cat&limit=5"

# Đăng nhập (lưu cookie vào file c.txt)
curl -c c.txt -H "Content-Type: application/json" \
     -d "{\"email\":\"khach@petshop.vn\",\"password\":\"123456\"}" \
     http://localhost/PETSHOP/api/auth/login

# Thêm sản phẩm id 1 vào giỏ, số lượng 2
curl -b c.txt -H "Content-Type: application/json" \
     -d "{\"product_id\":1,\"quantity\":2}" \
     http://localhost/PETSHOP/api/cart/items
```

Với Postman: bật lưu cookie và chọn Body → **raw → JSON**.

---

## 6. Cấu trúc thư mục

```
PETSHOP/
├── index.php, san_pham.php, chi_tiet_san_pham.php, gio_hang.php, thanh_toan.php, ...   Trang khách hàng
├── quan_tri/                   Trang quản trị
├── api/
│   ├── index.php               Điểm vào của API (mọi request /api/* đi qua đây)
│   ├── lib.php                 Router, hàm trả JSON, kiểm tra dữ liệu, xác thực
│   ├── validate.php            Kiểm tra dữ liệu đầu vào, chuẩn hoá dữ liệu đầu ra
│   ├── routes.php              Đăng ký các route
│   └── routes/                 catalog.php (sản phẩm), customer.php (khách), admin.php (quản trị), extra.php (API bổ sung)
├── tai_nguyen/
│   ├── css/style.css           Giao diện
│   ├── hinh_anh/               Logo, ảnh mặc định
│   ├── du_lieu/                Danh sách tỉnh/thành, phường/xã (vn-address.json)
│   └── js/main.js              Hàm gọi API dùng chung + js/trang/ cho từng trang
├── thanh_phan/                 Khởi tạo, hàm dùng chung, đầu trang/chân trang
├── cau_hinh/cau_hinh.php       Cấu hình database và cửa hàng
├── co_so_du_lieu/petshop.sql   Cấu trúc và dữ liệu mẫu (kèm cap_nhat_lich_su_don.sql cho máy đã cài từ trước)
├── anh_tai_len/san_pham/       Ảnh sản phẩm
├── cai_dat.php                 Tạo / khôi phục database
└── tai_lieu_api.php            Trang tài liệu API
```

---

## 7. Xử lý lỗi thường gặp

| Hiện tượng | Cách xử lý |
|---|---|
| Lỗi kết nối database | Kiểm tra MySQL đã chạy trong XAMPP chưa và thông tin trong `cau_hinh/cau_hinh.php` |
| Vào `/api/...` báo **404 Not Found** của Apache | Kiểm tra `mod_rewrite` đã bật và `AllowOverride All` cho thư mục `htdocs` trong `httpd.conf` |
| Đặt hàng báo **Lỗi máy chủ** sau khi tải code mới | Database cũ thiếu bảng lịch sử đơn: Import `co_so_du_lieu/cap_nhat_lich_su_don.sql` trong phpMyAdmin |
| Trang trống, không hiện sản phẩm | Chưa chạy `cai_dat.php`, hoặc bấm `Ctrl + F5` để tải lại JavaScript mới |
| Không tải được ảnh sản phẩm lên | Ảnh phải là JPG / PNG / WEBP / GIF và nhỏ hơn 5MB; thư mục `anh_tai_len/san_pham/` cần có quyền ghi |
| Bấm "Thêm vào giỏ" bị chuyển sang trang đăng nhập | Đúng thiết kế: phải đăng nhập mới mua được hàng |

---

## 8. Ghi chú

Ảnh sản phẩm lấy từ [Open Pet Food Facts](https://world.openpetfoodfacts.org) theo giấy phép CC BY-SA. Website được làm cho mục đích học tập.
