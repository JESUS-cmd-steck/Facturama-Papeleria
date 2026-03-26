<?php
session_start();
require 'config/conexion.php';

// Si no ha iniciado sesión, lo mandamos al login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$mensaje = '';
$mensaje_error = ''; // Nuevo: para avisar si no hay stock

// Lógica para añadir al carrito
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_carrito'])) {
    $id_prod = $_POST['id_prod'];
    $cantidad_nueva = (int)$_POST['cantidad'];

    // 1. Consultar cuántos hay en stock realmente
    $stmt_stock = $conn->prepare("SELECT stock, nombre FROM prod WHERE id_prod = :id");
    $stmt_stock->execute(['id' => $id_prod]);
    $producto_info = $stmt_stock->fetch(PDO::FETCH_ASSOC);

    // 2. Verificamos cuántos de este producto YA tiene el usuario en su carrito
    $check = $conn->prepare("SELECT id_carrito, cantidad FROM carrito WHERE fk_user = :user AND fk_prod = :prod");
    $check->execute(['user' => $user_id, 'prod' => $id_prod]);
    $item = $check->fetch(PDO::FETCH_ASSOC);

    // Calculamos el total que intentaría tener en el carrito
    $cantidad_total = $item ? $item['cantidad'] + $cantidad_nueva : $cantidad_nueva;

    // 3. Validamos: ¿Lo que quiere llevar supera el stock?
    if ($cantidad_total > $producto_info['stock']) {
        $mensaje_error = "¡Ups! Solo quedan " . $producto_info['stock'] . " unidades de " . $producto_info['nombre'] . ".";
    } else {
        // Si todo está bien, lo guardamos en la base de datos
        if ($item) {
            $update = $conn->prepare("UPDATE carrito SET cantidad = cantidad + :cant WHERE id_carrito = :id");
            $update->execute(['cant' => $cantidad_nueva, 'id' => $item['id_carrito']]);
        } else {
            $insert = $conn->prepare("INSERT INTO carrito (fk_user, fk_prod, cantidad) VALUES (:user, :prod, :cantidad)");
            $insert->execute(['user' => $user_id, 'prod' => $id_prod, 'cantidad' => $cantidad_nueva]);
        }
        $mensaje = "¡Producto añadido al carrito!";
    }
}

// Obtener todos los productos para mostrarlos
$stmt = $conn->query("SELECT * FROM prod");
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tienda - Punto y Papel</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <header class="navbar">
        <h1>Punto y Papel ✏️</h1>
        <nav>
            <span>Hola, <?php echo htmlspecialchars($_SESSION['user_nombre']); ?></span>
            
            <a href="mis_compras.php" class="btn-primario">📦 Mis Compras</a>
            
            <a href="carrito.php" class="btn-secundario">🛒 Ver Carrito</a>
            <a href="logout.php" class="btn-peligro">Salir</a>
        </nav>
    </header>

    <div class="contenedor-principal">
        <?php if(!empty($mensaje)) echo "<p class='mensaje exito'>$mensaje</p>"; ?>
        <?php if(!empty($mensaje_error)) echo "<p class='mensaje' style='background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;'>$mensaje_error</p>"; ?>
        
        <h2>Catálogo de Productos</h2>
        <div class="grid-productos">
            <?php foreach($productos as $p): ?>
                <div class="tarjeta-producto">
                    
    <img src="img/productos/<?php echo $p['id_prod']; ?>.jpg" 
         alt="<?php echo htmlspecialchars($p['nombre']); ?>" 
         class="img-producto">

    <h3><?php echo htmlspecialchars($p['nombre']); ?></h3>
                    <p class="precio">$<?php echo number_format($p['precio'], 2); ?> MXN</p>
                    <p class="stock">Disponibles: <?php echo $p['stock']; ?></p>
                    
                    <form action="index.php" method="POST" style="display: flex; gap: 10px; justify-content: center; margin-top: 15px;">
                        <input type="hidden" name="id_prod" value="<?php echo $p['id_prod']; ?>">
                        
                        <?php if($p['stock'] > 0): ?>
                            <input type="number" name="cantidad" value="1" min="1" max="<?php echo $p['stock']; ?>" style="width: 60px; margin: 0; text-align: center;">
                        <?php endif; ?>

                        <button type="submit" name="add_carrito" class="btn-primario" <?php if($p['stock'] <= 0) echo 'disabled style="background-color: #ccc;"'; ?>>
                            <?php echo $p['stock'] > 0 ? 'Añadir' : 'Agotado'; ?>
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <script src="js/carrito.js"></script>
</body>
</html>