    <div class="content-header">
        <div>
            <h1>Detalle de Usuario</h1>
            <p class="muted">Información básica del usuario</p>
        </div>
        <div>
            <a href="?r=users" class="nav-pill">Volver</a>
        </div>
    </div>

    <div class="card">
        <div class="field"><strong>Usuario:</strong> <?=htmlspecialchars($user['username'])?></div>
        <div class="field"><strong>Nombre:</strong> <?=htmlspecialchars($user['nombre'] . ' ' . ($user['apellido'] ?? ''))?></div>
        <div class="field"><strong>Rol:</strong> <?=htmlspecialchars($user['role'])?></div>
        <div class="field"><strong>Creado:</strong> <?=htmlspecialchars($user['created_at'] ?? '')?></div>
        <div style="margin-top:12px;">
            <a class="btn btn--primary" href="?r=users_edit&id=<?=urlencode($user['id'])?>">Editar</a>
            <a class="btn btn-secondary" href="?r=users">Volver</a>
        </div>
    </div>
