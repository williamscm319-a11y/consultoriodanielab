<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Budget.php';
require_once __DIR__ . '/../Model/Patient.php';

class BudgetsController extends BaseController {
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) { header('Location: /consultoriodb/?r=login'); exit; }
    }

    public function index() {
        $this->ensureLogged();
        $budgets = Budget::all();
        $this->render('budgets/index', ['budgets' => $budgets]);
    }

    public function create() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','developer']);
        $patients = Patient::all();
        require_once __DIR__ . '/../Model/Treatment.php';
        $treatments = Treatment::all();
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('budgets/form', ['action' => 'budgets_store', 'budget' => null, 'patients' => $patients, 'treatments' => $treatments, 'csrf' => $_SESSION['csrf_token']]);
    }

    public function store() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF mismatch'); }
        $items = [];
        $t_ids = $_POST['tratamiento_id'] ?? [];
        $cant = $_POST['cantidad'] ?? [];
        $price = $_POST['precio_unitario'] ?? [];
        for ($i=0;$i<count($t_ids);$i++) {
            if (empty($t_ids[$i]) && empty($price[$i])) continue;
            $items[] = ['tratamiento_id' => $t_ids[$i] ?? null, 'cantidad' => $cant[$i] ?? 1, 'precio_unitario' => $price[$i] ?? 0];
        }
        $data = [
            'paciente_id' => $_POST['paciente_id'] ?? null,
            'estado' => $_POST['estado'] ?? 'pendiente',
            'items' => $items
        ];
        $id = Budget::create($data);
        header('Location: /consultoriodb/?r=budgets'); exit;
    }

    public function edit() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','developer']);
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $budget = Budget::find($id); if (!$budget) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $patients = Patient::all();
        require_once __DIR__ . '/../Model/Treatment.php';
        $treatments = Treatment::all();
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('budgets/form', ['action' => 'budgets_update', 'budget' => $budget, 'patients' => $patients, 'treatments' => $treatments, 'csrf' => $_SESSION['csrf_token']]);
    }

    public function update() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF mismatch'); }
        $id = $_POST['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $items = [];
        $t_ids = $_POST['tratamiento_id'] ?? [];
        $cant = $_POST['cantidad'] ?? [];
        $price = $_POST['precio_unitario'] ?? [];
        for ($i=0;$i<count($t_ids);$i++) {
            if (empty($t_ids[$i]) && empty($price[$i])) continue;
            $items[] = ['tratamiento_id' => $t_ids[$i] ?? null, 'cantidad' => $cant[$i] ?? 1, 'precio_unitario' => $price[$i] ?? 0];
        }
        $data = [
            'paciente_id' => $_POST['paciente_id'] ?? null,
            'estado' => $_POST['estado'] ?? 'pendiente',
            'items' => $items
        ];
        Budget::update($id, $data);
        header('Location: /consultoriodb/?r=budgets'); exit;
    }

    public function delete() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','admin','developer']);
        $id = $_GET['id'] ?? null; if ($id) { Budget::delete($id); }
        header('Location: /consultoriodb/?r=budgets'); exit;
    }

    public function show() {
        $this->ensureLogged();
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $budget = Budget::find($id); if (!$budget) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $this->render('budgets/show', ['budget' => $budget]);
    }

    // Convierte un presupuesto en cita (crea una cita básica que el usuario puede editar)
    public function toAppointment() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','admin','developer']);
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $budget = Budget::find($id); if (!$budget) { header('Location: /consultoriodb/?r=budgets'); exit; }
        // Requerir modelo de citas
        require_once __DIR__ . '/../Model/Appointment.php';
        // Tomamos el primer item válido para usar como tratamiento (si hay)
        $firstItem = $budget['items'][0] ?? null;
        $tratamiento_id = $firstItem['tratamiento_id'] ?? null;
        $data = [
            'paciente_id' => $budget['paciente_id'] ?? null,
            'tratamiento_id' => $tratamiento_id,
            // fecha por defecto: ahora; usuario puede editar después
            'fecha' => date('Y-m-d H:i:s'),
            'notas' => 'Generada desde presupuesto #' . ($budget['id'] ?? ''),
        ];
        $newId = Appointment::create($data);
        if ($newId) {
            header('Location: /consultoriodb/?r=appointments_edit&id=' . urlencode($newId)); exit;
        }
        header('Location: /consultoriodb/?r=budgets_show&id=' . urlencode($id)); exit;
    }

    // Genera un pago sencillo asociado al presupuesto
    public function toPayment() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','admin','developer']);
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $budget = Budget::find($id); if (!$budget) { header('Location: /consultoriodb/?r=budgets'); exit; }
        require_once __DIR__ . '/../Model/Payment.php';
        $data = [
            'paciente_id' => $budget['paciente_id'] ?? null,
            'monto' => $budget['total'] ?? 0,
            'metodo' => 'efectivo',
            'nota' => 'Pago generado desde presupuesto #' . ($budget['id'] ?? ''),
            'presupuesto_id' => $budget['id'] ?? null,
        ];
        $payId = Payment::create($data);
        if ($payId) {
            header('Location: /consultoriodb/?r=finances_edit&id=' . urlencode($payId)); exit;
        }
        header('Location: /consultoriodb/?r=budgets_show&id=' . urlencode($id)); exit;
    }

    // Vista imprimible del presupuesto (para descargar como PDF desde el navegador)
    public function print() {
        $this->ensureLogged();
        // imprimir vista permitida para usuarios autenticados (se admite recepcionista/dentista/admin)
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=budgets'); exit; }
        $budget = Budget::find($id); if (!$budget) { header('Location: /consultoriodb/?r=budgets'); exit; }
        // Si se solicita descarga automática (download=1), pasamos la bandera a la vista
        $auto = !empty($_GET['download']) && $_GET['download'] == '1';
        $this->render('budgets/print', ['budget' => $budget, 'autoPrint' => $auto]);
    }
}

?>
