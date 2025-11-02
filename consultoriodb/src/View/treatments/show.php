<div style="max-width:720px;margin-bottom:18px;">
    <h2>Tratamiento: <?=htmlspecialchars($treatment['nombre'] ?? '')?></h2>
    <div style="margin-bottom:12px;">
        <strong>Descripción:</strong>
        <div style="margin-top:6px;padding:8px;border-radius:6px;background:#fff;border:1px solid #eef3fb"><?=nl2br(htmlspecialchars($treatment['descripcion'] ?? ''))?></div>
        <p><strong>Precio:</strong> <?=htmlspecialchars(number_format((float)($treatment['precio'] ?? 0), 2, ',', '.'))?></p>
    </div>
    <div>
        <a class="nav-pill" href="?r=treatments_edit&id=<?=urlencode($treatment['id'])?>">Editar</a>
        <a class="nav-pill" href="?r=treatments">Volver</a>
    </div>
</div>
