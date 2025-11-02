<?php
require_once __DIR__ . '/Database.php';

class Patient {
    public static function all() {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT id, nombre, documento, telefono FROM pacientes ORDER BY id DESC LIMIT 50');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM pacientes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function create($data) {
        $pdo = Database::getConnection();
        // adaptativo: sólo insertar columnas que existan en la tabla pacientes
        $colsStmt = $pdo->query('SHOW COLUMNS FROM pacientes');
        $available = $colsStmt->fetchAll(PDO::FETCH_COLUMN, 0);

        // mapeo de claves de $data a columnas reales
        $mapping = [
            'nombre' => 'nombre', 'documento' => 'documento', 'telefono' => 'telefono', 'email' => 'email',
            'fecha_nacimiento' => 'fecha_nacimiento', 'sexo' => 'sexo', 'direccion' => 'direccion',
            'telefono_movil' => 'telefono_movil', 'telefono_fijo' => 'telefono_fijo', 'ocupacion' => 'ocupacion',
            'contacto_nombre' => 'contacto_nombre', 'contacto_telefono' => 'contacto_telefono', 'motivo_consulta' => 'motivo_consulta',
            'antecedentes_dentales' => 'antecedentes_dentales', 'habitos_higiene' => 'habitos_higiene', 'habitos_nocivos' => 'habitos_nocivos',
            'estado_salud_general' => 'estado_salud_general', 'enfermedades' => 'enfermedades', 'medicamentos' => 'medicamentos',
            'embarazo' => 'embarazo', 'odontograma' => 'odontograma', 'alergias' => 'alergias', 'seguro' => 'seguro'
        ];

        $cols = [];
        $placeholders = [];
        $params = [];
        foreach ($mapping as $key => $col) {
            if (in_array($col, $available)) {
                $cols[] = $col;
                $placeholders[] = ':' . $col;
                $val = $data[$key] ?? null;
                if ($key === 'embarazo' && $val === null) $val = 'no';
                $params[':' . $col] = $val;
            }
        }
        // created_at si existe
        if (in_array('created_at', $available)) {
            $cols[] = 'created_at';
            $placeholders[] = 'NOW()';
            // NO bind para NOW()
        }

        $sql = 'INSERT INTO pacientes (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';
        // si usamos NOW() en placeholders, necesitamos reemplazar un marcador con NOW() (lo hicimos ya)
        $stmt = $pdo->prepare($sql);
        // bind sólo los params (omitimos created_at)
        foreach ($params as $ph => $val) {
            $stmt->bindValue($ph, $val);
        }
        $stmt->execute();
        return $pdo->lastInsertId();
    }

    public static function update($id, $data) {
        $pdo = Database::getConnection();
        // adaptativo: actualizar sólo columnas existentes
        $colsStmt = $pdo->query('SHOW COLUMNS FROM pacientes');
        $available = $colsStmt->fetchAll(PDO::FETCH_COLUMN, 0);
        $mapping = [
            'nombre' => 'nombre', 'documento' => 'documento', 'telefono' => 'telefono', 'email' => 'email',
            'fecha_nacimiento' => 'fecha_nacimiento', 'sexo' => 'sexo', 'direccion' => 'direccion',
            'telefono_movil' => 'telefono_movil', 'telefono_fijo' => 'telefono_fijo', 'ocupacion' => 'ocupacion',
            'contacto_nombre' => 'contacto_nombre', 'contacto_telefono' => 'contacto_telefono', 'motivo_consulta' => 'motivo_consulta',
            'antecedentes_dentales' => 'antecedentes_dentales', 'habitos_higiene' => 'habitos_higiene', 'habitos_nocivos' => 'habitos_nocivos',
            'estado_salud_general' => 'estado_salud_general', 'enfermedades' => 'enfermedades', 'medicamentos' => 'medicamentos',
            'embarazo' => 'embarazo', 'odontograma' => 'odontograma', 'alergias' => 'alergias', 'seguro' => 'seguro'
        ];

        $sets = [];
        $params = [];
        foreach ($mapping as $key => $col) {
            if (in_array($col, $available)) {
                $sets[] = $col . ' = :' . $col;
                $val = $data[$key] ?? null;
                if ($key === 'embarazo' && $val === null) $val = 'no';
                $params[':' . $col] = $val;
            }
        }
        if (empty($sets)) return false;
        $sql = 'UPDATE pacientes SET ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        foreach ($params as $ph => $val) { $stmt->bindValue($ph, $val); }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function delete($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM pacientes WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public static function search($q, $limit = 50) {
        $pdo = Database::getConnection();
        $sql = 'SELECT id, nombre, documento, telefono FROM pacientes WHERE nombre LIKE :q OR documento LIKE :q OR telefono LIKE :q ORDER BY id DESC LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':q', '%'.$q.'%');
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
