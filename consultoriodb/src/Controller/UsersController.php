<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/User.php';

class UsersController extends BaseController {
    protected function ensureAdmin() {
        if (empty($_SESSION['user_id'])) {
            header('Location: /consultoriodb/?r=login');
            exit;
        }
        $role = $_SESSION['user_role'] ?? '';
        if (!in_array($role, ['admin','developer'])) {
            // no permission
            header('Location: /consultoriodb/?r=home');
            exit;
        }
    }

    public function index() {
        $this->ensureAdmin();
        $q = $_GET['q'] ?? null;
        if ($q) {
            $users = User::search($q);
        } else {
            $users = User::all();
        }
        $this->render('users/index', ['users' => $users, 'query' => $q]);
    }

    public function create() {
        $this->ensureAdmin();
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('users/form', ['action' => 'users_store', 'csrf' => $_SESSION['csrf_token'], 'user' => null]);
    }

    public function store() {
        $this->ensureAdmin();
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF token mismatch'); }
        $username = trim($_POST['username'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $apellido = trim($_POST['apellido'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'recepcionista';
        if (empty($username) || empty($password) || empty($nombre)) {
            // simple validation
            $_SESSION['flash_error'] = 'Complete los campos requeridos.';
            header('Location: /consultoriodb/?r=users_create');
            exit;
        }
        User::create($username, $nombre, $apellido, $password, $role);
        header('Location: /consultoriodb/?r=users');
        exit;
    }

    public function edit() {
        $this->ensureAdmin();
        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /consultoriodb/?r=users'); exit; }
        $user = User::find($id);
        if (!$user) { header('Location: /consultoriodb/?r=users'); exit; }
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('users/form', ['action' => 'users_update', 'csrf' => $_SESSION['csrf_token'], 'user' => $user]);
    }

    public function update() {
        $this->ensureAdmin();
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF token mismatch'); }
        $id = $_POST['id'] ?? null;
        if (!$id) { header('Location: /consultoriodb/?r=users'); exit; }
        $data = [
            'username' => trim($_POST['username'] ?? ''),
            'nombre' => trim($_POST['nombre'] ?? ''),
            'apellido' => trim($_POST['apellido'] ?? ''),
            'role' => $_POST['role'] ?? 'recepcionista',
        ];
        $password = $_POST['password'] ?? '';
        if (!empty($password)) { $data['password'] = $password; }
        User::update($id, $data);
        header('Location: /consultoriodb/?r=users');
        exit;
    }

    public function show() {
        $this->ensureAdmin();
        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /consultoriodb/?r=users'); exit; }
        $user = User::find($id);
        if (!$user) { header('Location: /consultoriodb/?r=users'); exit; }
        $this->render('users/show', ['user' => $user]);
    }

    public function delete() {
        $this->ensureAdmin();
        $id = $_GET['id'] ?? null;
        if ($id) {
            User::delete($id);
        }
        header('Location: /consultoriodb/?r=users');
        exit;
    }
}
