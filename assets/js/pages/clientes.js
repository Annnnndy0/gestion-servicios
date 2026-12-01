/* Gestión de clientes: listado, búsqueda dinámica, CRUD e historial */
'use strict';

(() => {
  const { $, api, esc, icon, fmt, badge, prio, empty, skeletonRows, toast, openModal, closeModal,
    confirmAction, fillForm, resetForm, submitForm, isAdmin, debounce } = App;

  const tbody = $('#tbody');
  const form = $('#clienteForm');
  let clientes = [];

  async function load() {
    tbody.innerHTML = skeletonRows(7);
    try {
      const { data } = await api('api/clientes.php', { params: { q: $('#q').value.trim(), estado: $('#fEstado').value } });
      clientes = data;
      render();
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="7">${empty('No se pudieron cargar los clientes', err.message, 'alert')}</td></tr>`;
    }
  }

  function render() {
    $('#count').textContent = `${clientes.length} ${clientes.length === 1 ? 'cliente' : 'clientes'}`;
    if (!clientes.length) {
      tbody.innerHTML = `<tr><td colspan="7">${empty('No hay clientes que coincidan', 'Prueba con otro término de búsqueda o registra uno nuevo.', 'users')}</td></tr>`;
      return;
    }
    tbody.innerHTML = clientes.map((c) => {
      const activo = Number(c.activo) === 1;
      return `
      <tr class="${activo ? '' : 'is-inactive'}" data-id="${c.id}">
        <td class="td-main">
          <div class="who"><span class="avatar sm">${esc(App.initials(c.nombre))}</span>
          <div><div class="cell-main">${esc(c.nombre)}</div><div class="cell-sub">${esc(c.correo || 'Sin correo')}</div></div></div>
        </td>
        <td data-label="Identificación">${esc(c.identificacion)}</td>
        <td data-label="Teléfono" class="nowrap">${esc(c.telefono)}</td>
        <td data-label="Dirección" class="hide-sm"><span class="clamp">${esc(c.direccion || '—')}</span></td>
        <td data-label="Solicitudes" class="num">${c.total_solicitudes}${Number(c.solicitudes_abiertas) ? ` <span class="cell-sub">(${c.solicitudes_abiertas} abiertas)</span>` : ''}</td>
        <td data-label="Estado">${badge(activo ? 'Activo' : 'Inactivo')}</td>
        <td data-label="Acciones"><div class="actions">
          <button class="btn btn-ghost btn-icon btn-sm" data-action="ver" title="Ver historial" aria-label="Ver historial de ${esc(c.nombre)}">${icon('eye')}</button>
          <button class="btn btn-ghost btn-icon btn-sm" data-action="editar" title="Editar" aria-label="Editar ${esc(c.nombre)}">${icon('edit')}</button>
          ${isAdmin() ? `
          <button class="btn btn-ghost btn-icon btn-sm" data-action="estado" title="${activo ? 'Desactivar' : 'Activar'}" aria-label="${activo ? 'Desactivar' : 'Activar'} ${esc(c.nombre)}">${icon('power')}</button>
          <button class="btn btn-ghost btn-icon btn-sm" data-action="eliminar" title="Eliminar" aria-label="Eliminar ${esc(c.nombre)}" style="color:var(--danger)">${icon('trash')}</button>` : ''}
        </div></td>
      </tr>`;
    }).join('');
  }

  function abrirFormulario(cliente = null) {
    resetForm(form);
    $('#clienteTitle').textContent = cliente ? 'Editar cliente' : 'Nuevo cliente';
    if (cliente) fillForm(form, cliente);
    openModal('clienteModal');
  }

  async function verDetalle(id) {
    const body = $('#detalleBody');
    body.innerHTML = '<div class="skeleton" style="height:120px"></div>';
    openModal('detalleModal');
    try {
      const { data: c } = await api('api/clientes.php', { params: { id } });
      $('#detalleTitle').textContent = c.nombre;
      $('#detalleSub').textContent = `Cliente desde ${fmt.date(c.creado_en)}`;
      body.innerHTML = `
        <dl class="detail-grid">
          <div><dt>Identificación</dt><dd>${esc(c.identificacion)}</dd></div>
          <div><dt>Teléfono</dt><dd>${esc(c.telefono)}</dd></div>
          <div><dt>Correo</dt><dd>${esc(c.correo || '—')}</dd></div>
          <div><dt>Dirección</dt><dd>${esc(c.direccion || '—')}</dd></div>
          <div><dt>Cuenta web</dt><dd>${c.usuario_id ? 'Sí' : 'No'}</dd></div>
          <div><dt>Estado</dt><dd>${badge(Number(c.activo) ? 'Activo' : 'Inactivo')}</dd></div>
        </dl>
        <h4 class="section-title">Historial de servicios (${c.solicitudes.length})</h4>
        ${c.solicitudes.length ? `<div class="table-wrap"><table class="table responsive table-clickable"><thead><tr>
          <th>Solicitud</th><th>Técnico</th><th>Prioridad</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>
          ${c.solicitudes.map((s) => `<tr data-sol="${s.id}">
            <td class="td-main"><div class="cell-main">#${s.id} · ${esc(s.servicio)}</div><div class="cell-sub clamp">${esc(s.descripcion)}</div></td>
            <td data-label="Técnico">${esc(s.empleado || 'Sin asignar')}</td>
            <td data-label="Prioridad">${prio(s.prioridad)}</td>
            <td data-label="Estado">${badge(s.estado)}</td>
            <td data-label="Fecha" class="nowrap">${fmt.date(s.fecha)}</td></tr>`).join('')}
          </tbody></table></div>` : empty('Este cliente aún no tiene solicitudes')}`;
      body.querySelectorAll('[data-sol]').forEach((tr) => tr.addEventListener('click', () => {
        window.location.href = `solicitudes.php?ver=${tr.dataset.sol}`;
      }));
    } catch (err) {
      body.innerHTML = empty('No se pudo cargar el cliente', err.message, 'alert');
    }
  }

  async function cambiarEstado(c) {
    const activar = Number(c.activo) !== 1;
    const ok = await confirmAction({
      title: activar ? 'Activar cliente' : 'Desactivar cliente',
      text: activar ? `${c.nombre} podrá recibir nuevas solicitudes.` : `${c.nombre} no aparecerá al crear solicitudes y, si tiene cuenta, no podrá iniciar sesión.`,
      confirmText: activar ? 'Activar' : 'Desactivar',
      danger: !activar,
    });
    if (!ok) return;
    try {
      const r = await api(`api/clientes.php?id=${c.id}`, { method: 'PATCH', body: { activo: activar } });
      toast(r.message);
      load();
    } catch (err) { toast(err.message, 'error'); }
  }

  async function eliminar(c) {
    const ok = await confirmAction({
      title: 'Eliminar cliente',
      text: `¿Eliminar a "${c.nombre}"? Si tiene solicitudes registradas se desactivará para conservar su historial. Esta acción no se puede deshacer.`,
      confirmText: 'Eliminar',
    });
    if (!ok) return;
    try {
      const r = await api(`api/clientes.php?id=${c.id}`, { method: 'DELETE' });
      toast(r.message, r.data.resultado === 'eliminado' ? 'success' : 'info');
      load();
    } catch (err) { toast(err.message, 'error'); }
  }

  // ---- Eventos
  $('#btnNuevo').addEventListener('click', () => abrirFormulario());
  $('#q').addEventListener('input', debounce(load, 300));
  $('#fEstado').addEventListener('change', load);

  tbody.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const c = clientes.find((x) => String(x.id) === btn.closest('tr').dataset.id);
    ({ ver: () => verDetalle(c.id), editar: () => abrirFormulario(c), estado: () => cambiarEstado(c), eliminar: () => eliminar(c) })[btn.dataset.action]();
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = form.elements.id.value;
    const r = await submitForm(form, { url: id ? `api/clientes.php?id=${id}` : 'api/clientes.php', method: id ? 'PUT' : 'POST' });
    if (r) {
      closeModal('clienteModal');
      toast(r.message);
      load();
    }
  });

  load();
})();
