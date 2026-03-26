<?php
/**
 * API: Procesar Compra - Crear Venta
 * 
 * POST /venta.php
 * 
 * Body JSON:
 * {
 *   "usuario_id": 123
 * }
 */

header('Content-Type: application/json; charset=utf-8');

require_once 'config/conexion.php';

try {
    // Validar método POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        http_response_code(405);
        echo json_encode(["ok" => false, "error" => "Método no permitido"]);
        exit;
    }

    // Obtener datos JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "Datos JSON inválidos"]);
        exit;
    }

    $usuario_id = (int)($input['usuario_id'] ?? 0);

    if ($usuario_id <= 0) {
        http_response_code(422);
        echo json_encode(["ok" => false, "error" => "Usuario requerido"]);
        exit;
    }

    $conn->beginTransaction();

    // 1. Obtener carrito del usuario
    $sql_carrito = "SELECT c.fk_prod, c.cantidad, p.precio, p.nombre, p.stock, p.activo
                    FROM carrito c 
                    INNER JOIN prod p ON c.fk_prod = p.id_prod 
                    WHERE c.fk_user = :user_id";
    $stmt_c = $conn->prepare($sql_carrito);
    $stmt_c->execute(['user_id' => $usuario_id]);
    $items = $stmt_c->fetchAll(PDO::FETCH_ASSOC);

    if (count($items) == 0) {
        $conn->rollBack();
        http_response_code(409);
        echo json_encode(["ok" => false, "error" => "El carrito está vacío"]);
        exit;
    }

    // 2. Validar que todos los productos estén activos y haya stock suficiente
    foreach ($items as $item) {
        if ($item['activo'] != 1) {
            $conn->rollBack();
            http_response_code(409);
            echo json_encode(["ok" => false, "error" => "Producto no disponible: " . $item['nombre']]);
            exit;
        }
        if ($item['cantidad'] > $item['stock']) {
            $conn->rollBack();
            http_response_code(409);
            echo json_encode(["ok" => false, "error" => "Stock insuficiente para: " . $item['nombre']]);
            exit;
        }
    }

    // 3. Calcular total
    $total = 0.0;
    foreach ($items as $item) {
        $total += ($item['precio'] * $item['cantidad']);
    }

    // 4. Crear venta
    $sql_venta = "INSERT INTO venta (fk_user, total) VALUES (:user_id, :total)";
    $stmt_v = $conn->prepare($sql_venta);
    $stmt_v->execute(['user_id' => $usuario_id, 'total' => $total]);
    $venta_id = (int)$conn->lastInsertId();

    if ($venta_id <= 0) {
        $conn->rollBack();
        http_response_code(500);
        echo json_encode(["ok" => false, "error" => "Error al crear la venta"]);
        exit;
    }

    // 5. Insertar detalles de venta y actualizar stock
    $stmt_dv = $conn->prepare("INSERT INTO d_venta (fk_venta, fk_prod, cantidad, precio_unitario) 
                               VALUES (:venta, :prod, :cant, :precio)");
    $stmt_s = $conn->prepare("UPDATE prod SET stock = stock - :cant WHERE id_prod = :prod");

    foreach ($items as $item) {
        // Insertar detalle
        $stmt_dv->execute([
            'venta' => $venta_id, 
            'prod' => $item['fk_prod'], 
            'cant' => $item['cantidad'], 
            'precio' => $item['precio']
        ]);

        // Actualizar stock
        $stmt_s->execute([
            'cant' => $item['cantidad'], 
            'prod' => $item['fk_prod']
        ]);
    }

    // 6. Vaciar carrito del usuario
    $stmt_vaciar = $conn->prepare("DELETE FROM carrito WHERE fk_user = :user_id");
    $stmt_vaciar->execute(['user_id' => $usuario_id]);

    // Confirmar transacción
    $conn->commit();

    // Retornar respuesta exitosa
    http_response_code(200);
    echo json_encode([
        "ok" => true,
        "mensaje" => "Venta creada exitosamente",
        "venta_id" => $venta_id,
        "total" => $total,
        "fecha" => date("Y-m-d H:i:s")
    ]);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Error: " . $e->getMessage()
    ]);
}