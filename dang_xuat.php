<?php
require_once __DIR__ . '/thanh_phan/khoi_tao.php';
unset($_SESSION['user_id']);
cart_clear();
session_regenerate_id(true);
flash('success', 'Bạn đã đăng xuất.');
redirect('index.php');
