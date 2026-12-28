<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function acquire($name, $ttl)
{
    global $wpdb;
    $key = 'edge_relay_job_' . $name;
    $token = (time() + $ttl) . '|' . wp_generate_uuid4();
    $inserted = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", $key, $token)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The unique index arbitrates concurrent workers.
    if ($inserted !== 1) {
        $old = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $key)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The current lock must be read from the database.
        if (!$old || (int)$old >= time() || 1 !== $wpdb->update($wpdb->options, ['option_value'=>$token], ['option_name'=>$key,'option_value'=>$old], ['%s'], ['%s','%s'])) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Take over only the expired lock that was read.
            return false;
        }
    }
    wp_cache_delete($key, 'options');
    wp_cache_delete('notoptions', 'options');
    return $token;
}
function release($name, $token)
{
    global $wpdb;
    $key = 'edge_relay_job_' . $name;
    $wpdb->delete($wpdb->options, ['option_name' => $key,'option_value' => $token], ['%s','%s']); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- An atomic delete matching the owner token prevents an expired worker from releasing its successor’s lease.
    wp_cache_delete($key, 'options');
}
/**
 * Interpret /news/ under the public home, while accepting a copied /north/news/
 * without adding the home directory a second time. Absolute URLs stay absolute.
 */
function local_page_url($value)
{
    if (!is_string($value) || $value === '' || strlen($value) > 2048 || preg_match('~^//|[\x00-\x20\\\\#]~', $value)) {
        return false;
    }
    if ($value[0] === '/') {
        $home = untrailingslashit(home_url('/'));
        $root = untrailingslashit((string) wp_parse_url($home, PHP_URL_PATH));
        $path = explode('?', $value, 2)[0];
        $prefixed = $root !== '' && ($path === $root || strpos($path, $root . '/') === 0);
        $value = ($prefixed ? substr($home, 0, -strlen($root)) : $home) . $value;
    }
    return site_url_ok($value) ? $value : false;
}

/**
 * Fetch only paths and IDs. Large hosts get smaller indexes on demand. Each
 * includes its ancestors so a nested site always wins over its parent.
 * Null means the bucket is too large, false means defer to WordPress.
 */
function site_route_index($host, $prefix)
{
    global $wpdb;
    // phpcs:disable WordPress.DB.DirectDatabaseQuery -- Request-local index keyed by the core sites cache stamp.
    if ('/' === $prefix) {
        $rows = $wpdb->get_results($wpdb->prepare("SELECT blog_id, path FROM {$wpdb->blogs} WHERE domain = %s LIMIT 4097", $host));
    } else {
        $parents = ['/'];
        $ancestor = '/';
        foreach (explode('/', trim($prefix, '/')) as $part) {
            $ancestor .= $part . '/';
            if ($ancestor !== $prefix) { $parents[] = $ancestor; }
        }
        // At most three ancestors fit the four-level lookup below. Pad unused
        // positions with the root, which is always an ancestor. Deeper lookups
        // defer to WordPress so a parent site is never silently omitted.
        if (count($parents) > 3) { return false; }
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT blog_id, path FROM {$wpdb->blogs} WHERE domain = %s AND (path IN (%s, %s, %s) OR path LIKE %s) LIMIT 4097",
            $host, $parents[0], $parents[1] ?? '/', $parents[2] ?? '/', $wpdb->esc_like($prefix) . '%'
        ));
    }
    // phpcs:enable WordPress.DB.DirectDatabaseQuery
    if (!$rows || $wpdb->last_error) { return false; }
    if (count($rows) > 4096) { return null; }
    $index = [];
    foreach ($rows as $site) {
        $key = trailingslashit(strtolower($site->path));
        if (isset($index[$key])) { return false; }
        $index[$key] = (int) $site->blog_id;
    }
    return $index;
}

function current_site_owns_path($host, $path)
{
    static $routes = [], $stamp = null;
    $current = get_current_blog_id();
    $path = trailingslashit(strtolower($path));
    if (!has_filter('pre_get_site_by_path') && !has_filter('site_by_path_segments_count')) {
        $changed = wp_cache_get_last_changed('sites');
        if ($changed !== $stamp) {
            $routes = [];
            $stamp = $changed;
        }
        $prefix = '/';
        // Bound memory and queries even for deeply nested or unusual routing.
        for ($depth = 0; $depth < 4; $depth++) {
            $key = $host . $prefix;
            if (!array_key_exists($key, $routes)) {
                if (count($routes) >= 16) {
                    // Keep the oversized parent markers so changing folders in a
                    // large preload job does not force another whole-host scan.
                    foreach ($routes as $old => $bucket) {
                        if (null !== $bucket) { unset($routes[$old]); break; }
                    }
                    if (count($routes) >= 16) { array_shift($routes); }
                }
                $routes[$key] = site_route_index($host, $prefix);
            }
            $index = $routes[$key];
            if (false === $index) { break; }
            if (null === $index) {
                $end = strpos($path, '/', strlen($prefix));
                if (false === $end) { break; }
                $prefix = substr($path, 0, $end + 1);
                continue;
            }
            $candidate = $path;
            while (true) {
                if (isset($index[$candidate])) { return $index[$candidate] === $current; }
                if ($candidate === '/') { break; }
                $candidate = substr($candidate, 0, strrpos(rtrim($candidate, '/'), '/') + 1);
            }
            break;
        }
    }
    $owner = get_site_by_path($host, $path);
    return $owner && (int) $owner->blog_id === $current;
}

function site_url_ok($value)
{
    if (!is_string($value) || strlen($value) > 2048 || !preg_match('~^https?://~i', $value) || preg_match('~[\x00-\x20\\\\#]~', $value)) {
        return false;
    }
    $site = wp_parse_url(home_url('/'));
    $url = wp_parse_url($value);
    if (!$url || isset($url['user']) || isset($url['pass']) || !isset($url['host'], $url['scheme'], $site['host'], $site['scheme'])) {
        return false;
    }
    $root = trailingslashit($site['path'] ?? '/');
    $path = $url['path'] ?? '/';
    $host = strtolower($site['host']);
    $decoded = rawurldecode($path);
    if (strtolower($url['host']) !== $host || $url['scheme'] !== $site['scheme'] ||
        ($url['port'] ?? null) !== ($site['port'] ?? null) || strpos(trailingslashit($path), $root) !== 0 ||
        preg_match('~%2f~i', $path) ||
        preg_match('~(?:^|/)(?:\.\.?|wp-admin|wp-login\.php|wp-cron\.php|wp-json)(?:/|$)|[\x00-\x20\\\\]|//|%[0-9a-f]{2}~i', $decoded)) {
        return false;
    }
    if (!is_multisite()) { return true; }
    if (isset($site['port']) && !in_array($site['port'], [80, 443], true)) { $host .= ':' . $site['port']; }
    return current_site_owns_path($host, $decoded);
}
function queue_url($url)
{
    if (!conf()['page'] || !site_url_ok($url)) {
        return;
    }
    $args = [$url];
    if (!wp_next_scheduled('edge_relay_warm_one', $args)) {
        wp_schedule_single_event(time() + 2, 'edge_relay_warm_one', $args);
    }
}
function warm_url($url, $mobile = false, &$status = null, &$content_type = null, &$cache_state = null)
{
    $status = 0;
    $content_type = '';
    if (!conf()['page'] || !site_url_ok($url)) {
        return false;
    }
    $agent = $mobile ? 'Mozilla/5.0 (iPhone; Mobile) EdgeRelayPreload' : 'EdgeRelayPreload/1.0';
    if (func_num_args() >= 5) {
        [$response, $observation] = cache_test_request($url, 4, $agent, 1024);
        $state = $observation['state'] ?? '';
        $cache_state = in_array($state, ['hit', 'stored'], true) ? 'cached' : ($state === 'bypass' ? 'bypassed' : 'unknown');
        if ($cache_state === 'unknown' && !is_wp_error($response)) {
            $headers = cache_test_headers($response);
            if (strtoupper($headers['x-edge-relay-cache'] ?? '') === 'HIT' || cache_test_upstream_hit($headers)) { $cache_state = 'cached'; }
        }
    } else {
        $response = wp_safe_remote_get($url, ['redirection' => 0,'timeout' => 4,'limit_response_size' => 1024,'user-agent' => $agent]);
    }
    if (is_wp_error($response)) {
        return false;
    }
    $status = (int) wp_remote_retrieve_response_code($response);
    $content_type = strtolower(trim(explode(';', (string) wp_remote_retrieve_header($response, 'content-type'), 2)[0]));
    return $status === 200;
}
add_action('edge_relay_warm_one', function ($url) {
    warm_url($url);
    if (conf()['mobile'] === 'separate') {
        warm_url($url, true);
    }
});
function sitemap_items($url, &$readable = null)
{
    $readable = false;
    $set = ['maps' => [],'urls' => []];
    if (!site_url_ok($url) || !function_exists('simplexml_load_string')) {
        return $set;
    }
    $res = wp_safe_remote_get($url, ['redirection' => 0,'timeout' => 5,'user-agent'=>'Edge Relay sitemap','limit_response_size' => 2097152]);
    if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) {
        return $set;
    }
    $xml = wp_remote_retrieve_body($res);
    if (stripos($xml, '<!DOCTYPE') !== false) {
        return $set;
    }
    $prior = libxml_use_internal_errors(true);
    try {
        $doc = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($prior);
    }
    if (!$doc) {
        return $set;
    }
    $index = $doc->getName() === 'sitemapindex';
    if (!$index && $doc->getName() !== 'urlset') {
        return $set;
    }
    $readable = true;
    $tag = $index ? 'sitemap' : 'url';
    foreach ($doc->xpath('/*/*[local-name()="' . $tag . '"]/*[local-name()="loc"]') ?: [] as $entry) {
        $link = trim((string)$entry);
        if (site_url_ok($link)) {
            $set[$index ? 'maps' : 'urls'][] = $link;
        }
    }
    return $set;
}
function fresh_job($cfg)
{
    $sources = array_diff(lines($cfg['sources']), ['attachment']);
    if (!empty($cfg['warm_attachments']) && get_option('wp_attachment_pages_enabled', 1)) {
        $sources[] = 'attachment';
    }
    return ['id'=>wp_generate_uuid4(), 'queued'=>time(), 'sources' => array_values(array_unique($sources)),'maps' => array_values(array_filter(lines($cfg['maps']), __NAMESPACE__ . '\\site_url_ok')),
        'visited' => [],'page' => 1,'urls' => [],'ok' => 0,'errors' => 0,'completed' => 0];
}
function next_batch(&$job)
{
    $job['batch_source'] = '';
    if ($job['sources']) {
        $src = $job['sources'][0];
        $job['batch_source'] = $src;
        $page = $job['page'];
        $items = [];
        $limit = 100;
        if ($src === 'home') {
            $items = [home_url('/')];
        } elseif (strpos($src, 'taxonomy:') === 0) {
            $tax = get_taxonomy(substr($src, 9));
            if ($tax && $tax->public) {
                $terms = get_terms(['taxonomy' => $tax->name,'number' => $limit,'offset' => ($page - 1) * $limit,'hide_empty' => true,'orderby' => 'term_id','order' => 'ASC']);
                foreach (is_array($terms) ? $terms : [] as $term) {
                    $items[] = get_term_link($term);
                }
            }
        } elseif ($src === 'attachment') {
            if (get_option('wp_attachment_pages_enabled', 1)) {
                $ids = get_posts(['post_type'=>'attachment', 'post_status'=>'inherit', 'numberposts'=>$limit,
                    'offset'=>($page - 1) * $limit, 'orderby'=>'ID', 'order'=>'ASC', 'fields'=>'ids', 'has_password'=>false]);
                foreach ($ids as $id) {
                    $parent_id = wp_get_post_parent_id($id);
                    $parent = $parent_id ? get_post($parent_id) : null;
                    $public = !$parent_id || ($parent && is_post_publicly_viewable($parent) && $parent->post_password === '');
                    $link = $public && get_post_status($id) === 'publish' ? get_attachment_link($id) : false;
                    $items[] = $link && $link !== wp_get_attachment_url($id) ? $link : false;
                }
            }
        } elseif (post_type_exists($src) && is_post_type_viewable($src)) {
            $posts = get_posts(['post_type' => $src,'post_status' => 'publish','numberposts' => $limit,'offset' => ($page - 1) * $limit,'orderby' => 'ID','order' => 'DESC','fields' => 'ids','has_password' => false]);
            foreach ($posts as $id) {
                $items[] = get_permalink($id);
            }
        }
        if (count($items) < $limit) {
            array_shift($job['sources']);
            $job['page'] = 1;
        } else {
            $job['page']++;
        }
        $job['urls'] = array_values(array_filter($items, __NAMESPACE__ . '\\site_url_ok'));
        return;
    }
    if ($job['maps']) {
        $map = array_shift($job['maps']);
        if (in_array($map, $job['visited'], true)) {
            return;
        }
        $job['visited'][] = $map;
        $job['batch_source'] = 'sitemap';
        $items = sitemap_items($map, $readable);
        if (!$readable) { $job['map_issue'] = preload_path($map); }
        $job['maps'] = array_values(array_diff(array_unique(array_merge($job['maps'], $items['maps'])), $job['visited']));
        $job['urls'] = $items['urls'];
    }
}
function tick()
{
    $cfg = conf();
    $lock = acquire('runner', 180);
    if (!$lock) {
        return;
    }
    try {
        foreach (($cfg['page'] || $cfg['widgets']) ? lines($cfg['expires']) : [] as $rule) {
            $parts = expiry_rule($rule);
            if (!$parts) { continue; }
            $key = 'er_expiry_' . md5($rule);
            $clock = $parts[3] ?? '';
            $now = time();
            $saved = get_transient($key);
            $due = expiry_time((int)$parts[1], $clock, $now);
            if (!$saved || ($clock !== '' ? $due > (int)$saved : $now >= (int)$saved + (int)$parts[1] * MINUTE_IN_SECONDS)) {
                if ($saved || $clock === '') {
                    clear_pattern($parts[2]);
                }set_transient($key, $clock === '' ? $now : $due, (int)$parts[1] * MINUTE_IN_SECONDS + 8 * DAY_IN_SECONDS);
            }
        }
        if ($cfg['page'] && $cfg['warm']) {
            run_job_worker('preload', static function () { preload_batch(conf()); });
        }
        if (get_option('edge_relay_media_scan')) {
            run_job_worker('media_scan', __NAMESPACE__ . '\\run_media_batch');
        }
    } finally {
        release('runner', $lock);
    }
}
function preload_run_id($job)
{
    return $job['id'] ?? 'legacy';
}

function preload_stop_requested($job, $fresh = false)
{
    if (!$job) {
        return false;
    }
    $requested = $fresh ? fresh_option('edge_relay_preload_stop') : get_option('edge_relay_preload_stop');
    return $requested === preload_run_id($job);
}

function finish_preload($job, $stopped)
{
    $job['completed'] = time();
    $job['stopped'] = $stopped;
    $job['updated'] = $job['completed'];
    $job['sources'] = $job['maps'] = $job['visited'] = $job['urls'] = [];
    return $job;
}

function preload_path($url)
{
    $path = wp_parse_url($url, PHP_URL_PATH) ?: '/';
    // Show the page identity on sites using plain permalinks, without displaying arbitrary query data.
    wp_parse_str((string)wp_parse_url($url, PHP_URL_QUERY), $query);
    foreach (['p','page_id','attachment_id','cat'] as $key) {
        if (isset($query[$key]) && is_scalar($query[$key]) && ctype_digit((string)$query[$key])) {
            return $path . '?' . $key . '=' . $query[$key];
        }
    }
    return $path;
}

function preload_batch($cfg)
{
    if (!$cfg['page'] || !$cfg['warm']) { return; }
    $job = get_option('edge_relay_preload_job', []);
    if (!empty($job['stopped'])) { return; }
    // A stop can arrive as the last request finishes, just before the worker saves its results.
    if (preload_stop_requested($job, true)) {
        update_option('edge_relay_preload_job', finish_preload($job, true), false);
        return;
    }
    if (!$job || (!empty($job['completed']) && $cfg['repeat'] && $job['completed'] + $cfg['ttl'] < time())) {
        $job = fresh_job($cfg);
    }
    if (!empty($job['completed'])) { return; }
    if (empty($job['started'])) {
        $job['started'] = time();
        // A previous release did not record when an existing run began.
        if (empty($job['id'])) { $job['legacy_start'] = true; }
        update_option('edge_relay_preload_job', $job, false);
    }
    if (!$job['urls']) {
        next_batch($job);
    } elseif (!isset($job['batch_source']) && $job['page'] > 1 && !empty($job['sources'][0])) {
        $job['batch_source'] = $job['sources'][0];
    }

    $began = microtime(true);
    $stopped = preload_stop_requested($job, true);
    for ($i = 0; !$stopped && $i < $cfg['rate'] && $job['urls'] && microtime(true) - $began < 30; $i++) {
        $url = array_shift($job['urls']);
        set_transient('er_preload_current', ['id'=>preload_run_id($job), 'path'=>preload_path($url), 'source'=>$job['batch_source'] ?? ''], MINUTE_IN_SECONDS);
        $ok = warm_url($url, false, $status, $content_type, $cache_state);
        $result = $ok ? 'ok' : 'errors';
        $redirect = in_array($status, [301, 302, 303, 307, 308], true);
        $file = $ok && $content_type !== '' && !in_array($content_type, ['text/html', 'application/xhtml+xml'], true);
        if ($redirect || $file) {
            $attachment = ($job['batch_source'] ?? '') === 'attachment';
            if (!isset($job['batch_source'])) {
                $post_id = url_to_postid($url);
                $attachment = $post_id && get_post_type($post_id) === 'attachment';
            }
            if ($attachment) { $result = 'skipped'; }
        }
        $job[$result] = (int)($job[$result] ?? 0) + 1;
        $entry = ['path'=>preload_path($url), 'http'=>$status, 'result'=>$result];
        if ($result === 'ok') {
            $entry['cache'] = $cache_state;
            $job[$cache_state] = (int) ($job[$cache_state] ?? 0) + 1;
        }
        if ($result === 'errors') { $job['last_issue'] = $entry; }
        $recent = $job['recent'] ?? [];
        array_unshift($recent, $entry);
        $job['recent'] = array_slice($recent, 0, 5);
        $stopped = preload_stop_requested($job, true);
        if (!$stopped && $result !== 'skipped' && $cfg['mobile'] === 'separate') {
            $ok_mobile = warm_url($url, true, $mobile_status, $mobile_type, $mobile_cache);
            $job['mobile_requests'] = 1 + (int)($job['mobile_requests'] ?? 0);
            $metric = $ok_mobile ? 'mobile_' . $mobile_cache : 'mobile_errors';
            $job[$metric] = 1 + (int)($job[$metric] ?? 0);
            $stopped = preload_stop_requested($job, true);
        }
    }
    $job['updated'] = time();
    if ($stopped || (!$job['sources'] && !$job['maps'] && !$job['urls'])) {
        $job = finish_preload($job, $stopped);
    }
    update_option('edge_relay_preload_job', $job, false);
    delete_transient('er_preload_current');
}

add_filter('cron_schedules', function ($s) {
    $s['edge_relay_minute'] = ['interval' => 60,'display' => __('Every minute (Edge Relay CDN)', 'thinkio-labs-edge-relay-cdn')];
    return $s;
});
add_action('edge_relay_tick', __NAMESPACE__ . '\\tick');
add_action('edge_relay_daily', function () {
    sweep();
    prune_activity();
});
function schedule_jobs()
{
    $cfg = conf();
    $need = ($cfg['page'] && $cfg['warm']) || (($cfg['page'] || $cfg['widgets']) && trim($cfg['expires']) !== '') || get_option('edge_relay_media_scan', false) || get_option('edge_relay_media_queue', []);
    if ($need && !wp_next_scheduled('edge_relay_tick')) {
        wp_schedule_event(time() + 5, 'edge_relay_minute', 'edge_relay_tick');
    } elseif (!$need && wp_next_scheduled('edge_relay_tick')) {
        wp_clear_scheduled_hook('edge_relay_tick');
    }
    if (!wp_next_scheduled('edge_relay_daily')) {
        wp_schedule_event(time() + DAY_IN_SECONDS, 'daily', 'edge_relay_daily');
    }
    if (has_action('edge_relay_cleanup_schedule')) {
        do_action('edge_relay_cleanup_schedule', $cfg);
    } elseif (!has_action('edge_relay_db_job') && wp_next_scheduled('edge_relay_db_job')) {
        wp_clear_scheduled_hook('edge_relay_db_job');
    }
}
