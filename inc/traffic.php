<?php
/** Site-level traffic settings. Each form writes exactly one new option. */
namespace EdgeRelay\Traffic;
use EdgeRelay\Suite as Core;
use EdgeRelay\Identity;

defined('ABSPATH') || exit;

function panels() {
    return apply_filters('edge_relay_traffic_panels', [
        'identity' => [
            'title' => __('Visitor IP & crawlers', 'thinkio-labs-edge-relay-cdn'),
            'render' => 'EdgeRelay\\Identity\\render',
            'validate' => __NAMESPACE__ . '\\validate_identity',
        ],
    ]);
}

function validate_identity($data) {
    $next = Identity\validate($data);
    if (is_wp_error($next)) { return $next; }
    $ip = Identity\client_ip($next);
    if ($ip && $ip !== Core\current_ip() && in_array(Core\access_state($ip, Core\conf()), ['deny','temporary'], true)) {
        return new \WP_Error('access', __('This change would block your own connection. Check your IP rules and temporary blocks before saving.', 'thinkio-labs-edge-relay-cdn'));
    }
    return apply_filters('edge_relay_identity_check', $next, $ip);
}

function url($key) {
    return add_query_arg('traffic_panel', $key, Core\page_url('security', 'traffic'));
}

function revision($key) {
    return hash('sha256', wp_json_encode(get_option('edge_relay_traffic_' . $key, [])));
}

function screen($section, $tab) {
    if ('security' !== $section || 'traffic' !== $tab) { return; }
    $panels = panels();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selection.
    $key = isset($_GET['traffic_panel']) && is_string($_GET['traffic_panel']) ? sanitize_key(wp_unslash($_GET['traffic_panel'])) : 'identity';
    if (!isset($panels[$key])) { $key = 'identity'; }
    if (count($panels) > 1) {
        echo '<nav class="er-tabs er-subtabs" aria-label="' . esc_attr__('Traffic settings', 'thinkio-labs-edge-relay-cdn') . '">';
        foreach ($panels as $slug => $panel) {
            Core\tab_link(url($slug), $panel['title'], $key === $slug, false);
        }
        echo '</nav>';
    }
    if (defined('EDGE_RELAY_DISABLE_TRAFFIC') && EDGE_RELAY_DISABLE_TRAFFIC) {
        Core\admin_feedback('warning', __('Traffic controls are paused by EDGE_RELAY_DISABLE_TRAFFIC.', 'thinkio-labs-edge-relay-cdn'), __('Saved settings are retained. Existing IP and login rules still apply.', 'thinkio-labs-edge-relay-cdn'));
    }
    echo '<form class="er-stack" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="edge_relay_save_traffic"><input type="hidden" name="traffic_panel" value="' . esc_attr($key) . '">';
    echo '<input type="hidden" name="traffic_revision" value="' . esc_attr(revision($key)) . '">';
    wp_nonce_field('edge_relay_traffic_' . $key, '_wpnonce', false);
    call_user_func($panels[$key]['render']);
    echo '<div class="er-actions"><input type="hidden" name="traffic_complete" value="1"><button type="submit" class="button button-primary">' . esc_html__('Save traffic settings', 'thinkio-labs-edge-relay-cdn') . '</button></div></form>';
    if (count($panels) === 1) {
        echo '<p class="er-hint">' . esc_html__('Edge Relay Pro adds custom request limits, crawler controls and local country and network rules.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
}
add_action('edge_relay_settings_tab', __NAMESPACE__ . '\\screen', 10, 2);

function save($key, $panel, $data) {
    $lock = Core\acquire('settings', 30);
    if (!$lock) { return new \WP_Error('busy', __('Another settings save is in progress. Please retry.', 'thinkio-labs-edge-relay-cdn')); }
    try {
        $name = 'edge_relay_traffic_' . $key;
        // Refresh autoloaded settings under the same lock used by other saved policies.
        wp_cache_delete('alloptions', 'options');
        $old = Core\fresh_option($name, []);
        if ('1' !== ($data['traffic_complete'] ?? '') || revision($key) !== ($data['traffic_revision'] ?? '')) {
            return new \WP_Error('stale', __('The form was incomplete or the settings changed. Reload this page and try again.', 'thinkio-labs-edge-relay-cdn'));
        }
        $next = call_user_func($panel['validate'], $data);
        if (is_wp_error($next)) { return $next; }
        if (!is_array($next) || ($next !== $old && !update_option($name, $next, true))) {
            return new \WP_Error('write', __('Could not save traffic settings. Check the database connection.', 'thinkio-labs-edge-relay-cdn'));
        }
        return __('Traffic settings saved for this site.', 'thinkio-labs-edge-relay-cdn');
    } finally {
        Core\release('settings', $lock);
    }
}

function submit() {
    Core\require_manager();
    $key = isset($_POST['traffic_panel']) && is_string($_POST['traffic_panel']) ? sanitize_key(wp_unslash($_POST['traffic_panel'])) : '';
    $panels = panels();
    if (!isset($panels[$key])) {
        wp_die(esc_html__('Traffic settings unavailable.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>400]);
    }
    check_admin_referer('edge_relay_traffic_' . $key);
    // Each panel validates its own scalar fields and rejects malformed or incomplete lists.
    $valid = true;
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compare sanitized fields with raw values and reject differences before saving.
    $data = map_deep(wp_unslash($_POST), static function ($value) use (&$valid) {
        $clean = sanitize_textarea_field($value);
        if (!is_string($value) || $clean !== trim($value)) { $valid = false; }
        return $clean;
    });
    $result = $valid ? save($key, $panels[$key], $data)
        : new \WP_Error('changed', __('Check the form for encoded characters or markup. No changes were saved.', 'thinkio-labs-edge-relay-cdn'));
    $failed = is_wp_error($result);
    set_transient('er_notice_' . get_current_user_id(), [$failed ? 'error' : 'success', $failed ? $result->get_error_message() : $result], 90);
    wp_safe_redirect(url($key));
    exit;
}
add_action('admin_post_edge_relay_save_traffic', __NAMESPACE__ . '\\submit');
