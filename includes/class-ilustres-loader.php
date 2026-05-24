<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class Ilustres_Loader {
    protected $actions = [];
    protected $filters = [];

    public function run() {
        // Internacionalización
        $i18n = new Ilustres_i18n();
        $this->add_action('plugins_loaded', $i18n, 'load_plugin_textdomain');
        
        // Inicializar componentes
        $cpt = new Ilustres_CPT();
        $this->add_action('init', $cpt, 'register_post_type');
        $this->add_action('init', $cpt, 'register_taxonomies');
        $this->add_action('init', $cpt, 'register_meta_boxes');
        
        // Admin - No instanciar clases que ya se instancian en el archivo principal
        if (is_admin()) {
            $admin = new Ilustres_Admin();
            $this->add_action('admin_menu', $admin, 'add_admin_pages');
            $this->add_action('admin_enqueue_scripts', $admin, 'enqueue_scripts');
            $this->add_action('save_post_ilustre', $admin, 'save_ilustre_meta', 10, 2);
            $this->add_action('admin_post_ilustres_import_csv', $admin, 'handle_csv_import');
            
            // Columnas personalizadas
            $this->add_filter('manage_ilustre_posts_columns', $admin, 'add_custom_columns');
            $this->add_action('manage_ilustre_posts_custom_column', $admin, 'render_custom_columns', 10, 2);
            $this->add_filter('manage_edit-ilustre_sortable_columns', $admin, 'make_sortable_columns');
            $this->add_action('pre_get_posts', $admin, 'orderby_visitas');
            
            // NOTA: Ilustres_Dashboard_Widget e Ilustres_Exporter ya se instancian
            // en el archivo principal del plugin (ilustres.php dentro de ilustres_run_plugin)
            // Por lo tanto, NO debemos instanciarlos aquí para evitar duplicación.
            // new Ilustres_Dashboard_Widget(); // ELIMINADO - Ya se instancia en el archivo principal
            // new Ilustres_Exporter(); // ELIMINADO - Ya se instancia en el archivo principal
        }
        
        // Frontend
        $public = new Ilustres_Public();
        $this->add_action('wp_enqueue_scripts', $public, 'enqueue_scripts');
        $this->add_filter('template_include', $public, 'load_templates');
        $this->add_action('wp_head', $public, 'register_visit');
        $this->add_action('wp', $public, 'check_and_initialize_visits');
        $this->add_action('wp_head', $public, 'add_seo_meta_tags', 5);
        
        // Configuración
        $settings = new Ilustres_Settings();
        $this->add_action('admin_init', $settings, 'register_settings');
        
        // Shortcode
        add_shortcode('ilustres_listado', ['Ilustres_Public', 'render_listado']);
        
        $this->run_actions();
    }

    public function add_action($hook, $component, $callback, $priority = 10, $accepted_args = 1) {
        $this->actions = $this->add($this->actions, $hook, $component, $callback, $priority, $accepted_args);
    }

    public function add_filter($hook, $component, $callback, $priority = 10, $accepted_args = 1) {
        $this->filters = $this->add($this->filters, $hook, $component, $callback, $priority, $accepted_args);
    }

    private function add($hooks, $hook, $component, $callback, $priority, $accepted_args) {
        $hooks[] = [
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args
        ];
        return $hooks;
    }

    private function run_actions() {
        foreach ($this->filters as $hook) {
            add_filter($hook['hook'], [$hook['component'], $hook['callback']], $hook['priority'], $hook['accepted_args']);
        }
        foreach ($this->actions as $hook) {
            add_action($hook['hook'], [$hook['component'], $hook['callback']], $hook['priority'], $hook['accepted_args']);
        }
    }
}