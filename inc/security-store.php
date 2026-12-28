<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

/** Site-local counters and event buckets, including on multisite and after an in-place upgrade. */
function security_store_ready()
{
    global $wpdb;
    if ('1' === get_option('edge_relay_security_schema')) { return true; }
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $charset = $wpdb->get_charset_collate();
    $activity = $wpdb->prefix . 'edge_relay_activity';
    $limits = $wpdb->prefix . 'edge_relay_limits';
    if (!maybe_create_table($activity, "CREATE TABLE IF NOT EXISTS $activity (
        actor char(24) NOT NULL, event varchar(96) NOT NULL, bucket bigint unsigned NOT NULL,
        seen bigint unsigned NOT NULL, hits bigint unsigned NOT NULL, ip varchar(45) NOT NULL,
        PRIMARY KEY (actor,event,bucket), KEY seen (seen)
    ) ENGINE=InnoDB $charset")) { return false; }
    if (!maybe_create_table($limits, "CREATE TABLE IF NOT EXISTS $limits (
        actor char(24) NOT NULL, scope varchar(12) NOT NULL, ends bigint unsigned NOT NULL,
        hits bigint unsigned NOT NULL, blocked_until bigint unsigned NOT NULL, ip varchar(45) NOT NULL DEFAULT '',
        PRIMARY KEY (actor,scope), KEY expires (ends), KEY blocked (blocked_until)
    ) ENGINE=InnoDB $charset")) { return false; }
    update_option('edge_relay_security_schema', '1', false);
    return true;
}
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned tables. Counters, active restrictions and destructive operations require a current database view across simultaneous requests.
function log_activity($event, $ip)
{
    global $wpdb;
    $ip = address($ip);
    if (!$ip || !conf()['monitor'] || !security_store_ready()) { return; }
    if (activity_bot_claim()) { $event = 'Bot|' . $event; }
    $now = time();
    $wpdb->query($wpdb->prepare('INSERT INTO %i (actor,event,bucket,seen,hits,ip) VALUES (%s,%s,%d,%d,1,%s)
        ON DUPLICATE KEY UPDATE hits=hits+1, seen=GREATEST(seen,VALUES(seen))',
        $wpdb->prefix . 'edge_relay_activity', visitor_key($ip), $event, intdiv($now, 300), $now, $ip));
}
function activity_rows($summary = false)
{
    global $wpdb;
    $rows = retained_activity((array) get_option('edge_relay_activity', []));
    if (security_store_ready()) {
        $cutoff = time() - DAY_IN_SECONDS * conf()['retention'];
        $table = $wpdb->prefix . 'edge_relay_activity';
        if ($summary) {
            $new = $wpdb->get_results($wpdb->prepare('SELECT MAX(seen),event,actor,SUM(hits),ip FROM %i WHERE seen >= %d GROUP BY actor,event,ip ORDER BY MAX(seen) DESC',$table,$cutoff),ARRAY_N);
        } else {
            $new = $wpdb->get_results($wpdb->prepare('SELECT seen,event,actor,hits,ip FROM %i WHERE seen >= %d ORDER BY seen DESC',$table,$cutoff),ARRAY_N);
        }
        $rows = array_merge($rows, (array) $new, missing_activity_rows($cutoff));
    }
    return $rows;
}
function prune_activity()
{
    global $wpdb;
    if (!security_store_ready()) { return; }
    $now = time();
    // The Free activity view has its own window. A paused add-on must never
    // silently change the site's deletion schedule, including shorter periods.
    $cutoff = $now - DAY_IN_SECONDS * security_history_days();
    prune_missing_pages($cutoff);
    $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE seen < %d', $wpdb->prefix . 'edge_relay_activity', $cutoff));
    $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE ends <= %d AND blocked_until <= %d', $wpdb->prefix . 'edge_relay_limits', $now, $now));
    $old = get_option('edge_relay_activity', []);
    if ($old) {
        $kept = retained_activity($old, $cutoff);
        if ($kept !== $old) {
            // Compare the old value so an overlapping erase cannot bring old IP addresses back.
            if ($kept) {
                $wpdb->update($wpdb->options, ['option_value'=>maybe_serialize($kept)], ['option_name'=>'edge_relay_activity','option_value'=>maybe_serialize($old)]);
            } else {
                $wpdb->delete($wpdb->options, ['option_name'=>'edge_relay_activity','option_value'=>maybe_serialize($old)]);
            }
            wp_cache_delete('edge_relay_activity','options');
            // Legacy installs may have autoloaded this option. A direct write
            // bypasses WordPress's normal invalidation of the aggregate cache.
            if (isset(wp_load_alloptions()['edge_relay_activity'])) {
                wp_cache_delete('alloptions', 'options');
            }
        }
    }
}
function active_security_limits($ip = null)
{
    global $wpdb;
    $blocks = [];
    if (security_store_ready()) {
        $table = $wpdb->prefix . 'edge_relay_limits';
        $rows = null === $ip
            ? $wpdb->get_results($wpdb->prepare('SELECT ip,scope,blocked_until FROM %i WHERE blocked_until>%d', $table, time()))
            : $wpdb->get_results($wpdb->prepare('SELECT ip,scope,blocked_until FROM %i WHERE actor=%s AND blocked_until>%d', $table, visitor_key($ip), time()));
        foreach ((array) $rows as $row) { $blocks[$row->ip][$row->scope] = (int) $row->blocked_until; }
    }
    return $blocks;
}
// A shared cache may have legacy counters whose keys cannot be enumerated safely.
// Modern counters use the dedicated limits table. Never import old ones after a full reset.
add_action('edge_relay_configuration_reset', static function ($all) {
    if ($all) { update_option('edge_relay_full_reset_id', wp_generate_uuid4(), false); }
});
function legacy_signin_value($name)
{
    $value = get_transient($name);
    return false !== $value && !get_option('edge_relay_full_reset_id') ? $value : false;
}
function signin_blocked($ip)
{
    global $wpdb;
    $key = visitor_key($ip);
    if (security_store_ready() && $wpdb->get_var($wpdb->prepare('SELECT 1 FROM %i WHERE actor=%s AND scope=%s AND blocked_until>%d',
        $wpdb->prefix . 'edge_relay_limits', $key, 'signin', time()))) { return true; }
    return (bool) legacy_signin_value('er_block_' . $key);
}

/** Count at the point of enforcement. A conditional update awards the block to exactly one request. */
function security_count($ip, $scope, $threshold, $window, $duration)
{
    global $wpdb;
    if (!security_store_ready()) { return 0; }
    $now = time();
    $actor = visitor_key($ip);
    $table = $wpdb->prefix . 'edge_relay_limits';
    $seed = $scope === 'signin' ? legacy_signin_value('er_fails_' . $actor) : false;
    $legacy = is_array($seed) && (int) $seed[0] > $now;
    $result = $wpdb->query($wpdb->prepare("INSERT INTO %i (actor,scope,ends,hits,blocked_until) VALUES (%s,%s,%d,%d,0)
        ON DUPLICATE KEY UPDATE hits=IF(ends<=%d,1,IF(blocked_until>%d,hits,hits+1)),
        ends=IF(ends<=%d,%d,ends)", $table, $actor, $scope, $legacy ? $seed[0] : $now+$window,
        $legacy ? $seed[1]+1 : 1, $now, $now, $now, $now+$window));
    if ($result === false) { return 0; }
    if ($legacy) { delete_transient('er_fails_' . $actor); }
    $until = $now + $duration;
    $won = $wpdb->query($wpdb->prepare('UPDATE %i SET blocked_until=%d,ends=%d,ip=%s WHERE actor=%s AND scope=%s AND hits>=%d AND blocked_until<=%d AND ends>%d',
        $table, $until, $until, $ip, $actor, $scope, $threshold, $now, $now));
    if (1 === $won) {
        $event = $scope === 'signin' ? 'Temporary block' : sprintf('Page limit exceeded (%d requests in %d seconds)', $threshold, $window);
        log_activity(apply_filters('edge_relay_limit_event', $event, $scope), $ip);
        return $until;
    }
    if ($scope === 'signin') { return 0; }
    return (int) $wpdb->get_var($wpdb->prepare('SELECT blocked_until FROM %i WHERE actor=%s AND scope=%s AND blocked_until>%d',
        $table, $actor, $scope, $now));
}
function count_failed_signin($ip, $c, $window)
{
    security_count($ip, 'signin', $c['threshold'], $window * MINUTE_IN_SECONDS, $c['block_minutes'] * MINUTE_IN_SECONDS);
}
function release_security_limit($ip, $scope)
{
    global $wpdb;
    $key = visitor_key($ip);
    $legacy_block = $scope === 'signin' && legacy_signin_value('er_block_' . $key);
    $legacy_hits = $scope === 'signin' && legacy_signin_value('er_fails_' . $key);
    if (!security_store_ready()) { return new \WP_Error('storage', __('Could not open the security counters.', 'thinkio-labs-edge-relay-cdn')); }
    $table = $wpdb->prefix . 'edge_relay_limits';
    $active = $wpdb->get_var($wpdb->prepare('SELECT blocked_until FROM %i WHERE actor=%s AND scope=%s', $table, $key, $scope));
    $removed = $wpdb->delete($table, ['actor'=>$key, 'scope'=>$scope]);
    if ($removed === false) { return new \WP_Error('storage', __('Could not reset the security counter.', 'thinkio-labs-edge-relay-cdn')); }
    if ($scope === 'signin') {
        delete_transient('er_block_' . $key);
        delete_transient('er_fails_' . $key);
    }
    return [$legacy_block || (int) $active > time(), $legacy_hits || $removed];
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
add_action('template_redirect', static function () {
    $cfg = conf();
    if (empty($cfg['page_limit']) || !$cfg['monitor'] || is_user_logged_in() || wp_doing_cron()
        || !in_array(request_value('REQUEST_METHOD'), ['GET','HEAD'], true) || is_feed() || is_trackback()
        || (defined('REST_REQUEST') && REST_REQUEST)) { return; }
    // Missing asset files can reach WordPress too. A page containing many assets still represents one page visit.
    $path = wp_parse_url(request_value('REQUEST_URI'), PHP_URL_PATH);
    if (preg_match('/\.(?:css|js|mjs|map|woff2?|ttf|otf|eot|png|jpe?g|gif|svg|ico|webp|avif|mp[34]|pdf)$/i', (string) $path)) { return; }
    $ip = current_ip();
    if (!$ip || (ip_rules_enabled($cfg) && ip_decision($ip, $cfg) === 'allow')) { return; }
    if (cache_test_visit_id() !== '' || \EdgeRelay\Identity\page_exempt($ip)) { return; }
    // A companion can replace this limit with a route-specific counter.
    if (false === apply_filters('edge_relay_page_limit', ['requests'=>20,'window'=>60,'duration'=>60], $ip, $path)) { return; }
    $until = security_count($ip, 'pages', 21, 60, 60);
    if ($until > time()) {
        nocache_headers();
        header('Retry-After: ' . max(1, $until - time()));
        wp_die(esc_html__('Too many page requests. Please try again in one minute.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>429]);
    }
}, -120);
