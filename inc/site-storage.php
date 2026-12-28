<?php
namespace EdgeRelay\SiteStorage;

defined('ABSPATH') || exit;

// Registered here so local-only installations may opt into the same network
// lifecycle hooks without running frontend optimization on every site.
add_filter('wpmu_drop_tables', __NAMESPACE__ . '\\site_tables', 10, 2);
add_action('wp_delete_site', __NAMESPACE__ . '\\deleted_site');
add_action('update_site_option_active_sitewide_plugins', static function ($option, $value, $old, $network) {
    update_network_option($network, 'edge_relay_network_epoch', wp_generate_uuid4());
}, 10, 4);
add_action('upgrader_process_complete', static function () {
    // Plugin, theme and core files are shared across networks. Each site
    // independently chooses whether to observe this change.
    update_network_option(get_main_network_id(), 'edge_relay_code_epoch', wp_generate_uuid4());
});

const FREE_TABLES = ['edge_relay_activity', 'edge_relay_limits', 'edge_relay_missing'];

/**
 * Core has switched to the site being uninitialized. Let WordPress drop the
 * site's own tables in the same pass, including any inactive Pro history.
 */
function site_tables($tables, $site_id) {
    global $wpdb;
    $site_id = (int) $site_id;
    if (!is_multisite() || $site_id < 1 || $site_id !== get_current_blog_id()
        || $wpdb->prefix !== $wpdb->get_blog_prefix($site_id)) {
        return $tables;
    }
    foreach (array_merge(FREE_TABLES, ['ersp_history', 'ersp_objects']) as $suffix) {
        $table = $wpdb->prefix . $suffix;
        if (!in_array($table, $tables, true)) { $tables[] = $table; }
    }
    return $tables;
}

function deleted_site($site) {
    if (is_multisite() && $site instanceof \WP_Site) {
        remove_cache((int) $site->id);
    }
}

/** Remove generated files only. Never follow links, traverse unknown folders or delete media backups. */
function remove_cache($site_id) {
    if (!is_int($site_id) || $site_id < 1) { return; }
    $content = realpath(WP_CONTENT_DIR);
    if ($content === false) { return; }
    $root = wp_normalize_path($content) . '/cache/edge-relay/site-' . $site_id;
    if (!is_dir($root) || is_link($root) || wp_normalize_path((string) realpath($root)) !== $root) { return; }
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
    $fs = new \WP_Filesystem_Direct(null);
    foreach (['pages', 'widgets', 'versions', 'assets'] as $kind) {
        $dir = $root . '/' . $kind;
        if (!is_dir($dir) || !is_readable($dir) || is_link($dir) || wp_normalize_path((string) realpath($dir)) !== $dir) { continue; }
        try {
            $files = new \DirectoryIterator($dir);
        } catch (\UnexpectedValueException $e) {
            continue;
        }
        $pattern = $kind === 'assets' ? '/^[a-f0-9]{64}\.(css|js)$/D' : '/^[a-f0-9]{64}\.php$/D';
        foreach ($files as $file) {
            if ($file->isDot() || $file->isLink() || !$file->isFile()) { continue; }
            $name = $file->getFilename();
            $path = $file->getPathname();
            if ($kind === 'assets' && $name === '.htaccess' && $file->isReadable()) {
                // Preserve any hand-edited server rules. Match only the file written by asset_headers().
                $rules = file_get_contents($path, false, null, 0, 512);
                $expected = "<IfModule mod_headers.c>\n<FilesMatch \"^[a-f0-9]{64}\\.(css|js)$\">\nHeader set Cache-Control \"public, max-age=#\"\n</FilesMatch>\n</IfModule>\n";
                if (!is_string($rules) || preg_replace('/max-age=[0-9]+/', 'max-age=#', $rules) !== $expected) { continue; }
            } elseif (!preg_match($pattern, $name)) {
                continue;
            }
            wp_delete_file_from_directory($path, $dir);
        }
        unset($files, $file);
        $fs->rmdir($dir, false);
    }
    $fs->rmdir($root, false);
}
