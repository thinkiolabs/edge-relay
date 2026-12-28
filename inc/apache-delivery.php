<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function apache_scopes() {
    return ['themes'=>[WP_CONTENT_DIR.'/themes',__('Theme files', 'thinkio-labs-edge-relay-cdn')], 'scripts'=>[ABSPATH.WPINC.'/js',__('WordPress scripts', 'thinkio-labs-edge-relay-cdn')],
        'styles'=>[ABSPATH.WPINC.'/css',__('WordPress styles', 'thinkio-labs-edge-relay-cdn')]];
}
function change_apache_scope($scope,$profile) {
    $scopes = apache_scopes();
    if (!isset($scopes[$scope])) { return new \WP_Error('scope',__('Unknown public asset directory.', 'thinkio-labs-edge-relay-cdn')); }
    $dir = $scopes[$scope][0];
    $target = $dir.'/.htaccess';
    if (is_link($dir) || is_link($target) || !is_dir($dir) || !wp_is_writable(is_file($target) ? $target : $dir)) {
        return new \WP_Error('write',__('WordPress cannot update this public directory. Ask your host to apply the profile.', 'thinkio-labs-edge-relay-cdn'));
    }
    $marker = 'Thinkio Labs Edge Relay static assets';
    if (is_file($target)) {
        $text = file_get_contents($target);
        if ($text === false) { return new \WP_Error('read',__('The existing host rules could not be read.', 'thinkio-labs-edge-relay-cdn')); }
        $open = substr_count($text,'# BEGIN '.$marker); $end = substr_count($text,'# END '.$marker);
        if ($open !== $end || $open > 1 || ($open && strpos($text,'# BEGIN '.$marker) >= strpos($text,'# END '.$marker))) { return new \WP_Error('markers',__('Ask your host to repair the Edge Relay markers before applying rules.', 'thinkio-labs-edge-relay-cdn')); }
        if ($profile === '' && !$open) { return true; }
    } elseif ($profile === '') { return true; }
    require_once ABSPATH.'wp-admin/includes/misc.php';
    return insert_with_markers($target,$marker,$profile === '' ? [] : explode("\n",trim($profile))) ? true : new \WP_Error('write',__('WordPress could not write the Apache .htaccess file in this folder. Ask your host to apply the generated Apache instructions, then check delivery again.', 'thinkio-labs-edge-relay-cdn'));
}
function remove_apache_scopes() {
    $installed = (array)get_option('edge_relay_apache_scopes',[]);
    foreach (array_keys($installed) as $scope) {
        $r = change_apache_scope($scope,'');
        if (is_wp_error($r)) { return $r; }
        unset($installed[$scope]); update_option('edge_relay_apache_scopes',$installed,false);
    }
    delete_option('edge_relay_apache_scopes');
    return true;
}

function apache_setup_hint() {
    return __('Under Original website files, turn on gzip or enter a browser lifetime greater than zero. Then choose Save delivery settings. For example, enter 3600 for ordinary files to request one hour.', 'thinkio-labs-edge-relay-cdn');
}

function apache_controls($profile) {
    global $is_apache;
    if (is_multisite() || !$is_apache || !current_user_can('edit_plugins') || !wp_is_file_mod_allowed('edge_relay_delivery')) {
        echo '<p>' . esc_html__('Your hosting provider manages these folder rules. You can check current delivery at the bottom of this page.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        if ($profile === '') {
            echo '<p>' . esc_html(apache_setup_hint()) . ' <a href="#er-original-options">' . esc_html__('Go to original file settings', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
        } else {
            echo '<p>' . esc_html__('Open Instructions for your hosting provider below. Send your host the section matching its server and name the public folder you want to update.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        }
        return;
    }

    $installed = (array) get_option('edge_relay_apache_scopes', []);
    echo '<p>' . esc_html__('Apache is the software that serves files on this site. Choose the folder that contains the files you want to change. Edge Relay writes your saved instructions to a file called .htaccess in that folder. You can repeat this for another folder.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    if ($profile === '') {
        echo '<p class="er-delivery-note">' . esc_html(apache_setup_hint()) . ' <a href="#er-original-options">' . esc_html__('Go to original file settings', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
    }
    echo '<form class="er-apache-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="edge_relay_apache_profile">';
    wp_nonce_field('edge_relay_apache_profile');
    echo '<label for="er-apache-folder">' . esc_html__('Folder to update', 'thinkio-labs-edge-relay-cdn') . '</label><select id="er-apache-folder" name="scope" aria-describedby="er-folder-help">';
    foreach (apache_scopes() as $key => $folder) {
        echo '<option value="' . esc_attr($key) . '">' . esc_html($folder[1]) . '</option>';
    }
    echo '</select><p id="er-folder-help">' . esc_html__('Choose Theme files for a stylesheet supplied by your theme. Choose WordPress scripts or WordPress styles for files supplied by WordPress itself. The rule covers eligible files in that folder and its subfolders.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    if ($installed) {
        $labels = [];
        foreach (apache_scopes() as $key => $folder) {
            if (isset($installed[$key])) {
                $labels[] = $folder[1] . ($installed[$key] === hash('sha256', $profile) ? '' : ' (' . __('earlier settings', 'thinkio-labs-edge-relay-cdn') . ')');
            }
        }
        echo '<p><strong>' . esc_html__('Previously applied here', 'thinkio-labs-edge-relay-cdn') . '</strong> ' . esc_html(implode(', ', $labels)) . '</p>';
    }
    echo '<div class="er-folder-actions"><button name="operation" value="apply" class="button button-primary"' . disabled($profile === '', true, false) . '>' . esc_html__('Apply saved rules to this folder', 'thinkio-labs-edge-relay-cdn') . '</button> <button name="operation" value="remove" class="button">' . esc_html__('Remove rules from this folder', 'thinkio-labs-edge-relay-cdn') . '</button></div></form>';
    echo '<p>' . esc_html__('Apply again after changing your choices. Remove deletes the instructions Edge Relay wrote in the selected folder. Other server rules continue to apply. Browsers can still use copies they already saved until those copies expire.', 'thinkio-labs-edge-relay-cdn') . '</p>';
}
add_action('admin_post_edge_relay_apache_profile',static function () {
    global $is_apache;
    require_manager(); check_admin_referer('edge_relay_apache_profile');
    if (!$is_apache || is_multisite() || !current_user_can('edit_plugins') || !wp_is_file_mod_allowed('edge_relay_delivery') || request_value('REQUEST_METHOD') !== 'POST') { wp_die(esc_html__('Unavailable on this installation', 'thinkio-labs-edge-relay-cdn'),'',['response'=>403]); }
    $scope = sanitize_key(wp_unslash($_POST['scope'] ?? ''));
    $op = sanitize_key(wp_unslash($_POST['operation'] ?? ''));
    if (!in_array($op,['apply','remove'],true)) { wp_die(esc_html__('Invalid operation', 'thinkio-labs-edge-relay-cdn'),'',['response'=>400]); }
    $lock = acquire('settings',20);
    $r = new \WP_Error('busy',__('Another settings change is in progress.', 'thinkio-labs-edge-relay-cdn'));
    if ($lock) {
        try {
            $profile = $op === 'apply' ? original_profile(conf(),'apache') : '';
            $r = $op === 'apply' && $profile === '' ? new \WP_Error('empty',apache_setup_hint()) : change_apache_scope($scope,$profile);
            if (!is_wp_error($r)) {
                $installed = (array)get_option('edge_relay_apache_scopes',[]);
                if ($profile === '') { unset($installed[$scope]); } else { $installed[$scope] = hash('sha256',$profile); }
                update_option('edge_relay_apache_scopes',$installed,false);
            }
        } finally { release('settings',$lock); }
    }
    set_transient('er_notice_'.get_current_user_id(),is_wp_error($r) ? ['error',$r->get_error_message()] : ['success',$op === 'apply' ? __('Folder rules saved. Open Delivery check and look for a sample from this folder.', 'thinkio-labs-edge-relay-cdn') : __('This folder now has no active Edge Relay delivery rules.', 'thinkio-labs-edge-relay-cdn')],90);
    wp_safe_redirect(page_url('speed','network')); exit;
});
