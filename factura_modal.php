<?php
/**
 * Modal para captura de datos fiscales y generación de factura
 * Se incluye en ticket.php
 */
?>

<!-- Modal Facturación -->
<div id="modal-facturacion" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Generar Factura Electrónica</h2>
            <button type="button" class="close-btn" onclick="cerrarModalFactura()">✕</button>
        </div>

        <div class="modal-body">
            <form id="form-factura" onsubmit="enviarFormularioFactura(event)">
                
                <div class="seccion-formulario">
                    <h3>Datos Fiscales</h3>
                    <p class="texto-ayuda">Completa tus datos fiscales para generar la factura electrónica.</p>

                    <div class="grupo-campos">
                        <label for="fact-rfc">RFC *</label>
                        <input type="text" id="fact-rfc" name="rfc" placeholder="ABC123456789DEF" 
                               maxlength="13" required pattern="[A-ZÑ&]{3,4}\d{6}[A-Z0-9]{3}" 
                               title="RFC inválido">
                        <small>13 caracteres, ejemplo: ABC123456789DEF</small>
                    </div>

                    <div class="grupo-campos">
                        <label for="fact-razon">Razón Social *</label>
                        <input type="text" id="fact-razon" name="razon_social" 
                               placeholder="Mi Empresa SA de CV" required>
                    </div>

                    <div class="grupo-campos">
                        <label for="fact-correo">Correo *</label>
                        <input type="email" id="fact-correo" name="correo" 
                               placeholder="contacto@empresa.com" required>
                    </div>

                    <div class="grupo-campos">
                        <label for="fact-telefono">Teléfono</label>
                        <input type="tel" id="fact-telefono" name="telefono" 
                               placeholder="5551234567">
                    </div>

                    <div class="grupo-campos">
                        <label for="fact-regimen">Régimen Fiscal *</label>
                        <select id="fact-regimen" name="regimen" required>
                            <option value="">Selecciona un régimen</option>
                            <option value="601" selected>Régimen General</option>
                            <option value="602">Persona Física Profesional</option>
                            <option value="603">Persona Física con Actividades Empresariales</option>
                            <option value="610">Residentes en el Extranjero</option>
                            <option value="620">Régimen de Incorporación Fiscal</option>
                            <option value="630">Actividades Agrícolas Ganadería Pesca Silvicultura</option>
                        </select>
                    </div>

                    <div class="grupo-campos">
                        <label for="fact-uso">Uso del CFDI *</label>
                        <select id="fact-uso" name="uso_cfdi" required>
                            <option value="">Selecciona una opción</option>
                            <option value="G01" selected>Adquisición de bienes/servicios</option>
                            <option value="G02">Devoluciones, descuentos, bonificaciones</option>
                            <option value="G03">Gastos en general</option>
                            <option value="I01">Construcciones</option>
                            <option value="I02">Mobiliario y equipo</option>
                            <option value="I03">Equipo de transporte</option>
                            <option value="I04">Equipo de cómputo</option>
                            <option value="I05">Dados, troqueles y moldes</option>
                            <option value="I06">Activos diferidos</option>
                            <option value="I07">Bienes inmuebles</option>
                            <option value="I08">Activos circulantes</option>
                            <option value="D01">Honorarios</option>
                            <option value="D02">Independientes</option>
                            <option value="D03">Dependientes</option>
                            <option value="D04">Pagos</option>
                            <option value="D05">Créditos fiscales</option>
                            <option value="D06">Estimaciones</option>
                            <option value="D07">Devoluciones</option>
                            <option value="D08">Extracción de petróleo</option>
                            <option value="D09">Patrimonial</option>
                            <option value="D10">Otros ingresos</option>
                            <option value="P01">Por definir</option>
                        </select>
                    </div>
                </div>

                <div id="mensaje-error" class="mensaje-error" style="display: none;"></div>
                <div id="mensaje-exito" class="mensaje-exito" style="display: none;"></div>

                <div class="modal-footer">
                    <button type="button" class="btn-secundario" onclick="cerrarModalFactura()">Cancelar</button>
                    <button type="submit" class="btn-primario" id="btn-generar-fact">
                        Generar Factura
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- Estilos para el Modal -->
<style>
    .modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        display: flex;
        justify-content: center;
        align-items: center;
        z-index: 1000;
    }

    .modal-content {
        background: white;
        border-radius: 8px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
    }

    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
        border-bottom: 1px solid #e0e0e0;
    }

    .modal-header h2 {
        margin: 0;
        font-size: 20px;
        color: #333;
    }

    .close-btn {
        background: none;
        border: none;
        font-size: 28px;
        cursor: pointer;
        color: #666;
    }

    .close-btn:hover {
        color: #000;
    }

    .modal-body {
        padding: 20px;
    }

    .modal-footer {
        display: flex;
        gap: 10px;
        padding: 20px;
        border-top: 1px solid #e0e0e0;
        justify-content: flex-end;
    }

    .seccion-formulario {
        margin-bottom: 20px;
    }

    .seccion-formulario h3 {
        font-size: 16px;
        margin: 0 0 10px 0;
        color: #333;
    }

    .texto-ayuda {
        color: #666;
        font-size: 14px;
        margin: 0 0 15px 0;
    }

    .grupo-campos {
        display: flex;
        flex-direction: column;
        margin-bottom: 15px;
    }

    .grupo-campos label {
        font-weight: 600;
        margin-bottom: 5px;
        color: #333;
        font-size: 14px;
    }

    .grupo-campos input,
    .grupo-campos select {
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        font-family: inherit;
    }

    .grupo-campos input:focus,
    .grupo-campos select:focus {
        outline: none;
        border-color: #4CAF50;
        box-shadow: 0 0 5px rgba(76, 175, 80, 0.3);
    }

    .grupo-campos small {
        color: #999;
        font-size: 12px;
        margin-top: 3px;
    }

    .mensaje-error {
        background-color: #fee;
        color: #c33;
        padding: 12px;
        border-radius: 4px;
        margin-bottom: 15px;
        border: 1px solid #fcc;
    }

    .mensaje-exito {
        background-color: #efe;
        color: #3c3;
        padding: 12px;
        border-radius: 4px;
        margin-bottom: 15px;
        border: 1px solid #cfc;
    }

    .btn-primario,
    .btn-secundario {
        padding: 10px 20px;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-primario {
        background-color: #4CAF50;
        color: white;
    }

    .btn-primario:hover:not(:disabled) {
        background-color: #45a049;
    }

    .btn-primario:disabled {
        background-color: #ccc;
        cursor: not-allowed;
    }

    .btn-secundario {
        background-color: #f0f0f0;
        color: #333;
    }

    .btn-secundario:hover {
        background-color: #e0e0e0;
    }
</style>

<!-- Script para el Modal -->
<script>
    function abrirModalFactura() {
        document.getElementById('modal-facturacion').style.display = 'flex';
        document.body.style.overflow = 'hidden'; // Prevenir scroll
    }

    function cerrarModalFactura() {
        document.getElementById('modal-facturacion').style.display = 'none';
        document.body.style.overflow = 'auto';
        document.getElementById('form-factura').reset();
        document.getElementById('mensaje-error').style.display = 'none';
        document.getElementById('mensaje-exito').style.display = 'none';
    }

    // Cerrar modal al hacer clic fuera
    document.getElementById('modal-facturacion').addEventListener('click', function(e) {
        if (e.target === this) {
            cerrarModalFactura();
        }
    });

    async function enviarFormularioFactura(event) {
        event.preventDefault();

        const btnGenerar = document.getElementById('btn-generar-fact');
        const msgError = document.getElementById('mensaje-error');
        const msgExito = document.getElementById('mensaje-exito');
        
        // Limpiar mensajes previos
        msgError.style.display = 'none';
        msgExito.style.display = 'none';

        // Crear FormData del formulario
        const formData = new FormData(document.getElementById('form-factura'));
        const datos = Object.fromEntries(formData);

        // Obtener datos de la venta (se pasan como atributos del botón)
        const ventaId = document.getElementById('btn-generar-fact').getAttribute('data-venta-id');
        const clienteNombre = document.getElementById('btn-generar-fact').getAttribute('data-cliente-nombre');

        btnGenerar.disabled = true;
        btnGenerar.textContent = 'Generando...';

        try {
            // Paso 1: Registrar cliente
            const respCliente = await fetch('../api/facturacion/registrar_cliente.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            if (!respCliente.ok) {
                const error = await respCliente.json();
                throw new Error(error.error || 'Error al registrar cliente');
            }

            const dataCliente = await respCliente.json();
            
            if (!dataCliente.ok) {
                throw new Error(dataCliente.error);
            }

            const clienteId = dataCliente.cliente.id;

            // Paso 2: Generar factura
            const respFactura = await fetch('../api/facturacion/generar_factura.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    venta_id: ventaId,
                    cliente_id: clienteId
                })
            });

            if (!respFactura.ok) {
                const error = await respFactura.json();
                throw new Error(error.error || 'Error al generar factura');
            }

            const dataFactura = await respFactura.json();
            
            if (!dataFactura.ok) {
                throw new Error(dataFactura.error);
            }

            // Éxito
            msgExito.innerHTML = '✓ ¡Factura generada exitosamente! La encontrarás en tu correo electrónico.';
            msgExito.style.display = 'block';

            // Cerrar modal después de 2 segundos
            setTimeout(() => {
                cerrarModalFactura();
            }, 2000);

        } catch (error) {
            console.error('Error:', error);
            msgError.innerHTML = '⚠ ' + error.message;
            msgError.style.display = 'block';
        } finally {
            btnGenerar.disabled = false;
            btnGenerar.textContent = 'Generar Factura';
        }
    }
</script>
