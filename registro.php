<?php
require __DIR__ . '/app/bootstrap.php';
if (Auth::user()) {
    header('Location: dashboard.php');
    exit;
}
$pageTitle = 'Crear cuenta';
require __DIR__ . '/includes/auth_header.php';
?>
<h1>Crea tu cuenta</h1>
<p class="lead">Regístrate como cliente para solicitar servicios y seguir su estado en línea.</p>

<form id="registroForm" data-validate>
  <div class="form-alert" role="alert"></div>
  <div class="field">
    <label for="nombre">Nombre completo o razón social <span class="req">*</span></label>
    <input id="nombre" name="nombre" autocomplete="name" data-rules="required|name|max:100">
    <span class="error-msg"></span>
  </div>
  <div class="form-grid">
    <div class="field">
      <label for="identificacion">Identificación <span class="req">*</span></label>
      <input id="identificacion" name="identificacion" inputmode="numeric" placeholder="Cédula o NIT" data-rules="required|ident">
      <span class="error-msg"></span>
    </div>
    <div class="field">
      <label for="telefono">Teléfono <span class="req">*</span></label>
      <input id="telefono" name="telefono" type="tel" autocomplete="tel" data-rules="required|phone">
      <span class="error-msg"></span>
    </div>
  </div>
  <div class="field">
    <label for="correo">Correo electrónico <span class="req">*</span></label>
    <input id="correo" name="correo" type="email" autocomplete="email" data-rules="required|email|max:150">
    <span class="error-msg"></span>
  </div>
  <div class="field">
    <label for="direccion">Dirección</label>
    <input id="direccion" name="direccion" autocomplete="street-address" data-rules="max:200">
    <span class="error-msg"></span>
  </div>
  <div class="form-grid">
    <div class="field">
      <label for="password">Contraseña <span class="req">*</span></label>
      <div class="pass-wrap">
        <input id="password" name="password" type="password" autocomplete="new-password" data-rules="required|password">
        <button type="button" class="btn btn-ghost btn-icon btn-sm pass-toggle" aria-label="Mostrar contraseña"><?= icon('eye') ?></button>
      </div>
      <span class="error-msg"></span>
    </div>
    <div class="field">
      <label for="password_confirm">Confirmar contraseña <span class="req">*</span></label>
      <input id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" data-rules="required|same:password">
      <span class="error-msg"></span>
    </div>
  </div>
  <span class="hint muted" style="font-size:12px">Mínimo 8 caracteres, con mayúscula, minúscula y número.</span>
  <button class="btn btn-primary btn-block" type="submit" style="height:44px">Crear cuenta</button>
</form>
<p class="auth-alt">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
<?php require __DIR__ . '/includes/auth_footer.php'; ?>
