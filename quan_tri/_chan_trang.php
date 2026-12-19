    </main>
</div>
<script src="<?= url('tai_nguyen/js/main.js') ?>?v=<?= filemtime(ROOT_PATH . '/tai_nguyen/js/main.js') ?>"></script>
<?php foreach ($pageScripts ?? [] as $js): ?><script src="<?= url('tai_nguyen/js/trang/' . $js) ?>?v=<?= @filemtime(ROOT_PATH . '/tai_nguyen/js/trang/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
