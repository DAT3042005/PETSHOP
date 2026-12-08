    </main>
</div>
<script src="<?= url('assets/js/main.js') ?>?v=<?= filemtime(ROOT_PATH . '/assets/js/main.js') ?>"></script>
<?php foreach ($pageScripts ?? [] as $js): ?><script src="<?= url('assets/js/pages/' . $js) ?>?v=<?= @filemtime(ROOT_PATH . '/assets/js/pages/' . $js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
