<?php
$convenio = $convenio ?? null;
$action = $action ?? 'convenios_store';
$csrf = $csrf ?? '';
?>
<div style="max-width:720px;margin-bottom:18px;">
    <h2><?= $convenio ? 'Editar empresa' : 'Registrar empresa / convenio' ?></h2>
    <form method="post" action="?r=<?=htmlspecialchars($action)?>">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
        <?php if ($convenio): ?><input type="hidden" name="id" value="<?=htmlspecialchars($convenio['id'])?>"><?php endif; ?>

        <div class="field">
            <label>Nombre</label>
            <input type="text" name="nombre" required value="<?=htmlspecialchars($convenio['nombre'] ?? '')?>">
        </div>
        <div class="field">
            <label>Dirección</label>
            <input type="text" name="direccion" value="<?=htmlspecialchars($convenio['direccion'] ?? '')?>">
        </div>
        <div class="field">
            <label>Número de póliza / referencia</label>
            <input type="text" name="numero_poliza" value="<?=htmlspecialchars($convenio['numero_poliza'] ?? '')?>">
        </div>
        <div class="field">
            <label>Contacto</label>
            <input type="text" name="contacto" value="<?=htmlspecialchars($convenio['contacto'] ?? '')?>">
        </div>
        <div class="field">
            <label>Teléfono</label>
            <input type="text" name="telefono" value="<?=htmlspecialchars($convenio['telefono'] ?? '')?>">
        </div>

        <div style="display:flex;gap:8px;">
            <button class="btn btn--primary" type="submit">Guardar</button>
            <a class="btn-secondary" href="?r=convenios">Cancelar</a>
        </div>
    </form>
</div>
