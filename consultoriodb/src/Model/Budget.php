<?php
require_once __DIR__ . '/Database.php';

class Budget {
    public static function all() {
        $pdo = Database::getConnection();
        $sql = "SELECT b.*, p.nombre AS paciente_nombre FROM presupuestos b LEFT JOIN pacientes p ON p.id = b.paciente_id ORDER BY b.created_at DESC";
        $stmt = $pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT b.*, p.nombre AS paciente_nombre FROM presupuestos b LEFT JOIN pacientes p ON p.id = b.paciente_id WHERE b.id = :id LIMIT 1");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $budget = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($budget) {
            // Si la tabla de items no existe, no fallamos: devolvemos items vacíos
            if (Database::tableExists('presupuesto_items')) {
                try {
                    $stmt2 = $pdo->prepare("SELECT i.*, t.nombre as tratamiento_nombre FROM presupuesto_items i LEFT JOIN tratamientos t ON t.id = i.tratamiento_id WHERE i.presupuesto_id = :pid");
                    $stmt2->bindValue(':pid', $id, PDO::PARAM_INT);
                    $stmt2->execute();
                    $budget['items'] = $stmt2->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    // En caso de error con la tabla de items, devolver lista vacía en vez de lanzar excepción
                    $budget['items'] = [];
                }
            } else {
                $budget['items'] = [];
            }
        }
        return $budget;
    }

    public static function create($data) {
        $pdo = Database::getConnection();
        $items = $data['items'] ?? [];
        // calcular total
        $total = 0.0;
        foreach ($items as $it) {
            $cantidad = intval($it['cantidad'] ?? 1);
            $precio = floatval(str_replace(',', '.', ($it['precio_unitario'] ?? 0)));
            $sub = $cantidad * $precio;
            $total += $sub;
        }

        $stmt = $pdo->prepare("INSERT INTO presupuestos (paciente_id, total, estado, created_at) VALUES (:paciente_id, :total, :estado, NOW())");
        $stmt->bindValue(':paciente_id', $data['paciente_id'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':total', $total);
        $stmt->bindValue(':estado', $data['estado'] ?? 'pendiente', PDO::PARAM_STR);
        $stmt->execute();
        $id = $pdo->lastInsertId();

        // insertar items si la tabla existe
        if (!empty($items) && Database::tableExists('presupuesto_items')) {
            try {
                $ins = $pdo->prepare("INSERT INTO presupuesto_items (presupuesto_id, tratamiento_id, cantidad, precio_unitario, subtotal) VALUES (:pid, :trat, :cantidad, :precio, :subtotal)");
                foreach ($items as $it) {
                    $trat = !empty($it['tratamiento_id']) ? intval($it['tratamiento_id']) : null;
                    $cantidad = intval($it['cantidad'] ?? 1);
                    $precio = floatval(str_replace(',', '.', ($it['precio_unitario'] ?? 0)));
                    $sub = $cantidad * $precio;
                    $ins->bindValue(':pid', $id, PDO::PARAM_INT);
                    if ($trat) $ins->bindValue(':trat', $trat, PDO::PARAM_INT); else $ins->bindValue(':trat', null, PDO::PARAM_NULL);
                    $ins->bindValue(':cantidad', $cantidad, PDO::PARAM_INT);
                    $ins->bindValue(':precio', $precio);
                    $ins->bindValue(':subtotal', $sub);
                    $ins->execute();
                }
            } catch (Exception $e) {
                // Si falla insertar items, ignoramos para no romper la creación del presupuesto
            }
        }

        return $id;
    }

    public static function update($id, $data) {
        $pdo = Database::getConnection();
        $items = $data['items'] ?? [];
        $total = 0.0;
        foreach ($items as $it) {
            $cantidad = intval($it['cantidad'] ?? 1);
            $precio = floatval(str_replace(',', '.', ($it['precio_unitario'] ?? 0)));
            $total += $cantidad * $precio;
        }
        $stmt = $pdo->prepare("UPDATE presupuestos SET paciente_id = :paciente_id, total = :total, estado = :estado, updated_at = NOW() WHERE id = :id");
        $stmt->bindValue(':paciente_id', $data['paciente_id'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':total', $total);
        $stmt->bindValue(':estado', $data['estado'] ?? 'pendiente', PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        // reemplazar items: eliminar existentes y volver a insertar si la tabla existe
        if (Database::tableExists('presupuesto_items')) {
            try {
                $del = $pdo->prepare("DELETE FROM presupuesto_items WHERE presupuesto_id = :pid");
                $del->bindValue(':pid', $id, PDO::PARAM_INT);
                $del->execute();
                $ins = $pdo->prepare("INSERT INTO presupuesto_items (presupuesto_id, tratamiento_id, cantidad, precio_unitario, subtotal) VALUES (:pid, :trat, :cantidad, :precio, :subtotal)");
                foreach ($items as $it) {
                    $trat = !empty($it['tratamiento_id']) ? intval($it['tratamiento_id']) : null;
                    $cantidad = intval($it['cantidad'] ?? 1);
                    $precio = floatval(str_replace(',', '.', ($it['precio_unitario'] ?? 0)));
                    $sub = $cantidad * $precio;
                    $ins->bindValue(':pid', $id, PDO::PARAM_INT);
                    if ($trat) $ins->bindValue(':trat', $trat, PDO::PARAM_INT); else $ins->bindValue(':trat', null, PDO::PARAM_NULL);
                    $ins->bindValue(':cantidad', $cantidad, PDO::PARAM_INT);
                    $ins->bindValue(':precio', $precio);
                    $ins->bindValue(':subtotal', $sub);
                    $ins->execute();
                }
            } catch (Exception $e) {
                // ignorar errores de items para no romper la actualización del presupuesto
            }
        }
        return true;
    }

    public static function delete($id) {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM presupuestos WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }
}

?>
