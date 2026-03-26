<?php
/**
 * TEST DE FACTURACIÓN
 * Accede a: http://localhost/xampp/htdocs/papeleria/test_facturacion.php
 */

session_start();
require 'config/conexion.php';

// Simular usuario logeado (para prueba)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Usuario de prueba
    $_SESSION['user_nombre'] = 'Cliente Test';
}

$resultado = [];

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test de Facturación</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .card {
            background: white;
            padding: 20px;
            margin: 10px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            border: 1px solid #f5c6cb;
        }
        .info {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
            border: 1px solid #bee5eb;
        }
        h1 { color: #333; }
        h2 { color: #666; margin-top: 20px; }
        code {
            background-color: #f4f4f4;
            padding: 2px 5px;
            border-radius: 3px;
            font-family: monospace;
        }
        .test-btn {
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 5px;
        }
        .test-btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>🧪 TEST DE FACTURACIÓN - PAPELERÍA</h1>
        <p>Este script verifica que todo esté configurado correctamente para la facturación.</p>
    </div>

    <!-- TEST 1: Conexión a BD -->
    <div class="card">
        <h2>1️⃣ Conexión a Base de Datos</h2>
        <?php
        try {
            $test = $conn->query("SELECT 1");
            echo '<div class="success">✅ Conexión OK</div>';
            echo '<p>Base de datos: <code>' . htmlspecialchars($_ENV['DB_NAME'] ?? 'papeleria') . '</code></p>';
        } catch (Exception $e) {
            echo '<div class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
    </div>

    <!-- TEST 2: Tablas -->
    <div class="card">
        <h2>2️⃣ Tablas Necesarias</h2>
        <?php
        $tablas_requeridas = ['venta', 'carrito', 'prod', 'd_venta'];
        
        foreach ($tablas_requeridas as $tabla) {
            try {
                $stmt = $conn->query("SHOW TABLES LIKE '$tabla'");
                if ($stmt->rowCount() > 0) {
                    echo '<div class="success">✅ Tabla <code>' . $tabla . '</code> existe</div>';
                } else {
                    echo '<div class="error">❌ Tabla <code>' . $tabla . '</code> NO EXISTE</div>';
                }
            } catch (Exception $e) {
                echo '<div class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
        ?>
    </div>

    <!-- TEST 3: Tabla clientes_facturacion -->
    <div class="card">
        <h2>3️⃣ Tabla de Clientes Facturación</h2>
        <?php
        try {
            $stmt = $conn->query("SHOW TABLES LIKE 'clientes_facturacion'");
            if ($stmt->rowCount() > 0) {
                echo '<div class="success">✅ Tabla <code>clientes_facturacion</code> existe</div>';
                
                // Contar registros
                $count = $conn->query("SELECT COUNT(*) as total FROM clientes_facturacion")->fetch(PDO::FETCH_ASSOC);
                echo '<p>Registros guardados: <strong>' . $count['total'] . '</strong></p>';
            } else {
                echo '<div class="error">❌ Tabla <code>clientes_facturacion</code> NO EXISTE</div>';
                echo '<p>Instrucciones:</p>';
                echo '<ol>';
                echo '<li>Abre phpMyAdmin: <strong>http://localhost/phpmyadmin</strong></li>';
                echo '<li>Selecciona base de datos: <strong>papeleria</strong></li>';
                echo '<li>Ve a SQL y copia el contenido de <strong>migrations_facturama.sql</strong></li>';
                echo '<li>Ejecuta</li>';
                echo '</ol>';
            }
        } catch (Exception $e) {
            echo '<div class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
        ?>
    </div>

    <!-- TEST 4: Configuración Facturama -->
    <div class="card">
        <h2>4️⃣ Configuración de Facturama</h2>
        <?php
        require_once 'config/facturama.php';
        
        $api_user = FacturamaCfg::getUser();
        $api_pass = FacturamaCfg::getPass();
        $rfc = FacturamaCfg::getRFC();
        $cp = FacturamaCfg::getCP();
        
        echo '<p><strong>Usuario API:</strong> ' . htmlspecialchars($api_user) . '</p>';
        echo '<p><strong>RFC Empresa:</strong> ' . htmlspecialchars($rfc) . '</p>';
        echo '<p><strong>CP Expedición:</strong> ' . htmlspecialchars($cp) . '</p>';
        
        // Validar
        if ($api_user === 'tu_usuario_facturama@email.com') {
            echo '<div class="error">⚠️ El usuario API sigue siendo el valor por defecto</div>';
            echo '<p>👉 Edita <code>config/facturama.php</code> y reemplaza con tus credenciales reales</p>';
        } else {
            echo '<div class="success">✅ API User configurado</div>';
        }
        
        if ($rfc === 'ABC123456789DEF') {
            echo '<div class="error">⚠️ El RFC sigue siendo el valor por defecto</div>';
            echo '<p>👉 Edita <code>config/facturama.php</code> y reemplaza con tu RFC real</p>';
        } else {
            echo '<div class="success">✅ RFC configurado</div>';
        }
        ?>
    </div>

    <!-- TEST 5: Archivos -->
    <div class="card">
        <h2>5️⃣ Archivos Necesarios</h2>
        <?php
        $archivos_requeridos = [
            'vistas/factura_modal.php' => 'Modal de facturación',
            'api/facturacion/registrar_cliente.php' => 'API registrar cliente',
            'api/facturacion/generar_factura.php' => 'API generar factura',
            'config/facturama.php' => 'Configuración',
            'carrito.php' => 'Carrito de compras',
            'ticket.php' => 'Ticket de compra'
        ];
        
        foreach ($archivos_requeridos as $archivo => $desc) {
            $ruta = __DIR__ . '/' . $archivo;
            if (file_exists($ruta)) {
                echo '<div class="success">✅ ' . $desc . ' (<code>' . $archivo . '</code>)</div>';
            } else {
                echo '<div class="error">❌ ' . $desc . ' (<code>' . $archivo . '</code>) NO EXISTE</div>';
            }
        }
        ?>
    </div>

    <!-- TEST 6: Botón de Prueba -->
    <div class="card">
        <h2>6️⃣ Prueba Manual del Flujo</h2>
        <div class="info">
            Para ver el botón de facturación, sigue estos pasos:
        </div>
        <ol>
            <li>Abre <strong>http://localhost/xampp/htdocs/papeleria</strong></li>
            <li>Haz clic en <strong>"Agregar al Carrito"</strong> en un producto</li>
            <li>Haz clic en <strong>"Ver Carrito"</strong> (arriba a la derecha)</li>
            <li>Haz clic en <strong>"✓ Confirmar Compra"</strong></li>
            <li>✨ ¡Deberías ver el botón <strong>"📄 Generar Factura"</strong>!</li>
        </ol>
        
        <form action="index.php" method="GET" style="margin-top: 20px;">
            <button type="submit" class="test-btn">Ir a Index.php</button>
        </form>
    </div>

    <!-- TEST 7: JavaScript -->
    <div class="card">
        <h2>7️⃣ Script de Facturación</h2>
        <p>El modal de facturación se carga automáticamente en <code>ticket.php</code></p>
        <p>Las funciones JavaScript disponibles:</p>
        <ul>
            <li><code>abrirModalFactura()</code> - Abre el modal</li>
            <li><code>cerrarModalFactura()</code> - Cierra el modal</li>
            <li><code>enviarFormularioFactura(event)</code> - Envía el formulario</li>
        </ul>
    </div>

    <div class="card">
        <h2>📋 RESUMEN</h2>
        <div class="info">
            ✓ Si todo está <strong>VERDE</strong>, tu instalación es correcta.<br>
            ⚠️ Si hay <strong style="color: #856404;">AMARILLO</strong>, edita los archivos indicados.<br>
            ❌ Si hay <strong style="color: #721c24;">ROJO</strong>, ejecuta las migraciones SQL.
        </div>
    </div>

</body>
</html>
