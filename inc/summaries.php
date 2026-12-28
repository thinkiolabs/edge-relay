<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function state_label($on) {
    return $on ? __('On', 'thinkio-labs-edge-relay-cdn') : __('Off', 'thinkio-labs-edge-relay-cdn');
}

function summary_card($title, $rows, $feature_access = null) {
    echo '<section class="er-card er-summary"><h2>' . esc_html($title) . '</h2><dl>';
    foreach ($rows as $row) {
        [$label, $value] = $row;
        echo '<div><dt>' . esc_html($label) . '</dt><dd';
        if (isset($row[2])) {
            echo ' data-er-summary-job="' . esc_attr($row[2]) . '"';
        }
        echo '>' . esc_html($value) . '</dd></div>';
    }
    if ($feature_access !== null) {
        echo '<div><dt>' . esc_html($feature_access[0]) . '</dt><dd>';
        pro_badge($feature_access[1]);
        echo '</dd></div>';
    }
    echo '</dl></section>';
}

function provider_summary($names, $active, $tab) {
    $saved = \EdgeRelay\profile($tab);
    $proxy = 'cloudflare' === $tab && 'proxy' === $saved['mode'];
    $rows = [
        [__('Active provider', 'thinkio-labs-edge-relay-cdn'), $names[$active] ?? __('None selected', 'thinkio-labs-edge-relay-cdn')],
        [__('Saved delivery mode', 'thinkio-labs-edge-relay-cdn'), $proxy ? __('Proxied site', 'thinkio-labs-edge-relay-cdn') : __('Hostname rewriting', 'thinkio-labs-edge-relay-cdn')],
    ];
    if ($proxy) {
        $rows[] = [__('Asset URLs', 'thinkio-labs-edge-relay-cdn'), __('Keep original URLs', 'thinkio-labs-edge-relay-cdn')];
    } else {
        $host = $saved['alias'] ?: $saved['host'];
        $rows[] = [__('Saved delivery hostname', 'thinkio-labs-edge-relay-cdn'), $host ?: __('Not configured', 'thinkio-labs-edge-relay-cdn')];
    }
    summary_card(__('Provider summary', 'thinkio-labs-edge-relay-cdn'), $rows);
}

function section_summary($section, $tab, $cfg, $fields) {
    switch ($section) {
        case 'cache':
            $rows = [
                [__('Public page caching', 'thinkio-labs-edge-relay-cdn'), state_label($cfg['page'])],
                [__('Page Cache lifetime', 'thinkio-labs-edge-relay-cdn'), sprintf(
                    /* translators: %s is the cache lifetime in seconds. */
                    __('%s seconds', 'thinkio-labs-edge-relay-cdn'), number_format_i18n($cfg['ttl'])
                )],
                [__('Background preload', 'thinkio-labs-edge-relay-cdn'), job_snapshot('preload')[0], 'preload'],
            ];
            $title = __('Page Cache summary', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'speed':
            $html = $fields['html']['compact'][4];
            $css  = $fields['css']['css_min'][4];
            $rows = [
                [__('Minify HTML', 'thinkio-labs-edge-relay-cdn'), $fields['html']['minify_html'][4][$cfg['minify_html']] ?? $fields['html']['minify_html'][4]['off']],
                [__('HTML compaction', 'thinkio-labs-edge-relay-cdn'), $html[$cfg['compact']] ?? $html['off']],
                [__('CSS minification', 'thinkio-labs-edge-relay-cdn'), $css[$cfg['css_min']] ?? $css['off']],
                [__('JavaScript minification', 'thinkio-labs-edge-relay-cdn'), state_label($cfg['js_min'])],
            ];
            $title = __('Performance summary', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'media':
            $formats = $fields['images']['format'][4] ?? ['original' => $fields['images']['format'][3]];
            $rows = [
                [__('Library job', 'thinkio-labs-edge-relay-cdn'), job_snapshot('media')[0], 'media'],
                [__('Output format', 'thinkio-labs-edge-relay-cdn'), $formats[$cfg['format']] ?? $formats['original']],
                [__('Queue new uploads', 'thinkio-labs-edge-relay-cdn'), state_label($cfg['auto_media'])],
                [__('Lazy loading', 'thinkio-labs-edge-relay-cdn'), state_label($cfg['lazy'])],
            ];
            $title = __('Media summary', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'database':
            $cycles = $fields['schedule']['cleanup_cycle'][4] ?? cleanup_schedule_preview()['cleanup_cycle'][4];
            $next = wp_next_scheduled('edge_relay_db_job');
            $when = $next && 'off' !== $cfg['cleanup_cycle'] ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $next) : __('Not scheduled', 'thinkio-labs-edge-relay-cdn');
            $rows = [
                [__('Automatic cleanup', 'thinkio-labs-edge-relay-cdn'), $cycles[$cfg['cleanup_cycle']] ?? $cycles['off']],
                [__('Selected categories', 'thinkio-labs-edge-relay-cdn'), number_format_i18n(count(array_intersect(array_keys(categories()), lines($cfg['cleanup_ids']))))],
                [__('Next scheduled cleanup', 'thinkio-labs-edge-relay-cdn'), $when],
            ];
            $title = __('Database summary', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'security':
            $rows = [
                [__('Monitoring', 'thinkio-labs-edge-relay-cdn'), state_label($cfg['monitor'])],
                [__('Failed sign-in blocking', 'thinkio-labs-edge-relay-cdn'), state_label($cfg['monitor'] && $cfg['autoblock'])],
                [__('Manual IP rules enforced', 'thinkio-labs-edge-relay-cdn'), state_label(ip_rules_enabled($cfg))],
            ];
            $title = __('Security summary', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'tools':
            $rows = [
                [__('WordPress version', 'thinkio-labs-edge-relay-cdn'), get_bloginfo('version')],
                [__('PHP version', 'thinkio-labs-edge-relay-cdn'), PHP_VERSION],
                [__('Edge Relay version', 'thinkio-labs-edge-relay-cdn'), EDGE_RELAY_SUITE_VERSION],
            ];
            $title = __('Diagnostics summary', 'thinkio-labs-edge-relay-cdn');
            break;
        default:
            return;
    }
    $feature = pro_catalog()[$tab] ?? null;
    $access = null;
    if ($feature && $feature['section'] === $section) {
        $access = [$feature['name'], pro_feature_available($tab, $feature, registered_sections())];
    }
    if ($tab === 'security-alerts' && !empty($access[1])) {
        $alerts = (array) get_option('ersp_security_alerts', []);
        $status = empty($alerts['enabled']) ? state_label(false) : (
            wp_next_scheduled('ersp_security_alert_check') ? state_label(true) : __('Paused', 'thinkio-labs-edge-relay-cdn')
        );
        $rows[] = [$access[0], $status];
        $access = null;
    }
    if ($tab === 'delivery-watch' && !empty($access[1])) {
        $active = false;
        foreach ((array)(get_option('ersp_watch', [])['paths'] ?? []) as $path) {
            if (wp_next_scheduled('ersp_delivery_check', [$path])) { $active = true; break; }
        }
        $rows[] = [$access[0], $active ? __('Monitoring active', 'thinkio-labs-edge-relay-cdn') : __('No checks scheduled', 'thinkio-labs-edge-relay-cdn')];
        $access = null;
    }
    summary_card($title, $rows, $access);
}
