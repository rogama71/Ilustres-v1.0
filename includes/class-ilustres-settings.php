<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class Ilustres_Settings {
    
    public function register_settings() {
        // Registrar opciones
        register_setting('ilustres_settings_group', 'ilustres_default_image', 'esc_url_raw');
        register_setting('ilustres_settings_group', 'ilustres_items_per_page', 'absint');
        register_setting('ilustres_settings_group', 'ilustres_columns_grid', 'absint');
        
        // Sección de Configuración General
        add_settings_section(
            'ilustres_general_section',
            __('General Settings', 'ilustres'),
            [$this, 'render_general_section'],
            'ilustres-ajustes'
        );
        
        // Campo: Imagen por defecto
        add_settings_field(
            'ilustres_default_image',
            __('Default image', 'ilustres'),
            [$this, 'render_default_image_field'],
            'ilustres-ajustes',
            'ilustres_general_section'
        );
        
        // Campo: Ilustres por página
        add_settings_field(
            'ilustres_items_per_page',
            __('Illustrious per page', 'ilustres'),
            [$this, 'render_items_per_page_field'],
            'ilustres-ajustes',
            'ilustres_general_section'
        );
        
        // Campo: Número de columnas en cuadrícula
        add_settings_field(
            'ilustres_columns_grid',
            __('Grid columns', 'ilustres'),
            [$this, 'render_columns_grid_field'],
            'ilustres-ajustes',
            'ilustres_general_section'
        );
    }
    
    /**
     * Renderizar sección de configuración general
     */
    public function render_general_section() {
        echo '<p>' . esc_html__('Configure the main settings of the illustrious plugin', 'ilustres') . '.</p>';
    }
    
    /**
     * Renderizar campo de imagen por defecto
     */
    public function render_default_image_field() {
        $default_image = get_option('ilustres_default_image', '');
        ?>
        <div class="ilustres-default-image-field">
            <input type="text" 
                   name="ilustres_default_image" 
                   id="ilustres_default_image" 
                   value="<?php echo esc_attr($default_image); ?>" 
                   class="regular-text" 
                   placeholder="https://ejemplo.com/imagen.jpg" />
            <button type="button" class="button" id="ilustres_upload_default_image">
                <?php esc_html_e('Select image', 'ilustres'); ?>
            </button>
            <?php if ($default_image): ?>
                <div class="ilustres-default-image-preview">
                    <img src="<?php echo esc_url($default_image); ?>" style="max-width: 150px; margin-top: 10px; border: 1px solid #ddd; padding: 5px;">
                </div>
            <?php endif; ?>
            <p class="description">
                <?php esc_html_e('Image to be shown when an illustrious person has no assigned image', 'ilustres'); ?>.
            </p>
        </div>
        <?php
    }
    
    /**
     * Renderizar campo de ilustres por página
     */
    public function render_items_per_page_field() {
        $items_per_page = get_option('ilustres_items_per_page', 12);
        ?>
        <input type="number" 
               name="ilustres_items_per_page" 
               id="ilustres_items_per_page" 
               value="<?php echo esc_attr($items_per_page); ?>" 
               min="1" 
               max="100" 
               step="1" 
               class="small-text" />
        <p class="description">
            <?php esc_html_e('Number of illustrious people shown per page on the frontend', 'ilustres'); ?>.
        </p>
        <?php
    }
    
    /**
     * Renderizar campo de columnas en cuadrícula
     */
    public function render_columns_grid_field() {
        $columns_grid = get_option('ilustres_columns_grid', 3);
        ?>
        <select name="ilustres_columns_grid" id="ilustres_columns_grid">
            <option value="2" <?php selected($columns_grid, 2); ?>>2 <?php esc_html_e('columns', 'ilustres'); ?></option>
            <option value="3" <?php selected($columns_grid, 3); ?>>3 <?php esc_html_e('columns', 'ilustres'); ?></option>
            <option value="4" <?php selected($columns_grid, 4); ?>>4 <?php esc_html_e('columns', 'ilustres'); ?></option>
            <option value="5" <?php selected($columns_grid, 5); ?>>5 <?php esc_html_e('columns', 'ilustres'); ?></option>
            <option value="6" <?php selected($columns_grid, 6); ?>>6 <?php esc_html_e('columns', 'ilustres'); ?></option>
        </select>
        <p class="description">
            <?php esc_html_e('Number of columns in the grid view', 'ilustres'); ?>.
        </p>
        <?php
    }
    
    /**
     * Renderizar sección de shortcodes
     */
    public function render_shortcodes_section() {
        ?>
        <div class="ilustres-shortcodes-box">
            <h2><?php esc_html_e('Available Shortcodes', 'ilustres'); ?></h2>
            <p><?php esc_html_e('Use these shortcodes to display the illustrious on any page or post', 'ilustres'); ?>.</p>
            
            <h3><?php esc_html_e('Basic shortcode', 'ilustres'); ?>:</h3>
            <code style="display: inline-block; background: #f1f1f1; padding: 8px 12px; margin: 5px 0; border-radius: 4px;">
                [ilustres_listado]
            </code>
            <p class="description"><?php esc_html_e('Displays all illustrious in grid format', 'ilustres'); ?></p>
            
            <h3><?php esc_html_e('Shortcode with list view', 'ilustres'); ?>:</h3>
            <code style="display: inline-block; background: #f1f1f1; padding: 8px 12px; margin: 5px 0; border-radius: 4px;">
                [ilustres_listado vista="list"]
            </code>
            <p class="description"><?php esc_html_e('Displays the illustrious in list format', 'ilustres'); ?></p>
            
            <h3><?php esc_html_e('Shortcode with specific category', 'ilustres'); ?>:</h3>
            <code style="display: inline-block; background: #f1f1f1; padding: 8px 12px; margin: 5px 0; border-radius: 4px;">
                [ilustres_listado categoria="literatura"]
            </code>
            <p class="description"><?php esc_html_e('Displays only illustrious from a specific category', 'ilustres'); ?></p>
            
            <h3><?php esc_html_e('Shortcode with custom number', 'ilustres'); ?>:</h3>
            <code style="display: inline-block; background: #f1f1f1; padding: 8px 12px; margin: 5px 0; border-radius: 4px;">
                [ilustres_listado por_pagina="6"]
            </code>
            <p class="description"><?php esc_html_e('Displays 6 illustrious per page', 'ilustres'); ?></p>
            
            <h3><?php esc_html_e('Shortcode ordered by visits', 'ilustres'); ?>:</h3>
            <code style="display: inline-block; background: #f1f1f1; padding: 8px 12px; margin: 5px 0; border-radius: 4px;">
                [ilustres_listado orden="meta_value_num" orden_dir="DESC"]
            </code>
            <p class="description"><?php esc_html_e('Sorts the illustrious by number of visits (descending)', 'ilustres'); ?></p>
            
            <h3><?php esc_html_e('Available parameters', 'ilustres'); ?>:</h3>
            <ul style="list-style: disc; margin-left: 20px;">
                <li><strong>vista</strong> - grid (<?php esc_html_e('grid', 'ilustres'); ?>) <?php esc_html_e('or', 'ilustres'); ?> list (<?php esc_html_e('list', 'ilustres'); ?>)</li>
                <li><strong>por_pagina</strong> - <?php esc_html_e('Number of illustrious per page', 'ilustres'); ?></li>
                <li><strong>categoria</strong> - <?php esc_html_e('Category slug to filter by', 'ilustres'); ?></li>
                <li><strong>orden</strong> - date, title, rand <?php esc_html_e('or', 'ilustres'); ?> meta_value_num (<?php esc_html_e('for visits', 'ilustres'); ?>)</li>
                <li><strong>orden_dir</strong> - ASC <?php esc_html_e('or', 'ilustres'); ?> DESC</li>
            </ul>
        </div>
        <?php
    }
}