<?php
namespace EdgeRelay\Suite;
use EdgeRelay\Objects as OC;
defined('ABSPATH') || exit;

// Links always lead to a confirmation screen when JavaScript is unavailable.
add_action('admin_post_er_toolbar_objects_confirm', static function () {
    if (!OC\can_clear()) {
        wp_die(esc_html__('Access denied.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>403]);
    }
    nocache_headers();
    $title = is_multisite() ? __('Clear Object Cache for all sites?', 'thinkio-labs-edge-relay-cdn') : __('Clear entire Object Cache?', 'thinkio-labs-edge-relay-cdn');
    $form = '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="er_dashboard_clear_objects">' .
        wp_nonce_field('er_dashboard_clear_objects', '_wpnonce', false, false) .
        '<p>'.esc_html($title).'</p><p>'.esc_html__('Cached objects and transients will be cleared. Page Cache and CDN files will stay unchanged.', 'thinkio-labs-edge-relay-cdn').'</p>' .
        '<button type="submit" name="confirm" value="yes">'.esc_html__('Clear Object Cache','thinkio-labs-edge-relay-cdn').'</button></form>';
    wp_die($form, 'Edge Relay', ['response'=>200,'back_link'=>true]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed confirmation form, escaped labels and nonce.
});

function enqueue_clear_actions($screen = '') {
    if (!is_user_logged_in() || !toolbar_allowed()) { return; }
    $dashboard = is_admin() && in_array($screen, ['index.php','toplevel_page_thinkiolabs-edge-relay','edge-relay_page_thinkiolabs-edge-relay-object-cache'],true);
    if (!$dashboard && !is_admin_bar_showing()) { return; }
    $handle = 'edge-relay-quick-clear';
    wp_enqueue_script($handle, plugins_url('js/quick-clear.js', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION, ['in_footer' => true, 'strategy' => 'defer']);
    wp_enqueue_style($handle, plugins_url('css/quick-clear.css', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION);
    wp_localize_script($handle, 'edgeRelayClear', [
        'url'=>admin_url('admin-ajax.php'),
        'page'=>wp_create_nonce('edge_relay_quick_page'),
        'objects'=>current_user_can('manage_options') ? wp_create_nonce('edge_relay_quick_objects') : '',
        'network'=>is_multisite() ? __('Clear Object Cache for all sites on this installation?', 'thinkio-labs-edge-relay-cdn') : '',
        'busy'=>__('Clearing…','thinkio-labs-edge-relay-cdn'),
        'done'=>__('Cleared','thinkio-labs-edge-relay-cdn'),
        'error'=>__('Clear could not be confirmed. Refresh the page and check the cache status.','thinkio-labs-edge-relay-cdn'),
        'zero'=>number_format_i18n(0),
        'window'=>__('Since last clear','thinkio-labs-edge-relay-cdn'),
        /* translators: %s: number of saved public page copies. */
        'emptyPages'=>sprintf(__('%s pages cached','thinkio-labs-edge-relay-cdn'),number_format_i18n(0)),
    ]);
}
add_action('admin_enqueue_scripts', __NAMESPACE__.'\\enqueue_clear_actions');
add_action('wp_enqueue_scripts', __NAMESPACE__.'\\enqueue_clear_actions');

add_action('wp_ajax_edge_relay_quick_clear', static function () {
    if (request_value('REQUEST_METHOD') !== 'POST') {
        wp_send_json_error(__('This action requires a POST request.','thinkio-labs-edge-relay-cdn'),405);
    }
    $target = OC\posted('target');
    if (!in_array($target, ['objects','page'],true) || !check_ajax_referer('edge_relay_quick_'.$target,'_ajax_nonce',false)) {
        wp_send_json_error(__('Refresh the page before trying again.','thinkio-labs-edge-relay-cdn'),403);
    }
    if ($target === 'objects') {
        if (!OC\allowed()) { wp_send_json_error(__('Access denied.','thinkio-labs-edge-relay-cdn'),403); }
        [$ok,$message] = OC\clear_managed(true);
        if (!$ok) { wp_send_json_error($message,409); }
        wp_send_json_success(['message'=>$message, 'since'=>OC\clear_note_text(time())]);
    }
    if (!toolbar_allowed()) { wp_send_json_error(__('Access denied.','thinkio-labs-edge-relay-cdn'),403); }
    if (!clear_all('toolbar')) { wp_send_json_error(__('Could not clear the Page Cache. Try again.','thinkio-labs-edge-relay-cdn'),500); }
    wp_send_json_success(['message'=>__('Page Cache cleared. Object Cache and the CDN cache are unchanged.','thinkio-labs-edge-relay-cdn')]);
});
