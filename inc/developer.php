<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

add_action('rest_api_init', function () {
    register_rest_route('edge-relay/v1', '/cache/clear', [
        'methods' => \WP_REST_Server::CREATABLE,
        'permission_callback' => function () {
            return current_user_can('manage_options');
        },
        'args' => [
            'scope' => ['required' => true,'type' => 'string','enum' => ['page','all','assets']],
            'path' => ['type' => 'string','maxLength' => 2048],
        ],
        'callback' => function ($request) {
            $scope = $request->get_param('scope');
            $path = (string)$request->get_param('path');
            if ($scope === 'page') {
                $url = local_page_url($path);
                if (!$url || substr($path, 0, 1) !== '/' || strpos($path, '?') !== false) {
                    return new \WP_Error('edge_relay_path', __('Enter an absolute path on this site.', 'thinkio-labs-edge-relay-cdn'), ['status' => 400]);
                }
                clear_path($url);
                note('Page cleared via REST', wp_parse_url($url, PHP_URL_PATH));
            } else {
                clear_all('authenticated REST request');
                if ($scope === 'assets') {
                    update_option('edge_relay_asset_epoch', wp_generate_uuid4(), false);
                }
            }
            return rest_ensure_response(['cleared' => true,'scope' => $scope]);
        },
    ]);
});
add_action('woocommerce_product_object_updated_props', function ($product, $properties) {
    if (conf()['page'] && conf()['commerce'] && is_callable([$product,'get_id']) && array_intersect((array)$properties, ['price','regular_price','sale_price','stock_quantity','stock_status'])) {
        refresh_post($product->get_id());
    }
}, 10, 2);
add_filter('edge_relay_skip_page_cache', function ($skip) {
    if ($skip) {
        return true;
    }
    if (is_singular()) {
        $content = get_post_field('post_content', get_queried_object_id(), 'raw');
        if (is_string($content) && (has_shortcode($content, 'poll') || has_shortcode($content, 'ratings'))) {
            return true;
        }
    }
    // Mobile switching plugins can vary output using their own detection and session settings.
    return function_exists('wptouch_is_mobile_theme_showing') && wptouch_is_mobile_theme_showing();
});
