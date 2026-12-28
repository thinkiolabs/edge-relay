<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

// Keep a claim only. A user agent can never verify an IP or change access.
function activity_bot_claim() {
    return (bool) preg_match('~bot\b|bot[-/ ]|crawl|spider|slurp|bingpreview|google-inspectiontool|facebookexternalhit~i', substr(request_value('HTTP_USER_AGENT'), 0, 512));
}

function missing_page_path($uri) {
    // Avoid storing request parameters, credentials or private link tokens.
    $path = rawurldecode(substr(substr($uri, 0, strcspn($uri, '?#')), 0, 1536));
    if (substr($path, 0, 1) !== '/' || substr($path, 0, 2) === '//' || !preg_match('//u', $path)
        || preg_match('~[\p{C}<>"@%?#;=\\\\]|(?:^|/)(?:password|register-key|reset(?:-password)?|activate|token|confirm|verify|key|logout|magic-link|order-received|order-pay|checkout|wp-login\.php|wp-admin)(?:/|$)|[0-9a-z_-]{28,}|\d{7,}~iu', $path)
        || strlen($path) > 180 || preg_match('/[\x{10000}-\x{10FFFF}]/u', $path)) {
        return '';
    }
    return $path;
}

function missing_store_ready() {
    global $wpdb;
    if (get_option('edge_relay_missing_schema') === '1') { return true; }
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = $wpdb->prefix . 'edge_relay_missing';
    $charset = $wpdb->get_charset_collate();
    if (!maybe_create_table($table, "CREATE TABLE IF NOT EXISTS $table (
        actor char(24) NOT NULL, ip varchar(45) NOT NULL, bucket bigint unsigned NOT NULL,
        slot char(2) NOT NULL, path varchar(180) NOT NULL, path_id char(32) NOT NULL,
        seen bigint unsigned NOT NULL, hits bigint unsigned NOT NULL, matched bigint unsigned NOT NULL, bot tinyint NOT NULL,
        PRIMARY KEY (actor,bucket,slot), KEY seen (seen), KEY recent_ip (ip,seen)
    ) ENGINE=InnoDB $charset")) { return false; }
    update_option('edge_relay_missing_schema', '1', false);
    return true;
}

// Each request makes one atomic write. Cap path samples per address per five minutes.
// When paths share a slot, only count the extra hit in the total, never under another URL.
// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Site-local grouped events with concurrent counters and retention.
function record_missing_page($ip) {
    global $wpdb;
    if (!$ip) { return; }
    if (!missing_store_ready()) { log_activity('Page missing', $ip); return; }
    $path = missing_page_path(request_value('REQUEST_URI'));
    $id = substr(hash('sha256', $path), 0, 32);
    $now = time();
    $wpdb->query($wpdb->prepare(
        'INSERT INTO %i (actor,ip,bucket,slot,path,path_id,seen,hits,matched,bot) VALUES (%s,%s,%d,%s,%s,%s,%d,1,1,%d)
         ON DUPLICATE KEY UPDATE hits=hits+1, matched=matched+IF(path_id=VALUES(path_id),1,0),
         seen=GREATEST(seen,VALUES(seen)), bot=GREATEST(bot,VALUES(bot))',
        $wpdb->prefix . 'edge_relay_missing', visitor_key($ip), $ip, intdiv($now, 300), substr($id,0,2), $path, $id, $now, (int) activity_bot_claim()
    ));
}

function missing_activity_rows($cutoff) {
    global $wpdb;
    if (!get_option('edge_relay_missing_schema')) { return []; }
    return (array) $wpdb->get_results($wpdb->prepare(
        'SELECT MAX(seen),%s,actor,SUM(hits),ip,MAX(bot) FROM %i WHERE seen >= %d GROUP BY actor,ip',
        'Page missing', $wpdb->prefix . 'edge_relay_missing', $cutoff
    ), ARRAY_N);
}

function missing_paths_for_rows($rows, $days) {
    global $wpdb;
    if (!get_option('edge_relay_missing_schema')) { return []; }
    $ips = [];
    foreach ($rows as $row) {
        if ($row['ip'] && in_array('Page missing', array_column($row['events'], 'event'), true)) { $ips[] = $row['ip']; }
    }
    if (!$ips) { return []; }
    $paths = [];
    $marks = implode(',',array_fill(0,count($ips),'%s'));
    // One query for the visible addresses, with up to ten named paths per address in the UI.
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Only a generated list of placeholders, one per validated IP.
    $data = $wpdb->get_results($wpdb->prepare("SELECT ip,path,SUM(matched) AS n FROM %i WHERE seen >= %d AND ip IN ($marks) AND path <> '' GROUP BY ip,path_id,path ORDER BY n DESC,path LIMIT 1000", $wpdb->prefix . 'edge_relay_missing', time()-$days*DAY_IN_SECONDS, ...$ips));
    foreach ((array) $data as $item) {
        if (count($paths[$item->ip] ?? []) < 10) { $paths[$item->ip][$item->path] = (int) $item->n; }
    }
    return $paths;
}

function prune_missing_pages($before = null) {
    global $wpdb;
    if (!get_option('edge_relay_missing_schema')) { return true; }
    $table = $wpdb->prefix . 'edge_relay_missing';
    if ($before === null) { return false !== $wpdb->query($wpdb->prepare('DELETE FROM %i', $table)); }
    return false !== $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE seen < %d', $table, $before));
}
// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
