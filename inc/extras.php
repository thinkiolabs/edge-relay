<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

add_filter('dynamic_sidebar_params', function ($params) {
    global $wp_registered_widgets;
    $cfg = conf();
    $id = $params[0]['widget_id'] ?? '';
    if (
        !$cfg['widgets'] || !in_array($id, lines($cfg['widget_ids']), true) || !eligible($cfg) ||
        preg_match('/cart|filter|login|account|recent.comments|session|nonce/i', $id) || empty($wp_registered_widgets[$id]['callback'])
    ) {
        return $params;
    }
    static $wrapped = [];
    if (isset($wrapped[$id])) {
        return $params;
    }$wrapped[$id] = true;
    $original = $wp_registered_widgets[$id]['callback'];
    $wp_registered_widgets[$id]['callback'] = function (...$args) use ($id, $original, $cfg) {
        $path = wp_parse_url(request_value('REQUEST_URI'), PHP_URL_PATH);
        $key = hash('sha256', wp_json_encode([epoch(),path_version($path),request_value('REQUEST_URI'),determine_locale(),wp_is_mobile(),$id,$args[0]['id'] ?? '',apply_filters('edge_relay_cache_variant', '')]));
        $file = cache_dir() . '/widgets/' . $key . '.php';
        $r = read_record($file);
        if ($r && $r['expires'] > time()) {
            echo $r['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Replay rendered public WordPress widget markup.
            return;
        }
        ob_start();
        try {
            $original(...$args);
            $html = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (is_string($html) && strlen($html) < 262144 && can_store($cfg, '<html>' . $html . '</html>')) {
            write_atomic($file, "<?php exit; __halt_compiler();\n" . wp_json_encode(['path' => $path,'type' => 'text/html','expires' => time() + $cfg['ttl']]) . "\n" . $html);
        }
        echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress widget callback output.
    };
    return $params;
});
function available_mobile_theme($slug)
{
    if (!is_string($slug) || $slug === '' || $slug[0] === '/' || false !== strpos($slug, '\\') || validate_file($slug) !== 0) { return ''; }
    $theme = wp_get_theme($slug);
    if (!$theme->exists() || $theme->errors()) { return ''; }
    return !is_multisite() || $theme->is_allowed('both', get_current_blog_id()) ? $slug : '';
}
function mobile_slug()
{
    $cfg = conf();
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || !$cfg['page'] || $cfg['mobile'] !== 'separate' || !$cfg['mobile_theme'] || !wp_is_mobile()) {
        return '';
    }
    return available_mobile_theme($cfg['mobile_theme']);
}
add_filter('stylesheet', function ($slug) {
    return mobile_slug() ?: $slug;
});
add_filter('template', function ($slug) {
    $mobile = mobile_slug();
    if (!$mobile) {
        return $slug;
    }$theme = wp_get_theme($mobile);
    return $theme->exists() ? $theme->get_template() : $slug;
});
add_action('admin_bar_menu', function ($bar) {
    if (!current_user_can('manage_options')) {
        return;
    }
    $bar->add_node(['id' => 'edge-relay-cache','title' => 'Edge Relay','href' => page_url('cache', 'delivery')]);
    $bar->add_node(['parent'=>'edge-relay-cache','id'=>'edge-relay-page-settings','title'=>__('Page Cache','thinkio-labs-edge-relay-cdn'),'href'=>page_url('cache','delivery')]);
    $bar->add_node(['parent'=>'edge-relay-cache','id'=>'edge-relay-object-settings','title'=>__('Object Cache','thinkio-labs-edge-relay-cdn'),'href'=>page_url('object-cache')]);
    $bar->add_node(['parent' => 'edge-relay-cache','id' => 'edge-relay-providers','title' => __('CDN providers', 'thinkio-labs-edge-relay-cdn'),'href' => \EdgeRelay\settings_url()]);
    $bar->add_node(['parent' => 'edge-relay-cache','id' => 'edge-relay-diag','title' => __('Diagnostics', 'thinkio-labs-edge-relay-cdn'),'href' => page_url('tools')]);
}, 90);
function editor_actions($actions, $post)
{
    if (current_user_can('manage_options') && $post->post_status === 'publish') {
        $path = wp_parse_url(get_permalink($post), PHP_URL_PATH);
        if (is_string($path)) {
            $actions['edge_relay_cache'] = '<a href="' . esc_url(add_query_arg('target', $path, page_url('cache', 'delivery'))) . '">' . esc_html__('Page cache controls', 'thinkio-labs-edge-relay-cdn') . '</a>';
        }
    }
    return $actions;
}
add_filter('post_row_actions', __NAMESPACE__ . '\\editor_actions', 20, 2);
add_filter('page_row_actions', __NAMESPACE__ . '\\editor_actions', 20, 2);
add_filter('media_row_actions', function ($actions, $post) {
    if (current_user_can('manage_options') && in_array(get_post_mime_type($post), ['image/png','image/jpeg'], true)) {
        $actions['edge_relay_media'] = '<a href="' . esc_url(add_query_arg('target', (int)$post->ID, page_url('media', 'images'))) . '">' . esc_html__('Image optimization', 'thinkio-labs-edge-relay-cdn') . '</a>';
    }return $actions;
}, 10, 2);
add_action('edge_relay_clear_local_cache', function () {
    clear_all('developer action');
});
add_action('edge_relay_clear_url', function ($url) {
    $url = local_page_url($url);
    if ($url) {
        clear_path($url);
    }
});
add_action('edge_relay_warm_url', __NAMESPACE__ . '\\queue_url');
add_action('init', __NAMESPACE__ . '\\schedule_jobs', 20);
function deactivate()
{
    wp_unschedule_hook('ersp_security_alert_check');
    delete_option('ersp_security_alert_state');
    delete_option('edge_relay_job_ersp_security_alert');
    foreach (['edge_relay_tick','edge_relay_daily','edge_relay_db_job','edge_relay_media_one','edge_relay_warm_one'] as $hook) {
        wp_unschedule_hook($hook);
    }
    delete_option('edge_relay_media_scan');
    delete_option('edge_relay_preload_job');
    delete_option('edge_relay_preload_stop');
    delete_transient('er_preload_current');
    update_option('edge_relay_cache_epoch', wp_generate_uuid4(), false);
}
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::add_command('edge-relay clear', function ($paths, $flags) {
        if (isset($flags['assets'])) {
            update_option('edge_relay_asset_epoch', wp_generate_uuid4(), false);
        }
        if (!$paths) {
            clear_all('WP-CLI');
        } else {
            foreach ($paths as $path) {
                if (ctype_digit($path)) {
                    $path = get_permalink((int)$path);
                }
                $url = local_page_url($path);
                if ($url) { clear_path($url); }
            }
        }
        \WP_CLI::success(__('Page Cache cleared. Object Cache and the CDN cache are unchanged.', 'thinkio-labs-edge-relay-cdn'));
    });
    \WP_CLI::add_command('edge-relay warm', function ($urls) {
        foreach ($urls as $url) {
            $url = local_page_url($url);
            if ($url) {
                queue_url($url);
            }
        } \WP_CLI::success(__('Eligible URLs queued.', 'thinkio-labs-edge-relay-cdn'));
    });
}
