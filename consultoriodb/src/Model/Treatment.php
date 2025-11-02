<?php
require_once __DIR__ . '/Database.php';

class Treatment {
    public static function all() {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM tratamientos ORDER BY nombre ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM tratamientos WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function create($data) {
        $pdo = Database::getConnection();
        $sql = "INSERT INTO tratamientos (nombre, descripcion, precio, created_at) VALUES (:nombre, :descripcion, :precio, NOW())";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':nombre', $data['nombre'] ?? '', PDO::PARAM_STR);
        $stmt->bindValue(':descripcion', $data['descripcion'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':precio', $data['precio'] ?? 0, PDO::PARAM_STR);
        $stmt->execute();
        return $pdo->lastInsertId();
    }

    public static function update($id, $data) {
        $pdo = Database::getConnection();
        $sql = "UPDATE tratamientos SET nombre = :nombre, descripcion = :descripcion, precio = :precio, updated_at = NOW() WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':nombre', $data['nombre'] ?? '', PDO::PARAM_STR);
        $stmt->bindValue(':descripcion', $data['descripcion'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':precio', $data['precio'] ?? 0, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    public static function delete($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM tratamientos WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}

?>
