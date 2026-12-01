<?php
$pageTitle = 'Acceso denegado';
$active = '';
$scripts = [];
$user = Auth::user();
require __DIR__ . '/header.php';
?>
<div class="card">
  <div class="empty">
    <?= icon('lock') ?>
    <strong>No tienes permisos para ver esta sección</strong>
    <p>Tu rol (<?= e($user['rol']) ?>) no tiene acceso a esta página.</p>
    <p class="mt-16"><a class="btn btn-primary" href="dashboard.php">Volver al panel</a></p>
  </div>
</div>
<?php require __DIR__ . '/footer.php'; ?>
