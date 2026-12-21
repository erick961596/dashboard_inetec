<form method="post" action="<?= url('configuracion') ?>" class="card form">
  <?= csrf_field() ?>
  <fieldset><legend>General</legend><div class="row">
    <label>Nombre de la institución<input name="institucion_nombre" value="<?= e($c['institucion_nombre']) ?>"></label>
    <label>Símbolo de moneda<input name="moneda" value="<?= e($c['moneda']) ?>" maxlength="4"></label>
    <label>Comprobante obligatorio<select name="comprobante_obligatorio"><option value="1">Sí (excepto efectivo)</option><option value="0" <?= $c['comprobante_obligatorio'] === '0' ? 'selected' : '' ?>>No</option></select></label>
  </div></fieldset>
  <fieldset><legend>Pago de certificados</legend><div class="row">
    <label class="max-w-xs">Monto por defecto (<?= e(setting('moneda', '₡')) ?>)<input name="monto_certificado" value="<?= e($c['monto_certificado']) ?>" inputmode="decimal"></label>
  </div><p class="hint">Se agrega al final del plan de pagos de cada matrícula, con la fecha de la última mensualidad. Al matricular se puede cambiar o quitar (poner 0).</p></fieldset>
  <fieldset><legend>Cobro de mensualidades (sin admisión)</legend><div class="row">
    <label>Frecuencia<select name="frecuencia_cobro_general"><?php foreach (frecuencias() as $k => $v): ?><option value="<?= $k ?>" <?= $c['frecuencia_cobro_general'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
    <label>Día de cobro mensual (1 a 28)<input type="number" min="1" max="28" name="dia_cobro_general" value="<?= e($c['dia_cobro_general']) ?>" placeholder="Vacío = fecha manual"></label>
  </div><p class="hint">Se usa cuando la matrícula no tiene admisión. Con <strong>mismo día de cada mes</strong>, la primera mensualidad se calcula con el día indicado. Con <strong>cada 4 semanas</strong>, se elige la fecha del primer cobro y luego se cobra cada 28 días. Las matrículas de una admisión usan la frecuencia de la admisión (en Catálogos).</p></fieldset>
  <fieldset><legend>Interés moratorio</legend><div class="row">
    <label>Tasa mensual (%)<input name="mora_tasa_mensual" value="<?= e($c['mora_tasa_mensual']) ?>" inputmode="decimal"></label>
    <label>Días de gracia<input type="number" min="0" name="mora_dias_gracia" value="<?= e($c['mora_dias_gracia']) ?>"></label>
    <label>Contar el interés desde<select name="mora_interes_desde"><option value="gracia">El fin de la gracia</option><option value="vencimiento" <?= $c['mora_interes_desde'] === 'vencimiento' ? 'selected' : '' ?>>El vencimiento</option></select></label>
  </div><p class="hint">Interés diario: saldo × (tasa ÷ 100 ÷ 30) por cada día de atraso, solo si el atraso supera los días de gracia. Ejemplo con 10% y 3 días de gracia: una cuota de ₡40,000 con 8 días de atraso paga ₡40,000 × 0.10 ÷ 30 × 5 = ₡666.67 (contando desde el fin de la gracia). Use 0 para no cobrar interés.</p></fieldset>
  <fieldset><legend>Recordatorios automáticos (cron)</legend><div class="row">
    <label>Recordar días antes del vencimiento<input type="number" min="0" name="recordatorio_dias_antes" value="<?= e($c['recordatorio_dias_antes']) ?>"></label>
    <label>Enviar aviso de cobro a morosos<select name="recordatorio_auto_mora"><option value="1">Sí</option><option value="0" <?= $c['recordatorio_auto_mora'] === '0' ? 'selected' : '' ?>>No</option></select></label>
    <label>Repetir aviso de mora cada (días)<input type="number" min="1" name="recordatorio_mora_cada_dias" value="<?= e($c['recordatorio_mora_cada_dias']) ?>"></label>
  </div>
  <p class="hint">Cada día el sistema envía: el recordatorio unos días antes del vencimiento, el aviso el mismo día que vence (con los días de gracia y la tasa) y, pasada la gracia, el aviso de cobro a los morosos. Última ejecución del cron: <strong><?= $ultimoCron ? fdatetime($ultimoCron) : 'nunca' ?></strong>. Vea README.md para programarlo en cPanel.</p>
  <label>Enviar resumen diario de morosidad a (correo del dueño, opcional)<input type="email" name="correo_copia_admin" value="<?= e($c['correo_copia_admin']) ?>"></label>
  </fieldset>
  <fieldset><legend>Correo saliente</legend><div class="row">
    <label>Correo remitente<input type="email" name="correo_remitente" value="<?= e($c['correo_remitente']) ?>" placeholder="cobros@inetec.cr"></label>
    <label>Nombre remitente<input name="correo_remitente_nombre" value="<?= e($c['correo_remitente_nombre']) ?>"></label>
  </div><div class="row">
    <label>Servidor SMTP<input name="smtp_host" value="<?= e($c['smtp_host']) ?>" placeholder="mail.inetec.cr (vacío = usar mail() de PHP)"></label>
    <label>Puerto<input type="number" name="smtp_puerto" value="<?= e($c['smtp_puerto']) ?>"></label>
    <label>Seguridad<select name="smtp_seguridad"><option value="ssl">SSL (465)</option><option value="tls" <?= $c['smtp_seguridad'] === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option><option value="none" <?= $c['smtp_seguridad'] === 'none' ? 'selected' : '' ?>>Ninguna</option></select></label>
  </div><div class="row">
    <label>Usuario SMTP<input name="smtp_usuario" value="<?= e($c['smtp_usuario']) ?>" autocomplete="off"></label>
    <label>Contraseña SMTP<input type="password" name="smtp_clave" value="" placeholder="<?= $c['smtp_clave'] ? '•••••• (guardada)' : '' ?>" autocomplete="new-password"></label>
  </div></fieldset>
  <fieldset><legend>Plantillas de correo</legend>
    <p class="hint">Variables: {nombre} {curso} {modalidad} {concepto} {monto} {vencimiento} {gracia} {tasa} {cuotas} {dias} {saldo} {interes} {total} {institucion}</p>
    <label>Recordatorio antes de vencer · asunto<input name="plantilla_recordatorio_asunto" value="<?= e($c['plantilla_recordatorio_asunto']) ?>"></label>
    <label>Recordatorio antes de vencer · mensaje<textarea name="plantilla_recordatorio_cuerpo" rows="6"><?= e($c['plantilla_recordatorio_cuerpo']) ?></textarea></label>
    <label>Aviso el día del vencimiento · asunto<input name="plantilla_vencimiento_asunto" value="<?= e($c['plantilla_vencimiento_asunto']) ?>"></label>
    <label>Aviso el día del vencimiento · mensaje<textarea name="plantilla_vencimiento_cuerpo" rows="8"><?= e($c['plantilla_vencimiento_cuerpo']) ?></textarea></label>
    <label>Aviso de cobro (atraso) · asunto<input name="plantilla_cobro_asunto" value="<?= e($c['plantilla_cobro_asunto']) ?>"></label>
    <label>Aviso de cobro (atraso) · mensaje<textarea name="plantilla_cobro_cuerpo" rows="8"><?= e($c['plantilla_cobro_cuerpo']) ?></textarea></label>
  </fieldset>
  <div class="actions"><button class="btn primary">Guardar configuración</button></div>
</form>
<form method="post" action="<?= url('configuracion/probar-correo') ?>" class="card form inline-form"><?= csrf_field() ?>
  <label class="grow">Enviar correo de prueba a<input type="email" name="para" value="<?= e(current_user()['email']) ?>" required></label><button class="btn accent">Probar correo</button>
</form>
