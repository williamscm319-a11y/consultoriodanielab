<?php $user = $user ?? null; ?>
    <div class="content-header">
        <div>
            <h1>Mi perfil</h1>
            <p class="muted">Información de la cuenta</p>
        </div>
        <div>
            <a href="?r=users" class="nav-pill">Volver</a>
        </div>
    </div>

    <?php if (!$user): ?>
        <p>Usuario no encontrado.</p>
    <?php else: ?>
        <div class="card">
            <div class="field"><strong>Usuario:</strong> <?=htmlspecialchars($user['username'])?></div>
            <div class="field"><strong>Nombre:</strong> <?=htmlspecialchars($user['nombre'] . ' ' . ($user['apellido'] ?? ''))?></div>
            <div class="field"><strong>Rol:</strong> <?=htmlspecialchars($user['role'])?></div>
            <div style="margin-top:12px;">
                <?php if (in_array($_SESSION['user_role'] ?? '', ['developer'])): ?>
                    <a class="btn btn--primary" href="?r=users_edit&id=<?=urlencode($user['id'])?>">Editar</a>
                <?php endif; ?>
                <a class="btn btn-secondary" href="?r=logout">Salir</a>
            </div>
        </div>
    <?php endif; ?>
