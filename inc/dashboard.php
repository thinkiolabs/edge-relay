<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

/** Replace only the success redirect of this plugin's first individual activation. */
function dashboard_activation($file, $marker) {
    $basename = plugin_basename($file);
    // Mark existing installations during an upgrade, before any later reactivation.
    add_action('admin_init', static function () use ($marker, $basename) {
        if (!is_network_admin() && !get_option($marker) && in_array($basename, (array) get_option('active_plugins', []), true)) {
            add_option($marker, 1, '', true);
        }
    });
    add_action('activated_plugin', static function ($activated, $network) use ($marker, $basename) {
        global $pagenow;
        if ($activated !== $basename || $network || !add_option($marker, 1, '', true)) { return; }
        // The activation marker is shared with the upgrade check above. Only a new Free install gets this card.
        if ('edge_relay_dashboard_activated' === $marker && false === get_option('edge_relay_suite', false)
            && !get_option('edge_relay_active', '') && !get_option('edge_relay_custom_names', [])) {
            add_option('edge_relay_welcome', 1, '', false);
        }
        if ('plugins.php' !== $pagenow || is_network_admin() || is_user_admin() || wp_doing_ajax() || wp_doing_cron()
            || (defined('WP_CLI') && WP_CLI) || !current_user_can('manage_options') || !current_user_can('activate_plugins')) { return; }
        if (!isset($_GET['_wpnonce']) || !is_string($_GET['_wpnonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'activate-plugin_' . $basename)
            || !isset($_GET['action'], $_GET['plugin']) || 'activate' !== $_GET['action'] || $basename !== $_GET['plugin']) { return; }
        add_filter('wp_redirect', static function ($url) {
            $success = self_admin_url('plugins.php?activate=true');
            if ($url === $success || 0 === strpos($url, $success . '&')) {
                return wp_validate_redirect(general_url(), $url);
            }
            return $url;
        });
    }, 10, 2);
}

function dashboard_inputs($panel, $specs) {
    $panels = [
        'protection' => ['monitor'=>'protection', 'autoblock'=>'protection'],
        'delivery' => ['page'=>'delivery'],
        'minify' => ['minify_html'=>'html', 'css_min'=>'css', 'js_min'=>'js'],
        'media' => ['lazy'=>'loading', 'auto_media'=>'images'],
    ];
    $fields = [];
    foreach (($panels[$panel] ?? []) as $key=>$tab) {
        if (!isset($specs[$tab][$key]) || !empty($specs[$tab][$key]['pro_only'])) { return []; }
        $fields[$key] = $specs[$tab][$key];
    }
    return $fields;
}

add_action('admin_post_edge_relay_dashboard', static function () {
    require_manager();
    if ('POST' !== request_value('REQUEST_METHOD')) { wp_die('', '', ['response'=>405]); }
    $panel = isset($_POST['panel']) && is_string($_POST['panel']) ? sanitize_key(wp_unslash($_POST['panel'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Used to verify the panel nonce immediately below.
    check_admin_referer('edge_relay_dashboard_' . $panel);
    general_done(clean_settings($panel, true));
});

function dashboard_link($url, $label, $class = '', $preview = false) {
    echo '<a class="' . esc_attr($class) . '" href="' . esc_url($url) . '">' . esc_html($label);
    if ($preview) { pro_link_badge(); }
    echo '</a>';
}
function dashboard_badge($label, $tone = '') {
    echo '<span class="erd-pill ' . esc_attr($tone) . '">' . esc_html($label) . '</span>';
}
function dashboard_row($title, $value, $tone = null, $detail = '') {
    echo '<div class="erd-row"><span>' . esc_html($title);
    if ('' !== $detail) { echo '<small>' . esc_html($detail) . '</small>'; }
    echo '</span><strong>';
    if (is_bool($value)) {
        dashboard_badge($value ? __('On', 'thinkio-labs-edge-relay-cdn') : __('Off', 'thinkio-labs-edge-relay-cdn'), $value ? 'erd-on' : '');
    } elseif (null !== $tone) {
        dashboard_badge($value, $tone);
    } else { echo esc_html($value); }
    echo '</strong></div>';
}
function dashboard_start($icon, $title, $note = '', $tone = '') {
    echo '<section class="erd-tile"><div class="erd-top"><h3><span aria-hidden="true" class="dashicons dashicons-' . esc_attr($icon) . '"></span>' . esc_html($title) . '</h3>';
    if ($note !== '') { dashboard_badge($note, $tone); }
    echo '</div>';
    $descriptions = [
        'database'=>__('Review old revisions, temporary data and deleted comments before deciding what to remove.', 'thinkio-labs-edge-relay-cdn'),
        'shield'=>Login\enabled() ? __('Your custom login address is active. Open Hide Admin Login to view or change it.', 'thinkio-labs-edge-relay-cdn') : __('Review sign-in attempts, temporary blocks and custom login settings.', 'thinkio-labs-edge-relay-cdn'),
        'editor-code'=>__('Minification removes extra spaces and comments to make files smaller. Test a page after changes.', 'thinkio-labs-edge-relay-cdn'),
        'archive'=>__('Reuse a saved public page between visits. A cache hit means WordPress served that copy.', 'thinkio-labs-edge-relay-cdn'),
        'cloud'=>__('CDN rewriting points eligible image, CSS and JavaScript URLs to your delivery hostname.', 'thinkio-labs-edge-relay-cdn'),
        'format-image'=>__('Lazy loading delays images until visitors scroll near them. Upload optimization compresses new images.', 'thinkio-labs-edge-relay-cdn'),
        'storage'=>__('Reuse WordPress data across requests, including visits that skip page caching.', 'thinkio-labs-edge-relay-cdn'),
    ];
    if (isset($descriptions[$icon])) { echo '<p class="ero-explain">' . esc_html($descriptions[$icon]) . '</p>'; }
    echo '<div class="erd-list">';
}
function dashboard_open($label, $title) {
    echo '<details class="erd-pop"><summary>' . esc_html($label) . '</summary><div class="erd-body"><h3>' . esc_html($title) . '</h3>';
}
function dashboard_close() {
    echo '</div></details>';
}
function dashboard_editor($panel, $label, $title, $cfg, $links) {
    dashboard_open($label, $title);
    echo '<form action="' . esc_url(admin_url('admin-post.php')) . '" method="post">';
    echo '<input type="hidden" name="action" value="edge_relay_dashboard"><input type="hidden" name="panel" value="' . esc_attr($panel) . '">';
    echo '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('edge_relay_dashboard_' . $panel)) . '">';
    $labels = [
        'monitor'=>__('Security monitoring', 'thinkio-labs-edge-relay-cdn'), 'autoblock'=>__('Sign-in protection', 'thinkio-labs-edge-relay-cdn'), 'page'=>__('Public page caching', 'thinkio-labs-edge-relay-cdn'),
        'minify_html'=>__('Minify HTML', 'thinkio-labs-edge-relay-cdn'), 'css_min'=>__('Minify CSS', 'thinkio-labs-edge-relay-cdn'), 'js_min'=>__('Minify JavaScript', 'thinkio-labs-edge-relay-cdn'),
        'lazy'=>__('Lazy loading', 'thinkio-labs-edge-relay-cdn'), 'auto_media'=>__('Optimize new uploads', 'thinkio-labs-edge-relay-cdn'),
    ];
    foreach (dashboard_inputs($panel, fields()) as $key=>$spec) {
        echo '<label class="erd-field"><span>' . esc_html($labels[$key]) . '</span>';
        if ('select' === $spec[0]) {
            echo '<select name="' . esc_attr($key) . '">';
            foreach ($spec[4] as $v=>$text) {
                echo '<option value="' . esc_attr($v) . '" ' . selected($cfg[$key], $v, false) . '>' . esc_html($text) . '</option>';
            }
            echo '</select>';
        } else {
            echo '<input name="' . esc_attr($key) . '" type="checkbox" value="1" ' . checked(true, $cfg[$key], false) . '>';
        }
        echo '</label>';
    }
    if ('protection' === $panel) {
        /* translators: 1 failure limit, 2 counting period in minutes, 3 block duration in minutes. */
        echo '<p>' . esc_html(sprintf(__('After %1$d failed sign-ins in %2$d minutes, block the source for %3$d minutes.', 'thinkio-labs-edge-relay-cdn'), $cfg['threshold'], apply_filters('edge_relay_login_window_minutes', 15), $cfg['block_minutes'])) . '</p>';
        echo '<p>' . esc_html__('Sign-in protection requires monitoring. Turning off monitoring stops automatic blocking. Enabling either setting makes existing IP rules follow monitoring. Review those rules before saving.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    } elseif ('minify' === $panel) {
        echo '<p>' . esc_html__('Your existing file selections and exclusions still apply. Check the affected pages after saving.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    } elseif ('delivery' === $panel) {
        if (empty($cfg['page'])) { page_cache_review(); }
        echo '<p>' . esc_html__('After enabling Page Cache, test a public page twice to check that the second visit uses the saved copy.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    } else {
        echo '<p>' . esc_html__('Lazy loading delays eligible images and frames. Upload optimization queues eligible new images for processing.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
    echo '<div class="erd-links">';
    foreach ($links as $href=>$text) { dashboard_link($href, $text); }
    echo '</div><button type="submit" class="button button-primary">' . esc_html__('Save changes', 'thinkio-labs-edge-relay-cdn') . '</button></form>';
    dashboard_close();
}

function dashboard_toolbar() {
    echo '<div class="erd-toolbar" data-close="' . esc_attr__('Close', 'thinkio-labs-edge-relay-cdn') . '"><span>' . esc_html(wp_parse_url(home_url('/'), PHP_URL_HOST)) . '</span><div class="erd-links">';
    \EdgeRelay\Objects\dashboard_clear_control();
    echo '<a class="button" id="er-quick-setup" href="' . esc_url(quick_url()) . '">' . esc_html__('Quick Setup', 'thinkio-labs-edge-relay-cdn') . '</a>';
    dashboard_link(page_url('tools','overview'), __('Diagnostics', 'thinkio-labs-edge-relay-cdn'), 'button');
    dashboard_open(__('All settings', 'thinkio-labs-edge-relay-cdn'), __('All settings', 'thinkio-labs-edge-relay-cdn'));
    echo '<nav class="erd-nav">';
    foreach (console_pages() as $key=>$name) {
        if ('general' !== $key) { dashboard_link('cdn' === $key ? \EdgeRelay\settings_url() : page_url($key), $name); }
    }
    echo '</nav>';
    dashboard_close();
    echo '</div></div>';
}

function dashboard_counts($counts) {
    global $wpdb;
    $names = categories();
    $tables = ['revisions'=>$wpdb->posts,'trash'=>$wpdb->posts,'comments'=>$wpdb->comments,'pings'=>$wpdb->comments,
        'transients'=>$wpdb->options,'postmeta'=>$wpdb->postmeta,'commentmeta'=>$wpdb->commentmeta,'usermeta'=>$wpdb->usermeta,
        'termmeta'=>$wpdb->termmeta,'relationships'=>$wpdb->term_relationships];
    if (!is_array($counts) || array_diff_key($names, $counts)) {
        echo '<p>' . esc_html__('Counts are unavailable. Open Database to retry.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        return;
    }
    $counts = array_map('absint', array_intersect_key($counts, $names));
    arsort($counts, SORT_NUMERIC);
    $top = array_slice(array_filter($counts), 0, 3, true);
    if (!$top) { echo '<p>' . esc_html__('No cleanup candidates found.', 'thinkio-labs-edge-relay-cdn') . '</p>'; }
    foreach ($top as $key=>$n) { dashboard_row($names[$key], number_format_i18n($n), null, $tables[$key]); }
    echo '<div class="erd-count-end">';
    /* translators: %d is the total number of cleanup categories. */
    dashboard_open(sprintf(__('See all %d categories', 'thinkio-labs-edge-relay-cdn'), count($names)), __('Database cleanup', 'thinkio-labs-edge-relay-cdn'));
    echo '<p>' . esc_html__('These are candidates for review. Some categories share a table. Back up your database before cleanup.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    foreach ($counts as $key=>$n) { dashboard_row($names[$key], number_format_i18n($n), null, $tables[$key]); }
    dashboard_link(page_url('database','cleanup'), __('Review cleanup', 'thinkio-labs-edge-relay-cdn'), 'button button-primary');
    dashboard_close();
    /* translators: %s is the count of records in all cleanup categories. */
    echo '<span>' . esc_html(sprintf(__('%s to review', 'thinkio-labs-edge-relay-cdn'), number_format_i18n(array_sum($counts)))) . '</span></div>';
}

add_action('wp_ajax_edge_relay_dashboard_counts', static function () {
    require_manager();
    check_ajax_referer('edge_relay_dashboard_counts');
    if ('POST' !== request_value('REQUEST_METHOD')) { wp_send_json_error('',405); }
    ob_start();
    dashboard_counts(candidate_counts());
    wp_send_json_success(ob_get_clean());
});

function dashboard_database($cfg) {
    $scheduled = paid_maintenance() && 'off' !== $cfg['cleanup_cycle'];
    $label = $scheduled ? ('daily' === $cfg['cleanup_cycle'] ? __('Daily', 'thinkio-labs-edge-relay-cdn') : __('Weekly', 'thinkio-labs-edge-relay-cdn')) : __('Manual', 'thinkio-labs-edge-relay-cdn');
    dashboard_start('database', __('Database', 'thinkio-labs-edge-relay-cdn'), $label, $scheduled ? 'erd-on' : '');
    $cached = get_transient('edge_relay_candidate_counts');
    if (is_array($cached)) { dashboard_counts($cached); }
    else {
        // The aggregate queries may join large metadata tables. Let the rest of the screen render first.
        echo '<div class="erd-check" data-counts="' . esc_attr(wp_create_nonce('edge_relay_dashboard_counts')) . '" data-error="' . esc_attr__('Counts are unavailable. Open Database to retry.', 'thinkio-labs-edge-relay-cdn') . '" role="status"><span>' . esc_html__('Open Database to review cleanup candidates.', 'thinkio-labs-edge-relay-cdn') . '</span><span hidden>' . esc_html__('Checking cleanup candidates…', 'thinkio-labs-edge-relay-cdn') . '</span></div>';
    }
    echo '</div><div class="erd-foot">';
    dashboard_link(page_url('database','cleanup'), __('Review cleanup', 'thinkio-labs-edge-relay-cdn'));
    if (paid_maintenance()) { dashboard_link(page_url('database','schedule'), __('Schedule', 'thinkio-labs-edge-relay-cdn')); }
    echo '</div></section>';
}

function dashboard_security($cfg) {
    dashboard_start('shield', __('Security', 'thinkio-labs-edge-relay-cdn'));
    dashboard_row(__('Hide Admin Login', 'thinkio-labs-edge-relay-cdn'), Login\enabled());
    dashboard_row(__('Security monitoring', 'thinkio-labs-edge-relay-cdn'), (bool) $cfg['monitor']);
    dashboard_row(__('Sign-in protection', 'thinkio-labs-edge-relay-cdn'), (bool) $cfg['autoblock']);
    $blocks = __('Inactive', 'thinkio-labs-edge-relay-cdn');
    if ($cfg['autoblock']) {
        global $wpdb;
        $blocks = __('Unavailable', 'thinkio-labs-edge-relay-cdn');
        if ('1' === get_option('edge_relay_security_schema')) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Count active sign-in blocks without reading IP addresses or creating tables.
            $n = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE scope=%s AND blocked_until>%d', $wpdb->prefix . 'edge_relay_limits', 'signin', time()));
            if (null !== $n) { $blocks = number_format_i18n((int) $n); }
        }
    }
    dashboard_row(__('Temporary sign-in blocks', 'thinkio-labs-edge-relay-cdn'), $blocks);
    echo '</div><div class="erd-foot">';
    dashboard_editor('protection', __('Configure security', 'thinkio-labs-edge-relay-cdn'), __('Security', 'thinkio-labs-edge-relay-cdn'), $cfg, [
        page_url('security','protection')=>__('Protection settings', 'thinkio-labs-edge-relay-cdn'),page_url('security','access')=>__('IP rules', 'thinkio-labs-edge-relay-cdn')]);
    dashboard_link(page_url('security','activity'), __('Activity', 'thinkio-labs-edge-relay-cdn'));
    echo '</div></section>';
}

function dashboard_overview() {
    $cfg = conf();
    $specs = fields();
    echo '<section id="er-getting-started" aria-labelledby="er-site-status"><h2 id="er-site-status">' . esc_html__('Site overview', 'thinkio-labs-edge-relay-cdn') . '</h2>';
    do_action('edge_relay_status_links');
    echo '<div class="erd-grid">';
    dashboard_security($cfg);
    $id = \EdgeRelay\active();
    $providers = \EdgeRelay\providers();
    $profile = $id ? \EdgeRelay\profile($id) : [];
    $proxy = 'cloudflare' === $id && 'proxy' === ($profile['mode'] ?? '');
    $host = !empty($profile['alias']) ? $profile['alias'] : ($profile['host'] ?? '');
    [$status, $rewriting] = cdn_delivery_status($id);
    dashboard_start('cloud', __('CDN delivery', 'thinkio-labs-edge-relay-cdn'));
    dashboard_row(__('Status', 'thinkio-labs-edge-relay-cdn'), $status, $rewriting ? 'erd-on' : '');
    dashboard_row(__('Provider', 'thinkio-labs-edge-relay-cdn'), $providers[$id] ?? __('None selected', 'thinkio-labs-edge-relay-cdn'));
    if (!$proxy && $host) { dashboard_row(__('CDN hostname', 'thinkio-labs-edge-relay-cdn'), $host); }
    echo '</div><div class="erd-foot">';
    dashboard_link(\EdgeRelay\settings_url(), __('Configure CDN', 'thinkio-labs-edge-relay-cdn'));
    dashboard_link(page_url('tools','headers'), __('Delivery check', 'thinkio-labs-edge-relay-cdn'), '', !function_exists(__NAMESPACE__ . '\\delivery_readings'));
    echo '</div></section>';

    dashboard_start('archive', __('Page Cache', 'thinkio-labs-edge-relay-cdn'));
    dashboard_row(__('Public page caching', 'thinkio-labs-edge-relay-cdn'), (bool) $cfg['page']);
    /* translators: %s is the cache lifetime in seconds. */
    dashboard_row(__('Page Cache lifetime', 'thinkio-labs-edge-relay-cdn'), sprintf(__('%s seconds', 'thinkio-labs-edge-relay-cdn'), number_format_i18n($cfg['ttl'])));
    $test = get_transient('edge_relay_last_cache_test_' . get_current_user_id());
    dashboard_row(__('Last Page Cache test', 'thinkio-labs-edge-relay-cdn'), $test[0] ?? __('No recent test', 'thinkio-labs-edge-relay-cdn'), null, !empty($test[1]) ? wp_date('M j, H:i',$test[1]) : '');
    echo '</div><div class="erd-foot">';
    dashboard_editor('delivery', __('Page Cache settings', 'thinkio-labs-edge-relay-cdn'), __('Page Cache', 'thinkio-labs-edge-relay-cdn'), $cfg, [page_url('cache','delivery')=>__('Page Cache', 'thinkio-labs-edge-relay-cdn'),page_url('cache','rules')=>__('Exclusions', 'thinkio-labs-edge-relay-cdn')]);
    dashboard_link(page_url('cache','cache-test'), __('Test Page Cache', 'thinkio-labs-edge-relay-cdn'));
    echo '</div></section>';

    dashboard_start('editor-code', __('File optimization', 'thinkio-labs-edge-relay-cdn'));
    foreach (['html'=>__('Minify HTML', 'thinkio-labs-edge-relay-cdn'), 'css'=>__('Minify CSS', 'thinkio-labs-edge-relay-cdn')] as $type=>$name) {
        $key = 'html' === $type ? 'minify_html' : 'css_min';
        $choices = $specs[$type][$key][4];
        $v = $cfg[$key];
        dashboard_row($name, $choices[$v] ?? __('Unknown', 'thinkio-labs-edge-relay-cdn'), 'off' !== $v && isset($choices[$v]) ? 'erd-on' : '');
    }
    dashboard_row(__('Minify JavaScript', 'thinkio-labs-edge-relay-cdn'), (bool) $cfg['js_min']);
    echo '<p hidden data-er-last-html class="er-hint"></p>';
    echo '</div><div class="erd-foot">';
    dashboard_editor('minify', __('Edit minification', 'thinkio-labs-edge-relay-cdn'), __('File optimization', 'thinkio-labs-edge-relay-cdn'), $cfg, [
        page_url('speed','html')=>__('HTML output', 'thinkio-labs-edge-relay-cdn'),page_url('speed','css')=>__('CSS & fonts', 'thinkio-labs-edge-relay-cdn'),page_url('speed','js')=>__('JavaScript', 'thinkio-labs-edge-relay-cdn')]);
    dashboard_open(__('Test page', 'thinkio-labs-edge-relay-cdn'), __('Test page optimization', 'thinkio-labs-edge-relay-cdn'));
    html_test_card(true);
    dashboard_close();
    echo '</div></section>';

    dashboard_start('format-image', __('Images & media', 'thinkio-labs-edge-relay-cdn'));
    dashboard_row(__('Lazy loading', 'thinkio-labs-edge-relay-cdn'), (bool) $cfg['lazy']);
    dashboard_row(__('Optimize new uploads', 'thinkio-labs-edge-relay-cdn'), (bool) $cfg['auto_media']);
    dashboard_row(__('Existing images', 'thinkio-labs-edge-relay-cdn'), __('Manual review', 'thinkio-labs-edge-relay-cdn'));
    echo '</div><div class="erd-foot">';
    dashboard_editor('media', __('Media settings', 'thinkio-labs-edge-relay-cdn'), __('Images & media', 'thinkio-labs-edge-relay-cdn'), $cfg, [
        page_url('media','loading')=>__('Lazy loading', 'thinkio-labs-edge-relay-cdn'),page_url('media','images')=>__('Image optimization', 'thinkio-labs-edge-relay-cdn')]);
    dashboard_link(admin_url('upload.php'), __('Open library', 'thinkio-labs-edge-relay-cdn'));
    echo '</div></section>';
    dashboard_database($cfg);
    echo '</div>';
    echo '<div class="ero-layer">';
    \EdgeRelay\Objects\card();
    echo '</div></section>';
}

function dashboard_tools() {
    $pro = paid_maintenance();
    echo '<section class="erd-tools"><h2>' . esc_html($pro ? __('Pro shortcuts', 'thinkio-labs-edge-relay-cdn') : __('More tools', 'thinkio-labs-edge-relay-cdn')) . '</h2><div class="erd-links">';
    do_action('edge_relay_dashboard_shortcuts');
    if ($pro) {
        dashboard_link(page_url('tools','delivery-watch'), __('Delivery monitoring', 'thinkio-labs-edge-relay-cdn'), 'button');
        dashboard_link(page_url('database','schedule'), __('Scheduled cleanup', 'thinkio-labs-edge-relay-cdn'), 'button');
        dashboard_link(page_url('database','undo'), __('Database rollback', 'thinkio-labs-edge-relay-cdn'), 'button');
    } else {
        dashboard_link(page_url('cache','rules'), __('Page Cache exclusions', 'thinkio-labs-edge-relay-cdn'), 'button');
        dashboard_link(page_url('pro') . '#er-sample-report', __('Sample Pro report', 'thinkio-labs-edge-relay-cdn'), 'button');
        if (get_option('edge_relay_hidden_stats_' . get_current_user_id())) {
            general_form('edge_relay_hide_stats');
            echo '<button name="restore_preview" value="1" class="button" type="submit">' . esc_html__('Restore preview', 'thinkio-labs-edge-relay-cdn') . '</button></form>';
        }
    }
    dashboard_link(page_url('security','activity'), __('Security activity', 'thinkio-labs-edge-relay-cdn'), 'button');
    dashboard_link(page_url('security','hide-admin-login'), __('Hide Admin Login', 'thinkio-labs-edge-relay-cdn'), 'button');
    if (!$pro) { dashboard_link(page_url('pro'), __('View all Pro features', 'thinkio-labs-edge-relay-cdn')); }
    echo '</div></section>';
}
