<div class="login-split">
    <div class="left-panel">
        <div class="left-content">
            <h3 class="project-main-title">SISTEMAS DE GESTIÓN AUTOMATIZADO</h3>
            
            <div class="system-info">
                <h4>Consultorio Odontológico Daniela Berrios</h4>
                <ul class="info-list">
                    <li><span class="muted">Versión:</span> 1.0.3</li>
                    <li>
                        <a href="?r=privacy-policy" class="privacy-link">Política de Datos y Privacidad</a>
                    </li>
                </ul>
            </div>

            <div class="support-info">
                <h4>Integrantes del Proyecto</h4>
                <div class="contact-detail">
                    Nixon Garcia
                </div>
                <div class="contact-detail">
                    Flavya Curiel
                </div>
            </div>

            <div class="left-cta">Acceso Restringido</div>
        </div>
    </div>
    
    <div class="right-panel">
        <div class="card">
            <div class="brand">
                <div class="brand-text">CONSULTORIO DENTAL</div>
            </div>
            <h2>Iniciar Sesión</h2>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?=htmlspecialchars($error)?></div>
            <?php endif; ?>
            
            <form method="post" action="?r=auth" class="login-form">
                <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrf_token ?? '')?>">
                <div class="form-group">
                    <input type="text" name="username" required placeholder="Usuario" autocomplete="username">
                </div>
                <div class="form-group">
                    <input type="password" name="password" required placeholder="Contraseña" autocomplete="current-password">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-primary">Acceder</button>
                </div>
                <div class="muted recovery-link"><a href="?r=forgot">¿Olvidó su contraseña?</a></div>
            </form>
        </div>
    </div>
</div>