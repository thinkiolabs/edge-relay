<?php
namespace EdgeRelay\Objects;
defined('ABSPATH') || exit;

function redis_mode() {
    return defined('EDGE_RELAY_REDIS_MODE') ? (string)EDGE_RELAY_REDIS_MODE : 'single';
}
function prefer_native() {
    return redis_mode()==='single' && (!defined('EDGE_RELAY_REDIS_CLIENT') || EDGE_RELAY_REDIS_CLIENT!=='predis')
        && class_exists('Redis',false) && method_exists('Redis','connect');
}
function driver() {
    return prefer_native() || (function_exists('stream_socket_client') && is_readable(dirname(__DIR__).'/vendor/predis/src/Client.php'));
}
function redis_hosts($sentinel=false) {
    $value=$sentinel ? (defined('EDGE_RELAY_REDIS_SENTINELS')?EDGE_RELAY_REDIS_SENTINELS:[]) : (defined('EDGE_RELAY_REDIS_NODES')?EDGE_RELAY_REDIS_NODES:[]);
    if (!is_array($value) || !$value || count($value)>32) { return []; }
    foreach ($value as $addr) {
        if (!is_string($addr) || !preg_match('/^([a-zA-Z0-9._-]{1,253}):([0-9]{1,5})$/D',$addr,$m)
            || (int)$m[2]<1 || (int)$m[2]>65535) { return []; }
    }
    return array_values(array_unique($value));
}
function redis_tls_required($host) {
    $list=redis_mode()==='single' ? [$host] : array_merge(redis_hosts(),redis_mode()==='sentinel'?redis_hosts(true):[]);
    foreach ($list as $name) {
        if (!in_array(explode(':',$name)[0],['127.0.0.1','localhost'],true)) { return true; }
    }
    return false;
}
function redis_profile() {
    // Non-secret profile changes invalidate outstanding setup tickets.
    return hash('sha256',json_encode([redis_mode(),redis_hosts(),redis_hosts(true),defined('EDGE_RELAY_REDIS_SERVICE')?EDGE_RELAY_REDIS_SERVICE:'',prefer_native(),is_multisite(),get_current_blog_id()]));
}
function load_predis() {
    static $registered=false;
    if (!$registered) {
        spl_autoload_register(static function($name){
            if (strpos($name,'EdgeRelayPredis\\')!==0 || !preg_match('/^[a-zA-Z0-9_\\\\]+$/D',$name)) { return; }
            $file=dirname(__DIR__).'/vendor/predis/src/'.str_replace('\\','/',substr($name,16)).'.php';
            if (is_readable($file)) { require_once $file; }
        });
        $registered=true;
    }
}

final class Redirection extends \RuntimeException {
    public $parts;

}
/** A request-local adapter. Only addresses in wp-config may receive cluster or Sentinel credentials. */
final class Client {
    private $cfg,$clients=[],$primary,$ranges=[],$slots,$overrides=[],$primaries=[],$queue=[],$batch=false,$watching;
    public function __debugInfo(){return ['mode'=>redis_mode()];}
    public function __construct($cfg) {
        load_predis();
        $this->cfg=$cfg;
        if (redis_mode()==='cluster') {
            $this->slots=new \EdgeRelayPredis\Cluster\RedisStrategy();
            $this->discover();
        } elseif (redis_mode()==='sentinel') {
            $this->sentinel();
        } else { $this->primary=$cfg['host'].':'.$cfg['port']; }
    }
    private function client($addr,$sentinel=false) {
        $index=($sentinel?'monitor:':'data:').$addr;
        if (isset($this->clients[$index])) { return $this->clients[$index]; }
        if (redis_mode()!=='single' && !in_array($addr,redis_hosts($sentinel),true)) { throw new \RuntimeException(); }
        [$host,$port]=explode(':',$addr);
        $p=['scheme'=>$this->cfg['tls']?'tls':'tcp','host'=>$host,'port'=>(int)$port,'timeout'=>(float)$this->cfg['timeout'],
            'read_write_timeout'=>(float)$this->cfg['timeout'],'persistent'=>false,
            'ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$host]];
        $pre=$sentinel?'EDGE_RELAY_REDIS_SENTINEL_':'EDGE_RELAY_REDIS_';
        foreach (['username','password'] as $field) {
            $key=$pre.strtoupper($field);
            if (defined($key)) { $p[$field]=(string)constant($key); }
        }
        if (!$sentinel && $this->cfg['db']) { $p['database']=(int)$this->cfg['db']; }
        $client=new \EdgeRelayPredis\Client($p);
        @$client->connect(); // Stream TLS failures raise a handled connection exception.
        return $this->clients[$index]=$client;
    }
    private function send($client,$args) {
        $result=$client->executeRaw($args,$error);
        if ($error) {
            if (preg_match('/^(MOVED|ASK) (\d+) ([a-zA-Z0-9._-]+:\d+)$/D',(string)$result,$match)) { $redirect=new Redirection(); $redirect->parts=$match; throw $redirect; }
            throw new \RuntimeException();
        }
        return $result;
    }
    private function sentinel() {
        foreach (array_slice(redis_hosts(true),0,3) as $node) {
            try {
                $v=$this->send($this->client($node,true),['SENTINEL','get-master-addr-by-name',EDGE_RELAY_REDIS_SERVICE]);
                if (!is_array($v) || count($v)!==2) { continue; }
                $addr=$v[0].':'.$v[1];
                $role=$this->send($this->client($addr),['ROLE']);
                if (($role[0]??'')==='master') { $this->primary=$addr;return; }
            } catch (\Throwable $ignored) { continue; }
        }
        throw new \RuntimeException();
    }
    private function discover() {
        foreach (array_slice(redis_hosts(),0,3) as $node) {
            try {
                $rows=$this->send($this->client($node),['CLUSTER','SLOTS']);
                if (!is_array($rows) || !$rows || count($rows)>16384) { continue; }
                $map=[];$targets=[];
                foreach ($rows as $slot) {
                    if (!isset($slot[0],$slot[1],$slot[2][1])) { throw new \RuntimeException(); }
                    $host=empty($slot[2][0]) ? explode(':',$node)[0] : $slot[2][0];
                    $addr=$host.':'.$slot[2][1];
                    if (!in_array($addr,redis_hosts(),true)) { throw new \RuntimeException(); }
                    $map[(int)$slot[0]]=[(int)$slot[1],$addr]; $targets[$addr]=true;
                }
                ksort($map,SORT_NUMERIC); $start=0;
                foreach ($map as $from=>[$to,$unused]) {
                    if ($from!==$start || $to<$from || $to>16383) { throw new \RuntimeException(); }
                    $start=$to+1;
                }
                if ($start!==16384) { continue; }
                $this->ranges=$map;$this->primaries=array_keys($targets);$this->primary=$this->primaries[0];return;
            } catch (\Throwable $ignored) { continue; }
        }
        throw new \RuntimeException();
    }
    private function address($key) {
        if (!$this->slots) { return $this->primary; }
        $id=$this->slots->getSlotByKey($key);
        if (isset($this->overrides[$id])) { return $this->overrides[$id]; }
        foreach ($this->ranges as [$end,$addr]) { if ($id<=$end) { return $addr; } }
        throw new \RuntimeException();
    }
    public function probe_keys($prefix) {
        if (!$this->slots) { return [$prefix]; }
        $keys=[];
        for ($i=0;$i<4096 && count($keys)<count($this->primaries);$i++) {
            $k=$prefix.':'.$i;$keys[$this->address($k)]=$k;
        }
        if (count($keys)!==count($this->primaries)) { throw new \RuntimeException(); }
        return array_values($keys);
    }
    private function run($args) {
        $addr=$this->address($args[1]);
        if ($this->batch) { $this->order[]=[$addr,count($this->queue[$addr]??[])];$this->queue[$addr][]=$args;return $this; }
        try { return $this->send($this->client($addr),$args); }
        catch (Redirection $error) {
            $m=$error->parts;
            if (!$this->slots || $this->watching
                || (int)$m[2]!==$this->slots->getSlotByKey($args[1])) { throw $error; }
            $client=$this->client($m[3]);
            if ($m[1]==='ASK') { $this->send($client,['ASKING']); }
            else { $this->overrides[(int)$m[2]]=$m[3]; }
            return $this->send($client,$args);
        }
    }
    public function getLastError(){return null;}
    public function clearLastError(){return true;}
    public function ping(){return $this->send($this->client($this->primary),['PING'])==='PONG';}
    public function get($k){return $this->run(['GET',$k])??false;}
    public function del($k){return $this->run(['DEL',$k]);}
    public function pTtl($k){return $this->run(['PTTL',$k]);}
    public function hIncrBy($k,$f,$n){return $this->run(['HINCRBY',$k,$f,$n]);}
    public function expire($k,$n){return $this->run(['EXPIRE',$k,$n]);}
    public function strlen($k){return $this->run(['STRLEN',$k]);}
    public function hGetAll($k){
        if ($this->batch) { return $this->run(['HGETALL',$k]); }
        $list=$this->run(['HGETALL',$k]);$out=[];
        for ($i=0;$i<count($list);$i+=2) { $out[$list[$i]]=$list[$i+1]; }
        return $out;
    }
    public function set($k,$v,$options=[]) {
        $args=['SET',$k,$v];
        foreach ($options as $n=>$value) {
            if (is_int($n)) { $args[]=strtoupper($value); }
            else { $args[]=strtoupper($n);$args[]=$value; }
        }
        if ($this->watching) { $this->queue=[$args];return $this; }
        return $this->run($args)==='OK';
    }
    public function watch($key){
        $this->watching=$this->client($this->address($key));
        return $this->send($this->watching,['WATCH',$key])==='OK';
    }
    public function unwatch(){
        $r=$this->watching;$this->watching=null;
        return $this->send($r,['UNWATCH'])==='OK';
    }
    public function multi($mode=1){
        $this->order=[];$this->queue=[];$this->batch=($mode===2);return $this;
    }
    public function exec(){
        if (!$this->batch) {
            $r=$this->watching;$this->watching=null;
            $this->send($r,['MULTI']);
            $this->send($r,$this->queue[0]);
            $out=$this->send($r,['EXEC']);
            if ($out===null) { return false; }
            if ((string)($out[0]??'')!=='OK') { throw new \RuntimeException(); }
            return [true];
        }
        $this->batch=false;$values=[];$queued=$this->queue;$this->queue=[];
        foreach ($queued as $addr=>$list) {
            $pipe=$this->client($addr)->pipeline();
            foreach ($list as $command) { $pipe->executeCommand(new \EdgeRelayPredis\Command\RawCommand($command[0],array_slice($command,1))); }
            $values[$addr]=$pipe->execute();
        }
        $ordered=[];
        foreach ($this->order as [$addr,$index]) {
            $val=$values[$addr][$index];
            if ($queued[$addr][$index][0]==='HGETALL') {
                $pairs=[];
                for ($i=0;$i<count($val);$i+=2) { $pairs[$val[$i]]=$val[$i+1]; }
                $val=$pairs;
            }
            $ordered[]=$val;
        }
        $this->order=[];
        return $ordered;
    }
    private $order=[];
    public function mGet($keys) {
        if (!$keys) { return []; }
        if (!$this->slots) { $out=$this->run(array_merge(['MGET'],$keys)); }
        else {
            // Single-key pipelined GETs avoid CROSSSLOT for arbitrary WordPress key lists.
            $this->multi(2);
            foreach ($keys as $k) { $this->run(['GET',$k]); }
            $out=$this->exec();
        }
        return array_map(static function($value){return $value??false;},$out);
    }
    public function probe_scan($key) {
        $result=$this->send($this->client($this->address($key)),['SCAN',0,'MATCH',$key,'COUNT',1]);
        return is_array($result) && isset($result[0]) && is_array($result[1]??null);
    }
    public function scan(&$cursor,$pattern,$count) {
        $nodes=$this->primaries?:[$this->primary];
        [$i,$offset]=is_array($cursor)?$cursor:[0,0];
        $result=$this->send($this->client($nodes[$i]),['SCAN',$offset,'MATCH',$pattern,'COUNT',$count]);
        if (!is_array($result) || !is_array($result[1]??null)) { throw new \RuntimeException(); }
        if ((string)$result[0]==='0') { $cursor=isset($nodes[$i+1])?[$i+1,0]:0; }
        else { $cursor=[$i,$result[0]]; }
        return $result[1];
    }
}
