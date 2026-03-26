<?php
session_start();
require 'config/conexion.php';

// Si no está logueado, pa' fuera
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$mensaje = '';
$mensaje_error = '';

// --- LA MAGIA DE CANCELAR ---
// Si el usuario presionó el botón de "Cancelar Venta"
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cancelar_venta'])) {
    $id_venta_a_cancelar = $_POST['id_venta'];

    try {
        // ¡Aquí llamamos a tu Procedimiento Almacenado!
        $stmt_cancelar = $conn->prepare("CALL sp_cancelar_venta(:id)");
        $stmt_cancelar->execute(['id' => $id_venta_a_cancelar]);
        
        $mensaje = "¡Ticket #$id_venta_a_cancelar cancelado! El dinero ha sido devuelto y los productos regresaron al inventario.";
    } catch (PDOException $e) {
        // Si el procedimiento lanza un error (ej. ya estaba cancelada), lo atrapamos aquí
        $mensaje_error = "No se pudo cancelar: " . $e->getMessage();
    }
}

// --- OBTENER EL HISTORIAL DE COMPRAS DEL USUARIO ---
$stmt_compras = $conn->prepare("SELECT * FROM venta WHERE fk_user = :user ORDER BY fecha DESC");
$stmt_compras->execute(['user' => $user_id]);
$compras = $stmt_compras->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Compras - Punto y Papel</title>
    <link rel="stylesheet" href="css/estilos.css">
    <style>
        /* Unos estilos rápidos para la tabla de compras */
        .tabla-compras { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .tabla-compras th, .tabla-compras td { border: 1px solid #ddd; padding: 12px; text-align: center; }
        .tabla-compras th { background-color: #f4f4f4; }
        .badge-completada { background-color: #28a745; color: white; padding: 5px 10px; border-radius: 15px; font-size: 14px; }
        .badge-cancelada { background-color: #dc3545; color: white; padding: 5px 10px; border-radius: 15px; font-size: 14px; }
    </style>
</head>
<body>
    <header class="navbar">
        <h1>Punto y Papel ✏️</h1>
        <nav>
            <a href="index.php" class="btn-secundario">🏠 Volver a la Tienda</a>
            <a href="logout.php" class="btn-peligro">Salir</a>
        </nav>
    </header>

    <div class="contenedor-principal">
        <h2>Mi Historial de Compras</h2>
        
        <?php if(!empty($mensaje)) echo "<p class='mensaje exito'>$mensaje</p>"; ?>
        <?php if(!empty($mensaje_error)) echo "<p class='mensaje' style='background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;'>$mensaje_error</p>"; ?>

        <?php if (count($compras) > 0): ?>
            <table class="tabla-compras">
                <thead>
                    <tr>
                        <th>Folio (Ticket)</th>
                        <th>Fecha</th>
                        <th>Total Pagado</th>
                        <th>Estatus</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($compras as $ticket): ?>
                        <tr>
                            <td>#<?php echo $ticket['id_venta']; ?></td>
                            <td><?php echo $ticket['fecha']; ?></td>
                            <td>$<?php echo number_format($ticket['total'], 2); ?> MXN</td>
                            <td>
                                <?php if ($ticket['estatus'] == 'CANCELADA'): ?>
                                    <span class="badge-cancelada">Cancelada</span>
                                <?php else: ?>
                                    <span class="badge-completada">Completada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($ticket['estatus'] != 'CANCELADA'): ?>
                                    <form action="mis_compras.php" method="POST" onsubmit="return confirm('¿Estás seguro de cancelar esta compra?');">
                                        <input type="hidden" name="id_venta" value="<?php echo $ticket['id_venta']; ?>">
                                        <button type="submit" name="cancelar_venta" class="btn-peligro">Cancelar Compra</button>
                                    </form>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aún no has realizado ninguna compra.</p>
        <?php endif; ?>
    </div>
</body>
</html>