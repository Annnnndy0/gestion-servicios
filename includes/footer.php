    </main>
  </div>
</div>

<!-- Diálogo de confirmación reutilizable -->
<dialog class="modal sm" id="confirmModal" aria-labelledby="confirmTitle">
  <div class="modal-body">
    <div class="confirm-body">
      <span class="confirm-ico"><?= icon('alert') ?></span>
      <div>
        <h3 id="confirmTitle" style="font-size:16px">¿Confirmar acción?</h3>
        <p id="confirmText" class="muted" style="margin-top:6px"></p>
      </div>
    </div>
  </div>
  <div class="modal-foot">
    <button type="button" class="btn" data-confirm="no">Cancelar</button>
    <button type="button" class="btn btn-danger" data-confirm="yes" id="confirmYes">Confirmar</button>
  </div>
</dialog>

<div class="toasts" id="toasts" role="status" aria-live="polite"></div>

<?php if (!empty($charts)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= asset('assets/js/core.js') ?>"></script>
<script src="<?= asset('assets/js/validation.js') ?>"></script>
<?php if (!empty($charts)): ?>
<script src="<?= asset('assets/js/charts.js') ?>"></script>
<?php endif; ?>
<?php foreach ($scripts ?? [] as $s): ?>
<script src="<?= asset('assets/js/pages/' . $s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
