<?php
/** Layout de las páginas públicas (login, registro, recuperación). Variables: $pageTitle */
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(Auth::csrfToken()) ?>">
  <meta name="description" content="Accede a TecnoServ, la plataforma de gestión de solicitudes de servicios tecnológicos.">
  <title><?= e($pageTitle) ?> · <?= e(config('app_name')) ?></title>
  <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Onest:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
</head>
<body data-user="null">
<?php require __DIR__ . '/icons.php'; ?>
<div class="auth">
  <div class="auth-deco" aria-hidden="true">
    <svg width="900" height="900" viewBox="0 0 900 900" style="left:-520px;bottom:-560px" fill="none" stroke="currentColor" stroke-width="10" stroke-linecap="round"><path d="M80 820C40 560 180 300 430 220s420 60 430 300"/></svg>
    <svg width="900" height="900" viewBox="0 0 900 900" style="right:-420px;top:180px" fill="none" stroke="currentColor" stroke-width="10" stroke-linecap="round"><path d="M820 80C860 340 720 600 470 680S50 620 40 380"/></svg>
  </div>
  <section class="auth-form">
    <a class="brand" href="login.php">
      <span class="brand-mark"><?= icon('logo', '') ?></span>
      <span><?= e(config('app_name')) ?></span>
    </a>
    <main class="auth-inner" id="contenido">
