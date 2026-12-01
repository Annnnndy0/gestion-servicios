<?php
require __DIR__ . '/app/bootstrap.php';
$token = isset($_GET['token']) && is_string($_GET['token']) && preg_match('/^[a-f0-9]{64}$/', $_GET['token']) ? $_GET['token'] : null;
$tokenValido = $token ? (new Usuario())->findByResetToken($token) : null;
$pageTitle = 'Recuperar contraseña';
require __DIR__ . '/includes/auth_header.php';
?>
<?php if (!$token): ?>
  <h1>Recupera tu acceso</h1>
  <p class="lead">Escribe el correo de tu cuenta y te enviaremos un enlace para crear una nueva contraseña.</p>
  <form id="recuperarForm" data-validate>
    <div class="form-alert" role="alert"></div>
    <div class="field">
      <label for="correo">Correo electrónico</label>
      <input id="correo" name="correo" type="email" autocomplete="email" data-rules="required|email|max:150">
      <span class="error-msg"></span>
    </div>
    <button class="btn btn-primary btn-block" type="submit" style="height:44px">Enviar enlace</button>
  </form>
  <p class="muted" style="font-size:12px;margin-top:14px">Modo demostración: el envío de correo está simulado y el enlace aparece en pantalla.</p>
<?php elseif (!$tokenValido): ?>
  <h1>Enlace no válido</h1>
  <p class="lead">El enlace de recuperación expiró o ya fue utilizado.</p>
  <a class="btn btn-primary btn-block" href="recuperar.php">Solicitar un nuevo enlace</a>
<?php else: ?>
  <h1>Nueva contraseña</h1>
  <p class="lead">Hola <?= e($tokenValido['nombre']) ?>, define la nueva contraseña de tu cuenta.</p>
  <form id="restablecerForm" data-validate>
    <div class="form-alert" role="alert"></div>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field">
      <label for="password">Nueva contraseña</label>
      <div class="pass-wrap">
        <input id="password" name="password" type="password" autocomplete="new-password" data-rules="required|password">
        <button type="button" class="btn btn-ghost btn-icon btn-sm pass-toggle" aria-label="Mostrar contraseña"><?= icon('eye') ?></button>
      </div>
      <span class="error-msg"></span>
    </div>
    <div class="field">
      <label for="password_confirm">Confirmar contraseña</label>
      <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" data-rules="required|same:password">
      <span class="error-msg"></span>
    </div>
    <button class="btn btn-primary btn-block" type="submit" style="height:44px">Guardar contraseña</button>
  </form>
<?php endif; ?>
<p class="auth-alt"><a href="login.php">Volver a iniciar sesión</a></p>
<?php require __DIR__ . '/includes/auth_footer.php'; ?>
