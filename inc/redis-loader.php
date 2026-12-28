<?php
/**
 * Drop-in Name: Edge Relay Redis object cache
 * Description: Edge Relay drop-in v1. Remove via Edge Relay > Object Cache.
 * Version: 1.0
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;
(static function () {
    if (function_exists('wp_cache_init')) { return; }
    $plugins = defined('WP_PLUGIN_DIR') ? WP_PLUGIN_DIR : WP_CONTENT_DIR . '/plugins';
    $file = $plugins . '/thinkio-labs-edge-relay-cdn/inc/redis-connection.php';
    if (is_readable($file)) {
        require_once $file;
        \EdgeRelay\Objects\bootstrap();
    }
})();
