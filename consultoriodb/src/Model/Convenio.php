<?php
require_once __DIR__ . '/Database.php';

class Convenio {
    public static function all() {
        try {
            $pdo = Database::getConnection();
            if (!Database::tableExists('convenios_empresariales')) return [];
            $stmt = $pdo->query('SELECT id, nombre, numero_poliza, contacto, telefono, direccion FROM convenios_empresariales ORDER BY nombre');
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Exception $e) { return []; }
    }

    public static function create($data) {
        try {
            $pdo = Database::getConnection();
            if (!Database::tableExists('convenios_empresariales')) return null;
            $stmt = $pdo->prepare('INSERT INTO convenios_empresariales (nombre, direccion, numero_poliza, contacto, telefono, created_at) VALUES (:nombre, :direccion, :numero_poliza, :contacto, :telefono, :created_at)');
            $stmt->bindValue(':nombre', $data['nombre'] ?? null);
            $stmt->bindValue(':direccion', $data['direccion'] ?? null);
            $stmt->bindValue(':numero_poliza', $data['numero_poliza'] ?? null);
            $stmt->bindValue(':contacto', $data['contacto'] ?? null);
            $stmt->bindValue(':telefono', $data['telefono'] ?? null);
            $stmt->bindValue(':created_at', date('Y-m-d H:i:s'));
            $stmt->execute();
            return $pdo->lastInsertId();
        } catch (Exception $e) {
            return null;
        }
    }
}
