<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;
return [
    'test-page-cache' => [
        __('Test a public page', 'thinkio-labs-edge-relay-cdn'),
        __('Edge Relay visits the same local public URL twice as a signed-out visitor. The second visit helps show whether the first one left a reusable copy.', 'thinkio-labs-edge-relay-cdn'),
        __('Try an ordinary published article, then a booking page. Compare the two requests for each URL and expand the response headers if you need the details.', 'thinkio-labs-edge-relay-cdn'),
        __('A confirmed HIT means a saved page was served. For repeated misses, read the reported reason and check the page\'s rules, forms and cookies. If an upstream service answered, the test may be unable to verify what happened at WordPress.', 'thinkio-labs-edge-relay-cdn'),
        [__('Test Page Cache', 'thinkio-labs-edge-relay-cdn'), __('View response headers', 'thinkio-labs-edge-relay-cdn')],
        '', 'er-cache-test-url', true, '',
    ],
];
