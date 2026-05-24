<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clase de internacionalización para Ilustres
 * 
 * Desde WordPress 4.6, las traducciones se cargan automáticamente
 * para plugins alojados en WordPress.org.
 *
 * @package Ilustres
 */
class Ilustres_i18n {
    
    /**
     * Constructor
     * Las traducciones se cargan automáticamente desde WordPress 4.6
     */
    public function __construct() {
        // No es necesario cargar manualmente el textdomain
        // WordPress lo hace automáticamente
    }
}