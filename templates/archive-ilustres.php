<?php
/**
 * Template Name: Archivo de Ilustres
 * Description: Muestra el listado de ilustres
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

get_header(); ?>

<div class="wrap">
    <div class="ilustres-archive">
        <header class="ilustres-header">
            <!--<h1 class="ilustres-title"><?php esc_html_e('Illustrious People', 'ilustres'); ?></h1>-->
        </header>
        
        <?php
        $ilustres_items_per_page = get_option('ilustres_items_per_page', 12);
        $paged = get_query_var('paged') ? get_query_var('paged') : 1;
        
        $ilustres_args = [
            'post_type' => 'ilustre',
            'posts_per_page' => $ilustres_items_per_page,
            'paged' => $paged,
        ];
        
        $ilustres_query = new WP_Query($ilustres_args);
        
        // Selector de vista
        ?>
        <div class="ilustres-view-toggle">
            <button class="view-grid active" data-view="grid"><?php esc_html_e('Grid', 'ilustres'); ?></button>
            <button class="view-list" data-view="list"><?php esc_html_e('List', 'ilustres'); ?></button>
        </div>
        
        <div class="ilustres-container view-grid">
            <?php if ($ilustres_query->have_posts()) : ?>
                <?php while ($ilustres_query->have_posts()) : $ilustres_query->the_post(); ?>
                    <?php
                    $ilustres_lugar = get_post_meta(get_the_ID(), '_ilustre_lugar_nacimiento', true);
                    $ilustres_default_image = get_option('ilustres_default_image');
                    $ilustres_imagen = get_post_meta(get_the_ID(), '_ilustre_imagen', true);
                    
                    if (empty($ilustres_imagen) && has_post_thumbnail()) {
                        $ilustres_imagen = get_the_post_thumbnail_url(get_the_ID(), 'medium');
                    } elseif (empty($ilustres_imagen) && $ilustres_default_image) {
                        $ilustres_imagen = $ilustres_default_image;
                    } elseif (empty($ilustres_imagen)) {
                        $ilustres_imagen = ILUSTRES_PLUGIN_URL . 'assests/images/default-illustre.png';
                    }
                    ?>
                    <div class="ilustre-item">
                        <div class="ilustre-image">
                            <a href="<?php the_permalink(); ?>">
                                <img src="<?php echo esc_url($ilustres_imagen); ?>" alt="<?php the_title_attribute(); ?>">
                            </a>
                        </div>
                        <div class="ilustre-info">
                            <h3><a href="<?php the_permalink(); ?>"><?php echo esc_html(get_the_title()); ?></a></h3>
                            <?php if ($ilustres_lugar) : ?>
                                <p class="ilustre-lugar"><?php echo esc_html($ilustres_lugar); ?></p>
                            <?php endif; ?>
                            <div class="ilustre-categorias">
                                <?php echo get_the_term_list(get_the_ID(), 'ilustre_categoria', '', ', '); ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
                
                <div class="ilustres-pagination">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links ya escapa su salida internamente
                    echo paginate_links([
                        'total' => $ilustres_query->max_num_pages,
                        'current' => $paged,
                        'prev_text' => '&laquo; ' . esc_html__('Previous', 'ilustres'),
                        'next_text' => esc_html__('Next', 'ilustres') . ' &raquo;' 
                    ]);
                    ?>
                </div>
                
                <?php wp_reset_postdata(); ?>
            <?php else : ?>
                <p><?php esc_html_e('No illustrious found', 'ilustres'); ?>.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php get_footer(); ?>