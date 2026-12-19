<?php $u = current_user(); $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<aside class="side-menu">
    <div class="sm-user">
        <div class="avatar"><?= e(mb_substr($u['name'], 0, 1)) ?></div>
        <div><strong><?= e($u['name']) ?></strong><div class="muted" style="font-size:13px"><?= e($u['email']) ?></div></div>
    </div>
    <a href="<?= url('tai_khoan.php') ?>" class="<?= $cur === 'tai_khoan.php' ? 'active' : '' ?>"><?= icon('user', 18) ?> Thông tin tài khoản</a>
    <a href="<?= url('don_hang.php') ?>" class="<?= in_array($cur, ['don_hang.php', 'chi_tiet_don_hang.php']) ? 'active' : '' ?>"><?= icon('box', 18) ?> Đơn hàng của tôi</a>
    <?php if (is_staff()): ?><a href="<?= url('quan_tri/') ?>"><?= icon('chart', 18) ?> Trang quản trị</a><?php endif; ?>
    <a href="<?= url('dang_xuat.php') ?>" data-logout><?= icon('logout', 18) ?> Đăng xuất</a>
</aside>
