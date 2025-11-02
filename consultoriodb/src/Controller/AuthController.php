<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/User.php';

class AuthController extends BaseController {
    public function showLogin($error = null) {
        // Generar token CSRF
        if (empty($_SESSION['csrf_token'])) {
            try {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } catch (Exception $e) {
                // fallback
                $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
            }
        }
        $this->render('login', ['error' => $error, 'csrf_token' => $_SESSION['csrf_token']]);
    }

    public function login() {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
        $token = $_POST['csrf_token'] ?? '';
        // Validar CSRF
        if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            $this->showLogin('Solicitud inválida (CSRF).');
            return;
        }
        if (empty($username) || empty($password)) {
            $this->showLogin('Ingrese usuario y contraseña.');
            return;
        }
        $user = User::findByUsername($username);
        if (!$user) {
            $this->showLogin('Usuario no encontrado.');
            return;
        }
        if (!password_verify($password, $user['password'])) {
            $this->showLogin('Contraseña incorrecta.');
            return;
        }
        // Login exitoso
        session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_nombre'] = $user['nombre'] . ' ' . ($user['apellido'] ?? '');
        $_SESSION['user_role'] = $user['role'];
        // Invalidate CSRF token after successful login
        unset($_SESSION['csrf_token']);
        header('Location: /consultoriodb/?r=home');
        exit;
    }

    public function logout() {
        session_unset();
        session_destroy();
        header('Location: /consultoriodb/?r=login');
        exit;
    }
}
