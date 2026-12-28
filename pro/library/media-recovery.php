<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

/** An empty array is a legacy record left after a successful restore. */
function media_recovery_scope($fresh = false) {
    global $wpdb;
    $key = 'edge_relay_media_recovery_scope';
    $scope = $fresh ? false : get_transient($key);
    if (is_array($scope)) { return $scope; }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The transient caches this report across requests. A bounded aggregate also supplies the upload cutoff for the recovery worker.
    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT COUNT(*) AS amount, MAX(p.ID) AS ceiling FROM %i p WHERE p.post_type = 'attachment' AND EXISTS (
            SELECT 1 FROM %i m WHERE m.post_id = p.ID AND m.meta_key = %s AND m.meta_value NOT IN ('', %s))",
        $wpdb->posts, $wpdb->postmeta, '_edge_relay_media', maybe_serialize([])
    ));
    if (!$row) { return null; }
    $scope = ['total' => (int) $row->amount, 'ceiling' => (int) $row->ceiling];
    set_transient($key, $scope, 300);
    return $scope;
}

function media_recovery_batch_ids($after, $ceiling) {
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Recovery records disappear as work finishes. Read one live two-attachment cursor page.
    return $wpdb->get_col($wpdb->prepare(
        "SELECT p.ID FROM %i p WHERE p.post_type = 'attachment' AND p.ID > %d AND p.ID <= %d AND EXISTS (
            SELECT 1 FROM %i m WHERE m.post_id = p.ID AND m.meta_key = %s AND m.meta_value NOT IN ('', %s)) ORDER BY p.ID LIMIT 2",
        $wpdb->posts, $after, $ceiling, $wpdb->postmeta, '_edge_relay_media', maybe_serialize([])
    ));
}

function media_backup_bytes($backup, $hash) {
    if (!$hash || !is_file($backup) || is_link($backup)) { return false; }
    $copy = file_get_contents($backup, false, null, 0, 16 * MB_IN_BYTES + 64);
    $prefix = "<?php exit; __halt_compiler();\n";
    if (!is_string($copy) || strpos($copy, $prefix) !== 0) { return false; }
    $bytes = substr($copy, strlen($prefix));
    return hash_equals($hash, hash('sha256', $bytes)) ? $bytes : false;
}

/** Retry safely if the previous run restored the image but did not finish cleaning its alternatives. */
function media_restore_file($file, $backup, $record) {
    if (!is_array($record)) { return __('The saved recovery record is incomplete.', 'thinkio-labs-edge-relay-cdn'); }
    if (isset($record['original'])) {
        $original = $record['original'];
        $expected = $original['backup_hash'] ?? '';
        $current = hash_file('sha256', $file);
        if (!$expected || !$current) { return __('The original file could not be verified.', 'thinkio-labs-edge-relay-cdn'); }
        if (!hash_equals($expected, $current)) {
            if (!hash_equals($original['hash'] ?? '', $current)) { return __('This file was edited after optimization. Your newer version was kept.', 'thinkio-labs-edge-relay-cdn'); }
            $bytes = media_backup_bytes($backup, $expected);
            if ($bytes === false) { return __('The original backup is missing or failed verification. The current file was kept.', 'thinkio-labs-edge-relay-cdn'); }
            if (!replace_image($file, $bytes)) { return __('WordPress could not write the restored file. Check file permissions and retry.', 'thinkio-labs-edge-relay-cdn'); }
        }
    }
    foreach (['webp', 'avif'] as $format) {
        if (!isset($record[$format])) { continue; }
        $name = $record[$format]['name'] ?? '';
        if (!valid_sidecar($file, $name, $format)) { return __('The generated filename could not be verified.', 'thinkio-labs-edge-relay-cdn'); }
        $side = dirname($file) . '/' . $name;
        if (is_link($side)) { return __('A generated file was replaced by a link and was kept.', 'thinkio-labs-edge-relay-cdn'); }
        if (!file_exists($side)) { continue; }
        $hash = is_file($side) ? hash_file('sha256', $side) : false;
        if (!$hash || $name !== basename($file) . '.er-' . substr($hash, 0, 16) . '.' . $format) {
            return __('A generated image was changed outside Edge Relay and was kept.', 'thinkio-labs-edge-relay-cdn');
        }
        wp_delete_file($side);
        clearstatcache(true, $side);
        if (file_exists($side)) { return __('A generated file could not be removed. Check file permissions and retry.', 'thinkio-labs-edge-relay-cdn'); }
    }
    return '';
}

