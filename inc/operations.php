<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

require_once __DIR__ . '/guided-media.php';
require_once __DIR__ . '/preload-report.php';

function local_widget_visible()
{
    return get_option('edge_relay_local_widget', 'off') === 'on';
}

add_action('admin_post_edge_relay_local_widget', function () {
    require_manager();
    check_admin_referer('edge_relay_local_widget');
    $on = isset($_POST['visibility']) && 'on' === sanitize_key(wp_unslash($_POST['visibility']));
    update_option('edge_relay_local_widget', $on ? 'on' : 'off', false);
    wp_safe_redirect(page_url('cache', 'delivery'));
    exit;
});

function local_cache_tools($dashboard)
{
    echo '<section class="er-card er-tools">';
    if ($dashboard) {
        $page_cache = conf()['page'];
        echo '<p class="er-cache-status"><strong>' . esc_html__('Public page caching', 'thinkio-labs-edge-relay-cdn') . '</strong><span class="er-state' . ($page_cache ? '' : ' er-off') . '">' . esc_html(state_label($page_cache)) . '</span></p>';
    }

    if (!$dashboard) { echo '<h2>' . esc_html__('Page Cache tools','thinkio-labs-edge-relay-cdn') . '</h2>'; }
    echo '<p>' . esc_html__('Enter a path to refresh its saved page copy, or clear the entire Page Cache for this site. WordPress content, Redis objects and the CDN cache stay unchanged.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    command_form('cache','delivery','path',__('Clear Page Cache for this path','thinkio-labs-edge-relay-cdn'),__('Page path (for example /news/)','thinkio-labs-edge-relay-cdn'),false,[],$dashboard);
    command_form('cache','delivery','clear',__('Clear entire Page Cache','thinkio-labs-edge-relay-cdn'),'',true,[],$dashboard);
    if ($dashboard) {
        echo '<p><a href="' . esc_url(page_url('cache','delivery')) . '">' . esc_html__('Open Page Cache settings','thinkio-labs-edge-relay-cdn') . '</a></p>';
    } else {
        $on = local_widget_visible();
        echo '<form method="post" class="er-toggle-form" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="edge_relay_local_widget"><input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('edge_relay_local_widget')) . '">';
        echo '<div class="er-label"><label for="er-local-widget">' . esc_html__('Show on Dashboard','thinkio-labs-edge-relay-cdn') . '</label>';
        field_help(__('Show on Dashboard','thinkio-labs-edge-relay-cdn'), __('Add Page Cache clearing controls to the Edge Relay widget on Dashboard Home. If the main widget is off, only Page Cache tools appear.', 'thinkio-labs-edge-relay-cdn'));
        echo '</div><button id="er-local-widget" class="er-switch-input" role="switch" type="submit" aria-label="' . esc_attr__('Show Page Cache tools on Dashboard','thinkio-labs-edge-relay-cdn') . '" aria-checked="' . ($on ? 'true' : 'false') . '" name="visibility" value="' . ($on ? 'off' : 'on') . '"></button></form>';
    }
    echo '</section>';
}

function fresh_option($name, $default = false)
{
    wp_cache_delete($name, 'options');
    wp_cache_delete('notoptions', 'options');
    return get_option($name, $default);
}

function lease_active($name)
{
    return (int)get_option('edge_relay_job_' . $name) >= time();
}

function run_job_worker($name, $callback)
{
    $token = acquire($name, $name === 'preload' ? 180 : 1800);
    if (!$token) { return; }
    try {
        fresh_option($name === 'preload' ? 'edge_relay_preload_job' : 'edge_relay_media_scan');
        $callback();
    } finally {
        release($name, $token);
    }
}

function job_snapshot($type)
{
    if ($type === 'preload') {
        $job = get_option('edge_relay_preload_job', []);
        $status = preload_status_label(preload_status($job, conf()));
        $issue = $job['last_issue'] ?? [];
        $last = '';
        if ($issue) {
            $reason = empty($issue['http']) ? __('No HTTP response', 'thinkio-labs-edge-relay-cdn') : 'HTTP ' . (int) $issue['http'];
            $last = $reason . ' ' . ($issue['path'] ?? '/');
        }
        return [$status, (int)($job['ok'] ?? 0), (int)($job['errors'] ?? 0), (int)($job['skipped'] ?? 0), $last];
    }
    $scan = get_option('edge_relay_media_scan');
    $job = $scan ?: get_option('edge_relay_media_last', []);
    $stopping = $scan && get_option('edge_relay_media_stop') === ($scan['id'] ?? 'legacy');
    $status = $scan ? ($stopping ? __('Stopping','thinkio-labs-edge-relay-cdn') : __('In progress','thinkio-labs-edge-relay-cdn')) : (!$job ? __('Idle','thinkio-labs-edge-relay-cdn') : (!empty($job['stopped']) ? __('Stopped','thinkio-labs-edge-relay-cdn') : __('Finished','thinkio-labs-edge-relay-cdn')));
    if (!$scan && !empty($job['settings_changed'])) {
        $status = __('Stopped because the image settings changed. Review the settings before starting another run.', 'thinkio-labs-edge-relay-cdn');
    }
    return [$status, (int)($job['done'] ?? 0), (int)($job['errors'] ?? 0)];
}

function stop_preload($expected)
{
    // Serialize stop submissions so an old browser tab cannot replace a newer run's request.
    $control = acquire('preload_control', 15);
    if (!$control) { return new \WP_Error('busy', __('Another preload request is being processed. Try again.', 'thinkio-labs-edge-relay-cdn')); }
    try {
        $job = fresh_option('edge_relay_preload_job');
        if (!$job || !empty($job['completed']) || preload_run_id($job) !== $expected) {
            return new \WP_Error('state', __('This run has ended. Check the current preload status.', 'thinkio-labs-edge-relay-cdn'));
        }
        update_option('edge_relay_preload_stop', $expected, false);
        $token = acquire('preload', 30);
        if (!$token) { return __('Stop requested. A request already in progress can finish.', 'thinkio-labs-edge-relay-cdn'); }
        try {
            $job = fresh_option('edge_relay_preload_job');
            if ($job && empty($job['completed']) && preload_run_id($job) === $expected) {
                update_option('edge_relay_preload_job', finish_preload($job, true), false);
            }
        } finally {
            release('preload', $token);
        }
        return __('Preloading stopped. Pages already cached keep their normal expiry time.', 'thinkio-labs-edge-relay-cdn');
    } finally {
        release('preload_control', $control);
    }
}

function operation_unavailable($op)
{
    if ($op === 'stop_preload') {
        $job = get_option('edge_relay_preload_job');
        if (!$job || !empty($job['completed'])) { return __('There is no preload run to stop.', 'thinkio-labs-edge-relay-cdn'); }
        if (preload_stop_requested($job)) { return __('A stop has already been requested.', 'thinkio-labs-edge-relay-cdn'); }
    }
    if ($op === 'restart' || $op === 'single') {
        $cfg = conf();
        if (!$cfg['page']) { return __('Enable public page caching under Page Cache first.', 'thinkio-labs-edge-relay-cdn'); }
        if ($op === 'restart' && !$cfg['warm']) { return __('Enable background preload and save changes first.', 'thinkio-labs-edge-relay-cdn'); }
        $job = get_option('edge_relay_preload_job');
        if ($cfg['warm'] && (($job && empty($job['completed']) && !preload_stop_requested($job)) || lease_active('preload'))) { return __('A preload pass is already in progress.', 'thinkio-labs-edge-relay-cdn'); }
        if ($op === 'restart' && !lines($cfg['sources']) && !lines($cfg['maps']) && empty($cfg['warm_attachments'])) { return __('Add at least one content source or sitemap, then save changes.', 'thinkio-labs-edge-relay-cdn'); }
    }
    if (in_array($op, ['scan','restore_library','optimize','restore','stop'], true)) {
        $scan = get_option('edge_relay_media_scan');
        if ($op === 'stop') {
            if (!$scan) { return __('There is no active media job to stop.', 'thinkio-labs-edge-relay-cdn'); }
            if (get_option('edge_relay_media_stop') === ($scan['id'] ?? 'legacy')) { return __('A stop has already been requested.', 'thinkio-labs-edge-relay-cdn'); }
        } elseif ($scan || lease_active('media_scan')) {
            return __('Media processing is in progress. Wait for it to finish.', 'thinkio-labs-edge-relay-cdn');
        }
    }
    if ($op === 'clean' && lease_active('db')) { return __('Database cleanup is already running.', 'thinkio-labs-edge-relay-cdn'); }
    return '';
}

add_filter('heartbeat_received', function ($reply, $data) {
    if (!empty($data['edge_relay_jobs']) && current_user_can('manage_options')) {
        $states = [];
        foreach (['restart','stop_preload','single','scan','stop','optimize','restore','clean'] as $op) { $states[$op] = operation_unavailable($op); }
        $reply['edge_relay_jobs'] = ['buttons'=>$states, 'preload'=>job_snapshot('preload'), 'media'=>job_snapshot('media')];
        if (!empty($data['edge_relay_preload_panel'])) {
            $job = get_option('edge_relay_preload_job', []);
            $cfg = conf();
            $state = preload_status($job, $cfg);
            $reply['edge_relay_jobs']['preloadPanel'] = [
                'html'=>preload_report($job, $cfg, $state), 'label'=>preload_status_label($state),
                'active'=>$job && empty($job['completed']) && $state !== 'stopped', 'id'=>$job ? preload_run_id($job) : '',
            ];
        }
    }
    return $reply;
}, 10, 2);

function finish_requested_stop($scan)
{
    if (fresh_option('edge_relay_media_stop') !== ($scan['id'] ?? 'legacy')) { return false; }
    $scan['stopped'] = true;
    update_option('edge_relay_media_last', $scan, false);
    delete_option('edge_relay_media_scan');
    delete_option('edge_relay_media_stop');
    return true;
}

function change_background_job($op, $expected_job = '')
{
    $preload = $op === 'restart';
    $name = $preload ? 'preload' : 'media_scan';
    $token = acquire($name, 30);
    if (!$token) {
        $scan = fresh_option('edge_relay_media_scan');
        if ($op === 'stop' && $scan) {
            if ($expected_job !== '' && ($scan['id'] ?? 'legacy') !== $expected_job) { return new \WP_Error('stale_job', __('The previous job has ended. Refreshing the current status.', 'thinkio-labs-edge-relay-cdn')); }
            update_option('edge_relay_media_stop', $scan['id'] ?? 'legacy', false);
            return __('Stop requested. The current attachment can finish.', 'thinkio-labs-edge-relay-cdn');
        }
        return new \WP_Error('busy', __('A background operation is already running.', 'thinkio-labs-edge-relay-cdn'));
    }
    try {
        if ($preload) {
            $job = fresh_option('edge_relay_preload_job');
            if ($job && empty($job['completed']) && !preload_stop_requested($job, true)) { return new \WP_Error('busy',__('A preload pass is already in progress.','thinkio-labs-edge-relay-cdn')); }
            update_option('edge_relay_preload_job', fresh_job(conf()), false);
        } else {
            $scan = fresh_option('edge_relay_media_scan');
            if ($op === 'stop' && $scan) {
                if ($expected_job !== '' && ($scan['id'] ?? 'legacy') !== $expected_job) { return new \WP_Error('stale_job', __('The previous job has ended. Refreshing the current status.', 'thinkio-labs-edge-relay-cdn')); }
                update_option('edge_relay_media_stop', $scan['id'] ?? 'legacy', false);
                finish_requested_stop($scan);
                return __('Media job stopped. Completed work was kept.', 'thinkio-labs-edge-relay-cdn');
            }
            if ($scan || $op === 'stop') { return new \WP_Error('state', __('The library job has changed. Refresh the page.', 'thinkio-labs-edge-relay-cdn')); }
            $job = ['id'=>wp_generate_uuid4(),'after'=>0,'done'=>0,'errors'=>0,'incomplete_photos'=>0];
            if ($op === 'restore_library') {
                $scope = media_recovery_scope(true);
                if (!$scope) { return new \WP_Error('read', __('Could not count recovery records. Try again.', 'thinkio-labs-edge-relay-cdn')); }
                if (!$scope['total']) { return new \WP_Error('empty', __('There are no photos with recovery records.', 'thinkio-labs-edge-relay-cdn')); }
                $job += $scope + ['mode'=>'restore','owner'=>get_current_user_id(),'incomplete_photos'=>0];
            } else {
                $cfg = conf();
                $job += ['mode'=>'optimize', 'total'=>media_summaries()[0], 'format'=>$cfg['format'], 'quality'=>$cfg['quality']];
            }
            update_option('edge_relay_media_scan', $job, false);
        }
        schedule_jobs();
        if ($op === 'restore_library') { return __('Library restore queued.', 'thinkio-labs-edge-relay-cdn'); }
        return $preload ? __('Preload queued.', 'thinkio-labs-edge-relay-cdn') : __('Library optimization queued.', 'thinkio-labs-edge-relay-cdn');
    } finally {
        release($name, $token);
    }
}

function submit_operation($op, $value, $confirmed, $id, &$single = null)
{
    if ($id !== '' && wp_is_uuid($id, 4)) {
        $owner = 'form_' . get_current_user_id();
        $lock = acquire($owner, 15);
        if (!$lock) { return new \WP_Error('busy', __('Another submission is being handled.', 'thinkio-labs-edge-relay-cdn')); }
        try {
            $key = 'er_requests_' . get_current_user_id();
            $recent = (array)get_transient($key);
            if (isset($recent[$id])) { return new \WP_Error('duplicate', __('This request was already submitted. Refresh the page for a new action.', 'thinkio-labs-edge-relay-cdn')); }
            $recent[$id] = time();
            set_transient($key, array_slice($recent, -100, null, true), DAY_IN_SECONDS);
        } finally {
            release($owner, $lock);
        }
    }
    return perform($op, $value, $confirmed, $single);
}

function ip_status_banner($tab, $cfg) {
    $active = ip_rules_enabled($cfg);
    $title = $active ? __('Your saved IP rules are active.', 'thinkio-labs-edge-relay-cdn') : __('Your saved IP rules are paused.', 'thinkio-labs-edge-relay-cdn');
    if ($cfg['ip_rules'] === 'monitor') {
        $reason = $cfg['monitor'] ? __('They follow monitoring, which is on.', 'thinkio-labs-edge-relay-cdn') : __('They follow monitoring, which is off.', 'thinkio-labs-edge-relay-cdn');
    } else {
        $reason = $active ? __('Always apply is selected.', 'thinkio-labs-edge-relay-cdn') : __('Pause is selected.', 'thinkio-labs-edge-relay-cdn');
    }
    $target = $tab === 'access' ? 'protection' : 'access';
    $link_text = $tab === 'access' ? __('Open Protection settings', 'thinkio-labs-edge-relay-cdn') : __('Open IP rules', 'thinkio-labs-edge-relay-cdn');
    admin_feedback($active ? 'success' : 'warning', $title, $reason, false, page_url('security', $target), $link_text);
}

function security_change_preview($cfg) {
    echo '<p class="er-pending-state" id="er-security-preview" aria-live="polite" data-mode="' . esc_attr($cfg['ip_rules']) . '" data-monitor="' . ($cfg['monitor'] ? '1' : '0') . '" data-auto="' . ($cfg['autoblock'] ? '1' : '0') . '" data-on="' . esc_attr__('After saving, your manual IP rules will be active.', 'thinkio-labs-edge-relay-cdn') . '" data-off="' . esc_attr__('After saving, your manual IP rules will be paused.', 'thinkio-labs-edge-relay-cdn') . '" data-follow="' . esc_attr__('Saving will turn on monitoring and set your manual IP rules to Follow security monitoring.', 'thinkio-labs-edge-relay-cdn') . '"></p>';
}

function section_guide($tab, $cfg)
{
    $guides = [
        'html'=>[__('Try one speed setting at a time','thinkio-labs-edge-relay-cdn'),[__('Open a public page in a signed-out window first. Try Basic under Minify HTML and save. Additional compaction is available under Advanced. Reload the same page and check its text and buttons. The question marks show what each option changes.','thinkio-labs-edge-relay-cdn')]],
        'expiry'=>[__('Clear a page on a schedule','thinkio-labs-edge-relay-cdn'),[__('For example, type 15 /news/ on its own line to schedule that page for clearing every 15 minutes. The next visit rebuilds the page. An untimed rule starts at the next cron check. A timed weekly rule such as 10080 /news/* @03:00 uses Monday in the site time zone. Clearing does not extend the normal lifetime.','thinkio-labs-edge-relay-cdn')]],
        'css'=>[__('Check your site design after saving','thinkio-labs-edge-relay-cdn'),[__('A stylesheet controls colors, spacing and layout. Test one change on a post, a menu and a form. If a layout changes, return to the old setting and save.','thinkio-labs-edge-relay-cdn')]],
        'js'=>[__('Check buttons and forms after saving','thinkio-labs-edge-relay-cdn'),[__('Scripts power actions such as opening a menu or choosing a booking time. Start with one script and test that action on a phone. Remove the matching rule and save to undo it.','thinkio-labs-edge-relay-cdn')]],
        'preload'=>[__('How to preload Page Cache','thinkio-labs-edge-relay-cdn'), [
            __('Saving different sources restarts the pass from the beginning. Separate mobile caching can make two requests per page.','thinkio-labs-edge-relay-cdn'),
            __('Enable public page caching in Page Cache. Here, turn on background preload, choose your sources and save changes.', 'thinkio-labs-edge-relay-cdn'),
            __('For a first pass, enter home, post and page on separate lines. Add a same-site sitemap only if it covers other URLs. Start with 3 pages per batch.', 'thinkio-labs-edge-relay-cdn'),
            __('Start preload queues a pass immediately. WordPress cron also starts eligible passes. The worker is scheduled once per minute and needs site traffic or a server cron calling WordPress.', 'thinkio-labs-edge-relay-cdn'),
            __('Pages reached counts addresses that responded with HTTP 200. See Cached, Bypassed and Could not confirm for the results of those visits. A page can respond successfully and still be excluded from caching. Skipped means an attachment led to a redirect or a media file instead of a page to warm. For an error, check Last failed request. Changes to the sources apply on the next pass. Stop preloading cancels the remaining work and keeps pages already cached. Start preload begins a fresh run.', 'thinkio-labs-edge-relay-cdn')]],
        'events'=>[__('Choose what to clear','thinkio-labs-edge-relay-cdn'),[__('Clear related pages refreshes the changed item and associated listings. Choose Clear entire Page Cache when a change affects many pages, such as a site-wide homepage feed. Keep existing pages lets them expire on their normal schedule.', 'thinkio-labs-edge-relay-cdn')]],
        'images'=>[__('Before you optimize','thinkio-labs-edge-relay-cdn'),[__('Free uses JPEG or PNG at quality 80. In Pro you can change the format and quality. Try Optimize this photo on a JPEG or PNG. Compare the two previews and file sizes, then check that you reviewed the result. Choose Optimize All Photos and confirm. The library processes up to two photos per batch. Stop keeps completed changes.', 'thinkio-labs-edge-relay-cdn')]],
        'schedule'=>[__('Schedule database cleanup','thinkio-labs-edge-relay-cdn'),[__('Preview the candidate counts in Database → Cleanup. In Pro, select categories by name, choose a frequency and save. Choose Off to stop future runs. The selected categories share a per-table limit for each scheduled run.', 'thinkio-labs-edge-relay-cdn')]],
        'protection'=>[__('How protection works', 'thinkio-labs-edge-relay-cdn'), [
            __('For a log of security events, turn on Record security activity. Turn on failed sign-in blocking to temporarily restrict the IP after repeated failures. It also turns on recording.', 'thinkio-labs-edge-relay-cdn'),
            __('Turning either switch on and saving selects Follow security monitoring in IP rules. Turning monitoring off switches off automatic sign-in blocking and pauses lists that follow monitoring.', 'thinkio-labs-edge-relay-cdn'),
            __('To keep an address blocked while recording is off, choose Always apply my IP rules on the IP rules tab. Saving other settings keeps that choice until you turn either protection switch on again.', 'thinkio-labs-edge-relay-cdn')]],
        'access'=>[__('When should my IP rules apply?', 'thinkio-labs-edge-relay-cdn'), [
            __('Follow security monitoring — choose this to use one switch. Your lists apply while Record security activity is on. Failed sign-in blocking can be off.', 'thinkio-labs-edge-relay-cdn'),
            __('Always apply my IP rules — choose this to keep a block active even when recording is off.', 'thinkio-labs-edge-relay-cdn'),
            __('Pause my IP rules — keep the addresses saved and stop applying them. Monitoring and automatic sign-in blocking can still run. Turning either protection switch on later selects Follow security monitoring again.', 'thinkio-labs-edge-relay-cdn'),
            __('An active allow rule takes priority. The lists use the address WordPress sees. If several visitors share a connection or proxy, blocking that address can affect them all.', 'thinkio-labs-edge-relay-cdn')]],

    ];
    if (!isset($guides[$tab])) { return; }
    [$title,$steps] = $guides[$tab];
    echo '<section class="er-card er-operations er-guide"><h2>' . esc_html($title) . '</h2><ol>';
    foreach ($steps as $step) { echo '<li>' . esc_html($step) . '</li>'; }
    echo '</ol>';
    if ($tab === 'preload') { echo '<a href="' . esc_url(page_url('cache','delivery')) . '">' . esc_html__('Open Page Cache settings','thinkio-labs-edge-relay-cdn') . '</a>'; }
    if ($tab === 'access') {
        echo '<p>' . esc_html__('Your current connection address', 'thinkio-labs-edge-relay-cdn') . ' <code>' . esc_html(current_ip()) . '</code></p>';
    }

    echo '</section>';
}

