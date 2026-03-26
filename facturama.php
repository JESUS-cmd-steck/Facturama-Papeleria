<?php
/**
 * CONFIGURACIÓN DE FACTURAMA
 * 
 * IMPORTANTE: Actualiza estos valores con tus credenciales de Facturama
 */

class FacturamaCfg {
    // ========== CREDENCIALES DE FACTURAMA ==========
    // Obtén estos valores en: https://www.facturama.mx
    // Usuario API (tu correo o usuario asignado)
    const API_USER = 'tu_usuario_facturama@email.com';
    
    // Contraseña API (cámbiala en tu cuenta de Facturama)
    const API_PASS = 'tu_contraseña_api';
    
    // ========== DATOS DE TU EMPRESA ==========
    // RFC de tu empresa (sin espacios ni guiones)
    const RFC_EMPRESA = 'ABC123456789DEF';
    
    // Código Postal de donde se emite la factura (5 dígitos)
    const CP_EXPEDICION = '34217';
    
    // ========== CONFIGURACIÓN API ==========
    // URL base de la API de Facturama
    // Para producción: https://api.facturama.mx
    // Para pruebas: https://api-staging.facturama.mx
    const API_BASE = 'https://api.facturama.mx';
    
    // Método de autenticación: 'basic' (base64) o 'bearer' (token)
    const AUTH_METHOD = 'basic';
    
    // ========== MÉTODOS ESTÁTICOS ==========
    
    /**
     * Obtiene la URL base de la API
     */
    public static function getBaseUrl(): string {
        return self::API_BASE;
    }
    
    /**
     * Obtiene el usuario API
     */
    public static function getUser(): string {
        return self::API_USER;
    }
    
    /**
     * Obtiene la contraseña API
     */
    public static function getPass(): string {
        return self::API_PASS;
    }
    
    /**
     * Obtiene el RFC de la empresa
     */
    public static function getRFC(): string {
        return self::RFC_EMPRESA;
    }
    
    /**
     * Obtiene el CP de expedición
     */
    public static function getCP(): string {
        return self::CP_EXPEDICION;
    }
    
    /**
     * Genera el header de autenticación básica (Base64)
     */
    public static function getAuthHeader(): string {
        $credentials = self::API_USER . ':' . self::API_PASS;
        return 'Basic ' . base64_encode($credentials);
    }
}
?>
