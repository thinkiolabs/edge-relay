<?php
/**
 * Optional Multisite helper for networks with per-site activation only.
 * A network administrator can copy this file into WPMU_PLUGIN_DIR.
 * Remove that copy when network-activating Free or uninstalling it.
 */
defined('ABSPATH') || exit;

if (is_multisite() && defined('WP_PLUGIN_DIR')) {
    $edge_relay_network_hooks = WP_PLUGIN_DIR . '/thinkio-labs-edge-relay-cdn/inc/site-storage.php';
    if (is_readable($edge_relay_network_hooks)) {
        require_once $edge_relay_network_hooks;
    }
    unset($edge_relay_network_hooks);
}
