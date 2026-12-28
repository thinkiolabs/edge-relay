<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

/** Measure the file itself. WordPress attachment metadata may predate recompression. */
function media_measure_file($file) {
    clearstatcache(true, $file);
    if (!is_file($file) || is_link($file)) { return null; }
    $bytes = filesize($file);
    $info = wp_getimagesize($file);
    if ($bytes === false || !$info) { return null; }
    return ['name' => wp_basename($file), 'bytes' => $bytes, 'width' => $info[0], 'height' => $info[1], 'mime' => $info['mime']];
}

/** Scale the primary image for the immediate response. No public recovery URL is created. */
function media_sample_preview($file) {
    $info = media_measure_file($file);
    if (!$info || $info['bytes'] > 16 * MB_IN_BYTES || $info['width'] * $info['height'] > 36000000) { return ''; }
    $editor = wp_get_image_editor($file);
    if (is_wp_error($editor)) { return ''; }
    if (($info['width'] > 360 || $info['height'] > 260) && is_wp_error($editor->resize(360, 260, false))) { return ''; }
    $png = $info['mime'] !== 'image/jpeg';
    $mime = $png ? 'image/png' : 'image/jpeg';
    $path = trailingslashit(get_temp_dir()) . 'er-preview-' . wp_generate_uuid4() . ($png ? '.png' : '.jpg');
    try {
        $result = $editor->save($path, $mime);
        if (is_wp_error($result) || ($result['mime-type'] ?? '') !== $mime || !is_file($path) || filesize($path) > 512 * KB_IN_BYTES) { return ''; }
        $data = file_get_contents($path);
        return $data ? 'data:' . $mime . ';base64,' . base64_encode($data) : '';
    } finally {
        if (is_file($path)) { wp_delete_file($path); }
        // An editor may substitute a different output extension through a WordPress filter.
        if (is_array($result) && isset($result['path']) && dirname($result['path']) === dirname($path)
            && pathinfo($result['path'], PATHINFO_FILENAME) === pathinfo($path, PATHINFO_FILENAME)
            && is_file($result['path'])) { wp_delete_file($result['path']); }
    }
}

function media_photo_snapshot($id, $sources, $records, $format, &$preview) {
    $main = wp_basename((string) get_attached_file($id));
    $labels = [];
    $meta = wp_get_attachment_metadata($id);
    foreach ((array) ($meta['sizes'] ?? []) as $label => $size) {
        if (!empty($size['file'])) { $labels[$size['file']][] = $label; }
    }
    $rows = [];
    foreach ($sources as $key => $file) {
        $name = wp_basename($file);
        $primary = $name === $main;
        $files = ['original' => media_measure_file($file)];
        $view = $file;
        foreach (['webp', 'avif'] as $ext) {
            $side = $records[$key][$ext]['name'] ?? '';
            if (!valid_sidecar($file, $side, $ext)) { continue; }
            $path = dirname($file) . '/' . $side;
            $files[$ext] = media_measure_file($path);
            if ($ext === $format && $files[$ext]) { $view = $path; }
        }
        $rows[$key] = ['name' => $name, 'label' => $primary ? __('Full size', 'thinkio-labs-edge-relay-cdn') : implode(', ', $labels[$name] ?? [__('WordPress size', 'thinkio-labs-edge-relay-cdn')]),
            'primary' => $primary, 'files' => $files];
        if ($primary) { $preview = media_sample_preview($view); }
    }
    return $rows;
}

function media_photo_receipt($id, $before, $after, $notes, $missing, $settings, $status) {
    $rows = [];
    foreach ($before as $key => $row) {
        $rows[] = ['name' => $row['name'], 'label' => $row['label'], 'primary' => $row['primary'],
            'before' => $row['files'], 'after' => $after[$key]['files'] ?? [],
            'outcome' => $notes[$key] ?? __('No file change was needed.', 'thinkio-labs-edge-relay-cdn')];
    }
    foreach (array_keys($missing) as $key) {
        $rows[] = ['name' => wp_basename($key), 'label' => __('Recorded file', 'thinkio-labs-edge-relay-cdn'), 'primary' => false, 'before' => [], 'after' => [],
            'outcome' => __('Missing, moved or outside the processing limits. The recovery record was kept.', 'thinkio-labs-edge-relay-cdn')];
    }
    $known = array_column($rows, 'name');
    $meta = wp_get_attachment_metadata($id);
    $listed = ['Full size' => wp_basename((string) get_attached_file($id))];
    foreach ((array) ($meta['sizes'] ?? []) as $label => $size) {
        if (!empty($size['file'])) { $listed[$label] = wp_basename($size['file']); }
    }
    foreach ($listed as $label => $name) {
        if (!$name || in_array($name, $known, true)) { continue; }
        $rows[] = ['name' => $name, 'label' => $label, 'primary' => $label === 'Full size', 'before' => [], 'after' => [],
            'outcome' => __('Not processed. This listed file is unavailable or outside the local JPEG and PNG limits.', 'thinkio-labs-edge-relay-cdn')];
        $known[] = $name;
    }
    return ['id' => $id, 'name' => get_the_title($id) ?: wp_basename((string) get_attached_file($id)),
        'time' => wp_date(get_option('date_format') . ' ' . get_option('time_format'), $status['time']),
        'issue' => $status['issue'], 'restored' => $status['restored'], 'changed' => $status['changed'], 'errors' => $status['errors'],
        'format' => $settings['format'], 'quality' => (int) $settings['quality'], 'rows' => $rows];
}
