<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function cache_test_reason_text($code) {
    $reasons = [
        'off'=>__('Public page caching is off. Turn it on under Page Cache, save, and test again.', 'thinkio-labs-edge-relay-cdn'),
        'excluded'=>__('This page matches a saved exclusion.', 'thinkio-labs-edge-relay-cdn'),
        'type'=>__('This content type is excluded from page caching.', 'thinkio-labs-edge-relay-cdn'),
        'allowlist'=>__('This address falls outside the paths selected under Only cache these paths.', 'thinkio-labs-edge-relay-cdn'),
        'page_excluded'=>__('This page is marked private for Edge Relay in its editor.', 'thinkio-labs-edge-relay-cdn'),
        'form'=>__('Edge Relay found form markup in the page HTML. It leaves this page dynamic. Try a public page without a form to verify caching.', 'thinkio-labs-edge-relay-cdn'),
        'search_form'=>__('The page HTML contains a search form. Even a search box in a shared header can keep a page dynamic. Try a page without that form.', 'thinkio-labs-edge-relay-cdn'),
        'nonce'=>__('The page HTML contains a nonce marker. Edge Relay skips storing this output so visitors receive a freshly generated page.', 'thinkio-labs-edge-relay-cdn'),
        'csp_nonce'=>__('The response has a nonce in its Content Security Policy. Edge Relay skips storing this output.', 'thinkio-labs-edge-relay-cdn'),
        'cache-control'=>__('The Cache-Control header tells shared caches to skip or revalidate this response. Check the value under response headers.', 'thinkio-labs-edge-relay-cdn'),
        'pragma'=>__('The response includes Pragma: no-cache. Review the page or plugin that sets this header.', 'thinkio-labs-edge-relay-cdn'),
        'set-cookie'=>__('The response sets a cookie. Edge Relay keeps this response dynamic. Cookie values are hidden.', 'thinkio-labs-edge-relay-cdn'),
        'vary'=>__('The Vary header requests a response variant outside the configured page cache rules.', 'thinkio-labs-edge-relay-cdn'),
        'location'=>__('The response supplies a redirect destination. Test the final public page.', 'thinkio-labs-edge-relay-cdn'),
        'content-encoding'=>__('The response already carries a Content-Encoding header when Edge Relay checks it for storage.', 'thinkio-labs-edge-relay-cdn'),
        'content-disposition'=>__('The response includes Content-Disposition, which can indicate a download.', 'thinkio-labs-edge-relay-cdn'),
        'www-authenticate'=>__('The server requested authentication. Test a publicly accessible page.', 'thinkio-labs-edge-relay-cdn'),
        'private_markup'=>__('Edge Relay found private-page markup or a WordPress admin bar in the response.', 'thinkio-labs-edge-relay-cdn'),
        'query'=>__('The URL contains a query parameter outside the public cache rules. Try its public permalink.', 'thinkio-labs-edge-relay-cdn'),
        'commerce'=>__('Cart, checkout, and customer account pages stay dynamic.', 'thinkio-labs-edge-relay-cdn'),
        'cookie'=>__('The request included a cookie excluded by the page cache.', 'thinkio-labs-edge-relay-cdn'),
        'device'=>__('A user-agent exclusion or mobile bypass rule applies to this visit.', 'thinkio-labs-edge-relay-cdn'),
        'host'=>__('The host WordPress received differs from the configured site hostname.', 'thinkio-labs-edge-relay-cdn'),
        'feed'=>__('Caching public feeds is switched off.', 'thinkio-labs-edge-relay-cdn'),
        'filter'=>__('A site integration used the Edge Relay filter to skip this page.', 'thinkio-labs-edge-relay-cdn'),
        'opt_out'=>__('WordPress or a plugin set DONOTCACHEPAGE for this request.', 'thinkio-labs-edge-relay-cdn'),
        'request'=>__('This request is outside the public page cache rules. Check its HTTP status and whether a signed-out visitor can open this page.', 'thinkio-labs-edge-relay-cdn'),
        'http'=>__('The page returned an HTTP status other than 200.', 'thinkio-labs-edge-relay-cdn'),
        'content'=>__('The response is outside the supported page formats or contains incomplete HTML.', 'thinkio-labs-edge-relay-cdn'),
        'size'=>__('The response exceeds the 4 MiB page cache limit.', 'thinkio-labs-edge-relay-cdn'),
        'empty'=>__('The response body was empty.', 'thinkio-labs-edge-relay-cdn'),
        'partial'=>__('Another output operation flushed part of the page before Edge Relay could store a complete copy.', 'thinkio-labs-edge-relay-cdn'),
        'directory'=>__('WordPress could not prepare the page cache directory. Check that your host allows it to write to the Edge Relay cache folder.', 'thinkio-labs-edge-relay-cdn'),
        'write'=>__('Edge Relay could not write the cached copy. Check available disk space and write access to the cache folder.', 'thinkio-labs-edge-relay-cdn'),
        'network'=>__('WordPress could not complete the request. Check that your server can reach its own public URL and that HTTPS and loopback requests work.', 'thinkio-labs-edge-relay-cdn'),
        'redirect'=>__('The redirect did not lead to an allowed public URL on this site. The test stopped before following it.', 'thinkio-labs-edge-relay-cdn'),
        'loop'=>__('The redirect chain repeated or was too long. Enter the final public page URL directly.', 'thinkio-labs-edge-relay-cdn'),
    ];
    return $reasons[$code] ?? '';
}

function cache_test_last_hop($visit) {
    return $visit['hops'] ? end($visit['hops']) : [];
}

function cache_test_verdict($visits) {
    [$first, $second] = $visits;
    $a = cache_test_last_hop($first);
    $b = cache_test_last_hop($second);
    $prior = $a['origin']['state'] ?? '';
    $state = $b['origin']['state'] ?? '';
    if ($second['error']) {
        return ['warning', __('Test could not finish', 'thinkio-labs-edge-relay-cdn'), cache_test_reason_text($second['error'])];
    }
    if (!$first['error'] && $a && $a['target'] !== $b['target']) {
        return ['info', __('Visits ended on different pages', 'thinkio-labs-edge-relay-cdn'), __('The redirects led to different destinations. Enter one final page URL to check whether its cached copy can be reused.', 'thinkio-labs-edge-relay-cdn')];
    }
    if ($b['status'] !== 200) {
        /* translators: %d: HTTP status code. */
        return ['warning', sprintf(__('Page returned HTTP %d', 'thinkio-labs-edge-relay-cdn'), $b['status']), __('Open the address as a signed-out visitor and check the status before testing cache reuse.', 'thinkio-labs-edge-relay-cdn')];
    }
    if (!empty($b['upstream'])) {
        return ['success', __('Served by an upstream cache', 'thinkio-labs-edge-relay-cdn'), $state ? __('The delivery layer reported a hit. See both layers below for this visit.', 'thinkio-labs-edge-relay-cdn') : __('A CDN or server cache reported a hit. Edge Relay’s origin result is unverified for the second visit.', 'thinkio-labs-edge-relay-cdn')];
    }
    if ($state === 'hit') {
        $warm = !$first['error'] && $prior === 'hit';
        $detail = $warm ? __('Edge Relay served an existing cached copy on both visits.', 'thinkio-labs-edge-relay-cdn')
            : (!$first['error'] && $prior === 'stored' ? __('The first visit saved the page. Edge Relay served the cached copy on the second visit.', 'thinkio-labs-edge-relay-cdn') : __('Edge Relay confirmed that it served a cached copy on the second visit.', 'thinkio-labs-edge-relay-cdn'));
        return ['success', $warm ? __('Page was already cached', 'thinkio-labs-edge-relay-cdn') : __('Page cache is working', 'thinkio-labs-edge-relay-cdn'), $detail];
    }
    if ($state === 'bypass' || $state === 'failed') {
        $reason = $b['origin']['reason'];
        $title = $state === 'failed' ? __('Page could not be saved', 'thinkio-labs-edge-relay-cdn') : __('Page kept dynamic', 'thinkio-labs-edge-relay-cdn');
        if (in_array($reason, ['excluded','type','allowlist','page_excluded'], true)) { $title = __('Excluded by your settings', 'thinkio-labs-edge-relay-cdn'); }
        if ($reason === 'off') { $title = __('Page caching is off', 'thinkio-labs-edge-relay-cdn'); }
        return [$state === 'failed' ? 'warning' : 'info', $title, cache_test_reason_text($reason)];
    }
    if ($state === 'stored' || (!$first['error'] && ($a['headers']['x-edge-relay-cache'] ?? '') === 'MISS' && ($b['headers']['x-edge-relay-cache'] ?? '') === 'MISS')) {
        $both = !$first['error'] && ($prior === 'stored' || ($a['headers']['x-edge-relay-cache'] ?? '') === 'MISS');
        return ['warning', $both ? __('Both visits missed', 'thinkio-labs-edge-relay-cdn') : __('Page Cache reuse was not confirmed', 'thinkio-labs-edge-relay-cdn'), $state === 'stored'
            ? __('Edge Relay saved a copy on the second visit. Possible causes of repeated misses include cache clearing between visits or separate cache storage on different servers.', 'thinkio-labs-edge-relay-cdn')
            : __('Both responses carried a MISS header. The tester could not confirm the origin decision. Check whether a proxy is replaying headers or blocking the test marker.', 'thinkio-labs-edge-relay-cdn')];
    }
    return ['info', __('Edge Relay result unverified', 'thinkio-labs-edge-relay-cdn'), __('The public response arrived, but no matching origin decision was received. A host cache or CDN may have answered first, or a proxy may have removed the diagnostic header.', 'thinkio-labs-edge-relay-cdn')];
}

function cache_test_render_visit($label, $visit) {
    echo '<section class="er-cache-visit"><h3>' . esc_html($label) . '</h3>';
    foreach ($visit['hops'] as $i=>$hop) {
        if ($i < count($visit['hops']) - 1) {
            echo '<p>' . esc_html__('Redirect', 'thinkio-labs-edge-relay-cdn') . esc_html__(' · HTTP ', 'thinkio-labs-edge-relay-cdn') . (int)$hop['status'] . ' · <code>' . esc_html($hop['url']) . '</code></p>';
        } else {
            $origin = $hop['origin'];
            $labels = ['hit'=>__('HIT · Served cached copy', 'thinkio-labs-edge-relay-cdn'), 'stored'=>__('MISS · Saved a copy', 'thinkio-labs-edge-relay-cdn'), 'bypass'=>__('Bypassed', 'thinkio-labs-edge-relay-cdn'), 'failed'=>__('Could not save', 'thinkio-labs-edge-relay-cdn')];
            echo '<p><code>' . esc_html($hop['url']) . '</code></p>';
            $rows = [
                [__('HTTP status', 'thinkio-labs-edge-relay-cdn'), (string)$hop['status']],
                [__('Edge Relay origin', 'thinkio-labs-edge-relay-cdn'), $labels[$origin['state'] ?? ''] ?? __('Unverified', 'thinkio-labs-edge-relay-cdn')],
                [__('Edge Relay response header', 'thinkio-labs-edge-relay-cdn'), $hop['headers']['x-edge-relay-cache'] ?? __('Absent', 'thinkio-labs-edge-relay-cdn')],
            ];
            foreach (['cf-cache-status','x-cache','x-proxy-cache','x-litespeed-cache','x-vercel-cache','age'] as $name) {
                if (isset($hop['headers'][$name])) { $rows[] = [$name, $hop['headers'][$name]]; }
            }
            grid([__('Signal', 'thinkio-labs-edge-relay-cdn'), __('Result', 'thinkio-labs-edge-relay-cdn')], $rows);
            if (!empty($origin['reason'])) { echo '<p>' . esc_html(cache_test_reason_text($origin['reason'])) . '</p>'; }
            if (!empty($origin['rule'])) { echo '<p>' . esc_html__('Matching rule', 'thinkio-labs-edge-relay-cdn') . ' <code>' . esc_html($origin['rule']) . '</code></p>'; }
        }
        echo '<details><summary>' . esc_html__('View response headers', 'thinkio-labs-edge-relay-cdn') . '</summary>';
        $rows = [];
        foreach ($hop['headers'] as $name=>$value) { $rows[] = [$name, $value ?? __('Value hidden', 'thinkio-labs-edge-relay-cdn')]; }
        grid([__('Header', 'thinkio-labs-edge-relay-cdn'), __('Value', 'thinkio-labs-edge-relay-cdn')], $rows);
        echo '</details>';
    }
    if ($visit['error']) { echo '<p>' . esc_html(cache_test_reason_text($visit['error'])) . '</p>'; }
    echo '</section>';
}

function cache_test_screen() {
    $id = isset($_GET['report']) && is_string($_GET['report']) ? sanitize_key(wp_unslash($_GET['report'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report for the current administrator.
    $report = wp_is_uuid($id, 4) ? get_transient('er_test_report_' . get_current_user_id() . '_' . $id) : false;
    card_start(__('Test a public page', 'thinkio-labs-edge-relay-cdn'));
    echo '<form class="er-cache-test" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('edge_relay_test_cache');
    echo '<input type="hidden" name="action" value="edge_relay_test_cache"><p>' . esc_html__('Check what a signed-out visitor receives on two consecutive visits. The first visit can warm the page cache.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    $prefill = !empty($report['url']) && strpos($report['url'], '?') === false ? $report['url'] : home_url('/');
    echo '<label for="er-cache-test-url"><strong>' . esc_html__('Page URL or path on this site', 'thinkio-labs-edge-relay-cdn') . '</strong></label><p><input type="text" class="regular-text" id="er-cache-test-url" name="test_url" maxlength="2048" required value="' . esc_attr($prefill) . '" aria-describedby="er-cache-test-example"></p>';
    echo '<p class="er-hint" id="er-cache-test-example">' . esc_html__('Enter a public path such as /about/. This checks pages and feeds. REST API addresses require a separate test.', 'thinkio-labs-edge-relay-cdn') . '</p><p><button type="submit" class="button button-primary">' . esc_html__('Test Page Cache', 'thinkio-labs-edge-relay-cdn') . '</button> <span role="status" class="er-hint" data-er-test-progress hidden>' . esc_html__('Testing two signed-out visits…', 'thinkio-labs-edge-relay-cdn') . '</span></p></form>';
    card_end();
    if (!$id) {
        $last = get_transient('edge_relay_last_cache_test_' . get_current_user_id());
        if (!empty($last[0]) && !empty($last[1])) {
            echo '<p><strong>' . esc_html__('Last test', 'thinkio-labs-edge-relay-cdn') . '</strong> ' . esc_html($last[0] . ' · ' . wp_date('Y-m-d H:i T', $last[1])) . '</p>';
        }
    }
    if (!$id) { return; }
    echo '<div id="er-cache-result">';
    if (!$report) {
        admin_feedback('info', __('Report unavailable', 'thinkio-labs-edge-relay-cdn'), __('Run a new test. Reports are private to the administrator who ran them and expire after five minutes.', 'thinkio-labs-edge-relay-cdn'));
    } elseif (!empty($report['error'])) {
        admin_feedback('warning', __('Enter a public address on this site', 'thinkio-labs-edge-relay-cdn'), __('Use a public page URL or path. Admin screens, private action links, and other websites cannot be tested.', 'thinkio-labs-edge-relay-cdn'));
    } else {
        card_start(__('Page Cache test result', 'thinkio-labs-edge-relay-cdn'));
        [$kind,$title,$message] = cache_test_verdict($report['visits']);
        admin_feedback($kind, $title, $message);
        echo '<p><code>' . esc_html($report['url']) . '</code> · ' . esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), $report['time'])) . '</p>';
        $last = cache_test_last_hop($report['visits'][1]);
        if (in_array($last['origin']['reason'] ?? '', ['excluded','allowlist','type','device','query','off'], true)) {
            $off = $last['origin']['reason'] === 'off';
            echo '<p><a href="' . esc_url(page_url('cache', $off ? 'delivery' : 'rules')) . '">' . ($off ? esc_html__('Open Page Cache settings', 'thinkio-labs-edge-relay-cdn') : esc_html__('Review Page Cache exclusions', 'thinkio-labs-edge-relay-cdn')) . '</a></p>';
        }
        echo '<div class="er-cache-visits">';
        cache_test_render_visit(__('First visit', 'thinkio-labs-edge-relay-cdn'), $report['visits'][0]);
        cache_test_render_visit(__('Second visit', 'thinkio-labs-edge-relay-cdn'), $report['visits'][1]);
        echo '</div>';
        card_end();
    }
    echo '</div>';
}
