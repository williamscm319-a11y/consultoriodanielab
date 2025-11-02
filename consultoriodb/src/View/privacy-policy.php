<?php
// ...existing code...
?>
<?php
$mainCss = '/consultoriodb/assets/css/app.css';
$fallbackCss = '/consultoriodb/assets/css/privacy-policy.css';
if (!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $mainCss)) {
	echo '<link rel="stylesheet" href="' . htmlspecialchars($mainCss) . '">';
} else {
	echo '<link rel="stylesheet" href="' . htmlspecialchars($fallbackCss) . '">';
}
?>
<div class="page">
    <div class="card">
        <h1>Política de Datos y Privacidad</h1>
        <p class="muted">Última actualización: <?=date('Y-m-d')?></p>

        <p>En el <strong>Consultorio Odontológico Daniela Berrios</strong> tratamos la información personal con responsabilidad. Esta política explica qué datos recogemos, con qué finalidad y los derechos que asisten a las personas.</p>

        <h2>1. Datos que recopilamos</h2>
        <ul>
            <li>Datos identificativos: nombre, apellidos, correo electrónico y teléfono.</li>
            <li>Datos clínicos: historial médico y odontológico, tratamientos y citas.</li>
            <li>Datos técnicos: registros de acceso, auditoría y cambios en el sistema.</li>
        </ul>

        <h2>2. Finalidad del tratamiento</h2>
        <ul>
            <li>Gestión segura de citas y expedientes clínicos.</li>
            <li>Comunicación con pacientes sobre citas y tratamientos.</li>
            <li>Cumplimiento de obligaciones legales y sanitarias.</li>
        </ul>

        <h2>3. Conservación y seguridad</h2>
        <p>Los datos se conservan el tiempo necesario para las finalidades indicadas. Se aplican medidas técnicas y organizativas (control de accesos, contraseñas seguras, backups y permisos de archivo) para proteger los datos frente a accesos no autorizados, pérdida o alteración.</p>

        <h2>4. Derechos</h2>
        <p>Puede solicitar acceso, rectificación, supresión, limitación u oposición, así como la portabilidad de sus datos. Para ejercer sus derechos contacte con el administrador del sistema.</p>

        <h2>5. Recuperación de contraseña</h2>
        <p>El sistema incluye un mecanismo seguro de recuperación de contraseñas (token con caducidad). Si solicita recuperación se le enviará un enlace temporal al correo registrado.</p>

        <p>Contacto del responsable: administrador del sistema (acceda desde la interfaz del consultorio).</p>

        <div style="margin-top:1rem">
            <a href="?r=login" class="btn-primary">Volver al inicio de sesión</a>
        </div>
    </div>
</div>
