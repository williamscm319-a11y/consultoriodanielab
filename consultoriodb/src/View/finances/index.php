    <div class="content-header">
        <div>
            <h1>Pagos</h1>
            <p class="muted">Lista y control de pagos registrados.</p>
        </div>

        <div>
            <a href="?r=finances_create" class="btn btn--primary btn-create" role="button" aria-label="Registrar pago">Registrar pago</a>
        </div>
    </div>

<div class="finances-filters">
    <form method="get" action="">
        <input type="hidden" name="r" value="finances">
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;align-items:center">
            <div class="field">
                <label>Desde</label>
                <input type="date" name="from" class="" value="<?=htmlspecialchars($_GET['from'] ?? '')?>">
            </div>
            <div class="field">
                <label>Hasta</label>
                <input type="date" name="to" class="" value="<?=htmlspecialchars($_GET['to'] ?? '')?>">
            </div>
            <div class="field" style="min-width:220px;">
                <label>Busqueda</label>
                <input type="text" name="q" class="search-input" value="<?=htmlspecialchars($_GET['q'] ?? '')?>" placeholder="Paciente, metodo, comprobante...">
            </div>
            <div style="display:flex;gap:8px;align-items:center">
                <button class="btn-primary" type="submit">Filtrar</button>
            </div>
        </div>
    </form>
</div>

<?php if (empty($payments)): ?>
    <div class="card">No hay pagos registrados.</div>
<?php else: ?>
    <div class="table-responsive">
    <table class="table">
    <thead><tr><th>Paciente</th><th>Monto</th><th>Método</th><th>Relacionado</th><th>Fecha / Comprobante</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($payments as $p): ?>
            <tr>
                <td><?php $pn = $p['paciente_nombre'] ?? $p['paciente_documento'] ?? ($p['paciente_id'] ?? null); echo htmlspecialchars($pn ?: '(sin paciente)'); ?></td>
                <td>
                    <?=htmlspecialchars(number_format((float)($p['monto'] ?? 0), 2, ',', '.'))?><br>
                    <?php if (isset($p['monto_copago'])): ?>
                        <small>Paciente: <?=htmlspecialchars(number_format((float)$p['monto_copago'],2,',','.'))?></small><br>
                    <?php endif; ?>
                    <?php if (isset($p['monto_convenio'])): ?>
                        <small>Convenio: <?=htmlspecialchars(number_format((float)$p['monto_convenio'],2,',','.'))?></small>
                    <?php endif; ?>
                </td>
                <td><?=htmlspecialchars($p['metodo'] ?? '')?> <?php if (!empty($p['tipo_pago'])): ?><br><small><?=htmlspecialchars($p['tipo_pago'])?></small><?php endif; ?></td>
                <td>
                    <?php if (!empty($p['tratamiento_nombre'])): ?>
                        Tratamiento: <?=htmlspecialchars($p['tratamiento_nombre'])?><br>
                    <?php elseif (!empty($p['cita_fecha'])): ?>
                        Cita: <?=htmlspecialchars($p['cita_fecha'])?><br>
                    <?php endif; ?>
                </td>
                <td>
                    <?=htmlspecialchars($p['fecha_pago'] ?? '')?><br>
                    <?php if (!empty($p['comprobante_num'])): ?>
                        <strong><?=htmlspecialchars($p['comprobante_tipo'] ?? 'comprobante')?>:</strong> <?=htmlspecialchars($p['comprobante_num'])?>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="actions">
                        <a class="action-btn action-view" href="?r=finances_show&id=<?=urlencode($p['id'])?>">Ver</a>
                        <a class="action-btn action-edit" href="?r=finances_edit&id=<?=urlencode($p['id'])?>">Editar</a>
                        <a class="action-btn action-delete" href="?r=finances_delete&id=<?=urlencode($p['id'])?>" onclick="return confirm('¿Eliminar pago?')">Eliminar</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>
