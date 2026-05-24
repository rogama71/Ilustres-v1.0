<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Verificar que la clase no exista antes de declararla
if (!class_exists('Ilustres_Exporter')) {

    class Ilustres_Exporter {
        
        public function __construct() {
            add_action('admin_post_ilustres_export_csv', [$this, 'export_csv']);
        }
        
        public function render_export_page() {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('You do not have sufficient permissions', 'ilustres'));
            }
            
            $categorias = get_terms([
                'taxonomy' => 'ilustre_categoria',
                'hide_empty' => false,
            ]);
            
            if (is_wp_error($categorias)) {
                $categorias = [];
            }
            ?>
            <div class="wrap">
                <h1><?php esc_html_e('Export illustrious to CSV', 'ilustres'); ?></h1>
                <div class="ilustres-export-container">
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('ilustres_export_csv', 'ilustres_export_nonce'); ?>
                        <input type="hidden" name="action" value="ilustres_export_csv">
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="categoria_filtro"><?php esc_html_e('Filter by category', 'ilustres'); ?>:</label></th>
                                <td>
                                    <select name="categoria_filtro" id="categoria_filtro">
                                        <option value=""><?php esc_html_e('All categories', 'ilustres'); ?></option>
                                        <?php foreach ($categorias as $categoria) : ?>
                                            <option value="<?php echo esc_attr($categoria->slug); ?>"><?php echo esc_html($categoria->name); ?> (<?php echo esc_html($categoria->count); ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                 </div>
                              </div>
                            </tr>
                        </table>
                        <?php submit_button(esc_html__('Export to CSV', 'ilustres'), 'primary', 'submit_export'); ?>
                    </form>
                </div>
            </div>
            <?php
        }
        
        public function export_csv() {
            if (!isset($_POST['ilustres_export_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ilustres_export_nonce'])), 'ilustres_export_csv')) {
                wp_die(esc_html__('Security error', 'ilustres'));
            }
            
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('You do not have permission', 'ilustres'));
            }
            
            $args = [
                'post_type' => 'ilustre',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'orderby' => 'title',
                'order' => 'ASC'
            ];
            
            // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query
            // Esta consulta puede ser lenta en bases de datos grandes, pero es necesaria para el filtrado por categoría
            if (!empty($_POST['categoria_filtro'])) {
                $args['tax_query'] = [[
                    'taxonomy' => 'ilustre_categoria',
                    'field' => 'slug',
                    'terms' => sanitize_text_field(wp_unslash($_POST['categoria_filtro']))
                ]];
            }
            
            $ilustres = get_posts($args);
            
            if (ob_get_contents()) ob_end_clean();
            
            $filename = 'ilustres-export-' . gmdate('Y-m-d-H-i-s') . '.csv';
            
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
            $output = fopen('php://output', 'w');
            if ($output === false) {
                wp_die(esc_html__('Error creating the CSV file', 'ilustres'));
            }
            
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
            fwrite($output, "\xEF\xBB\xBF");
            
            $headers = [
                esc_html__('ID', 'ilustres'),
                esc_html__('Name', 'ilustres'),
                esc_html__('Slug', 'ilustres'),
                esc_html__('Birthplace', 'ilustres'),
                esc_html__('Date of birth', 'ilustres'),
                esc_html__('Image URL', 'ilustres'),
                esc_html__('General information', 'ilustres'),
                esc_html__('Categories', 'ilustres'),
                esc_html__('Tags', 'ilustres'),
                esc_html__('Visits', 'ilustres'),
                esc_html__('URL', 'ilustres')
            ];
            fputcsv($output, $headers);
            
            foreach ($ilustres as $ilustre) {
                $categorias = wp_get_post_terms($ilustre->ID, 'ilustre_categoria', ['fields' => 'names']);
                $etiquetas = wp_get_post_terms($ilustre->ID, 'ilustre_etiqueta', ['fields' => 'names']);
                
                $imagen = get_post_meta($ilustre->ID, '_ilustre_imagen', true);
                if (empty($imagen) && has_post_thumbnail($ilustre->ID)) {
                    $imagen = get_the_post_thumbnail_url($ilustre->ID, 'full');
                }
                $imagen = !empty($imagen) ? $imagen : '';
                
                $visitas = get_post_meta($ilustre->ID, '_ilustre_visitas', true);
                $visitas = empty($visitas) ? 0 : intval($visitas);
                
                $row = [
                    $ilustre->ID,
                    $ilustre->post_title,
                    $ilustre->post_name,
                    get_post_meta($ilustre->ID, '_ilustre_lugar_nacimiento', true),
                    get_post_meta($ilustre->ID, '_ilustre_fecha_nacimiento', true),
                    $imagen,
                    wp_strip_all_tags($ilustre->post_content),
                    implode(', ', $categorias),
                    implode(', ', $etiquetas),
                    $visitas,
                    get_permalink($ilustre)
                ];
                
                fputcsv($output, $row);
            }
            
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            fclose($output);
            exit;
        }
    }
}