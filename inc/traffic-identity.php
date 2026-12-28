<?php
/**
 * Explicit reverse-proxy trust and asynchronous search crawler checks.
 */
namespace EdgeRelay\Identity;

use EdgeRelay\Suite as Core;

defined('ABSPATH') || exit;

const OPTION = 'edge_relay_traffic_identity';
const QUEUE = 'edge_relay_bot_queue';
const RESULTS = 'edge_relay_bot_results';
const JOB = 'edge_relay_verify_bots';
// Eight four-address batches can take two hours with a 15-minute server cron.
const QUEUE_TTL = 3 * HOUR_IN_SECONDS;
const HEADERS = ['xff'=>'HTTP_X_FORWARDED_FOR','cf'=>'HTTP_CF_CONNECTING_IP','real'=>'HTTP_X_REAL_IP'];

function disabled()
{
    return defined('EDGE_RELAY_DISABLE_TRAFFIC') && EDGE_RELAY_DISABLE_TRAFFIC;
}

function settings()
{
    return (array) get_option(OPTION, []) + ['header'=>'off','networks'=>[],'verify'=>false,'exempt'=>false];
}

/** Canonicalize IPv4-mapped IPv6 only when resolving a configured proxy chain. */
function proxy_address($ip)
{
    if ($ip && strpos($ip, ':') !== false) {
        $packed = inet_pton($ip);
        if ($packed !== false && substr($packed, 0, 12) === str_repeat("\0", 10) . "\xff\xff") {
            return inet_ntop(substr($packed, 12));
        }
    }
    return $ip;
}

/** Use complete, canonical network addresses. Reject ambiguous host bits and default routes. */
function network($entry)
{
    $parts = explode('/', $entry, 2);
    $source = Core\address($parts[0]);
    $ip = proxy_address($source);
    if (!$ip) { return ''; }
    if (!isset($parts[1])) { return $ip; }
    $packed = inet_pton($ip);
    $bits = (int) $parts[1];
    if ((string) $bits !== $parts[1] || $bits < 1 || $bits > 128) { return ''; }
    if ($source !== $ip) { $bits -= 96; }
    if ($bits < 1 || $bits > 8 * strlen($packed)) { return ''; }
    for ($i = intdiv($bits, 8); $i < strlen($packed); $i++) {
        $mask = 255 >> max(0, $bits - $i * 8);
        if ((ord($packed[$i]) & $mask) !== 0) { return ''; }
    }
    return $ip . '/' . $bits;
}

function validate($post)
{
    $raw = $post['er_identity'] ?? null;
    if (!is_array($raw) || !is_string($raw['header'] ?? null) || !is_string($raw['networks'] ?? null)
        || ($raw['header'] !== 'off' && !isset(HEADERS[$raw['header']])) || strlen($raw['networks']) > 8192) {
        return new \WP_Error('proxy', __('Check your proxy settings and try again.', 'thinkio-labs-edge-relay-cdn'));
    }
    $networks = [];
    $entries = preg_split('/[\s,;]+/', $raw['networks'], -1, PREG_SPLIT_NO_EMPTY);
    if (count($entries) > 128) {
        return new \WP_Error('proxy_count', __('Enter up to 128 trusted proxy addresses or networks.', 'thinkio-labs-edge-relay-cdn'));
    }
    foreach ($entries as $entry) {
        $rule = network($entry);
        if (!$rule) {
            return new \WP_Error('proxy_ip', __('Use valid proxy IP addresses or network prefixes. Enter the network address for a range and exclude default routes.', 'thinkio-labs-edge-relay-cdn'));
        }
        $networks[] = $rule;
    }
    if (!$networks && $raw['header'] !== 'off') {
        return new \WP_Error('proxy_empty', __('Add a trusted proxy before using a forwarded address.', 'thinkio-labs-edge-relay-cdn'));
    }
    $verify = '1' === ($raw['verify'] ?? '');
    return ['header'=>$raw['header'], 'networks'=>array_values(array_unique($networks)),
        'verify'=>$verify, 'exempt'=>'1' === ($raw['exempt'] ?? '')];
}

function trusted($ip, $networks)
{
    if (!$ip) { return false; }
    $ip = proxy_address($ip);
    $packed = inet_pton($ip);
    foreach ($networks as $entry) {
        // Older versions stored mapped proxy addresses in IPv6 form.
        if (stripos($entry, '::ffff:') === 0) { $entry = network($entry); }
        if ($entry === $ip) { return true; }
        if (strpos($entry, '/') === false) { continue; }
        [$base, $bits] = explode('/', $entry, 2);
        $base = inet_pton($base);
        $bits = (int) $bits;
        if ($base === false || strlen($base) !== strlen($packed) || $bits < 1 || $bits > 8 * strlen($base)) { continue; }
        $bytes = intdiv($bits, 8);
        if (strncmp($base, $packed, $bytes) !== 0) { continue; }
        if ($bits % 8 === 0 || ((ord($base[$bytes]) ^ ord($packed[$bytes])) >> (8 - $bits % 8)) === 0) { return true; }
    }
    return false;
}

/** Accept plain addresses and load-balancer addresses with an explicit source port. */
function hop($value)
{
    $value = trim($value, " \t");
    $ip = Core\address($value);
    if (!$ip && preg_match('/^(?:\[([a-fA-F0-9]*:[a-fA-F0-9:.]+)\]|([\d.]+)):(\d{1,5})$/D', $value, $m)
        && (int) $m[3] > 0 && (int) $m[3] <= 65535) {
        $ip = Core\address($m[1] ?: $m[2]);
    }
    return proxy_address($ip);
}

/** Stop at the first untrusted hop, including a private hop. Never skip over one. */
function resolve($peer, $header, $value, $networks)
{
    if (!isset(HEADERS[$header]) || !trusted($peer, $networks) || !is_string($value)
        || strlen($value) > 2048 || preg_match('/[\r\n\0]/', $value)) { return $peer; }
    $chain = explode(',', $value);
    if (count($chain) > 32 || ($header !== 'xff' && count($chain) !== 1)) { return $peer; }
    while ($chain) {
        // Ignore any caller-supplied prefix left of the first untrusted address.
        $ip = hop(array_pop($chain));
        if (!$ip) { return $peer; }
        if (!trusted($ip, $networks)) { return $ip; }
    }
    return $peer;
}

function client_ip($config = null)
{
    $peer = Core\address(Core\request_value('REMOTE_ADDR'));
    if (disabled()) { return $peer; }
    $config = $config ?? settings();
    $header = $config['header'] ?? 'off';
    $key = HEADERS[$header] ?? '';
    if (!$peer || !$key || !isset($_SERVER[$key]) || !is_string($_SERVER[$key])) { return $peer; }
    $value = wp_unslash($_SERVER[$key]); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validate each consumed IP with FILTER_VALIDATE_IP before use.
    return resolve($peer, $header, $value, $config['networks'] ?? []);
}

function claim()
{
    $agent = substr(Core\request_value('HTTP_USER_AGENT'), 0, 512);
    $google = preg_match('/\bgooglebot\b/i', $agent);
    $bing = preg_match('/\bbingbot\b/i', $agent);
    if ($google === $bing) { return ''; }
    return $google ? 'google' : 'bing';
}

/** A failed DNS operation provides no evidence of impersonation. Runs only in the scheduled worker. */
function verify_dns($ip, $brand)
{
    if (!function_exists('gethostbyaddr') || !function_exists('dns_get_record')) { return 'pending'; }
    $host = @gethostbyaddr($ip);
    if (!$host || $host === $ip) { return 'pending'; }
    $host = strtolower(rtrim($host, '.'));
    if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) { return 'pending'; }
    $suffix = $brand === 'google' ? '.googlebot.com' : '.search.msn.com';
    if (substr($host, -strlen($suffix)) !== $suffix) { return 'unverified'; }
    $v6 = strpos($ip, ':') !== false;
    $answers = @dns_get_record($host . '.', $v6 ? DNS_AAAA : DNS_A);
    $other = false;
    foreach ((array) $answers as $answer) {
        $address = Core\address($answer[$v6 ? 'ipv6' : 'ip'] ?? '');
        if ($address === $ip) { return 'verified'; }
        if ($address) { $other = true; }
    }
    return $other ? 'unverified' : 'pending';
}

function schedule()
{
    if (!wp_next_scheduled(JOB)) { wp_schedule_single_event(time() + 30, JOB); }
}

function stored($name)
{
    $items = get_transient($name);
    return is_array($items) ? $items : [];
}

/** Individual expiry matters when new items extend the transient's lifetime. */
function pending_checks()
{
    $now = time();
    return array_filter(stored(QUEUE), static function ($entry) use ($now) {
        return ($entry['until'] ?? 0) > $now;
    });
}

function progress()
{
    $now = time();
    $waiting = count(pending_checks());
    $verified = count(array_filter(stored(RESULTS), static function ($entry) use ($now) {
        return ($entry['until'] ?? 0) > $now && ($entry['status'] ?? '') === 'verified';
    }));
    /* translators: 1: number of verified crawler addresses, 2: number of queued checks. */
    $message = sprintf(__('Verified addresses %1$d · Queued checks %2$d', 'thinkio-labs-edge-relay-cdn'), $verified, $waiting);
    if (!function_exists('gethostbyaddr') || !function_exists('dns_get_record')) {
        return $message . '. ' . __('DNS functions are unavailable on this server.', 'thinkio-labs-edge-relay-cdn');
    }
    $next = wp_next_scheduled(JOB);
    if ($waiting && (!$next || $next < $now - 5 * MINUTE_IN_SECONDS)) {
        return $message . '. ' . __('Check that WP-Cron or your server scheduler is running. The next crawler visit will retry a missing schedule.', 'thinkio-labs-edge-relay-cdn');
    }
    return $message;
}

/** Request work is bounded and local. No visitor-supplied hostnames enter the queue. */
function bot($ip)
{
    $brand = claim();
    if (!$brand || disabled() || !settings()['verify']) { return ''; }
    require_once __DIR__ . '/ip-details.php';
    $ip = Core\address($ip);
    if (!$ip || !Core\activity_public_ip($ip)) { return 'pending'; }
    $key = Core\visitor_key($brand . '|' . $ip);
    $cached = stored(RESULTS);
    if (($cached[$key]['until'] ?? 0) > time()) { return $cached[$key]['status']; }
    $queue = pending_checks();
    if (isset($queue[$key]) || count($queue) >= 32) {
        schedule();
        return 'pending';
    }
    $lock = Core\acquire('bot_queue', 10);
    if ($lock) {
        try {
            $queue = pending_checks();
            if (count($queue) < 32 && !isset($queue[$key])) {
                $queue[$key] = ['ip'=>$ip, 'brand'=>$brand, 'until'=>time() + QUEUE_TTL];
                set_transient(QUEUE, $queue, QUEUE_TTL);
            }
            schedule();
        } finally {
            Core\release('bot_queue', $lock);
        }
    }
    return 'pending';
}

function run()
{
    if (disabled() || !settings()['verify']) { clear(); return; }
    $lock = Core\acquire('bot_queue', 120);
    if (!$lock) { schedule(); return; }
    try {
        $queue = pending_checks();
        $results = array_filter(stored(RESULTS), static function ($item) {
            return ($item['until'] ?? 0) > time();
        });
        require_once __DIR__ . '/ip-details.php';
        $checked = 0;
        foreach ($queue as $key => $item) {
            unset($queue[$key]);
            $ip = Core\address($item['ip'] ?? '');
            $brand = $item['brand'] ?? '';
            if (($item['until'] ?? 0) <= time() || !in_array($brand, ['google','bing'], true)
                || !$ip || !Core\activity_public_ip($ip) || Core\visitor_key($brand . '|' . $ip) !== $key) { continue; }
            $status = verify_dns($ip, $brand);
            $ttl = $status === 'verified' ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS;
            $results[$key] = ['status'=>$status, 'until'=>time() + $ttl];
            if (++$checked >= 4) { break; }
        }
        if (empty(Core\fresh_option(OPTION, [])['verify'])) { clear(); return; }
        set_transient(RESULTS, array_slice($results, -256, null, true), 6 * HOUR_IN_SECONDS);
        if ($queue) {
            set_transient(QUEUE, $queue, QUEUE_TTL);
            schedule();
        } else {
            delete_transient(QUEUE);
        }
    } finally {
        Core\release('bot_queue', $lock);
    }
}

function clear()
{
    wp_clear_scheduled_hook(JOB);
    delete_transient(QUEUE);
    delete_transient(RESULTS);
}

function page_exempt($ip)
{
    return !disabled() && settings()['exempt'] && bot($ip) === 'verified';
}

add_action(JOB, __NAMESPACE__ . '\\run');
add_action('update_option_' . OPTION, static function ($old, $next) {
    // Changing the page exemption alone does not invalidate a DNS result or pending work.
    if (empty($next['verify']) || empty($old['verify'])
        || ($next['header'] ?? 'off') !== ($old['header'] ?? 'off')
        || ($next['networks'] ?? []) !== ($old['networks'] ?? [])) {
        clear();
    }
}, 10, 2);
add_action('delete_option_' . OPTION, __NAMESPACE__ . '\\clear');
add_action('template_redirect', static function () {
    if (!disabled() && settings()['verify'] && in_array(Core\request_value('REQUEST_METHOD'), ['GET','HEAD'], true)
        && claim() && !is_user_logged_in() && !wp_doing_cron()) {
        bot(Core\current_ip());
    }
}, -130);

function render()
{
    $cfg = settings();
    $headers = ['off'=>__('Server address (REMOTE_ADDR)', 'thinkio-labs-edge-relay-cdn'),
        'xff'=>'X-Forwarded-For', 'cf'=>'CF-Connecting-IP', 'real'=>'X-Real-IP'];
    Core\card_start(__('Visitor IP addresses', 'thinkio-labs-edge-relay-cdn'));
    ?>
    <div class="er-row">
        <div class="er-label"><label for="er-identity-header"><?php esc_html_e('Visitor IP source', 'thinkio-labs-edge-relay-cdn'); ?></label></div>
        <p class="er-hint"><?php esc_html_e('Keep the server address if your host already restores visitor IPs. Only use a header when your proxy controls it and the connection to your site is protected.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <div class="er-control"><select id="er-identity-header" name="er_identity[header]">
            <?php foreach ($headers as $key => $label) : ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($cfg['header'], $key); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select></div>
    </div>
    <div class="er-row">
        <div class="er-label"><label for="er-identity-networks"><?php esc_html_e('Trusted proxy addresses and networks', 'thinkio-labs-edge-relay-cdn'); ?></label></div>
        <p class="er-hint"><?php esc_html_e('Enter one proxy IP or CIDR per line. Only include networks controlled by your proxy provider. For X-Forwarded-For, Edge Relay checks the chain from right to left and stops at the first untrusted address.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <div class="er-control"><textarea id="er-identity-networks" name="er_identity[networks]" rows="4" dir="ltr" maxlength="8192" placeholder="192.0.2.12&#10;2001:db8::/48"><?php echo esc_textarea(implode("\n", $cfg['networks'])); ?></textarea></div>
        <p class="er-hint"><?php esc_html_e('Current connection with saved settings', 'thinkio-labs-edge-relay-cdn'); ?>
            <code dir="ltr"><?php echo esc_html(Core\request_value('REMOTE_ADDR')); ?></code>
            &rarr; <code dir="ltr"><?php echo esc_html(client_ip()); ?></code>
        </p>
    </div>
    <?php
    Core\card_end();
    Core\card_start(__('Search crawlers', 'thinkio-labs-edge-relay-cdn'));
    ?>
    <div class="er-row">
        <div class="er-rowline"><div class="er-label"><label for="er-identity-verify"><?php esc_html_e('Verify Googlebot and Bingbot automatically', 'thinkio-labs-edge-relay-cdn'); ?></label></div>
            <input class="er-switch-input" role="switch" type="checkbox" id="er-identity-verify" name="er_identity[verify]" value="1" <?php checked($cfg['verify']); ?>></div>
        <p class="er-hint"><?php esc_html_e('When enabled, WordPress scheduled tasks send public crawler IPs and hostnames to your DNS resolver for reverse and forward checks. Checks stay pending if DNS is unavailable. Results are cached for up to six hours.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <?php if ($cfg['verify'] && !disabled()) : ?>
            <p class="er-hint"><?php echo esc_html(progress()); ?></p>
        <?php endif; ?>
    </div>
    <div class="er-row">
        <div class="er-rowline"><div class="er-label"><label for="er-identity-exempt"><?php esc_html_e('Exempt verified crawlers from the standard public page limit', 'thinkio-labs-edge-relay-cdn'); ?></label></div>
            <input class="er-switch-input" role="switch" type="checkbox" id="er-identity-exempt" name="er_identity[exempt]" value="1" <?php checked($cfg['exempt']); ?>></div>
        <p class="er-hint"><?php esc_html_e('Enable automatic verification first. The standard limit still applies while a check is pending. Manual IP blocks and sign-in restrictions stay in effect.', 'thinkio-labs-edge-relay-cdn'); ?></p>
    </div>
    <?php
    Core\card_end();
}
