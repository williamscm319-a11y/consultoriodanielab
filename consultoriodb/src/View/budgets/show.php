<link rel="stylesheet" href="/consultoriodb/assets/css/modules/budgets.css">
<div class="budgets-container">
    <div class="budgets-header">
        <h2>Presupuesto</h2>
        <div class="budgets-meta">
            <span><strong>Paciente:</strong> <?=htmlspecialchars($budget['paciente_nombre'] ?? '')?></span>
            <span><strong>Estado:</strong> <?=htmlspecialchars($budget['estado'] ?? '')?></span>
            <span><strong>Total:</strong> <?=htmlspecialchars(number_format((float)($budget['total'] ?? 0),2,',','.'))?></span>
        </div>
    </div>

    <div>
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

        <div class="budget-actions">
            <a class="btn-primary" href="?r=budgets_edit&id=<?=urlencode($budget['id'])?>">Editar</a>
            <a class="btn-secondary" href="?r=budgets_to_appointment&id=<?=urlencode($budget['id'])?>">Convertir a cita</a>
            <a class="btn-secondary" href="?r=budgets_to_payment&id=<?=urlencode($budget['id'])?>">Generar pago</a>
            <!-- exporta y fuerza impresión automática en nueva pestaña cuando se añade &download=1 -->
            <a class="btn-secondary" href="?r=budgets_print&id=<?=urlencode($budget['id'])?>&download=1" target="_blank">Imprimir / Descargar</a>
            <a class="btn-secondary" href="?r=budgets">Volver</a>
        </div>
    </div>
</div>

