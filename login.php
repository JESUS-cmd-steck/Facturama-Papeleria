<?php
session_start();
require 'config/conexion.php';
$mensaje = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT id_user, nombre, password FROM users WHERE email = :email";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificamos si el usuario existe y si la contraseña coincide
    if ($user && password_verify($password, $user['password'])) {
        // Iniciamos sesión guardando el ID y nombre del usuario
        $_SESSION['user_id'] = $user['id_user'];
        $_SESSION['user_nombre'] = $user['nombre'];
        header("Location: index.php"); // Redirigimos a la tienda
        exit;
    } else {
        $mensaje = "Correo o contraseña incorrectos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar Sesión - Punto y Papel</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor-auth">
        <h2>Bienvenido a Punto y Papel</h2>
        <?php if(!empty($mensaje)) echo "<p class='mensaje'>$mensaje</p>"; ?>
        <form action="login.php" method="POST">
            <input type="email" name="email" placeholder="Tu Correo" required>
            <input type="password" name="password" placeholder="Tu Contraseña" required>
            <button type="submit" class="btn-primario">Entrar</button>
        </form>
        <p style="text-align: center; margin-top: 15px;">¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a></p>
    </div>
</body>
</html>