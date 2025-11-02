<?php
// variables: $filters, $rows
?>
<div class="reports-header">
  <h2>Reportes — Tratamientos</h2>
  <p class="muted">Listado de tratamientos y cantidad realizada en el periodo. Por defecto: mes actual.</p>
</div>

<div class="reports-filters">
  <form method="get" action="">
    <input type="hidden" name="r" value="reports">
    <input type="hidden" name="type" value="treatments">
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;align-items:center">
      <div class="field"><label>Desde</label><input type="date" name="from" value="<?=htmlspecialchars($filters['from'] ?? '')?>"></div>
      <div class="field"><label>Hasta</label><input type="date" name="to" value="<?=htmlspecialchars($filters['to'] ?? '')?>"></div>
      <div class="field" style="min-width:220px;"><label>Texto</label><input type="text" name="q" class="search-input" value="<?=htmlspecialchars($filters['q'] ?? '')?>" placeholder="Nombre del tratamiento..."></div>
      <div style="display:flex;gap:8px;align-items:center">
        <button class="btn-primary" type="submit">Filtrar</button>
        <button class="btn-secondary" name="format" value="csv" type="submit">Exportar CSV</button>
      </div>
    </div>
  </form>
</div>

<div class="reports-table">
  <?php if (empty($rows)): ?>
    <div class="card">No se encontraron tratamientos para los filtros seleccionados.</div>
  <?php else: ?>
    <table class="table">
      <thead>
        <tr><th>Tratamiento</th><th>Descripción</th><th>Precio</th><th>Creado</th></tr>
      </thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
            <td><?=htmlspecialchars($r['nombre'] ?? '')?></td>
            <td><?=htmlspecialchars($r['descripcion'] ?? '')?></td>
            <td>$<?=number_format(floatval($r['precio'] ?? 0),2)?></td>
            <td><?=htmlspecialchars($r['created_at'] ?? '')?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
