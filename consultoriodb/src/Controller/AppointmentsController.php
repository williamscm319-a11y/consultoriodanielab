<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Appointment.php';
require_once __DIR__ . '/../Model/Patient.php';
require_once __DIR__ . '/../Model/Treatment.php';

class AppointmentsController extends BaseController {
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) {
            header('Location: /consultoriodb/?r=login'); exit;
        }
    }

    public function index() {
        $this->ensureLogged();
        $appointments = Appointment::all();
        $this->render('appointments/index', ['appointments' => $appointments]);
    }

    public function create() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','odontologo','developer']);
        // cargar lista de pacientes
        $patients = Patient::all();
        $treatments = Treatment::all();
        $prePatient = $_GET['patient_id'] ?? null;
        $appointment = null;
        if ($prePatient) {
            $appointment = ['paciente_id' => $prePatient, 'fecha' => null, 'duracion_min' => 30, 'estado' => 'pendiente', 'notas' => ''];
        }
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('appointments/form', ['action' => 'appointments_store', 'appointment' => $appointment, 'patients' => $patients, 'treatments' => $treatments, 'csrf' => $_SESSION['csrf_token']]);
    }

    public function store() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','odontologo','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF mismatch'); }
        // Persistir tratamiento_id y notas (asegúrate de aplicar la migración SQL antes de usar)
        $data = [
            'paciente_id' => $_POST['paciente_id'] ?? null,
            'odontologo_id' => $_POST['odontologo_id'] ?? null,
            'tratamiento_id' => $_POST['tratamiento_id'] ?? null,
            'notas' => $_POST['notas'] ?? null,
            'fecha' => $_POST['fecha'] ?? null,
            'duracion_min' => $_POST['duracion_min'] ?? ($_POST['duracion_minutos'] ?? null),
            'estado' => $_POST['estado'] ?? 'pendiente',
        ];
        $id = Appointment::create($data);
        header('Location: /consultoriodb/?r=appointments'); exit;
    }

    public function edit() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','odontologo','developer']);
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=appointments'); exit; }
        $appointment = Appointment::find($id);
        if (!$appointment) { header('Location: /consultoriodb/?r=appointments'); exit; }
        $patients = Patient::all();
        $treatments = Treatment::all();
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('appointments/form', ['action' => 'appointments_update', 'appointment' => $appointment, 'patients' => $patients, 'treatments' => $treatments, 'csrf' => $_SESSION['csrf_token']]);
    }

    public function update() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','odontologo','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { die('CSRF mismatch'); }
        $id = $_POST['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=appointments'); exit; }
        $data = [
            'paciente_id' => $_POST['paciente_id'] ?? null,
            'odontologo_id' => $_POST['odontologo_id'] ?? null,
            'tratamiento_id' => $_POST['tratamiento_id'] ?? null,
            'notas' => $_POST['notas'] ?? null,
            'fecha' => $_POST['fecha'] ?? null,
            'duracion_min' => $_POST['duracion_min'] ?? ($_POST['duracion_minutos'] ?? null),
            'estado' => $_POST['estado'] ?? 'pendiente',
        ];
        Appointment::update($id, $data);
        header('Location: /consultoriodb/?r=appointments'); exit;
    }

    public function delete() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','odontologo','developer']);
        $id = $_GET['id'] ?? null; if ($id) { Appointment::delete($id); }
        header('Location: /consultoriodb/?r=appointments'); exit;
    }

    public function show() {
        $this->ensureLogged();
        $id = $_GET['id'] ?? null; if (!$id) { header('Location: /consultoriodb/?r=appointments'); exit; }
        $appointment = Appointment::find($id);
        if (!$appointment) { header('Location: /consultoriodb/?r=appointments'); exit; }
        $this->render('appointments/show', ['appointment' => $appointment]);
    }

    // Endpoint JSON para los eventos del calendario
    public function calendarEvents() {
        header('Content-Type: application/json; charset=utf-8');
        $events = Appointment::getAllAppointmentsForCalendar();
        echo json_encode($events);
        exit;
    }
}

