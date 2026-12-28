<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

// Store administrator-set deadlines on this site independently of automatic sign-in counters.
function timed_blocks()
{
    return (array) get_option('edge_relay_timed_blocks', []);
}

function timed_block_until($ip)
{
    $blocks = timed_blocks();
    $until = (int) ($blocks[$ip]['until'] ?? 0);
    return $until > time() ? $until : 0;
}

function live_timed_blocks($blocks)
{
    $now = time();
    return array_filter($blocks, static function ($block) use ($now) {
        return isset($block['until'], $block['start']) && $block['until'] > $now;
    });
}

function prune_timed_blocks()
{
    $lock = acquire('settings', 15);
    if (!$lock) { return; }
    try {
        $saved = (array) fresh_option('edge_relay_timed_blocks', []);
        $live = live_timed_blocks($saved);
        if ($live !== $saved) { update_option('edge_relay_timed_blocks', $live, false); }
    } finally {
        release('settings', $lock);
    }
}
add_action('edge_relay_daily', __NAMESPACE__ . '\\prune_timed_blocks');

function block_end_text($until)
{
    /* translators: %s is a date and time in the site's time zone. */
    return sprintf(__('Until %s', 'thinkio-labs-edge-relay-cdn'), wp_date(get_option('date_format') . ' ' . get_option('time_format') . ' T', $until));
}

// Called with the site settings lock held and an already validated connection IP.
function change_timed_block($op, $ip, $cfg)
{
    $blocks = live_timed_blocks((array) fresh_option('edge_relay_timed_blocks', []));
    if ('end_timed' === $op) {
        unset($blocks[$ip]);
        update_option('edge_relay_timed_blocks', $blocks, false);
        return __('Timed block ended. Other rules for this address still apply.', 'thinkio-labs-edge-relay-cdn');
    }
    if ($ip === current_ip() || !ip_rules_enabled($cfg) || '' !== ip_decision($ip, $cfg)) {
        return new \WP_Error('rule', __('Choose an address outside your own connection and existing allow or block rules. Manual IP rules must be active.', 'thinkio-labs-edge-relay-cdn'));
    }
    $hours = ['block_1h' => 1, 'block_24h' => 24];
    if (!isset($hours[$op])) { return new \WP_Error('duration', __('Unknown block duration.', 'thinkio-labs-edge-relay-cdn')); }
    $now = time();
    $until = $now + $hours[$op] * HOUR_IN_SECONDS;
    $blocks[$ip] = ['start' => $now, 'until' => $until];
    update_option('edge_relay_timed_blocks', $blocks, false);
    /* translators: 1: IP address, 2: localized end time. */
    return sprintf(__('Timed block saved for %1$s. %2$s.', 'thinkio-labs-edge-relay-cdn'), $ip, block_end_text($until));
}
