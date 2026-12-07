    </main>
</div>

<aside class="acesso-arte">
    <img src="<?= e($arteAcesso) ?>" alt="" width="800" height="1000">
    <div class="acesso-texto">
        <h2><?= e($destaqueAcesso) ?></h2>
        <ul>
            <?php foreach ($itensAcesso as $item): ?>
                <li><?= e($item) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</aside>

<script src="js/sigen.js"></script>
</body>
</html>
