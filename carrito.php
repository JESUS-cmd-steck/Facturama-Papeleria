<?php
session_start();
require 'config/conexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$items_carrito = [];
$total_carrito = 0;
$mensaje = '';

// Obtener items del carrito
try {
    $sql = "SELECT c.id_carrito, c.fk_prod, p.id_prod, p.nombre, p.precio, c.cantidad, (p.precio * c.cantidad) AS subtotal
            FROM carrito c
            INNER JOIN prod p ON c.fk_prod = p.id_prod
            WHERE c.fk_user = :user_id
            ORDER BY c.id_carrito DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute(['user_id' => $user_id]);
    $items_carrito = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calcular total
    foreach ($items_carrito as $item) {
        $total_carrito += $item['subtotal'];
    }
} catch (Exception $e) {
    $mensaje = "Error al cargar el carrito: " . $e->getMessage();
}

// Procesar eliminación de producto del carrito
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['eliminar'])) {
    $carrito_id = (int)$_POST['carrito_id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM carrito WHERE id_carrito = :id AND fk_user = :user_id");
        $stmt->execute(['id' => $carrito_id, 'user_id' => $user_id]);
        
        // Redirigir para recargar
        header("Location: carrito.php");
        exit;
    } catch (Exception $e) {
        $mensaje = "Error al eliminar producto: " . $e->getMessage();
    }
}

// Procesar actualización de cantidad
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_cantidad'])) {
    $carrito_id = (int)$_POST['carrito_id'];
    $nueva_cantidad = (int)$_POST['cantidad'];
    
    if ($nueva_cantidad > 0) {
        try {
            $stmt = $conn->prepare("UPDATE carrito SET cantidad = :cant WHERE id_carrito = :id AND fk_user = :user_id");
            $stmt->execute(['cant' => $nueva_cantidad, 'id' => $carrito_id, 'user_id' => $user_id]);
            
            // Redirigir para recargar
            header("Location: carrito.php");
            exit;
        } catch (Exception $e) {
            $mensaje = "Error al actualizar cantidad: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrito de Compras - Punto y Papel</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        .carrito-contenedor {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .carrito-vacio {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .tabla-carrito {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .tabla-carrito th {
            background-color: #f0f0f0;
            padding: 10px;
            text-align: left;
            border-bottom: 2px solid #ddd;
            font-weight: bold;
        }
        
        .tabla-carrito td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .tabla-carrito tr:hover {
            background-color: #f9f9f9;
        }
        
        .cantidad-input {
            width: 60px;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        
        .btn-eliminar {
            background-color: #f44336;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .btn-eliminar:hover {
            background-color: #da190b;
        }
        
        .btn-actualizar {
            background-color: #2196F3;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 12px;
            margin-left: 5px;
        }
        
        .btn-actualizar:hover {
            background-color: #0b7dda;
        }
        
        .totales {
            text-align: right;
            margin: 20px 0;
            font-size: 18px;
            font-weight: bold;
        }
        
        .botones-accion {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
        }
        
        .btn-comprar {
            background-color: #4CAF50;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
        }
        
        .btn-comprar:hover {
            background-color: #45a049;
        }
        
        .btn-continuar {
            background-color: #666;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 16px;
            display: inline-block;
        }
        
        .btn-continuar:hover {
            background-color: #555;
        }
        
        .mensaje-error {
            background-color: #fee;
            color: #c33;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #fcc;
        }
    </style>
</head>
<body>
    <div class="carrito-contenedor">
        <h1>🛒 Mi Carrito de Compras</h1>
        
        <?php if ($mensaje): ?>
            <div class="mensaje-error"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>
        
        <?php if (count($items_carrito) == 0): ?>
            <div class="carrito-vacio">
                <p>Tu carrito está vacío</p>
                <a href="index.php" class="btn-continuar">Continuar Comprando</a>
            </div>
        <?php else: ?>
            <table class="tabla-carrito">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Precio</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items_carrito as $item): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($item['nombre']); ?></strong>
                        </td>
                        <td>
                            $<?php echo number_format($item['precio'], 2); ?>
                        </td>
                        <td>
                            <form method="POST" style="display: inline-flex; gap: 5px;">
                                <input type="hidden" name="carrito_id" value="<?php echo $item['id_carrito']; ?>">
                                <input type="hidden" name="actualizar_cantidad" value="1">
                                <input type="number" name="cantidad" value="<?php echo $item['cantidad']; ?>" 
                                       min="1" max="999" class="cantidad-input">
                                <button type="submit" class="btn-actualizar">Actualizar</button>
                            </form>
                        </td>
                        <td>
                            $<?php echo number_format($item['subtotal'], 2); ?>
                        </td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="carrito_id" value="<?php echo $item['id_carrito']; ?>">
                                <button type="submit" name="eliminar" class="btn-eliminar" 
                                        onclick="return confirm('¿Está seguro de eliminar este producto?')">
                                    Eliminar
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div class="totales">
                Total: $<?php echo number_format($total_carrito, 2); ?>
            </div>
            
            <div class="botones-accion">
                <a href="index.php" class="btn-continuar">Continuar Comprando</a>
                <form method="POST" action="ticket.php" style="display: inline;">
                    <button type="submit" name="comprar" class="btn-comprar">
                        ✓ Confirmar Compra
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
