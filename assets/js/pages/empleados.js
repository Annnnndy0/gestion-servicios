/* Gestión de empleados: especialidades, disponibilidad y solicitudes asignadas */
'use strict';

(() => {
  const { $, $$, api, esc, icon, fmt, badge, prio, empty, skeletonRows, toast, openModal, closeModal,
    confirmAction, fillForm, resetForm, submitForm, debounce } = App;

  const tbody = $('#tbody');
  const form = $('#empleadoForm');
  let empleados = [];
  let filtroEstado = '';

  async function loadEspecialidades() {
    try {
      const { data } = await api('api/empleados.php', { params: { especialidades: 1 } });
      const sel = $('#fEspecialidad');
      const actual = sel.value;
      sel.innerHTML = '<option value="">Todas las especialidades</option>' + data.map((e) => `<option>${esc(e)}</option>`).join('');
      sel.value = actual;
      $('#especialidadesList').innerHTML = data.map((e) => `<option value="${esc(e)}">`).join('');
    } catch { /* el filtro es opcional */ }
  }

  async function load() {
    tbody.innerHTML = skeletonRows(7);
    try {
      const { data } = await api('api/empleados.php', {
        params: { q: $('#q').value.trim(), especialidad: $('#fEspecialidad').value, estado: filtroEstado },
      });
      empleados = data;
      render();
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="7">${empty('No se pudieron cargar los empleados', err.message, 'alert')}</td></tr>`;
    }
  }

  function render() {
    $('#count').textContent = `${empleados.length} ${empleados.length === 1 ? 'empleado' : 'empleados'}`;
    if (!empleados.length) {
      tbody.innerHTML = `<tr><td colspan="7">${empty('No hay empleados con estos filtros', '', 'briefcase')}</td></tr>`;
      return;
    }
    tbody.innerHTML = empleados.map((e) => `
      <tr class="${e.estado === 'Inactivo' ? 'is-inactive' : ''}" data-id="${e.id}">
        <td class="td-main"><div class="who"><span class="avatar sm">${esc(App.initials(e.nombre))}</span>
          <div><div class="cell-main">${esc(e.nombre)}</div><div class="cell-sub">${esc(e.correo)}</div></div></div></td>
        <td data-label="Especialidad">${esc(e.especialidad)}</td>
        <td data-label="Teléfono" class="nowrap">${esc(e.telefono || '—')}</td>
        <td data-label="Activas" class="num">${e.activas}</td>
        <td data-label="Finalizadas" class="num">${e.finalizadas}</td>
        <td data-label="Disponibilidad">${badge(e.estado)}</td>
        <td data-label="Acciones"><div class="actions">
          <button class="btn btn-ghost btn-icon btn-sm" data-action="ver" title="Solicitudes asignadas" aria-label="Ver solicitudes de ${esc(e.nombre)}">${icon('eye')}</button>
          <button class="btn btn-ghost btn-icon btn-sm" data-action="editar" title="Editar" aria-label="Editar ${esc(e.nombre)}">${icon('edit')}</button>
          ${e.estado !== 'Inactivo' ? `<button class="btn btn-ghost btn-icon btn-sm" data-action="desactivar" title="Desactivar" aria-label="Desactivar ${esc(e.nombre)}" style="color:var(--danger)">${icon('power')}</button>` : ''}
        </div></td>
      </tr>`).join('');
  }

  function abrirFormulario(emp = null) {
    resetForm(form);
    const pass = form.elements.password;
    $('#empleadoTitle').textContent = emp ? 'Editar empleado' : 'Nuevo empleado';
    // Al editar la contraseña es opcional
    pass.dataset.rules = emp ? 'password' : 'required|password';
    $('#passLabel').innerHTML = emp ? 'Nueva contraseña' : 'Contraseña <span class="req">*</span>';
    $('#passHint').textContent = emp ? 'Déjala vacía para mantener la actual.' : 'Mínimo 8 caracteres, mayúscula, minúscula y número.';
    if (emp) fillForm(form, emp);
    openModal('empleadoModal');
  }

  async function verDetalle(id) {
    const body = $('#detalleBody');
    body.innerHTML = '<div class="skeleton" style="height:120px"></div>';
    openModal('detalleModal');
    try {
      const { data: e } = await api('api/empleados.php', { params: { id } });
      $('#detalleTitle').textContent = e.nombre;
      $('#detalleSub').textContent = `${e.especialidad} · ${e.correo}`;
      const abiertas = e.solicitudes.filter((s) => s.estado !== 'Finalizada');
      body.innerHTML = `
        <dl class="detail-grid">
          <div><dt>Disponibilidad</dt><dd>${badge(e.estado)}</dd></div>
          <div><dt>Ingreso</dt><dd>${fmt.date(e.fecha_ingreso)}</dd></div>
          <div><dt>Último acceso</dt><dd>${fmt.relative(e.ultimo_acceso)}</dd></div>
          <div><dt>Asignadas</dt><dd>${e.solicitudes.length}</dd></div>
          <div><dt>Abiertas</dt><dd>${abiertas.length}</dd></div>
          <div><dt>Finalizadas</dt><dd>${e.finalizadas}</dd></div>
        </dl>
        <h4 class="section-title">Solicitudes asignadas</h4>
        ${e.solicitudes.length ? `<div class="table-wrap"><table class="table responsive table-clickable"><thead><tr>
          <th>Solicitud</th><th>Cliente</th><th>Prioridad</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>
          ${e.solicitudes.map((s) => `<tr data-sol="${s.id}">
            <td class="td-main"><div class="cell-main">#${s.id} · ${esc(s.servicio)}</div></td>
            <td data-label="Cliente">${esc(s.cliente)}</td>
            <td data-label="Prioridad">${prio(s.prioridad)}</td>
            <td data-label="Estado">${badge(s.estado)}</td>
            <td data-label="Fecha" class="nowrap">${fmt.date(s.fecha)}</td></tr>`).join('')}
          </tbody></table></div>` : empty('Sin solicitudes asignadas')}`;
      body.querySelectorAll('[data-sol]').forEach((tr) => tr.addEventListener('click', () => {
        window.location.href = `solicitudes.php?ver=${tr.dataset.sol}`;
      }));
    } catch (err) {
      body.innerHTML = empty('No se pudo cargar el empleado', err.message, 'alert');
    }
  }

  async function desactivar(emp) {
    const ok = await confirmAction({
      title: 'Desactivar empleado',
      text: `${emp.nombre} no podrá iniciar sesión ni recibir nuevas asignaciones. Sus solicitudes e historial se conservan.`,
      confirmText: 'Desactivar',
    });
    if (!ok) return;
    try {
      const r = await api(`api/empleados.php?id=${emp.id}`, { method: 'DELETE' });
      toast(r.message);
      load();
    } catch (err) { toast(err.message, 'error'); }
  }

  // ---- Eventos
  $('#btnNuevo').addEventListener('click', () => abrirFormulario());
  $('#q').addEventListener('input', debounce(load, 300));
  $('#fEspecialidad').addEventListener('change', load);
  $$('#fEstado .chip').forEach((chip) => chip.addEventListener('click', () => {
    filtroEstado = chip.dataset.estado;
    $$('#fEstado .chip').forEach((c) => c.setAttribute('aria-pressed', String(c === chip)));
    load();
  }));

  tbody.addEventListener('click', (ev) => {
    const btn = ev.target.closest('[data-action]');
    if (!btn) return;
    const emp = empleados.find((x) => String(x.id) === btn.closest('tr').dataset.id);
    ({ ver: () => verDetalle(emp.id), editar: () => abrirFormulario(emp), desactivar: () => desactivar(emp) })[btn.dataset.action]();
  });

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const id = form.elements.id.value;
    const r = await submitForm(form, { url: id ? `api/empleados.php?id=${id}` : 'api/empleados.php', method: id ? 'PUT' : 'POST' });
    if (r) {
      closeModal('empleadoModal');
      toast(r.message);
      loadEspecialidades();
      load();
    }
  });

  loadEspecialidades();
  load();
})();
