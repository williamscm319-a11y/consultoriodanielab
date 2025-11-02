<?php
if (!class_exists('Database')) {
    class Database {
        private static $pdo = null;
        public static function getConnection() {
            if (self::$pdo === null) {
                $cfg = require __DIR__ . '/../../config/database.php';
                try {
                    $dsn = "mysql:host={$cfg['host']};dbname={$cfg['dbname']};charset=utf8mb4";
                    self::$pdo = new PDO($dsn, $cfg['user'], $cfg['pass']);
                    self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                } catch (Exception $e) {
                    die('Error de conexión a la base de datos: ' . $e->getMessage());
                }
            }

            return self::$pdo;
        }

        // Comprueba si una tabla existe en la base de datos actual
        public static function tableExists($tableName) {
            try {
                $pdo = self::getConnection();
                $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t");
                $stmt->bindValue(':t', $tableName, PDO::PARAM_STR);
                $stmt->execute();
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                return !empty($r['cnt']);
            } catch (Exception $e) {
                // Si no se puede comprobar, asumimos que la tabla no existe para evitar excepciones
                return false;
            }
        }

        // Comprueba si existe un registro con id dado en la tabla especificada
        public static function recordExists($tableName, $id) {
            try {
                if (empty($id)) return false;
                if (!self::tableExists($tableName)) return false;
                $pdo = self::getConnection();
                $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM `" . str_replace('`','', $tableName) . "` WHERE id = :id");
                $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
                $stmt->execute();
                $r = $stmt->fetch(PDO::FETCH_ASSOC);
                return !empty($r['cnt']);
            } catch (Exception $e) {
                return false;
            }
        }
    }

}
