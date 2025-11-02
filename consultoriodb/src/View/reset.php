<?php
$dataDir = realpath(__DIR__ . '/../../data') ?: __DIR__ . '/../../data';
@mkdir($dataDir, 0755, true);
$resetsFile = $dataDir . '/password_resets.json';
$usersFile = $dataDir . '/users.json';
$logFile = $dataDir . '/reset_links.log';

function readJson($file){ if(!file_exists($file)) return []; $c=@file_get_contents($file); $j=@json_decode($c,true); return is_array($j)?$j:[]; }
function writeJson($file,$data){ $tmp=$file.'.'.uniqid('tmp',true); if(file_put_contents($tmp,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES))===false) return false; return rename($tmp,$file); }
function writeLog($file, $text){ @file_put_contents($file, $text . PHP_EOL, FILE_APPEND | LOCK_EX); }

// Obtener token plano del enlace y calcular su hash para buscar en storage
$token = $_GET['token'] ?? ($_POST['token'] ?? '');
$messages=[]; $valid=false; $email=null;
$resets = readJson($resetsFile);

if ($token !== '') {
    $tokenHash = hash('sha256', $token);
    if (isset($resets[$tokenHash])) {
        $entry = $resets[$tokenHash];
        if (time() <= ($entry['expires'] ?? 0)) {
            $valid = true;
            $email = $entry['email'];
        } else {
            $messages[]=['type'=>'error','text'=>'El enlace ha expirado. Solicite uno nuevo.'];
            unset($resets[$tokenHash]); writeJson($resetsFile,$resets);
            writeLog($logFile, date('c') . " | expired token used | token_hash={$tokenHash}");
        }
    } else {
        $messages[]=['type'=>'error','text'=>'Token inválido o no proporcionado.'];
        writeLog($logFile, date('c') . " | invalid token access | token_hash={$tokenHash}");
    }
} else {
    $messages[]=['type'=>'error','text'=>'Token inválido o no proporcionado.'];
}

if($_SERVER['REQUEST_METHOD'] === 'POST' && $valid){
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    if(strlen($password) < 8){
        $messages[]=['type'=>'error','text'=>'La contraseña debe tener al menos 8 caracteres.'];
    } elseif($password !== $password2){
        $messages[]=['type'=>'error','text'=>'Las contraseñas no coinciden.'];
    } else {
        $users = readJson($usersFile);
        if(!is_array($users)) $users = [];
        $updated = false;
        for($i=0;$i<count($users);$i++){
            if(isset($users[$i]['email']) && strcasecmp($users[$i]['email'],$email)===0){
                $users[$i]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                $updated = true; break;
            }
        }
        if(!$updated){
            $username = strstr($email,'@',true) ?: $email;
            $users[] = ['username'=>$username,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT)];
        }
        if(writeJson($usersFile,$users)){
            // eliminar token (por hash) y log
            unset($resets[$tokenHash]); writeJson($resetsFile,$resets);
            $messages[]=['type'=>'success','text'=>'Contraseña actualizada correctamente. Será redirigido al inicio de sesión dentro de 4 segundos.'];
            writeLog($logFile, date('c') . " | password reset success | email={$email} | token_hash={$tokenHash}");
            $valid = false;
            // redirigir al login después de 4s
            header("Refresh:4; url=/consultoriodb/?r=login");
        } else {
            $messages[]=['type'=>'error','text'=>'Error al guardar la nueva contraseña. Intente de nuevo.'];
            writeLog($logFile, date('c') . " | password reset write error | email={$email} | token_hash={$tokenHash}");
        }
    }
}

// Cargar CSS: preferir la hoja global app.css (en assets/css), comprobando rutas comunes.
// Si no existe, usar el CSS fallback específico.
$possibleAppPaths = [
    $_SERVER['DOCUMENT_ROOT'] . '/consultoriodb/assets/css/app.css',
    __DIR__ . '/../../assets/css/app.css',
    $_SERVER['DOCUMENT_ROOT'] . '/assets/css/app.css'
];
$appCssFound = false;
foreach ($possibleAppPaths as $p) {
    if (!empty($p) && file_exists($p)) { $appCssFound = true; break; }
}

if ($appCssFound) {
    // incluir la hoja global (ruta pública desde la web)
    // intenta determinar la ruta pública más probable
    $publicAppCss = '/consultoriodb/assets/css/app.css';
    if (!file_exists($_SERVER['DOCUMENT_ROOT'] . $publicAppCss)) {
        // fallback a /assets/css/app.css si la app está en otro subdirectorio
        $publicAppCss = '/assets/css/app.css';
    }
    echo '<link rel="stylesheet" href="' . htmlspecialchars($publicAppCss) . '">';
} else {
    // fallback: incluir reset.css (asegura apariencia consistente aun sin app.css)
    $publicResetCss = '/consultoriodb/assets/css/reset.css';
    if (!file_exists($_SERVER['DOCUMENT_ROOT'] . $publicResetCss)) {
        $publicResetCss = '/assets/css/reset.css';
    }
    echo '<link rel="stylesheet" href="' . htmlspecialchars($publicResetCss) . '">';
}
?>
<div class="page">
    <div class="card">
        <h2>Restablecer Contraseña</h2>

        <?php foreach($messages as $m):
            $cls = $m['type'] === 'error' ? 'alert alert-danger' : ($m['type'] === 'success' ? 'alert alert-success' : 'alert alert-info');
        ?>
            <div class="<?=htmlspecialchars($cls)?>"><?=htmlspecialchars($m['text'])?></div>
        <?php endforeach; ?>

        <?php if($valid): ?>
            <form method="post" class="login-form" novalidate>
                <input type="hidden" name="token" value="<?=htmlspecialchars($token)?>">
                <div class="form-group">
                    <label for="password">Nueva contraseña</label>
                    <input id="password" type="password" name="password" required placeholder="Al menos 8 caracteres" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="password2">Confirmar contraseña</label>
                    <input id="password2" type="password" name="password2" required autocomplete="new-password">
                </div>
                <div class="form-group">
                    <button type="submit" class="btn-primary">Actualizar contraseña</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted">Si necesita un nuevo enlace, solicítelo desde la página de recuperación.</p>
            <div class="muted"><a href="?r=forgot">Solicitar enlace de recuperación</a></div>
        <?php endif; ?>

        <div class="muted"><a href="?r=login">← Volver al inicio de sesión</a></div>
    </div>
</div>
