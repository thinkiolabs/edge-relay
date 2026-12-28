<?php
namespace EdgeRelay\Objects;
defined('ABSPATH') || exit;

// Only remote reads recorded by the store qualify. Pro already owns its history writer.
function write_hour() {
    global $wp_object_cache;
    if (did_action('edge_relay_configuration_reset') || function_exists('EdgeRelay\\Pro\\Objects\\history')
        || !($wp_object_cache instanceof Store) || !$wp_object_cache->online()) { return; }
    $groups = $wp_object_cache->measurements();
    if (!$groups) { return; }
    $slot = (int) floor(time() / 60);
    $key = $wp_object_cache->telemetry_key() . 'hour:' . (int) floor($slot / 60);
    $redis = $wp_object_cache->connection();
    try {
        $batch = $redis->multi($redis instanceof Client ? 2 : \Redis::PIPELINE);
        foreach (['h','m'] as $index => $type) {
            $count = array_sum(array_column($groups, $index));
            if ($count) { $batch->hIncrBy($key, $type . $slot . $wp_object_cache->counter_tag(), $count); }
        }
        $batch->expire($key, 2 * HOUR_IN_SECONDS);
        $batch->exec();
    } catch (\Throwable $ignored) {
        // Optional statistics must not interfere with serving a page.
    } finally { $redis->clearLastError(); }
}
add_action('shutdown', __NAMESPACE__ . '\\write_hour', PHP_INT_MAX);

// Null means unavailable. An empty array means there is no sample yet.
function last_hour() {
    $store = store();
    if (!$store) { return null; }
    if (function_exists('EdgeRelay\\Pro\\Objects\\live_totals')) {
        return \EdgeRelay\Pro\Objects\live_totals(12);
    }
    if (function_exists('EdgeRelay\\Pro\\Objects\\history')) {
        $slots = \EdgeRelay\Pro\Objects\history(12, 1);
        return $slots ? [array_sum(array_column($slots, 0)), array_sum(array_column($slots, 1))] : null;
    }
    $redis = $store->connection();
    $clear = $store->last_clear();
    if ($clear < 0) { return null; }
    $tag = $store->counter_tag();
    $end = (int) floor(time() / 60);
    $start = $end - 59;
    $totals = [0,0];
    $seen = $clear > 0;
    try {
        for ($hour = (int) floor($start / 60); $hour <= (int) floor($end / 60); ++$hour) {
            $data = $redis->hGetAll($store->telemetry_key() . 'hour:' . $hour);
            if (!is_array($data) || $redis->getLastError()) { return null; }
            foreach ($data as $field => $count) {
                if (!preg_match('/^([hm])([0-9]+)(:[a-f0-9]{24})?$/D', $field, $match)) { continue; }
                // Keep untagged pre-upgrade readings until the first full clear.
                if (isset($match[3]) ? $match[3] !== $tag : $clear) { continue; }
                $seen = true;
                $minute = (int) $match[2];
                if ($minute >= $start && $minute <= $end) {
                    $totals[$match[1] === 'h' ? 0 : 1] += max(0, (int) $count);
                }
            }
        }
    } catch (\Throwable $ignored) { return null; }
    finally { $redis->clearLastError(); }
    return $seen ? $totals : [];
}
