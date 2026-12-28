<?php
/**
 * Remember the transfer notice for one site, administrator and assignment.
 * Neither the assignment token nor its identifier is sent to the browser.
 */
defined('ABSPATH') || exit;

return static function ($client) {
    $assignment = hash_file('sha256', $client);
    if (!$assignment) {
        return;
    }
    $meta = 'thinkio_transfer_notice_' . get_current_blog_id();
    $action = 'thinkio_dismiss_transfer';
    $nonce_action = $action . '_' . $meta . '_' . $assignment;
    $dismissed = static function () use ($assignment, $meta) {
        return get_user_meta(get_current_user_id(), $meta, true) === $assignment;
    };
    add_action('wp_ajax_' . $action, static function () use ($nonce_action, $meta, $assignment, $dismissed) {
        $method = isset($_SERVER['REQUEST_METHOD']) ? sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD'])) : '';
        if ('post' !== $method || !current_user_can('activate_plugins') || !check_ajax_referer($nonce_action, 'nonce', false)) {
            wp_send_json_error(null, 403);
        }
        if (!$dismissed()) {
            update_user_meta(get_current_user_id(), $meta, $assignment);
        }
        if (!$dismissed()) {
            wp_send_json_error(null, 500);
        }
        wp_send_json_success();
    });
    add_action('admin_enqueue_scripts', static function () use ($dismissed, $nonce_action, $action) {
        if (!current_user_can('activate_plugins')) {
            return;
        }
        wp_enqueue_script('thinkio-transfer-notice', plugins_url('transfer-notice.js', __FILE__), [], EDGE_RELAY_SUITE_VERSION, false);
        wp_localize_script('thinkio-transfer-notice', 'thinkioTransferNotice', [
            'message' => __('This Edge Relay Pro license was transferred to another site. To use Pro here again, install a download assigned to this site from My Account.', 'thinkio-labs-edge-relay-cdn'),
            'dismissed' => $dismissed() ? 'yes' : 'no',
            'action' => $action,
            'nonce' => wp_create_nonce($nonce_action),
            'url' => admin_url('admin-ajax.php'),
            'close' => __('Dismiss this notice.', 'thinkio-labs-edge-relay-cdn'),
            'retry' => __('Could not save your preference. Refresh the page and try again.', 'thinkio-labs-edge-relay-cdn'),
        ]);
    });
};
