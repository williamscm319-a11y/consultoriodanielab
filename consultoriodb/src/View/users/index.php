    <div class="content-header">
        <div>
            <h1>Usuarios</h1>
            <p class="muted">Gestión de usuarios del sistema. Crea, edita y administra accesos.</p>
        </div>

        <div>
            <a href="?r=users_create" class="btn btn--primary btn-create" role="button" aria-label="Nuevo usuario">
                <span style="display:inline-block; transform:translateY(-1px);">+</span>
                Nuevo Usuario
            </a>
        </div>
    </div>

    <div class="users-search">
        <form method="get" action="" class="search-form">
            <input type="hidden" name="r" value="users">
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="text" name="q" value="<?=htmlspecialchars($query ?? '')?>" placeholder="Buscar por usuario o nombre" class="search-input" style="flex:1;min-width:180px;">
                <button class="nav-pill" type="submit">Buscar</button>
            </div>
        </form>
    </div>
<br>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger"><?=htmlspecialchars($_SESSION['flash_error'])?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<?php if (empty($users)): ?>
    <p>No hay usuarios registrados.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th>Creado</th><th>Acciones</th></tr></thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?=htmlspecialchars($u['username'])?></td>
                <td><?=htmlspecialchars($u['nombre'] . ' ' . ($u['apellido'] ?? ''))?></td>
                <td><?=htmlspecialchars($u['role'])?></td>
                <td><?=htmlspecialchars($u['created_at'] ?? '')?></td>
                <td>
                    <div class="actions">
                        <a class="action-btn action-view" href="?r=users_show&id=<?=urlencode($u['id'])?>"><span>Ver</span></a>
                        <a class="action-btn action-edit" href="?r=users_edit&id=<?=urlencode($u['id'])?>"><span>Editar</span></a>
                        <a class="action-btn action-delete" href="?r=users_delete&id=<?=urlencode($u['id'])?>" onclick="return confirm('¿Eliminar usuario?');"><span>Eliminar</span></a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>
