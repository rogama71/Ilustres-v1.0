<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class Ilustres_CPT {
    
    public function register_post_type() {
        $labels = [
            'name'               => __('Illustrious', 'ilustres'),
            'singular_name'      => __('Illustrious one', 'ilustres'),
            'menu_name'          => __('Illustrious', 'ilustres'),
            'add_new'            => __('Add new', 'ilustres'),
            'add_new_item'       => __('Add new illustrious', 'ilustres'),
            'edit_item'          => __('Edit illustrious', 'ilustres'),
            'new_item'           => __('New illustrious one', 'ilustres'),
            'view_item'          => __('View illustrious', 'ilustres'),
            'search_items'       => __('Search illustrious', 'ilustres'),
            'not_found'          => __('No illustrious found', 'ilustres'),
            'not_found_in_trash' => __('No illustrious in the trash', 'ilustres'),
        ];
        
        $args = [
            'labels'              => $labels,
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'query_var'           => true,
            'rewrite'             => ['slug' => 'ilustre'],
            'capability_type'     => 'post',
            'has_archive'         => 'ilustres',
            'hierarchical'        => false,
            'menu_position'       => 20,
            'menu_icon'           => 'dashicons-awards',
            'supports'            => ['title', 'editor', 'excerpt'],
            'show_in_rest'        => true,
        ];
        
        register_post_type('ilustre', $args);
    }
    
    public function register_taxonomies() {
        // Categorías
        $cat_labels = [
            'name'              => __('Categories', 'ilustres'),
            'singular_name'     => __('Category', 'ilustres'),
            'search_items'      => __('Search categories', 'ilustres'),
            'all_items'         => __('All categories', 'ilustres'),
            'parent_item'       => __('Parent category', 'ilustres'),
            'parent_item_colon' => __('Parent category', 'ilustres') . ':',
            'edit_item'         => __('Edit category', 'ilustres'),
            'update_item'       => __('Update category', 'ilustres'),
            'add_new_item'      => __('Add New Category', 'ilustres'),
            'new_item_name'     => __('New category name', 'ilustres'),
            'menu_name'         => __('Categories', 'ilustres'),
        ];
        
        register_taxonomy('ilustre_categoria', ['ilustre'], [
            'labels'            => $cat_labels,
            'hierarchical'      => true,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => ['slug' => 'categoria-ilustre'],
            'show_in_rest'      => true,
        ]);
        
        // Etiquetas
        $tag_labels = [
            'name'              => __('Tags', 'ilustres'),
            'singular_name'     => __('Tag', 'ilustres'),
            'search_items'      => __('Search tags', 'ilustres'),
            'all_items'         => __('All tags', 'ilustres'),
            'edit_item'         => __('Edit tag', 'ilustres'),
            'update_item'       => __('Update tag', 'ilustres'),
            'add_new_item'      => __('Add New Tag', 'ilustres'),
            'new_item_name'     => __('New tag name', 'ilustres'),
            'menu_name'         => __('Tags', 'ilustres'),
        ];
        
        register_taxonomy('ilustre_etiqueta', ['ilustre'], [
            'labels'            => $tag_labels,
            'hierarchical'      => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => ['slug' => 'etiqueta-ilustre'],
            'show_in_rest'      => true,
        ]);
    }
    
    public function register_meta_boxes() {
        add_action('add_meta_boxes', function() {
            add_meta_box(
                'ilustre_datos',
                __('Illustrious data', 'ilustres'),
                [$this, 'render_meta_box'],
                'ilustre',
                'normal',
                'high'
            );
        });
    }
    
    public function render_meta_box($post) {
        wp_nonce_field('ilustre_save_meta', 'ilustre_meta_nonce');
        
        $lugar_nacimiento = get_post_meta($post->ID, '_ilustre_lugar_nacimiento', true);
        $fecha_nacimiento = get_post_meta($post->ID, '_ilustre_fecha_nacimiento', true);
        $imagen = get_post_meta($post->ID, '_ilustre_imagen', true);
        ?>
        <p>
            <label for="ilustre_lugar_nacimiento"><?php esc_html_e('Place of birth (city)', 'ilustres'); ?>:</label>
            <input type="text" id="ilustre_lugar_nacimiento" name="ilustre_lugar_nacimiento" value="<?php echo esc_attr($lugar_nacimiento); ?>" class="widefat" />
            
        </p>
        
        <p>
            <label for="ilustre_fecha_nacimiento"><?php esc_html_e('Date of birth', 'ilustres'); ?>:</label><br />
            <input type="date" id="ilustre_fecha_nacimiento" name="ilustre_fecha_nacimiento" value="<?php echo esc_attr($fecha_nacimiento); ?>" />
        </p>
        
        <p>
            <label for="ilustre_imagen"><?php esc_html_e('Illustrious one image', 'ilustres'); ?>:</label>
            <input type="text" id="ilustre_imagen" name="ilustre_imagen" value="<?php echo esc_attr($imagen); ?>" class="widefat" style="margin-bottom: 10px;" />
            <button type="button" class="button" id="ilustres_upload_image"><?php esc_html_e('Select image', 'ilustres'); ?></button>
            <?php if ($imagen): ?>
                <div class="ilustre-image-preview" style="margin-top: 10px;">
                    <img src="<?php echo esc_url($imagen); ?>" style="max-width: 200px; border: 1px solid #ddd; padding: 5px;">
                </div>
            <?php endif; ?>
        </p>
        <?php
    }
}