<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'generated-asset-headers' => [
        __('Generated asset headers', 'thinkio-labs-edge-relay-cdn'),
        __('Headers are notes the server sends with a response, such as how long a browser may reuse it. This screen shows server configuration examples and can inspect the public homepage.', 'thinkio-labs-edge-relay-cdn'),
        __('After changing compression, check the homepage for a content encoding. Use Delivery check for a specific stylesheet or photo used on another page.', 'thinkio-labs-edge-relay-cdn'),
        __('A homepage result applies to that response. Your host or CDN can change headers, so verify the file visitors actually receive.', 'thinkio-labs-edge-relay-cdn'),
        [__('Proxy response headers', 'thinkio-labs-edge-relay-cdn'), __('Check homepage headers', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'diagnostics-summary' => [
        __('Diagnostics summary', 'thinkio-labs-edge-relay-cdn'),
        __('Check which URL produced the displayed headers. A server can deliver the homepage and a photo with different instructions.', 'thinkio-labs-edge-relay-cdn'),
        __('If you changed how long browsers keep images, a homepage result alone cannot verify it. Inspect a page that contains an eligible image under Delivery check.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare the policy on the actual image with the one you intended to apply.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
