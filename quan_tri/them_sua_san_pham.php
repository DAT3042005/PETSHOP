<?php
$id = (int)($_GET['id'] ?? 0);
$pageTitle = $id ? 'Sửa sản phẩm' : 'Thêm sản phẩm';
$pageScripts = ['quan_tri_them_sua_san_pham.js'];
include __DIR__ . '/_dau_trang.php';
?>
<!-- POST /api/admin/products  hoặc  PUT /api/admin/products/{id} -->
<form class="admin-grid-2" id="product-form" data-id="<?= $id ?>">
    <div class="card">
        <div data-form-alert hidden></div>
        <div class="form-group"><label>Tên sản phẩm *</label><input name="name" class="form-control" required data-slug-source></div>
        <div class="form-group"><label>Đường dẫn (slug)</label><input name="slug" class="form-control" data-slug-target placeholder="tu-dong-tao-tu-ten"></div>
        <div class="form-row">
            <div class="form-group"><label>Danh mục *</label><select name="category_id" class="form-control" required><option value="">-- Chọn danh mục --</option></select></div>
            <div class="form-group"><label>Thương hiệu</label><select name="brand_id" class="form-control"><option value="">-- Không --</option></select></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Dành cho *</label>
                <select name="pet_type" class="form-control"><option value="dog">Chó</option><option value="cat">Mèo</option></select></div>
            <div class="form-group"><label>Khối lượng / quy cách</label><input name="weight" class="form-control" placeholder="VD: 2 kg, 12 x 85 g"></div>
        </div>
        <div class="form-row">
            <div class="form-group"><label>Giá gốc (₫) *</label><input name="price" type="number" min="1" class="form-control" required></div>
            <div class="form-group"><label>Giá khuyến mãi (₫)</label><input name="sale_price" type="number" min="0" class="form-control" placeholder="Để trống nếu không giảm"></div>
        </div>
        <div class="form-group"><label>Mô tả ngắn</label><textarea name="short_desc" class="form-control" style="min-height:70px"></textarea></div>
        <div class="form-group mb-0"><label>Mô tả chi tiết</label><textarea name="description" class="form-control" style="min-height:220px"></textarea></div>
    </div>
    <div>
        <div class="card">
            <div class="card-title">Ảnh sản phẩm</div>
            <img id="preview" class="img-preview mb-2" src="<?= url('tai_nguyen/hinh_anh/no-image.svg') ?>" alt="">
            <input type="hidden" name="image">
            <input type="file" id="image-file" accept="image/*" class="form-control" data-preview="#preview">
            <div class="form-hint">Ảnh được tải lên qua <code>POST /api/admin/uploads</code>. JPG, PNG, WEBP – tối đa 5MB.</div>
        </div>
        <div class="card">
            <div class="card-title">Kho & hiển thị</div>
            <div class="form-group"><label>Số lượng tồn kho *</label><input name="stock" type="number" min="0" value="0" class="form-control" required></div>
            <label class="checkbox mb-2"><input type="checkbox" name="status" checked> Hiển thị trên cửa hàng</label>
            <label class="checkbox"><input type="checkbox" name="is_featured"> Sản phẩm nổi bật</label>
        </div>
        <div class="flex">
            <button class="btn"><?= icon('check', 18) ?> Lưu sản phẩm</button>
            <a href="<?= url('quan_tri/san_pham.php') ?>" class="btn btn-outline">Huỷ</a>
        </div>
    </div>
</form>
<?php include __DIR__ . '/_chan_trang.php'; ?>
