<?php
namespace EdgeRelay\Objects;
defined('ABSPATH') || exit;

/** WordPress keeps its normal request-local cache. Redis is the optional second level. */
final class Store extends \WP_Object_Cache {
    private $max_age, $redis, $raw, $secret, $root, $space, $versions = [], $volatile = [], $stats = [];
    public $latency;
    private $site=0,$codec,$compress,$by_site=[];
    private $cleared = false, $clear_time, $counter_tag;
    public function __construct($redis, $config, $raw, $start) {
        parent::__construct();
        $this->redis = $redis;
        $this->site=is_multisite()?(int)get_current_blog_id():0;
        $this->codec=$config['codec']??'php';
        $this->compress=!empty($config['compress']);
        $this->raw = $raw;
        $this->max_age = (int)($config['maxage'] ?? 0);
        $this->secret = $config['key'];
        $this->root = 'er:'.$config['prefix'].':'.$config['seed'].':';
        $generation = $this->generation($this->root.'v');
        $this->space = $this->root.$generation.':';
        $this->counter_tag = ':'.$generation;
        $this->latency = round(1000*(microtime(true)-$start),2);
    }
    public function __debugInfo() { return ['online'=>$this->online(),'latency'=>$this->latency]; }
    public function online() { return (bool)$this->redis; }
    // Do not write the clearing request itself into the new measurement period.
    public function measurements() { return $this->cleared ? [] : $this->stats; }
    public function counter_tag() { return $this->counter_tag; }
    // Only report screens read this marker. It is shared by all sites on this installation.
    public function last_clear() {
        if (null === $this->clear_time && $this->redis) {
            try {
                $this->clear_time = (int) $this->redis->get($this->space.'cleared');
                $this->check();
            } catch (\Throwable $ignored) {
                $this->redis->clearLastError();
                $this->clear_time = -1;
            }
        }
        return (int) $this->clear_time;
    }
    public function telemetry_key() { return $this->root.(is_multisite()?'site'.$this->site.':':'').'metrics:'; }
    public function connection() { return $this->redis; }
    private function down() {
        $this->redis = null;
        fail($this->raw);
    }
    private function check() {
        if ($this->redis->getLastError()) { throw new \RuntimeException(); }
    }
    private function generation($k) {
        $v = $this->redis->get($k);
        if ($v === false) {
            $this->check();
            $v = bin2hex(random_bytes(12));
            if (!$this->redis->set($k,$v,['nx','ex'=>2592000])) { $v = $this->redis->get($k); }
        }
        if (!is_string($v) || !preg_match('/^[a-f0-9]{24}$/D',$v)) { throw new \RuntimeException(); }
        return $v;
    }
    private function group_id($group) {
        return preg_match('/^[a-zA-Z0-9_.-]{1,64}$/D',$group) ? $group : '_'.hash('sha256',$group);
    }
    public function switch_to_blog($blog_id) {
        if (is_multisite()) {
            $this->by_site[$this->site]=$this->stats;
            $this->stats=$this->by_site[(int)$blog_id]??[];
        }
        parent::switch_to_blog($blog_id);
        $this->site=(int)$blog_id;
    }
    private function site_group($group) {
        return is_multisite() && !isset($this->global_groups[$group]);
    }
    private function in_memory($key,$group) {
        return $this->_exists($this->site_group($group)?$this->site.':'.$key:$key,$group);
    }
    private function scope($group) {
        return !is_multisite()?'':($this->site_group($group)?'site'.$this->site.':':'global:');
    }
    private function prefix($group) {
        $id = $this->group_id($group);
        $scope=$this->scope($group);
        $id=$scope.$id;
        if (!isset($this->versions[$id])) {
            $this->versions[$id] = $this->generation($this->space.'v:'.$id);
        }
        return $this->space.'d:'.$id.':'.$this->versions[$id].':';
    }
    private function name($key,$group) {
        return $this->prefix($group).hash('sha256',(string)$key);
    }
    private function shared($group) { return $this->redis && empty($this->volatile[$group]); }
    public function add_non_persistent_groups($groups) {
        foreach ((array)$groups as $g) { $this->volatile[$g]=true; }
    }
    private function pack_value($name,$data) {
        $s=$this->codec==='igbinary' ? igbinary_serialize($data) : serialize($data);
        if (!is_string($s)) { throw new \RuntimeException(); }
        if ($this->codec==='igbinary') { $s="\x01".$s; }
        if ($this->compress && strlen($s)>=1024 && strlen($s)<=8388608) {
            $compressed=gzcompress($s,3);
            if (is_string($compressed) && strlen($compressed)+1<strlen($s)) { $s="\x02".$compressed; }
        }
        return hash_hmac('sha256',$name."\0".$s,$this->secret).$s;
    }
    private function unpack_value($name,$raw,&$valid) {
        $valid = false;
        if (!is_string($raw) || strlen($raw)<66) { return false; }
        $s = substr($raw,64);
        if (!hash_equals(hash_hmac('sha256',$name."\0".$s,$this->secret),substr($raw,0,64))) { return false; }
        // Only the installation that signed this key/value pair can write PHP object payloads.
        if ($s[0]==="\x02") {
            if (!function_exists('gzuncompress')) { return false; }
            $s=@gzuncompress(substr($s,1),8388608);
            if (!is_string($s) || $s==='') { return false; }
        }
        if ($s[0]==="\x01") {
            if (!function_exists('igbinary_unserialize')) { return false; }
            $value=igbinary_unserialize(substr($s,1));
            $valid=!($value instanceof \__PHP_Incomplete_Class);
            return $valid?$value:false;
        }
        $value = @unserialize($s); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
        if (($value === false && $s !== 'b:0;') || $value instanceof \__PHP_Incomplete_Class) { return false; }
        $valid = true;
        return $value;
    }
    private function record($group,$hit) {
        $id=$this->group_id($group);
        if (!isset($this->stats[$id]) && count($this->stats)>=128) { $id='other'; }
        if (!isset($this->stats[$id])) { $this->stats[$id]=[0,0]; }
        ++$this->stats[$id][$hit ? 0 : 1];
    }
    public function get($key,$group='default',$force=false,&$found=null) {
        $group = $group ?: 'default';
        if (!$this->is_valid_key($key)) { $found=false; return false; }
        if (!$this->shared($group) || (!$force && $this->in_memory($key,$group))) {
            return parent::get($key,$group,false,$found);
        }
        try {
            $name = $this->name($key,$group);
            $raw = $this->redis->get($name);
            $this->check();
            return $this->receive($name,$raw,$key,$group,$found);
        } catch (\Throwable $ignored) {
            $this->down();
            return parent::get($key,$group,false,$found);
        }
    }
    private function receive($name,$raw,$key,$group,&$found) {
        $data = $this->unpack_value($name,$raw,$found);
        $this->record($group,$found);
        if (!$found) {
            parent::delete($key,$group);
            ++$this->cache_misses;
            return false;
        }
        parent::set($key,$data,$group);
        ++$this->cache_hits;
        return $data;
    }
    public function get_multiple($keys,$group='default',$force=false) {
        $group=$group ?: 'default';
        if (!$this->shared($group)) { return parent::get_multiple($keys,$group,$force); }
        $out=[]; $names=[];
        try {
            foreach ($keys as $key) {
                if (!$this->is_valid_key($key)) { continue; }
                if (!$force && $this->in_memory($key,$group)) { $out[$key]=parent::get($key,$group); }
                else { $out[$key]=false; $names[$key]=$this->name($key,$group); }
            }
            foreach (array_chunk($names,200,true) as $batch) {
                $values=$this->redis->mGet(array_values($batch));
                if (!is_array($values) || count($values)!==count($batch)) { throw new \RuntimeException(); }
                $i=0;
                foreach ($batch as $key=>$name) { $out[$key]=$this->receive($name,$values[$i++],$key,$group,$found); }
            }
            return $out;
        } catch (\Throwable $ignored) { $this->down(); return parent::get_multiple($keys,$group,false); }
    }
    private function write($key,$data,$group,$expire,$condition) {
        if (!$this->is_valid_key($key)) { return false; }
        $group=$group ?: 'default';
        if ($this->shared($group)) {
            try {
                $name=$this->name($key,$group);
                $ttl=(int)$expire>0 ? (int)$expire : 604800;
                $args=['ex'=>$this->max_age ? min($ttl,$this->max_age) : $ttl];
                if ($condition) { $args[]=$condition; }
                $ok=$this->redis->set($name,$this->pack_value($name,$data),$args);
                $this->check();
                if (!$ok) {
                    if (!$condition) { throw new \RuntimeException(); }
                    parent::delete($key,$group);
                    return false;
                }
                return parent::set($key,$data,$group,$expire);
            } catch (\Throwable $ignored) { $this->down(); }
        }
        if ($condition==='nx' && $this->in_memory($key,$group)) { return false; }
        if ($condition==='xx' && !$this->in_memory($key,$group)) { return false; }
        return parent::set($key,$data,$group,$expire);
    }
    public function add($key,$data,$group='default',$expire=0) {
        return !wp_suspend_cache_addition() && $this->write($key,$data,$group,$expire,'nx');
    }
    public function replace($key,$data,$group='default',$expire=0) { return $this->write($key,$data,$group,$expire,'xx'); }
    public function set($key,$data,$group='default',$expire=0) { return $this->write($key,$data,$group,$expire,''); }
    public function delete($key,$group='default',$deprecated=false) {
        if (!$this->is_valid_key($key)) { return false; }
        $group=$group ?: 'default';
        $local=parent::delete($key,$group);
        if ($this->shared($group)) {
            try {
                $removed=$this->redis->del($this->name($key,$group));
                $this->check();
                if ($removed===false) { throw new \RuntimeException(); }
                return (bool)$removed;
            } catch (\Throwable $ignored) { $this->down(); }
        }
        return $local;
    }
    private function adjust($key,$delta,$group) {
        if (!$this->is_valid_key($key)) { return false; }
        $group=$group ?: 'default';
        if (!$this->shared($group)) { return parent::incr($key,$delta,$group); }
        $r=$this->redis;
        try {
            $name=$this->name($key,$group);
            for ($i=0;$i<5;$i++) {
                if (!$r->watch($name)) { throw new \RuntimeException(); }
                $old=$this->unpack_value($name,$r->get($name),$found);
                if (!$found) { $r->unwatch(); $this->check(); parent::delete($key,$group); return false; }
                $val=max(0,(is_numeric($old)?(int)$old:0)+(int)$delta);
                $ttl=$r->pTtl($name);
                if ($ttl<1) { $r->unwatch(); return false; }
                $res=$r->multi()->set($name,$this->pack_value($name,$val),['px'=>$ttl])->exec();
                $this->check();
                if ($res===false) { continue; }
                if (empty($res[0])) { throw new \RuntimeException(); }
                parent::set($key,$val,$group);
                return $val;
            }
            parent::delete($key,$group);
        } catch (\Throwable $ignored) { $this->down(); }
        return false;
    }
    public function incr($key,$offset=1,$group='default') { return $this->adjust($key,(int)$offset,$group); }
    public function decr($key,$offset=1,$group='default') { return $this->adjust($key,-(int)$offset,$group); }
    public function flush_runtime() { return parent::flush(); }
    public function flush() {
        parent::flush();
        if (!$this->redis) { return false; }
        try {
            $v=bin2hex(random_bytes(12));
            // Prepare the marker before publishing the new generation. Older requests
            // finish under their own tag, even if both clears happen in the same minute.
            $now=time();
            if (!$this->redis->set($this->root.$v.':cleared',(string)$now,['ex'=>2592000])
                || !$this->redis->set($this->root.'v',$v,['ex'=>2592000])) {
                $this->redis->clearLastError();
                return false;
            }
            $this->space=$this->root.$v.':';
            $this->counter_tag=':'.$v;
            $this->versions=[];
            $this->stats=$this->by_site=[];
            $this->cache_hits=$this->cache_misses=0;
            $this->cleared=true;
            $this->clear_time=$now;
            return true;
        } catch (\Throwable $ignored) { $this->down(); return false; }
    }
    public function flush_group($group) {
        $group=$group ?: 'default';
        parent::flush_group($group);
        if (!$this->shared($group)) { return (bool)$this->redis; }
        try {
            $id=$this->scope($group).$this->group_id($group);
            $v=bin2hex(random_bytes(12));
            if (!$this->redis->set($this->space.'v:'.$id,$v,['ex'=>2592000])) { throw new \RuntimeException(); }
            $this->versions[$id]=$v;
            return true;
        } catch (\Throwable $ignored) { $this->down(); return false; }
    }
    /** Only on the admin screen. Bound SCAN work even on a large shared Redis server. */
    public function sample() {
        if (!$this->redis) { return null; }
        $r=$this->redis; $iterator=null; $keys=[]; $loops=0; $groups=[];
        try {
            $scope=is_multisite()?'site'.$this->site.':':'';
            $prefix=$this->space.'d:'.$scope;
            do {
                $items=$r->scan($iterator,$prefix.'*',150);
                $this->check();
                if ($items===false && $iterator===null) { return null; }
                foreach ((array)$items as $name) {
                    if (!is_string($name) || strpos($name,$prefix)!==0) { continue; }
                    $parts=explode(':',substr($name,strlen($prefix)));
                    if (count($parts)!==3 || !preg_match('/^[a-zA-Z0-9_.-]{1,65}$/D',$parts[0])) { continue; }
                    $keys[$name]=$parts[0];
                }
            } while ($iterator && ++$loops<10 && count($keys)<800);
            $partial=(bool)$iterator || count($keys)>800;
            $keys=array_slice($keys,0,800,true);
            if ($keys) {
                $ids=array_unique(array_values($keys));
                $tokens=$r->mGet(array_map(function($id) use ($scope){return $this->space.'v:'.$scope.$id;},array_values($ids)));
                if (!is_array($tokens)) { return null; }
                $versions=array_combine(array_values($ids),$tokens);
                $pipe=$r->multi($r instanceof Client ? 2 : \Redis::PIPELINE);
                foreach ($keys as $name=>$id) { $pipe->strlen($name); }
                $sizes=$pipe->exec();
                if (!is_array($sizes)) { return null; }
                $i=0;
                foreach ($keys as $name=>$id) {
                    $size=$sizes[$i++]??0;
                    if (!$size || strpos($name,$prefix.$id.':'.$versions[$id].':')!==0) { continue; }
                    if (!isset($groups[$id])) { $groups[$id]=[0,0]; }
                    ++$groups[$id][0]; $groups[$id][1]+=$size;
                }
            }
            uasort($groups,static function($a,$b){return $b[1]<=>$a[1];});
            return ['partial'=>$partial,'groups'=>$groups];
        } catch (\Throwable $ignored) { return null; }
        finally { if ($r->getLastError()) { $r->clearLastError(); } }
    }
}
