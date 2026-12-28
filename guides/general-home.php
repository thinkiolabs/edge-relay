<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'site-status' => [
        __('Site overview', 'thinkio-labs-edge-relay-cdn'),
        __('Start here to see whether your site is serving public pages from cache, delivering files through a CDN and recording security activity. Each card links to its settings. On a new site, Getting Started also links to Quick Setup and the Page Cache exclusions.', 'thinkio-labs-edge-relay-cdn'),
        __('If visitors receive CDN images but page caching says Off, open Page Cache settings to configure it separately.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the saved status, then use a signed-out page to check the visitor experience. A provider marked Setup needed still needs a usable configuration.', 'thinkio-labs-edge-relay-cdn'),
        [__('Public page caching', 'thinkio-labs-edge-relay-cdn'), __('CDN delivery', 'thinkio-labs-edge-relay-cdn'), __('Security monitoring', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'reset-preferences' => [
        __('Reset preferences', 'thinkio-labs-edge-relay-cdn'),
        __('Turn off Page Cache, performance monitoring, delivery checks, automatic sign-in protection and scheduled work. Keep your CDN, Redis and Patchstack connections, login address, IP rules and individual page exclusions.', 'thinkio-labs-edge-relay-cdn'),
        __('If one gallery broke after a speed change, try turning off that single setting first. Choose Reset preferences when you genuinely want to reset multiple areas.', 'thinkio-labs-edge-relay-cdn'),
        __('Local page and widget copies clear and queued work stops. Recheck caching, monitoring and schedules, and recreate any Quick Setup preset you need.', 'thinkio-labs-edge-relay-cdn'),
        [__('Reset to defaults', 'thinkio-labs-edge-relay-cdn'), __('What changes', 'thinkio-labs-edge-relay-cdn'), __('I want to restore preferences and keep my connections and IP lists.', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'reset-all-edge-relay-settings' => [
        __('Reset all Edge Relay settings', 'thinkio-labs-edge-relay-cdn'),
        __('Stop monitoring and Page Cache for this site, remove its saved CDN and service profiles, IP rules and page exclusions, and restore the standard WordPress sign-in address. Temporary sign-in links stop working. On a single site, this also disconnects Edge Relay Redis.', 'thinkio-labs-edge-relay-cdn'),
        __('Record any login, connection and exclusion details you may need again. On Multisite, a network administrator must confirm on the main site before disconnecting Redis for all sites.', 'thinkio-labs-edge-relay-cdn'),
        __('Verify that monitoring is off. Object Cache can remain active if a host, another plugin or the network manages it. Resetting leaves WordPress content, recovery points, original files, licenses and host-defined settings in place.', 'thinkio-labs-edge-relay-cdn'),
        [__('I want to remove saved connections and IP rules and restore the defaults.', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'quick-setup' => [
        __('Quick Setup', 'thinkio-labs-edge-relay-cdn'),
        __('Basic, Enhanced and Maximum are Pro presets. A new preset starts with Speed only. You can also choose Security only or Speed and security. Preview the changes before you apply them.', 'thinkio-labs-edge-relay-cdn'),
        __('Try Basic for Speed alone. Read the proposed changes and leave out any public widget or script you don\'t recognize.', 'thinkio-labs-edge-relay-cdn'),
        __('Previewing leaves the site as it was. After applying, try a real page and check the last applied preset. Restore previous setup uses the latest available setup restore point.', 'thinkio-labs-edge-relay-cdn'),
        [__('Choose a preset', 'thinkio-labs-edge-relay-cdn'), __('Apply to', 'thinkio-labs-edge-relay-cdn'), __('Compare presets', 'thinkio-labs-edge-relay-cdn'), __('Basic', 'thinkio-labs-edge-relay-cdn'), __('Enhanced', 'thinkio-labs-edge-relay-cdn'), __('Maximum', 'thinkio-labs-edge-relay-cdn'), __('Compare Quick Setup presets', 'thinkio-labs-edge-relay-cdn'), __('Setup', 'thinkio-labs-edge-relay-cdn'), __('Choose a preset', 'thinkio-labs-edge-relay-cdn'), __('Setting', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'choose-public-widgets-stylesheets-and-scripts' => [
        __('Choose public widgets, stylesheets and scripts', 'thinkio-labs-edge-relay-cdn'),
        __('Quick Setup can include specific reusable widgets and local files. Select items you recognize and can test on a public page.', 'thinkio-labs-edge-relay-cdn'),
        __('A footer list of public categories is a candidate for widget caching. Keep an account greeting personal to its visitor. For files, try one stylesheet used on the page you will check.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the footer twice signed out and try it signed in. Check both desktop and mobile layout after applying a file change.', 'thinkio-labs-edge-relay-cdn'),
        [__('Maximum speed options', 'thinkio-labs-edge-relay-cdn'), __('Preview setup', 'thinkio-labs-edge-relay-cdn'), __('Apply this setup', 'thinkio-labs-edge-relay-cdn'), __('Confirm preset', 'thinkio-labs-edge-relay-cdn'), __('Restore previous setup', 'thinkio-labs-edge-relay-cdn'), __('Use asynchronous loading for eligible Google Fonts links', 'thinkio-labs-edge-relay-cdn'), __('Lazy-load eligible background images', 'thinkio-labs-edge-relay-cdn'), __('Public widgets', 'thinkio-labs-edge-relay-cdn'), __('Stylesheets', 'thinkio-labs-edge-relay-cdn'), __('JavaScript', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'read-the-current-preset' => [
        __('Read the current preset', 'thinkio-labs-edge-relay-cdn'),
        __('The preset label records what you applied most recently. Someone may have changed individual settings since then.', 'thinkio-labs-edge-relay-cdn'),
        __('If you applied Basic for Speed and later turned off script minification, review the differences here before applying the preset again.', 'thinkio-labs-edge-relay-cdn'),
        __('Use Preview setup to see the proposed changes. A settings reset clears the saved preset and setup restore point.', 'thinkio-labs-edge-relay-cdn'),
        [__('Undo last preset', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'dashboard-and-background-jobs' => [
        __('Dashboard and background jobs', 'thinkio-labs-edge-relay-cdn'),
        __('A reset can affect jobs that were running quietly, such as preload and media processing. It also returns WordPress Dashboard shortcuts to their starting state.', 'thinkio-labs-edge-relay-cdn'),
        __('If the team uses the Page Cache shortcut, re-enable its Dashboard widget under Page Cache after the reset.', 'thinkio-labs-edge-relay-cdn'),
        __('Review the job screens before starting another run. Recheck scheduled cleanup if you relied on it before resetting.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'read-the-reset-comparison' => [
        __('Read the reset comparison', 'thinkio-labs-edge-relay-cdn'),
        __('Read across the row for each item you need to keep. The comparison covers both reset buttons and what happens to each saved setting.', 'thinkio-labs-edge-relay-cdn'),
        __('Find the rows for CDN profiles and individual page exclusions before choosing. Preferences keeps those items, while the full reset clears their saved values.', 'thinkio-labs-edge-relay-cdn'),
        __('Both choices clear the last Quick Setup restore point. Existing posts, original media and database cleanup recovery points remain available.', 'thinkio-labs-edge-relay-cdn'),
        [__('Connected services', 'thinkio-labs-edge-relay-cdn'), __('Manual IP rules', 'thinkio-labs-edge-relay-cdn'), __('Individual page settings', 'thinkio-labs-edge-relay-cdn'), __('Caching, speed and media', 'thinkio-labs-edge-relay-cdn'), __('Security activity', 'thinkio-labs-edge-relay-cdn'), __('WordPress content and recovery', 'thinkio-labs-edge-relay-cdn')], '', '', false, '',
    ],
];
