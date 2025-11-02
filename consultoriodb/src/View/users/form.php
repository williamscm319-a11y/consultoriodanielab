    <div class="content-header">
        <div>
            <h1><?= $user ? 'Editar Usuario' : 'Nuevo Usuario' ?></h1>
            <p class="muted"><?= $user ? 'Modifique los datos del usuario' : 'Complete los datos para crear un nuevo usuario' ?></p>
        </div>
        <div>
            <a href="?r=users" class="nav-pill">Volver</a>
        </div>
    </div>

    <div class="card">
        <form method="post" action="?r=<?=htmlspecialchars($action)?>">
            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf)?>">
            <?php if ($user): ?>
                <input type="hidden" name="id" value="<?=htmlspecialchars($user['id'])?>">
            <?php endif; ?>
            <div class="field">
                <label>Usuario</label>
                <input type="text" name="username" value="<?=htmlspecialchars($user['username'] ?? '')?>" required>
            </div>
            <div class="field">
                <label>Nombre</label>
                <input type="text" name="nombre" value="<?=htmlspecialchars($user['nombre'] ?? '')?>" required>
            </div>
            <div class="field">
                <label>Apellido</label>
                <input type="text" name="apellido" value="<?=htmlspecialchars($user['apellido'] ?? '')?>">
            </div>
            <div class="field">
                <label>Contraseña <?= $user ? '(dejar en blanco para no cambiar)' : '' ?></label>
                <input type="password" name="password" <?= $user ? '' : 'required' ?> >
            </div>
            <div class="field">
                <label>Rol</label>
                <select name="role">
                    <?php $roles = ['developer'=>'developer','odontologo'=>'odontologo','recepcionista'=>'recepcionista']; ?>
                    <?php foreach ($roles as $rk=>$rv): ?>
                        <option value="<?=htmlspecialchars($rk)?>" <?= (isset($user['role']) && $user['role']==$rk) ? 'selected':'' ?>><?=htmlspecialchars($rv)?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-actions">
                <button class="btn btn--primary" type="submit"><?= $user ? 'Actualizar' : 'Crear' ?></button>
                <a class="btn btn-secondary" href="?r=users">Cancelar</a>
            </div>
        </form>
    </div>
