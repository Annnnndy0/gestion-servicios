/* Reportes y estadísticas (administrador) */
'use strict';

(() => {
  const { $, $$, api, esc, icon, fmt, badge, empty, toast, trend, pctChange, rankList, segmented } = App;
  let datos = null;

  const kpi = (label, ico, value, extra = '') => `
    <div class="card kpi">
      <div class="kpi-top"><span class="kpi-ico">${icon(ico)}</span>${esc(label)}</div>
      <div class="kpi-row"><span class="kpi-value">${esc(value)}</span>${extra}</div>
    </div>`;
  const note = (t) => `<span class="kpi-foot">${esc(t)}</span>`;

  /** Pestañas segmentadas que cambian el contenido de una tarjeta. */
  function tabs(container, body, sub, vistas, inicial) {
    const show = (key) => {
      container.innerHTML = segmented(Object.entries(vistas).map(([k, v]) => [k, v.tab]), key);
      sub.textContent = vistas[key].sub;
      body.innerHTML = vistas[key].render();
    };
    container.onclick = (e) => { const b = e.target.closest('[data-val]'); if (b) show(b.dataset.val); };
    show(inicial);
  }

  function render(d) {
    const r = d.resumen;
    const abiertas = r.pendientes + r.en_proceso + r.en_espera;
    $('#kpis').innerHTML =
      kpi('Clientes registrados', 'users', fmt.number(r.clientes), note(`${r.empleados} empleados activos`))
      + kpi('Total de solicitudes', 'clipboard', fmt.number(r.total), note(`${r.urgentes_abiertas} urgentes abiertas`))
      + kpi('Pendientes', 'clock', fmt.number(abiertas), note(`${r.pendientes} sin iniciar · ${r.en_proceso} en proceso`))
      + kpi('Finalizadas', 'check', fmt.number(r.finalizadas), `<span class="trend">${icon('trend-up')}${r.tasa_finalizacion}%</span>`);

    // Tarjetas de barras mensuales con número grande
    const meses = d.porMes;
    const labels = meses.map((m) => Charts.mesLabel(m.mes));
    $('#recTotal').textContent = fmt.number(r.total);
    const act = d.actividad;
    $('#recTrend').innerHTML = trend(pctChange(act.actual.recibidas, act.anterior.recibidas)) || '<span class="trend flat">—</span>';
    $('#finTotal').textContent = fmt.number(r.finalizadas);
    $('#finTrend').innerHTML = `<span class="trend">${icon('trend-up')}${r.tasa_finalizacion}%</span>`;
    $('#finSub').textContent = `${r.horas_promedio || 0} h promedio de resolución · ${fmt.money(r.ingresos)}`;
    Charts.barras('chRecibidas', labels, meses.map((m) => m.recibidas), 'Recibidas');
    Charts.barras('chFinalizadas', labels, meses.map((m) => m.finalizadas), 'Finalizadas');

    // Servicios: cantidad o ingresos
    tabs($('#servTabs'), $('#servBody'), $('#servSub'), {
      total: { tab: 'Solicitudes', sub: 'Servicios más solicitados', render: () => rankList(d.servicios.map((s) => ({ label: s.servicio, value: s.total, sub: `${s.finalizadas} finalizadas` }))) },
      ingresos: { tab: 'Ingresos', sub: 'Ingresos de servicios finalizados', render: () => rankList(d.servicios.slice().sort((a, b) => b.ingresos - a.ingresos).map((s) => ({ label: s.servicio, value: s.ingresos, display: fmt.money(s.ingresos) }))) },
    }, 'total');

    // Origen: clientes, canal o prioridad
    tabs($('#origTabs'), $('#origBody'), $('#origSub'), {
      clientes: { tab: 'Clientes', sub: 'Clientes con más solicitudes', render: () => rankList(d.clientes.map((c) => ({ label: c.nombre, value: Number(c.total) }))) },
      canal: { tab: 'Canal', sub: 'Cómo llegan las solicitudes', render: () => rankList(Object.entries(d.porCanal).sort((a, b) => b[1] - a[1]).map(([k, v]) => ({ label: k, value: v }))) },
      prioridad: { tab: 'Prioridad', sub: 'Solicitudes por prioridad', render: () => rankList(PRIORIDADES.slice().reverse().map((p) => ({ label: p, value: d.porPrioridad[p], color: COLORES_PRIORIDAD[p] }))) },
    }, 'clientes');

    Charts.dona('chEstado', d.porEstado, COLORES_ESTADO);
    $('#efectBody').innerHTML = rankList(d.empleados.slice().sort((a, b) => b.efectividad - a.efectividad).map((e) => ({
      label: e.nombre, sub: `· ${e.finalizadas}/${e.asignadas}`, value: e.efectividad, display: `${e.efectividad}%`, color: '#16a34a',
    })), { emptyText: 'Sin empleados' });

    $('#tEmpleados').innerHTML = d.empleados.length ? d.empleados.map((e) => `
      <tr>
        <td class="td-main"><div class="who"><span class="avatar sm">${esc(App.initials(e.nombre))}</span><div><div class="cell-main">${esc(e.nombre)}</div><div class="cell-sub">${esc(e.disponibilidad)}</div></div></div></td>
        <td data-label="Especialidad">${esc(e.especialidad)}</td>
        <td data-label="Asignadas" class="num">${e.asignadas}</td>
        <td data-label="Finalizadas" class="num">${e.finalizadas}</td>
        <td data-label="Abiertas" class="num">${e.abiertas}</td>
        <td data-label="Horas prom." class="num">${e.horas_promedio ?? '—'}</td>
        <td data-label="Efectividad" class="num">${e.efectividad}%</td>
      </tr>`).join('') : `<tr><td colspan="7">${empty('Sin empleados registrados')}</td></tr>`;

    $('#rangoTexto').textContent = d.rango.desde || d.rango.hasta
      ? `Periodo: ${d.rango.desde ? fmt.date(d.rango.desde) : 'inicio'} – ${d.rango.hasta ? fmt.date(d.rango.hasta) : 'hoy'}`
      : 'Todo el historial registrado.';
    $('#generado').textContent = `Reporte generado el ${fmt.dateTime(d.generado)}.`;
  }

  async function load() {
    try {
      const { data } = await api('api/reportes.php', { params: { tipo: 'completo', desde: $('#desde').value, hasta: $('#hasta').value } });
      datos = data;
      render(data);
    } catch (err) {
      if (err.status === 422) toast(Object.values(err.errors)[0] || err.message, 'error');
      else toast(err.message, 'error');
    }
  }

  // Periodos rápidos (control segmentado)
  $$('#presets .chip').forEach((chip) => chip.addEventListener('click', () => {
    $$('#presets .chip').forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
    const dias = Number(chip.dataset.dias);
    const iso = (d) => d.toISOString().slice(0, 10);
    $('#hasta').value = dias ? iso(new Date()) : '';
    $('#desde').value = dias ? iso(new Date(Date.now() - (dias - 1) * 86400000)) : '';
    load();
  }));
  $('#rangoForm').addEventListener('submit', (e) => {
    e.preventDefault();
    $$('#presets .chip').forEach((c) => c.setAttribute('aria-pressed', 'false'));
    load();
  });
  $('#btnPrint').addEventListener('click', () => window.print());

  $$('[data-csv]').forEach((b) => b.addEventListener('click', () => {
    if (!datos) return;
    const hoy = new Date().toISOString().slice(0, 10);
    if (b.dataset.csv === 'empleados') {
      App.downloadCSV(`rendimiento_empleados_${hoy}.csv`, datos.empleados, [
        { label: 'Empleado', value: 'nombre' }, { label: 'Especialidad', value: 'especialidad' },
        { label: 'Asignadas', value: 'asignadas' }, { label: 'Finalizadas', value: 'finalizadas' },
        { label: 'Abiertas', value: 'abiertas' }, { label: 'Horas promedio', value: 'horas_promedio' },
        { label: 'Efectividad %', value: 'efectividad' },
      ]);
    } else {
      App.downloadCSV(`servicios_mas_solicitados_${hoy}.csv`, datos.servicios, [
        { label: 'Servicio', value: 'servicio' }, { label: 'Solicitudes', value: 'total' },
        { label: 'Finalizadas', value: 'finalizadas' }, { label: 'Ingresos', value: 'ingresos' },
      ]);
    }
  }));

  load();
})();
