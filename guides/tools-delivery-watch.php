<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'daily-delivery-checks' => [
        __('Daily delivery checks', 'thinkio-labs-edge-relay-cdn'),
        __('Pro can revisit up to five public page paths daily and compare how their sampled files are delivered. Use it when you want to notice a change without manually checking each page.', 'thinkio-labs-edge-relay-cdn'),
        __('Add / and /news/ on separate lines. Enable email if you want the administrator to hear about changes after the first successful check.', 'thinkio-labs-edge-relay-cdn'),
        __('The first result is the baseline. When a server uses Expires for browser caching, the monitor compares how long the browser can keep the file. Review the time of the next completed check and which file changed. The WordPress scheduler must run for daily checks to take place.', 'thinkio-labs-edge-relay-cdn'),
        [__('Delivery monitoring', 'thinkio-labs-edge-relay-cdn'), __('Public page paths', 'thinkio-labs-edge-relay-cdn'), __('Public page paths, one per line', 'thinkio-labs-edge-relay-cdn'), __('Email changes to the site administrator', 'thinkio-labs-edge-relay-cdn'), __('Save daily checks', 'thinkio-labs-edge-relay-cdn'), __('Email the administrator when delivery changes', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'diagnostics-summary' => [
        __('Diagnostics summary', 'thinkio-labs-edge-relay-cdn'),
        __('Read the monitored path and last completed time before interpreting a change or a missing report.', 'thinkio-labs-edge-relay-cdn'),
        __('A new path may have only its first measurement. Wait for another completed check before expecting a change comparison.', 'thinkio-labs-edge-relay-cdn'),
        __('If the time does not advance, check that the path is saved and the site\'s scheduled jobs are running.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
