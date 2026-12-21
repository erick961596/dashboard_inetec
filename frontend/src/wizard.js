// Asistente (wizard) de matrícula o prospecto por pasos.
const num = v => { const n = parseFloat(String(v ?? '').replace(/[^\d.\-]/g, '')); return isNaN(n) ? 0 : n; };
const pad = n => String(n).padStart(2, '0');
const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
const fmtDate = s => { if (!s) return ''; const [y, m, d] = s.split('-'); return `${d}/${m}/${y}`; };

/** Primera fecha con el día `dia` (1-28) en o después de `desde` (YYYY-MM-DD). */
export function primerDiaCobro(desde, dia) {
  if (!desde || !dia) return '';
  const b = parse(desde);
  let d = new Date(b.getFullYear(), b.getMonth(), Math.min(dia, 28));
  if (d < b) d = new Date(b.getFullYear(), b.getMonth() + 1, Math.min(dia, 28));
  return iso(d);
}

/** Primer cobro de una serie cada 4 semanas que empieza en `inicio`, en o después de `desde`. */
export function primerCobroCada4(inicio, desde) {
  if (!inicio) return '';
  const d = parse(inicio), h = parse(desde || inicio);
  while (d < h) d.setDate(d.getDate() + 28);
  return iso(d);
}
const sumarDias = (s, n) => { const d = parse(s); d.setDate(d.getDate() + n); return iso(d); };
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

const LABELS = { est: 'Persona', contacto: 'Contacto', curso: 'Curso', pagos: 'Pagos', interes: 'Interés', confirmar: 'Confirmar' };

export function matriculaWizard(cfg = {}) {
  return {
    tipo: cfg.tipo || 'matricula',
    step: 1,
    cursos: cfg.cursos || [],
    sedes: cfg.sedes || [],
    admisiones: cfg.admisiones || [],
    diaGeneral: Number(cfg.diaCobroGeneral) || 0,
    frecuenciaGeneral: cfg.frecuenciaGeneral === 'cada4' ? 'cada4' : 'mensual',
    cantones: cfg.cantones || {},
    existente: cfg.existente || null,
    convertir: cfg.convertir || null,
    modalidades: cfg.modalidades || {},
    comprobanteObligatorio: !!cfg.comprobanteObligatorio,
    referentes: cfg.referentes || [],
    pago: { on: false, items: {}, metodo: '', referencia: '', archivo: '' },
    f: Object.assign({
      estudiante_id: '', nombre: '', cedula: '', cedula_existente: '', fecha_nacimiento: '', telefono1: '', telefono2: '', email: '',
      provincia: '', canton: '', distrito: '', direccion: '',
      curso_id: '', modalidad: 'presencial', condicion: 'REGULAR', rifa: '0', referido: '0', referido_por: '', sede_id: '', admision_id: '', monto_matricula: '', descuento_matricula: '0', mensualidad: '', descuento_mensualidad: '0', monto_certificado: String(cfg.montoCertificado ?? 0),
      fecha_matricula: iso(new Date()), primer_vencimiento: '', cantidad_cuotas: '12', frecuencia: cfg.frecuenciaGeneral === 'cada4' ? 'cada4' : 'mensual', observaciones: '', gestion_canal: 'Presencial', gestion_nota: '',
      curso_interes_id: '', curso_interes_texto: '', sede_interes_id: '', modalidad_interes: '', origen: '', proximo_contacto: '', prospecto_estado: 'nuevo', prospecto_condicion: '',
    }, cfg.values || {}),
    pvManual: !!(cfg.values && cfg.values.primer_vencimiento),
    errors: {},
    dup: null,
    checking: false,
    sending: false,
    descMatPct: false,
    descMesPct: false,

    init() {
      if (!this.f.sede_id && this.sedes.length === 1) this.f.sede_id = String(this.sedes[0].id);
      if (this.convertir) {
        // Prospecto que pasa a matrícula: datos personales e interés ya vienen precargados
        this.tipo = 'matricula';
        this.f.estudiante_id = String(this.convertir.id);
        if (this.f.curso_id) this.pickCurso();
      }
      if (this.existente) {
        this.f.estudiante_id = String(this.existente.id);
        // Prospecto que se matricula: usar su interés como punto de partida
        if (this.existente.curso_interes_id && !this.f.curso_id) { this.f.curso_id = String(this.existente.curso_interes_id); this.pickCurso(); }
        if (this.existente.sede_interes_id && !cfg.values?.sede_id) this.f.sede_id = String(this.existente.sede_interes_id);
        if (this.existente.modalidad_interes) this.f.modalidad = this.existente.modalidad_interes;
        this.step = this.keys.indexOf('curso') + 1;
      }
      if (this.admision && !cfg.values?.frecuencia) this.f.frecuencia = this.admision.frecuencia || 'mensual';
      if (!this.pvManual) this.recalcVencimiento();
      this.$watch('f.admision_id', () => {
        this.f.frecuencia = this.admision ? (this.admision.frecuencia || 'mensual') : this.frecuenciaGeneral;
        this.pvManual = false; this.recalcVencimiento();
      });
      this.$watch('f.frecuencia', () => { if (!this.pvManual) this.recalcVencimiento(); });
      this.$watch('f.fecha_matricula', () => { if (!this.pvManual) this.recalcVencimiento(); });
      this.$watch('step', () => this.$nextTick(() => {
        this.$root.querySelector(`[data-step="${this.key}"] input:not([type=hidden]), [data-step="${this.key}"] select`)?.focus({ preventScroll: true });
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }));
    },

    // --- Pasos ---
    get keys() { return this.tipo === 'prospecto' ? ['est', 'contacto', 'interes', 'confirmar'] : ['est', 'contacto', 'curso', 'pagos', 'confirmar']; },
    get steps() { return this.keys.map(k => LABELS[k]); },
    get key() { return this.keys[this.step - 1]; },
    get primerPaso() { return this.existente ? this.keys.indexOf('curso') + 1 : 1; },
    setTipo(t) { if (this.existente || this.convertir) return; this.tipo = t; this.errors = {}; if (this.step > 2) this.step = 2; },

    // --- Datos derivados ---
    get curso() { return this.cursos.find(c => String(c.id) === String(this.f.curso_id)) || null; },
    get admision() { return this.admisiones.find(a => String(a.id) === String(this.f.admision_id)) || null; },
    get admisionesCurso() {
      return this.admisiones.filter(a => (!a.curso_id || String(a.curso_id) === String(this.f.curso_id)) && (!a.sede_id || String(a.sede_id) === String(this.f.sede_id)));
    },
    get sedeNombre() { return this.sedes.find(s => String(s.id) === String(this.f.sede_id))?.nombre || ''; },
    get edad() {
      if (!this.f.fecha_nacimiento) return null;
      const b = parse(this.f.fecha_nacimiento), t = new Date();
      let a = t.getFullYear() - b.getFullYear(); if (t < new Date(t.getFullYear(), b.getMonth(), b.getDate())) a--;
      return a >= 0 && a < 120 ? a : null;
    },
    get cantonesProvincia() { return this.cantones[this.f.provincia] || []; },
    descuento(monto, desc, pct) { return pct ? Math.round(num(monto) * num(desc)) / 100 : num(desc); },
    get netoMat() { return Math.max(0, num(this.f.monto_matricula) - this.descuento(this.f.monto_matricula, this.f.descuento_matricula, this.descMatPct)); },
    get netoMes() { return Math.max(0, num(this.f.mensualidad) - this.descuento(this.f.mensualidad, this.f.descuento_mensualidad, this.descMesPct)); },
    get nCuotas() { return Math.max(0, Math.min(120, parseInt(this.f.cantidad_cuotas || '0', 10) || 0)); },
    get netoCert() { return Math.max(0, num(this.f.monto_certificado)); },
    get totalCurso() { return this.netoMat + this.netoMes * this.nCuotas + this.netoCert; },
    get diaCobro() { return this.admision ? Number(this.admision.dia_cobro) : this.diaGeneral; },
    get cada4() { return this.f.frecuencia === 'cada4'; },
    /** Si el primer vencimiento se calcula solo (y no lo escogió el usuario). */
    get autoCalc() { return this.cada4 ? !!this.admision : !!this.diaCobro; },
    get calcTexto() {
      if (this.cada4) return this.admision ? 'Calculado: cada 4 semanas desde el inicio de ' + this.admision.nombre + ' (' + fmtDate(this.admision.fecha_inicio) + ')' : '';
      return this.diaCobro ? 'Calculado: día ' + this.diaCobro + (this.admision ? ' (' + this.admision.nombre + ')' : ' (día de cobro general)') : '';
    },
    get cobroTexto() {
      if (!this.f.primer_vencimiento) return '—';
      if (this.cada4) return 'cada 4 semanas (' + DIAS[parse(this.f.primer_vencimiento).getDay()] + ')';
      return 'día ' + this.diaPago + ' de cada mes';
    },
    admisionCobro(a) { return a.frecuencia === 'cada4' ? 'cobro cada 4 semanas' : 'cobro día ' + a.dia_cobro; },
    /** Agrega el pago de certificados al final del plan (vence con la última mensualidad). */
    conCertificado(out) {
      if (this.netoCert > 0) out.push({ n: 999, concepto: 'Pago de certificados', fecha: out.length ? out[out.length - 1].fecha : this.f.fecha_matricula, monto: this.netoCert });
      return out;
    },
    get plan() {
      const out = [];
      if (this.netoMat > 0) out.push({ n: 0, concepto: 'Matrícula', fecha: this.f.fecha_matricula, monto: this.netoMat });
      if (!this.f.primer_vencimiento) return out;
      const [y, m, d] = this.f.primer_vencimiento.split('-').map(Number);
      if (this.cada4) {
        for (let i = 1; i <= this.nCuotas; i++) out.push({ n: i, concepto: 'Mensualidad ' + i, fecha: sumarDias(this.f.primer_vencimiento, 28 * (i - 1)), monto: this.netoMes });
        return this.conCertificado(out);
      }
      for (let i = 1; i <= this.nCuotas; i++) {
        const base = new Date(y, m - 1 + (i - 1), 1);
        const last = new Date(base.getFullYear(), base.getMonth() + 1, 0).getDate();
        base.setDate(Math.min(d, last));
        out.push({ n: i, concepto: 'Mensualidad ' + i, fecha: iso(base), monto: this.netoMes });
      }
      return this.conCertificado(out);
    },
    get pagoTotal() { return this.pago.on ? Object.values(this.pago.items).reduce((t, v) => t + num(v), 0) : 0; },
    togglePagoItem(c) {
      const items = { ...this.pago.items };
      if (items[c.n] !== undefined) delete items[c.n]; else items[c.n] = String(c.monto);
      this.pago.items = items; this.errors.pago_items = '';
    },
    get diaPago() { return this.f.primer_vencimiento ? Number(this.f.primer_vencimiento.split('-')[2]) : null; },
    get ultimaCuota() { const p = this.plan; return p.length ? p[p.length - 1].fecha : ''; },
    fmtDate, money: n => window.money(n),

    recalcVencimiento() {
      if (this.cada4) {
        if (this.admision) this.f.primer_vencimiento = primerCobroCada4(this.admision.fecha_inicio, this.f.fecha_matricula);
        else if (this.f.fecha_matricula) this.f.primer_vencimiento = sumarDias(this.f.fecha_matricula, 28);
        return;
      }
      const desde = this.admision ? (this.admision.fecha_inicio > this.f.fecha_matricula ? this.admision.fecha_inicio : this.f.fecha_matricula) : this.f.fecha_matricula;
      if (this.diaCobro) this.f.primer_vencimiento = primerDiaCobro(desde, this.diaCobro);
      else if (!this.f.primer_vencimiento) { const d = new Date(); d.setMonth(d.getMonth() + 1, 1); this.f.primer_vencimiento = iso(d); }
    },
    pickCurso() {
      const c = this.curso; if (!c) return;
      if (!num(this.f.monto_matricula) && num(c.matricula_base)) this.f.monto_matricula = String(c.matricula_base);
      if (!num(this.f.mensualidad) && num(c.mensualidad_base)) this.f.mensualidad = String(c.mensualidad_base);
      if (num(c.duracion_meses)) this.f.cantidad_cuotas = String(c.duracion_meses);
      // Si la admisión elegida no aplica a este curso, quitarla; si hay una sola que aplica, sugerirla
      if (this.f.admision_id && !this.admisionesCurso.some(a => String(a.id) === String(this.f.admision_id))) this.f.admision_id = '';
      const proximas = this.admisionesCurso.filter(a => a.fecha_inicio >= this.f.fecha_matricula);
      if (!this.f.admision_id && proximas.length === 1) this.f.admision_id = String(proximas[0].id);
    },
    async checkCedula() {
      const v = (this.f.cedula || '').replace(/\s+/g, '');
      this.dup = null;
      if (v.length < 5) return;
      this.checking = true;
      try {
        const r = await fetch(document.querySelector('meta[name="app-base"]').content + '/api/cedula?c=' + encodeURIComponent(v), { credentials: 'same-origin' });
        const d = await r.json();
        if (d.existe && !(this.convertir && String(d.id) === String(this.convertir.id))) this.dup = d;
      } catch (e) { /* sin conexión: el servidor valida igual */ }
      this.checking = false;
    },
    usarExistente() {
      this.tipo = 'matricula';
      this.existente = { id: this.dup.id, nombre: this.dup.nombre, cedula: this.f.cedula };
      this.f.estudiante_id = String(this.dup.id);
      this.dup = null; this.errors = {};
      this.step = this.keys.indexOf('curso') + 1;
    },
    quitarExistente() { this.existente = null; this.f.estudiante_id = ''; this.step = 1; },

    validate(k) {
      const e = {}, f = this.f, pro = this.tipo === 'prospecto';
      if (k === 'est' && !this.existente) {
        if (!f.nombre.trim() || f.nombre.trim().split(/\s+/).length < 2) e.nombre = 'Escriba el nombre completo (nombre y apellidos).';
        if (!pro && !f.cedula.trim()) e.cedula = 'La cédula es obligatoria para matricular.';
        else if (this.dup) e.cedula = 'Ya existe una persona con esta cédula.';
        if (f.fecha_nacimiento && this.edad === null) e.fecha_nacimiento = 'Fecha inválida.';
      }
      if (k === 'contacto' && !this.existente) {
        if (!pro && !f.telefono1.trim()) e.telefono1 = 'Indique al menos un teléfono.';
        if (pro && !f.telefono1.trim() && !f.email.trim()) e.telefono1 = 'Indique un teléfono o un correo para darle seguimiento.';
        if (f.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email)) e.email = 'Correo inválido.';
      }
      if (k === 'interes' && f.curso_interes_id === 'otro' && !f.curso_interes_texto.trim()) e.curso_interes_texto = 'Escriba el curso que le interesa.';
      if (k === 'curso') {
        if (this.existente && !this.existente.cedula && !f.cedula_existente.trim()) e.cedula_existente = 'Indique la cédula para poder matricularlo.';
        if (!f.curso_id) e.curso_id = 'Seleccione el curso.';
        if (!f.sede_id) e.sede_id = 'Seleccione la sede.';
        if (f.referido === '1' && !f.referido_por.trim()) e.referido_por = 'Escriba el nombre de quien lo refirió.';
        if (this.descuento(f.monto_matricula, f.descuento_matricula, this.descMatPct) > num(f.monto_matricula)) e.descuento_matricula = 'El descuento supera el monto.';
        if (this.descuento(f.mensualidad, f.descuento_mensualidad, this.descMesPct) > num(f.mensualidad)) e.descuento_mensualidad = 'El descuento supera la mensualidad.';
      }
      if (k === 'pagos') {
        if (!f.fecha_matricula) e.fecha_matricula = 'Indique la fecha.';
        if (this.nCuotas > 0 && !f.primer_vencimiento) e.primer_vencimiento = 'Indique el primer vencimiento.';
        if (this.pago.on) {
          const items = Object.entries(this.pago.items);
          const plan = Object.fromEntries(this.plan.map(c => [c.n, c.monto]));
          if (!items.length) e.pago_items = 'Marque lo que está pagando.';
          else if (items.some(([n, v]) => num(v) <= 0 || num(v) > (plan[n] ?? 0) + 0.001)) e.pago_items = 'Revise los montos: deben ser mayores a 0 y no superar lo que se cobra.';
          if (!this.pago.metodo) e.pago_metodo = 'Seleccione el método de pago.';
          if (this.comprobanteObligatorio && this.pago.metodo && this.pago.metodo !== 'Efectivo' && !this.pago.archivo) e.pago_comprobante = 'Adjunte el comprobante de pago.';
        }
      }
      this.errors = e;
      return Object.keys(e).length === 0;
    },
    canGo(s) { return s < this.step && s >= this.primerPaso; },
    go(s) { if (this.canGo(s)) { this.errors = {}; this.step = s; } },
    goKey(k) { this.go(this.keys.indexOf(k) + 1); },
    next() {
      if (!this.validate(this.key)) return;
      this.step = Math.min(this.keys.length, this.step + 1);
    },
    prev() { this.errors = {}; if (this.step > this.primerPaso) this.step--; },
    submit(ev) {
      for (let i = this.primerPaso; i < this.keys.length; i++) if (!this.validate(this.keys[i - 1])) { this.step = i; ev.preventDefault(); return; }
      this.$refs.descMat.value = this.descuento(this.f.monto_matricula, this.f.descuento_matricula, this.descMatPct).toFixed(2);
      this.$refs.descMes.value = this.descuento(this.f.mensualidad, this.f.descuento_mensualidad, this.descMesPct).toFixed(2);
      this.sending = true;
    },
  };
}
