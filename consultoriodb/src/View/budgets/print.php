<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Presupuesto - <?=htmlspecialchars($budget['paciente_nombre'] ?? '')?></title>
    <link rel="stylesheet" href="/consultoriodb/assets/css/modules/budgets.css">
    <style>
        body{background:#fff;color:#111}
        .budgets-container{background:transparent;box-shadow:none;color:#111}
        .budgets-table th, .budgets-table td{color:#111;border-color:#ddd}
        @media print{ .no-print{display:none} }
        /* Estilos para el botón de impresión en la vista imprimible */
        .no-print button{ padding:10px 18px; border-radius:8px; border:none; background:linear-gradient(135deg,#7b3fe4,#6a2bd8); color:#fff; font-weight:600; cursor:pointer }
        .no-print a{ margin-left:12px; color:#555; text-decoration:none }
    </style>
</head>
<body>
<div class="budgets-container">
    <div class="budgets-header">
        <h2>Presupuesto</h2>
        <div class="budgets-meta">
            <span><strong>Paciente:</strong> <?=htmlspecialchars($budget['paciente_nombre'] ?? '')?></span>
            <span><strong>Fecha:</strong> <?=htmlspecialchars($budget['created_at'] ?? '')?></span>
        </div>
    </div>

    <table class="budgets-table">
        <thead><tr><th>Tratamiento</th><th>Cantidad</th><th>Precio unitario</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($budget['items'] as $it): ?>
            <tr>
                <td><?=htmlspecialchars($it['tratamiento_nombre'] ?? '')?></td>
                <td><?=htmlspecialchars($it['cantidad'] ?? 0)?></td>
                <td><?=htmlspecialchars(number_format((float)($it['precio_unitario'] ?? 0),2,',','.'))?></td>
                <td><?=htmlspecialchars(number_format((float)($it['subtotal'] ?? 0),2,',','.'))?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="budget-total">Total: <?=htmlspecialchars(number_format((float)($budget['total'] ?? 0),2,',','.'))?></div>

    <div class="no-print" style="margin-top:12px">
        <button id="doPrint" onclick="window.print()">Imprimir / Guardar como PDF</button>
        <a href="?r=budgets_show&id=<?=urlencode($budget['id'])?>">Volver</a>
    </div>
    <?php if (!empty($autoPrint)): ?>
        <script>
            // Si la vista se abrió con download=1, lanzamos impresión automáticamente
            window.addEventListener('load', function(){
                // Pequeño timeout para asegurar render
                setTimeout(function(){
                    try { window.print(); } catch(e) {}
                    // Intentamos cerrar la ventana (solo si fue abierta en nueva pestaña)
                    setTimeout(function(){ try { window.close(); } catch(e) {} }, 500);
                }, 300);
            });
        </script>
    <?php endif; ?>
</div>
</body>
</html>
