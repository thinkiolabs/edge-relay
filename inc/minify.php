<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

/** Table and document structure only. Inline, body text and custom elements can depend on whitespace. */
function minify_gap($gap, $previous, $next, $in_head = false) {
    if ($gap === '' || strspn($gap, " \t\r\n\f") !== strlen($gap)) { return $gap; }
    static $head = ['head','/head','meta','base','link','title','script','style','noscript','template','comment'];
    if ($in_head && in_array($previous,$head,true) && in_array($next,$head,true)) { return ''; }
    static $pairs = [
        'html'=>['head'], '/head'=>['body'], 'table'=>['thead','tbody','tfoot','tr','colgroup'],
        'thead'=>['tr'], 'tbody'=>['tr'], 'tfoot'=>['tr'], 'tr'=>['th','td'],
        '/td'=>['td','th','/tr'], '/th'=>['td','th','/tr'],
        '/tr'=>['tr','/thead','/tbody','/tfoot','/table'],
        '/thead'=>['tbody','tfoot'], '/tbody'=>['tbody','tfoot','/table'], '/tfoot'=>['/table'],
        'colgroup'=>['col'], 'col'=>['col','/colgroup'], '/colgroup'=>['colgroup','thead','tbody','tr'],
    ];
    return isset($pairs[$previous]) && in_array($next, $pairs[$previous], true) ? '' : $gap;
}

function minify_tag_name($tag) {
    if (strpos($tag,'<!--') === 0) { return 'comment'; }
    return preg_match('~^<(/?[a-z][a-z0-9:-]*)(?=[\x20\t\r\n\f/>])~i', $tag, $m) ? strtolower($m[1]) : '';
}

function ordinary_html_comment($token) {
    // Keep framework anchors, WordPress blocks, conditional comments and service directives.
    if (!preg_match('~^<!--\s*([a-z][a-z0-9 ,.!?\x27()-]*?)\s*-->$~iD', $token, $m)) { return false; }
    return !preg_match('~^(?:ko\b|react|vue|svelte|hydrate|esi\b|wp\b|more\b|nextpage\b|mfunc\b|mclude\b|island\b|ng\b)|google|noindex|edge-relay|wpseo~i', $m[1]);
}

/** Only recognize complete diagnostic banners. Keep directives and custom comments. */
function maximum_diagnostic_comment($tag) {
    if (strpos($tag, 'Yoast SEO plugin') !== false) {
        return preg_match('~\A<!--\s*(?:This site is optimized with the Yoast SEO plugin v[0-9.]+ - https://yoast\.com/product/yoast-seo-wordpress/?|/ Yoast SEO plugin\.)\s*-->\z~', $tag);
    }
    if (strpos($tag, 'Performance optimized by Redis Object Cache.') === false) {
        return false;
    }
    return preg_match('~\A<!--\s*Performance optimized by Redis Object Cache\. Learn more: https://wprediscache\.com/?\s+Retrieved [0-9,]+ objects \([0-9.,]+ (?:B|KB|MB|GB|KiB|MiB|GiB)\) from Redis using (?:Predis|PhpRedis|Relay) \(v[0-9.]+\)\.\s*-->\z~', $tag);
}

/** Restrict quote removal to plain tokens. Keep URLs, inline code and cache markers intact. */
function maximum_attribute_value($key, $value) {
    if (!preg_match('~\A(?:id|class|role|width|height|dir|lang|type|rel|media|tabindex|loading|fetchpriority|decoding|data-[a-z0-9_-]+|aria-[a-z0-9_-]+)\z~i', $key)) {
        return $value;
    }
    $plain = substr($value, 1, -1);
    if (stripos($plain, 'wpadminbar') === 0 || !preg_match('~\A[a-zA-Z0-9_.:#-]+\z~', $plain)) {
        return $value;
    }
    return $plain;
}

function minify_open_tag($tag, $maximum, $allow_unquoted = true) {
    if (!preg_match('~^<[a-z][a-z0-9:-]*~i', $tag, $start)) { return $tag; }
    $offset = strlen($start[0]);
    $result = $start[0];
    $length = strlen($tag);
    $attribute = '~\G[\x20\t\r\n\f]+([a-z_:][a-z0-9_.:-]*)(?:([\x20\t\r\n\f]*=[\x20\t\r\n\f]*)("[^"]*"|\x27[^\x27]*\x27|[^\x20\t\r\n\f"\x27\x60=<>]++))?~i';
    $unquoted = false;
    while ($offset < $length) {
        if (preg_match('~\G[\x20\t\r\n\f]*(/?>)\z~', $tag, $end, 0, $offset)) {
            return $result . ($unquoted && $end[1] === '/>' ? ' ' : '') . $end[1];
        }
        if (!preg_match($attribute, $tag, $parts, 0, $offset)) { return $tag; }
        $offset += strlen($parts[0]);
        $result .= ' ' . $parts[1];
        $unquoted = false;
        if (isset($parts[3])) {
            $value = $parts[3];
            $quoted = $value[0] === '"' || $value[0] === "'";
            // In HTML, a slash touching an unquoted value becomes part of it.
            if ($maximum && $allow_unquoted && $quoted && !preg_match('~\G[\x20\t\r\n\f]*/>\z~', $tag, $end, 0, $offset)) {
                $value = maximum_attribute_value($parts[1], $value);
            }
            $result .= ($maximum ? '=' : $parts[2]) . $value;
            $unquoted = $value[0] !== '"' && $value[0] !== "'";
        }
    }
    return $tag;
}

function html_output_token($tag, $compact, $minify) {
    if ($minify === 'off') { return compact_token($tag, $compact); }
    if (strpos($tag, '<!--') === 0) {
        return ($minify === 'maximum' || $compact === 'plus') && ordinary_html_comment($tag) ? '' : $tag;
    }
    if (in_array($minify, ['enhanced','maximum'], true)) { return minify_open_tag($tag, $minify === 'maximum'); }
    return compact_token($tag, $compact);
}

/** Keep line breaks in text and between inline elements, including Japanese text. */
function maximum_html_gap($gap, $previous, $next, $in_head = false) {
    if ($gap === '') { return ''; }
    // Old Maximum output may already contain encoded line feeds. Decode only
    // this exact reference in ordinary gaps, never in attributes or raw elements.
    if (strpos($gap, "\r") !== false) {
        $gap = str_replace(["\r\n", "\r"], "\n", $gap);
    }
    if (strpos($gap, '&#10;') !== false) {
        $gap = str_replace('&#10;', "\n", $gap);
    }
    $gap = minify_gap($gap, $previous, $next, $in_head);
    if ($gap === '') { return ''; }
    if (strpos($gap, '<') !== false) {
        return preg_match('~^[\x20\t\n\f]*(<!doctype[\x20\t\n\f]+html[\x20\t\n\f]*>)[\x20\t\n\f]*$~iD', $gap, $doctype) ? $doctype[1] : $gap;
    }
    if (strspn($gap, " \t\n\f") === strlen($gap)) {
        if ($previous === '' || $previous === '/html' || ($previous === '/body' && $next === '/html')) { return ''; }
        if (in_array($previous, ['video','source','track'], true) && in_array($next, ['source','track','/video'], true)) {
            return '';
        }
        if (strpos($gap, "\n") === false) { return ' '; }
        static $structural = [
            'html'=>1, 'head'=>1, 'body'=>1, 'main'=>1, 'section'=>1, 'article'=>1, 'aside'=>1,
            'header'=>1, 'footer'=>1, 'nav'=>1, 'div'=>1, 'p'=>1, 'figure'=>1, 'figcaption'=>1,
            'form'=>1, 'fieldset'=>1, 'ul'=>1, 'ol'=>1, 'li'=>1, 'dl'=>1, 'dt'=>1, 'dd'=>1,
            'h1'=>1, 'h2'=>1, 'h3'=>1, 'h4'=>1, 'h5'=>1, 'h6'=>1, 'blockquote'=>1, 'table'=>1,
        ];
        if (isset($structural[ltrim($previous, '/')]) || isset($structural[ltrim($next, '/')])) { return ' '; }
        // One real newline preserves the distinction between inline spaces and
        // line breaks. Replacing it with a space can change CJK word spacing.
        return "\n";
    }
    // Collapse repeated boundary tabs, leaving a separator next to inline text.
    if (substr($gap, 0, 2) === "\t\t") { $gap = "\t" . ltrim($gap, "\t"); }
    if (substr($gap, -2) === "\t\t") { $gap = rtrim($gap, "\t") . "\t"; }
    // Trim indentation against a tag boundary without joining words or
    // changing line breaks and spaces inside a sentence.
    if (strpos($gap, "\n") !== false) {
        return preg_replace('~\A\n[ \t]++|\n[ \t]++\z~', "\n", $gap) ?? $gap;
    }
    return $gap;
}

/** Tighten only the iframe start tag. Quoted srcdoc and fallback text stay verbatim. */
function minify_iframe_opening($token) {
    if (!preg_match('~^<iframe(?=[\s>])(?:[^<>"\x27]++|"[^"]*"|\x27[^\x27]*\x27)*>~i', $token, $m)) {
        return $token;
    }
    if (preg_match('~\s(?:contenteditable|data-er-preserve-whitespace|xml:space)(?=[\s=/>])|white-space\s*:~i', $m[0])) {
        return $token;
    }
    return minify_open_tag($m[0], true, false) . substr($token, strlen($m[0]));
}

/** Use identical boundaries for HTML-only requests and requests that also process assets or media. */
function minify_html_piece($tag, $gap, $raw, $compact, $mode, &$state) {
    $name = minify_tag_name($tag);
    $maximum = $mode === 'maximum';
    if ($maximum && $state['depth']) {
        if (!$raw && $name === $state['keep']) { ++$state['depth']; }
        if ($name === '/' . $state['keep']) { --$state['depth']; }
        $state['previous'] = $name;
        return [$gap, $tag];
    }
    $gap = $maximum
        ? maximum_html_gap($gap, $state['previous'], $name, $state['head'])
        : minify_gap($gap, $state['previous'], $name, $state['head']);
    if ($maximum && $name === 'comment' && maximum_diagnostic_comment($tag)) {
        return [$gap, ''];
    }
    $state['previous'] = $name;
    if ($name === 'head') { $state['head'] = true; }
    elseif ($name === '/head' || $name === 'body') { $state['head'] = false; }

    if ($maximum && !$raw && $name !== '' && $name[0] !== '/' && $name !== 'comment'
        && !in_array($name, ['area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'], true)
        && (strpos($name, '-') !== false || preg_match('~\s(?:contenteditable|data-er-preserve-whitespace|xml:space)(?=[\s=/>])|white-space\s*:~i', $tag))) {
        $state['keep'] = $name;
        $state['depth'] = 1;
    } elseif ($maximum && $raw && $name === 'iframe') {
        $tag = minify_iframe_opening($tag);
    } elseif (!$raw) {
        $tag = html_output_token($tag, $compact, $mode);
    }
    return [$gap, $tag];
}

/** A stray angle bracket can be part of unclosed/unsupported markup. Keep the source intact. */
function uncertain_html_gap($gap) {
    return strpos($gap, '<') !== false && strpos(preg_replace('~<!doctype[\x20\t\r\n\f]+html[\x20\t\r\n\f]*>~i', '', $gap), '<') !== false;
}
