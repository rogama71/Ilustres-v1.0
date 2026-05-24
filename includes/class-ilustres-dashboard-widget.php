<?php
/**
 * Dashboard widget class for Ilustres
 * 
 * @package Ilustres
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Ilustres_Dashboard_Widget')) {

    class Ilustres_Dashboard_Widget {
        
        public function __construct() {
            add_action('wp_dashboard_setup', [$this, 'add_dashboard_widget']);
            add_action('admin_enqueue_scripts', [$this, 'enqueue_dashboard_styles']);
            add_action('save_post_ilustre', [__CLASS__, 'invalidate_cache']);
            add_action('delete_post', [__CLASS__, 'invalidate_cache']);
        }
        
        public function add_dashboard_widget() {
            wp_add_dashboard_widget(
                'ilustres_dashboard_widget',
                __('Ilustrous Statistics', 'ilustres'),
                [$this, 'render_dashboard_widget'],
                null,
                null,
                'normal',
                'high'
            );
        }
        
        public function enqueue_dashboard_styles($hook) {
            if ('index.php' === $hook) {
                wp_enqueue_style(
                    'ilustres-dashboard',
                    ILUSTRES_PLUGIN_URL . 'assests/css/dashboard.css',
                    [],
                    ILUSTRES_VERSION
                );
            }
        }
        
        private function get_total_ilustres() {
            $cache_key = 'ilustres_total_count';
            $total = wp_cache_get($cache_key);
            
            if (false === $total) {
                $count = wp_count_posts('ilustre');
                $total = isset($count->publish) ? $count->publish : 0;
                wp_cache_set($cache_key, $total, '', 3600);
            }
            
            return $total;
        }
        
        private function get_top_visited_ilustres($limit = 5) {
            global $wpdb;
            $limit = absint($limit);
            $cache_key = 'ilustres_top_visited_' . $limit;
            $results = wp_cache_get($cache_key);
            
            if (false === $results) {
                // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
                // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
                $results = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT p.ID, p.post_title, COALESCE(pm.meta_value, '0') as visitas
                        FROM {$wpdb->posts} p
                        LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_ilustre_visitas'
                        WHERE p.post_type = 'ilustre'
                        AND p.post_status = 'publish'
                        ORDER BY CAST(COALESCE(pm.meta_value, '0') AS UNSIGNED) DESC
                        LIMIT %d",
                        $limit
                    )
                );
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.NoCaching
                
                if (empty($results)) {
                    $results = [];
                }
                
                wp_cache_set($cache_key, $results, '', 3600);
            }
            
            return $results;
        }
        
        private function get_top_categorias($limit = 5) {
            $cache_key = 'ilustres_top_categorias_' . $limit;
            $terms = wp_cache_get($cache_key);
            
            if (false === $terms) {
                $terms = get_terms([
                    'taxonomy' => 'ilustre_categoria',
                    'hide_empty' => true,
                    'orderby' => 'count',
                    'order' => 'DESC',
                    'number' => $limit
                ]);
                
                if (!is_wp_error($terms) && !empty($terms)) {
                    wp_cache_set($cache_key, $terms, '', 3600);
                } else {
                    $terms = [];
                }
            }
            
            return $terms;
        }
        
        private function get_top_poblaciones($limit = 5) {
            global $wpdb;
            $limit = absint($limit);
            $cache_key = 'ilustres_top_poblaciones_' . $limit;
            $results = wp_cache_get($cache_key);
            
            if (false === $results) {
                // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery
                // phpcs:disable WordPress.DB.DirectDatabaseQuery.NoCaching
                $results = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT pm.meta_value as poblacion, COUNT(*) as total
                        FROM {$wpdb->postmeta} pm
                        INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
                        WHERE pm.meta_key = '_ilustre_lugar_nacimiento'
                        AND pm.meta_value != ''
                        AND p.post_type = 'ilustre'
                        AND p.post_status = 'publish'
                        GROUP BY pm.meta_value
                        ORDER BY total DESC
                        LIMIT %d",
                        $limit
                    )
                );
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery
                // phpcs:enable WordPress.DB.DirectDatabaseQuery.NoCaching
                
                if (empty($results)) {
                    $results = [];
                }
                
                wp_cache_set($cache_key, $results, '', 3600);
            }
            
            return $results;
        }
        
        public static function invalidate_cache() {
            wp_cache_delete('ilustres_total_count');
            wp_cache_delete('ilustres_top_visited_5');
            wp_cache_delete('ilustres_top_categorias_5');
            wp_cache_delete('ilustres_top_poblaciones_5');
        }
        
        public function render_dashboard_widget() {
            $total_ilustres = $this->get_total_ilustres();
            $top_ilustres = $this->get_top_visited_ilustres(5);
            $top_categorias = $this->get_top_categorias(5);
            $top_poblaciones = $this->get_top_poblaciones(5);
            ?>
            <div class="ilustres-dashboard-widget">
                <div class="ilustres-stat-card total-ilustres">
                    <div class="stat-number"><?php echo esc_html(number_format_i18n($total_ilustres)); ?></div>
                    <div class="stat-label"><?php esc_html_e('Illustrious created', 'ilustres'); ?></div>
                    <div class="stat-icon dashicons dashicons-awards"></div>
                </div>
                
                <div class="ilustres-stats-grid">
                    <div class="stat-section">
                        <h3 class="stat-section-title">
                            <span class="dashicons dashicons-chart-line"></span>
                            <?php esc_html_e('Most visited illustrious', 'ilustres'); ?>
                        </h3>
                        <?php if (!empty($top_ilustres)) : ?>
                            <table class="wp-list-table widefat fixed striped">
                                <thead><tr><th><?php esc_html_e('Illustrious one', 'ilustres'); ?></th><th class="stat-number-column"><?php esc_html_e('Visits', 'ilustres'); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach ($top_ilustres as $ilustre) : ?>
                                    <tr>
                                        <td><a href="<?php echo esc_url(get_edit_post_link($ilustre->ID)); ?>"><?php echo esc_html($ilustre->post_title); ?></a></td>
                                        <td class="stat-number-column"><span class="visit-count"><?php echo esc_html(number_format_i18n($ilustre->visitas)); ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else : ?>
                            <p class="no-data"><?php esc_html_e('No illustrious have been created yet', 'ilustres'); ?>.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="stat-section">
                        <h3 class="stat-section-title">
                            <span class="dashicons dashicons-category"></span>
                            <?php esc_html_e('Most used categories', 'ilustres'); ?>
                        </h3>
                        <?php if (!empty($top_categorias)) : ?>
                            <table class="wp-list-table widefat fixed striped">
                                <thead><tr><th><?php esc_html_e('Category', 'ilustres'); ?></th><th class="stat-number-column"><?php esc_html_e('Illustrious', 'ilustres'); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach ($top_categorias as $categoria) : ?>
                                    <tr>
                                        <td><a href="<?php echo esc_url(get_edit_term_link($categoria->term_id, 'ilustre_categoria')); ?>"><?php echo esc_html($categoria->name); ?></a></td>
                                        <td class="stat-number-column"><strong><?php echo esc_html(number_format_i18n($categoria->count)); ?></strong></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else : ?>
                            <p class="no-data"><?php esc_html_e('No categories have been created yet', 'ilustres'); ?>.</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="stat-section">
                        <h3 class="stat-section-title">
                            <span class="dashicons dashicons-location"></span>
                            <?php esc_html_e('Cities with most illustrious', 'ilustres'); ?>
                        </h3>
                        <?php if (!empty($top_poblaciones)) : ?>
                            <table class="wp-list-table widefat fixed striped">
                                <thead><tr><th><?php esc_html_e('Cities', 'ilustres'); ?></th><th class="stat-number-column"><?php esc_html_e('Illustrious', 'ilustres'); ?></th></tr></thead>
                                <tbody>
                                    <?php foreach ($top_poblaciones as $poblacion) : ?>
                                    <tr>
                                        <td><?php echo esc_html($poblacion->poblacion); ?></td>
                                        <td class="stat-number-column"><strong><?php echo esc_html(number_format_i18n($poblacion->total)); ?></strong></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else : ?>
                            <p class="no-data"><?php esc_html_e('No cities data available', 'ilustres'); ?>.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="ilustres-dashboard-footer">
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=ilustre')); ?>" class="button button-primary"><?php esc_html_e('View all illustrious', 'ilustres'); ?></a>
                    <a href="<?php echo esc_url(admin_url('edit.php?post_type=ilustre&page=ilustres-importar')); ?>" class="button"><?php esc_html_e('Import CSV', 'ilustres'); ?></a>
                </div>
            </div>
            <?php
        }
    }
}