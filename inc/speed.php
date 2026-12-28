<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function local_asset_roots()
{
    return [
        [content_url('/themes/'), WP_CONTENT_DIR . '/themes'],
        [plugins_url('/'), WP_PLUGIN_DIR],
        [includes_url('/'), ABSPATH . WPINC],
    ];
}

function local_asset($url, $ext, $roots = null)
{
    $ref = wp_parse_url($url);
    if (!$ref || isset($ref['user']) || isset($ref['pass'])) {
        return false;
    }
    $path = $ref['path'] ?? '';
    if (!preg_match('~\.' . preg_quote($ext, '~') . '$~i', $path) || strpos(rawurldecode($path), '..') !== false || strpos($path, '%') !== false || strpos($path, '\\') !== false) {
        return false;
    }
    $roots = $roots ?? local_asset_roots();
    foreach ($roots as [$base,$folder]) {
        $b = wp_parse_url($base);
        if (isset($ref['host']) && (strcasecmp($ref['host'], $b['host']) !== 0 || ($ref['port'] ?? null) !== ($b['port'] ?? null))) {
            continue;
        }
        $prefix = trailingslashit($b['path'] ?? '/');
        if (strpos($path, $prefix) !== 0) {
            continue;
        }
        $root = realpath($folder);
        $file = realpath(trailingslashit($folder) . substr($path, strlen($prefix)));
        if ($root && $file && strpos(wp_normalize_path($file), trailingslashit(wp_normalize_path($root))) === 0 && is_file($file) && filesize($file) <= 524288) {
            return $file;
        }
    }
    return false;
}
/**
 * A null source URL means embedded CSS. Only moved stylesheet files need
 * relative URLs rebased. An embedded rule retains its document base.
 */
function css_content($text, $url, $level)
{
    if (preg_match('~@import\b|@namespace\b|image-set\s*\(|sourceMappingURL|\\\\(?:\r?\n|[0-9a-f])~i', $text)) {
        return false;
    }
    $embedded = $url === null;
    $path = $embedded ? null : wp_parse_url($url, PHP_URL_PATH);
    // Consume quoted runs together so long image data does not exhaust the regex stack.
    $quoted = <<<'REGEX'
"(?:[^"\\]++|\\.)*+"|'(?:[^'\\]++|\\.)*+'
REGEX;
    $bare = $embedded ? '[^()\s"\x27\x5c]++' : '[^()\s]++';
    $token = '~(' . $quoted . '|/\*[\s\S]*?\*/|url\(\s*(?:' . $quoted . '|' . $bare . ')\s*\))~i';
    $chunks = preg_split($token, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($chunks)) {
        return false;
    }
    foreach ($chunks as $i => &$v) {
        if (($i % 2) === 0) {
            // Unmatched strings, comments or unsupported URL syntax must stay untouched.
            if (stripos($v, 'url(') !== false || ($embedded && preg_match('~url\s+\(|["\x27\x5c]|/\*|\*/~i', $v) !== 0)) {
                return false;
            }
            if ($level !== 'off') {
                $v = preg_replace('/[ \t\r\n\f]+/', ' ', $v);
            }
            if ($level === 'plus') {
                $v = preg_replace('/\s*([{};])\s*/', '$1', $v);
            }
        } elseif (stripos($v, 'url(') === 0) {
            if ($embedded) {
                continue;
            }
            $target = trim(trim(substr($v, 4, -1)), " \t\n\r\"'");
            if ($target !== '' && !preg_match('~^(?:[a-z][a-z0-9+.-]*:|/|#)~i', $target)) {
                if (strpbrk($target, "\\\"'()") !== false) {
                    return false;
                }
                $base = preg_replace('~/[^/]*$~', '/', $path);
                $v = 'url("' . $base . $target . '")';
            } elseif (substr($target, 0, 1) === '#') {
                return false;
            }
        } elseif ($level !== 'off' && substr($v, 0, 2) === '/*' && substr($v, 0, 3) !== '/*!') {
            $v = ' ';
        }
    }
    unset($v);
    return implode('', $chunks);
}
function js_content($text, $min, $inline_id = null)
{
    // WordPress appends a standalone debugging label matching the script ID.
    // Do not strip arbitrary source directives, URL-like strings or source maps.
    if ($min && $inline_id !== null && preg_match('~\A[a-z0-9_./-]+-js-(?:before|after|extra|translations)\z~i', $inline_id)) {
        $label = '~[\r\n][ \t]*//# sourceURL=' . preg_quote($inline_id, '~') . '[ \t\r\n]*\z~';
        $text = preg_replace($label, '', $text, 1) ?? $text;
    }
    if (preg_match('~(?:\bimport\s*[.(]|\bexport\s|document\s*\.\s*currentScript|sourceMappingURL|sourceURL|<!--|^\s*#!)~m', $text)) {
        return false;
    }
    if (!$min) {
        return $text;
    }
    return minify_script($text, $min === 'enhanced', $inline_id !== null);
}
function asset_info($html, $cfg, $area)
{
    $tag = new \WP_HTML_Tag_Processor($html);
    if (!$tag->next_tag()) {
        return false;
    }
    $ext = $tag->get_tag() === 'LINK' ? 'css' : ($tag->get_tag() === 'SCRIPT' ? 'js' : '');
    if (!$ext) {
        return false;
    }
    $attr = $ext === 'css' ? 'href' : 'src';
    $src = $tag->get_attribute($attr);
    if (!is_string($src) || $src === '') {
        return false;
    }
    $names = $tag->get_attribute_names_with_prefix('') ?: [];
    $allowed = $ext === 'css' ? ['rel','href','id','media','type'] : ['src','id','type'];
    if (array_diff($names, $allowed)) {
        return false;
    }
    if ($ext === 'css' && (strtolower((string)$tag->get_attribute('rel')) !== 'stylesheet' || !in_array($tag->get_attribute('type'), [null,'text/css'], true))) {
        return false;
    }
    if ($ext === 'js' && (!classic_script_type($tag->get_attribute('type')) || !preg_match('~>\s*</script\s*>$~i', $html))) {
        return false;
    }
    $path = wp_parse_url($src, PHP_URL_PATH);
    if (!$path || matches($path, $cfg[$ext . '_skip']) || !matches($path, $cfg[$ext . '_allow'])) {
        return false;
    }
    if ($ext === 'js' && (matches($path, $cfg['delay']) || matches($path, $cfg['defer']))) {
        return false;
    }
    $bundle = $ext === 'css' ? $cfg['css_bundle'] : ($area === 'head' ? $cfg['js_head'] : $cfg['js_foot']);
    $min = $ext === 'css' ? $cfg['css_min'] !== 'off' : $cfg['js_min'];
    if (!$min && !$bundle) {
        return false;
    }
    $file = local_asset($src, $ext, $cfg['asset_roots'] ?? null);
    if (!$file) {
        return false;
    }
    $bytes = file_get_contents($file);
    if (!is_string($bytes)) {
        return false;
    }
    $content = $ext === 'css' ? css_content($bytes, $src, $cfg['css_min']) : js_content($bytes, $min && !empty($cfg['js_tighter']) ? 'enhanced' : $min);
    if ($content === false) {
        return false;
    }
    // Separate classic scripts with strict directives rather than changing the whole bundle's mode.
    if ($ext === 'js' && preg_match('~[\'"]use strict[\'"]~', $content)) {
        $bundle = false;
    }
    if ($ext === 'css' && stripos($content, '@charset') !== false) {
        $bundle = false;
    }
    return ['ext' => $ext,'html' => $html,'group' => $ext . '|' . (string)$tag->get_attribute('media'),'bundle' => $bundle,'bytes' => $content,'min' => $min];
}
function write_asset_group($items)
{
    $original = implode('', array_column($items, 'html'));
    $first = $items[0];
    if ($first['ext'] === 'font') {
        $output = array_shift($items)['html'];
        foreach ($items as $item) {
            $output = merge_fonts($output . $item['html']);
        }
        if ($first['async']) {
            $parser = new \WP_HTML_Tag_Processor($output);
            while ($parser->next_tag('LINK')) {
                $parser->set_attribute('media', 'print');
                $parser->set_attribute('data-er-font', '1');
            }
            $output = $parser->get_updated_html() . '<noscript>' . $output . '</noscript>';
        }return $output;
    }
    if (count($items) === 1 && !$first['min']) {
        return $original;
    }
    $ext = $first['ext'];
    $bytes = implode($ext === 'js' ? "\n;\n" : "\n", array_column($items, 'bytes'));
    $name = hash('sha256', get_option('edge_relay_asset_epoch', '') . '|' . $bytes) . '.' . $ext;
    $dest = cache_dir() . '/assets/' . $name;
    if (!is_file($dest) && !write_atomic($dest, $bytes)) {
        return $original;
    }
    retain_asset($dest);
    $tag = new \WP_HTML_Tag_Processor($first['html']);
    $tag->next_tag();
    $tag->set_attribute($ext === 'js' ? 'src' : 'href', content_url('/cache/edge-relay/site-' . get_current_blog_id() . '/assets/' . $name));
    return $tag->get_updated_html();
}
/** These elements can contain literal markup, scripts, or whitespace-sensitive text. */
require_once __DIR__ . '/minify.php';
const RAW_MARKUP_ELEMENTS = 'pre|textarea|template|noscript|svg|math|code|style|script|title|iframe|xmp|listing|noembed|noframes|plaintext';

function markup_token_pattern()
{
    $attributes = '(?:[^<>"\']++|"[^"]*"|\'[^\']*\')*';
    return '~(<!--[\s\S]*?(?:-->|\z)|<(' . RAW_MARKUP_ELEMENTS . ')(?=[\s/>])' . $attributes . '>[\s\S]*?</\2\s*>|</?[a-z][a-z0-9:-]*\b' . $attributes . '>)~i';
}

/** Leave the document untouched if a protected section cannot be delimited reliably. */
function ambiguous_markup($token, $parts)
{
    if (0 === strpos($token, '<!--')) {
        return '-->' !== substr($token, -3);
    }
    if (!preg_match('~^<(' . RAW_MARKUP_ELEMENTS . ')(?=[\s/>])~i', $token, $open)) {
        return false;
    }
    if (!isset($parts[2]) || $parts[2][1] < 0) {
        return true;
    }
    return in_array(strtolower($open[1]), ['template', 'pre', 'noscript', 'svg', 'math', 'code'], true)
        && preg_match('~<' . $open[1] . '(?=[\s/>])~i', $token, $nested, 0, strlen($open[0]));
}

function compact_token($token, $level)
{
    if ('plus' === $level && 0 === strpos($token, '<!--') && !preg_match('~^<!--\s*(?:\[|/?wp:|!|#|edge-relay)|google|noindex|more|nextpage|mfunc|mclude~i', $token)) {
        return '';
    }
    if ('off' !== $level && preg_match('~^<[a-z][^>]*\s+>$~isD', $token)) {
        return preg_replace('/\s+>$/D', '>', $token) ?? $token;
    }
    return $token;
}

/** Pure string processing. WordPress filters can open buffers of their own. */
function compact_document($html, $level, $minify = 'off', &$reason = null)
{
    $state = ['head' => false, 'previous' => '', 'keep' => '', 'depth' => 0];
    $pattern = markup_token_pattern();
    $end = 0;
    $out = '';
    while (1 === ($matched = preg_match($pattern, $html, $parts, PREG_OFFSET_CAPTURE, $end))) {
        [$tag,$pos] = $parts[0];
        $between = substr($html, $end, $pos - $end);
        if (ambiguous_markup($tag, $parts) || ($minify !== 'off' && uncertain_html_gap($between))) {
            $reason = __('Unrecognized or incomplete markup. The original HTML was kept.', 'thinkio-labs-edge-relay-cdn');
            return $html;
        }
        $end = $pos + strlen($tag);
        $protected = isset($parts[2]) && $parts[2][1] >= 0;
        if ($minify !== 'off') {
            [$between, $tag] = minify_html_piece($tag, $between, $protected, $level, $minify, $state);
        } elseif (!$protected) {
            $tag = compact_token($tag, $level);
        }
        $out .= $between . $tag;
    }
    $tail = substr($html,$end);
    if (false === $matched || ($minify !== 'off' && uncertain_html_gap($tail))) {
        $reason = __('Could not safely read the full HTML document.', 'thinkio-labs-edge-relay-cdn');
        return $html;
    }
    return $out . ($minify === 'maximum' && !$state['depth'] ? maximum_html_gap($tail, $state['previous'], '') : $tail);
}

function classic_script_type($type)
{
    return $type === null || (is_string($type) && in_array(strtolower(trim($type)), ['', 'text/javascript', 'application/javascript'], true));
}

function markup($html, $cfg, $delivery_path = null, &$outcome = null)
{
    $outcome = 'processed';
    $state = ['head' => false, 'previous' => '', 'keep' => '', 'depth' => 0];
    if (strlen($html) > 4 * MB_IN_BYTES || stripos($html, '</html>') === false) {
        $outcome = strlen($html) > 4 * MB_IN_BYTES ? 'size-limit' : 'incomplete';
        return $html;
    }
    $minify = $cfg['minify_html'] ?? 'off';
    $assets = 'off' !== $cfg['css_min'] || $cfg['css_bundle'] || $cfg['js_min'] || $cfg['js_head'] || $cfg['js_foot'];
    if ($assets && stripos($html, '<base') !== false) {
        // A base URL can resolve an apparently local asset path against a different host.
        $tags = new \WP_HTML_Tag_Processor($html);
        while ($tags->next_tag('base')) {
            if ($tags->get_attribute('href') !== null) {
                $assets = false;
                break;
            }
        }
    }
    $scripts = $cfg['delay'] || $cfg['defer'];
    if (!$assets && !$scripts && !$cfg['lazy'] && !$cfg['videos'] && !$cfg['backgrounds'] && !$cfg['fonts'] && !$cfg['font_merge'] && !$cfg['inline_delay'] && !$cfg['inline_js'] && !$cfg['inline_css']) {
        if ('off' === $cfg['compact'] && 'off' === $minify) { return $html; }
        $reason = '';
        $result = compact_document($html, $cfg['compact'], $minify, $reason);
        if ($reason !== '') { $outcome = 'unrecognized'; }
        return $result;
    }
    if ($scripts && null === $delivery_path) {
        $delivery_path = wp_parse_url(plugins_url('pro/js/delivery.js', EDGE_RELAY_SUITE_FILE), PHP_URL_PATH);
    }
    $pattern = markup_token_pattern();
    $out = '';
    $end = 0;
    $area = 'head';
    $pending = [];
    $gap = '';
    $flush = function () use (&$out, &$pending, &$gap) {
        if ($pending) {
            $out .= write_asset_group($pending);
            $pending = [];
        }$out .= $gap;
        $gap = '';
    };
    while (1 === ($matched = preg_match($pattern, $html, $parts, PREG_OFFSET_CAPTURE, $end))) {
        [$token,$pos] = $parts[0];
        if (ambiguous_markup($token, $parts)) {
            $outcome = 'unrecognized';
            return $html;
        }
        $between = substr($html, $end, $pos - $end);
        $end = $pos + strlen($token);
        $adjacent = $pending && trim($between) === '';
        $protected = isset($parts[2]) && $parts[2][1] >= 0;
        if ($minify !== 'off') {
            if (uncertain_html_gap($between)) { $outcome = 'unrecognized'; return $html; }
            [$between, $token] = minify_html_piece($token, $between, $protected, $cfg['compact'], $minify, $state);
        }
        if ($adjacent) {
            $gap .= $between;
        } else {
            $flush();
            $out .= $between;
        }
        if (stripos($token, '<body') === 0) {
            $area = 'body';
        }
        $info = $assets && (stripos($token, '<link') === 0 || stripos($token, '<script') === 0) ? asset_info($token, $cfg, $area) : false;
        if ($cfg['font_merge'] && stripos($token, '<link') === 0) {
            $font = new \WP_HTML_Tag_Processor($token);
            if ($font->next_tag() && $font->get_attribute('rel') === 'stylesheet' && !array_diff($font->get_attribute_names_with_prefix('') ?: [], ['rel','href']) && strpos((string)$font->get_attribute('href'), 'https://fonts.googleapis.com/css2?') === 0) {
                $info = ['ext' => 'font','html' => $token,'group' => 'font','bundle' => true,'async' => $cfg['fonts']];
            }
        }
        if ($info) {
            if ($pending && (!$info['bundle'] || !$pending[0]['bundle'] || $pending[0]['group'] !== $info['group'] || count($pending) >= 12)) {
                $flush();
            }
            $pending[] = $info;
            continue;
        }
        $flush();
        if (preg_match('~^<(img|iframe|video|link|script|div|span|a)(?=[\s/>])~i', $token, $which)) {
            $el = new \WP_HTML_Tag_Processor($token);
            $el->next_tag();
            $kind = strtolower($which[1]);
            $url = (string)$el->get_attribute($kind === 'link' ? 'href' : 'src');
            $skip = contains_rule($token, $cfg['lazy_skip']) || $el->get_attribute('fetchpriority') === 'high';
            if ($cfg['lazy'] && !$skip && in_array($kind, ['img','iframe'], true) && $el->get_attribute('loading') === null && !($cfg['fullsize'] && $el->has_class('size-full'))) {
                $el->set_attribute('loading', 'lazy');
            }
            if ($cfg['lazy'] && !$skip && $kind === 'img' && !($cfg['fullsize'] && $el->has_class('size-full')) && $el->get_attribute('loading') === 'lazy' && $el->get_attribute('style') === null && $cfg['placeholder'] !== 'off') {
                $style = $cfg['placeholder_style'] ?? placeholder_style($cfg);
                if ($style !== '') {
                    $el->set_attribute('style', 'background-image:' . $style);
                    $el->set_attribute('data-er-placeholder', '1');
                }
            }
            if ($cfg['videos'] && $kind === 'video' && !$skip && $el->get_attribute('autoplay') === null) {
                $el->set_attribute('preload', 'none');
            }
            if ($cfg['backgrounds'] && !$skip && in_array($kind, ['div','span','a'], true)) {
                $style = (string)$el->get_attribute('style');
                if (preg_match('~^\s*background-image\s*:\s*url\(["\x27]?(https?://[^"\'()\s]+|/[^"\'()\s]+)["\x27]?\)\s*;?\s*$~i', $style, $bg)) {
                    $el->set_attribute('data-er-background', $style);
                    $el->remove_attribute('style');
                }
            }
            if ($cfg['fonts'] && $kind === 'link' && $el->get_attribute('rel') === 'stylesheet' && wp_parse_url($url, PHP_URL_HOST) === 'fonts.googleapis.com' && in_array($el->get_attribute('media'), [null,'all'], true)) {
                $el->set_attribute('media', 'print');
                $el->set_attribute('data-er-font', '1');
                $token = $el->get_updated_html() . '<noscript>' . $token . '</noscript>';
            } else {
                if ($scripts && $kind === 'script' && $url && classic_script_type($el->get_attribute('type')) && $el->get_attribute('async') === null && $el->get_attribute('nomodule') === null && $el->get_attribute('integrity') === null && $el->get_attribute('nonce') === null && $el->get_attribute('data-er-runtime') === null) {
                    $path = wp_parse_url($url, PHP_URL_PATH);
                    if (is_string($path) && $path !== $delivery_path && !matches($path, $cfg['js_skip'])) {
                        if (matches($path, $cfg['delay'])) {
                            $el->set_attribute('type', 'application/x-edge-relay');
                            $el->set_attribute('data-er-src', $url);
                            $el->remove_attribute('src');
                        } elseif (matches($path, $cfg['defer'])) {
                            $el->set_attribute('defer', true);
                        }
                    }
                }
                $token = $el->get_updated_html();
            }
        }
        if ($cfg['inline_css'] || $cfg['inline_js'] || $cfg['inline_delay']) {
            $token = inline_asset($token, $cfg);
        }
        $out .= $minify === 'off' ? compact_token($token, $cfg['compact']) : $token;
    }
    $tail = substr($html, $end);
    if (false === $matched || ($minify !== 'off' && uncertain_html_gap($tail))) { $outcome = 'unrecognized'; return $html; }
    $flush();
    return $out . ($minify === 'maximum' && !$state['depth'] ? maximum_html_gap($tail, $state['previous'], '') : $tail);
}
add_action('template_redirect', function () {
    $c = conf();
    if (defined('EDGE_RELAY_HTML_TEST') || is_feed() || is_preview() || is_customize_preview() || is_user_logged_in() || is_admin() || is_robots() || is_trackback() || is_favicon()) {
        return;
    }
    $transform = apply_filters('edge_relay_page_html_transform', null, $c);
    if (!is_callable($transform) && $c['minify_html'] === 'off' && $c['compact'] === 'off' && !$c['lazy'] && !$c['videos'] && !$c['backgrounds'] && !$c['fonts'] && $c['css_min'] === 'off' && !$c['css_bundle'] && !$c['js_min'] && !$c['js_head'] && !$c['js_foot'] && !$c['delay'] && !$c['defer'] && !$c['inline_delay'] && !$c['inline_js'] && !$c['inline_css'] && !$c['font_merge']) {
        return;
    }
    // Resolve the loader URL while other plugins can still render buffered output.
    $delivery_path = $c['delay'] || $c['defer'] ? (string) wp_parse_url(plugins_url('pro/js/delivery.js', EDGE_RELAY_SUITE_FILE), PHP_URL_PATH) : '';
    if ($c['lazy'] && 'off' !== $c['placeholder']) {
        $c['placeholder_style'] = placeholder_style($c);
    }
    if (($c['css_allow'] && ('off' !== $c['css_min'] || $c['css_bundle'])) || ($c['js_allow'] && ($c['js_min'] || $c['js_head'] || $c['js_foot']))) {
        $c['asset_roots'] = local_asset_roots();
    }
    $partial = false;
    ob_start(function ($html, $phase) use ($c, $delivery_path, &$partial, $transform) {
        if (!($phase & PHP_OUTPUT_HANDLER_FINAL) || ($phase & PHP_OUTPUT_HANDLER_CLEAN)) {
            $partial = true;
            return $html;
        }
        if ($partial || http_response_code() >= 400) { return $html; }
        foreach (headers_list() as $h) {
            if (stripos($h,'Content-Type:') === 0 && stripos($h,'application/xhtml+xml') !== false) { $c['minify_html'] = 'off'; }
            if (stripos($h, 'Content-Disposition: attachment') === 0 || (stripos($h, 'Content-Type:') === 0 && !preg_match('~^Content-Type:\s*(?:text/html|application/xhtml\+xml)\b~i', $h))) {
                return $html;
            }
        }
        if (is_callable($transform)) {
            $html = $transform($html);
        }
        $output = markup($html, $c, $delivery_path, $outcome);
        if (!headers_sent() && in_array($c['minify_html'], ['basic','enhanced','maximum'], true)) {
            header('X-Edge-Relay-HTML: ' . $c['minify_html'] . '; ' . $outcome);
        }
        return $output;
    });
}, 1);
add_action('wp_enqueue_scripts', function () {
    $c = conf();
    if (!is_user_logged_in() && ($c['delay'] || $c['inline_delay'] || $c['fonts'] || $c['backgrounds'] || ($c['lazy'] && $c['placeholder'] !== 'off'))) {
        wp_enqueue_script('edge-relay-delivery', plugins_url('pro/js/delivery.js', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION, true);
    }
});
add_action('init', function () {
    if (conf()['emoji']) {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles');
    }
});
function asset_headers($seconds)
{
    $dir = cache_dir() . '/assets';
    return write_atomic($dir . '/.htaccess', "<IfModule mod_headers.c>\n<FilesMatch \"^[a-f0-9]{64}\\.(css|js)$\">\nHeader set Cache-Control \"public, max-age=" . (int)$seconds . "\"\n</FilesMatch>\n</IfModule>\n");
}
