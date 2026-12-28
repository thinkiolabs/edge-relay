<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function require_manager()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Administrator access required.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 403]);
    }
}
add_action('admin_menu', function () {
    add_menu_page(__('Edge Relay – CDN, Page Cache, Redis Object Cache & Speed Optimization', 'thinkio-labs-edge-relay-cdn'), 'Edge Relay', 'manage_options', 'thinkiolabs-edge-relay', __NAMESPACE__ . '\\general_landing', 'dashicons-performance', 81);
    $pages = console_pages();
    foreach ($pages as $section => $label) {
        $slug = 'thinkiolabs-edge-relay' . ('general' === $section ? '' : '-' . $section);
        $callback = static function () use ($section) {
            if ('setup' === $section) { quick_landing(); }
            elseif ('cdn' === $section) { \EdgeRelay\screen(); }
            elseif ('support' === $section) {
                require_once __DIR__ . '/support.php';
                support_screen();
            } else { screen($section); }
        };
        if ('general' === $section) { $callback = __NAMESPACE__ . '\\general_landing'; }
        add_submenu_page('thinkiolabs-edge-relay', $label . ' · Edge Relay', $label, 'manage_options', $slug, $callback);
    }
    add_submenu_page('admin.php', __('Edge Relay Pro features', 'thinkio-labs-edge-relay-cdn'), __('Pro features', 'thinkio-labs-edge-relay-cdn'), 'manage_options', 'thinkiolabs-edge-relay-pro', __NAMESPACE__ . '\\pro_catalog_screen');
});
function picked_tab($section)
{
    $tabs = sections()[$section][1];
    $key = isset($_GET['tab']) && is_string($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab selector.
    if ($section === 'security' && $key === 'pro-preview') {
        $key = 'advanced';
    }
    return isset($tabs[$key]) ? $key : array_key_first($tabs);
}
function screen($section)
{
    require_manager();
    if ('cache'===$section && isset($_GET['tab']) && 'objects'===$_GET['tab']) { $section='object-cache'; } // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy read-only bookmarks.
    if ('object-cache'===$section) {
        admin_header('object-cache',__('Object Cache','thinkio-labs-edge-relay-cdn'),null,'overview');
        \EdgeRelay\Objects\screen();
        echo '</div>';
        return;
    }
    [$label,$tabs] = sections()[$section];
    $tab = picked_tab($section);
    $config = conf();
    $notice = get_transient('er_notice_' . get_current_user_id());
    if ($notice) {
        delete_transient('er_notice_' . get_current_user_id());
    }
    require_once dirname(__DIR__) . '/templates/console.php';
    render_console($section, $tab, $config, $label, $tabs, $notice);
}
function form_fields($section, $tab, $op)
{
    echo '<input type="hidden" name="action" value="edge_relay_suite"><input type="hidden" name="section" value="' . esc_attr($section) . '"><input type="hidden" name="tab" value="' . esc_attr($tab) . '"><input type="hidden" name="operation" value="' . esc_attr($op) . '">';
    echo '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('edge_relay_suite_' . $section . '_' . $tab . '_' . $op)) . '">';
}
function clean_field($key, $spec, $raw)
{
    switch ($spec[0]) {
        case 'bool':
            return $raw === '1';
        case 'int':
            return max($spec[4], min($spec[5], is_numeric($raw) ? (int)$raw : $spec[1]));
        case 'select':
            return isset($spec[4][$raw]) ? $raw : $spec[1];
        case 'theme':
            return is_string($raw) && isset(wp_get_themes(is_multisite() ? ['allowed' => true, 'blog_id' => get_current_blog_id()] : [])[$raw])
                ? available_mobile_theme($raw) : '';
    }
    $entries = [];
    foreach (array_slice(lines(sanitize_textarea_field($raw)), 0, 100) as $value) {
        $value = substr($value, 0, 1024);
        if ($key === 'maps' && !site_url_ok($value)) {
            continue;
        }
        if ($value !== '') {
            $entries[] = $value;
        }
    }
    return implode("\n", array_unique($entries));
}
function page_cache_guidance()
{
    if (defined('WP_CACHE') && WP_CACHE && is_file(WP_CONTENT_DIR . '/advanced-cache.php')) {
        echo '<p><strong>' . esc_html__('Another page cache may be present.', 'thinkio-labs-edge-relay-cdn') . '</strong> ' . esc_html__('WordPress has an advanced-cache.php file and WP_CACHE is enabled. Ask your host which service uses that file before turning on Page Cache.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    } else {
        echo '<p>' . esc_html__('Check your plugins and ask your host whether they already save copies of entire pages. Use only one Page Cache. Redis Object Cache can stay on.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
}

function page_cache_review()
{
    // Without JavaScript the checklist stays visible. Only an off-to-on save needs confirmation.
    echo '<div class="er-paths" data-er-page-review><strong>' . esc_html__('Before turning on Page Cache', 'thinkio-labs-edge-relay-cdn') . '</strong>';
    page_cache_guidance();
    echo '<p>' . esc_html__('Exclude any pages that show private information, such as booking, account and checkout pages.', 'thinkio-labs-edge-relay-cdn') . ' <a target="_blank" rel="noopener" href="' . esc_url(page_url('cache','rules')) . '">' . esc_html__('Review exclusions in a new tab', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
    echo '<label class="er-goal"><input type="checkbox" name="er_page_review" value="1"><span>' . esc_html__('I checked the exclusions for private pages and made sure another page cache is not running.', 'thinkio-labs-edge-relay-cdn') . '</span></label></div>';
}

/** Check independent traffic policies before an IP exception can stop applying. */
function validate_access_change($next)
{
    $ip = current_ip();
    if (!$ip || (ip_rules_enabled($next) && ip_decision($ip, $next) === 'allow')) {
        return true;
    }
    return apply_filters('edge_relay_validate_access_change', true, $ip);
}

function clean_settings($tab, $dashboard = false)
{
    if ('schedule' === $tab && empty(fields(false)['schedule'])) { return new \WP_Error('pro', __('Scheduled cleanup requires Edge Relay Pro.', 'thinkio-labs-edge-relay-cdn')); }
    $preload_lock = false;
    $lock = acquire('settings', 15);
    if (!$lock) {
        return new \WP_Error('busy', __('Another settings save is running. Please retry.', 'thinkio-labs-edge-relay-cdn'));
    }
    try {
        $saved = (array)fresh_option('edge_relay_suite', []);
        $was_page_active = !empty($saved['page']);
        $prior = conf();
        $dependencies = dependent_fields();
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- manage_action checks the tab nonce before calling clean_settings.
        $simple = isset($_POST['er_simple']) && '1' === $_POST['er_simple'];
        $advanced = ['compact','widgets','widget_ids','xml','rest_public','types','agents','cookies','campaigns','vary_query','placeholder','placeholder_url','original_gzip','original_ttl','fingerprint_ttl','defer','delay','delay_mouse','inline_js','inline_delay'];
        $specs = fields();
        $inputs = $specs[$tab] ?? [];
        if ($tab === 'delivery' && !$dashboard) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The delivery form nonce is checked by manage_action.
            if (isset($_POST['er_timestamp_only'])) {
                $inputs = ['mark' => $inputs['mark']];
            } elseif (!isset($_POST['mark'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Preserve the separate diagnostic switch.
                unset($inputs['mark']);
            }
        }
        if ($dashboard) {
            // The dashboard posts only the controls in its own panel. Preserve all other choices.
            $inputs = dashboard_inputs($tab, $specs);
            if (!$inputs) { return new \WP_Error('panel', __('Unknown dashboard panel.', 'thinkio-labs-edge-relay-cdn')); }
        }
        foreach ($inputs as $key => $spec) {
            if ($simple && in_array($key,$advanced,true)) { continue; }
            if (!empty($spec['pro_only'])) { continue; }
            if (!empty($spec['preserve_missing']) && !isset($_POST[$key])) { continue; } // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified before dispatch.
            $raw = isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_textarea_field(wp_unslash($_POST[$key])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified in manage_action before dispatch.
            if ($dashboard && 'select' === $spec[0] && !isset($spec[4][$raw])) {
                return new \WP_Error('choice', __('Choose one of the available settings.', 'thinkio-labs-edge-relay-cdn'));
            }
            if ($key === $tab . '_allow' && in_array($tab, ['css','js'], true)) {
                $all = $saved[$tab . '_all'];
                $paths = selected_asset_paths($prior, $tab);
                if (!$all && isset($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The enclosing save action verifies the tab nonce.
                    $paths = clean_field($key, $spec, $raw);
                }
                $saved[$tab . '_saved_paths'] = $paths;
                $saved[$key] = $all ? '*' : $paths;
                unset($saved[$tab . '_all']); // The effective path rule records the mode.
                continue;
            }
            if ($tab === 'images' && in_array($key, ['quality', 'format'], true)) {
                // A settings form opened before the add-on was activated has no editable media fields.
                if ($raw === '') { continue; }
                if ($key === 'format' && !isset($spec[4][$raw])) {
                    return new \WP_Error('format', __('Choose an output format supported by this server.', 'thinkio-labs-edge-relay-cdn'));
                }
            }
            if ($key === 'widget_ids' && isset($_POST['er_widget_picker'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The save handler verifies the tab-specific nonce before calling clean_settings.
                $selected = isset($_POST['er_widgets']) && is_array($_POST['er_widgets']) ? array_filter(map_deep(wp_unslash($_POST['er_widgets']), 'sanitize_key'), 'is_string') : []; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The enclosing save action verified the nonce.
                $allowed = array_merge(array_keys(named_widgets()), lines($prior['widget_ids']));
                $raw = implode("\n", array_intersect($allowed, $selected));
            }
            if (isset($spec['read_input'])) {
                $raw = call_user_func($spec['read_input'], $raw);
            }
            $dependency = $dependencies[$key] ?? null;
            if ($dependency) {
                // An inactive switch or retention field must keep its saved preference.
                if (($spec[0] === 'bool' || $key === 'retention') && (string) ($saved[$dependency[0]] ?? '') !== $dependency[1]) {
                    continue;
                }
                if ($spec[0] !== 'bool' && !isset($_POST[$key])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by manage_action before dispatch.
                    continue;
                }
            }
            if (in_array($key, ['allow','deny'], true)) {
                $parsed = parse_ip_rules($raw, $spec[2]);
                if (is_wp_error($parsed)) { return $parsed; }
                $saved[$key] = $parsed;
            } elseif ($key !== 'ip_rules' || isset($_POST['ip_rules'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by manage_action.
                $saved[$key] = clean_field($key, $spec, $raw);
            }
        }
        if ($tab === 'expiry') {
            $count = 0;
            foreach (preg_split('/\r\n|\r|\n/', $raw) as $line => $rule) {
                if (trim($rule) === '') { continue; }
                if (++$count > 100 || !expiry_rule(trim($rule))) {
                    /* translators: %d is a line number in the schedule editor. */
                    return new \WP_Error('expiry_rule', sprintf(__('Line %d is invalid. Enter minutes, a path and an optional @HH:MM. Use up to 100 rules. No changes were saved.', 'thinkio-labs-edge-relay-cdn'), $line + 1));
                }
            }
        }
        if ('delivery' === $tab && !$was_page_active && !empty($saved['page'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The dashboard and settings handlers verify their form-specific nonces before saving.
            if (!isset($_POST['er_page_review']) || '1' !== $_POST['er_page_review']) {
                return new \WP_Error('page_review', __('Page Cache remains off. Review your exclusions and confirm that no other page cache is running, then save again.', 'thinkio-labs-edge-relay-cdn'));
            }
        }
        if ($dashboard && 'minify' === $tab) {
            foreach (['css','js'] as $kind) {
                $active = 'js' === $kind ? $saved['js_min'] : 'off' !== $saved['css_min'];
                if ($active && $prior[$kind . '_all']) { $saved[$kind . '_allow'] = '*'; }
            }
        }
        $switched_to_follow = false;
        if ('protection' === $tab) {
            if ($prior['monitor'] && !$saved['monitor'] && $prior['autoblock']) {
                $saved['autoblock'] = false;
            } elseif (!empty($saved['autoblock']) && !$prior['autoblock']) {
                $saved['monitor'] = true;
            }
            $enabled = (!$prior['monitor'] && $saved['monitor']) || (!$prior['autoblock'] && !empty($saved['autoblock']));
            if ($saved['monitor'] && !security_store_ready()) {
                return new \WP_Error('security_storage', __('WordPress could not create the security tables. Ask your host to allow table creation for this site, then save again.', 'thinkio-labs-edge-relay-cdn'));
            }
            if ($enabled) {
                $switched_to_follow = 'monitor' !== $prior['ip_rules'];
                $saved['ip_rules'] = 'monitor';
            }
        }
        if ('access' === $tab && isset($_POST['opened_ip_mode']) && is_string($_POST['opened_ip_mode'])) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The settings handler verified the nonce.
            $opened = sanitize_key(wp_unslash($_POST['opened_ip_mode'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The settings handler verified the nonce.
            if ($opened !== $prior['ip_rules'] && ($saved['ip_rules'] ?? '') === $opened) {
                $saved['ip_rules'] = $prior['ip_rules']; // Saving an old open tab must not undo a newer automatic switch.
            }
        }

        if (in_array($tab, ['access','protection'], true)) {
            $next = wp_parse_args($saved, $prior);
            if (in_array(access_state(current_ip(), $next), ['deny', 'temporary'], true)) {
                return new \WP_Error('ip', __('These settings would block your current connection. Review the IP rules first. Your previous settings are still active.', 'thinkio-labs-edge-relay-cdn'));
            }
            $check = validate_access_change($next);
            if (is_wp_error($check)) { return $check; }
        }
        if ($tab === 'network' && !asset_headers($saved['browser'])) {
            return new \WP_Error('files', __('Cannot write generated asset headers to the cache folder.', 'thinkio-labs-edge-relay-cdn'));
        }
        if (!$dashboard && $tab === 'protection' && !empty($saved['autoblock'])) {
            $result = apply_filters('edge_relay_save_signin_window', true);
            if (is_wp_error($result)) { return $result; }
        }
        $restart = false;
        if ($tab === 'preload' && !$dashboard) {
            foreach (['sources','maps','warm_attachments'] as $key) {
                if (($saved[$key] ?? $prior[$key]) !== $prior[$key]) { $restart = true; }
            }
            if ($restart) {
                $preload_lock = acquire('preload', 30);
                if (!$preload_lock) {
                    return new \WP_Error('busy', __('A preload batch is running. Wait for it to finish and save again. Your settings have not changed.', 'thinkio-labs-edge-relay-cdn'));
                }
            }
        }
        update_option('edge_relay_suite', $saved, false);
        $current = conf();
        if ($tab === 'expiry') {
            foreach (array_diff(lines($prior['expires']), lines($current['expires'])) as $rule) {
                delete_transient('er_expiry_' . md5($rule));
            }
            foreach (array_diff(lines($current['expires']), lines($prior['expires'])) as $rule) {
                $parts = expiry_rule($rule);
                if (!empty($parts[3])) {
                    set_transient('er_expiry_' . md5($rule), expiry_time((int)$parts[1], $parts[3], time()), ((int)$parts[1] * MINUTE_IN_SECONDS) + 8 * DAY_IN_SECONDS);
                }
            }
        }
        if ($restart) {
            delete_option('edge_relay_preload_job');
            delete_option('edge_relay_preload_stop');
            delete_transient('er_preload_current');
        }
        if (page_options($prior) !== page_options($current)) {
            clear_all('settings updated / ' . $tab);
        }
        if ($prior['page'] && !$current['page']) { wp_unschedule_hook('edge_relay_warm_one'); }
        schedule_jobs();
        if ($switched_to_follow) {
            return __('Protection saved. Your IP rules now follow security monitoring.', 'thinkio-labs-edge-relay-cdn');
        }
        return __('Settings saved.', 'thinkio-labs-edge-relay-cdn');
    } finally {
        if ($preload_lock) { release('preload', $preload_lock); }
        release('settings', $lock);
    }
}
function allowed_ops()
{
    return ['server' => ['probe'],'delivery' => ['clear','path'],'preload' => ['restart','stop_preload','single'],'images' => ['optimize','restore','scan','stop'],'cleanup' => ['clean'],'activity' => ['unblock','release_pages','release_submissions','block_ip','remove_ip','block_1h','block_24h','end_timed','forget'],'overview' => ['clear_assets']];
}
function perform($op, $value, $confirmed, &$single = null)
{
    $reason = operation_unavailable($op);
    if ($reason !== '') { return new \WP_Error('unavailable', $reason); }
    if ($op === 'stop_preload') { return stop_preload($value); }
    if ($op === 'probe') {
        return probe_home();
    }
    if ($op==='clear' && !$confirmed) { return new \WP_Error('confirm',__('Confirm clearing the Page Cache for this site.','thinkio-labs-edge-relay-cdn')); }
    if ($op === 'clear' || $op === 'clear_assets') {
        clear_all('administrator');
        if ($op === 'clear_assets') {
            update_option('edge_relay_asset_epoch', wp_generate_uuid4(), false);
        }
        if ($op==='clear_assets') { return __('Page Cache and generated assets invalidated. Object Cache and the CDN cache are unchanged.','thinkio-labs-edge-relay-cdn'); }
        return __('Page Cache cleared. Object Cache and the CDN cache are unchanged.', 'thinkio-labs-edge-relay-cdn');
    }
    if ($op === 'path' || $op === 'single') {
        if (substr($value, 0, 1) !== '/' || substr($value, 0, 2) === '//' || strpos($value, '#') !== false) {
            return new \WP_Error('path', __('Enter a site path beginning with one slash.', 'thinkio-labs-edge-relay-cdn'));
        }
        $url = local_page_url($value);
        if (!$url) {
            return new \WP_Error('path', __('That path is outside this site.', 'thinkio-labs-edge-relay-cdn'));
        }
        if ($op === 'single') {
            if (!conf()['page']) {
                return new \WP_Error('disabled', __('Enable page caching before warming a page.', 'thinkio-labs-edge-relay-cdn'));
            }
            if (wp_next_scheduled('edge_relay_warm_one', [$url])) {
                return new \WP_Error('queued', __('This page is already queued for preload.', 'thinkio-labs-edge-relay-cdn'));
            }
            queue_url($url);
            return __('Page added to the preload queue.', 'thinkio-labs-edge-relay-cdn');
        }
        clear_path($url);
        note('Page cleared', wp_parse_url($url, PHP_URL_PATH));
        return __('Page Cache cleared for this path. Object Cache and the CDN cache are unchanged.', 'thinkio-labs-edge-relay-cdn');
    }
    if ($op === 'scan' && !$confirmed) { return new \WP_Error('confirm', __('Confirm that you tested a photo before optimizing the library.', 'thinkio-labs-edge-relay-cdn')); }
    if ($op === 'restore_library' && !$confirmed) { return new \WP_Error('confirm', __('Confirm the library-wide restore first.', 'thinkio-labs-edge-relay-cdn')); }
    if (in_array($op, ['restart','scan','stop','restore_library'], true)) {
        return change_background_job($op, $op === 'stop' ? (string) $value : '');
    }
    if ($op === 'optimize' || $op === 'restore') {
        $id = absint($value);
        if (!$id || !current_user_can('edit_post', $id)) {
            return new \WP_Error('attachment', __('Choose an attachment you can edit.', 'thinkio-labs-edge-relay-cdn'));
        }
        if ($op === 'restore' && !$confirmed) {
            return new \WP_Error('confirm', __('Confirm before restoring originals.', 'thinkio-labs-edge-relay-cdn'));
        }
        $lock = acquire('media_scan', 1800);
        if (!$lock) { return new \WP_Error('busy', __('Media processing is already running.', 'thinkio-labs-edge-relay-cdn')); }
        try {
            if (fresh_option('edge_relay_media_scan')) {
                return new \WP_Error('busy', __('Wait for the current library job to finish.', 'thinkio-labs-edge-relay-cdn'));
            }
            $result = media_process($id, $op === 'restore', $single);
            if (is_array($single) && !is_wp_error($result)) { $single['receipt'] = $result['receipt']; }
        } finally {
            release('media_scan', $lock);
        }
        if (is_wp_error($result)) { return $result; }
        if ($result['errors']) { return $result['issue'] ?: __('Finished with issues. Review the photo result.', 'thinkio-labs-edge-relay-cdn'); }
        return $op === 'restore' ? __('Restore finished.', 'thinkio-labs-edge-relay-cdn') : __('Optimization finished.', 'thinkio-labs-edge-relay-cdn');
    }
    if ($op === 'clean') {
        if (!$confirmed || ($value === 'all' ? !paid_maintenance() : !isset(categories()[$value]))) {
            return new \WP_Error('confirm', __('Choose a cleanup category and confirm your selection.', 'thinkio-labs-edge-relay-cdn'));
        }
        $lock = acquire('db', 300);
        if (!$lock) {
            return new \WP_Error('busy', __('A cleanup is already running.', 'thinkio-labs-edge-relay-cdn'));
        }
        try {
            $n = cleanup_with_report($value === 'all' ? array_keys(categories()) : [$value], 'manual');
            if (is_wp_error($n)) { return $n; }
            note('Manual database cleanup', $n);
            return $n;
        } finally {
            release('db', $lock);
        }
    }
    if (in_array($op, ['block_ip', 'remove_ip', 'block_1h', 'block_24h', 'end_timed'], true)) { return change_activity_rule($op, $value); }
    if (in_array($op, ['unblock', 'release_pages', 'release_submissions'], true)) {
        $ip = address($value);
        if (!$ip) {
            return new \WP_Error('ip', __('Enter a valid IP address.', 'thinkio-labs-edge-relay-cdn'));
        }
        if ($op === 'release_submissions') {
            return apply_filters('edge_relay_release_submission_limit', new \WP_Error('inactive', __('The sign-in submission limit is unavailable.', 'thinkio-labs-edge-relay-cdn')), $ip);
        }
        $result = release_security_limit($ip, $op === 'release_pages' ? 'pages' : 'signin');
        if (is_wp_error($result)) { return $result; }
        if ($op === 'release_pages') {
            return apply_filters('edge_relay_release_page_limits', __('Page request limit released.', 'thinkio-labs-edge-relay-cdn'), $ip);
        }
        [$had_block, $had_attempts] = $result;
        if ($had_block) {
            /* translators: %s is the validated IP address. */
            $message = sprintf(__('Sign-in block released for %s. The failed-attempt count has been reset.', 'thinkio-labs-edge-relay-cdn'), $ip);
        } elseif ($had_attempts) {
            /* translators: %s is the validated IP address. */
            $message = sprintf(__('Failed attempts reset for %s. There was no automatic sign-in block.', 'thinkio-labs-edge-relay-cdn'), $ip);
        } else {
            /* translators: %s is the validated IP address. */
            $message = sprintf(__('No automatic sign-in block or failed attempts were found for %s.', 'thinkio-labs-edge-relay-cdn'), $ip);
        }
        $access = access_state($ip, conf());
        if ($access === 'deny') { $message .= ' ' . __('An IP rule still blocks this address. Review Manage IP rules.', 'thinkio-labs-edge-relay-cdn'); }
        if ($access === 'temporary' && timed_block_until($ip)) { $message .= ' ' . __('An administrator timer still blocks this address. Choose End timed block on its row.', 'thinkio-labs-edge-relay-cdn'); }
        return $message;
    }
    if ($op === 'forget' && $confirmed) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Erase the current site’s plugin-owned security rows.
        if (!security_store_ready() || false === $wpdb->query($wpdb->prepare('DELETE FROM %i', $wpdb->prefix . 'edge_relay_activity'))) {
            return new \WP_Error('storage', __('Could not erase the activity history.', 'thinkio-labs-edge-relay-cdn'));
        }
        delete_option('edge_relay_activity');
        delete_transient('edge_relay_ip_details');
        if (!prune_missing_pages()) {
            return new \WP_Error('storage', __('Could not erase the missing page history.', 'thinkio-labs-edge-relay-cdn'));
        }
        return __('Security activity erased.', 'thinkio-labs-edge-relay-cdn');
    }
    return new \WP_Error('action', __('Confirm the requested action.', 'thinkio-labs-edge-relay-cdn'));
}
function manage_action()
{
    require_manager();
    $section = isset($_POST['section']) && is_string($_POST['section']) ? sanitize_key(wp_unslash($_POST['section'])) : '';
    $tab = isset($_POST['tab']) && is_string($_POST['tab']) ? sanitize_key(wp_unslash($_POST['tab'])) : '';
    $op = isset($_POST['operation']) && is_string($_POST['operation']) ? sanitize_key(wp_unslash($_POST['operation'])) : '';
    if (!isset(sections()[$section][1][$tab]) || !(($op === 'save' && isset(fields()[$tab])) || in_array($op, allowed_ops()[$tab] ?? [], true))) {
        wp_die(esc_html__('Invalid operation.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 400]);
    }
    check_admin_referer('edge_relay_suite_' . $section . '_' . $tab . '_' . $op);
    $value = '';
    if (isset($_POST['value']) && is_string($_POST['value'])) {
        if ($op === 'path' || $op === 'single') {
            // Preserve URL-encoded slugs. Reject malformed inputs rather than silently targeting a different page.
            $input = trim(wp_unslash($_POST['value'])); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared with sanitize_url below and validated by local_page_url.
            $value = sanitize_url($input, ['https','http']);
            if ($value !== $input) { $value = ''; }
        } else {
            $value = sanitize_text_field(wp_unslash($_POST['value']));
        }
    }
    $confirmed = isset($_POST['confirmed']) && '1' === sanitize_key(wp_unslash($_POST['confirmed']));
    $dashboard = isset($_POST['origin']) && sanitize_key(wp_unslash($_POST['origin'])) === 'dashboard' && $tab === 'delivery' && in_array($op, ['path','clear'], true);
    $request_id = isset($_POST['request_id']) && is_string($_POST['request_id']) ? sanitize_key(wp_unslash($_POST['request_id'])) : '';
    $r = $op === 'save' ? clean_settings($tab) : submit_operation($op, $value, $confirmed, $request_id);
    set_transient('er_notice_' . get_current_user_id(), [is_wp_error($r) ? 'error' : 'success',is_wp_error($r) ? $r->get_error_message() : $r], 90);
    $destination = $dashboard ? admin_url('index.php') : page_url($section, $tab);
    if ($tab === 'delivery' && $op === 'save' && isset($_POST['er_timestamp_only'])) {
        $destination = page_url('cache', 'cache-test');
    }
    if ('security' === $section && 'activity' === $tab) {
        $destination = activity_list_url(activity_list_args(
            isset($_POST['activity_view']) && is_string($_POST['activity_view']) ? sanitize_key(wp_unslash($_POST['activity_view'])) : '',
            isset($_POST['activity_sort']) && is_string($_POST['activity_sort']) ? sanitize_key(wp_unslash($_POST['activity_sort'])) : '',
            isset($_POST['activity_order']) && is_string($_POST['activity_order']) ? sanitize_key(wp_unslash($_POST['activity_order'])) : '',
            isset($_POST['activity_page']) && is_string($_POST['activity_page']) ? intval(wp_unslash($_POST['activity_page'])) : 1
        ));
    }
    if ($tab === 'preload' && $op !== 'save') { $destination .= '#er-preload-progress'; }
    wp_safe_redirect($destination);
    exit;
}
add_action('admin_post_edge_relay_suite', __NAMESPACE__ . '\\manage_action');
function command_form($section, $tab, $op, $label, $prompt = '', $confirm = false, $choices = [], $dashboard = false)
{
    echo '<form class="edge-relay-actions" action="' . esc_url(admin_url('admin-post.php')) . '" method="post">';
    form_fields($section, $tab, $op);
    echo '<input type="hidden" name="request_id" value="' . esc_attr(wp_generate_uuid4()) . '">';
    if ($op === 'stop_preload') {
        $job = get_option('edge_relay_preload_job', []);
        echo '<input type="hidden" name="value" value="' . esc_attr($job ? preload_run_id($job) : '') . '">';
    }
    if ($dashboard) { echo '<input type="hidden" name="origin" value="dashboard">'; }
    if ($choices) {
        echo '<label>' . esc_html($prompt) . ' <select name="value"' . ($op === 'clean' ? ' required' : '') . '>';
        if ($op === 'clean') { echo '<option value="" selected disabled>' . esc_html__('Choose a category', 'thinkio-labs-edge-relay-cdn') . '</option>'; }
        foreach ($choices as $k => $v) {
            $locked = $op === 'clean' && $k === 'all' && !paid_maintenance();
            echo '<option value="' . esc_attr($k) . '"' . disabled($locked, true, false) . '>' . esc_html($v) . '</option>';
        }echo '</select></label>';
    } elseif ($prompt) {
        $target = isset($_GET['target']) && is_string($_GET['target']) ? sanitize_text_field(wp_unslash($_GET['target'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Prefill only.
        if (($op === 'path' || $op === 'single') && isset($_GET['target']) && is_string($_GET['target'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Prefill only.
            $target = sanitize_url(wp_unslash($_GET['target']), ['https','http']); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Prefill only.
        }
        echo '<label>' . esc_html($prompt) . ' <input type="text" name="value" value="' . esc_attr($target) . '" required></label>';
        if ($op === 'path' || $op === 'single') {
            $prefix = wp_parse_url(home_url('/'), PHP_URL_PATH);
            if ($prefix && $prefix !== '/') {
                /* translators: %s is the current site's home path, for example /north/. */
                echo '<span class="er-hint">' . esc_html(sprintf(__('Enter a path with or without the site prefix %s.', 'thinkio-labs-edge-relay-cdn'), $prefix)) . '</span>';
            }
        }
    }
    if ($confirm) {
        $confirmation = $op === 'clean' && !paid_maintenance()
            ? __('I understand that Free cleanup permanently deletes these records without a rollback point.', 'thinkio-labs-edge-relay-cdn')
            : __('Confirm this change', 'thinkio-labs-edge-relay-cdn');
        if ($op === 'clean' && paid_maintenance()) {
            $confirmation = __('I have reviewed the selected records. Completed batches can be restored for seven days.', 'thinkio-labs-edge-relay-cdn');
        }
        if ($op==='clear') { $confirmation=__('Clear saved page copies for this site. Leave Object Cache and the CDN cache unchanged.','thinkio-labs-edge-relay-cdn'); }
        echo '<label><input type="checkbox" name="confirmed" value="1" required> ' . esc_html($confirmation) . '</label>';
    }
    $reason = operation_unavailable($op);
    $id = wp_unique_id('er-action-');
    echo '<button class="button" type="submit" data-er-op="' . esc_attr($op) . '" aria-describedby="' . esc_attr($id) . '" ' . disabled($reason !== '', true, false) . '>' . esc_html($label) . '</button>';
    echo '<span class="er-action-note" id="' . esc_attr($id) . '"' . ($reason === '' ? ' hidden' : '') . '>' . esc_html($reason) . '</span>';
    action_help($op, $label);
    echo '</form>';
}
function grid($heads, $rows)
{
    echo '<div class="er-table-scroll" role="region" aria-label="' . esc_attr__('Results', 'thinkio-labs-edge-relay-cdn') . '" tabindex="0"><table class="widefat striped"><thead><tr>';
    foreach ($heads as $h) {
        echo '<th scope="col">' . esc_html($h) . '</th>';
    }echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $v) {
            echo '<td>' . esc_html((string)$v) . '</td>';
        }echo '</tr>';
    }
    if (!$rows) {
        echo '<tr><td colspan="' . esc_attr(count($heads)) . '">' . esc_html__('No records.', 'thinkio-labs-edge-relay-cdn') . '</td></tr>';
    }echo '</tbody></table></div>';
}
