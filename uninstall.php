<?php
/**
 * Archivo de desinstalación del plugin Ilustres (versión optimizada)
 *
 * @package Ilustres
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

// Verificar que el plugin se está desinstalando correctamente
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Eliminar opciones del plugin
delete_option('ilustres_default_image');
delete_option('ilustres_items_per_page');
delete_option('ilustres_columns_grid');

// Eliminar meta datos usando consulta preparada (más eficiente para muchos posts)
global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
// Esta consulta directa es aceptable en uninstall.php para máxima eficiencia
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM $wpdb->postmeta 
        WHERE meta_key LIKE %s",
        '_ilustre_%'
    )
);

// Eliminar relaciones con taxonomías
$wpdb->query(
    $wpdb->prepare(
        "DELETE tr FROM {$wpdb->term_relationships} tr
        INNER JOIN {$wpdb->term_taxonomy} tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
        WHERE tt.taxonomy IN (%s, %s)",
        'ilustre_categoria',
        'ilustre_etiqueta'
    )
);

// Eliminar términos de taxonomías
$wpdb->query(
    $wpdb->prepare(
        "DELETE tt, t FROM {$wpdb->term_taxonomy} tt
        INNER JOIN {$wpdb->terms} t ON tt.term_id = t.term_id
        WHERE tt.taxonomy IN (%s, %s)",
        'ilustre_categoria',
        'ilustre_etiqueta'
    )
);

// Opcional: Eliminar los posts (descomentar si es necesario)
// $wpdb->query(
//     $wpdb->prepare(
//         "DELETE p, pm FROM {$wpdb->posts} p
//         LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
//         WHERE p.post_type = %s",
//         'ilustre'
//     )
// );
// phpcs:enable