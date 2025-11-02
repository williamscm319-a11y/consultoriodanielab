<link rel="stylesheet" href="/consultoriodb/assets/css/modules/budgets.css">
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
    <h2>Presupuestos</h2>
    <div>
        <a class="btn btn--primary btn-create" href="?r=budgets_create" role="button" aria-label="Nuevo presupuesto">Nuevo presupuesto</a>
    </div>
</div>

<?php if (empty($budgets)): ?>
    <p>No hay presupuestos registrados.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>Paciente</th><th>Total</th><th>Estado</th><th>Creado</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($budgets as $b): ?>
            <tr>
                <td><?=htmlspecialchars($b['paciente_nombre'] ?? '')?></td>
                <td><?=htmlspecialchars(number_format((float)($b['total'] ?? 0),2,',','.'))?></td>
                <td><?=htmlspecialchars($b['estado'] ?? '')?></td>
                <td><?=htmlspecialchars($b['created_at'] ?? '')?></td>
                <td>
                    <div class="actions">
                        <a class="action-btn action-view" href="?r=budgets_show&id=<?=urlencode($b['id'])?>">Ver</a>
                        <a class="action-btn action-edit" href="?r=budgets_edit&id=<?=urlencode($b['id'])?>">Editar</a>
                        <a class="action-btn action-delete" href="?r=budgets_delete&id=<?=urlencode($b['id'])?>" onclick="return confirm('¿Eliminar presupuesto?')">Eliminar</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
