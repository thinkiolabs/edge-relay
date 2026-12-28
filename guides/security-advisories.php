<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'patchstack-connection' => [
        __('Patchstack connection', 'thinkio-labs-edge-relay-cdn'),
        __('Vulnerability alerts check installed plugin and theme versions against Patchstack\'s records of known security issues. Edge Relay Pro requires a separate paid Patchstack Threat Intelligence API key. Patchstack sells that access separately.', 'thinkio-labs-edge-relay-cdn'),
        __('If you already subscribe to the API, save your key and use Test connection. The test sends a fixed sample. Starting a scan sends the installed product identifiers and versions.', 'thinkio-labs-edge-relay-cdn'),
        __('A successful connection confirms that the sample request worked. Review the scan\'s coverage to see which of your actual products were checked.', 'thinkio-labs-edge-relay-cdn'),
        [__('Threat Intelligence API key', 'thinkio-labs-edge-relay-cdn'), __('Save connection', 'thinkio-labs-edge-relay-cdn'), __('Test connection', 'thinkio-labs-edge-relay-cdn'), __('Remove saved connection', 'thinkio-labs-edge-relay-cdn'), __('Vulnerability alerts', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'scan-controls' => [
        __('Scan controls', 'thinkio-labs-edge-relay-cdn'),
        __('Use a manual scan for a report now, or schedule daily checks in Pro. The scan asks Patchstack about the installed versions. It does not install updates.', 'thinkio-labs-edge-relay-cdn'),
        __('Run a scan after updating an affected plugin. If a connection problem leaves products unchecked, test the connection and retry those products.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the last scan time and the number checked. If email is enabled, new or changed findings may also reach the site administrator.', 'thinkio-labs-edge-relay-cdn'),
        [__('Scan installed versions', 'thinkio-labs-edge-relay-cdn'), __('Retry unchecked products', 'thinkio-labs-edge-relay-cdn'), __('Enable daily checks', 'thinkio-labs-edge-relay-cdn'), __('Disable daily checks', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'advisories-to-review' => [
        __('Advisories to review', 'thinkio-labs-edge-relay-cdn'),
        __('An advisory is a published notice about an affected product and version. Each finding helps you decide whether the installed version needs attention.', 'thinkio-labs-edge-relay-cdn'),
        __('If a finding says a fix is available, compare the affected versions with yours, read the publisher\'s update information, then scan again after updating.', 'thinkio-labs-edge-relay-cdn'),
        __('An unlisted product or unavailable response means coverage is unknown. Read that status alongside any notices and available fixes.', 'thinkio-labs-edge-relay-cdn'),
        [__('Installed software and coverage', 'thinkio-labs-edge-relay-cdn'), __('Product', 'thinkio-labs-edge-relay-cdn'), __('Installed', 'thinkio-labs-edge-relay-cdn'), __('Update offered', 'thinkio-labs-edge-relay-cdn'), __('Feed coverage', 'thinkio-labs-edge-relay-cdn'), __('Type', 'thinkio-labs-edge-relay-cdn'), __('Site status', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'security-summary' => [
        __('Security summary', 'thinkio-labs-edge-relay-cdn'),
        __('Check connection status, scan time and how many installed products received a usable response. Each answers a different question.', 'thinkio-labs-edge-relay-cdn'),
        __('If your key test succeeds but the scan lists an unchecked plugin, review the coverage for that plugin.', 'thinkio-labs-edge-relay-cdn'),
        __('Retry after a connection problem. Only a completed check of that version gives you a result for it.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
