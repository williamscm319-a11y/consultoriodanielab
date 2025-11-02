<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/Patient.php';

class PatientsController extends BaseController {
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) {
            header('Location: /consultoriodb/?r=login');
            exit;
        }
    }

    public function index() {
        $this->ensureLogged();
        $q = $_GET['q'] ?? null;
        if ($q) {
            $patients = Patient::search($q);
        } else {
            $patients = Patient::all();
        }
        $this->render('patients/index', ['patients' => $patients, 'query' => $q]);
    }

    public function create() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','odontologo','developer']);
        // CSRF token
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
        }
        $this->render('patients/form', ['action' => 'store', 'csrf' => $_SESSION['csrf_token'], 'patient' => null]);
    }

    public function store() {
        $this->ensureLogged();
    $this->ensureRole(['recepcionista','odontologo','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            die('CSRF token mismatch');
        }
        $data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'documento' => trim($_POST['documento'] ?? ''),
            'telefono' => trim($_POST['telefono_movil'] ?? $_POST['telefono'] ?? ''),
            'telefono_movil' => trim($_POST['telefono_movil'] ?? ''),
            'telefono_fijo' => trim($_POST['telefono_fijo'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'fecha_nacimiento' => $_POST['fecha_nacimiento'] ?? null,
            'sexo' => $_POST['sexo'] ?? null,
            'direccion' => trim($_POST['direccion'] ?? ''),
            'ocupacion' => trim($_POST['ocupacion'] ?? ''),
            'contacto_nombre' => trim($_POST['contacto_nombre'] ?? ''),
            'contacto_telefono' => trim($_POST['contacto_telefono'] ?? ''),
            'motivo_consulta' => trim($_POST['motivo_consulta'] ?? ''),
            'fecha_ultima_visita' => $_POST['fecha_ultima_visita'] ?? null,
            'antecedentes_dentales' => trim($_POST['antecedentes_dentales'] ?? ''),
            'habitos_higiene' => trim($_POST['habitos_higiene'] ?? ''),
            'habitos_nocivos' => trim($_POST['habitos_nocivos'] ?? ''),
            'estado_salud_general' => trim($_POST['estado_salud_general'] ?? ''),
            'alergias' => '',
            'enfermedades' => trim($_POST['enfermedades'] ?? ''),
            'medicamentos' => trim($_POST['medicamentos'] ?? ''),
            'embarazo' => $_POST['embarazo'] ?? 'no',
            'seguro' => trim($_POST['seguro'] ?? ''),
            'odontograma' => $_POST['odontograma'] ?? null,
        ];
        // Normalizar alergias: soportar array (alergias[]) o string
        $alergiasParts = [];
        if (isset($_POST['alergias'])) {
            if (is_array($_POST['alergias'])) {
                foreach ($_POST['alergias'] as $a) {
                    $s = trim((string)$a);
                    if ($s !== '') $alergiasParts[] = $s;
                }
            } else {
                $alergiasRaw = trim($_POST['alergias'] ?? '');
                if ($alergiasRaw !== '') {
                    $parts = preg_split('/[,;\n]+/', $alergiasRaw);
                    foreach ($parts as $p) { $s = trim($p); if ($s !== '') $alergiasParts[] = $s; }
                }
            }
        }
        $data['alergias'] = implode(', ', $alergiasParts);

        $id = Patient::create($data);
        // sincronizar alergias y convenios a tablas relacionadas (inserciones adaptativas según columnas presentes)
        require_once __DIR__ . '/../Model/Database.php';
        try {
            if ($id) {
                $pdo = Database::getConnection();
                // helper para obtener columnas
                $getCols = function($table) use ($pdo) {
                    $stmt = $pdo->prepare('SHOW COLUMNS FROM ' . $table);
                    $stmt->execute();
                    $cols = [];
                    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) { $cols[] = $r['Field']; }
                    return $cols;
                };

                // alergias: parsear y guardar en paciente_alergias
                // eliminar alergias previas
                $del = $pdo->prepare('DELETE FROM paciente_alergias WHERE paciente_id = :pid');
                $del->bindValue(':pid', (int)$id, PDO::PARAM_INT);
                $del->execute();
                if (!empty($alergiasParts)) {
                    $parts = $alergiasParts;
                    $cols = $getCols('paciente_alergias');
                    $baseCols = ['paciente_id','tipo','sustancia','reaccion','severidad'];
                    $insCols = [];
                    $placeholders = [];
                    foreach ($baseCols as $c) {
                        if (in_array($c, $cols)) { $insCols[] = $c; $placeholders[] = ':' . $c; }
                    }
                    if (in_array('created_at', $cols)) { $insCols[] = 'created_at'; $placeholders[] = ':created_at'; }
                    $sql = 'INSERT INTO paciente_alergias (' . implode(', ', $insCols) . ') VALUES (' . implode(', ', $placeholders) . ')';
                    $ins = $pdo->prepare($sql);
                    foreach ($parts as $p) {
                        $s = trim($p);
                        if ($s === '') continue;
                        foreach ($insCols as $col) {
                            switch ($col) {
                                case 'paciente_id': $ins->bindValue(':' . $col, (int)$id, PDO::PARAM_INT); break;
                                case 'tipo': $ins->bindValue(':' . $col, 'texto', PDO::PARAM_STR); break;
                                case 'sustancia': $ins->bindValue(':' . $col, $s, PDO::PARAM_STR); break;
                                case 'reaccion': $ins->bindValue(':' . $col, null, PDO::PARAM_NULL); break;
                                case 'severidad': $ins->bindValue(':' . $col, 'leve', PDO::PARAM_STR); break;
                                case 'created_at': $ins->bindValue(':' . $col, date('Y-m-d H:i:s'), PDO::PARAM_STR); break;
                                default: $ins->bindValue(':' . $col, null, PDO::PARAM_NULL);
                            }
                        }
                        $ins->execute();
                    }
                }

                // convenio/seguro: crear o enlazar convenio y paciente_convenio de forma adaptativa
                $seguroRaw = trim($_POST['seguro'] ?? '');
                // eliminar convenios previos para el paciente
                $delc = $pdo->prepare('DELETE FROM paciente_convenio WHERE paciente_id = :pid');
                $delc->bindValue(':pid', (int)$id, PDO::PARAM_INT);
                $delc->execute();
                if ($seguroRaw !== '') {
                    // buscar convenio existente por nombre
                    $sel = $pdo->prepare('SELECT id FROM convenios_empresariales WHERE nombre = :n LIMIT 1');
                    $sel->bindValue(':n', $seguroRaw, PDO::PARAM_STR);
                    $sel->execute();
                    $row = $sel->fetch(PDO::FETCH_ASSOC);
                    if ($row && !empty($row['id'])) {
                        $convId = (int)$row['id'];
                    } else {
                        // intentar buscar por LIKE
                        $sel2 = $pdo->prepare('SELECT id FROM convenios_empresariales WHERE nombre LIKE :n LIMIT 1');
                        $sel2->bindValue(':n', '%' . $seguroRaw . '%', PDO::PARAM_STR);
                        $sel2->execute();
                        $row2 = $sel2->fetch(PDO::FETCH_ASSOC);
                        if ($row2 && !empty($row2['id'])) {
                            $convId = (int)$row2['id'];
                        } else {
                            // crear nuevo convenio básico adaptando columnas
                            $colsCe = $getCols('convenios_empresariales');
                            $dataCe = [];
                            if (in_array('nombre', $colsCe)) $dataCe['nombre'] = $seguroRaw;
                            if (in_array('activo', $colsCe)) $dataCe['activo'] = 'si';
                            if (in_array('created_at', $colsCe)) $dataCe['created_at'] = date('Y-m-d H:i:s');
                            $k = array_keys($dataCe);
                            $place = array_map(function($c){return ':' . $c;}, $k);
                            $sqlCe = 'INSERT INTO convenios_empresariales (' . implode(', ', $k) . ') VALUES (' . implode(', ', $place) . ')';
                            $insc = $pdo->prepare($sqlCe);
                            foreach ($dataCe as $cname => $cval) { $insc->bindValue(':' . $cname, $cval, PDO::PARAM_STR); }
                            $insc->execute();
                            $convId = (int)$pdo->lastInsertId();
                        }
                    }
                    // crear paciente_convenio adaptativo
                    $pcCols = $getCols('paciente_convenio');
                    $pcData = [];
                    if (in_array('paciente_id', $pcCols)) $pcData['paciente_id'] = (int)$id;
                    if (in_array('convenio_id', $pcCols)) $pcData['convenio_id'] = $convId;
                    if (in_array('numero_poliza', $pcCols)) $pcData['numero_poliza'] = null;
                    if (in_array('cobertura_detalle', $pcCols)) $pcData['cobertura_detalle'] = null;
                    if (in_array('fecha_afiliacion', $pcCols)) $pcData['fecha_afiliacion'] = null;
                    if (in_array('fecha_expiracion', $pcCols)) $pcData['fecha_expiracion'] = null;
                    if (in_array('activo', $pcCols)) $pcData['activo'] = 'si';
                    if (in_array('created_at', $pcCols)) $pcData['created_at'] = date('Y-m-d H:i:s');
                    if (!empty($pcData)) {
                        $k2 = array_keys($pcData);
                        $place2 = array_map(function($c){return ':' . $c;}, $k2);
                        $sql2 = 'INSERT INTO paciente_convenio (' . implode(', ', $k2) . ') VALUES (' . implode(', ', $place2) . ')';
                        $inspc = $pdo->prepare($sql2);
                        foreach ($pcData as $col => $val) {
                            if (is_int($val)) $inspc->bindValue(':' . $col, $val, PDO::PARAM_INT);
                            else $inspc->bindValue(':' . $col, $val, PDO::PARAM_STR);
                        }
                        $inspc->execute();
                    }
                }
            }
        } catch (Exception $e) {
            // No interrumpimos el flujo por errores secundarios de sincronización
        }
        header('Location: /consultoriodb/?r=patients');
        exit;
    }

    public function edit() {
        $this->ensureLogged();
        // editar paciente: sólo odontólogo y administradores
        $this->ensureRole(['odontologo','admin','developer']);
        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /consultoriodb/?r=patients'); exit; }
        $patient = Patient::find($id);
        if (!$patient) { header('Location: /consultoriodb/?r=patients'); exit; }
        // cargar alergias y convenio para mostrar en el formulario
        try {
            require_once __DIR__ . '/../Model/Database.php';
            $pdo = Database::getConnection();
            // ordenar por created_at si existe, si no por id
            $cols = $pdo->query("SHOW COLUMNS FROM paciente_alergias")->fetchAll(PDO::FETCH_COLUMN);
            $order = in_array('created_at', $cols) ? 'created_at ASC' : 'id ASC';
            $stmt = $pdo->prepare('SELECT sustancia FROM paciente_alergias WHERE paciente_id = :pid ORDER BY ' . $order);
            $stmt->bindValue(':pid', (int)$id, PDO::PARAM_INT);
            $stmt->execute();
            $all = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'sustancia');
            if (!empty($all)) { $patient['alergias'] = implode(', ', $all); }

            $stmt2 = $pdo->prepare('SELECT ce.nombre FROM paciente_convenio pc JOIN convenios_empresariales ce ON ce.id = pc.convenio_id WHERE pc.paciente_id = :pid LIMIT 1');
            $stmt2->bindValue(':pid', (int)$id, PDO::PARAM_INT);
            $stmt2->execute();
            $c = $stmt2->fetch(PDO::FETCH_ASSOC);
            if ($c && !empty($c['nombre'])) { $patient['seguro'] = $c['nombre']; }
        } catch (Exception $e) {
            // ignore
        }
        if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(16)); }
        $this->render('patients/form', ['action' => 'update', 'csrf' => $_SESSION['csrf_token'], 'patient' => $patient]);
    }

    public function show() {
        $this->ensureLogged();
        $id = $_GET['id'] ?? null;
        if (!$id) { header('Location: /consultoriodb/?r=patients'); exit; }
        $patient = Patient::find($id);
        if (!$patient) { header('Location: /consultoriodb/?r=patients'); exit; }
        // enriquecer con alergias y convenio para la vista
        try {
            require_once __DIR__ . '/../Model/Database.php';
            $pdo = Database::getConnection();
            $cols = $pdo->query("SHOW COLUMNS FROM paciente_alergias")->fetchAll(PDO::FETCH_COLUMN);
            $order = in_array('created_at', $cols) ? 'created_at ASC' : 'id ASC';
            $stmt = $pdo->prepare('SELECT sustancia FROM paciente_alergias WHERE paciente_id = :pid ORDER BY ' . $order);
            $stmt->bindValue(':pid', (int)$id, PDO::PARAM_INT);
            $stmt->execute();
            $all = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'sustancia');
            if (!empty($all)) { $patient['alergias'] = implode(', ', $all); }

            $stmt2 = $pdo->prepare('SELECT ce.nombre FROM paciente_convenio pc JOIN convenios_empresariales ce ON ce.id = pc.convenio_id WHERE pc.paciente_id = :pid LIMIT 1');
            $stmt2->bindValue(':pid', (int)$id, PDO::PARAM_INT);
            $stmt2->execute();
            $c = $stmt2->fetch(PDO::FETCH_ASSOC);
            if ($c && !empty($c['nombre'])) { $patient['seguro'] = $c['nombre']; }
        } catch (Exception $e) {
            // ignore
        }
        $this->render('patients/show', ['patient' => $patient]);
    }

    public function update() {
        $this->ensureLogged();
        // actualizar paciente: sólo odontólogo y administradores
        $this->ensureRole(['odontologo','admin','developer']);
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            die('CSRF token mismatch');
        }
        $id = $_POST['id'] ?? null;
        if (!$id) { header('Location: /consultoriodb/?r=patients'); exit; }
        $data = [
            'nombre' => trim($_POST['nombre'] ?? ''),
            'documento' => trim($_POST['documento'] ?? ''),
            'telefono' => trim($_POST['telefono_movil'] ?? $_POST['telefono'] ?? ''),
            'telefono_movil' => trim($_POST['telefono_movil'] ?? ''),
            'telefono_fijo' => trim($_POST['telefono_fijo'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'fecha_nacimiento' => $_POST['fecha_nacimiento'] ?? null,
            'sexo' => $_POST['sexo'] ?? null,
            'direccion' => trim($_POST['direccion'] ?? ''),
            'ocupacion' => trim($_POST['ocupacion'] ?? ''),
            'contacto_nombre' => trim($_POST['contacto_nombre'] ?? ''),
            'contacto_telefono' => trim($_POST['contacto_telefono'] ?? ''),
            'motivo_consulta' => trim($_POST['motivo_consulta'] ?? ''),
            'fecha_ultima_visita' => $_POST['fecha_ultima_visita'] ?? null,
            'antecedentes_dentales' => trim($_POST['antecedentes_dentales'] ?? ''),
            'habitos_higiene' => trim($_POST['habitos_higiene'] ?? ''),
            'habitos_nocivos' => trim($_POST['habitos_nocivos'] ?? ''),
            'estado_salud_general' => trim($_POST['estado_salud_general'] ?? ''),
            'alergias' => '',
            'enfermedades' => trim($_POST['enfermedades'] ?? ''),
            'medicamentos' => trim($_POST['medicamentos'] ?? ''),
            'embarazo' => $_POST['embarazo'] ?? 'no',
            'seguro' => trim($_POST['seguro'] ?? ''),
            'odontograma' => $_POST['odontograma'] ?? null,
        ];
        // Normalizar alergias: soportar array (alergias[]) o string
        $alergiasParts = [];
        if (isset($_POST['alergias'])) {
            if (is_array($_POST['alergias'])) {
                foreach ($_POST['alergias'] as $a) {
                    $s = trim((string)$a);
                    if ($s !== '') $alergiasParts[] = $s;
                }
            } else {
                $alergiasRaw = trim($_POST['alergias'] ?? '');
                if ($alergiasRaw !== '') {
                    $parts = preg_split('/[,;\n]+/', $alergiasRaw);
                    foreach ($parts as $p) { $s = trim($p); if ($s !== '') $alergiasParts[] = $s; }
                }
            }
        }
        $data['alergias'] = implode(', ', $alergiasParts);

        Patient::update($id, $data);
        // sincronizar alergias y convenios a tablas relacionadas (similar a store)
        require_once __DIR__ . '/../Model/Database.php';
        try {
            $pdo = Database::getConnection();
            // alergias: eliminar existentes y volver a insertar si viene valor
            $del = $pdo->prepare('DELETE FROM paciente_alergias WHERE paciente_id = :pid');
            $del->bindValue(':pid', (int)$id, PDO::PARAM_INT);
            $del->execute();
            if (!empty($alergiasParts)) {
                $ins = $pdo->prepare('INSERT INTO paciente_alergias (paciente_id, tipo, sustancia, reaccion, severidad, created_at) VALUES (:pid, :tipo, :sustancia, :reaccion, :sev, NOW())');
                foreach ($alergiasParts as $p) {
                    $s = trim($p);
                    if ($s === '') continue;
                    $ins->bindValue(':pid', (int)$id, PDO::PARAM_INT);
                    $ins->bindValue(':tipo', 'texto', PDO::PARAM_STR);
                    $ins->bindValue(':sustancia', $s, PDO::PARAM_STR);
                    $ins->bindValue(':reaccion', null, PDO::PARAM_NULL);
                    $ins->bindValue(':sev', 'leve', PDO::PARAM_STR);
                    $ins->execute();
                }
            }

            // convenio: eliminar previos y agregar nuevo si aplica
            $delc = $pdo->prepare('DELETE FROM paciente_convenio WHERE paciente_id = :pid');
            $delc->bindValue(':pid', (int)$id, PDO::PARAM_INT);
            $delc->execute();
            $seguroRaw = trim($_POST['seguro'] ?? '');
            if ($seguroRaw !== '') {
                $sel = $pdo->prepare('SELECT id FROM convenios_empresariales WHERE nombre = :n LIMIT 1');
                $sel->bindValue(':n', $seguroRaw, PDO::PARAM_STR);
                $sel->execute();
                $row = $sel->fetch(PDO::FETCH_ASSOC);
                if ($row && !empty($row['id'])) {
                    $convId = (int)$row['id'];
                } else {
                    $sel2 = $pdo->prepare('SELECT id FROM convenios_empresariales WHERE nombre LIKE :n LIMIT 1');
                    $sel2->bindValue(':n', '%' . $seguroRaw . '%', PDO::PARAM_STR);
                    $sel2->execute();
                    $row2 = $sel2->fetch(PDO::FETCH_ASSOC);
                    if ($row2 && !empty($row2['id'])) {
                        $convId = (int)$row2['id'];
                    } else {
                        $insc = $pdo->prepare('INSERT INTO convenios_empresariales (nombre, activo, created_at) VALUES (:n, "si", NOW())');
                        $insc->bindValue(':n', $seguroRaw, PDO::PARAM_STR);
                        $insc->execute();
                        $convId = (int)$pdo->lastInsertId();
                    }
                }
                $inspc = $pdo->prepare('INSERT INTO paciente_convenio (paciente_id, convenio_id, numero_poliza, cobertura_detalle, fecha_afiliacion, fecha_expiracion, activo) VALUES (:pid, :cid, NULL, NULL, NULL, NULL, "si")');
                $inspc->bindValue(':pid', (int)$id, PDO::PARAM_INT);
                $inspc->bindValue(':cid', $convId, PDO::PARAM_INT);
                $inspc->execute();
            }
        } catch (Exception $e) {
            // ignore
        }
        header('Location: /consultoriodb/?r=patients');
        exit;
    }

    public function delete() {
        $this->ensureLogged();
        // eliminar paciente: sólo odontólogo y administradores
        $this->ensureRole(['odontologo','admin','developer']);
        $id = $_GET['id'] ?? null;
        if ($id) {
            Patient::delete($id);
        }
        header('Location: /consultoriodb/?r=patients');
        exit;
    }
}
