<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function render_console($section, $tab, $config, $label, $tabs, $notice) {
    admin_header($section, $label, null, $tab);
    echo '<nav class="er-tabs" aria-label="' . esc_attr__('Section tabs', 'thinkio-labs-edge-relay-cdn') . '">';
    $catalog = pro_catalog();
    $registered = registered_sections();
    // Mark only destinations that show a preview. Protection and Activity have Free controls.
    $previews = [];
    foreach ($catalog as $key => $feature) {
        if ($feature['section'] === $section && isset($tabs[$key]) && !in_array($key, ['protection', 'activity'], true)) {
            $previews[$key] = !pro_feature_available($key, $feature, $registered);
        }
    }
    // Group related screens without changing existing route, help or form identifiers.
    $groups = [
        'cache' => ['events', 'expiry', 'refresh'],
        'tools' => ['headers', 'delivery-watch'],
        'speed' => ['files', 'script-advisor'],
    ];
    $group = array_intersect($groups[$section] ?? [], array_keys($tabs));
    $parent = reset($group);
    $grouped = in_array($tab, $group, true);
    $links = $tabs;
    if ($section === 'cache') {
        $links['delivery'] = __('Settings', 'thinkio-labs-edge-relay-cdn');
        $links['events'] = __('Refresh rules', 'thinkio-labs-edge-relay-cdn');
        $tabs['expiry'] = __('Scheduled clearing', 'thinkio-labs-edge-relay-cdn');
    } elseif ($section === 'tools') {
        $links['headers'] = __('Delivery checks', 'thinkio-labs-edge-relay-cdn');
        $tabs['headers'] = __('Check now', 'thinkio-labs-edge-relay-cdn');
        $tabs['delivery-watch'] = __('Schedule checks', 'thinkio-labs-edge-relay-cdn');
    }
    foreach ($links as $key => $name) {
        if ($key !== $parent && in_array($key, $group, true)) { continue; }
        $deep = in_array($key, ['advanced','advisories','autoload','server'], true) && $key !== $tab;
        if ($deep) { echo '<span class="er-deep">'; }
        tab_link(page_url($section, $key), $name, $key === $tab || ($grouped && $key === $parent), !empty($previews[$key]));
        if ($deep) { echo '</span>'; }
    }
    echo '</nav>';
    if ($grouped && count($group) > 1) {
        echo '<nav class="er-tabs er-subtabs" aria-label="' . esc_attr($links[$parent]) . '">';
        foreach ($group as $key) {
            tab_link(page_url($section, $key), $tabs[$key], $key === $tab, !empty($previews[$key]));
        }
        echo '</nav>';
    }
    if ($notice) {
        admin_feedback($notice[0], $notice[1], '', true);
    }
    if ('security' === $section && 'hide-admin-login' === $tab) {
        Login\screen();
        echo '</div>';
        return;
    }
    echo '<div class="er-columns"><div class="er-stack">';
    if ($section === 'security' && in_array($tab, ['protection','access'], true)) { ip_status_banner($tab, $config); }
    if ($section === 'security' && in_array($tab,['activity','protection'],true) && $config['monitor'] && !security_store_ready()) {
        admin_feedback('error', __('Security recording is unavailable.', 'thinkio-labs-edge-relay-cdn'), __('Ask your host to check the database user’s permission to create the Edge Relay security tables. New events and automatic limits need these tables.', 'thinkio-labs-edge-relay-cdn'));
    }
    section_guide($tab, $config);
    $feature = $catalog[$tab] ?? null;
    if ('schedule' !== $tab && !empty($previews[$tab])) {
        pro_preview($tab, $feature);
    } else {
        do_action('edge_relay_settings_tab', $section, $tab);
    }
    $all = fields();
    $schedule_preview = $tab === 'schedule' && empty($all['schedule']);
    if ($schedule_preview) {
        pro_preview('schedule', $catalog['schedule']);
    }
    if ($schedule_preview && 'off' !== (get_option('edge_relay_suite', [])['cleanup_cycle'] ?? 'off')) { admin_feedback('warning', __('Scheduled cleanup is paused.', 'thinkio-labs-edge-relay-cdn'), __('Your saved categories and frequency take effect again when Pro is active.', 'thinkio-labs-edge-relay-cdn')); }
    if ($tab === 'loading') { placeholder_examples($config); }
    if (!$schedule_preview && isset($all[$tab])) {
        echo '<form class="er-stack" data-er-preferences method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        form_fields($section, $tab, 'save');
        if ('access' === $tab) { echo '<input type="hidden" name="opened_ip_mode" value="' . esc_attr($config['ip_rules']) . '">'; }
        foreach (admin_field_groups()[$tab] as $group) {
            [$title, $keys] = $group;
            $more = in_array(explode(' ', $keys)[0], ['xml','types','campaigns','placeholder','original_gzip','defer','widgets','compact'],true);
            if ($more) { echo '<div class="er-deep">'; }
            card_start($title);
            foreach (explode(' ', $keys) as $key) {
                if ($key === 'css_all' || $key === 'js_all') {
                    asset_scope_fields($tab, $config, $all[$tab]);
                    continue;
                }
                if ($key === 'css_allow' || $key === 'js_allow') { continue; }
                if ($tab === 'network' && $key === 'original_gzip') {
                    echo '<p id="er-original-options" tabindex="-1">' . esc_html__('Original files are the styles, scripts and images your site already serves. If your host or CDN already delivers these the way you want, you can leave these three settings at their defaults. Saving prepares the rules. The next section lets you apply them to a folder.', 'thinkio-labs-edge-relay-cdn') . '</p>';
                }
                if ($key === 'toolbar_roles') { echo '<span id="er-clear-permissions"></span>'; }
            setting_row($key, $all[$tab][$key], $config[$key]);
                if ('delivery' === $tab && 'page' === $key && empty($config['page'])) { page_cache_review(); }
                if ($tab === 'html' && $key === 'compact') {
                    echo '<p id="er-compaction-overlap" class="er-dependency"' . ('maximum' === $config['minify_html'] ? '' : ' hidden') . '>' . esc_html__('Maximum HTML minification already tightens opening tags and removes ordinary HTML comments. Changing HTML compaction can therefore produce the same page source while Maximum is selected.', 'thinkio-labs-edge-relay-cdn') . '</p>';
                }
                if ($tab === 'protection' && $key === 'threshold') { signin_window_row($config); }
            }
            card_end();
            if ($more) { echo '</div>'; }
        }
        if ($section === 'security' && in_array($tab,['access','protection'],true)) { security_change_preview($config); }
        if ('speed' === $section) {
            echo '<div hidden class="er-review er-card er-operations"><h2>' . esc_html__('Review your changes', 'thinkio-labs-edge-relay-cdn') . '</h2><ul></ul><p>' . esc_html__('After saving, check your menus, forms and checkout on a phone.', 'thinkio-labs-edge-relay-cdn') . '</p><button type="button" class="button" data-er-edit>' . esc_html__('Keep editing','thinkio-labs-edge-relay-cdn') . '</button></div>';
        }
        echo '<div class="er-actions"><button type="submit" class="button button-primary" ' . ($tab === 'preload' ? 'data-restart-text="' . esc_attr__('Save and restart preload','thinkio-labs-edge-relay-cdn') . '" ' : '') . 'data-review-text="' . esc_attr__('Review changes','thinkio-labs-edge-relay-cdn') . '">' . ($tab === 'network' ? esc_html__('Save delivery settings', 'thinkio-labs-edge-relay-cdn') : ($tab === 'preload' ? esc_html__('Save preload settings','thinkio-labs-edge-relay-cdn') : esc_html__('Save changes','thinkio-labs-edge-relay-cdn'))) . '</button><button type="button" class="button" hidden data-er-discard>' . esc_html__('Discard edits','thinkio-labs-edge-relay-cdn') . '</button></div></form>';
    }
    if (!paid_maintenance() && !has_action('edge_relay_general_quick_setup')) {
        $inline_examples = [
            'media:images' => ['formats', __('Compare WebP and AVIF copies of a sample photo on a supported server.', 'thinkio-labs-edge-relay-cdn')],
            'security:protection' => ['protection', __('Compare the default sign-in limit with a custom policy.', 'thinkio-labs-edge-relay-cdn')],
            'database:cleanup' => ['undo', __('Free cleanups are permanent. See how Pro restores a batch created with Pro active.', 'thinkio-labs-edge-relay-cdn')],
            'cache:delivery' => ['refresh', __('See how background refresh works as a page expires.', 'thinkio-labs-edge-relay-cdn')],
        ];
        if (isset($inline_examples[$section . ':' . $tab])) {
            $example = $inline_examples[$section . ':' . $tab];
            echo '<p class="er-inline-example"><strong>' . esc_html__('Pro example', 'thinkio-labs-edge-relay-cdn') . '</strong> ' . esc_html($example[1]) . ' ';
            pro_tour_link($example[0]);
            echo '</p>';
        }
    }
    if ($section === 'speed' && $tab === 'network') { original_delivery_steps($config); }
    if ($section === 'speed' && $tab === 'html') { html_test_card(); }
    if ($tab === 'events') {
        echo '<p>';
        tab_link(page_url('tools','history'), __('Page Cache history', 'thinkio-labs-edge-relay-cdn'), false, !pro_feature_available('history', $catalog['history'], $registered));
        echo '</p>';
    }
    if ($tab === 'expiry') { card_start(__('Upcoming clears', 'thinkio-labs-edge-relay-cdn')); clearing_schedule($config); card_end(); }
    if ($tab === 'events' && ($config['update'] === 'none' || $config['publish'] === 'none')) {
        admin_feedback('warning', __('Existing copies stay in use for the actions set to Keep existing pages.', 'thinkio-labs-edge-relay-cdn'), __('Those actions do not start a preload. Keeping pages on update also keeps copies after comment and stock changes. Clear manually or wait for expiration.', 'thinkio-labs-edge-relay-cdn'));
    }
    if ($tab === 'rules') {
        echo '<p>' . esc_html__('Exact paths include the trailing slash. Use the final address after redirects, such as /about/.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
    if ($tab === 'schedule' && !$schedule_preview) {
        $next = wp_next_scheduled('edge_relay_db_job');
        echo '<p>' . esc_html__('A new daily or weekly schedule starts in about 24 hours. The selected frequency applies after that.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        if ($next) { echo '<p><strong>' . esc_html__('Next scheduled cleanup', 'thinkio-labs-edge-relay-cdn') . '</strong> ' . esc_html(wp_date('Y-m-d H:i T', $next)) . '</p>'; }
    }
    if ($tab !== 'delivery' && isset(allowed_ops()[$tab])) {
        echo '<section class="er-card er-operations">';
        render_operations($section, $tab, $config);
        echo '</section>';
    }
    if ('tools' === $section && 'overview' === $tab) { reset_panel(); }
    echo '</div><aside class="er-rail" aria-label="' . esc_attr__('Section summary', 'thinkio-labs-edge-relay-cdn') . '">';
    section_summary($section, $tab, $config, $all);
    if ($section === 'cache' && $tab === 'delivery') {
        local_cache_tools(false);
        echo '<p><a href="' . esc_url(page_url('cache','events').'#er-clear-permissions') . '">' . esc_html__('Who can clear Page Cache?', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
    }
    echo '</aside></div></div>';
}

function render_operations($section, $tab, $config) {
switch($tab){
    case 'server': server_examples();command_form($section,$tab,'probe',__('Check homepage headers', 'thinkio-labs-edge-relay-cdn'));break;
    case 'preload':
        $job = get_option('edge_relay_preload_job', []);
        $state = preload_status($job, $config);
        $active = $job && empty($job['completed']) && $state !== 'stopped';
        echo '<h2 id="er-preload-progress">' . esc_html__('Preload progress', 'thinkio-labs-edge-relay-cdn') . '</h2>';
        echo '<div data-er-preload-report>';
        render_preload_report($job, $config, $state);
        echo '</div>';
        echo '<span class="screen-reader-text" data-er-preload-announcement role="status">' . esc_html(preload_status_label($state)) . '</span>';
        echo '<div data-er-preload-start' . ($active ? ' hidden' : '') . '>';
        command_form($section, $tab, 'restart', __('Start preload', 'thinkio-labs-edge-relay-cdn'));
        echo '</div><div data-er-preload-stop' . (!$active ? ' hidden' : '') . '>';
        command_form($section, $tab, 'stop_preload', __('Stop preloading', 'thinkio-labs-edge-relay-cdn'));
        echo '</div><h3 class="er-preload-single">' . esc_html__('Preload one page', 'thinkio-labs-edge-relay-cdn') . '</h3>';
        command_form($section, $tab, 'single', __('Warm page', 'thinkio-labs-edge-relay-cdn'), __('Public path, e.g. /news/', 'thinkio-labs-edge-relay-cdn'));
        break;
    case 'images': require_once dirname(__DIR__).'/pro/templates/media-library.php';render_media($section,$tab);break;
    case 'cleanup':
        cleanup_screen($section, $tab); break;
    case 'activity':
        activity_table($config); break;
    case 'overview':
        echo '<h2>' . esc_html__('Site status', 'thinkio-labs-edge-relay-cdn') . '</h2>';
        $id=\EdgeRelay\active();grid([__('Setting', 'thinkio-labs-edge-relay-cdn'),__('Value', 'thinkio-labs-edge-relay-cdn')],[[__('CDN delivery', 'thinkio-labs-edge-relay-cdn'),cdn_delivery_status($id)[0]],[__('Selected provider', 'thinkio-labs-edge-relay-cdn'),\EdgeRelay\providers()[$id]??__('None selected', 'thinkio-labs-edge-relay-cdn')],[__('Public page cache', 'thinkio-labs-edge-relay-cdn'),$config['page']?__('On', 'thinkio-labs-edge-relay-cdn'):__('Off', 'thinkio-labs-edge-relay-cdn')],[__('Next background pass', 'thinkio-labs-edge-relay-cdn'),wp_next_scheduled('edge_relay_tick')?wp_date('Y-m-d H:i',wp_next_scheduled('edge_relay_tick')):__('Idle', 'thinkio-labs-edge-relay-cdn')]]);
        $rows=storage_stats();
        grid([__('Stored files', 'thinkio-labs-edge-relay-cdn'),__('Count', 'thinkio-labs-edge-relay-cdn'),__('Disk usage', 'thinkio-labs-edge-relay-cdn')],$rows);
        echo '<p>' . esc_html__('These counts measure files on disk. Old page files can remain after a clear, even though visitors can no longer use them. Older asset URLs remain available for previously loaded pages.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        command_form($section,$tab,'clear_assets',__('Invalidate pages and generated assets', 'thinkio-labs-edge-relay-cdn'));break;
}
}
