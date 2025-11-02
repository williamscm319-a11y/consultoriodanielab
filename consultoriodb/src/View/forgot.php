<?php
$dataDir = realpath(__DIR__ . '/../../data') ?: __DIR__ . '/../../data';
@mkdir($dataDir, 0755, true);
$resetsFile = $dataDir . '/password_resets.json';
$usersFile = $dataDir . '/users.json';
$logFile = $dataDir . '/reset_links.log';

require_once __DIR__ . '/../../src/Lib/Mailer.php'; // nueva utilidad

// Helpers
function readJson($file){ if(!file_exists($file)) return []; $c=@file_get_contents($file); $j=@json_decode($c,true); return is_array($j)?$j:[]; }
function writeJson($file,$data){ $tmp=$file.'.'.uniqid('tmp',true); if(file_put_contents($tmp,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES))===false) return false; return rename($tmp,$file); }
function writeLog($file, $text){ @file_put_contents($file, $text . PHP_EOL, FILE_APPEND | LOCK_EX); }

$messages=[]; $showLink=null;
// DEBUG: muestra enlace en pantalla (solo recomendable en entornos locales)
$DEBUG_DISPLAY_LINK = (php_sapi_name() === 'cli' || (isset($_SERVER['HTTP_HOST']) && (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || strpos($_SERVER['HTTP_HOST'],'127.0.0.1') !== false)));

if($_SERVER['REQUEST_METHOD']==='POST'){
    $email = trim($_POST['email'] ?? '');
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messages[]=['type'=>'error','text'=>'Ingrese un correo válido.'];
    } else {
        $users = readJson($usersFile);
        $found = null;
        foreach($users as $u){ if(isset($u['email']) && strcasecmp($u['email'],$email)===0){ $found=$u; break; } }
        // Respuesta genérica para no filtrar existencia
        $messages[]=['type'=>'info','text'=>'Si ese correo está registrado, recibirá un enlace para restablecer la contraseña.'];

        if($found){
            // generar token seguro (plano) y guardar solo su hash en el servidor
            try{ $token = bin2hex(random_bytes(24)); } catch(Exception $e){ $token = bin2hex(openssl_random_pseudo_bytes(24)); }
            $tokenHash = hash('sha256', $token);

            $resets = readJson($resetsFile);
            if(!is_array($resets)) $resets = [];
            // Guardamos usando el tokenHash como clave
            $resets[$tokenHash] = [
                'email' => $email,
                'expires' => time() + 3600, // 1 hora
                'requested_at' => time()
            ];
            if(writeJson($resetsFile, $resets)){
                // construir enlace absoluto (router ?r=reset&token=PLAIN)
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
                if (substr($scriptDir, -7) === '/public') { $scriptDir = substr($scriptDir, 0, -7); }
                $basePath = $scriptDir === '' ? '' : $scriptDir;
                $resetLink = $scheme . '://' . $host . $basePath . '/?r=reset&token=' . $token;

                // Enviar mediante Mailer
                $subject = "Recuperación de contraseña - Consultorio";
                $message = "Ha solicitado restablecer su contraseña. Abra este enlace (válido 1 hora):\n\n" . $resetLink;
                $sent = \Src\Lib\Mailer::send($email, $subject, $message);

                // Registrar en log siempre
                writeLog($logFile, date('c') . " | reset request for {$email} | token_hash={$tokenHash} | sent=" . ($sent ? '1' : '0') . " | link=" . $resetLink);

                // Mostrar enlace en pantalla si estamos en DEBUG (localhost) o si mail falló
                if ($DEBUG_DISPLAY_LINK || !$sent) {
                    $showLink = $resetLink;
                }
            } else {
                $messages[]=['type'=>'error','text'=>'Error interno al generar el enlace. Intente más tarde.'];
            }
        }
    }
}

// Cargar CSS global si existe, si no fallback
$mainCss = '/consultoriodb/assets/css/app.css';
$fallbackCss = '/consultoriodb/assets/css/forgot.css';
if (!empty($_SERVER['DOCUMENT_ROOT']) && file_exists($_SERVER['DOCUMENT_ROOT'] . $mainCss)) {
	echo '<link rel="stylesheet" href="' . htmlspecialchars($mainCss) . '">';
} else {
	echo '<link rel="stylesheet" href="' . htmlspecialchars($fallbackCss) . '">';
}
?>
<div class="page">
    <div class="card">
        <h2>Recuperar Contraseña</h2>

        <?php foreach($messages as $m):
            $cls = $m['type'] === 'error' ? 'alert alert-danger' : ($m['type'] === 'success' ? 'alert alert-success' : 'alert alert-info');
        ?>
            <div class="<?=htmlspecialchars($cls)?>"><?=htmlspecialchars($m['text'])?></div>
        <?php endforeach; ?>

        <form method="post" class="login-form" novalidate>
            <div class="form-group">
                <label for="email">Correo electrónico registrado</label>
                <input id="email" type="email" name="email" required placeholder="su@correo.com" autocomplete="email">
            </div>
            <div class="form-group">
                <button type="submit" class="btn-primary">Enviar enlace de recuperación</button>
            </div>
        </form>

        <div class="muted"><a href="?r=login">← Volver al inicio de sesión</a></div>

        <?php if(!empty($showLink)): ?>
            <div class="muted" style="margin-top:.6rem">Enlace (prueba / log):</div>
            <div class="link-box"><a href="<?=htmlspecialchars($showLink)?>" target="_blank"><?=htmlspecialchars($showLink)?></a></div>
        <?php endif; ?>
    </div>
</div>
