<?php
/**
 * Template Name: Single Ilustre
 * Description: Muestra un ilustre individual
 */
 
 
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

get_header(); ?>

<div class="wrap">
    <?php while (have_posts()) : the_post(); ?>
        <?php
        $ilustres_lugar = get_post_meta(get_the_ID(), '_ilustre_lugar_nacimiento', true);
        $ilustres_fecha = get_post_meta(get_the_ID(), '_ilustre_fecha_nacimiento', true);
        $ilustres_imagen = get_post_meta(get_the_ID(), '_ilustre_imagen', true);
        $ilustres_default_image = get_option('ilustres_default_image');
        
        if (empty($ilustres_imagen) && has_post_thumbnail()) {
            $ilustres_imagen = get_the_post_thumbnail_url(get_the_ID(), 'large');
        } elseif (empty($ilustres_imagen) && $ilustres_default_image) {
            $ilustres_imagen = $ilustres_default_image;
        } elseif (empty($ilustres_imagen)) {
            $ilustres_imagen = ILUSTRES_PLUGIN_URL . 'assests/images/default-illustre.png';
        }
        ?>
        
        <article id="post-<?php the_ID(); ?>" <?php post_class('ilustre-single'); ?>>
            <header class="ilustre-single-header">
                <?php if ($ilustres_imagen) : ?>
                    <div class="ilustre-single-image">
                        <img src="<?php echo esc_url($ilustres_imagen); ?>" alt="<?php the_title_attribute(); ?>">
                    </div>
                <?php endif; ?>
                
                <h1 class="ilustre-single-title"><?php echo esc_html(get_the_title()); ?></h1>
                
                <div class="ilustre-single-meta">
                    <?php if ($ilustres_lugar) : ?>
                        <p><strong><?php esc_html_e('Birthplace', 'ilustres'); ?>:</strong> <?php echo esc_html($ilustres_lugar); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($ilustres_fecha) : ?>
                        <p><strong><?php esc_html_e('Date of birth', 'ilustres'); ?>:</strong> <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($ilustres_fecha))); ?></p>
                    <?php endif; ?>
                    
                    <?php if (get_the_terms(get_the_ID(), 'ilustre_categoria')) : ?>
                        <p>
                            <strong><?php esc_html_e('Categories', 'ilustres'); ?>:</strong>
                            <?php echo get_the_term_list(get_the_ID(), 'ilustre_categoria', '', ', '); ?>
                        </p>
                    <?php endif; ?>
                    
                    <?php if (get_the_terms(get_the_ID(), 'ilustre_etiqueta')) : ?>
                        <p>
                            <strong><?php esc_html_e('Tags', 'ilustres'); ?>:</strong>
                            <?php echo get_the_term_list(get_the_ID(), 'ilustre_etiqueta', '', ', '); ?>
                        </p>
                    <?php endif; ?>
                </div>
            </header>
            
            <div class="ilustre-single-content">
                <?php the_content(); ?>
            </div>
            
            <footer class="ilustre-single-footer">
                <a href="<?php echo esc_url(get_post_type_archive_link('ilustre')); ?>" class="button">
                    &larr; <?php esc_html_e('Back to list', 'ilustres'); ?>
                </a>
            </footer>
        </article>
        
    <?php endwhile; ?>
</div>

<?php get_footer(); ?>