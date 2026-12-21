<?php foreach (flashes() as [$t, $m]): ?><template data-flash="<?= $t === 'ok' ? 'ok' : 'err' ?>"><?= e($m) ?></template><?php endforeach; ?>
