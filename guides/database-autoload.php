<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'autoload-audit' => [
        __('Autoload audit', 'thinkio-labs-edge-relay-cdn'),
        __('WordPress reads a group of saved settings when it starts a request. This is called autoload. The Pro audit measures how much data is being read and shows the largest entries.', 'thinkio-labs-edge-relay-cdn'),
        __('After adding a plugin, run a scan and compare it with an earlier one. See whether one of the largest new entries belongs to that plugin.', 'thinkio-labs-edge-relay-cdn'),
        __('Use a pattern over several scans to decide what deserves investigation. A large entry alone cannot tell you that it is safe to change.', 'thinkio-labs-edge-relay-cdn'),
        [__('Measure startup data', 'thinkio-labs-edge-relay-cdn'), __('Measure autoloaded options', 'thinkio-labs-edge-relay-cdn'), __('Total autoloaded data', 'thinkio-labs-edge-relay-cdn'), __('Largest options', 'thinkio-labs-edge-relay-cdn'), __('Total size', 'thinkio-labs-edge-relay-cdn'), __('Scan', 'thinkio-labs-edge-relay-cdn'), __('active_plugins', 'thinkio-labs-edge-relay-cdn'), __('Unattributed', 'thinkio-labs-edge-relay-cdn'), __('sample_gallery_settings', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'change-an-options-autoload-behavior' => [
        __('Change an option\'s autoload behavior', 'thinkio-labs-edge-relay-cdn'),
        __('For an eligible plugin setting, you can keep its value and have WordPress fetch it only when requested. First check what uses that value and how often.', 'thinkio-labs-edge-relay-cdn'),
        __('A plugin\'s export screen runs once a month but has a large saved setting. Check the suggested owner before trying this on that one eligible entry.', 'thinkio-labs-edge-relay-cdn'),
        __('Run another scan and open the plugin feature that reads the setting. If needed, use its available Pro rollback point within seven days.', 'thinkio-labs-edge-relay-cdn'),
        [__('Disable autoload', 'thinkio-labs-edge-relay-cdn'), __('Restore previous autoload', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'database-summary' => [
        __('Database summary', 'thinkio-labs-edge-relay-cdn'),
        __('The total measures the saved settings WordPress loads at startup. Compare it with earlier scans before drawing conclusions.', 'thinkio-labs-edge-relay-cdn'),
        __('If an update coincided with a jump, look at the largest entries and their estimated owners.', 'thinkio-labs-edge-relay-cdn'),
        __('Repeat the scan after normal use to see whether the increase persists.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'scan-history-and-estimated-ownership' => [
        __('Scan history and estimated ownership', 'thinkio-labs-edge-relay-cdn'),
        __('Compare measurements over time to see whether startup data is growing. The suggested owner is a clue based on what Edge Relay can identify.', 'thinkio-labs-edge-relay-cdn'),
        __('If the total jumps after installing a plugin, look for a matching large entry. An Unattributed row means the tool could not identify its owner.', 'thinkio-labs-edge-relay-cdn'),
        __('Look for a repeated increase. Leave core entries for routes, roles and scheduled jobs alone when you are unsure what depends on them.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
