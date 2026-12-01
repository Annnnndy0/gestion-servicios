/* Gestión de solicitudes: filtros, creación, asignación, estados e historial */
'use strict';

(() => {
  const { $, api, esc, icon, fmt, badge, prio, empty, skeletonRows, toast, openModal, closeModal,
    confirmAction, fillForm, resetForm, submitForm, fillSelect, debounce, isAdmin, isCliente, isEmpleado, user } = App;

  const tbody = $('#tbody');
  const form = $('#solicitudForm');
  let todas = [];          // resultado del servidor (sin filtro de estado)
  let filtroEstado = '';   // filtro de estado aplicado en el navegador
  let empleadosOpts = [];

  /* ------------------------------------------------------ Catálogos */
  async function loadCatalogos() {
    const tareas = [api('api/servicios.php', { params: { activos: 1 } }).then(({ data }) => {
      fillSelect($('#s_servicio'), data, { placeholder: 'Selecciona un servicio', label: (s) => `${s.nombre} · ${fmt.money(s.precio)}` });
      fillSelect($('#fServicio'), data, { placeholder: 'Todos los servicios' });
    })];
    if (!isCliente()) {
      tareas.push(api('api/clientes.php', { params: { opciones: 1 } }).then(({ data }) => {
        fillSelect($('#s_cliente'), data, { placeholder: 'Selecciona un cliente', label: (c) => `${c.nombre} · ${c.identificacion}` });
      }));
    }
    if (isAdmin()) {
      tareas.push(api('api/empleados.php', { params: { opciones: 1 } }).then(({ data }) => {
        empleadosOpts = data;
        const label = (e) => `${e.nombre} · ${e.especialidad} (${e.estado}, ${e.activas} activas)`;
        fillSelect($('#s_empleado'), data, { placeholder: 'Sin asignar por ahora', label });
        $('#fEmpleado').insertAdjacentHTML('beforeend', data.map((e) => `<option value="${e.id}">${esc(e.nombre)}</option>`).join(''));
      }));
    }
    await Promise.allSettled(tareas);
  }

  /* --------------------------------------------------------- Listado */
  function params() {
    const p = {
      q: $('#q').value.trim(),
      prioridad: $('#fPrioridad').value,
      servicio_id: $('#fServicio').value,
      desde: $('#fDesde').value,
      hasta: $('#fHasta').value,
    };
    const emp = $('#fEmpleado');
    if (emp) {
      if (emp.value === 'sin') p.sin_asignar = 1;
      else p.empleado_id = emp.value;
    }
    return p;
  }

  async function load() {
    tbody.innerHTML = skeletonRows(7);
    try {
      ({ data: todas } = await api('api/solicitudes.php', { params: params() }));
      render();
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="7">${empty('No se pudieron cargar las solicitudes', err.message, 'alert')}</td></tr>`;
    }
  }

  function renderChips() {
    const counts = Object.fromEntries(ESTADOS.map((e) => [e, todas.filter((s) => s.estado === e).length]));
    $('#chipsEstado').innerHTML = [['', 'Todas', todas.length], ...ESTADOS.map((e) => [e, e, counts[e]])]
      .map(([val, label, n]) => `<button type="button" class="chip" data-estado="${esc(val)}" aria-pressed="${filtroEstado === val}">${esc(label)} <span class="count">${n}</span></button>`)
      .join('');
  }

  function render() {
    renderChips();
    const rows = filtroEstado ? todas.filter((s) => s.estado === filtroEstado) : todas;
    $('#count').textContent = `${rows.length} ${rows.length === 1 ? 'solicitud' : 'solicitudes'}`;
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="7">${empty('No hay solicitudes con estos filtros', isCliente() ? 'Crea una nueva solicitud cuando necesites un servicio.' : '', 'clipboard')}</td></tr>`;
      return;
    }
    tbody.innerHTML = rows.map((s) => `
      <tr data-id="${s.id}">
        <td class="td-main"><div class="cell-main">#${s.id} · ${esc(s.servicio)}</div><div class="cell-sub clamp">${esc(s.descripcion)}</div></td>
        <td data-label="Cliente">${esc(s.cliente)}</td>
        <td data-label="Técnico">${s.empleado ? esc(s.empleado) : '<span class="muted">Sin asignar</span>'}</td>
        <td data-label="Prioridad">${prio(s.prioridad)}</td>
        <td data-label="Estado">${badge(s.estado)}</td>
        <td data-label="Fecha" class="nowrap"><div>${fmt.date(s.fecha)}</div><div class="cell-sub">${esc(s.canal)}</div></td>
        <td data-label="Acciones"><div class="actions">
          <button class="btn btn-ghost btn-icon btn-sm" data-action="ver" title="Ver detalle" aria-label="Ver solicitud ${s.id}">${icon('eye')}</button>
          ${isAdmin() ? `
          <button class="btn btn-ghost btn-icon btn-sm" data-action="editar" title="Editar" aria-label="Editar solicitud ${s.id}">${icon('edit')}</button>
          <button class="btn btn-ghost btn-icon btn-sm" data-action="eliminar" title="Eliminar" aria-label="Eliminar solicitud ${s.id}" style="color:var(--danger)">${icon('trash')}</button>` : ''}
        </div></td>
      </tr>`).join('');
  }

  /* ---------------------------------------------------- Formulario */
  function abrirFormulario(s = null) {
    resetForm(form);
    $('#solicitudTitle').textContent = s ? `Editar solicitud #${s.id}` : 'Nueva solicitud';
    $('#solicitudSub').textContent = s ? 'Actualiza los datos de la solicitud.' : 'Describe el servicio requerido.';
    if (isAdmin()) $('#campoEmpleado').hidden = !!s; // la reasignación se hace desde el detalle
    form.elements.prioridad.value = 'Media';
    if (s) fillForm(form, s);
    $('#descCount').textContent = form.elements.descripcion.value.length;
    openModal('solicitudModal');
  }

  form.elements.descripcion.addEventListener('input', (e) => { $('#descCount').textContent = e.target.value.length; });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = form.elements.id.value;
    const r = await submitForm(form, { url: id ? `api/solicitudes.php?id=${id}` : 'api/solicitudes.php', method: id ? 'PUT' : 'POST' });
    if (r) {
      closeModal('solicitudModal');
      toast(r.message);
      await load();
      if (!id) verDetalle(r.data.id);
    }
  });

  /* --------------------------------------------------------- Detalle */
  async function verDetalle(id) {
    const body = $('#detalleBody');
    body.innerHTML = '<div class="skeleton" style="height:160px"></div>';
    if (!$('#detalleModal').open) openModal('detalleModal');
    try {
      const { data: s } = await api('api/solicitudes.php', { params: { id } });
      $('#detalleTitle').innerHTML = `Solicitud #${s.id} ${badge(s.estado)}`;
      $('#detalleSub').textContent = `${s.servicio} · registrada ${fmt.dateTime(s.fecha)} vía ${s.canal.toLowerCase()}`;

      const puedeEstado = isAdmin() || (isEmpleado() && Number(s.empleado_id) === Number(user.empleado_id));
      body.innerHTML = `
        <dl class="detail-grid">
          <div><dt>Cliente</dt><dd>${esc(s.cliente)}</dd></div>
          <div><dt>Teléfono</dt><dd>${esc(s.cliente_telefono)}</dd></div>
          <div><dt>Identificación</dt><dd>${esc(s.cliente_identificacion)}</dd></div>
          <div><dt>Técnico</dt><dd>${esc(s.empleado || 'Sin asignar')}</dd></div>
          <div><dt>Prioridad</dt><dd>${prio(s.prioridad)}</dd></div>
          <div><dt>Precio base</dt><dd>${fmt.money(s.precio)}</dd></div>
          ${s.fecha_finalizacion ? `<div><dt>Finalizada</dt><dd>${fmt.dateTime(s.fecha_finalizacion)}</dd></div>` : ''}
        </dl>
        <div class="detail-desc">${esc(s.descripcion)}</div>

        ${isAdmin() ? `
        <form class="inline-form" id="asignarForm">
          <div class="field"><label for="d_emp">Empleado responsable</label>
            <select id="d_emp" name="empleado_id"><option value="">Sin asignar</option>
              ${empleadosOpts.map((e) => `<option value="${e.id}" ${Number(e.id) === Number(s.empleado_id) ? 'selected' : ''}>${esc(e.nombre)} · ${esc(e.especialidad)} (${esc(e.estado)})</option>`).join('')}
            </select><span class="error-msg"></span></div>
          <div class="muted" style="font-size:12.5px">Los empleados disponibles y con menos carga aparecen primero.</div>
          <button class="btn" type="submit">${icon('user-check')} Asignar</button>
        </form>` : ''}

        ${puedeEstado ? `
        <form class="inline-form" id="estadoForm" data-validate>
          <div class="field"><label for="d_estado">Nuevo estado</label>
            <select id="d_estado" name="estado" data-rules="required">
              ${ESTADOS.map((e) => `<option ${e === s.estado ? 'selected' : ''}>${e}</option>`).join('')}
            </select><span class="error-msg"></span></div>
          <div class="field"><label for="d_com">Comentario</label>
            <input id="d_com" name="comentario" maxlength="255" placeholder="Ej. Se reemplazó la fuente de poder" data-rules="max:255">
            <span class="error-msg"></span></div>
          <button class="btn btn-primary" type="submit">${icon('check')} Actualizar</button>
        </form>` : ''}

        <h4 class="section-title">Historial de la solicitud</h4>
        <ol class="timeline">
          ${s.historial.map((h) => `
            <li>
              <div class="t-head">${h.estado_anterior && h.estado_anterior !== h.estado_nuevo ? `${badge(h.estado_anterior)} ${icon('arrow-right')} ` : ''}${badge(h.estado_nuevo)}</div>
              <div class="t-meta">${esc(h.usuario || 'Usuario eliminado')} · ${esc(h.rol || '')} · ${fmt.dateTime(h.fecha)}</div>
              ${h.comentario ? `<div class="t-text">${esc(h.comentario)}</div>` : ''}
            </li>`).join('')}
        </ol>`;

      const fe = $('#estadoForm', body);
      if (fe) {
        Validation.attach(fe);
        fe.addEventListener('submit', async (ev) => {
          ev.preventDefault();
          if (fe.elements.estado.value === 'Finalizada') {
            const ok = await confirmAction({ title: 'Finalizar solicitud', text: '¿Confirmas que el servicio fue completado?', confirmText: 'Finalizar', danger: false });
            if (!ok) return;
          }
          const r = await submitForm(fe, { url: `api/solicitudes.php?id=${s.id}&accion=estado`, method: 'PATCH' });
          if (r) { toast(r.message); verDetalle(s.id); load(); }
        });
      }
      const fa = $('#asignarForm', body);
      if (fa) {
        fa.addEventListener('submit', async (ev) => {
          ev.preventDefault();
          const r = await submitForm(fa, { url: `api/solicitudes.php?id=${s.id}&accion=asignar`, method: 'PATCH' });
          if (r) { toast(r.message); verDetalle(s.id); load(); }
        });
      }
    } catch (err) {
      body.innerHTML = empty('No se pudo abrir la solicitud', err.message, 'alert');
    }
  }

  async function eliminar(s) {
    const ok = await confirmAction({
      title: `Eliminar solicitud #${s.id}`,
      text: 'Se eliminará la solicitud y todo su historial. Esta acción no se puede deshacer.',
      confirmText: 'Eliminar',
    });
    if (!ok) return;
    try {
      const r = await api(`api/solicitudes.php?id=${s.id}`, { method: 'DELETE' });
      toast(r.message);
      load();
    } catch (err) { toast(err.message, 'error'); }
  }

  /* --------------------------------------------------------- Eventos */
  tbody.addEventListener('click', (e) => {
    const tr = e.target.closest('tr[data-id]');
    if (!tr) return;
    const s = todas.find((x) => String(x.id) === tr.dataset.id);
    const btn = e.target.closest('[data-action]');
    const accion = btn ? btn.dataset.action : 'ver';
    ({ ver: () => verDetalle(s.id), editar: () => abrirFormulario(s), eliminar: () => eliminar(s) })[accion]();
  });

  $('#chipsEstado').addEventListener('click', (e) => {
    const chip = e.target.closest('.chip');
    if (!chip) return;
    filtroEstado = chip.dataset.estado;
    render();
  });

  $('#q').addEventListener('input', debounce(load, 300));
  ['#fPrioridad', '#fServicio', '#fEmpleado', '#fDesde', '#fHasta'].forEach((sel) => {
    const el = $(sel);
    if (el) el.addEventListener('change', load);
  });
  $('#btnLimpiar').addEventListener('click', () => {
    ['#q', '#fPrioridad', '#fServicio', '#fEmpleado', '#fDesde', '#fHasta'].forEach((sel) => { const el = $(sel); if (el) el.value = ''; });
    filtroEstado = '';
    load();
  });
  $('#btnNueva').addEventListener('click', () => abrirFormulario());

  const exportar = $('#btnExportar');
  if (exportar) {
    exportar.addEventListener('click', () => {
      const rows = filtroEstado ? todas.filter((s) => s.estado === filtroEstado) : todas;
      App.downloadCSV(`solicitudes_${new Date().toISOString().slice(0, 10)}.csv`, rows, [
        { label: 'ID', value: 'id' }, { label: 'Fecha', value: 'fecha' }, { label: 'Cliente', value: 'cliente' },
        { label: 'Servicio', value: 'servicio' }, { label: 'Técnico', value: (r) => r.empleado || 'Sin asignar' },
        { label: 'Prioridad', value: 'prioridad' }, { label: 'Estado', value: 'estado' }, { label: 'Canal', value: 'canal' },
        { label: 'Descripción', value: 'descripcion' }, { label: 'Finalizada', value: 'fecha_finalizacion' },
      ]);
    });
  }

  // Parámetros de la URL: ?ver=ID abre el detalle, ?nueva=1 abre el formulario
  (async () => {
    await loadCatalogos();
    await load();
    const url = new URLSearchParams(window.location.search);
    if (url.get('ver')) verDetalle(url.get('ver'));
    if (url.get('nueva')) abrirFormulario();
    if (url.toString()) history.replaceState(null, '', 'solicitudes.php');
  })();
})();
