<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Payment.php';
require_once __DIR__ . '/../Model/Patient.php';
require_once __DIR__ . '/../Model/Treatment.php';
require_once __DIR__ . '/../Model/Appointment.php';

class FinancesController extends BaseController {
    
    // --- Lógica de Seguridad ---
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) { header('Location: /consultoriodb/?r=login'); exit; }
    }

    // --- Funciones Auxiliares ---

    /**
     * Carga dependencias comunes (convenios, odontologos, planes) para el formulario.
     * @return array
     */
    private function _loadDependencies() {
        $convenios = [];
        $odontologos = [];
        $planes = [];
        // Cargar modelos requeridos
        require_once __DIR__ . '/../Model/Treatment.php';
        require_once __DIR__ . '/../Model/Appointment.php';
        $treatments = Treatment::all();
        $appointments = Appointment::all(200);

        if (class_exists('Database')) {
            try {
                require_once __DIR__ . '/../Model/Database.php';
                $pdo = Database::getConnection();
                
                // convenios
                $stmt = $pdo->query("SELECT id, nombre FROM convenios_empresariales ORDER BY nombre LIMIT 100");
                $convenios = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                
                // odontologos
                $stmt2 = $pdo->query("SELECT id, nombre FROM odontologos ORDER BY nombre LIMIT 200");
                $odontologos = $stmt2 ? $stmt2->fetchAll(PDO::FETCH_ASSOC) : [];
                
                // planes de tratamiento
                // Se filtra por pacientes en la vista/AJAX, aquí cargamos los más recientes para el select general
                $stmt3 = $pdo->query("SELECT id, nombre_plan, paciente_id FROM plan_tratamiento ORDER BY created_at DESC LIMIT 200");
                $planes = $stmt3 ? $stmt3->fetchAll(PDO::FETCH_ASSOC) : [];
            } catch (Exception $e) { /* ignorar si las tablas no existen */ }
        }

        return [
            'treatments' => $treatments,
            'appointments' => $appointments,
            'convenios' => $convenios,
            'odontologos' => $odontologos,
            'planes' => $planes,
        ];
    }

    /**
     * Prepara y valida los datos de entrada para Payment::create/update.
     * @param array $post Los datos POST
     * @return array Datos limpios y calculados
     * @throws Exception Si faltan datos requeridos.
     */
    private function _preparePaymentData(array $post) {
        // Validación básica
        if (empty($post['paciente_id']) || empty($post['metodo']) || empty($post['tipo_pago'])) {
             throw new Exception("Faltan campos obligatorios: Paciente, Método o Tipo de Pago.");
        }
        
        // Manejo de comas y conversión a float
        $montoCopagoStr = str_replace(',', '.', (string)($post['monto_copago'] ?? '0'));
        $montoConvenioStr = str_replace(',', '.', (string)($post['monto_convenio'] ?? '0'));

        $montoCopago = (float)$montoCopagoStr;
        $montoConvenio = (float)$montoConvenioStr;
        $montoTotal = $montoCopago + $montoConvenio;

        $data = [
            'presupuesto_id' => $post['presupuesto_id'] ?? null,
            'plan_tratamiento_id' => $post['plan_tratamiento_id'] ?? null,
            'paciente_id' => (int)$post['paciente_id'],
            
            // Montos
            'monto_copago' => $montoCopago,
            'monto_convenio' => $montoConvenio,
            'monto' => $montoTotal, // Total calculado
            
            'metodo' => $post['metodo'] ?? null,
            'tipo_pago' => $post['tipo_pago'] ?? null,
            'convenio_id' => $post['convenio_id'] ?? null,
            'odontologo_id' => $post['odontologo_id'] ?? null,
            'fecha_pago' => !empty($post['fecha_pago']) ? date('Y-m-d H:i:s', strtotime($post['fecha_pago'])) : date('Y-m-d H:i:s'),
            'cita_id' => $post['cita_id'] ?? null,
            'tratamiento_id' => $post['tratamiento_id'] ?? null,
            
            'is_insurance' => isset($post['is_insurance']) ? 1 : 0,
            'insurance_company' => $post['insurance_company'] ?? null,
            
            // Estados (opcional)
            'estado_general' => $post['estado_general'] ?? null,
            'estado_convenio_pago' => $post['estado_convenio_pago'] ?? null,
            
            // Nombre del paciente para el recibo (opcional)
            'paciente_nombre' => $post['paciente_nombre'] ?? null,
        ];

        return $data;
    }


    // --- Acciones del Controlador ---

    public function index() {
        $this->ensureLogged();
        // Leer filtros de GET y pasar a modelo
        $filters = [
            'q' => $_GET['q'] ?? null,
            'from' => $_GET['from'] ?? null,
            'to' => $_GET['to'] ?? null,
            'method' => $_GET['method'] ?? null,
            'limit' => 1000,
        ];
        $payments = Payment::all($filters);
        $this->render('finances/index', ['payments' => $payments]);
    }

    public function create() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','developer']);
        $patients = Patient::all();
        $deps = $this->_loadDependencies();

        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        
        $this->render('finances/form', [
            'action' => 'finances_store', 
            'payment' => null, 
            'patients' => $patients, 
            'csrf' => $_SESSION['csrf_token']
        ] + $deps); // Usamos operador + para unir arrays
    }

    public function store() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','developer']);
        
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { 
            die('Error de seguridad: CSRF mismatch'); 
        }

        try {
            $data = $this->_preparePaymentData($_POST);
            $id = Payment::create($data);
            header('Location: /consultoriodb/?r=finances'); exit;
        } catch (Exception $e) {
            // En caso de error de validación o transaccional, volver al formulario
            $patients = Patient::all();
            $deps = $this->_loadDependencies();
            
            // Rellenar el formulario con los datos que el usuario intentó enviar
            $formData = $_POST;
            
            $this->render('finances/form', [
                'action' => 'finances_store', 
                'payment' => $formData, // Pasamos los datos POST como 'payment' para rellenar campos
                'patients' => $patients, 
                'csrf' => $_SESSION['csrf_token'], 
                'error' => $e->getMessage()
            ] + $deps);
            return;
        }
    }

    public function edit() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','admin','developer']); // Agregado admin
        
        $id = $_GET['id'] ?? null; 
        if (!$id) { header('Location: /consultoriodb/?r=finances'); exit; }
        
        $payment = Payment::find($id);
        if (!$payment) { header('Location: /consultoriodb/?r=finances'); exit; }
        
        $patients = Patient::all();
        $deps = $this->_loadDependencies();

        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        
        $this->render('finances/form', [
            'action' => 'finances_update', 
            'payment' => $payment, 
            'patients' => $patients, 
            'csrf' => $_SESSION['csrf_token']
        ] + $deps);
    }

    public function update() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','admin','developer']); // Agregado admin

        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) { 
            die('Error de seguridad: CSRF mismatch'); 
        }
        
        $id = $_POST['id'] ?? null; 
        if (!$id) { header('Location: /consultoriodb/?r=finances'); exit; }

        try {
            $data = $this->_preparePaymentData($_POST);
            Payment::update($id, $data);
            header('Location: /consultoriodb/?r=finances'); exit;
        } catch (Exception $e) {
            // Manejo de error de actualización
            $patients = Patient::all();
            $deps = $this->_loadDependencies();
            
            // Rellenar el formulario con los datos que el usuario intentó enviar
            $formData = $_POST;
            $formData['id'] = $id; // Asegurar que el ID esté presente
            
            $this->render('finances/form', [
                'action' => 'finances_update', 
                'payment' => $formData, 
                'patients' => $patients, 
                'csrf' => $_SESSION['csrf_token'], 
                'error' => $e->getMessage()
            ] + $deps);
            return;
        }
    }

    public function delete() {
        $this->ensureLogged();
        $this->ensureRole(['recepcionista','admin','developer']);
        $id = $_GET['id'] ?? null; 
        if ($id) { Payment::delete($id); }
        header('Location: /consultoriodb/?r=finances'); exit;
    }

    public function show() {
        $this->ensureLogged();
        $id = $_GET['id'] ?? null; 
        if (!$id) { header('Location: /consultoriodb/?r=finances'); exit; }
        $payment = Payment::find($id);
        if (!$payment) { header('Location: /consultoriodb/?r=finances'); exit; }
        $this->render('finances/show', ['payment' => $payment]);
    }

    // Endpoint usado por AJAX para obtener el total asociado a una cita
    public function citaTotal() {
        $this->ensureLogged();
        $id = $_GET['id'] ?? null;
        header('Content-Type: application/json');
        if (!$id) { echo json_encode(['ok' => false, 'error' => 'missing_id']); return; }
        
        $cita = Appointment::find($id);
        if (!$cita) { echo json_encode(['ok' => false, 'error' => 'not_found']); return; }
        
        $total = 0;
        // Detectar columna de tratamiento en la cita (compatibilidad con tratamiento_id o tratamiento_sesion_id)
        $trat_id = $cita['tratamiento_id'] ?? ($cita['tratamiento_sesion_id'] ?? null);
        if (!empty($trat_id)) {
            $t = Treatment::find($trat_id);
            if ($t) { $total = floatval($t['precio'] ?? 0); }
        }
        echo json_encode(['ok' => true, 'total' => $total, 'cita' => $cita]);
    }

    // Endpoint AJAX: devuelve datos relacionados a un paciente (citas, planes, convenios)
    public function patientData() {
        $this->ensureLogged();
        $pid = $_GET['patient_id'] ?? null;
        header('Content-Type: application/json');
        
        if (empty($pid) || !is_numeric($pid)) { echo json_encode(['ok' => false, 'error' => 'missing_patient']); return; }
        
        try {
            require_once __DIR__ . '/../Model/Database.php';
            $pdo = Database::getConnection();
            
            // citas del paciente (próximas y recientes)
            $stmt = $pdo->prepare('SELECT id, fecha, paciente_id, tratamiento_id FROM citas WHERE paciente_id = :pid ORDER BY fecha DESC LIMIT 200');
            $stmt->bindValue(':pid', (int)$pid, PDO::PARAM_INT);
            $stmt->execute();
            $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // planes de tratamiento del paciente
            $planes = [];
            if (class_exists('Database') && method_exists('Database', 'tableExists') && Database::tableExists('plan_tratamiento')) {
                $pstmt = $pdo->prepare('SELECT id, nombre_plan, costo_total_plan, monto_pagado, saldo_pendiente FROM plan_tratamiento WHERE paciente_id = :pid ORDER BY created_at DESC');
                $pstmt->bindValue(':pid', (int)$pid, PDO::PARAM_INT);
                $pstmt->execute();
                $planes = $pstmt->fetchAll(PDO::FETCH_ASSOC);
            }

            // convenios vinculados al paciente (paciente_convenio -> convenios_empresariales)
            $convenios = [];
            if (class_exists('Database') && method_exists('Database', 'tableExists') && Database::tableExists('paciente_convenio') && Database::tableExists('convenios_empresariales')) {
                $cstmt = $pdo->prepare('SELECT ce.id, ce.nombre, pc.numero_poliza FROM paciente_convenio pc JOIN convenios_empresariales ce ON ce.id = pc.convenio_id WHERE pc.paciente_id = :pid');
                $cstmt->bindValue(':pid', (int)$pid, PDO::PARAM_INT);
                $cstmt->execute();
                $convenios = $cstmt->fetchAll(PDO::FETCH_ASSOC);
            }

            echo json_encode(['ok' => true, 'citas' => $citas, 'planes' => $planes, 'convenios' => $convenios]);
        } catch (Exception $e) {
            echo json_encode(['ok' => false, 'error' => 'server_error: ' . $e->getMessage()]);
        }
    }
}