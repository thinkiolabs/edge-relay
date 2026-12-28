<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function server_examples()
{
    $asset = wp_parse_url(content_url('/cache/edge-relay/site-' . get_current_blog_id() . '/assets/'), PHP_URL_PATH);
    if (!is_string($asset) || !preg_match('~^/[a-zA-Z0-9_./-]+/$~D', $asset)) {
        return;
    }
    $c = conf();
    $age = (int)$c['browser'];
    $nginx = "location ^~ " . $asset . " {\n    location ~ \\.php(?:/|$) { return 404; }\n    try_files \$uri =404;\n    add_header Cache-Control \"public, max-age=" . $age . "\";\n}";
    echo '<h2>' . esc_html__('Generated asset headers', 'thinkio-labs-edge-relay-cdn') . '</h2><p>' . esc_html__('Apache reads the generated assets directory’s .htaccess after you save Browser delivery. On Nginx, this location block applies the configured browser lifetime to that directory. Review it against the active virtual host.', 'thinkio-labs-edge-relay-cdn') . '</p><pre>' . esc_html($nginx) . '</pre>';
    echo '<h2>' . esc_html__('Proxy response headers', 'thinkio-labs-edge-relay-cdn') . '</h2><p>' . esc_html__('Check your homepage for cache and proxy headers supplied by your host, Varnish or your CDN. The request goes to your own homepage.', 'thinkio-labs-edge-relay-cdn') . '</p>';
}
function probe_home()
{
    $url = home_url('/');
    if (!site_url_ok($url)) {
        return new \WP_Error('url', __('The homepage URL is invalid.', 'thinkio-labs-edge-relay-cdn'));
    }
    $r = wp_safe_remote_head($url, ['timeout' => 5,'redirection' => 0]);
    if (is_wp_error($r)) {
        return $r;
    }
    $parts = ['HTTP ' . wp_remote_retrieve_response_code($r)];
    foreach (['age','via','x-cache','x-varnish','server','cf-cache-status','x-edge-relay-cache','cache-control'] as $key) {
        $value = wp_remote_retrieve_header($r, $key);
        if (is_array($value)) {
            $value = implode(', ', $value);
        }
        if (is_string($value) && $value !== '') {
            $parts[] = $key . ' = ' . substr(sanitize_text_field($value), 0, 200);
        }
    }
    return implode(' · ', $parts);
}
