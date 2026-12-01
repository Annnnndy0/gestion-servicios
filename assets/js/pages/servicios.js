/* Catálogo de servicios (administrador) */
'use strict';

(() => {
  const { $, api, esc, icon, fmt, badge, empty, skeletonRows, toast, openModal, closeModal,
    confirmAction, fillForm, resetForm, submitForm } = App;

  const tbody = $('#tbody');
  const form = $('#servicioForm');
  let servicios = [];

  async function load() {
    tbody.innerHTML = skeletonRows(5);
    try {
      ({ data: servicios } = await api('api/servicios.php'));
      tbody.innerHTML = servicios.length ? servicios.map((s) => {
        const activo = Number(s.activo) === 1;
        return `
        <tr class="${activo ? '' : 'is-inactive'}" data-id="${s.id}">
          <td class="td-main"><div class="cell-main">${esc(s.nombre)}</div><div class="cell-sub">${esc(s.descripcion || '')}</div></td>
          <td data-label="Precio" class="num">${fmt.money(s.precio)}</td>
          <td data-label="Solicitudes" class="num">${s.total_solicitudes}</td>
          <td data-label="Estado">${badge(activo ? 'Activo' : 'Inactivo')}</td>
          <td data-label="Acciones"><div class="actions">
            <button class="btn btn-ghost btn-icon btn-sm" data-action="editar" title="Editar" aria-label="Editar ${esc(s.nombre)}">${icon('edit')}</button>
            <button class="btn btn-ghost btn-icon btn-sm" data-action="estado" title="${activo ? 'Desactivar' : 'Activar'}" aria-label="${activo ? 'Desactivar' : 'Activar'} ${esc(s.nombre)}">${icon('power')}</button>
            <button class="btn btn-ghost btn-icon btn-sm" data-action="eliminar" title="Eliminar" aria-label="Eliminar ${esc(s.nombre)}" style="color:var(--danger)">${icon('trash')}</button>
          </div></td>
        </tr>`;
      }).join('') : `<tr><td colspan="5">${empty('Aún no hay servicios', 'Crea el primero con el botón "Nuevo servicio".', 'tool')}</td></tr>`;
    } catch (err) {
      tbody.innerHTML = `<tr><td colspan="5">${empty('No se pudo cargar el catálogo', err.message, 'alert')}</td></tr>`;
    }
  }

  function abrir(s = null) {
    resetForm(form);
    $('#servicioTitle').textContent = s ? 'Editar servicio' : 'Nuevo servicio';
    if (s) fillForm(form, s);
    openModal('servicioModal');
  }

  tbody.addEventListener('click', async (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    const s = servicios.find((x) => String(x.id) === btn.closest('tr').dataset.id);
    const accion = btn.dataset.action;
    if (accion === 'editar') return abrir(s);

    const activo = Number(s.activo) === 1;
    const ok = await confirmAction(accion === 'eliminar'
      ? { title: 'Eliminar servicio', text: `¿Eliminar "${s.nombre}"? Si tiene solicitudes asociadas solo se desactivará.`, confirmText: 'Eliminar' }
      : { title: activo ? 'Desactivar servicio' : 'Activar servicio', text: activo ? 'Los clientes ya no podrán solicitarlo.' : 'Volverá a estar disponible para solicitudes.', confirmText: activo ? 'Desactivar' : 'Activar', danger: activo });
    if (!ok) return;
    try {
      const r = accion === 'eliminar'
        ? await api(`api/servicios.php?id=${s.id}`, { method: 'DELETE' })
        : await api(`api/servicios.php?id=${s.id}`, { method: 'PATCH', body: { activo: !activo } });
      toast(r.message);
      load();
    } catch (err) { toast(err.message, 'error'); }
  });

  $('#btnNuevo').addEventListener('click', () => abrir());
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = form.elements.id.value;
    const r = await submitForm(form, { url: id ? `api/servicios.php?id=${id}` : 'api/servicios.php', method: id ? 'PUT' : 'POST' });
    if (r) { closeModal('servicioModal'); toast(r.message); load(); }
  });

  load();
})();
