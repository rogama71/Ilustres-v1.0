<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class Ilustres_Activator {
    public static function activate() {
        // Crear la carpeta de idiomas si no existe
        if (!is_dir(ILUSTRES_PLUGIN_DIR . 'languages')) {
            wp_mkdir_p(ILUSTRES_PLUGIN_DIR . 'languages');
        }
        
        // Crear directorio para imágenes por defecto
        $upload_dir = wp_upload_dir();
        $ilustres_dir = $upload_dir['basedir'] . '/ilustres-tmp';
        if (!file_exists($ilustres_dir)) {
            wp_mkdir_p($ilustres_dir);
        }
        
        // Establecer opciones por defecto
        add_option('ilustres_default_image', '');
        add_option('ilustres_items_per_page', 12);
        add_option('ilustres_columns_grid', 3);
        add_option('ilustres_version', ILUSTRES_VERSION);
        
        // Inicializar contadores de visitas para ilustres existentes
        self::initialize_visits_counter();
        
        flush_rewrite_rules();
    }
    
    private static function initialize_visits_counter() {
        $args = [
            'post_type' => 'ilustre',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'fields' => 'ids'
        ];
        
        $ilustres = get_posts($args);
        
        foreach ($ilustres as $ilustre_id) {
            $visitas = get_post_meta($ilustre_id, '_ilustre_visitas', true);
            if ($visitas === '') {
                add_post_meta($ilustre_id, '_ilustre_visitas', 0, true);
            }
        }
    }
}