<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'background-cache-refresh' => [
        __('Background Page Cache refresh', 'thinkio-labs-edge-relay-cdn'),
        __('On a busy page, Pro can prepare a fresh copy near expiry while visitors briefly receive the earlier one. This needs working public page caching and WordPress background tasks.', 'thinkio-labs-edge-relay-cdn'),
        __('Use it on a well-read public news page if rebuilding takes noticeable time. It can serve the previous copy for up to 60 seconds after expiry.', 'thinkio-labs-edge-relay-cdn'),
        __('Watch a recently updated headline. If even a brief delay is undesirable for that page, review its cache rules or turn off background refresh.', 'thinkio-labs-edge-relay-cdn'),
        [__('Turn on', 'thinkio-labs-edge-relay-cdn'), __('Turn off', 'thinkio-labs-edge-relay-cdn'), __('Background Page Cache refresh', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'cache-summary' => [
        __('Page Cache summary', 'thinkio-labs-edge-relay-cdn'),
        __('This summary covers saved public pages only. See Object Cache for Redis status. To find out whether a particular visitor received a copy, test the page address.', 'thinkio-labs-edge-relay-cdn'),
        __('After setting the lifetime to an hour, test a public article and a page with a form. The same lifetime can apply differently to those requests.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the result for each page before increasing the lifetime or changing an exclusion.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
