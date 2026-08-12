</div>
</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <p><strong><?= e(APP_NAME) ?></strong> — <?= e(APP_TAGLINE) ?></p>
        <p class="muted">Secure polling-unit result intake · Location-verified submissions · Live collation</p>
    </div>
</footer>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="<?= e(url('/assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)): foreach ((array)$extraScripts as $script): ?>
<script src="<?= e(str_starts_with($script, 'http') ? $script : url($script)) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
