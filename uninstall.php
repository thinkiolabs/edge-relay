<?php
defined('WP_UNINSTALL_PLUGIN') || exit;
// An installed legacy copy shares these settings and cache files.
if (file_exists(WP_PLUGIN_DIR . '/edge-relay/edge-relay.php') || file_exists(WP_PLUGIN_DIR . '/thinkiolabs-edge-relay/thinkiolabs-edge-relay.php')) { return; }
require_once __DIR__.'/inc/objects.php';
require_once __DIR__.'/inc/site-storage.php';
\EdgeRelay\Objects\remove();
delete_metadata('user',0,'_edge_relay_object_test','',true);
delete_metadata('user',0,'_edge_relay_object_verified','',true);
delete_metadata('user',0,'_edge_relay_object_message','',true);
delete_metadata('user',0,'_edge_relay_dashboard_objects','',true);
function edge_relay_uninstall_site() {
    global $wpdb;
    if (get_option('edge_relay_apache_scopes')) {
        require_once __DIR__.'/inc/apache-delivery.php';
        $result = \EdgeRelay\Suite\remove_apache_scopes();
        if (is_wp_error($result)) { wp_die(esc_html($result->get_error_message())); }
    }
    foreach(['edge_relay_tick','edge_relay_daily','edge_relay_db_job','edge_relay_media_one','edge_relay_warm_one'] as $hook){wp_unschedule_hook($hook);}
    wp_unschedule_hook('edge_relay_verify_bots');
    delete_transient('edge_relay_bot_queue');
    delete_transient('edge_relay_bot_results');
    wp_unschedule_hook('ersp_security_alert_check');
    delete_option('ersp_security_alert_state');
    delete_option('ersp_security_alerts');
    foreach (\EdgeRelay\SiteStorage\FREE_TABLES as $table) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Remove only this site’s plugin-owned tables on uninstall.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . $table));
    }
    delete_option('ersp_login_aliases');
    delete_transient('edge_relay_ip_details');
    delete_transient('edge_relay_media_poll');
    delete_transient('edge_relay_media_counts');
    delete_transient('edge_relay_media_recovery_scope');
    $prefixes=['edge_relay_'];
    foreach(['edge_relay_start_','edge_relay_candidate_','edge_relay_last_cache_test_','er_rest_','er_path_','er_fails_','er_block_','er_expiry_','er_notice_','er_requests_','er_review_'] as $stem){$prefixes[]='_transient_'.$stem;$prefixes[]='_transient_timeout_'.$stem;}
    foreach($prefixes as $prefix){
        do {
            $names=$wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id LIMIT 100",$wpdb->esc_like($prefix).'%')); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Core has no prefix enumerator. Each uninstall batch must read the remaining plugin-owned names after the previous deletions.
            $removed=0;foreach((array)$names as $name){if(delete_option($name)){$removed++;}}
        }while($removed===100);
    }
    delete_transient('er_preload_current');
    delete_post_meta_by_key('_edge_relay_private');
    // Retain original-image backups and their restoration metadata for a subsequent reinstall.
    \EdgeRelay\SiteStorage\remove_cache(get_current_blog_id());
}
if(is_multisite()){
    delete_network_option(get_main_network_id(), 'edge_relay_code_epoch');
    $edge_relay_network_offset = 0;
    do {
        $edge_relay_networks = get_networks(['fields' => 'ids', 'number' => 100, 'offset' => $edge_relay_network_offset]);
        foreach ($edge_relay_networks as $edge_relay_network) {
            delete_network_option((int) $edge_relay_network, 'edge_relay_network_epoch');
        }
        $edge_relay_network_offset += count($edge_relay_networks);
    } while (count($edge_relay_networks) === 100);
    $edge_relay_offset=0;
    do{$edge_relay_sites=get_sites(['fields'=>'ids','number'=>100,'offset'=>$edge_relay_offset]);
        foreach ($edge_relay_sites as $edge_relay_site) {
            switch_to_blog($edge_relay_site);
            try { edge_relay_uninstall_site(); } finally { restore_current_blog(); }
        }
        $edge_relay_offset+=count($edge_relay_sites);
    }while(count($edge_relay_sites)===100);
}else{edge_relay_uninstall_site();}

