(function () {
  'use strict';
  const $ = (s, el) => (el || document).querySelector(s);
  const $$ = (s, el) => Array.from((el || document).querySelectorAll(s));
  const num = v => { const n = parseFloat(String(v || '').replace(/[^\d.\-]/g, '')); return isNaN(n) ? 0 : n; };
  const fmt = n => '₡' + n.toLocaleString('es-CR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  // Menú móvil
  $$('[data-toggle="side"]').forEach(b => b.addEventListener('click', () => $('#side').classList.toggle('open')));
  // Enviar filtros al cambiar
  $$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));
  // Confirmaciones
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', ev => { if (!confirm(f.dataset.confirm)) ev.preventDefault(); }));
  $$('form[data-prompt]').forEach(f => f.addEventListener('submit', ev => {
    const r = prompt(f.dataset.prompt);
    if (!r || r.trim().length < 5) { ev.preventDefault(); if (r !== null) alert('Debe indicar un motivo (mínimo 5 caracteres).'); return; }
    f.querySelector('[name=motivo]').value = r.trim();
  }));
  // Evitar doble envío
  $$('form[method=post]').forEach(f => f.addEventListener('submit', ev => {
    if (ev.defaultPrevented) return;
    setTimeout(() => $$('button', f).forEach(b => { b.disabled = true; }), 0);
  }));

  // Cédula duplicada
  const ced = $('[data-cedula]');
  if (ced) ced.addEventListener('blur', () => {
    const hint = $('#cedula-hint'); const v = ced.value.trim(); hint.textContent = '';
    if (!v) return;
    fetch(window.APP.base + '/api/cedula?c=' + encodeURIComponent(v), { credentials: 'same-origin' }).then(r => r.json()).then(d => {
      if (d.existe && String(d.id) !== ced.dataset.cedula) {
        hint.innerHTML = '';
        const a = document.createElement('a'); a.href = d.url; a.textContent = 'Ya existe: ' + d.nombre + ' (ver ficha)';
        hint.appendChild(a); hint.style.color = '#c0392b';
      }
    }).catch(() => {});
  });

  // Matrícula: sugerir montos del curso y mostrar netos
  const mf = $('[data-matricula-form]');
  if (mf) {
    const f = n => mf.querySelector('[name="' + n + '"]');
    const calc = () => {
      const el = $('[data-neto]', mf); if (!el) return;
      const mat = num(f('monto_matricula').value) - num(f('descuento_matricula').value);
      const mes = num(f('mensualidad').value) - num(f('descuento_mensualidad').value);
      const n = f('cantidad_cuotas') ? parseInt(f('cantidad_cuotas').value || '0', 10) : null;
      el.textContent = 'Matrícula a pagar: ' + fmt(Math.max(0, mat)) + ' · Mensualidad a pagar: ' + fmt(Math.max(0, mes)) + (n !== null ? ' · Total del curso: ' + fmt(Math.max(0, mat) + Math.max(0, mes) * n) : '');
    };
    const curso = $('[data-curso]', mf);
    if (curso) curso.addEventListener('change', () => {
      const o = curso.selectedOptions[0]; if (!o || !o.value) return;
      if (!num(f('monto_matricula').value) && num(o.dataset.matricula)) f('monto_matricula').value = o.dataset.matricula;
      if (!num(f('mensualidad').value) && num(o.dataset.mensualidad)) f('mensualidad').value = o.dataset.mensualidad;
      if (f('cantidad_cuotas') && num(o.dataset.duracion)) f('cantidad_cuotas').value = o.dataset.duracion;
      calc();
    });
    mf.addEventListener('input', calc); calc();
  }

  // Pago: total seleccionado
  const pf = $('[data-pago-form]');
  if (pf) {
    const calc = () => {
      let t = 0;
      $$('tbody tr', pf).forEach(tr => {
        const chk = $('[data-cuota]', tr); if (!chk) return;
        $$('[data-sum]', tr).forEach(i => { i.disabled = !chk.checked; });
        if (chk.checked) $$('[data-sum]', tr).forEach(i => { t += num(i.value); });
      });
      const el = $('[data-total]', pf); if (el) el.textContent = fmt(t);
    };
    pf.addEventListener('input', calc); pf.addEventListener('change', calc); calc();
  }
})();
