<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function html_line_count($body) {
    return 1 + substr_count($body, "\n") + substr_count($body, "\r") - substr_count($body, "\r\n");
}

function html_test_card($use_saved = false) {
    card_start(__('Test this page','thinkio-labs-edge-relay-cdn'));
    echo '<p>' . esc_html__('Measure what a signed-out visitor receives at the public URL. Compare it with the HTML-only preview from WordPress. Counts are before network compression. Testing leaves your settings as they are.','thinkio-labs-edge-relay-cdn') . '</p>';
    $context = implode('-', [get_current_blog_id(), get_current_user_id(), EDGE_RELAY_SUITE_VERSION, get_option('edge_relay_setup_epoch','')]);
    echo '<div class="er-html-test" data-context="' . esc_attr($context) . '"' . ($use_saved ? ' data-use-saved' : '') . ' data-endpoint="' . esc_url(admin_url('admin-ajax.php')) . '" data-nonce="' . esc_attr(wp_create_nonce('edge_relay_html_test')) . '"><label for="er-test-path">' . esc_html__('Public page path','thinkio-labs-edge-relay-cdn') . '</label> <input id="er-test-path" type="text" value="/" placeholder="/about/"> <button type="button" class="button">' . esc_html__('Test this page','thinkio-labs-edge-relay-cdn') . '</button><div role="status" aria-live="polite"></div></div>';
    wp_enqueue_script('edge-relay-html-test',plugins_url('js/html-test.js',EDGE_RELAY_SUITE_FILE),['wp-i18n'],EDGE_RELAY_SUITE_VERSION,true);
    wp_set_script_translations('edge-relay-html-test', 'thinkio-labs-edge-relay-cdn', dirname(EDGE_RELAY_SUITE_FILE) . '/languages');
    card_end();
}

add_action('wp_ajax_edge_relay_html_test', static function () {
    require_manager();
    check_ajax_referer('edge_relay_html_test');
    $path = isset($_POST['path']) && is_string($_POST['path']) ? trim(sanitize_text_field(wp_unslash($_POST['path']))) : '';
    // Omitted controls use the current settings. Explicit inputs must still pass the allowlists below.
    $saved = conf();
    $mode = isset($_POST['level']) && is_string($_POST['level']) ? sanitize_key(wp_unslash($_POST['level'])) : '';
    $compact = isset($_POST['compact']) && is_string($_POST['compact']) ? sanitize_key(wp_unslash($_POST['compact'])) : '';
    if (!isset($_POST['level'])) { $mode = $saved['minify_html']; }
    if (!isset($_POST['compact'])) { $compact = $saved['compact']; }
    $url = local_page_url($path);
    if (!$url || substr($path,0,1) !== '/' || strpbrk($path,'?#') !== false ||
        !in_array($mode,['off','basic','enhanced','maximum'],true) || !in_array($compact,['off','basic','plus'],true)) {
        wp_send_json_error(__('Enter a public path on this site, such as /about/.','thinkio-labs-edge-relay-cdn'),400);
    }
    $id = wp_generate_uuid4();
    $expires = time()+120;
    $proof = hash_hmac('sha256',implode('|',[$id,$url,$expires,$mode,$compact]), wp_salt('nonce'));
    // Only a capability-checked request can obtain this short-lived, path-bound header.
    $url = add_query_arg(['er_html_test'=>$id,'er_until'=>$expires,'er_level'=>$mode,'er_compact'=>$compact],$url);
    wp_send_json_success(['version'=>EDGE_RELAY_SUITE_VERSION,'savedMode'=>$saved['minify_html'],'selectedMode'=>$mode,'compact'=>$compact,'url'=>$url,'key'=>$proof,'id'=>$id]);
});

add_action('plugins_loaded', static function () {
    if (empty($_SERVER['HTTP_X_EDGE_RELAY_TEST']) || 'GET' !== request_value('REQUEST_METHOD')) { return; }
    $args = [];
    foreach (['er_html_test','er_until','er_level','er_compact'] as $field) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This logged-out, read-only test requires the expiring HMAC header verified below.
        $args[$field] = isset($_GET[$field]) && is_string($_GET[$field]) ? sanitize_key(wp_unslash($_GET[$field])) : '';
        if ($args[$field] === '') { return; }
    }
    $id = $args['er_html_test'];
    $until = absint($args['er_until']);
    $mode = $args['er_level'];
    $compact = $args['er_compact'];
    $path = wp_parse_url(request_value('REQUEST_URI'),PHP_URL_PATH);
    $origin = wp_parse_url(home_url('/'));
    if (!is_string($path) || !$origin || !wp_is_uuid($id) || time()>$until || $until>time()+120) { return; }
    $url = $origin['scheme'].'://'.$origin['host'].(isset($origin['port'])?':'.$origin['port']:'').$path;
    $proof = hash_hmac('sha256',implode('|',[$id,$url,$until,$mode,$compact]),wp_salt('nonce'));
    if (!site_url_ok($url) || !hash_equals($proof,sanitize_text_field(wp_unslash($_SERVER['HTTP_X_EDGE_RELAY_TEST'])))) { return; }
    define('EDGE_RELAY_HTML_TEST',true);
    if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE',true); } // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin interoperability flag, scoped to the signed test request.
    add_filter('edge_relay_bypass','__return_true');
    add_action('template_redirect',static function () use ($mode,$compact,$id) {
        if (is_user_logged_in() || is_feed() || is_preview() || is_404() || is_trackback() || is_robots() || is_favicon() || is_customize_preview()) { return; }
        $cfg = conf();
        nocache_headers();
        header('Cache-Control: private, no-store, max-age=0');
        header('X-Robots-Tag: noindex, nofollow');
        $partial = false;
        ob_start(static function ($body,$phase) use ($cfg,$mode,$compact,$id,&$partial) {
            if (!($phase & PHP_OUTPUT_HANDLER_FINAL) || ($phase & PHP_OUTPUT_HANDLER_CLEAN)) { $partial = true; return $body; }
            $why = '';
            if ($partial) { $why = __('The server streamed the page in multiple parts.', 'thinkio-labs-edge-relay-cdn'); }
            elseif (http_response_code() !== 200 || stripos($body,'</html>') === false || strlen($body)>4*MB_IN_BYTES) { $why = __('A complete HTML page under 4 MiB with HTTP 200 is required.', 'thinkio-labs-edge-relay-cdn'); }
            foreach (headers_list() as $header) {
                if (stripos($header,'Content-Disposition: attachment')===0 || (stripos($header,'Content-Type:')===0 && !preg_match('~^Content-Type:\s*text/html\b~i',$header))) { return $body; }
            }
            $data = ['id'=>$id,'raw'=>strlen($body),'rawLines'=>html_line_count($body)];
            if (!$why) {
                $saved = compact_document($body, $cfg['compact'], $cfg['minify_html'], $why);
                $data['saved'] = strlen($saved);
                $data['savedLines'] = html_line_count($saved);
                unset($saved);
                $selected = compact_document($body, $compact, $mode, $why);
                $data['selected'] = strlen($selected);
                $data['selectedLines'] = html_line_count($selected);
            }
            $data['reason'] = $why;
            return $body . "\n<!--ERHTML:" . base64_encode(wp_json_encode($data)) . '-->';
        });
    },1);
},-5);
