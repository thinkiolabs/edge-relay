<?php
namespace EdgeRelay\Objects;
use EdgeRelay\Suite as Core;
defined('ABSPATH') || exit;
require_once __DIR__.'/redis-connection.php';

function filename() { return WP_CONTENT_DIR.'/object-cache.php'; }
function loader_bytes() {
    // Add the display header only in wp-content. The ZIP must expose just one plugin to the uploader.
    $source=__DIR__.'/redis-loader.php';
    if (!is_readable($source)) { return false; }
    $template=file_get_contents($source);
    $marker=' * Drop-in Name: Edge Relay Redis object cache';
    if (!is_string($template) || substr_count($template,$marker)!==1) { return false; }
    return str_replace($marker,' * Plugin Name: Edge Relay Redis object cache',$template);
}
function owner() {
    $file=filename();
    if (is_link($file)) { return 'external'; }
    if (!file_exists($file)) { return wp_using_ext_object_cache() ? 'external' : 'none'; }
    $ours=loader_bytes();
    if (!is_string($ours) || !is_file($file) || !is_readable($file) || filesize($file)>2048) { return 'external'; }
    $bytes=file_get_contents($file);
    if (!is_string($bytes)) { return 'external'; }
    $legacy=str_replace(["if (function_exists('wp_cache_init'))","Edge Relay > Object Cache"],["if (is_multisite() || function_exists('wp_cache_init'))","Cache > Object cache"],$ours);
    return in_array(str_replace("\r\n","\n",$bytes),array_map(static function($v){return str_replace("\r\n","\n",$v);},[$ours,$legacy]),true)?'ours':'external';
}
function store() {
    global $wp_object_cache;
    return $wp_object_cache instanceof Store && $wp_object_cache->online() ? $wp_object_cache : null;
}
function state() {
    if (owner()==='external') { return 'external'; }
    if (is_multisite() && !network_admin() && !store()) { return 'network'; }
    if (defined('EDGE_RELAY_REDIS_DISABLED') && EDGE_RELAY_REDIS_DISABLED) { return 'paused'; }
    if (store()) { return 'online'; }
    if (!driver()) { return 'missing'; }
    return owner()==='ours' ? 'offline' : 'off';
}
function label($s) {
    $names=['online'=>__('Connected','thinkio-labs-edge-relay-cdn'),'external'=>__('Managed externally','thinkio-labs-edge-relay-cdn'),
        'missing'=>__('Redis client unavailable','thinkio-labs-edge-relay-cdn'),'off'=>__('Off','thinkio-labs-edge-relay-cdn'),
        'offline'=>__('Redis offline','thinkio-labs-edge-relay-cdn'),'network'=>__('Network managed','thinkio-labs-edge-relay-cdn'),
        'paused'=>__('Paused in wp-config.php','thinkio-labs-edge-relay-cdn')];
    return $names[$s];
}
function url($tab='overview') {
    return add_query_arg('object_view',$tab,Core\page_url('object-cache'));
}
function remove() {
    global $wpdb;
    if (is_multisite() && !is_super_admin()) { return false; }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- The drop-in reads this record before object caching starts.
    $removed=$wpdb->delete(config_table(),['option_name'=>config_name()]);
    if (owner()==='ours') { wp_delete_file(filename()); clearstatcache(true,filename()); }
    return $removed!==false && !file_exists(filename()) && !is_link(filename());
}
function install() {
    if (owner()==='ours') { return !is_multisite() || file_get_contents(filename())===loader_bytes(); }
    $target = filename();
    $directory = dirname($target);
    if (owner()!=='none' || !wp_is_writable($directory)) { return false; }
    // The fixed wp-content/object-cache.php drop-in and its exclusive temporary file must share a filesystem.
    $tmp = trailingslashit($directory) . 'er-' . wp_generate_password(24,false,false) . '.tmp';
    $bytes=loader_bytes();
    if (!$bytes) { return false; }
    $f=@fopen($tmp,'xb'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive creation.
    if (!$f) { return false; }
    $size=fwrite($f,$bytes); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Fixed loader only.
    fclose($f); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the exclusive loader stream before publication.
    $published=$size===strlen($bytes) && function_exists('link') && @link($tmp,$target);
    wp_delete_file($tmp);
    if (!$published && $size===strlen($bytes) && !is_link($target)) {
        // Filesystems without hard links still support exclusive creation. Never truncate an existing drop-in.
        $out=@fopen($target,'xb'); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive write.
        if ($out) {
            $written=fwrite($out,$bytes); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- One fixed loader, no user data.
            fclose($out); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the exclusive loader stream before verification.
            $published=$written===strlen($bytes);
            if (!$published && !is_link(filename()) && file_get_contents(filename())===substr($bytes,0,(int)$written)) { wp_delete_file(filename()); }
        }
    }
    clearstatcache(true,filename());
    return $published && owner()==='ours';
}
function event($kind,$group='') {
    do_action('edge_relay_object_event',$kind,$group);
}
function defaults() {
    $host=defined('EDGE_RELAY_REDIS_HOST') ? (string) EDGE_RELAY_REDIS_HOST : '127.0.0.1';
    $port=defined('EDGE_RELAY_REDIS_PORT')?(int)EDGE_RELAY_REDIS_PORT:6379;
    if (redis_mode()!=='single' && redis_hosts()) { [$host,$port]=explode(':',redis_hosts()[0]); }
    return ['mode'=>redis_mode(),'host'=>$host,'port'=>(int)$port,'db'=>0,'codec'=>'php','compress'=>false,
        'prefix'=>'wp_'.substr(md5(home_url('/')),0,10),'timeout'=>1,'maxage'=>0,'tls'=>redis_tls_required($host)];
}
function posted($key) {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Sanitizer only. The POST dispatcher verifies the operation-specific nonce before calling process().
}
function process($op) {
    if (!in_array($op,['test','enable','disable'],true) || !allowed()) { return process_request($op); }
    $lock=Core\acquire('object_settings',90);
    if (!$lock) { return [false,__('Object Cache settings are being updated. Wait a moment and try again.','thinkio-labs-edge-relay-cdn')]; }
    try {
        return process_request($op);
    } finally {
        Core\release('object_settings',$lock);
    }
}
function process_request($op) {
    $bad=__('Object cache settings could not be changed. Check the current connection and try again.','thinkio-labs-edge-relay-cdn');
    if (!allowed() || owner()==='external') { return [false,__('An existing cache or network controls this installation. No files were changed.','thinkio-labs-edge-relay-cdn')]; }
    if ($op==='disable') {
        if (owner()!=='ours' || posted('confirm')!=='yes') { return [false,$bad]; }
        $ok=remove();
        if ($ok) { delete_user_meta(get_current_user_id(),'_edge_relay_object_test');event('disabled'); }
        return [$ok,$ok ? __('Redis disabled. WordPress will use its built-in object cache.','thinkio-labs-edge-relay-cdn') : __('Check file permissions and the Edge Relay drop-in in wp-content.','thinkio-labs-edge-relay-cdn')];
    }
    if ($op==='clear') { return clear_managed(false); }
    if ($op!=='test' && $op!=='enable') {
        return apply_filters('edge_relay_object_command',[false,$bad],$op);
    }
    if (!driver() || state()==='paused') { return [false,$bad]; }
    if ($op==='test') {
        delete_user_meta(get_current_user_id(),'_edge_relay_object_test');
        delete_user_meta(get_current_user_id(),'_edge_relay_object_verified');
    }
    if (!wp_is_writable(WP_CONTENT_DIR)) { return [false,__('Ask your host to allow WordPress to write to wp-content before enabling Object Cache.','thinkio-labs-edge-relay-cdn')]; }
    $user=get_current_user_id();
    $saved=get_user_meta($user,'_edge_relay_object_test',true);
    if ($op==='enable') {
        if (!ticket_valid($saved) || !hash_equals($saved['ticket'],posted('ticket'))
            || !hash_equals($saved['revision'],hash('sha256',raw_config()))) {
            return [false,__('Run the connection test again before enabling Redis.','thinkio-labs-edge-relay-cdn')];
        }
        $c=$saved['config'];
    } else {
        $c=['host'=>posted('host'),'port'=>(int)posted('port'),'db'=>(int)posted('db'),'prefix'=>posted('prefix'),'timeout'=>(float)posted('timeout'),'tls'=>posted('tls')==='yes','maxage'=>(int)posted('maxage')];
        delete_user_meta($user,'_edge_relay_object_test');
        $c['mode']=redis_mode();
        $c['codec']=posted('codec')?:'php';
        $c['compress']=posted('compress')==='yes';
        if (!in_array($c['maxage'],[0,3600,21600,86400],true) || !ctype_digit(posted('port')) || !ctype_digit(posted('db')) || !is_numeric(posted('timeout')) || !valid($c)) {
            return [false,__('Check the host, port, database, timeout and key prefix. Remote Redis requires TLS and an approved address in wp-config.php. Cluster requires database 0. Ask your host to confirm the connection mode.','thinkio-labs-edge-relay-cdn')];
        }
    }
    $ms=probe($c,$report);
    if ($op==='test') {
        update_user_meta($user,'_edge_relay_object_test',['ok'=>$ms!==false,'report'=>$report,'reset'=>get_option('edge_relay_setup_epoch',''),'profile'=>redis_profile(),'config'=>$c,'time'=>time(),'ticket'=>wp_generate_password(24,false,false),'revision'=>hash('sha256',raw_config())]);
    }
    if ($ms===false) {
        if ($op==='enable') { delete_user_meta($user,'_edge_relay_object_test'); }
        event('failed');
        return [false,__('Redis did not pass the check. Ask your host to confirm the address, permissions, credentials and TLS settings. Your current cache is unchanged.','thinkio-labs-edge-relay-cdn')];
    }
    if ($op==='test') {
        if (store()) {
            $active=config(raw_config());
            $same=true;
            foreach ($c as $key=>$v) {
                if (($active[$key]??(defaults()[$key]??null))!=$v) { $same=false;break; }
            }
            if ($same && !$report['pro']) {
                update_user_meta($user,'_edge_relay_object_verified',[redis_profile(),hash('sha256',raw_config()),time(),false]);
                return [true,__('Free caching passed. Pro report commands were limited. Keep your current connection and check permissions with your host.','thinkio-labs-edge-relay-cdn')];
            }
            if ($same) {
                update_user_meta($user,'_edge_relay_object_verified',[redis_profile(),hash('sha256',raw_config()),time()]);
                delete_user_meta($user,'_edge_relay_object_test');
                event('tested');
                return [true,__('Current settings verified. Basic caching and Pro command checks passed.','thinkio-labs-edge-relay-cdn')];
            }
        }
        event('tested');
        /* translators: %s: elapsed milliseconds. */
        return [true,sprintf(__('Connection test passed in %s ms. Review the tested settings before applying them.','thinkio-labs-edge-relay-cdn'),number_format_i18n($ms,2))];
    }
    $raw=raw_config();
    if (!hash_equals($saved['revision'],hash('sha256',$raw)) || !install()) {
        return [false,__('Could not install the drop-in safely. Check wp-content permissions, file creation support and existing object-cache.php ownership.','thinkio-labs-edge-relay-cdn')];
    }
    $c['tested_pro']=$report['pro'];$c['checked']=time();$c['profile']=redis_profile();
    $c['seed']=bin2hex(random_bytes(16)); $c['key']=bin2hex(random_bytes(32));
    if (!replace_config($raw,$c)) {
        if (!$raw && raw_config()==='' && owner()==='ours') { wp_delete_file(filename()); }
        return [false,$bad];
    }
    delete_user_meta($user,'_edge_relay_object_test');
    event('enabled');
    return [true,__('The tested settings were applied. Check the connection status below.','thinkio-labs-edge-relay-cdn')];
}
function network_admin() {
    if (!is_multisite()) { return true; }
    $plugins=(array)get_site_option('active_sitewide_plugins',[]);
    return is_super_admin() && is_main_network() && is_main_site() && current_user_can('manage_network_options') && isset($plugins['thinkio-labs-edge-relay-cdn/edge-relay.php']);
}
function allowed() {
    return network_admin() && current_user_can('manage_options') && current_user_can('install_plugins')
        && wp_is_file_mod_allowed('edge_relay_object_cache');
}
function can_clear() {
    return allowed() && owner()==='ours' && state()==='online' && store();
}
function clear_managed($dashboard) {
    if (!can_clear()) {
        return [false,__('Edge Relay needs a connected Redis Object Cache to clear objects. Check the connection and try again.','thinkio-labs-edge-relay-cdn')];
    }
    if ((!$dashboard || is_multisite()) && posted('confirm')!=='yes') {
        return [false,__('Confirm the Object Cache clear before continuing.','thinkio-labs-edge-relay-cdn')];
    }
    if (!wp_cache_flush()) {
        return [false,__('Edge Relay could not confirm the Object Cache clear. Check the Redis connection before trying again.','thinkio-labs-edge-relay-cdn')];
    }
    event('cleared');
    return [true,is_multisite()
        ? __('Object Cache cleared for all sites on this installation. Saved pages and CDN files are unchanged.','thinkio-labs-edge-relay-cdn')
        : __('Object Cache cleared for this WordPress installation. Saved pages and CDN files are unchanged.','thinkio-labs-edge-relay-cdn')];
}
function dashboard_action($disable) {
    if (!allowed() || Core\request_value('REQUEST_METHOD')!=='POST') {
        wp_die(esc_html__('Object Cache administration is unavailable.','thinkio-labs-edge-relay-cdn'),'', ['response'=>403]);
    }
    check_admin_referer($disable?'er_dashboard_disable_objects':'er_dashboard_clear_objects');
    [$ok,$message]=$disable?process('disable'):clear_managed(true);
    if ($disable && $ok) {
        $message=is_multisite()
            ? __('Object Cache disabled for all sites. To reconnect, test and enable Redis in Object Cache settings.','thinkio-labs-edge-relay-cdn')
            : __('Object Cache disabled. To reconnect, test and enable Redis in Object Cache settings.','thinkio-labs-edge-relay-cdn');
    }
    // Save the result outside Redis so it survives disconnection and outages.
    update_user_meta(get_current_user_id(),'_edge_relay_dashboard_objects',[$ok,$message,time()]);
    wp_safe_redirect(Core\general_url());
    exit;
}
add_action('admin_post_er_dashboard_clear_objects',static function(){ dashboard_action(false); });
add_action('admin_post_er_dashboard_disable_objects',static function(){ dashboard_action(true); });
function dashboard_feedback() {
    $id=get_current_user_id();
    $notice=get_user_meta($id,'_edge_relay_dashboard_objects',true);
    if (!is_array($notice)) { return; }
    delete_user_meta($id,'_edge_relay_dashboard_objects');
    if (isset($notice[0],$notice[1],$notice[2]) && $notice[2]>=time()-90) {
        Core\admin_feedback($notice[0]?'success':'error',$notice[1],'',true);
    }
}
function dashboard_disable_control() {
    // A broken connection must never prevent recovery from a managed drop-in.
    if (!allowed() || owner()!=='ours') { return; }
    $label=is_multisite()?__('Disable network Object Cache','thinkio-labs-edge-relay-cdn'):__('Disable Object Cache','thinkio-labs-edge-relay-cdn');
    Core\dashboard_open($label,is_multisite()?__('Disable Object Cache for all sites?','thinkio-labs-edge-relay-cdn'):__('Disable Object Cache?','thinkio-labs-edge-relay-cdn'));
    if (is_multisite()) {
        echo '<p><strong>'.esc_html__('This affects every site on this WordPress installation.','thinkio-labs-edge-relay-cdn').'</strong></p>';
    }
    echo '<p>'.esc_html__('WordPress will cache objects only for the current request. Edge Relay will remove its Object Cache file and saved Redis connection. Page Cache and CDN settings stay unchanged.','thinkio-labs-edge-relay-cdn').'</p>';
    echo '<p>'.esc_html__('To reconnect later, open Object Cache → Connection and test your settings again. To refresh data and keep Redis connected, use Clear Object Cache instead.','thinkio-labs-edge-relay-cdn').'</p>';
    Core\general_form('er_dashboard_disable_objects');
    if (is_multisite()) {
        submit(__('Disable Object Cache for all sites','thinkio-labs-edge-relay-cdn'),true);
    } else {
        echo '<button class="button" type="submit" name="confirm" value="yes">'.esc_html__('Confirm and disable Object Cache','thinkio-labs-edge-relay-cdn').'</button></form>';
    }
    Core\dashboard_close();
}
function clear_note($when,$window) {
    $recent=$when>0 && time()-$when<$window;
    echo '<p class="description er-since" data-er-since'.($recent?'':' hidden').'>';
    if ($recent) { echo esc_html(clear_note_text($when)); }
    echo '</p>';
}
function clear_note_text($when) {
    /* translators: %s: most recent full Object Cache clear, in the site's timezone. */
    return sprintf(__('Counting from the last clear on %s.','thinkio-labs-edge-relay-cdn'),wp_date('M j, H:i:s',$when));
}
function quick_clear() {
    echo '<form class="er-quick-clear" method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    echo '<input type="hidden" name="action" value="er_dashboard_clear_objects">';
    echo '<input type="hidden" name="_wpnonce" value="'.esc_attr(wp_create_nonce('er_dashboard_clear_objects')).'">';
    if (is_multisite()) {
        echo '<label><input type="checkbox" name="confirm" value="yes" required> '.esc_html__('All sites','thinkio-labs-edge-relay-cdn').'</label> ';
    }
    echo '<button type="submit" class="button-link" aria-label="'.esc_attr__('Clear entire Object Cache','thinkio-labs-edge-relay-cdn').'" title="'.esc_attr__('Clear cached objects and restart hit and miss counts.','thinkio-labs-edge-relay-cdn').'">'.esc_html__('Clear','thinkio-labs-edge-relay-cdn').'</button></form>';
}
function dashboard_clear_control() {
    if (!can_clear()) { return; }
    if (is_multisite()) {
        Core\dashboard_open(__('Clear network Object Cache','thinkio-labs-edge-relay-cdn'),__('Clear Object Cache for all sites?','thinkio-labs-edge-relay-cdn'));
        echo '<p>'.esc_html__('This clears cached objects and transients for every site and shared group on this installation. Page Cache and CDN files stay unchanged.','thinkio-labs-edge-relay-cdn').'</p>';
        Core\general_form('er_dashboard_clear_objects');
        submit(__('Clear Object Cache for all sites','thinkio-labs-edge-relay-cdn'),true);
        Core\dashboard_close();
        return;
    }
    Core\general_form('er_dashboard_clear_objects');
    echo '<button type="submit" class="button button-primary" title="'.esc_attr__('Clear Redis objects and cached transients for this installation. Page Cache and CDN files stay unchanged.','thinkio-labs-edge-relay-cdn').'">'.esc_html__('Clear Object Cache','thinkio-labs-edge-relay-cdn').'</button></form>';
}
add_action('admin_post_er_objects',static function(){
    if (!allowed() || Core\request_value('REQUEST_METHOD')!=='POST') { wp_die(esc_html__('Object Cache administration is unavailable.','thinkio-labs-edge-relay-cdn'),'', ['response'=>403]); }
    $op=posted('op');
    check_admin_referer('er_objects_'.$op);
    [$ok,$message]=process($op);
    update_user_meta(get_current_user_id(),'_edge_relay_object_message',[$ok,$message]);
    $tab=in_array($op,['test','enable','disable'],true)?'connection':($op==='group'?'groups':'overview');
    wp_safe_redirect(url($tab)); exit;
});
add_filter('edge_relay_settings_sections',static function($sections){
    $sections['object-cache']=[__('Object Cache','thinkio-labs-edge-relay-cdn'),['overview'=>__('Overview','thinkio-labs-edge-relay-cdn')]];
    return $sections;
});
function card() {
    $s=state();
    Core\dashboard_start('storage',__('Object Cache','thinkio-labs-edge-relay-cdn'));
    Core\dashboard_row(__('Status','thinkio-labs-edge-relay-cdn'),label($s),$s==='online'?'erd-on':'');
    Core\dashboard_row(__('Managed by','thinkio-labs-edge-relay-cdn'),$s==='external'?__('Another plugin or host','thinkio-labs-edge-relay-cdn'):(owner()==='ours'?'Edge Relay':'WordPress'));
    Core\dashboard_row(__('Storage','thinkio-labs-edge-relay-cdn'),store()?'Redis':(wp_using_ext_object_cache() && $s==='external'?__('External object cache','thinkio-labs-edge-relay-cdn'):__('Current request','thinkio-labs-edge-relay-cdn')));
    echo '</div><div class="erd-foot">';
    dashboard_disable_control();
    Core\dashboard_link(url(),__('Object Cache settings','thinkio-labs-edge-relay-cdn'));
    Core\dashboard_link(url('connection'),__('Connection','thinkio-labs-edge-relay-cdn'));
    if (has_action('edge_relay_object_report')) {
        Core\dashboard_link(url('groups'),__('Object Cache groups','thinkio-labs-edge-relay-cdn'));
        Core\dashboard_link(url('activity'),__('Activity','thinkio-labs-edge-relay-cdn'));
    } else {
        Core\dashboard_link(url().'#ero-pro',__('What does Pro add?','thinkio-labs-edge-relay-cdn'));
    }
    echo '</div></section>';
}
function start($op) {
    echo '<form method="post" class="ero-form" action="'.esc_url(admin_url('admin-post.php')).'">';
    echo '<input type="hidden" name="action" value="er_objects"><input type="hidden" name="op" value="'.esc_attr($op).'">';
    echo '<input type="hidden" name="_wpnonce" value="'.esc_attr(wp_create_nonce('er_objects_'.$op)).'">';
}
function submit($text,$confirm=false) {
    if ($confirm) {
        echo '<label class="ero-check"><input type="checkbox" name="confirm" required value="yes">'.esc_html__('I confirm this action','thinkio-labs-edge-relay-cdn').'</label>';
    }
    echo '<button class="button '.($confirm?'':'button-primary').'" type="submit">'.esc_html($text).'</button></form>';
}
function item($label,$value,$metric='') {
    echo '<div class="ero-line"><span>'.esc_html($label);
    metric_help($label);
    echo '</span><strong'.($metric?' data-er-metric="'.esc_attr($metric).'"':'').'>'.esc_html($value).'</strong></div>';
}
require_once __DIR__.'/redis-help.php';
function info() {
    $s=state(); $c=config(raw_config());
    $messages=[
        'online'=>__('WordPress can reuse data across requests, including visits that skip page caching.','thinkio-labs-edge-relay-cdn'),
        'off'=>__('Start with a connection test. A successful test does not enable caching until you confirm it.','thinkio-labs-edge-relay-cdn'),
        'external'=>__('Another plugin or hosting provider manages the object cache. Edge Relay will not replace, change or flush it.','thinkio-labs-edge-relay-cdn'),
        'network'=>__('Only a super administrator on the main site can manage the network connection. Network activate Edge Relay first.','thinkio-labs-edge-relay-cdn'),
        'paused'=>__('The emergency switch EDGE_RELAY_REDIS_DISABLED is set. WordPress uses its built-in cache.','thinkio-labs-edge-relay-cdn'),
        'missing'=>__('Ask your host to enable PhpRedis or PHP stream sockets. Object Cache also needs a Redis server.','thinkio-labs-edge-relay-cdn'),
        'offline'=>__('Redis is unavailable. WordPress is using request memory. Edge Relay will retry on the next request with a fresh cache namespace.','thinkio-labs-edge-relay-cdn')
    ];
    echo '<section class="ero-box"><div class="ero-title"><h2>'.esc_html__('Object Cache summary','thinkio-labs-edge-relay-cdn').'</h2>';
    Core\field_help(__('Connection status','thinkio-labs-edge-relay-cdn'),__('Connected means WordPress is using Redis on this request. If you see Offline, check availability with your host before changing settings.','thinkio-labs-edge-relay-cdn'));
    echo '</div><p><span class="ero-status '.($s==='online'?'ero-on':'').'">'.esc_html(label($s)).'</span></p><p>'.esc_html($messages[$s]).'</p>';
    item(__('Site','thinkio-labs-edge-relay-cdn'),wp_parse_url(home_url(),PHP_URL_HOST));
    if (driver()) { item(__('PHP client','thinkio-labs-edge-relay-cdn'),prefer_native()?'PhpRedis '.phpversion('redis'):'Predis 2.4.1'); }
    if ($c && owner()==='ours' && network_admin()) {
        item(__('Server','thinkio-labs-edge-relay-cdn'),$c['host'].':'.$c['port']);
        item(__('Database','thinkio-labs-edge-relay-cdn'),$c['db']);
        item(__('Key prefix','thinkio-labs-edge-relay-cdn'),$c['prefix']);
    }
    if (store()) {
        $client=store()->connection();
        try {
            $meta=method_exists($client,'info') ? $client->info('server') : [];
            if (isset($meta['redis_version'])) { item(__('Redis version','thinkio-labs-edge-relay-cdn'),$meta['redis_version']); }
        } catch (\Throwable $ignored) { /* Managed servers can restrict INFO. */ }
        finally { $client->clearLastError(); }
        item(__('Connection time','thinkio-labs-edge-relay-cdn'),number_format_i18n(store()->latency,2).' ms');
        $stats=store()->measurements();
        item(__('Redis hits this request','thinkio-labs-edge-relay-cdn'),number_format_i18n(array_sum(array_column($stats,0))),'hits');
        item(__('Redis misses this request','thinkio-labs-edge-relay-cdn'),number_format_i18n(array_sum(array_column($stats,1))),'misses');
        if (allowed()) {
            echo '<details><summary>'.esc_html__('Clear Object Cache','thinkio-labs-edge-relay-cdn').'</summary><p>'.esc_html__('Clear Redis objects for this WordPress installation, including cached transients. On Multisite this includes every site and shared network groups. Saved pages and CDN files stay unchanged.','thinkio-labs-edge-relay-cdn').'</p>';
            start('clear');submit(__('Clear Object Cache','thinkio-labs-edge-relay-cdn'),true);echo '</details>';
        }
    }
    echo '<p><a href="'.esc_url(url('connection')).'">'.esc_html__('Connection settings','thinkio-labs-edge-relay-cdn').' →</a></p></section>';
}
function settings() {
    echo '<section class="ero-box"><div class="ero-title"><h2>'.esc_html__('Connection settings','thinkio-labs-edge-relay-cdn').'</h2>';
    Core\field_help(__('Connection settings','thinkio-labs-edge-relay-cdn'),__('Run the check before enabling Object Cache. For a single local server start with the defaults. Applying different settings starts a new cache.','thinkio-labs-edge-relay-cdn'));
    echo '</div>';
    if (!allowed() || owner()==='external') {
        echo '<p>'.esc_html__('Read only. Ask your administrator to check plugin installation rights, network activation and ownership of wp-content/object-cache.php.','thinkio-labs-edge-relay-cdn').'</p></section>'; return;
    }
    $test=get_user_meta(get_current_user_id(),'_edge_relay_object_test',true);
    $ready=ticket_valid($test);
    $c=($ready ? $test['config'] : config(raw_config()))+defaults();
    if (!$ready && (redis_mode()!=='single' || defined('EDGE_RELAY_REDIS_HOST') || $c['mode']!==redis_mode())) {
        foreach (['mode','host','port','tls'] as $key) { $c[$key]=defaults()[$key]; }
    }
    if (redis_mode()==='cluster') { $c['db']=0; }
    if (defined('EDGE_RELAY_REDIS_PORT') && redis_mode()==='single') { $c['port']=(int)EDGE_RELAY_REDIS_PORT; }
    $ages=[0=>__('Default','thinkio-labs-edge-relay-cdn'),3600=>__('1 hour','thinkio-labs-edge-relay-cdn'),21600=>__('6 hours','thinkio-labs-edge-relay-cdn'),86400=>__('24 hours','thinkio-labs-edge-relay-cdn')];
    if ($ready && driver() && state()!=='paused') {
        if (empty($test['report']['pro'])) { echo '<p>'.esc_html__('Only the Free caching checks passed. Pro reports are limited on this connection.','thinkio-labs-edge-relay-cdn').'</p>'; }
        echo '<div class="ero-tested"><strong>'.esc_html__('Basic caching test passed','thinkio-labs-edge-relay-cdn').'</strong><p>'.esc_html(($c['tls']?'TLS':'TCP').' · '.$c['host'].':'.$c['port'].' · DB '.$c['db'].' · '.$c['prefix'].' · '.$c['timeout'].' s · '.$ages[$c['maxage']].' · '.strtoupper($c['codec']).($c['compress']?' + zlib':'')).'</p>';
        start('enable');echo '<input type="hidden" name="ticket" value="'.esc_attr($test['ticket']).'">';
        submit(owner()==='ours'?__('Apply tested settings','thinkio-labs-edge-relay-cdn'):__('Enable Object Cache','thinkio-labs-edge-relay-cdn'));echo '</div>';
    }
    connection_form($c,$ages);
    if (owner()==='ours') {
        echo '<details><summary>'.esc_html__('Disable Object Cache','thinkio-labs-edge-relay-cdn').'</summary><p>'.esc_html__('Remove only the matching Edge Relay drop-in and return to WordPress request caching.','thinkio-labs-edge-relay-cdn').'</p>';
        start('disable');submit(__('Disable Object Cache','thinkio-labs-edge-relay-cdn'),true);echo '</details>';
    }
    echo '</section>';
}
function screen() {
    $tabs=apply_filters('edge_relay_object_views',['overview'=>__('Overview','thinkio-labs-edge-relay-cdn'),'connection'=>__('Connection','thinkio-labs-edge-relay-cdn')]);
    $view=isset($_GET['object_view']) && is_string($_GET['object_view']) ? sanitize_key(wp_unslash($_GET['object_view'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab.
    if (!isset($tabs[$view])) { $view='overview'; }
    echo '<div class="ero"><nav aria-label="'.esc_attr__('Object Cache views','thinkio-labs-edge-relay-cdn').'">';
    foreach ($tabs as $id=>$name) { echo '<a '.($view===$id?'aria-current="page"':'').' href="'.esc_url(url($id)).'">'.esc_html($name).'</a>'; }
    if (!has_action('edge_relay_object_report')) {
        echo '<a href="'.esc_url(url().'#ero-pro').'">'.esc_html__('What does Pro add?','thinkio-labs-edge-relay-cdn').'</a>';
    }
    echo '</nav>';
    readiness();
    $message=get_user_meta(get_current_user_id(),'_edge_relay_object_message',true);
    if (is_array($message) && isset($message[1])) {
        delete_user_meta(get_current_user_id(),'_edge_relay_object_message');
        Core\admin_feedback($message[0]?'success':'error',$message[1],'',true);
    }
    if ($view==='connection' || $view==='overview') {
        echo '<div class="ero-grid">';info();
        if ($view==='connection') { settings(); }
        elseif (store() && has_action('edge_relay_object_report')) { do_action('edge_relay_object_report',$view); }
        else {
            echo '<section class="ero-box">';
            if (store()) { echo '<div class="er-pulse">'; Core\widget_redis(); echo '</div>'; }
            echo '<h2>'.esc_html__('When should I use Object Cache?','thinkio-labs-edge-relay-cdn').'</h2>';
            echo '<p>'.esc_html__('Redis helps WordPress reuse data, such as posts and settings, when it builds a page. It can help on admin screens and signed-in visits.','thinkio-labs-edge-relay-cdn').'</p>';
            echo '<h3>'.esc_html__('Start with your host','thinkio-labs-edge-relay-cdn').'</h3><p>'.esc_html__('Ask whether Redis is included in your plan. If you have a server, open Connection to run the free check. You can keep using Page Cache without Redis.','thinkio-labs-edge-relay-cdn').'</p>';
            echo '<p><a class="button" href="'.esc_url(url('connection')).'">'.esc_html__('Open connection settings','thinkio-labs-edge-relay-cdn').'</a></p><hr>';
            echo '<h3>'.esc_html__('Is a public page showing old content?','thinkio-labs-edge-relay-cdn').'</h3><p>'.esc_html__('Clear the saved copy of that page first. This keeps Redis objects available.','thinkio-labs-edge-relay-cdn').'</p>';
            echo '<a href="'.esc_url(Core\page_url('cache','delivery')).'">'.esc_html__('Open Page Cache tools','thinkio-labs-edge-relay-cdn').'</a></section>';
        }
        echo '</div>';
        if ($view==='overview') {
            if (!has_action('edge_relay_object_report') || !store()) { report_preview(); }
            do_action('edge_relay_object_below');
        }
    } else { do_action('edge_relay_object_report',$view); }
    echo '</div>';
}
