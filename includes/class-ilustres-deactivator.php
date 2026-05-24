<?php
// Prevenir acceso directo
if (!defined('ABSPATH')) {
    exit;
}


class Ilustres_Deactivator {
    public static function deactivate() {
        flush_rewrite_rules();
    }
}