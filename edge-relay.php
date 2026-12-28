<?php
/**
 * Plugin Name: Edge Relay – CDN, Page Cache, Redis Object Cache & Speed Optimization
 * Description: Speed up WordPress sites and Multisite networks with page caching, Redis object caching, CDN delivery, image optimization and minification.
 * Version: 0.26.1
 * Requires at least: 6.6
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author: Thinkio Labs
 * Plugin URI: https://thinkiolabs.com/
 * Text Domain: thinkio-labs-edge-relay-cdn
 * Domain Path: /languages
 */
defined('ABSPATH') || exit;

(static function () {
    $dev_file = 'thinkiolabs-edge-relay/thinkiolabs-edge-relay.php';
    $legacy_file = 'edge-relay/edge-relay.php';
    $network_plugins = is_multisite() ? (array) get_site_option('active_sitewide_plugins', []) : [];
    if (defined('EDGE_RELAY_SUITE_FILE') || in_array($dev_file, (array) get_option('active_plugins', []), true) || isset($network_plugins[$dev_file]) || in_array($legacy_file, (array) get_option('active_plugins', []), true) || isset($network_plugins[$legacy_file])) {
        // The legacy plugin declares the same functions. Load one runtime per request.
        register_activation_hook(__FILE__, static function () {
            wp_die(esc_html__('Deactivate the previous Edge Relay plugin before activating this version. Your saved settings will be reused.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 409, 'back_link' => true]);
        });
        return;
    }

    define('EDGE_RELAY_SUITE_FILE', __FILE__);
    define('EDGE_RELAY_SUITE_VERSION', '0.26.1');
    require_once __DIR__ . '/runtime.php';
    if (is_multisite()) {
        require_once __DIR__ . '/inc/site-storage.php';
    }
    if (is_admin() || ($GLOBALS['wp_object_cache'] ?? null) instanceof \EdgeRelay\Objects\Store) {
        require_once __DIR__ . '/inc/redis-hour.php';
    }
    register_deactivation_hook(__FILE__,static function($network=false){
        if (is_multisite() && (!$network || !is_main_network())) { return; }
        require_once __DIR__.'/inc/objects.php';
        \EdgeRelay\Objects\remove();
    });
    if (is_admin()) {
        require_once __DIR__ . '/inc/dashboard.php';
        require_once __DIR__ . '/inc/objects.php';
        require_once __DIR__ . '/inc/widget.php';
        \EdgeRelay\Suite\dashboard_activation(__FILE__, 'edge_relay_dashboard_activated');
    }

    // Earlier companion downloads used a development slug.
    add_filter('wp_plugin_dependencies_slug', static function ($slug) {
        if (in_array($slug, ['edge-relay', 'thinkiolabs-edge-relay'], true)
            && is_file(WP_PLUGIN_DIR . '/edge-relay-security-pro/edge-relay-security-pro.php')) {
            return 'thinkio-labs-edge-relay-cdn';
        }
        return $slug;
    });

    foreach ([$legacy_file, $dev_file] as $prior_file) {
        add_filter('map_meta_cap', static function ($caps, $cap, $user_id, $args) use ($prior_file) {
            return 'activate_plugin' === $cap && ($args[0] ?? '') === $prior_file ? ['do_not_allow'] : $caps;
        }, 10, 4);
        add_action('pre_uninstall_plugin', static function ($plugin) use ($prior_file) {
            if (plugin_basename($plugin) === $prior_file) {
                wp_die(esc_html__('This older copy shares settings with the active Edge Relay plugin. Remove only the inactive copy’s directory using your file manager.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 409, 'back_link' => true]);
            }
        });
        foreach (['plugin_action_links_', 'network_admin_plugin_action_links_'] as $prefix) {
            add_filter($prefix . $prior_file, static function ($links) {
                unset($links['activate'], $links['delete']);
                $links[] = esc_html__('Previous Edge Relay installation', 'thinkio-labs-edge-relay-cdn');
                return $links;
            });
        }
    }

    // Transferred add-ons stop updating. Support the account-generated notice
    // on existing installations as well as new site-specific downloads.
    add_action('plugins_loaded', static function () {
        if (!is_admin() || false !== has_action('plugins_loaded', 'EdgeRelay\\SecurityPro\\bootstrap')) {
            return;
        }
        $addon = 'edge-relay-security-pro/edge-relay-security-pro.php';
        if (!in_array($addon, (array) get_option('active_plugins', []), true)
            && !(is_multisite() && isset(get_site_option('active_sitewide_plugins', [])[$addon]))) {
            return;
        }
        $client = WP_PLUGIN_DIR . '/edge-relay-security-pro/customer-license.php';
        if (is_readable($client)) {
            $register_notice = require __DIR__ . '/inc/transfer-notice.php';
            $register_notice($client);
        }
    }, 20);

    add_action('admin_menu', static function () {
        global $pagenow;
        $method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
        if (!in_array($pagenow, ['admin.php', 'options-general.php'], true) || 'get' !== $method || !current_user_can('manage_options')) {
            return;
        }
        $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only legacy bookmark.
        if ('edge-relay' === $page || ('options-general.php' === $pagenow && 'thinkiolabs-edge-relay' === $page)) {
            $provider = isset($_GET['provider']) && is_string($_GET['provider']) ? sanitize_key(wp_unslash($_GET['provider'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only provider tab.
            $url = \EdgeRelay\settings_url($provider);
        } elseif (0 === strpos($page, 'edge-relay-')) {
            $section = substr($page, strlen('edge-relay-'));
            if ('pro' !== $section && !isset(\EdgeRelay\Suite\sections()[$section])) {
                return;
            }
            $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only section tab.
            $url = \EdgeRelay\Suite\page_url($section, $tab);
        } else {
            return;
        }
        wp_safe_redirect($url);
        exit;
    }, 1);
})();
