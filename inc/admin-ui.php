<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;
require_once __DIR__ . '/admin-copy.php';
require_once __DIR__ . '/summaries.php';
require_once __DIR__ . '/guidebook.php';

add_action('admin_enqueue_scripts', function ($hook) {
    wp_add_inline_style('common', '#adminmenu #toplevel_page_thinkiolabs-edge-relay .wp-menu-image::before{font-size:16px;line-height:20px}');
    $dashboard = $hook === 'index.php' && !is_network_admin() && !is_user_admin()
        && current_user_can('manage_options') && (\EdgeRelay\dashboard_widget_visible() || local_widget_visible());
    if (!$dashboard && $hook !== 'admin_page_thinkiolabs-edge-relay-pro' && $hook !== 'toplevel_page_thinkiolabs-edge-relay'
        && strpos($hook, 'edge-relay_page_thinkiolabs-edge-relay-') !== 0) {
        return;
    }
    if (in_array($hook,['toplevel_page_thinkiolabs-edge-relay','edge-relay_page_thinkiolabs-edge-relay-cache','edge-relay_page_thinkiolabs-edge-relay-object-cache','admin_page_thinkiolabs-edge-relay-pro','edge-relay_page_thinkiolabs-edge-relay-pro'],true)) {
        wp_enqueue_style('edge-relay-objects',plugins_url('css/objects.css',EDGE_RELAY_SUITE_FILE),['edge-relay-workspace'],EDGE_RELAY_SUITE_VERSION);
    }
    if ($dashboard || 'edge-relay_page_thinkiolabs-edge-relay-object-cache' === $hook) {
        wp_enqueue_style('edge-relay-widget', plugins_url('css/widget.css', EDGE_RELAY_SUITE_FILE), ['edge-relay-console'], EDGE_RELAY_SUITE_VERSION);
        wp_enqueue_script('edge-relay-widget', plugins_url('js/widget.js', EDGE_RELAY_SUITE_FILE), ['edge-relay-admin'], EDGE_RELAY_SUITE_VERSION, true);
    }
    if ('toplevel_page_thinkiolabs-edge-relay' === $hook) {
        wp_enqueue_style('edge-relay-dashboard', plugins_url('css/dashboard.css', EDGE_RELAY_SUITE_FILE), ['edge-relay-workspace'], EDGE_RELAY_SUITE_VERSION);
        wp_enqueue_script('edge-relay-dashboard', plugins_url('js/dashboard.js', EDGE_RELAY_SUITE_FILE), ['edge-relay-workspace'], EDGE_RELAY_SUITE_VERSION, true);
    }
    if ('edge-relay_page_thinkiolabs-edge-relay-media' === $hook) { wp_enqueue_media(); }
    if ('edge-relay_page_thinkiolabs-edge-relay-security' === $hook && picked_tab('security') === 'activity') {
        wp_enqueue_script('edge-relay-activity', plugins_url('js/activity.js', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION, true);
    }
    if ('edge-relay_page_thinkiolabs-edge-relay-support' === $hook) {
        wp_enqueue_style('edge-relay-support', plugins_url('css/support.css', EDGE_RELAY_SUITE_FILE), ['edge-relay-console'], EDGE_RELAY_SUITE_VERSION);
    }
    if (in_array($hook, ['edge-relay_page_thinkiolabs-edge-relay-cache','edge-relay_page_thinkiolabs-edge-relay-media','edge-relay_page_thinkiolabs-edge-relay-database'], true)) { wp_enqueue_script('heartbeat'); }
    if (!$dashboard) { wp_enqueue_style('edge-relay-guides', plugins_url('css/guides.css', EDGE_RELAY_SUITE_FILE), ['edge-relay-console'], EDGE_RELAY_SUITE_VERSION); }
    wp_enqueue_style('edge-relay-console', plugins_url('css/admin.css', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION);
    if (!$dashboard) {
        wp_enqueue_style('edge-relay-workspace', plugins_url('css/workspace.css', EDGE_RELAY_SUITE_FILE), ['edge-relay-guides'], EDGE_RELAY_SUITE_VERSION);
        wp_enqueue_script('edge-relay-workspace', plugins_url('js/workspace.js', EDGE_RELAY_SUITE_FILE), ['edge-relay-admin'], EDGE_RELAY_SUITE_VERSION, true);
    }
    wp_enqueue_script('edge-relay-admin', plugins_url('js/admin.js', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION, true);
});

function admin_header($section, $title, $description = null, $tab = 'home') {
    $pro = paid_maintenance() || has_action('edge_relay_general_quick_setup');
    $pages = console_pages();
    $current = 'pro' === $section ? 'support' : $section;
    $mode_key = 'edge-relay-view-' . get_current_blog_id() . '-' . get_current_user_id();
    ?>
    <div class="wrap edge-relay-suite er-workspace <?php echo $pro ? 'er-edition-pro' : 'er-edition-free'; ?> <?php echo in_array($section, ['general','setup'],true) ? 'er-setup-page' : ''; ?>" data-area="<?php echo esc_attr($section); ?>" data-tab="<?php echo esc_attr($tab); ?>" data-view-key="<?php echo esc_attr($mode_key); ?>" data-reset-id="<?php echo esc_attr((string) get_option('edge_relay_full_reset_id', '')); ?>">
    <div class="er-mast">
        <a class="er-identity" href="<?php echo esc_url(general_url()); ?>">
            <img width="38" height="38" alt="" src="<?php echo esc_url(plugins_url('images/edge-relay.png', EDGE_RELAY_SUITE_FILE)); ?>">
            <span>Edge Relay<small>Thinkio Labs</small></span>
            <span class="er-plan"><?php echo $pro ? esc_html__('Pro','thinkio-labs-edge-relay-cdn') : esc_html__('Free','thinkio-labs-edge-relay-cdn'); ?></span>
        </a>
        <?php if ('general' === $section) : ?>
            <div class="er-dashboard-links">
                <a class="er-review-link" href="https://wordpress.org/support/plugin/thinkio-labs-edge-relay-cdn/reviews/#new-post" target="_blank" rel="noopener noreferrer">
                    <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="17" height="17" fill="currentColor" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round">
                        <path d="m12 2 3 6.4 7 1-5.1 5 .99 7L12 18l-6 3.4 1-7-5-5 7-1Z"/>
                    </svg>
                    <span><?php esc_html_e('Review Edge Relay', 'thinkio-labs-edge-relay-cdn'); ?><span class="screen-reader-text"><?php esc_html_e(' (opens in a new tab)', 'thinkio-labs-edge-relay-cdn'); ?></span></span>
                </a>
                <?php if (!$pro) { pro_site_link('pricing', __('Buy Pro', 'thinkio-labs-edge-relay-cdn'), 'er-buy-link'); } ?>
            </div>
        <?php endif; ?>
        <div hidden class="er-mode" role="group" aria-label="<?php esc_attr_e('Settings view','thinkio-labs-edge-relay-cdn'); ?>">
            <button type="button" data-view="simple" title="<?php esc_attr_e('Show essential controls. Saved settings stay the same.', 'thinkio-labs-edge-relay-cdn'); ?>"><?php esc_html_e('Simple','thinkio-labs-edge-relay-cdn'); ?></button>
            <button type="button" data-view="advanced" title="<?php esc_attr_e('Show all controls. Saved settings stay the same.', 'thinkio-labs-edge-relay-cdn'); ?>"><?php esc_html_e('Advanced','thinkio-labs-edge-relay-cdn'); ?></button>
        </div>
    </div>
    <details class="er-mobile-menu"><summary><?php esc_html_e('Menu','thinkio-labs-edge-relay-cdn'); ?></summary><nav>
    <?php foreach ($pages as $key=>$name) { tab_link('general' === $key ? general_url() : page_url($key),$name,$key === $current); } ?>
    </nav></details>
    <button type="button" class="er-more button-link" hidden><?php esc_html_e('Show advanced settings','thinkio-labs-edge-relay-cdn'); ?></button>
    <header class="er-page-header er-guided-header">
        <div><h1><?php echo esc_html($title); ?></h1>
        <?php if ('general' !== $section) { ?><p class="er-lead"><?php echo esc_html($description ?? admin_sections_intro()[$section]); ?></p><?php } ?></div>
        <?php if ('support' === $section && 'contact' !== $tab) : ?>
            <?php do_action('edge_relay_support_header_actions'); ?>
        <?php elseif ('general' !== $section) : ?>
            <?php guide_context_panel($section, $tab); ?>
        <?php endif; ?>
    </header>
    <?php
}

/** A single visual treatment for saved states and results within Edge Relay. */
function admin_feedback($type, $message, $detail = '', $dismissible = false, $url = '', $link = '') {
    $icons = ['success'=>'yes-alt', 'warning'=>'warning', 'error'=>'dismiss', 'info'=>'info-outline'];
    $type = isset($icons[$type]) ? $type : 'info';
    echo '<div role="' . ($type === 'error' ? 'alert' : 'status') . '" class="notice inline er-feedback notice-' . esc_attr($type) . ($dismissible ? ' is-dismissible' : '') . '"><span class="dashicons dashicons-' . esc_attr($icons[$type]) . '" aria-hidden="true"></span><div><strong>' . esc_html($message) . '</strong>';
    if ($detail !== '') { echo '<p>' . esc_html($detail) . '</p>'; }
    if ($url !== '') { echo '<a href="' . esc_url($url) . '">' . esc_html($link) . '</a>'; }
    echo '</div></div>';
}

function pro_badge($active = false) {
    if ($active) {
        echo '<span class="er-addon-status">' . esc_html__('Active in Pro', 'thinkio-labs-edge-relay-cdn') . '</span>';
        return;
    }
    echo '<span class="er-pro-badge er-field-pro">' . esc_html__('Available in Pro', 'thinkio-labs-edge-relay-cdn') . '</span>';
}

/** Keep the edition in the accessible name of links that open a preview. */
function pro_link_badge() {
    echo ' <span class="er-pro-tag">' . esc_html__('Pro', 'thinkio-labs-edge-relay-cdn') . '</span>';
}

function tab_link($url, $name, $selected, $preview = false) {
    echo '<a href="' . esc_url($url) . '"' . ($selected ? ' aria-current="page"' : '') . '>' . esc_html($name);
    if ($preview) { pro_link_badge(); }
    echo '</a>';
}

function card_start($title) {
    echo '<section class="er-card"><h2 class="er-cardhead">' . esc_html($title) . '</h2><div class="er-rows">';
}

function card_end() {
    echo '</div></section>';
}

function field_help($label, $detail, $example = '') {
    if ($detail === '') {
        return;
    }
    $id = wp_unique_id('er-tip-');
    echo '<details class="er-help"><summary aria-label="' . esc_attr(sprintf(
        /* translators: %s is the name of a setting or action. */
        __('Help for %s', 'thinkio-labs-edge-relay-cdn'), $label
    )) . '" aria-controls="' . esc_attr($id) . '"><span aria-hidden="true">?</span></summary>';
    echo '<div class="er-tooltip" role="group" id="' . esc_attr($id) . '"><strong>' . esc_html($label) . '</strong><div>' . esc_html($detail) . '</div>';
    if ($example !== '') {
        echo '<div class="er-example"><b>' . esc_html__('Example', 'thinkio-labs-edge-relay-cdn') . '</b><pre>' . esc_html($example) . '</pre></div>';
    }
    echo '</div></details>';
}

function dependent_fields() {
    return [
        'js_tighter' => ['js_min','1',__('Enable Minify JavaScript files first.','thinkio-labs-edge-relay-cdn')],
        'record_missing' => ['monitor', '1', __('Turn on Record security activity first.', 'thinkio-labs-edge-relay-cdn')],
        'page_limit' => ['monitor', '1', __('Turn on Record security activity to enable the public page limit.', 'thinkio-labs-edge-relay-cdn')],
        'pro_window' => ['autoblock', '1', __('Turn on failed sign-in blocking to change the counting period.', 'thinkio-labs-edge-relay-cdn')],
        'threshold' => ['autoblock', '1', __('Turn on failed sign-in blocking to change the limit.', 'thinkio-labs-edge-relay-cdn')],
        'block_minutes' => ['autoblock', '1', __('Turn on failed sign-in blocking to change its duration.', 'thinkio-labs-edge-relay-cdn')],
        'retention' => ['monitor', '1', __('Turn on Record security activity to change how many days of history to keep.', 'thinkio-labs-edge-relay-cdn')],
        'mobile_theme' => ['mobile', 'separate', __('Available when Mobile visitors is set to Separate mobile cache.', 'thinkio-labs-edge-relay-cdn')],
        'placeholder_url' => ['placeholder', 'custom', __('Available when Custom image is selected.', 'thinkio-labs-edge-relay-cdn')],
    ];
}

function asset_scope_fields($type, $config, $fields) {
    $all = $type . '_all';
    $paths = $type . '_allow';
    $id = 'er-' . $paths;
    $title = $type === 'css' ? __('Which stylesheets should Edge Relay optimize?', 'thinkio-labs-edge-relay-cdn') : __('Which scripts should Edge Relay optimize?', 'thinkio-labs-edge-relay-cdn');
    $individual = $type === 'css' ? __('Optimize individual stylesheets only', 'thinkio-labs-edge-relay-cdn') : __('Optimize individual scripts only', 'thinkio-labs-edge-relay-cdn');
    $all_selected = $config[$all];
    ?>
    <fieldset class="er-file-scope" data-er-file-scope>
        <legend><?php echo esc_html($title); ?></legend>
        <p class="er-hint" id="<?php echo esc_attr($id . '-scope-hint'); ?>"><?php esc_html_e('This choice applies to eligible local files when minification or combining is enabled. Exclusions always apply.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <div class="er-row er-file-choices" data-review-label="<?php echo esc_attr($title); ?>">
            <label><input type="radio" id="<?php echo esc_attr('er-' . $all); ?>" name="<?php echo esc_attr($all); ?>" value="1" aria-describedby="<?php echo esc_attr($id . '-scope-hint'); ?>" <?php checked($all_selected); ?>> <?php echo esc_html($fields[$all][2]); ?></label>
            <label><input type="radio" id="<?php echo esc_attr('er-' . $type . '_individual'); ?>" name="<?php echo esc_attr($all); ?>" value="0" data-er-individual aria-controls="<?php echo esc_attr($id); ?>" <?php checked(!$all_selected); ?>> <?php echo esc_html($individual); ?></label>
        </div>
        <div class="er-row er-file-list">
            <div class="er-label"><label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($fields[$paths][2]); ?></label><?php field_help($fields[$paths][2], $fields[$paths][3], admin_field_examples()[$paths]); ?></div>
            <div class="er-control"><textarea id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($paths); ?>" rows="3" aria-describedby="<?php echo esc_attr($id . '-hint'); ?>" placeholder="<?php echo esc_attr(admin_field_examples()[$paths]); ?>" <?php disabled($all_selected); ?>><?php echo esc_textarea(selected_asset_paths($config, $type)); ?></textarea></div>
            <p class="er-hint" id="<?php echo esc_attr($id . '-hint'); ?>" data-er-path-help <?php echo $all_selected ? 'hidden' : ''; ?>><?php esc_html_e('Enter one file path per line. Use * to match several files, or choose files under Performance → Find files.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        </div>
    </fieldset>
    <?php
}

function setting_row($key, $spec, $value, $example = null, $summary = null) {
    [$type, , $label, $detail] = $spec;
    $id = 'er-' . $key;
    $hint_id = $id . '-hint';
    $example = $example ?? (admin_field_examples()[$key] ?? '');
    $summary = $summary ?? (admin_field_summaries()[$key] ?? $detail);
    if (is_multisite() && in_array($key, ['only', 'omit', 'path_patterns'], true)) {
        $prefix = (string) wp_parse_url(home_url('/'), PHP_URL_PATH);
        if ('/' !== $prefix && '' !== $prefix) {
            /* translators: %s is this site's public directory, including the trailing slash. */
            $summary .= ' ' . sprintf(__('Site folder %s is optional. Both short and full paths are checked.', 'thinkio-labs-edge-relay-cdn'), $prefix);
        }
    }
    if (!empty($spec['pro_only'])) {
        $current = $type === 'select' ? ($spec[4][$spec[1]] ?? $spec[1]) : $value;
        if ($key === 'block_minutes' || $key === 'pro_window') {
            /* translators: %d: number of minutes. */
            $current = sprintf(__('%d minutes', 'thinkio-labs-edge-relay-cdn'), $value);
        } elseif ($key === 'retention') {
            $days = security_history_days();
            /* translators: %d: number of days. */
            $current = sprintf(_n('%d day', '%d days', $days, 'thinkio-labs-edge-relay-cdn'), $days);
            if ($days > $value) {
                $current .= ' ' . __('(Free displays the last seven days)', 'thinkio-labs-edge-relay-cdn');
            }
        }
        echo '<div class="er-row"><div class="er-rowline er-fixed-row"><div class="er-label"><strong>' . esc_html($label) . '</strong> ';
        echo '<span class="er-pro-tag">' . esc_html__('Customize in Pro', 'thinkio-labs-edge-relay-cdn') . '</span></div>';
        echo '<span class="er-fixed-value">' . esc_html((string) $current) . '</span></div></div>';
        return;
    }
    if ($key === 'ttl') {
        $label = __('Page Cache lifetime', 'thinkio-labs-edge-relay-cdn');
        $detail = __('When this time expires, the next eligible visit rebuilds the page. Enter 60 to 604,800 seconds.', 'thinkio-labs-edge-relay-cdn');
    }
    $dependency = dependent_fields()[$key] ?? null;
    $paused = $key === 'retention' && $dependency && !conf()['monitor'];
    echo '<div class="er-row"';
    if (in_array($key, ['widget_ids', 'cleanup_ids'], true)) { echo ' id="' . esc_attr($id) . '"'; }
    if ($dependency) {
        echo ' data-er-parent="' . esc_attr('er-' . $dependency[0]) . '" data-er-match="' . esc_attr($dependency[1]) . '"';
    }
    echo '><div class="er-rowline"><div class="er-label"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
    $check = setting_check($key);
    field_help($label, trim($detail . ' ' . $check), $example);
    echo '</div>';
    if ($type === 'bool') {
        echo '<input type="checkbox" role="switch" class="er-switch-input" id="' . esc_attr($id) . '" name="' . esc_attr($key) . '" value="1" ' . checked($value, true, false) . ' aria-describedby="' . esc_attr($hint_id) . '">';
    }
    echo '</div><p class="er-hint" id="' . esc_attr($hint_id) . '">' . esc_html($summary) . '</p>';
    if ($type !== 'bool') {
        echo '<div class="er-control">';
        if ($type === 'select' || $type === 'theme') {
            $items = $type === 'select' ? $spec[4] : ['' => __('Use active theme', 'thinkio-labs-edge-relay-cdn')];
            if ($type === 'theme') {
                foreach (wp_get_themes(is_multisite() ? ['allowed' => true, 'blog_id' => get_current_blog_id()] : []) as $slug => $theme) {
                    $items[$slug] = $theme->get('Name');
                }
            }
            echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($key) . '" aria-describedby="' . esc_attr($hint_id) . '">';
            foreach ($items as $k => $v) {
                echo '<option value="' . esc_attr($k) . '" ' . selected($value, $k, false) . '>' . esc_html($v) . '</option>';
            }
            echo '</select>';
        } elseif ($key === 'widget_ids') {
            widget_choices($value);
        } elseif ('cleanup_ids' === $key) {
            echo '<fieldset aria-label="' . esc_attr($label) . '"><legend>' . esc_html__('Choose cleanup categories','thinkio-labs-edge-relay-cdn') . '</legend><input type="hidden" name="choose_categories" value="1">';
            foreach (categories() as $category=>$title) { echo '<label class="er-category-choice"><input type="checkbox" name="cleanup_categories[]" value="' . esc_attr($category) . '" ' . checked(in_array($category, lines($value),true),true,false) . '> ' . esc_html($title) . '</label>'; }
            echo '</fieldset>';
        } elseif ($type === 'int') {
            echo '<input type="number" id="' . esc_attr($id) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" min="' . esc_attr($spec[4]) . '" max="' . esc_attr($spec[5]) . '" aria-describedby="' . esc_attr($hint_id) . '" ' . disabled($paused, true, false) . '>';
            if ($key === 'ttl') {
                echo '<span class="er-unit">' . esc_html__('seconds', 'thinkio-labs-edge-relay-cdn') . '</span><span class="er-hint">' . esc_html(human_time_diff(1, 1 + (int)$value)) . '</span>';
            }
        } elseif ($type === 'text') {
            echo '<input type="text" id="' . esc_attr($id) . '" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '" placeholder="' . esc_attr($example) . '" aria-describedby="' . esc_attr($hint_id) . '">';
        } else {
            echo '<textarea rows="6" id="' . esc_attr($id) . '" name="' . esc_attr($key) . '" placeholder="' . esc_attr($example) . '" aria-describedby="' . esc_attr($hint_id) . '"' . disabled($paused, true, false) . '>' . esc_textarea($value) . '</textarea>';
        }
        if ('placeholder_url' === $key) { echo '<button type="button" class="button er-choose-placeholder" hidden>' . esc_html__('Choose from Media Library','thinkio-labs-edge-relay-cdn') . '</button>'; }
        echo '</div>';
    }
    if ($dependency) {
        echo '<p class="er-dependency"' . ($paused ? '' : ' hidden') . '>' . esc_html($dependency[2]) . '</p>';
    }
    echo '</div>';
}

function signin_window_row($config) {
    $minutes = (int) apply_filters('edge_relay_login_window_minutes', 15);
    $detail = __('The first failed sign-in from an IP address starts a timer. Further failures from that address count until the timer ends. Each new attempt keeps the same end time. If the limit is reached in time, a separate block timer starts. Otherwise the next failure starts a new count.', 'thinkio-labs-edge-relay-cdn');
    /* translators: 1: failed sign-in limit, 2: counting period in minutes, 3: block duration in minutes. */
    $example = sprintf(__('With your saved settings, %1$d failures from one IP within %2$d minutes trigger a %3$d-minute block. People sharing the same internet connection can share an IP and contribute to the same count.', 'thinkio-labs-edge-relay-cdn'), $config['threshold'], $minutes, $config['block_minutes']);
    if (!paid_maintenance() || has_filter('edge_relay_save_signin_window')) {
        setting_row('pro_window', apply_filters('edge_relay_signin_window_field', ['int', 15, __('Time to count failed sign-ins (minutes)', 'thinkio-labs-edge-relay-cdn'), $detail, 15, 15, 'pro_only'=>true]), $minutes, $example);
    } else {
        echo '<p><a id="er-pro_window" href="' . esc_url(page_url('security', 'advanced')) . '">' . esc_html__('Change the counting period in Advanced protection', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
    }
    if (empty($config['autoblock'])) {
        echo '<p class="er-hint">' . esc_html__('Automatic sign-in blocking is currently off. Turn it on and save to use these limits.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
    echo '<p class="er-hint">' . esc_html($example) . '</p>';
}

function support_article_url($id) {
    return add_query_arg('guide', $id, page_url('support'));
}

function action_help($op, $label) {
    $messages = [
        'clear' => __('Invalidate the Page Cache for this WordPress site.', 'thinkio-labs-edge-relay-cdn'),
        'path' => __('Enter a public path beginning with a slash. This invalidates the cached copies for that path.', 'thinkio-labs-edge-relay-cdn'),
        'restart' => __('Start a new pass over the saved preload sources. Enable page caching and background preload first.', 'thinkio-labs-edge-relay-cdn'),
        'stop_preload' => __('Cancel the remaining visits in this run. Cached pages keep their normal expiry time. Start preload begins a new run.', 'thinkio-labs-edge-relay-cdn'),
        'single' => __('Queue one public page for preload. Page caching must be enabled.', 'thinkio-labs-edge-relay-cdn'),
        'optimize' => __('Enter the Media Library attachment ID. The local image editor processes eligible sizes and accepts smaller results.', 'thinkio-labs-edge-relay-cdn'),
        'restore' => __('Enter the attachment ID and confirm to recover its backed-up original and remove generated alternatives.', 'thinkio-labs-edge-relay-cdn'),
        'scan' => __('Queue local JPEG and PNG attachments for batch processing.', 'thinkio-labs-edge-relay-cdn'),
        'stop' => __('Stop the current library job.', 'thinkio-labs-edge-relay-cdn'),
        'clean' => paid_maintenance() ? __('Check the category and count before deleting. Related data may also be removed. Use Rollback within seven days.', 'thinkio-labs-edge-relay-cdn') : __('Select a category and confirm permanent deletion. The table shows how many candidates a single-category run can select.', 'thinkio-labs-edge-relay-cdn'),
        'unblock' => __('Enter the connection IP to clear its automatic sign-in block and failed-attempt count. Use End timed block on the activity row for a one-hour or 24-hour restriction.', 'thinkio-labs-edge-relay-cdn'),
        'forget' => __('Confirm to erase the retained security activity history.', 'thinkio-labs-edge-relay-cdn'),
        'clear_assets' => __('Start a new generation for local page and asset caches. Older hashed assets remain available during retention.', 'thinkio-labs-edge-relay-cdn'),
        'probe' => __('Request your own homepage and inspect the available cache and proxy response headers.', 'thinkio-labs-edge-relay-cdn'),
    ];
    $samples = ['path'=>'/news/', 'single'=>'/news/', 'optimize'=>'42', 'restore'=>'42', 'unblock'=>'192.0.2.20'];
    field_help($label, $messages[$op] ?? '', $samples[$op] ?? '');
}

// Describe the saved configuration without claiming a successful network check.
function cdn_delivery_status($id) {
    if (!$id || !\EdgeRelay\configured_provider($id)) {
        return [__('Not configured', 'thinkio-labs-edge-relay-cdn'), false];
    }
    if ('cloudflare' === $id && 'proxy' === (\EdgeRelay\profile($id)['mode'] ?? '')) {
        return [__('Proxy mode', 'thinkio-labs-edge-relay-cdn'), false];
    }
    return \EdgeRelay\enabled()
        ? [__('Rewriting on', 'thinkio-labs-edge-relay-cdn'), true]
        : [__('Rewriting off', 'thinkio-labs-edge-relay-cdn'), false];
}

function delivery_card($tab = '', $dashboard = false) {
    $active = \EdgeRelay\active();
    $on = \EdgeRelay\enabled();
    [$status, $rewriting] = cdn_delivery_status($active);
    $profile = $active ? \EdgeRelay\profile($active) : [];
    $host = ($profile['alias'] ?? '') ?: ($profile['host'] ?? '');
    $proxy = $active === 'cloudflare' && ($profile['mode'] ?? '') === 'proxy';
    echo '<section class="er-card er-status"><div class="er-status-head"><h2>' . esc_html__('CDN delivery','thinkio-labs-edge-relay-cdn') . '</h2><span class="er-state ' . ($rewriting ? '' : 'er-off') . '">' . esc_html($status) . '</span></div>';
    echo '<dl><dt>' . esc_html__('Active provider','thinkio-labs-edge-relay-cdn') . '</dt><dd>' . esc_html(\EdgeRelay\providers()[$active] ?? __('None selected','thinkio-labs-edge-relay-cdn')) . '</dd>';
    if ($host && !$proxy) {
        echo '<dt>' . esc_html__('Delivery hostname','thinkio-labs-edge-relay-cdn') . '</dt><dd>' . esc_html($host) . '</dd>';
    }
    echo '</dl>';
    if (!$active || !\EdgeRelay\configured_provider($active)) {
        echo '<p class="er-hint">' . esc_html__('Choose a provider and finish setup to start CDN delivery.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    } elseif ($proxy) {
        echo '<p class="er-hint">' . esc_html__('Cloudflare proxies the site at its original URLs. The delivery switch controls WordPress URL rewriting.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
    if ('cloudfront' === $active && !$on) {
        \EdgeRelay\cloudfront_check_hint();
    }
    if ($dashboard || $tab !== '') {
        delivery_switch('delivery', $on, $tab, $dashboard);
    }
    if ($tab !== '' && !$dashboard) {
        delivery_switch('widget', \EdgeRelay\dashboard_widget_visible(), $tab, false);
    } else {
        echo '<div class="er-rail-rule"><a href="' . esc_url(\EdgeRelay\settings_url($active)) . '">' . esc_html__('Open CDN settings','thinkio-labs-edge-relay-cdn') . '</a></div>';
    }
    echo '</section>';
}

function delivery_switch($kind, $on, $tab, $dashboard) {
    $master = $kind === 'delivery';
    $action = $master ? 'edge_relay_delivery' : 'edge_relay_widget_visibility';
    $nonce = $master ? 'edge_relay_delivery_nonce' : 'edge_relay_widget_nonce';
    $label = $master ? __('URL rewriting','thinkio-labs-edge-relay-cdn') : __('Dashboard widget','thinkio-labs-edge-relay-cdn');
    $detail = $master ? __('Pause or resume WordPress URL rewriting. Your selected provider and its settings are retained.', 'thinkio-labs-edge-relay-cdn') : __('Show active features and Redis statistics in one widget on Dashboard Home. Expand CDN delivery to pause or resume rewriting.', 'thinkio-labs-edge-relay-cdn');
    echo '<form class="er-toggle-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field($action, $nonce, false);
    echo '<input type="hidden" name="action" value="' . esc_attr($action) . '"><input type="hidden" name="provider" value="' . esc_attr($tab) . '">';
    if ($master) {
        echo '<input type="hidden" name="return_to" value="' . ($dashboard ? 'dashboard' : 'settings') . '">';
    }
    $id = $master ? 'er-delivery-switch' : 'er-widget-switch';
    echo '<div class="er-label"><label for="' . esc_attr($id) . '">' . esc_html($label) . '</label>';
    field_help($label, $detail);
    echo '</div><button class="er-switch-input" type="submit" role="switch" aria-label="' . esc_attr($label) . '" aria-checked="' . ($on ? 'true' : 'false') . '" id="' . esc_attr($id) . '" name="' . ($master ? 'delivery' : 'visibility') . '" value="' . ($on ? 'off' : 'on') . '"></button></form>';
}

function placeholder_examples($cfg)
{
    $photo = plugins_url('pro/images/flower-preview.webp', EDGE_RELAY_SUITE_FILE);
    $sample = plugins_url('pro/images/placeholder.png', EDGE_RELAY_SUITE_FILE);
    $custom = esc_url($cfg['placeholder_url'], ['http','https']);
    $inline = preg_match('~^data:image/(?:png|gif|jpeg|webp);base64,[A-Za-z0-9+/=]+$~D', $cfg['placeholder_url']) ? $cfg['placeholder_url'] : '';
    echo '<section class="er-card er-operations er-placeholder-examples"><h2>' . esc_html__('Preview image placeholders', 'thinkio-labs-edge-relay-cdn') . '</h2><p>' . esc_html__('Each example uses the same flower photo. The first frame shows what visitors see while the photo is loading. Play the preview to see the finished photo.', 'thinkio-labs-edge-relay-cdn') . '</p><div class="er-example-grid">';
    foreach (['off'=>__('Off', 'thinkio-labs-edge-relay-cdn'), 'skeleton'=>__('Neutral gradient', 'thinkio-labs-edge-relay-cdn'), 'bundled'=>__('Bundled image', 'thinkio-labs-edge-relay-cdn'), 'custom'=>__('Custom image', 'thinkio-labs-edge-relay-cdn')] as $id=>$label) {
        echo '<figure><figcaption>' . esc_html($label) . '</figcaption><div class="er-preview-frame er-frame-' . esc_attr($id) . '">';
        if ('bundled' === $id || ('custom' === $id && ($custom || $inline))) {
            echo '<img class="er-demo-art" alt="" src="' . ('custom' === $id && $inline ? esc_attr($inline) : esc_url('bundled' === $id ? $sample : $custom)) . '">';
        } elseif ('custom' === $id) {
            echo '<span>' . esc_html__('Your logo', 'thinkio-labs-edge-relay-cdn') . '</span>';
        }
        echo '<img class="er-demo-photo" hidden src="' . esc_url($photo) . '" alt="' . esc_attr__('Flower photo after loading', 'thinkio-labs-edge-relay-cdn') . '"></div></figure>';
    }
    echo '</div><button hidden type="button" class="button er-play-placeholder">' . esc_html__('Play loading preview', 'thinkio-labs-edge-relay-cdn') . '</button><p aria-live="polite" class="er-demo-status" data-finished="' . esc_attr__('The flower photo has replaced all four placeholders.', 'thinkio-labs-edge-relay-cdn') . '" data-loading="' . esc_attr__('Showing the four loading states.', 'thinkio-labs-edge-relay-cdn') . '"></p></section>';
}


function setting_check($key)
{
    $guides = [
        'page ttl mark mobile mobile_theme xml rest_public' => __('Save, open a public page twice in a signed-out window and check that the expected page is delivered on desktop and mobile. Restore your previous choice and save if the result changes unexpectedly.', 'thinkio-labs-edge-relay-cdn'),
        'only omit path_patterns types agents cookies campaigns vary_query' => __('Try one address or visitor that matches your rule and one that does not. Check the signed-out page and any cart or account behavior. Remove the rule and save to undo it.', 'thinkio-labs-edge-relay-cdn'),
        'warm rate sources maps repeat one expires' => __('Start with a small group of public pages. After saving, look at Page Cache → Preload for progress, or check that the page refreshes at the expiry you chose. Remove a rule or switch preload off to stop future work.', 'thinkio-labs-edge-relay-cdn'),
        'publish update extra comments commerce changes toolbar_roles' => __('Edit one test post and check the public post and its listing in a signed-out window. Choose the previous behavior and save to undo the change.', 'thinkio-labs-edge-relay-cdn'),
        'widgets widget_ids' => __('Try one widget on two public pages. Compare what visitors see before and after updating it. Exclude that widget or switch the feature off if its content needs to change for each visitor.', 'thinkio-labs-edge-relay-cdn'),
        'css_min css_bundle inline_css css_allow css_skip fonts font_merge' => __('Start with one design change at a time. Check your homepage, a post and a form on both phone and desktop. If spacing or fonts change, restore the previous setting and save.', 'thinkio-labs-edge-relay-cdn'),
        'js_min js_head js_foot inline_js inline_delay js_allow js_skip defer delay' => __('Change one script setting at a time. On the public site try opening the menu, submitting a test form and using any booking or checkout controls. Remove the matching rule or restore the previous option if a control stops responding.', 'thinkio-labs-edge-relay-cdn'),
        'gzip browser' => __('Save and use Tools → Server & proxy to check the response headers. Your web host may already supply these headers. Restore the previous setting to undo a plugin change.', 'thinkio-labs-edge-relay-cdn'),
        'lazy videos backgrounds lazy_skip placeholder_url fullsize' => __('Open a long page on a phone. Scroll to the image or video and check that it appears and plays. If an important image appears late, exclude it or turn the option off and save.', 'thinkio-labs-edge-relay-cdn'),
        'quality format auto_media' => __('Try one test image before scanning the whole library. Compare its appearance and file size, then use the available restore action if you need the original.', 'thinkio-labs-edge-relay-cdn'),
        'cleanup_cycle cleanup_ids' => __('Open Database → Cleanup to see what is eligible. After saving, check the next run in the sidebar. Choose Off to stop future runs. In Pro, completed batches can be restored for seven days.', 'thinkio-labs-edge-relay-cdn'),
        'monitor ip_rules deny allow autoblock threshold block_minutes pro_deny pro_allow' => __('Review your current connection address under IP rules before saving. Check Security → Activity for the resulting status. Remove a manual entry or release a block there. A shorter history period can permanently expire older entries.', 'thinkio-labs-edge-relay-cdn'),
    ];
    foreach ($guides as $keys=>$text) {
        if (in_array($key,explode(' ',$keys),true)) { return $text; }
    }
    return '';
}

