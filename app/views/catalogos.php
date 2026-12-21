<?php
$tabs = ['admisiones' => ['Admisiones', 'calendar', count($admisiones)], 'cursos' => ['Cursos técnicos', 'book', count($cursos)], 'sedes' => ['Sedes', 'map-pin', count($sedes)]];
$json = fn($v) => e(json_encode($v, JSON_UNESCAPED_UNICODE));
$frec = frecuencias();
?>
<div x-data="{ tab: <?= $json($tab) ?>, edit: null, tipo: null,
  abrir(tipo, datos) { this.tipo = tipo; this.edit = JSON.parse(JSON.stringify(datos)); this.$nextTick(() => this.$root.querySelector('[data-modal] input:not([type=hidden])')?.focus()); },
  cerrar() { this.edit = null; } }"
  @keydown.escape.window="cerrar()">

  <!-- Pestañas -->
  <div class="mb-5 flex flex-wrap items-center gap-2">
    <div class="flex gap-1 rounded-2xl bg-slate-200/60 p-1">
      <?php foreach ($tabs as $k => [$l, $ic, $n]): ?>
      <button type="button" class="flex items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-medium transition" :class="tab === '<?= $k ?>' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
              @click="tab = '<?= $k ?>'; history.replaceState(null, '', '?tab=<?= $k ?>')"><?= icon($ic, 'size-4') ?><?= $l ?><span class="rounded-full bg-slate-100 px-1.5 text-xs text-slate-500"><?= $n ?></span></button>
      <?php endforeach; ?>
    </div>
    <div class="ml-auto">
      <button type="button" class="btn primary" x-show="tab === 'admisiones'" @click="abrir('admision', { id: '', nombre: '', fecha_inicio: '', frecuencia: 'cada4', dia_cobro: <?= (int)(setting('dia_cobro_general', '1') ?: 1) ?>, curso_id: '', sede_id: '', activo: '1' })"><?= icon('plus', 'size-4') ?>Nueva admisión</button>
      <button type="button" class="btn primary" x-show="tab === 'cursos'" x-cloak @click="abrir('curso', { id: '', nombre: '', duracion_meses: 12, matricula_base: '', mensualidad_base: '', activo: '1' })"><?= icon('plus', 'size-4') ?>Nuevo curso</button>
      <button type="button" class="btn primary" x-show="tab === 'sedes'" x-cloak @click="abrir('sede', { id: '', nombre: '', direccion: '', activo: '1' })"><?= icon('plus', 'size-4') ?>Nueva sede</button>
    </div>
  </div>

  <!-- Admisiones -->
  <section x-show="tab === 'admisiones'">
    <p class="hint mb-4">Una admisión es un grupo que inicia en una fecha. Todos los matriculados en ella pagan juntos: por defecto cada 4 semanas desde la fecha de inicio.</p>
    <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
      <?php foreach ($admisiones as $a): $futura = $a['fecha_inicio'] > date('Y-m-d'); ?>
      <article class="card flex flex-col <?= $a['activo'] ? '' : 'opacity-60' ?>">
        <div class="flex items-start gap-3">
          <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
            <span class="text-[10px] font-semibold uppercase leading-none"><?= e(['ene','feb','mar','abr','may','jun','jul','ago','set','oct','nov','dic'][(int)date('n', strtotime($a['fecha_inicio'])) - 1]) ?></span>
            <span class="text-lg font-bold leading-tight"><?= date('j', strtotime($a['fecha_inicio'])) ?></span></div>
          <div class="min-w-0 flex-1">
            <p class="truncate font-semibold text-slate-900"><?= e($a['nombre']) ?></p>
            <p class="text-[13px] text-slate-500"><?= $futura ? 'Inicia' : 'Inició' ?> el <?= fdate($a['fecha_inicio']) ?> · <?= $a['frecuencia'] === 'cada4' ? 'cobro cada 4 semanas' : 'cobro el día ' . (int)$a['dia_cobro'] ?></p>
            <p class="text-xs text-slate-400"><?= e($a['curso'] ?: 'Todos los cursos') ?> · <?= e($a['sede'] ?: 'Todas las sedes') ?></p>
          </div>
          <span class="badge <?= !$a['activo'] ? 'gray' : ($futura ? 'amber' : 'green') ?>"><?= !$a['activo'] ? 'Cerrada' : ($futura ? 'Próxima' : 'En curso') ?></span>
        </div>
        <div class="mt-4 grid grid-cols-3 gap-2 text-center">
          <div class="rounded-xl bg-slate-50 py-2.5"><p class="text-2xl font-semibold tabular-nums text-brand-700"><?= (int)$a['activas'] ?></p><p class="text-[11px] text-slate-500">Matriculados</p></div>
          <div class="rounded-xl bg-slate-50 py-2.5"><p class="text-2xl font-semibold tabular-nums <?= $a['morosos'] ? 'text-rose-600' : 'text-slate-400' ?>"><?= (int)$a['morosos'] ?></p><p class="text-[11px] text-slate-500">Con atraso</p></div>
          <div class="rounded-xl bg-slate-50 py-2.5"><p class="text-2xl font-semibold tabular-nums text-slate-400"><?= (int)$a['retiradas'] ?></p><p class="text-[11px] text-slate-500">Retirados</p></div>
        </div>
        <div class="mt-4 flex items-center gap-2 border-t border-slate-100 pt-3">
          <a class="btn sm" href="<?= url('estudiantes', ['admision' => $a['id']]) ?>"><?= icon('users', 'size-3.5') ?>Ver estudiantes</a>
          <button type="button" class="btn sm ml-auto" @click="abrir('admision', <?= $json(['id' => $a['id'], 'nombre' => $a['nombre'], 'fecha_inicio' => $a['fecha_inicio'], 'frecuencia' => $a['frecuencia'], 'dia_cobro' => (int)$a['dia_cobro'], 'curso_id' => (string)$a['curso_id'], 'sede_id' => (string)$a['sede_id'], 'activo' => (string)$a['activo']]) ?>)"><?= icon('pencil', 'size-3.5') ?>Editar</button>
        </div>
      </article>
      <?php endforeach; ?>
      <?php if (!$admisiones): ?><div class="card col-span-full py-12 text-center text-slate-500">Todavía no hay admisiones. Cree la primera con <strong>Nueva admisión</strong>.</div><?php endif; ?>
    </div>
  </section>

  <!-- Cursos -->
  <section x-show="tab === 'cursos'" x-cloak>
    <p class="hint mb-4">Los montos base se sugieren al matricular; se pueden cambiar en cada matrícula.</p>
    <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
      <?php foreach ($cursos as $c): ?>
      <article class="card flex flex-col <?= $c['activo'] ? '' : 'opacity-60' ?>">
        <div class="flex items-start gap-3">
          <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-gold-50 text-gold-700"><?= icon('book', 'size-5') ?></span>
          <div class="min-w-0 flex-1"><p class="font-semibold text-slate-900"><?= e($c['nombre']) ?></p><p class="text-[13px] text-slate-500"><?= (int)$c['duracion_meses'] ? (int)$c['duracion_meses'] . ' meses' : 'Duración sin definir' ?></p></div>
          <?php if (!$c['activo']): ?><span class="badge gray">Inactivo</span><?php endif; ?>
        </div>
        <dl class="mt-4 grid grid-cols-2 gap-2 text-sm">
          <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-[11px] text-slate-500">Matrícula</dt><dd class="font-semibold tabular-nums"><?= money((float)$c['matricula_base']) ?></dd></div>
          <div class="rounded-xl bg-slate-50 px-3 py-2"><dt class="text-[11px] text-slate-500">Mensualidad</dt><dd class="font-semibold tabular-nums"><?= money((float)$c['mensualidad_base']) ?></dd></div>
        </dl>
        <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-3 text-xs text-slate-500">
          <a href="<?= url('estudiantes', ['curso' => $c['id'], 'estado' => 'activa']) ?>"><strong class="text-slate-800"><?= (int)$c['activas'] ?></strong> activos</a>
          <a href="<?= url('prospectos', ['curso' => $c['id']]) ?>"><strong class="text-slate-800"><?= (int)$c['interesados'] ?></strong> prospectos</a>
          <button type="button" class="btn sm ml-auto" @click="abrir('curso', <?= $json(['id' => $c['id'], 'nombre' => $c['nombre'], 'duracion_meses' => (int)$c['duracion_meses'], 'matricula_base' => (float)$c['matricula_base'], 'mensualidad_base' => (float)$c['mensualidad_base'], 'activo' => (string)$c['activo']]) ?>)"><?= icon('pencil', 'size-3.5') ?>Editar</button>
        </div>
      </article>
      <?php endforeach; ?>
      <?php if (!$cursos): ?><div class="card col-span-full py-12 text-center text-slate-500">Todavía no hay cursos. Agregue el primero con <strong>Nuevo curso</strong>.</div><?php endif; ?>
    </div>
  </section>

  <!-- Sedes -->
  <section x-show="tab === 'sedes'" x-cloak>
    <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
      <?php foreach ($sedes as $s): ?>
      <article class="card flex items-center gap-3 <?= $s['activo'] ? '' : 'opacity-60' ?>">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><?= icon('map-pin', 'size-5') ?></span>
        <div class="min-w-0 flex-1"><p class="font-semibold text-slate-900"><?= e($s['nombre']) ?> <?php if (!$s['activo']): ?><span class="badge gray">Inactiva</span><?php endif; ?></p>
          <p class="truncate text-[13px] text-slate-500"><?= e($s['direccion'] ?: 'Sin dirección') ?></p>
          <a class="text-xs" href="<?= url('estudiantes', ['sede' => $s['id'], 'estado' => 'activa']) ?>"><?= (int)$s['activas'] ?> estudiantes activos</a></div>
        <button type="button" class="btn sm" @click="abrir('sede', <?= $json(['id' => $s['id'], 'nombre' => $s['nombre'], 'direccion' => (string)$s['direccion'], 'activo' => (string)$s['activo']]) ?>)"><?= icon('pencil', 'size-3.5') ?>Editar</button>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Ventana para crear / editar -->
  <div x-show="edit" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
    <div x-show="edit" x-transition.opacity class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="cerrar()"></div>
    <div x-show="edit" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" data-modal class="relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
      <template x-if="edit">
        <div>
          <div class="mb-5 flex items-center justify-between">
            <h3 class="text-lg font-semibold text-slate-900" x-text="({ admision: ['Nueva admisión', 'Editar admisión'], curso: ['Nuevo curso', 'Editar curso'], sede: ['Nueva sede', 'Editar sede'] })[tipo][edit.id ? 1 : 0]"></h3>
            <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" @click="cerrar()" aria-label="Cerrar"><?= icon('x', 'size-5') ?></button>
          </div>

          <form x-show="tipo === 'admision'" method="post" action="<?= url('catalogos/admision') ?>" class="form">
            <?= csrf_field() ?><input type="hidden" name="id" :value="edit.id">
            <label>Nombre<input name="nombre" x-model="edit.nombre" placeholder="Ej.: Admisión Febrero 2027"></label>
            <label>Fecha de inicio *<input type="date" name="fecha_inicio" x-model="edit.fecha_inicio" :required="tipo === 'admision'"></label>
            <p class="mb-2 text-[13px] font-medium text-slate-700">Cobro de mensualidades</p>
            <input type="hidden" name="frecuencia" :value="edit.frecuencia">
            <div class="mb-3 grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1">
              <?php foreach ($frec as $k => $l): ?><button type="button" class="rounded-xl py-2 text-sm font-medium transition" :class="edit.frecuencia === '<?= $k ?>' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500'" @click="edit.frecuencia = '<?= $k ?>'"><?= e($l) ?></button><?php endforeach; ?>
            </div>
            <p class="hint" x-show="edit.frecuencia === 'cada4'">Se cobra el día de inicio y luego cada 28 días.</p>
            <label x-show="edit.frecuencia === 'mensual'">Día de cobro (1 a 28)<input type="number" min="1" max="28" name="dia_cobro" x-model="edit.dia_cobro"></label>
            <div class="row">
              <label>Curso<select name="curso_id" x-model="edit.curso_id"><option value="">Todos</option><?php foreach ($cursos as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select></label>
              <label>Sede<select name="sede_id" x-model="edit.sede_id"><option value="">Todas</option><?php foreach ($sedes as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['nombre']) ?></option><?php endforeach; ?></select></label>
            </div>
            <label x-show="edit.id">Estado<select name="activo" x-model="edit.activo"><option value="1">Activa (aparece al matricular)</option><option value="0">Cerrada</option></select></label>
            <div class="mt-5 flex justify-end gap-2"><button type="button" class="btn" @click="cerrar()">Cancelar</button><button class="btn primary">Guardar admisión</button></div>
          </form>

          <form x-show="tipo === 'curso'" method="post" action="<?= url('catalogos/curso') ?>" class="form">
            <?= csrf_field() ?><input type="hidden" name="id" :value="edit.id">
            <label>Nombre del curso o técnico *<input name="nombre" x-model="edit.nombre" :required="tipo === 'curso'" placeholder="Ej.: Técnico en Contabilidad"></label>
            <div class="row">
              <label>Duración (meses)<input type="number" min="0" name="duracion_meses" x-model="edit.duracion_meses"></label>
              <label>Matrícula base<input name="matricula_base" x-model="edit.matricula_base" inputmode="decimal" placeholder="0"></label>
              <label>Mensualidad base<input name="mensualidad_base" x-model="edit.mensualidad_base" inputmode="decimal" placeholder="0"></label>
            </div>
            <label x-show="edit.id">Estado<select name="activo" x-model="edit.activo"><option value="1">Activo</option><option value="0">Inactivo (no aparece al matricular)</option></select></label>
            <div class="mt-5 flex justify-end gap-2"><button type="button" class="btn" @click="cerrar()">Cancelar</button><button class="btn primary">Guardar curso</button></div>
          </form>

          <form x-show="tipo === 'sede'" method="post" action="<?= url('catalogos/sede') ?>" class="form">
            <?= csrf_field() ?><input type="hidden" name="id" :value="edit.id">
            <label>Nombre de la sede *<input name="nombre" x-model="edit.nombre" :required="tipo === 'sede'" placeholder="Ej.: Sede Heredia"></label>
            <label>Dirección<input name="direccion" x-model="edit.direccion"></label>
            <label x-show="edit.id">Estado<select name="activo" x-model="edit.activo"><option value="1">Activa</option><option value="0">Inactiva</option></select></label>
            <div class="mt-5 flex justify-end gap-2"><button type="button" class="btn" @click="cerrar()">Cancelar</button><button class="btn primary">Guardar sede</button></div>
          </form>
        </div>
      </template>
    </div>
  </div>
</div>
