<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function regex_match($value, $pattern)
{
    if (strlen($pattern) > 180 || $pattern === '' || strpos($pattern, '~') !== false) {
        return false;
    }
    // Bounds apply to administrator-supplied expressions on each request.
    return @preg_match('~(*LIMIT_MATCH=10000)(*LIMIT_RECURSION=100)' . $pattern . '~i', substr($value, 0, 4096)) === 1;
}
function advanced_bypass($path, $cfg, &$matched_rule = null)
{
    foreach (lines($cfg['path_patterns']) as $rule) {
        $parts = explode(' ', $rule, 2);
        if (count($parts) !== 2 || $parts[1] === '') {
            continue;
        }[$op,$arg] = $parts;
        if (($op === 'prefix' && strpos($path, $arg) === 0) || ($op === 'contains' && strpos($path, $arg) !== false) || ($op === 'exact' && $path === $arg) || ($op === 'regex' && regex_match($path, $arg))) {
            $matched_rule = $rule;
            return true;
        }
    }return false;
}
// Use the same path policy for page display, previews, widgets and REST.
function cache_rule_reason($path, $uri, $cfg, &$rule = null)
{
    $paths = [$path => $uri];
    if (is_multisite()) {
        $prefix = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
        if ('' !== $prefix && ($path === $prefix || 0 === strpos($path, $prefix . '/'))) {
            $short = $path === $prefix ? '/' : substr($path, strlen($prefix));
            $paths[$short] = $short . substr($uri, strlen($path));
        }
    }
    $allowed = '' === $cfg['only'];
    foreach ($paths as $candidate => $request) {
        if (advanced_bypass($candidate, $cfg, $rule) || matches($candidate, $cfg['omit'], $rule)
            || ($candidate !== $request && matches($request, $cfg['omit'], $rule))) {
            return 'excluded';
        }
        $allowed = $allowed || matches($candidate, $cfg['only']);
    }
    return $allowed ? '' : 'allowlist';
}
function compatible_query_keys($cfg)
{
    $keys = lines($cfg['vary_query']);$sets = [
        'analytics' => ['utm_source','utm_medium','utm_campaign','utm_content','utm_term','utm_id'],
        'ads' => ['gclid','gbraid','wbraid'],'facebook' => ['fbclid'],'yandex' => ['yclid','_openstat']];
    foreach (lines($cfg['campaigns']) as $id) {
        if (isset($sets[$id])) {
            $keys = array_merge($keys, $sets[$id]);
        }
    }
    return $keys;
}
function media_summaries()
{
    global $wpdb;
    $counts = get_transient('edge_relay_media_counts');
    if (is_array($counts)) { return $counts; }

    // Count each attachment once, even if old imports contain duplicate status metadata.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The transient caches this report across requests. One aggregate counts all attachment statuses without loading posts. The result is cached below.
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT COUNT(*) AS total, COALESCE(SUM(EXISTS (
            SELECT 1 FROM %i m WHERE m.post_id = p.ID AND m.meta_key = %s
        )), 0) AS processed FROM %i p WHERE p.post_type = 'attachment' AND p.post_mime_type IN ('image/jpeg','image/png')",
        $wpdb->postmeta, '_edge_relay_media_status', $wpdb->posts
    ));
    if (!$row) { return [0, 0, 0]; }
    $total = (int) $row->total;
    $processed = (int) $row->processed;
    $counts = [$total, $processed, $total - $processed];
    set_transient('edge_relay_media_counts', $counts, 300);
    return $counts;
}

function clear_media_counts()
{
    delete_transient('edge_relay_media_counts');
    delete_transient('edge_relay_media_recovery_scope');
}
add_action('add_attachment', __NAMESPACE__ . '\\clear_media_counts');
add_action('attachment_updated', __NAMESPACE__ . '\\clear_media_counts');
add_action('deleted_post', static function ($id, $post) {
    if ('attachment' === $post->post_type) { clear_media_counts(); }
}, 10, 2);
foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $edge_relay_meta_hook) {
    add_action($edge_relay_meta_hook, static function ($meta_id, $post_id, $key) {
        if (in_array($key, ['_edge_relay_media_status', '_edge_relay_media'], true)) { clear_media_counts(); }
    }, 10, 3);
}


function retain_asset($path)
{
    if (is_file($path) && filemtime($path) < time() - 7 * DAY_IN_SECONDS) {
        direct_files()->touch($path);
    }
}
function expiry_rule($line)
{
    return strlen($line) <= 1024 && preg_match('~^([1-9][0-9]{0,5})\s+(/(?!/)[^\s?#]*)(?:\s+@((?:[01]\d|2[0-3]):[0-5]\d))?$~D', $line, $match) ? $match : [];
}

// Use a fixed Monday on the local calendar. Resetting the anchor at midnight
// would turn multi-day intervals into daily jobs. Resolve DST only at the end.
function expiry_time($minutes, $clock, $now, $next = false)
{
    $step = max(1, (int)$minutes) * MINUTE_IN_SECONDS;
    if ($clock === '') { return $next ? $now + $step : $now; }
    $zone = wp_timezone();
    $local = (new \DateTimeImmutable('@' . $now))->setTimezone($zone);
    $wall = $now + $local->getOffset();
    [$h,$m] = array_map('intval', explode(':', $clock));
    $base = 4 * DAY_IN_SECONDS + $h * HOUR_IN_SECONDS + $m * MINUTE_IN_SECONDS;
    $slot = (int)floor(($wall - $base) / $step);
    $at = static function ($n) use ($base, $zone, $step) {
        return (new \DateTimeImmutable(gmdate('Y-m-d H:i:s', $base + $n * $step), $zone))->getTimestamp();
    };
    $due = $at($slot);
    if ($due > $now) { --$slot; }
    return $at($slot + ($next ? 1 : 0));
}

function clearing_schedule($cfg)
{
    if (!$cfg['page'] && !$cfg['widgets']) {
        echo '<p>' . esc_html__('Scheduled clearing is paused while page and widget caching are off.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        return;
    }
    $rows = [];
    $now = time();
    foreach (lines($cfg['expires']) as $rule) {
        $match = expiry_rule($rule);
        if (!$match) { continue; }
        $last = (int)get_transient('er_expiry_' . md5($rule));
        $clock = $match[3] ?? '';
        $due = expiry_time((int)$match[1], $clock, $now);
        $next = $clock ? ($last && $due > $last ? $now : expiry_time((int)$match[1], $clock, $now, true)) : ($last ? $last + (int)$match[1] * MINUTE_IN_SECONDS : $now);
        $rows[] = [$rule, $next <= $now ? __('Next cron check', 'thinkio-labs-edge-relay-cdn') : wp_date('Y-m-d H:i', $next)];
    }
    if ($rows) { grid([__('Saved rule', 'thinkio-labs-edge-relay-cdn'), __('Next clearing', 'thinkio-labs-edge-relay-cdn') . ' · ' . wp_timezone_string()], $rows); }
}

function storage_stats()
{
    $counts = ['Desktop / shared pages' => [0,0],'Mobile pages' => [0,0],'Widgets' => [0,0],'CSS' => [0,0],'JavaScript' => [0,0]];
    foreach (['pages','widgets','assets'] as $kind) {
        foreach (cache_files($kind) as $file) {
            if ($kind === 'pages') {
                $record = read_record($file->getPathname(), false);
                if (!$record) {
                    continue;
                }$group = empty($record['mobile']) ? 'Desktop / shared pages' : 'Mobile pages';
            } elseif ($kind === 'widgets') {
                $group = 'Widgets';
            } else {
                $group = $file->getExtension() === 'css' ? 'CSS' : 'JavaScript';
            }
            $counts[$group][0]++;
            $counts[$group][1] += $file->getSize();
        }
    }
    $rows = [];
    foreach ($counts as $label => $c) {
        $labels = ['CSS'=>__('CSS', 'thinkio-labs-edge-relay-cdn'), 'Desktop / shared pages'=>__('Desktop / shared pages', 'thinkio-labs-edge-relay-cdn'), 'JavaScript'=>__('JavaScript', 'thinkio-labs-edge-relay-cdn'), 'Mobile pages'=>__('Mobile pages', 'thinkio-labs-edge-relay-cdn'), 'Widgets'=>__('Widgets', 'thinkio-labs-edge-relay-cdn')];
        $rows[] = [$labels[$label] ?? $label,$c[0],size_format($c[1])];
    }return $rows;
}
