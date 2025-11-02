<?php
// variables esperadas: $types, $filters, $preview, $summary, $paymentsBreakdown
?>
<div class="reports-header">
  <h2>Reportes</h2>
  <p class="muted">Selecciona un tipo de reporte, aplica fechas o busca por paciente / texto. Usa "Exportar CSV" para descargar datos.</p>
</div>

<?php
// construir query base para mantener filtros al cambiar tipo
$keep = [];
foreach (['from','to','q','method'] as $k) { if (!empty($filters[$k])) $keep[$k]=$filters[$k]; elseif (!empty($_GET[$k])) $keep[$k]=$_GET[$k]; }
?>

<div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
  <?php foreach($types as $tkey=>$tlabel):
      $qs = array_merge($keep, ['r'=>'reports','type'=>$tkey]);
      $link = '?'.http_build_query($qs);
      $active = ($filters['type'] ?? 'appointments') === $tkey;
  ?>
    <a class="nav-pill" href="<?=htmlspecialchars($link)?>" style="<?= $active ? 'box-shadow:0 6px 18px rgba(123,63,228,0.15);' : '' ?>"><?=htmlspecialchars($tlabel)?></a>
  <?php endforeach; ?>
</div>

<div class="reports-filters" style="margin-top:14px;">
  <form method="get" action="">
    <input type="hidden" name="r" value="reports">
    <input type="hidden" name="type" value="<?=htmlspecialchars($filters['type'] ?? 'appointments')?>">
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center">
      <div class="field"><label>Desde</label><input type="date" name="from" value="<?=htmlspecialchars($filters['from'] ?? '')?>"></div>
      <div class="field"><label>Hasta</label><input type="date" name="to" value="<?=htmlspecialchars($filters['to'] ?? '')?>"></div>
      <div style="flex:1;min-width:240px;"><label>Buscar</label><input type="text" name="q" class="search-input" value="<?=htmlspecialchars($filters['q'] ?? '')?>" placeholder="Nombre, documento o descripción"></div>
      <?php if (($filters['type'] ?? '') === 'payments'): ?>
        <div class="field" style="min-width:180px;"><label>Método</label><input type="text" name="method" value="<?=htmlspecialchars($filters['method'] ?? '')?>" placeholder="efectivo, transferencia..."></div>
      <?php endif; ?>
      <div style="display:flex;gap:8px;align-items:center">
        <button class="btn-primary" type="submit">Filtrar</button>
        <button class="btn-secondary" name="format" value="csv" type="submit">Exportar CSV</button>
        <a class="nav-pill" href="?r=reports&type=<?=urlencode($filters['type'] ?? 'appointments')?>&detail=1&<?=http_build_query($keep)?>">Ver todos (detalle)</a>
      </div>
    </div>
  </form>
</div>

<?php $s = $summary ?? ['patients_attended'=>0,'new_patients'=>0,'payments_total'=>0,'appointments_completed'=>0,'treatments_done'=>0]; ?>
<?php $rtype = $filters['type'] ?? 'appointments'; ?>
<div class="home-cards" style="margin-top:12px;display:flex;gap:12px;flex-wrap:wrap;">
  <?php if ($rtype === 'patients'): ?>
    <div class="card-small card-patients">
      <h3>Pacientes atendidos</h3>
      <p><?=intval($s['patients_attended'])?> en el periodo</p>
      <a class="nav-pill" href="?r=reports&type=patients&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small card-patients">
      <h3>Nuevos pacientes</h3>
      <p><?=intval($s['new_patients'])?> registrados</p>
      <a class="nav-pill" href="?r=reports&type=patients&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small card-patients">
      <h3>Pacientes únicos</h3>
      <p><?=intval($s['patients_attended'])?> (únicos)</p>
      <a class="nav-pill" href="?r=reports&type=patients&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
  <?php elseif ($rtype === 'payments'): ?>
    <div class="card-small card-payments">
      <h3>Ingresos totales</h3>
      <p>$<?=number_format(floatval($s['payments_total']),2)?></p>
      <a class="nav-pill" href="?r=reports&type=payments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small card-payments">
      <h3>Pagos realizados</h3>
      <p><?=intval($s['appointments_completed'] ?? 0)?> transacciones</p>
      <a class="nav-pill" href="?r=reports&type=payments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small card-payments">
      <h3>Promedio pago</h3>
      <p><?php $avg = ($s['payments_total'] && $s['appointments_completed']) ? ($s['payments_total'] / max(1,intval($s['appointments_completed']))) : 0; echo '$'.number_format($avg,2); ?></p>
      <a class="nav-pill" href="?r=reports&type=payments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
  <?php elseif ($rtype === 'treatments'): ?>
    <div class="card-small card-treatments">
      <h3>Tratamientos realizados</h3>
      <p><?=intval($s['treatments_done'])?> realizados</p>
      <a class="nav-pill" href="?r=reports&type=treatments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small card-treatments">
      <h3>Ingresos por tratamiento</h3>
      <p>$<?=number_format(floatval($s['payments_total']),2)?></p>
      <a class="nav-pill" href="?r=reports&type=treatments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small card-treatments">
      <h3>Top tratamiento</h3>
      <p>Ver en detalle</p>
      <a class="nav-pill" href="?r=reports&type=treatments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
  <?php else: ?>
    <?php if ($rtype === 'budgets'): ?>
      <div class="card-small card-budgets">
        <h3>Presupuestos generados</h3>
        <p><?=intval($s['budgets_count'] ?? 0)?> en el periodo</p>
        <a class="nav-pill" href="?r=reports&type=budgets&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
      </div>
      <div class="card-small card-budgets">
        <h3>Presupuestos aprobados</h3>
        <p><?=intval($s['budgets_approved'] ?? 0)?> aprobados</p>
        <a class="nav-pill" href="?r=reports&type=budgets&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
      </div>
      <div class="card-small card-budgets">
        <h3>Total presupuestos</h3>
        <p>$<?=number_format(floatval($s['budgets_total'] ?? 0),2)?></p>
        <a class="nav-pill" href="?r=reports&type=budgets&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
      </div>
    <?php else: ?>
    <div class="card-small card-accent">
      <h3>Pacientes atendidos</h3>
      <p><?=intval($s['patients_attended'])?> en el periodo</p>
      <a class="nav-pill" href="?r=reports&type=patients&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small">
      <h3>Nuevos pacientes</h3>
      <p><?=intval($s['new_patients'])?> registrados</p>
      <a class="nav-pill" href="?r=reports&type=patients&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small card-accent-2">
      <h3>Ingresos</h3>
      <p>$<?=number_format(floatval($s['payments_total']),2)?></p>
      <a class="nav-pill" href="?r=reports&type=payments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small">
      <h3>Citas</h3>
      <p><?=intval($s['appointments_completed'])?> en el periodo</p>
      <a class="nav-pill" href="?r=reports&type=appointments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
    <div class="card-small">
      <h3>Tratamientos</h3>
      <p><?=intval($s['treatments_done'])?> realizados</p>
      <a class="nav-pill" href="?r=reports&type=treatments&detail=1&<?=http_build_query($keep)?>">Ver detalles</a>
    </div>
  <?php endif; ?>
</div>

<?php endif; ?>

<?php if (!empty($paymentsBreakdown) && is_array($paymentsBreakdown)): ?>
  <div style="margin-top:12px;">
    <h4>Desglose de pagos</h4>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
      <?php foreach($paymentsBreakdown as $method => $info): ?>
        <div class="card-small" style="min-width:160px;">
          <h5><?=htmlspecialchars(ucfirst($method))?></h5>
          <p>$<?=number_format($info['total'],2)?> (<?=intval($info['count'])?>)</p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="reports-preview" style="margin-top:16px;">
  <h3>Vista previa (limitada)</h3>
  <?php if (empty($preview)): ?>
    <div class="card">No hay resultados con esos filtros.</div>
  <?php else: ?>
    <?php
      // Determinar columnas amistosas para la preview
      $first = $preview[0];
      $allKeys = array_keys($first);
      $friendly = [ 'created_at'=>'Fecha', 'fecha'=>'Fecha', 'paciente_nombre'=>'Paciente', 'nombre'=>'Nombre', 'monto'=>'Monto', 'total'=>'Total', 'metodo'=>'Método', 'estado'=>'Estado' ];
      $cols = [];
      foreach ($allKeys as $k) {
        if ($k === 'id' || preg_match('/_id$/',$k)) continue;
        $cols[] = $k;
        if (count($cols) >= 6) break;
      }
    ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <?php foreach($cols as $c): ?>
              <th><?=htmlspecialchars($friendly[$c] ?? $c)?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach($preview as $row): ?>
            <tr>
              <?php foreach($cols as $c): ?>
                <td><?=htmlspecialchars((string)($row[$c] ?? ''))?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
