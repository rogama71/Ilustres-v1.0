<?php
/**
 * Plugin Name:       Ilustres
 * Plugin URI:        https://www.laalpujarra.es/wordpress/plugins/
 * Description:       Gestiona personas ilustres con taxonomías, importación CSV y vistas personalizadas.
 * Version:           1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Roberto Gallego
 * Author URI:        https://profiles.wordpress.org/robertgallmar/
 * Contributors:      robertgallmar
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ilustres
 * Domain Path:       /languages
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes
define('ILUSTRES_VERSION', '1.0');
define('ILUSTRES_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ILUSTRES_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ILUSTRES_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Incluir clases principales
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-activator.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-admin.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-cpt.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-dashboard-widget.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-deactivator.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-exporter.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-i18n.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-importer.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-loader.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-public.php';
require_once ILUSTRES_PLUGIN_DIR . 'includes/class-ilustres-settings.php';

// Hook de activación y desactivación
register_activation_hook(__FILE__, ['Ilustres_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['Ilustres_Deactivator', 'deactivate']);

// Verificar versión y ejecutar actualizaciones
add_action('init', 'ilustres_check_version');

function ilustres_check_version() {
    $installed_version = get_option('ilustres_version');
    
    if ($installed_version !== ILUSTRES_VERSION) {
        ilustres_update_routines($installed_version);
        update_option('ilustres_version', ILUSTRES_VERSION);
    }
}

function ilustres_update_routines($old_version) {
    if (!$old_version || version_compare($old_version, '1.0', '<')) {
        if (get_option('ilustres_columns_grid') === false) {
            add_option('ilustres_columns_grid', 3);
        }
        if (get_option('ilustres_items_per_page') === false) {
            add_option('ilustres_items_per_page', 12);
        }
        if (get_option('ilustres_default_image') === false) {
            add_option('ilustres_default_image', '');
        }
        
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

// Inicializar el plugin
add_action('plugins_loaded', 'ilustres_run_plugin');

function ilustres_run_plugin() {
    // Instanciar todas las clases necesarias (solo una vez)
    new Ilustres_CPT();
    new Ilustres_Admin();
    new Ilustres_Public();
    new Ilustres_Settings();
    new Ilustres_Exporter();
    new Ilustres_Importer();
    new Ilustres_Dashboard_Widget();
    
    // El loader se encarga de registrar todos los hooks
    $plugin = new Ilustres_Loader();
    $plugin->run();
}