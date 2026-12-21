<?php $ch = json_decode((string)$a['cambios'], true) ?: []; ?>
<table class="changes"><?php foreach ($ch as $k => $v): ?><tr><th><?= e($k) ?></th><td><?php
  if (is_array($v) && array_key_exists('antes', $v)) echo '<del>' . e(is_array($v['antes']) ? json_encode($v['antes'], JSON_UNESCAPED_UNICODE) : $v['antes']) . '</del> → <ins>' . e(is_array($v['despues']) ? json_encode($v['despues'], JSON_UNESCAPED_UNICODE) : $v['despues']) . '</ins>';
  else echo e(is_array($v) ? implode(', ', array_map(fn($x) => is_scalar($x) ? $x : json_encode($x), $v)) : $v);
?></td></tr><?php endforeach; ?></table>
