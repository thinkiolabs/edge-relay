<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function named_widgets() {
    global $wp_registered_widgets, $wp_registered_sidebars;
    $choices = [];
    foreach ((array)get_option('sidebars_widgets',[]) as $area => $widgets) {
        if ($area === 'wp_inactive_widgets' || !isset($wp_registered_sidebars[$area])) { continue; }
        foreach ((array)$widgets as $id) {
            if (!isset($wp_registered_widgets[$id]) || preg_match('/cart|filter|login|account|recent.comments|session|nonce/i', $id)) { continue; }
            $choices[$id] = wp_strip_all_tags($wp_registered_sidebars[$area]['name'].' / '.$wp_registered_widgets[$id]['name']);
        }
    }
    return $choices;
}
function widget_choices($saved) {
    $selected = lines($saved);
    $choices = named_widgets();
    echo '<fieldset><legend>' . esc_html__('Choose public widgets by area and name', 'thinkio-labs-edge-relay-cdn') . '</legend><input type="hidden" name="er_widget_picker" value="1">';
    foreach ($selected as $id) {
        if (!isset($choices[$id])) { $choices[$id] = __('Previously selected (currently unavailable)', 'thinkio-labs-edge-relay-cdn'); }
    }
    if (!$choices) { echo '<p>' . esc_html__('No eligible sidebar widgets were found. A theme built with blocks may have none. You can leave widget caching off.', 'thinkio-labs-edge-relay-cdn') . '</p>'; }
    foreach ($choices as $id => $label) {
        echo '<label class="er-category-choice"><input type="checkbox" name="er_widgets[]" value="'.esc_attr($id).'" '.checked(in_array($id,$selected,true),true,false).'> '.esc_html($label.' ('.$id.')').'</label>';
    }
    echo '</fieldset>';
}
add_filter('script_loader_tag', static function ($tag,$handle) {
    if ($handle !== 'edge-relay-delivery' || empty(conf()['delay_mouse'])) { return $tag; }
    $p = new \WP_HTML_Tag_Processor($tag);
    if ($p->next_tag('script')) { $p->set_attribute('data-er-mouse','1'); }
    return $p->get_updated_html();
},15,2);

function review_url($path) {
    if (!is_string($path) || !preg_match('~^/(?!/)[^?#\\\\\s]*$~D',$path)) { return false; }
    return local_page_url($path);
}
function review_request($url,$sample = false) {
    if (!site_url_ok($url)) { return new \WP_Error('origin',__('Only public addresses on this site can be checked.', 'thinkio-labs-edge-relay-cdn')); }
    $args = ['user-agent'=>'Edge Relay delivery check','timeout'=>5,'redirection'=>0,'limit_response_size'=>$sample ? 1024 : 2097152,
        'headers'=>['Accept-Encoding'=>$sample ? 'gzip, br' : 'identity'], 'decompress'=>false];
    return wp_safe_remote_get($url,$args);
}
function inspect_page($path) {
    $url = review_url($path);
    if (!$url) { return new \WP_Error('path',__('Enter a public page path, for example /about/.', 'thinkio-labs-edge-relay-cdn')); }
    $res = review_request($url);
    if (is_wp_error($res)) { return $res; }
    if (wp_remote_retrieve_response_code($res) !== 200 || stripos(wp_remote_retrieve_header($res,'content-type'),'text/html') === false) {
        return new \WP_Error('page',__('The path must return an HTML page with HTTP 200. Redirects and login challenges are skipped.', 'thinkio-labs-edge-relay-cdn'));
    }
    $html = wp_remote_retrieve_body($res);
    if (strlen($html) >= 2097152 || stripos($html,'</html>') === false) { return new \WP_Error('size',__('A complete HTML page below 2 MiB is required.', 'thinkio-labs-edge-relay-cdn')); }
    return inspect_markup($html,$url);
}
function inspect_markup($html,$url) {
    $p = new \WP_HTML_Tag_Processor($html);
    $head = false;
    $rows = [];
    $last_blocking = 0;
    $script_number = 0;
    $cfg = conf();
    $samples = ['HTML'=>$url];
    $roots = local_asset_roots();
    $base = $url;
    $truncated = false;
    while ($p->next_tag(['tag_closers'=>'visit'])) {
        $tag = $p->get_tag();
        if ($tag === 'HEAD') { $head = !$p->is_tag_closer(); }
        if ($p->is_tag_closer()) { continue; }
        if ($tag === 'BODY') { $head = false; }
        if ($tag === 'BASE' && is_string($p->get_attribute('href'))) { $base = \WP_Http::make_absolute_url($p->get_attribute('href'),$url); }
        $rel = strtolower((string)$p->get_attribute('rel'));
        $src = $p->get_attribute($tag === 'LINK' ? 'href' : 'src');
        $delayed = $tag === 'SCRIPT' && $p->get_attribute('type') === 'application/x-edge-relay' && is_string($p->get_attribute('data-er-src'));
        if ($delayed) { $src = $p->get_attribute('data-er-src'); }
        $type = $tag === 'SCRIPT' ? 'JS' : ($tag === 'IMG' ? 'Image' : ($tag === 'LINK' && $rel === 'stylesheet' ? 'CSS' : ($tag === 'LINK' && $rel === 'preload' && $p->get_attribute('as') === 'font' ? 'Font' : '')));
        if (!$type) { continue; }
        $blocking = $tag === 'SCRIPT' && classic_script_type($p->get_attribute('type')) &&
            $p->get_attribute('async') === null && $p->get_attribute('defer') === null;
        if ($tag === 'SCRIPT') { ++$script_number; }
        if ($blocking) { $last_blocking = $script_number; }
        if (!is_string($src) || $src === '') { continue; }
        $abs = \WP_Http::make_absolute_url($src,$base);
        $local = site_url_ok($abs);
        $path = (string)wp_parse_url($abs,PHP_URL_PATH);
        if ($local && !isset($samples[$type])) { $samples[$type] = $abs; }
        if ($type !== 'JS' && $type !== 'CSS') { continue; }
        if (count($rows) >= 160) { $truncated = true; continue; }
        $ext = strtolower($type);
        $file = $local ? local_asset($abs,$ext,$roots) : false;
        $owner = __('External or unrecognized', 'thinkio-labs-edge-relay-cdn');
        foreach ($roots as [$root_url, $dir]) {
            $prefix = trailingslashit((string)wp_parse_url($root_url,PHP_URL_PATH));
            if ($local && strpos($path,$prefix) === 0) {
                $owner = $dir === ABSPATH.WPINC ? __('WordPress core', 'thinkio-labs-edge-relay-cdn') : basename($dir).' / '.strtok(substr($path,strlen($prefix)),'/');
                break;
            }
        }
        $allowed = $type === 'CSS' ? ['href','id','rel','media','type'] : ['src','id','type'];
        $simple = $file && (substr($src,0,1) === '/' || wp_parse_url($src,PHP_URL_HOST)) && $base === $url && !array_diff($p->get_attribute_names_with_prefix('') ?: [],$allowed) && !matches($path,$cfg[$ext.'_skip']) && !strpbrk($path,'*?');
        $attr_type = $p->get_attribute('type');
        $optimizable = $simple && ($type === 'CSS' ? in_array($attr_type,[null,'text/css'],true) : classic_script_type($attr_type));
        $timing = $simple && $type === 'JS' && classic_script_type($attr_type) && basename($path) !== 'delivery.js';
        $timing_note = '';
        if ($type === 'JS') {
            if ($delayed) { $timing_note = __('This page delays the file until visitor interaction.', 'thinkio-labs-edge-relay-cdn'); }
            elseif ($p->get_attribute('async') !== null) { $timing_note = __('The page already loads this file asynchronously.', 'thinkio-labs-edge-relay-cdn'); }
            elseif (!classic_script_type($attr_type)) { $timing_note = __('This script type uses its own loading rules.', 'thinkio-labs-edge-relay-cdn'); }
            elseif ($p->get_attribute('defer') !== null) { $timing_note = __('This page defers the file until the HTML has been read.', 'thinkio-labs-edge-relay-cdn'); }
            elseif (matches($path, $cfg['js_skip'])) { $timing_note = __('Your JavaScript exclusions cover this file.', 'thinkio-labs-edge-relay-cdn'); }
            elseif (!$timing) { $timing_note = __('This scan can select simple local script files. This file has an external address, special attributes or an unsupported path.', 'thinkio-labs-edge-relay-cdn'); }
            else { $timing_note = __('This page loads the file normally. You can select a timing rule below.', 'thinkio-labs-edge-relay-cdn'); }
        }
        $metrics = '';
        if ($optimizable) {
            $bytes = file_get_contents($file);
            $output = is_string($bytes) ? ($type === 'JS' ? js_content($bytes,'enhanced') : css_content($bytes,$abs,'plus')) : false;
            $optimizable = is_string($output);
            if ($type === 'CSS' && is_string($bytes) && !isset($samples['Font']) && preg_match('~@font-face\s*\{[^{}]*?url\(\s*["\x27]?([^"\x27)\s]+\.(?:woff2?|ttf|otf)(?:\?[^"\x27)\s]*)?)~i',$bytes,$font)) {
                $font_url = \WP_Http::make_absolute_url($font[1],$abs);
                if (site_url_ok($font_url)) { $samples['Font'] = $font_url; }
            }
            /* translators: original, optimized and saved sizes in bytes. */
            if ($optimizable) { $metrics = sprintf(__('%1$s → %2$s bytes (%3$s saved)', 'thinkio-labs-edge-relay-cdn'),number_format_i18n(strlen($bytes)),number_format_i18n(strlen($output)),number_format_i18n(strlen($bytes)-strlen($output))); }
        }
        $rows[] = ['path'=>$path,'type'=>$type,'owner'=>$owner,'optimize'=>$optimizable,'timing'=>$timing,'timing_note'=>$timing_note,'area'=>$head?'head':'body','script_number'=>$script_number,'metrics'=>$metrics];
    }
    // Older add-ons expect an advice string on every row while the two plugins are being updated.
    if (has_filter('edge_relay_page_defer_paths') && !has_filter('edge_relay_asset_scan_result')) {
        foreach ($rows as $index => $row) {
            $rows[$index]['advice'] = __('Update Edge Relay Pro to review this script.', 'thinkio-labs-edge-relay-cdn');
        }
    }
    return apply_filters('edge_relay_asset_scan_result', ['files'=>$rows, 'samples'=>$samples, 'truncated'=>$truncated], $last_blocking);
}
function review_form_start($op) {
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="er_asset_review"><input type="hidden" name="op" value="'.esc_attr($op).'">';
    wp_nonce_field('er_review_'.$op);
}
function review_submit($label, $disabled = false) { echo '<p><button class="button button-primary"' . disabled($disabled, true, false) . '>'.esc_html($label).'</button></p></form>'; }
function browser_scan($path,$encoded = null) {
    $url = review_url($path);
    // The calling administrative operation has already verified its capability and nonce.
    if (!$url || $encoded === null) { return inspect_page($path); }
    if (strlen($encoded)>2796204) { return new \WP_Error('size',__('Choose a page below 2 MiB.', 'thinkio-labs-edge-relay-cdn')); }
    $html = base64_decode($encoded,true);
    if (!is_string($html) || strlen($html) >= 2097152 || stripos($html,'</html>') === false) { return new \WP_Error('page',__('A complete public HTML page below 2 MiB is required.', 'thinkio-labs-edge-relay-cdn')); }
    return inspect_markup($html,$url);
}
function review_path_input($value) {
    wp_enqueue_script('edge-relay-asset-review',plugins_url('js/asset-review.js',EDGE_RELAY_SUITE_FILE),['wp-i18n'],EDGE_RELAY_SUITE_VERSION,true);
    wp_set_script_translations('edge-relay-asset-review', 'thinkio-labs-edge-relay-cdn', dirname(EDGE_RELAY_SUITE_FILE) . '/languages');
    echo '<span hidden data-er-review-home="'.esc_url(home_url('/')).'"></span>';
    echo '<label>' . esc_html__('Public page path', 'thinkio-labs-edge-relay-cdn') . ' <input type="text" name="path" value="'.esc_attr($value).'" placeholder="/about/" required></label>'; }
function review_screen($section,$tab) {
    if ($section !== 'speed' || $tab !== 'files') { return; }
    $state = get_transient('er_review_'.$tab.'_'.get_current_user_id()) ?: [];
    card_start(__('Find CSS and JavaScript on a page', 'thinkio-labs-edge-relay-cdn'));
    echo '<p>'.esc_html(__('Use this optional scan to choose individual files from a page. Enter / for the homepage or a path such as /about/. Scanning shows estimated savings and leaves your settings alone. Adding a Minify / combine selection switches that file type to your custom path list and keeps earlier selections. Defer and Delay only update their own lists. Enable minification or combination on the corresponding Speed tab.', 'thinkio-labs-edge-relay-cdn')).'</p>';
    review_form_start($tab); review_path_input($state['path'] ?? '/'); review_submit(__('Find files on this page', 'thinkio-labs-edge-relay-cdn'));
    if (!empty($state['error'])) { echo '<p>'.esc_html($state['error']).'</p>'; }
    if ($tab === 'files' && isset($state['data']['files'])) {
        if (!empty($state['data']['truncated'])) { echo '<p>' . esc_html__('Showing the first 160 files.', 'thinkio-labs-edge-relay-cdn') . '</p>'; }
        if (!$state['data']['files']) { echo '<p>' . esc_html__('This page has no external script or stylesheet tags.', 'thinkio-labs-edge-relay-cdn') . '</p>'; }
        $eligible = (bool) array_filter($state['data']['files'], __NAMESPACE__ . '\\review_choices');
        if (!$eligible) {
            if ($state['data']['files']) { echo '<p>' . esc_html__('None of these files can be added from this scan. External files and excluded files stay with their current settings.', 'thinkio-labs-edge-relay-cdn') . '</p>'; }
        }
        review_form_start('select');
        echo '<input type="hidden" name="stamp" value="'.esc_attr($state['stamp']).'"><table class="widefat striped"><thead><tr><th>' . esc_html__('File and owner', 'thinkio-labs-edge-relay-cdn') . '</th><th>' . esc_html__('Enhanced preview', 'thinkio-labs-edge-relay-cdn') . '</th><th>' . esc_html__('Add to settings', 'thinkio-labs-edge-relay-cdn') . '</th></tr></thead><tbody>';
        foreach ($state['data']['files'] as $i=>$row) {
            echo '<tr><td><code>'.esc_html($row['path']).'</code><br>'.esc_html($row['owner']).'</td><td>'.esc_html($row['metrics'] ?: __('Unavailable', 'thinkio-labs-edge-relay-cdn')).'</td><td>';
            if (!empty($row['timing_note'])) { echo '<p>' . esc_html($row['timing_note']) . '</p>'; }
            foreach (review_choices($row) as $key=>$label) {
                echo '<label><input type="checkbox" name="choices[]" value="'.esc_attr($i.'-'.$key).'"> '.esc_html($label).'</label> ';
            }
            if (!review_choices($row)) { echo esc_html__('Skipped (external, excluded or incompatible markup)', 'thinkio-labs-edge-relay-cdn'); }
            echo '</td></tr>';
        }
        echo '</tbody></table>'; review_submit(__('Add selected paths', 'thinkio-labs-edge-relay-cdn'), !$eligible);
        do_action('edge_relay_after_file_results', $state);
    }
    card_end();
}
function review_choices($row) {
    $choices = $row['optimize'] ? [strtolower($row['type']).'_allow'=>__('Minify / combine list', 'thinkio-labs-edge-relay-cdn')] : [];
    return $row['timing'] ? $choices + ['defer'=>__('Defer', 'thinkio-labs-edge-relay-cdn'),'delay'=>__('Delay', 'thinkio-labs-edge-relay-cdn')] : $choices;
}
add_action('edge_relay_settings_tab',__NAMESPACE__.'\\review_screen',10,2);
function save_review_selection($state,$stamp,$selected) {
    if (empty($state['stamp']) || !hash_equals($state['stamp'],$stamp)) { return new \WP_Error('stale',__('Scan the page again before adding paths.', 'thinkio-labs-edge-relay-cdn')); }
    $lock = acquire('settings',15);
    if (!$lock) { return new \WP_Error('busy',__('Another settings change is in progress.', 'thinkio-labs-edge-relay-cdn')); }
    try {
        $saved = (array)fresh_option('edge_relay_suite',[]);
        $timings = [];
        foreach ($selected as $choice) {
            if (!preg_match('/^(\d+)-(css_allow|js_allow|defer|delay)$/D',$choice,$m)) { continue; }
            $row = $state['data']['files'][(int)$m[1]] ?? [];
            if (!$row || !isset(review_choices($row)[$m[2]])) { continue; }
            if (in_array($m[2],['defer','delay'],true)) {
                if (isset($timings[$row['path']]) && $timings[$row['path']] !== $m[2]) { return new \WP_Error('timing',__('Choose either Defer or Delay for each script.', 'thinkio-labs-edge-relay-cdn')); }
                $timings[$row['path']] = $m[2];
            }
            $key = $m[2];
            $paths = in_array($key, ['css_allow','js_allow'], true)
                ? selected_asset_paths($saved, $key === 'css_allow' ? 'css' : 'js')
                : ($saved[$key] ?? '');
            $saved[$key] = implode("\n", array_unique(array_merge(lines($paths), [$row['path']])));
        }
        if (!$selected) { return new \WP_Error('none', __('Tick at least one file choice before adding paths.', 'thinkio-labs-edge-relay-cdn')); }
        update_option('edge_relay_suite',$saved,false);
        clear_all('Asset selection changed');
        return true;
    } finally { release('settings',$lock); }
}
add_action('admin_post_er_asset_review',static function () {
    require_manager();
    $op = isset($_POST['op']) ? sanitize_key(wp_unslash($_POST['op'])) : '';
    if (!in_array($op,['select','files'],true) || request_value('REQUEST_METHOD') !== 'POST') { wp_die(esc_html__('Invalid operation', 'thinkio-labs-edge-relay-cdn'),'',['response'=>400]); }
    check_admin_referer('er_review_'.$op);
    $key = 'er_review_files_'.get_current_user_id();
    if ($op === 'select') {
        $selected = isset($_POST['choices']) && is_array($_POST['choices']) ? array_filter(map_deep(wp_unslash($_POST['choices']),'sanitize_text_field'),'is_string') : [];
        $result = save_review_selection(get_transient($key),sanitize_text_field(wp_unslash($_POST['stamp'] ?? '')),$selected);
        set_transient('er_notice_'.get_current_user_id(),is_wp_error($result)?['error',$result->get_error_message()]:['success',__('Selected paths saved.', 'thinkio-labs-edge-relay-cdn')],90);
    } else {
        $path = sanitize_text_field(wp_unslash($_POST['path'] ?? ''));
        $result = browser_scan($path,isset($_POST['page_bytes']) && is_string($_POST['page_bytes']) ? sanitize_text_field(wp_unslash($_POST['page_bytes'])) : null);
        $state = ['path'=>$path,'stamp'=>wp_generate_uuid4()];
        if (is_wp_error($result)) { $state['error'] = $result->get_error_message(); } else { $state['data'] = $result; }
        set_transient($key,$state,10*MINUTE_IN_SECONDS);
    }
    wp_safe_redirect(page_url('speed','files')); exit;
});
