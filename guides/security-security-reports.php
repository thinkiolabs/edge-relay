<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'paths' => [
        __('404 report', 'thinkio-labs-edge-relay-cdn'),
        __('Compare up to 50 of the most requested missing paths across recorded IPs. The shared filter keeps paths requested by more than one distinct IP.', 'thinkio-labs-edge-relay-cdn'),
        __('If an old pricing page keeps appearing, check navigation links and past campaigns for its address.', 'thinkio-labs-edge-relay-cdn'),
        __('The CSV includes path totals and distinct IP counts. Requests without a usable path appear as Other or unavailable. Query strings are omitted.', 'thinkio-labs-edge-relay-cdn'),
        [__('Top recorded 404 paths', 'thinkio-labs-edge-relay-cdn'), __('Export CSV', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'repeated' => [
        __('Repeated sign-ins', 'thinkio-labs-edge-relay-cdn'),
        __('Compare IPs with at least two failed attempts or at least two automatic blocks.', 'thinkio-labs-edge-relay-cdn'),
        __('Use a shorter period to check recent activity. A crawler can claim a browser identity.', 'thinkio-labs-edge-relay-cdn'),
        __('Open Activity to inspect a connection or release a block. Reports never change a rule.', 'thinkio-labs-edge-relay-cdn'),
        [__('Repeated sign-ins', 'thinkio-labs-edge-relay-cdn'), __('Back to activity', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
];
