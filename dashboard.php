<?php
require __DIR__ . '/app/bootstrap.php';
$user = Auth::requirePage();
$pageTitle = 'Panel';
$active = 'dashboard';
$scripts = ['dashboard.js'];
$charts = true;
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h2>Panel</h2>
    <p id="subtitulo">Estado actual de las solicitudes de servicio.</p>
  </div>
  <div class="head-actions" id="headActions"></div>
</div>

<section class="kpis" id="kpis" aria-label="Indicadores">
  <?php for ($i = 0; $i < 4; $i++): ?>
    <div class="card kpi"><div class="skeleton" style="width:55%"></div><div class="skeleton" style="height:22px;width:35%"></div></div>
  <?php endfor; ?>
</section>

<div class="cols-2">
  <section class="card">
    <div class="stat-head">
      <div><h2>Solicitudes recibidas</h2><div class="sub"><span class="live-dot"></span><span id="abiertasAhora">—</span></div></div>
      <div class="stat-big"><strong id="recTotal">—</strong><div class="vs"><span id="recTrend"></span><span>vs 30 días anteriores</span></div></div>
    </div>
    <div class="card-body"><div class="chart-box"><canvas id="chartRecibidas" aria-label="Solicitudes recibidas por día, últimos 30 días" role="img"></canvas></div></div>
  </section>
  <section class="card">
    <div class="stat-head">
      <div><h2>Solicitudes finalizadas</h2><div class="sub" id="tiempoProm">&nbsp;</div></div>
      <div class="stat-big"><strong id="finTotal">—</strong><div class="vs"><span id="finTrend"></span><span>vs 30 días anteriores</span></div></div>
    </div>
    <div class="card-body"><div class="chart-box"><canvas id="chartFinalizadas" aria-label="Solicitudes finalizadas por día, últimos 30 días" role="img"></canvas></div></div>
  </section>
</div>

<div class="cols-2 mt-8">
  <section class="card">
    <div class="card-head">
      <div><h2>Desglose</h2><p id="rankSub">Solicitudes por estado</p></div>
      <div class="chips" id="rankTabs" role="group" aria-label="Tipo de desglose"></div>
    </div>
    <div class="card-body" id="rankBody"></div>
  </section>
  <section class="card" id="sidePanel">
    <div class="card-head"><div><h2 id="sideTitle">&nbsp;</h2><p id="sideSub"></p></div></div>
    <div class="card-body" id="sideBody"></div>
  </section>
</div>

<section class="card mt-8">
  <div class="card-head">
    <div><h2>Solicitudes recientes</h2><p>Lo último registrado, por prioridad</p></div>
    <a class="btn btn-sm" href="solicitudes.php">Ver todas <?= icon('arrow-right') ?></a>
  </div>
  <div class="card-body" style="padding:8px 6px 6px">
    <div class="table-wrap">
      <table class="table responsive table-clickable">
        <thead><tr><th>Solicitud</th><th>Cliente</th><th>Prioridad</th><th>Estado</th><th class="text-right">Fecha</th></tr></thead>
        <tbody id="recientes"><?= str_repeat('<tr>' . str_repeat('<td><div class="skeleton"></div></td>', 5) . '</tr>', 4) ?></tbody>
      </table>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
