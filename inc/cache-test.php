<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

// The marker identifies one diagnostic GET. It does not participate in cache eligibility or cache keys.
function cache_test_signature($id, $expires, $uri) {
    return hash_hmac('sha256', get_current_blog_id() . "\n" . $id . "\n" . $expires . "\n" . $uri, wp_salt('nonce'));
}

function cache_test_visit_id() {
    $marker = request_value('HTTP_X_EDGE_RELAY_TEST');
    if ($marker === '' || !preg_match('/^([a-f0-9-]{36})\.(\d{10})\.([a-f0-9]{64})$/D', $marker, $m)) { return ''; }
    if (!wp_is_uuid($m[1], 4) || (int)$m[2] < time() || (int)$m[2] > time() + 90 || request_value('REQUEST_METHOD') !== 'GET') { return ''; }
    $expected = cache_test_signature($m[1], $m[2], request_value('REQUEST_URI'));
    return hash_equals($expected, $m[3]) ? $m[1] : '';
}

function cache_test_observe($id, $state, $reason = '', $rule = null) {
    set_transient('er_test_visit_' . $id, ['state'=>$state, 'reason'=>$reason, 'rule'=>$rule], 90);
}

function cache_test_search_form($html) {
    $tags = new \WP_HTML_Tag_Processor($html);
    $form = false;
    while ($tags->next_tag(['tag_closers'=>'visit'])) {
        if ($tags->get_tag() === 'FORM') {
            $form = !$tags->is_tag_closer();
            if ($form && strtolower((string)$tags->get_attribute('role')) === 'search') { return true; }
        } elseif ($form && $tags->get_tag() === 'INPUT' && !$tags->is_tag_closer()
            && ($tags->get_attribute('name') === 's' || strtolower((string)$tags->get_attribute('type')) === 'search')) {
            return true;
        }
    }
    return false;
}

function cache_test_url($input) {
    $input = trim($input);
    if ($input === '' || strlen($input) > 2048 || preg_match('~[\x00-\x20\\\\#]|^//~', $input)) { return false; }
    $url = local_page_url($input);
    if (!$url) { return false; }
    $path = rawurldecode((string)wp_parse_url($url, PHP_URL_PATH));
    if (preg_match('~(?:^|/)(?:xmlrpc\.php|wp-(?:activate|signup|comments-post|trackback|mail)\.php)(?:/|$)~i', $path)) { return false; }
    $query = (string)wp_parse_url($url, PHP_URL_QUERY);
    foreach (preg_split('/[&;]/', $query) as $pair) {
        $key = rawurldecode(explode('=', $pair, 2)[0]);
        if (preg_match('/nonce|token|secret|password|session|auth|preview|^_wp|^rest_route$|^wc-ajax$|^add-to-cart$|^action$/i', $key)) { return false; }
    }
    return $url;
}

function cache_test_display_url($url) {
    // Keep query values, credentials and fragments outside the stored report.
    return explode('?', $url, 2)[0] . (strpos($url, '?') === false ? '' : '?…');
}

function cache_test_headers($response) {
    $safe = ['date','age','etag','expires','last-modified','cache-control','pragma','content-type','content-length','content-encoding','vary','x-edge-relay-cache','cf-cache-status','x-cache','x-cache-hits','x-proxy-cache','x-litespeed-cache','x-vercel-cache'];
    $headers = [];
    foreach (wp_remote_retrieve_headers($response) as $name=>$value) {
        $name = strtolower((string)$name);
        if (!preg_match('/^[a-z0-9_-]{1,100}$/D', $name)) { continue; }
        $headers[$name] = null;
        if (in_array($name, $safe, true)) {
            $headers[$name] = substr(sanitize_text_field(implode(', ', (array)$value)), 0, 512);
        }
    }
    ksort($headers);
    return $headers;
}

function cache_test_upstream_hit($headers) {
    foreach (['cf-cache-status','x-cache','x-proxy-cache','x-litespeed-cache','x-vercel-cache'] as $key) {
        // Mixed multi-tier headers are shown verbatim in details and treated as inconclusive.
        if (preg_match('/^(?:TCP_)?(?:HIT|STALE|UPDATING)(?:\s+from\s+[^,\s]+)?$/iD', $headers[$key] ?? '')) { return $key; }
    }
    return '';
}

function cache_test_request($url, $timeout, $agent = 'Edge Relay Page Cache Test', $limit = 65536) {
    $id = wp_generate_uuid4();
    $expires = time() + 60;
    $parts = wp_parse_url($url);
    $uri = ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
    $marker = $id . '.' . $expires . '.' . cache_test_signature($id, $expires, $uri);
    try {
        $response = wp_safe_remote_get($url, [
            'timeout'=>$timeout, 'redirection'=>0, 'cookies'=>[], 'limit_response_size'=>$limit,
            'user-agent'=>$agent, 'headers'=>['Accept'=>'text/html,application/xhtml+xml', 'X-Edge-Relay-Test'=>$marker],
        ]);
        $origin = get_transient('er_test_visit_' . $id);
        return [$response, is_array($origin) ? $origin : []];
    } finally {
        delete_transient('er_test_visit_' . $id);
    }
}

function cache_test_visit($url) {
    $visit = ['url'=>cache_test_display_url($url), 'hops'=>[], 'error'=>''];
    $seen = [];
    $deadline = microtime(true) + 7;
    for ($hop = 0; $hop < 4; ++$hop) {
        $remaining = $deadline - microtime(true);
        if ($remaining < 1) { $visit['error'] = 'network'; break; }
        $seen[$url] = true;
        [$response, $origin] = cache_test_request($url, min(5, (int)ceil($remaining)));
        if (is_wp_error($response)) { $visit['error'] = 'network'; break; }
        $code = (int)wp_remote_retrieve_response_code($response);
        $headers = cache_test_headers($response);
        $visit['hops'][] = ['url'=>cache_test_display_url($url), 'target'=>wp_hash($url, 'nonce'), 'status'=>$code, 'headers'=>$headers, 'origin'=>$origin, 'upstream'=>cache_test_upstream_hit($headers)];
        if (!in_array($code, [301,302,303,307,308], true)) { return $visit; }
        $location = wp_remote_retrieve_header($response, 'location');
        if (!is_string($location) || $location === '' || strpos($location, '\\') !== false) { $visit['error'] = 'redirect'; break; }
        $target = \WP_Http::make_absolute_url($location, $url);
        if (!cache_test_url($target)) { $visit['error'] = 'redirect'; break; }
        if (isset($seen[$target]) || $hop === 3) { $visit['error'] = 'loop'; break; }
        $url = $target;
    }
    return $visit;
}

function cache_test_run($input) {
    $url = cache_test_url($input);
    if (!$url) { return ['error'=>'url']; }
    return ['url'=>cache_test_display_url($url), 'time'=>time(), 'visits'=>[cache_test_visit($url), cache_test_visit($url)]];
}

add_action('admin_post_edge_relay_test_cache', static function () {
    require_manager();
    if (request_value('REQUEST_METHOD') !== 'POST') { wp_die(esc_html__('Use the Test Page Cache button.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>405]); }
    check_admin_referer('edge_relay_test_cache');
    $input = isset($_POST['test_url']) && is_string($_POST['test_url']) ? sanitize_url(wp_unslash($_POST['test_url']), ['http','https']) : '';
    $id = wp_generate_uuid4();
    $report = cache_test_run($input);
    set_transient('er_test_report_' . get_current_user_id() . '_' . $id, $report, 5 * MINUTE_IN_SECONDS);
    if (!empty($report['visits'])) {
        require_once dirname(__DIR__) . '/templates/cache-test.php';
        $verdict = cache_test_verdict($report['visits']);
        set_transient('edge_relay_last_cache_test_' . get_current_user_id(), [$verdict[1], time()], DAY_IN_SECONDS);
    }
    wp_safe_redirect(add_query_arg('report', $id, page_url('cache', 'cache-test')) . '#er-cache-result');
    exit;
});

add_action('edge_relay_settings_tab', static function ($section, $tab) {
    if ($section !== 'cache') { return; }
    if ($tab === 'cache-test') {
        require_once dirname(__DIR__) . '/templates/cache-test.php';
        cache_test_screen();
        card_start(__('Page Cache timestamp', 'thinkio-labs-edge-relay-cdn'));
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        form_fields('cache', 'delivery', 'save');
        echo '<input type="hidden" name="er_timestamp_only" value="1">';
        setting_row('mark', fields()['delivery']['mark'], conf()['mark']);
        echo '<button type="submit" class="button">' . esc_html__('Save timestamp setting', 'thinkio-labs-edge-relay-cdn') . '</button></form>';
        card_end();
    }
}, 10, 2);
