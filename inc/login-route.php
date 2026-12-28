<?php
/**
 * Site-local aliases for the native WordPress authentication screen.
 * No passwords or authentication decisions are handled here.
 */
namespace EdgeRelay\Suite\Login;

use EdgeRelay\Suite as Core;

defined('ABSPATH') || exit;

function config() {
    $saved = get_option('edge_relay_login_route', []);
    if (!is_array($saved) || !isset($saved['slug'], $saved['away']) ||
        !is_string($saved['slug']) || !is_string($saved['away']) ||
        !preg_match('/^[a-z0-9-]{0,80}$/D', $saved['slug']) || !preg_match('/^[a-z0-9-]{1,80}$/D', $saved['away']) ||
        $saved['slug'] === $saved['away']) {
        return ['slug'=>'', 'away'=>'404'];
    }
    return $saved;
}

function conflict() {
    return defined('WPS_HIDE_LOGIN_VERSION') || class_exists('Rename_WP_Login', false)
        || in_array('rename-wp-login/rename-wp-login.php', (array) get_option('active_plugins', []), true);
}

function enabled() {
    return !empty(config()['slug']) && !conflict() && !(defined('EDGE_RELAY_DISABLE_LOGIN') && EDGE_RELAY_DISABLE_LOGIN);
}

function address($slug, $scheme = null) {
    $base = home_url('/', $scheme);
    if (!get_option('permalink_structure')) {
        return add_query_arg('er_signin', $slug, $base);
    }
    return user_trailingslashit($base . route_prefix() . $slug);
}

function route_prefix() {
    return 0 === strpos(ltrim((string) get_option('permalink_structure'), '/'), 'index.php/') ? 'index.php/' : '';
}

function target() {
    return home_url(user_trailingslashit('/' . route_prefix() . config()['away']));
}

function valid_name($name) {
    if (!is_string($name) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $name) || strlen($name) > 80) {
        return false;
    }
    if (preg_match('/^(?:wp-|er-visit-|xmlrpc|index$|admin$|dashboard$|feed$|robots$|sitemap$|register$|logout$|signup$|activate$|author$|category$|tag$|search$|page$|embed$|trackback$)/', $name)) {
        return false;
    }
    global $wp;
    if ($wp instanceof \WP && (in_array($name, $wp->public_query_vars, true) || in_array($name, $wp->private_query_vars, true))) {
        return false;
    }
    $api = function_exists('rest_get_url_prefix') ? rest_get_url_prefix() : 'wp-json';
    return $name !== $api && !is_file(ABSPATH . $name) && !is_dir(ABSPATH . $name);
}

function note($text, $error = false) {
    set_transient('er_notice_' . get_current_user_id(), [$error ? 'error' : 'success', $text], 60);
    wp_safe_redirect(Core\page_url('security', 'hide-admin-login'));
    exit;
}

function filter_input_value($key) {
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Reject any change during sanitization, including tags that would become an empty route. Called only after nonce verification.
    return isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
}

function save() {
    Core\require_manager();
    if ('POST' !== Core\request_value('REQUEST_METHOD')) {
        wp_die(esc_html__('POST required.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>405]);
    }
    check_admin_referer('edge_relay_change_login');
    $slug = isset($_POST['er_login_slug']) && is_string($_POST['er_login_slug']) ? trim(sanitize_text_field(wp_unslash($_POST['er_login_slug']))) : null;
    $away = isset($_POST['er_login_away']) && is_string($_POST['er_login_away']) ? trim(sanitize_text_field(wp_unslash($_POST['er_login_away']))) : null;
    if (!isset($_POST['er_login_slug'], $_POST['er_login_away']) ||
        !is_string($_POST['er_login_slug']) || !is_string($_POST['er_login_away']) ||
        !hash_equals((string) $slug, filter_input_value('er_login_slug')) || !hash_equals((string) $away, filter_input_value('er_login_away')) ||
        null === $slug || !valid_name($away) || ('' !== $slug && (!valid_name($slug) || is_numeric($slug) || $slug === $away))) {
        note(__('Choose two different paths using lowercase letters, numbers and hyphens. Avoid reserved WordPress paths.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    if ($slug !== '' && conflict()) {
        note(__('Disable the other login URL plugin before changing this address.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    if ($slug !== '' && (get_page_by_path($slug, OBJECT, get_post_types(['public'=>true])) || url_to_postid(home_url('/' . $slug . '/')))) {
        note(__('A published URL already uses this path. Choose a different login address.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    $lock = Core\acquire('login_routes', 30);
    if (!$lock) {
        note(__('Another login change is in progress. Please try again.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    try {
        $old = config();
        $next = ['slug'=>$slug, 'away'=>$away];
        $ok = $old === $next || update_option('edge_relay_login_route', $next, false);
        if ($ok && $old !== $next) {
            if ($slug !== $old['slug']) {
                do_action('edge_relay_login_address_changed');
            }
            Core\clear_all('login_route_change');
        }
    } finally {
        Core\release('login_routes', $lock);
    }
    if (!$ok) {
        note(__('The login address could not be saved.', 'thinkio-labs-edge-relay-cdn'), true);
    }
    if ('' === $slug) {
        note(__('Default WordPress login restored.', 'thinkio-labs-edge-relay-cdn'));
    }
    /* translators: %s: new WordPress sign-in address. */
    note(sprintf(__('Bookmark your new login address: %s', 'thinkio-labs-edge-relay-cdn'), address($slug)));
}
add_action('admin_post_edge_relay_change_login', __NAMESPACE__ . '\\save');

function screen() {
    Core\require_manager();
    $cfg = config();
    $base = trailingslashit(home_url()) . route_prefix();
    $pretty = (bool) get_option('permalink_structure');
    $slash = $pretty && '/' === substr(get_option('permalink_structure'), -1) ? '/' : '';
    if (conflict() || (defined('EDGE_RELAY_DISABLE_LOGIN') && EDGE_RELAY_DISABLE_LOGIN)) {
        Core\admin_feedback('warning', __('Login routing is paused by another login plugin or the recovery setting.', 'thinkio-labs-edge-relay-cdn'));
    }
    ?>
    <div class="er-stack er-login-route">
    <form class="er-card" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="edge_relay_change_login">
        <?php wp_nonce_field('edge_relay_change_login'); ?>
        <div class="er-rows">
        <div class="er-row er-login-setting">
            <div class="er-label">
                <label for="er-login-slug"><?php esc_html_e('Login URL', 'thinkio-labs-edge-relay-cdn'); ?></label>
                <?php
                Core\field_help(
                    __('Login URL', 'thinkio-labs-edge-relay-cdn'),
                    __('Hide Admin Login changes where you sign in to WordPress. Choose a short name here and save it. The usual login page will be hidden. Bookmark your new address. Your username and password stay the same.', 'thinkio-labs-edge-relay-cdn'),
                    /* translators: %s is the sign-in URL for the sample name team-door on this site. */
                    sprintf(__('If you enter team-door, sign in at %s', 'thinkio-labs-edge-relay-cdn'), address('team-door'))
                );
                ?>
            </div>
            <div><span dir="ltr" class="er-login-url"><code><?php echo esc_html($base . ($pretty ? '' : '?er_signin=')); ?></code>
            <span class="er-login-segment"><input id="er-login-slug" name="er_login_slug" maxlength="80" autocomplete="off" autocapitalize="off" spellcheck="false" type="text" placeholder="login" value="<?php echo esc_attr($cfg['slug']); ?>">
            <?php echo esc_html($slash); ?></span></span>
            <p class="er-hint"><?php esc_html_e('Choose a new WordPress login address. Leave this field empty to use the default login.', 'thinkio-labs-edge-relay-cdn'); ?></p></div>
        </div>
        <div class="er-row er-login-setting">
            <div class="er-label">
                <label for="er-login-away"><?php esc_html_e('Redirection URL', 'thinkio-labs-edge-relay-cdn'); ?></label>
                <?php
                Core\field_help(
                    __('Redirection URL', 'thinkio-labs-edge-relay-cdn'),
                    __('After you set a new Login URL, this is where visitors go if they open the usual login page (wp-login.php) or dashboard (wp-admin) while signed out. Leaving 404 here usually shows “Page not found”.', 'thinkio-labs-edge-relay-cdn'),
                    $pretty
                        ? sprintf(
                            /* translators: %s is an example page URL on this site ending in help. */
                            __('If your Help page is at %s, enter help here.', 'thinkio-labs-edge-relay-cdn'), home_url(user_trailingslashit('/' . route_prefix() . 'help')))
                        : sprintf(
                            /* translators: %s is the default redirection address for this site. */
                            __('With 404, visitors go to %s', 'thinkio-labs-edge-relay-cdn'), home_url(user_trailingslashit('/404')))
                );
                ?>
            </div>
            <div><span dir="ltr" class="er-login-url"><code><?php echo esc_html($base); ?></code>
            <span class="er-login-segment"><input id="er-login-away" name="er_login_away" maxlength="80" autocomplete="off" autocapitalize="off" spellcheck="false" type="text" required value="<?php echo esc_attr($cfg['away']); ?>">
            <?php echo esc_html($slash); ?></span></span>
            <p class="er-hint"><?php esc_html_e('Where to send signed-out visitors who open the original login page or dashboard.', 'thinkio-labs-edge-relay-cdn'); ?></p></div>
        </div>
        <div class="er-row"><button type="submit" class="button button-primary"><?php esc_html_e('Save Changes', 'thinkio-labs-edge-relay-cdn'); ?></button></div>
        </div>
    </form>
    <?php
    if (!has_action('edge_relay_after_login_form')) {
        temporary_preview();
    }
    do_action('edge_relay_after_login_form', enabled());
    echo '</div>';
}

/**
 * Only a visual example. No form, submit handler, nonce or link data in Free.
 */
function temporary_preview() {
    $older_addon = Core\paid_maintenance();
    ?>
    <section class="er-card ersp-temp er-login-links" aria-labelledby="er-login-links-title">
        <div class="er-login-links-head">
            <h2 id="er-login-links-title"><?php esc_html_e('Temporary login URLs', 'thinkio-labs-edge-relay-cdn'); ?></h2>
            <?php Core\pro_badge(); ?>
        </div>
        <p><?php esc_html_e('Share a separate link to your WordPress login page without giving out your usual login URL. You choose when the link expires.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <p><?php esc_html_e('For example, send a developer a 24-hour link to troubleshoot your site. If they finish sooner, you can revoke the link right away.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <p class="er-login-links-note"><?php esc_html_e('Anyone using the link must sign in with their own WordPress account. Revoking the link or letting it expire won’t sign anyone out.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <fieldset class="er-login-sample" disabled>
            <legend class="screen-reader-text"><?php esc_html_e('Example of a temporary login URL', 'thinkio-labs-edge-relay-cdn'); ?></legend>
            <label><?php esc_html_e('Description (optional)', 'thinkio-labs-edge-relay-cdn'); ?>
                <input type="text" value="<?php esc_attr_e('Developer support', 'thinkio-labs-edge-relay-cdn'); ?>" disabled>
            </label>
            <label><?php esc_html_e('Expires in', 'thinkio-labs-edge-relay-cdn'); ?>
                <select disabled>
                    <option><?php esc_html_e('24 hours', 'thinkio-labs-edge-relay-cdn'); ?></option>
                </select>
            </label>
            <button type="button" class="button" disabled><?php esc_html_e('Create temporary URL', 'thinkio-labs-edge-relay-cdn'); ?></button>
        </fieldset>
        <div class="er-login-next">
            <?php if ($older_addon) { ?>
                <p><?php esc_html_e('Update Edge Relay Pro to version 1.11.0 or later to create temporary login URLs.', 'thinkio-labs-edge-relay-cdn'); ?></p>
            <?php } else { ?>
                <?php Core\pro_purchase_link(); ?>
            <?php } ?>
        </div>
    </section>
    <?php
}

function refuse() {
    nocache_headers();
    if (!headers_sent()) { header('Referrer-Policy: no-referrer'); }
    wp_safe_redirect(target(), 302, 'Edge Relay');
    exit;
}

function requested_name() {
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Parse the path only, then accept a single fixed-format segment.
    $path = isset($_SERVER['REQUEST_URI']) ? wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH) : '';
    $root = trailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
    if (!is_string($path) || strpos($path, $root) !== 0) { return ''; }
    $relative = substr($path, strlen($root));
    $prefix = route_prefix();
    if ('' !== $prefix && 0 !== strpos($relative, $prefix)) { return ''; }
    $name = trim(substr($relative, strlen($prefix)), '/');
    if (!get_option('permalink_structure')) {
        if ('' !== $name) { return ''; }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public URL dispatch is read-only.
        $name = isset($_GET['er_signin']) && is_string($_GET['er_signin']) ? sanitize_text_field(wp_unslash($_GET['er_signin'])) : '';
    }
    return preg_match('/^[a-z0-9-]{1,100}$/D', $name) ? $name : '';
}

// Never accept a credential from this module. WordPress verifies the login,
// second factor, reset key and all cookies on its normal login screen.
function no_store() {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Shared WordPress page-cache signal.
    }
    nocache_headers();
    if (!headers_sent()) {
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
    }
}

function login_link($url, $path = '', $scheme = null, $blog = null) {
    if (!is_string($url) || false === strpos($url, 'wp-login.php') || ($blog && (int) $blog !== get_current_blog_id()) || !enabled()) {
        return $url;
    }
    $parts = wp_parse_url($url);
    $origin = wp_parse_url(get_option('siteurl'));
    if (!$parts || !isset($parts['path']) || !isset($origin['host'])) { return $url; }
    $native = trailingslashit($origin['path'] ?? '/') . 'wp-login.php';
    if ($parts['path'] !== 'wp-login.php' && $parts['path'] !== $native) {
        // The native recovery form uses a relative confirmation URL. Core can
        // expand it below a trailing-slash alias before the redirect filter.
        if ('wp_redirect' !== current_filter() || 'checkemail=confirm' !== ($parts['query'] ?? '') ||
            !empty($parts['host']) || isset($parts['fragment']) || isset($parts['scheme'])) {
            return $url;
        }
        $alias_path = wp_parse_url(address(current_alias()), PHP_URL_PATH);
        if (!is_string($alias_path) || $parts['path'] !== trailingslashit($alias_path) . 'wp-login.php') { return $url; }
    }
    if (isset($parts['host']) && (0 !== strcasecmp($parts['host'], $origin['host']) || ($parts['port'] ?? null) !== ($origin['port'] ?? null))) { return $url; }
    $args = [];
    wp_parse_str($parts['query'] ?? '', $args);
    if ('postpass' === ($args['action'] ?? '')) { return $url; }
    return alias_link($parts, $args, $scheme);
}

function alias_link($parts, $args, $scheme) {
    unset($args['er_signin']);
    $name = current_alias();
    $secure = is_ssl() || 'https' === ($parts['scheme'] ?? '') || force_ssl_admin();
    $new = address($name, $secure ? 'https' : null);
    if ('relative' === $scheme) { $new = wp_make_link_relative($new); }
    if ($args) {
        $new .= (false === strpos($new, '?') ? '?' : '&') . http_build_query($args, '', '&', PHP_QUERY_RFC3986);
    }
    return $new . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
}

/**
 * Multisite builds both recovery forms and emailed reset links with
 * network_site_url(). Keep the key, reset cookie path and form POST on the
 * same site. Never send a visitor to another site's private sign-in alias.
 */
function network_recovery_link($url, $path, $scheme) {
    if (!is_string($url) || !is_string($path) || false === strpos($path, 'wp-login.php')) { return $url; }
    $site = get_site();
    $network = get_network();
    if (!$site || !$network || (int) $site->network_id !== (int) $network->id) { return $url; }

    // Only handle the core network URL. Respect a different provider's destination.
    $base = 'relative' === $scheme ? $network->path : set_url_scheme('http://' . $network->domain . $network->path, $scheme);
    if ($url !== $base . ltrim($path, '/')) { return $url; }
    $parts = wp_parse_url($url);
    if (!$parts) { return $url; }
    $args = [];
    wp_parse_str($parts['query'] ?? '', $args);
    // wp_lostpassword_url() supplies the site's path and adds the action afterwards.
    if ('login' === $scheme && $site->path . 'wp-login.php' === $path) {
        $path = 'wp-login.php';
    } elseif (0 !== strpos($path, 'wp-login.php?') ||
        !in_array($args['action'] ?? '', ['lostpassword', 'retrievepassword', 'rp', 'resetpass'], true)) {
        return $url;
    }
    if (enabled()) { return alias_link($parts, $args, $scheme); }

    // An unhidden child can still be affected by a hidden network login.
    // Leave ordinary networks and competing login plugins alone.
    if (is_main_site() || conflict()) { return $url; }
    $main = get_blog_option(get_main_site_id(), 'edge_relay_login_route', []);
    return !empty($main['slug']) ? site_url($path, $scheme) : $url;
}

function current_alias() {
    $name = requested_name();
    return is_temporary($name) ? $name : config()['slug'];
}

function is_temporary($name) {
    return 0 === strpos($name, 'er-visit-') && true === apply_filters('edge_relay_temporary_login_valid', false, $name);
}

function guest_admin_request() {
    global $pagenow;
    return !is_user_logged_in() && (is_admin() || wp_doing_ajax() || in_array($pagenow, ['admin-post.php', 'admin-ajax.php'], true));
}

function reauth($url, $dest, $force) {
    if (did_action('wp') && is_404() && !is_user_logged_in()) { return '#'; }
    if ($force && guest_admin_request() && enabled()) { return target(); }
    return $url;
}

function primary_request() {
    global $pagenow;
    // phpcs:disable WordPress.Security.NonceVerification -- Read-only routing. WordPress validates the action, credentials and form nonce.
    $action = isset($_REQUEST['action']) && is_string($_REQUEST['action']) ? sanitize_key(wp_unslash($_REQUEST['action'])) : '';
    // A site without this plugin uses core's network URL for recovery. Admit only
    // exact native recovery actions, never login, and keep the private alias out
    // of public forms and redirects. Core still validates the reset key and cookie.
    if ('wp-login.php' === $pagenow && is_multisite() && is_main_site()
        && !isset(get_site_option('active_sitewide_plugins', [])[plugin_basename(EDGE_RELAY_SUITE_FILE)])
        && in_array(Core\request_value('REQUEST_METHOD'), ['GET', 'POST'], true)) {
        // Sanitizing must not turn a different value into a native action.
        $confirm = '' === $action && isset($_GET['checkemail']) && 'confirm' === $_GET['checkemail']
            && 'GET' === Core\request_value('REQUEST_METHOD');
        if (($confirm || in_array($action, ['lostpassword', 'retrievepassword', 'rp', 'resetpass'], true))
            && (!isset($_REQUEST['action']) || $action === $_REQUEST['action'])
            && (!isset($_GET['action']) || $action === $_GET['action'])
            && (!isset($_POST['action']) || $action === $_POST['action'])) {
            remove_filter('network_site_url', __NAMESPACE__ . '\\network_recovery_link', 9);
            foreach (['site_url', 'network_site_url', 'wp_redirect'] as $hook) {
                remove_filter($hook, __NAMESPACE__ . '\\login_link', 10);
            }
            // Child-only accounts must never receive the private main login URL.
            add_action('after_password_reset', static function ($user) {
                if (is_user_member_of_blog($user->ID)) {
                    add_filter('site_url', __NAMESPACE__ . '\\login_link', 10, 4);
                    return;
                }
                $primary = get_active_blog_for_user($user->ID);
                if ($primary && (int) $primary->site_id === get_current_network_id()) {
                    add_filter('login_url', static function () use ($primary) {
                        $id = (int) $primary->blog_id;
                        switch_to_blog($id);
                        try {
                            $active = in_array(plugin_basename(EDGE_RELAY_SUITE_FILE), (array) get_option('active_plugins', []), true);
                            return $active && enabled() ? address(config()['slug'], 'login') : site_url('wp-login.php', 'login');
                        } finally {
                            restore_current_blog();
                        }
                    });
                }
            });
            return;
        }
    }
    if ('wp-login.php' === $pagenow && 'postpass' === $action && !isset($_GET['key']) && !isset($_GET['checkemail']) && isset($_POST['post_password']) && is_string($_POST['post_password']) && 'postpass' === $_REQUEST['action'] && (!isset($_POST['action']) || 'postpass' === $_POST['action'])) {
        return;
    }
    if ('wp-login.php' === $pagenow && 'confirmaction' === $action && isset($_GET['request_id'], $_GET['confirm_key']) && is_string($_GET['request_id']) && is_string($_GET['confirm_key'])) {
        $id = absint($_GET['request_id']);
        $key = sanitize_text_field(wp_unslash($_GET['confirm_key']));
        if ($id && !is_wp_error(wp_validate_user_request_key($id, $key))) {
            wp_safe_redirect(add_query_arg(['action'=>'confirmaction', 'request_id'=>$id, 'confirm_key'=>$key], address(config()['slug'])));
            exit;
        }
    }
    // phpcs:enable WordPress.Security.NonceVerification
    if ('wp-login.php' === $pagenow && is_user_logged_in()) { return; }
    refuse();
}

function dispatch() {
    global $pagenow, $error, $interim_login, $action, $user_login;
    if (!enabled()) { return; }
    if (in_array($pagenow, ['wp-login.php', 'wp-register.php'], true) ||
        in_array(basename(Core\request_value('SCRIPT_NAME')), ['wp-login.php','wp-register.php'], true)) {
        no_store();
        primary_request();
        return;
    }
    if (is_admin() || wp_doing_ajax()) {
        if (guest_admin_request() && (!wp_doing_ajax() || in_array($pagenow, ['profile.php', 'options.php'], true)) && !in_array($pagenow, ['admin-post.php','load-styles.php','load-scripts.php'], true)) {
            if ('customize.php' === $pagenow) {
                wp_die(esc_html__('Access denied.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>403]);
            }
            refuse();
        }
        return;
    }
    if (!is_multisite() && in_array($pagenow, ['wp-signup.php','wp-activate.php'], true)) { refuse(); }
    $name = requested_name();
    if (in_array($name, ['wp-login','wp-register','login','admin','dashboard'], true) && $name !== config()['slug'] && $name !== config()['away']) {
        if (!is_user_logged_in() && !get_page_by_path($name)) { refuse(); }
        return;
    }
    if ($name !== config()['slug'] && !is_temporary($name)) {
        if (0 === strpos($name, 'er-visit-')) { refuse(); }
        return;
    }
    no_store();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The login controller validates the requested action.
    if (is_user_logged_in() && !isset($_REQUEST['action']) && !isset($_REQUEST['interim-login']) && !isset($_REQUEST['reauth'])) {
        wp_safe_redirect(admin_url());
        exit;
    }
    // Give the form an absolute local default and preserve explicit redirects.
    add_filter('lostpassword_redirect', static function ($redirect) {
        return '' === $redirect ? add_query_arg('checkemail', 'confirm', address(current_alias())) : $redirect;
    });
    $pagenow = 'wp-login.php'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Let native login extensions recognize the active controller.
    require ABSPATH . 'wp-login.php';
    exit;
}

function register_routes() {
    if ((defined('WP_INSTALLING') && WP_INSTALLING) || (defined('EDGE_RELAY_DISABLE_LOGIN') && EDGE_RELAY_DISABLE_LOGIN)) { return; }
    // A background job can generate reset mail without serving a login page.
    if (is_multisite()) {
        add_filter('network_site_url', __NAMESPACE__ . '\\network_recovery_link', 9, 3);
    }
    if ((defined('WP_CLI') && WP_CLI) || wp_doing_cron() || !enabled()) { return; }
    remove_action('template_redirect', 'wp_redirect_admin_locations', 1000);
    add_filter('site_url', __NAMESPACE__ . '\\login_link', 10, 4);
    add_filter('network_site_url', __NAMESPACE__ . '\\login_link', 10, 3);
    add_filter('wp_redirect', __NAMESPACE__ . '\\login_link', 10, 1);
    add_filter('login_url', __NAMESPACE__ . '\\reauth', 99, 3);
    add_action('wp_loaded', __NAMESPACE__ . '\\dispatch', 5);
}
add_action('plugins_loaded', __NAMESPACE__ . '\\register_routes', 100);
