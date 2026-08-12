</main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?= e(appUrl('assets/js/app.js')) ?>"></script>
<?php if (!empty($extraScripts)): ?>
    <?php foreach ((array)$extraScripts as $script): ?>
        <script src="<?= e(appUrl($script)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
