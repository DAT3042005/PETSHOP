// Chi tiết sản phẩm: GET /api/products/{slug}, /reviews, /related; POST /reviews
(async () => {
    const root = $('#product-root');
    const slug = root.dataset.slug;
    let p;
    try {
        p = (await API.get('/products/' + encodeURIComponent(slug))).data;
    } catch (e) {
        root.innerHTML = emptyBox('search', 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh', '', `<a class="btn" href="${url('san_pham.php')}">Xem sản phẩm khác</a>`);
        root.style.margin = '60px auto';
        return;
    }
    document.title = p.name + ' | PinkPaw Pet Shop';
    const petLabel = p.pet_type === 'dog' ? 'Cho chó' : 'Cho mèo';
    $('#pd-breadcrumb').innerHTML = `<a href="${url()}">Trang chủ</a> / <a href="${url('san_pham.php?pet=' + p.pet_type)}">${petLabel}</a> /
        <a href="${url('san_pham.php?category=' + p.category.slug)}">${esc(p.category.name)}</a> / <span>${esc(p.name)}</span>`;

    const inStock = p.stock > 0;
    $('#pd-main').innerHTML = `
        <div class="pd-image"><img src="${esc(p.image_url)}" alt="${esc(p.name)}"></div>
        <div class="pd-info">
            <div class="pd-brand">${esc(p.brand?.name || '')}</div>
            <h1>${esc(p.name)}</h1>
            <div class="pd-rating">${stars(p.rating || 0, 18)}
                <span>${p.review_count ? `${p.rating} (${p.review_count} đánh giá)` : 'Chưa có đánh giá'}</span><span>·</span><span>Đã bán ${p.sold}</span></div>
            <div class="pd-price"><strong>${money(p.final_price)}</strong>
                ${p.discount_percent ? `<del>${money(p.price)}</del><span class="badge-sale">-${p.discount_percent}%</span>` : ''}</div>
            <p>${esc(p.short_desc || '')}</p>
            <dl class="pd-attrs">
                <dt>Thương hiệu</dt><dd>${esc(p.brand?.name || '—')}</dd>
                <dt>Danh mục</dt><dd>${esc(p.category.name)}</dd>
                <dt>Dành cho</dt><dd>${p.pet_type === 'dog' ? 'Chó' : 'Mèo'}</dd>
                <dt>Khối lượng</dt><dd>${esc(p.weight || '—')}</dd>
                <dt>Tình trạng</dt><dd>${inStock ? `<span class="in-stock">Còn hàng (${p.stock})</span>` : '<span class="out-stock">Hết hàng</span>'}</dd>
            </dl>
            ${inStock ? `
            <div class="pd-buy">
                <div class="qty"><button type="button" data-step="-1">−</button><input type="number" id="qty" value="1" min="1" max="${p.stock}"><button type="button" data-step="1">+</button></div>
                <button class="btn" data-add-cart="${p.id}" data-qty-input="#qty">${icon('cart')} Thêm vào giỏ</button>
                <button class="btn btn-outline" data-add-cart="${p.id}" data-qty-input="#qty" data-redirect="${url('gio_hang.php')}">Mua ngay</button>
                <button class="btn btn-light pc-like ${p.liked ? 'active' : ''}" style="position:static;width:auto;height:auto;border-radius:999px;box-shadow:none" data-wishlist="${p.id}">${icon('heart')}</button>
            </div>` : `<div class="alert alert-info">Sản phẩm tạm hết hàng. Vui lòng quay lại sau.</div>`}
            <div class="pd-perks">
                <div>✔ Cam kết chính hãng</div><div>🚚 Freeship đơn từ 300.000₫</div>
                <div>↺ Đổi trả trong 7 ngày</div><div>☎ Tư vấn: 0392113111</div>
            </div>
        </div>`;
    $('#pd-desc').textContent = p.description || p.short_desc || '';

    // ---------- Đánh giá ----------
    async function loadReviews() {
        const { data: r } = await API.get(`/products/${p.id}/reviews`);
        $('#review-count').textContent = r.count;
        $('#review-summary').innerHTML = `<div class="big">${r.average.toFixed(1)}</div>
            <div>${stars(r.average, 22)}<div class="muted">${r.count} đánh giá</div></div>
            <div style="flex:1;min-width:200px">${[5, 4, 3, 2, 1].map(s => `
                <div class="flex" style="gap:8px;font-size:13px"><span style="width:28px">${s}★</span>
                <div class="progress" style="flex:1;margin:0"><div style="width:${r.count ? r.distribution[s] * 100 / r.count : 0}%"></div></div>
                <span style="width:20px">${r.distribution[s]}</span></div>`).join('')}</div>`;

        if (r.can_review) {
            $('#review-form-wrap').innerHTML = `
                <form class="card mb-3" style="background:var(--pink-50)" id="review-form">
                    <div class="label">Đánh giá của bạn</div>
                    <div class="star-input mb-2">${[5, 4, 3, 2, 1].map(i => `<input type="radio" name="rating" id="star${i}" value="${i}"><label for="star${i}">★</label>`).join('')}</div>
                    <textarea name="comment" class="form-control" placeholder="Chia sẻ cảm nhận của bạn về sản phẩm..."></textarea>
                    <button class="btn mt-2">Gửi đánh giá</button>
                </form>`;
            $('#review-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    const res = await API.post(`/products/${p.id}/reviews`, { rating: +(e.target.rating.value || 0), comment: e.target.comment.value });
                    toast(res.message);
                    loadReviews();
                } catch (err) { toast(err.message, 'error'); }
            });
        } else {
            $('#review-form-wrap').innerHTML = r.logged_in
                ? '<div class="alert alert-info">Bạn có thể đánh giá sau khi mua và nhận hàng thành công sản phẩm này.</div>'
                : `<div class="alert alert-info"><a href="${url('dang_nhap.php?next=' + encodeURIComponent(location.pathname + location.search))}"><u>Đăng nhập</u></a> để đánh giá sản phẩm.</div>`;
        }
        $('#review-list').innerHTML = r.items.map(x => `
            <div class="review"><div class="avatar">${esc(x.name[0])}</div>
                <div><div class="review-head"><strong>${esc(x.name)}</strong>${stars(x.rating)}<small>${fmtDate(x.created_at, false)}</small></div>
                <div>${esc(x.comment || '')}</div></div></div>`).join('') || '<p class="muted">Chưa có đánh giá nào.</p>';
    }
    loadReviews();

    // ---------- Liên quan ----------
    const { data: related } = await API.get(`/products/${p.id}/related`, { limit: 4 });
    if (related.length) $('#related').innerHTML = related.map(x => productCard(x)).join('');
    else $('#related-section').remove();
})();
