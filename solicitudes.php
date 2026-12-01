<?php
require __DIR__ . '/app/bootstrap.php';
$user = Auth::requirePage();
$esAdmin = Auth::is(Auth::ADMIN);
$esCliente = Auth::is(Auth::CLIENTE);
$pageTitle = $esCliente ? 'Mis solicitudes' : (Auth::is(Auth::EMPLEADO) ? 'Mis asignaciones' : 'Solicitudes');
$active = 'solicitudes';
$crumb = 'Gestión';
$scripts = ['solicitudes.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h2><?= e($pageTitle) ?></h2>
    <p><?= $esCliente ? 'Crea solicitudes de servicio y sigue su estado.' : 'Registra, asigna y da seguimiento a las solicitudes de servicio.' ?></p>
  </div>
  <div class="flex wrap">
    <?php if (!$esCliente): ?>
      <button class="btn" id="btnExportar" type="button"><?= icon('download') ?> Exportar CSV</button>
    <?php endif; ?>
    <button class="btn btn-primary" id="btnNueva" type="button" data-shortcut-new><?= icon('plus') ?> Nueva solicitud <span class="kbd">N</span></button>
  </div>
</div>

<div class="chips" id="chipsEstado" role="group" aria-label="Filtrar por estado" style="margin-bottom:8px"></div>

<section class="card">
  <div class="toolbar">
    <label class="search">
      <span class="sr-only">Buscar solicitudes</span>
      <?= icon('search') ?>
      <input type="search" id="q" placeholder="Buscar por #, cliente, servicio o descripción…" autocomplete="off">
    </label>
    <label><span class="sr-only">Prioridad</span>
      <select id="fPrioridad"><option value="">Toda prioridad</option><option>Urgente</option><option>Alta</option><option>Media</option><option>Baja</option></select>
    </label>
    <label><span class="sr-only">Servicio</span><select id="fServicio"><option value="">Todos los servicios</option></select></label>
    <?php if ($esAdmin): ?>
      <label><span class="sr-only">Empleado</span><select id="fEmpleado"><option value="">Todos los técnicos</option><option value="sin">Sin asignar</option></select></label>
    <?php endif; ?>
    <label><span class="sr-only">Desde</span><input type="date" id="fDesde" title="Desde"></label>
    <label><span class="sr-only">Hasta</span><input type="date" id="fHasta" title="Hasta"></label>
    <button class="btn btn-ghost btn-sm" id="btnLimpiar" type="button">Limpiar</button>
    <span class="result-count" id="count" aria-live="polite"></span>
  </div>
  <div class="table-wrap">
    <table class="table responsive table-clickable">
      <thead>
        <tr><th>Solicitud</th><th>Cliente</th><th>Técnico</th><th>Prioridad</th><th>Estado</th><th>Fecha</th><th class="text-right">Acciones</th></tr>
      </thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</section>

<!-- Crear / editar solicitud -->
<dialog class="modal" id="solicitudModal" aria-labelledby="solicitudTitle">
  <form id="solicitudForm" data-validate>
    <div class="modal-head">
      <div><h3 id="solicitudTitle">Nueva solicitud</h3><p id="solicitudSub">Describe el servicio requerido.</p></div>
      <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Cerrar"><?= icon('x') ?></button>
    </div>
    <div class="modal-body">
      <div class="form-alert" role="alert" style="margin-bottom:12px"></div>
      <input type="hidden" name="id">
      <div class="form-grid">
        <?php if (!$esCliente): ?>
        <div class="field full">
          <label for="s_cliente">Cliente <span class="req">*</span></label>
          <select id="s_cliente" name="cliente_id" data-rules="required"></select>
          <span class="hint">¿No está en la lista? <a href="clientes.php">Regístralo primero</a>.</span>
          <span class="error-msg"></span>
        </div>
        <?php endif; ?>
        <div class="field <?= $esCliente ? 'full' : '' ?>">
          <label for="s_servicio">Servicio <span class="req">*</span></label>
          <select id="s_servicio" name="servicio_id" data-rules="required"></select>
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="s_prioridad">Prioridad <span class="req">*</span></label>
          <select id="s_prioridad" name="prioridad" data-rules="required">
            <option>Baja</option><option selected>Media</option><option>Alta</option><option>Urgente</option>
          </select>
          <span class="error-msg"></span>
        </div>
        <?php if (!$esCliente): ?>
        <div class="field">
          <label for="s_canal">Canal de recepción <span class="req">*</span></label>
          <select id="s_canal" name="canal" data-rules="required">
            <option>Llamada</option><option>Mensaje</option><option>Presencial</option><option>Web</option>
          </select>
          <span class="error-msg"></span>
        </div>
        <?php else: ?>
          <input type="hidden" name="canal" value="Web">
        <?php endif; ?>
        <?php if ($esAdmin): ?>
        <div class="field" id="campoEmpleado">
          <label for="s_empleado">Empleado responsable</label>
          <select id="s_empleado" name="empleado_id"></select>
          <span class="error-msg"></span>
        </div>
        <?php endif; ?>
        <div class="field full">
          <label for="s_desc">Descripción del problema <span class="req">*</span></label>
          <textarea id="s_desc" name="descripcion" rows="4" maxlength="1000" placeholder="¿Qué sucede? ¿Desde cuándo? ¿Qué equipo o sistema está afectado?" data-rules="required|min:10|max:1000"></textarea>
          <span class="hint"><span id="descCount">0</span>/1000 caracteres</span>
          <span class="error-msg"></span>
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn" data-close>Cancelar</button>
      <button type="submit" class="btn btn-primary">Guardar solicitud</button>
    </div>
  </form>
</dialog>

<!-- Detalle, cambio de estado, asignación e historial -->
<dialog class="modal wide" id="detalleModal" aria-labelledby="detalleTitle">
  <div class="modal-head">
    <div><h3 id="detalleTitle">Solicitud</h3><p id="detalleSub"></p></div>
    <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Cerrar"><?= icon('x') ?></button>
  </div>
  <div class="modal-body" id="detalleBody"></div>
</dialog>
<?php require __DIR__ . '/includes/footer.php'; ?>
