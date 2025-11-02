<?php
require_once __DIR__ . '/Database.php';

class Report {
    // Tipos de reportes disponibles y la consulta básica asociada
    public static function availableReportTypes() {
        return [
            'patients' => 'Pacientes',
            'appointments' => 'Citas',
            'treatments' => 'Tratamientos',
            'budgets' => 'Presupuestos',
            'payments' => 'Pagos'
        ];
    }

    // Ejecuta un reporte simple según tipo y filtros
    // $opts puede incluir 'limit'
    public static function run($type, $filters = [], $opts = []) {
        $pdo = Database::getConnection();
        $limit = isset($opts['limit']) ? (int)$opts['limit'] : null;
        $where = [];
        $params = [];

        // Nota: aplicaremos filtros de fecha por caso, usando la columna apropiada

        // filtro libre q (nombre, documento, nota)
        $q = $filters['q'] ?? null;

        switch ($type) {
            case 'patients':
                $sql = "SELECT id, nombre, documento, telefono, email, fecha_nacimiento, created_at FROM pacientes t";
                if ($q) { $where[] = "(nombre LIKE :q OR documento LIKE :q OR telefono LIKE :q)"; $params[':q']='%'.$q.'%'; }
                break;
            case 'appointments':
                $sql = "SELECT c.id, c.paciente_id, p.nombre AS paciente_nombre, c.fecha AS created_at, c.estado, c.notas FROM citas c LEFT JOIN pacientes p ON p.id = c.paciente_id";
                if ($q) { $where[] = "(p.nombre LIKE :q OR c.notas LIKE :q)"; $params[':q']='%'.$q.'%'; }
                // El filtrado por paciente se realiza por nombre/texto a través de 'q'. Evitamos buscar por ID aquí.
                if (!empty($filters['from'])) { $where[] = "c.fecha >= :from_dt"; $params[':from_dt'] = $filters['from']; }
                if (!empty($filters['to'])) { $where[] = "c.fecha <= :to_dt"; $params[':to_dt'] = $filters['to']; }
                break;
            case 'treatments':
                $sql = "SELECT id, nombre, descripcion, precio, created_at FROM tratamientos t";
                if ($q) { $where[] = "(nombre LIKE :q OR descripcion LIKE :q)"; $params[':q']='%'.$q.'%'; }
                break;
            case 'budgets':
                $sql = "SELECT b.id, b.paciente_id, p.nombre as paciente_nombre, b.total, b.estado, b.created_at FROM presupuestos b LEFT JOIN pacientes p ON p.id = b.paciente_id";
                if ($q) { $where[] = "(p.nombre LIKE :q)"; $params[':q']='%'.$q.'%'; }
                if (!empty($filters['from'])) { $where[] = "DATE(b.created_at) >= :from"; $params[':from'] = $filters['from']; }
                if (!empty($filters['to'])) { $where[] = "DATE(b.created_at) <= :to"; $params[':to'] = $filters['to']; }
                break;
            case 'payments':
                $sql = "SELECT p.id, p.paciente_id, pa.nombre as paciente_nombre, p.monto, p.metodo, p.fecha_pago as created_at FROM pagos p LEFT JOIN pacientes pa ON pa.id = p.paciente_id";
                if ($q) { $where[] = "(pa.nombre LIKE :q OR p.metodo LIKE :q)"; $params[':q']='%'.$q.'%'; }
                if (!empty($filters['method'])) { $where[] = "p.metodo = :method"; $params[':method'] = $filters['method']; }
                if (!empty($filters['from'])) { $where[] = "DATE(p.fecha_pago) >= :from"; $params[':from'] = $filters['from']; }
                if (!empty($filters['to'])) { $where[] = "DATE(p.fecha_pago) <= :to"; $params[':to'] = $filters['to']; }
                break;
            default:
                return [];
        }

        if (!empty($where)) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        $sql .= ' ORDER BY created_at DESC';
        if ($limit) { $sql .= ' LIMIT ' . (int)$limit; }

        try {
            $stmt = $pdo->prepare($sql);
            foreach ($params as $k=>$v) { $stmt->bindValue($k, $v); }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            // Si alguna tabla no existe o hay un error en la consulta, devolvemos lista vacía
            return [];
        }
    }

    // Export CSV helper (sencillo)
    public static function exportCsv($rows, $filename = 'report') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9_\-\.]/i','_', $filename) . '.csv"');
        $out = fopen('php://output', 'w');
        if (empty($rows)) { fputcsv($out, ['No data']); fclose($out); return; }
        // headers (mapear claves a etiquetas amigables y ocultar ids internos)
        $first = $rows[0];
        $headers = [];
        $keys = [];
        foreach (array_keys($first) as $k) {
            // saltar columnas internas como id o *_id
            if ($k === 'id' || preg_match('/_id$/', $k)) continue;
            $label = $k;
            if (in_array($k, ['created_at','fecha_pago','fecha'])) $label = 'fecha';
            if ($k === 'paciente_nombre') $label = 'paciente';
            // dejar monto/metodo/nombre tal cual
            $headers[] = $label;
            $keys[] = $k;
        }
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            $line = [];
            foreach ($keys as $k) {
                $val = $r[$k] ?? '';
                // normalizar monto
                if ($k === 'monto') { $val = number_format(floatval($val), 2, '.', ''); }
                $line[] = $val;
            }
            fputcsv($out, $line);
        }
        fclose($out);
    }

    // Devuelve métricas resumen entre dos fechas (from/to en formato YYYY-MM-DD)
    public static function summaryMetrics($from = null, $to = null) {
        $pdo = Database::getConnection();
        // rango por defecto: primer día del mes hasta hoy
        if (empty($from)) { $from = date('Y-m-01'); }
        if (empty($to)) { $to = date('Y-m-d'); }

        $res = [
            'patients_attended' => 0,
            'new_patients' => 0,
            'payments_total' => 0.0,
            'appointments_completed' => 0,
            'treatments_done' => 0,
            'budgets_count' => 0,
            'budgets_total' => 0.0,
            'budgets_approved' => 0
        ];

        try {
            // pacientes atendidos (distinct paciente_id en citas dentro del periodo)
            if (Database::tableExists('citas')) {
                $sql = "SELECT COUNT(DISTINCT paciente_id) AS cnt FROM citas WHERE DATE(fecha) BETWEEN :from AND :to";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':from', $from);
                $stmt->bindValue(':to', $to);
                $stmt->execute();
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                $res['patients_attended'] = intval($r['cnt'] ?? 0);
            }

            // nuevos pacientes registrados
            if (Database::tableExists('pacientes')) {
                $sql = "SELECT COUNT(*) AS cnt FROM pacientes WHERE DATE(created_at) BETWEEN :from AND :to";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':from', $from);
                $stmt->bindValue(':to', $to);
                $stmt->execute();
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                $res['new_patients'] = intval($r['cnt'] ?? 0);
            }

            // pagos totales
            if (Database::tableExists('pagos')) {
                $sql = "SELECT COALESCE(SUM(monto),0) AS total FROM pagos WHERE DATE(fecha_pago) BETWEEN :from AND :to";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':from', $from);
                $stmt->bindValue(':to', $to);
                $stmt->execute();
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                $res['payments_total'] = floatval($r['total'] ?? 0);

                // citas/pagos relacionados: contar citas completadas
                if (Database::tableExists('citas')) {
                    // intentamos usar columna estado si existe; si no, contar citas con fecha en el pasado
                    $sql2 = "SELECT COUNT(*) AS cnt FROM citas WHERE DATE(fecha) BETWEEN :from AND :to";
                    $stmt2 = $pdo->prepare($sql2);
                    $stmt2->bindValue(':from', $from);
                    $stmt2->bindValue(':to', $to);
                    $stmt2->execute();
                    $r2 = $stmt2->fetch(PDO::FETCH_ASSOC);
                    $res['appointments_completed'] = intval($r2['cnt'] ?? 0);
                }
            }

            // tratamientos realizados: si existe tabla auxiliar, contar; si no, intentar contar citas con tratamiento_id
            if (Database::tableExists('tratamientos')) {
                // intentar tabla tratamientos_realizados o similar
                if (Database::tableExists('tratamientos_realizados')) {
                    $sql = "SELECT COUNT(*) AS cnt FROM tratamientos_realizados WHERE DATE(created_at) BETWEEN :from AND :to";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindValue(':from', $from);
                    $stmt->bindValue(':to', $to);
                    $stmt->execute();
                    $r = $stmt->fetch(PDO::FETCH_ASSOC);
                    $res['treatments_done'] = intval($r['cnt'] ?? 0);
                } else {
                    // fallback: contar citas con tratamiento_id no nulo
                    if (Database::tableExists('citas')) {
                        $sql = "SELECT COUNT(*) AS cnt FROM citas WHERE tratamiento_id IS NOT NULL AND DATE(fecha) BETWEEN :from AND :to";
                        $stmt = $pdo->prepare($sql);
                        $stmt->bindValue(':from', $from);
                        $stmt->bindValue(':to', $to);
                        $stmt->execute();
                        $r = $stmt->fetch(PDO::FETCH_ASSOC);
                        $res['treatments_done'] = intval($r['cnt'] ?? 0);
                    }
                }
            }
        } catch (Exception $e) {
            // si algo falla, devolvemos valores por defecto (0)
        }

        // Intentar métricas de presupuestos si existe la tabla
        try {
            if (Database::tableExists('presupuestos')) {
                $sql = "SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS total FROM presupuestos WHERE DATE(created_at) BETWEEN :from AND :to";
                $stmt = $pdo->prepare($sql);
                $stmt->bindValue(':from', $from);
                $stmt->bindValue(':to', $to);
                $stmt->execute();
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                $res['budgets_count'] = intval($r['cnt'] ?? 0);
                $res['budgets_total'] = floatval($r['total'] ?? 0);

                // intentar contar aprobados si existe columna estado
                $sql2 = "SELECT COUNT(*) AS cnt FROM presupuestos WHERE estado = 'aprobado' AND DATE(created_at) BETWEEN :from AND :to";
                $stmt2 = $pdo->prepare($sql2);
                $stmt2->bindValue(':from', $from);
                $stmt2->bindValue(':to', $to);
                $stmt2->execute();
                $r2 = $stmt2->fetch(PDO::FETCH_ASSOC);
                $res['budgets_approved'] = intval($r2['cnt'] ?? 0);
            }
        } catch (Exception $e) {
            // ignore
        }

        return $res;
    }

    // Devuelve un desglose de pagos por método entre fechas
    public static function paymentsBreakdown($from = null, $to = null) {
        $pdo = Database::getConnection();
        if (empty($from)) { $from = date('Y-m-01'); }
        if (empty($to)) { $to = date('Y-m-d'); }
        $out = [];
        try {
            if (!Database::tableExists('pagos')) return $out;
            $sql = "SELECT metodo, COALESCE(SUM(monto),0) AS total, COUNT(*) AS count FROM pagos WHERE DATE(fecha_pago) BETWEEN :from AND :to GROUP BY metodo";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':from', $from);
            $stmt->bindValue(':to', $to);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $m = $r['metodo'] ?? 'unknown';
                $out[$m] = ['total' => floatval($r['total']), 'count' => intval($r['count'])];
            }
        } catch (Exception $e) {
            return $out;
        }
        return $out;
    }

    /**
     * Obtiene el total de pagos e ingresos netos agrupados por mes y año.
     * @param int|null $year Opcional: El año a consultar. Si es null, usa el año actual.
     * @return array Una lista de filas con 'mes_num', 'mes_nombre', 'anio', 'total_pagos', 'ingreso_neto'.
     */
    public static function getMonthlyPaymentsSummary($year = null) {
        $pdo = Database::getConnection();
        $currentYear = $year ?? date('Y');

        $monthNames = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
            7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        $sql = "
            SELECT 
                MONTH(fecha_pago) AS mes_num,
                YEAR(fecha_pago) AS anio,
                COUNT(id) AS total_pagos,
                COALESCE(SUM(monto),0) AS ingreso_neto
            FROM pagos
            WHERE YEAR(fecha_pago) = :year
            GROUP BY mes_num, anio
            ORDER BY mes_num ASC
        ";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':year', (int)$currentYear, PDO::PARAM_INT);
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            // Añadir nombre del mes
            foreach ($results as &$row) {
                $mnum = (int)($row['mes_num'] ?? 0);
                $row['mes_nombre'] = $monthNames[$mnum] ?? strval($mnum);
                // normalizar tipos
                $row['total_pagos'] = isset($row['total_pagos']) ? (int)$row['total_pagos'] : 0;
                $row['ingreso_neto'] = isset($row['ingreso_neto']) ? floatval($row['ingreso_neto']) : 0.0;
                $row['anio'] = isset($row['anio']) ? (int)$row['anio'] : (int)$currentYear;
            }
            return $results;
        } catch (Exception $e) {
            return [];
        }
    }
}

?>
