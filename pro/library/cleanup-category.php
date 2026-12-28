<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

const CLEANUP_TABLE_LIMIT = 500;

function cleanup_batch_limit()
{
    // Older add-ons call each category independently and cannot share a 500-item table budget.
    return paid_maintenance() && !function_exists(__NAMESPACE__ . '\\run_table_cleanup') ? 100 : CLEANUP_TABLE_LIMIT;
}

function remove_cleanup_category($key, $limit = null)
{
    global $wpdb;
    $limit = $limit === null ? cleanup_batch_limit() : min(CLEANUP_TABLE_LIMIT, (int) $limit);
    if ($limit < 1 || !isset(categories()[$key])) {
        return 0;
    }
    if ($key === 'revisions' || $key === 'trash') {
        $ids = get_posts([
            'post_type' => $key === 'revisions' ? 'revision' : ['post','page'],
            'post_status' => $key === 'revisions' ? array_values(get_post_stati()) : 'trash',
            'fields' => 'ids', 'numberposts' => $limit, 'orderby' => 'ID', 'order' => 'ASC',
        ]);
        $n = 0;
        foreach ($ids as $id) {
            if ($key === 'trash' && get_post_status($id) !== 'trash') {
                continue;
            }
            do_action('edge_relay_before_cleanup_item', $key, $id);
            if ($key === 'trash' ? wp_delete_post($id, true) : wp_delete_post_revision($id)) {
                $n++;
            }
        }return $n;
    }
    if ($key === 'comments' || $key === 'pings') {
        $args = ['fields'=>'ids','number'=>$limit,'orderby'=>'comment_ID','order'=>'ASC'];
        if ($key === 'comments') {
            $args['status'] = ['spam','trash'];
        } else {
            $args['type__in'] = ['pingback','trackback'];
            $args['status'] = 'all';
        }
        $ids = get_comments($args);
        $n = 0;
        foreach ($ids as $id) {
            $comment = get_comment($id);
            if (!$comment || ($key === 'comments' && !in_array($comment->comment_approved, ['spam','trash'], true)) || ($key === 'pings' && (!in_array($comment->comment_type, ['pingback','trackback'], true) || !in_array($comment->comment_approved, ['0','1'], true)))) {
                continue;
            }
            do_action('edge_relay_before_cleanup_item', $key, $id);
            if (wp_delete_comment($id, true)) {
                $n++;
            }
        }return $n;
    }
    if ($key === 'transients') {
        $prefix = '_transient_timeout_';
        $names = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s AND CAST(option_value AS UNSIGNED) BETWEEN 1 AND %d LIMIT %d", $wpdb->esc_like($prefix) . '%', time() - 1, $limit)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Core cannot enumerate expired transient names in a bounded batch. Preview counts are cached separately; deletion always reselects.
        $n = 0;
        foreach ($names as $name) {
            do_action('edge_relay_before_cleanup_item', $key, $name);
            if (wp_using_ext_object_cache()) {
                // The preview counts expired database entries. A persistent cache can hold a newer value of its own.
                $value_name = '_transient_' . substr($name, strlen($prefix));
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete only this expired database pair, rechecking expiry at write time.
                $removed = $wpdb->query($wpdb->prepare(
                    'DELETE t, v FROM %i t LEFT JOIN %i v ON v.option_name = %s WHERE t.option_name = %s AND CAST(t.option_value AS UNSIGNED) BETWEEN 1 AND %d',
                    $wpdb->options, $wpdb->options, $value_name, $name, time() - 1
                ));
                if ($removed) {
                    wp_cache_delete($name, 'options');
                    wp_cache_delete($value_name, 'options');
                    wp_cache_delete('alloptions', 'options');
                    $n++;
                }
                continue;
            }
            $expiry = (int)get_option($name);
            if ($expiry > 0 && $expiry < time() && false === get_option('_transient_' . substr($name, strlen($prefix)))) {
                // Clean a lone timeout only while it is still expired and the value is absent.
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Recheck both rows atomically. The cleanup journal recorded this timeout above.
                $removed = $wpdb->query($wpdb->prepare(
                    'DELETE t FROM %i t LEFT JOIN %i v ON v.option_name = %s WHERE t.option_name = %s AND t.option_value = %s AND v.option_id IS NULL',
                    $wpdb->options, $wpdb->options, '_transient_' . substr($name, strlen($prefix)), $name, (string)$expiry
                ));
                if ($removed) {
                    wp_cache_delete($name, 'options');
                    wp_cache_delete('alloptions', 'options');
                    ++$n;
                    continue;
                }
            }
            if ($expiry > 0 && $expiry < time() && delete_transient(substr($name, strlen($prefix)))) {
                $n++;
            }
        }return $n;
    }
    if ($key === 'relationships') {
        $rows = $wpdb->get_results($wpdb->prepare("SELECT r.object_id,r.term_taxonomy_id FROM {$wpdb->term_relationships} r LEFT JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id=r.term_taxonomy_id WHERE t.term_taxonomy_id IS NULL LIMIT %d", $limit)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The taxonomy API cannot list dangling term relationships. Never reuse candidate IDs for a delete.
        $remaining = $limit - count($rows);
        $post_taxonomies = [];
        foreach (get_taxonomies([], 'objects') as $taxonomy) {
            if ($taxonomy->object_type && !array_diff($taxonomy->object_type, get_post_types())) {
                $post_taxonomies[] = $taxonomy->name;
            }
        }
        if ($remaining > 0 && $post_taxonomies) {
            $placeholders = implode(',', array_fill(0, count($post_taxonomies), '%s'));
            $missing = $wpdb->get_results($wpdb->prepare("SELECT r.object_id,r.term_taxonomy_id,t.taxonomy FROM {$wpdb->term_relationships} r INNER JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id=r.term_taxonomy_id LEFT JOIN {$wpdb->posts} p ON p.ID=r.object_id WHERE p.ID IS NULL AND t.taxonomy IN ($placeholders) LIMIT %d", array_merge($post_taxonomies, [$remaining]))); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Only %s placeholders are generated. The orphan join is needed for live candidates; only the preview count is cached.
            $rows = array_merge((array)$rows, (array)$missing);
        }
        $n = 0;
        foreach ($rows as $row) {
            $taxonomy = $row->taxonomy ?? '';
            unset($row->taxonomy); // The rollback hook accepts only the two relationship keys.
            do_action('edge_relay_before_cleanup_item', $key, $row);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Recheck the live orphan condition in the delete itself; a parent may have been repaired since candidate selection.
            $removed = $wpdb->query($wpdb->prepare(
                "DELETE r FROM {$wpdb->term_relationships} r LEFT JOIN {$wpdb->term_taxonomy} t ON t.term_taxonomy_id=r.term_taxonomy_id LEFT JOIN {$wpdb->posts} p ON p.ID=r.object_id WHERE r.object_id=%d AND r.term_taxonomy_id=%d AND (t.term_taxonomy_id IS NULL OR (t.taxonomy=%s AND p.ID IS NULL))",
                $row->object_id, $row->term_taxonomy_id, $taxonomy
            ));
            if ($removed && $taxonomy) { wp_cache_delete($row->object_id, $taxonomy . '_relationships'); }
            $n += (int) $removed;
        }return $n;
    }
    if ($key === 'usermeta' && is_multisite()) {
        return 0;
    }
    $targets = ['postmeta' => [$wpdb->postmeta,'meta_id','post_id',$wpdb->posts,'ID','post'],'commentmeta' => [$wpdb->commentmeta,'meta_id','comment_id',$wpdb->comments,'comment_ID','comment'],'usermeta' => [$wpdb->usermeta,'umeta_id','user_id',$wpdb->users,'ID','user'],'termmeta' => [$wpdb->termmeta,'meta_id','term_id',$wpdb->terms,'term_id','term']];
    [$table,$pk,$fk,$parent,$id,$type] = $targets[$key];
    $ids = $wpdb->get_col($wpdb->prepare('SELECT m.%i FROM %i m LEFT JOIN %i p ON p.%i=m.%i WHERE p.%i IS NULL LIMIT %d', $pk, $table, $parent, $id, $fk, $id, $limit)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Core metadata APIs cannot enumerate rows with a missing parent. Identifiers come from the fixed map; preview counts are cached separately.
    $n = 0;
    foreach ($ids as $mid) {
        do_action('edge_relay_before_cleanup_item', $key, $mid);
        if (delete_metadata_by_mid($type, (int)$mid)) {
            $n++;
        }
    }return $n;
}
