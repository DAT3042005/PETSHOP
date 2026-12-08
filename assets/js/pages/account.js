// Tài khoản: GET /api/account; form cập nhật dùng PUT /api/account và PUT /api/account/password
(async () => {
    try {
        const { data: u } = await API.get('/account');
        const f = $('#profile-form');
        const el = f.elements; el.name.value = u.name; el.phone.value = u.phone || ""; el.address.value = u.address || "";
        $('#acc-email').value = u.email;
        $('#acc-joined').value = fmtDate(u.created_at, false);
        $('#st-orders').textContent = u.order_count;
        $('#st-spent').textContent = money(u.total_spent);
    } catch (e) { toast(e.message, 'error'); }
})();
