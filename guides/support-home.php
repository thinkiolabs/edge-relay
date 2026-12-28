<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'find-a-setting-or-solve-a-problem' => [
        __('Find a setting or solve a problem', 'thinkio-labs-edge-relay-cdn'),
        __('Search for the name beside a switch or describe something you see on the site. Each guide explains what\'s changing, gives an example and points to the matching settings screen.', 'thinkio-labs-edge-relay-cdn'),
        __('Try “mouse movement” to find out when delayed scripts start, or “cache miss” to investigate a page that keeps being rebuilt. Choose a topic to narrow the results.', 'thinkio-labs-edge-relay-cdn'),
        __('Open the matching section and follow its link to the setting. If you still need help with Edge Relay Free, choose Create a topic under Community support.', 'thinkio-labs-edge-relay-cdn'),
        [__('Search support articles', 'thinkio-labs-edge-relay-cdn'), __('Topic', 'thinkio-labs-edge-relay-cdn'), __('Search', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'community-support' => [
        __('Community support', 'thinkio-labs-edge-relay-cdn'),
        __('Search the Edge Relay forum on WordPress.org for similar questions about the free plugin. Sign in to WordPress.org to create a topic.', 'thinkio-labs-edge-relay-cdn'),
        __('If a gallery stopped opening after a speed change, describe the setting you changed, what you expected on the first tap and what happened instead.', 'thinkio-labs-edge-relay-cdn'),
        __('Forum posts are public. Leave out personal details, credentials, IP addresses and private links.', 'thinkio-labs-edge-relay-cdn'),
        [__('Create a topic', 'thinkio-labs-edge-relay-cdn'), __('WordPress.org support forum', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
];
