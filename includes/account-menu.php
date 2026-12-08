<?php $u = current_user(); $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<aside class="side-menu">
    <div class="sm-user">
        <div class="avatar"><?= e(mb_substr($u['name'], 0, 1)) ?></div>
        <div><strong><?= e($u['name']) ?></strong><div class="muted" style="font-size:13px"><?= e($u['email']) ?></div></div>
    </div>
    <a href="<?= url('account.php') ?>" class="<?= $cur === 'account.php' ? 'active' : '' ?>"><?= icon('user', 18) ?> Thông tin tài khoản</a>
    <a href="<?= url('orders.php') ?>" class="<?= in_array($cur, ['orders.php', 'order-detail.php']) ? 'active' : '' ?>"><?= icon('box', 18) ?> Đơn hàng của tôi</a>
    <a href="<?= url('wishlist.php') ?>" class="<?= $cur === 'wishlist.php' ? 'active' : '' ?>"><?= icon('heart', 18) ?> Sản phẩm yêu thích</a>
    <?php if ($u['role'] === 'admin'): ?><a href="<?= url('admin/') ?>"><?= icon('chart', 18) ?> Trang quản trị</a><?php endif; ?>
    <a href="<?= url('logout.php') ?>" data-logout><?= icon('logout', 18) ?> Đăng xuất</a>
</aside>
