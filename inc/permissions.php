<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function toolbar_allowed()
{
    if (current_user_can('manage_options')) {
        return true;
    }
    if (!is_user_logged_in()) {
        return false;
    }
    return (bool)array_intersect((array)wp_get_current_user()->roles, lines(conf()['toolbar_roles']));
}
add_action('admin_bar_menu', function ($bar) {
    if (!toolbar_allowed()) {
        return;
    }
    $bar->add_node(['id' => 'edge-relay-local-clear','title' => __('Clear entire Page Cache', 'thinkio-labs-edge-relay-cdn'),'parent' => current_user_can('manage_options') ? 'edge-relay-cache' : false,'href' => add_query_arg('action', 'edge_relay_toolbar_confirm', admin_url('admin-post.php'))]);
    // The public toolbar runs outside wp-admin, where object controls are normally not loaded.
    if (!current_user_can('manage_options') || !(($GLOBALS['wp_object_cache'] ?? null) instanceof \EdgeRelay\Objects\Store)) { return; }
    require_once __DIR__.'/objects.php';
    if (\EdgeRelay\Objects\can_clear()) {
        $bar->add_node(['id'=>'edge-relay-objects-clear','parent'=>'edge-relay-cache',
            'title'=>is_multisite()?__('Clear Object Cache for all sites','thinkio-labs-edge-relay-cdn'):__('Clear entire Object Cache','thinkio-labs-edge-relay-cdn'),
            'href'=>add_query_arg('action','er_toolbar_objects_confirm',admin_url('admin-post.php'))]);
    }
}, 95);
add_action('admin_post_edge_relay_toolbar_confirm', function () {
    if (!toolbar_allowed()) {
        wp_die(esc_html__('Access denied.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 403]);
    }
    nocache_headers();
    $html = '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input name="action" type="hidden" value="edge_relay_toolbar_clear">' . wp_nonce_field('edge_relay_toolbar_clear', '_wpnonce', false, false) . '<p>' . esc_html__('Clear the Page Cache for this site? Saved pages will rebuild on future visits. Object Cache and the CDN cache will stay unchanged.', 'thinkio-labs-edge-relay-cdn') . '</p><button type="submit">' . esc_html__('Clear entire Page Cache', 'thinkio-labs-edge-relay-cdn') . '</button></form>';
    wp_die($html, 'Edge Relay', ['response' => 200,'back_link' => true]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed form markup with escaped URL and core nonce.
});
add_action('admin_post_edge_relay_toolbar_clear', function () {
    if (!toolbar_allowed()) {
        wp_die(esc_html__('Access denied.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 403]);
    }check_admin_referer('edge_relay_toolbar_clear');
    if (!clear_all('toolbar')) {
        wp_die(esc_html__('Could not clear the Page Cache. Try again.','thinkio-labs-edge-relay-cdn'),'', ['response'=>500,'back_link'=>true]);
    }
    wp_safe_redirect(current_user_can('manage_options') ? page_url('tools', 'history') : admin_url());
    exit;
});
function deactivate_current_site()
{
    wp_unschedule_hook('edge_relay_verify_bots');
    // A subsite can have a locally active companion that was not loaded in Network Admin.
    delete_option('ersp_login_aliases');
    deactivate();
}
function site_cleanup_jobs($network)
{
    if (!$network || !is_multisite()) {
        deactivate_current_site();
        return;
    }
    $offset = 0;
    do {
        $sites = get_sites(['network_id' => get_current_network_id(), 'fields' => 'ids', 'number' => 100, 'offset' => $offset]);
        foreach ($sites as $id) {
            switch_to_blog($id);
            try {
                deactivate_current_site();
            } finally {
                restore_current_blog();
            }
        }
        $offset += count($sites);
    } while (count($sites) === 100);
}
