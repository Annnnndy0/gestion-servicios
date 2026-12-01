<?php
require __DIR__ . '/app/bootstrap.php';
$user = Auth::requirePage(Auth::ADMIN);
$pageTitle = 'Reportes';
$active = 'reportes';
$scripts = ['reportes.js'];
$charts = true;
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h2>Reportes</h2>
    <p id="rangoTexto">Funcionamiento general de la empresa.</p>
  </div>
  <form class="head-actions no-print" id="rangoForm">
    <div class="chips" id="presets" role="group" aria-label="Periodo">
      <button type="button" class="chip" data-dias="30" aria-pressed="false">30 días</button>
      <button type="button" class="chip" data-dias="90" aria-pressed="false">90 días</button>
      <button type="button" class="chip" data-dias="" aria-pressed="true">Todo</button>
    </div>
    <label class="sr-only" for="desde">Desde</label><input class="input" type="date" id="desde" name="desde" style="width:auto">
    <label class="sr-only" for="hasta">Hasta</label><input class="input" type="date" id="hasta" name="hasta" style="width:auto">
    <button class="btn" type="submit"><?= icon('filter') ?> Aplicar</button>
    <button class="btn btn-ghost btn-icon" type="button" id="btnPrint" title="Imprimir" aria-label="Imprimir"><?= icon('print') ?></button>
  </form>
</div>

<section class="kpis" id="kpis" aria-label="Indicadores generales"></section>

<div class="cols-2">
  <section class="card">
    <div class="stat-head">
      <div><h2>Solicitudes recibidas</h2><div class="sub">Por mes · últimos 12 meses</div></div>
      <div class="stat-big"><strong id="recTotal">—</strong><div class="vs"><span id="recTrend"></span><span>últimos 30 días vs anteriores</span></div></div>
    </div>
    <div class="card-body"><div class="chart-box"><canvas id="chRecibidas" role="img" aria-label="Solicitudes recibidas por mes"></canvas></div></div>
  </section>
  <section class="card">
    <div class="stat-head">
      <div><h2>Solicitudes finalizadas</h2><div class="sub" id="finSub">Por mes · últimos 12 meses</div></div>
      <div class="stat-big"><strong id="finTotal">—</strong><div class="vs"><span id="finTrend"></span><span>tasa de finalización</span></div></div>
    </div>
    <div class="card-body"><div class="chart-box"><canvas id="chFinalizadas" role="img" aria-label="Solicitudes finalizadas por mes"></canvas></div></div>
  </section>
</div>

<div class="cols-2 mt-8">
  <section class="card">
    <div class="card-head">
      <div><h2>Servicios</h2><p id="servSub">Más solicitados</p></div>
      <div class="flex">
        <div class="chips" id="servTabs" role="group" aria-label="Métrica de servicios"></div>
        <button class="btn btn-ghost btn-icon btn-sm no-print" type="button" data-csv="servicios" title="Descargar CSV" aria-label="Descargar CSV de servicios"><?= icon('download') ?></button>
      </div>
    </div>
    <div class="card-body" id="servBody"></div>
  </section>
  <section class="card">
    <div class="card-head">
      <div><h2>Origen</h2><p id="origSub">Clientes con más solicitudes</p></div>
      <div class="chips" id="origTabs" role="group" aria-label="Tipo de origen"></div>
    </div>
    <div class="card-body" id="origBody"></div>
  </section>
</div>

<div class="cols-2 mt-8">
  <section class="card">
    <div class="card-head"><div><h2>Pendientes vs. finalizadas</h2><p>Solicitudes por estado</p></div></div>
    <div class="card-body"><div class="chart-box sm"><canvas id="chEstado" role="img" aria-label="Solicitudes por estado"></canvas></div></div>
  </section>
  <section class="card">
    <div class="card-head"><div><h2>Efectividad por empleado</h2><p>% de solicitudes asignadas que finalizó</p></div></div>
    <div class="card-body" id="efectBody"></div>
  </section>
</div>

<section class="card mt-8">
  <div class="card-head">
    <div><h2>Rendimiento por empleado</h2><p>Asignadas, finalizadas, abiertas y tiempo promedio de resolución</p></div>
    <button class="btn btn-sm no-print" type="button" data-csv="empleados"><?= icon('download') ?> CSV</button>
  </div>
  <div class="card-body" style="padding:8px 6px 6px">
    <div class="table-wrap">
      <table class="table responsive">
        <thead><tr><th>Empleado</th><th>Especialidad</th><th class="num">Asignadas</th><th class="num">Finalizadas</th><th class="num">Abiertas</th><th class="num">Horas prom.</th><th class="num">Efectividad</th></tr></thead>
        <tbody id="tEmpleados"></tbody>
      </table>
    </div>
  </div>
</section>
<p class="muted mt-16" id="generado" style="font-size:12.5px"></p>
<?php require __DIR__ . '/includes/footer.php'; ?>
