<?php
require __DIR__ . '/app/bootstrap.php';
$user = Auth::requirePage(Auth::ADMIN, Auth::EMPLEADO);
$pageTitle = 'Clientes';
$active = 'clientes';
$crumb = 'Gestión';
$scripts = ['clientes.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h2>Clientes</h2>
    <p>Registra, consulta y actualiza la información de los clientes.</p>
  </div>
  <button class="btn btn-primary" id="btnNuevo" type="button" data-shortcut-new><?= icon('plus') ?> Nuevo cliente <span class="kbd">N</span></button>
</div>

<section class="card">
  <div class="toolbar">
    <label class="search">
      <span class="sr-only">Buscar clientes</span>
      <?= icon('search') ?>
      <input type="search" id="q" placeholder="Buscar por nombre, identificación o teléfono…" autocomplete="off">
    </label>
    <label><span class="sr-only">Estado</span>
      <select id="fEstado">
        <option value="activos">Activos</option>
        <option value="inactivos">Inactivos</option>
        <option value="">Todos</option>
      </select>
    </label>
    <span class="result-count" id="count" aria-live="polite"></span>
  </div>
  <div class="table-wrap">
    <table class="table responsive">
      <thead>
        <tr><th>Cliente</th><th>Identificación</th><th>Teléfono</th><th class="hide-sm">Dirección</th><th class="num">Solicitudes</th><th>Estado</th><th class="text-right">Acciones</th></tr>
      </thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</section>

<!-- Formulario crear / editar -->
<dialog class="modal" id="clienteModal" aria-labelledby="clienteTitle">
  <form id="clienteForm" data-validate>
    <div class="modal-head">
      <div><h3 id="clienteTitle">Nuevo cliente</h3><p>Los campos con * son obligatorios.</p></div>
      <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Cerrar"><?= icon('x') ?></button>
    </div>
    <div class="modal-body">
      <div class="form-alert" role="alert" style="margin-bottom:12px"></div>
      <input type="hidden" name="id">
      <div class="form-grid">
        <div class="field full">
          <label for="c_nombre">Nombre o razón social <span class="req">*</span></label>
          <input id="c_nombre" name="nombre" data-rules="required|name|max:100">
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="c_ident">Identificación <span class="req">*</span></label>
          <input id="c_ident" name="identificacion" placeholder="Cédula o NIT" data-rules="required|ident">
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="c_tel">Teléfono <span class="req">*</span></label>
          <input id="c_tel" name="telefono" type="tel" data-rules="required|phone">
          <span class="error-msg"></span>
        </div>
        <div class="field full">
          <label for="c_correo">Correo electrónico</label>
          <input id="c_correo" name="correo" type="email" data-rules="email|max:150">
          <span class="error-msg"></span>
        </div>
        <div class="field full">
          <label for="c_dir">Dirección</label>
          <input id="c_dir" name="direccion" data-rules="max:200">
          <span class="error-msg"></span>
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn" data-close>Cancelar</button>
      <button type="submit" class="btn btn-primary">Guardar cliente</button>
    </div>
  </form>
</dialog>

<!-- Ficha + historial de servicios -->
<dialog class="modal wide" id="detalleModal" aria-labelledby="detalleTitle">
  <div class="modal-head">
    <div><h3 id="detalleTitle">Cliente</h3><p id="detalleSub"></p></div>
    <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Cerrar"><?= icon('x') ?></button>
  </div>
  <div class="modal-body" id="detalleBody"></div>
</dialog>
<?php require __DIR__ . '/includes/footer.php'; ?>
