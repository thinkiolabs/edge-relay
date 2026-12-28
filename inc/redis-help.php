<?php
namespace EdgeRelay\Objects;
use EdgeRelay\Suite as Core;
defined('ABSPATH') || exit;

function ticket_valid($ticket) {
    return is_array($ticket) && !empty($ticket['ok']) && isset($ticket['time'],$ticket['revision'],$ticket['profile'],$ticket['config'],$ticket['ticket'])
        && ($ticket['reset']??'')===get_option('edge_relay_setup_epoch','')
        && $ticket['time']>=time()-600 && $ticket['time']<=time() && hash_equals($ticket['profile'],redis_profile())
        && hash_equals($ticket['revision'],hash('sha256',raw_config())) && valid($ticket['config']);
}
function metric_help($label) {
    $tips=[
        __('Key prefix','thinkio-labs-edge-relay-cdn')=>__('The prefix marks keys for this installation. Keep the generated value unless the host requests another one.','thinkio-labs-edge-relay-cdn'),
        __('Site','thinkio-labs-edge-relay-cdn')=>__('This is the WordPress site you are viewing. On Multisite, ask the network administrator before changing a shared connection.','thinkio-labs-edge-relay-cdn'),
        __('PHP client','thinkio-labs-edge-relay-cdn')=>__('This is the software WordPress uses to reach Redis. A client alone does not mean the server is available. Run the compatibility check.','thinkio-labs-edge-relay-cdn'),
        __('Server','thinkio-labs-edge-relay-cdn')=>__('This is the configured address or first approved node. Confirm the address with your host before changing it.','thinkio-labs-edge-relay-cdn'),
        __('Database','thinkio-labs-edge-relay-cdn')=>__('This number identifies a Redis database. Leave it at zero unless your host assigned another one.','thinkio-labs-edge-relay-cdn'),
        __('Redis version','thinkio-labs-edge-relay-cdn')=>__('The server reports this version. Ask your hosting provider about maintenance or updates.','thinkio-labs-edge-relay-cdn'),
        __('Connection time','thinkio-labs-edge-relay-cdn')=>__('Time spent connecting during this request. Compare several visits before diagnosing a slow connection.','thinkio-labs-edge-relay-cdn'),
        __('Redis hits this request','thinkio-labs-edge-relay-cdn')=>__('A hit means Redis already had a requested value. Compare typical requests after the cache has warmed up.','thinkio-labs-edge-relay-cdn'),
        __('Redis misses this request','thinkio-labs-edge-relay-cdn')=>__('A miss means WordPress had to look elsewhere. Some misses are normal after enabling or clearing Object Cache.','thinkio-labs-edge-relay-cdn')
    ];
    if (isset($tips[$label])) { Core\field_help($label,$tips[$label]); }
}
function readiness() {
    $test=get_user_meta(get_current_user_id(),'_edge_relay_object_test',true);
    $status=state();$active=config(raw_config());
    $recent=ticket_valid($test);
    $failed=is_array($test) && ($test['reset']??'')===get_option('edge_relay_setup_epoch','') && empty($test['ok']) && ($test['time']??0)>=time()-600 && ($test['profile']??'')===redis_profile();
    $base=false;$pro=false;
    if ($status==='external') {
        $note=__('Another plugin or your host controls Object Cache. Keep it in place and ask your host about switching before buying Pro for Redis.','thinkio-labs-edge-relay-cdn');
    } elseif (!allowed() || !wp_is_writable(WP_CONTENT_DIR)) {
        $note=__('An administrator must be able to install plugins and write to wp-content. On Multisite, use the main site as a super administrator after network activation.','thinkio-labs-edge-relay-cdn');
    } elseif ($status==='paused' || !driver()) {
        $note=$status==='paused'?__('Your configuration has paused Redis. Ask your host to review EDGE_RELAY_REDIS_DISABLED.','thinkio-labs-edge-relay-cdn'):__('PHP needs either PhpRedis or stream sockets for the included Predis client. Ask your host to enable one and supply Redis.','thinkio-labs-edge-relay-cdn');
    } elseif ($failed) {
        $note=($test['report']['reason']??'')==='commands'?__('Redis responded, but the cache operations failed. Ask your host about read, write, delete, expiration and transaction permissions.','thinkio-labs-edge-relay-cdn'):__('The last test could not connect. Check the address, password, TLS and service availability with your host. Existing settings are unchanged.','thinkio-labs-edge-relay-cdn');
    } elseif ($recent) {
        $base=true;$pro=!empty($test['report']['pro']);
        $note=$pro?__('The tested connection passed the basic and Pro command checks. Apply the tested settings, then confirm Connected on the next request before purchasing.','thinkio-labs-edge-relay-cdn'):__('Basic caching works. Your server blocked or failed a reporting check. Ask your host about SCAN, STRLEN, HINCRBY, HGETALL and EXPIRE.','thinkio-labs-edge-relay-cdn');
    } elseif ($status==='online') {
        $verified=get_user_meta(get_current_user_id(),'_edge_relay_object_verified',true);
        $base=true;$pro=($active['profile']??'')===redis_profile() && !empty($active['tested_pro']) && !empty($active['checked']) && $active['checked']>=time()-86400;
        if (is_array($verified) && ($verified[0]??null)===redis_profile() && ($verified[1]??null)===hash('sha256',raw_config()) && ($verified[2]??0)>=time()-86400) { $pro=$verified[3]??true; }
        $note=$pro?__('Object Cache is running. The last Pro command check passed within 24 hours. Retest if your host changes Redis permissions.','thinkio-labs-edge-relay-cdn'):__('Basic caching is connected. Run a fresh compatibility check to confirm that Pro can read statistics and sample groups.','thinkio-labs-edge-relay-cdn');
    } elseif ($status==='offline') {
        $note=__('Redis is unreachable. WordPress is using temporary memory for each request. Ask your host to restore the service and check again.','thinkio-labs-edge-relay-cdn');
    } else {
        $note=__('Redis is a service supplied by your host. Run the free check first. A failed test can also mean that the address or permissions need attention.','thinkio-labs-edge-relay-cdn');
    }
    $ready=$base && $pro && !$recent && $status==='online';
    if ($ready) {
        echo '<section class="ero-ready ero-pass"><details><summary>'.esc_html__('Redis connected · Compatibility checks passed','thinkio-labs-edge-relay-cdn').'</summary>';
        echo '<p>'.esc_html($note).'</p><a href="'.esc_url(url('connection').'#ero-setup').'">'.esc_html__('Open connection settings','thinkio-labs-edge-relay-cdn').'</a></details></section>';
        return;
    }
    echo '<section class="ero-ready '.($ready?'ero-pass':'').'" aria-labelledby="ero-ready-title"><div><h2 id="ero-ready-title">'.esc_html__('Will Redis work on this server?','thinkio-labs-edge-relay-cdn').'</h2>';
    echo '<p>'.esc_html__('Free includes Object Cache and the last hour of Redis statistics. Pro adds history charts, group analysis and activity reports. Neither plan supplies a Redis server.','thinkio-labs-edge-relay-cdn').'</p>';
    echo '<div class="ero-verdict"><strong>'.esc_html__('Free caching','thinkio-labs-edge-relay-cdn').' · '.esc_html($base?__('Passed','thinkio-labs-edge-relay-cdn'):($failed?__('Failed','thinkio-labs-edge-relay-cdn'):__('Unverified','thinkio-labs-edge-relay-cdn'))).'</strong><strong>'.esc_html__('Pro reports','thinkio-labs-edge-relay-cdn').' · '.esc_html($pro?__('Checks passed','thinkio-labs-edge-relay-cdn'):($recent?__('Limited','thinkio-labs-edge-relay-cdn'):__('Unverified','thinkio-labs-edge-relay-cdn'))).'</strong></div>';
    echo '<p>'.esc_html($note).'</p>';
    if (!$ready) {
        echo '<strong>'.esc_html(has_action('edge_relay_object_report')
            ? __('Redis reports need a working connection and reporting permissions. Other Pro features work without Redis.','thinkio-labs-edge-relay-cdn')
            : __('Do not buy Pro for Redis until the check passes and Object Cache shows Connected.','thinkio-labs-edge-relay-cdn')).'</strong>';
    }
    echo '</div><div class="ero-steps"><a class="button" href="'.esc_url(url('connection').'#ero-setup').'">'.esc_html__('Open connection settings','thinkio-labs-edge-relay-cdn').'</a><a href="'.esc_url(Core\guide_url('object-cache-overview')).'">'.esc_html__('Read the Redis setup guide','thinkio-labs-edge-relay-cdn').'</a></div></section>';
}
function connection_form($c,$ages) {
    $mode=redis_mode();
    echo '<div id="ero-setup"><p>'.esc_html__('1. Ask your host whether Redis is included. If Redis runs on this server with standard settings, use the defaults below.','thinkio-labs-edge-relay-cdn').'</p>';
    echo '<details><summary>'.esc_html__('What should I ask my host?','thinkio-labs-edge-relay-cdn').'</summary><p>'.esc_html__('Does my plan include a Redis server for WordPress? Please confirm the address, port, database, TLS and connection type. Can you add any credentials directly to wp-config.php and confirm support for transactions, SCAN and hash commands?','thinkio-labs-edge-relay-cdn').'</p></details>';
    echo '<p>'.esc_html__('2. Run the free test. It uses temporary Redis keys and leaves caching off until you enable it.','thinkio-labs-edge-relay-cdn').'</p>';
    echo '<p>'.esc_html__('3. Apply the tested settings within ten minutes. Reload this screen and look for Connected.','thinkio-labs-edge-relay-cdn').'</p></div>';
    start('test');
    echo '<p class="ero-mode">'.esc_html__('Connection type','thinkio-labs-edge-relay-cdn').' · '.esc_html($mode==='single'?__('Single server','thinkio-labs-edge-relay-cdn'):ucfirst($mode));
    Core\field_help(__('Connection type','thinkio-labs-edge-relay-cdn'),__('Keep Single server unless your host provides Cluster or Sentinel. Your host sets those addresses in wp-config.php.','thinkio-labs-edge-relay-cdn'));
    echo '</p>';
    $fields=[
        'host'=>[__('Redis host','thinkio-labs-edge-relay-cdn'),__('The server holding your objects. Keep 127.0.0.1 only if Redis runs on the same machine. Ask your host to approve remote endpoints in wp-config.php.','thinkio-labs-edge-relay-cdn')],
        'port'=>[__('Port','thinkio-labs-edge-relay-cdn'),__('The Redis connection number. Use 6379 unless your provider gave you a different port.','thinkio-labs-edge-relay-cdn')],
        'db'=>[__('Database number','thinkio-labs-edge-relay-cdn'),__('Use the number supplied by your host. A dedicated Redis database is best. Cluster uses only database 0.','thinkio-labs-edge-relay-cdn')],
        'prefix'=>[__('Key prefix','thinkio-labs-edge-relay-cdn'),__('A label that separates sites in Redis. Keep the generated value unless your host requires a different one. Use up to 42 letters, numbers, dashes or underscores.','thinkio-labs-edge-relay-cdn')],
        'timeout'=>[__('Timeout in seconds','thinkio-labs-edge-relay-cdn'),__('The wait for one network operation. Start at 1 second. Use a value between 0.1 and 3. Raising this can slow requests during outages.','thinkio-labs-edge-relay-cdn')]
    ];
    echo '<div class="ero-fields">';
    foreach ($fields as $key=>[$title,$advice]) {
        if ($key==='db') {
            echo '</div><details class="ero-advanced"><summary>'.esc_html__('Advanced settings','thinkio-labs-edge-relay-cdn').'</summary><div class="ero-fields">';
        }
        $locked=($mode!=='single' && in_array($key,['host','port'],true)) || ($key==='db' && $mode==='cluster')
            || ($key==='host' && defined('EDGE_RELAY_REDIS_HOST')) || ($key==='port' && defined('EDGE_RELAY_REDIS_PORT'));
        echo '<div><div class="ero-label"><label for="ero-'.esc_attr($key).'">'.esc_html($title).'</label>';Core\field_help($title,$advice);
        echo '</div><input id="ero-'.esc_attr($key).'" type="text" required name="'.esc_attr($key).'" value="'.esc_attr($c[$key]).'" '.($locked?'readonly':'').'></div>';
    }
    echo '<div><div class="ero-label"><label for="ero-age">'.esc_html__('Maximum lifetime','thinkio-labs-edge-relay-cdn').'</label>';
    Core\field_help(__('Maximum lifetime','thinkio-labs-edge-relay-cdn'),__('Keep Default to respect WordPress expiry times. Objects without an expiry last up to seven days. A shorter limit increases database reads.','thinkio-labs-edge-relay-cdn'));
    echo '</div><select id="ero-age" name="maxage">';
    foreach ($ages as $n=>$age) { echo '<option value="'.esc_attr($n).'" '.selected($c['maxage'],$n,false).'>'.esc_html($age).'</option>'; }
    echo '</select></div><div><div class="ero-label"><label for="ero-codec">'.esc_html__('Serialization','thinkio-labs-edge-relay-cdn').'</label>';
    Core\field_help(__('Serialization','thinkio-labs-edge-relay-cdn'),__('This converts WordPress values into stored bytes. Keep PHP for compatibility. Use igbinary only if every PHP worker has the extension.','thinkio-labs-edge-relay-cdn'));
    echo '</div><select id="ero-codec" name="codec"><option value="php">PHP</option><option value="igbinary" '.selected($c['codec'],'igbinary',false).' '.disabled(!function_exists('igbinary_serialize'),true,false).'>igbinary</option></select></div>';
    foreach (['compress'=>[__('Compress larger objects','thinkio-labs-edge-relay-cdn'),__('Leave off initially. Zlib can save space on compressible values from 1 KiB to 8 MiB, at a cost in CPU time.','thinkio-labs-edge-relay-cdn')],
        'tls'=>[__('Use TLS','thinkio-labs-edge-relay-cdn'),__('TLS encrypts the connection. Use it for every remote Redis address. Ask your host to configure the certificate and credentials.','thinkio-labs-edge-relay-cdn')]] as $key=>[$title,$help]) {
        echo '<div class="ero-label"><label class="ero-check"><input type="checkbox" name="'.esc_attr($key).'" value="yes" '.checked((bool)$c[$key],true,false).' '.disabled($key==='compress' && !function_exists('gzcompress'),true,false).'>'.esc_html($title).'</label>';
        Core\field_help($title,$help);echo '</div>';
    }
    echo '</div><p>'.esc_html__('For remote servers, ask your host to set EDGE_RELAY_REDIS_HOST, EDGE_RELAY_REDIS_PORT and credentials in wp-config.php. Never paste passwords into this form.','thinkio-labs-edge-relay-cdn').'</p></details>';
    if (is_multisite()) { echo '<p><strong>'.esc_html__('This connection and the full Object Cache clear apply to the entire WordPress installation.','thinkio-labs-edge-relay-cdn').'</strong></p>'; }
    if (driver() && state()!=='paused') { submit(__('Test Redis compatibility','thinkio-labs-edge-relay-cdn')); } else { echo '</form>'; }
}

function report_preview() {
    $active=has_action('edge_relay_object_report');
    $sections=[
        'overview'=>[__('Hit and miss history','thinkio-labs-edge-relay-cdn'),__('Compare the last hour, 24 hours or 7 days to see how often Redis returned the data WordPress requested. Reads served from PHP memory are excluded.','thinkio-labs-edge-relay-cdn')],
        'groups'=>[__('Object Cache groups','thinkio-labs-edge-relay-cdn'),__('Search by group name and sort by estimated memory, object count or today’s hit rate. Clear one stale group while keeping the others. Sizes and counts are samples.','thinkio-labs-edge-relay-cdn')],
        'activity'=>[__('Activity and CSV export','thinkio-labs-edge-relay-cdn'),__('Review up to 100 recent events, such as connection tests and cache clears. Filter by event type or export the full retained log as a CSV file.','thinkio-labs-edge-relay-cdn')],
    ];
    echo '<section class="ero-pro" id="ero-pro" tabindex="-1" aria-labelledby="ero-pro-title">';
    echo '<h2 id="ero-pro-title">'.esc_html($active?__('Redis reports in Pro','thinkio-labs-edge-relay-cdn'):__('What does Pro add to Redis Object Cache?','thinkio-labs-edge-relay-cdn')).'</h2>';
    echo '<p>'.esc_html__('Free includes the connection test, persistent Redis caching, last-hour statistics and Clear Object Cache. Pro adds three tools to help you decide what to clear and when.','thinkio-labs-edge-relay-cdn').'</p>';
    echo '<div class="ero-reports">';
    foreach ($sections as $tab=>$text) {
        echo '<div><h3>';
        if ($active) { echo '<a href="'.esc_url(url($tab)).'">'.esc_html($text[0]).'</a>'; }
        else { echo esc_html($text[0]); }
        echo '</h3><p>'.esc_html($text[1]).'</p></div>';
    }
    echo '</div><div class="ero-requirements"><p>';
    if (!$active) {
        echo '<strong>'.esc_html__('Before buying Pro for Redis, confirm that both checks pass and Object Cache shows Connected.','thinkio-labs-edge-relay-cdn').'</strong> ';
    }
    echo esc_html__('Your host must provide Redis and allow reporting commands. Other Pro tools work without Redis.','thinkio-labs-edge-relay-cdn').'</p>';
    echo '<a class="button" href="'.esc_url(url('connection').'#ero-setup').'">'.esc_html($active?__('Open connection settings','thinkio-labs-edge-relay-cdn'):__('Check Redis before buying','thinkio-labs-edge-relay-cdn')).'</a></div></section>';
}
