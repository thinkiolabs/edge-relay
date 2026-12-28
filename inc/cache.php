<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function request_value($name)
{
    $value = isset($_SERVER[$name]) && is_string($_SERVER[$name]) ? wp_strip_all_tags(wp_unslash($_SERVER[$name])) : '';
    return trim($value);
}
function cache_dir()
{
    return WP_CONTENT_DIR . '/cache/edge-relay/site-' . get_current_blog_id();
}
function safe_dir($dir)
{
    $root = wp_normalize_path(WP_CONTENT_DIR);
    $dir = wp_normalize_path($dir);
    if ((strpos($dir, $root . '/cache/edge-relay/') !== 0 && strpos($dir, $root . '/edge-relay-originals/site-') !== 0) || strpos($dir, '..') !== false) {
        return false;
    }
    for ($part = $dir; $part !== $root; $part = dirname($part)) {
        if (is_link($part) || dirname($part) === $part) {
            return false;
        }
    }
    return is_dir($dir) || wp_mkdir_p($dir);
}
function epoch()
{
    $local = (string) get_option('edge_relay_cache_epoch', 'initial');
    if (!is_multisite()) { return $local; }
    // Pages, widget fragments and public REST objects share this generation.
    // Blog IDs survive domain mapping and changes to the public path.
    $site = get_site();
    $network = $site ? (int) $site->network_id : get_current_network_id();
    $identity = [$local, $network, get_current_blog_id(), home_url('/'), site_url('/'),
        $site->domain ?? '', $site->path ?? '', get_option('stylesheet'), get_option('template')];
    $cfg = conf();
    if ($cfg['changes']) {
        // The plugin list also works on a child when no Free code ran on the main site.
        $identity[] = get_network_option($network, 'active_sitewide_plugins', []);
        $identity[] = get_network_option($network, 'edge_relay_network_epoch', '');
        $identity[] = get_network_option(get_main_network_id(), 'edge_relay_code_epoch', '');
    }
    if ('separate' === $cfg['mobile'] && $cfg['mobile_theme']) {
        $identity[] = available_mobile_theme($cfg['mobile_theme']);
    }
    return hash('sha256', wp_json_encode($identity));
}
// A compact tag lets Dashboard Home ignore cleared and superseded page copies.
function page_generation($epoch, $version)
{
    return hash('sha256', EDGE_RELAY_SUITE_VERSION . '|' . $epoch . '|' . $version);
}
function path_version($path, $rotate = false, $read_only = false)
{
    // The common page, widget and REST generation lives next to the page files.
    // Bound disk usage to 4096 slots. A collision only invalidates extra paths.
    $dir = cache_dir() . '/versions';
    $file = $dir . '/' . hash('sha256', substr(hash('sha256',(string)$path),0,3)) . '.php';
    if ($read_only && !is_dir($dir)) { return null; }
    if (!$rotate && safe_dir($dir) && !is_link($file) && is_file($file) && is_readable($file)) {
        $contents = file_get_contents($file, false, null, 0, 96);
        if (is_string($contents) && preg_match('/^<\?php exit; \/\*([a-f0-9]{32})\*\/$/D',$contents,$match)) {
            return $match[1];
        }
    }
    if ($read_only) { return null; }
    // A lost generation must never select an earlier file, even after a Redis outage.
    $token = str_replace('-', '', wp_generate_uuid4());
    if (!write_atomic($file,'<?php exit; /*'.$token.'*/') && $rotate) { clear_all('path storage unavailable'); }
    return $token;
}
function note($event, $detail = '')
{
    do_action('edge_relay_cache_event', $event, $detail);
}
function clear_all($reason = 'manual')
{
    if (!update_option('edge_relay_cache_epoch', wp_generate_uuid4(), false)) { return false; }
    note('Page Cache cleared', $reason);
    return true;
}
function clear_path($url)
{
    $path = wp_parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || substr($path, 0, 1) !== '/') {
        return;
    }
    path_version($path, true);
}
function cache_files($kind)
{
    $dir = cache_dir() . '/' . $kind;
    if (!is_dir($dir) || !safe_dir($dir)) {
        return;
    }
    foreach (new \DirectoryIterator($dir) as $file) {
        if ($file->isFile() && !$file->isLink() && preg_match('/^[a-f0-9]{64}\.(?:php|css|js)$/D', $file->getFilename())) {
            yield $file;
        }
    }
}
/**
 * Retire page-specific stylesheet copies created by earlier releases.
 * Ordinary optimized assets use an epoch in their digest. The retired
 * copies used only their bytes and were limited to 512 KiB.
 */
function retire_page_stylesheets()
{
    $state = get_option('edge_relay_page_styles_migration', '');
    if ($state === 'done') {
        return;
    }
    // An older active add-on may still be writing these files during a two-plugin update.
    if (function_exists('EdgeRelay\\Pro\\pages') && isset(\EdgeRelay\Pro\pages()['styles'])) {
        return;
    }
    if ($state === '') {
        if (is_dir(cache_dir() . '/pages')) {
            clear_all('plugin update');
        }
        update_option('edge_relay_page_styles_migration', 'pending', true);
    }
    if (!is_admin() && !wp_doing_cron()) {
        return;
    }

    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Bounded, one-time migration of legacy metadata by exact key.
    $ids = $wpdb->get_col($wpdb->prepare("SELECT meta_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY meta_id LIMIT 200", '_ersp_style'));
    if ($wpdb->last_error) {
        return;
    }
    foreach ($ids as $id) {
        if (!delete_metadata_by_mid('post', $id)) {
            return;
        }
    }
    if (count($ids) === 200) {
        return;
    }
    $assets = cache_dir() . '/assets';
    if (is_dir($assets) && (!safe_dir($assets) || !is_readable($assets))) {
        return;
    }
    foreach (cache_files('assets') as $file) {
        if ($file->getExtension() !== 'css' || $file->getSize() > 524288) {
            continue;
        }
        $path = $file->getPathname();
        if (!is_readable($path)) {
            return;
        }
        if ($file->getBasename('.css') === hash_file('sha256', $path)) {
            wp_delete_file($path);
            if (file_exists($path)) {
                return;
            }
        }
    }
    update_option('edge_relay_page_styles_migration', 'done', true);
}
add_action('init', __NAMESPACE__ . '\\retire_page_stylesheets', 1);

function clear_pattern($rule)
{
    if ($rule === '*' || $rule === '/*') {
        clear_all('expiry rule');
        return;
    }
    if (substr($rule, 0, 1) === '/') {
        $url = local_page_url($rule);
        if (!$url) { return; }
        $rule = wp_parse_url($url, PHP_URL_PATH);
    }
    if (strpos($rule, '*') === false) {
        clear_path($rule);
        return;
    }
    foreach (cache_files('pages') as $file) {
        $record = read_record($file->getPathname(), false);
        if ($record && matches($record['path'], $rule)) {
            clear_path($record['path']);
            wp_delete_file($file->getPathname());
        }
    }
}
function sweep()
{
    foreach (['pages','widgets','assets'] as $kind) {
        foreach (cache_files($kind) as $file) {
            $max = $kind === 'assets' ? 32 * DAY_IN_SECONDS : 8 * DAY_IN_SECONDS;
            if ($file->getMTime() < time() - $max) {
                wp_delete_file($file->getPathname());
            }
        }
    }
}
function eligible($cfg, &$reason = null, &$rule = null)
{
    $reason = 'request';
    if (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE) { $reason = 'opt_out'; return false; }
    if (
        is_admin() || !in_array(request_value('REQUEST_METHOD'), ['GET','HEAD'], true) ||
        is_user_logged_in() || is_preview() || is_404() || is_search() || is_trackback() ||
        is_customize_preview() || wp_doing_ajax() || wp_doing_cron() ||
        (defined('REST_REQUEST') && REST_REQUEST) ||
        (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) || request_value('HTTP_AUTHORIZATION') !== '' ||
        request_value('REDIRECT_HTTP_AUTHORIZATION') !== '' || request_value('PHP_AUTH_USER') !== '' || request_value('HTTP_RANGE') !== '' || request_value('HTTP_X_WP_NONCE') !== '' || request_value('HTTP_X_REQUESTED_WITH') !== '' ||
        (is_singular() && (post_password_required() || get_post_status() !== 'publish'))
    ) {
        return false;
    }
    if (is_singular() && get_post_meta(get_queried_object_id(), '_edge_relay_private', true)) { $reason = 'page_excluded'; return false; }
    if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page())) {
        $reason = 'commerce';
        return false;
    }
    $parts = wp_parse_url(home_url('/'));
    $host = strtolower($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (strtolower(request_value('HTTP_HOST')) !== $host) {
        $reason = 'host';
        return false;
    }
    // Cookie names are treated as cache-bypass signals. Values never enter cache keys or logs.
    foreach (array_keys($_COOKIE) as $cookie) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only request classification.
        if (matches($cookie, $cfg['cookies']) || !preg_match('/^(?:_ga(?:_[A-Z0-9]+)?|_gid|wordpress_test_cookie)$/D', $cookie)) {
            $reason = 'cookie';
            return false;
        }
    }
    if (contains_rule(request_value('HTTP_USER_AGENT'), $cfg['agents']) || ($cfg['mobile'] === 'bypass' && wp_is_mobile())) {
        $reason = 'device';
        return false;
    }
    if (is_feed() && !$cfg['xml']) {
        $reason = 'feed';
        return false;
    }
    $uri = request_value('REQUEST_URI');
    if (!isset($_SERVER['REQUEST_URI']) || !is_string($_SERVER['REQUEST_URI']) || !hash_equals($uri, wp_unslash($_SERVER['REQUEST_URI']))) {
        return false;
    } // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compare raw URI solely to reject lossy normalization.
    $path = wp_parse_url($uri, PHP_URL_PATH);
    if (!is_string($path) || substr($path, 0, 1) !== '/' || preg_match('~(?:^//|[\x00-\x20\\\\]|(?:^|/)\.\.(?:/|$)|/wp-(?:admin|login|json|activate|signup))~i', rawurldecode($path))) {
        return false;
    }
    $reason = cache_rule_reason($path, $uri, $cfg, $rule);
    if ('' !== $reason) { return false; }
    foreach (lines($cfg['types']) as $type) {
        if (
            ($type === 'home' && (is_home() || is_front_page())) || ($type === 'archive' && is_archive()) ||
            ($type === 'category' && is_category()) || ($type === 'tag' && is_tag()) || is_singular($type)
        ) {
            $rule = $type;
            $reason = 'type';
            return false;
        }
    }
    $query = wp_parse_url($uri, PHP_URL_QUERY);
    if (is_string($query) && $query !== '') {
        $allowed = compatible_query_keys($cfg);
        foreach (explode('&', $query) as $pair) {
            $key = rawurldecode(explode('=', $pair, 2)[0]);
            if (!in_array($key, $allowed, true) || preg_match('/nonce|token|secret|password|session|auth|preview|^_wp|^rest_route$|^wc-ajax$/i', $key)) {
                $reason = 'query';
                return false;
            }
        }
    }
    $reason = 'filter';
    return !apply_filters('edge_relay_skip_page_cache', false, $path);
}
function replay_headers()
{
    $allow = ['content-security-policy','content-security-policy-report-only','x-content-type-options','x-frame-options','referrer-policy','permissions-policy','x-robots-tag','content-language','link','cross-origin-opener-policy','cross-origin-resource-policy','cross-origin-embedder-policy','cache-control','vary','x-edge-relay-html'];
    return array_values(array_filter(headers_list(), function ($h) use ($allow) {
        return strpos($h, ':') !== false && in_array(strtolower(strtok($h, ':')), $allow, true) && !preg_match('/[\r\n]/', $h);
    }));
}
function can_store($cfg, $body, &$reason = null, $stored_type = '')
{
    if (http_response_code() && http_response_code() !== 200) { $reason = 'http'; return false; }
    if (defined('DONOTCACHEPAGE') && DONOTCACHEPAGE) { $reason = 'opt_out'; return false; }
    if (!is_string($body) || $body === '') { $reason = 'empty'; return false; }
    if (strlen($body) > 4 * MB_IN_BYTES) { $reason = 'size'; return false; }
    $type = '';
    foreach (headers_list() as $header) {
        if (preg_match('/^Content-Security-Policy(?:-Report-Only)?:.*nonce-/i', $header)) {
            $reason = 'csp_nonce';
            return false;
        }
        if (
            preg_match('/^(?:Set-Cookie|Location|Content-Disposition|Content-Encoding|WWW-Authenticate):/i', $header) ||
            preg_match('/^Cache-Control:.*(?:private|no-store|no-cache|max-age\s*=\s*0)/i', $header) ||
            preg_match('/^Pragma:.*no-cache/i', $header)
        ) {
            $reason = strtolower(strtok($header, ':'));
            return false;
        }
        if (stripos($header, 'Vary:') === 0 && array_diff(array_map('trim', explode(',', strtolower(substr($header, 5)))), ($cfg['mobile'] === 'shared' ? ['accept-encoding'] : ['accept-encoding','user-agent','sec-ch-ua-mobile']))) {
            $reason = 'vary';
            return false;
        }
        if (stripos($header, 'Content-Type:') === 0) {
            $type = strtolower(trim(substr($header, 13)));
        }
    }
    // A feed or sitemap can replace WordPress's provisional HTML type after template_redirect.
    // Reapply every live privacy/header check above, and validate the recorded MIME type.
    if ($stored_type !== '') {
        if (!is_string($stored_type) || preg_match('/[\r\n]/', $stored_type)) { return false; }
        if (xml_response($stored_type)) {
            if (!$cfg['xml'] || ($type && stripos($type, 'text/html') !== 0 && !xml_response($type))) { return false; }
            $type = $stored_type;
        }
    }
    $xml = $cfg['xml'] && preg_match('/^(?:application|text)\/(?:[a-z0-9.+-]+\+)?xml\b/i', $type);
    if (!$xml && (($type && !preg_match('/^(?:text\/html|application\/xhtml\+xml)\b/', $type)) || stripos($body, '</html>') === false)) {
        $reason = 'content';
        return false;
    }
    if (preg_match('~(<form\b)|(_wpnonce|wp_rest_nonce|["\x27]nonce["\x27]\s*:|\bnonce\s*=)|id=["\x27]wpadminbar|<!--\s*edge-relay-private~i', $body, $match)) {
        $reason = !empty($match[1]) ? 'form' : (!empty($match[2]) ? 'nonce' : 'private_markup');
        return false;
    }
    return $type ?: 'text/html; charset=' . get_option('blog_charset', 'UTF-8');
}
function direct_files()
{
    static $fs = null;
    if ($fs === null) {
        require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
        $fs = new \WP_Filesystem_Direct(null);
    }
    return $fs;
}
function atomic_move($temp, $dest)
{
    // A same-directory native rename preserves the previous file on failure and gives readers a single complete version.
    $tries = PHP_OS_FAMILY === 'Windows' ? 5 : 1;
    for ($i = 0; $i < $tries; $i++) {
        if (@rename($temp, $dest)) { // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic same-directory replacement preserves existing content when a move fails.
            return true;
        }
        if ($i + 1 < $tries) {
            usleep(25000 * (1 << $i));
            clearstatcache(true, $dest);
        }
    }
    return false;
}
function write_atomic($file, $bytes)
{
    if (!safe_dir(dirname($file)) || is_link($file)) {
        return false;
    }
    $temp = tempnam(dirname($file), 'er-');
    if (!$temp) {
        return false;
    }
    if (wp_normalize_path(dirname($temp)) !== wp_normalize_path(dirname($file))) {
        wp_delete_file($temp);
        return false;
    }
    $ok = file_put_contents($temp, $bytes, LOCK_EX) === strlen($bytes) && atomic_move($temp, $file);
    if ($ok && basename(dirname($file)) === 'assets') {
        direct_files()->chmod($file, 0644);
    }
    if (is_file($temp)) {
        wp_delete_file($temp);
    }
    return $ok;
}
function read_record($file, $body = true)
{
    if (!is_file($file) || is_link($file)) {
        return false;
    }
    $bytes = file_get_contents($file, false, null, 0, $body ? 4 * MB_IN_BYTES + 32768 : 32768);
    if (!is_string($bytes)) {
        return false;
    }
    $parts = explode("\n", $bytes, 3);
    if (count($parts) !== 3 || trim($parts[0]) !== '<?php exit; __halt_compiler();') {
        return false;
    }
    $meta = json_decode($parts[1], true);
    if (!is_array($meta) || !isset($meta['expires'], $meta['path'], $meta['type'])) {
        return false;
    }
    if ($body) {
        $meta['body'] = $parts[2];
    }
        return $meta;
}
// Only values which affect eligibility or the rendered response belong in the page key.
function page_options($cfg)
{
    static $keys;
    if (!isset($keys)) {
        $schema = field_schema();
        $keys = [];
        foreach (['delivery','rules','html','css','js','loading'] as $tab) {
            $keys += $schema[$tab];
        }
        $keys['format'] = true;
    }
    return array_intersect_key($cfg, $keys);
}
function xml_response($type)
{
    return (bool)preg_match('/^(?:application|text)\/(?:[a-z0-9.+-]+\+)?xml(?:\s*;|$)/i', $type)
        && stripos($type, 'application/xhtml+xml') !== 0;
}
function xml_generation()
{
    return (string)get_option('edge_relay_xml_generation', 'initial');
}
function cache_request()
{
    $cfg = conf();
    if ($cfg['page'] && $cfg['mobile'] !== 'shared' && !headers_sent()) {
        header('Vary: User-Agent, Sec-CH-UA-Mobile', false);
    }
    $test = cache_test_visit_id();
    $reason = 'off';
    $rule = null;
    if (!$cfg['page'] || !eligible($cfg, $reason, $rule)) {
        if ($test) { cache_test_observe($test, 'bypass', $reason, $rule); }
        return;
    }
    $started = microtime(true);
    $uri = request_value('REQUEST_URI');
    $path = wp_parse_url($uri, PHP_URL_PATH);
    $id = \EdgeRelay\active();
    $mobile = $cfg['mobile'] === 'separate' && wp_is_mobile();
    $epoch = epoch();
    $version = path_version($path);
    $variant = wp_json_encode([$epoch,$version,$uri,is_ssl(),$mobile,determine_locale(),page_options($cfg),$id,\EdgeRelay\enabled(),$id ? \EdgeRelay\profile($id) : [],apply_filters('edge_relay_cache_variant', '')]);
    // Cached HTML includes the output of the installed image and script transformations.
    $variant = EDGE_RELAY_SUITE_VERSION . '|' . $variant;
    $dir = cache_dir() . '/pages';
    if (!safe_dir($dir)) {
        if ($test) { cache_test_observe($test, 'failed', 'directory'); }
        return;
    }
    $file = $dir . '/' . hash('sha256', $variant) . '.php';
    $record = read_record($file);
    $usable = $record && !headers_sent() && is_string($record['type'])
        && (!xml_response($record['type']) || ($record['xml_generation'] ?? '') === xml_generation())
        && can_store($cfg, $record['body'], $reason, $record['type']);
    if ($usable && apply_filters('edge_relay_serve_page_record', $record['expires'] > time(), $record['expires'], basename($file, '.php'), $cfg, $mobile)) {
        foreach (($record['headers'] ?? []) as $saved) {
            if (is_string($saved) && strpos($saved, ':') !== false && !preg_match('/[\r\n]/', $saved)) {
                if (!in_array($saved, headers_list(), true)) {
                    header($saved, stripos($saved, 'Link:') !== 0 && stripos($saved, 'Vary:') !== 0);
                }
            }
        }
        header('Content-Type: ' . $record['type']);
        if ($test) { cache_test_observe($test, 'hit'); }
        header('X-Edge-Relay-Cache: HIT');
        $body = $record['body'];
        $accept = request_value('HTTP_ACCEPT_ENCODING');
        if ($cfg['gzip'] && function_exists('gzencode') && !ini_get('zlib.output_compression') && !ob_get_length()) {
            header('Vary: Accept-Encoding', false);
            if (preg_match('/(?:^|,)\s*gzip(?:\s*;\s*q=(?!0(?:\.0*)?(?:,|$))[0-9.]+)?\s*(?:,|$)/i', $accept)) {
                $compressed = gzencode($body, 5);
                if (is_string($compressed)) {
                    $body = $compressed;
                    header('Content-Encoding: gzip');
                }
            }
        }
        if (request_value('REQUEST_METHOD') !== 'HEAD') {
            echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Public response may contain encoded bytes and must be emitted verbatim.
        }
        exit;
    }
    if (request_value('REQUEST_METHOD') !== 'GET') {
        return;
    }
    if (!headers_sent()) {
        header('X-Edge-Relay-Cache: MISS');
    }
    $partial = false;
    $xml_version = $cfg['xml'] ? xml_generation() : '';
    ob_start(function ($body, $phase) use ($cfg, $file, $path, $mobile, $started, &$partial, $test, $epoch, $version, $xml_version) {
        if (!($phase & PHP_OUTPUT_HANDLER_FINAL) || ($phase & PHP_OUTPUT_HANDLER_CLEAN)) {
            $partial = true;
            return $body;
        }
        $reason = '';
        $type = can_store($cfg, $body, $reason);
        if (!$partial && $type) {
            if ($cfg['mark'] && stripos($type, 'text/html') === 0) {
                $body .= "\n<!-- Edge Relay CDN " . gmdate('c') . ' · ' . number_format(microtime(true) - $started, 3) . ' seconds -->';
            }
            $meta = ['expires' => time() + $cfg['ttl'],'path' => $path,'type' => $type,'mobile' => $mobile,'headers' => replay_headers(),'generation' => page_generation($epoch, $version)];
            if (xml_response($type)) { $meta['xml_generation'] = $xml_version; }
            $stored = write_atomic($file, "<?php exit; __halt_compiler();\n" . wp_json_encode($meta) . "\n" . $body);
            if ($test) { cache_test_observe($test, $stored ? 'stored' : 'failed', $stored ? '' : 'write'); }
        } elseif ($test) {
            if ($reason === 'form' && cache_test_search_form($body)) { $reason = 'search_form'; }
            cache_test_observe($test, 'bypass', $partial ? 'partial' : $reason);
        }
        return $body;
    });
}
function refresh_post($id, $reason = 'update')
{
    $cfg = conf();
    if (!$cfg['page'] && !$cfg['widgets']) {
        return;
    }
    $post = get_post($id);
    if (!$post || wp_is_post_revision($post) || !is_post_type_viewable($post->post_type)) {
        return;
    }
    if ($cfg[$reason] === 'all') {
        clear_all('content change');
    } elseif ($cfg[$reason] === 'related') {
        if ($cfg['page'] && $cfg['xml']) {
            // Advance just the XML generation. No filesystem scan for feed or sitemap URLs.
            update_option('edge_relay_xml_generation', wp_generate_uuid4(), true);
        }
        $urls = [get_permalink($post),home_url('/'),get_author_posts_url($post->post_author),get_post_type_archive_link($post->post_type),(get_option('page_for_posts') ? get_permalink((int)get_option('page_for_posts')) : false)];
        foreach (get_object_taxonomies($post, 'names') as $taxonomy) {
            $terms = get_the_terms($post, $taxonomy);
            foreach (is_array($terms) ? $terms : [] as $term) {
                $urls[] = get_term_link($term);
            }
        }
        foreach ($urls as $url) {
            if (is_string($url) && $url !== '') {
                clear_path($url);
                $archive = wp_parse_url($url, PHP_URL_PATH);
                if (is_string($archive)) {
                    clear_pattern(trailingslashit($archive) . 'page/*');
                }
            }
        }
        foreach (lines($cfg['extra']) as $rule) {
            clear_pattern($rule);
        }
    }
    if ($cfg['page'] && $cfg['one'] && $cfg[$reason] !== 'none' && $post->post_status === 'publish') {
        queue_url(get_permalink($post));
        foreach (get_object_taxonomies($post) as $taxonomy) {
            $terms = get_the_terms($post, $taxonomy);
            foreach (is_array($terms) ? $terms : [] as $term) {
                $url = get_term_link($term);
                if (is_string($url)) { queue_url($url); }
            }
        }
    }
}
add_action('template_redirect', __NAMESPACE__ . '\\cache_request', -100);
add_action('transition_post_status', function ($new, $old, $post) {
    if ($new === 'publish' || $old === 'publish') {
        refresh_post($post->ID, $old === 'publish' ? 'update' : 'publish');
    }
}, 20, 3);
add_action('before_delete_post', function ($id) {
    refresh_post($id);
});
add_action('comment_post', function ($id) {
    if (conf()['comments']) {
        $comment = get_comment($id);
        if ($comment) {
            refresh_post($comment->comment_post_ID);
        }
    }
});
add_action('edit_comment', function ($id) {
    if (conf()['comments']) {
        $c = get_comment($id);
        if ($c) {
            refresh_post($c->comment_post_ID);
        }
    }
});
add_action('transition_comment_status', function ($a, $b, $c) {
    if (conf()['comments']) {
        refresh_post($c->comment_post_ID);
    }
}, 10, 3);
foreach (['woocommerce_product_set_stock','woocommerce_variation_set_stock'] as $edge_relay_stock_hook) {
    add_action($edge_relay_stock_hook, function ($product) {
        if (conf()['commerce']) {
            refresh_post($product->get_parent_id() ?: $product->get_id());
        }
    });
}
if (is_multisite()) {
    foreach (['update_option_home', 'update_option_siteurl'] as $edge_relay_address_event) {
        add_action($edge_relay_address_event, static function () {
            update_option('edge_relay_cache_epoch', wp_generate_uuid4(), false);
        });
    }
}
foreach (['switch_theme','upgrader_process_complete','activated_plugin','deactivated_plugin','elementor/maintenance_mode/mode_changed'] as $edge_relay_event) {
    add_action($edge_relay_event, function () {
        if (conf()['changes']) {
            clear_all('site change');
        }
    });
}
add_shortcode('edge_relay_no_cache', function () {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-bypass signal shared with WordPress caching plugins.
    }
    return '<!-- edge-relay-private -->';
});
