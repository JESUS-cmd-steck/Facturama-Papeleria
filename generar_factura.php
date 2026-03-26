<?php
/**
 * API: Generar Factura en Facturama
 * 
 * POST /api/facturacion/generar_factura.php
 * 
 * Body JSON:
 * {
 *   "venta_id": 123,
 *   "cliente_id": 456
 * }
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/conexion.php';
require_once '../config/facturama.php';

function call_facturama_api($endpoint, $data = null) {
    $url = FacturamaCfg::getBaseUrl() . $endpoint;
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $data ? 'POST' : 'GET',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: ' . FacturamaCfg::getAuthHeader()
        ],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30,
    ]);
    
    if ($data) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($error) {
        throw new Exception("Error cURL: $error");
    }

    $result = json_decode($response, true);
    
    if ($httpCode >= 400) {
        throw new Exception("Error Facturama ($httpCode): " . ($result['message'] ?? $response));
    }

    return $result;
}

try {
    // Validar método POST
    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        http_response_code(405);
        echo json_encode(["ok" => false, "error" => "Método no permitido"]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode(["ok" => false, "error" => "Datos JSON inválidos"]);
        exit;
    }

    $venta_id = (int)($input['venta_id'] ?? 0);
    $cliente_id = (int)($input['cliente_id'] ?? 0);

    if ($venta_id <= 0 || $cliente_id <= 0) {
        http_response_code(422);
        echo json_encode(["ok" => false, "error" => "venta_id y cliente_id son requeridos"]);
        exit;
    }

    $conn->beginTransaction();

    // Obtener datos de la venta
    $stmt = $conn->prepare("
        SELECT v.id_venta, v.total, v.fecha, u.nombre AS cliente_nombre, u.email
        FROM venta v
        JOIN usuario u ON v.fk_user = u.id_user
        WHERE v.id_venta = :venta_id
        LIMIT 1
    ");
    $stmt->bindParam(':venta_id', $venta_id, PDO::PARAM_INT);
    $stmt->execute();
    $venta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$venta) {
        $conn->rollBack();
        http_response_code(404);
        echo json_encode(["ok" => false, "error" => "Venta no encontrada"]);
        exit;
    }

    // Obtener datos del cliente (datos fiscales)
    $stmt = $conn->prepare("
        SELECT * FROM clientes_facturacion WHERE id = :cliente_id LIMIT 1
    ");
    $stmt->bindParam(':cliente_id', $cliente_id, PDO::PARAM_INT);
    $stmt->execute();
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$cliente) {
        $conn->rollBack();
        http_response_code(404);
        echo json_encode(["ok" => false, "error" => "Cliente no encontrado"]);
        exit;
    }

    // Obtener detalles de la venta
    $stmt = $conn->prepare("
        SELECT dv.fk_prod, p.nombre, dv.cantidad, dv.precio_unitario, (dv.cantidad * dv.precio_unitario) AS subtotal
        FROM d_venta dv
        JOIN prod p ON dv.fk_prod = p.id_prod
        WHERE dv.fk_venta = :venta_id
    ");
    $stmt->bindParam(':venta_id', $venta_id, PDO::PARAM_INT);
    $stmt->execute();
    $detalles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($detalles)) {
        $conn->rollBack();
        http_response_code(404);
        echo json_encode(["ok" => false, "error" => "No hay detalles de venta"]);
        exit;
    }

    // ========== CONSTRUIR FACTURA PARA FACTURAMA ==========
    
    // Conceptos/líneas de la factura
    $conceptos = [];
    foreach ($detalles as $detalle) {
        $conceptos[] = [
            'description' => $detalle['nombre'],
            'quantity' => (float)$detalle['cantidad'],
            'unitPrice' => (float)$detalle['precio_unitario'],
            'total' => (float)($detalle['cantidad'] * $detalle['precio_unitario']),
            'unit' => 'PZA', // Pieza (ajusta según tus productos)
            'taxRate' => 0.16, // IVA 16%
        ];
    }

    // Payload para Facturama
    $factura_payload = [
        'issuer' => [
            'rfc' => FacturamaCfg::getRFC(),
            'name' => 'Papelería', // Nombre de tu empresa - ACTUALIZA
            'expeditionPlace' => FacturamaCfg::getCP(),
        ],
        'receiver' => [
            'rfc' => $cliente['rfc'],
            'name' => $cliente['razon_social'],
            'email' => $cliente['correo'],
        ],
        'concepts' => $conceptos,
        'paymentForm' => '01', // Efectivo
        'paymentMethod' => 'PUE', // Pago en una exhibición
        'cfdiUse' => $cliente['uso_cfdi'] ?? 'G01',
    ];

    // Llamar API de Facturama para crear la factura
    $respuesta_facturama = call_facturama_api('/v4/cfdi', $factura_payload);

    // Guardar referencia de factura en BD (si quieres rastrearla)
    if (isset($respuesta_facturama['id'])) {
        $stmt = $conn->prepare("
            UPDATE venta SET factura_id = :factura_id, facturado_en = NOW() 
            WHERE id_venta = :venta_id
        ");
        $stmt->bindParam(':factura_id', $respuesta_facturama['id']);
        $stmt->bindParam(':venta_id', $venta_id, PDO::PARAM_INT);
        $stmt->execute();
    }

    $conn->commit();

    http_response_code(200);
    echo json_encode([
        "ok" => true,
        "mensaje" => "Factura generada exitosamente",
        "factura" => $respuesta_facturama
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
?>
