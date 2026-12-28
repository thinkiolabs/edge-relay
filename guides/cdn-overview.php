<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'cdn-delivery' => [
        __('CDN delivery', 'thinkio-labs-edge-relay-cdn'),
        __('A content delivery network (CDN) can serve files such as images and stylesheets from another server. This switch lets Edge Relay put the selected CDN address into the pages WordPress sends to visitors.', 'thinkio-labs-edge-relay-cdn'),
        __('If your shop already has a CDN, save its profile, test a product photo, then activate the profile and check that URL rewriting is on.', 'thinkio-labs-edge-relay-cdn'),
        __('Open that photo from a fresh, signed-out product page. It should be the same picture at the expected address. A Cloudflare site using proxy mode keeps its usual addresses.', 'thinkio-labs-edge-relay-cdn'),
        [__('URL rewriting', 'thinkio-labs-edge-relay-cdn'), __('Dashboard widget', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'choose-a-provider' => [
        __('Choose a provider', 'thinkio-labs-edge-relay-cdn'),
        __('A profile holds the settings for one CDN. You can prepare more than one profile and choose which one the site uses.', 'thinkio-labs-edge-relay-cdn'),
        __('While Bunny.net serves your visitors, save a CloudFront profile and test its hostname. Choose Activate this CDN when you want to switch.', 'thinkio-labs-edge-relay-cdn'),
        __('The active indicator moves to CloudFront. Open a public image to check the switch. You can reactivate the previous profile.', 'thinkio-labs-edge-relay-cdn'),
        [__('Switch CDN', 'thinkio-labs-edge-relay-cdn'), __('Saved provider', 'thinkio-labs-edge-relay-cdn'), __('Activate this CDN', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'custom-provider' => [
        __('Custom CDN provider', 'thinkio-labs-edge-relay-cdn'),
        __('Add a named profile when your CDN is missing from the provider list. You need the delivery address and an existing account with that service.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter the provider\'s name, open its settings, then enter the hostname the provider gave you.', 'thinkio-labs-edge-relay-cdn'),
        __('The new profile can be saved and tested while the current one continues serving visitors. Activate it when its test file opens correctly.', 'thinkio-labs-edge-relay-cdn'),
        [__('Add custom CDN provider', 'thinkio-labs-edge-relay-cdn'), __('Provider name', 'thinkio-labs-edge-relay-cdn'), __('Open existing provider', 'thinkio-labs-edge-relay-cdn')], '', 'er-new-provider', true, '',
    ],
    'configured-cdn-checks' => [
        __('Check configured CDNs', 'thinkio-labs-edge-relay-cdn'),
        __('Use this comparison to see how each saved provider would handle the same sample link. It works even while delivery is paused.', 'thinkio-labs-edge-relay-cdn'),
        __('After setting up two CDNs, run the check and compare the ending of the image address and its hostname in both rows.', 'thinkio-labs-edge-relay-cdn'),
        __('An excluded image keeps its original address. For proof that a remote file actually opens, use Test hostname or open the image itself.', 'thinkio-labs-edge-relay-cdn'),
        [__('Saved profiles', 'thinkio-labs-edge-relay-cdn'), __('Local check result', 'thinkio-labs-edge-relay-cdn'), __('Original URL', 'thinkio-labs-edge-relay-cdn')], '', 'er-configured-checks', true, '',
    ],
];
