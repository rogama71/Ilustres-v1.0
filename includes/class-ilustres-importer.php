<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}

class Ilustres_Importer {
    
    public function import_from_csv($file_path, $update_existing = false) {
        $resultados = [
            'creados' => 0,
            'actualizados' => 0,
            'errores' => 0
        ];
        
        global $wp_filesystem;
        
        // Inicializar WP_Filesystem
        if (empty($wp_filesystem)) {
            require_once ABSPATH . '/wp-admin/includes/file.php';
            WP_Filesystem();
        }
        
        if (!file_exists($file_path)) {
            return $resultados;
        }
        
        // Leer el archivo con WP_Filesystem
        $file_content = $wp_filesystem->get_contents($file_path);
        if ($file_content === false) {
            $resultados['errores']++;
            return $resultados;
        }
        
        // Procesar líneas
        $lines = explode("\n", $file_content);
        if (count($lines) < 2) {
            $resultados['errores']++;
            return $resultados;
        }
        
        // Procesar cabeceras
        $headers = str_getcsv(array_shift($lines), ',');
        $headers = array_map('trim', $headers);
        
        if (!in_array('nombre', $headers)) {
            $resultados['errores']++;
            return $resultados;
        }
        
        // Procesar cada línea
        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }
            
            $data = str_getcsv($line, ',');
            $data = array_map(function($value) {
                $value = trim($value);
                if (substr($value, 0, 1) === '"' && substr($value, -1) === '"') {
                    $value = substr($value, 1, -1);
                }
                $value = str_replace('""', '"', $value);
                return trim($value);
            }, $data);
            
            if (count($data) < count($headers)) {
                $data = array_pad($data, count($headers), '');
            }
            
            $row = array_combine($headers, $data);
            
            if (!$row || empty($row['nombre'])) {
                $resultados['errores']++;
                continue;
            }
            
            $resultado = $this->import_single_ilustre($row, $update_existing);
            
            if ($resultado === 'created') {
                $resultados['creados']++;
            } elseif ($resultado === 'updated') {
                $resultados['actualizados']++;
            } else {
                $resultados['errores']++;
            }
        }
        
        return $resultados;
    }
    
    private function import_single_ilustre($data, $update_existing) {
        $nombre = $this->clean_field($data['nombre']);
        
        if (empty($nombre)) {
            return 'error';
        }
        
        $existing_post = null;
        if ($update_existing) {
            $existing_posts = get_posts([
                'post_type' => 'ilustre',
                'title' => $nombre,
                'posts_per_page' => 1,
                'post_status' => 'any'
            ]);
            
            if (!empty($existing_posts)) {
                $existing_post = $existing_posts[0];
            }
        }
        
        $post_data = [
            'post_title' => $nombre,
            'post_type' => 'ilustre',
            'post_status' => 'publish',
        ];
        
        if (!empty($data['informacion_general'])) {
            $post_data['post_content'] = wp_kses_post($this->clean_field($data['informacion_general']));
        }
        
        if ($existing_post) {
            $post_data['ID'] = $existing_post->ID;
            $post_id = wp_update_post($post_data);
            $action = 'updated';
        } else {
            $post_id = wp_insert_post($post_data);
            $action = 'created';
        }
        
        if (is_wp_error($post_id) || !$post_id) {
            return 'error';
        }
        
        if (!empty($data['lugar_nacimiento'])) {
            update_post_meta($post_id, '_ilustre_lugar_nacimiento', $this->clean_field($data['lugar_nacimiento']));
        }
        
        if (!empty($data['fecha_nacimiento'])) {
            $fecha = $this->clean_field($data['fecha_nacimiento']);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                update_post_meta($post_id, '_ilustre_fecha_nacimiento', $fecha);
            }
        }
        
        if (!empty($data['imagen_url'])) {
            $imagen = $this->clean_field($data['imagen_url']);
            if (filter_var($imagen, FILTER_VALIDATE_URL)) {
                update_post_meta($post_id, '_ilustre_imagen', esc_url_raw($imagen));
                $image_id = $this->upload_image_from_url($imagen, $post_id);
                if ($image_id) {
                    set_post_thumbnail($post_id, $image_id);
                }
            }
        }
        
        if (!empty($data['categorias'])) {
            $categorias_str = $this->clean_field($data['categorias']);
            $categorias = array_map('trim', explode(',', $categorias_str));
            $categorias = array_filter($categorias);
            if (!empty($categorias)) {
                wp_set_object_terms($post_id, $categorias, 'ilustre_categoria');
            }
        }
        
        if (!empty($data['etiquetas'])) {
            $etiquetas_str = $this->clean_field($data['etiquetas']);
            $etiquetas = array_map('trim', explode(',', $etiquetas_str));
            $etiquetas = array_filter($etiquetas);
            if (!empty($etiquetas)) {
                wp_set_object_terms($post_id, $etiquetas, 'ilustre_etiqueta');
            }
        }
        
        $visitas = get_post_meta($post_id, '_ilustre_visitas', true);
        if ($visitas === '') {
            add_post_meta($post_id, '_ilustre_visitas', 0, true);
        }
        
        return $action;
    }
    
    private function clean_field($value) {
        if (is_null($value)) {
            return '';
        }
        
        $value = trim($value);
        
        if (substr($value, 0, 1) === '"' && substr($value, -1) === '"') {
            $value = substr($value, 1, -1);
        }
        
        $value = str_replace('""', '"', $value);
        
        if (substr($value, 0, 1) === "'" && substr($value, -1) === "'") {
            $value = substr($value, 1, -1);
        }
        
        return trim($value);
    }
    
    private function upload_image_from_url($url, $post_id) {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        
        $tmp = download_url($url);
        if (is_wp_error($tmp)) {
            return false;
        }
        
        $file_array = [
            'name' => sanitize_file_name(basename($url)),
            'tmp_name' => $tmp
        ];
        
        $attachment_id = media_handle_sideload($file_array, $post_id);
        
        if (is_wp_error($attachment_id)) {
            wp_delete_file($file_array['tmp_name']);
            return false;
        }
        
        return $attachment_id;
    }
}