<?php
class BaseController {
    protected $basePath;
    public function __construct() {
        $this->basePath = dirname(__DIR__, 2);
    }
    protected function render($view, $data = []) {
        $viewFile = __DIR__ . '/../View/' . $view . '.php';
        if (!file_exists($viewFile)) {
            echo "View not found: $viewFile";
            return;
        }
        // Variables para la vista
        extract($data, EXTR_SKIP);
        // variable para layout
        $currentView = $view;
        require_once __DIR__ . '/../View/layout.php';
    }

    // Helper de roles y permisos
    protected function getUserRole() {
        return $_SESSION['user_role'] ?? null;
    }

    protected function hasRole($roles) {
        $role = $this->getUserRole();
        if (is_array($roles)) {
            return in_array($role, $roles, true);
        }
        return $role === $roles;
    }

    protected function ensureRole($roles) {
        // Si no está logueado, enviar al login
        if (empty($_SESSION['user_id'])) {
            header('Location: /consultoriodb/?r=login'); exit;
        }
        if (!$this->hasRole($roles)) {
            // acceso denegado: redirigir a home por defecto
            header('Location: /consultoriodb/?r=home'); exit;
        }
    }
}
