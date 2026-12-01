<?php
require __DIR__ . '/app/bootstrap.php';
$user = Auth::requirePage(Auth::ADMIN);
$pageTitle = 'Servicios';
$active = 'servicios';
$crumb = 'Catálogo';
$scripts = ['servicios.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h2>Catálogo de servicios</h2>
    <p>Servicios que los clientes pueden solicitar.</p>
  </div>
  <button class="btn btn-primary" id="btnNuevo" type="button" data-shortcut-new><?= icon('plus') ?> Nuevo servicio <span class="kbd">N</span></button>
</div>

<section class="card">
  <div class="table-wrap">
    <table class="table responsive">
      <thead><tr><th>Servicio</th><th class="num">Precio base</th><th class="num">Solicitudes</th><th>Estado</th><th class="text-right">Acciones</th></tr></thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</section>

<dialog class="modal" id="servicioModal" aria-labelledby="servicioTitle">
  <form id="servicioForm" data-validate>
    <div class="modal-head">
      <div><h3 id="servicioTitle">Nuevo servicio</h3></div>
      <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Cerrar"><?= icon('x') ?></button>
    </div>
    <div class="modal-body">
      <div class="form-alert" role="alert" style="margin-bottom:12px"></div>
      <input type="hidden" name="id">
      <div class="form-grid">
        <div class="field">
          <label for="s_nombre">Nombre <span class="req">*</span></label>
          <input id="s_nombre" name="nombre" data-rules="required|max:100">
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="s_precio">Precio base (USD) <span class="req">*</span></label>
          <input id="s_precio" name="precio" type="number" min="0" step="0.01" inputmode="decimal" data-rules="required|decimal">
          <span class="error-msg"></span>
        </div>
        <div class="field full">
          <label for="s_desc">Descripción</label>
          <textarea id="s_desc" name="descripcion" rows="3" data-rules="max:255"></textarea>
          <span class="error-msg"></span>
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn" data-close>Cancelar</button>
      <button type="submit" class="btn btn-primary">Guardar servicio</button>
    </div>
  </form>
</dialog>
<?php require __DIR__ . '/includes/footer.php'; ?>
