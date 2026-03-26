<?php
/**
 * API: Registrar/Actualizar Cliente para Facturación
 * 
 * POST /api/facturacion/registrar_cliente.php
 * 
 * Body JSON:
 * {
 *   "rfc": "ABC123456789DEF",
 *   "razon_social": "Mi Empresa SA",
 *   "correo": "cliente@email.com",
 *   "telefono": "5551234567",
 *   "regimen": "601",
 *   "uso_cfdi": "G01",
 *   ...otros campos opcionales
 * }
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/conexion.php';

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

    // Validar campos requeridos
    $rfc = trim($input['rfc'] ?? '');
    $razon_social = trim($input['razon_social'] ?? '');
    
    if (empty($rfc) || empty($razon_social)) {
        http_response_code(422);
        echo json_encode(["ok" => false, "error" => "RFC y Razón Social son requeridos"]);
        exit;
    }

    // Datos opcionales
    $correo = trim($input['correo'] ?? '');
    $telefono = trim($input['telefono'] ?? '');
    $regimen = trim($input['regimen'] ?? '601'); // Por defecto: Régimen General
    $uso_cfdi = trim($input['uso_cfdi'] ?? 'G01'); // Por defecto: Adquisición de bienes/servicios
    
    $conn->beginTransaction();

    // Verificar si el cliente ya existe por RFC
    $stmt = $conn->prepare("SELECT id FROM clientes_facturacion WHERE rfc = :rfc LIMIT 1");
    $stmt->bindParam(':rfc', $rfc);
    $stmt->execute();
    $cliente_existente = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($cliente_existente) {
        // Actualizar cliente existente
        $stmt = $conn->prepare("
            UPDATE clientes_facturacion 
            SET razon_social = :razon, correo = :correo, telefono = :telefono, 
                regimen = :regimen, uso_cfdi = :uso_cfdi, actualizado_en = NOW()
            WHERE rfc = :rfc
        ");
        $stmt->bindParam(':razon', $razon_social);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':regimen', $regimen);
        $stmt->bindParam(':uso_cfdi', $uso_cfdi);
        $stmt->bindParam(':rfc', $rfc);
        $stmt->execute();
        
        $cliente_id = $cliente_existente['id'];
        $mensaje = "Cliente actualizado con éxito";
    } else {
        // Insertar nuevo cliente
        $stmt = $conn->prepare("
            INSERT INTO clientes_facturacion (rfc, razon_social, correo, telefono, regimen, uso_cfdi, creado_en, actualizado_en)
            VALUES (:rfc, :razon, :correo, :telefono, :regimen, :uso_cfdi, NOW(), NOW())
        ");
        $stmt->bindParam(':rfc', $rfc);
        $stmt->bindParam(':razon', $razon_social);
        $stmt->bindParam(':correo', $correo);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':regimen', $regimen);
        $stmt->bindParam(':uso_cfdi', $uso_cfdi);
        $stmt->execute();
        
        $cliente_id = $conn->lastInsertId();
        $mensaje = "Cliente registrado con éxito";
    }

    $conn->commit();

    // Retornar cliente completo
    $stmt = $conn->prepare("SELECT * FROM clientes_facturacion WHERE id = :id");
    $stmt->bindParam(':id', $cliente_id, PDO::PARAM_INT);
    $stmt->execute();
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

    http_response_code(200);
    echo json_encode([
        "ok" => true,
        "mensaje" => $mensaje,
        "cliente" => $cliente
    ]);

} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "error" => "Error al registrar cliente: " . $e->getMessage()
    ]);
}
?>
