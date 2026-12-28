<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function minify_script($source, $enhanced = false, $embedded = false)
{
    // An unsupported inline block must fall back to its complete original tag,
    // including any debugging label that was set aside by js_content().
    $fallback = $embedded ? false : $source;
    if (preg_match('/[^\x00-\x7f]/', $source) || ($embedded && strpos($source, '-->') !== false)) {
        return $fallback;
    }
    if (strpos($source, chr(96)) !== false && (!$embedded || strpos($source, '$' . '{') !== false)) {
        return $fallback;
    }
    $out = '';
    $i = 0;
    $n = strlen($source);
    while ($i < $n) {
        $ch = $source[$i++];
        if ($ch === '"' || $ch === "'" || $ch === chr(96)) {
            $start = $i - 1;
            $closed = false;
            while ($i < $n) {
                $v = $source[$i++];
                if ($v === '\\') {
                    if ($i < $n) {
                        $i++;
                    }
                    continue;
                }
                if ($v === $ch) {
                    $closed = true;
                    break;
                }
            }
            if ($embedded && !$closed) {
                return false;
            }
            $out .= substr($source, $start, $i - $start);
            continue;
        }
        if ($enhanced && ($ch === ' ' || $ch === "\t")) {
            $i += strspn($source, " \t", $i);
            $before = substr($out, -1);
            $after = $source[$i] ?? '';
            // Keep JavaScript line terminators for automatic semicolon insertion.
            if ($embedded && ($before === "\n" || $before === "\r" || $after === "\n" || $after === "\r")) {
                continue;
            }
            $punctuation = '(){}[],;';
            if (($before === '' || strpos($punctuation, $before) === false) &&
                ($after === '' || strpos($punctuation, $after) === false)) {
                $out .= ' ';
            }
            continue;
        }
        if ($ch !== '/') {
            $out .= $ch;
            continue;
        }
        if ($i >= $n) {
            return $fallback;
        }
        if ($source[$i] === '/') {
            $i++;
            $i += strcspn($source, "\r\n", $i);
            continue;
        }
        if ($source[$i] !== '*') {
            return $fallback;
        }
        $end = strpos($source, '*/', $i + 1);
        if ($end === false) {
            return $fallback;
        }
        $block = substr($source, $i - 1, $end - $i + 3);
        $i = $end + 2;
        $out .= substr($block, 0, 3) === '/*!' ? $block : (strpbrk($block, "\r\n") !== false ? "\n" : ' ');
    }
    if ($embedded) {
        // Never introduce HTML raw-text delimiters by compacting a script.
        if (preg_match('~</?script\b|<!--|-->~i', $out)) {
            return false;
        }
        return trim($out, " \t\r\n");
    }
    return $out;
}
function inside_element($token, $tag)
{
    $valid = preg_match('~^<(?:script|style)\b(?:[^<>"\']++|"[^"]*"|\'[^\']*\')*>~i', $token, $head);
    if (!$valid) {
        return false;
    }
    $open = strlen($head[0]) - 1;
    $close = strripos($token, '</' . $tag);
    return $open === false || $close === false ? false : [substr($token, 0, $open + 1),substr($token, $open + 1, $close - $open - 1),substr($token, $close)];
}
function inline_asset($token, $cfg)
{
    if (!preg_match('~^<(style|script)\b~i', $token, $m)) {
        return $token;
    }
    $kind = strtolower($m[1]);
    $parts = inside_element($token, $kind);
    if (!$parts) {
        return $token;
    }
    $tag = new \WP_HTML_Tag_Processor($token);
    if (!$tag->next_tag()) {
        return $token;
    }
    $attrs = $tag->get_attribute_names_with_prefix('') ?: [];
    if (array_diff($attrs, ['id','type','media']) || !$parts[1]) {
        return $token;
    }
    if ($kind === 'style' && $cfg['inline_css'] && in_array($tag->get_attribute('type'), [null,'text/css'], true)) {
        if (!preg_match('~@import|@charset~i', $parts[1])) {
            $min = css_content($parts[1], null, $cfg['css_min'] === 'plus' ? 'plus' : 'basic');
            if (is_string($min)) {
                return $parts[0] . trim($min, " \t\r\n\f") . $parts[2];
            }
        }
    }
    if ($kind === 'script' && classic_script_type($tag->get_attribute('type'))) {
        $id = (string)$tag->get_attribute('id');
        if ($id !== '' && matches($id, $cfg['inline_delay']) && !preg_match('/consent|captcha|nonce/i', $id)) {
            $tag->set_attribute('type', 'application/x-edge-relay');
            $tag->set_attribute('data-er-inline', '1');
            return $tag->get_updated_html();
        }
        if ($cfg['inline_js']) {
            $min = js_content($parts[1], 'enhanced', $id);
            if (is_string($min)) {
                return $parts[0] . $min . $parts[2];
            }
        }
    }
    return $token;
}
function merge_fonts($html)
{
    $tag = '<link\b(?:[^<>"\']++|"[^"]*"|\'[^\']*\')*>';
    return preg_replace_callback('~(' . $tag . ')(\s*)(' . $tag . ')~i', function ($match) {
        $tags = [];
        $families = [];
        $common = null;
        foreach ([$match[1],$match[3]] as $text) {
            $p = new \WP_HTML_Tag_Processor($text);
            if (!$p->next_tag() || $p->get_attribute('rel') !== 'stylesheet' || array_diff($p->get_attribute_names_with_prefix('') ?: [], ['rel','href'])) {
                return $match[0];
            }
            $url = wp_parse_url((string)$p->get_attribute('href'));
            if (($url['scheme'] ?? '') !== 'https' || ($url['host'] ?? '') !== 'fonts.googleapis.com' || ($url['path'] ?? '') !== '/css2' || (isset($url['port']) || isset($url['user'])) || empty($url['query'])) {
                return $match[0];
            }
            $options = [];
            $found = false;
            foreach (explode('&', $url['query']) as $arg) {
                if (strpos($arg, 'family=') === 0) {
                    $families[] = $arg;
                    $found = true;
                } elseif (preg_match('/^display=(?:auto|block|swap|fallback|optional)$/D', $arg)) {
                    $options[] = $arg;
                } else {
                    return $match[0];
                }
            }
            if (!$found || ($common !== null && $common !== $options)) {
                return $match[0];
            }$common = $options;
            $tags[] = $p;
        }
        $tags[0]->set_attribute('href', 'https://fonts.googleapis.com/css2?' . implode('&', array_merge(array_unique($families), $common)));
        return $tags[0]->get_updated_html() . $match[2];
    }, $html) ?? $html;
}
function placeholder_style($cfg)
{
    if ($cfg['placeholder'] === 'bundled') {
        return 'url("' . esc_url_raw(plugins_url('pro/images/placeholder.png', EDGE_RELAY_SUITE_FILE)) . '")';
    }
    if ($cfg['placeholder'] === 'skeleton') {
        return 'linear-gradient(100deg,#f4f4f4,#e7e7e7,#f4f4f4)';
    }
    if ($cfg['placeholder'] === 'custom') {
        $url = $cfg['placeholder_url'];
        if (preg_match('~^data:image/(?:png|gif|jpeg|webp);base64,[A-Za-z0-9+/=]+$~D', $url) || (preg_match('#^https?://[a-z0-9.-]+(?::[0-9]+)?/[a-z0-9._~%/+-]+$#iD', str_replace('~', '%7E', $url)))) {
            return 'url("' . $url . '")';
        }
    }
    return '';
}
