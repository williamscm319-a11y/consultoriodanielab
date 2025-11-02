<?php
// variables: $filters, $rows, $totals
?>
<div class="reports-header">
  <h2>Reportes — Pagos</h2>
  <p class="muted">Listado de pagos. Filtra por fecha, método o paciente. Por defecto se usa el mes actual.</p>
</div>

<div class="reports-filters">
  <form method="get" action="">
    <input type="hidden" name="r" value="reports">
    <input type="hidden" name="type" value="payments">
    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;align-items:center">
      <div class="field"><label>Desde</label><input type="date" name="from" value="<?=htmlspecialchars($filters['from'] ?? '')?>"></div>
      <div class="field"><label>Hasta</label><input type="date" name="to" value="<?=htmlspecialchars($filters['to'] ?? '')?>"></div>
  <div class="field"><label>Método</label><input type="text" name="method" value="<?=htmlspecialchars($filters['method'] ?? ($_GET['method'] ?? ''))?>" placeholder="efectivo, transferencia, pagomovil..."></div>
    <div class="field" style="min-width:320px;"><label>Buscar</label><input type="text" name="q" class="search-input" value="<?=htmlspecialchars($filters['q'] ?? '')?>" placeholder="Nombre, cédula o texto"></div>

      <div style="display:flex;gap:8px;align-items:center">
        <button class="btn-primary" type="submit">Filtrar</button>
        <button class="btn-secondary" name="format" value="csv" type="submit">Exportar CSV</button>
      </div>
    </div>
  </form>
</div>

<div class="report-summary" style="margin-bottom:12px;">
  <div class="summary-card highlight">
    <?php
    /**
     * Vista para el Reporte de Pagos Mensuales
     * Variables disponibles: $summaryData, $selectedYear, $currentYear
     */

    if (!function_exists('format_currency')) {
        function format_currency($amount) {
            return '$' . number_format((float)$amount, 2, '.', ',');
        }
    }
    ?>

    <?php
    // Valores por defecto para evitar warnings si la vista se invoca sin pasar variables
    $summaryData = $summaryData ?? [];
    $selectedYear = isset($selectedYear) ? (int)$selectedYear : (int)date('Y');
    $currentYear = isset($currentYear) ? (int)$currentYear : (int)date('Y');
    ?>

    <div class="report-header">
        <h2>💰 Reporte Detallado de Ingresos Mensuales (<?= htmlspecialchars($selectedYear) ?>)</h2>
    </div>
    <form method="GET" class="report-filter-form" style="margin-bottom:12px;">
        <input type="hidden" name="r" value="reports_payments">
        <label for="year-select">Seleccionar Año:</label>
        <select name="year" id="year-select" onchange="this.form.submit()">
            <?php for ($y = $currentYear; $y >= 2020; $y--): ?>
                <option value="<?= $y ?>" <?= ($y == $selectedYear) ? 'selected' : '' ?>>
                    <?= $y ?>
                </option>
            <?php endfor; ?>
        </select>
    
        <a href="?r=reports_payments&format=csv&year=<?= htmlspecialchars($selectedYear) ?>" class="btn-export" title="Exportar CSV">
            <i class="fas fa-file-csv"></i>
            <span style="margin-left:6px">Exportar CSV</span>
        </a>
    </form>

    <hr>

    <?php if (!empty($summaryData)): ?>
        <table class="table report-table">
            <thead>
                <tr>
                    <th>Mes</th>
                    <th>Total de Pagos</th>
                    <th>Ingreso Neto Acumulado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($summaryData as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['mes_nombre'] ?? $row['mes_num']) ?> (<?= htmlspecialchars($row['anio']) ?>)</td>
                    <td><?= htmlspecialchars($row['total_pagos']) ?></td>
                    <td><strong><?= format_currency($row['ingreso_neto']) ?></strong></td>
                    <td>
                        <a href="?r=finances&month=<?= htmlspecialchars($row['mes_num']) ?>&year=<?= htmlspecialchars($row['anio']) ?>" class="btn btn-sm btn-info">
                            Ver Detalle
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="card">No se encontraron registros de pagos para el año seleccionado (<?= htmlspecialchars($selectedYear) ?>).</div>
    <?php endif; ?>
