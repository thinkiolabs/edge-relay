<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function media_report_path($address, $page, $hosts) {
    $parts = wp_parse_url(\WP_Http::make_absolute_url($address, $page));
    if (!in_array($parts['scheme'] ?? '', ['http','https'], true) || empty($parts['host'])) { return ''; }
    $host = strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    return in_array($host, $hosts, true) ? rawurldecode($parts['path'] ?? '') : '';
}

/** Inspect the representation offered for this attachment in a signed-out page response. */
function media_page_delivery($id, $input) {
    $url = cache_test_url($input);
    if (!$url) { return new \WP_Error('page', __('Enter a public page URL or path on this site.', 'thinkio-labs-edge-relay-cdn')); }
    $response = review_request($url);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200 ||
        stripos((string) wp_remote_retrieve_header($response, 'content-type'), 'text/html') === false) {
        return new \WP_Error('response', __('The page did not return public HTML. Use its final address and check that it opens when signed out.', 'thinkio-labs-edge-relay-cdn'));
    }
    $body = wp_remote_retrieve_body($response);
    if (strlen($body) >= 2 * MB_IN_BYTES) {
        return new \WP_Error('size', __('This page is too large for a complete delivery check.', 'thinkio-labs-edge-relay-cdn'));
    }
    $uploads = wp_parse_url(wp_get_upload_dir()['baseurl']);
    $base = trailingslashit($uploads['path'] ?? '/');
    $hosts = [strtolower($uploads['host']) . (isset($uploads['port']) ? ':' . $uploads['port'] : '')];
    $provider = \EdgeRelay\active();
    if ($provider && \EdgeRelay\enabled()) {
        $profile = \EdgeRelay\profile($provider);
        $hosts[] = strtolower($profile['alias'] ?: $profile['host']);
    }
    $records = get_post_meta($id, '_edge_relay_media', true);
    $originals = [];
    $alternatives = [];
    foreach (media_sources($id) as $relative => $file) {
        $originals[$base . $relative] = true;
        foreach (['webp','avif'] as $format) {
            $name = $records[$relative][$format]['name'] ?? '';
            if (valid_sidecar($file, $name, $format)) {
                $alternatives[preg_replace('~[^/]+$~', '', $base . $relative) . $name] = $format;
            }
        }
    }
    $tags = new \WP_HTML_Tag_Processor($body);
    $offered = [];
    $sources = [];
    $picture = false;
    $found = false;
    while ($tags->next_tag(['tag_closers'=>'visit'])) {
        $tag = $tags->get_tag();
        if ($tag === 'PICTURE') {
            $picture = !$tags->is_tag_closer();
            $sources = [];
        } elseif ($picture && $tag === 'SOURCE') {
            foreach (explode(',', (string) $tags->get_attribute('srcset')) as $candidate) {
                $address = strtok(trim($candidate), " \t\r\n");
                if (!$address) { continue; }
                $path = media_report_path($address, $url, $hosts);
                if (isset($alternatives[$path])) { $sources[$alternatives[$path]] = true; }
            }
        } elseif ($tag === 'IMG') {
            $src = $tags->get_attribute('src');
            if (!is_string($src) || $src === '') { continue; }
            $path = media_report_path($src, $url, $hosts);
            if (isset($originals[$path])) { $found = true; $offered += $sources; }
            if (isset($alternatives[$path])) { $found = true; $offered[$alternatives[$path]] = true; }
        }
    }
    if ($offered) {
        /* translators: %s: image formats offered to a visitor's browser. */
        return sprintf(__('This page offers %s for the selected photo. Each visitor’s browser chooses a supported format.', 'thinkio-labs-edge-relay-cdn'), strtoupper(implode(', ', array_keys($offered))));
    }
    return $found ? __('This page includes the photo but offers only its original format in the HTML. If you just optimized it, clear the page or CDN cache and check again.', 'thinkio-labs-edge-relay-cdn')
        : __('The selected photo could not be identified in this page’s HTML. Check the page address. Some galleries load photos later with JavaScript.', 'thinkio-labs-edge-relay-cdn');
}
