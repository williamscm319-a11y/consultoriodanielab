<?php
  $userName = !empty($_SESSION['user_nombre']) ? htmlspecialchars($_SESSION['user_nombre']) : 'Usuario';
?>
<nav class="navbar" role="navigation" aria-label="Barra principal">
    <div class="navbar-left">
    <a href="/consultoriodb/?r=home" class="navbar-brand">ConsultorioDB</a>
        <?php $userRole = $_SESSION['user_role'] ?? null; ?>
        <ul class="nav-list" role="menubar" aria-label="Menú principal">
            <li class="nav-item has-sub" role="none">
                <a href="#" class="nav-link" aria-haspopup="true" aria-expanded="false">Gestionar</a>
                <ul class="sub-list" role="menu" aria-label="Gestionar">
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=patients">Pacientes</a></li>
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=appointments">Citas</a></li>
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=dentists">Odontólogos</a></li>
                    <?php if ($userRole !== 'recepcionista'): ?>
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=treatments">Tratamientos</a></li>
                    <?php endif; ?>
                </ul>
            </li>

            <li class="nav-item has-sub" role="none">
                <a href="#" class="nav-link" aria-haspopup="true" aria-expanded="false">Finanzas</a>
                <ul class="sub-list" role="menu" aria-label="Finanzas">
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=finances">Pagos</a></li>
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=budgets">Presupuestos</a></li>
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=convenios">Convenios / Empresas</a></li>
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=convenios_create">Registrar empresa</a></li>
                </ul>
            </li>

            <?php if ($userRole !== 'recepcionista'): ?>
            <li class="nav-item" role="none"><a role="menuitem" class="nav-link" href="?r=reports">Reportes</a></li>
            <?php endif; ?>

            <?php if (in_array($userRole, ['developer'])): ?>
            <li class="nav-item has-sub" role="none">
                <a href="#" class="nav-link" aria-haspopup="true" aria-expanded="false">Usuarios</a>
                <ul class="sub-list" role="menu" aria-label="Usuarios">
                    <li role="none"><a role="menuitem" class="sub-item" href="?r=users">Gestión de usuarios</a></li>
                </ul>
            </li>
            <?php endif; ?>
        </ul>
    </div>

    <div class="navbar-right">
        <span class="user-greeting">Hola, <?= $userName ?></span>
        <a href="?r=profile" class="nav-link" title="Mi perfil">Perfil</a>
        <a href="?r=logout" class="btn btn-logout" role="button" aria-label="Cerrar sesión">Salir</a>
    </div>
</nav>
