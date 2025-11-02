<?php
require_once __DIR__ . '/Database.php';

/**
 * Adapter para la tabla `users` en la nueva base de datos.
 * La base usa columnas: password_hash, rol, activo
 * Para no romper el resto de la app, exponemos keys compatibles: 'password' y 'role'.
 */
class User {
    public static function findByUsername($username) {
        $pdo = Database::getConnection();
        // Seleccionar únicamente las columnas necesarias para autenticación
        $stmt = $pdo->prepare('SELECT id, username, password_hash AS password, rol AS role FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return false;
        // adaptadores de compatibilidad: la nueva tabla no tiene nombre/apellido; exponemos 'nombre' como username
        $row['nombre'] = $row['username'];
        $row['apellido'] = '';
        return $row;
    }

    public static function all() {
        $pdo = Database::getConnection();
        $stmt = $pdo->query('SELECT id, username, email, rol AS role, activo, created_at FROM users ORDER BY id DESC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['nombre'] = $r['username'];
            $r['apellido'] = '';
        }
        return $rows;
    }

    public static function find($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, username, email, rol AS role, activo, created_at FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return false;
        $row['nombre'] = $row['username'];
        $row['apellido'] = '';
        return $row;
    }

    public static function search($q) {
        $pdo = Database::getConnection();
        $like = '%' . $q . '%';
        // Buscar por username o email en la nueva estructura
        $stmt = $pdo->prepare('SELECT id, username, email, rol AS role, activo, created_at FROM users WHERE username LIKE :q OR email LIKE :q ORDER BY id DESC');
        $stmt->execute(['q' => $like]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['nombre'] = $r['username'];
            $r['apellido'] = '';
        }
        return $rows;
    }

    // Nota: por compatibilidad con la nueva base de datos, el rol por defecto será 'developer' (uno de los valores permitidos en la enum)
    public static function create($username, $nombre, $apellido, $password, $role = 'developer') {
        $pdo = Database::getConnection();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // La tabla 'users' no contiene columnas nombre/apellido; guardamos username, email(NULL), password_hash y rol.
        $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash, rol) VALUES (:username, :email, :password_hash, :rol)');
        $stmt->execute(['username'=>$username,'email'=>null,'password_hash'=>$hash,'rol'=>$role]);
        return $pdo->lastInsertId();
    }

    public static function update($id, $data) {
        $pdo = Database::getConnection();
        $fields = [];
        $params = ['id' => $id];

        if (isset($data['username'])) { $fields[] = 'username = :username'; $params['username'] = $data['username']; }
        if (isset($data['nombre'])) { $fields[] = 'nombre = :nombre'; $params['nombre'] = $data['nombre']; }
        if (isset($data['apellido'])) { $fields[] = 'apellido = :apellido'; $params['apellido'] = $data['apellido']; }
        if (isset($data['role'])) { $fields[] = 'rol = :rol'; $params['rol'] = $data['role']; }
        if (!empty($data['password'])) {
            $fields[] = 'password_hash = :password_hash';
            $params['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (empty($fields)) { return false; }

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function delete($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public static function setPassword($id, $newPassword) {
        $pdo = Database::getConnection();
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        return $stmt->execute(['password_hash' => $hash, 'id' => $id]);
    }
}

