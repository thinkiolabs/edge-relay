<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function activity_public_ip($ip) {
    if (!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)) { return false; }
    if (defined('FILTER_FLAG_GLOBAL_RANGE') && !filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_GLOBAL_RANGE)) { return false; }
    if (strpos($ip,':') !== false) {
        return (bool) preg_match('/^[23][a-f0-9]{3}:/i',$ip) && !preg_match('/^(?:2001:(?:db8|0|2|10|20):|2002:|3fff:)/i',$ip);
    }
    return !preg_match('/^(?:0|10|127|22[4-9]|23\d|24\d|25[0-5]|100\.(?:6[4-9]|[7-9]\d|1[01]\d|12[0-7])|192\.0\.[02]|192\.88\.99|198\.1[89]|198\.51\.100|203\.0\.113)\./',$ip);
}

function activity_dns_identity($ip) {
    $host = function_exists('gethostbyaddr') ? @gethostbyaddr($ip) : '';
    $host = is_string($host) ? strtolower(rtrim($host,'.')) : '';
    if (!$host || $host === $ip || strlen($host)>253 || !preg_match('/^[a-z0-9][a-z0-9.-]*[a-z0-9]$/D',$host)) { return ['','']; }
    $brand = '';
    if (preg_match('/\.googlebot\.com$/D',$host)) { $brand='Google'; }
    if (preg_match('/\.search\.msn\.com$/D',$host)) { $brand='Bing'; }
    if (!$brand || !function_exists('dns_get_record')) { return [$host,'']; }
    $ipv6 = strpos($ip,':')!==false;
    $rows = @dns_get_record($host.'.',$ipv6 ? DNS_AAAA : DNS_A);
    foreach ((array)$rows as $row) {
        if (address($row[$ipv6?'ipv6':'ip']??'')===$ip) { return [$host,$brand]; }
    }
    return [$host,''];
}

function activity_ip_lookup($ip) {
    $key = visitor_key($ip);
    $now = time();
    $cache = array_filter((array)get_transient('edge_relay_ip_details'),static function($entry) use ($now) {
        return is_array($entry) && ($entry['until']??0)>$now;
    });
    if (isset($cache[$key])) { return $cache[$key]; }
    [$host,$brand]=activity_dns_identity($ip);
    $response = wp_safe_remote_get('https://ipwho.is/'.$ip.'?fields=ip,success,country,connection.org,connection.isp',[
        'redirection'=>0,'timeout'=>4,'limit_response_size'=>8192,'user-agent'=>'Edge Relay IP details',
        'headers'=>['Accept'=>'application/json'],'cookies'=>[],
    ]);
    $country='';$org='';
    if (200 === wp_remote_retrieve_response_code($response)) {
        $data=json_decode(wp_remote_retrieve_body($response),true);
        if (is_array($data) && ($data['success']??false)===true && address($data['ip']??'')===$ip) {
            $country=sanitize_text_field($data['country']??'');
            $org=sanitize_text_field($data['connection']['org']??'');
            if (!$org) { $org=sanitize_text_field($data['connection']['isp']??''); }
        }
    }
    $until = $now + (($country || $org) ? DAY_IN_SECONDS : 5*MINUTE_IN_SECONDS);
    $cache[$key] = compact('country','org','host','brand','now','until');
    set_transient('edge_relay_ip_details',array_slice($cache,-64,null,true),DAY_IN_SECONDS);
    return $cache[$key];
}

function activity_ip_request() {
    if (!current_user_can('manage_options') || request_value('REQUEST_METHOD')!=='POST') { wp_send_json_error(null,403); }
    $ip=isset($_POST['ip']) && is_string($_POST['ip']) ? address(sanitize_text_field(wp_unslash($_POST['ip']))) : '';
    check_ajax_referer('edge_relay_ip_'.$ip,'nonce');
    if (!$ip || !activity_public_ip($ip)) {
        wp_send_json_error(__('Private or reserved address. No external lookup was made.', 'thinkio-labs-edge-relay-cdn'),400);
    }
    $row=activity_connections(conf())[$ip]??null;
    if (!$row) { wp_send_json_error(__('This connection is no longer in the activity list.', 'thinkio-labs-edge-relay-cdn'),404); }
    $lookup=activity_ip_lookup($ip);
    $unknown=__('Unknown','thinkio-labs-edge-relay-cdn');
    $type=$row['bot']?__('Unverified bot claim','thinkio-labs-edge-relay-cdn'):__('Unidentified','thinkio-labs-edge-relay-cdn');
    if ($lookup['brand']==='Google') { $type=__('Verified Google crawler IP','thinkio-labs-edge-relay-cdn'); }
    if ($lookup['brand']==='Bing') { $type=__('Verified Bing crawler IP','thinkio-labs-edge-relay-cdn'); }
    $status=__('No failed sign-ins or unusual requests recorded.', 'thinkio-labs-edge-relay-cdn');
    if ($row['blocked']) { $status=__('Currently restricted. See Current access.', 'thinkio-labs-edge-relay-cdn'); }
    elseif (array_diff(array_column($row['events'],'event'),['Page missing','Account registered'])) {
        $status=__('Review the recorded security events before deciding whether to block.', 'thinkio-labs-edge-relay-cdn');
    }
    require_once dirname(__DIR__).'/templates/security-activity.php';
    wp_send_json_success([
        [__('Approximate country','thinkio-labs-edge-relay-cdn'),$lookup['country']?:$unknown],
        [__('Network organization','thinkio-labs-edge-relay-cdn'),$lookup['org']?:$unknown],
        [__('Hostname','thinkio-labs-edge-relay-cdn'),$lookup['host']?:$unknown],
        [__('Visitor type','thinkio-labs-edge-relay-cdn'),$type],
        [__('Latest event across all views','thinkio-labs-edge-relay-cdn'),isset($row['events'][0])?activity_label($row['events'][0]['event']):$unknown],
        [__('Security activity','thinkio-labs-edge-relay-cdn'),$status],
        [__('Checked','thinkio-labs-edge-relay-cdn'),wp_date(get_option('date_format').' '.get_option('time_format'),$lookup['now'])],
    ]);
}
