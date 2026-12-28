<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function change_activity_rule($op, $value)
{
    $ip = address($value);
    if (!$ip) {
        return new \WP_Error('ip', __('Enter a valid IP address.', 'thinkio-labs-edge-relay-cdn'));
    }
    $lock = acquire('settings', 15);
    if (!$lock) {
        return new \WP_Error('busy', __('Another settings change is in progress. Try again.', 'thinkio-labs-edge-relay-cdn'));
    }
    try {
        $saved = (array) fresh_option('edge_relay_suite', []);
        $cfg = conf();
        if (in_array($op, ['block_1h', 'block_24h', 'end_timed'], true)) {
            return change_timed_block($op, $ip, $cfg);
        }
        $deny = lines($cfg['deny']);
        if ('block_ip' === $op) {
            if ($ip === current_ip()) {
                return new \WP_Error('self', __('You cannot block your current connection.', 'thinkio-labs-edge-relay-cdn'));
            }
            if (!ip_rules_enabled($cfg) || 'allow' === ip_decision($ip, $cfg)) {
                return new \WP_Error('rule', __('Review IP rules first. Manual blocking is paused or an allow rule protects this address.', 'thinkio-labs-edge-relay-cdn'));
            }
            $deny[] = $ip;
        } else {
            $deny = array_diff($deny, [$ip]);
        }
        $rules = parse_ip_rules(implode("\n", array_unique($deny)), __('Blocked IP addresses', 'thinkio-labs-edge-relay-cdn'));
        if (is_wp_error($rules)) { return $rules; }
        $saved['deny'] = $rules;
        update_option('edge_relay_suite', $saved, false);
        return 'block_ip' === $op
            ? __('Address added to the blocked IP list.', 'thinkio-labs-edge-relay-cdn')
            : __('Exact block removed. The activity table shows any remaining restriction.', 'thinkio-labs-edge-relay-cdn');
    } finally {
        release('settings', $lock);
    }
}

add_action('wp_ajax_edge_relay_ip_details', static function () {
    require_once __DIR__ . '/ip-details.php';
    activity_ip_request();
});

function activity_list_args($view = '', $sort = '', $order = '', $page = 1)
{
    return [
        'view' => in_array($view, ['login','all','missing','blocked'], true) ? $view : 'login',
        'sort' => $sort === 'count' ? 'count' : 'seen',
        'order' => $order === 'asc' ? 'asc' : 'desc',
        'activity_page' => max(1, (int) $page),
    ];
}

function activity_list_url($args)
{
    return add_query_arg(['view'=>$args['view']] + array_diff_assoc($args, activity_list_args()), page_url('security', 'activity'));
}

function activity_form_start($op, $args, $class)
{
    echo '<form class="' . esc_attr($class) . '" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    form_fields('security', 'activity', $op);
    echo '<input type="hidden" name="request_id" value="' . esc_attr(wp_generate_uuid4()) . '">';
    echo '<input type="hidden" name="activity_view" value="' . esc_attr($args['view']) . '">';
    echo '<input type="hidden" name="activity_sort" value="' . esc_attr($args['sort']) . '">';
    echo '<input type="hidden" name="activity_order" value="' . esc_attr($args['order']) . '">';
    echo '<input type="hidden" name="activity_page" value="' . esc_attr($args['activity_page']) . '">';
}

function activity_button($op, $ip, $label, $args)
{
    activity_form_start($op, $args, 'er-activity-action');
    echo '<input type="hidden" name="value" value="' . esc_attr($ip) . '"><button type="submit" class="button button-small" aria-label="' . esc_attr($label . ' ' . $ip) . '">' . esc_html($label) . '</button></form>';
}

/** Build a read-only view of the retained events and the restrictions that can be tied to an address. */
function activity_connections($cfg)
{
    $groups = [];
    $blank = ['ip' => '', 'reference' => '', 'seen' => 0, 'count' => 0, 'events' => [], 'bot'=>false];
    foreach (activity_rows(true) as $index => $row) {
        $ip = address($row[4] ?? '');
        $reference = (string) $row[2];
        $key = $ip ?: ($reference !== '' ? 'ref-' . $reference : 'row-' . $index);
        if (!isset($groups[$key])) {
            $groups[$key] = ['ip' => $ip, 'reference' => $reference] + $blank;
        }
        $count = max(0, (int) $row[3]);
        $groups[$key]['count'] += $count;
        $groups[$key]['seen'] = max($groups[$key]['seen'], (int) $row[0]);
        $claim = strpos($row[1], 'Bot|') === 0;
        $event = $claim ? substr($row[1],4) : $row[1];
        $groups[$key]['bot'] = $groups[$key]['bot'] || $claim || !empty($row[5]);
        $old = $groups[$key]['events'][$event] ?? ['time'=>0,'count'=>0];
        $groups[$key]['events'][$event] = ['time'=>max($old['time'],(int)$row[0]),'event'=>$event,'count'=>$old['count']+$count];
    }

    $timers = live_timed_blocks(timed_blocks());
    $enabled = ip_rules_enabled($cfg);
    $deny = lines($cfg['deny']);
    $automatic_blocks = active_security_limits();
    $addresses = array_merge(array_keys($automatic_blocks), array_keys($timers), $enabled ? $deny : []);
    foreach ($addresses as $stored) {
        $ip = address($stored);
        if ($ip && !isset($groups[$ip])) { $groups[$ip] = ['ip' => $ip] + $blank; }
    }
    if (!wp_using_ext_object_cache()) {
        $keys = [];
        foreach ($groups as $group) {
            if ($group['ip'] === '') { continue; }
            $key = 'er_block_' . visitor_key($group['ip']);
            $keys[] = '_transient_' . $key;
            $keys[] = '_transient_timeout_' . $key;
        }
        if ($keys) { wp_prime_option_caches($keys); }
    }
    foreach ($groups as $key => $group) {
        $ip = $group['ip'];
        $rule = $ip && $enabled ? ip_decision($ip, $cfg) : '';
        $automatic = !empty($automatic_blocks[$ip]['signin']) || ($ip && legacy_signin_value('er_block_' . visitor_key($ip)));
        $page_until = $cfg['monitor'] && !empty($cfg['page_limit']) ? ($automatic_blocks[$ip]['pages'] ?? 0) : 0;
        $page_until = apply_filters('edge_relay_page_until', $page_until, $automatic_blocks[$ip] ?? []);
        $submission_until = apply_filters('edge_relay_submission_until', 0, $automatic_blocks[$ip] ?? []);
        if ($rule === 'allow') { $page_until = $submission_until = 0; }
        $access = $ip ? access_after_ip_rule($ip, $cfg, $rule, $automatic) : '';
        if (($page_until || $submission_until) && !in_array($access, ['temporary','deny'], true)) {
            $access = $page_until ? 'pages' : 'submissions';
        }
        $blocked = in_array($access, ['temporary', 'deny', 'pages', 'submissions'], true);
        $until = $timers[$ip]['until'] ?? 0;
        if (!$group['events'] && !$until && !$blocked) {
            unset($groups[$key]); // A paused or overridden exact rule contributes no activity of its own.
            continue;
        }
        $groups[$key]['events'] = array_values($group['events']);
        if (count($group['events']) > 1) {
            usort($groups[$key]['events'], static function ($a, $b) { return $b['time'] <=> $a['time']; });
        }
        $groups[$key] += ['key' => $key, 'rule' => $rule, 'access' => $access, 'blocked' => $blocked,
            'automatic' => $automatic, 'page_until' => $page_until, 'submission_until' => $submission_until,
            'until' => $until, 'exact' => $ip && in_array($ip, $deny, true)];
    }
    return $groups;
}

function activity_view_groups($groups, $view)
{
    if ($view === 'blocked') { return array_filter($groups, static function ($row) { return $row['blocked']; }); }
    if ($view === 'all') { return $groups; }
    $included = $view === 'missing' ? ['Page missing'] : ['Failed sign-in','Temporary block','Sign-in submission limit'];
    $selected = [];
    foreach ($groups as $key=>$row) {
        $row['events'] = array_values(array_filter($row['events'], static function ($event) use ($included) {
            return in_array($event['event'],$included,true);
        }));
        if (!$row['events']) { continue; }
        $row['count'] = array_sum(array_column($row['events'],'count'));
        $row['seen'] = $row['events'][0]['time'];
        $selected[$key] = $row;
    }
    return $selected;
}

function activity_sorted_page($groups, &$args)
{
    $groups = activity_view_groups($groups,$args['view']);
    $sort = $args['sort'];
    $direction = $args['order'] === 'asc' ? 1 : -1;
    usort($groups, static function ($a, $b) use ($sort, $direction) {
        if ($sort === 'seen' && (!$a['seen'] || !$b['seen'])) {
            $unknown = (int) !$a['seen'] <=> (int) !$b['seen'];
            if ($unknown) { return $unknown; }
        }
        $value = ($a[$sort] <=> $b[$sort]) * $direction;
        return $value ?: ($b['seen'] <=> $a['seen']) ?: strcmp($a['key'], $b['key']);
    });
    $total = count($groups);
    $per_page = 20;
    $pages = max(1, (int) ceil($total / $per_page));
    $args['activity_page'] = min($pages, $args['activity_page']);
    $offset = ($args['activity_page'] - 1) * $per_page;
    return [array_slice($groups, $offset, $per_page), $total, $pages, $offset];
}

function activity_sort_heading($field, $label, $args)
{
    $active = $field === $args['sort'];
    $next = $active && $args['order'] === 'desc' ? 'asc' : 'desc';
    $link = activity_list_url(['sort' => $field, 'order' => $next, 'activity_page' => 1] + $args);
    $hint = $next === 'asc' ? __('Sort ascending', 'thinkio-labs-edge-relay-cdn') : __('Sort descending', 'thinkio-labs-edge-relay-cdn');
    $icon = $active ? ($args['order'] === 'asc' ? 'arrow-up-alt2' : 'arrow-down-alt2') : 'sort';
    echo '<th scope="col"' . ($active ? ' aria-sort="' . ($args['order'] === 'asc' ? 'ascending' : 'descending') . '"' : '') . '>';
    echo '<a href="' . esc_url($link . '#er-activity-list') . '">' . esc_html($label) . '<span class="screen-reader-text">. ' . esc_html($hint) . '</span> <span aria-hidden="true" class="dashicons dashicons-' . esc_attr($icon) . '"></span></a></th>';
}

function activity_table($cfg)
{
    $remembered = get_user_option('edge_relay_activity_view');
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only list navigation. Changes use nonce-protected POST forms.
    $args = activity_list_args(
        isset($_GET['view']) && is_string($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : $remembered,
        isset($_GET['sort']) && is_string($_GET['sort']) ? sanitize_key(wp_unslash($_GET['sort'])) : '',
        isset($_GET['order']) && is_string($_GET['order']) ? sanitize_key(wp_unslash($_GET['order'])) : '',
        isset($_GET['activity_page']) && is_string($_GET['activity_page']) ? intval(wp_unslash($_GET['activity_page'])) : 1
    );
    // phpcs:enable WordPress.Security.NonceVerification.Recommended
    if ($remembered !== $args['view'] && isset($_GET['er_remember']) && is_string($_GET['er_remember'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['er_remember'])), 'er_activity_view_' . $args['view'])) {
        update_user_option(get_current_user_id(), 'edge_relay_activity_view', $args['view']);
    }
    require_once dirname(__DIR__) . '/templates/security-activity.php';
    render_activity_list($cfg, $args);
}


add_action('admin_init', static function () {
    if (function_exists('wp_add_privacy_policy_content')) {
        wp_add_privacy_policy_content(__('Edge Relay – CDN, Page Cache & Speed Optimization', 'thinkio-labs-edge-relay-cdn'),
            '<p>' . esc_html__('When security monitoring is enabled, this site records connection IP addresses, event types, timestamps and occurrence counts for security events. When enabled, missing page records include short paths without query strings. A bot claim is recorded without saving the full user agent. Daily cleanup uses the saved security history period of 1 to 90 days even while Pro is inactive. The default is seven days. If security email alerts are enabled, event counts and time periods are sent to the configured recipient.', 'thinkio-labs-edge-relay-cdn') . '</p>'
            . '<p>' . esc_html__('Request limits temporarily store the IP addresses of restricted connections even when monitoring is off. Manually saved IP rules remain until removed.', 'thinkio-labs-edge-relay-cdn') . '</p>'
            . '<p>' . esc_html__('An administrator can request an IP lookup, which sends the selected public address to IPWhois and queries DNS. Lookup results are cached for up to 24 hours. Optional automatic crawler checks send IP addresses and hostnames to the DNS resolver. Pending crawler addresses are queued for up to three hours and results are cached for up to six hours.', 'thinkio-labs-edge-relay-cdn') . '</p>');
    }
});
