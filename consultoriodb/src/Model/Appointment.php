<?php
require_once __DIR__ . '/Database.php';

class Appointment {
    // comprueba si una columna existe en la tabla 'citas' (usa information_schema)
    private static function hasColumn($column) {
        try {
            $pdo = Database::getConnection();
            $sql = "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'citas' AND column_name = :col";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':col', $column, PDO::PARAM_STR);
            $stmt->execute();
            return intval($stmt->fetchColumn() ?? 0) > 0;
        } catch (Exception $e) {
            // si por alguna razón no puede consultarse, asumimos que la columna no existe
            return false;
        }
    }
    // Devuelve el nombre de la columna de tratamiento disponible en la tabla 'citas'
    private static function getTreatmentColumn() {
        if (self::hasColumn('tratamiento_id')) return 'tratamiento_id';
        if (self::hasColumn('tratamiento_sesion_id')) return 'tratamiento_sesion_id';
        return null;
    }
    // Devuelve próximas citas (fecha >= ahora) limitadas
    public static function upcoming($limit = 5) {
        $pdo = Database::getConnection();
        $sql = "SELECT c.id, c.fecha, p.id AS paciente_id, p.nombre AS paciente_nombre
                FROM citas c
                JOIN pacientes p ON p.id = c.paciente_id
                WHERE c.fecha >= NOW()
                ORDER BY c.fecha ASC
                LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // map to friendly structure
        $result = [];
        foreach ($rows as $r) {
            $dt = new DateTime($r['fecha']);
            $result[] = [
                'id' => $r['id'],
                'datetime' => $r['fecha'],
                'time' => $dt->format('H:i'),
                'patient_id' => $r['paciente_id'],
                'patient_name' => $r['paciente_nombre']
            ];
        }
        return $result;
    }

    // Pacientes que no tienen citas en los últimos X meses (alertas de seguimiento)
    public static function followUpAlerts($months = 6, $limit = 5) {
        $pdo = Database::getConnection();
        $sql = "SELECT p.id, p.nombre, MAX(c.fecha) AS last_visit
                FROM pacientes p
                LEFT JOIN citas c ON c.paciente_id = p.id
                GROUP BY p.id
                HAVING (MAX(c.fecha) IS NULL OR MAX(c.fecha) < DATE_SUB(NOW(), INTERVAL :months MONTH))
                ORDER BY last_visit ASC
                LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':months', (int)$months, PDO::PARAM_INT);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $r) {
            $since = 'sin visitas';
            if (!empty($r['last_visit'])) {
                $dt = new DateTime($r['last_visit']);
                $diff = (new DateTime())->diff($dt);
                $monthsAgo = $diff->m + ($diff->y * 12);
                $since = $monthsAgo . ' meses';
            }
            $result[] = [
                'patient_id' => $r['id'],
                'patient_name' => $r['nombre'],
                'last_visit' => $r['last_visit'],
                'since' => $since
            ];
        }
        return $result;
    }

    // contar citas con estado pendiente
    public static function countPending() {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM citas WHERE estado = 'pendiente'");
        $stmt->execute();
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return intval($r['cnt'] ?? 0);
    }

    // sumar ingresos del mes actual desde la tabla pagos
    public static function incomeThisMonth() {
        $pdo = Database::getConnection();
        $sql = "SELECT COALESCE(SUM(monto),0) AS total FROM pagos WHERE MONTH(fecha_pago) = MONTH(NOW()) AND YEAR(fecha_pago) = YEAR(NOW())";
        $stmt = $pdo->query($sql);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return floatval($r['total'] ?? 0.0);
    }

    // List all appointments, optional limit
    public static function all($limit = null) {
        $pdo = Database::getConnection();
        $tcol = self::getTreatmentColumn();
        if ($tcol) {
            $sql = "SELECT c.*, p.nombre AS paciente_nombre, t.nombre AS tratamiento_nombre FROM citas c LEFT JOIN pacientes p ON p.id = c.paciente_id LEFT JOIN tratamientos t ON t.id = c." . $tcol . " ORDER BY c.fecha DESC";
        } else {
            $sql = "SELECT c.*, p.nombre AS paciente_nombre FROM citas c LEFT JOIN pacientes p ON p.id = c.paciente_id ORDER BY c.fecha DESC";
        }
        if ($limit) {
            $sql .= " LIMIT :limit";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $pdo->query($sql);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find($id) {
        $pdo = Database::getConnection();
        $tcol = self::getTreatmentColumn();
        if ($tcol) {
            $stmt = $pdo->prepare("SELECT c.*, p.nombre AS paciente_nombre, t.nombre AS tratamiento_nombre FROM citas c LEFT JOIN pacientes p ON p.id = c.paciente_id LEFT JOIN tratamientos t ON t.id = c." . $tcol . " WHERE c.id = :id LIMIT 1");
        } else {
            $stmt = $pdo->prepare("SELECT c.*, p.nombre AS paciente_nombre FROM citas c LEFT JOIN pacientes p ON p.id = c.paciente_id WHERE c.id = :id LIMIT 1");
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function create($data) {
        $pdo = Database::getConnection();
        $tcol = self::getTreatmentColumn();
        if ($tcol && self::hasColumn('notas')) {
            // validar que tratamiento_id exista para evitar fallos de FK
            // normalizar tratamiento_id: si viene vacío o no numérico, lo tratamos como NULL
            $tratamiento_id = (isset($data['tratamiento_id']) && $data['tratamiento_id'] !== '') ? (int)$data['tratamiento_id'] : null;
            if ($tratamiento_id !== null) {
                // intento de cargar modelo Treatment si existe
                $tExists = false;
                if (is_file(__DIR__ . '/Treatment.php')) {
                    require_once __DIR__ . '/Treatment.php';
                    $t = Treatment::find($tratamiento_id);
                    if ($t) { $tExists = true; }
                }
                if (!$tExists) { $tratamiento_id = null; }
            }

            $sql = "INSERT INTO citas (paciente_id, odontologo_id, " . $tcol . ", notas, fecha, duracion_min, estado, created_at) VALUES (:paciente_id, :odontologo_id, :tratamiento_id, :notas, :fecha, :duracion, :estado, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':paciente_id', $data['paciente_id'] ?: null, PDO::PARAM_INT);
            $stmt->bindValue(':odontologo_id', $data['odontologo_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':tratamiento_id', $tratamiento_id, PDO::PARAM_INT);
            $stmt->bindValue(':notas', $data['notas'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':fecha', $data['fecha']);
            $stmt->bindValue(':duracion', $data['duracion_min'] ?? ($data['duracion_minutos'] ?? null), PDO::PARAM_INT);
            $stmt->bindValue(':estado', $data['estado'] ?? 'pendiente');
            $stmt->execute();
        } else {
            // esquema más antiguo: no persistimos tratamiento/notas
            $sql = "INSERT INTO citas (paciente_id, odontologo_id, fecha, duracion_min, estado, created_at) VALUES (:paciente_id, :odontologo_id, :fecha, :duracion, :estado, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':paciente_id', $data['paciente_id'] ?: null, PDO::PARAM_INT);
            $stmt->bindValue(':odontologo_id', $data['odontologo_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':fecha', $data['fecha']);
            $stmt->bindValue(':duracion', $data['duracion_min'] ?? ($data['duracion_minutos'] ?? null), PDO::PARAM_INT);
            $stmt->bindValue(':estado', $data['estado'] ?? 'pendiente');
            $stmt->execute();
        }
        return $pdo->lastInsertId();
    }

    public static function update($id, $data) {
        $pdo = Database::getConnection();
        // si existen las columnas, actualizamos notas/tratamiento y updated_at
        $tcol = self::getTreatmentColumn();
        if ($tcol && self::hasColumn('notas') && self::hasColumn('updated_at')) {
            // validar tratamiento_id antes de intentar actualizar para no violar FK
            // normalizar tratamiento_id: si viene vacío o no numérico, lo tratamos como NULL
            $tratamiento_id = (isset($data['tratamiento_id']) && $data['tratamiento_id'] !== '') ? (int)$data['tratamiento_id'] : null;
            if ($tratamiento_id !== null) {
                $tExists = false;
                if (is_file(__DIR__ . '/Treatment.php')) {
                    require_once __DIR__ . '/Treatment.php';
                    $t = Treatment::find($tratamiento_id);
                    if ($t) { $tExists = true; }
                }
                if (!$tExists) { $tratamiento_id = null; }
            }

            $sql = "UPDATE citas SET paciente_id = :paciente_id, odontologo_id = :odontologo_id, " . $tcol . " = :tratamiento_id, notas = :notas, fecha = :fecha, duracion_min = :duracion, estado = :estado, updated_at = NOW() WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':paciente_id', $data['paciente_id'] ?: null, PDO::PARAM_INT);
            $stmt->bindValue(':odontologo_id', $data['odontologo_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':tratamiento_id', $tratamiento_id, PDO::PARAM_INT);
            $stmt->bindValue(':notas', $data['notas'] ?? null, PDO::PARAM_STR);
            $stmt->bindValue(':fecha', $data['fecha']);
            $stmt->bindValue(':duracion', $data['duracion_min'] ?? ($data['duracion_minutos'] ?? null), PDO::PARAM_INT);
            $stmt->bindValue(':estado', $data['estado'] ?? 'pendiente');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        } else {
            // esquema antiguo: no tocar notas/tratamiento/updated_at
            $sql = "UPDATE citas SET paciente_id = :paciente_id, odontologo_id = :odontologo_id, fecha = :fecha, duracion_min = :duracion, estado = :estado WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':paciente_id', $data['paciente_id'] ?: null, PDO::PARAM_INT);
            $stmt->bindValue(':odontologo_id', $data['odontologo_id'] ?? null, PDO::PARAM_INT);
            $stmt->bindValue(':fecha', $data['fecha']);
            $stmt->bindValue(':duracion', $data['duracion_min'] ?? ($data['duracion_minutos'] ?? null), PDO::PARAM_INT);
            $stmt->bindValue(':estado', $data['estado'] ?? 'pendiente');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            return $stmt->execute();
        }
    }

    public static function delete($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM citas WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function findByPatient($patient_id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM citas WHERE paciente_id = :pid ORDER BY fecha DESC");
        $stmt->bindValue(':pid', $patient_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Devuelve todas las citas formateadas para FullCalendar
    public static function getAllAppointmentsForCalendar() {
        $pdo = Database::getConnection();
        $tcol = self::getTreatmentColumn();
        // Seleccionamos fecha, paciente y tratamiento si existen
        $sql = "SELECT c.id, c.fecha AS start, ";
        if ($tcol) {
            $sql .= "CONCAT(COALESCE(p.nombre,''), ' - ', COALESCE(t.nombre,'')) AS title, ";
        } else {
            $sql .= "CONCAT(COALESCE(p.nombre,'')) AS title, ";
        }
        // calcular end sumando duracion_min si existe, sino 60 minutos
        $sql .= "CASE WHEN c.duracion_min IS NOT NULL THEN DATE_ADD(c.fecha, INTERVAL c.duracion_min MINUTE) ELSE DATE_ADD(c.fecha, INTERVAL 60 MINUTE) END AS end, ";
        $sql .= "c.estado FROM citas c LEFT JOIN pacientes p ON p.id = c.paciente_id";
        if ($tcol) { $sql .= " LEFT JOIN tratamientos t ON t.id = c." . $tcol; }
        $sql .= " ORDER BY c.fecha ASC";

        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];
        foreach ($rows as $r) {
            $color = '#8A2BE2'; // morado por defecto
            if (isset($r['estado']) && strtolower($r['estado']) === 'pendiente') {
                $color = '#FFC107';
            }
            $result[] = [
                'id' => $r['id'],
                'title' => trim($r['title']) ?: 'Cita',
                'start' => $r['start'],
                'end' => $r['end'],
                'color' => $color,
                // className useful for CSS hooks (pending/confirmed)
                'className' => (isset($r['estado']) && strtolower($r['estado']) === 'pendiente') ? ['pending'] : ['confirmed']
            ];
        }
        return $result;
    }
}

?>
