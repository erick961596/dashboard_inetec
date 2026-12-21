<?php if ($pg['pages'] > 1): ?><nav class="pager">
  <span class="muted"><?= $pg['total'] ?> registros</span>
  <?php if ($pg['page'] > 1): ?><a class="btn sm" href="<?= e(page_url($pg['page'] - 1)) ?>">← Anterior</a><?php endif; ?>
  <span>Página <?= $pg['page'] ?> de <?= $pg['pages'] ?></span>
  <?php if ($pg['page'] < $pg['pages']): ?><a class="btn sm" href="<?= e(page_url($pg['page'] + 1)) ?>">Siguiente →</a><?php endif; ?>
</nav><?php endif; ?>
