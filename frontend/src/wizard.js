// Asistente (wizard) de matrícula por pasos.
const num = v => { const n = parseFloat(String(v ?? '').replace(/[^\d.\-]/g, '')); return isNaN(n) ? 0 : n; };
const pad = n => String(n).padStart(2, '0');
const iso = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const fmtDate = s => { if (!s) return ''; const [y, m, d] = s.split('-'); return `${d}/${m}/${y}`; };
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

export function matriculaWizard(cfg = {}) {
  return {
    step: cfg.startStep || 1,
    steps: cfg.steps || ['Estudiante', 'Contacto', 'Curso', 'Pagos', 'Confirmar'],
    cursos: cfg.cursos || [],
    cantones: cfg.cantones || {},
    existente: cfg.existente || null,
    f: Object.assign({
      estudiante_id: '', nombre: '', cedula: '', fecha_nacimiento: '', telefono1: '', telefono2: '', email: '',
      provincia: '', canton: '', distrito: '', direccion: '',
      curso_id: '', modalidad: 'presencial', sede_id: '', monto_matricula: '', descuento_matricula: '0', mensualidad: '', descuento_mensualidad: '0',
      fecha_matricula: iso(new Date()), primer_vencimiento: '', cantidad_cuotas: '12', observaciones: '', gestion_canal: 'Presencial', gestion_nota: '',
    }, cfg.values || {}),
    errors: {},
    dup: null,
    checking: false,
    sending: false,
    descMatPct: false,
    descMesPct: false,

    init() {
      if (!this.f.primer_vencimiento) { const d = new Date(); d.setMonth(d.getMonth() + 1, 1); this.f.primer_vencimiento = iso(d); }
      if (!this.f.sede_id && cfg.sedes?.length === 1) this.f.sede_id = String(cfg.sedes[0].id);
      if (this.existente) { this.f.estudiante_id = String(this.existente.id); }
      this.$watch('step', () => this.$nextTick(() => {
        this.$root.querySelector(`[data-step="${this.step}"] input:not([type=hidden]), [data-step="${this.step}"] select`)?.focus({ preventScroll: true });
        this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }));
    },

    get curso() { return this.cursos.find(c => String(c.id) === String(this.f.curso_id)) || null; },
    get edad() {
      if (!this.f.fecha_nacimiento) return null;
      const b = new Date(this.f.fecha_nacimiento + 'T00:00'), t = new Date();
      let a = t.getFullYear() - b.getFullYear(); if (t < new Date(t.getFullYear(), b.getMonth(), b.getDate())) a--;
      return a >= 0 && a < 120 ? a : null;
    },
    get cantonesProvincia() { return this.cantones[this.f.provincia] || []; },
    descuento(monto, desc, pct) { return pct ? Math.round(num(monto) * num(desc)) / 100 : num(desc); },
    get netoMat() { return Math.max(0, num(this.f.monto_matricula) - this.descuento(this.f.monto_matricula, this.f.descuento_matricula, this.descMatPct)); },
    get netoMes() { return Math.max(0, num(this.f.mensualidad) - this.descuento(this.f.mensualidad, this.f.descuento_mensualidad, this.descMesPct)); },
    get nCuotas() { return Math.max(0, Math.min(120, parseInt(this.f.cantidad_cuotas || '0', 10) || 0)); },
    get totalCurso() { return this.netoMat + this.netoMes * this.nCuotas; },
    get plan() {
      const out = [];
      if (this.netoMat > 0) out.push({ n: 0, concepto: 'Matrícula', fecha: this.f.fecha_matricula, monto: this.netoMat });
      if (!this.f.primer_vencimiento) return out;
      const [y, m, d] = this.f.primer_vencimiento.split('-').map(Number);
      for (let i = 1; i <= this.nCuotas; i++) {
        const base = new Date(y, m - 1 + (i - 1), 1);
        const last = new Date(base.getFullYear(), base.getMonth() + 1, 0).getDate();
        base.setDate(Math.min(d, last));
        out.push({ n: i, concepto: 'Mensualidad ' + i, fecha: iso(base), monto: this.netoMes });
      }
      return out;
    },
    get diaPago() { return this.f.primer_vencimiento ? Number(this.f.primer_vencimiento.split('-')[2]) : null; },
    get ultimaCuota() { const p = this.plan; return p.length ? p[p.length - 1].fecha : ''; },
    fmtDate, money: n => window.money(n),
    mesCorto(s) { const [y, m] = s.split('-'); return MESES[Number(m) - 1] + ' ' + y; },

    pickCurso() {
      const c = this.curso; if (!c) return;
      if (!num(this.f.monto_matricula) && num(c.matricula_base)) this.f.monto_matricula = String(c.matricula_base);
      if (!num(this.f.mensualidad) && num(c.mensualidad_base)) this.f.mensualidad = String(c.mensualidad_base);
      if (num(c.duracion_meses)) this.f.cantidad_cuotas = String(c.duracion_meses);
    },
    async checkCedula() {
      const v = (this.f.cedula || '').replace(/\s+/g, '');
      this.dup = null;
      if (v.length < 5) return;
      this.checking = true;
      try {
        const r = await fetch(document.querySelector('meta[name="app-base"]').content + '/api/cedula?c=' + encodeURIComponent(v), { credentials: 'same-origin' });
        const d = await r.json();
        if (d.existe) this.dup = d;
      } catch (e) { /* sin conexión: el servidor valida igual */ }
      this.checking = false;
    },
    usarExistente() {
      this.existente = { id: this.dup.id, nombre: this.dup.nombre, cedula: this.f.cedula };
      this.f.estudiante_id = String(this.dup.id);
      this.dup = null; this.errors = {};
      this.step = 3;
    },
    quitarExistente() { this.existente = null; this.f.estudiante_id = ''; this.step = 1; },

    validate(s) {
      const e = {}, f = this.f;
      if (s === 1 && !this.existente) {
        if (!f.nombre.trim() || f.nombre.trim().split(/\s+/).length < 2) e.nombre = 'Escriba el nombre completo (nombre y apellidos).';
        if (!f.cedula.trim()) e.cedula = 'La cédula es obligatoria.';
        else if (this.dup) e.cedula = 'Ya existe un estudiante con esta cédula.';
        if (f.fecha_nacimiento && this.edad === null) e.fecha_nacimiento = 'Fecha inválida.';
      }
      if (s === 2 && !this.existente) {
        if (!f.telefono1.trim()) e.telefono1 = 'Indique al menos un teléfono.';
        if (f.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email)) e.email = 'Correo inválido.';
      }
      if (s === 3) {
        if (!f.curso_id) e.curso_id = 'Seleccione el curso.';
        if (!f.sede_id) e.sede_id = 'Seleccione la sede.';
        if (this.descuento(f.monto_matricula, f.descuento_matricula, this.descMatPct) > num(f.monto_matricula)) e.descuento_matricula = 'El descuento supera el monto.';
        if (this.descuento(f.mensualidad, f.descuento_mensualidad, this.descMesPct) > num(f.mensualidad)) e.descuento_mensualidad = 'El descuento supera la mensualidad.';
      }
      if (s === 4) {
        if (!f.fecha_matricula) e.fecha_matricula = 'Indique la fecha.';
        if (this.nCuotas > 0 && !f.primer_vencimiento) e.primer_vencimiento = 'Indique el primer vencimiento.';
      }
      this.errors = e;
      return Object.keys(e).length === 0;
    },
    canGo(s) { return s < this.step || (this.existente && s >= 3 && s <= this.step); },
    go(s) { if (s < this.step || this.canGo(s)) { this.errors = {}; this.step = s; } },
    next() {
      if (!this.validate(this.step)) return;
      this.step = Math.min(this.steps.length, this.step + 1);
    },
    prev() {
      this.errors = {};
      if (this.existente && this.step === 3) return;
      this.step = Math.max(1, this.step - 1);
    },
    submit(ev) {
      for (const s of [1, 2, 3, 4]) if (!this.validate(s)) { this.step = s; ev.preventDefault(); return; }
      // Convertir porcentajes a montos antes de enviar
      this.$refs.descMat.value = this.descuento(this.f.monto_matricula, this.f.descuento_matricula, this.descMatPct).toFixed(2);
      this.$refs.descMes.value = this.descuento(this.f.mensualidad, this.f.descuento_mensualidad, this.descMesPct).toFixed(2);
      this.sending = true;
    },
  };
}
