<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'recipient' => [
        __('Custom security alerts', 'thinkio-labs-edge-relay-cdn'),
        __('Choose one inbox for site-wide activity counts. The administrator address is the initial suggestion.', 'thinkio-labs-edge-relay-cdn'),
        __('Start with 12 failed sign-ins within 15 minutes and a one-hour minimum interval.', 'thinkio-labs-edge-relay-cdn'),
        __('Review the status after saving. Counting starts at the next full five-minute interval.', 'thinkio-labs-edge-relay-cdn'),
        [__('Send email alerts', 'thinkio-labs-edge-relay-cdn'), __('Recipient email address', 'thinkio-labs-edge-relay-cdn'), __('Count events over', 'thinkio-labs-edge-relay-cdn'), __('Minimum time between alert emails', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'events' => [
        __('Event thresholds', 'thinkio-labs-edge-relay-cdn'),
        __('Choose failed sign-ins, automatic blocks, missing page requests or public page rate limits. Alerts do not change blocking rules.', 'thinkio-labs-edge-relay-cdn'),
        __('A threshold of 50 missing requests counts recorded 404 hits across all IPs in your selected period.', 'thinkio-labs-edge-relay-cdn'),
        __('Events that are not being recorded stay paused. Repeated alerts are limited by the minimum interval.', 'thinkio-labs-edge-relay-cdn'),
        [__('Alert at', 'thinkio-labs-edge-relay-cdn'), __('Save email alerts', 'thinkio-labs-edge-relay-cdn'), __('Alert timing', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
];
