<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function rest_key($req)
{
    $c = conf();
    if (contains_rule(request_value('HTTP_USER_AGENT'), $c['agents']) || ($c['mobile'] === 'bypass' && wp_is_mobile())) {
        return '';
    }
    if (!$c['page'] || !$c['rest_public'] || is_user_logged_in() || !empty($_COOKIE) || request_value('HTTP_AUTHORIZATION') || request_value('REDIRECT_HTTP_AUTHORIZATION') || request_value('PHP_AUTH_USER') || $req->get_method() !== 'GET' || $req->get_query_params() || $req->get_headers() && ($req->get_header('authorization') || $req->get_header('x_wp_nonce')) || (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE)) {
        return '';
    }
    if (!preg_match('~^/wp/v2/(posts|pages)/([1-9][0-9]*)$~D', $req->get_route(), $m)) {
        return '';
    }
    $p = get_post((int)$m[2]);
    if (!$p || $p->post_type !== ($m[1] === 'posts' ? 'post' : 'page') || $p->post_status !== 'publish' || $p->post_password !== '' || get_post_meta($p->ID, '_edge_relay_private', true)) {
        return '';
    }
    $path = wp_parse_url(get_permalink($p), PHP_URL_PATH);
    if (!$path || cache_rule_reason($path, $path, $c) || in_array($p->post_type, lines($c['types']), true) || apply_filters('edge_relay_skip_page_cache', false, $path)) {
        return '';
    }
    return 'er_rest_' . md5(wp_json_encode([epoch(),path_version($path),$p->ID,$p->post_modified_gmt,$c['mobile'] === 'separate' && wp_is_mobile(),determine_locale(),apply_filters('edge_relay_cache_variant', '')]));
}

/** Only the core single-post/page reader participates in the public REST cache. */
function is_core_rest_item_reader($handler)
{
    $callback = $handler['callback'] ?? null;
    return is_array($callback)
        && isset($callback[0], $callback[1])
        && is_object($callback[0])
        && get_class($callback[0]) === \WP_REST_Posts_Controller::class
        && $callback[1] === 'get_item';
}

add_filter('rest_dispatch_request', function ($result, $request, $route, $handler) {
    if ($result !== null || !is_core_rest_item_reader($handler)) {
        return $result;
    }
    $key = rest_key($request);
    if (!$key) {
        return $result;
    }$entry = get_transient($key);
    if ($entry instanceof \WP_REST_Response) {
        $entry->header('X-Edge-Relay-Cache', 'HIT');
        return $entry;
    }
    return $result;
}, 100, 4);
add_filter('rest_request_after_callbacks', function ($r, $handler, $req) {
    if (!($r instanceof \WP_REST_Response) || $r->get_status() !== 200 || !is_core_rest_item_reader($handler)) {
        return $r;
    }
    $key = rest_key($req);
    if (!$key) {
        return $r;
    }
    foreach ($r->get_headers() as $name => $value) {
        if (strtolower($name) === 'x-edge-relay-cache' || in_array(strtolower($name), ['set-cookie','vary','www-authenticate'], true) || ($name === 'Cache-Control' && preg_match('/private|no-store|no-cache/i', $value))) {
            return $r;
        }
    }
    $json = wp_json_encode($r->get_data());
    if (!is_string($json) || strlen($json) > 524288 || preg_match('/<form\b|_wpnonce|\bnonce\b|edge-relay-private/i', $json)) {
        return $r;
    }
    set_transient($key, $r, min(600, conf()['ttl']));
    $r->header('X-Edge-Relay-Cache', 'MISS');
    return $r;
}, 100, 3);

add_action('add_meta_boxes', function () {
    if (!current_user_can('manage_options')) {
        return;
    }
    foreach (get_post_types(['public' => true], 'names') as $type) {
        if ($type !== 'attachment') {
            add_meta_box('edge-relay-post', 'Edge Relay', __NAMESPACE__ . '\\post_box', $type, 'side');
        }
    }
});
function post_box($post)
{
    wp_nonce_field('edge_relay_post_' . $post->ID, 'edge_relay_post_token');
    echo '<label><input name="edge_relay_private" type="checkbox" value="1" ' . checked(get_post_meta($post->ID, '_edge_relay_private', true), '1', false) . '> ' . esc_html__('Exclude this page from Page Cache', 'thinkio-labs-edge-relay-cdn') . '</label>';
    if ($post->post_status === 'publish') {
        echo '<p><a href="' . esc_url(add_query_arg('target', wp_parse_url(get_permalink($post), PHP_URL_PATH), page_url('cache', 'preload'))) . '">' . esc_html__('Open page preload', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
    }
}
add_action('save_post', function ($id) {
    if (!current_user_can('manage_options') || !current_user_can('edit_post', $id) || wp_is_post_revision($id) || wp_is_post_autosave($id)) {
        return;
    }
    if (!isset($_POST['edge_relay_post_token']) || !is_string($_POST['edge_relay_post_token']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['edge_relay_post_token'])), 'edge_relay_post_' . $id)) {
        return;
    }
    if (isset($_POST['edge_relay_private'])) {
        update_post_meta($id, '_edge_relay_private', '1');
    } else {
        delete_post_meta($id, '_edge_relay_private');
    }
    $url = get_permalink($id);
    if ($url) {
        clear_path($url);
    }
});
add_action('pre_post_update', function ($id) {
    $cfg = conf();
    if ($cfg['page'] && get_post_status($id) === 'publish' && $cfg['update'] !== 'none') {
        refresh_post($id);
    }
});
add_action('widget_update_callback', function ($instance) {
    if (conf()['widgets']) {
        clear_all('widget changed');
    }return $instance;
});
foreach (['wp_update_nav_menu','elementor/core/files/clear_cache'] as $edge_relay_event) {
    add_action($edge_relay_event, function () {
        if (conf()['changes']) {
            clear_all('site configuration changed');
        }
    });
}
add_filter('edge_relay_cache_variant', function ($value) {
    $language = function_exists('pll_current_language') ? pll_current_language('slug') : apply_filters('wpml_current_language', ''); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Consume WPML's existing language filter.
    return [$value,is_string($language) ? $language : '',function_exists('is_amp_endpoint') && is_amp_endpoint()];
});
add_action('woocommerce_order_status_changed', function ($id) {
    if (!conf()['page'] || !conf()['commerce'] || !function_exists('wc_get_order')) {
        return;
    }
    $order = wc_get_order($id);
    if (!$order) {
        return;
    }foreach ($order->get_items() as $item) {
        if (is_callable([$item,'get_product_id'])) {
            refresh_post($item->get_product_id());
        }
    }
});
