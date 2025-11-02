<div class="module-card" style="max-width:720px;">
    <h2>Detalles de la cita</h2>
    <div style="margin-bottom:12px;">
    <strong>Paciente:</strong> <?php $pn = $appointment['paciente_nombre'] ?? $appointment['paciente_name'] ?? ($appointment['paciente_id'] ?? null); echo htmlspecialchars($pn ?: '(sin paciente)'); ?><br>
        <strong>Tratamiento:</strong> <?=htmlspecialchars($appointment['tratamiento_nombre'] ?? '')?><br>
        <strong>Fecha:</strong> <?=htmlspecialchars($appointment['fecha'])?><br>
    <strong>Duración:</strong> <?=htmlspecialchars($appointment['duracion_min'] ?? $appointment['duracion_minutos'] ?? '')?> minutos<br>
        <strong>Estado:</strong> <?=htmlspecialchars($appointment['estado'])?><br>
    <strong>Notas:</strong>
    <div style="margin-top:6px;padding:8px;border-radius:6px;background:#fff;border:1px solid #eef3fb"><?=nl2br(htmlspecialchars($appointment['notas'] ?? ''))?></div>
    </div>
    <div>
        <a class="nav-pill" href="?r=appointments_edit&id=<?=urlencode($appointment['id'])?>">Editar</a>
        <a class="nav-pill" href="?r=appointments">Volver</a>
    </div>
</div>
