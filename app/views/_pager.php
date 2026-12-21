<?php if ($pg['pages'] > 1): ?><nav class="flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-sm">
  <span class="text-slate-500"><?= $pg['total'] ?> registros · página <?= $pg['page'] ?> de <?= $pg['pages'] ?></span>
  <span class="flex gap-2">
  <?php if ($pg['page'] > 1): ?><a class="btn sm" href="<?= e(page_url($pg['page'] - 1)) ?>"><?= icon('chevron-left', 'size-3.5') ?>Anterior</a><?php endif; ?>
  <?php if ($pg['page'] < $pg['pages']): ?><a class="btn sm" href="<?= e(page_url($pg['page'] + 1)) ?>">Siguiente<?= icon('chevron-right', 'size-3.5') ?></a><?php endif; ?>
  </span>
</nav><?php endif; ?>
