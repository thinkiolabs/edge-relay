<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'ip-access-rules' => [
        __('IP access rules', 'thinkio-labs-edge-relay-cdn'),
        __('An IP address identifies an internet connection. The manual rules let you allow or deny selected connections and choose when to enforce those choices.', 'thinkio-labs-edge-relay-cdn'),
        __('For a temporary pause in manual rules, choose Pause. To enforce them while event recording is off, choose Always apply.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the effective status after saving. Entries can stay listed even while enforcement is paused.', 'thinkio-labs-edge-relay-cdn'),
        [__('When should my IP rules apply?', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-ip_rules' => [
        __('Manual IP rules', 'thinkio-labs-edge-relay-cdn'),
        __('Choose when your saved address rules and administrator-set timed blocks take effect. Follow security monitoring ties them to the recording switch. Always apply keeps them active independently.', 'thinkio-labs-edge-relay-cdn'),
        __('If you keep manual restrictions during a pause in logging, choose Always apply and save.', 'thinkio-labs-edge-relay-cdn'),
        __('Look at the status displayed above the list. Recheck the mode after enabling recording or automatic blocking because those actions select Follow security monitoring.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Always apply my IP rules. Choices: Follow security monitoring / Always apply my IP rules / Pause my IP rules.', 'thinkio-labs-edge-relay-cdn'), 'er-ip_rules', false, '',
    ],
    'field-deny' => [
        __('Blocked IP addresses', 'thinkio-labs-edge-relay-cdn'),
        __('Enter one exact connection address per line to refuse WordPress requests from that address while manual rules are active. Several people can share one connection.', 'thinkio-labs-edge-relay-cdn'),
        __('If you investigated a specific blocked connection and need to keep the restriction, enter its verified address on one line.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the effective rule for that address. An active allow rule takes priority. Remove the deny entry and save when the restriction should end.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-deny', false, '',
    ],
    'field-allow' => [
        __('Allowed IP addresses', 'thinkio-labs-edge-relay-cdn'),
        __('Use this list to make an exception for a trusted connection. Enter one exact IP address per line. An active allow rule takes priority over a block.', 'thinkio-labs-edge-relay-cdn'),
        __('If your office uses a known fixed public address and it falls inside a blocked range, you can enter the office address here.', 'thinkio-labs-edge-relay-cdn'),
        __('Check that the exception matches the current address. Other visitors can still use the site under the normal rules.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-allow', false, '',
    ],
    'security-summary' => [
        __('Security summary', 'thinkio-labs-edge-relay-cdn'),
        __('The status tells you whether WordPress is currently applying your saved manual rules. An address can remain on a list while enforcement is paused.', 'thinkio-labs-edge-relay-cdn'),
        __('If an address in the deny list still reaches the site, check whether rules follow monitoring and whether monitoring is on.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the effective status after saving. In Pro, test the exact address to see which rule takes priority.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
