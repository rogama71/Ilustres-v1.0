<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class Ilustres_Public {
    
    public function enqueue_scripts() {
        global $post;
        
        $has_shortcode = false;
        if (is_a($post, 'WP_Post')) {
            $has_shortcode = has_shortcode($post->post_content, 'ilustres_listado');
        }
        
        if (is_post_type_archive('ilustre') || is_singular('ilustre') || $has_shortcode) {
            add_action('wp_head', [$this, 'render_inline_css']);
            add_action('wp_footer', [$this, 'render_inline_js']);
        }
    }
    
    public function render_inline_css() {
        $columns_grid = absint(get_option('ilustres_columns_grid', 3));
        ?>
        <style>
        /* Contenedor principal del shortcode */
        .ilustres-shortcode-wrapper {
            width: 100%;
            max-width: 100%;
            overflow-x: visible;
        }
        
        /* Botones de vista */
        .ilustres-view-toggle {
            text-align: center;
            margin-bottom: 20px;
            width: 100%;
        }
        .ilustres-view-toggle button {
            background: #f1f1f1;
            border: 1px solid #ddd;
            padding: 8px 16px;
            cursor: pointer;
            color: #D9D1DC; /* Ro */
        }
        .ilustres-view-toggle button.active {
            background: #2271b1;
            color: white;
        }
        
        /* Grid */
        .ilustres-container.view-grid {
            display: grid;
            grid-template-columns: repeat(<?php echo absint($columns_grid); ?>, 1fr);
            gap: 20px;
            width: 100%;
        }
        
        /* Lista */
        .ilustres-container.view-list .ilustre-item {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
        }
        
        /* Imagen */
        .ilustre-image img {
            width: 120px;
            height: auto;
            border-radius: 8px;
        }
        
        /* Grid: centrar */
        .ilustres-container.view-grid .ilustre-item {
            text-align: center;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
        }
        .ilustres-container.view-grid .ilustre-image {
            display: flex;
            justify-content: center;
        }
        
        /* Lista: imagen centrada, texto izquierda */
        .ilustres-container.view-list .ilustre-image {
            display: flex;
            align-items: center;
        }
        .ilustres-container.view-list .ilustre-info {
            text-align: left;
        }
        
        /* PAGINACIÓN - ANCHO 100% Y CENTRADA */
        .ilustres-pagination-wrapper {
            width: 100%;
            text-align: center;
            margin: 40px 0 20px 0;
            clear: both;
        }
        .ilustres-pagination {
            display: inline-block;
            text-align: center;
            margin: 0 auto;
        }
        .ilustres-pagination .page-numbers {
            display: inline-block;
            padding: 8px 14px;
            margin: 0 2px;
            background: #f1f1f1;
            text-decoration: none;
            color: #333;
            border-radius: 4px;
            font-size: 14px;
            white-space: nowrap;
        }
        .ilustres-pagination .page-numbers.current {
            background: #2271b1;
            color: white;
        }
        .ilustres-pagination .page-numbers:hover {
            background: #2271b1;
            color: white;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .ilustres-container.view-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .ilustres-container.view-list .ilustre-item {
                flex-direction: column;
                text-align: center;
            }
            .ilustres-container.view-list .ilustre-image {
                justify-content: center;
            }
            .ilustres-container.view-list .ilustre-info {
                text-align: center;
            }
            .ilustres-pagination .page-numbers {
                padding: 6px 10px;
                font-size: 12px;
            }
        }
        @media (max-width: 480px) {
            .ilustres-container.view-grid {
                grid-template-columns: 1fr;
            }
            .ilustres-pagination .page-numbers {
                padding: 5px 8px;
                font-size: 11px;
            }
        }
        </style>
        <?php
    }
    
    public function render_inline_js() {
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var gridBtn = document.querySelector('.view-grid');
            var listBtn = document.querySelector('.view-list');
            var container = document.querySelector('.ilustres-container');
            
            if (!gridBtn || !listBtn || !container) return;
            
            function setGrid() {
                container.classList.remove('view-list');
                container.classList.add('view-grid');
                gridBtn.classList.add('active');
                listBtn.classList.remove('active');
                localStorage.setItem('ilustres_view', 'grid');
            }
            
            function setList() {
                container.classList.remove('view-grid');
                container.classList.add('view-list');
                listBtn.classList.add('active');
                gridBtn.classList.remove('active');
                localStorage.setItem('ilustres_view', 'list');
            }
            
            gridBtn.onclick = setGrid;
            listBtn.onclick = setList;
            
            if (localStorage.getItem('ilustres_view') === 'list') {
                setList();
            } else {
                setGrid();
            }
        });
        </script>
        <?php
    }
    
    public function load_templates($template) {
        if (is_post_type_archive('ilustre')) {
            $theme_template = locate_template(['archive-ilustre.php', 'archive-ilustres.php']);
            return $theme_template ? $theme_template : ILUSTRES_PLUGIN_DIR . 'templates/archive-ilustres.php';
        }
        if (is_singular('ilustre')) {
            $theme_template = locate_template(['single-ilustre.php']);
            return $theme_template ? $theme_template : ILUSTRES_PLUGIN_DIR . 'templates/single-ilustre.php';
        }
        return $template;
    }
    
    public function register_visit() {
        if (is_singular('ilustre')) {
            $post_id = get_the_ID();
            $visitas = get_post_meta($post_id, '_ilustre_visitas', true);
            $visitas = empty($visitas) ? 0 : intval($visitas);
            update_post_meta($post_id, '_ilustre_visitas', $visitas + 1);
        }
    }
    
    public function check_and_initialize_visits() {
        if (is_singular('ilustre')) {
            $post_id = get_the_ID();
            $visitas = get_post_meta($post_id, '_ilustre_visitas', true);
            if ($visitas === '') {
                add_post_meta($post_id, '_ilustre_visitas', 0, true);
            }
        }
    }
    
    public static function render_listado($atts) {
        $atts = shortcode_atts([
            'vista' => 'grid',
            'por_pagina' => get_option('ilustres_items_per_page', 12),
            'categoria' => '',
            'orden' => 'date',
            'orden_dir' => 'DESC'
        ], $atts);
        
        $paged = get_query_var('paged') ? get_query_var('paged') : 1;
        
        $args = [
            'post_type' => 'ilustre',
            'posts_per_page' => absint($atts['por_pagina']),
            'paged' => $paged,
            'orderby' => sanitize_text_field($atts['orden']),
            'order' => sanitize_text_field($atts['orden_dir']),
            'post_status' => 'publish'
        ];
        
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        // Esta consulta puede ser lenta en bases de datos grandes, pero es necesaria para ordenar por visitas
        if ($atts['orden'] === 'meta_value_num') {
            $args['meta_key'] = '_ilustre_visitas';
        }
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        
        // phpcs:disable WordPress.DB.SlowDBQuery.slow_db_query_tax_query
        // Esta consulta puede ser lenta en bases de datos grandes, pero es necesaria para filtrar por categoría
        if (!empty($atts['categoria'])) {
            $args['tax_query'] = [[
                'taxonomy' => 'ilustre_categoria',
                'field' => 'slug',
                'terms' => sanitize_text_field($atts['categoria'])
            ]];
        }
        // phpcs:enable WordPress.DB.SlowDBQuery.slow_db_query_tax_query
        
        $query = new WP_Query($args);
        
        ob_start();
        
        // Wrapper con ancho 100%
        echo '<div class="ilustres-shortcode-wrapper">';
        
        // Botones de vista
        echo '<div class="ilustres-view-toggle">';
        echo '<button class="view-grid ' . ($atts['vista'] === 'grid' ? 'active' : '') . '">' . esc_html__('Grid', 'ilustres') . '</button>';
        echo '<button class="view-list ' . ($atts['vista'] === 'list' ? 'active' : '') . '">' . esc_html__('List', 'ilustres') . '</button>';
        echo '</div>';
        
        // Contenedor de ilustres
        echo '<div class="ilustres-container view-' . esc_attr($atts['vista']) . '">';
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $lugar = get_post_meta(get_the_ID(), '_ilustre_lugar_nacimiento', true);
                $default_image = get_option('ilustres_default_image');
                $imagen = get_post_meta(get_the_ID(), '_ilustre_imagen', true);
                
                if (empty($imagen) && has_post_thumbnail()) {
                    $imagen = get_the_post_thumbnail_url(get_the_ID(), 'medium');
                } elseif (empty($imagen) && $default_image) {
                    $imagen = $default_image;
                } elseif (empty($imagen)) {
                    $imagen = ILUSTRES_PLUGIN_URL . 'assests/images/default-illustre.png';
                }
                ?>
                <div class="ilustre-item">
                    <div class="ilustre-image">
                        <a href="<?php the_permalink(); ?>">
                            <img src="<?php echo esc_url($imagen); ?>" alt="<?php the_title_attribute(); ?>">
                        </a>
                    </div>
                    <div class="ilustre-info">
                        <h3><a href="<?php the_permalink(); ?>"><?php echo esc_html(get_the_title()); ?></a></h3>
                        <?php if ($lugar): ?>
                            <p class="ilustre-lugar"><?php echo esc_html($lugar); ?></p>
                        <?php endif; ?>
                        <div class="ilustre-categorias">
                            <?php echo get_the_term_list(get_the_ID(), 'ilustre_categoria', '', ', '); ?>
                        </div>
                    </div>
                </div>
                <?php
            }
        } else {
            echo '<p>' . esc_html__('No illustrious found', 'ilustres') . '.</p>';
        }
        
        echo '</div>'; // Cierre .ilustres-container
        
        // PAGINACIÓN - FUERA DEL CONTENEDOR, CON ANCHO 100%
        if ($query->have_posts() && $query->max_num_pages > 1) {
            echo '<div class="ilustres-pagination-wrapper">';
            echo '<div class="ilustres-pagination">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links ya escapa su salida internamente
            echo paginate_links([
                'total' => $query->max_num_pages,
                'current' => $paged,
                'prev_text' => '« ' . esc_html__('Previous', 'ilustres'),
                'next_text' => esc_html__('Next', 'ilustres') . ' »',
                'type' => 'plain'
            ]);
            echo '</div>';
            echo '</div>';
        }
        
        echo '</div>'; // Cierre .ilustres-shortcode-wrapper
        
        wp_reset_postdata();
        
        return ob_get_clean();
    }
    
    /**
     * Añadir meta tags SEO para las páginas de ilustres
     */
    public function add_seo_meta_tags() {
        if (is_singular('ilustre')) {
            $post_id = get_the_ID();
            $description = wp_trim_words(wp_strip_all_tags(get_the_content()), 20, '...');
            $imagen = get_post_meta($post_id, '_ilustre_imagen', true);
            
            if (empty($imagen) && has_post_thumbnail($post_id)) {
                $imagen = get_the_post_thumbnail_url($post_id, 'full');
            }
            ?>
            <meta name="description" content="<?php echo esc_attr($description); ?>">
            <meta property="og:title" content="<?php echo esc_attr(get_the_title() . ' - ' . get_bloginfo('name')); ?>">
            <meta property="og:description" content="<?php echo esc_attr($description); ?>">
            <meta property="og:url" content="<?php echo esc_url(get_permalink()); ?>">
            <meta property="og:type" content="article">
            <?php if ($imagen) : ?>
                <meta property="og:image" content="<?php echo esc_url($imagen); ?>">
            <?php endif; ?>
            <meta name="twitter:card" content="summary_large_image">
            <link rel="canonical" href="<?php echo esc_url(get_permalink()); ?>">
            <?php
        }
        
        if (is_post_type_archive('ilustre')) {
            ?>
            <meta name="description" content="<?php esc_attr_e('Discover the life and work of the most illustrious people in history', 'ilustres'); ?>">
            <link rel="canonical" href="<?php echo esc_url(get_post_type_archive_link('ilustre')); ?>">
            <?php
        }
    }
}