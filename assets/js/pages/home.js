// Trang chủ: GET /api/home + GET /api/categories
(async () => {
    ['#home-featured', '#home-best', '#home-sale'].forEach(s => $(s).innerHTML = skeleton(4));

    API.get('/categories').then(({ data }) => {
        $('#home-categories').innerHTML = data.map(c => `
            <a href="${url('products.php?category=' + c.slug)}" class="cat-card">
                <div class="ci"><img src="${esc(c.image_url)}" alt="${esc(c.name)}"></div>
                <strong>${esc(c.name)}</strong><span>${c.product_count} sản phẩm</span>
            </a>`).join('');
    }).catch(e => toast(e.message, 'error'));

    try {
        const { data } = await API.get('/home');
        const s = data.stats;
        $('#hero-stats').innerHTML = `
            <div><strong>${s.products}+</strong><span>Sản phẩm</span></div>
            <div><strong>${s.brands}</strong><span>Thương hiệu</span></div>
            <div><strong>${s.sold.toLocaleString('vi-VN')}+</strong><span>Đã bán</span></div>`;

        const hero = [...data.featured].sort((a, b) => b.sold - a.sold).slice(0, 3);
        $$('#hero-visual .hv').forEach((el, i) => {
            if (!hero[i]) return;
            el.classList.remove('sk-block');
            el.innerHTML = `<a href="${esc(hero[i].url)}"><img src="${esc(hero[i].image_url)}" alt="${esc(hero[i].name)}"></a>`;
        });

        $('#home-featured').innerHTML = data.featured.map(p => productCard(p)).join('');
        $('#home-best').innerHTML = data.bestsellers.map(p => productCard(p)).join('');
        if (data.on_sale.length) $('#home-sale').innerHTML = data.on_sale.map(p => productCard(p)).join('');
        else $('#sale-section').remove();

        const dog = data.bestsellers.find(p => p.pet_type === 'dog');
        const cat = data.bestsellers.find(p => p.pet_type === 'cat' && p.category.slug === 'hat-cho-meo');
        if (dog) $('#banner-dog').src = dog.image_url;
        if (cat) $('#banner-cat').src = cat.image_url;

        if (data.testimonials.length) {
            $('#home-testimonials').innerHTML = data.testimonials.map(t => `
                <div class="testi">${stars(t.rating, 16)}<p>“${esc(t.comment)}”</p>
                    <div class="who"><div class="avatar">${esc(t.name[0])}</div><div>${esc(t.name)}<br><small class="muted">${esc(t.product_name)}</small></div></div>
                </div>`).join('');
        } else $('#testi-section').remove();
    } catch (e) { toast(e.message, 'error'); }
})();
