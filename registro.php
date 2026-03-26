<?php
require 'config/conexion.php';
$mensaje = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nombre = $_POST['nombre'];
    $email = $_POST['email'];
    // Encriptamos la contraseña por seguridad
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $sql = "INSERT INTO users (nombre, email, password) VALUES (:nombre, :email, :password)";
    $stmt = $conn->prepare($sql);
    
    if ($stmt->execute(['nombre' => $nombre, 'email' => $email, 'password' => $password])) {
        $mensaje = "Usuario creado exitosamente. <a href='login.php'>Inicia sesión aquí</a>";
    } else {
        $mensaje = "Ocurrió un error.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - Punto y Papel</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <div class="contenedor-auth">
        <h2>Únete a Punto y Papel</h2>
        <?php if(!empty($mensaje)) echo "<p class='mensaje'>$mensaje</p>"; ?>
        <form action="registro.php" method="POST">
            <input type="text" name="nombre" placeholder="Tu Nombre Completo" required>
            <input type="email" name="email" placeholder="Tu Correo" required>
            <input type="password" name="password" placeholder="Tu Contraseña" required>
            <button type="submit" class="btn-primario">Registrarse</button>
        </form>
    </div>
</body>
</html>                            