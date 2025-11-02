<?php
$treatment = $treatment ?? null;
$csrf = $csrf ?? '';
$action = $action ?? '';
?>
<div style="max-width:720px;margin-bottom:18px;">
    <h2><?= $treatment ? 'Editar tratamiento' : 'Nuevo tratamiento' ?></h2>
    <form method="post" action="?r=<?=htmlspecialchars($action)?>">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
        <?php if ($treatment): ?>
            <input type="hidden" name="id" value="<?=htmlspecialchars($treatment['id'])?>">
        <?php endif; ?>

        <div class="field">
            <label>Nombre</label>
            <input type="text" name="nombre" required value="<?=htmlspecialchars($treatment['nombre'] ?? '')?>">
        </div>

        <div class="field">
            <label>Descripción</label>
            <textarea name="descripcion" rows="4"><?=htmlspecialchars($treatment['descripcion'] ?? '')?></textarea>
        </div>

        <div class="field">
            <label>Precio</label>
            <input type="text" name="precio" value="<?=htmlspecialchars($treatment['precio'] ?? '')?>" placeholder="0.00">
        </div>

        <div style="display:flex;gap:8px;">
            <button class="btn btn--primary" type="submit"><?= $treatment ? 'Guardar' : 'Crear' ?></button>
            <a class="btn btn-secondary" href="?r=treatments">Cancelar</a>
        </div>
    </form>
</div>
