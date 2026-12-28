<?php
namespace EdgeRelay\Suite;
use EdgeRelay\Objects;
defined('ABSPATH') || exit;

function general_url() {
    return admin_url('admin.php?page=thinkiolabs-edge-relay');
}

function general_form($action) {
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="er-stack">';
    echo '<input type="hidden" name="action" value="' . esc_attr($action) . '">';
    echo '<input type="hidden" name="_wpnonce" id="' . esc_attr(wp_unique_id('er-general-nonce-')) . '" value="' . esc_attr(wp_create_nonce($action)) . '">';
    wp_referer_field();
}

function general_done($result) {
    set_transient('er_notice_' . get_current_user_id(), is_wp_error($result) ? ['error',$result->get_error_message()] : ['success',$result], 90);
    wp_safe_redirect(general_url());
    exit;
}

function getting_started() {
    if (!get_option('edge_relay_welcome', false) || get_option('edge_relay_start_undo', false)
        || get_option('edge_relay_setup_undo', false) || conf()['page'] || get_option('edge_relay_active', '')) {
        return;
    }
    ?>
    <section class="er-welcome" aria-labelledby="er-welcome-title">
        <div class="er-welcome-head">
            <h2 id="er-welcome-title"><?php esc_html_e('Getting Started', 'thinkio-labs-edge-relay-cdn'); ?></h2>
            <?php general_form('edge_relay_dismiss_welcome'); ?>
                <button type="submit" class="button-link"><?php esc_html_e('Dismiss guide', 'thinkio-labs-edge-relay-cdn'); ?></button>
            </form>
        </div>
        <p><?php esc_html_e('Start with one public page. You can use Page Cache without a CDN, Redis or a Pro license.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <ol>
            <li><strong><?php esc_html_e('Check your site', 'thinkio-labs-edge-relay-cdn'); ?></strong>
            <?php esc_html_e('Ask your host if page caching is already on. Exclude private pages such as bookings and accounts.', 'thinkio-labs-edge-relay-cdn'); ?></li>
            <li><strong><?php esc_html_e('Review your choices', 'thinkio-labs-edge-relay-cdn'); ?></strong>
            <?php esc_html_e('Open Quick Setup and choose Speed up repeat visits. Review the changes before applying them.', 'thinkio-labs-edge-relay-cdn'); ?></li>
            <li><strong><?php esc_html_e('Test a public page', 'thinkio-labs-edge-relay-cdn'); ?></strong>
            <?php esc_html_e('Use Test Page Cache to check the result. You can undo the last guided setup in Quick Setup.', 'thinkio-labs-edge-relay-cdn'); ?></li>
        </ol>
        <div class="er-welcome-links">
            <a class="button button-primary" href="<?php echo esc_url(quick_url()); ?>"><?php esc_html_e('Open Quick Setup', 'thinkio-labs-edge-relay-cdn'); ?></a>
            <a href="<?php echo esc_url(page_url('cache','rules')); ?>"><?php esc_html_e('Review exclusions', 'thinkio-labs-edge-relay-cdn'); ?></a>
        </div>
    </section>
    <?php
}

add_action('admin_post_edge_relay_dismiss_welcome', static function () {
    require_manager();
    if (request_value('REQUEST_METHOD') !== 'POST') {
        wp_die(esc_html__('POST required.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>405]);
    }
    check_admin_referer('edge_relay_dismiss_welcome');
    delete_option('edge_relay_welcome');
    wp_safe_redirect(general_url());
    exit;
});

function general_landing() {
    require_manager();
    // Older provider bookmarks used the top-level menu slug.
    if (isset($_GET['provider'])) { \EdgeRelay\screen(); return; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only compatibility routing; the CDN screen validates the provider.
    // Existing Pro versions return the review token to the original dashboard.
    if (isset($_GET['review'])) { quick_landing(); return; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing. Pro checks the current user's review token.
    admin_header('general', __('Dashboard','thinkio-labs-edge-relay-cdn'));
    workspace_notice();
    // The reset may have just disabled the service that stored ordinary transients.
    $notice_key = 'edge_relay_reset_result_' . get_current_user_id();
    $reset = get_option($notice_key);
    if (is_array($reset)) {
        delete_option($notice_key);
        if (isset($reset[0],$reset[1],$reset[2]) && $reset[2] >= time() - 120) {
            admin_feedback($reset[0],$reset[1],'',true);
        }
    }
    \EdgeRelay\Objects\dashboard_feedback();
    echo '<div class="er-stack er-general">';
    dashboard_toolbar();
    getting_started();
    if (!has_action('edge_relay_dashboard_status')) { performance_dashboard(); }
    dashboard_overview();
    if (has_action('edge_relay_dashboard_status')) {
        do_action('edge_relay_dashboard_status');
        performance_dashboard();
    }
    dashboard_tools();
    echo '<section class="er-card er-operations er-deep"><h2>' . esc_html__('System information','thinkio-labs-edge-relay-cdn') . '</h2>';
    echo '<p>WordPress ' . esc_html(get_bloginfo('version')) . ' · PHP ' . esc_html(PHP_VERSION) . '</p>';
    echo '<p>' . esc_html__('Page Cache lifetime in seconds','thinkio-labs-edge-relay-cdn') . ' · ' . esc_html(number_format_i18n(conf()['ttl'])) . '</p>';
    echo '<a href="' . esc_url(page_url('tools','server')) . '">' . esc_html__('Server & proxy','thinkio-labs-edge-relay-cdn') . '</a></section>';
    echo '</div></div>';
}

function quick_setup_panel($available) {
    $description = __('Start with Speed only or choose Security only or Speed and security. Review the exact changes before applying a preset.','thinkio-labs-edge-relay-cdn');
    if ($available) {
        echo '<section class="er-card er-operations" id="er-quick-setup" aria-labelledby="er-setup-title"><h2 id="er-setup-title">' . esc_html__('Pro presets','thinkio-labs-edge-relay-cdn') . '</h2>';
        do_action('edge_relay_general_quick_setup');
        echo '<details><summary>' . esc_html__('Compare presets','thinkio-labs-edge-relay-cdn') . '</summary>';
    } else {
        echo '<section class="er-optional-setup" id="er-quick-setup" aria-labelledby="er-setup-title"><details><summary id="er-setup-title">' . esc_html__('Compare Quick Setup presets','thinkio-labs-edge-relay-cdn') . ' ';
        pro_badge();
        echo '</summary>';
        echo '<p>' . esc_html($description) . '</p>';
    }
    echo '<p>' . esc_html__('The asterisk (*) includes all eligible local files of that type. Existing exclusions still apply.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    grid([__('Setting', 'thinkio-labs-edge-relay-cdn'),__('Basic', 'thinkio-labs-edge-relay-cdn'),__('Enhanced', 'thinkio-labs-edge-relay-cdn'),__('Maximum', 'thinkio-labs-edge-relay-cdn')], [
        [__('HTML compaction / Minify HTML', 'thinkio-labs-edge-relay-cdn'),__('Basic / Basic', 'thinkio-labs-edge-relay-cdn'),__('Basic / Enhanced', 'thinkio-labs-edge-relay-cdn'),__('Enhanced / Maximum', 'thinkio-labs-edge-relay-cdn')],
        [__('Page Cache', 'thinkio-labs-edge-relay-cdn'),__('1 hour', 'thinkio-labs-edge-relay-cdn'),__('1 hour', 'thinkio-labs-edge-relay-cdn'),__('1 hour with background refresh', 'thinkio-labs-edge-relay-cdn')],
        [__('Widget cache', 'thinkio-labs-edge-relay-cdn'),__('Off', 'thinkio-labs-edge-relay-cdn'),__('Selected public widgets', 'thinkio-labs-edge-relay-cdn'),__('Selected public widgets', 'thinkio-labs-edge-relay-cdn')],
        [__('CSS', 'thinkio-labs-edge-relay-cdn'),__('Basic for selected files', 'thinkio-labs-edge-relay-cdn'),__('Enhanced for selected files', 'thinkio-labs-edge-relay-cdn'),__('Enhanced plus embedded CSS', 'thinkio-labs-edge-relay-cdn')],
        [__('Google Fonts', 'thinkio-labs-edge-relay-cdn'),__('Keep theme loading', 'thinkio-labs-edge-relay-cdn'),__('Combine compatible links', 'thinkio-labs-edge-relay-cdn'),__('Combine compatible links; asynchronous optional', 'thinkio-labs-edge-relay-cdn')],
        [__('JavaScript', 'thinkio-labs-edge-relay-cdn'),__('Keep loading behavior', 'thinkio-labs-edge-relay-cdn'),__('Minify selected files', 'thinkio-labs-edge-relay-cdn'),__('Enhanced minification and combining for selected adjacent scripts', 'thinkio-labs-edge-relay-cdn')],
        [__('Media', 'thinkio-labs-edge-relay-cdn'),__('Lazy-load eligible images and frames', 'thinkio-labs-edge-relay-cdn'),__('Also defer video preload', 'thinkio-labs-edge-relay-cdn'),__('Also offer background lazy loading', 'thinkio-labs-edge-relay-cdn')],
        [__('Sign-in protection', 'thinkio-labs-edge-relay-cdn'),__('Record activity with automatic blocks off', 'thinkio-labs-edge-relay-cdn'),__('12 failures in 15 min; block for 15 min', 'thinkio-labs-edge-relay-cdn'),__('8 failures in 15 min; block for 30 min', 'thinkio-labs-edge-relay-cdn')]
    ]);
    if (!$available) {

        if (paid_maintenance()) { echo '<p>' . esc_html__('Update Edge Relay Pro to version 1.3 or later to use Quick Setup.','thinkio-labs-edge-relay-cdn') . '</p>'; }
        if (!paid_maintenance()) { echo '<p>'; pro_tour_link('quick-setup'); echo '</p>'; }
        echo '<p><a href="' . esc_url(page_url('pro')) . '">' . esc_html__('View all Pro features','thinkio-labs-edge-relay-cdn') . '</a></p>';
    }
    echo '</details>';
    echo '</section>';
}

function reset_panel() {
    $preferences = __('Reset preferences','thinkio-labs-edge-relay-cdn');
    $all = __('Reset all Edge Relay settings','thinkio-labs-edge-relay-cdn');
    $owner = Objects\owner();
    $shared = is_multisite();
    $site_only = $shared && !Objects\network_admin();
    $saved = !$site_only && Objects\raw_config() !== '';
    $disconnect = !$site_only && ($owner === 'ours' || $saved);
    $restricted = $disconnect && !Objects\allowed();
    $confirm_network = $shared && $disconnect && !$restricted;

    if ($site_only) {
        $cache_effect = __('Keeps the shared Object Cache and Redis connection unchanged. Only a network administrator on the main site can disconnect Redis for all sites.', 'thinkio-labs-edge-relay-cdn');
    } elseif ($restricted) {
        $cache_effect = __('A full reset requires permission to remove the Edge Relay Redis connection. Ask an authorized administrator or choose Reset preferences.', 'thinkio-labs-edge-relay-cdn');
    } elseif ($owner === 'ours') {
        $cache_effect = $shared
            ? __('Disables Edge Relay Object Cache for every site and removes the shared connection and drop-in after separate confirmation. Redis keys are kept.', 'thinkio-labs-edge-relay-cdn')
            : __('Disables Edge Relay Object Cache and removes its saved connection and drop-in. Other providers and Redis keys are untouched. To reconnect, test and enable Redis again.', 'thinkio-labs-edge-relay-cdn');
    } elseif ($saved) {
        $cache_effect = $shared
            ? __('Removes the saved Edge Relay Redis connection for every site after separate confirmation. Other providers and Redis keys are untouched.', 'thinkio-labs-edge-relay-cdn')
            : __('Removes the saved Edge Relay Redis connection. Other providers and Redis keys are untouched.', 'thinkio-labs-edge-relay-cdn');
    } elseif ($owner === 'external') {
        $cache_effect = __('Another plugin or your host manages Object Cache. This reset leaves its files and settings alone.', 'thinkio-labs-edge-relay-cdn');
    } else {
        $cache_effect = __('No Edge Relay Redis connection or drop-in to remove.', 'thinkio-labs-edge-relay-cdn');
    }
    $rows = [
        [__('CDN delivery','thinkio-labs-edge-relay-cdn'), __('Keeps the delivery switch, selected provider, hostnames and CDN exclusions.','thinkio-labs-edge-relay-cdn'), __('Removes all provider profiles and exclusions. The switch returns to On with no provider selected. To rewrite URLs again, configure and activate a provider.','thinkio-labs-edge-relay-cdn')],
        [__('Object Cache (Redis)','thinkio-labs-edge-relay-cdn'), __('Keeps your Redis connection and Object Cache status.','thinkio-labs-edge-relay-cdn'), $cache_effect],
        [__('Hide Admin Login','thinkio-labs-edge-relay-cdn'), __('Keeps the custom sign-in address and its temporary links.','thinkio-labs-edge-relay-cdn'), __('Returns to the standard WordPress sign-in address and revokes temporary sign-in links.','thinkio-labs-edge-relay-cdn')],
        [__('Connected services','thinkio-labs-edge-relay-cdn'), __('Keeps the Patchstack connection details saved in Edge Relay.','thinkio-labs-edge-relay-cdn'), __('Erases the connection details saved in Edge Relay. Credentials supplied by your host still apply.','thinkio-labs-edge-relay-cdn')],
        [__('Manual IP rules','thinkio-labs-edge-relay-cdn'), __('Keeps allowed and blocked addresses, manual timed blocks and your rule mode. Rules set to follow monitoring pause when monitoring turns off.','thinkio-labs-edge-relay-cdn'), __('Removes saved IP lists, timed blocks and automatic block counters. The rule mode returns to Always apply, with empty lists.','thinkio-labs-edge-relay-cdn')],
        [__('Traffic controls','thinkio-labs-edge-relay-cdn'), __('Keeps trusted proxies, crawler verification, Pro request limits and country and network rules. These controls can stay active with monitoring off.','thinkio-labs-edge-relay-cdn'), __('Removes saved traffic settings and limits. Local country and network database files are untouched.','thinkio-labs-edge-relay-cdn')],
        [__('Individual page settings','thinkio-labs-edge-relay-cdn'), __('Keeps your individual page cache exclusions.','thinkio-labs-edge-relay-cdn'), __('Clears your individual page cache exclusions. Set them again before enabling caching.','thinkio-labs-edge-relay-cdn')],
        [__('Settings view','thinkio-labs-edge-relay-cdn'), __('Keeps each administrator’s Simple or Advanced view.', 'thinkio-labs-edge-relay-cdn'), __('Returns each administrator to Simple view the next time they open Edge Relay on this site.', 'thinkio-labs-edge-relay-cdn')],
        [__('Caching, speed and media','thinkio-labs-edge-relay-cdn'), __('Restores the defaults. Public page caching and HTML minification turn off. Local page and widget copies are cleared. New optimized files are generated as needed.','thinkio-labs-edge-relay-cdn')],
        [__('Monitoring and reports','thinkio-labs-edge-relay-cdn'), __('Stops performance monitoring, scheduled reports, delivery checks, alerts and background refresh. Clears monitoring preferences and pending checks.','thinkio-labs-edge-relay-cdn')],
        [__('Security activity','thinkio-labs-edge-relay-cdn'), __('Turns off recording, automatic failed sign-in blocks and the standard public page limit. Keeps your activity history retention period.','thinkio-labs-edge-relay-cdn'), __('Turns off recording, automatic failed sign-in blocks and the standard public page limit. History returns to 7 days. Housekeeping can remove older events.','thinkio-labs-edge-relay-cdn')],
        [__('Dashboard and background jobs','thinkio-labs-edge-relay-cdn'), __('Restores the default dashboard sections and hides Page Cache clearing controls. Stops queued preload, media and vulnerability scans. Scheduled database cleanup and unfinished cleanup jobs stop. Daily cache housekeeping continues.','thinkio-labs-edge-relay-cdn')],
        [__('Quick Setup','thinkio-labs-edge-relay-cdn'), __('Clears your saved preset labels and the last Quick Setup restore point.','thinkio-labs-edge-relay-cdn')],
        [__('WordPress content and recovery','thinkio-labs-edge-relay-cdn'), __('Keeps your posts, pages, accounts, activity history, original media, database rollback points and Pro license.','thinkio-labs-edge-relay-cdn')],
    ];
    echo '<section class="er-card er-operations" id="er-reset"><details class="er-reset-drawer"><summary><span class="dashicons dashicons-backup" aria-hidden="true"></span><span>' . esc_html__('Reset to defaults','thinkio-labs-edge-relay-cdn') . '</span></summary>';
    echo '<p>' . esc_html__('Both options turn off page caching and monitoring. Reset preferences keeps your connections, sign-in address and traffic controls. A full reset also removes this site’s saved connections and access rules. Review the Object Cache row before continuing.','thinkio-labs-edge-relay-cdn') . '</p>';
    echo '<div class="er-table-scroll" role="region" aria-label="' . esc_attr__('Reset comparison','thinkio-labs-edge-relay-cdn') . '" tabindex="0"><table class="widefat striped er-reset-table"><thead><tr><th scope="col">' . esc_html__('What changes','thinkio-labs-edge-relay-cdn') . '</th><th scope="col">' . esc_html($preferences) . '</th><th scope="col">' . esc_html($all) . '</th></tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr><th scope="row">' . esc_html($row[0]) . '</th>';
        if (isset($row[2])) {
            echo '<td><strong class="er-reset-label" aria-hidden="true">' . esc_html($preferences) . '</strong>' . esc_html($row[1]) . '</td>';
            echo '<td><strong class="er-reset-label" aria-hidden="true">' . esc_html($all) . '</strong>' . esc_html($row[2]) . '</td>';
        } else {
            echo '<td colspan="2"><strong class="er-reset-both">' . esc_html__('Both resets','thinkio-labs-edge-relay-cdn') . '</strong> ' . esc_html($row[1]) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    foreach (['preferences'=>$preferences, 'all'=>$all] as $mode=>$label) {
        $full = $mode === 'all';
        echo '<details><summary>' . esc_html($label) . '</summary>';
        if ($full) {
            $id = \EdgeRelay\active();
            if ($id) {
                /* translators: %s is the selected CDN provider. */
                echo '<p>' . esc_html(sprintf(__('This reset removes your saved %s profile and every other saved provider.','thinkio-labs-edge-relay-cdn'), \EdgeRelay\providers()[$id])) . '</p>';
            }
            echo '<p>' . esc_html($cache_effect) . '</p>';
            if ($restricted) {
                echo '</details>';
                continue;
            }
            $managed = array_filter(['EDGE_RELAY_PATCHSTACK_KEY','EDGE_RELAY_REDIS_HOST','EDGE_RELAY_REDIS_PORT','ERSP_CF_ANALYTICS_TOKEN','ERSP_CLOUDFRONT_ID'],'defined');
            if ($managed) { echo '<p>' . esc_html__('These host-defined settings remain in wp-config.php. Resetting cannot edit them.','thinkio-labs-edge-relay-cdn') . ' <code>' . esc_html(implode(', ', $managed)) . '</code></p>'; }
        }
        general_form('edge_relay_reset_' . $mode);
        if ($full && $confirm_network) {
            $network_notice = $owner === 'ours'
                ? __('I understand that this disables Edge Relay Object Cache for every site on this installation. Other settings reset only on the current site.', 'thinkio-labs-edge-relay-cdn')
                : __('I understand that this removes the saved Edge Relay Redis connection for every site. Other settings reset only on the current site.', 'thinkio-labs-edge-relay-cdn');
            echo '<p><label><input type="checkbox" name="network_cache" value="1" required> ' . esc_html($network_notice) . '</label></p>';
        }
        $confirm = $full ? __('I want to remove saved connections, IP rules and traffic settings and restore the defaults.','thinkio-labs-edge-relay-cdn') : __('I want to restore preferences and keep my connections, IP lists and traffic controls.','thinkio-labs-edge-relay-cdn');
        echo '<label><input type="checkbox" name="confirmed" value="1" required> ' . esc_html($confirm) . '</label><p><button class="button" type="submit">' . esc_html($label) . '</button></p></form></details>';
    }
    echo '</details></section>';
}

/** Saved Redis settings belong to the entire installation, including on Multisite. */
function reset_includes_network_cache() {
    return is_multisite() && Objects\allowed() && (Objects\owner() === 'ours' || Objects\raw_config() !== '');
}

/** Only delete names under a known plugin prefix. Use the Options API to invalidate WordPress caches. */
function reset_prefixed_options($prefix) {
    global $wpdb;
    do {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Enumerate dynamic option names in bounded batches directly from the current site's options table.
        $names = $wpdb->get_col($wpdb->prepare('SELECT option_name FROM %i WHERE option_name LIKE %s ORDER BY option_id LIMIT 100', $wpdb->options, $wpdb->esc_like($prefix) . '%'));
        if ($wpdb->last_error) { return false; }
        foreach ($names as $name) {
            if (strpos($name,$prefix) !== 0 || !delete_option($name)) { return false; }
        }
    } while (count($names) === 100);
    return true;
}

function reset_site_limits() {
    global $wpdb;
    $limits = $wpdb->prefix . 'edge_relay_limits';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The site may never have enabled security storage.
    $exists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($limits)));
    if ($wpdb->last_error) { return false; }
    if ($exists === $limits) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Remove this site's automatic blocks and counters, never its activity log.
        return false !== $wpdb->query($wpdb->prepare('DELETE FROM %i', $limits));
    }
    return true;
}

/** No FLUSHDB. Removing a verified loader returns WordPress to its built-in cache on the next request. */
function reset_object_connection() {
    if (is_multisite() && !Objects\network_admin()) {
        return __('The shared Object Cache is managed on the main site and was left unchanged.', 'thinkio-labs-edge-relay-cdn');
    }
    $owner = Objects\owner();
    $has_config = Objects\raw_config() !== '';
    if ($owner === 'ours' || $has_config) {
        if (!Objects\allowed()) {
            return new \WP_Error('reset_rights', __('Object Cache was left unchanged. An administrator with permission to manage the drop-in must disable it under Object Cache.', 'thinkio-labs-edge-relay-cdn'));
        }
        if ($owner === 'ours') {
            $removed = Objects\remove();
        } else {
            // A third party may now own the drop-in. Only forget Edge Relay's own saved connection.
            $removed = delete_option(Objects\config_name());
        }
        if (!$removed || Objects\raw_config() !== '') {
            return new \WP_Error('reset_redis', __('Could not fully remove the Edge Relay Object Cache connection. Check wp-content permissions and the Object Cache screen, then retry.', 'thinkio-labs-edge-relay-cdn'));
        }
    }
    if (Objects\allowed()) {
        foreach (['_edge_relay_object_test','_edge_relay_object_verified','_edge_relay_object_message','_edge_relay_dashboard_objects'] as $key) {
            delete_metadata('user',0,$key,'',true);
        }
    }
    if ($owner === 'external') {
        return __('An external Object Cache is managed by your host or another plugin and was left unchanged.', 'thinkio-labs-edge-relay-cdn');
    }
    return '';
}

/** Reset site settings. Keep the license, activity history, recovery journal and original images. */
function reset_configuration($all, $network_confirmed = false) {
    $locks = [];
    try {
        $keys = ['settings','runner','preload','preload_control','media_scan','db','stats_tick','object_settings','ersp_storage','ersp_advisory','ersp_security_alert','login_routes','custom_providers'];
        foreach ($keys as $key) {
            $token = acquire($key,120);
            if (!$token) { return new \WP_Error('busy',__('A plugin job is running. Retry after it finishes.','thinkio-labs-edge-relay-cdn')); }
            $locks[$key] = $token;
        }
        foreach ((array)(get_option('ersp_watch',[])['paths'] ?? []) as $path) {
            if (!is_string($path)) { continue; }
            $key = 'watch_' . md5($path);
            if (isset($locks[$key])) { continue; }
            $token = acquire($key,120);
            if (!$token) { return new \WP_Error('busy',__('A delivery check is running. Retry after it finishes.', 'thinkio-labs-edge-relay-cdn')); }
            $locks[$key] = $token;
        }
        // Refuse before clearing any settings if this account cannot complete the reset.
        if ($all && Objects\network_admin() && !Objects\allowed() && (Objects\owner() === 'ours' || Objects\raw_config() !== '')) {
            return new \WP_Error('reset_rights', __('A full reset requires permission to remove the Edge Relay Redis connection. Ask an authorized administrator or choose Reset preferences.', 'thinkio-labs-edge-relay-cdn'));
        }
        if ($all && reset_includes_network_cache() && !$network_confirmed) {
            return new \WP_Error('network',__('Confirm removal of the shared Edge Relay Redis settings for every site before resetting.', 'thinkio-labs-edge-relay-cdn'));
        }
        if (!$all) {
            $check = validate_access_change(array_replace(conf(), ['monitor'=>false, 'autoblock'=>false]));
            if (is_wp_error($check)) { return $check; }
        }
        $apache_reset = remove_apache_scopes();
        if (is_wp_error($apache_reset)) { return $apache_reset; }
        if (is_file(cache_dir() . '/assets/.htaccess') && !asset_headers(0)) { return new \WP_Error('headers',__('Could not reset the generated asset headers. Check the cache directory permissions.','thinkio-labs-edge-relay-cdn')); }
        $saved = (array)get_option('edge_relay_suite',[]);
        $rules = (array)get_option('ersp_security_rules',[]);
        $keep = $all ? [] : array_intersect_key($saved,array_flip(['allow','deny','ip_rules']));
        if ($keep) { $keep['ip_rules'] = conf()['ip_rules']; }
        if (!$all && isset($saved['retention'])) { $keep['retention'] = $saved['retention']; }
        $keep_rules = $all ? [] : array_intersect_key($rules,array_flip(['allow','deny']));
        do_action('edge_relay_configuration_reset', $all);

        // Disable monitors first so edits to the settings below cannot enqueue another check.
        $options = [
            'ersp_stats_settings','ersp_stats_queue','ersp_stats_due','ersp_stats_provider','ersp_stats_mail_result',
            'ersp_security_alerts','ersp_security_alert_state',
            'ersp_watch','ersp_advisor','ersp_refresh','ersp_advisory_job','ersp_cleanup_job','ersp_storage_auto','ersp_storage_job',
            'edge_relay_dashboard_widget','edge_relay_local_widget','edge_relay_widget_hidden','edge_relay_media_scan','edge_relay_media_queue','edge_relay_media_stop',
            'edge_relay_preload_job','edge_relay_preload_stop','edge_relay_setup_undo','edge_relay_start_undo','edge_relay_welcome',
        ];
        $prefixes = ['edge_relay_hidden_stats_'];
        if ($all) {
            $options = array_merge($options,[
                'edge_relay_active','edge_relay_custom_names','edge_relay_enabled','edge_relay_timed_blocks',
                'edge_relay_traffic_identity','edge_relay_traffic_limits','edge_relay_traffic_geo',
                'edge_relay_login_route','ersp_login_aliases','ersp_objects_failed','ersp_connection_s3','ersp_connection_patchstack',
            ]);
            $prefixes = array_merge($prefixes,['edge_relay_profile_','_transient_er_block_','_transient_timeout_er_block_','_transient_er_fails_','_transient_timeout_er_fails_']);
        }
        foreach ((array)(get_option('ersp_watch',[])['paths'] ?? []) as $path) {
            if (is_string($path)) { $options[] = 'ersp_delivery_' . md5($path); }
        }
        $ok = true;
        foreach ($options as $name) {
            if (!delete_option($name) && get_option($name,null) !== null) { $ok = false; }
        }
        foreach (['edge_relay_suite'=>$keep, 'ersp_security_rules'=>$keep_rules] as $key=>$value) {
            if ($value) { update_option($key,$value,false); }
            else { delete_option($key); }
            if ((array)get_option($key,[]) !== $value) { $ok = false; }
        }
        foreach ($prefixes as $prefix) {
            if (!reset_prefixed_options($prefix)) { $ok = false; }
        }
        if ($all) {
            delete_post_meta_by_key('_edge_relay_private');
            delete_transient('edge_relay_ip_details');
            if (!reset_site_limits()) { $ok = false; }
        }
        foreach (['er_preload_current','edge_relay_media_poll','edge_relay_media_counts','edge_relay_media_recovery_scope','edge_relay_candidate_counts'] as $key) {
            delete_transient($key);
        }
        $jobs = [
            'edge_relay_tick','edge_relay_db_job','edge_relay_media_one','edge_relay_warm_one',
            'ersp_stats_tick','ersp_stats_daily','ersp_stats_mail','ersp_delivery_check','ersp_watch_jobs',
            'ersp_security_alert_check','ersp_advisory_tick','ersp_advisory_daily','ersp_storage_tick','ersp_copy_upload','ersp_refresh_page',
            'ersp_cleanup_continue','ersp_migrate_objects',
        ];
        foreach ($jobs as $hook) {
            $result = wp_unschedule_hook($hook,true);
            if (is_wp_error($result) || $result === false) { $ok = false; }
        }
        update_option('edge_relay_setup_epoch',wp_generate_uuid4(),false);
        update_option('edge_relay_asset_epoch',wp_generate_uuid4(),false);
        clear_all('general settings reset');
        foreach (['pages','widgets'] as $kind) {
            foreach (cache_files($kind) as $file) { wp_delete_file($file->getPathname()); }
        }
        schedule_jobs();
        $message = $all ? reset_object_connection() : '';
        if (!$ok) {
            return new \WP_Error('reset_partial',__('Some settings or jobs could not be reset. Check database and scheduling permissions, then retry.', 'thinkio-labs-edge-relay-cdn') . ' ' . (is_wp_error($message) ? $message->get_error_message() : $message));
        }
        if (is_wp_error($message)) { return $message; }
        $done = $all
            ? __('Site settings restored. Monitoring is off. This site’s saved connections, IP rules and traffic settings were removed.', 'thinkio-labs-edge-relay-cdn')
            : __('Preferences restored. Monitoring is off. Saved connections, login addresses, IP rules, traffic controls and individual page exclusions were kept.', 'thinkio-labs-edge-relay-cdn');
        return trim($done . ' ' . $message);
    } finally {
        foreach (array_reverse($locks,true) as $key=>$token) { release($key,$token); }
    }
}
foreach (['preferences','all'] as $edge_relay_reset_mode) {
    add_action('admin_post_edge_relay_reset_' . $edge_relay_reset_mode, static function () use ($edge_relay_reset_mode) {
        require_manager();
        check_admin_referer('edge_relay_reset_' . $edge_relay_reset_mode);
        if ('POST' !== request_value('REQUEST_METHOD') || !isset($_POST['confirmed']) || '1' !== $_POST['confirmed']) {
            general_done(new \WP_Error('confirm',__('Confirm the reset first.','thinkio-labs-edge-relay-cdn')));
        }
        $result = reset_configuration('all' === $edge_relay_reset_mode, isset($_POST['network_cache']) && '1' === $_POST['network_cache']);
        $notice = is_wp_error($result) ? ['error',$result->get_error_message(),time()] : ['success',$result,time()];
        update_option('edge_relay_reset_result_' . get_current_user_id(),$notice,false);
        wp_safe_redirect(general_url());
        exit;
    });
}
unset($edge_relay_reset_mode);
