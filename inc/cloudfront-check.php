<?php
namespace EdgeRelay;
defined('ABSPATH') || exit;

/**
 * Only run for an administrator's explicit change to live CloudFront delivery.
 * Probe public static paths, never page HTML, visitor cookies or customer data.
 */
function cloudfront_delivery_check($id, $cfg) {
    if ('cloudfront' !== $id) {
        return true;
    }
    $host = $cfg['alias'] ?: $cfg['host'];
    if (!$host || is_wp_error(hostname($host))) {
        return new \WP_Error('cloudfront_hostname', __('Enter a valid CloudFront hostname first.', 'thinkio-labs-edge-relay-cdn'));
    }

    // Page exclusions apply to visitors, not to these individual file paths.
    $cfg['pages'] = '';
    $rules = runtime_profile($id, $cfg, '/');
    if (!$rules) {
        return true;
    }
    $samples = [
        [plugins_url('css/admin.css', EDGE_RELAY_SUITE_FILE), 'css', 'edge-relay-suite'],
        [includes_url('css/dashicons.min.css'), 'css', 'dashicons'],
        [includes_url('js/jquery/jquery.min.js'), 'js', 'jquery'],
        [plugins_url('js/admin.js', EDGE_RELAY_SUITE_FILE), 'js', 'er-positioned'],
    ];
    foreach ($samples as [$source, $type, $marker]) {
        $target = rewrite_url($source, $rules);
        if ($target === $source) {
            continue;
        }
        $path = wp_parse_url($target, PHP_URL_PATH);
        $response = wp_safe_remote_get($target, [
            'timeout' => 4,
            'redirection' => 0,
            'limit_response_size' => 8192,
            'headers' => ['Accept-Encoding' => 'identity'],
        ]);
        if (is_wp_error($response)) {
            $detail = __('HTTPS connection failed', 'thinkio-labs-edge-relay-cdn');
        } else {
            $status = (int) wp_remote_retrieve_response_code($response);
            $mime = strtolower(trim(explode(';', (string) wp_remote_retrieve_header($response, 'content-type'))[0]));
            $valid_type = 'css' === $type ? 'text/css' === $mime : in_array($mime, ['application/javascript', 'text/javascript', 'application/x-javascript', 'text/ecmascript', 'application/ecmascript'], true);
            $body = wp_remote_retrieve_body($response);
            if (200 === $status && $valid_type && false !== stripos($body, $marker) && '<' !== substr(ltrim($body), 0, 1)) {
                continue;
            }
            $detail = 200 === $status ? __('Unexpected file or content type', 'thinkio-labs-edge-relay-cdn') : 'HTTP ' . $status;
        }
        return new \WP_Error('cloudfront_delivery', sprintf(
            /* translators: 1: delivery hostname, 2: public asset path, 3: error description. */
            __('CloudFront could not serve %1$s%2$s (%3$s). Live settings are unchanged. Check the origin domain, DNS, HTTPS certificate and port, then try again.', 'thinkio-labs-edge-relay-cdn'),
            $host, $path, $detail
        ));
    }
    return true;
}

function cloudfront_check_hint() {
    echo '<p class="er-hint">' . esc_html__('Before switching on CloudFront or changing its live settings, Edge Relay checks eligible public CSS and JavaScript files over HTTPS. If a check fails, the current delivery settings stay in place.', 'thinkio-labs-edge-relay-cdn') . '</p>';
}
