    </main>
    <footer class="auth-foot credits">
      <span>Proyecto académico · <strong>UCATECI</strong></span>
      <span>Desarrollado por <strong>Andrius Delgado</strong> (2023-0202) y <strong>Jean Carlo García</strong> (2020-0091)</span>
    </footer>
  </section>

  <aside class="auth-visual" aria-hidden="true">
    <span class="tag"><span class="hl">UCATECI</span> Proyecto de desarrollo de aplicaciones web</span>
    <h2>Gestión de servicios <span class="hl">simple y ordenada</span> para tu equipo técnico</h2>
    <p>Clientes, solicitudes, técnicos y reportes en un solo lugar. Cada llamada, mensaje o visita queda registrada con su estado e historial.</p>

    <div class="preview">
      <div class="pv-side">
        <div class="brand"><span class="brand-mark"><?= icon('logo', '') ?></span><span><?= e(config('app_name')) ?></span></div>
        <div class="pv-nav on"><?= icon('home') ?>Panel<span class="kbd">P</span></div>
        <div class="pv-nav"><?= icon('clipboard') ?>Solicitudes<span class="kbd">S</span></div>
        <div class="pv-nav"><?= icon('users') ?>Clientes<span class="kbd">C</span></div>
        <div class="pv-nav"><?= icon('briefcase') ?>Empleados<span class="kbd">E</span></div>
        <div class="pv-nav"><?= icon('chart') ?>Reportes<span class="kbd">R</span></div>
      </div>
      <div class="pv-main">
        <div class="pv-title">Panel<small>Últimos 30 días</small></div>
        <div class="card pv-kpis">
          <div><span class="muted">Clientes</span><b>128 <i>↗ 12%</i></b></div>
          <div><span class="muted">Solicitudes</span><b>342 <i>↗ 21%</i></b></div>
          <div><span class="muted">Pendientes</span><b>18</b></div>
          <div><span class="muted">Finalizadas</span><b>87% <i>↗ 4%</i></b></div>
        </div>
        <div class="pv-charts">
          <div class="card pv-chart">
            <div class="row"><span>Recibidas</span><strong>342</strong></div>
            <div class="pv-bars">
              <?php foreach ([38, 62, 55, 58, 71, 49, 66, 60, 74, 52, 68, 80, 57, 63, 77, 70, 59, 84, 72, 66, 90, 75] as $h): ?><span style="height:<?= $h ?>%"></span><?php endforeach; ?>
            </div>
          </div>
          <div class="card pv-chart">
            <div class="row"><span>Finalizadas</span><strong>298</strong></div>
            <div class="pv-bars">
              <?php foreach ([30, 52, 48, 61, 57, 44, 63, 58, 66, 49, 70, 74, 52, 61, 69, 72, 55, 78, 70, 62, 82, 71] as $i => $h): ?><span class="<?= $i % 7 === 3 ? 'lo' : '' ?>" style="height:<?= $h ?>%"></span><?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </aside>
</div>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<script src="<?= asset('assets/js/core.js') ?>"></script>
<script src="<?= asset('assets/js/validation.js') ?>"></script>
<script src="<?= asset('assets/js/pages/auth.js') ?>"></script>
</body>
</html>
