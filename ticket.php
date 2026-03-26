<?php
session_start();
require 'config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$mensaje = '';
$ticket_generado = false;
$detalles_ticket = [];
$total_venta = 0;
$id_venta = 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['comprar'])) {
    try {
        // Iniciamos la transacción (Todo o nada)
        $conn->beginTransaction();

        // 1. Obtener carrito
        $sql_carrito = "SELECT c.fk_prod, c.cantidad, p.precio, p.nombre, p.stock 
                        FROM carrito c 
                        INNER JOIN prod p ON c.fk_prod = p.id_prod 
                        WHERE c.fk_user = :user_id";
        $stmt_c = $conn->prepare($sql_carrito);
        $stmt_c->execute(['user_id' => $user_id]);
        $items = $stmt_c->fetchAll(PDO::FETCH_ASSOC);

        if (count($items) == 0) {
            throw new Exception("El carrito está vacío.");
        }

        // 2. Calcular total y verificar que haya stock suficiente
        foreach ($items as $item) {
            if ($item['cantidad'] > $item['stock']) {
                throw new Exception("No hay suficiente stock para: " . $item['nombre']);
            }
            $total_venta += ($item['precio'] * $item['cantidad']);
        }

        // 3. Insertar en la tabla 'venta' (El ticket general)
        $sql_venta = "INSERT INTO venta (fk_user, total) VALUES (:user_id, :total)";
        $stmt_v = $conn->prepare($sql_venta);
        $stmt_v->execute(['user_id' => $user_id, 'total' => $total_venta]);
        $id_venta = $conn->lastInsertId(); // Obtenemos el número de ticket generado

        // 4. Insertar en 'd_venta' (detalles) y actualizar el 'stock' de 'prod'
        $stmt_dv = $conn->prepare("INSERT INTO d_venta (fk_venta, fk_prod, cantidad, precio_unitario) VALUES (:venta, :prod, :cant, :precio)");
        $stmt_s = $conn->prepare("UPDATE prod SET stock = stock - :cant WHERE id_prod = :prod");

        foreach ($items as $item) {
            // Guardar detalle
            $stmt_dv->execute([
                'venta' => $id_venta, 'prod' => $item['fk_prod'], 
                'cant' => $item['cantidad'], 'precio' => $item['precio']
            ]);
            // Restar stock
            $stmt_s->execute(['cant' => $item['cantidad'], 'prod' => $item['fk_prod']]);
            
            // Guardamos la info para imprimir el ticket en pantalla
            $item['subtotal'] = $item['cantidad'] * $item['precio'];
            $detalles_ticket[] = $item;
        }

        // 5. Vaciar el carrito de este usuario
        $stmt_vaciar = $conn->prepare("DELETE FROM carrito WHERE fk_user = :user_id");
        $stmt_vaciar->execute(['user_id' => $user_id]);

        // Si todo salió bien, confirmamos los cambios en la BD
        $conn->commit();
        $ticket_generado = true;

    } catch (Exception $e) {
        $conn->rollBack(); // Si hubo error, deshacemos todo
        $mensaje = "Error al procesar la compra: " . $e->getMessage();
    }
} else {
    // Si intentan entrar a ticket.php escribiéndolo en la URL sin comprar
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket de Compra - Punto y Papel</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor-principal" style="max-width: 600px;">
        <?php if($ticket_generado): ?>
            <div class="ticket-impreso">
                <h2 style="text-align: center;">🛒 Punto y Papel</h2>
                <p style="text-align: center;">Ticket #<?php echo str_pad($id_venta, 5, "0", STR_PAD_LEFT); ?></p>
                <p><strong>Cliente:</strong> <?php echo htmlspecialchars($_SESSION['user_nombre']); ?></p>
                <p><strong>Fecha:</strong> <?php echo date("d/m/Y H:i"); ?></p>
                <hr>
                <table style="width: 100%; text-align: left;">
                    <tr>
                        <th>Cant</th>
                        <th>Concepto</th>
                        <th>Importe</th>
                    </tr>
                    <?php foreach($detalles_ticket as $dt): ?>
                    <tr>
                        <td><?php echo $dt['cantidad']; ?></td>
                        <td><?php echo htmlspecialchars($dt['nombre']); ?></td>
                        <td>$<?php echo number_format($dt['subtotal'], 2); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <hr>
                <h3 style="text-align: right;">Total: $<?php echo number_format($total_venta, 2); ?></h3>
                <p style="text-align: center; margin-top: 30px;">¡Gracias por tu compra!</p>
            </div>
            <div style="text-align: center; margin-top: 20px; gap: 10px; display: flex; justify-content: center;">
                <button id="btn-generar-fact" class="btn-factura" 
                        data-venta-id="<?php echo $id_venta; ?>"
                        data-cliente-nombre="<?php echo htmlspecialchars($_SESSION['user_nombre']); ?>"
                        onclick="abrirModalFactura()">
                    📄 Generar Factura
                </button>
                <a href="index.php" class="btn-primario">Volver al Catálogo</a>
            </div>
        <?php else: ?>
            <p class="mensaje"><?php echo $mensaje; ?></p>
            <a href="carrito.php" class="btn-secundario">Volver al carrito</a>
        <?php endif; ?>
    </div>
    
    <!-- Inclusión del Modal de Facturación -->
    <?php include 'vistas/factura_modal.php'; ?>
    
    <style>
        .btn-factura {
            background-color: #2196F3;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-factura:hover {
            background-color: #1976D2;
        }
        
        .btn-primario {
            display: inline-block;
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        
        .btn-primario:hover {
            background-color: #45a049;
        }
        
        .btn-secundario {
            display: inline-block;
            padding: 10px 20px;
            background-color: #f0f0f0;
            color: #333;
            text-decoration: none;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
    </style>
</body>
</html>