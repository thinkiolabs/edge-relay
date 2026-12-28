<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'expiration-rules' => [
        __('Expiration rules', 'thinkio-labs-edge-relay-cdn'),
        __('Use a different lifetime for pages that change more often or less often than the rest of the site. Here the interval is in minutes.', 'thinkio-labs-edge-relay-cdn'),
        __('Your homepage changes throughout the day while archived stories rarely change. Give the homepage a shorter interval.', 'thinkio-labs-edge-relay-cdn'),
        __('Test one matching address. Pages outside your rules follow their ordinary cache lifetime.', 'thinkio-labs-edge-relay-cdn'),
        [__('Refresh a page on a schedule', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-expires' => [
        __('Scheduled expiration rules', 'thinkio-labs-edge-relay-cdn'),
        __('Enter one rule per line with minutes first, then a space and the page path. An asterisk covers matching paths. An optional clock time anchors the interval in your site\'s time zone.', 'thinkio-labs-edge-relay-cdn'),
        __('15 / gives the homepage a 15-minute interval. On another line, 1440 /archive/* @03:00 gives matching archive pages a daily boundary at 3 a.m.', 'thinkio-labs-edge-relay-cdn'),
        __('A visit after expiry can rebuild the page. The clock time does not mean the server will visit every matching page at exactly that minute.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-expires', false, '',
    ],
    'cache-summary' => [
        __('Page Cache summary', 'thinkio-labs-edge-relay-cdn'),
        __('This summary covers saved public pages only. See Object Cache for Redis status. To find out whether a particular visitor received a copy, test the page address.', 'thinkio-labs-edge-relay-cdn'),
        __('After setting the lifetime to an hour, test a public article and a page with a form. The same lifetime can apply differently to those requests.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the result for each page before increasing the lifetime or changing an exclusion.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
