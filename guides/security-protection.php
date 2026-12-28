<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'security-monitoring' => [
        __('Security monitoring', 'thinkio-labs-edge-relay-cdn'),
        __('Recording gives you a history to consult when someone reports trouble signing in. Automatic blocking can use those events to restrict repeated failures. Decide whether you want just a record or a restriction too.', 'thinkio-labs-edge-relay-cdn'),
        __('To start with a record, turn on Record security activity, leave automatic sign-in blocking off and check how your saved IP rules are set to apply.', 'thinkio-labs-edge-relay-cdn'),
        __('New qualifying events appear under Activity. Enabling recording sets manual rules to Follow security monitoring. Turning recording off also switches off automatic sign-in blocking.', 'thinkio-labs-edge-relay-cdn'),
        [__('How protection works', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-monitor' => [
        __('Record security activity', 'thinkio-labs-edge-relay-cdn'),
        __('Keep a local history of events such as failed sign-ins, including the time and connection address. This helps you look up what happened when someone calls for help.', 'thinkio-labs-edge-relay-cdn'),
        __('If a customer reports a sign-in problem at noon, look for that time in Activity. A password they typed is never part of the entry.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the recording and manual-rule status after saving. Enabling recording selects Follow security monitoring. Disabling recording also turns off automatic sign-in blocking.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-monitor', false, '',
    ],
    'field-record_missing' => [
        __('Record missing pages (404)', 'thinkio-labs-edge-relay-cdn'),
        __('Track missing paths separately from failed sign-ins. No query strings are stored. Sensitive or lengthy paths may be hidden.', 'thinkio-labs-edge-relay-cdn'),
        __('Check Missing pages for repeated requests to an old address before deciding whether to add a redirect.', 'thinkio-labs-edge-relay-cdn'),
        __('Switching this off stops new missing page records. Other monitoring and public page limits remain unchanged.', 'thinkio-labs-edge-relay-cdn'),
        [], __('On when monitoring is enabled, unless you switch it off.', 'thinkio-labs-edge-relay-cdn'), 'er-record_missing', false, '',
    ],
    'field-page_limit' => [
        __('Limit rapid public page requests', 'thinkio-labs-edge-relay-cdn'),
        __('Counts signed-out page requests from the same connection that reach WordPress, including pages that return 404. A page served entirely by your CDN or web server is outside this count.', 'thinkio-labs-edge-relay-cdn'),
        __('With recording on, a connection can request 20 pages in 60 seconds. Its 21st request receives a one-minute pause. An office or school may share one allowance.', 'thinkio-labs-edge-relay-cdn'),
        __('Open Security → Activity to see the reason or release a page restriction early. Visitors can try again after one minute.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-page_limit', false, '',
    ],
    'field-retention' => [
        __('Security history retention in days', 'thinkio-labs-edge-relay-cdn'),
        __('Choose how far back you can look in the activity log. Recording must be on to use this control. Free keeps up to seven days and Pro lets you choose 1 to 90 days.', 'thinkio-labs-edge-relay-cdn'),
        __('If you review customer reports every other week, 14 days in Pro gives you a longer window than seven.', 'thinkio-labs-edge-relay-cdn'),
        __('Older entries may be pruned when you shorten the period. Increasing it helps with future records and cannot recover entries already removed.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: 7. Allowed range: 1 to 30. Free uses the displayed default. Pro can customize this value.', 'thinkio-labs-edge-relay-cdn'), 'er-retention', false, '',
    ],
    'sign-in-protection' => [
        __('Sign-in protection', 'thinkio-labs-edge-relay-cdn'),
        __('This watches for several failed sign-ins from the same internet address and can temporarily restrict that connection. The count, counting window and block length do three different jobs.', 'thinkio-labs-edge-relay-cdn'),
        __('With the Free defaults, 12 failures from one address within 15 minutes trigger a 30-minute block. Pro lets you change those limits.', 'thinkio-labs-edge-relay-cdn'),
        __('Read Current access in Activity when helping someone. People in one office may share an address, so one block can affect several people.', 'thinkio-labs-edge-relay-cdn'),
        [__('Time to count failed sign-ins (minutes)', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-autoblock' => [
        __('Temporarily block repeated failed sign-ins', 'thinkio-labs-edge-relay-cdn'),
        __('Enable this to temporarily block requests to WordPress from a connection that repeatedly fails to sign in. It also enables recording and makes manual rules follow monitoring.', 'thinkio-labs-edge-relay-cdn'),
        __('If a legitimate customer gets blocked after several mistakes, find their connection under Activity and check the restriction type.', 'thinkio-labs-edge-relay-cdn'),
        __('The restriction can affect page visits as well as the sign-in form. Release the sign-in block from Activity if you need to let that connection try again early.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-autoblock', false, '',
    ],
    'field-threshold' => [
        __('Failed sign-in limit', 'thinkio-labs-edge-relay-cdn'),
        __('This is the number of failed sign-ins one connection can reach within the counting window before a block starts. Smaller numbers are easier for a real visitor to reach by mistake.', 'thinkio-labs-edge-relay-cdn'),
        __('With 12 attempts allowed as the threshold, the twelfth failure in the window triggers the block. Several people on one office network may contribute to the same count.', 'thinkio-labs-edge-relay-cdn'),
        __('Look at the connection and time in Activity. Pro lets you adjust this number when automatic blocking is on.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: 12. Allowed range: 3 to 100. Free uses the displayed default. Pro can customize this value. Turn on temporary sign-in blocking first.', 'thinkio-labs-edge-relay-cdn'), 'er-threshold', false, '',
    ],
    'field-block_minutes' => [
        __('Temporary block in minutes', 'thinkio-labs-edge-relay-cdn'),
        __('This is how long an automatic block lasts once it starts. Adjust it in Pro if the standard half hour is unsuitable for your site.', 'thinkio-labs-edge-relay-cdn'),
        __('With a 30-minute block starting at 10:10, the automatic restriction is due to end at 10:40. An administrator can release it sooner.', 'thinkio-labs-edge-relay-cdn'),
        __('Use Activity to check current access. A separate manual rule may still apply after this timer ends.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: 30. Allowed range: 1 to 1440. Free uses the displayed default. Pro can customize this value. Turn on temporary sign-in blocking first.', 'thinkio-labs-edge-relay-cdn'), 'er-block_minutes', false, '',
    ],
    'field-pro-window' => [
        __('Time to count failed sign-ins (minutes)', 'thinkio-labs-edge-relay-cdn'),
        __('The counting window starts at the first failed sign-in from an address. Additional failures count toward the limit until that fixed window ends. Pro can set a window of 1 to 1,440 minutes.', 'thinkio-labs-edge-relay-cdn'),
        __('With a 15-minute window starting at 10:00, a failure at 10:16 starts a new count if a block has not already begun.', 'thinkio-labs-edge-relay-cdn'),
        __('Reaching the threshold starts a separate block timer. Look at the block end time when someone asks when they can try again.', 'thinkio-labs-edge-relay-cdn'),
        [__('Failed sign-in window', 'thinkio-labs-edge-relay-cdn')], '', 'er-pro_window', false, '',
    ],
    'security-summary' => [
        __('Security summary', 'thinkio-labs-edge-relay-cdn'),
        __('Read the current settings together with the activity or scan result you are investigating. A saved rule, a past event and an active restriction answer different questions.', 'thinkio-labs-edge-relay-cdn'),
        __('If someone was blocked yesterday, open Activity and read Current access before changing a rule or clearing their history.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the time and the active decision. When reviewing vulnerability alerts, check the scan time and product coverage as well.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
