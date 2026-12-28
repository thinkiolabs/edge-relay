<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

require_once __DIR__ . '/statistics-preview.php';

/** Descriptions of the separately installed Edge Relay Pro add-on. */
function pro_catalog() {
    return [
        'statistics' => ['section'=>'speed','name'=>__('Performance statistics', 'thinkio-labs-edge-relay-cdn'),'details'=>[__('Compare before and after checks, track Page Cache hits and review file sizes, image savings, alerts and scheduled reports with Pro.', 'thinkio-labs-edge-relay-cdn')]],
'headers' => ['section'=>'tools','name'=>__('Delivery check','thinkio-labs-edge-relay-cdn'),'details'=>[__('Check a public page and its sampled files for HTTP status, compression and browser cache settings.','thinkio-labs-edge-relay-cdn')]],
        'history' => ['section'=>'tools','name'=>__('Page Cache history','thinkio-labs-edge-relay-cdn'),'details'=>[__('Review the time, action and details of recent Page Cache events.','thinkio-labs-edge-relay-cdn')]],
        'delivery-watch' => ['section'=>'tools','name'=>__('Delivery monitoring','thinkio-labs-edge-relay-cdn'),'details'=>[__('Check selected public pages daily and email the administrator when delivery changes.','thinkio-labs-edge-relay-cdn')]],
        'script-advisor' => ['section'=>'speed','name'=>__('Render-blocking scripts','thinkio-labs-edge-relay-cdn'),'details'=>[__('Review blocking scripts on a public page, preview a page-specific change, and undo it.','thinkio-labs-edge-relay-cdn')]],
        'quick-setup' => ['section'=>'general','name'=>__('Quick Setup','thinkio-labs-edge-relay-cdn'),'details'=>[__('Preview and apply Basic, Enhanced or Maximum settings for speed, security or both, then restore the previous settings from Quick Setup.','thinkio-labs-edge-relay-cdn')]],
        'retention-days' => ['section'=>'security','name'=>__('Custom security history retention','thinkio-labs-edge-relay-cdn'),'details'=>[__('Free displays up to seven days of activity. In Pro, choose 1 to 90 days under Protection. Daily cleanup uses your saved period even while Pro is inactive.','thinkio-labs-edge-relay-cdn')]],
        'schedule' => ['section'=>'database','name'=>__('Scheduled cleanup','thinkio-labs-edge-relay-cdn'),'details'=>[__('In Pro, choose which items to clean daily or weekly.','thinkio-labs-edge-relay-cdn')]],
        'temporary-login' => ['section'=>'security','name'=>__('Temporary login URLs','thinkio-labs-edge-relay-cdn'),'details'=>[__('Create expiring links to the WordPress sign-in form. Revoke any link without changing the main login address.','thinkio-labs-edge-relay-cdn')]],
        'protection' => ['section'=>'security','name'=>__('Custom sign-in limits','thinkio-labs-edge-relay-cdn'),'details'=>[__('Free can block an IP for 30 minutes after 12 failed sign-ins in 15 minutes. Pro lets you change the attempt limit, counting period and block duration together under Protection.','thinkio-labs-edge-relay-cdn')]],
        'cdn-test' => [
            'section' => 'cdn',
            'name' => __('CDN delivery test', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Test a public page against a saved CDN profile before switching providers. Compare sampled images, stylesheets, scripts, fonts and videos from the origin and CDN.', 'thinkio-labs-edge-relay-cdn'),
                __('Find HTTP errors, unexpected content types, missing font CORS headers, MP4 byte-range problems and content differences that may indicate a staging or origin mismatch. This comparison requires a separate asset hostname.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'refresh' => [
            'section' => 'cache',
            'name' => __('Background Page Cache refresh', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Refresh eligible public pages as their cache entries approach expiry. Concurrent visitors share a queued refresh while the previous copy can be served for up to 60 seconds after expiry.', 'thinkio-labs-edge-relay-cdn'),
                __('Use with local page caching and WordPress cron. When the grace period ends, the next eligible request generates a fresh page.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'sizing' => [
            'section' => 'media',
            'name' => __('Image sizing', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Compare an image’s downloaded width with its displayed width on desktop and mobile, accounting for display pixel density.', 'thinkio-labs-edge-relay-cdn'),
                __('Generate a missing responsive size for an identified Media Library image and keep the original. WordPress can use the new size in responsive image markup.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'undo' => [
            'section' => 'database',
            'name' => __('Database rollback', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Undo an entire manual or scheduled Edge Relay cleanup within seven days. Restore original rows, IDs, metadata and relationships across all ten cleanup categories.', 'thinkio-labs-edge-relay-cdn'),
                __('If a newer edit conflicts, the entire restore stops to protect that edit. Recovery requires InnoDB and applies to cleanups performed while Pro is active.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'autoload' => [
            'section' => 'database',
            'name' => __('Autoload audit', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Measure how much option data WordPress loads at startup, compare the last 30 scans and inspect the 50 largest autoloaded options with estimated plugin ownership.', 'thinkio-labs-edge-relay-cdn'),
                __('Turn off autoload for an eligible plugin option while keeping its value. Restore its previous setting through Database rollback within seven days.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'security-reports' => [
            'section' => 'security',
            'name' => __('Security reports', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Find which missing pages get the most requests across IP addresses. Filter to paths requested by multiple IPs, inspect their counts or export a CSV without individual IP addresses.', 'thinkio-labs-edge-relay-cdn'),
                __('Review repeated failed sign-ins and automatic blocks over the period you keep. IP details and Requested paths remain available in Free under Activity.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'security-alerts' => [
            'section' => 'security',
            'name' => __('Email alerts', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Choose a recipient and set thresholds for failed sign-ins, automatic blocks, missing pages or rapid page requests.', 'thinkio-labs-edge-relay-cdn'),
                __('Set a counting period and a minimum interval between emails. Alerts start off and use activity already recorded by your site.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'advanced' => [
            'section' => 'security',
            'name' => __('Advanced protection', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Allowed networks. Permit an IPv4 or IPv6 range with one CIDR entry, such as 192.0.2.0/24.', 'thinkio-labs-edge-relay-cdn'),
                __('Blocked networks. Block a range such as 2001:db8:100::/48. An allowed address or network takes priority.', 'thinkio-labs-edge-relay-cdn'),
                __('IP rule tester. Enter an address to see which saved rules match it and whether the current policy allows or blocks it.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
        'advisories' => [
            'section' => 'security',
            'name' => __('Vulnerability alerts', 'thinkio-labs-edge-relay-cdn'),
            'details' => [
                __('Check installed plugin and theme versions against Patchstack on demand or daily. Review affected versions, available fixes and severity when the feed supplies them.', 'thinkio-labs-edge-relay-cdn'),
                __('Email the site administrator about new or changed findings. Scans require a paid Patchstack Threat Intelligence API key, sold separately by Patchstack.', 'thinkio-labs-edge-relay-cdn'),
            ],
        ],
    ];
}

function pro_feature_url($key, $feature) {
    if ($key === 'statistics' && !has_action('edge_relay_performance_dashboard')) { return page_url('pro') . '#er-sample-report'; }
    if ('temporary-login' === $key) { return page_url('security','hide-admin-login'); }
    if ($key === 'quick-setup') { return quick_url() . '#er-quick-setup'; }
    if ($key === 'retention-days') { return page_url('security','protection'); }
    if ($feature['section'] === 'cdn') {
        return \EdgeRelay\settings_url(\EdgeRelay\active() ?: 'cloudflare') . '#er-pro-delivery';
    }
    return page_url($feature['section'], $key);
}

function pro_feature_available($key, $feature, $registered) {
    if ('temporary-login' === $key) { return has_action('edge_relay_after_login_form') !== false; }
    if ($key === 'quick-setup') { return (bool)has_action('edge_relay_general_quick_setup'); }
    if (in_array($key, ['headers','history'], true)) { return has_action('edge_relay_settings_tab', __NAMESPACE__ . '\\pro_diagnostic_screen') !== false; }
    if (in_array($key, ['retention-days','protection'], true)) { return has_filter('edge_relay_security_fields') !== false; }
    if ($key === 'schedule') { return has_action('edge_relay_cleanup_schedule') !== false; }
    if ($feature['section'] === 'cdn') {
        return function_exists('EdgeRelay\\Pro\\delivery_run') && has_action('edge_relay_provider_tools');
    }
    return isset($registered[$feature['section']][1][$key]);
}

function pro_feature_details($feature) {
    echo '<ul class="er-feature-details">';
    foreach ($feature['details'] as $line) {
        echo '<li>' . esc_html($line) . '</li>';
    }
    echo '</ul>';
}

/** External links are fixed publisher destinations. No remote assets, site data or telemetry. */
function pro_site_link($fragment, $label, $class = '') {
    $url = apply_filters('edge_relay_pro_product_url', 'https://thinkiolabs.com/');
    if (!is_string($url) || wp_parse_url($url, PHP_URL_SCHEME) !== 'https' || !wp_parse_url($url, PHP_URL_HOST)) {
        return;
    }
    $url = explode('#', $url, 2)[0] . '#' . sanitize_key($fragment);
    echo '<a href="' . esc_url($url, ['https']) . '" class="' . esc_attr($class) . '" target="_blank" rel="noopener noreferrer">' . esc_html($label) . '<span class="screen-reader-text">' . esc_html__(' (opens in a new tab)', 'thinkio-labs-edge-relay-cdn') . '</span><span aria-hidden="true"> ↗</span></a>';
}

function pro_purchase_link() {
    pro_site_link('pricing', __('View Pro pricing', 'thinkio-labs-edge-relay-cdn'), 'button button-primary');
}

function pro_tour_link($key) {
    if (paid_maintenance() || has_action('edge_relay_general_quick_setup')) { return; }
    pro_site_link('demo-' . $key, __('See how it works', 'thinkio-labs-edge-relay-cdn'), 'er-tour-link');
}

function pro_example_strip() {
    $samples = [
        ['cdn-test', __('CDN delivery test', 'thinkio-labs-edge-relay-cdn'), __('Stylesheet', 'thinkio-labs-edge-relay-cdn'), __('Origin 200 → CDN 502', 'thinkio-labs-edge-relay-cdn'), __('Compare two CDN profiles', 'thinkio-labs-edge-relay-cdn')],
        ['undo', __('Database rollback', 'thinkio-labs-edge-relay-cdn'), __('Eligible cleanup', 'thinkio-labs-edge-relay-cdn'), __('130 records restored', 'thinkio-labs-edge-relay-cdn'), __('Try a sample restore', 'thinkio-labs-edge-relay-cdn')],
        ['formats', __('WebP and AVIF', 'thinkio-labs-edge-relay-cdn'), __('Sample photo', 'thinkio-labs-edge-relay-cdn'), __('1,200 KB → 360 KB', 'thinkio-labs-edge-relay-cdn'), __('Compare image formats', 'thinkio-labs-edge-relay-cdn')],
    ];
    echo '<section class="er-examples"><h2>' . esc_html__('Try Pro with sample data', 'thinkio-labs-edge-relay-cdn') . '</h2><p>' . esc_html__('These examples open on Thinkio Labs. They do not test your website or change its settings.', 'thinkio-labs-edge-relay-cdn') . '</p><div class="er-examples-grid">';
    foreach ($samples as $sample) {
        echo '<article><h3>' . esc_html($sample[1]) . '</h3><div class="er-example-data"><small>' . esc_html($sample[2]) . '</small><strong>' . esc_html($sample[3]) . '</strong></div>';
        pro_site_link('demo-' . $sample[0], $sample[4], 'er-tour-link');
        echo '</article>';
    }
    echo '</div></section>';
}

function pro_preview($key, $feature, $proxy_mode = false) {
    echo '<section class="er-card er-pro-feature"><header><h2>' . esc_html($feature['name']) . '</h2>';
    pro_badge();
    echo '</header>';
    pro_feature_details($feature);
    $security_example = in_array($key, ['security-reports', 'security-alerts'], true);
    if ($security_example) {
        $example = 'security-reports' === $key
            ? __('Example report. Of 14 missing page requests, 9 were for /old-pricing/ from 2 distinct IPs. Check old pricing links in your site menu and emails.', 'thinkio-labs-edge-relay-cdn')
            : __('Example alert. Email the administrator when the site records 12 failed sign-ins within 15 minutes. Wait at least one hour before sending another alert.', 'thinkio-labs-edge-relay-cdn');
        echo '<p class="er-inline-example">' . esc_html($example) . '</p>';
        if (has_action('edge_relay_general_quick_setup')) {
            echo '<p>' . esc_html__('Update Edge Relay Pro to 1.18.0 or later to use this feature.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        }
    }
    echo '<div class="er-pro-links">';
    if (!paid_maintenance() && !has_action('edge_relay_general_quick_setup')) {
        if (!$security_example) { pro_tour_link($key); }
        pro_purchase_link();
    }
    echo '<a href="' . esc_url(page_url('pro')) . '">' . esc_html__('View all Pro features', 'thinkio-labs-edge-relay-cdn') . '</a></div></section>';
}

function pro_catalog_screen() {
    require_manager();
    admin_header('pro', __('Pro features', 'thinkio-labs-edge-relay-cdn'));
    \EdgeRelay\Objects\report_preview();
    $registered = registered_sections();
    $groups = ['general' => __('Quick Setup','thinkio-labs-edge-relay-cdn'), 'cdn' => __('CDN', 'thinkio-labs-edge-relay-cdn')];
    foreach ($registered as $section => [$label]) {
        $groups[$section] = $label;
    }
    $by_section = [];
    $needs_addon = false;
    $available_count = 0;
    foreach (pro_catalog() as $key => $feature) {
        $feature['available'] = pro_feature_available($key, $feature, $registered);
        if ($feature['available']) { ++$available_count; }
        $needs_addon = $needs_addon || !$feature['available'];
        $by_section[$feature['section']][$key] = $feature;
    }
    echo '<div class="er-catalog-layout">';
    $show_examples = $needs_addon && !paid_maintenance() && !has_action('edge_relay_general_quick_setup');
    performance_sample_report();
    if ($show_examples) { pro_example_strip(); }
    echo '<div class="er-catalog-intro">';
    if ($needs_addon) {
        echo '<div class="er-pro-access"><p>' . esc_html__('Keep Edge Relay Free active. After purchase, assign this site in My Account and install its Pro ZIP alongside Free. Use Pro 1.11.0 or later for temporary login URLs.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        echo '<div class="er-pro-links">';
        if ($show_examples) { pro_purchase_link(); }
        if (current_user_can('activate_plugins')) {
            $installed = file_exists(WP_PLUGIN_DIR . '/edge-relay-security-pro/edge-relay-security-pro.php');
            if ($installed) {
                echo '<a class="button" href="' . esc_url(self_admin_url('plugins.php')) . '">' . esc_html__('Manage installed plugins', 'thinkio-labs-edge-relay-cdn') . '</a>';
            } elseif (current_user_can('install_plugins')) {
                echo '<a class="button" href="' . esc_url(self_admin_url('plugin-install.php?tab=upload')) . '">' . esc_html__('Upload your Pro ZIP', 'thinkio-labs-edge-relay-cdn') . '</a>';
            }
        }
        echo '</div></div>';
    }
    echo '<aside class="er-rail" aria-label="' . esc_attr__('Pro feature summary', 'thinkio-labs-edge-relay-cdn') . '">';
    summary_card(__('Pro feature summary', 'thinkio-labs-edge-relay-cdn'), [
        [__('Features in this add-on', 'thinkio-labs-edge-relay-cdn'), number_format_i18n(count(pro_catalog()))],
        [__('Available on this site', 'thinkio-labs-edge-relay-cdn'), number_format_i18n($available_count)],
    ]);
    echo '</aside></div>';
    echo '<div class="er-catalog-grid">';
    foreach ($groups as $section => $label) {
        $features = $by_section[$section] ?? [];
        if (!$features) { continue; }
        echo '<section class="er-catalog-section' . (count($features) > 1 ? ' er-catalog-wide' : '') . '"><h2>' . esc_html($label) . '</h2><div class="er-catalog-items">';
        foreach ($features as $key => $feature) {
            echo '<article class="er-card er-catalog-item"><header><h3><a href="' . esc_url(pro_feature_url($key, $feature)) . '">' . esc_html($feature['name']) . '</a></h3>';
            pro_badge($feature['available']);
            echo '</header>';
            pro_feature_details($feature);
            if ($show_examples && !in_array($key, ['statistics','temporary-login','security-reports','security-alerts'], true) && !$feature['available']) {
                echo '<div class="er-pro-links">';
                pro_tour_link($key);
                echo '</div>';
            }
            echo '</article>';
        }
        echo '</div></section>';
    }
    echo '</div></div></div>';
}
