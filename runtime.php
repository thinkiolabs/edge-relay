<?php
namespace EdgeRelay;

defined('ABSPATH') || exit;

require_once __DIR__.'/inc/pro-catalog.php';
require_once __DIR__.'/inc/settings.php';
require_once __DIR__.'/inc/cache.php';
require_once __DIR__.'/inc/cache-test.php';
require_once __DIR__.'/inc/jobs.php';
require_once __DIR__.'/pro/library/markup.php';
require_once __DIR__.'/inc/speed.php';
require_once __DIR__.'/pro/library/media.php';
require_once __DIR__.'/pro/library/database.php';
require_once __DIR__.'/inc/access-rules.php';
require_once __DIR__.'/inc/timed-blocks.php';
require_once __DIR__.'/inc/security.php';
require_once __DIR__.'/inc/traffic.php';
require_once __DIR__.'/inc/operations.php';
require_once __DIR__.'/inc/cdn-overview.php';
require_once __DIR__.'/inc/cloudfront-check.php';
require_once __DIR__.'/inc/admin.php';
require_once __DIR__.'/inc/login-route.php';
require_once __DIR__.'/inc/activity-admin.php';
require_once __DIR__.'/inc/admin-ui.php';
require_once __DIR__.'/inc/extras.php';
require_once __DIR__.'/inc/integrations.php';
require_once __DIR__.'/inc/rules.php';
require_once __DIR__.'/inc/server.php';
require_once __DIR__.'/inc/general.php';
require_once __DIR__.'/inc/quick-start.php';
require_once __DIR__.'/inc/html-test.php';
require_once __DIR__.'/inc/asset-review.php';
require_once __DIR__.'/inc/original-assets.php';
require_once __DIR__.'/inc/apache-delivery.php';
register_deactivation_hook(EDGE_RELAY_SUITE_FILE,'EdgeRelay\\Suite\\remove_apache_scopes');
require_once __DIR__.'/inc/permissions.php';
require_once __DIR__.'/inc/quick-clear.php';
require_once __DIR__.'/inc/developer.php';
register_deactivation_hook(EDGE_RELAY_SUITE_FILE, 'EdgeRelay\\Suite\\site_cleanup_jobs');

const PROVIDERS = [
    'cloudflare' => 'Cloudflare',
    'akamai' => 'Akamai',
    'fastly' => 'Fastly',
    'cloudfront' => 'Amazon CloudFront',
    'azure' => 'Microsoft Azure CDN / Front Door',
    'google' => 'Google Cloud CDN',
    'bunny' => 'Bunny.net',
    'alibaba' => 'Alibaba Cloud CDN',
    'cdn07' => 'CDN07',
    'gcore' => 'Gcore',
];
// The stored 'exclude' profile field contains literal asset URL fragments.
const ASSET_EXCLUSION_KEY = 'exclude';
const DEFAULTS = [
    'host' => '', 'extensions' => 'avif, bmp, css, eot, gif, ico, jpeg, jpg, js, mjs, mp3, mp4, ogg, otf, pdf, png, svg, ttf, wav, webm, webp, woff, woff2',
    ASSET_EXCLUSION_KEY => '', 'relative' => true, 'skip_login' => false, 'skip_https' => false,
    'pages' => '', 'alias' => '', 'mode' => 'hostname', 'skip_query' => false, 'dirs' => '', 'shared_content' => '',
];
function providers() {
    $legacy = [];
    foreach (['keycdn' => 'KeyCDN', 'custom' => __('Custom CDN', 'thinkio-labs-edge-relay-cdn')] as $id => $name) {
        if (get_option('edge_relay_profile_' . $id, false) !== false) {
            $legacy[$id] = $name;
        }
    }
    return PROVIDERS + $legacy + (array) get_option('edge_relay_custom_names', []);
}
function active() {
    $value = get_option('edge_relay_active', '');
    return isset(providers()[$value]) ? $value : '';
}
function enabled() {
    // The option was introduced after provider profiles. Keep existing sites' behavior on upgrade.
    return get_option('edge_relay_enabled', 'on') === 'on';
}
function profile($id) {
    return wp_parse_args(get_option('edge_relay_profile_' . $id, []), DEFAULTS);
}
function settings_url($id = '') {
    $url = admin_url('admin.php?page=thinkiolabs-edge-relay-cdn');
    return $id ? add_query_arg('provider', $id, $url) : $url;
}

add_action('template_redirect', __NAMESPACE__ . '\\buffer_page', 0);
add_action('admin_init', function () {
    if (!wp_doing_ajax() && !apply_filters('edge_relay_exclude_admin', true)) {
        buffer_page();
    }
});
add_filter('rest_pre_echo_response', __NAMESPACE__ . '\\rest_output', 20, 3);
add_action('admin_post_edge_relay_save', __NAMESPACE__ . '\\handle');
add_filter('plugin_action_links_' . plugin_basename(EDGE_RELAY_SUITE_FILE), function ($links) {
    array_unshift($links, '<a href="' . esc_url(\EdgeRelay\Suite\general_url()) . '">' . esc_html__('Open dashboard', 'thinkio-labs-edge-relay-cdn') . '</a>');
    return $links;
});

// A separate content origin requires approval of the exact WordPress directory.
function shared_content_root() {
    if (!is_multisite()) { return ''; }
    $parts = wp_parse_url(content_url('/'));
    if (!$parts || empty($parts['host']) || !in_array($parts['scheme'] ?? '', ['https', 'http'], true)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
        return '';
    }
    $scheme = $parts['scheme'];
    $host = strtolower($parts['host']);
    $port = $parts['port'] ?? ('https' === $scheme ? 443 : 80);
    $path = trailingslashit($parts['path'] ?? '/');
    if ('/' === $path || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || preg_match('~(?:^|/)\.\.?(?:/|$)|[\x00-\x20\\\\]|%(?:25|2e|2f|5c)~i', rawurldecode($path))) { return ''; }
    foreach ([home_url('/'), site_url('/')] as $url) {
        $site = wp_parse_url($url);
        if (strtolower($site['host'] ?? '') === $host
            && ($site['port'] ?? (('https' === ($site['scheme'] ?? '') ? 443 : 80))) === $port) { return ''; }
    }
    $authority = $host . ($port === ('https' === $scheme ? 443 : 80) ? '' : ':' . $port);
    return $scheme . '://' . $authority . $path;
}

function runtime_profile($id = null, $config = null, $example_path = null) {
    // Explicit examples are offline simulations and can run while delivery is paused.
    if ($example_path === null && !enabled()) {
        return null;
    }
    $id = $id ?? active();
    if (!$id || apply_filters('edge_relay_bypass', false) || wp_doing_ajax() || wp_doing_cron()) {
        return null;
    }
    $config = $config ?? profile($id);
    if ($id === 'cloudflare' && $config['mode'] === 'proxy') {
        return null;
    }
    $config['host'] = $config['alias'] ?: $config['host'];
    if (!$config['host'] || ($config['skip_login'] && $example_path === null && is_user_logged_in()) || ($config['skip_https'] && ($example_path !== null || is_ssl()))) {
        return null;
    }
    $request_path = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])
        ? wp_parse_url(sanitize_url(wp_unslash($_SERVER['REQUEST_URI']), ['http', 'https']), PHP_URL_PATH) : '';
    if ($example_path !== null) {
        $request_path = wp_parse_url($example_path, PHP_URL_PATH);
    }
    foreach (preg_split('/[\r\n,]+/', $config['pages'], -1, PREG_SPLIT_NO_EMPTY) as $excluded) {
        $excluded = trim($excluded);
        if ($excluded !== '' && strpos((string) $request_path, $excluded) !== false) {
            return null;
        }
    }
    $config['origins'] = [];
    // A changed content URL cannot inherit consent for a different host or directory.
    if (empty($config['shared_content']) || $config['shared_content'] !== shared_content_root()) {
        $config['shared_content'] = '';
    }
    $site_urls = [home_url('/'), site_url('/')];
    foreach (apply_filters('edge_relay_origin_urls', $site_urls) as $url) {
        $parts = wp_parse_url($url);
        if (empty($parts['host'])) {
            continue;
        }
        $port = $parts['port'] ?? null;
        $default = ($parts['scheme'] ?? 'https') === 'https' ? 443 : 80;
        $authority = strtolower($parts['host']) . ($port && $port !== $default ? ':' . $port : '');
        $config['origins'][$authority] = true;
    }
    $config['types'] = array_fill_keys(preg_split('/[\s,]+/', strtolower($config['extensions']), -1, PREG_SPLIT_NO_EMPTY), true);
    $config['omit'] = preg_split('/[\r\n,]+/', $config[ASSET_EXCLUSION_KEY], -1, PREG_SPLIT_NO_EMPTY);
    $config['directories'] = preg_split('/[\r\n,]+/', $config['dirs'], -1, PREG_SPLIT_NO_EMPTY);
    if ($config['directories']) {
        // Expand only WordPress directory roots, once per profile. Keep exact
        // custom paths and the asset's original path on the CDN unchanged.
        $prefixes = [];
        foreach ($site_urls as $url) {
            $prefix = trim((string) wp_parse_url($url, PHP_URL_PATH), '/');
            if ($prefix !== '') { $prefixes[$prefix] = true; }
        }
        foreach ($config['directories'] as $directory) {
            $directory = trim(trim($directory), '/');
            if (!preg_match('~^(?:wp-content|wp-includes)(?:/|$)~', $directory)) { continue; }
            foreach ($prefixes as $prefix => $_) {
                $config['directories'][] = $prefix . '/' . $directory;
            }
        }
    }
    $config['relative'] = apply_filters('edge_relay_relative', $config['relative']);
    return $config;
}
function rewrite_url($raw, $cfg) {
    $escaped = strpos($raw, '\\/') !== false;
    $url = $escaped ? str_replace('\\/', '/', $raw) : $raw;
    $parts = wp_parse_url($url);
    if (!$parts || isset($parts['user']) || isset($parts['pass'])) {
        return $raw;
    }
    $path = $parts['path'] ?? '';
    if ($cfg['skip_query'] && isset($parts['query'])) {
        return $raw;
    }
    if ($cfg['directories']) {
        if (preg_match('~(?:^|/)\.\.?(?:/|$)|[\x00-\x1f\\\\]|%(?:25|2e|2f|5c)~i', rawurldecode($path))) {
            return $raw;
        }
        $included = false;
        foreach ($cfg['directories'] as $directory) {
            $prefix = '/' . trim(trim($directory), '/') . '/';
            if (strpos($path, $prefix) === 0) {
                $included = true;
                break;
            }
        }
        if (!$included) {
            return $raw;
        }
    }
    if (!isset($cfg['types'][strtolower(pathinfo($path, PATHINFO_EXTENSION))])) {
        return $raw;
    }
    foreach ($cfg['omit'] as $fragment) {
        $fragment = trim($fragment);
        if ($fragment !== '' && strpos($url, $fragment) !== false) {
            return $raw;
        }
    }
    if (!empty($parts['host'])) {
        $scheme = strtolower($parts['scheme'] ?? (is_ssl() ? 'https' : 'http'));
        $port = $parts['port'] ?? null;
        $authority = strtolower($parts['host']) . ($port && $port !== ($scheme === 'https' ? 443 : 80) ? ':' . $port : '');
        if (strtolower($parts['host']) === $cfg['host']) { return $raw; }
        if (!isset($cfg['origins'][$authority]) && (empty($cfg['shared_content'])
            || 0 !== strpos($scheme . '://' . $authority . $path, $cfg['shared_content'])
            || preg_match('~(?:^|/)\.\.?(?:/|$)|[\x00-\x20\\\\]|%(?:25|2e|2f|5c)~i', rawurldecode($path)))) {
            return $raw;
        }
    } elseif (!$cfg['relative'] || substr($url, 0, 1) !== '/' || substr($url, 0, 2) === '//') {
        return $raw;
    }
    if (!apply_filters('edge_relay_asset_delivery_allowed', true, $path, $cfg['host'])) { return $raw; }
    $new = 'https://' . $cfg['host'] . $path;
    if (isset($parts['query'])) {
        $new .= '?' . $parts['query'];
    }
    if (isset($parts['fragment'])) {
        $new .= '#' . $parts['fragment'];
    }
    return $escaped ? str_replace('/', '\\/', $new) : $new;
}
function rewrite_text($source, $cfg) {
    $source = apply_filters('edge_relay_before_rewrite', $source);
    // Limit root-relative matches to URL boundaries. Consume entire external URLs
    // so a path inside another host's URL is never treated as a local reference.
    // Elementor stores JSON in HTML attributes. An encoded quote ends the URL,
    // while &amp; and other non-quote entities can belong to its query string.
    $pattern = <<<'REGEX'
~(?:(?<![a-z0-9_./?&:%#=\\-])|(?<=\bsrc=)|(?<=\bhref=)|(?<=\bposter=))(?:https?:\\?/\\?/|\\?/\\?/|\\?/)(?:\\?/|[^\s<>"'\x60\\(),&]|&(?!(?:quot|apos|#0*(?:34|39)|#x0*(?:22|27));))+~i
REGEX;
    $result = preg_replace_callback($pattern, function ($match) use ($cfg) {
        return rewrite_url($match[0], $cfg);
    }, $source);
    return apply_filters('edge_relay_after_rewrite', $result ?? $source);
}
function buffer_page() {
    if (is_feed() || is_trackback() || is_preview() || is_customize_preview() || is_robots() || is_favicon()) {
        return;
    }
    $cfg = runtime_profile();
    if (!$cfg) {
        return;
    }
    ob_start(function ($output) use ($cfg) {
        foreach (headers_list() as $header) {
            if (stripos($header, 'Content-Disposition: attachment') === 0 ||
                (stripos($header, 'Content-Type:') === 0 && !preg_match('~^Content-Type:\s*(?:text/html|application/xhtml\+xml)\b~i', $header))) {
                return $output;
            }
        }
        return rewrite_text($output, $cfg);
    });
}
function rest_output($data, $server, $request) {
    if (!in_array($request->get_method(), ['GET', 'HEAD'], true) || $request->get_param('context') === 'edit') {
        return $data;
    }
    $cfg = runtime_profile();
    if (!$cfg) {
        return $data;
    }
    return rewrite_values($data, $cfg);
}
function rewrite_values($value, $cfg) {
    if (is_string($value)) {
        return rewrite_text($value, $cfg);
    }
    if (is_array($value) || $value instanceof \stdClass) {
        if (is_object($value)) {
            $value = clone $value;
        }
        foreach ($value as $key => $entry) {
            if (is_array($value)) {
                $value[$key] = rewrite_values($entry, $cfg);
            } else {
                $value->$key = rewrite_values($entry, $cfg);
            }
        }
    }
    return $value;
}

function verified_fields($nonce_action, $nonce_name, $names) {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Administrator access is required.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 403]);
    }
    check_admin_referer($nonce_action, $nonce_name);
    $values = [];
    foreach ($names as $name) {
        // Preserve newlines and percent-encoded paths for literal match rules.
        $values[$name] = isset($_POST[$name]) && is_string($_POST[$name])
            ? wp_strip_all_tags(wp_unslash($_POST[$name])) : '';
    }
    return $values;
}
function hostname($raw) {
    if ($raw === '') {
        return '';
    }
    $raw = preg_replace('~^https?://~i', '', rtrim($raw, '/'));
    $host = strtolower($raw);
    if (strpos($host, '.') === false || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || filter_var($host, FILTER_VALIDATE_IP)) {
        return new \WP_Error('hostname', __('Enter a DNS hostname, such as cdn.example.com. Remove paths, ports and query strings.', 'thinkio-labs-edge-relay-cdn'));
    }
    return $host;
}
function finish($id, $message, $error = false, $draft = null, $context = []) {
    $ticket = strtolower(wp_generate_password(20, false, false));
    set_transient('edge_relay_msg_' . get_current_user_id() . '_' . $ticket, [$message, $error, $draft, $context], 300);
    $url = add_query_arg([
        'notice' => $ticket,
        '_er_notice_nonce' => wp_create_nonce('edge_relay_notice_' . $ticket),
    ], settings_url($id));
    wp_safe_redirect($url);
    exit;
}
function verify_asset($cfg) {
    $cdn = $cfg['alias'] ?: $cfg['host'];
    $path = wp_parse_url(includes_url('css/dashicons.min.css'), PHP_URL_PATH);
    $response = wp_safe_remote_get('https://' . $cdn . $path, [
        'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 32768,
        'headers' => ['Referer' => home_url('/'), 'Accept' => 'text/css'],
    ]);
    if (is_wp_error($response)) {
        return new \WP_Error('test', __('WordPress could not fetch the test stylesheet over HTTPS. Check the hostname and TLS configuration.', 'thinkio-labs-edge-relay-cdn'));
    }
    $status = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    if ($status !== 200 || stripos($body, 'dashicons') === false || stripos(ltrim($body), '<') === 0) {
        /* translators: HTTP response status. */
        return new \WP_Error('test', sprintf(__('The hostname did not return the expected WordPress stylesheet (HTTP %d). Check its origin and path mapping.', 'thinkio-labs-edge-relay-cdn'), $status));
    }
    return true;
}
function configured_provider($id) {
    $saved = get_option('edge_relay_profile_' . $id, []);
    return is_array($saved) && (!empty($saved['host']) || !empty($saved['alias']) || ($id === 'cloudflare' && ($saved['mode'] ?? '') === 'proxy'));
}

function select_saved_provider() {
    $fields = verified_fields('edge_relay_select', 'edge_relay_select_nonce', ['provider']);
    $id = sanitize_key($fields['provider']);
    $names = providers();
    if (!isset($names[$id]) || !configured_provider($id)) {
        finish('', __('Save a delivery hostname or a proxied Cloudflare profile first.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    if (enabled() && 'cloudfront' === $id) {
        $result = cloudfront_delivery_check($id, profile($id));
        if (is_wp_error($result)) {
            finish($id, $result->get_error_message(), true);
        }
    }
    update_option('edge_relay_active', $id, false);
    finish($id, $names[$id] . __(' is the active CDN.', 'thinkio-labs-edge-relay-cdn') . (enabled() ? '' : __(' CDN delivery is off.', 'thinkio-labs-edge-relay-cdn')));
}
add_action('admin_post_edge_relay_select', __NAMESPACE__ . '\\select_saved_provider');

function change_delivery() {
    $fields = verified_fields('edge_relay_delivery', 'edge_relay_delivery_nonce', ['delivery', 'return_to', 'provider']);
    $state = $fields['delivery'];
    if (!in_array($state, ['on', 'off'], true)) {
        wp_die(esc_html__('Unknown delivery state.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 400]);
    }
    if ('on' === $state && 'cloudfront' === active()) {
        $result = cloudfront_delivery_check('cloudfront', profile('cloudfront'));
        if (is_wp_error($result)) {
            finish('cloudfront', $result->get_error_message(), true);
        }
    }
    update_option('edge_relay_enabled', $state, false);
    if ($fields['return_to'] === 'dashboard') {
        wp_safe_redirect(admin_url('index.php'));
        exit;
    }
    $tab = sanitize_key($fields['provider']);
    finish(isset(providers()[$tab]) ? $tab : '', $state === 'off' ? __('CDN delivery is off. New responses use the original asset URLs.', 'thinkio-labs-edge-relay-cdn') : __('CDN delivery is on.', 'thinkio-labs-edge-relay-cdn'));
}
add_action('admin_post_edge_relay_delivery', __NAMESPACE__ . '\\change_delivery');

function offers_custom_hostname($id) {
    return in_array($id, ['cloudfront', 'bunny', 'keycdn', 'azure', 'gcore'], true);
}

function read_hostname_settings($id, $op, $fields, $cfg) {
    $alias = offers_custom_hostname($id) ? hostname($fields['alias']) : '';
    if (is_wp_error($alias)) {
        finish($id, $alias->get_error_message(), true);
    }
    $cfg['alias'] = $alias;
    $host = hostname($fields['host']);
    if ($alias === '' && is_wp_error($host)) {
        finish($id, $host->get_error_message(), true);
    }
    // A disabled provider hostname may be omitted. Keep its last saved value for later.
    if ($alias === '' || ($host !== '' && !is_wp_error($host))) {
        $cfg['host'] = $host;
    }
    $target = $cfg['alias'] ?: $cfg['host'];
    if (($op !== 'save' || active() === $id) && !$target) {
        finish($id, __('Enter a delivery hostname before enabling or testing this profile.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    if ($target && in_array($target, [
        strtolower((string) wp_parse_url(home_url('/'), PHP_URL_HOST)),
        strtolower((string) wp_parse_url(site_url('/'), PHP_URL_HOST)),
    ], true)) {
        finish($id, __('Choose a separate asset hostname, or use Cloudflare’s proxied-site mode.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    $types = preg_split('/[\s,]+/', strtolower($fields['extensions']), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($types as &$type) {
        $type = ltrim($type, '.');
        if (!preg_match('/^[a-z0-9]{1,20}$/D', $type)) {
            finish($id, __('Use file extensions such as css, js and webp.', 'thinkio-labs-edge-relay-cdn'), true);
        }
    }
    unset($type);
    if (!$types) {
        finish($id, __('Enter at least one file extension.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    $cfg['extensions'] = implode(', ', array_unique($types));
    foreach ([ASSET_EXCLUSION_KEY, 'dirs', 'pages'] as $field) {
        $cfg[$field] = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', wp_check_invalid_utf8($fields[$field]));
    }
    foreach (['relative', 'skip_query', 'skip_login', 'skip_https'] as $field) {
        $cfg[$field] = $fields[$field] === '1';
    }
    $root = shared_content_root();
    $cfg['shared_content'] = $root !== '' && ($fields['shared_content'] ?? '') === '1'
        && ($fields['content_root'] ?? '') === $root ? $root : '';
    return $cfg;
}

function handle() {
    $fields = verified_fields('edge_relay_settings', '_wpnonce', [
        'operation', 'provider', 'name', 'mode', 'host', 'alias', 'extensions',
        ASSET_EXCLUSION_KEY, 'dirs', 'pages', 'relative', 'skip_query', 'skip_login', 'skip_https',
        'preview_page', 'preview_asset', 'shared_content', 'content_root',
    ]);
    $op = sanitize_key($fields['operation']);
    $id = sanitize_key($fields['provider']);
    if ($op === 'checks') {
        $checks = configured_cdn_checks();
        $message = $checks
            ? __('Local check completed. See the results under Check configured CDNs.', 'thinkio-labs-edge-relay-cdn')
            : __('Save a provider first to run this check.', 'thinkio-labs-edge-relay-cdn');
        finish('', $message, false, null, ['checks'=>$checks]);
    }
    if ($op === 'add') {
        $result = create_named_provider($fields['name']);
        if (is_wp_error($result)) {
            finish('', $result->get_error_message(), true, null, ['existing'=>$result->get_error_data('exists')]);
        }
        finish($result, __('Custom provider created. Enter its delivery hostname to configure it.', 'thinkio-labs-edge-relay-cdn'));
    }
    if (!isset(providers()[$id]) || !in_array($op, ['save', 'activate', 'disable', 'test', 'preview'], true)) {
        wp_die(esc_html__('Unknown provider or action.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 400]);
    }
    if ($op === 'disable') {
        if (active() === $id) {
            update_option('edge_relay_active', '', false);
        }
        finish($id, __('Provider settings retained.', 'thinkio-labs-edge-relay-cdn'));
    }
    $cfg = profile($id);
    $cfg['mode'] = $id === 'cloudflare' && $fields['mode'] === 'proxy' ? 'proxy' : 'hostname';
    if ($cfg['mode'] === 'proxy') {
        if (in_array($op, ['test', 'preview'], true)) {
            finish($id, __('Choose Rewrite to an asset hostname to preview rules or test a hostname.', 'thinkio-labs-edge-relay-cdn'), true, $cfg);
        }
    } else {
        $cfg = read_hostname_settings($id, $op, $fields, $cfg);
    }
    if ($op === 'preview') {
        $page = $fields['preview_page'];
        $asset = $fields['preview_asset'];
        $cfg['preview_page'] = $page;
        $cfg['preview_asset'] = $asset;
        if (substr($page, 0, 1) !== '/' || substr($page, 0, 2) === '//' || !preg_match('~^(?:/|https?://)~i', $asset)) {
            finish($id, __('Enter a page path beginning with / and an absolute or root-relative asset URL.', 'thinkio-labs-edge-relay-cdn'), true, $cfg);
        }
        $options = runtime_profile($id, $cfg, $page);
        $result = $options ? rewrite_text($asset, $options) : $asset;
        $label = $result === $asset ? __('Original URL kept', 'thinkio-labs-edge-relay-cdn') : __('Rewritten URL', 'thinkio-labs-edge-relay-cdn');
        finish($id, __('Rule preview', 'thinkio-labs-edge-relay-cdn') . (enabled() ? '' : __(' (live rewriting is off)', 'thinkio-labs-edge-relay-cdn')) . ': ' . $label . __(' for a signed-out HTTPS visit to ', 'thinkio-labs-edge-relay-cdn') . $page . ' — ' . $result, false, $cfg);
    }
    if ($op === 'test') {
        $result = verify_asset($cfg);
        $message = is_wp_error($result) ? $result->get_error_message() : __('The hostname served the WordPress test stylesheet over HTTPS.', 'thinkio-labs-edge-relay-cdn');
        finish($id, $message, is_wp_error($result), $cfg);
    }
    if (enabled() && 'cloudfront' === $id && ('activate' === $op || active() === $id)) {
        $result = cloudfront_delivery_check($id, $cfg);
        if (is_wp_error($result)) {
            finish($id, $result->get_error_message(), true, $cfg);
        }
    }
    update_option('edge_relay_profile_' . $id, $cfg, false);
    if ($op === 'activate') {
        update_option('edge_relay_active', $id, false);
    }
    $message = __('Settings saved for ', 'thinkio-labs-edge-relay-cdn') . providers()[$id] . '.';
    if ($op === 'activate') {
        $message = providers()[$id] . __(' is the active CDN.', 'thinkio-labs-edge-relay-cdn') . (enabled() ? '' : __(' CDN delivery is off. Turn it on to use this provider.', 'thinkio-labs-edge-relay-cdn'));
    }
    finish($id, $message);
}
function dashboard_widget_visible() {
    return get_option('edge_relay_dashboard_widget', 'on') === 'on';
}

function change_dashboard_visibility() {
    $fields = verified_fields('edge_relay_widget_visibility', 'edge_relay_widget_nonce', ['visibility', 'provider']);
    $state = $fields['visibility'];
    if (!in_array($state, ['on', 'off'], true)) {
        wp_die(esc_html__('Unknown dashboard widget setting.', 'thinkio-labs-edge-relay-cdn'), '', ['response' => 400]);
    }
    update_option('edge_relay_dashboard_widget', $state, false);
    $tab = sanitize_key($fields['provider']);
    finish(isset(providers()[$tab]) ? $tab : '', $state === 'on' ? __('Dashboard widget enabled.', 'thinkio-labs-edge-relay-cdn') : __('Dashboard widget hidden.', 'thinkio-labs-edge-relay-cdn'));
}
add_action('admin_post_edge_relay_widget_visibility', __NAMESPACE__ . '\\change_dashboard_visibility');

function render_dashboard_widget() {
    Suite\widget_home();
}

add_action('wp_dashboard_setup', function () {
    if (current_user_can('manage_options') && !is_network_admin() && !is_user_admin() && (dashboard_widget_visible() || Suite\local_widget_visible())) {
        $id = dashboard_widget_visible() ? 'edge_relay_dashboard' : 'edge_relay_cache_dashboard';
        wp_add_dashboard_widget($id, __('Edge Relay', 'thinkio-labs-edge-relay-cdn'), __NAMESPACE__ . '\\render_dashboard_widget', null, null, 'normal', 'high');
    }
});

function screen() {
    if (!current_user_can('manage_options')) {wp_die(esc_html__('Access denied.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>403]);}
    $names = providers();
    $active_id = active();
    $message = null;
    if (isset($_GET['notice'], $_GET['_er_notice_nonce'])) {
        $ticket = sanitize_key(wp_unslash($_GET['notice']));
        $nonce = sanitize_text_field(wp_unslash($_GET['_er_notice_nonce']));
        if ($ticket !== '' && wp_verify_nonce($nonce, 'edge_relay_notice_' . $ticket)) {
            $key = 'edge_relay_msg_' . get_current_user_id() . '_' . $ticket;
            $message = get_transient($key);
            delete_transient($key);
        }
    }
    // Selecting a tab is read-only. Existing links and bookmarks open the saved profile.
    $tab = isset($_GET['provider']) ? sanitize_key(wp_unslash($_GET['provider'])) : '';
    if (!isset($names[$tab])) {
        $tab = 'overview';
    }
    $cfg = 'overview' === $tab ? [] : ($message[2] ?? profile($tab));
    require_once __DIR__.'/templates/cdn/providers.php';
    render_provider_tab($names,$active_id,$message,$tab,$cfg);
}

// Uses in-memory fixtures and the installed PHP rewriter.
function local_checks() {
    $results = [];
    foreach (PROVIDERS as $id => $name) {
        $host = $id . '.example.test';
        $cfg = ['host' => $host, 'origins' => ['origin.test' => true],
            'types' => ['css' => true, 'js' => true, 'png' => true, 'woff2' => true, 'svg' => true, 'mp4' => true],
            'relative' => true, 'skip_query' => false, 'directories' => [], 'omit' => ['/private/']];
        $target = 'https://' . $host;
        $cases = [
            ['Absolute URL', 'https://origin.test/a.css', $target . '/a.css', []],
            ['Protocol-relative', '//origin.test/b.js', $target . '/b.js', []],
            ['Query and fragment', '/c.png?v=7#x', $target . '/c.png?v=7#x', []],
            ['Foreign host', 'https://other.test/a.png', 'https://other.test/a.png', []],
            ['Excluded path', '/private/i.png', '/private/i.png', []],
            ['Unlisted extension', '/checkout.php', '/checkout.php', []],
            ['Skip query', '/a.js?v=1', '/a.js?v=1', ['skip_query' => true]],
            ['Root-relative disabled', '/a.svg', '/a.svg', ['relative' => false]],
            ['Directory restriction', '/static/a.css', '/static/a.css', ['directories' => ['/media/']]],
            ['Responsive image', 'srcset="/a.png 1x, /b.png 2x"', 'srcset="' . $target . '/a.png 1x, ' . $target . '/b.png 2x"', []],
            ['CSS font', 'url(/font.woff2)', 'url(' . $target . '/font.woff2)', []],
            ['JSON escapes', 'https:\/\/origin.test\/a.png', 'https:\/\/' . $host . '\/a.png', []],
            ['Root-relative video source', '<video src="/a.mp4"></video>', '<video src="' . $target . '/a.mp4"></video>', []],
            ['Elementor lightbox', 'data-elementor-lightbox="{&quot;url&quot;:&quot;https:\/\/origin.test\/a.mp4&quot;}"', 'data-elementor-lightbox="{&quot;url&quot;:&quot;https:\/\/' . $host . '\/a.mp4&quot;}"', []],
            ['Encoded quote with query', '&quot;/a.mp4?v=1&amp;t=2#play&quot;', '&quot;' . $target . '/a.mp4?v=1&amp;t=2#play&quot;', []],
            ['Numeric encoded quotes', '&#x22;/a.mp4&#x22; &#039;/b.mp4&#039;', '&#x22;' . $target . '/a.mp4&#x22; &#039;' . $target . '/b.mp4&#039;', []],
            ['Excluded lightbox video', '&quot;https:\/\/origin.test\/private\/a.mp4&quot;', '&quot;https:\/\/origin.test\/private\/a.mp4&quot;', []],
            ['External lightbox video', '&quot;https:\/\/other.test\/a.mp4&quot;', '&quot;https:\/\/other.test\/a.mp4&quot;', []],
            ['Video omitted by type', '&quot;/a.mp4&quot;', '&quot;/a.mp4&quot;', ['types' => ['css' => true]]],
            ['Already rewritten', $target . '/a.png', $target . '/a.png', []],
            ['Similar hostname', 'https://origin.test.other.test/a.css', 'https://origin.test.other.test/a.css', []],
            ['Mixed-case extension', '/a.PNG', $target . '/a.PNG', []],
        ];
        $failed = [];
        foreach ($cases as [$label, $input, $expected, $change]) {
            if (rewrite_text($input, $change + $cfg) !== $expected) {
                $failed[] = $label;
            }
        }
        $sample = DEFAULTS;
        $sample['host'] = $host;
        $sample['pages'] = "/my-page/\n/booking/";
        $sample[ASSET_EXCLUSION_KEY] = "/uploads/forms/\nconsent.pdf";
        $asset = '/wp-content/uploads/photo.webp';
        $pages = [
            ['Excluded page', '/en/booking/confirm/', $asset, $asset, []],
            ['Page query ignored', '/shop/?next=/booking/', $asset, $target . $asset, []],
            ['Trailing slash matters', '/booking', $asset, $target . $asset, []],
            ['Individual asset exclusion', '/shop/', '/wp-content/uploads/forms/letter.pdf', '/wp-content/uploads/forms/letter.pdf', []],
            ['Second exclusion line', '/shop/', '/docs/consent.pdf', '/docs/consent.pdf', []],
            ['Different case', '/Booking/', $asset, $target . $asset, []],
            ['HTTPS bypass', '/', $asset, $asset, ['skip_https' => true]],
            ['Guest simulation', '/', $asset, $target . $asset, ['skip_login' => true]],
            ['Second included directory', '/', $asset, $target . $asset, ['dirs' => "/wp-includes/\n/wp-content/uploads/"]],
            ['Directory boundary', '/', '/wp-content/uploads-old/a.webp', '/wp-content/uploads-old/a.webp', ['dirs' => '/wp-content/uploads/']],
        ];
        if ($id === 'cloudflare') {
            $pages[] = ['Proxied site', '/', $asset, $asset, ['mode' => 'proxy']];
        }
        foreach ($pages as [$label, $page, $input, $expected, $overrides]) {
            $rules = runtime_profile($id, $overrides + $sample, $page);
            $actual = $rules ? rewrite_text($input, $rules) : $input;
            if ($actual !== $expected) {
                $failed[] = $label;
            }
        }
        $results[$name] = ['total' => count($cases) + count($pages), 'failed' => $failed];
    }
    return $results;
}

