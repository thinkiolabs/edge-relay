<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

// Only numeric release components enter the report. Vendor suffixes can contain hostnames.
function support_version($value) {
    return is_string($value) && preg_match('/^[0-9]{1,5}(?:\.[0-9]{1,5}){0,2}(?![0-9])/', $value, $match)
        ? $match[0] : __('unknown', 'thinkio-labs-edge-relay-cdn');
}

function support_platform() {
    global $wpdb;
    $software = request_value('SERVER_SOFTWARE');
    $web = __('unknown', 'thinkio-labs-edge-relay-cdn');
    foreach (['OpenLiteSpeed','LiteSpeed','nginx','Apache','Microsoft-IIS','Caddy'] as $name) {
        if (preg_match('~\b' . preg_quote($name, '~') . '(?:/([0-9.]+))?\b~i', $software, $match)) {
            $web = $name . (isset($match[1]) ? ' ' . support_version($match[1]) : '');
            break;
        }
    }
    $db = (string)$wpdb->db_server_info();
    $maria = stripos($db, 'MariaDB') !== false;
    $db_version = $maria ? preg_replace('/^5\.5\.5-/', '', $db) : $db;
    $extensions = array_filter(['curl','gd','imagick','mbstring','openssl','zlib'], 'extension_loaded');
    $memory = wp_convert_hr_to_bytes((string)ini_get('memory_limit'));
    return [
        /* translators: WordPress version, installation type. */
        sprintf(__('WordPress %1$s (%2$s)', 'thinkio-labs-edge-relay-cdn'), support_version(get_bloginfo('version')), is_multisite() ? __('multisite', 'thinkio-labs-edge-relay-cdn') : __('single site', 'thinkio-labs-edge-relay-cdn')),
        /* translators: PHP version, operating system, server software. */
        sprintf(__('PHP %1$s, OS %2$s, Web server %3$s', 'thinkio-labs-edge-relay-cdn'), support_version(PHP_VERSION), PHP_OS_FAMILY, $web),
        /* translators: Database name and version, or Pro version and activation status. */
        sprintf(__('%1$s %2$s', 'thinkio-labs-edge-relay-cdn'), ($maria ? 'MariaDB' : __('MySQL-compatible database', 'thinkio-labs-edge-relay-cdn')), support_version($db_version)),
        /* translators: memory limit and debug status. */
        sprintf(__('PHP memory limit: %1$s, WP debug: %2$s', 'thinkio-labs-edge-relay-cdn'), ($memory === -1 || $memory === PHP_INT_MAX ? __('unlimited', 'thinkio-labs-edge-relay-cdn') : (int)($memory / MB_IN_BYTES) . ' MiB'), WP_DEBUG ? __('on', 'thinkio-labs-edge-relay-cdn') : __('off', 'thinkio-labs-edge-relay-cdn')),

        /* translators: list of available extensions. */
        sprintf(__('PHP extensions: %s', 'thinkio-labs-edge-relay-cdn'), (implode(', ', $extensions) ?: __('none of those checked', 'thinkio-labs-edge-relay-cdn'))),
        /* translators: object cache and cron states. */
        sprintf(__('Persistent object cache: %1$s, WP-Cron on page loads: %2$s', 'thinkio-labs-edge-relay-cdn'), wp_using_ext_object_cache() ? __('on', 'thinkio-labs-edge-relay-cdn') : __('off', 'thinkio-labs-edge-relay-cdn'), (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) ? __('off', 'thinkio-labs-edge-relay-cdn') : __('on', 'thinkio-labs-edge-relay-cdn')),

    ];
}

function support_plugin_inventory() {
    // Use fixed product names only. A custom plugin's header or directory can identify a client.
    $known = [
        'litespeed-cache/litespeed-cache.php'=>'LiteSpeed Cache', 'wp-rocket/wp-rocket.php'=>'WP Rocket',
        'wp-super-cache/wp-cache.php'=>'WP Super Cache', 'w3-total-cache/w3-total-cache.php'=>'W3 Total Cache',
        'wp-fastest-cache/wpFastestCache.php'=>'WP Fastest Cache', 'autoptimize/autoptimize.php'=>'Autoptimize',
        'cloudflare/cloudflare.php'=>'Cloudflare', 'redis-cache/redis-cache.php'=>'Redis Object Cache',
        'wordfence/wordfence.php'=>'Wordfence', 'woocommerce/woocommerce.php'=>'WooCommerce',
        'elementor/elementor.php'=>'Elementor',
    ];
    $plugins = get_plugins();
    $active = 0;
    $recognized = [];
    $pro = null;
    foreach ($plugins as $file => $plugin) {
        $on = is_plugin_active($file);
        $active += (int)$on;
        if ($file === 'edge-relay-security-pro/edge-relay-security-pro.php' || ($plugin['TextDomain'] ?? '') === 'edge-relay-security-pro') {
            if ($on || null === $pro) {
                /* translators: Database name and version, or Pro version and activation status. */
                $pro = sprintf(__('%1$s %2$s', 'thinkio-labs-edge-relay-cdn'), support_version($plugin['Version']), $on ? __('active', 'thinkio-labs-edge-relay-cdn') : __('inactive', 'thinkio-labs-edge-relay-cdn'));
            }
        }
        if ($on && isset($known[$file])) { $recognized[] = $known[$file] . ' ' . support_version($plugin['Version']); }
    }
    return [
        /* translators: Free version and Pro installation details. */
        sprintf(__('Edge Relay %1$s active, Pro: %2$s', 'thinkio-labs-edge-relay-cdn'), support_version(EDGE_RELAY_SUITE_VERSION), $pro ?? __('not installed', 'thinkio-labs-edge-relay-cdn')),
        /* translators: active, inactive and must-use plugin counts. */
        sprintf(__('Plugins: %1$d active, %2$d inactive, %3$d must-use', 'thinkio-labs-edge-relay-cdn'), $active, count($plugins) - $active, count(get_mu_plugins())),
        /* translators: list of known plugins. */
        sprintf(__('Known active plugins: %s', 'thinkio-labs-edge-relay-cdn'), (implode(', ', $recognized) ?: __('none', 'thinkio-labs-edge-relay-cdn'))),
    ];
}

function support_cdn_status() {
    $names = \EdgeRelay\PROVIDERS + ['keycdn'=>'KeyCDN'];
    $selected = \EdgeRelay\active();
    $profiles = [];
    foreach (\EdgeRelay\providers() as $id => $label) {
        // Recognize a saved NSCDN profile without disclosing client-defined provider names.
        if (is_string($label) && strcasecmp(trim($label), 'NSCDN') === 0) { $names[$id] = 'NSCDN'; }
        if (\EdgeRelay\configured_provider($id)) { $profiles[] = $names[$id] ?? __('Custom CDN', 'thinkio-labs-edge-relay-cdn'); }
    }
    $provider = $selected ? ($names[$selected] ?? __('Custom CDN', 'thinkio-labs-edge-relay-cdn')) : __('none', 'thinkio-labs-edge-relay-cdn');
    $mode = __('no provider selected', 'thinkio-labs-edge-relay-cdn');
    if ($selected) {
        $profile = \EdgeRelay\profile($selected);
        $mode = ($selected === 'cloudflare' && $profile['mode'] === 'proxy') ? __('proxy', 'thinkio-labs-edge-relay-cdn') :
            (\EdgeRelay\configured_provider($selected) ? __('hostname configured', 'thinkio-labs-edge-relay-cdn') : __('hostname missing', 'thinkio-labs-edge-relay-cdn'));
    }
    return [
        /* translators: switch state, CDN provider and operating mode. */
        sprintf(__('CDN switch: %1$s, Selected: %2$s, Mode: %3$s', 'thinkio-labs-edge-relay-cdn'), (\EdgeRelay\enabled() ? __('on', 'thinkio-labs-edge-relay-cdn') : __('off', 'thinkio-labs-edge-relay-cdn')), $provider, $mode),
        /* translators: provider names. */
        sprintf(__('Configured profiles: %s', 'thinkio-labs-edge-relay-cdn'), (implode(', ', array_unique($profiles)) ?: __('none', 'thinkio-labs-edge-relay-cdn'))),
    ];
}

function support_report() {
    $cfg = conf();
    $switch = static function ($value) { return $value ? __('on', 'thinkio-labs-edge-relay-cdn') : __('off', 'thinkio-labs-edge-relay-cdn'); };
    $choice = static function ($value, $choices) { $labels = ['off'=>__('off', 'thinkio-labs-edge-relay-cdn'), 'basic'=>__('basic', 'thinkio-labs-edge-relay-cdn'), 'enhanced'=>__('enhanced', 'thinkio-labs-edge-relay-cdn'), 'maximum'=>__('maximum', 'thinkio-labs-edge-relay-cdn'), 'plus'=>__('plus', 'thinkio-labs-edge-relay-cdn'), 'shared'=>__('shared', 'thinkio-labs-edge-relay-cdn'), 'separate'=>__('separate', 'thinkio-labs-edge-relay-cdn'), 'bypass'=>__('bypass', 'thinkio-labs-edge-relay-cdn'), 'original'=>__('original', 'thinkio-labs-edge-relay-cdn'), 'webp'=>'WEBP', 'avif'=>'AVIF', 'daily'=>__('daily', 'thinkio-labs-edge-relay-cdn'), 'weekly'=>__('weekly', 'thinkio-labs-edge-relay-cdn')]; return in_array($value, $choices, true) ? ($labels[$value] ?? $value) : __('unknown', 'thinkio-labs-edge-relay-cdn'); };
    $sections = registered_sections();
    $available = [];
    $unavailable = [];
    foreach (pro_catalog() as $id => $feature) {
        if (pro_feature_available($id, $feature, $sections)) { $available[] = $id; }
        else { $unavailable[] = $id; }
    }
    $preload = preload_status((array)get_option('edge_relay_preload_job', []), $cfg);
    $categories = array_intersect(array_keys(categories()), lines($cfg['cleanup_ids']));
    $watch = (array)get_option('ersp_watch', []);
    $watch_count = in_array('delivery-watch', $available, true) ? count((array)($watch['paths'] ?? [])) : 0;
    $cache_directory = cache_dir();
    $cache_storage = is_dir($cache_directory) ? (wp_is_writable($cache_directory) ? __('writable', 'thinkio-labs-edge-relay-cdn') : __('not writable', 'thinkio-labs-edge-relay-cdn')) : __('not created', 'thinkio-labs-edge-relay-cdn');
    $rows = array_merge([__('Edge Relay support report', 'thinkio-labs-edge-relay-cdn')], support_platform(), support_plugin_inventory(), [''], support_cdn_status(), [
        /* translators: page cache state, lifetime in seconds and mobile behavior. */
        sprintf(__('Page cache: %1$s, Lifetime: %2$ds, Mobile: %3$s', 'thinkio-labs-edge-relay-cdn'), $switch($cfg['page']), absint($cfg['ttl']), $choice($cfg['mobile'], ['shared','separate','bypass'])),
        /* translators: preload switch, schedule and compression switch. */
        sprintf(__('Preload: %1$s (%2$s), Gzip: %3$s', 'thinkio-labs-edge-relay-cdn'), $switch($cfg['warm']), $preload, $switch($cfg['gzip'])),
        /* translators: cache path status and refresh state. */
        sprintf(__('Cache directory: %1$s, Background refresh: %2$s', 'thinkio-labs-edge-relay-cdn'), $cache_storage, $switch(in_array('refresh', $available, true) && !empty(get_option('ersp_refresh', [])['enabled']))),
        /* translators: HTML, CSS and JavaScript minification modes. */
        sprintf(__('HTML minification: %1$s, CSS minify: %2$s, JS minify: %3$s', 'thinkio-labs-edge-relay-cdn'), $choice($cfg['minify_html'], ['off','basic','enhanced','maximum']), $choice($cfg['css_min'], ['off','basic','plus']), $switch($cfg['js_min'])),
        /* translators: CSS and JS file selection modes. */
        sprintf(__('CSS scope: %1$s, JS scope: %2$s', 'thinkio-labs-edge-relay-cdn'), $cfg['css_all'] ? __('all', 'thinkio-labs-edge-relay-cdn') : __('selected', 'thinkio-labs-edge-relay-cdn'), $cfg['js_all'] ? __('all', 'thinkio-labs-edge-relay-cdn') : __('selected', 'thinkio-labs-edge-relay-cdn')),
        /* translators: lazy loading, automatic processing, image quality and file format. */
        sprintf(__('Media: lazy loading %1$s, optimize new uploads %2$s, quality %3$d, format %4$s', 'thinkio-labs-edge-relay-cdn'), $switch($cfg['lazy']), $switch($cfg['auto_media']), absint($cfg['quality']), $choice($cfg['format'], ['original','webp','avif'])),
        /* translators: event logging, days to keep logs, sign-in protection and IP rule enforcement. */
        sprintf(__('Security: recording %1$s, retention %2$d days, failed sign-in blocking %3$s, IP rules enforced %4$s', 'thinkio-labs-edge-relay-cdn'), $switch($cfg['monitor']), absint($cfg['retention']), $switch($cfg['autoblock']), $switch(ip_rules_enabled($cfg))),
        /* translators: attempt count, time window and suspension in minutes. */
        sprintf(__('Sign-in policy: %1$d attempts, %2$d min window, %3$d min block', 'thinkio-labs-edge-relay-cdn'), absint($cfg['threshold']), in_array('protection', $available, true) ? absint(apply_filters('edge_relay_login_window_minutes', 15)) : 15, absint($cfg['block_minutes'])),
        /* translators: cleanup schedule, number of categories and job status. */
        sprintf(__('Database cleanup: %1$s, selected categories %2$d, scheduled event %3$s', 'thinkio-labs-edge-relay-cdn'), $choice($cfg['cleanup_cycle'], ['off','daily','weekly']), count($categories), wp_next_scheduled('edge_relay_db_job') ? __('present', 'thinkio-labs-edge-relay-cdn') : __('absent', 'thinkio-labs-edge-relay-cdn')),
        /* translators: monitored page count. */
        sprintf(__('Delivery monitoring: %d pages configured', 'thinkio-labs-edge-relay-cdn'), $watch_count),
        /* translators: scan schedule status. */
        sprintf(__('Daily vulnerability scan: %s', 'thinkio-labs-edge-relay-cdn'), wp_next_scheduled('ersp_advisory_daily') ? __('present', 'thinkio-labs-edge-relay-cdn') : __('absent', 'thinkio-labs-edge-relay-cdn')),
        /* translators: list of available modules. */
        '' , sprintf(__('Pro features available: %s', 'thinkio-labs-edge-relay-cdn'), (implode(', ', $available) ?: __('none', 'thinkio-labs-edge-relay-cdn'))),
        /* translators: list of unavailable modules. */
        sprintf(__('Pro features unavailable: %s', 'thinkio-labs-edge-relay-cdn'), (implode(', ', $unavailable) ?: __('none', 'thinkio-labs-edge-relay-cdn'))),
    ]);
    return implode("\n", $rows);
}

function support_contact_screen() {
    $report = support_report();
    $mailto = 'mailto:support@thinkiolabs.com?subject=' . rawurlencode(__('Edge Relay support', 'thinkio-labs-edge-relay-cdn'));
    // These delimiters can appear literally in a mailto body (RFC 6068). Keep spaces and newlines encoded.
    $body = strtr(rawurlencode(str_replace("\n", "\r\n", $report)), ['%3A'=>':', '%2C'=>',', '%28'=>'(', '%29'=>')']);
    $with_report = $mailto . '&body=' . $body;
    $long_report = strlen($with_report) > 1950;
    wp_enqueue_script('edge-relay-support-contact', plugins_url('js/support-contact.js', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION, true);
    admin_header('support', __('Contact Us', 'thinkio-labs-edge-relay-cdn'), __('Email Thinkio Labs about an Edge Relay issue.', 'thinkio-labs-edge-relay-cdn'));
    ?>
    <div class="er-support"><p><a href="<?php echo esc_url(page_url('support')); ?>"><?php esc_html_e('Back to support articles', 'thinkio-labs-edge-relay-cdn'); ?></a></p>
    <section class="er-card er-support-section" data-er-contact>
        <h2><?php esc_html_e('Contact Thinkio Labs', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <p><?php esc_html_e('Email support@thinkiolabs.com. Tell us which tab you used, what you changed and what you saw. For example, “After I delayed the gallery script, the first tap on a photo did nothing. The second tap opened it.”', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <p><?php esc_html_e('You choose what to share and press Send in your email app. Support will see the sender address you use.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <h3><label for="er-support-report"><?php esc_html_e('Review your diagnostic report', 'thinkio-labs-edge-relay-cdn'); ?></label></h3>
        <p id="er-support-privacy"><?php esc_html_e('This report is prepared on your site. It shows software versions, settings and which features are available. It excludes IP addresses, site URLs, file paths, account details, credentials and activity logs. Read the preview to decide what you want to include.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <textarea readonly spellcheck="false" class="large-text code" id="er-support-report" rows="12" aria-describedby="er-support-privacy"><?php echo esc_textarea($report); ?></textarea>
        <?php if ($long_report) : ?>
            <p><?php esc_html_e('This report is long. To include it, copy it into your draft or attach the downloaded text file.', 'thinkio-labs-edge-relay-cdn'); ?></p>
            <p><a class="button button-primary" href="<?php echo esc_url($mailto); ?>"><?php esc_html_e('Open email draft', 'thinkio-labs-edge-relay-cdn'); ?></a></p>
        <?php else : ?>
            <p><a class="button button-primary" href="<?php echo esc_url($with_report); ?>"><?php esc_html_e('Open email draft with report', 'thinkio-labs-edge-relay-cdn'); ?></a>
                <a class="button" href="<?php echo esc_url($mailto); ?>"><?php esc_html_e('Email without report', 'thinkio-labs-edge-relay-cdn'); ?></a></p>
            <p><?php esc_html_e('Using webmail, or missing part of the report in your draft? Paste the preview into your message or attach the text file.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <?php endif; ?>
        <div data-er-contact-tools hidden><button type="button" class="button" data-er-copy><?php esc_html_e('Copy report', 'thinkio-labs-edge-relay-cdn'); ?></button>
            <button type="button" class="button" data-er-download><?php esc_html_e('Download report (.txt)', 'thinkio-labs-edge-relay-cdn'); ?></button>
            <span role="status" data-er-status data-copied="<?php esc_attr_e('Report copied.', 'thinkio-labs-edge-relay-cdn'); ?>" data-select="<?php esc_attr_e('Report selected. Use your device’s Copy command.', 'thinkio-labs-edge-relay-cdn'); ?>"></span></div>
    </section></div></div>
    <?php
}
