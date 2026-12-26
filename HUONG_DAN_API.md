# Hướng dẫn chạy REST API bằng Terminal trong VS Code

> Mẹo: trong VS Code, mở file này rồi bấm **Ctrl + Shift + V** để xem dạng đẹp (có bảng, khung lệnh).

---

## Phần 1. API là gì? (đọc 1 phút)

Website này chia làm 2 phần:

- **Giao diện** (các trang `.php` bạn mở trên trình duyệt): chỉ vẽ khung trang.
- **API** (thư mục `api/`): nơi xử lý dữ liệu thật. Ví dụ lấy sản phẩm, thêm vào giỏ, đặt hàng, duyệt đơn...

Khi bạn bấm nút trên web, trình duyệt sẽ **gửi yêu cầu (request)** tới API, API **trả về kết quả dạng JSON**.
Chạy API bằng terminal nghĩa là **tự gửi yêu cầu bằng lệnh `curl`**, không cần trình duyệt. Thầy muốn xem cái này để chắc chắn web có API thật.

Mỗi yêu cầu gồm:

| Thành phần | Ví dụ | Ý nghĩa |
|---|---|---|
| **Phương thức** | `GET`, `POST`, `PUT`, `PATCH`, `DELETE` | GET = xem, POST = thêm mới, PUT = sửa toàn bộ, PATCH = sửa một phần, DELETE = xoá |
| **Địa chỉ** | `http://localhost/PETSHOP/api/products` | Muốn làm việc với cái gì |
| **Dữ liệu gửi kèm** | `{"product_id":1,"quantity":2}` | Chỉ có ở POST, PUT, PATCH |

---

## Phần 2. Chuẩn bị (làm 1 lần)

### Bước 1: Bật XAMPP
Mở **XAMPP Control Panel**, bấm **Start** cho **Apache** và **MySQL** (cả hai chuyển màu xanh).

### Bước 2: Mở Terminal trong VS Code
Bấm **Ctrl + `** (phím ` nằm dưới phím Esc), hoặc vào menu **Terminal → New Terminal**.

### Bước 3: Chuyển Terminal sang **Git Bash** ⚠️ quan trọng
Terminal mặc định trên Windows là PowerShell, gõ lệnh `curl` trong đó sẽ bị lỗi. Cách chuyển:

1. Ở góc phải khung terminal, bấm vào **mũi tên ˅** cạnh dấu **+**.
2. Chọn **Git Bash**.
3. Dòng lệnh mới sẽ có dạng `ADMIN@... MINGW64 /d/XAMPP/htdocs/PETSHOP $` là đúng.

### Bước 4: Thử lệnh đầu tiên
Copy lệnh dưới, dán vào terminal (chuột phải để dán, hoặc **Ctrl + V**), bấm **Enter**:

```bash
curl -s http://localhost/PETSHOP/api/
```

Nếu thấy chữ `"success": true` và danh sách các API là **thành công** 🎉

---

## Phần 3. Cách đọc kết quả

Mọi API đều trả về cùng một dạng:

```json
{
    "success": true,            ← thành công (true) hay thất bại (false)
    "message": "Đã thêm ...",   ← câu thông báo
    "data": { ... }             ← dữ liệu trả về
}
```

Khi gửi dữ liệu sai, sẽ có thêm `"errors"` chỉ rõ ô nào sai.

**Mã trạng thái HTTP** (muốn thấy thì thêm `-i` vào lệnh curl, xem dòng đầu tiên `HTTP/1.1 ...`):

| Mã | Ý nghĩa | Khi nào gặp |
|---|---|---|
| `200` | OK | Thành công |
| `201` | Created | Tạo mới thành công (đăng ký, thêm vào giỏ, đặt hàng) |
| `400` | Bad Request | Gửi JSON sai cú pháp |
| `401` | Unauthorized | **Chưa đăng nhập** |
| `403` | Forbidden | Đã đăng nhập nhưng **không có quyền** (khách vào API admin) |
| `404` | Not Found | Không tìm thấy (sản phẩm không tồn tại) |
| `405` | Method Not Allowed | Sai phương thức (ví dụ DELETE vào chỗ chỉ cho GET) |
| `409` | Conflict | Xung đột (huỷ đơn đã huỷ rồi) |
| `422` | Unprocessable | Dữ liệu không hợp lệ (email sai, mật khẩu ngắn...) |

---

## Phần 4. Giải thích lệnh curl

```bash
curl -s -i -X POST -H "Content-Type: application/json" -d '{"a":1}' -c cookie-khach.txt -b cookie-khach.txt http://...
```

| Phần | Ý nghĩa |
|---|---|
| `-s` | Chạy im lặng, không hiện thanh tiến trình |
| `-i` | Hiện cả **mã trạng thái** và header (ví dụ `HTTP/1.1 201 Created`) |
| `-X PUT` | Chọn phương thức. Không ghi thì mặc định là GET (hoặc POST nếu có `-d`) |
| `-H "Content-Type: application/json"` | Báo cho API biết dữ liệu gửi lên là JSON. **Bắt buộc với mọi lệnh POST, PUT, PATCH** |
| `-d '{...}'` | Dữ liệu gửi kèm (JSON), đặt trong **dấu nháy đơn** `'...'` |
| `-c cookie-khach.txt` | **Lưu** phiên đăng nhập vào file (dùng khi đăng nhập) |
| `-b cookie-khach.txt` | **Dùng** phiên đăng nhập đã lưu (để API biết bạn là ai) |

> Vì sao cần file cookie? Trình duyệt tự nhớ bạn đã đăng nhập, còn terminal thì không. File `cookie-khach.txt` giống như "thẻ thành viên": đăng nhập một lần, các lệnh sau đưa thẻ ra (`-b`) là được.

---

## Phần 5. Kịch bản demo cho thầy (làm theo thứ tự)

> Kết quả dài thì cuộn chuột lên để xem. Gõ `clear` để xoá màn hình terminal.

### A. Xem dữ liệu, không cần đăng nhập (GET)

```bash
# 1. Danh sách toàn bộ API (93 endpoint)
curl -s http://localhost/PETSHOP/api/

# 2. Danh sách sản phẩm, mỗi trang 3 sản phẩm
curl -s "http://localhost/PETSHOP/api/products?limit=3"

# 3. Lọc: sản phẩm cho mèo, sắp xếp giá tăng dần
curl -s "http://localhost/PETSHOP/api/products?pet=cat&sort=price_asc&limit=3"

# 4. Tìm kiếm theo tên
curl -s "http://localhost/PETSHOP/api/products?q=royal&limit=3"

# 5. Chi tiết 1 sản phẩm (theo id)
curl -s http://localhost/PETSHOP/api/products/1

# 6. Danh mục và thương hiệu
curl -s http://localhost/PETSHOP/api/categories
curl -s http://localhost/PETSHOP/api/brands

# 7. Kiểm tra mã giảm giá với đơn 500.000đ
curl -s "http://localhost/PETSHOP/api/coupons/PINKPAW10?subtotal=500000"
```

> Lưu ý: địa chỉ có dấu `?` hoặc `&` thì phải đặt trong dấu nháy kép `"..."`.

### B. Thử các trường hợp lỗi (để thấy API kiểm tra chặt)

```bash
# 404 - sản phẩm không tồn tại
curl -s -i http://localhost/PETSHOP/api/products/9999

# 405 - sai phương thức
curl -s -i -X DELETE http://localhost/PETSHOP/api/products

# 401 - chưa đăng nhập mà xem giỏ hàng
curl -s -i http://localhost/PETSHOP/api/cart

# 422 - đăng ký với dữ liệu sai (xem phần "errors")
curl -s -i -H "Content-Type: application/json" -d '{"name":"A","email":"abc","password":"1"}' http://localhost/PETSHOP/api/auth/register
```

### C. Khách hàng: đăng nhập → giỏ hàng → đặt hàng

```bash
# 1. Đăng nhập tài khoản khách, lưu phiên vào file cookie-khach.txt
curl -s -c cookie-khach.txt -H "Content-Type: application/json" -d '{"email":"khach@petshop.vn","password":"123456"}' http://localhost/PETSHOP/api/auth/login

# 2. Xem mình là ai
curl -s -b cookie-khach.txt http://localhost/PETSHOP/api/auth/me

# 3. Thêm sản phẩm id 5, số lượng 2 vào giỏ (POST → 201 Created)
curl -s -i -b cookie-khach.txt -H "Content-Type: application/json" -d '{"product_id":5,"quantity":2}' http://localhost/PETSHOP/api/cart/items

# 4. Sửa số lượng sản phẩm 5 thành 3 (PUT)
curl -s -b cookie-khach.txt -X PUT -H "Content-Type: application/json" -d '{"quantity":3}' http://localhost/PETSHOP/api/cart/items/5

# 5. Áp mã giảm giá
curl -s -b cookie-khach.txt -H "Content-Type: application/json" -d '{"code":"PINKPAW10"}' http://localhost/PETSHOP/api/cart/coupon

# 6. Xem giỏ hàng (tổng tiền, giảm giá, phí ship)
curl -s -b cookie-khach.txt http://localhost/PETSHOP/api/cart

# 7. Đặt hàng → GHI LẠI "code" trong kết quả (dạng PP2612...)
curl -s -i -b cookie-khach.txt -H "Content-Type: application/json" -d '{"customer_name":"Nguyen Thu Ha","phone":"0912345678","address":"12 Le Loi, Quan 1, TP.HCM"}' http://localhost/PETSHOP/api/orders

# 8. Xem danh sách đơn của tôi
curl -s -b cookie-khach.txt http://localhost/PETSHOP/api/orders

# 9. Xem chi tiết 1 đơn (thay MA_DON bằng code ở bước 7)
curl -s -b cookie-khach.txt http://localhost/PETSHOP/api/orders/MA_DON

# 10. Huỷ đơn (tự cộng lại tồn kho)
curl -s -b cookie-khach.txt -X POST -H "Content-Type: application/json" http://localhost/PETSHOP/api/orders/MA_DON/cancel

# 11. Huỷ lại lần nữa → lỗi 409 vì đơn đã huỷ
curl -s -i -b cookie-khach.txt -X POST -H "Content-Type: application/json" http://localhost/PETSHOP/api/orders/MA_DON/cancel

# 12. Thêm sản phẩm 3 vào yêu thích, rồi xem, rồi xoá (DELETE)
curl -s -b cookie-khach.txt -H "Content-Type: application/json" -d '{"product_id":3}' http://localhost/PETSHOP/api/wishlist
curl -s -b cookie-khach.txt http://localhost/PETSHOP/api/wishlist
curl -s -b cookie-khach.txt -X DELETE http://localhost/PETSHOP/api/wishlist/3
```

### D. Quản trị viên (admin)

```bash
# 1. Khách thường gọi API admin → 403 không có quyền
curl -s -i -b cookie-khach.txt http://localhost/PETSHOP/api/admin/stats

# 2. Đăng nhập admin, lưu vào file cookie-admin.txt
curl -s -c cookie-admin.txt -H "Content-Type: application/json" -d '{"email":"admin@petshop.vn","password":"admin123"}' http://localhost/PETSHOP/api/auth/login

# 3. Thống kê tổng quan (doanh thu, đơn hàng, bán chạy...)
curl -s -b cookie-admin.txt "http://localhost/PETSHOP/api/admin/stats?days=7"

# 4. Danh sách đơn đang chờ xác nhận → xem "id" của đơn
curl -s -b cookie-admin.txt "http://localhost/PETSHOP/api/admin/orders?status=pending"

# 5. Duyệt đơn: đổi trạng thái (thay ID_DON bằng số id ở bước 4)
#    Trạng thái: pending | confirmed | shipping | completed | cancelled
curl -s -b cookie-admin.txt -X PATCH -H "Content-Type: application/json" -d '{"status":"confirmed"}' http://localhost/PETSHOP/api/admin/orders/ID_DON

# 6. Thêm thương hiệu mới → GHI LẠI "id" trong kết quả
curl -s -i -b cookie-admin.txt -H "Content-Type: application/json" -d '{"name":"Thuong Hieu Demo"}' http://localhost/PETSHOP/api/admin/brands

# 7. Sửa tên thương hiệu (thay ID bằng id ở bước 6)
curl -s -b cookie-admin.txt -X PUT -H "Content-Type: application/json" -d '{"name":"Thuong Hieu Moi"}' http://localhost/PETSHOP/api/admin/brands/ID

# 8. Xoá thương hiệu đó
curl -s -b cookie-admin.txt -X DELETE http://localhost/PETSHOP/api/admin/brands/ID

# 9. Sửa nhanh tồn kho sản phẩm id 1 thành 100 (PATCH)
curl -s -b cookie-admin.txt -X PATCH -H "Content-Type: application/json" -d '{"stock":100}' http://localhost/PETSHOP/api/admin/products/1

# 10. Danh sách khách hàng
curl -s -b cookie-admin.txt http://localhost/PETSHOP/api/admin/customers

# 11. Đăng xuất
curl -s -b cookie-admin.txt -X POST -H "Content-Type: application/json" http://localhost/PETSHOP/api/auth/logout
```

### E. Các API bổ sung (23 API)

**14 API trong file `api/routes/extra.php`:**

| Phương thức | Đường dẫn | Công dụng | Quyền |
|---|---|---|---|
| GET | `/shop` | Thông tin cửa hàng, phí giao hàng | Công khai |
| GET | `/search/suggest` | Gợi ý khi gõ tìm kiếm | Công khai |
| GET | `/filters` | Khoảng giá, danh mục, thương hiệu cho bộ lọc | Công khai |
| GET | `/compare` | So sánh 2–4 sản phẩm | Công khai |
| GET | `/brands/{key}` | Chi tiết thương hiệu | Công khai |
| GET | `/account/reviews` | Các đánh giá tôi đã viết | Đăng nhập |
| DELETE | `/account/reviews/{id}` | Xoá đánh giá của mình | Đăng nhập |
| GET | `/account/contacts` | Các liên hệ tôi đã gửi | Đăng nhập |
| GET | `/orders/{code}/tracking` | Tiến trình đơn hàng | Đăng nhập |
| PATCH | `/orders/{code}` | Sửa thông tin nhận hàng khi đơn chờ xác nhận | Đăng nhập |
| GET | `/admin/reports/revenue` | Doanh thu theo ngày / tháng | Nhân viên |
| GET | `/admin/reports/products` | Sản phẩm bán ra theo khoảng ngày | Nhân viên |
| GET | `/admin/reports/inventory` | Tồn kho, giá trị kho, hàng sắp hết | Nhân viên |
| POST | `/admin/inventory` | Nhập kho / kiểm kê nhiều sản phẩm một lần | Nhân viên |

**9 API thêm sau, nằm cạnh các API cùng nhóm** (`catalog.php`, `customer.php`, `admin.php`):

| Phương thức | Đường dẫn | Công dụng | Quyền |
|---|---|---|---|
| GET | `/coupons` | Các mã giảm giá còn dùng được, số tiền được giảm | Công khai |
| POST | `/wishlist/to-cart` | Thêm tất cả sản phẩm yêu thích vào giỏ | Đăng nhập |
| DELETE | `/wishlist` | Xoá toàn bộ danh sách yêu thích | Đăng nhập |
| GET | `/admin/orders/export` | Xuất đơn hàng ra file mở bằng Excel | Nhân viên |
| PATCH | `/admin/orders` | Cập nhật nhiều đơn một lúc | Nhân viên |
| GET | `/admin/orders/{id}/history` | Lịch sử trạng thái đơn: ai đổi, lúc nào | Nhân viên |
| GET | `/admin/contacts/{id}` | Chi tiết một liên hệ | Nhân viên |
| GET | `/admin/coupons/{id}` | Chi tiết mã giảm giá, số đơn đã dùng | Admin |
| GET | `/admin/staff/{id}` | Chi tiết nhân viên, các đơn vừa xử lý | Admin |

**Xử lý đầu vào và đầu ra** nằm trong `api/validate.php`:

- **Đầu vào** (`input_check()`): kiểm tra bắt buộc nhập, kiểu, độ dài, khoảng giá trị. Sai thì trả `422` kèm `errors` của **tất cả** các trường sai.
- **Đầu ra** (`out_row()`): ép đúng kiểu (số là số, đúng/sai là `true`/`false`) và chỉ trả những trường đã khai báo.

```bash
# 1. Đầu vào đúng
curl -s "http://localhost/PETSHOP/api/search/suggest?q=royal&limit=3"
curl -s "http://localhost/PETSHOP/api/compare?ids=1,2,3"

# 2. Đầu vào sai → 422 (từ khoá quá ngắn, limit không phải số)
curl -s -i "http://localhost/PETSHOP/api/search/suggest?q=a&limit=abc"

# 3. Khách: theo dõi đơn, sửa địa chỉ (cần đăng nhập ở phần C)
#    Đơn ở phần C đã huỷ nên không sửa được nữa: làm lại C.3 và C.7 để có đơn mới, rồi thay MA_DON
curl -s -b cookie-khach.txt http://localhost/PETSHOP/api/orders/MA_DON/tracking
curl -s -b cookie-khach.txt -X PATCH -H "Content-Type: application/json" -d '{"address":"99 Tran Phu, Tra Vinh"}' http://localhost/PETSHOP/api/orders/MA_DON

# 4. Quản trị: báo cáo và nhập kho (cần đăng nhập ở phần D)
curl -s -b cookie-admin.txt "http://localhost/PETSHOP/api/admin/reports/revenue?group=month"
curl -s -b cookie-admin.txt -H "Content-Type: application/json" -d '{"mode":"add","items":[{"product_id":1,"quantity":10},{"product_id":2,"quantity":5}]}' http://localhost/PETSHOP/api/admin/inventory

# 5. Nhập kho sai → 422, báo rõ dòng nào sai, không lưu dòng nào
curl -s -i -b cookie-admin.txt -H "Content-Type: application/json" -d '{"mode":"add","items":[{"product_id":1,"quantity":-5}]}' http://localhost/PETSHOP/api/admin/inventory

# 6. Các mã giảm giá dùng được cho đơn 400.000đ
curl -s "http://localhost/PETSHOP/api/coupons?subtotal=400000"

# 7. Duyệt 2 đơn cùng lúc, rồi xem lịch sử của một đơn (thay 5 và 6 bằng id đơn có thật)
curl -s -b cookie-admin.txt -X PATCH -H "Content-Type: application/json" -d '{"ids":[5,6],"status":"confirmed"}' http://localhost/PETSHOP/api/admin/orders
curl -s -b cookie-admin.txt http://localhost/PETSHOP/api/admin/orders/5/history

# 8. Xuất các đơn đã hoàn thành ra file, mở bằng Excel
curl -s -b cookie-admin.txt -o don_hang.csv "http://localhost/PETSHOP/api/admin/orders/export?status=completed"
```

> Mẹo khi demo: chạy một lệnh bằng terminal (ví dụ đổi trạng thái đơn), rồi mở trang quản trị trên trình duyệt và tải lại. Thầy sẽ thấy dữ liệu thay đổi theo đúng lệnh vừa chạy.

---

## Phần 6. Xem tất cả API

- Gõ `curl -s http://localhost/PETSHOP/api/` để xem danh sách 93 API kèm mô tả và dữ liệu cần gửi.
- Hoặc mở trên trình duyệt: http://localhost/PETSHOP/tai_lieu_api.php

---

## Phần 7. Code API nằm ở đâu? (nếu thầy hỏi)

Đường đi của 1 yêu cầu, ví dụ `GET /api/products/1`:

```
Terminal / trình duyệt
   │  gửi GET http://localhost/PETSHOP/api/products/1
   ▼
api/.htaccess        → chuyển mọi địa chỉ /api/... vào api/index.php
   ▼
api/index.php        → điểm vào: đọc phương thức + đường dẫn, kiểm tra bảo mật
   ▼
api/routes.php       → tạo Router, nạp danh sách các API
   ▼
api/routes/catalog.php   → tìm thấy API "GET /products/{key}", lấy sản phẩm từ database
   ▼
api/lib.php          → hàm ok() / fail() trả JSON + mã trạng thái về cho người gọi
```

| File | Chứa gì |
|---|---|
| `api/lib.php` | Lớp **Router** (khớp đường dẫn với hàm xử lý), hàm trả JSON, kiểm tra đăng nhập/quyền |
| `api/routes/catalog.php` | API công khai: sản phẩm, danh mục, thương hiệu, đánh giá, mã giảm giá, liên hệ |
| `api/routes/customer.php` | API khách hàng: đăng nhập/đăng ký, tài khoản, giỏ hàng, yêu thích, đơn hàng |
| `api/routes/admin.php` | API quản trị: thống kê, quản lý sản phẩm, danh mục, thương hiệu, đơn, khách, mã giảm giá, đánh giá, liên hệ |
| `api/routes/extra.php` | API bổ sung: gợi ý tìm kiếm, bộ lọc, so sánh, theo dõi đơn, báo cáo, nhập kho |
| `api/validate.php` | Kiểm tra dữ liệu đầu vào, chuẩn hoá dữ liệu đầu ra |
| `tai_nguyen/js/main.js` | Phía trình duyệt: đối tượng `API` dùng `fetch()` để gọi các API trên |

---

## Phần 8. Lỗi thường gặp khi chạy lệnh

| Hiện tượng | Nguyên nhân / cách sửa |
|---|---|
| `Invoke-WebRequest ...` hoặc lỗi đỏ dài | Đang ở **PowerShell**. Chuyển sang **Git Bash** (xem Phần 2, Bước 3) |
| `Failed to connect to localhost` | Chưa bật **Apache** trong XAMPP |
| `"Bạn cần đăng nhập..."` (401) | Quên `-b cookie-khach.txt`, hoặc chưa chạy lệnh đăng nhập |
| `"CSRF token không hợp lệ"` (403) | Lệnh POST thiếu `-H "Content-Type: application/json"` |
| `"Body JSON không hợp lệ"` (400) | JSON gõ sai (thiếu dấu `"`, dấu `,`), hoặc có **chữ tiếng Việt có dấu**. Terminal Windows gửi tiếng Việt có dấu bị lỗi mã hoá, nên hãy gõ **không dấu** |
| `"Không tìm thấy..."` (404) | Sai id / mã đơn. Nhớ thay `MA_DON`, `ID_DON`, `ID` bằng số thật |

### Đưa dữ liệu về ban đầu
Sau khi demo xong, nếu muốn xoá các đơn và dữ liệu thử, mở http://localhost/PETSHOP/cai_dat.php và bấm xác nhận.
⚠️ Lệnh này xoá **toàn bộ** dữ liệu đã thêm (kể cả tài khoản bạn tự đăng ký), đưa về dữ liệu mẫu ban đầu.
