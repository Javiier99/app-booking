<?php
/** @var array $empresa */
$direccion = (string) ($empresa['direccion'] ?? '');
$telefono = (string) ($empresa['telefono'] ?? '');
$scriptsExtra = (isset($scriptsExtra) && is_array($scriptsExtra)) ? $scriptsExtra : [];
?>
    <footer class="pie-publico">
      <div class="pie-publico__datos">
        <?php if ($direccion !== ''): ?>
          <p class="pie-publico__direccion"><?= e($direccion) ?></p>
        <?php endif; ?>
        <?php if ($telefono !== ''): ?>
          <p class="pie-publico__telefono">Tel. <?= e($telefono) ?></p>
        <?php endif; ?>
      </div>

      <nav class="pie-publico__enlaces" aria-label="Enlaces legales">
        <a class="pie-publico__enlace" href="/politica-privacidad">Política de privacidad</a>
        <a class="pie-publico__enlace" href="/politica-cookies">Política de cookies</a>
        <a class="pie-publico__enlace" href="/aviso-legal">Aviso legal</a>
      </nav>
    </footer>
  </div>
  <script src="/js/formularios.js"></script>
<?php foreach ($scriptsExtra as $scriptExtra): ?>
  <script src="<?= e((string) $scriptExtra) ?>"></script>
<?php endforeach; ?>
</body>
</html>
