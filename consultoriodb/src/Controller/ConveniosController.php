<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Database.php';
require_once __DIR__ . '/../Model/Convenio.php';

class ConveniosController extends BaseController {
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) { header('Location: /consultoriodb/?r=login'); exit; }
    }

    public function index() {
        $this->ensureLogged();
        $convenios = Convenio::all();
        $this->render('convenios/index', ['convenios' => $convenios]);
    }

    public function create() {
        $this->ensureLogged();
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('convenios/form', ['action' => 'convenios_store', 'convenio' => null, 'csrf' => $_SESSION['csrf_token']]);
    }

    public function store() {
        $this->ensureLogged();
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF mismatch'); }
        $data = [
            'nombre' => $_POST['nombre'] ?? null,
            'direccion' => $_POST['direccion'] ?? null,
            'numero_poliza' => $_POST['numero_poliza'] ?? null,
            'contacto' => $_POST['contacto'] ?? null,
            'telefono' => $_POST['telefono'] ?? null,
        ];
        $id = Convenio::create($data);
        header('Location: /consultoriodb/?r=convenios'); exit;
    }
}
