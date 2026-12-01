/* Panel principal: indicadores, actividad de 30 días y desgloses según el rol */
'use strict';

(() => {
  const { $, api, esc, icon, fmt, badge, prio, empty, toast, user, trend, pctChange, rankList, segmented } = App;

  const kpi = (label, ico, value, extra = '') => `
    <div class="card kpi">
      <div class="kpi-top"><span class="kpi-ico">${icon(ico)}</span>${esc(label)}</div>
      <div class="kpi-row"><span class="kpi-value">${esc(value)}</span>${extra}</div>
    </div>`;
  const note = (t) => `<span class="kpi-foot">${t}</span>`;

  function renderKpis(r) {
    let html;
    if (user.rol === 'administrador') {
      html = kpi('Clientes', 'users', fmt.number(r.clientes), note(`+${r.clientes_nuevos_mes} este mes`))
        + kpi('Solicitudes', 'clipboard', fmt.number(r.total), note(`${r.sin_asignar} sin asignar`))
        + kpi('Pendientes', 'clock', fmt.number(r.pendientes + r.en_proceso + r.en_espera), note(`${r.urgentes_abiertas} urgentes`))
        + kpi('Finalizadas', 'check', fmt.number(r.finalizadas), `<span class="trend">${icon('trend-up')}${r.tasa_finalizacion}%</span>`);
    } else if (user.rol === 'empleado') {
      html = kpi('Asignadas', 'clipboard', r.total, note(`${r.urgentes_abiertas} urgentes`))
        + kpi('Pendientes', 'clock', r.pendientes, note('por iniciar'))
        + kpi('En curso', 'pause', r.en_proceso + r.en_espera, note(`${r.en_espera} en espera`))
        + kpi('Finalizadas', 'check', r.finalizadas, note(r.horas_promedio ? `${r.horas_promedio} h prom.` : ''));
    } else {
      html = kpi('Mis solicitudes', 'clipboard', r.total)
        + kpi('Pendientes', 'clock', r.pendientes, note('esperando técnico'))
        + kpi('En curso', 'pause', r.en_proceso + r.en_espera)
        + kpi('Finalizadas', 'check', r.finalizadas, `<span class="trend">${icon('trend-up')}${r.tasa_finalizacion}%</span>`);
    }
    $('#kpis').innerHTML = html;
  }

  function renderActividad(a, r) {
    const labels = a.dias.map((d) => `${d.dia.slice(8)}.`);
    $('#recTotal').textContent = fmt.number(a.actual.recibidas);
    $('#finTotal').textContent = fmt.number(a.actual.finalizadas);
    $('#recTrend').innerHTML = trend(pctChange(a.actual.recibidas, a.anterior.recibidas)) || '<span class="trend flat">—</span>';
    $('#finTrend').innerHTML = trend(pctChange(a.actual.finalizadas, a.anterior.finalizadas)) || '<span class="trend flat">—</span>';
    const abiertas = r.pendientes + r.en_proceso + r.en_espera;
    $('#abiertasAhora').textContent = `${abiertas} abiertas ahora`;
    $('#tiempoProm').textContent = r.horas_promedio ? `Resolución promedio: ${r.horas_promedio} h` : 'Últimos 30 días';
    Charts.barras('chartRecibidas', labels, a.dias.map((d) => d.recibidas), 'Recibidas');
    Charts.barras('chartFinalizadas', labels, a.dias.map((d) => d.finalizadas), 'Finalizadas', '#3ba6f1');
  }

  // Desglose con control segmentado (Estado / Prioridad / Servicio)
  function renderDesglose(d) {
    const vistas = {
      estado: ['Solicitudes por estado', () => rankList(ESTADOS.map((e) => ({ label: e, value: d.porEstado[e], color: COLORES_ESTADO[e] })))],
      prioridad: ['Solicitudes por prioridad', () => rankList(PRIORIDADES.slice().reverse().map((p) => ({ label: p, value: d.porPrioridad[p], color: COLORES_PRIORIDAD[p] })))],
      servicio: ['Servicios más solicitados', () => rankList(d.servicios.map((s) => ({ label: s.servicio, value: s.total, sub: `${s.finalizadas} finalizadas` })))],
    };
    const tabs = $('#rankTabs');
    const show = (key) => {
      tabs.innerHTML = segmented([['estado', 'Estado'], ['prioridad', 'Prioridad'], ['servicio', 'Servicio']], key);
      $('#rankSub').textContent = vistas[key][0];
      $('#rankBody').innerHTML = vistas[key][1]();
    };
    tabs.addEventListener('click', (e) => { const b = e.target.closest('[data-val]'); if (b) show(b.dataset.val); });
    show('estado');
  }

  function renderRecientes(rows) {
    const tb = $('#recientes');
    if (!rows.length) {
      tb.innerHTML = `<tr><td colspan="5">${empty('Sin solicitudes todavía', user.rol === 'cliente' ? 'Crea tu primera solicitud de servicio.' : '')}</td></tr>`;
      return;
    }
    tb.innerHTML = rows.map((s) => `
      <tr data-id="${s.id}">
        <td class="td-main"><div class="cell-main">${esc(s.servicio)} <span class="muted" style="font-weight:400">#${s.id}</span></div><div class="cell-sub">${esc(s.empleado || 'Sin asignar')}</div></td>
        <td data-label="Cliente">${esc(s.cliente)}</td>
        <td data-label="Prioridad">${prio(s.prioridad)}</td>
        <td data-label="Estado">${badge(s.estado)}</td>
        <td data-label="Fecha" class="nowrap muted text-right">${fmt.relative(s.fecha)}</td>
      </tr>`).join('');
    tb.querySelectorAll('tr[data-id]').forEach((tr) => tr.addEventListener('click', () => {
      window.location.href = `solicitudes.php?ver=${tr.dataset.id}`;
    }));
  }

  function renderAdminSide(d) {
    $('#sideTitle').textContent = 'Equipo técnico';
    $('#sideSub').textContent = 'Solicitudes abiertas por técnico';
    const activos = d.empleados.filter((e) => e.estado !== 'Inactivo');
    $('#sideBody').innerHTML = rankList(activos.map((e) => ({
      label: e.nombre, sub: e.estado === 'Disponible' ? '· disponible' : '· ocupado', value: Number(e.activas),
      color: e.estado === 'Disponible' ? '#16a34a' : '#f59e0b',
    })).sort((a, b) => b.value - a.value), { emptyText: 'Sin empleados activos' });
  }

  function renderEmpleadoSide(emp) {
    $('#sideTitle').textContent = 'Mi disponibilidad';
    $('#sideSub').textContent = 'Indica si puedes recibir nuevas solicitudes';
    $('#sideBody').innerHTML = `
      <div class="flex" style="margin-bottom:16px"><span class="avatar">${esc(App.initials(emp.nombre))}</span>
        <div><div class="cell-main">${esc(emp.nombre)}</div><div class="cell-sub">${esc(emp.especialidad)}</div></div></div>
      <div class="chips" role="group" aria-label="Disponibilidad">
        ${['Disponible', 'Ocupado'].map((e) => `<button type="button" class="chip" data-estado="${e}" aria-pressed="${emp.estado === e}">${e}</button>`).join('')}
      </div>
      <p class="muted mt-16">Tienes <strong style="color:var(--text)">${emp.activas}</strong> solicitudes abiertas y <strong style="color:var(--text)">${emp.finalizadas}</strong> finalizadas.</p>
      <a class="btn btn-primary mt-16" href="solicitudes.php">Ver mis asignaciones ${icon('arrow-right')}</a>`;
    $('#sideBody').querySelectorAll('[data-estado]').forEach((b) => b.addEventListener('click', async () => {
      try {
        const r = await api(`api/empleados.php?id=${emp.id}`, { method: 'PATCH', body: { estado: b.dataset.estado } });
        $('#sideBody').querySelectorAll('[data-estado]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        toast(r.message);
      } catch (err) { toast(err.message, 'error'); }
    }));
  }

  function renderClienteSide() {
    $('#sideTitle').textContent = '¿Necesitas ayuda técnica?';
    $('#sideSub').textContent = 'Un técnico atenderá tu solicitud';
    $('#sideBody').innerHTML = `
      <p class="muted">Describe el problema, elige el servicio y la prioridad. Verás cada <span class="hl">cambio de estado</span> en el historial de la solicitud.</p>
      <a class="btn btn-primary mt-16" href="solicitudes.php?nueva=1">${icon('plus')} Nueva solicitud</a>`;
  }

  async function load() {
    try {
      const { data } = await api('api/reportes.php', { params: { tipo: 'dashboard' } });
      renderKpis(data.resumen);
      renderActividad(data.actividad, data.resumen);
      renderDesglose(data);
      renderRecientes(data.recientes);
      if (user.rol === 'administrador') renderAdminSide(data);
      else if (user.rol === 'empleado' && data.empleado) renderEmpleadoSide(data.empleado);
      else renderClienteSide();
    } catch (err) {
      toast(err.message, 'error');
      $('#kpis').innerHTML = `<div class="card" style="grid-column:1/-1">${empty('No se pudo cargar el panel', err.message, 'alert')}</div>`;
    }
  }

  const subs = {
    administrador: 'Clientes, solicitudes y equipo técnico de los últimos 30 días.',
    empleado: 'Tus solicitudes asignadas y tu disponibilidad.',
    cliente: 'El estado de tus solicitudes de servicio.',
  };
  $('#subtitulo').textContent = subs[user.rol];
  if (user.rol === 'administrador') {
    $('#headActions').innerHTML = `<a class="btn" href="reportes.php">${icon('chart')} Reportes</a>`;
  }
  if (user.rol !== 'empleado') {
    $('#headActions').insertAdjacentHTML('beforeend', `<a class="btn btn-primary" href="solicitudes.php?nueva=1" data-shortcut-new>${icon('plus')} Nueva solicitud <span class="kbd">N</span></a>`);
  }
  load();
})();
