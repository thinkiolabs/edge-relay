<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

require_once __DIR__ . '/traffic-identity.php';

function parse_ip_rules($input, $label)
{
    $entries = preg_split('/[\s,;]+/u', trim($input), -1, PREG_SPLIT_NO_EMPTY);
    if (count($entries) > 100) {
        /* translators: %s is the settings field label. */
        return new \WP_Error('ip_limit', sprintf(__('Enter up to 100 addresses in %s. Your previous rules are still saved.', 'thinkio-labs-edge-relay-cdn'), $label));
    }
    $rules = [];
    foreach ($entries as $entry) {
        $rule = address($entry);
        if ($rule === '') {
            /* translators: 1: field name, 2: invalid IP entry. */
            return new \WP_Error('ip_syntax', sprintf(__('Invalid entry in %1$s (%2$s). Enter an exact IPv4 or IPv6 address. Your previous rules are still saved.', 'thinkio-labs-edge-relay-cdn'), $label, substr($entry, 0, 80)));
        }
        $rules[] = $rule;
    }
    return implode("\n", array_unique($rules));
}

function ip_rules_enabled($cfg)
{
    return ($cfg['ip_rules'] ?? 'monitor') === 'on' || (($cfg['ip_rules'] ?? 'monitor') === 'monitor' && $cfg['monitor']);
}

function current_ip()
{
    return \EdgeRelay\Identity\client_ip();
}

function ip_decision($ip, $cfg)
{
    $allowed = in_array($ip, lines($cfg['allow']), true);
    $blocked = in_array($ip, lines($cfg['deny']), true);
    return apply_filters('edge_relay_ip_decision', $allowed ? 'allow' : ($blocked ? 'deny' : ''), $ip);
}

