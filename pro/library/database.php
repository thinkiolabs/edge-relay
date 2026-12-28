<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

require_once __DIR__ . '/cleanup-category.php';

function categories()
{
    return ['revisions' => __('Post revisions', 'thinkio-labs-edge-relay-cdn'),'trash' => __('Trashed posts and pages', 'thinkio-labs-edge-relay-cdn'),'comments' => __('Spam and trashed comments', 'thinkio-labs-edge-relay-cdn'),'pings' => __('Pingbacks and trackbacks', 'thinkio-labs-edge-relay-cdn'),'transients' => __('Expired transients', 'thinkio-labs-edge-relay-cdn'),'postmeta' => __('Orphaned post metadata', 'thinkio-labs-edge-relay-cdn'),'commentmeta' => __('Orphaned comment metadata', 'thinkio-labs-edge-relay-cdn'),'usermeta' => __('Orphaned user metadata', 'thinkio-labs-edge-relay-cdn'),'termmeta' => __('Orphaned term metadata', 'thinkio-labs-edge-relay-cdn'),'relationships' => __('Broken taxonomy references', 'thinkio-labs-edge-relay-cdn')];
}
function paid_maintenance()
{
    return function_exists(__NAMESPACE__ . '\\run_paid_cleanup');
}

function cleanup_batch($keys, $source)
{
    if (paid_maintenance()) { return run_paid_cleanup($keys, $source); }
    $key = is_array($keys) && count($keys) === 1 ? reset($keys) : null;
    if ($source !== 'manual' || !is_string($key) || !isset(categories()[$key])) {
        return new \WP_Error('category', __('Choose one category for manual cleanup.', 'thinkio-labs-edge-relay-cdn'));
    }
    try {
        return remove_cleanup_category($key);
    } finally {
        delete_transient('edge_relay_candidate_counts');
        wp_cache_delete('cleanup_count_' . $key, 'edge_relay');
    }
}

/** Observe completed WordPress deletions only during this cleanup. The public batch API still returns an integer. */
function cleanup_with_report($keys, $source)
{
    $related = ['comments'=>0, 'metadata'=>0, 'revisions'=>0, 'relationships'=>0];
    $category = '';
    $begin = static function ($key) use (&$category) { $category = $key; };
    $metadata = static function ($ids) use (&$related, &$category) {
        if (in_array($category, ['trash','revisions','comments','pings'], true)) { $related['metadata'] += count((array) $ids); }
    };
    $comment = static function () use (&$related, &$category) {
        if (in_array($category, ['trash','revisions'], true)) { ++$related['comments']; }
    };
    $post = static function ($id, $post) use (&$related, &$category) {
        if ($category === 'trash' && $post->post_type === 'revision') { ++$related['revisions']; }
    };
    $terms = static function ($id, $terms) use (&$related, &$category) {
        if (in_array($category, ['trash','revisions'], true)) { $related['relationships'] += count((array) $terms); }
    };
    $listeners = ['edge_relay_before_cleanup_item'=>$begin, 'deleted_post_meta'=>$metadata,
        'deleted_comment_meta'=>$metadata, 'deleted_comment'=>$comment, 'deleted_post'=>$post,
        'deleted_term_relationships'=>$terms];
    foreach ($listeners as $hook=>$callback) { add_action($hook, $callback, 1, 2); }
    try {
        $selected = cleanup_batch($keys, $source);
    } finally {
        foreach ($listeners as $hook=>$callback) { remove_action($hook, $callback, 1); }
    }
    if (is_wp_error($selected)) { return $selected; }
    /* translators: %s: number of selected cleanup items. */
    $summary = sprintf(_n('%s selected item deleted.', '%s selected items deleted.', $selected, 'thinkio-labs-edge-relay-cdn'), number_format_i18n($selected));
    $labels = ['comments'=>__('Comments', 'thinkio-labs-edge-relay-cdn'), 'metadata'=>__('Metadata records', 'thinkio-labs-edge-relay-cdn'),
        'revisions'=>__('Revisions', 'thinkio-labs-edge-relay-cdn'), 'relationships'=>__('Taxonomy links', 'thinkio-labs-edge-relay-cdn')];
    $extra = [];
    foreach (array_filter($related) as $key=>$count) { $extra[] = $labels[$key] . ': ' . number_format_i18n($count); }
    $summary = apply_filters('edge_relay_cleanup_summary', $summary);
    return $extra ? $summary . ' ' . __('Also deleted:', 'thinkio-labs-edge-relay-cdn') . ' ' . implode(', ', $extra) . '.' : $summary;
}

/** Keep the bounded single-category API used by older integrations. */
function clean_category($key, $delete)
{
    if (!isset(categories()[$key])) { return 0; }
    if ($delete) {
        $result = cleanup_batch([$key], 'manual');
        return is_wp_error($result) ? 0 : $result;
    }
    $counts = candidate_counts();
    return min(cleanup_batch_limit(), $counts[$key] ?? 0);
}

function paid_controls_note()
{
    echo '<p class="er-paid-controls-note">';
    pro_badge();
    echo ' <a href="' . esc_url(page_url('pro')) . '">' . esc_html__('View all Pro features', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
}

/** Count matching rows without loading their contents. The batch limit applies only to removals. */
function candidate_counts($selected = null)
{
    $cached = $selected === null ? get_transient('edge_relay_candidate_counts') : false;
    if (is_array($cached) && $selected === null) { return $cached; }
    global $wpdb;
    // phpcs:disable WordPress.DB.DirectDatabaseQuery -- Aggregate orphan and expiry counts have no common core API. Only the completed preview is cached for 30 seconds.
    $counts = [];
    if ($selected === null || in_array('revisions', $selected, true)) {
        $counts['revisions'] = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='revision'");
    }
    if ($selected === null || in_array('trash', $selected, true)) {
        $counts['trash'] = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_status='trash'");
    }
    if ($selected === null || in_array('comments', $selected, true)) {
        $counts['comments'] = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved IN ('spam','trash')");
    }
    if ($selected === null || in_array('pings', $selected, true)) {
        $counts['pings'] = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_type IN ('pingback','trackback') AND comment_approved IN ('0','1')");
    }
    if ($selected === null || in_array('transients', $selected, true)) {
        $counts['transients'] = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) BETWEEN 1 AND %d", $wpdb->esc_like('_transient_timeout_') . '%', time() - 1));
    }
    $parents = [
        'postmeta'=>[$wpdb->postmeta,'post_id',$wpdb->posts,'ID'],
        'commentmeta'=>[$wpdb->commentmeta,'comment_id',$wpdb->comments,'comment_ID'],
        'usermeta'=>[$wpdb->usermeta,'user_id',$wpdb->users,'ID'],
        'termmeta'=>[$wpdb->termmeta,'term_id',$wpdb->terms,'term_id'],
    ];
    foreach ($parents as $key => [$meta,$fk,$parent,$pk]) {
        if ($selected !== null && !in_array($key, $selected, true)) { continue; }
        $counts[$key] = 'usermeta' === $key && is_multisite() ? 0 : $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i m LEFT JOIN %i p ON p.%i=m.%i WHERE p.%i IS NULL', $meta,$parent,$pk,$fk,$pk));
    }
    if ($selected === null || in_array('relationships', $selected, true)) {
        $counts['relationships'] = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->term_relationships} r LEFT JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id=r.term_taxonomy_id WHERE t.term_taxonomy_id IS NULL");
    }
    $taxes = [];
    foreach (get_taxonomies([], 'objects') as $tax) {
        if ($tax->object_type && !array_diff($tax->object_type, get_post_types())) { $taxes[] = $tax->name; }
    }
    if ($taxes && isset($counts['relationships'])) {
        $orphans = $wpdb->get_results($wpdb->prepare(
            'SELECT t.taxonomy, COUNT(*) AS candidates FROM %i r INNER JOIN %i t ON t.term_taxonomy_id=r.term_taxonomy_id LEFT JOIN %i p ON p.ID=r.object_id WHERE p.ID IS NULL GROUP BY t.taxonomy',
            $wpdb->term_relationships, $wpdb->term_taxonomy, $wpdb->posts
        ), OBJECT_K);
        if ($wpdb->last_error) { return []; }
        foreach ($taxes as $taxonomy) {
            $counts['relationships'] += (int) ($orphans[$taxonomy]->candidates ?? 0);
        }
    }
    // phpcs:enable WordPress.DB.DirectDatabaseQuery
    if (in_array(null, $counts, true)) { return []; }
    $counts = array_map('intval', $counts);
    if ($selected === null) {
        set_transient('edge_relay_candidate_counts', $counts, 60);
        update_option('edge_relay_counts_checked', time(), false);
    }
    return $counts;
}

function cleanup_screen($section, $tab)
{
    $descriptions = [
        'revisions'=>__('Older saved edits to posts and pages. The current published version stays in place.', 'thinkio-labs-edge-relay-cdn'),
        'trash'=>__('Posts and pages already in the WordPress Trash. Review the Trash first.', 'thinkio-labs-edge-relay-cdn'),
        'comments'=>__('Comments already marked as spam or moved to the Trash.', 'thinkio-labs-edge-relay-cdn'),
        'pings'=>__('Link notifications from other websites stored as comments.', 'thinkio-labs-edge-relay-cdn'),
        'transients'=>__('Temporary saved data whose expiry time has passed.', 'thinkio-labs-edge-relay-cdn'),
        'postmeta'=>__('Extra information attached to a post that no longer exists.', 'thinkio-labs-edge-relay-cdn'),
        'commentmeta'=>__('Extra information for a comment that has already been deleted.', 'thinkio-labs-edge-relay-cdn'),
        'usermeta'=>__('Extra information left by deleted user accounts. Skipped on multisite.', 'thinkio-labs-edge-relay-cdn'),
        'termmeta'=>__('Extra information left by deleted categories or tags.', 'thinkio-labs-edge-relay-cdn'),
        'relationships'=>__('Links to categories, tags or posts that no longer exist.', 'thinkio-labs-edge-relay-cdn'),
    ];
    $paid = paid_maintenance();
    echo '<h2>' . esc_html__('Items available for cleanup', 'thinkio-labs-edge-relay-cdn') . '</h2><p>' . ($paid
        ? esc_html__('Total candidates shows every matching item. Deleting a post can also remove its comments and metadata.', 'thinkio-labs-edge-relay-cdn')
        : esc_html__('Total candidates includes every matching item. The batch limit counts the records you select. When deleting a post, WordPress can also remove its comments and metadata. You can repeat a batch to clean the remaining items.', 'thinkio-labs-edge-relay-cdn')) . '</p>';
    do_action('edge_relay_cleanup_progress');
    $counts = candidate_counts();
    if (!$counts) { echo '<p>' . esc_html__('Counts are unavailable. Reload this page to try again.', 'thinkio-labs-edge-relay-cdn') . '</p>'; return; }
    $checked = get_option('edge_relay_counts_checked');
    /* translators: %s is the time of the most recent count in the site timezone. */
    if ($checked) { echo '<p>' . esc_html(sprintf(__('Counts checked at %s. Totals refresh after one minute.', 'thinkio-labs-edge-relay-cdn'), wp_date('H:i:s T', $checked))) . '</p>'; }
    $key = 'edge_relay_candidate_baseline_' . get_current_user_id();
    $previous = get_transient($key);
    echo '<div class="er-table-scroll"><table class="widefat striped"><thead><tr>';
    $headings = [__('Category','thinkio-labs-edge-relay-cdn'), __('What it includes','thinkio-labs-edge-relay-cdn'), __('Total candidates','thinkio-labs-edge-relay-cdn')];
    if (!$paid) { $headings[] = __('Maximum in a single-category batch','thinkio-labs-edge-relay-cdn'); }
    foreach ($headings as $h) { echo '<th scope="col">' . esc_html($h) . '</th>'; }
    echo '</tr></thead><tbody>';
    foreach (categories() as $id=>$label) {
        $n = $counts[$id];
        echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' . esc_html($descriptions[$id]) . '</td><td>';
        echo '<strong>' . esc_html(number_format_i18n($n)) . '</strong>';
        if (isset($previous[$id]) && $n > $previous[$id]) {
            /* translators: %s is the increase in the candidate count. */
            echo ' <strong class="er-count-rise">' . esc_html(sprintf(__('↑ %s since your last check', 'thinkio-labs-edge-relay-cdn'), number_format_i18n($n - $previous[$id]))) . '</strong>';
        }
        echo '</td>';
        if (!$paid) { echo '<td>' . esc_html(number_format_i18n(min($n, cleanup_batch_limit()))) . '</td>'; }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    if ($previous !== $counts) { set_transient($key, $counts, MONTH_IN_SECONDS); }
    $choices = [];
    foreach (categories() as $id => $label) {
        $choices[$id] = $label . ' (' . number_format_i18n($counts[$id]) . ') — ' . $descriptions[$id];
    }
    if ($paid) {
        $choices['all'] = __('All categories', 'thinkio-labs-edge-relay-cdn') . ' (' . number_format_i18n(array_sum($counts)) . ')';
    }
    if ($paid) {
        echo '<p>' . esc_html__('You can restore a completed cleanup under Database → Rollback for seven days.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    } else {
        admin_feedback('warning', __('Free cleanup is permanent. No rollback point will be created.', 'thinkio-labs-edge-relay-cdn'),
            __('Each batch deletes up to 500 selected items. Deleting a post also removes its associated comments and metadata. Recovery requires a database backup made before cleanup.', 'thinkio-labs-edge-relay-cdn'));
    }
    command_form($section, $tab, 'clean', __('Delete selected batch', 'thinkio-labs-edge-relay-cdn'), __('Cleanup category', 'thinkio-labs-edge-relay-cdn'), true, $choices);
}
