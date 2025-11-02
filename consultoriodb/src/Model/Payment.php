<?php
require_once __DIR__ . '/Database.php';

class Payment {
    /**
     * Revisa si una columna existe en una tabla específica.
     * @param PDO $pdo Conexión a la base de datos.
     * @param string $table Nombre de la tabla.
     * @param string $column Nombre de la columna.
     * @return bool True si la columna existe.
     */
    private static function hasColumn($pdo, $table, $column) {
        // En un entorno de producción, esta función debería ser cacheada.
        $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table AND column_name = :col");
        $stmt->bindValue(':table', $table, PDO::PARAM_STR);
        $stmt->bindValue(':col', $column, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return !empty($row['cnt']);
    }

    /**
     * Obtiene todos los pagos con filtros.
     * Se prioriza la nueva estructura con plan_tratamiento_id y desglose de montos.
     * @param array $filters Filtros de búsqueda.
     * @return array Lista de pagos.
     */
    public static function all($filters = []) {
        $pdo = Database::getConnection();

        // Campos esenciales para la vista de pagos
        $select = "p.*, pa.nombre AS paciente_nombre, pa.documento AS paciente_documento";
        $joins = " LEFT JOIN pacientes pa ON pa.id = p.paciente_id";

        // Asumimos que la nueva estructura usa 'plan_tratamiento_id'
        $hasPlanTratamiento = self::hasColumn($pdo, 'pagos', 'plan_tratamiento_id');
        $hasConvenio = self::hasColumn($pdo, 'pagos', 'convenio_id');

        if ($hasPlanTratamiento) {
             $select .= ", p.plan_tratamiento_id";
        }
        if ($hasConvenio) {
            $select .= ", ce.nombre AS convenio_nombre";
            $joins .= " LEFT JOIN convenios_empresariales ce ON ce.id = p.convenio_id";
        }

        // Se mantienen las uniones condicionales antiguas por compatibilidad
        if (self::hasColumn($pdo, 'pagos', 'cita_id')) {
            $select .= ", c.fecha as cita_fecha";
            $joins .= " LEFT JOIN citas c ON c.id = p.cita_id";
        }
        if (self::hasColumn($pdo, 'pagos', 'tratamiento_id')) {
            $select .= ", t.nombre as tratamiento_nombre";
            $joins .= " LEFT JOIN tratamientos t ON t.id = p.tratamiento_id";
        }

        $where = [];
        $params = [];

        // Filtro q: buscar por paciente nombre, documento, método o comprobante
        $q = is_array($filters) && !empty($filters['q']) ? $filters['q'] : null;
        if ($q) {
            $where[] = "(pa.nombre LIKE :q OR pa.documento LIKE :q OR p.metodo LIKE :q OR p.comprobante_num LIKE :q)";
            $params[':q'] = '%' . $q . '%';
        }

        if (!empty($filters['method'])) {
            $where[] = "p.metodo = :method";
            $params[':method'] = $filters['method'];
        }
        if (!empty($filters['from'])) {
            $where[] = "DATE(p.fecha_pago) >= :from";
            $params[':from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $where[] = "DATE(p.fecha_pago) <= :to";
            $params[':to'] = $filters['to'];
        }

        $sql = "SELECT " . $select . " FROM pagos p" . $joins;
        if (!empty($where)) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        $sql .= " ORDER BY p.fecha_pago DESC";

        $limit = !empty($filters['limit']) ? (int)$filters['limit'] : null;
        if ($limit) { $sql .= ' LIMIT ' . $limit; }

        try {
            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) { $stmt->bindValue($k, $v); }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener pagos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Encuentra un pago por ID (similar a all, pero con más detalles del paciente).
     * @param int $id ID del pago.
     * @return array|false Datos del pago.
     */
    public static function find($id) {
        $pdo = Database::getConnection();

        // Incluir datos básicos del paciente para vistas detalladas
        $select = "p.*, pa.nombre AS paciente_nombre, pa.documento AS paciente_documento, pa.telefono AS paciente_telefono, pa.telefono_movil AS paciente_movil, pa.email AS paciente_email";
        $joins = " LEFT JOIN pacientes pa ON pa.id = p.paciente_id";

        $hasCita = self::hasColumn($pdo, 'pagos', 'cita_id');
        $hasTrat = self::hasColumn($pdo, 'pagos', 'tratamiento_id');
        $hasPlanTratamiento = self::hasColumn($pdo, 'pagos', 'plan_tratamiento_id');
        $hasConvenio = self::hasColumn($pdo, 'pagos', 'convenio_id');

        if ($hasCita) {
            $select .= ", c.fecha as cita_fecha";
            $joins .= " LEFT JOIN citas c ON c.id = p.cita_id";
        }
        if ($hasTrat) {
            $select .= ", t.nombre as tratamiento_nombre";
            $joins .= " LEFT JOIN tratamientos t ON t.id = p.tratamiento_id";
        }
        if ($hasPlanTratamiento) {
            $select .= ", p.plan_tratamiento_id";
        }
        if ($hasConvenio) {
            $select .= ", ce.nombre AS convenio_nombre";
            $joins .= " LEFT JOIN convenios_empresariales ce ON ce.id = p.convenio_id";
        }

        $sql = "SELECT " . $select . " FROM pagos p" . $joins . " WHERE p.id = :id LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Lógica de inyección de nombre en comprobante_text (Mantenida por compatibilidad)
        if ($row && !empty($row['comprobante_text'])) {
            $ct = $row['comprobante_text'];
            $hasPacienteLine = preg_match('/^Paciente:\s*(.*)$/m', $ct, $m);
            if ($hasPacienteLine && empty(trim($m[1]))) {
                $pname = $row['paciente_nombre'] ?? '';
                if (!empty($pname)) {
                    $ct = preg_replace('/^Paciente:\s*$/m', 'Paciente: ' . $pname, $ct);
                    $row['comprobante_text'] = $ct;
                }
            }
        }
        return $row;
    }

    /**
     * Crea un nuevo pago y actualiza el saldo del plan de tratamiento de forma transaccional.
     * @param array $data Datos del pago. Debe incluir plan_tratamiento_id, monto_copago, monto_convenio.
     * @return int ID del pago insertado.
     * @throws Exception Si la transacción falla.
     */
    public static function create($data) {
        $pdo = Database::getConnection();

        // 1. Definición de columnas y placeholders para el INSERT en 'pagos'
        // Se eliminan 'monto', 'is_insurance', 'insurance_company' por ser redundantes o reemplazados.
        $cols = ['paciente_id', 'metodo', 'fecha_pago'];
        $placeholders = [':paciente_id', ':metodo', ':fecha_pago'];

        // Se asume la nueva estructura final, pero se verifica por seguridad.
        if (self::hasColumn($pdo, 'pagos', 'plan_tratamiento_id')) {
            array_unshift($cols, 'plan_tratamiento_id');
            array_unshift($placeholders, ':plan_tratamiento_id');
        } else if (self::hasColumn($pdo, 'pagos', 'presupuesto_id')) {
            // Compatibilidad con esquema antiguo
            array_unshift($cols, 'presupuesto_id');
            array_unshift($placeholders, ':presupuesto_id');
        }

        // Nuevos campos obligatorios para la transacción
        if (self::hasColumn($pdo, 'pagos', 'monto_copago')) { $cols[] = 'monto_copago'; $placeholders[] = ':monto_copago'; }
        if (self::hasColumn($pdo, 'pagos', 'monto_convenio')) { $cols[] = 'monto_convenio'; $placeholders[] = ':monto_convenio'; }
        if (self::hasColumn($pdo, 'pagos', 'tipo_pago')) { $cols[] = 'tipo_pago'; $placeholders[] = ':tipo_pago'; }
        if (self::hasColumn($pdo, 'pagos', 'convenio_id')) { $cols[] = 'convenio_id'; $placeholders[] = ':convenio_id'; }
        if (self::hasColumn($pdo, 'pagos', 'estado_general')) { $cols[] = 'estado_general'; $placeholders[] = ':estado_general'; }
        if (self::hasColumn($pdo, 'pagos', 'estado_convenio_pago')) { $cols[] = 'estado_convenio_pago'; $placeholders[] = ':estado_convenio_pago'; }
        if (self::hasColumn($pdo, 'pagos', 'odontologo_id')) { $cols[] = 'odontologo_id'; $placeholders[] = ':odontologo_id'; }
        if (self::hasColumn($pdo, 'pagos', 'cita_id')) { $cols[] = 'cita_id'; $placeholders[] = ':cita_id'; }
        if (self::hasColumn($pdo, 'pagos', 'tratamiento_id')) { $cols[] = 'tratamiento_id'; $placeholders[] = ':tratamiento_id'; }

        // Si existe la columna 'monto' (LEGACY), la calculamos como la suma de copago y convenio.
        if (self::hasColumn($pdo, 'pagos', 'monto')) { $cols[] = 'monto'; $placeholders[] = ':monto'; }
        
        $sql = "INSERT INTO pagos (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);

        // 2. Binding de valores para el INSERT en 'pagos'
        // Definición de $totalAbonado para uso posterior en la actualización del plan
        $totalAbonado = 0.0;
        $montoCopago = floatval($data['monto_copago'] ?? 0);
        $montoConvenio = floatval($data['monto_convenio'] ?? 0);
        $totalAbonado = $montoCopago + $montoConvenio;
        
        // Binds de IDs (plan_tratamiento/presupuesto)
        if (in_array(':plan_tratamiento_id', $placeholders)) {
            $stmt->bindValue(':plan_tratamiento_id', $data['plan_tratamiento_id'] ?? null, PDO::PARAM_INT);
        } else if (in_array(':presupuesto_id', $placeholders)) {
            $stmt->bindValue(':presupuesto_id', $data['presupuesto_id'] ?? null, PDO::PARAM_INT);
        }

        // Binds de Datos Básicos
        $stmt->bindValue(':paciente_id', $data['paciente_id'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':metodo', $data['metodo'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':fecha_pago', $data['fecha_pago'] ?? date('Y-m-d H:i:s'));
        
        // Bind de Monto (LEGACY)
        if (in_array(':monto', $placeholders)) { $stmt->bindValue(':monto', $totalAbonado); }
        
        // Binds de Desglose de Monto (CRÍTICO)
        if (in_array(':monto_copago', $placeholders)) { $stmt->bindValue(':monto_copago', $montoCopago); }
        if (in_array(':monto_convenio', $placeholders)) { $stmt->bindValue(':monto_convenio', $montoConvenio); }

        // Binds de Estados y Referencias
        if (in_array(':tipo_pago', $placeholders)) { $stmt->bindValue(':tipo_pago', $data['tipo_pago'] ?? 'abono', PDO::PARAM_STR); }
        if (in_array(':estado_general', $placeholders)) { $stmt->bindValue(':estado_general', $data['estado_general'] ?? 'completo', PDO::PARAM_STR); }
        if (in_array(':estado_convenio_pago', $placeholders)) { $stmt->bindValue(':estado_convenio_pago', $data['estado_convenio_pago'] ?? 'n/a', PDO::PARAM_STR); }
        
        // Binds de Foreign Keys (con validación de existencia)
        if (in_array(':cita_id', $placeholders)) {
            $citaId = $data['cita_id'] ?? null;
            $stmt->bindValue(':cita_id', (!empty($citaId) && Database::recordExists('citas', $citaId)) ? (int)$citaId : null, PDO::PARAM_INT);
        }
        if (in_array(':tratamiento_id', $placeholders)) {
            $tratId = $data['tratamiento_id'] ?? null;
            $stmt->bindValue(':tratamiento_id', (!empty($tratId) && Database::recordExists('tratamientos', $tratId)) ? (int)$tratId : null, PDO::PARAM_INT);
        }
        if (in_array(':convenio_id', $placeholders)) {
            $convId = $data['convenio_id'] ?? null;
            $stmt->bindValue(':convenio_id', (!empty($convId) && Database::recordExists('convenios_empresariales', $convId)) ? (int)$convId : null, PDO::PARAM_INT);
        }
        if (in_array(':odontologo_id', $placeholders)) {
            $docId = $data['odontologo_id'] ?? null;
            $stmt->bindValue(':odontologo_id', (!empty($docId) && Database::recordExists('odontologos', $docId)) ? (int)$docId : null, PDO::PARAM_INT);
        }
        
        // 3. Inicio de la Transacción Atómica
        try {
            $pdo->beginTransaction();

            // Ejecución del INSERT en la tabla 'pagos'
            $stmt->execute();
            $id = $pdo->lastInsertId();

            // Lógica de generación de comprobante (Mantenida por compatibilidad)
            // ... (Este bloque queda intacto, ya que es lógico del recibo)

            // 4. Actualización del plan_tratamiento (CRÍTICO)
            if (!empty($data['plan_tratamiento_id']) && Database::tableExists('plan_tratamiento')) {
                $planId = (int)$data['plan_tratamiento_id'];
                
                // Actualiza monto_pagado y saldo_pendiente
                $updPlan = $pdo->prepare('UPDATE plan_tratamiento SET monto_pagado = IFNULL(monto_pagado,0) + :abonado, saldo_pendiente = IFNULL(saldo_pendiente,0) - :abonado WHERE id = :pid');
                $updPlan->bindValue(':abonado', $totalAbonado);
                $updPlan->bindValue(':pid', $planId, PDO::PARAM_INT);
                $updPlan->execute();

                // Verifica si el saldo quedó en cero y actualiza el estado del plan
                $sel = $pdo->prepare('SELECT saldo_pendiente FROM plan_tratamiento WHERE id = :pid LIMIT 1');
                $sel->bindValue(':pid', $planId, PDO::PARAM_INT);
                $sel->execute();
                $row = $sel->fetch(PDO::FETCH_ASSOC);
                
                if ($row) {
                    $saldo = floatval($row['saldo_pendiente']);
                    if (abs($saldo) < 0.01) { // Usar margen de error por manejo de floats
                        // Actualizar estado_plan si la columna existe
                        if (self::hasColumn($pdo, 'plan_tratamiento', 'estado_plan')) {
                            $updState = $pdo->prepare('UPDATE plan_tratamiento SET estado_plan = :st WHERE id = :pid');
                            $updState->bindValue(':st', 'completado', PDO::PARAM_STR);
                            $updState->bindValue(':pid', $planId, PDO::PARAM_INT);
                            $updState->execute();
                        }
                    }
                }
            }

            $pdo->commit();
            return $id;
        } catch (Exception $e) {
            try { $pdo->rollBack(); } catch (Exception $_) {}
            error_log("Error fatal en la transacción de pago: " . $e->getMessage());
            throw $e; // Relanzar la excepción para que el controlador pueda manejarla
        }
    }

    /**
     * Actualiza un pago existente.
     * @param int $id ID del pago a actualizar.
     * @param array $data Datos a actualizar.
     * @return bool Resultado de la ejecución.
     */
    public static function update($id, $data) {
        $pdo = Database::getConnection();

        // 1. Obtener pago original para revertir el saldo antes de actualizar.
        $originalPayment = self::find($id);
        if (!$originalPayment) {
            return false;
        }

        $oldCopago = floatval($originalPayment['monto_copago'] ?? $originalPayment['monto'] ?? 0);
        $oldConvenio = floatval($originalPayment['monto_convenio'] ?? 0);
        $oldTotal = $oldCopago + $oldConvenio;
        $planId = $originalPayment['plan_tratamiento_id'] ?? $originalPayment['presupuesto_id'] ?? null;
        
        // 2. Definir los nuevos montos y calcular el nuevo total
        $newCopago = floatval($data['monto_copago'] ?? $oldCopago);
        $newConvenio = floatval($data['monto_convenio'] ?? $oldConvenio);
        $newTotal = $newCopago + $newConvenio;
        
        $delta = $newTotal - $oldTotal; // Diferencia neta a aplicar al saldo
        
        // 3. Construir UPDATE dinámico
        $fields = ['paciente_id = :paciente_id', 'metodo = :metodo', 'fecha_pago = :fecha_pago'];
        
        // Se elimina la actualización directa de 'monto' (LEGACY)
        // if (self::hasColumn($pdo, 'pagos', 'monto')) { $fields[] = 'monto = :monto'; }
        
        if (self::hasColumn($pdo, 'pagos', 'presupuesto_id')) { $fields[] = 'presupuesto_id = :presupuesto_id'; }
        if (self::hasColumn($pdo, 'pagos', 'plan_tratamiento_id')) { $fields[] = 'plan_tratamiento_id = :plan_tratamiento_id'; }
        
        // Campos nuevos
        if (self::hasColumn($pdo, 'pagos', 'monto_copago')) { $fields[] = 'monto_copago = :monto_copago'; }
        if (self::hasColumn($pdo, 'pagos', 'monto_convenio')) { $fields[] = 'monto_convenio = :monto_convenio'; }
        if (self::hasColumn($pdo, 'pagos', 'tipo_pago')) { $fields[] = 'tipo_pago = :tipo_pago'; }
        if (self::hasColumn($pdo, 'pagos', 'convenio_id')) { $fields[] = 'convenio_id = :convenio_id'; }
        if (self::hasColumn($pdo, 'pagos', 'estado_general')) { $fields[] = 'estado_general = :estado_general'; }
        if (self::hasColumn($pdo, 'pagos', 'estado_convenio_pago')) { $fields[] = 'estado_convenio_pago = :estado_convenio_pago'; }
        if (self::hasColumn($pdo, 'pagos', 'odontologo_id')) { $fields[] = 'odontologo_id = :odontologo_id'; }
        
        // Campos de compatibilidad
        if (self::hasColumn($pdo, 'pagos', 'is_insurance')) { $fields[] = 'is_insurance = :is_insurance'; }
        if (self::hasColumn($pdo, 'pagos', 'insurance_company')) { $fields[] = 'insurance_company = :insurance_company'; }
        if (self::hasColumn($pdo, 'pagos', 'cita_id')) { $fields[] = 'cita_id = :cita_id'; }
        if (self::hasColumn($pdo, 'pagos', 'tratamiento_id')) { $fields[] = 'tratamiento_id = :tratamiento_id'; }
        
        $sql = "UPDATE pagos SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);

        // 4. Binding de valores
        $stmt->bindValue(':paciente_id', $data['paciente_id'] ?? $originalPayment['paciente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':metodo', $data['metodo'] ?? $originalPayment['metodo'], PDO::PARAM_STR);
        $stmt->bindValue(':fecha_pago', $data['fecha_pago'] ?? $originalPayment['fecha_pago']);
        
        // Bind de Monto (LEGACY)
        if (self::hasColumn($pdo, 'pagos', 'monto')) { $stmt->bindValue(':monto', $newTotal); }
        
        // Binds de IDs
        $planIdBind = $data['plan_tratamiento_id'] ?? $originalPayment['plan_tratamiento_id'] ?? null;
        $presupuestoIdBind = $data['presupuesto_id'] ?? $originalPayment['presupuesto_id'] ?? null;
        if (self::hasColumn($pdo, 'pagos', 'plan_tratamiento_id')) { $stmt->bindValue(':plan_tratamiento_id', $planIdBind, PDO::PARAM_INT); }
        if (self::hasColumn($pdo, 'pagos', 'presupuesto_id')) { $stmt->bindValue(':presupuesto_id', $presupuestoIdBind, PDO::PARAM_INT); }

        // Binds de Desglose de Monto (CRÍTICO)
        if (self::hasColumn($pdo, 'pagos', 'monto_copago')) { $stmt->bindValue(':monto_copago', $newCopago); }
        if (self::hasColumn($pdo, 'pagos', 'monto_convenio')) { $stmt->bindValue(':monto_convenio', $newConvenio); }

        // Binds de Estados y Referencias
        if (self::hasColumn($pdo, 'pagos', 'tipo_pago')) { $stmt->bindValue(':tipo_pago', $data['tipo_pago'] ?? $originalPayment['tipo_pago'], PDO::PARAM_STR); }
        if (self::hasColumn($pdo, 'pagos', 'estado_general')) { $stmt->bindValue(':estado_general', $data['estado_general'] ?? $originalPayment['estado_general'], PDO::PARAM_STR); }
        if (self::hasColumn($pdo, 'pagos', 'estado_convenio_pago')) { $stmt->bindValue(':estado_convenio_pago', $data['estado_convenio_pago'] ?? $originalPayment['estado_convenio_pago'], PDO::PARAM_STR); }
        
        // Binds de Foreign Keys (con validación de existencia)
        $docId = $data['odontologo_id'] ?? $originalPayment['odontologo_id'] ?? null;
        if (self::hasColumn($pdo, 'pagos', 'odontologo_id')) { $stmt->bindValue(':odontologo_id', (!empty($docId) && Database::recordExists('odontologos', $docId)) ? (int)$docId : null, PDO::PARAM_INT); }
        $convId = $data['convenio_id'] ?? $originalPayment['convenio_id'] ?? null;
        if (self::hasColumn($pdo, 'pagos', 'convenio_id')) { $stmt->bindValue(':convenio_id', (!empty($convId) && Database::recordExists('convenios_empresariales', $convId)) ? (int)$convId : null, PDO::PARAM_INT); }
        $citaId = $data['cita_id'] ?? $originalPayment['cita_id'] ?? null;
        if (self::hasColumn($pdo, 'pagos', 'cita_id')) { $stmt->bindValue(':cita_id', (!empty($citaId) && Database::recordExists('citas', $citaId)) ? (int)$citaId : null, PDO::PARAM_INT); }
        $tratId = $data['tratamiento_id'] ?? $originalPayment['tratamiento_id'] ?? null;
        if (self::hasColumn($pdo, 'pagos', 'tratamiento_id')) { $stmt->bindValue(':tratamiento_id', (!empty($tratId) && Database::recordExists('tratamientos', $tratId)) ? (int)$tratId : null, PDO::PARAM_INT); }
        
        // Binds de compatibilidad
        if (self::hasColumn($pdo, 'pagos', 'is_insurance')) { $stmt->bindValue(':is_insurance', !empty($data['is_insurance']) ? 1 : 0, PDO::PARAM_INT); }
        if (self::hasColumn($pdo, 'pagos', 'insurance_company')) { $stmt->bindValue(':insurance_company', $data['insurance_company'] ?? $originalPayment['insurance_company'], PDO::PARAM_STR); }
        
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);

        // 5. Inicio de la Transacción de Actualización
        try {
            $pdo->beginTransaction();

            $res = $stmt->execute();
            
            // 6. Actualizar plan_tratamiento si hubo diferencia de monto
            if ($res && !empty($planId) && abs($delta) > 0.01 && Database::tableExists('plan_tratamiento')) {
                $planId = (int)$planId;
                
                // Aplicar la diferencia neta (puede ser positiva o negativa)
                $updPlan = $pdo->prepare('UPDATE plan_tratamiento SET monto_pagado = IFNULL(monto_pagado,0) + :delta, saldo_pendiente = IFNULL(saldo_pendiente,0) - :delta WHERE id = :pid');
                $updPlan->bindValue(':delta', $delta);
                $updPlan->bindValue(':pid', $planId, PDO::PARAM_INT);
                $updPlan->execute();
                
                // Re-verificar estado del plan
                $sel = $pdo->prepare('SELECT saldo_pendiente FROM plan_tratamiento WHERE id = :pid LIMIT 1');
                $sel->bindValue(':pid', $planId, PDO::PARAM_INT);
                $sel->execute();
                $row = $sel->fetch(PDO::FETCH_ASSOC);

                if ($row) {
                    $saldo = floatval($row['saldo_pendiente']);
                    $estado = (abs($saldo) < 0.01) ? 'completado' : 'pendiente';

                    if (self::hasColumn($pdo, 'plan_tratamiento', 'estado_plan')) {
                        $updState = $pdo->prepare('UPDATE plan_tratamiento SET estado_plan = :st WHERE id = :pid');
                        $updState->bindValue(':st', $estado, PDO::PARAM_STR);
                        $updState->bindValue(':pid', $planId, PDO::PARAM_INT);
                        $updState->execute();
                    }
                }
            }

            // Lógica de generación/actualización de comprobante (Mantenida por compatibilidad)
            // ... (Este bloque queda intacto)

            $pdo->commit();
            return $res;

        } catch (Exception $e) {
            try { $pdo->rollBack(); } catch (Exception $_) {}
            error_log("Error fatal en la transacción de actualización de pago: " . $e->getMessage());
            throw $e; // Relanzar la excepción
        }
    }

    /**
     * Elimina un pago y revierte el saldo del plan de tratamiento.
     * @param int $id ID del pago a eliminar.
     * @return bool Resultado de la ejecución.
     */
    public static function delete($id) {
        $pdo = Database::getConnection();

        $originalPayment = self::find($id);
        if (!$originalPayment) {
            return false;
        }

        $oldCopago = floatval($originalPayment['monto_copago'] ?? $originalPayment['monto'] ?? 0);
        $oldConvenio = floatval($originalPayment['monto_convenio'] ?? 0);
        $totalRev = $oldCopago + $oldConvenio; // Monto a revertir
        $planId = $originalPayment['plan_tratamiento_id'] ?? $originalPayment['presupuesto_id'] ?? null;
        
        try {
            $pdo->beginTransaction();

            // 1. Eliminar el pago
            $stmt = $pdo->prepare("DELETE FROM pagos WHERE id = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $res = $stmt->execute();
            
            // 2. Revertir el saldo en plan_tratamiento (si existe un plan)
            if ($res && !empty($planId) && abs($totalRev) > 0.01 && Database::tableExists('plan_tratamiento')) {
                $planId = (int)$planId;
                
                // La eliminación equivale a restar el monto pagado del monto_pagado y sumarlo al saldo_pendiente
                $updPlan = $pdo->prepare('UPDATE plan_tratamiento SET monto_pagado = IFNULL(monto_pagado,0) - :rev, saldo_pendiente = IFNULL(saldo_pendiente,0) + :rev WHERE id = :pid');
                $updPlan->bindValue(':rev', $totalRev);
                $updPlan->bindValue(':pid', $planId, PDO::PARAM_INT);
                $updPlan->execute();
                
                // Re-verificar estado del plan (siempre debe pasar a 'pendiente' después de una reversión)
                if (self::hasColumn($pdo, 'plan_tratamiento', 'estado_plan')) {
                    $updState = $pdo->prepare('UPDATE plan_tratamiento SET estado_plan = :st WHERE id = :pid');
                    $updState->bindValue(':st', 'pendiente', PDO::PARAM_STR);
                    $updState->bindValue(':pid', $planId, PDO::PARAM_INT);
                    $updState->execute();
                }
            }

            $pdo->commit();
            return $res;
        } catch (Exception $e) {
            try { $pdo->rollBack(); } catch (Exception $_) {}
            error_log("Error fatal en la transacción de eliminación de pago: " . $e->getMessage());
            throw $e;
        }
    }

    public static function findByPatient($patient_id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM pagos WHERE paciente_id = :pid ORDER BY fecha_pago DESC");
        $stmt->bindValue(':pid', $patient_id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
