<?php
/**
 * Encabezado del panel (layout común).
 * Variables esperadas: $user, $pageTitle, $active, $scripts (array), $charts (opcional)
 */
$rol = $user['rol'];
// [archivo, clave, etiqueta, ícono, roles, tecla de atajo]
$nav = [
    ['dashboard.php',   'dashboard',   'Panel',           'home',      Auth::ROLES, 'P'],
    ['solicitudes.php', 'solicitudes', $rol === Auth::CLIENTE ? 'Mis solicitudes' : ($rol === Auth::EMPLEADO ? 'Asignaciones' : 'Solicitudes'), 'clipboard', Auth::ROLES, 'S'],
    ['clientes.php',    'clientes',    'Clientes',        'users',     [Auth::ADMIN, Auth::EMPLEADO], 'C'],
    ['empleados.php',   'empleados',   'Empleados',       'briefcase', [Auth::ADMIN], 'E'],
    ['servicios.php',   'servicios',   'Servicios',       'tool',      [Auth::ADMIN], 'V'],
    ['reportes.php',    'reportes',    'Reportes',        'chart',     [Auth::ADMIN], 'R'],
];
$iniciales = implode('', array_map(static fn ($p) => mb_substr($p, 0, 1), array_slice(explode(' ', $user['nombre']), 0, 2)));
$userJson = json_encode([
    'id' => $user['id'], 'nombre' => $user['nombre'], 'rol' => $rol,
    'cliente_id' => $user['cliente_id'], 'empleado_id' => $user['empleado_id'],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
$workspace = ['administrador' => 'Administración', 'empleado' => 'Equipo técnico', 'cliente' => 'Portal de clientes'][$rol];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(Auth::csrfToken()) ?>">
  <meta name="description" content="TecnoServ: plataforma de gestión de clientes, empleados y solicitudes de servicio.">
  <title><?= e($pageTitle) ?> · <?= e(config('app_name')) ?></title>
  <link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Onest:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
</head>
<body data-user='<?= $userJson ?>' data-page="<?= e($active) ?>">
<?php require __DIR__ . '/icons.php'; ?>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Menú principal">
    <a class="brand" href="dashboard.php">
      <span class="brand-mark"><?= icon('logo', '') ?></span>
      <span><?= e(config('app_name')) ?></span>
    </a>
    <div class="workspace"><span class="ws-ico"><?= icon('building') ?></span><?= e($workspace) ?></div>
    <div class="ws-meta"><span>Hora</span><time id="clock"><?= date('h:i A') ?></time></div>

    <ul class="nav">
      <?php foreach ($nav as [$href, $key, $label, $ico, $roles, $kbd]): if (!in_array($rol, $roles, true)) continue; ?>
        <li><a href="<?= e($href) ?>" data-shortcut="<?= e($kbd) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><?= e($label) ?><span class="kbd" aria-hidden="true"><?= e($kbd) ?></span></a></li>
      <?php endforeach; ?>
    </ul>

    <div class="sidebar-foot">
      <div class="user-chip">
        <span class="avatar"><?= e(mb_strtoupper($iniciales)) ?></span>
        <div class="meta"><strong><?= e($user['nombre']) ?></strong><span><?= e($rol) ?></span></div>
        <button class="btn btn-ghost btn-icon btn-sm" id="logoutBtn" type="button" title="Cerrar sesión" aria-label="Cerrar sesión" style="margin-left:auto"><?= icon('logout') ?></button>
      </div>
      <p class="sidebar-credits"><strong>UCATECI</strong> · Proyecto académico<br><span class="nowrap">Andrius Delgado · 2023-0202</span><br><span class="nowrap">Jean Carlo García · 2020-0091</span></p>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <div class="main">
    <header class="topbar">
      <button class="btn btn-ghost btn-icon menu-btn" id="menuBtn" type="button" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false"><?= icon('menu') ?></button>
      <a class="brand" href="dashboard.php" style="padding:0"><span class="brand-mark"><?= icon('logo', '') ?></span><span><?= e(config('app_name')) ?></span></a>
      <div class="topbar-actions" id="topbarActions"></div>
    </header>
    <main class="content" id="contenido" tabindex="-1">
