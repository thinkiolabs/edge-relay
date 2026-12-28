<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function console_pages() {
    $sections = sections();
    $pages = [
        'general' => __('Dashboard','thinkio-labs-edge-relay-cdn'),
        'setup' => __('Quick Setup','thinkio-labs-edge-relay-cdn'),
        'cache' => $sections['cache'][0],
        'object-cache' => $sections['object-cache'][0],
        'cdn' => __('CDN','thinkio-labs-edge-relay-cdn'),
    ];
    foreach ($sections as $key=>$section) { $pages[$key] = $section[0]; }
    $pages['support'] = __('Help & Support','thinkio-labs-edge-relay-cdn');
    return $pages;
}

function quick_url() {
    return page_url('setup');
}

function workspace_notice() {
    $key = 'er_notice_' . get_current_user_id();
    $notice = get_transient($key);
    if ($notice) {
        delete_transient($key);
        admin_feedback($notice[0],$notice[1]);
    }
}

function start_goals() {
    return [
        'page'=>[__('Speed up repeat visits','thinkio-labs-edge-relay-cdn'),__('Cache eligible public pages for signed-out visitors.','thinkio-labs-edge-relay-cdn')],
        'lazy'=>[__('Load offscreen images later','thinkio-labs-edge-relay-cdn'),__('Wait until the visitor scrolls near an image or iframe.','thinkio-labs-edge-relay-cdn')],
        'monitor'=>[__('Record sign-in activity','thinkio-labs-edge-relay-cdn'),__('Review sign-in events in Security. Existing IP rules may take effect when recording starts.','thinkio-labs-edge-relay-cdn')],
    ];
}

function quick_landing() {
    require_manager();
    $cfg = conf();
    $goals = start_goals();
    $pro = has_action('edge_relay_general_quick_setup');
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only. Changes require a user-bound plan and a separate nonce.
    $ticket = isset($_GET['er_plan']) && is_string($_GET['er_plan']) ? sanitize_key(wp_unslash($_GET['er_plan'])) : '';
    $plan = wp_is_uuid($ticket) ? get_transient(start_key($ticket)) : false;
    if ($plan && ($plan['epoch'] ?? '') !== get_option('edge_relay_setup_epoch','')) { $plan = false; }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Prefill the owner's draft only. Applying a change always requires a new review.
    $draft = $plan && isset($_GET['er_edit']) ? $plan : false;
    if ($draft) { $plan = false; }
    $undo = get_option('edge_relay_start_undo', []);
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Controls the order of panels. The add-on validates its own preview.
    $reviewing_pro = $pro && isset($_GET['review']);
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only step indicator after the POST redirect.
    $checking = $undo && !$plan && isset($_GET['er_done']);
    admin_header('setup',__('Quick Setup','thinkio-labs-edge-relay-cdn'));
    workspace_notice();
    if ($ticket && !$plan && !$draft) { admin_feedback('warning',__('This review has expired. Choose your settings again.','thinkio-labs-edge-relay-cdn')); }
    echo '<div class="er-stack er-general">';
    if ($reviewing_pro) { quick_setup_panel(true); }
    if (!$reviewing_pro) {
        ?>
        <section class="er-card er-operations er-start">
        <ol class="er-progress">
            <li <?php if (!$plan && !$checking) { echo 'aria-current="step"'; } ?>><?php esc_html_e('Choose','thinkio-labs-edge-relay-cdn'); ?></li>
            <li <?php if ($plan) { echo 'aria-current="step"'; } ?>><?php esc_html_e('Review','thinkio-labs-edge-relay-cdn'); ?></li>
            <li <?php if ($checking) { echo 'aria-current="step"'; } ?>><?php esc_html_e('Check','thinkio-labs-edge-relay-cdn'); ?></li>
        </ol>
        <?php
        if ($checking) {
            echo '<a href="' . esc_url(quick_url()) . '">' . esc_html__('Start again','thinkio-labs-edge-relay-cdn') . '</a>';
        } elseif (!$plan) {
            echo '<h2>' . esc_html__('What would you like to do?','thinkio-labs-edge-relay-cdn') . '</h2>';
            echo '<p>' . esc_html__('Only the options you select will be enabled. Existing settings stay in place.','thinkio-labs-edge-relay-cdn') . '</p>';
            general_form('edge_relay_start_preview');
            foreach ($goals as $key=>[$label,$detail]) {
                ?>
                <label class="er-goal">
                    <input type="checkbox" name="goals[]" value="<?php echo esc_attr($key); ?>" <?php checked($draft ? in_array($key,$draft['goals'],true) : ('page' === $key && !$cfg['page'])); ?>>
                    <span><strong><?php echo esc_html($label); ?></strong><small><?php echo esc_html($detail); ?></small></span>
                    <?php if ($cfg[$key]) { ?><span class="er-tile-state er-state-on"><?php esc_html_e('On','thinkio-labs-edge-relay-cdn'); ?></span><?php } ?>
                </label>
                <?php
            }
            ?>
            <div class="er-paths">
                <label for="er-extra-paths"><strong><?php esc_html_e('Additional paths to exclude from caching','thinkio-labs-edge-relay-cdn'); ?></strong></label>
                <p><?php esc_html_e('Add private pages such as /booking/ or /account/ if needed. Enter one path per line. Your existing exclusions are kept.','thinkio-labs-edge-relay-cdn'); ?></p>
                <textarea id="er-extra-paths" name="extra_paths" rows="3" placeholder="/booking/*"><?php echo esc_textarea($draft['extra'] ?? ''); ?></textarea>
            </div>
            <div class="er-actions"><button class="button button-primary" type="submit"><?php esc_html_e('Review changes','thinkio-labs-edge-relay-cdn'); ?></button>
            <a target="_blank" rel="noopener" href="<?php echo esc_url(page_url('cache','rules')); ?>"><?php esc_html_e('Review all exclusions','thinkio-labs-edge-relay-cdn'); ?></a></div></form>
            <?php
        } else {
            echo '<h2>' . esc_html__('Review your changes','thinkio-labs-edge-relay-cdn') . '</h2>';
            foreach ($plan['goals'] as $key) {
                echo '<p><strong>' . esc_html($goals[$key][0]) . '</strong> · ' . esc_html(isset($plan['after'][$key]) ? __('Off → On','thinkio-labs-edge-relay-cdn') : __('Already on','thinkio-labs-edge-relay-cdn')) . '</p>';
            }
            $edit = add_query_arg(['er_plan'=>$ticket,'er_edit'=>'1'],quick_url());
            general_form('edge_relay_start_apply');
            echo '<input type="hidden" name="ticket" value="' . esc_attr($ticket) . '">';
            if (in_array('page',$plan['goals'],true)) {
                page_cache_guidance();
                start_review_paths($plan['after']['omit'] ?? $cfg['omit']);
            }
            if (in_array('monitor',$plan['goals'],true)) { echo '<p>' . esc_html($goals['monitor'][1]) . '</p>'; }
            echo '<div class="er-actions"><button type="submit" class="button button-primary">' . esc_html__('Apply setup','thinkio-labs-edge-relay-cdn') . '</button><a class="button" href="' . esc_url($edit) . '">' . esc_html__('Keep editing','thinkio-labs-edge-relay-cdn') . '</a><a href="' . esc_url(quick_url()) . '">' . esc_html__('Cancel','thinkio-labs-edge-relay-cdn') . '</a></div></form>';
        }
        echo '</section>';
        if (!$plan && $undo) {
            echo '<section class="er-card er-operations"><h2>' . esc_html__('Check the result','thinkio-labs-edge-relay-cdn') . '</h2>';
            foreach (['page'=>['cache','cache-test',__('Test Page Cache','thinkio-labs-edge-relay-cdn')],'lazy'=>['media','loading',__('Review images','thinkio-labs-edge-relay-cdn')],'monitor'=>['security','activity',__('Check activity','thinkio-labs-edge-relay-cdn')]] as $key=>[$area,$tab,$label]) {
                if (in_array($key,$undo['goals'],true)) { echo '<p><a href="' . esc_url(page_url($area,$tab)) . '">' . esc_html($label) . '</a></p>'; }
            }
            general_form('edge_relay_start_undo');
            echo '<input type="hidden" name="ticket" value="' . esc_attr($undo['id']) . '"><div><button type="submit" class="button">' . esc_html__('Undo last guided setup','thinkio-labs-edge-relay-cdn') . '</button></div></form></section>';
        }
        if (!$plan && !$checking) { quick_setup_panel((bool)$pro); }
    }
    echo '</div></div>';
}

function start_review_paths($omit) {
    echo '<div class="er-paths"><strong>' . esc_html__('Excluded page paths','thinkio-labs-edge-relay-cdn') . '</strong><pre>' . esc_html($omit ?: __('No manual paths listed.','thinkio-labs-edge-relay-cdn')) . '</pre>';
    echo '<a target="_blank" rel="noopener" href="' . esc_url(page_url('cache','rules')) . '">' . esc_html__('Review all exclusions','thinkio-labs-edge-relay-cdn') . '</a></div>';
    echo '<p>' . esc_html__('Check booking, account and checkout pages for private content. If any are missing, edit the exclusions before applying setup.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    echo '<label class="er-goal"><input type="checkbox" name="reviewed_paths" value="1" required><span>' . esc_html__('I checked the exclusions for private pages and made sure another page cache is not running.','thinkio-labs-edge-relay-cdn') . '</span></label>';
}

function start_key($ticket) {
    return 'edge_relay_start_' . get_current_user_id() . '_' . $ticket;
}

function start_done($result,$applied=false) {
    set_transient('er_notice_' . get_current_user_id(),is_wp_error($result) ? ['error',$result->get_error_message()] : ['success',$result],90);
    wp_safe_redirect($applied && !is_wp_error($result) ? add_query_arg('er_done','1',quick_url()) : quick_url());
    exit;
}

function start_plan($goals,$extra) {
    $goals = array_values(array_intersect(array_keys(start_goals()),$goals));
    if (!$goals) { return new \WP_Error('empty',__('Select at least one task.','thinkio-labs-edge-relay-cdn')); }
    $cfg = conf();
    $raw = (array)fresh_option('edge_relay_suite',[]);
    $after = [];
    $guard = $goals;
    foreach ($goals as $goal) { if (!$cfg[$goal]) { $after[$goal] = true; } }
    if (in_array('monitor',$goals,true)) {
        $guard = array_merge($guard,['autoblock','ip_rules','allow','deny']);
    }
    if (in_array('page',$goals,true)) {
        $guard = array_merge($guard,['omit','only','path_patterns','cookies','agents','types','vary_query']);
    } elseif ($extra !== '') {
        return new \WP_Error('scope',__('Select page caching to add paths or clear the extra paths first.','thinkio-labs-edge-relay-cdn'));
    }
    if ($extra !== '') {
        $paths = lines($extra);
        foreach ($paths as $path) {
            if (!preg_match('~^/(?!/)[^?#\s<>]*$~D',$path) || strlen($path)>1024) {
                return new \WP_Error('path',__('Use one path per line, starting with a slash. Leave out domains, query strings and spaces.','thinkio-labs-edge-relay-cdn'));
            }
        }
        $merged = array_unique(array_merge(lines($cfg['omit']),$paths));
        if (count($merged)>100) { return new \WP_Error('limit',__('Keep the exclusion list to 100 paths or fewer.','thinkio-labs-edge-relay-cdn')); }
        if (implode("\n",$merged) !== $cfg['omit']) { $after['omit'] = implode("\n",$merged); }
    }
    if (!$after) { return new \WP_Error('same',__('Those settings are already active. No changes were made.','thinkio-labs-edge-relay-cdn')); }
    $expected = [];
    foreach ($guard as $key) { $expected[$key] = $raw[$key] ?? null; }
    return ['goals'=>$goals,'extra'=>$extra,'after'=>$after,'before'=>array_intersect_key($expected,$after),'expected'=>$expected,'epoch'=>get_option('edge_relay_setup_epoch','')];
}

function start_write($ticket,$undo,$reviewed) {
    $lock = acquire('settings',45);
    if (!$lock) { return new \WP_Error('busy',__('Another settings change is running. Retry shortly.','thinkio-labs-edge-relay-cdn')); }
    try {
        $plan = $undo ? fresh_option('edge_relay_start_undo',[]) : get_transient(start_key($ticket));
        if (!$plan || ($undo && $ticket !== $plan['id']) || $plan['epoch'] !== fresh_option('edge_relay_setup_epoch','')) {
            return new \WP_Error('expired',__('This setup is no longer available. Review your settings again.','thinkio-labs-edge-relay-cdn'));
        }
        if (!$undo && in_array('page',$plan['goals'],true) && !$reviewed) {
            return new \WP_Error('review',__('Review your page exclusions before applying these settings.','thinkio-labs-edge-relay-cdn'));
        }
        $old = (array)fresh_option('edge_relay_suite',[]);
        $expected = $undo ? array_replace($plan['expected'],$plan['after']) : $plan['expected'];
        foreach ($expected as $key=>$value) {
            if (($old[$key] ?? null) !== $value) { return new \WP_Error('stale',__('These settings have changed. Review the current values before continuing.','thinkio-labs-edge-relay-cdn')); }
        }
        $new = $old;
        foreach (($undo ? $plan['before'] : $plan['after']) as $key=>$value) {
            if ($value === null) { unset($new[$key]); } else { $new[$key] = $value; }
        }
        if (isset($plan['after']['monitor'])) {
            $cfg = conf();
            $cfg['monitor'] = !empty($new['monitor']);
            if (($cfg['monitor'] && !security_store_ready()) || (!$cfg['monitor'] && $cfg['autoblock']) || in_array(access_state(current_ip(),$cfg),['deny','temporary'],true)) {
                return new \WP_Error('guard',__('Review sign-in recording and IP rules under Security before changing this setting.','thinkio-labs-edge-relay-cdn'));
            }
            $check = validate_access_change($cfg);
            if (is_wp_error($check)) { return $check; }
        }
        $plan['id'] = $ticket;
        if (!update_option('edge_relay_suite',$new,false)) {
            return new \WP_Error('db',__('WordPress could not save these settings.','thinkio-labs-edge-relay-cdn'));
        }
        $ok = $undo ? delete_option('edge_relay_start_undo') : update_option('edge_relay_start_undo',$plan,false);
        if (!$ok) {
            update_option('edge_relay_suite',$old,false);
            return new \WP_Error('restore',__('The restore point could not be updated. The changes were rolled back.','thinkio-labs-edge-relay-cdn'));
        }
        delete_transient(start_key($ticket));
        clear_all('guided setup');
        schedule_jobs();
        return $undo ? __('Your previous settings were restored.','thinkio-labs-edge-relay-cdn') : __('Setup applied. Check the result below.','thinkio-labs-edge-relay-cdn');
    } finally { release('settings',$lock); }
}

add_action('admin_post_edge_relay_start_preview',static function () {
    require_manager();
    check_admin_referer('edge_relay_start_preview');
    if ('POST' !== request_value('REQUEST_METHOD')) { wp_die(esc_html__('POST required.','thinkio-labs-edge-relay-cdn'),'', ['response'=>405]); }
    $goals = isset($_POST['goals']) && is_array($_POST['goals']) ? array_filter(map_deep(wp_unslash($_POST['goals']),'sanitize_key'),'is_string') : [];
    $extra = isset($_POST['extra_paths']) && is_string($_POST['extra_paths']) ? trim(sanitize_textarea_field(wp_unslash($_POST['extra_paths']))) : '';
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Reject any path changed by text sanitization. Never save the raw value.
    if (isset($_POST['extra_paths']) && (!is_string($_POST['extra_paths']) || trim(wp_unslash($_POST['extra_paths'])) !== $extra)) {
        start_done(new \WP_Error('path',__('Use one path per line, starting with a slash. Leave out domains, query strings and spaces.','thinkio-labs-edge-relay-cdn')));
    }
    $plan = start_plan($goals,$extra);
    if (is_wp_error($plan)) { start_done($plan); }
    $ticket = wp_generate_uuid4();
    set_transient(start_key($ticket),$plan,10*MINUTE_IN_SECONDS);
    wp_safe_redirect(add_query_arg('er_plan',$ticket,quick_url()));
    exit;
});
foreach (['apply','undo'] as $edge_relay_start_operation) {
    add_action('admin_post_edge_relay_start_' . $edge_relay_start_operation,static function () use ($edge_relay_start_operation) {
        require_manager();
        check_admin_referer('edge_relay_start_' . $edge_relay_start_operation);
        if ('POST' !== request_value('REQUEST_METHOD')) { wp_die(esc_html__('POST required.','thinkio-labs-edge-relay-cdn'),'', ['response'=>405]); }
        $ticket = isset($_POST['ticket']) && is_string($_POST['ticket']) ? sanitize_key(wp_unslash($_POST['ticket'])) : '';
        if (!wp_is_uuid($ticket)) { wp_die(esc_html__('Invalid operation.','thinkio-labs-edge-relay-cdn'),'', ['response'=>400]); }
        start_done(start_write($ticket,$edge_relay_start_operation === 'undo',isset($_POST['reviewed_paths']) && '1' === $_POST['reviewed_paths']),$edge_relay_start_operation === 'apply');
    });
}
