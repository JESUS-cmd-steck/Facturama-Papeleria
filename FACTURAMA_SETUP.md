# Integración de Facturama en Papelería

## 📋 ¿QUÉ SE HA AGREGADO?

Se ha integrado el sistema de facturación electrónica **Facturama** a tu aplicación de papelería. Ahora los clientes pueden generar facturas electrónicas (CFDI) directamente después de completar su compra.

---

## 🔧 PASOS DE INSTALACIÓN

### PASO 1: Actualizar la Base de Datos

Ejecuta el script SQL en tu base de datos `papeleria`:

1. Abre **phpMyAdmin** (http://localhost/phpmyadmin)
2. Selecciona la base de datos **papeleria**
3. Ve a la pestaña **SQL**
4. Copia y pega el contenido del archivo `migrations_facturama.sql`
5. Haz clic en **Enviar/Execute**

El script creará:
- Tabla `clientes_facturacion` (para guardar datos fiscales)
- Columnas adicionales en `venta` (para rastrear facturas)

---

### PASO 2: Configurar Credenciales de Facturama

Abre el archivo: `config/facturama.php`

```php
class FacturamaCfg {
    // 👇 CAMBIA ESTOS VALORES CON TUS DATOS REALES
    
    const API_USER = 'tu_usuario_facturama@email.com';  // Tu usuario de Facturama
    const API_PASS = 'tu_contraseña_api';               // Tu contraseña de Facturama
    const RFC_EMPRESA = 'ABC123456789DEF';              // RFC de tu empresa (13 caracteres)
    const CP_EXPEDICION = '34217';                      // CP donde expides (adapta al tuyo)
}
```

**¿Dónde obtengo estas credenciales?**

1. Crea una cuenta en [Facturama.mx](https://www.facturama.mx)
2. En tu panel: **Configuración → API**
3. Copia tu **usuario** y **contraseña** de API
4. Obtén tu **RFC** de tus datos fiscales
5. Reemplaza en el archivo `config/facturama.php`

---

## 🎯 CÓMO USAR

### Para el Cliente:

1. El cliente completa su compra normalmente en el carrito
2. Hace clic en **"Comprar"** 
3. Se genera el ticket de compra
4. **VE NUEVO:** Aparece un botón **"📄 Generar Factura"**
5. El cliente hace clic en el botón
6. Se abre un **formulario modal** pidiendo datos fiscales:
   - RFC (13 caracteres)
   - Razón Social
   - Correo
   - Teléfono (opcional)
   - Régimen Fiscal
   - Uso CFDI

7. El cliente completa el formulario y hace clic en **"Generar Factura"**
8. La factura se genera automáticamente en Facturama
9. Un email se envía al cliente con la factura en PDF

---

## 📁 ESTRUCTURA DE ARCHIVOS AGREGADA

```
papeleria/
├── api/
│   └── facturacion/
│       ├── registrar_cliente.php        # API para registrar datos fiscales
│       └── generar_factura.php          # API para generar factura en Facturama
├── config/
│   └── facturama.php                    # ⭐ CONFIGURACIÓN (EDITA ESTO)
├── vistas/
│   └── factura_modal.php                # Modal + formulario de facturación
├── ticket.php                           # ✏️ MODIFICADO (ahora con botón facturaración)
└── migrations_facturama.sql             # Script SQL para BD
```

---

## 🔐 SEGURIDAD - IMPORTANTE

**NUNCA** compartas tu `config/facturama.php` con tus credenciales reales en:
- Repositorios Git públicos
- Archivos compartidos
- Email

**RECOMENDACIÓN:** En producción, usa variables de entorno (.env) en lugar de hardcodear las credenciales.

---

## ⚙️ APIs DISPONIBLES

### 1️⃣ Registrar/Actualizar Cliente

**URL:** `POST /api/facturacion/registrar_cliente.php`

**Body JSON:**
```json
{
  "rfc": "ABC123456789DEF",
  "razon_social": "Mi Empresa SA",
  "correo": "contacto@empresa.com",
  "telefono": "5551234567",
  "regimen": "601",
  "uso_cfdi": "G01"
}
```

**Respuesta:**
```json
{
  "ok": true,
  "mensaje": "Cliente registrado con éxito",
  "cliente": {
    "id": 1,
    "rfc": "ABC123456789DEF",
    "razon_social": "Mi Empresa SA",
    ...
  }
}
```

---

### 2️⃣ Generar Factura

**URL:** `POST /api/facturacion/generar_factura.php`

**Body JSON:**
```json
{
  "venta_id": 123,
  "cliente_id": 1
}
```

**Respuesta:**
```json
{
  "ok": true,
  "mensaje": "Factura generada exitosamente",
  "factura": {
    "id": "abc123...",
    "cfdi": "...",
    "pdf": "..."
  }
}
```

---

## 🆘 TROUBLESHOOTING

### ❌ "Error al conectar con Facturama"
- Verifica que las credenciales en `config/facturama.php` sean correctas
- Comprueba que tu usuario esté activo en facturama.mx
- Si usas URL staging, cambia a producción

### ❌ "RFC inválido"
- El RFC debe tener exactamente 13 caracteres
- Formato: 3-4 letras + 6 números + 3 caracteres alfanuméricos
- Ejemplo: ABC123456789DEF

### ❌ Base de datos: "Tabla no existe"
- Ejecuta nuevamente el script SQL: `migrations_facturama.sql`
- Verifica que la base de datos sea `papeleria`

### ❌ "Error 500 en el servidor"
- Verifica los logs de PHP: `php_errors.log`
- Asegúrate de que cURL esté habilitado en PHP (`extension=curl`)
- Revisa que la tabla `clientes_facturacion` exista

---

## 🔄 FLUJO DE FACTURACIÓN

```
Cliente compra → Se genera Venta → Cliente abre modal
    ↓
Cliente ingresa datos fiscales
    ↓
API REGISTRA CLIENTE (en DB)
    ↓
API LLAMA A FACTURAMA con datos de:
   - Emisor (tu empresa)
   - Receptor (cliente)
   - Conceptos (productos comprados)
    ↓
Facturama genera CFDI + PDF
    ↓
Cliente recibe email con factura
    ↓
Factura guardada en BD (referencia)
```

---

## 📞 SOPORTE

- **Documentación de Facturama:** https://docs.facturama.mx
- **Panel de Facturama:** https://www.facturama.mx
- **Estado de API:** https://status.facturama.mx

---

## ✅ TODO LISTO

Tu aplicación de papelería ya cuenta con facturación electrónica integrada. 

**Próximas mejoras opcionales:**
- [ ] Guardar PDFs en servidor
- [ ] Reenviar factura por email
- [ ] Portal de descargas de facturas
- [ ] Reportes de facturación

---

**Última actualización:** 2026-03-25
**Versión:** 1.0
