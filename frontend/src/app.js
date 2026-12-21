import * as Turbo from '@hotwired/turbo';
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { matriculaWizard, primerDiaCobro } from './wizard.js';
window.primerDiaCobro = primerDiaCobro;

const meta = n => document.querySelector(`meta[name="${n}"]`)?.content || '';
const num = v => { const n = parseFloat(String(v ?? '').replace(/[^\d.\-]/g, '')); return isNaN(n) ? 0 : n; };
export const money = n => (meta('app-moneda') || '₡') + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
window.money = money;

// ---------- Avisos (toasts) ----------
Alpine.store('toasts', {
  items: [], id: 0,
  push(type, text, ms = 4500) {
    const id = ++this.id;
    this.items.push({ id, type, text });
    if (ms) setTimeout(() => this.remove(id), ms);
  },
  remove(id) { this.items = this.items.filter(t => t.id !== id); },
});

// ---------- Modal de confirmación / motivo ----------
Alpine.store('dialog', {
  open: false, title: '', message: '', input: false, value: '', okText: 'Confirmar', danger: false, resolve: null,
  ask({ title = '¿Está seguro?', message = '', input = false, okText = 'Confirmar', danger = false } = {}) {
    Object.assign(this, { open: true, title, message, input, value: '', okText, danger });
    return new Promise(res => { this.resolve = res; });
  },
  close(ok) {
    this.open = false;
    if (this.resolve) this.resolve(ok ? (this.input ? this.value.trim() : true) : false);
    this.resolve = null;
  },
});

const confirmMethod = (message, element) => {
  const form = element?.closest ? element.closest('form') || element : element;
  return Alpine.store('dialog').ask({
    title: form?.dataset?.confirmTitle || 'Confirmar acción', message,
    okText: form?.dataset?.confirmOk || 'Sí, continuar', danger: form?.dataset?.confirmDanger !== undefined,
  }).then(Boolean);
};
if (Turbo.config?.forms) Turbo.config.forms.confirm = confirmMethod; else if (Turbo.setConfirmMethod) Turbo.setConfirmMethod(confirmMethod);

// Formularios que piden un motivo (ej. anular pago)
document.addEventListener('submit', async ev => {
  const f = ev.target;
  if (!(f instanceof HTMLFormElement) || !f.dataset.prompt || f.dataset.prompted) return;
  ev.preventDefault(); ev.stopImmediatePropagation();
  const v = await Alpine.store('dialog').ask({ title: f.dataset.promptTitle || 'Indique el motivo', message: f.dataset.prompt, input: true, okText: f.dataset.promptOk || 'Confirmar', danger: true });
  if (!v) return;
  if (v.length < 5) { Alpine.store('toasts').push('err', 'El motivo debe tener al menos 5 caracteres.'); return; }
  f.querySelector('[name=motivo]').value = v;
  f.dataset.prompted = '1';
  f.requestSubmit();
}, true);

// ---------- Componentes ----------
Alpine.data('liveSearch', (delay = 350) => ({
  t: null,
  queue() { clearTimeout(this.t); this.t = setTimeout(() => this.$root.requestSubmit(), delay); },
}));

Alpine.data('pagoForm', () => ({
  total: 0, metodo: '',
  init() { this.calc(); },
  calc() {
    let t = 0;
    this.$root.querySelectorAll('tr[data-row]').forEach(tr => {
      const chk = tr.querySelector('[data-cuota]');
      tr.querySelectorAll('[data-sum]').forEach(i => { i.disabled = !chk.checked; if (chk.checked) t += num(i.value); });
      tr.classList.toggle('bg-gold-50/60', chk.checked);
    });
    this.total = t;
  },
  money,
}));

Alpine.data('matriculaWizard', matriculaWizard);

Alpine.data('cedulaCheck', (ignoreId = 0) => ({
  existe: null,
  async check(v) {
    v = (v || '').trim(); this.existe = null;
    if (v.length < 5) return;
    try {
      const r = await fetch(meta('app-base') + '/api/cedula?c=' + encodeURIComponent(v), { credentials: 'same-origin' });
      const d = await r.json();
      if (d.existe && String(d.id) !== String(ignoreId)) this.existe = d;
    } catch (e) { /* sin conexión */ }
  },
}));

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();

// ---------- Integración con Turbo ----------
// Mostrar los avisos del servidor (vienen como <template data-flash>)
const showFlashes = () => document.querySelectorAll('template[data-flash]').forEach(t => {
  Alpine.store('toasts').push(t.dataset.flash, t.content.textContent.trim(), t.dataset.flash === 'err' ? 8000 : 4500);
  t.remove();
});
document.addEventListener('turbo:load', showFlashes);
document.addEventListener('turbo:frame-load', showFlashes);
// Archivos descargables (Excel, comprobantes) y enlaces externos no pasan por Turbo
document.addEventListener('turbo:before-fetch-response', ev => {
  const ct = ev.detail.fetchResponse?.response?.headers?.get('Content-Type') || '';
  if (ct && !ct.includes('text/html')) { ev.preventDefault(); window.location = ev.detail.fetchResponse.response.url; }
});
// Cerrar el menú móvil al navegar
document.addEventListener('turbo:visit', () => { document.body.dispatchEvent(new CustomEvent('close-nav')); });
