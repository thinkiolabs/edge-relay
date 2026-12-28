<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'network-access-rules' => [
        __('Network access rules', 'thinkio-labs-edge-relay-cdn'),
        __('Pro can apply one rule to a group of addresses. The slash and number at the end describe how wide the group is. Use a range supplied and verified by the person who manages that network.', 'thinkio-labs-edge-relay-cdn'),
        __('For a company network, ask for the exact permitted range. Use the ordinary exact-address list if you mean just one workstation\'s public connection.', 'thinkio-labs-edge-relay-cdn'),
        __('Try one address inside the range and another outside it in the rule tester. A broad restriction can cover many visitors.', 'thinkio-labs-edge-relay-cdn'),
        [__('Allowed networks', 'thinkio-labs-edge-relay-cdn'), __('Blocked networks', 'thinkio-labs-edge-relay-cdn'), __('Save network rules', 'thinkio-labs-edge-relay-cdn'), __('Advanced protection', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'test-a-connection' => [
        __('Test a connection', 'thinkio-labs-edge-relay-cdn'),
        __('Check what the saved access rules would decide for one address. It helps explain why an exception is winning or a saved restriction appears inactive.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter an address from an allowed office network and then one just outside it. Compare the matched rules and enforcement mode.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the decision before changing rules. If an address still has a restriction, check the listed rule and whether it is manual or temporary.', 'thinkio-labs-edge-relay-cdn'),
        [__('Test saved rules', 'thinkio-labs-edge-relay-cdn'), __('IP address', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'security-summary' => [
        __('Security summary', 'thinkio-labs-edge-relay-cdn'),
        __('Check whether network rules are active and which decision wins for the address you are investigating.', 'thinkio-labs-edge-relay-cdn'),
        __('An office address can be inside a blocked network but also have an explicit allow entry.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the tester\'s result for that address and a second address outside the exception.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
