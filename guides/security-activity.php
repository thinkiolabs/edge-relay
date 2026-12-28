<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'security-activity' => [
        __('Security activity', 'thinkio-labs-edge-relay-cdn'),
        __('Each row groups activity for one connection. Last Seen puts recent connections first. Select Count to see which had the most recorded events. Each page shows up to 20 connections.', 'thinkio-labs-edge-relay-cdn'),
        __('When someone reports a sign-in error, find their connection and time. Open Event totals and last seen for that address, then read Current access to see whether a restriction still applies.', 'thinkio-labs-edge-relay-cdn'),
        __('Counts and dates follow the selected view. Login security includes failed attempts and sign-in blocks. All security activity covers recorded events only. Missing pages includes available paths. Currently blocked shows active restrictions. A past failure can remain visible after the connection has been released.', 'thinkio-labs-edge-relay-cdn'),
        [__('Last seen', 'thinkio-labs-edge-relay-cdn'), __('Event history', 'thinkio-labs-edge-relay-cdn'), __('Connection IP', 'thinkio-labs-edge-relay-cdn'), __('Count', 'thinkio-labs-edge-relay-cdn'), __('Current access', 'thinkio-labs-edge-relay-cdn'), __('Actions', 'thinkio-labs-edge-relay-cdn'), __('Currently blocked', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'manage-a-temporary-restriction' => [
        __('Manage a temporary restriction', 'thinkio-labs-edge-relay-cdn'),
        __('Match the action to the reason shown for the block. Release sign-in block lifts an automatic lockout. End timed block removes a timed restriction set by an administrator.', 'thinkio-labs-edge-relay-cdn'),
        __('Find the visitor under Currently blocked. If there is no row for their automatic lockout, expand Release a sign-in block by IP and enter the verified address.', 'thinkio-labs-edge-relay-cdn'),
        __('Check Current access afterward. A separate manual deny can still apply. Open IP rules if that is the restriction you intended to change.', 'thinkio-labs-edge-relay-cdn'),
        [__('Release a sign-in block by IP', 'thinkio-labs-edge-relay-cdn'), __('Release sign-in block', 'thinkio-labs-edge-relay-cdn'), __('Block for 1 hour', 'thinkio-labs-edge-relay-cdn'), __('Block for 24 hours', 'thinkio-labs-edge-relay-cdn'), __('Allow', 'thinkio-labs-edge-relay-cdn'), __('Block', 'thinkio-labs-edge-relay-cdn'), __('IP address', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'erase-activity' => [
        __('Erase activity', 'thinkio-labs-edge-relay-cdn'),
        __('Erase activity clears the recorded history. Use the release action on the affected connection if your goal is to help someone sign in again.', 'thinkio-labs-edge-relay-cdn'),
        __('After you finish investigating an incident, check whether you still need its dates and counts before confirming Erase activity below the list.', 'thinkio-labs-edge-relay-cdn'),
        __('The cleared records disappear. Existing access restrictions retain their own rules and timers. New events can appear while recording is enabled.', 'thinkio-labs-edge-relay-cdn'),
        [__('I want to erase all recorded security activity.', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'when-many-visitors-share-one-connection-ip' => [
        __('When many visitors share one connection IP', 'thinkio-labs-edge-relay-cdn'),
        __('An IP identifies a connection rather than a person. An office, mobile network or proxy can make multiple visitors look like one row in Activity.', 'thinkio-labs-edge-relay-cdn'),
        __('If customers in unrelated locations all show the same IP, ask your host which client address WordPress receives through the proxy.', 'thinkio-labs-edge-relay-cdn'),
        __('Check who would be affected before restricting that address. Releasing a shared connection can restore access for more than one visitor.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'security-summary' => [
        __('Security summary', 'thinkio-labs-edge-relay-cdn'),
        __('Read a row\'s most recent event alongside its current access status to decide whether anyone needs help right now.', 'thinkio-labs-edge-relay-cdn'),
        __('A customer can have failed attempts recorded yesterday and still be allowed to sign in today.', 'thinkio-labs-edge-relay-cdn'),
        __('Use the current restriction type to choose an action. Keep the history if you still need the timeline.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
