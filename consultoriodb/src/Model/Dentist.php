<?php
namespace Src\Model;

require_once __DIR__ . '/Database.php';

class Dentist
{
    // Obtener instancia PDO intentando varias vías compatibles con la app
    protected static function pdo()
    {
        // Si existe clase Database y alguno de los métodos, úsalos
        if (class_exists('\Database')) {
            if (method_exists('\Database', 'getConnection')) {
                return \Database::getConnection();
            }
            if (method_exists('\Database', 'get')) {
                return \Database::get();
            }
            if (method_exists('\Database', 'connect')) {
                return \Database::connect();
            }
        }
        // Si existe clase Src\Model\Database
        if (class_exists('\Src\Model\Database')) {
            if (method_exists('\Src\Model\Database', 'getConnection')) {
                return \Src\Model\Database::getConnection();
            }
            if (method_exists('\Src\Model\Database', 'get')) {
                return \Src\Model\Database::get();
            }
        }
        // Intentar variable global $pdo (desde config/database.php)
        if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof \PDO) {
            return $GLOBALS['pdo'];
        }
        // Intentar constantes DB_HOST / DB_NAME / DB_USER / DB_PASS
        if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER')) {
            $pass = defined('DB_PASS') ? DB_PASS : '';
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            return new \PDO($dsn, DB_USER, $pass, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
        }
        throw new \Exception('No se pudo obtener conexión a la base de datos (Dentist::pdo).');
    }

    public static function all()
    {
        $pdo = self::pdo();
        // Adaptado a la tabla 'odontologos' de la nueva base
        $sql = "SELECT id, nombre, apellido, especialidad, email, telefono, created_at FROM odontologos ORDER BY nombre ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        // Normalizar salida para compatibilidad con vistas (name, specialty, phone)
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => $r['id'],
                'name' => trim(($r['nombre'] ?? '') . ' ' . ($r['apellido'] ?? '')),
                'specialty' => $r['especialidad'] ?? null,
                'email' => $r['email'] ?? null,
                'phone' => $r['telefono'] ?? null,
                'created_at' => $r['created_at'] ?? null
            ];
        }
        return $out;
    }

    public static function find(int $id)
    {
        $pdo = self::pdo();
        $stmt = $pdo->prepare("SELECT id, nombre, apellido, licencia, especialidad, email, telefono, perfil, user_id, created_at FROM odontologos WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $r = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
        if (!$r) return null;
        return [
            'id' => $r['id'],
            'name' => trim(($r['nombre'] ?? '') . ' ' . ($r['apellido'] ?? '')),
            'licencia' => $r['licencia'] ?? null,
            'specialty' => $r['especialidad'] ?? null,
            'email' => $r['email'] ?? null,
            'phone' => $r['telefono'] ?? null,
            'perfil' => $r['perfil'] ?? null,
            'user_id' => $r['user_id'] ?? null,
            'created_at' => $r['created_at'] ?? null
        ];
    }

    public static function create(array $data)
    {
        $pdo = self::pdo();
        // Si la vista envía 'name' como cadena, separamos nombre/apellido rudimentariamente
        $full = trim($data['name'] ?? '');
        $nombre = $full;
        $apellido = '';
        if (strpos($full, ' ') !== false) {
            $parts = preg_split('/\s+/', $full);
            $nombre = array_shift($parts);
            $apellido = implode(' ', $parts);
        }
        $stmt = $pdo->prepare("INSERT INTO odontologos (nombre, apellido, licencia, especialidad, telefono, email, created_at) VALUES (:nombre, :apellido, :licencia, :especialidad, :telefono, :email, NOW())");
        $stmt->execute([
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':licencia' => $data['licencia'] ?? null,
            ':especialidad' => $data['specialty'] ?? ($data['especialidad'] ?? null),
            ':telefono' => $data['phone'] ?? null,
            ':email' => $data['email'] ?? null
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data)
    {
        $pdo = self::pdo();
        $full = trim($data['name'] ?? '');
        $nombre = $full;
        $apellido = '';
        if (strpos($full, ' ') !== false) {
            $parts = preg_split('/\s+/', $full);
            $nombre = array_shift($parts);
            $apellido = implode(' ', $parts);
        }
        $stmt = $pdo->prepare("UPDATE odontologos SET nombre = :nombre, apellido = :apellido, licencia = :licencia, especialidad = :especialidad, email = :email, telefono = :telefono WHERE id = :id");
        return $stmt->execute([
            ':nombre' => $nombre,
            ':apellido' => $apellido,
            ':licencia' => $data['licencia'] ?? null,
            ':especialidad' => $data['specialty'] ?? ($data['especialidad'] ?? null),
            ':email' => $data['email'] ?? null,
            ':telefono' => $data['phone'] ?? null,
            ':id' => $id
        ]);
    }

    public static function delete(int $id)
    {
        $pdo = self::pdo();
        $stmt = $pdo->prepare("DELETE FROM odontologos WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
