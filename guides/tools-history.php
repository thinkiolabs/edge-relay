<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'cache-history' => [
        __('Page Cache history', 'thinkio-labs-edge-relay-cdn'),
        __('Use the Pro history to see when local copies were cleared and which change caused it. This is helpful when a page that was cached suddenly needs to be built again.', 'thinkio-labs-edge-relay-cdn'),
        __('After publishing a story, look for an entry near the publication time and see whether it covered the article or a wider set of pages.', 'thinkio-labs-edge-relay-cdn'),
        __('Use Cache test on the affected public URL if you want to know what a visitor receives now. History keeps the latest 75 events. Use Previous, Next or a page number to move through 20 events at a time.', 'thinkio-labs-edge-relay-cdn'),
        [__('Time', 'thinkio-labs-edge-relay-cdn'), __('Action', 'thinkio-labs-edge-relay-cdn'), __('Details', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'diagnostics-summary' => [
        __('Diagnostics summary', 'thinkio-labs-edge-relay-cdn'),
        __('Use the time and scope of a history entry to tie a rebuild to a specific edit or cache action.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare the moment an editor updated an article with the listed cache operation.', 'thinkio-labs-edge-relay-cdn'),
        __('Use a fresh delivery test if you also need to know whether the page is cached now.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
