<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

/** Send a bounded page of real processing reports, including records from older releases. */
function guided_media_results($page) {
    $query = new \WP_Query();
    // Match report IDs without joining and grouping metadata rows. Duplicate entries
    // on imported attachments must count only once, before WordPress paginates.
    $with_reports = static function ($where, $current) use ($query) {
        if ($current !== $query) { return $where; }
        global $wpdb;
        return $where . $wpdb->prepare(
            ' AND %i.ID IN (SELECT post_id FROM %i WHERE meta_key = %s)',
            $wpdb->posts, $wpdb->postmeta, '_edge_relay_media_status'
        );
    };
    add_filter('posts_where', $with_reports, 10, 2);
    try {
        $query->query([
            'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => ['image/jpeg', 'image/png'],
            'orderby' => 'ID', 'order' => 'DESC',
            'posts_per_page' => 8, 'paged' => $page, 'update_post_term_cache' => false,
        ]);
    } finally {
        remove_filter('posts_where', $with_reports, 10);
    }
    $items = [];
    foreach ($query->posts as $post) {
        $report = get_post_meta($post->ID, '_edge_relay_media_status', true);
        if (!is_array($report) || !current_user_can('edit_post', $post->ID)) { continue; }
        $items[] = [
            'id' => $post->ID, 'name' => get_the_title($post) ?: wp_basename(get_attached_file($post->ID) ?: ''),
            'thumb' => wp_get_attachment_image_url($post->ID, 'thumbnail') ?: '',
            'time' => wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $report['time']), 'changed' => (int) $report['changed'], 'saved' => size_format($report['saved']),
            'issue' => $report['issue'] ?? '', 'errors' => (int) $report['errors'], 'restored' => !empty($report['restored']),
            'recoverable' => (bool) get_post_meta($post->ID, '_edge_relay_media', true),
        ];
    }
    return ['items' => $items, 'pages' => (int) $query->max_num_pages];
}

add_action('wp_ajax_edge_relay_guided_media', static function () {
    require_manager();
    check_ajax_referer('edge_relay_guided_media');
    $op = isset($_POST['part']) ? sanitize_key(wp_unslash($_POST['part'])) : '';
    if ($op === 'page_delivery') {
        $id = absint($_POST['attachment'] ?? 0);
        if (!$id || !current_user_can('edit_post', $id) || get_post_type($id) !== 'attachment') { wp_send_json_error(__('Choose a photo you can edit.', 'thinkio-labs-edge-relay-cdn'), 403); }
        require_once __DIR__ . '/photo-delivery.php';
        $page = isset($_POST['path']) && is_string($_POST['path']) ? sanitize_text_field(wp_unslash($_POST['path'])) : '';
        $result = media_page_delivery($id, $page);
        if (is_wp_error($result)) { wp_send_json_error($result->get_error_message(), 400); }
        wp_send_json_success($result);
    }
    $message = '';
    $single = in_array($op, ['optimize', 'restore'], true) ? [] : null;
    if (in_array($op, ['scan', 'stop', 'optimize', 'restore', 'restore_library'], true)) {
        $token = isset($_POST['ticket']) ? sanitize_key(wp_unslash($_POST['ticket'])) : '';
        if (!wp_is_uuid($token, 4)) { wp_send_json_error(__('Reopen this tab and try again.', 'thinkio-labs-edge-relay-cdn'), 400); }
        $id = absint($_POST['attachment'] ?? 0);
        $confirmed = isset($_POST['confirm']) && '1' === sanitize_key(wp_unslash($_POST['confirm']));
        if ($op === 'scan' && (!$confirmed || !isset($_POST['tested']) || '1' !== sanitize_key(wp_unslash($_POST['tested'])))) {
            wp_send_json_error(__('Check that you tested one photo, then confirm Optimize All Photos.', 'thinkio-labs-edge-relay-cdn'), 400);
        }
        $value = (string) $id;
        if ($op === 'stop') {
            $value = isset($_POST['job_id']) ? sanitize_key(wp_unslash($_POST['job_id'])) : '';
        }
        $message = submit_operation($op, $value, $confirmed, $token, $single);
        if (is_wp_error($message)) { wp_send_json_error($message->get_error_message(), 409); }
    } elseif ($op === 'tick') {
        if (get_option('edge_relay_media_scan')) { run_job_worker('media_scan', __NAMESPACE__ . '\\run_media_batch'); }
    } elseif ($op !== 'status') {
        wp_send_json_error(__('Unknown image operation.', 'thinkio-labs-edge-relay-cdn'), 400);
    }
    $scan = fresh_option('edge_relay_media_scan');
    $last = $scan ?: fresh_option('edge_relay_media_last', []);
    $history = !$scan && isset($_POST['history']) && '1' === sanitize_key(wp_unslash($_POST['history']));
    [$status, $done, $errors] = job_snapshot('media');
    $id = absint($_POST['attachment'] ?? 0);
    $receipt = $single['receipt'] ?? null;
    if (!$receipt && $op === 'status' && !$scan && $id && current_user_can('edit_post', $id)) {
        $saved = get_post_meta($id, '_edge_relay_media_status', true);
        $receipt = $saved['receipt'] ?? null;
    }
    // During a scan several attachments may change between polls. Keep a short display snapshot;
    // job progress stays live, and the final response uses the current totals.
    $totals = $scan ? get_transient('edge_relay_media_poll') : false;
    if (!is_array($totals) || ($totals['job'] ?? '') !== ($scan['id'] ?? '')) {
        $totals = ['job'=>$scan['id'] ?? '', 'counts'=>media_summaries(), 'recoverable'=>media_recovery_scope()['total'] ?? null];
        if ($scan) { set_transient('edge_relay_media_poll',$totals,30); }
    }
    wp_send_json_success([
        'receipt' => $receipt, 'previews' => $single ? ['before' => $single['before'] ?? '', 'after' => $single['after'] ?? ''] : null,
        'mode' => $last['mode'] ?? 'optimize', 'job_id' => $scan ? ($scan['id'] ?? 'legacy') : '',
        'incomplete_photos' => $last['incomplete_photos'] ?? null, 'issues' => [],
        'recovery_count' => $totals['recoverable'],
        'message' => $message, 'status' => $status, 'running' => (bool) $scan,
        'stopping' => $scan && get_option('edge_relay_media_stop') === ($scan['id'] ?? 'legacy'),
        'done' => $done, 'errors' => $errors, 'total' => $last['total'] ?? null,
        'counts' => $totals['counts'], 'results' => $history ? guided_media_results(max(1, absint($_POST['page'] ?? 1))) : ['pages'=>0, 'items'=>[]],
        'recoverable' => $id && current_user_can('edit_post', $id) && (bool) get_post_meta($id, '_edge_relay_media', true),
    ]);
});
