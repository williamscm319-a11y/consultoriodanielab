
    <div class="content-header">
        <div>
            <h1>Pacientes</h1>
            <p class="muted">Lista de pacientes registrados. Busca por nombre, documento o teléfono y crea nuevos registros.</p>
        </div>

        <div>
            <a href="?r=patients_create" class="btn btn--primary btn-create" role="button" aria-label="Nuevo paciente">
                <span style="display:inline-block; transform:translateY(-1px);">+</span>
                Nuevo Paciente
            </a>
        </div>
    </div>
    <div class="patients-search">
        <form method="get" action="" class="search-form">
            <input type="hidden" name="r" value="patients">
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="text" name="q" value="<?=htmlspecialchars($query ?? '')?>" placeholder="Buscar por nombre, documento o teléfono" class="search-input" style="flex:1;min-width:180px;">
                <button class="nav-pill" type="submit">Buscar</button>
            </div>
        </form>
    </div>
<br>
<?php if (empty($patients)): ?>
    <p>No hay pacientes registrados.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>Nombre</th><th>Documento</th><th>Teléfono</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($patients as $p): ?>
            <tr>
                <td><?=htmlspecialchars($p['nombre'])?></td>
                <td><?=htmlspecialchars($p['documento'])?></td>
                <td><?=htmlspecialchars($p['telefono'])?></td>
                <td>
                    <div class="actions">
                        <a class="action-btn action-view" href="?r=patients_show&id=<?=urlencode($p['id'])?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M21 21l-4.35-4.35" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>Ver</span>
                        </a>
                        <?php if (($_SESSION['user_role'] ?? '') !== 'recepcionista'): ?>
                        <a class="action-btn action-edit" href="?r=patients_edit&id=<?=urlencode($p['id'])?>">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 21l3-0.75L18.75 7.5l-2.25-2.25L3 21z" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>Editar</span>
                        </a>
                        <?php endif; ?>
                        <?php if (($_SESSION['user_role'] ?? '') !== 'recepcionista'): ?>
                        <a class="action-btn action-delete" href="?r=patients_delete&id=<?=urlencode($p['id'])?>" onclick="return confirm('¿Eliminar paciente?');">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 6h18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 6v12a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2V6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M10 11v6M14 11v6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>Eliminar</span>
                        </a>
                        <?php endif; ?>
                        <a class="action-btn action-edit" href="?r=appointments_create&patient_id=<?=urlencode($p['id'])?>" title="Agendar cita para este paciente">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 7v5l3 3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span>Cita</span>
                        </a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>

