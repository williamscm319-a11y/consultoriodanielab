<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Treatment.php';

class TreatmentsController extends BaseController {
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) { header('Location: /consultoriodb/?r=login'); exit; }
    }

    public function index() {
        // No permitir acceso al módulo de tratamientos a recepcionistas
        $this->ensureRole(['admin','developer','odontologo']);
        $treatments = Treatment::all();
        $this->render('treatments/index', ['treatments' => $treatments]);
    }

    public function create() {
        $this->ensureLogged();
        $this->ensureRole(['admin','developer']);
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('treatments/form', ['action' => 'treatments_store', 'treatment' => null, 'csrf' => $_SESSION['csrf_token']]);
    }

    public function store() {
        $this->ensureLogged();
        $this->ensureRole(['admin','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF mismatch'); }
        $data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'precio' => str_replace(',', '.', ($_POST['precio'] ?? '0')),
        ];
        Treatment::create($data);
        header('Location: /consultoriodb/?r=treatments'); exit;
    }

    public function edit() {
        $this->ensureLogged();
        $this->ensureRole(['admin','developer']);
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=treatments'); exit; }
        $treatment = Treatment::find($id);
        if (!$treatment) { header('Location: /consultoriodb/?r=treatments'); exit; }
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('treatments/form', ['action' => 'treatments_update', 'treatment' => $treatment, 'csrf' => $_SESSION['csrf_token']]);
    }

    public function update() {
        $this->ensureLogged();
        $this->ensureRole(['admin','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF mismatch'); }
        $id = $_POST['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=treatments'); exit; }
        $data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'descripcion' => trim($_POST['descripcion'] ?? ''),
            'precio' => str_replace(',', '.', ($_POST['precio'] ?? '0')),
        ];
        Treatment::update($id, $data);
        header('Location: /consultoriodb/?r=treatments'); exit;
    }

    public function delete() {
        $this->ensureLogged();
        $this->ensureRole(['admin','developer']);
        $id = $_GET['id'] ?? null; if ($id) { Treatment::delete($id); }
        header('Location: /consultoriodb/?r=treatments'); exit;
    }

    public function show() {
        // Mostrar tratamiento: no permitir a recepcionistas
        $this->ensureRole(['admin','developer','odontologo']);
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=treatments'); exit; }
        $treatment = Treatment::find($id);
        if (!$treatment) { header('Location: /consultoriodb/?r=treatments'); exit; }
        $this->render('treatments/show', ['treatment' => $treatment]);
    }
}

?>
