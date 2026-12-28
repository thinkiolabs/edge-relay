<?php
namespace EdgeRelay\Objects;
defined('ABSPATH') || exit;

// This option is deliberately outside the cache. The drop-in runs before the plugin API is ready.
require_once __DIR__.'/redis-client.php';
const OPTION = 'edge_relay_object_boot_v1';
function config_table() {
    global $wpdb;
    // WordPress has set base_prefix, but has not selected the current blog at cache bootstrap.
    return is_multisite() ? $wpdb->base_prefix.'options' : $wpdb->options;
}
function config_name() { return is_multisite() ? 'edge_relay_network_object_boot_v1' : OPTION; }
function raw_config() {
    global $wpdb;
    $table=config_table();
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- WP base table before cache bootstrap.
    return (string) $wpdb->get_var($wpdb->prepare("SELECT option_value FROM %i WHERE option_name = %s LIMIT 1", $table, config_name()));
}
function config($raw) {
    $c = json_decode($raw, true);
    return is_array($c) && isset($c['host'],$c['port'],$c['db'],$c['prefix'],$c['timeout'],$c['tls'],$c['seed'],$c['key']) ? $c : [];
}
function replace_config($raw, $next) {
    global $wpdb;
    $json = json_encode($next);
    if ($json === false) { return false; }
    if ($raw === '') {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Atomic create, never autoload this record.
        return (bool) $wpdb->insert(config_table(), ['option_name'=>config_name(),'option_value'=>$json,'autoload'=>'no']);
    }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare and swap avoids reviving a disabled namespace.
    return 1 === $wpdb->update(config_table(), ['option_value'=>$json], ['option_name'=>config_name(), 'option_value'=>$raw]);
}
function retire($raw) {
    $c = config($raw);
    if ($c && empty($c['dirty'])) {
        $c['dirty'] = time();
        $c['seed'] = bin2hex(random_bytes(16));
        replace_config($raw, $c);
    }
}
function fail($raw) {
    $GLOBALS['edge_relay_object_offline'] = true;
    try { retire($raw); } catch (\Throwable $ignored) { /* Keep core available. */ }
}
function valid($c) {
    $host = defined('EDGE_RELAY_REDIS_HOST') ? (string) EDGE_RELAY_REDIS_HOST : '127.0.0.1';
    $port = defined('EDGE_RELAY_REDIS_PORT') ? (int) EDGE_RELAY_REDIS_PORT : 6379;
    $locked = defined('EDGE_RELAY_REDIS_PASSWORD') || defined('EDGE_RELAY_REDIS_USERNAME');
    $mode=redis_mode();
    if (($c['mode']??'single')!==$mode || !in_array($mode,['single','cluster','sentinel'],true)) { return false; }
    if ($mode!=='single' && (!redis_hosts() || $c['host'].':'.$c['port']!==redis_hosts()[0])) { return false; }
    if ($mode==='cluster' && (int)$c['db']!==0) { return false; }
    if ($mode==='sentinel' && (!redis_hosts(true) || !defined('EDGE_RELAY_REDIS_SERVICE') || !preg_match('/^[\w.-]{1,128}$/D',EDGE_RELAY_REDIS_SERVICE))) { return false; }
    if (($c['codec']??'php')!=='php' && (($c['codec']??'')!=='igbinary' || !function_exists('igbinary_serialize') || !function_exists('igbinary_unserialize'))) { return false; }
    if (!empty($c['compress']) && (!function_exists('gzcompress') || !function_exists('gzuncompress'))) { return false; }
    return !empty($c['host']) && preg_match('/^[a-zA-Z0-9._-]{1,253}$/D', $c['host'])
        && ($mode!=='single' || $c['host'] === $host || (!$locked && !defined('EDGE_RELAY_REDIS_HOST') && in_array($c['host'], ['localhost','127.0.0.1'], true)))
        && preg_match('/^[a-zA-Z0-9_-]{1,42}$/D', $c['prefix'])
        && $c['port'] > 0 && $c['port'] <= 65535 && ($mode!=='single' || (!$locked && !defined('EDGE_RELAY_REDIS_PORT')) || $port === (int) $c['port'])
        && $c['db'] >= 0 && $c['db'] <= 65535 && $c['timeout'] >= 0.1 && $c['timeout'] <= 3
        && (!redis_tls_required($c['host']) || $c['tls']);
}
function connect($c) {
    if (!valid($c) || !driver()) { throw new \RuntimeException(); }
    if (!prefer_native()) { return new Client($c); }
    $r = new \Redis();
    $target = ($c['tls'] ? 'tls://' : '') . $c['host'];
    $timeout = (float) $c['timeout'];
    // Keep sockets request-local. A failed operation must not be retried on a different database.
    if (!@$r->connect($target,(int) $c['port'],$timeout,null,0,$timeout)) { throw new \RuntimeException(); }
    if (defined('Redis::OPT_MAX_RETRIES')) { $r->setOption(\Redis::OPT_MAX_RETRIES, 0); }
    if (defined('EDGE_RELAY_REDIS_PASSWORD')) {
        $auth = defined('EDGE_RELAY_REDIS_USERNAME') ? [EDGE_RELAY_REDIS_USERNAME,EDGE_RELAY_REDIS_PASSWORD] : EDGE_RELAY_REDIS_PASSWORD;
        if (!@$r->auth($auth)) { throw new \RuntimeException(); }
    }
    if ($c['db'] && !@$r->select((int) $c['db'])) { throw new \RuntimeException(); }
    return $r;
}
function probe($c,&$report=null) {
    $report=['basic'=>false,'pro'=>false,'reason'=>'connect'];
    try {
        $start=microtime(true);
        $r=connect($c);
        if (!$r->ping()) { return false; }
        $token='er:'.$c['prefix'].':probe:'.bin2hex(random_bytes(16));
        $keys=$r instanceof Client ? $r->probe_keys($token) : [$token];
        $report['reason']='commands';
        $v=bin2hex(random_bytes(12));
        foreach ($keys as $k) {
            if (!$r->set($k,$v,['nx','ex'=>60])) { return false; }
            try {
                if ($r->get($k)!==$v || $r->mGet([$k])!==[$v] || !$r->watch($k) || $r->pTtl($k)<=0) { return false; }
                $result=$r->multi()->set($k,$v.'2',['ex'=>60])->exec();
                if (empty($result[0]) || $r->get($k)!==$v.'2' || !$r->set($k,$v,['xx','ex'=>60])) { return false; }
            } finally { $r->del($k); }
            if ($r->get($k)!==false || $r->getLastError()) { return false; }
        }
        $report=['basic'=>true,'pro'=>false,'reason'=>'metrics','nodes'=>count($keys)];
        $ms=round((microtime(true)-$start)*1000,2);
        // Probe reporting permissions separately. Clean up after each check, including partial failures.
        foreach ($keys as $k) {
            if (!$r->set($k,$v,['nx','ex'=>60])) { return $ms; }
            try {
                if ($r->strlen($k)!==strlen($v)) { return $ms; }
                if ($r instanceof Client) {
                    if (!$r->probe_scan($k)) { return $ms; }
                } else {
                    $cursor=null;$r->scan($cursor,$k,1);
                    if ($cursor===null || $r->getLastError()) { return $ms; }
                }
            } finally { $r->del($k); }
            $r->multi(2)->hIncrBy($k,'h',1)->expire($k,60);
            try {
                $reply=$r->exec();
                if (empty($reply[0]) || empty($reply[1]) || (int)($r->hGetAll($k)['h']??0)!==1 || $r->getLastError()) { return $ms; }
            } finally { $r->del($k); }
        }
        $report['pro']=true;$report['reason']='passed';
        return $ms;
    } catch (\Throwable $ignored) { return !empty($report['basic']) && isset($ms) ? $ms : false; }
}
function bootstrap() {
    $raw = '';
    try {
        $raw = raw_config();
        $c = config($raw);
        if (!$c) { return; }
        if ((defined('EDGE_RELAY_REDIS_DISABLED') && EDGE_RELAY_REDIS_DISABLED)
            || !is_readable(__DIR__.'/redis-api.php') || !is_readable(__DIR__.'/redis-store.php')) { fail($raw); return; }
        $start = microtime(true);
        $r = connect($c);
        if (!$r->ping()) { throw new \RuntimeException(); }
        if (!empty($c['dirty'])) {
            // A writer may have updated WordPress while Redis was unreachable. Never reuse its old keys.
            unset($c['dirty']);
            $c['seed'] = bin2hex(random_bytes(16));
            if (!replace_config($raw,$c)) { return; }
            $raw = json_encode($c);
        }
        require_once ABSPATH . WPINC . '/class-wp-object-cache.php';
        require_once __DIR__.'/redis-store.php';
        $GLOBALS['edge_relay_object_instance'] = new Store($r, $c, $raw, $start);
        require_once __DIR__.'/redis-api.php';
    } catch (\Throwable $ignored) { fail($raw); }
}
