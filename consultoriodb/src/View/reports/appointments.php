<?php
// variables: $filters, $rows
?>
<div class="reports-header">
  <h2>Reportes — Citas</h2>
  <p class="muted">Listado de citas. Filtra por fecha, paciente o texto. Por defecto: mes actual.</p>
</div>

<div class="reports-filters">
  <form method="get" action="">
    <input type="hidden" name="r" value="reports">
    <input type="hidden" name="type" value="appointments">
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;align-items:center">
      <div class="field"><label>Desde</label><input type="date" name="from" value="<?=htmlspecialchars($filters['from'] ?? '')?>"></div>
      <div class="field"><label>Hasta</label><input type="date" name="to" value="<?=htmlspecialchars($filters['to'] ?? '')?>"></div>
    <div class="field" style="min-width:320px;"><label>Buscar</label><input type="text" name="q" class="search-input" value="<?=htmlspecialchars($filters['q'] ?? '')?>" placeholder="Nombre, cédula o texto"></div>
      <div style="display:flex;gap:8px;align-items:center">
        <button class="btn-primary" type="submit">Filtrar</button>
        <button class="btn-secondary" name="format" value="csv" type="submit">Exportar CSV</button>
      </div>
    </div>
  </form>
</div>

<div class="reports-table">
  <?php if (empty($rows)): ?>
    <div class="card">No se encontraron citas para los filtros seleccionados.</div>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>Fecha</th><th>Paciente</th><th>Estado</th><th>Notas</th></tr>
      </thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td>
              <?php if (!empty($r['created_at'] ?? $r['fecha'] ?? '')): ?>
                <?=htmlspecialchars(date('d/m/Y H:i', strtotime($r['created_at'] ?? $r['fecha'] ?? '')))
                ?>
              <?php else: ?>
                -
              <?php endif; ?>
            </td>
            <td>
              <?php
                $name = $r['paciente_nombre'] ?? null;
                $doc  = $r['paciente_documento'] ?? null;
                if ($name) {
                  echo htmlspecialchars($name . ($doc ? " ({$doc})" : ''));
                } else {
                  // fallback: try to show id if present, else friendly label
                  $pid = $r['paciente_id'] ?? null;
                  echo htmlspecialchars($pid ? "Paciente #{$pid}" : '(sin paciente)');
                }
              ?>
            </td>
            <td><?=htmlspecialchars($r['estado'] ?? '')?></td>
            <td><?=htmlspecialchars($r['notas'] ?? '')?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
