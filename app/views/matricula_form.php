<?php
$campos = ['monto_certificado','referido','referido_por','rifa','condicion','frecuencia','curso_interes_texto','prospecto_condicion','curso_interes_id','sede_interes_id','modalidad_interes','origen','proximo_contacto','prospecto_estado','cedula_existente','admision_id','nombre','cedula','fecha_nacimiento','telefono1','telefono2','email','provincia','canton','distrito','direccion','curso_id','modalidad','sede_id','monto_matricula','descuento_matricula','mensualidad','descuento_mensualidad','fecha_matricula','primer_vencimiento','cantidad_cuotas','observaciones','gestion_canal','gestion_nota'];
$vals = [];
foreach ($campos as $k) if (($v = old($k, null)) !== null && $v !== '') $vals[$k] = (string)$v;
if (!empty($convertir) && !$vals) {
  // Precargar lo que ya se sabe del prospecto
  foreach (CAMPOS_ESTUDIANTE as $k) if ($est[$k] !== null && $est[$k] !== '') $vals[$k] = (string)$est[$k];
  if ($est['curso_interes_id'] && in_array((int)$est['curso_interes_id'], array_map('intval', array_column($cursos, 'id')), true)) $vals['curso_id'] = (string)$est['curso_interes_id'];
  if ($est['sede_interes_id']) $vals['sede_id'] = (string)$est['sede_interes_id'];
  if ($est['modalidad_interes']) $vals['modalidad'] = $est['modalidad_interes'];
  $mapa = ['Proforma IMAS' => 'IMAS', 'Proforma JUDESUR' => 'JUDESUR', 'Proforma EMPLÉATE' => 'EMPLÉATE'];
  if (isset($mapa[$est['prospecto_condicion'] ?? ''])) $vals['condicion'] = $mapa[$est['prospecto_condicion']];
}
$cfg = [
  'cursos' => array_map(fn($c) => ['id' => (int)$c['id'], 'nombre' => $c['nombre'], 'duracion_meses' => (int)$c['duracion_meses'], 'matricula_base' => (float)$c['matricula_base'], 'mensualidad_base' => (float)$c['mensualidad_base']], $cursos),
  'sedes' => array_map(fn($s) => ['id' => (int)$s['id'], 'nombre' => $s['nombre']], $sedes),
  'admisiones' => array_map(fn($a) => ['id' => (int)$a['id'], 'nombre' => $a['nombre'], 'fecha_inicio' => $a['fecha_inicio'], 'dia_cobro' => (int)$a['dia_cobro'], 'frecuencia' => $a['frecuencia'] ?? 'mensual', 'curso_id' => $a['curso_id'] ? (int)$a['curso_id'] : null, 'sede_id' => $a['sede_id'] ? (int)$a['sede_id'] : null], $admisiones),
  'diaCobroGeneral' => (int)setting('dia_cobro_general', '0'),
  'frecuenciaGeneral' => setting('frecuencia_cobro_general', 'mensual'),
  'tipo' => $tipo,
  'montoCertificado' => (float)setting('monto_certificado', '20000'),
  'referentes' => array_column(rows("SELECT DISTINCT e.nombre FROM estudiantes e JOIN matriculas m ON m.estudiante_id = e.id ORDER BY e.nombre LIMIT 2000"), 'nombre'),
  'puedePagar' => can('pagos.registrar'),
  'comprobanteObligatorio' => setting('comprobante_obligatorio', '1') === '1',
  'modalidades' => modalidades(),
  'cantones' => cantones_cr(),
  'values' => $vals,
  'convertir' => !empty($convertir) ? ['id' => (int)$est['id'], 'nombre' => $est['nombre'], 'condicion' => $est['prospecto_condicion'], 'curso_texto' => $est['curso_interes_texto'], 'comentario' => $comentario ? mb_strimwidth($comentario, 0, 160, '…') : null] : null,
  'existente' => $est && empty($convertir) ? ['id' => (int)$est['id'], 'nombre' => $est['nombre'], 'cedula' => $est['cedula'], 'curso_interes_id' => $est['curso_interes_id'], 'sede_interes_id' => $est['sede_interes_id'], 'modalidad_interes' => $est['modalidad_interes']] : null,
];
clear_old();
$err = fn($k) => '<p class="text-xs font-normal text-rose-600" x-show="errors.' . $k . '" x-text="errors.' . $k . '" x-cloak></p>';
$cls = fn($k) => ':class="errors.' . $k . ' && \'border-rose-400 ring-4 ring-rose-500/10\'"';
?>
<form method="post" action="<?= url('matricula/nueva') ?>" enctype="multipart/form-data" novalidate @input="errors[$event.target.name] = ''" x-data="matriculaWizard(<?= e(json_encode($cfg, JSON_UNESCAPED_UNICODE)) ?>)" @submit="submit($event)"
      @keydown.enter="if ($event.target.tagName !== 'TEXTAREA' && step < steps.length) { $event.preventDefault(); next(); }" class="grid gap-5 xl:grid-cols-[1fr_340px]">
  <?= csrf_field() ?>
  <input type="hidden" name="estudiante_id" :value="f.estudiante_id">
  <input type="hidden" name="tipo" :value="tipo">
  <input type="hidden" name="convertir" :value="convertir ? '1' : ''">
  <input type="hidden" name="descuento_matricula" x-ref="descMat" :value="f.descuento_matricula">
  <input type="hidden" name="descuento_mensualidad" x-ref="descMes" :value="f.descuento_mensualidad">

  <div class="min-w-0">
    <!-- Tipo de registro -->
    <div class="mb-4 grid gap-2 sm:grid-cols-2" x-show="!existente && !convertir">
      <?php foreach (['matricula' => ['Matrícula', 'Se matricula y se generan sus cuotas', 'user-plus'], 'prospecto' => ['Prospecto', 'Solo interesado: guardar para darle seguimiento', 'sparkles']] as $k => [$l, $d, $ic]): ?>
      <button type="button" @click="setTipo('<?= $k ?>')" class="flex items-center gap-3 rounded-2xl border-2 bg-white p-3.5 text-left transition" :class="tipo === '<?= $k ?>' ? 'border-brand-600 shadow-soft' : 'border-slate-200 hover:border-brand-200'">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl transition" :class="tipo === '<?= $k ?>' ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500'"><?= icon($ic, 'size-5') ?></span>
        <span><span class="block font-semibold text-slate-900"><?= $l ?></span><span class="block text-xs text-slate-500"><?= $d ?></span></span>
      </button>
      <?php endforeach; ?>
    </div>

    <!-- Pasos -->
    <ol class="card mb-5 flex items-center gap-2 overflow-x-auto px-4 py-3 sm:px-5">
      <template x-for="(s, i) in steps" :key="i">
        <li class="flex shrink-0 items-center gap-2" :class="i < steps.length - 1 && 'flex-1'">
          <button type="button" class="flex items-center gap-2 disabled:cursor-default" @click="go(i + 1)" :disabled="!canGo(i + 1)">
            <span class="step-dot" :class="i + 1 < step ? 'border-brand-600 bg-brand-600 text-white' : (i + 1 === step ? 'border-gold-500 bg-gold-500 text-slate-900 shadow-[0_0_0_4px] shadow-gold-500/20' : 'border-slate-200 bg-white text-slate-400')">
              <template x-if="i + 1 < step"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg></template>
              <span x-show="i + 1 >= step" x-text="i + 1"></span>
            </span>
            <span class="hidden text-[13px] font-medium sm:inline" :class="i + 1 === step ? 'text-slate-900' : 'text-slate-500'" x-text="s"></span>
          </button>
          <span x-show="i < steps.length - 1" class="h-0.5 min-w-4 flex-1 rounded-full" :class="i + 1 < step ? 'bg-brand-500' : 'bg-slate-200'"></span>
        </li>
      </template>
    </ol>

    <!-- Prospecto que pasa a matrícula -->
    <template x-if="convertir">
      <div class="mb-5 flex items-start gap-3 rounded-2xl border border-gold-300 bg-gold-50/70 p-4">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gold-500 text-slate-900"><?= icon('sparkles', 'size-5') ?></span>
        <div class="min-w-0 flex-1"><p class="text-xs font-medium text-gold-800">Matricular prospecto · sus datos ya vienen cargados, revíselos y complete lo que falte</p>
          <p class="font-semibold text-slate-900" x-text="convertir.nombre"></p>
          <p class="text-[13px] text-slate-600" x-show="convertir.condicion || convertir.curso_texto" x-text="[convertir.condicion ? 'Condición: ' + convertir.condicion : '', convertir.curso_texto ? 'Buscaba: ' + convertir.curso_texto : ''].filter(Boolean).join(' · ')"></p>
          <p class="mt-1 text-[13px] italic text-slate-500" x-show="convertir.comentario" x-text="'Último comentario: “' + convertir.comentario + '”'"></p></div>
      </div>
    </template>
    <!-- Estudiante existente -->
    <template x-if="existente">
      <div class="mb-5 flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4">
        <span class="flex size-10 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white"><?= icon('users', 'size-5') ?></span>
        <div class="flex-1"><p class="text-xs text-brand-700">Nueva matrícula para un estudiante registrado</p><p class="font-semibold text-slate-900" x-text="existente.nombre + ' · ' + (existente.cedula || '')"></p></div>
        <?php if (!$est): ?><button type="button" class="btn sm" @click="quitarExistente()">Cambiar</button><?php endif; ?>
      </div>
    </template>
    <div x-show="existente && !existente.cedula" x-cloak class="card mb-5 border-gold-300 bg-gold-50/60">
      <label class="field mb-0 max-w-sm">Este prospecto no tiene cédula. Para matricularlo indíquela: *
        <input name="cedula_existente" x-model="f.cedula_existente" placeholder="1-1234-5678" <?= $cls('cedula_existente') ?>><?= $err('cedula_existente') ?></label>
    </div>

    <!-- Paso 1 -->
    <section class="card" data-step="est" x-show="key === 'est'" x-transition.opacity.duration.200ms>
      <h2 class="text-base"><?= icon('id', 'size-5 text-brand-600') ?><span x-text="tipo === 'prospecto' ? '¿Quién está interesado?' : '¿Quién se matricula?'"></span></h2>
      <p class="hint -mt-1" x-text="tipo === 'prospecto' ? 'La cédula es opcional para prospectos; si la tiene, el sistema revisa que no esté registrada.' : 'Empiece por la cédula: si la persona ya existe, el sistema la encuentra.'"></p>
      <div class="form">
        <div class="row">
          <label><span>Cédula <span x-text="tipo === 'prospecto' ? '(opcional)' : '*'"></span></span><div class="relative"><input name="cedula" x-model="f.cedula" @blur="checkCedula()" @input.debounce.500ms="checkCedula()" inputmode="numeric" autocomplete="off" placeholder="1-1234-5678" <?= $cls('cedula') ?>>
            <span x-show="checking" class="absolute inset-y-0 right-3 flex items-center"><span class="size-4 animate-spin rounded-full border-2 border-slate-200 border-t-brand-500"></span></span></div><?= $err('cedula') ?></label>
          <label class="w2">Nombre completo *<input name="nombre" x-model="f.nombre" autocomplete="off" placeholder="Nombre y apellidos" <?= $cls('nombre') ?>><?= $err('nombre') ?></label>
        </div>
        <div x-show="dup" x-cloak x-transition class="mb-4 flex flex-col gap-3 rounded-2xl border border-gold-300 bg-gold-50 p-4 sm:flex-row sm:items-center">
          <span class="text-gold-700"><?= icon('info', 'size-5') ?></span>
          <p class="flex-1 text-sm text-slate-700">Ya existe <strong x-text="dup?.nombre"></strong> con esta cédula.</p>
          <div class="flex gap-2"><a class="btn sm" :href="dup?.url" target="_blank" data-turbo="false">Ver ficha</a><button type="button" class="btn sm accent" @click="usarExistente()">Matricular a este estudiante</button></div>
        </div>
        <div class="row">
          <label class="max-w-xs">Fecha de nacimiento<input type="date" name="fecha_nacimiento" x-model="f.fecha_nacimiento" max="<?= date('Y-m-d') ?>" <?= $cls('fecha_nacimiento') ?>>
            <span class="text-xs font-normal text-slate-500" x-show="edad !== null" x-text="edad + ' años · le avisaremos en su cumpleaños 🎂'"></span><?= $err('fecha_nacimiento') ?></label>
        </div>
      </div>
    </section>

    <!-- Paso 2 -->
    <section class="card" data-step="contacto" x-show="key === 'contacto'" x-cloak x-transition.opacity.duration.200ms>
      <h2 class="text-base"><?= icon('phone', 'size-5 text-brand-600') ?>Contacto y dirección</h2>
      <div class="form">
        <div class="row">
          <label><span>Teléfono 1 <span x-text="tipo === 'prospecto' ? '' : '*'"></span></span><input name="telefono1" x-model="f.telefono1" inputmode="tel" placeholder="8888-8888" <?= $cls('telefono1') ?>><?= $err('telefono1') ?></label>
          <label>Teléfono 2<input name="telefono2" x-model="f.telefono2" inputmode="tel"></label>
          <label class="w2">Correo electrónico<input type="email" name="email" x-model="f.email" placeholder="para recordatorios de pago" <?= $cls('email') ?>><?= $err('email') ?></label>
        </div>
        <div class="row">
          <label>Provincia<select name="provincia" x-model="f.provincia" @change="f.canton = ''"><option value="">Seleccione…</option><?php foreach (provincias() as $p): ?><option><?= e($p) ?></option><?php endforeach; ?></select></label>
          <label>Cantón<input name="canton" x-model="f.canton" list="lista-cantones" autocomplete="off" :placeholder="f.provincia ? 'Escriba o elija…' : 'Elija la provincia'">
            <datalist id="lista-cantones"><template x-for="c in cantonesProvincia" :key="c"><option :value="c"></option></template></datalist></label>
          <label>Distrito<input name="distrito" x-model="f.distrito"></label>
        </div>
        <label>Dirección exacta<textarea name="direccion" x-model="f.direccion" rows="2" placeholder="Ej.: 200 m norte de la iglesia, casa verde"></textarea></label>
      </div>
    </section>

    <!-- Paso 3 -->
    <section class="card" data-step="curso" x-show="key === 'curso'" x-cloak x-transition.opacity.duration.200ms>
      <h2 class="text-base"><?= icon('book', 'size-5 text-brand-600') ?>Curso, modalidad y montos</h2>
      <input type="hidden" name="curso_id" :value="f.curso_id"><input type="hidden" name="modalidad" :value="f.modalidad"><input type="hidden" name="sede_id" :value="f.sede_id"><input type="hidden" name="condicion" :value="f.condicion">
      <p class="mb-2 text-[13px] font-medium text-slate-700">Curso técnico *</p>
      <div class="mb-1 grid gap-2 sm:grid-cols-2">
        <template x-for="c in cursos" :key="c.id">
          <button type="button" @click="f.curso_id = String(c.id); pickCurso(); errors.curso_id = ''" class="flex items-start gap-3 rounded-2xl border-2 p-3 text-left transition"
                  :class="String(f.curso_id) === String(c.id) ? 'border-brand-600 bg-brand-50/60' : 'border-slate-200 hover:border-brand-200'">
            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full border-2" :class="String(f.curso_id) === String(c.id) ? 'border-brand-600 bg-brand-600' : 'border-slate-300'"><span class="size-2 rounded-full bg-white" x-show="String(f.curso_id) === String(c.id)"></span></span>
            <span class="min-w-0"><span class="block font-medium text-slate-900" x-text="c.nombre"></span>
              <span class="block text-xs text-slate-500" x-text="(c.duracion_meses ? c.duracion_meses + ' meses' : '') + (c.mensualidad_base ? ' · ' + money(c.mensualidad_base) + '/mes' : '')"></span></span>
          </button>
        </template>
      </div>
      <?php if (!$cursos): ?><p class="alert err">No hay cursos activos. <?php if (can('catalogos.admin')): ?><a href="<?= url('catalogos') ?>">Agregue cursos aquí</a>.<?php endif; ?></p><?php endif; ?>
      <?= str_replace('text-xs', 'mb-2 text-xs', $err('curso_id')) ?>
      <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div><p class="mb-2 text-[13px] font-medium text-slate-700">Modalidad *</p>
          <div class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
            <?php foreach (modalidades() as $k => $l): ?><button type="button" class="rounded-xl px-2 py-2 text-[13px] font-medium leading-tight transition" :class="f.modalidad === '<?= $k ?>' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-700'" @click="f.modalidad = '<?= $k ?>'"><?= $l ?></button><?php endforeach; ?>
          </div></div>
        <div><p class="mb-2 text-[13px] font-medium text-slate-700">Sede *</p>
          <select x-model="f.sede_id" <?= $cls('sede_id') ?>><option value="">Seleccione…</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?></select><?= $err('sede_id') ?></div>
      </div>
      <p class="mb-2 mt-4 text-[13px] font-medium text-slate-700">Condición *</p>
      <div class="mb-4 flex flex-wrap gap-1.5"><?php foreach (condiciones_matricula() as $cn): ?><button type="button" class="rounded-full border px-3 py-1.5 text-xs font-medium transition" :class="f.condicion === <?= e(json_encode($cn)) ?> ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300'" @click="f.condicion = <?= e(json_encode($cn)) ?>"><?= e($cn) ?></button><?php endforeach; ?></div>
      <p class="mb-2 text-[13px] font-medium text-slate-700">Programa de referidos</p>
      <input type="hidden" name="referido" :value="f.referido">
      <div class="flex flex-wrap items-start gap-2">
        <div class="grid w-56 grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
          <?php foreach (['0' => 'No', '1' => 'Sí, lo refirieron'] as $k => $l): ?><button type="button" class="rounded-xl py-2 text-[13px] font-medium transition" :class="f.referido === '<?= $k ?>' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500'" @click="f.referido = '<?= $k ?>'; errors.referido_por = ''"><?= $l ?></button><?php endforeach; ?>
        </div>
        <label class="field mb-0 min-w-56 flex-1" x-show="f.referido === '1'" x-cloak>
          <input name="referido_por" x-model="f.referido_por" list="referentes" placeholder="Nombre del estudiante o persona que lo refirió" <?= $cls('referido_por') ?>>
          <datalist id="referentes"><template x-for="n in referentes" :key="n"><option :value="n"></option></template></datalist><?= $err('referido_por') ?></label>
      </div>
      <div class="mt-5 grid gap-4 sm:grid-cols-2">
        <?php foreach ([['Matrícula', 'monto_matricula', 'descuento_matricula', 'descMatPct', 'netoMat'], ['Mensualidad', 'mensualidad', 'descuento_mensualidad', 'descMesPct', 'netoMes']] as [$lbl, $campo, $desc, $pct, $neto]): ?>
        <div class="rounded-2xl border border-slate-200 p-4">
          <p class="mb-3 text-[13px] font-semibold text-slate-800"><?= $lbl ?></p>
          <label class="field">Monto<div class="relative"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= e(setting('moneda', '₡')) ?></span><input name="<?= $campo ?>" x-model="f.<?= $campo ?>" inputmode="decimal" class="pl-7 tabular-nums" placeholder="0"></div></label>
          <label class="field mb-1">Descuento
            <div class="flex gap-2"><input x-model="f.<?= $desc ?>" inputmode="decimal" class="tabular-nums" placeholder="0" <?= $cls($desc) ?>>
              <div class="flex shrink-0 rounded-xl bg-slate-100 p-0.5"><button type="button" class="rounded-lg px-2.5 text-xs font-semibold" :class="!<?= $pct ?> ? 'bg-white shadow-sm text-brand-700' : 'text-slate-500'" @click="<?= $pct ?> = false"><?= e(setting('moneda', '₡')) ?></button><button type="button" class="rounded-lg px-2.5 text-xs font-semibold" :class="<?= $pct ?> ? 'bg-white shadow-sm text-brand-700' : 'text-slate-500'" @click="<?= $pct ?> = true">%</button></div></div><?= $err($desc) ?></label>
          <p class="mt-2 flex justify-between border-t border-dashed border-slate-200 pt-2 text-sm"><span class="text-slate-500">A pagar</span><strong class="tabular-nums text-brand-700" x-text="money(<?= $neto ?>)"></strong></p>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Paso 4 -->
    <section class="card" data-step="pagos" x-show="key === 'pagos'" x-cloak x-transition.opacity.duration.200ms>
      <h2 class="text-base"><?= icon('calendar', 'size-5 text-brand-600') ?>Plan de pagos</h2>
      <input type="hidden" name="admision_id" :value="f.admision_id">
      <p class="mb-2 text-[13px] font-medium text-slate-700">Admisión</p>
      <div class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
        <button type="button" @click="f.admision_id = ''" class="rounded-2xl border-2 p-3 text-left transition" :class="!f.admision_id ? 'border-brand-600 bg-brand-50/60' : 'border-slate-200 hover:border-brand-200'">
          <span class="block font-medium text-slate-900">Sin admisión</span><span class="block text-xs text-slate-500" x-text="frecuenciaGeneral === 'cada4' ? 'Cobro cada 4 semanas desde la fecha que elija' : (diaGeneral ? 'Cobro general: día ' + diaGeneral + ' de cada mes' : 'Fecha de cobro manual')"></span></button>
        <template x-for="a in admisionesCurso" :key="a.id">
          <button type="button" @click="f.admision_id = String(a.id)" class="rounded-2xl border-2 p-3 text-left transition" :class="String(f.admision_id) === String(a.id) ? 'border-brand-600 bg-brand-50/60' : 'border-slate-200 hover:border-brand-200'">
            <span class="block font-medium text-slate-900" x-text="a.nombre"></span><span class="block text-xs text-slate-500" x-text="'Inicia ' + fmtDate(a.fecha_inicio) + ' · ' + admisionCobro(a)"></span></button>
        </template>
      </div>
      <input type="hidden" name="frecuencia" :value="f.frecuencia">
      <div class="mb-4 flex flex-wrap items-center gap-2 text-[13px]" x-show="!admision">
        <span class="font-medium text-slate-700">Frecuencia de cobro:</span>
        <?php foreach (frecuencias() as $k => $l): ?><button type="button" class="rounded-full border px-3 py-1.5 text-xs transition" :class="f.frecuencia === '<?= $k ?>' ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300'" @click="f.frecuencia = '<?= $k ?>'"><?= e($l) ?></button><?php endforeach; ?>
      </div>
      <div class="form"><div class="row">
        <label>Fecha de matrícula *<input type="date" name="fecha_matricula" x-model="f.fecha_matricula" <?= $cls('fecha_matricula') ?>><?= $err('fecha_matricula') ?></label>
        <label><span x-text="cada4 && !admision ? 'Primer cobro (luego cada 4 semanas) *' : 'Vence la 1.ª mensualidad *'"></span><input type="date" name="primer_vencimiento" x-model="f.primer_vencimiento" @input="pvManual = true" <?= $cls('primer_vencimiento') ?>>
          <span class="text-xs font-normal text-slate-500" x-show="autoCalc && !pvManual" x-text="calcTexto"></span>
          <button type="button" class="text-left text-xs font-normal text-brand-600" x-show="pvManual && autoCalc" x-cloak @click="pvManual = false; recalcVencimiento()">Volver a la fecha calculada</button><?= $err('primer_vencimiento') ?></label>
        <label>Cantidad de mensualidades<div class="flex items-center gap-2"><button type="button" class="btn px-3" @click="f.cantidad_cuotas = String(Math.max(0, nCuotas - 1))">−</button><input name="cantidad_cuotas" x-model="f.cantidad_cuotas" inputmode="numeric" class="text-center tabular-nums"><button type="button" class="btn px-3" @click="f.cantidad_cuotas = String(Math.min(120, nCuotas + 1))">+</button></div></label>
      </div></div>
      <div class="mb-3 flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 px-4 py-3">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-gold-50 text-gold-700"><?= icon('id', 'size-4') ?></span>
        <span class="min-w-40 flex-1"><span class="block text-sm font-medium text-slate-900">Pago de certificados</span><span class="block text-xs text-slate-500">Se cobra al final, con la última mensualidad. Ponga 0 si no aplica.</span></span>
        <div class="relative w-36"><span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= e(setting('moneda', '₡')) ?></span><input name="monto_certificado" x-model="f.monto_certificado" inputmode="decimal" class="pl-7 text-right tabular-nums"></div>
      </div>
      <div class="mb-3 flex flex-wrap items-center gap-x-6 gap-y-1 rounded-2xl bg-brand-50 px-4 py-3 text-sm text-brand-800">
        <span>Paga <strong x-text="cobroTexto"></strong></span>
        <span>Última cuota: <strong x-text="ultimaCuota ? fmtDate(ultimaCuota) : '—'"></strong></span>
        <span class="ml-auto">Total del curso: <strong class="tabular-nums" x-text="money(totalCurso)"></strong></span>
      </div>
      <div class="grid max-h-80 grid-cols-2 gap-2 overflow-y-auto pr-1 sm:grid-cols-3 lg:grid-cols-4">
        <template x-for="c in plan" :key="c.n">
          <div class="rounded-xl border px-3 py-2" :class="c.n === 0 || c.n === 999 ? 'border-gold-300 bg-gold-50' : 'border-slate-200'">
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-500" x-text="c.n === 0 ? 'Matrícula' : (c.n === 999 ? 'Certificados' : 'Cuota ' + c.n)"></p>
            <p class="text-sm font-semibold tabular-nums" x-text="money(c.monto)"></p>
            <p class="text-xs text-slate-500" x-text="fmtDate(c.fecha)"></p>
          </div>
        </template>
      </div>
      <label class="mt-4 flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 p-3.5 transition hover:border-gold-300" :class="f.rifa === '1' && 'border-gold-400 bg-gold-50/60'">
        <input type="hidden" name="rifa" :value="f.rifa">
        <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition" :class="f.rifa === '1' ? 'bg-gold-500' : 'bg-slate-300'" @click.prevent="f.rifa = f.rifa === '1' ? '0' : '1'"><span class="inline-block size-5 rounded-full bg-white shadow transition" :class="f.rifa === '1' ? 'translate-x-5.5' : 'translate-x-0.5'"></span></span>
        <span class="flex-1" @click.prevent="f.rifa = f.rifa === '1' ? '0' : '1'"><span class="block text-sm font-medium text-slate-900">🎟 Participa en la rifa</span><span class="block text-xs text-slate-500">Solo para matriculados. Se puede filtrar y exportar desde Estudiantes.</span></span>
      </label>

      <?php if (can('pagos.registrar')): ?>
      <!-- Pago al matricular -->
      <div class="mt-4 rounded-2xl border-2 transition" :class="pago.on ? 'border-brand-600' : 'border-dashed border-slate-200'">
        <button type="button" class="flex w-full items-center gap-3 p-3.5 text-left" @click="pago.on = !pago.on; if (pago.on && !Object.keys(pago.items).length && plan.length) togglePagoItem(plan[0])">
          <span class="flex size-10 shrink-0 items-center justify-center rounded-xl transition" :class="pago.on ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-500'"><?= icon('receipt', 'size-5') ?></span>
          <span class="flex-1"><span class="block text-sm font-medium text-slate-900">¿Paga algo ahora?</span><span class="block text-xs text-slate-500">Registre el pago y suba el comprobante en el mismo paso</span></span>
          <span class="text-sm font-semibold tabular-nums text-brand-700" x-show="pago.on" x-text="money(pagoTotal)"></span>
        </button>
        <input type="hidden" name="pago_inicial" :value="pago.on ? '1' : ''">
        <div x-show="pago.on" x-collapse class="border-t border-slate-100 p-4">
          <p class="mb-2 text-[13px] font-medium text-slate-700">¿Qué está pagando?</p>
          <div class="mb-3 grid gap-2 sm:grid-cols-2">
            <template x-for="c in plan.slice(0, 4)" :key="'p' + c.n">
              <div class="flex items-center gap-3 rounded-xl border p-2.5 transition" :class="pago.items[c.n] !== undefined ? 'border-brand-600 bg-brand-50/60' : 'border-slate-200'">
                <button type="button" class="flex flex-1 items-center gap-2 text-left" @click="togglePagoItem(c)">
                  <span class="flex size-5 shrink-0 items-center justify-center rounded-md border-2" :class="pago.items[c.n] !== undefined ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-300'"><svg x-show="pago.items[c.n] !== undefined" class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5"><path d="M20 6 9 17l-5-5"/></svg></span>
                  <span><span class="block text-sm font-medium" x-text="c.n === 0 ? 'Matrícula' : (c.n === 999 ? 'Certificados' : 'Cuota ' + c.n)"></span><span class="block text-xs text-slate-500" x-text="money(c.monto) + ' · vence ' + fmtDate(c.fecha)"></span></span>
                </button>
                <div class="relative w-28" x-show="pago.items[c.n] !== undefined"><span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-xs text-slate-400"><?= e(setting('moneda', '₡')) ?></span>
                  <input x-model="pago.items[c.n]" :name="'pago_monto[' + c.n + ']'" :disabled="pago.items[c.n] === undefined" inputmode="decimal" class="py-1.5 pl-6 text-right text-sm tabular-nums" title="Monto que paga (puede ser un abono)"></div>
              </div>
            </template>
          </div>
          <?= str_replace('text-xs', 'mb-2 text-xs', $err('pago_items')) ?>
          <div class="form"><div class="row">
            <label>Método de pago *<select name="pago_metodo" x-model="pago.metodo" <?= $cls('pago_metodo') ?>><option value="">Seleccione…</option><?php foreach (metodos_pago() as $mp): ?><option><?= e($mp) ?></option><?php endforeach; ?></select><?= $err('pago_metodo') ?></label>
            <label>Referencia<input name="pago_referencia" x-model="pago.referencia" placeholder="N.º de comprobante o SINPE"></label>
          </div>
          <label><span>Comprobante <span x-text="comprobanteObligatorio && pago.metodo !== 'Efectivo' ? '*' : '(opcional)'"></span></span>
            <input type="file" name="pago_comprobante" accept="image/*,.pdf,.heic" @change="pago.archivo = $event.target.files[0]?.name || ''; errors.pago_comprobante = ''" class="file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-brand-700" <?= $cls('pago_comprobante') ?>>
            <span class="text-xs font-normal text-slate-500">Foto o PDF, máximo 8 MB.</span><?= $err('pago_comprobante') ?></label></div>
        </div>
      </div>
      <?php endif; ?>
      <label class="field mt-4">Observaciones<textarea name="observaciones" x-model="f.observaciones" rows="2" placeholder="Ej.: beca parcial, acuerdo especial…"></textarea></label>
    </section>

    <!-- Paso interés (prospecto) -->
    <section class="card" data-step="interes" x-show="key === 'interes'" x-cloak x-transition.opacity.duration.200ms>
      <h2 class="text-base"><?= icon('sparkles', 'size-5 text-brand-600') ?>¿Qué le interesa?</h2>
      <p class="hint -mt-1">Todo es opcional. Sirve para filtrar prospectos y saber a quién llamar cuando abra una admisión.</p>
      <div class="form">
        <div class="row">
          <label class="w2">Curso o técnico de interés<select name="curso_interes_id" x-model="f.curso_interes_id"><option value="">Aún no sabe</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?><option value="otro">Otro curso (no lo ofrecemos todavía)…</option></select>
            <input name="curso_interes_texto" x-model="f.curso_interes_texto" x-show="f.curso_interes_id === 'otro'" x-cloak placeholder="Escriba el curso o técnico que busca" class="mt-1.5"><?= $err('curso_interes_texto') ?></label>
          <label>Modalidad<select name="modalidad_interes" x-model="f.modalidad_interes"><option value="">Cualquiera</option><?php foreach (modalidades() as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></label>
          <label>Sede<select name="sede_interes_id" x-model="f.sede_interes_id"><option value="">Cualquiera</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
        </div>
        <p class="mb-2 text-[13px] font-medium text-slate-700">¿Cómo nos conoció?</p>
        <input type="hidden" name="origen" :value="f.origen">
        <div class="mb-4 flex flex-wrap gap-1.5"><?php foreach (origenes() as $o): ?><button type="button" class="rounded-full border px-3 py-1.5 text-xs transition" :class="f.origen === <?= e(json_encode($o)) ?> ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300'" @click="f.origen = f.origen === <?= e(json_encode($o)) ?> ? '' : <?= e(json_encode($o)) ?>"><?= e($o) ?></button><?php endforeach; ?></div>
        <div class="row">
          <label>Condición<select name="prospecto_condicion" x-model="f.prospecto_condicion"><option value="">Sin definir</option><?php foreach (condiciones_prospecto() as $cn): ?><option><?= e($cn) ?></option><?php endforeach; ?></select></label>
          <label>Estado<select name="prospecto_estado" x-model="f.prospecto_estado"><?php foreach (prospecto_estados() as $k => [$l]) if ($k !== 'matriculado'): ?><option value="<?= $k ?>"><?= $l ?></option><?php endif; ?></select></label>
          <label>Fecha de próximo seguimiento<input type="date" name="proximo_contacto" x-model="f.proximo_contacto" min="<?= date('Y-m-d') ?>">
            <span class="flex gap-1.5 text-xs font-normal"><?php foreach (['Mañana' => '+1 day', 'En 3 días' => '+3 day', 'En 1 semana' => '+7 day'] as $l => $d): ?><button type="button" class="text-brand-600" @click="f.proximo_contacto = '<?= date('Y-m-d', strtotime($d)) ?>'"><?= $l ?></button><?php endforeach; ?></span></label>
        </div>
      </div>
    </section>

    <!-- Paso 5 -->
    <section class="card" data-step="confirmar" x-show="key === 'confirmar'" x-cloak x-transition.opacity.duration.200ms>
      <h2 class="text-base"><?= icon('check', 'size-5 text-brand-600') ?>Revisar y confirmar</h2>
      <div class="grid gap-3 sm:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 p-4"><div class="mb-2 flex justify-between"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Estudiante</p><button type="button" class="text-xs font-medium text-brand-600" @click="goKey('est')" x-show="!existente">Editar</button></div>
          <p class="font-semibold" x-text="existente ? existente.nombre : f.nombre"></p><p class="text-[13px] text-slate-500" x-text="existente ? existente.cedula : f.cedula"></p>
          <p class="mt-1 text-[13px] text-slate-500" x-show="!existente" x-text="[f.telefono1, f.email].filter(Boolean).join(' · ')"></p>
          <p class="text-[13px] text-slate-500" x-show="!existente" x-text="[f.provincia, f.canton, f.distrito].filter(Boolean).join(', ')"></p></div>
        <div class="rounded-2xl border border-slate-200 p-4"><div class="mb-2 flex justify-between"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Curso</p><button type="button" class="text-xs font-medium text-brand-600" @click="goKey(tipo === 'prospecto' ? 'interes' : 'curso')">Editar</button></div>
          <template x-if="tipo !== 'prospecto'"><div><p class="font-semibold" x-text="curso?.nombre || '—'"></p><p class="text-[13px] capitalize text-slate-500" x-text="(modalidades[f.modalidad] || f.modalidad) + ' · ' + sedeNombre + (admision ? ' · ' + admision.nombre : '')"></p></div></template>
          <template x-if="tipo === 'prospecto'"><div><p class="font-semibold" x-text="f.curso_interes_id === 'otro' ? (f.curso_interes_texto || 'Otro curso') + ' (no disponible)' : (cursos.find(c => String(c.id) === String(f.curso_interes_id))?.nombre || 'Aún no define curso')"></p><p class="text-[13px] text-slate-500" x-text="[modalidades[f.modalidad_interes], f.origen ? 'vía ' + f.origen : '', f.proximo_contacto ? 'seguimiento el ' + fmtDate(f.proximo_contacto) : ''].filter(Boolean).join(' · ')"></p></div></template></div>
        <div class="rounded-2xl border border-slate-200 p-4 sm:col-span-2" x-show="tipo !== 'prospecto'"><div class="mb-2 flex justify-between"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pagos</p><button type="button" class="text-xs font-medium text-brand-600" @click="goKey('pagos')">Editar</button></div>
          <div class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            <div><p class="text-xs text-slate-500">Matrícula</p><p class="font-semibold tabular-nums" x-text="money(netoMat)"></p></div>
            <div><p class="text-xs text-slate-500">Mensualidad</p><p class="font-semibold tabular-nums" x-text="money(netoMes)"></p></div>
            <div><p class="text-xs text-slate-500">Cuotas</p><p class="font-semibold" x-text="nCuotas + ' · ' + cobroTexto"></p></div>
            <div><p class="text-xs text-slate-500">Total del curso</p><p class="font-semibold tabular-nums text-brand-700" x-text="money(totalCurso)"></p></div>
          </div>
          <div class="mt-3 flex flex-wrap gap-2 text-xs">
            <span class="badge" x-text="'Condición: ' + f.condicion"></span>
            <span class="badge amber" x-show="f.rifa === '1'">🎟 Participa en la rifa</span>
            <span class="badge" x-show="f.referido === '1' && f.referido_por" x-text="'Referido por ' + f.referido_por"></span>
            <span class="badge green" x-show="pago.on && pagoTotal > 0" x-text="'Paga ahora ' + money(pagoTotal) + ' por ' + (pago.metodo || '—') + (pago.archivo ? ' · comprobante adjunto' : '')"></span>
          </div></div>
      </div>
      <div class="mt-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
        <p class="mb-2 text-[13px] font-medium text-slate-700" x-text="tipo === 'prospecto' ? 'Comentario (opcional)' : 'Anotar gestión (opcional)'"></p>
        <div class="mb-2 flex flex-wrap gap-1.5"><?php foreach (canales_gestion() as $c): ?><button type="button" class="rounded-full border px-2.5 py-1 text-xs transition" :class="f.gestion_canal === <?= e(json_encode($c)) ?> ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600'" @click="f.gestion_canal = <?= e(json_encode($c)) ?>"><?= e($c) ?></button><?php endforeach; ?></div>
        <input type="hidden" name="gestion_canal" :value="f.gestion_canal">
        <textarea name="gestion_nota" x-model="f.gestion_nota" rows="2" placeholder="¿Qué se habló con el estudiante? Se guarda con su usuario, fecha y hora."></textarea>
      </div>
    </section>

    <!-- Navegación -->
    <div class="mt-5 flex items-center gap-2">
      <button type="button" class="btn" @click="prev()" x-show="step > primerPaso"><?= icon('chevron-left', 'size-4') ?>Atrás</button>
      <a class="btn ghost" href="<?= url($est ? 'estudiantes/' . $est['id'] : 'estudiantes') ?>">Cancelar</a>
      <span class="ml-auto text-xs text-slate-400" x-text="'Paso ' + step + ' de ' + steps.length"></span>
      <button type="button" class="btn primary lg" @click="next()" x-show="step < steps.length">Continuar<?= icon('chevron-right', 'size-4') ?></button>
      <button type="submit" class="btn primary lg" x-show="step === steps.length" x-cloak :disabled="sending"><span x-show="sending" class="size-4 animate-spin rounded-full border-2 border-slate-900/20 border-t-slate-900"></span><?= icon('check', 'size-4') ?><span x-text="tipo === 'prospecto' ? 'Guardar prospecto' : 'Confirmar matrícula'"></span></button>
    </div>
  </div>

  <!-- Resumen lateral -->
  <aside class="hidden xl:block">
    <div class="card sticky top-24 space-y-4">
      <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Resumen</p>
      <div class="flex items-center gap-3"><span class="flex size-10 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700" x-text="((existente ? existente.nombre : f.nombre) || '?').trim().split(/\s+/).slice(0,2).map(w => w[0] || '').join('').toUpperCase()"></span>
        <div class="min-w-0"><p class="truncate font-semibold" x-text="(existente ? existente.nombre : f.nombre) || (tipo === 'prospecto' ? 'Nuevo prospecto' : 'Nuevo estudiante')"></p><p class="text-xs text-slate-500" x-text="(existente ? existente.cedula : f.cedula) || 'Sin cédula'"></p></div></div>
      <div class="space-y-2 border-t border-slate-100 pt-4 text-[13px]" x-show="tipo !== 'prospecto'">
        <p class="flex justify-between gap-2"><span class="text-slate-500">Curso</span><span class="text-right font-medium" x-text="curso?.nombre || '—'"></span></p>
        <p class="flex justify-between"><span class="text-slate-500">Modalidad</span><span class="font-medium" x-text="modalidades[f.modalidad] || f.modalidad"></span></p>
        <p class="flex justify-between"><span class="text-slate-500">Condición</span><span class="font-medium" x-text="f.condicion"></span></p>
        <p class="flex justify-between"><span class="text-slate-500">Matrícula</span><span class="font-medium tabular-nums" x-text="money(netoMat)"></span></p>
        <p class="flex justify-between"><span class="text-slate-500">Mensualidad</span><span class="font-medium tabular-nums" x-text="money(netoMes) + ' × ' + nCuotas"></span></p>
        <p class="flex justify-between" x-show="netoCert > 0"><span class="text-slate-500">Certificados</span><span class="font-medium tabular-nums" x-text="money(netoCert)"></span></p>
        <p class="flex justify-between"><span class="text-slate-500">Cobro</span><span class="font-medium" x-text="cobroTexto"></span></p>
        <p class="flex justify-between gap-2" x-show="admision"><span class="text-slate-500">Admisión</span><span class="text-right font-medium" x-text="admision?.nombre"></span></p>
      </div>
      <div class="rounded-2xl bg-brand-600 p-4 text-white" x-show="tipo !== 'prospecto'"><p class="text-xs text-brand-100">Total del curso</p><p class="text-2xl font-semibold tabular-nums" x-text="money(totalCurso)"></p>
        <p class="mt-2 flex justify-between border-t border-white/15 pt-2 text-sm" x-show="pago.on && pagoTotal > 0"><span class="text-brand-100">Paga ahora</span><strong class="tabular-nums" x-text="money(pagoTotal)"></strong></p>
        <p class="mt-1 text-xs text-gold-300" x-show="f.rifa === '1'">🎟 Participa en la rifa</p></div>
    </div>
  </aside>
  </form>
