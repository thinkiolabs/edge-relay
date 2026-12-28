<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

require_once __DIR__ . '/media-recovery.php';
require_once __DIR__ . '/media-report.php';

function media_sources($id)
{
    if (get_post_type($id) !== 'attachment' || !in_array(get_post_mime_type($id), ['image/jpeg','image/png'], true)) {
        return [];
    }
    $uploads = wp_get_upload_dir();
    $base = realpath($uploads['basedir']);
    $main = get_attached_file($id);
    $main = $main ? realpath($main) : false;
    if (!$base || !$main || strpos(wp_normalize_path($main), trailingslashit(wp_normalize_path($base))) !== 0) {
        return [];
    }
    $data = wp_get_attachment_metadata($id);
    $files = [$main];
    foreach ((array)($data['sizes'] ?? []) as $s) {
        if (!empty($s['file']) && basename($s['file']) === $s['file']) {
            $files[] = dirname($main) . '/' . $s['file'];
        }
    }
    $result = [];
    foreach (array_unique($files) as $file) {
        $resolved = realpath($file);
        if (
            !$resolved || is_link($file) || strpos(wp_normalize_path($resolved), trailingslashit(wp_normalize_path($base))) !== 0 ||
            !preg_match('/\.(?:jpe?g|png)$/i', $resolved) || !is_file($resolved) || filesize($resolved) > 16 * MB_IN_BYTES
        ) {
            continue;
        }
        $result[substr(wp_normalize_path($resolved), strlen(wp_normalize_path($base)) + 1)] = $resolved;
    }
    return $result;
}
function backup_path($id, $rel)
{
    return WP_CONTENT_DIR . '/edge-relay-originals/site-' . get_current_blog_id() . '/' . hash('sha256', $id . '|' . $rel) . '.php';
}
// Return a smaller temporary image, or a reason for keeping the current file.
function media_smaller_candidate($file, $mime, $extension, $quality)
{
    if (!wp_image_editor_supports(['mime_type' => $mime])) {
        return new \WP_Error('codec', __('The local image editor does not support this format.', 'thinkio-labs-edge-relay-cdn'));
    }
    $dims = wp_getimagesize($file);
    if (!$dims || $dims[0] * $dims[1] > 36000000) {
        return new \WP_Error('dimensions', __('Could not read the dimensions or the image exceeds 36 million pixels.', 'thinkio-labs-edge-relay-cdn'));
    }
    $editor = wp_get_image_editor($file);
    if (is_wp_error($editor) || is_wp_error($editor->set_quality($quality))) {
        return new \WP_Error('editor', __('The image editor could not open this file or set its quality.', 'thinkio-labs-edge-relay-cdn'));
    }
    $temp = dirname($file) . '/.edge-relay-' . wp_generate_uuid4() . '.' . $extension;
    $dest = $editor->save($temp, $mime);
    if (is_wp_error($dest) || !isset($dest['path']) || wp_normalize_path($dest['path']) !== wp_normalize_path($temp) || !is_file($temp)) {
        if (is_file($temp)) { wp_delete_file($temp); }
        return new \WP_Error('write', __('The image editor could not write the requested output.', 'thinkio-labs-edge-relay-cdn'));
    }
    direct_files()->chmod($temp, 0644);
    $before = filesize($file);
    $after = filesize($temp);
    if (!$after || $after >= $before) {
        wp_delete_file($temp);
        return $after ? new \WP_Error('no_saving', __('The new version was no smaller. The existing file was kept.', 'thinkio-labs-edge-relay-cdn'))
            : new \WP_Error('empty', __('The editor produced an empty file. The existing file was kept.', 'thinkio-labs-edge-relay-cdn'));
    }
    return ['path' => $temp, 'saved' => $before - $after];
}

function media_delivery_format()
{
    // Existing copies continue to be served using the last selected delivery format.
    $settings = get_option('edge_relay_suite', []);
    $format = $settings['format'] ?? 'original';
    return in_array($format, ['webp', 'avif'], true) ? $format : 'original';
}
function media_process($id, $restore = false, &$previews = null, $expected_settings = null, $batch = null)
{
    $id = absint($id);
    $lock = acquire('media_' . $id, 600);
    if (!$lock) {
        return new \WP_Error('busy', __('This attachment is being processed.', 'thinkio-labs-edge-relay-cdn'));
    }
    try {
        $sources = media_sources($id);
        if (!$sources && !$restore) {
            return new \WP_Error('unsupported', __('Choose a local JPEG or PNG attachment within the size limit.', 'thinkio-labs-edge-relay-cdn'));
        }
        $cfg = conf();
        if ($expected_settings && ($cfg['format'] !== $expected_settings['format'] || $cfg['quality'] !== $expected_settings['quality'])) {
            return new \WP_Error('media_settings_changed', __('The image settings changed after this job was started.', 'thinkio-labs-edge-relay-cdn'));
        }
        if ($restore) { $cfg['format'] = media_delivery_format(); }
        $records = get_post_meta($id, '_edge_relay_media', true);
        $records = is_array($records) ? $records : [];
        $detailed = is_array($previews);
        $notes = [];
        if ($detailed) { $before_rows = media_photo_snapshot($id, $sources, $records, $cfg['format'], $previews['before']); }
        $count = 0;
        $saved = 0;
        $missing = $restore ? array_diff_key($records, $sources) : [];
        $errors = count($missing);
        $write_failures = 0;
        $issue = $missing ? __('Some recorded files are missing, moved or no longer eligible. Their recovery records were kept.', 'thinkio-labs-edge-relay-cdn') : '';
        foreach ($sources as $rel => $file) {
            $backup = backup_path($id, $rel);
            $old = $records[$rel] ?? [];
            if ($restore) {
                if (!$old) {
                    $notes[$rel] = __('No recovery was needed for this size.', 'thinkio-labs-edge-relay-cdn');
                    continue;
                }
                $problem = media_restore_file($file, $backup, $old);
                if ($problem !== '') {
                    $issue = $problem;
                    $notes[$rel] = $problem;
                    $errors++;
                    continue;
                }
                if (isset($old['original']) && is_file($backup) && !is_link($backup)) { wp_delete_file($backup); }
                unset($records[$rel]);
                if ($records) { update_post_meta($id, '_edge_relay_media', $records); }
                else { delete_post_meta($id, '_edge_relay_media'); }
                $notes[$rel] = isset($old['original']) ? __('Original verified against the saved backup checksum.', 'thinkio-labs-edge-relay-cdn') : __('Original kept. Generated copies cleared.', 'thinkio-labs-edge-relay-cdn');
                $count++;
                continue;
            }
            $sourceHash = hash_file('sha256', $file);
            if (!$sourceHash) { $notes[$rel] = __('Could not read the file to verify it.', 'thinkio-labs-edge-relay-cdn'); $errors++; continue; }
            if (isset($old['original']['hash']) && $old['original']['hash'] !== $sourceHash) {
                $notes[$rel] = __('Edited since optimization. Your newer file was kept.', 'thinkio-labs-edge-relay-cdn');
                $errors++;
                continue;
            }
            $backup_hash = $old['original']['backup_hash'] ?? $sourceHash;
            $fmt = $cfg['format'];
            if (isset($old[$fmt]) && $old[$fmt]['hash'] === $sourceHash && $old[$fmt]['quality'] === $cfg['quality'] && ($fmt === 'original' || (valid_sidecar($file, $old[$fmt]['name'], $fmt) && is_file(dirname($file) . '/' . $old[$fmt]['name'])))) {
                $notes[$rel] = __('Already optimized with these settings.', 'thinkio-labs-edge-relay-cdn');
                continue;
            }
            if ($fmt === 'original') {
                $candidate = media_smaller_candidate($file, get_post_mime_type($id), pathinfo($file, PATHINFO_EXTENSION), $cfg['quality']);
            } else {
                $candidate = apply_filters('edge_relay_media_create_alternative', null, $file, $fmt, $cfg['quality']);
            }
            if (!is_array($candidate) && !is_wp_error($candidate)) {
                $candidate = new \WP_Error('encoder', __('The selected image encoder is unavailable.', 'thinkio-labs-edge-relay-cdn'));
            }
            if (is_wp_error($candidate)) {
                $notes[$rel] = $candidate->get_error_message();
                if ($candidate->get_error_code() === 'codec' && !$detailed) { return $candidate; }
                if ($candidate->get_error_code() !== 'no_saving') { $errors++; }
                continue;
            }
            if ($fmt === 'original') {
                $temp = $candidate['path'];
                if (!wp_is_writable($file)) {
                    $notes[$rel] = __('WordPress cannot write to this file.', 'thinkio-labs-edge-relay-cdn');
                    ++$write_failures;
                    wp_delete_file($temp);
                    $errors++;
                    continue;
                }
                if (file_exists($backup) || is_link($backup) || isset($old['original'])) {
                    $backup_ok = media_backup_bytes($backup, $backup_hash) !== false;
                } else {
                    $bytes = file_get_contents($file);
                    $backup_ok = is_string($bytes) && hash_equals($backup_hash, hash('sha256', $bytes))
                        && write_atomic($backup, "<?php exit; __halt_compiler();\n" . $bytes);
                }
                if (!$backup_ok) {
                    wp_delete_file($temp);
                    $issue = __('A verified backup could not be saved. The current file was kept.', 'thinkio-labs-edge-relay-cdn');
                    $notes[$rel] = $issue;
                    $errors++;
                    continue;
                }
                if (!atomic_move($temp, $file)) {
                    $notes[$rel] = __('The smaller file could not be put in place.', 'thinkio-labs-edge-relay-cdn');
                    wp_delete_file($temp);
                    $errors++;
                    continue;
                }
                clearstatcache(true, $file);
                $sourceHash = hash_file('sha256', $file);
                $name = basename($file);
            } else {
                $name = $candidate['name'];
            }
            $records[$rel][$fmt] = ['name' => $name,'hash' => $sourceHash,'quality' => $cfg['quality'],'saved' => $candidate['saved']];
            if ($fmt === 'original') {
                $records[$rel][$fmt]['backup_hash'] = $backup_hash;
            }
            update_post_meta($id, '_edge_relay_media', $records);
            if ($fmt !== 'original' && !empty($old[$fmt]['name']) && $old[$fmt]['name'] !== $name && valid_sidecar($file, $old[$fmt]['name'], $fmt)) {
                wp_delete_file(dirname($file) . '/' . $old[$fmt]['name']);
            }
            $count++;
            $saved += $candidate['saved'];
            $notes[$rel] = $fmt === 'original' ? __('Recompressed. The original is backed up.', 'thinkio-labs-edge-relay-cdn') : __('Smaller ', 'thinkio-labs-edge-relay-cdn') . strtoupper($fmt) . __(' copy saved alongside the original.', 'thinkio-labs-edge-relay-cdn');
        }
        if ($write_failures) {
            /* translators: %s: number of image files WordPress could not update. */
            $message = sprintf(_n('WordPress could not write to %s image file.', 'WordPress could not write to %s image files.', $write_failures, 'thinkio-labs-edge-relay-cdn'), number_format_i18n($write_failures));
            $issue = trim($message . ' ' . __('The affected originals were kept.', 'thinkio-labs-edge-relay-cdn') . ' ' . $issue);
        }
        $status = ['time' => time(),'changed' => $count,'saved' => $saved,'errors' => $errors,'restored' => $restore,'issue' => $issue];
        if ($detailed) {
            $after_rows = media_photo_snapshot($id, $sources, $records, $cfg['format'], $previews['after']);
            $status['receipt'] = media_photo_receipt($id, $before_rows, $after_rows, $notes, $missing, $cfg, $status);
        }
        update_post_meta($id, '_edge_relay_media_status', wp_slash($status));
        $recent = array_values(array_diff((array)get_option('edge_relay_recent_media', []), [$id]));
        array_unshift($recent, $id);
        update_option('edge_relay_recent_media', array_slice($recent, 0, 20), false);
        if ($count) {
            clean_attachment_cache($id);
            if ($batch) { $batch->changed = true; }
            else { clear_all($restore ? 'media restored' : 'media optimized'); }
            if (!$restore && $cfg['format'] !== 'original') { do_action('edge_relay_media_alternatives_ready', $id); }
        }
        return $status;
    } finally {
        release('media_' . $id, $lock);
    }
}
function valid_sidecar($file, $name, $format)
{
    return is_string($name) && preg_match('~^' . preg_quote(basename($file), '~') . '\.er-[a-f0-9]{16}\.' . preg_quote($format, '~') . '$~D', $name);
}
function replace_image($file, $bytes)
{
    $temp = tempnam(dirname($file), 'er-');
    if (!$temp) {
        return false;
    }
    $ok = file_put_contents($temp, $bytes, LOCK_EX) === strlen($bytes) && direct_files()->chmod($temp, 0644) && atomic_move($temp, $file);
    if (is_file($temp)) {
        wp_delete_file($temp);
    }return $ok;
}
function media_enqueue($id)
{
    $args = [absint($id)];
    if (!wp_next_scheduled('edge_relay_media_one', $args)) {
        wp_schedule_single_event(time() + 15, 'edge_relay_media_one', $args);
    }
}
add_action('edge_relay_media_one', function ($id) {
    if (!conf()['auto_media']) { return; }
    $token = acquire('media_scan', 1800);
    if (!$token) { media_enqueue($id); return; }
    try {
        $job = fresh_option('edge_relay_media_scan', []);
        if (($job['mode'] ?? '') === 'restore' && $id <= $job['ceiling']) { return; }
        media_process($id);
    } finally { release('media_scan', $token); }
});
add_filter('wp_generate_attachment_metadata', function ($meta, $id) {
    if (conf()['auto_media'] && in_array(get_post_mime_type($id), ['image/jpeg','image/png'], true)) {
        media_enqueue($id);
    }return $meta;
}, 30, 2);
function run_media_batch()
{
    $scan = get_option('edge_relay_media_scan', false);
    if (!$scan || finish_requested_stop($scan)) {
        return;
    }
    global $wpdb;
    $restore = ($scan['mode'] ?? '') === 'restore';
    $ids = $restore ? media_recovery_batch_ids($scan['after'], $scan['ceiling']) : $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg','image/png') AND ID > %d ORDER BY ID LIMIT 2", (int)$scan['after'])); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The live, two-ID keyset page must advance over current attachments. WP_Query has no ID-after parameter.
    if ($wpdb->last_error) { return; } // Retry this cursor on the next tick after a database read failure.
    $expected = null;
    if (!$restore) {
        // Pre-0.12.4 jobs used the saved preferences directly.
        $settings = isset($scan['format'], $scan['quality']) ? $scan : get_option('edge_relay_suite', []);
        $expected = ['format' => $settings['format'] ?? 'original', 'quality' => (int) ($settings['quality'] ?? 80)];
    }
    $batch = (object) ['changed' => false];
    $flush = static function () use ($batch, $restore) {
        if (!$batch->changed) { return; }
        $batch->changed = false;
        clear_all($restore ? 'media batch restored' : 'media batch optimized');
    };
    // Stop requests and errors must also invalidate markup for completed work.
    register_shutdown_function($flush);
    try {
        process_media_batch($scan, $ids, $restore, $expected, $batch);
    } finally {
        $flush();
    }
}

function process_media_batch($scan, $ids, $restore, $expected, $batch)
{
    $previews = null;
    foreach ($ids as $id) {
        if (finish_requested_stop($scan)) { return; }
        $r = $restore && !user_can($scan['owner'], 'edit_post', $id)
            ? new \WP_Error('permission', __('The administrator who started recovery can no longer edit this photo.', 'thinkio-labs-edge-relay-cdn'))
            : media_process($id, $restore, $previews, $expected, $batch);
        if (is_wp_error($r) && 'media_settings_changed' === $r->get_error_code()) {
            $scan['settings_changed'] = true;
            update_option('edge_relay_media_stop', $scan['id'] ?? 'legacy', false);
            finish_requested_stop($scan);
            return;
        }
        if (is_wp_error($r) || $r['errors']) {
            // Older jobs counted individual file errors only. Preserve an unknown photo count for them.
            if (isset($scan['incomplete_photos'])) { $scan['incomplete_photos']++; }
        }
        $scan['after'] = (int)$id;
        $scan['done']++;
        $scan['errors'] += is_wp_error($r) ? 1 : $r['errors'];
        update_option('edge_relay_media_scan', $scan, false);
    }
    if (finish_requested_stop($scan)) { return; }
    if (count($ids) < 2) {
        update_option('edge_relay_media_last', $scan, false);
        delete_option('edge_relay_media_scan');
    }
}
function media_variant_url($url, $uploads, $records, $format) {
    $base = trailingslashit($uploads['baseurl']);
    if (!is_string($url) || strpos($url, $base) !== 0) { return ''; }
    $relative = rawurldecode(substr($url, strlen($base)));
    $name = $records[$relative][$format]['name'] ?? '';
    if (!valid_sidecar($relative, $name, $format) || validate_file($relative) !== 0) { return ''; }
    $file = dirname(trailingslashit($uploads['basedir']) . $relative) . '/' . $name;
    if (!is_file($file) || is_link($file)) { return ''; }
    return substr($url, 0, strrpos($url, '/') + 1) . rawurlencode($name);
}

function media_picture($html, $id) {
    $fmt = media_delivery_format();
    if ($fmt === 'original' || is_admin() || strpos($html, '<picture') !== false) {
        return $html;
    }
    $records = get_post_meta($id, '_edge_relay_media', true);
    if (!is_array($records)) {
        return $html;
    }
    $uploads = wp_get_upload_dir();
    $tag = new \WP_HTML_Tag_Processor($html);
    if (!$tag->next_tag('IMG')) {
        return $html;
    }
    $variant = media_variant_url($tag->get_attribute('src'), $uploads, $records, $fmt);
    if (!$variant) { return $html; }
    $set = [];
    foreach (explode(',', (string)$tag->get_attribute('srcset')) as $candidate) {
        if (!preg_match('~^(\S+)\s+(\d+w|\d+(?:\.\d+)?x)$~', trim($candidate), $m)) {
            continue;
        }
        $candidate_url = media_variant_url($m[1], $uploads, $records, $fmt);
        if ($candidate_url) { $set[] = $candidate_url . ' ' . $m[2]; }
    }
    $sizes = $tag->get_attribute('sizes');
    return '<picture><source type="image/' . esc_attr($fmt) . '" srcset="' . esc_attr($set ? implode(', ', $set) : $variant) . '"' . ($set && is_string($sizes) ? ' sizes="' . esc_attr($sizes) . '"' : '') . '>' . $html . '</picture>';
}
add_filter('wp_get_attachment_image', __NAMESPACE__ . '\\media_picture', 20, 2);

// Saved Image blocks contain ordinary img markup. Preserve links, captions and the original fallback.
add_filter('render_block_core/image', static function ($html, $block) {
    $id = absint($block['attrs']['id'] ?? 0);
    if (!$id || is_admin() || media_delivery_format() === 'original' || stripos($html, '<picture') !== false) { return $html; }
    $pieces = wp_html_split($html);
    foreach ($pieces as $index => $piece) {
        if (stripos($piece, '<img') !== 0) { continue; }
        $tag = new \WP_HTML_Tag_Processor($piece);
        if (!$tag->next_tag('IMG')) { continue; }
        $image = $piece;
        if ($tag->get_attribute('srcset') === null) {
            $image = wp_img_tag_add_srcset_and_sizes_attr($image, 'the_content', $id);
        }
        $picture = media_picture($image, $id);
        if ($picture !== $image) { $pieces[$index] = $picture; }
        break;
    }
    return implode('', $pieces);
}, 20, 2);

add_action('delete_attachment', function ($id) {
    $records = get_post_meta($id, '_edge_relay_media', true);
    $records = is_array($records) ? $records : [];
    foreach (media_sources($id) as $rel => $file) {
        foreach (['webp','avif'] as $fmt) {
            $name = $records[$rel][$fmt]['name'] ?? '';
            if (valid_sidecar($file, $name, $fmt)) {
                wp_delete_file(dirname($file) . '/' . $name);
            }
        }wp_delete_file(backup_path($id, $rel));
    }
});
