<?php
// defensivas: asegurar variables para evitar warnings que rompan el HTML
$appointment = $appointment ?? null;
$patients = $patients ?? [];
$treatments = $treatments ?? [];
$action = $action ?? '';
$csrf = $csrf ?? '';
?>
<div class="module-card" style="max-width:720px;margin-bottom:18px;">
    <h2><?= $appointment ? 'Editar cita' : 'Nueva cita' ?></h2>
    <form method="post" action="?r=<?=htmlspecialchars($action)?>">
        <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
        <?php if ($appointment): ?>
            <input type="hidden" name="id" value="<?=htmlspecialchars($appointment['id'] ?? '')?>">
        <?php endif; ?>

        <div class="field">
            <label>Paciente</label>
            <select name="paciente_id" required>
                <option value="">-- seleccionar --</option>
                <?php foreach ($patients as $p): ?>
                    <option value="<?=htmlspecialchars($p['id'])?>" <?=($appointment && $appointment['paciente_id']==$p['id'])?'selected':''?>><?=htmlspecialchars($p['nombre'])?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label>Tratamiento (opcional)</label>
            <select name="tratamiento_id">
                <option value="">-- ninguno --</option>
                <?php foreach (($treatments ?? []) as $t): ?>
                    <option value="<?=htmlspecialchars($t['id'])?>" <?=($appointment && ($appointment['tratamiento_id'] ?? null)==$t['id'])?'selected':''?>><?=htmlspecialchars($t['nombre'])?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label>Fecha y hora</label>
            <input type="datetime-local" name="fecha" required value="<?= $appointment && !empty($appointment['fecha']) ? date('Y-m-d\TH:i', strtotime($appointment['fecha'])) : '' ?>">
        </div>

        <div class="field">
            <label>Duración (min)</label>
            <input type="number" name="duracion_min" value="<?=htmlspecialchars($appointment['duracion_min'] ?? ($appointment['duracion_minutos'] ?? 30))?>">
        </div>

        <div class="field">
            <label>Estado</label>
            <select name="estado">
                <option value="pendiente" <?=($appointment && $appointment['estado']=='pendiente')?'selected':''?>>Pendiente</option>
                <option value="confirmado" <?=($appointment && $appointment['estado']=='confirmado')?'selected':''?>>Confirmado</option>
                <option value="cancelado" <?=($appointment && $appointment['estado']=='cancelado')?'selected':''?>>Cancelado</option>
                <option value="atendido" <?=($appointment && $appointment['estado']=='atendido')?'selected':''?>>Atendido</option>
            </select>
        </div>

        <div class="field">
            <label>Notas (opcional)</label>
            <textarea name="notas" rows="4"><?=htmlspecialchars($appointment['notas'] ?? '')?></textarea>
        </div>

        <div style="display:flex;gap:8px;">
            <button class="btn btn--primary" type="submit"><?= $appointment ? 'Guardar' : 'Crear' ?></button>
            <a class="btn btn-secondary" href="?r=appointments">Cancelar</a>
        </div>
    </form>
</div>

<?php
// include small JS to improve UX (cache-busted)
$jsFile = __DIR__ . '/../../../../assets/js/appointments.js';
?>
<script src="assets/js/appointments.js?v=<?= file_exists($jsFile) ? filemtime($jsFile) : time() ?>" defer></script>
