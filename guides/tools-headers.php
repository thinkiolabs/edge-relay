<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'check-actual-delivery' => [
        __('Check actual delivery', 'thinkio-labs-edge-relay-cdn'),
        __('Pro asks the server for a public page and sample files found on it. Use it to check whether a photo or stylesheet actually gets compression or a browser cache lifetime.', 'thinkio-labs-edge-relay-cdn'),
        __('Test a page that uses the stylesheet you changed. A status of 200 means the request succeeded. A max-age of 3600 lets the browser reuse it for an hour. gzip or br indicates compression.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the file address beside each result. If the page had no sample of the type you needed, choose a page that includes one.', 'thinkio-labs-edge-relay-cdn'),
        [__('Check this page and its files', 'thinkio-labs-edge-relay-cdn'), __('Public page path', 'thinkio-labs-edge-relay-cdn'), __('Sample', 'thinkio-labs-edge-relay-cdn'), __('HTTP', 'thinkio-labs-edge-relay-cdn'), __('Encoding', 'thinkio-labs-edge-relay-cdn'), __('Browser cache policy', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'diagnostics-summary' => [
        __('Diagnostics summary', 'thinkio-labs-edge-relay-cdn'),
        __('Read the versions, sample address and time alongside the result. They help you tell which software produced it and which page or file it describes.', 'thinkio-labs-edge-relay-cdn'),
        __('If you report a stylesheet problem, include the Edge Relay version and the outcome for the specific stylesheet tested.', 'thinkio-labs-edge-relay-cdn'),
        __('Repeat the relevant check after changing the site. An earlier sample may describe the previous settings.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
