<?php require __DIR__ . "/_flash_tpl.php"; ?>
<!-- Avisos -->
<div data-toasts x-data class="pointer-events-none fixed inset-x-0 top-3 z-[60] flex flex-col items-center gap-2 px-3 sm:items-end sm:pr-6">
  <template x-for="t in $store.toasts.items" :key="t.id">
    <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
         class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl border bg-white/95 px-4 py-3 text-sm shadow-lift backdrop-blur"
         :class="t.type === 'ok' ? 'border-emerald-200' : 'border-rose-200'">
      <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full text-white" :class="t.type === 'ok' ? 'bg-emerald-500' : 'bg-rose-500'">
        <svg x-show="t.type === 'ok'" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
        <svg x-show="t.type !== 'ok'" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M12 7v6M12 17h.01"/></svg>
      </span>
      <p class="flex-1 text-slate-700" x-text="t.text"></p>
      <button type="button" class="text-slate-400 hover:text-slate-600" @click="$store.toasts.remove(t.id)" aria-label="Cerrar"><?= icon('x', 'size-4') ?></button>
    </div>
  </template>
</div>
<!-- Diálogo de confirmación -->
<div x-data x-show="$store.dialog.open" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center p-4 sm:items-center" @keydown.escape.window="$store.dialog.close(false)">
  <div x-show="$store.dialog.open" x-transition.opacity class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" @click="$store.dialog.close(false)"></div>
  <div x-show="$store.dialog.open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:scale-95" class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
    <h3 class="text-base font-semibold text-slate-900" x-text="$store.dialog.title"></h3>
    <p class="mt-2 text-sm text-slate-600" x-text="$store.dialog.message"></p>
    <template x-if="$store.dialog.input"><textarea x-model="$store.dialog.value" rows="3" class="mt-4" placeholder="Escriba el motivo…" x-init="$nextTick(() => $el.focus())"></textarea></template>
    <div class="mt-6 flex justify-end gap-2">
      <button type="button" class="btn" @click="$store.dialog.close(false)">Cancelar</button>
      <button type="button" class="btn" :class="$store.dialog.danger ? 'border-rose-600 bg-rose-600 text-white hover:bg-rose-500 hover:text-white' : 'accent'" @click="$store.dialog.close(true)" x-text="$store.dialog.okText"></button>
    </div>
  </div>
</div>
