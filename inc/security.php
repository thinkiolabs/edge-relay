<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function address($input)
{
    if (!is_string($input) || !filter_var($input, FILTER_VALIDATE_IP)) {
        return '';
    }
    return inet_ntop(inet_pton($input));
}
function visitor_key($ip)
{
    return substr(hash_hmac('sha256', $ip, wp_salt('auth')), 0, 24);
}
function access_state($ip, $cfg)
{
    if (!$ip) { return 'allow'; }
    if (ip_rules_enabled($cfg)) {
        $rule = ip_decision($ip, $cfg);
    } else {
        $rule = '';
    }
    return access_after_ip_rule($ip, $cfg, $rule);
}

function access_after_ip_rule($ip, $cfg, $rule, $automatic = null)
{
    if ($rule === 'allow' || $rule === 'deny') { return $rule; }
    if (ip_rules_enabled($cfg) && timed_block_until($ip)) { return 'temporary'; }
    if (!$cfg['monitor']) { return 'allow'; }
    return $cfg['autoblock'] && ($automatic ?? signin_blocked($ip)) ? 'temporary' : 'observe';
}
function security_history_days()
{
    $saved = (array) get_option('edge_relay_suite', []);
    return max(1, min(90, (int) ($saved['retention'] ?? 7)));
}
function retained_activity($rows, $cutoff = null)
{
    $cutoff = $cutoff ?? (time() - DAY_IN_SECONDS * conf()['retention']);
    return array_values(array_filter($rows, static function ($row) use ($cutoff) {
        return isset($row[0], $row[1], $row[2], $row[3]) && $row[0] >= $cutoff;
    }));
}

require_once __DIR__ . '/security-store.php';
require_once __DIR__ . '/missing-pages.php';

function request_signals($path, $size)
{
    $value = rawurldecode(substr((string)$path, 0, 8192));
    $hits = [];
    if ($size > 16 * MB_IN_BYTES) {
        $hits[] = 'Large request';
    }
    if (preg_match('~(?:^|[/\\\\])\.\.(?:[/\\\\]|$)~', $value)) {
        $hits[] = 'Unusual file path';
    }
    if (preg_match('~<\s*(?:script|iframe|object)\b|\bon(?:error|load)\s*=~i', $value)) {
        $hits[] = 'Script-like input';
    }
    if (preg_match('~\bunion\s+(?:all\s+)?select\b|\b(?:sleep|benchmark)\s*\(~i', $value)) {
        $hits[] = 'Database-like input';
    }
    if (preg_match('~\b(?:shell_exec|passthru|proc_open)\s*\(~i', $value)) {
        $hits[] = 'Command-like input';
    }
    return $hits;
}
add_action('init', function () {
    $c = conf();
    if ((!$c['monitor'] && !ip_rules_enabled($c)) || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) {
        return;
    }
    $ip = current_ip();
    $state = access_state($ip, $c);
    if ($state === 'deny' || $state === 'temporary') {
        nocache_headers();
        wp_die($state === 'deny' ? esc_html__('Access restricted by site policy.', 'thinkio-labs-edge-relay-cdn') : esc_html__('Access temporarily restricted.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 403]);
    }
    if ($state !== 'observe') {
        return;
    }
    $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
    foreach (request_signals($uri, absint(request_value('CONTENT_LENGTH'))) as $signal) {
        log_activity($signal, $ip);
    }
}, 0);
add_action('wp_login_failed', function () {
    $c = conf();
    $ip = current_ip();
    if (access_state($ip, $c) !== 'observe') {
        return;
    }
    log_activity('Failed sign-in', $ip);
    // Older add-ons handle the observed event themselves. Count each attempt once.
    if ($c['autoblock'] && !paid_maintenance()) {
        count_failed_signin($ip, $c, 15);
    }
    do_action('edge_relay_observed_failed_signin', $ip, $c);
});
add_action('user_register', function () {
    if (conf()['monitor']) {
        log_activity('Account registered', current_ip());
    }
});
add_action('template_redirect', function () {
    $cfg = conf();
    if ($cfg['monitor'] && $cfg['record_missing'] && is_404()) {
        record_missing_page(current_ip());
    }
}, -110);
