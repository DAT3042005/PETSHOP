<?php
// Khai báo toàn bộ endpoint của REST API
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/validate.php';

function build_router(): Router
{
    $r = new Router();
    $r->get('/', fn() => ok(['name' => SITE_NAME . ' REST API', 'version' => '1.0', 'docs' => url('tai_lieu_api.php'), 'endpoints' => $GLOBALS['__router']->routes()]),
        'Thông tin API + danh sách endpoint');
    require __DIR__ . '/routes/catalog.php';
    require __DIR__ . '/routes/customer.php';
    require __DIR__ . '/routes/admin.php';
    require __DIR__ . '/routes/extra.php';
    return $r;
}
