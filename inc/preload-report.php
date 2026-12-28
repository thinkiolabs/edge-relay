<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function preload_status($job, $cfg)
{
    if (!empty($job['stopped'])) { return 'stopped'; }
    if (preload_stop_requested($job)) { return empty($job['completed']) && lease_active('preload') ? 'stopping' : 'stopped'; }
    if (!empty($job['completed'])) { return 'finished'; }
    if (!$cfg['page'] || !$cfg['warm']) { return 'paused'; }
    if (!$job) { return 'ready'; }
    return empty($job['started']) && empty($job['ok']) && empty($job['errors']) && empty($job['skipped']) ? 'queued' : 'running';
}

function preload_status_label($state)
{
    $labels = [
        'ready'=>__('Ready', 'thinkio-labs-edge-relay-cdn'), 'paused'=>__('Paused', 'thinkio-labs-edge-relay-cdn'),
        'queued'=>__('Queued', 'thinkio-labs-edge-relay-cdn'), 'running'=>__('In progress', 'thinkio-labs-edge-relay-cdn'),
        'stopping'=>__('Stopping', 'thinkio-labs-edge-relay-cdn'), 'stopped'=>__('Stopped', 'thinkio-labs-edge-relay-cdn'),
        'finished'=>__('Finished', 'thinkio-labs-edge-relay-cdn'),
    ];
    return $labels[$state];
}

function preload_source_name($source)
{
    if ($source === 'home') { return __('Homepage', 'thinkio-labs-edge-relay-cdn'); }
    if ($source === 'sitemap') { return __('Sitemap', 'thinkio-labs-edge-relay-cdn'); }
    $type = strpos($source, 'taxonomy:') === 0 ? get_taxonomy(substr($source, 9)) : get_post_type_object($source);
    return $type ? $type->labels->name : $source;
}

function preload_time($timestamp)
{
    return wp_date(get_option('date_format') . ' ' . get_option('time_format'), $timestamp);
}

function preload_error_reason($issue)
{
    $http = (int)($issue['http'] ?? 0);
    if (!$http) { return __('No response. Check whether the site can open its own public pages.', 'thinkio-labs-edge-relay-cdn'); }
    if ($http === 404 || $http === 410) {
        /* translators: %d: HTTP response status code. */
        return sprintf(__('HTTP %d. The page is missing. Check the link in your content or sitemap.', 'thinkio-labs-edge-relay-cdn'), $http);
    }
    if ($http === 401 || $http === 403) {
        /* translators: %d: HTTP response status code. */
        return sprintf(__('HTTP %d. Access was denied. Check that this page opens for a signed-out visitor.', 'thinkio-labs-edge-relay-cdn'), $http);
    }
    if ($http >= 300 && $http < 400) {
        /* translators: %d: HTTP response status code. */
        return sprintf(__('HTTP %d. This address redirects. Use its final public address.', 'thinkio-labs-edge-relay-cdn'), $http);
    }
    /* translators: %d: HTTP response status code. */
    return sprintf(__('HTTP %d. Open the page as a signed-out visitor and check the server response.', 'thinkio-labs-edge-relay-cdn'), $http);
}

function preload_report($job, $cfg, $state)
{
    ob_start();
    render_preload_report($job, $cfg, $state);
    return ob_get_clean();
}

function render_preload_report($job, $cfg, $state)
{
    $ok = (int)($job['ok'] ?? 0);
    $failed = (int)($job['errors'] ?? 0);
    $skipped = (int)($job['skipped'] ?? 0);
    $done = $ok + $failed + $skipped;
    $remaining = count($job['urls'] ?? []);
    $more = !empty($job['sources']) || !empty($job['maps']);
    $tick = wp_next_scheduled('edge_relay_tick');
    $waiting = in_array($state, ['ready','queued','running'], true);
    switch ($state) {
        case 'paused':
            $message = !$cfg['page'] ? __('Turn on public page caching under Page Cache to prepare pages for visitors.', 'thinkio-labs-edge-relay-cdn') : __('Enable background preload above and save your changes to let WordPress visit your pages.', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'ready':
            if (!lines($cfg['sources']) && !lines($cfg['maps']) && empty($cfg['warm_attachments'])) {
                $message = __('Choose a content source or enter a sitemap above, then save your changes.', 'thinkio-labs-edge-relay-cdn');
                break;
            }
            $message = __('Your saved sources are ready. Start preload to queue a run, or let WordPress start it at the next scheduled check.', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'queued':
            $message = __('Your run is queued. WordPress will begin visiting pages at its next background check. You can leave this tab.', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'running':
            $message = __('WordPress is visiting your pages in small batches so eligible pages can be ready for visitors. You can leave this tab.', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'stopping':
            $message = __('Stop requested. A request already in progress can finish. The remaining addresses will be dropped.', 'thinkio-labs-edge-relay-cdn');
            break;
        case 'stopped':
            $message = __('The remaining work was canceled. Pages already cached keep their normal expiry time. Choose Start preload when you want a new run.', 'thinkio-labs-edge-relay-cdn');
            break;
        default:
            if (!$done && empty($job['map_issue'])) {
                $message = __('No page addresses were found. Check your content sources for published pages or add a sitemap, then start a new run.', 'thinkio-labs-edge-relay-cdn');
            } elseif ($failed || !empty($job['map_issue'])) {
                $message = __('This run has finished. Review the issues below before starting another run.', 'thinkio-labs-edge-relay-cdn');
            } else {
                $message = __('WordPress has finished visiting the addresses it found. There is nothing more to process in this run.', 'thinkio-labs-edge-relay-cdn');
            }
    }
    $rows = [];
    if (!empty($job['started']) && empty($job['legacy_start'])) {
        $rows[__('Started', 'thinkio-labs-edge-relay-cdn')] = preload_time($job['started']);
    } elseif (!empty($job['queued'])) {
        $rows[__('Queued at', 'thinkio-labs-edge-relay-cdn')] = preload_time($job['queued']);
    }
    if ($job && $waiting) {
        $rows[__('Maximum visits per batch', 'thinkio-labs-edge-relay-cdn')] = number_format_i18n($cfg['rate']);
        $src = $remaining ? ($job['batch_source'] ?? '') : ($job['sources'][0] ?? (!empty($job['maps']) ? 'sitemap' : ''));
        $current = get_transient('er_preload_current');
        $visiting = $state === 'running' && $current && $current['id'] === preload_run_id($job);
        if ($visiting && $current['source'] !== '') { $src = $current['source']; }
        if ($src !== '') { $rows[__('Source', 'thinkio-labs-edge-relay-cdn')] = preload_source_name($src); }
        if ($visiting) { $rows[__('Currently visiting', 'thinkio-labs-edge-relay-cdn')] = $current['path']; }
        elseif ($remaining) { $rows[__('Next queued address', 'thinkio-labs-edge-relay-cdn')] = preload_path($job['urls'][0]); }
    }
    if (!empty($job['updated']) || !empty($job['completed'])) {
        $rows[__('Last activity', 'thinkio-labs-edge-relay-cdn')] = preload_time($job['updated'] ?? $job['completed']);
    }
    if ($state === 'finished' && $cfg['warm'] && $cfg['page'] && $cfg['repeat']) {
        $rows[__('Next run eligible from', 'thinkio-labs-edge-relay-cdn')] = preload_time($job['completed'] + $cfg['ttl']);
    }
    if ($waiting && $tick && $tick >= time()) { $rows[__('Next scheduled check', 'thinkio-labs-edge-relay-cdn')] = preload_time($tick); }
    $sources = array_merge(lines($cfg['sources']), lines($cfg['maps']));
    if (!empty($cfg['warm_attachments'])) { $sources[] = __('Attachment pages', 'thinkio-labs-edge-relay-cdn'); }
    $rows[__('Saved sources', 'thinkio-labs-edge-relay-cdn')] = implode(', ', array_unique($sources));
    if (!empty($job['mobile_requests'])) {
        $rows[__('Total page requests', 'thinkio-labs-edge-relay-cdn')] = number_format_i18n($done + $job['mobile_requests']);
        $rows[__('Mobile requests', 'thinkio-labs-edge-relay-cdn')] = number_format_i18n($job['mobile_requests']);
        $rows[__('Mobile cached', 'thinkio-labs-edge-relay-cdn')] = number_format_i18n($job['mobile_cached'] ?? 0);
        $rows[__('Mobile bypassed', 'thinkio-labs-edge-relay-cdn')] = number_format_i18n($job['mobile_bypassed'] ?? 0);
        $rows[__('Mobile unconfirmed', 'thinkio-labs-edge-relay-cdn')] = number_format_i18n($job['mobile_unknown'] ?? 0);
        $rows[__('Mobile failed', 'thinkio-labs-edge-relay-cdn')] = number_format_i18n($job['mobile_errors'] ?? 0);
    }
    $outcomes = ['ok'=>__('Pages reached', 'thinkio-labs-edge-relay-cdn'), 'skipped'=>__('Skipped', 'thinkio-labs-edge-relay-cdn'), 'errors'=>__('Failed', 'thinkio-labs-edge-relay-cdn')];
    $labels = ['cached'=>__('Cached', 'thinkio-labs-edge-relay-cdn'), 'bypassed'=>__('Bypassed', 'thinkio-labs-edge-relay-cdn'), 'unknown'=>__('Could not confirm', 'thinkio-labs-edge-relay-cdn')];
    $cached = (int) ($job['cached'] ?? 0);
    $bypassed = (int) ($job['bypassed'] ?? 0);
    ?>
    <div class="er-preload-state"><span class="er-state<?php echo in_array($state, ['stopped','paused','stopping'], true) ? ' er-off' : ''; ?>"><?php echo esc_html(preload_status_label($state)); ?></span>
        <p><?php echo esc_html($message); ?></p></div>
    <?php if ($job) : ?>
        <dl class="er-preload-counts">
            <?php foreach ([__('URLs processed', 'thinkio-labs-edge-relay-cdn')=>$done, $outcomes['ok']=>$ok, $outcomes['skipped']=>$skipped, $outcomes['errors']=>$failed] as $name=>$value) : ?>
                <div><dt><?php echo esc_html($name); ?></dt><dd><?php echo esc_html(number_format_i18n($value)); ?></dd></div>
            <?php endforeach; ?>
        </dl>
        <?php if ($ok) : ?><dl class="er-preload-counts">
            <?php foreach (['cached'=>$cached, 'bypassed'=>$bypassed, 'unknown'=>max(0, $ok - $cached - $bypassed)] as $key=>$value) : ?>
                <div><dt><?php echo esc_html($labels[$key]); ?></dt><dd><?php echo esc_html(number_format_i18n($value)); ?></dd></div>
            <?php endforeach; ?>
        </dl><?php endif; ?>
        <?php if ($state === 'running' || $state === 'queued') : ?>
            <?php if (!$more && $done + $remaining > 0) : ?>
                <label class="er-preload-meter"><?php
                    /* translators: 1: completed visits, 2: total visits. */
                    printf(esc_html__('%1$s of %2$s URLs processed', 'thinkio-labs-edge-relay-cdn'), esc_html(number_format_i18n($done)), esc_html(number_format_i18n($done + $remaining))); ?>
                <progress value="<?php echo (int)$done; ?>" max="<?php echo (int)($done + $remaining); ?>"></progress></label>
            <?php elseif ($remaining) : ?>
                <p><?php
                    /* translators: %s: number of addresses queued in this batch. */
                    printf(esc_html__('Waiting in this batch: %s. The final total will be available once all sources have been read.', 'thinkio-labs-edge-relay-cdn'), esc_html(number_format_i18n($remaining))); ?></p>
            <?php else : ?>
                <p><?php esc_html_e('The final total will be available once WordPress has read all your content sources and sitemaps.', 'thinkio-labs-edge-relay-cdn'); ?></p>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($state === 'running') : ?><p class="er-hint"><?php esc_html_e('Counts update after each batch finishes.', 'thinkio-labs-edge-relay-cdn'); ?></p><?php endif; ?>
        <p class="er-hint"><?php esc_html_e('Pages reached counts addresses that returned HTTP 200. Cached means the main visit stored or received a cached copy. Bypassed means Edge Relay left the page dynamic. Could not confirm means the response supplied no definite cache result. Skipped counts attachment pages that redirected or opened a file.', 'thinkio-labs-edge-relay-cdn'); ?></p>
    <?php endif; ?>
    <?php if ($rows) : ?>
        <dl class="er-preload-details"><?php foreach ($rows as $label=>$value) : ?><div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div><?php endforeach; ?></dl>
    <?php endif; ?>
    <?php if ($waiting && (!$tick || $tick < time() - 120)) : ?>
        <p><?php esc_html_e('Waiting for the WordPress scheduler. On a quiet site, visits may be needed to trigger it. If progress stays here, check scheduled events under Tools → Site Health.', 'thinkio-labs-edge-relay-cdn'); ?></p>
    <?php endif; ?>
    <?php if (!empty($job['last_issue'])) : ?>
        <p><strong><?php esc_html_e('Last failed request', 'thinkio-labs-edge-relay-cdn'); ?></strong> <code><?php echo esc_html($job['last_issue']['path'] ?? '/'); ?></code> <?php echo esc_html(preload_error_reason($job['last_issue'])); ?></p>
    <?php endif; ?>
    <?php if (!empty($job['map_issue'])) : ?>
        <p><strong><?php esc_html_e('Sitemap could not be read', 'thinkio-labs-edge-relay-cdn'); ?></strong> <code><?php echo esc_html($job['map_issue']); ?></code> <?php esc_html_e('Open this address and check that it returns a readable XML sitemap. Its links could not be included.', 'thinkio-labs-edge-relay-cdn'); ?></p>
    <?php endif; ?>
    <?php if (!empty($job['recent'])) : ?>
        <h3><?php esc_html_e('Recent visits', 'thinkio-labs-edge-relay-cdn'); ?></h3>
        <ul class="er-preload-visits"><?php foreach ($job['recent'] as $visit) : ?>
            <li><code><?php echo esc_html($visit['path']); ?></code><span><?php echo esc_html($labels[$visit['cache'] ?? ''] ?? $outcomes[$visit['result']]); ?></span></li>
        <?php endforeach; ?></ul>
    <?php endif;
}
