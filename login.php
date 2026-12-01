<?php
require __DIR__ . '/app/bootstrap.php';
if (Auth::user()) {
    header('Location: dashboard.php');
    exit;
}
$pageTitle = 'Iniciar sesión';
$flash = Session::flash();
if (isset($_GET['restablecida'])) {
    $flash = 'Contraseña actualizada. Ya puedes iniciar sesión.';
}
require __DIR__ . '/includes/auth_header.php';
?>
<h1>Bienvenido de nuevo</h1>
<p class="lead">Ingresa con tu correo para gestionar las solicitudes de servicio.</p>

<form id="loginForm" data-validate>
  <div class="form-alert<?= $flash ? ' show info' : '' ?>" role="alert"><?= e($flash) ?></div>
  <div class="field">
    <label for="correo">Correo electrónico</label>
    <input id="correo" name="correo" type="email" autocomplete="username" placeholder="tu@correo.com" data-rules="required|email|max:150">
    <span class="error-msg"></span>
  </div>
  <div class="field">
    <label for="password">Contraseña</label>
    <div class="pass-wrap">
      <input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••" data-rules="required">
      <button type="button" class="btn btn-ghost btn-icon btn-sm pass-toggle" aria-label="Mostrar contraseña"><?= icon('eye') ?></button>
    </div>
    <span class="error-msg"></span>
  </div>
  <div class="auth-row">
    <span class="muted">Sesión segura · se cierra tras 30 min sin actividad</span>
    <a href="recuperar.php">¿Olvidaste tu contraseña?</a>
  </div>
  <button class="btn btn-primary btn-block" type="submit" style="height:44px">Iniciar sesión</button>
</form>

<div class="divider">Cuentas de demostración</div>
<div class="demo-accounts">
  <button type="button" data-demo="admin@tecnoserv.test" data-pass="Admin123*"><strong>Administrador</strong><span>Acceso total</span></button>
  <button type="button" data-demo="laura@tecnoserv.test" data-pass="Empleado123*"><strong>Empleado</strong><span>Soporte técnico</span></button>
  <button type="button" data-demo="cliente@tecnoserv.test" data-pass="Cliente123*"><strong>Cliente</strong><span>Portal cliente</span></button>
</div>

<p class="auth-alt">¿Eres cliente nuevo? <a href="registro.php">Crea tu cuenta</a></p>
<?php require __DIR__ . '/includes/auth_footer.php'; ?>
