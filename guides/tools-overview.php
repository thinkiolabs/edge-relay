<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'site-status' => [
        __('Site status', 'thinkio-labs-edge-relay-cdn'),
        __('Use this screen to see Page Cache storage and delivery settings together. Invalidating the cache tells Edge Relay to begin a fresh generation of local output.', 'thinkio-labs-edge-relay-cdn'),
        __('If you changed which stylesheet is optimized but a page still refers to an older generated file, invalidate local output and visit that public page again.', 'thinkio-labs-edge-relay-cdn'),
        __('Eligible page copies are rebuilt as visitors request them. Previously generated file addresses can remain available for a while so older page copies can still use them.', 'thinkio-labs-edge-relay-cdn'),
        [__('Stored files', 'thinkio-labs-edge-relay-cdn'), __('Count', 'thinkio-labs-edge-relay-cdn'), __('Disk usage', 'thinkio-labs-edge-relay-cdn'), __('Invalidate pages and generated assets', 'thinkio-labs-edge-relay-cdn'), __('Setting', 'thinkio-labs-edge-relay-cdn'), __('Value', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'diagnostics-summary' => [
        __('Diagnostics summary', 'thinkio-labs-edge-relay-cdn'),
        __('Read the versions, sample address and time alongside the result. They help you tell which software produced it and which page or file it describes.', 'thinkio-labs-edge-relay-cdn'),
        __('If you report a stylesheet problem, include the Edge Relay version and the outcome for the specific stylesheet tested.', 'thinkio-labs-edge-relay-cdn'),
        __('Repeat the relevant check after changing the site. An earlier sample may describe the previous settings.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
