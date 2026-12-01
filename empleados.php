<?php
require __DIR__ . '/app/bootstrap.php';
$user = Auth::requirePage(Auth::ADMIN);
$pageTitle = 'Empleados';
$active = 'empleados';
$crumb = 'Gestión';
$scripts = ['empleados.js'];
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h2>Empleados</h2>
    <p>Equipo técnico, especialidades, disponibilidad y solicitudes asignadas.</p>
  </div>
  <button class="btn btn-primary" id="btnNuevo" type="button" data-shortcut-new><?= icon('plus') ?> Nuevo empleado <span class="kbd">N</span></button>
</div>

<section class="card">
  <div class="toolbar">
    <label class="search">
      <span class="sr-only">Buscar empleados</span>
      <?= icon('search') ?>
      <input type="search" id="q" placeholder="Buscar por nombre, correo o especialidad…" autocomplete="off">
    </label>
    <label><span class="sr-only">Especialidad</span><select id="fEspecialidad"><option value="">Todas las especialidades</option></select></label>
    <div class="chips" id="fEstado" role="group" aria-label="Filtrar por disponibilidad">
      <button type="button" class="chip" data-estado="" aria-pressed="true">Todos</button>
      <button type="button" class="chip" data-estado="Disponible" aria-pressed="false">Disponibles</button>
      <button type="button" class="chip" data-estado="Ocupado" aria-pressed="false">Ocupados</button>
      <button type="button" class="chip" data-estado="Inactivo" aria-pressed="false">Inactivos</button>
    </div>
    <span class="result-count" id="count" aria-live="polite"></span>
  </div>
  <div class="table-wrap">
    <table class="table responsive">
      <thead>
        <tr><th>Empleado</th><th>Especialidad</th><th>Teléfono</th><th class="num">Activas</th><th class="num">Finalizadas</th><th>Disponibilidad</th><th class="text-right">Acciones</th></tr>
      </thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
</section>

<dialog class="modal" id="empleadoModal" aria-labelledby="empleadoTitle">
  <form id="empleadoForm" data-validate>
    <div class="modal-head">
      <div><h3 id="empleadoTitle">Nuevo empleado</h3><p>Se creará también su usuario de acceso con rol empleado.</p></div>
      <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Cerrar"><?= icon('x') ?></button>
    </div>
    <div class="modal-body">
      <div class="form-alert" role="alert" style="margin-bottom:12px"></div>
      <input type="hidden" name="id">
      <div class="form-grid">
        <div class="field full">
          <label for="e_nombre">Nombre completo <span class="req">*</span></label>
          <input id="e_nombre" name="nombre" data-rules="required|name|max:100">
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="e_correo">Correo (usuario) <span class="req">*</span></label>
          <input id="e_correo" name="correo" type="email" data-rules="required|email|max:150">
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="e_tel">Teléfono</label>
          <input id="e_tel" name="telefono" type="tel" data-rules="phone">
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="e_esp">Especialidad <span class="req">*</span></label>
          <input id="e_esp" name="especialidad" list="especialidadesList" placeholder="Ej. Redes y conectividad" data-rules="required|max:80">
          <datalist id="especialidadesList"></datalist>
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="e_estado">Disponibilidad <span class="req">*</span></label>
          <select id="e_estado" name="estado" data-rules="required">
            <option>Disponible</option><option>Ocupado</option><option>Inactivo</option>
          </select>
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="e_fecha">Fecha de ingreso</label>
          <input id="e_fecha" name="fecha_ingreso" type="date">
          <span class="error-msg"></span>
        </div>
        <div class="field">
          <label for="e_pass" id="passLabel">Contraseña <span class="req">*</span></label>
          <div class="pass-wrap">
            <input id="e_pass" name="password" type="password" autocomplete="new-password" data-rules="required|password">
            <button type="button" class="btn btn-ghost btn-icon btn-sm pass-toggle" aria-label="Mostrar contraseña"><?= icon('eye') ?></button>
          </div>
          <span class="hint" id="passHint">Mínimo 8 caracteres, mayúscula, minúscula y número.</span>
          <span class="error-msg"></span>
        </div>
      </div>
    </div>
    <div class="modal-foot">
      <button type="button" class="btn" data-close>Cancelar</button>
      <button type="submit" class="btn btn-primary">Guardar empleado</button>
    </div>
  </form>
</dialog>

<dialog class="modal wide" id="detalleModal" aria-labelledby="detalleTitle">
  <div class="modal-head">
    <div><h3 id="detalleTitle">Empleado</h3><p id="detalleSub"></p></div>
    <button type="button" class="btn btn-ghost btn-icon btn-sm" data-close aria-label="Cerrar"><?= icon('x') ?></button>
  </div>
  <div class="modal-body" id="detalleBody"></div>
</dialog>
<?php require __DIR__ . '/includes/footer.php'; ?>
