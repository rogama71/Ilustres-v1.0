<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class Ilustres_Admin {
    
    public function add_admin_pages() {
        // Página de ajustes
        add_submenu_page(
            'edit.php?post_type=ilustre',
						// translators:
            __('Illustrius settings', 'ilustres'),
						// translators:
            __('Settings', 'ilustres'),
            'manage_options',
            'ilustres-ajustes',
            [$this, 'render_settings_page']
        );
        
        // Página de importación CSV
        add_submenu_page(
            'edit.php?post_type=ilustre',
						// translators:
            __('Import CSV', 'ilustres'),
						// translators:
            __('Import CSV', 'ilustres'),
            'manage_options',
            'ilustres-importar',
            [$this, 'render_import_page']
        );
        
        // Página de exportación CSV
        add_submenu_page(
            'edit.php?post_type=ilustre',
						// translators:
            __('Export CSV', 'ilustres'),
						// translators:
            __('Export CSV', 'ilustres'),
            'manage_options',
            'ilustres-exportar',
            [$this, 'render_export_page']
        );
    }
    
    public function enqueue_scripts($hook) {
        global $post_type;
        
        if (('post.php' === $hook || 'post-new.php' === $hook) && 'ilustre' === $post_type) {
            $this->load_media_scripts();
        }
        
        if ('ilustre_page_ilustres-ajustes' === $hook) {
            $this->load_media_scripts();
        }
    }
    
    private function load_media_scripts() {
        wp_enqueue_media();
        add_action('admin_footer', [$this, 'render_inline_js']);
    }
    
    public function render_inline_js() {
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $(document).on('click', '#ilustres_upload_image', function(e) {
                e.preventDefault();
                var frame = wp.media({
						// translators:
                    title: '<?php echo esc_js(__('Select image', 'ilustres')); ?>',
                    multiple: false,
                    library: { type: 'image' }
                });
                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    $('#ilustre_imagen').val(attachment.url);
                    if ($('.ilustre-image-preview').length) {
                        $('.ilustre-image-preview').html('<img src="' + attachment.url + '" style="max-width: 200px; border: 1px solid #ddd; padding: 5px;">');
                    } else {
                        $('#ilustre_imagen').after('<div class="ilustre-image-preview" style="margin-top: 10px;"><img src="' + attachment.url + '" style="max-width: 200px; border: 1px solid #ddd; padding: 5px;"></div>');
                    }
                });
                frame.open();
            });
            
            $(document).on('click', '#ilustres_upload_default_image', function(e) {
                e.preventDefault();
                var frame = wp.media({
						// translators:
                    title: '<?php echo esc_js(__('Select default image', 'ilustres')); ?>',
                    multiple: false,
                    library: { type: 'image' }
                });
                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    $('#ilustres_default_image').val(attachment.url);
                    if ($('.ilustres-default-image-preview').length) {
                        $('.ilustres-default-image-preview').html('<img src="' + attachment.url + '" style="max-width: 150px; border: 1px solid #ddd; padding: 5px;">');
                    } else {
                        $('#ilustres_default_image').after('<div class="ilustres-default-image-preview" style="margin-top: 10px;"><img src="' + attachment.url + '" style="max-width: 150px; border: 1px solid #ddd; padding: 5px;"></div>');
                    }
                });
                frame.open();
            });
        });
        </script>
        <?php
    }
    
    public function save_ilustre_meta($post_id, $post) {
        if (!isset($_POST['ilustre_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ilustre_meta_nonce'])), 'ilustre_save_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        if (isset($_POST['ilustre_lugar_nacimiento'])) {
            update_post_meta($post_id, '_ilustre_lugar_nacimiento', sanitize_text_field(wp_unslash($_POST['ilustre_lugar_nacimiento'])));
        }
        
        if (isset($_POST['ilustre_fecha_nacimiento'])) {
            update_post_meta($post_id, '_ilustre_fecha_nacimiento', sanitize_text_field(wp_unslash($_POST['ilustre_fecha_nacimiento'])));
        }
        
        if (isset($_POST['ilustre_imagen'])) {
            update_post_meta($post_id, '_ilustre_imagen', esc_url_raw(wp_unslash($_POST['ilustre_imagen'])));
        }
        
        $visitas = get_post_meta($post_id, '_ilustre_visitas', true);
        if ($visitas === '') {
            add_post_meta($post_id, '_ilustre_visitas', 0, true);
        }
    }
    
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
						// translators:
            wp_die(esc_html__('You do not have sufficient permissions', 'ilustres'));
        }
        
        $settings = new Ilustres_Settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Ilustrous settings', 'ilustres'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('ilustres_settings_group');
                do_settings_sections('ilustres-ajustes');
						// translators:
                submit_button(esc_html__('Save changes', 'ilustres'));
                ?>
            </form>
            <?php $settings->render_shortcodes_section(); ?>
        </div>
        <?php
    }
    
    public function render_import_page() {
        if (!current_user_can('manage_options')) {
						// translators:
            wp_die(esc_html__('You do not have sufficient permissions', 'ilustres'));
        }
        
        $messages = get_transient('ilustres_import_notices');
        if ($messages) {
            foreach ($messages as $message) {
                echo '<div class="notice notice-' . esc_attr($message['type']) . ' is-dismissible"><p>' . esc_html($message['message']) . '</p></div>';
            }
            delete_transient('ilustres_import_notices');
        }
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Import illustrious from CSV', 'ilustres'); ?></h1>
            <div class="ilustres-import-container">
                <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('ilustres_csv_import', 'ilustres_csv_nonce'); ?>
                    <input type="hidden" name="action" value="ilustres_import_csv">
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="csv_file"><?php esc_html_e('CSV File', 'ilustres'); ?>:</label></th>
                            <td>
                                <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
                                <p class="description"><?php esc_html_e('The CSV file must have the following columns', 'ilustres'); ?>: <strong>nombre, lugar_nacimiento, fecha_nacimiento, imagen_url, informacion_general, categorias, etiquetas</strong></p>
                             </div>
                          </div>
                      </tr>
                      <tr>
                            <th scope="row"><label for="actualizar_existentes"><?php esc_html_e('Update existing', 'ilustres'); ?>:</label></th>
                            <td>
                                <input type="checkbox" name="actualizar_existentes" id="actualizar_existentes" value="1">
                                <label for="actualizar_existentes"><?php esc_html_e('Update illustrous if they already exist (by name)', 'ilustres'); ?></label>
                             </div>
                          </tr>
                    </table>
                    
                    <?php 
									// translators:
									submit_button(esc_html__('Import CSV', 'ilustres'), 'primary', 'submit_import'); ?>
                </form>
                
                <div class="ilustres-import-export">
                    <h3><?php esc_html_e('CSV format example', 'ilustres'); ?></h3>
                    <pre style="background: #f1f1f1; padding: 10px; overflow: auto;">
nombre,lugar_nacimiento,fecha_nacimiento,imagen_url,informacion_general,categorias,etiquetas
"Federico García Lorca","Granada","1898-06-05","https://ejemplo.com/lorca.jpg","Poeta y dramaturgo español","Literatura,Poesía","Generación del 27,Poeta"
"Pablo Picasso","Málaga","1881-10-25","https://ejemplo.com/picasso.jpg","Pintor y escultor español","Arte,Pintura","Cubismo,Modernismo"
                    </pre>
                </div>
            </div>
        </div>
        <?php
    }
    
    public function handle_csv_import() {
				// Verificar nonce
				if (!isset($_POST['ilustres_csv_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['ilustres_csv_nonce'])), 'ilustres_csv_import')) {
						// translators:
						wp_die(esc_html__('Security error', 'ilustres').'.');
				}
				
				if (!current_user_can('manage_options')) {
						// translators:
						wp_die(esc_html__('You do not have permission', 'ilustres').'.');
				}
				
				// Verificar archivo - Verificar que existe el índice
				$csv_error = isset($_FILES['csv_file']['error']) ? intval($_FILES['csv_file']['error']) : UPLOAD_ERR_NO_FILE;
				if (!isset($_FILES['csv_file']) || !is_array($_FILES['csv_file']) || $csv_error !== UPLOAD_ERR_OK) {
						// translators:
						$error_message = __('Error uploading file', 'ilustres').'.';
						if (isset($_FILES['csv_file']['error'])) {
						// translators:
								$error_message .= ' ' . sprintf(__('Error code: %d', 'ilustres'), intval($_FILES['csv_file']['error']));
						}
						wp_die(esc_html($error_message));
				}
				
				// Verificar que existe tmp_name
				if (!isset($_FILES['csv_file']['tmp_name']) || empty($_FILES['csv_file']['tmp_name'])) {
						// translators:
						wp_die(esc_html__('Temporary file not found', 'ilustres').'.');
				}
				
				$file_tmp = sanitize_text_field(wp_unslash($_FILES['csv_file']['tmp_name']));
				$file_content = file_get_contents($file_tmp);
				$first_lines = substr($file_content, 0, 500);
				
				$importer = new Ilustres_Importer();
				$resultado = $importer->import_from_csv($file_tmp, isset($_POST['actualizar_existentes']));
				
				$mensaje = sprintf(
						// translators: %1$d = number of created items, %2$d = number of updated items, %3$d = number of errors
						__('Import: %1$d created, %2$d updated, %3$d errors', 'ilustres'),
						$resultado['creados'],
						$resultado['actualizados'],
						$resultado['errores']
				);
				
				if ($resultado['errores'] > 0 && $resultado['creados'] == 0 && $resultado['actualizados'] == 0) {
						$debug_info = '<br><br>';
						// translators: 
						$debug_info .= __('Possible causes', 'ilustres') . ':';
						$debug_info .= '<ul>';
						// translators:
						$debug_info .= '<li>' . __('The CSV file does not have the correct format', 'ilustres') . '</li>';
						// translators:
						$debug_info .= '<li>' . __('The headers do not match the required ones', 'ilustres') . '</li>';
						// translators:
						$debug_info .= '<li>' . __('The file must be saved as UTF-8', 'ilustres') . '</li>';
						// translators:
						$debug_info .= '<li>' . __('You must use commas as separators', 'ilustres') . '</li>';
						$debug_info .= '</ul>';
						// translators:
						$debug_info .= '<strong>' . __('First lines of the file', 'ilustres') . ':</strong><br>';
						$debug_info .= '<pre style="background:#f1f1f1; padding:10px; overflow:auto;">' . esc_html($first_lines) . '</pre>';
						
						$mensaje .= $debug_info;
				}
				
				add_settings_error(
						'ilustres_import_messages',
						'ilustres_import_result',
						$mensaje,
						$resultado['errores'] > 0 ? 'error' : 'success'
				);
				
				set_transient('ilustres_import_notices', get_settings_errors(), 30);
				
				$redirect_url = admin_url('edit.php?post_type=ilustre&page=ilustres-importar');
				$allowed_hosts = [wp_parse_url($redirect_url, PHP_URL_HOST)];
				add_filter('allowed_redirect_hosts', function($hosts) use ($allowed_hosts) {
						return array_merge($hosts, $allowed_hosts);
				});
				wp_safe_redirect($redirect_url);
				exit;
		}
    
    public function add_custom_columns($columns) {
				// translators:
        $columns['visitas'] = esc_html__('Visits', 'ilustres');
        return $columns;
    }
    
    public function render_custom_columns($column, $post_id) {
        if ($column === 'visitas') {
            $visitas = get_post_meta($post_id, '_ilustre_visitas', true);
            $visitas = empty($visitas) ? 0 : intval($visitas);
            echo '<strong>' . esc_html(number_format_i18n($visitas)) . '</strong>';
        }
    }
    
    public function make_sortable_columns($columns) {
        $columns['visitas'] = 'visitas';
        return $columns;
    }
    
    public function orderby_visitas($query) {
        if (!is_admin() || !$query->is_main_query()) {
            return;
        }
        
        if ($query->get('post_type') === 'ilustre' && $query->get('orderby') === 'visitas') {
            $query->set('meta_key', '_ilustre_visitas');
            $query->set('orderby', 'meta_value_num');
        }
    }
    
    public function render_export_page() {
        $exporter = new Ilustres_Exporter();
        $exporter->render_export_page();
    }
}