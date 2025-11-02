<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">

<h1>Tratamientos</h1>
    <div>
        <?php if (($_SESSION['user_role'] ?? '') !== 'recepcionista'): ?>
        <a class="btn btn--primary btn-create" href="?r=treatments_create" role="button" aria-label="Nuevo tratamiento">Nuevo tratamiento</a>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($treatments)): ?>
    <p>No hay tratamientos registrados.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>Nombre</th><th>Descripción</th><th>Precio</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($treatments as $t): ?>
            <tr>
                <td><?=htmlspecialchars($t['nombre'])?></td>
                <td><?=htmlspecialchars($t['descripcion'])?></td>
                <td><?=htmlspecialchars(number_format((float)($t['precio'] ?? 0), 2, ',', '.'))?></td>
                <td>
                    <div class="actions">
                        <a class="action-btn action-view" href="?r=treatments_show&id=<?=urlencode($t['id'])?>">Ver</a>
                        <?php if (($_SESSION['user_role'] ?? '') !== 'recepcionista'): ?>
                        <a class="action-btn action-edit" href="?r=treatments_edit&id=<?=urlencode($t['id'])?>">Editar</a>
                        <a class="action-btn action-delete" href="?r=treatments_delete&id=<?=urlencode($t['id'])?>" onclick="return confirm('¿Eliminar tratamiento?')">Eliminar</a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
